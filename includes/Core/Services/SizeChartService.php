<?php

namespace Meliconnect\Meliconnect\Core\Services;

use Meliconnect\Meliconnect\Core\Helpers\Helper;
use Meliconnect\Meliconnect\Core\Helpers\MeliconMeli;
use Meliconnect\Meliconnect\Core\Models\Template;
use Meliconnect\Meliconnect\Core\Models\SharedTemplate;
use Meliconnect\Meliconnect\Core\Models\UserConnection;

if (! defined('ABSPATH')) {
    exit; // Exit if accessed directly
}


class SizeChartService
{
    protected $meli;
    protected $seller_data;
    protected $wpdb;

    protected $domain_id;
    protected $template_id;
    protected $product_id;

    protected $schema;        // technical_specs raw
    protected $grid;          // grid interno DB
    protected $attributes = [];
    protected $rows = [];

    protected $attribute_groups = [
        'basic'   => [],
        'body'    => [],
        'garment' => [],
    ];
    protected $chart_attributes = [];
    protected $input_attributes = [];
    protected $row_attributes = [];

    /* Identifica variation id para persistir ml_row_id al guardar */
    protected array $row_mapping = [];



    public function __construct($product_id, $meli, $seller_data, $domain_id = null, $template_id = null)
    {
        $this->meli = $meli;
        $this->wpdb = $GLOBALS['wpdb'];

        $this->seller_data = $seller_data;
        $this->domain_id = $domain_id;
        $this->template_id = $template_id;
        $this->product_id = $product_id;
    }

    public function getStoredRowsByChartId($ml_chart_id)
    {
        $rows = $this->wpdb->get_results(
            $this->wpdb->prepare(
                "
                SELECT
                    r.size_label,
                    r.data
                FROM {$this->wpdb->prefix}meliconnect_size_grid_rows r
                INNER JOIN {$this->wpdb->prefix}meliconnect_size_grids g
                    ON g.id = r.grid_id
                WHERE g.ml_chart_id = %s
                ",
                $ml_chart_id
            )
        );

        $result = [];

        foreach ($rows as $row) {

            $data = json_decode(
                $row->data,
                true
            );

            if (!is_array($data)) {
                continue;
            }

            $result[$row->size_label] = $data;
        }

        return $result;
    }




    public function mergeRowsWithLocalData(
        array $form_data,
        $ml_chart_id
    ) {

        $local_rows = $this->getStoredRowsByChartId($ml_chart_id);



        foreach ($local_rows as $size => $local_row) {

            if (empty($form_data['rows'][$size])) {

                $form_data['rows'][$size] = $local_row;

                continue;
            }

            foreach ($local_row as $field => $value) {

                if (
                    empty($form_data['rows'][$size][$field])
                    && $value !== ''
                ) {
                    $form_data['rows'][$size][$field] = $value;
                }
            }
        }

        return $form_data;
    }

    public static function handleSaveSizeChart()
    {
        try {

            $product_id = absint(
                $_POST['product_id'] ?? 0
            );

            if (!$product_id) {

                wp_send_json_error([
                    'message' => __('Invalid product.', 'meliconnect')
                ]);
            }

            $previous_chart_id = get_post_meta($product_id, '_meliconnect_size_chart_id', true);

            $chart_attributes = wp_unslash(
                $_POST['chart_attributes'] ?? []
            );

            //Adds variation ids to rows. Each row is a size
            $rows = wp_unslash(
                $_POST['size_chart'] ?? []
            );

            $size_chart_groups = wp_unslash(
                $_POST['size_chart_groups'] ?? []
            );

            foreach ($rows as $size => &$row) {

                $row['variation_ids'] = json_decode(
                    $size_chart_groups[$size] ?? '[]',
                    true
                );
            }

            unset($row);

            /*
            * Obtener requirements nuevamente
            */
            $requirements = self::getSizeChartRequirements(
                $product_id
            );

            if (empty($requirements)) {

                wp_send_json_error([
                    'message' => __('Unable to load size guide requirements.', 'meliconnect')
                ]);
            }


            $service = new SizeChartService(
                $product_id,
                $requirements['meli'],
                $requirements['seller_data'],
                $requirements['domain_id'],
                $requirements['template_id']
            );

            $service
                ->fetchTechnicalSpecs(
                    $requirements['attributes']
                )
                ->parseSchema();



            /*
            * Validaciones
            */
            /* $errors = $service->validateInput(
                $chart_attributes,
                $rows
            ); */



            if (!empty($errors)) {

                wp_send_json_error([
                    'message' => implode('<br>', $errors)
                ]);
            }

            $service->deleteDraft()
                ->storeSchema()
                ->storeFields()
                ->storeRows($rows);



            /*
            * Crear chart in meli
            */
            $response = $service->createChart(
                $chart_attributes,
                $rows
            );

            if (
                empty($response)
                || !empty($response['body']['error'])
            ) {

                wp_send_json_error([
                    'message' => self::getChartErrorMessage($response)
                ]);
            }

            $chart_id = $service->persistCreatedChart($response, $previous_chart_id);

            //self::syncTemplateAttributesFromSizeGrid($product_id);

            wp_send_json_success([
                'chart_id' => $chart_id,
                'message'  => __('Size chart created successfully.', 'meliconnect')
            ]);
        } catch (\Exception $e) {

            wp_send_json_error([
                'message' => $e->getMessage()
            ]);
        }
    }

    public static function getChartErrorMessage($response): string
    {
        $message =
            $response['body']['message']
            ?? __('Mercado Libre rejected the size chart.', 'meliconnect');

        if (!empty($response['body']['errors'])) {

            $details = [];

            foreach ($response['body']['errors'] as $error) {

                if (!empty($error['message'])) {
                    $details[] = $error['message'];
                }
            }

            if (!empty($details)) {
                $message .= '<br><br>' . implode('<br>', $details);
            }
        }

        return $message;
    }

    /**
     * Guarda en Woo una guía recién creada en Mercado Libre: la asocia al
     * producto, activa la grilla local, vincula filas y variaciones y, si
     * reemplaza a otra, borra la anterior.
     */
    public function persistCreatedChart(array $response, $previous_chart_id = ''): string
    {
        $chart_id = $response['body']['id'];

        $is_edit = !empty($previous_chart_id) && $previous_chart_id !== $chart_id;

        /*
        * Crear chart in Woo
        */
        update_post_meta(
            $this->product_id,
            '_meliconnect_size_chart_id',
            $chart_id
        );

        update_post_meta(
            $this->product_id,
            '_meliconnect_size_chart_response',
            wp_json_encode($response)
        );

        $this->markAsActive(
            $chart_id
        );

        $this->syncRowsFromResponse($response)
            ->persistTemplateSizeChartRelations();

        //Deletes old local grids asoociated to product
        $this->deleteOldLocalGrids(
            $chart_id
        );

        if ($is_edit) {
            try {
                //Deletes old Chart in meli
                $this->deleteChart(
                    $previous_chart_id
                );
            } catch (\Exception $e) {

                Helper::logData(
                    'Unable to delete old chart: '
                        . $e->getMessage()
                );
            }
        }

        delete_post_meta($this->product_id, SizeChartAutoService::META_AUTO_HASH);
        delete_post_meta($this->product_id, SizeChartAutoService::META_AUTO_ERROR);

        return $chart_id;
    }

    public function deleteOldLocalGrids(
        string $current_chart_id
    ) {
        $grids = $this->wpdb->get_results(
            $this->wpdb->prepare(
                "
            SELECT id
            FROM {$this->wpdb->prefix}meliconnect_size_grids
            WHERE product_id = %d
            AND ml_chart_id <> %s
            ",
                $this->product_id,
                $current_chart_id
            )
        );

        Helper::logData(
            'Product: ' . var_export($this->product_id, true) .
                'Current chart: ' . var_export($current_chart_id, true) .
                'Deleting old grids: ' . var_export($grids, true)
        );

        foreach ($grids as $grid) {

            $this->wpdb->delete(
                $this->wpdb->prefix . 'meliconnect_size_grid_fields',
                [
                    'grid_id' => $grid->id,
                ]
            );

            $this->wpdb->delete(
                $this->wpdb->prefix . 'meliconnect_size_grid_rows',
                [
                    'grid_id' => $grid->id,
                ]
            );

            $this->wpdb->delete(
                $this->wpdb->prefix . 'meliconnect_size_grids',
                [
                    'id' => $grid->id,
                ]
            );
        }

        return $this;
    }

    //Deletes old Chart in meli
    public function deleteChart($chart_id)
    {
        if (empty($chart_id)) {
            return false;
        }

        $response = $this->meli->delete(
            'catalog/charts/' . $chart_id,
            [
                'access_token' => $this->seller_data->access_token
            ]
        );

        /* Helper::logData(
            'Delete OLD chart response: '
                . var_export($response, true)
        ); */

        return $response;
    }


    public function markAsActive(
        $ml_chart_id
    ) {
        global $wpdb;

        $table_name = $wpdb->prefix . 'meliconnect_size_grids';

        return $wpdb->update(
            $table_name,
            [
                'ml_chart_id' => $ml_chart_id,
                'status'      => 'active',
                'row_mapping' => wp_json_encode(
                    $this->row_mapping
                ),
            ],
            [
                'id' => $this->grid,
            ],
            [
                '%s',
                '%s',
                '%s',
            ],
            [
                '%d',
            ]
        );
    }

    public function createChart(
        array $chart_attributes,
        array $rows
    ) {
        /* $errors = $this->validateInput(
            $chart_attributes,
            $rows
        ); */



        if (!empty($errors)) {

            throw new \Exception(
                implode("\n", $errors)
            );
        }

        $payload = $this->buildPayload($this->seller_data->site_id, $this->domain_id, $chart_attributes, $rows);



        //Helper::logData('Payload charts: ' . json_encode($payload, JSON_PRETTY_PRINT));

        $response = $this->meli->post_v2(
            'catalog/charts',
            $payload,
            [
                'access_token' => $this->seller_data->access_token
            ]
        );

        //Helper::logData('Response charts: ' . var_export($response, true));

        if (($response['body']['error'] ?? '') === 'chart_validation_error') {

            $invalid_attributes =
                $this->removeInvalidAttributesFromResponse(
                    $response
                );

            if (!empty($invalid_attributes)) {

                /* Helper::logData(
                    'Removing invalid chart attributes: '
                        . implode(', ', $invalid_attributes)
                ); */

                $this->removeRowAttributes(
                    $invalid_attributes
                );

                $payload = $this->buildPayload(
                    $this->seller_data->site_id,
                    $this->domain_id,
                    $chart_attributes,
                    $rows
                );

                $response = $this->meli->post_v2(
                    'catalog/charts',
                    $payload,
                    [
                        'access_token' => $this->seller_data->access_token
                    ]
                );
            }
        }

        return $response;
    }

    protected function removeInvalidAttributesFromResponse(array $response): array
    {
        $invalid_attributes = [];

        foreach (($response['body']['errors'] ?? []) as $error) {

            if (
                ($error['code'] ?? '') !== 'invalid_row_attribute'
                || empty($error['cell']['attribute_id'])
            ) {
                continue;
            }

            $invalid_attributes[] = $error['cell']['attribute_id'];
        }

        return array_unique($invalid_attributes);
    }

    protected function removeRowAttributes(array $attribute_ids): self
    {
        if (empty($attribute_ids)) {
            return $this;
        }

        $this->row_attributes = array_values(
            array_filter(
                $this->row_attributes,
                function ($attribute) use ($attribute_ids) {

                    if (
                        isset($attribute['type'])
                        && $attribute['type'] === 'range'
                    ) {
                        return !in_array($attribute['from'], $attribute_ids, true)
                            && !in_array($attribute['to'], $attribute_ids, true);
                    }

                    return !in_array(
                        $attribute['id'],
                        $attribute_ids,
                        true
                    );
                }
            )
        );

        return $this;
    }

    public function validateInput(
        array $chart_attributes,
        array $rows
    ) {
        $errors = [];

        /*
        * Validar atributos globales
        */
        foreach ($this->chart_attributes as $attribute) {

            if (!$attribute['required']) {
                continue;
            }

            $value = $chart_attributes[$attribute['id']] ?? null;

            if (
                $value === null
                || $value === ''
            ) {
                $errors[] = sprintf(
                    __('Chart attribute "%s" is required.', 'meliconnect'),
                    $attribute['name']
                );
            }
        }

        /*
        * Debe existir al menos una fila
        */
        if (empty($rows)) {

            $errors[] = __(
                'At least one size row is required.',
                'meliconnect'
            );

            return $errors;
        }

        /*
        * Validar filas
        */
        foreach ($rows as $variation_id => $row) {

            foreach ($this->row_attributes as $attribute) {

                /*
                * Campos rango
                */
                if (
                    isset($attribute['type'])
                    && $attribute['type'] === 'range'
                ) {

                    if (!$attribute['required']) {
                        continue;
                    }

                    $from = $row[$attribute['from']] ?? '';
                    $to   = $row[$attribute['to']] ?? '';

                    if ($from === '') {

                        $errors[] = sprintf(
                            __('Variation %s: "%s" from value is required.', 'meliconnect'),
                            $variation_id,
                            $attribute['name']
                        );
                    }

                    /*
                    * Validación adicional
                    */
                    if (
                        $from !== ''
                        && $to !== ''
                        && is_numeric($from)
                        && is_numeric($to)
                        && (float)$from > (float)$to
                    ) {

                        $errors[] = sprintf(
                            __('Variation %s: "%s" from value cannot be greater than to value.', 'meliconnect'),
                            $variation_id,
                            $attribute['name']
                        );
                    }

                    continue;
                }

                /*
                * Campos simples
                */
                if (!$attribute['required']) {
                    continue;
                }

                $value = $row[$attribute['id']] ?? '';

                if ($value === '') {

                    $errors[] = sprintf(
                        __('Variation %s: "%s" is required.', 'meliconnect'),
                        $variation_id,
                        $attribute['name']
                    );
                }
            }
        }

        /*
        * SIZE único
        */
        $sizes = [];

        foreach ($rows as $variation_id => $row) {

            if (empty($row['SIZE'])) {
                continue;
            }

            if (isset($sizes[$row['SIZE']])) {

                $errors[] = sprintf(
                    __('Duplicate size "%s" detected.', 'meliconnect'),
                    $row['SIZE']
                );
            }

            $sizes[$row['SIZE']] = true;
        }

        return $errors;
    }

    public function normalizeChartResponseForForm($chart)
    {



        $result = [
            'chart_attributes' => [],
            'rows'             => [],
        ];

        if (empty($chart)) {
            return $result;
        }


        /*
     * Atributos globales
     * BRAND, GENDER, AGE_GROUP, etc.
     */
        if (!empty($chart->attributes)) {

            foreach ($chart->attributes as $attribute) {

                $value = $attribute->values[0] ?? null;

                if (!$value) {
                    continue;
                }

                $result['chart_attributes'][$attribute->id] =
                    $value->name
                    ?? '';
            }
        }



        /*
        * Filas
        */
        //Helper::logData('chart->rows: ' . var_export($chart->rows, true));
        if (!empty($chart->rows)) {

            foreach ($chart->rows as $row) {


                $normalized_row = [];

                $normalized_row['ml_row_id'] = $row->id ?? null;

                foreach ($row->attributes as $attribute) {

                    $value =
                        $attribute->values[0]
                        ?? null;

                    if (!$value) {
                        continue;
                    }

                    /*
                 * Valores numéricos
                 *
                 * FOOT_LENGTH
                 * FOOT_LENGTH_TO
                 * CHEST_CIRCUMFERENCE
                 * etc.
                 */
                    if (
                        isset($value->struct)
                        && isset($value->struct->number)
                    ) {

                        $normalized_row[$attribute->id] =
                            (string) $value->struct->number;

                        continue;
                    }

                    /*
                 * Valores con id
                 *
                 * GENDER
                 * AGE_GROUP
                 * etc.
                 */
                    if (!empty($value->name)) {

                        $normalized_row[$attribute->id] =
                            (string) $value->name;

                        continue;
                    }


                    /*
                 * Texto libre
                 *
                 * SIZE
                 * MANUFACTURER_SIZE
                 * etc.
                 */
                    $normalized_row[$attribute->id] =
                        (string) (
                            $value->name
                            ?? ''
                        );
                }

                $size_label = $normalized_row['SIZE'] ?? null;

                if (empty($size_label)) {
                    continue;
                }

                $result['rows'][$size_label] = $normalized_row;

                /*
             * IMPORTANTE:
             * Guardamos por size label,
             * no por índice.
             */
                $result['rows'][$size_label] =  $normalized_row;
            }
        }


        return $result;
    }



    public static function getSizeChartRequirements($product_id)
    {
        if (empty($product_id)) {
            throw new \Exception(__('Product not found.', 'meliconnect'));
        }

        $template_id = get_post_meta($product_id, 'meliconnect_asoc_template_id', true);

        if (empty($template_id)) {
            throw new \Exception(__('Template not found.', 'meliconnect'));
        }

        $template = Template::getTemplateData($template_id);

        if (empty($template)) {
            throw new \Exception(__('Template data not found.', 'meliconnect'));
        }

        $seller_id = get_post_meta($product_id, 'meliconnect_meli_seller_id', true);

        if (empty($seller_id)) {
            throw new \Exception(__('Seller not found.', 'meliconnect'));
        }

        $seller_data = UserConnection::getUser($seller_id);

        if (empty($seller_data)) {
            throw new \Exception(__('Seller data not found.', 'meliconnect'));
        }

        $category_id = get_post_meta($product_id, 'meliconnect_meli_category_id', true);

        if (empty($category_id)) {
            throw new \Exception(__('Category not found.', 'meliconnect'));
        }

        $meli = new MeliconMeli(
            $seller_data->app_id,
            $seller_data->secret_key,
            $seller_data->access_token
        );

        $category_info = CategoryService::getCategoryInfo(
            $category_id,
            $seller_id
        );

        if (!$category_info) {
            throw new \Exception(
                __('Category not found.', 'meliconnect')
            );
        }

        $domain_id = $category_info['domain_id'];

        if (empty($domain_id)) {
            throw new \Exception(
                __('Category domain not found.', 'meliconnect')
            );
        }

        $required = Template::getTemplateMeta(
            $template_id,
            'rules_grid_template_required',
            []
        );

        $filters = Template::getTemplateMeta(
            $template_id,
            'rules_grid_filter',
            []
        );

        $grid_attrs = array_values(array_unique(array_merge(
            (array) $required,
            (array) $filters
        )));

        /*
        * Plantillas guardadas antes de tener las reglas de la categoría:
        * se generan ahora en lugar de pedir que se actualice el producto.
        */
        if (empty($grid_attrs)) {

            $rules = Template::generateTemplateRulesSnapshot(
                $template_id,
                $category_id,
                $seller_id
            );

            if (is_array($rules)) {

                $required = $rules['grid_template_required'] ?? [];
                $filters  = $rules['grid_filter'] ?? [];

                $grid_attrs = array_values(array_unique(array_merge(
                    $required,
                    $filters
                )));
            }
        }


        if (empty($grid_attrs) || !is_array($grid_attrs)) {
            throw new \Exception(__('No grid attributes configured. Try updating product.', 'meliconnect'));
        }

        $attributes = [];
        $missing_required = [];

        foreach ($grid_attrs as $attribute_id) {

            if (empty($attribute_id)) {
                continue;
            }

            $templateAttr = Template::getTemplateAttributeByIds(
                $template_id,
                $attribute_id
            );

            if (empty($templateAttr->meli_value_id) && empty($templateAttr->meli_value_name)) {
                $templateAttr = SharedTemplate::getDefaultForProductTemplate($template_id, $attribute_id)
                    ?: $templateAttr;
            }

            $isValid = !empty($templateAttr)
                && !empty($templateAttr->meli_attribute_id)
                && (
                    !empty($templateAttr->meli_value_id)
                    || !empty($templateAttr->meli_value_name)
                );

            if (!$isValid) {

                if (in_array($attribute_id, $required, true)) {
                    $missing_required[] = $attribute_id;
                }

                continue;
            }

            $attributes[] = [
                'id' => $templateAttr->meli_attribute_id,
                'name' => $templateAttr->meli_attribute_name,
                'value_id' => $templateAttr->meli_value_id,
                'value_name' => $templateAttr->meli_value_name,
                'value_struct' => null,
                'values' => [
                    [
                        'id' => $templateAttr->meli_value_id,
                        'name' => $templateAttr->meli_value_name,
                        'struct' => null,
                    ]
                ]
            ];
        }

        if (!empty($missing_required)) {
            throw new \Exception(
                sprintf(
                    /* translators: %s: list of Mercado Libre attribute names */
                    __('Missing required attributes for size guide: %s. Add them as product attributes in WooCommerce and update the product.', 'meliconnect'),
                    implode(', ', self::getAttributeNames($missing_required, $category_id, $seller_id))
                )
            );
        }

        /* Helper::logData('Attributes: ' . var_export($attributes, true));
        Helper::logData('Missing required: ' . var_export($missing_required, true));
        Helper::logData('Domain: ' . var_export($domain_id, true)); */

        if (empty($attributes)) {
            throw new \Exception(
                __('At least one valid grid attribute is required to generate size guide.', 'meliconnect')
            );
        }

        return [
            'template_id' => $template_id,
            'seller_data' => $seller_data,
            'meli' => $meli,
            'domain_id' => $domain_id,
            'attributes' => $attributes,
            'missing_attributes' => $missing_required,
        ];
    }


    /**
     * Traduce ids de atributos de ML (ej: GENDER) a su nombre en la categoría
     * (ej: Género). Si no se encuentra, deja el id.
     */
    protected static function getAttributeNames(array $attribute_ids, $category_id, $seller_id): array
    {
        $names = [];

        try {
            foreach ((array) CategoryService::getCategoryAttributes($category_id, $seller_id) as $attribute) {

                $attribute = (array) $attribute;

                if (!empty($attribute['id']) && !empty($attribute['name'])) {
                    $names[$attribute['id']] = $attribute['name'];
                }
            }
        } catch (\Throwable $e) {
            // Si falla la consulta se muestran los ids.
        }

        return array_map(
            function ($id) use ($names) {
                return $names[$id] ?? $id;
            },
            $attribute_ids
        );
    }

    public function fetchTechnicalSpecs($attributes = [])
    {
        //Helper::logData('Domain: ' . var_export($this->domain_id, true));
        //Helper::logData('Attributes to send: ' . json_encode($attributes, JSON_PRETTY_PRINT));

        $this->input_attributes = [];

        foreach ($attributes as $attribute) {
            $this->input_attributes[$attribute['id']] = $attribute;
        }

        $response = $this->meli->post_v2(
            'domains/' . $this->domain_id . '/technical_specs?section=grids',
            ['attributes' => $attributes],
            ['access_token' => $this->seller_data->access_token]
        );

        $this->schema = $response['body'] ?? null;

        /* Helper::logData('domain_id: ' . var_export($this->domain_id , true));
        Helper::logData('seller_data: ' . var_export($this->seller_data->access_token, true));
        Helper::logData('response: ' . var_export($response, true)); */

        return $this;
    }

    public function storeSchema()
    {
        //Helper::logData('Storing schema');

        $group = $this->schema['input']['groups'][0] ?? null;

        $this->wpdb->insert(
            $this->wpdb->prefix . 'meliconnect_size_grids',
            [
                'domain_id' => $this->domain_id,
                'template_id' => $this->template_id,
                'ml_chart_id' => $this->schema['id'] ?? null,
                'ml_group_id' => $group['id'] ?? null,
                'label' => $group['label'] ?? null,
                'product_id' => $this->product_id,
                'raw_schema' => wp_json_encode($this->schema),
                'status' => 'draft',
            ]
        );

        $this->grid = $this->wpdb->insert_id;

        return $this;
    }

    public function deleteDraft()
    {
        //Helper::logData('Deleting draft');
        $grid = $this->wpdb->get_row(
            $this->wpdb->prepare(
                "
                SELECT id
                FROM {$this->wpdb->prefix}meliconnect_size_grids
                WHERE product_id = %d
                /* AND status = 'draft' */
                LIMIT 1
                ",
                $this->product_id
            )
        );

        if (!$grid) {
            return $this;
        }

        $this->wpdb->delete(
            $this->wpdb->prefix . 'meliconnect_size_grid_fields',
            [
                'grid_id' => $grid->id
            ],
            [
                '%d'
            ]
        );

        $this->wpdb->delete(
            $this->wpdb->prefix . 'meliconnect_size_grid_rows',
            [
                'grid_id' => $grid->id
            ],
            [
                '%d'
            ]
        );

        $this->wpdb->delete(
            $this->wpdb->prefix . 'meliconnect_size_grids',
            [
                'id' => $grid->id
            ],
            [
                '%d'
            ]
        );

        return $this;
    }

    public function parseSchema()
    {
        $groups = $this->schema['input']['groups'] ?? [];

        $parsed = [];

        $this->chart_attributes = [];
        $this->row_attributes = [];

        foreach ($groups as $group) {

            foreach ($group['components'] as $component) {

                foreach ($component['components'] as $block) {

                    /*
                 * Campos rango (ej: FOOT_LENGTH + FOOT_LENGTH_TO)
                 */
                    if (
                        $block['component'] === 'LINKED_BY_CONNECTOR_INPUT'
                        && count($block['attributes']) >= 2
                    ) {

                        $from = $block['attributes'][0];
                        $to   = $block['attributes'][1];

                        $tags = $from['tags'] ?? [];

                        $parsed[] = [
                            'id' => $from['id'],
                            'name' => $block['label'],
                            'type' => 'range',
                            'from' => $from['id'],
                            'to' => $to['id'],
                            'required' => in_array('required', $tags, true),
                            'tags' => $tags,
                            'hierarchy' => $from['hierarchy'] ?? null,
                            'value_type' => $from['value_type'] ?? null,
                            'default_unit_id' => $from['default_unit_id'] ?? null,
                            'group' => $this->resolveAttributeGroup($tags),
                        ];

                        continue;
                    }

                    /*
                 * Campos normales
                 */
                    foreach ($block['attributes'] as $attr) {

                        $tags = $attr['tags'] ?? [];

                        // Valor enviado originalmente al consultar la API
                        $input = $this->input_attributes[$attr['id']] ?? [];

                        // Si MercadoLibre no devuelve values, usamos los enviados
                        $values = !empty($attr['values'])
                            ? $attr['values']
                            : ($input['values'] ?? []);

                        $parsed_attribute = [
                            'id' => $attr['id'],
                            'name' => $attr['name'],
                            'values' => $values,
                            'value_id' => $values[0]['id']
                                ?? ($input['value_id'] ?? null),
                            'value_name' => $values[0]['name']
                                ?? ($input['value_name'] ?? null),
                            'component' => $block['component'],
                            'required' => in_array('required', $tags, true),
                            'tags' => $tags,
                            'hierarchy' => $attr['hierarchy'] ?? null,
                            'value_type' => $attr['value_type'] ?? null,
                            'default_unit_id' => $attr['default_unit_id'] ?? null,
                            'group' => $this->resolveAttributeGroup($tags),
                        ];

                        if (($attr['hierarchy'] ?? '') === 'PARENT_PK') {
                            $this->chart_attributes[] = $parsed_attribute;
                        } else {
                            $parsed[] = $parsed_attribute;
                        }
                    }
                }
            }
        }

        $this->row_attributes = $parsed;
        $this->attributes = $parsed;

        $this->attribute_groups = [
            'basic'   => [],
            'body'    => [],
            'garment' => [],
        ];

        foreach ($parsed as $attribute) {

            $group = $attribute['group'] ?? 'basic';

            if (!isset($this->attribute_groups[$group])) {
                $this->attribute_groups[$group] = [];
            }

            $this->attribute_groups[$group][] = $attribute;
        }

        return $this;
    }

    public function persistTemplateSizeChartRelations()
    {
        //Helper::logData('Persisting template size chart relations');

        global $wpdb;

        $table = $wpdb->prefix . 'meliconnect_template_attributes';

        /*
        * Eliminar asociaciones previas
        */
        $wpdb->delete(
            $table,
            [
                'template_id' => $this->template_id,
                'meli_attribute_id' => 'SIZE_GRID_ID',
            ]
        );

        $wpdb->delete(
            $table,
            [
                'template_id' => $this->template_id,
                'meli_attribute_id' => 'SIZE_GRID_ROW_ID',
            ]
        );

        $grid = $wpdb->get_row(
            $wpdb->prepare(
                "
        SELECT *
        FROM {$wpdb->prefix}meliconnect_size_grids
        WHERE id = %d
        ",
                $this->grid
            )
        );

        /*
     * Grid padre
     */
        $wpdb->insert(
            $table,
            [
                'template_id'         => $this->template_id,
                'used_by'             => 'product',
                'used_asoc_id'        => $this->product_id,
                'meli_attribute_id'   => 'SIZE_GRID_ID',
                'meli_attribute_name' => 'Size Grid',
                'meli_value_id'       => $grid->ml_chart_id,
                'meli_value_name'     => $grid->ml_chart_id,
            ]
        );

        /*
        * Rows
        */
        $rows = $wpdb->get_results(
            $wpdb->prepare(
                "
            SELECT *
            FROM {$wpdb->prefix}meliconnect_size_grid_rows
            WHERE grid_id = %d
            ",
                $this->grid
            )
        );

        foreach ($rows as $row) {

            if (empty($row->variation_id)) {
                continue;
            }

            $wpdb->insert(
                $table,
                [
                    'template_id'         => $this->template_id,
                    'used_by'             => 'variation',
                    'used_asoc_id'        => $row->variation_id,
                    'meli_attribute_id'   => 'SIZE_GRID_ROW_ID',
                    'meli_attribute_name' => 'Size Grid Row',
                    'meli_value_id'       => $row->ml_row_id,
                    'meli_value_name'     => $row->size_label,
                ]
            );
        }

        return $this;
    }

    public function storeFields()
    {
        //Helper::logData('Storing fields');
        //Helper::logData('Grid: ' . var_export($this->grid, true));

        if (empty($this->grid)) {
            throw new \Exception(
                __('Grid not initialized.', 'meliconnect')
            );
        }

        $table = $this->wpdb->prefix . 'meliconnect_size_grid_fields';

        foreach ($this->row_attributes as $order => $attribute) {

            $this->wpdb->insert(
                $table,
                [
                    'grid_id'           => $this->grid,
                    'ml_attribute_id'   => $attribute['id'],
                    'label'             => $attribute['name'] ?? null,
                    'component_type'    => $attribute['component'] ?? null,
                    'is_required'       => !empty($attribute['required']) ? 1 : 0,
                    'is_filterable'     => 0,
                    'sort_order'        => $order,
                    'meta'              => wp_json_encode($attribute),
                    'ml_attribute_name' => $attribute['name'] ?? null,
                    'field_group'       => $attribute['group'] ?? null,
                    'field_type'        => $attribute['type'] ?? 'simple',
                ],
                [
                    '%d',
                    '%s',
                    '%s',
                    '%s',
                    '%d',
                    '%d',
                    '%d',
                    '%s',
                    '%s',
                    '%s',
                    '%s',
                ]
            );
        }

        return $this;
    }

    public function storeRows(array $rows)
    {

        //Helper::logData('Rows: ' . var_export($rows, true));

        //Helper::logData('Storing rows');
        if (empty($this->grid)) {
            throw new \Exception(
                __('Grid not initialized.', 'meliconnect')
            );
        }

        $table = $this->wpdb->prefix . 'meliconnect_size_grid_rows';

        $sort_order = 0;


        //Helper::logData('Rows: ' . var_export($rows, true));

        foreach ($rows as $row) {

            $size_label = $row['SIZE'] ?? '';

            $variation_ids = $row['variation_ids'] ?? [];

            $ml_row_id = $row['ml_row_id'] ?? null;

            $this->wpdb->insert(
                $table,
                [
                    'grid_id'      => $this->grid,
                    'variation_ids' => wp_json_encode($variation_ids),
                    'ml_row_id'    => $ml_row_id,
                    'size_label'   => $size_label,
                    'data'         => wp_json_encode($row),
                    'sort_order'   => $sort_order++,
                ],
                [
                    '%d',
                    '%s',
                    '%s',
                    '%s',
                    '%s',
                    '%d',
                ]
            );
        }

        return $this;
    }

    public function syncRowsFromResponse(array $response)
    {
        if (
            empty($response['body']['rows'])
            || empty($this->grid)
        ) {
            return $this;
        }

        $table = $this->wpdb->prefix . 'meliconnect_size_grid_rows';

        foreach ($response['body']['rows'] as $row) {

            if (empty($row['id'])) {
                continue;
            }

            $size_label = self::getSizeFromMeliRow($row);

            if (empty($size_label)) {
                continue;
            }

            $this->wpdb->update(
                $table,
                [
                    'ml_row_id' => $row['id'],
                ],
                [
                    'grid_id'    => $this->grid,
                    'size_label' => $size_label,
                ],
                [
                    '%s',
                ],
                [
                    '%d',
                    '%s',
                ]
            );
        }

        return $this;
    }

    public function getChartAttributes()
    {
        return $this->chart_attributes;
    }

    public function getRowAttributes()
    {

        return $this->row_attributes;
    }

    public static function getSizeFromMeliRow(array $row): ?string
    {
        foreach ($row['attributes'] as $attribute) {

            if (
                $attribute['id'] === 'SIZE'
                && !empty($attribute['values'][0]['name'])
            ) {
                return (string) $attribute['values'][0]['name'];
            }
        }

        return null;
    }


    protected function resolveAttributeGroup(array $tags)
    {
        if (in_array('BODY_MEASURE', $tags, true)) {
            return 'body';
        }

        if (in_array('CLOTHING_MEASURE', $tags, true)) {
            return 'garment';
        }

        return 'basic';
    }

    public function getAttributeGroups()
    {
        return $this->attribute_groups;
    }

    public function getTableHtml(
        $product_id,
        array $prefilled_data = []
    ) {
        ob_start();


        $this->renderTable(
            $product_id,
            $prefilled_data
        );

        return ob_get_clean();
    }

    protected function getGridIdByProductId($productId)
    {
        global $wpdb;

        $table = $wpdb->prefix . 'meliconnect_size_grids';

        return $wpdb->get_var(
            $wpdb->prepare(
                "
            SELECT id
            FROM {$table}
            WHERE product_id = %d
            LIMIT 1
            ",
                $productId
            )
        );
    }


    public function renderTable(
        int $product_id,
        array $prefilled_data = []
    ) {
        $product = wc_get_product($product_id);

        if (
            !$product
        ) {
            return;
        }

        $grid_id = $this->getGridIdByProductId($product_id);


        $grouped_variations = [];

        /*
     * Variaciones ya asociadas a filas de la guía
     */
        $variationMap = [];

        if (!empty($grid_id)) {

            $table = $this->wpdb->prefix . 'meliconnect_size_grid_rows';

            $rows = $this->wpdb->get_results(
                $this->wpdb->prepare(
                    "
                SELECT *
                FROM {$table}
                WHERE grid_id = %d
                ORDER BY sort_order ASC, id ASC
                ",
                    $grid_id
                )
            );

            foreach ($rows as $row) {

                $variationIds = json_decode(
                    $row->variation_ids,
                    true
                ) ?: [];

                $rowData = json_decode(
                    $row->data,
                    true
                ) ?: [];

                foreach ($variationIds as $variationId) {

                    $variationMap[$variationId] = [
                        'size'      => $row->size_label,
                        'row'       => $rowData,
                        'ml_row_id' => $row->ml_row_id,
                    ];
                }
            }
        }

        /*
     * Fallback para productos que todavía
     * no tienen guía creada: se precarga con
     * las medidas de la tienda (Nova o filtro)
     * y la tabla de referencia del cuerpo.
     */
        $chart_gender = (string) ($this->getDefaultChartValues()['GENDER'] ?? '');

        foreach ($product->get_children() as $variation_id) {

            $variation = wc_get_product($variation_id);

            if (!$variation) {
                continue;
            }

            /*
         * Primero buscamos la asociación en la tabla
         */
            if (isset($variationMap[$variation_id])) {

                $size = $variationMap[$variation_id]['size'];

                $rowValues = $variationMap[$variation_id]['row'];
            } else {

                /*
             * Si no existe usamos el atributo WooCommerce
             */
                $size = SizeChartAutoService::getVariationSizeLabel(
                    $variation,
                    $product
                );

                $rowValues =
                    $prefilled_data['rows'][$size]
                    ?? SizeChartAutoService::buildPrefillRow(
                        $size,
                        SizeChartAutoService::getMeasures(
                            $product_id,
                            [$size],
                            $chart_gender
                        ),
                        $this->getRowAttributes()
                    );
            }

            if (empty($size)) {
                $size = __('Without Size', 'meliconnect');
            }

            if (!isset($grouped_variations[$size])) {

                $grouped_variations[$size] = [
                    'size'          => $size,
                    'variation_ids' => [],
                    'row_values'    => $rowValues,
                ];
            }

            $grouped_variations[$size]['variation_ids'][] = $variation_id;
        }

        $view_data = [
            'attribute_groups'   => $this->getAttributeGroups(),
            'grouped_variations' => $grouped_variations,
            'product_id'         => $product_id,
            'grid_id'            => $grid_id,
            'row_attributes'     => $this->getRowAttributes(),
            'chart_attributes'   => $this->getChartAttributes(),
            'chart_values'       => $prefilled_data['chart_attributes'] ?? [],
            'row_values'         => $prefilled_data['rows'] ?? [],
        ];

        if (empty($view_data['chart_values'])) {
            $view_data['chart_values'] =
                $this->getDefaultChartValues();
        }

        Helper::load_partial(
            'includes/Core/Views/Partials/SizeGuide/meliconnect_size_chart_table.php',
            $view_data
        );
    }

    public function getDefaultChartValues()
    {
        $values = [];

        foreach ($this->chart_attributes as $attribute) {

            $template_attribute = Template::getTemplateAttributeByIds(
                $this->template_id,
                $attribute['id']
            );

            if (empty($template_attribute->meli_value_name)) {
                $template_attribute = SharedTemplate::getDefaultForProductTemplate($this->template_id, $attribute['id'])
                    ?: $template_attribute;
            }


            if (!$template_attribute) {
                continue;
            }

            $values[$attribute['id']] = $template_attribute->meli_value_name ?? '';
        }

        return $values;
    }




    public function getRenderableAttributes()
    {
        return array_filter(
            $this->attributes,
            function ($attribute) {

                $tags = $attribute['tags'];

                return
                    in_array('grid_template_required', $tags)
                    || in_array('allow_variations', $tags)
                    || in_array('variation_attribute', $tags)
                    || in_array('BODY_MEASURE', $tags)
                    || in_array('CLOTHING_MEASURE', $tags);
            }
        );
    }

    public function getFormStructure()
    {
        return $this->attributes;
    }

    public function setUserInput(array $input)
    {
        $this->rows = $input;
        return $this;
    }

    public function buildRows()
    {
        $rows = [];

        foreach ($this->rows as $row) {

            if (empty($row['SIZE'])) {
                continue;
            }

            $rows[] = [
                'SIZE' => strtoupper($row['SIZE']),
                'CHEST_CIRCUMFERENCE' => $row['CHEST_CIRCUMFERENCE'] ?? null,
                'WAIST_CIRCUMFERENCE' => $row['WAIST_CIRCUMFERENCE'] ?? null,
                'HIP_CIRCUMFERENCE' => $row['HIP_CIRCUMFERENCE'] ?? null,
            ];
        }

        $this->rows = $rows;

        return $this;
    }

    private function formatValue($value, array $attribute)
    {
        $value = trim((string) $value);

        if (
            !empty($attribute['default_unit_id'])
            && $value !== ''
        ) {
            $value .= ' ' . $attribute['default_unit_id'];
        }

        return $value;
    }

    public function buildRowsToCreate(
        array $rows
    ) {
        $payload_rows = [];

        foreach ($rows as $variation_id => $row) {

            $attributes = [];

            foreach ($this->row_attributes as $attribute) {

                /*
             * Rango
             */
                if (
                    isset($attribute['type'])
                    && $attribute['type'] === 'range'
                ) {

                    $from =
                        $row[$attribute['from']]
                        ?? null;

                    $to =
                        $row[$attribute['to']]
                        ?? null;

                    if (
                        $from === null
                        && $to === null
                    ) {
                        continue;
                    }

                    if ($from !== null && $from !== '') {

                        $attributes[] = [
                            'id' => $attribute['from'],
                            'values' => [
                                [
                                    'name' => $this->formatValue($from, $attribute)
                                ]
                            ]
                        ];
                    }

                    if ($to !== null && $to !== '') {

                        $attributes[] = [
                            'id' => $attribute['to'],
                            'values' => [
                                [
                                    'name' => $this->formatValue($to, $attribute)
                                ]
                            ]
                        ];
                    }

                    continue;
                }

                /*
             * Campo simple
             */
                $value = $row[$attribute['id']] ?? null;

                if ($value === null || $value === '') {
                    continue;
                }

                if (!empty($attribute['values'])) {

                    $attributes[] = [
                        'id' => $attribute['id'],
                        'values' => [
                            [
                                'id' => $this->formatValue($value, $attribute)
                            ]
                        ]
                    ];
                } else {

                    $attributes[] = [
                        'id' => $attribute['id'],
                        'values' => [
                            [
                                'name' => $this->formatValue($value, $attribute)
                            ]
                        ]
                    ];
                }
            }

            if (empty($attributes)) {
                continue;
            }

            $this->row_mapping[] = $variation_id;

            $payload_rows[] = [
                'attributes' => $attributes
            ];
        }

        return $payload_rows;
    }


    public function buildPayload(
        string $site_id,
        string $domain_id,
        array $chart_attributes,
        array $rows,
    ): array {
        $clean_domain_id = preg_replace(
            '/^' . preg_quote($site_id, '/') . '-/',
            '',
            $domain_id
        );


        return [
            'site_id'    => $site_id,
            'domain_id'  => $clean_domain_id,

            'names' => [
                $site_id => sprintf('Guía de talles %s %s', $this->product_id, date('YmdHis')),
            ],

            'attributes' => $this->buildChartAttributes(
                $chart_attributes
            ),

            'rows' => $this->buildRowsToCreate(
                $rows
            ),
        ];
    }

    public function buildChartAttributes(array $chart_attributes)
    {
        $attributes = [];

        foreach ($this->chart_attributes as $attribute) {

            $value = $chart_attributes[$attribute['id']] ?? null;

            if ($value === null || $value === '') {
                continue;
            }

            $attributes[] = [
                'id' => $attribute['id'],
                'values' => [
                    [
                        'name' => (string) $value,
                    ],
                ],
            ];
        }

        return $attributes;
    }



    /* Used in import process listing to import existing size chart */

    public static function buildFromProduct(int $product_id): self
    {
        $requirements = self::getSizeChartRequirements($product_id);

        return new self(
            $product_id,
            $requirements['meli'],
            $requirements['seller_data'],
            $requirements['domain_id'],
            $requirements['template_id']
        );
    }

    public function importFromListing(\stdClass $meliListingData): bool
    {
        $chartId = $this->getListingAttribute(
            $meliListingData->attributes ?? [],
            'SIZE_GRID_ID'
        );

        if (!$chartId) {
            return false;
        }

        // Descargo la guía existente
        $chart = $this->getChart($chartId);

        if (empty($chart)) {
            throw new \Exception(
                __('Unable to download size chart.', 'meliconnect')
            );
        }

        // Convierto las filas al formato del formulario
        $form = $this->normalizeChartResponseForForm($chart);

        // Obtengo el schema correcto desde technical_specs
        $requirements = self::getSizeChartRequirements($this->product_id);

        $this
            ->fetchTechnicalSpecs($requirements['attributes'])
            ->deleteDraft()
            ->storeSchema()
            ->parseSchema()
            ->storeFields()
            ->storeRows($form['rows'])
            ->markAsActive($chartId);

        update_post_meta(
            $this->product_id,
            '_meliconnect_size_chart_id',
            $chartId
        );

        /* self::syncTemplateAttributesFromSizeGrid(
            $this->product_id
        ); */

        return true;
    }

    public function mapProductVariationsToSizeChart($wooProduct)
    {
        Helper::logData('Mapping size chart variations');

        if (empty($wooProduct['variations'])) {
            return;
        }

        foreach ($wooProduct['variations'] as $variation) {

            $meliVariationId = $variation['variation_id'] ?? null;

            if (!$meliVariationId) {
                Helper::logData(
                    "No meli variation id for variation"
                );
                continue;
            }


            $wooVariationId = $this->getWooVariationIdByMeliId(
                $meliVariationId
            );


            if (!$wooVariationId) {

                Helper::logData(
                    "Woo variation not found for {$meliVariationId}"
                );

                continue;
            }


            $sizeGridRowId = null;

            if (!empty($variation['non_variable_attrs'])) {

                foreach ($variation['non_variable_attrs'] as $attr) {

                    if ($attr['id'] === 'SIZE_GRID_ROW_ID') {
                        $sizeGridRowId = $attr['value_name'];
                        break;
                    }
                }
            }


            if (!$sizeGridRowId) {
                Helper::logData(
                    "No SIZE_GRID_ROW_ID for variation {$wooVariationId}"
                );
                continue;
            }


            Helper::logData(
                "Variation {$wooVariationId} -> Row {$sizeGridRowId}"
            );


            $this->attachVariationToRow(
                (int) $wooVariationId,
                $sizeGridRowId
            );
        }
    }

    protected function attachVariationToRow(
        int $variationId,
        string $mlRowId
    ) {

        $table = $this->wpdb->prefix . 'meliconnect_size_grid_rows';


        $row = $this->wpdb->get_row(
            $this->wpdb->prepare(
                "SELECT *
             FROM {$table}
             WHERE ml_row_id = %s",
                $mlRowId
            )
        );


        if (!$row) {

            Helper::logData(
                "Size chart row not found: {$mlRowId}"
            );

            return;
        }


        $variationIds = json_decode(
            $row->variation_ids,
            true
        ) ?: [];


        if (!in_array($variationId, $variationIds, true)) {

            $variationIds[] = $variationId;
        }


        $this->wpdb->update(
            $table,
            [
                'variation_ids' => wp_json_encode($variationIds)
            ],
            [
                'id' => $row->id
            ]
        );


        Helper::logData(
            "Variation {$variationId} attached to row {$mlRowId}"
        );
    }

    protected function getWooVariationIdByMeliId(string $meliVariationId)
    {
        $args = [
            'post_type'      => 'product_variation',
            'post_status'    => 'any',
            'posts_per_page' => 1,
            'fields'         => 'ids',
            'meta_query'     => [
                [
                    'key'     => 'meliconnect_meli_asoc_variation_id',
                    'value'   => $meliVariationId,
                    'compare' => '='
                ]
            ]
        ];

        $variations = get_posts($args);

        return !empty($variations)
            ? (int) $variations[0]
            : null;
    }

    private function getListingAttribute(array $attributes, string $attributeId): ?string
    {
        foreach ($attributes as $attribute) {

            if (($attribute->id ?? '') !== $attributeId) {
                continue;
            }

            return $attribute->value_name
                ?? ($attribute->values[0]->name ?? null);
        }

        return null;
    }


    public function getChart(string $chartId)
    {
        $response = $this->meli->get(
            'catalog/charts/' . $chartId,
            [
                'access_token' => $this->seller_data->access_token
            ]
        );

        return $response['body'] ?? [];
    }

    /* To send to hub in export */
    public static function getProductSizeChartData($product_id)
    {
        global $wpdb;

        $grid = $wpdb->get_row(
            $wpdb->prepare(
                "
            SELECT *
            FROM {$wpdb->prefix}meliconnect_size_grids
            WHERE product_id = %d
            AND status = 'active'
            LIMIT 1
            ",
                $product_id
            ),
            ARRAY_A
        );

        if (!$grid || empty($grid['ml_chart_id'])) {
            return null;
        }


        $rows = $wpdb->get_results(
            $wpdb->prepare(
                "
            SELECT *
            FROM {$wpdb->prefix}meliconnect_size_grid_rows
            WHERE grid_id = %d
            ",
                $grid['id']
            ),
            ARRAY_A
        );


        $variation_rows = [];

        foreach ($rows as $row) {

            $variation_ids = json_decode(
                $row['variation_ids'],
                true
            ) ?: [];


            foreach ($variation_ids as $variation_id) {

                $variation_rows[$variation_id] = [
                    'SIZE_GRID_ROW_ID' => $row['ml_row_id'],
                    'SIZE'             => $row['size_label'],
                ];
            }
        }


        return [
            'SIZE_GRID_ID' => $grid['ml_chart_id'],
            'variations'   => $variation_rows,
        ];
    }
}
