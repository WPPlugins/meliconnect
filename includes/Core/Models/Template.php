<?php

namespace Meliconnect\Meliconnect\Core\Models;

if (! defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

use Meliconnect\Meliconnect\Core\Helpers\Helper;
use Meliconnect\Meliconnect\Core\Helpers\MeliconMeli;
use Meliconnect\Meliconnect\Core\Services\TemplateAttributeMatcherService;
use Meliconnect\Meliconnect\Core\Services\CategoryService;

class Template
{

    private static $table_name;

    // shipping_mode, free_shipping, has_free_shipping_mandatory, logistic_type, store_pick_up, local_pick_up, warranty_type, warranty_time

    private static $template_listing_metas = array(
        'site_id',
        'permalink',
        'user_product_id',
        'family_name',
        'official_store_id',
        'currency_id',
        'shipping_method',
        'tags',
        'warranty',
        'catalog_domain',
        'catalog_listing',
        'catalog_product_id',
        'domain_id',
        'inventory_id',
        'manufacturing_time',
        'condition',
        'listing_type_id',
        'sale_terms',
        'manufacturing_time_unit',
        'warranty_type',
        'warranty_time',
        'warranty_time_unit',
        'buying_mode',
        'status',
        'local_pick_up',
        'free_shipping',
        'buying_mode',
    );

    private static $template_custom_metas = array(
        'price_create_method'   => 'regular_price',
        'price_operand'         => null,
        'price_amount'          => null,
        'price_type'            => null,
        'stock_operand'         => null,
        'stock_amount'          => null,
        'stock_type'            => null,
        'has_sync'              => 1,
        'has_multiple_products' => 0,
        'title_structure'       => null,
        'description_structure' => null,
    );

    // Metas that will be deleted and updated when user saves post
    public static $template_woo_post_metas = array(
        'currency_id',
        'manufacturing_time',
        'condition',
        'listing_type_id',
        'manufacturing_time_unit',
        'warranty_type',
        'warranty_time',
        'warranty_time_unit',
        'buying_mode',
        'catalog_listing',
        'status',
        'official_store_id',
    );

    // Este método se llama automáticamente cuando se accede por primera vez a la clase
    public static function init()
    {
        global $wpdb;

        self::$table_name = $wpdb->prefix . 'meliconnect_templates';
    }

    public static function resetSellerSelection($woo_product_id)
    {
        $template_id = get_post_meta(
            $woo_product_id,
            'meliconnect_asoc_template_id',
            true
        );



        if (empty($template_id)) {
            return false;
        }

        Template::deleteTemplate($template_id, $woo_product_id);

        Helper::clearProductMeta($woo_product_id);
        Helper::clearVariationMeta($woo_product_id);

        return true;
    }



    public static function createUpdateProductTemplateFromPost($template_post_data, $woo_product_id, $woo_product_title)
    {

        /* Helper::logData('createUpdateProductTemplateFromPost');
        Helper::logData($template_post_data);

        wp_die(json_encode($template_post_data, JSON_PRETTY_PRINT)); */


        $category_tree = $template_post_data['subcategory_tree'] ?? '';

        $product = wc_get_product($woo_product_id);

        $template_owner_id = $woo_product_id;

        if ($product && $product->is_type('variation')) {
            $template_owner_id = $product->get_parent_id();
        }

        $data = array(
            'used_by'            => 'product',
            'used_asoc_id'       => $template_owner_id,
            'template_parent_id' => null,
            'seller_meli_id'     => $template_post_data['seller_meli_id'],
            'name'               => $woo_product_title,
            'short_description'  => esc_html__(
                'Template generated from WooCommerce product',
                'meliconnect'
            ),
            'category_id'        => $template_post_data['category_id'],
            'category_name'      => $template_post_data['category_name'],
            'category_path'      => stripslashes($category_tree),
            'channels'           => $template_post_data['channels'],
            'status'             => 1,
        );

        $template_id = self::createUpdateTemplate($data);

        if (!$template_id) {
            return false;
        }

        self::addCheckboxesValuesToRequest(
            $template_post_data['meta']
        );

        self::addCurrentTemplateMetasToRequest(
            $template_id,
            $template_post_data['meta']
        );

        /**
         * Construye todos los atributos normalizados
         */
        $matched_attributes = TemplateAttributeMatcherService::buildFromPostData($template_post_data);

        //Helper::logData('matched_attributes: ' . var_export($matched_attributes, true));

        return self::persistTemplate(
            $template_id,
            $template_post_data['category_id'],
            $template_post_data['seller_meli_id'],
            function () use ($template_id, $template_post_data) {

                self::createTemplateMetasFromPost(
                    $template_id,
                    $template_post_data['meta']
                );
            },
            function () use (
                $template_id,
                $template_owner_id,
                $matched_attributes
            ) {

                self::persistTemplateAttributes(
                    $template_id,
                    $template_owner_id,
                    $matched_attributes
                );
            },
            $template_post_data['meta'],
            $woo_product_id
        );
    }

    /**
     * @param array|null $attributes atributos de la categoría ya consultados
     *                               (para no pedirlos a ML de nuevo en procesos masivos).
     */
    public static function generateTemplateRulesSnapshot($template_id, $meli_category_id, $seller_id, $attributes = null)
    {
        if (empty($meli_category_id)) {
            throw new \Exception('Category ID is required');
        }

        $seller_data = UserConnection::getUser($seller_id);

        //Helper::logData("seller_data: " . var_export($seller_data, true));

        if (! $seller_data) {
            return false;
        }

        // Crear instancia de MeliconMeli
        if ($attributes === null) {
            $attributes = CategoryService::getCategoryAttributes(
                $meli_category_id,
                $seller_id
            );
        }

        //Helper::logData("Attributes: " . var_export($attributes, true));

        if (empty($attributes)) {
            return false;
        }

        $rules = [
            'grid_filter'            => [],
            'grid_template_required' => [],
            'catalog_required'       => [],
            'allow_variations'       => [],
            'conditional_required'   => [],
            'required'               => [],
            'variation_attribute'    => [],
        ];

        foreach ($attributes as $attr) {

            if (is_object($attr)) {
                $attr = json_decode(
                    json_encode($attr),
                    true
                );
            }

            $id = $attr['id'] ?? null;
            $tags = $attr['tags'] ?? [];

            if (!$id) {
                continue;
            }

            if (!empty($tags['grid_filter'])) {
                $rules['grid_filter'][] = $id;
            }

            if (!empty($tags['grid_template_required'])) {
                $rules['grid_template_required'][] = $id;
            }

            if (!empty($tags['required'])) {
                $rules['required'][] = $id;
            }

            if (!empty($tags['catalog_required']) || !empty($tags['required'])) {
                $rules['catalog_required'][] = $id;
            }

            if (!empty($tags['allow_variations'])) {
                $rules['allow_variations'][] = $id;
            }

            if (!empty($tags['variation_attribute'])) {
                $rules['variation_attribute'][] = $id;
            }

            if (!empty($tags['conditional_required'])) {
                $rules['conditional_required'][] = $id;
            }
        }

        foreach ($rules as $k => $v) {
            $rules[$k] = array_values(array_unique($v));
        }

        self::createTemplateMeta($template_id, 'template_rules_snapshot', $rules);

        foreach ($rules as $key => $value) {
            self::createTemplateMeta($template_id, 'rules_' . $key, $value);
        }

        return $rules;
    }

    public static function getTemplateRulesSnapshot($template_id)
    {
        return [
            'allow_variations' => self::getTemplateMeta($template_id, 'rules_allow_variations', []),
            'variation_attribute' => self::getTemplateMeta($template_id, 'rules_variation_attribute', []),
            'grid_template_required' => self::getTemplateMeta($template_id, 'rules_grid_template_required', []),
            'required' => self::getTemplateMeta($template_id, 'rules_required', []),
        ];
    }

    private static function shouldSkipCustomAttribute(
        array $decodedAttr,
        $customAttributeId,
        &$customAssigned,
        $belongsToVariation
    ) {
        if (
            empty($decodedAttr['meli']['custom_attribute']) ||
            !$belongsToVariation
        ) {
            return false;
        }

        if (!empty($customAttributeId)) {
            return (int)$decodedAttr['woo']['attribute_id'] !== (int)$customAttributeId;
        }

        if ($customAssigned) {
            return true;
        }

        $customAssigned = true;

        return false;
    }



    public static function persistTemplateAttributes($template_id, $template_owner_id, array $attributes)
    {
        global $wpdb;

        $table_name = $wpdb->prefix . 'meliconnect_template_attributes';

        if (empty($attributes)) {
            return false;
        }


        $parent_product = wc_get_product($template_owner_id);

        $rules = self::getTemplateRulesSnapshot($template_id);

        $customAttributeId = Template::getTemplateMeta(
            $template_id,
            'custom_attribute_id',
            null
        );

        $customVariationAssigned = false;

        foreach ($attributes as $key => $decoded_attr) {



            $is_custom_attribute = !empty($decoded_attr['meli']['custom_attribute']);


            if (empty($decoded_attr)) {
                //not matched attributes are empty
                continue;
            }


            Helper::logData(
                '[WOO ATTRIBUTE] ' .
                    wp_json_encode($decoded_attr['woo']),
                'template-attrs'
            );

            Helper::logData(
                '[MELI ATTRIBUTE] ' .
                    wp_json_encode($decoded_attr['meli']),
                'template-attrs'
            );

            $woo_taxonomy_slug = $decoded_attr['woo']['name'];

            $meli_attribute_id = $decoded_attr['meli']['id'];

            if ($is_custom_attribute) {

                $allow_variations = true;
                $variation_attribute = false;
                $grid_template_required = false;
                $required = false;
            } else {
                $allow_variations = in_array(
                    $meli_attribute_id,
                    $rules['allow_variations'],
                    true
                );
                $variation_attribute = in_array(
                    $meli_attribute_id,
                    $rules['variation_attribute'],
                    true
                );

                $grid_template_required = in_array(
                    $meli_attribute_id,
                    $rules['grid_template_required'],
                    true
                );

                $required = in_array(
                    $meli_attribute_id,
                    $rules['required'],
                    true
                );
            }



            $belongs_to_variation = $allow_variations || $variation_attribute;

            /*
            |--------------------------------------------------------------------------
            | Sólo permitir un atributo custom para variaciones
            |--------------------------------------------------------------------------
            */
            if (
                $is_custom_attribute &&
                $belongs_to_variation &&
                $parent_product &&
                $parent_product->is_type('variable')
            ) {


                // Si el template ya tiene uno elegido
                if (!empty($customAttributeId)) {

                    if ((int)$decoded_attr['woo']['attribute_id'] !== (int)$customAttributeId) {
                        continue;
                    }
                } else {

                    // Si no hay uno elegido, tomar solamente el primero
                    if ($customVariationAssigned) {
                        continue;
                    }

                    $customVariationAssigned = true;
                }
            }

            Helper::logData(
                '[ATTRIBUTE] ' .
                    wp_json_encode([
                        'meli_attribute' => $decoded_attr['meli']['id'],
                        'woo_attribute'  => $decoded_attr['woo']['name'],
                        'attribute_id'   => $decoded_attr['woo']['attribute_id'],
                        'allow_variations' => $allow_variations,
                        'grid_template_required_tag' => $grid_template_required,
                        'variation_attribute' => $variation_attribute,
                    ]),
                'template-attrs'
            );

            /*
            |--------------------------------------------------------------------------
            | VARIATION ATTRIBUTES
            |--------------------------------------------------------------------------
            */
            if (
                $belongs_to_variation &&
                $parent_product &&
                $parent_product->is_type('variable')
            ) {

                foreach ($parent_product->get_children() as $woo_variation_id) {



                    $variation = wc_get_product($woo_variation_id);

                    if (!$variation) {
                        continue;
                    }

                    Helper::logData([
                        'variation_id' => $woo_variation_id,
                        'attributes'   => wc_get_product($woo_variation_id)->get_attributes()
                    ], 'template-attrs');

                    Helper::logData(
                        '--------------- VARIATION ATTRIBUTES',
                        'template-attrs'
                    );

                    Helper::logData(
                        wp_json_encode($decoded_attr, JSON_PRETTY_PRINT),
                        'template-attrs'
                    );

                    $value_data = self::getMeliOrWooValue(
                        $decoded_attr,
                        $woo_variation_id
                    );

                    $attribute_id = $is_custom_attribute
                        ? null
                        : ($decoded_attr['meli']['id'] ?? null);

                    $attribute_name = $is_custom_attribute ? null : ($decoded_attr['meli']['name'] ?? null);
                    $custom_attribute_name = $is_custom_attribute ? ($decoded_attr['meli']['name'] ?? null) : null;

                    $wpdb->insert(
                        $table_name,
                        [
                            'template_id'             => $template_id,
                            'used_by'                 => 'variation',
                            'used_asoc_id'            => $woo_variation_id,
                            'meli_variation_id'       => null,
                            'meli_attribute_id'       => $attribute_id,
                            'meli_attribute_name'     => $attribute_name,
                            'meli_value_id'           => $value_data['meli_value_id'] ?? null,
                            'meli_value_name'         => $value_data['meli_value_name'] ?? null,
                            'meli_value_type'         => $decoded_attr['meli']['value_type'] ?? null,
                            'woo_attribute_id'        => $decoded_attr['woo']['attribute_id'] ?? null,
                            'product_parent_id'       => $template_owner_id,
                            'allow_variations_tag'    => $allow_variations ? 1 : 0,
                            'variation_attribute_tag' => $variation_attribute ? 1 : 0,
                            'grid_template_required_tag'  => $grid_template_required ? 1 : 0,
                            'custom_attribute_name'   => $custom_attribute_name,
                            'is_custom_attribute'     => $is_custom_attribute ? 1 : 0,
                            'required_tag'            => $required ? 1 : 0,
                            'not_apply'               => 0,
                        ]
                    );
                }

                continue;
            }

            /*
            |--------------------------------------------------------------------------
            | PRODUCT ATTRIBUTES
            |--------------------------------------------------------------------------
            */

            Helper::logData('--------------- PRODUCT ATTRIBUTES', 'template-attrs');
            /* Helper::logData(
                wp_json_encode($decoded_attr, JSON_PRETTY_PRINT),
                'template-attrs'
            ); */
            $value_data = self::getMeliOrWooValue(
                $decoded_attr,
                $template_owner_id
            );

            Helper::logData(
                '[INSERT PRODUCT] ' .
                    wp_json_encode([
                        'meli_attribute' => $decoded_attr['meli']['id'],
                        'value' => $value_data,
                    ]),
                'template-attrs'
            );

            $wpdb->insert(
                $table_name,
                [
                    'template_id'             => $template_id,
                    'used_by'                 => 'product',
                    'used_asoc_id'            => $template_owner_id,
                    'meli_variation_id'       => null,
                    'meli_attribute_id'       => $decoded_attr['meli']['id'] ?? null,
                    'meli_attribute_name'     => $decoded_attr['meli']['name'] ?? null,
                    'meli_value_id'           => $value_data['meli_value_id'] ?? null,
                    'meli_value_name'         => $value_data['meli_value_name'] ?? null,
                    'meli_value_type'         => $decoded_attr['meli']['value_type'] ?? null,
                    'woo_attribute_id'        => $decoded_attr['woo']['attribute_id'] ?? null,
                    'product_parent_id'       => 0,
                    'allow_variations_tag'    => $allow_variations ? 1 : 0,
                    'variation_attribute_tag' => $variation_attribute ? 1 : 0,
                    'required_tag' => $required ? 1 : 0,
                    'grid_template_required_tag'  => $grid_template_required ? 1 : 0,
                    'not_apply'               => 0,
                ]
            );
        }

        return true;
    }

    public static function deleteTemplateAttributes(
        $template_id,
        $used_by = 'product',
        $used_asoc_id = null
    ) {

        global $wpdb;

        $table = $wpdb->prefix . 'meliconnect_template_attributes';

        $where = [
            'template_id' => $template_id,
            'used_by'     => $used_by,
        ];

        $format = [
            '%d',
            '%s',
        ];

        if ($used_asoc_id !== null) {
            $where['used_asoc_id'] = $used_asoc_id;
            $format[] = '%d';
        }

        return $wpdb->delete(
            $table,
            $where,
            $format
        );
    }

    public static function getMeliOrWooValue($decoded_attr, $product_id)
    {
        $product = wc_get_product($product_id);

        if (!$product) {

            Helper::logData(
                '[ERROR] Product not found: ' . $product_id,
                'template-attrs'
            );

            return [
                'meli_value_id'   => null,
                'meli_value_name' => null,
            ];
        }

        $woo_attribute_name = $decoded_attr['woo']['name'] ?? '';

        Helper::logData(
            sprintf(
                '[START] product=%s type=%s attribute=%s meli_attr=%s',
                $product_id,
                $product->get_type(),
                $woo_attribute_name,
                $decoded_attr['meli']['id'] ?? ''
            ),
            'template-attrs'
        );

        $woo_value = null;

        /*
    |--------------------------------------------------------------------------
    | PRODUCTO SIMPLE O PADRE VARIABLE
    |--------------------------------------------------------------------------
    | Ya tenemos el valor desde el matcher.
    */
        if (!$product->is_type('variation')) {

            if (!empty($decoded_attr['woo']['values'])) {

                $woo_value = reset($decoded_attr['woo']['values']);

                Helper::logData(
                    '[MATCH VALUE] ' . wp_json_encode($woo_value),
                    'template-attrs'
                );
            }
        }

        /*
    |--------------------------------------------------------------------------
    | VARIACIONES
    |--------------------------------------------------------------------------
    | Cada variación tiene su propio valor.
    */ else {

            $variation_attributes = $product->get_attributes();

            Helper::logData(
                '[VARIATION ATTRS] ' .
                    wp_json_encode($variation_attributes),
                'template-attrs'
            );

            $possible_keys = [
                sanitize_title($woo_attribute_name),
                'pa_' . sanitize_title($woo_attribute_name),
            ];

            foreach ($possible_keys as $key) {

                if (
                    isset($variation_attributes[$key]) &&
                    $variation_attributes[$key] !== ''
                ) {

                    $woo_value = $variation_attributes[$key];

                    Helper::logData(
                        '[VARIATION MATCH] ' .
                            $key .
                            ' => ' .
                            $woo_value,
                        'template-attrs'
                    );

                    break;
                }
            }
        }

        Helper::logData(
            '[FINAL WOO VALUE] ' .
                wp_json_encode($woo_value),
            'template-attrs'
        );

        /*
    |--------------------------------------------------------------------------
    | CUSTOM ATTRIBUTE
    |--------------------------------------------------------------------------
    */

        if (!empty($decoded_attr['meli']['custom_attribute'])) {

            return [
                'meli_value_id'   => null,
                'meli_value_name' => $woo_value,
            ];
        }

        /*
    |--------------------------------------------------------------------------
    | Buscar el VALUE_ID correspondiente en Mercado Libre
    |--------------------------------------------------------------------------
    */

        if (
            !empty($woo_value) &&
            !empty($decoded_attr['meli']['values'])
        ) {

            foreach ($decoded_attr['meli']['values'] as $meli_value) {

                $meli_name = is_array($meli_value)
                    ? ($meli_value['name'] ?? '')
                    : ($meli_value->name ?? '');

                if (
                    strcasecmp(
                        trim((string) $woo_value),
                        trim((string) $meli_name)
                    ) === 0
                ) {

                    Helper::logData(
                        '[MATCH FOUND] ' .
                            wp_json_encode($meli_value),
                        'template-attrs'
                    );

                    return [
                        'meli_value_id' => is_array($meli_value)
                            ? ($meli_value['id'] ?? null)
                            : ($meli_value->id ?? null),

                        'meli_value_name' => $meli_name,
                    ];
                }
            }
        }

        Helper::logData(
            '[NO MATCH] Using Woo value: ' .
                wp_json_encode($woo_value),
            'template-attrs'
        );

        return [
            'meli_value_id'   => null,
            'meli_value_name' => $woo_value,
        ];
    }

    public static function getProductAttributeValue($product, $woo_attribute_name)
    {
        if (!$product) {
            return null;
        }

        foreach ($product->get_attributes() as $attribute) {

            if (
                strcasecmp(
                    $attribute->get_name(),
                    $woo_attribute_name
                ) !== 0
            ) {
                continue;
            }

            $options = $attribute->get_options();

            if (empty($options)) {
                return null;
            }

            if ($attribute->is_taxonomy()) {

                $term = get_term($options[0]);

                if ($term && !is_wp_error($term)) {
                    return $term->name;
                }

                return null;
            }

            return $options[0];
        }

        return null;
    }

    /**
     * Función para hacer coincidir la taxonomía de WooCommerce con el atributo de MercadoLibre
     */
    public static function matchWooTaxonomyWithMeli($product_id, $meli_attr, $woo_taxonomy_slug)
    {

        $product = wc_get_product($product_id);

        if (!$product || is_wp_error($product)) {
            Helper::logData('Invalid product: ' . $product_id, 'template-attrs');
            return null;
        }

        $woo_value = null;

        if ($product->is_type('variation')) {

            $variation_attributes = $product->get_attributes();

            Helper::logData(
                'Variation attributes: ' .
                    wp_json_encode($variation_attributes),
                'template-attrs'
            );

            $woo_value = $variation_attributes[$woo_taxonomy_slug] ?? null;
        } else {

            $woo_taxonomy_values = wp_get_post_terms(
                $product_id,
                $woo_taxonomy_slug,
                ['fields' => 'names']
            );

            if (is_wp_error($woo_taxonomy_values)) {

                Helper::logData(
                    'Taxonomy error: ' . $woo_taxonomy_values->get_error_message(),
                    'template-attrs'
                );

                return null;
            }

            $woo_value = !empty($woo_taxonomy_values)
                ? $woo_taxonomy_values[0]
                : null;
        }

        Helper::logData([
            'woo_value' => $woo_value,
            'meli_attribute' => $meli_attr['name']
        ], 'template-attrs');

        if (empty($woo_value)) {
            return null;
        }

        foreach ($meli_attr['values'] as $meli_value) {

            if (
                strcasecmp(
                    trim($woo_value),
                    trim($meli_value['name'])
                ) === 0
            ) {

                Helper::logData(
                    sprintf(
                        '[MATCH] Woo="%s" ML="%s"',
                        $woo_value,
                        $meli_value['name']
                    ),
                    'template-attrs'
                );

                return $meli_value;
            }
        }

        Helper::logData(
            'NO MATCH FOUND',
            'template-attrs'
        );

        return null;
    }

    public static function addCheckboxesValuesToRequest(&$post)
    {
        $form_checkboxes_keys = array('local_pick_up', 'free_shipping', 'catalog_listing');

        foreach ($form_checkboxes_keys as $checkbox_key) {
            if (! isset($post[$checkbox_key]) || empty($post[$checkbox_key])) {
                $post[$checkbox_key] = false;
            } else {
                $post[$checkbox_key] = true;
            }
        }
    }

    public static function addCurrentTemplateMetasToRequest($template_id, &$post)
    {

        $current_template_metas = self::getTemplateData($template_id);
        $added_keys             = array();

        foreach ($current_template_metas as $current_meta_key => $current_meta_value) {
            // Validar que la clave no esté en el array $template_custom_metas
            if (in_array($current_meta_key, self::$template_listing_metas)) {
                if (! array_key_exists($current_meta_key, $post)) {
                    // Si la clave no existe, agregar al post con el valor actual
                    $post[$current_meta_key] = $current_meta_value;
                    $added_keys[]              = $current_meta_key;
                }
            }
        }

        /*
		echo PHP_EOL . '-------------------- added_keys --------------------' . PHP_EOL;
		echo '<pre>' . wp_json_encode( $added_keys) . '</pre>';
		echo PHP_EOL . '-------------------  FINISHED  ---------------------' . PHP_EOL;

		wp_die(); */
    }


    public static function createUpdateTemplateFromMeliListing(
        $used_by,
        $used_asoc_id,
        $meli_listing_data,
        $template_parent_id = null
    ) {

        $template_owner_id = $used_asoc_id;

        if ($used_by === 'product') {

            $product = wc_get_product($used_asoc_id);

            if ($product && $product->is_type('variation')) {
                $template_owner_id = $product->get_parent_id();
            }
        }

        $channels = isset($meli_listing_data->channels)
            ? $meli_listing_data->channels
            : [];

        $channels_value = self::determineChannelsValue($channels);

        $category = CategoryService::getCategoryInfo(
            $meli_listing_data->category_id,
            $meli_listing_data->seller_id
        );

        $data = [
            'used_by'            => $used_by,
            'used_asoc_id'       => $template_owner_id,
            'template_parent_id' => $template_parent_id,
            'seller_meli_id'     => $meli_listing_data->seller_id,
            'name'               => $meli_listing_data->title,
            'short_description'  => esc_html__(
                'Template autogenerated from meli listing',
                'meliconnect'
            ),
            'category_id'        => $meli_listing_data->category_id,
            'category_name'      => $category['name'] ?? '',
            'category_path'      => $category['path'] ?? '',
            'channels'           => $channels_value,
            'status'             => 1,
        ];

        $template_id = self::createUpdateTemplate($data);

        if (! $template_id) {
            return false;
        }
        return self::persistTemplate(
            $template_id,
            $meli_listing_data->category_id,
            $meli_listing_data->seller_id,

            /*
        |--------------------------------------------------------------------------
        | METAS
        |--------------------------------------------------------------------------
        */
            function () use (
                $template_id,
                $meli_listing_data
            ) {

                self::createTemplateMetasFromMeliListing(
                    $template_id,
                    $meli_listing_data
                );
            },

            /*
        |--------------------------------------------------------------------------
        | ATTRIBUTES
        |--------------------------------------------------------------------------
        */
            function () use (
                $template_id,
                $template_owner_id,
                $meli_listing_data
            ) {

                clean_post_cache($template_owner_id);
                wc_delete_product_transients($template_owner_id);

                $product = wc_get_product($template_owner_id);

                if (! $product) {
                    return;
                }

                $attributes = TemplateAttributeMatcherService::matchProductAttributes(
                    $product,
                    self::getListingAttributes($meli_listing_data)
                );

                self::persistTemplateAttributes(
                    $template_id,
                    $template_owner_id,
                    $attributes
                );
            },

            [],
            $used_by === 'product'
                ? $template_owner_id
                : null
        );
    }

    public static function getListingAttributes(object $listing): array
    {
        $attributes = [];

        // Atributos generales
        foreach ($listing->attributes ?? [] as $attr) {
            $attributes[$attr->id] = $attr;
        }

        // Combinaciones de variaciones (Talla, Color, etc.)
        foreach ($listing->variations ?? [] as $variation) {

            foreach ($variation->attribute_combinations ?? [] as $attr) {
                if (!isset($attributes[$attr->id])) {
                    $attributes[$attr->id] = $attr;
                }
            }

            // Otros atributos propios de la variación
            foreach ($variation->attributes ?? [] as $attr) {
                if (!isset($attributes[$attr->id])) {
                    $attributes[$attr->id] = $attr;
                }
            }
        }

        return array_values($attributes);
    }

    //Used in importer and product edit pae whensaves products or saves template
    private static function persistTemplate(
        $template_id,
        $category_id,
        $seller_id,
        callable $createMetas,
        callable $createAttributes,
        array $customMetas = [],
        $woo_product_id = null
    ) {
        Helper::logData(
            'Persisting template. 
                Template id: ' . $template_id .
                'Category id: ' . $category_id .
                'Seller id: ' . $seller_id .
                'createMetas: ' . json_encode($createMetas) .
                'createAttributes: ' . json_encode($createAttributes) .
                'customMetas: ' . json_encode($customMetas) .
                'Woo product id: ' . $woo_product_id,
            'template-attrs'
        );

        /* wp_die('Persisting template. 
                Template id: ' . $template_id .
                'Category id: ' . $category_id .
                'Seller id: ' . $seller_id .
                'createMetas: ' . json_encode($createMetas) .
                'createAttributes: ' . json_encode($createAttributes) .
                'customMetas: ' . json_encode($customMetas) .
                'Woo product id: ' . $woo_product_id); */

        self::deleteTemplatesMetas($template_id);

        self::createCustomTemplateMetas(
            $template_id,
            $customMetas
        );

        $createMetas();

        if (!empty($category_id)) {
            self::generateTemplateRulesSnapshot(
                $template_id,
                $category_id,
                $seller_id
            );
        }

        self::deleteTemplatesAttributes($template_id);

        $createAttributes();

        if ($woo_product_id) {
            update_post_meta(
                $woo_product_id,
                'meliconnect_asoc_template_id',
                $template_id
            );

            update_post_meta(
                $woo_product_id,
                'meliconnect_meli_seller_id',
                $seller_id
            );

            update_post_meta(
                $woo_product_id,
                'meliconnect_meli_category_id',
                $category_id
            );
        }

        return $template_id;
    }

    public static function createUpdateTemplate($data)
    {
        $template_id = self::createUpdateTemplateRow($data);

        // Plantilla de la categoría (Plantillas): se crea vacía si no existe.
        if ($template_id && ($data['used_by'] ?? '') === 'product') {
            try {
                SharedTemplate::createIfMissing($data);
            } catch (\Throwable $e) {
                Helper::logData('Error creating shared template: ' . $e->getMessage());
            }
        }

        return $template_id;
    }

    protected static function createUpdateTemplateRow($data)
    {
        if (! isset($data['used_by']) || empty($data['used_by'])) {
            Helper::logData('Error creating template: used_by is required');
            return false;
        }

        if (! isset($data['used_asoc_id']) || empty($data['used_asoc_id'])) {
            Helper::logData('Error creating template: used_asoc_id is required');
            return false;
        }

        global $wpdb;

        self::init();

        $template_table_name = self::$table_name;

        if (!empty($data['id'])) {

            $id = $data['id'];
            unset($data['id']);

            $wpdb->update(
                $template_table_name,
                $data,
                ['id' => $id]
            );

            if (!$wpdb->last_error) {
                return $id;
            }
        }

        // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $existing_template = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT id FROM $template_table_name WHERE used_by = %s AND used_asoc_id = %d",
                $data['used_by'],
                $data['used_asoc_id']
            )
        );

        if ($existing_template) {
            // Realizar un UPDATE si el template ya existe
            $wpdb->update(
                $template_table_name,
                $data,
                array('id' => $existing_template->id)
            );

            if ($wpdb->last_error) {
                Helper::logData('Error updating template: ');
                Helper::logData($wpdb->last_error);
                Helper::logData('SQL: ' . $wpdb->last_query);
                return false;
            }

            return $existing_template->id;
        } else {
            // Realizar un INSERT si el template no existe
            $wpdb->insert($template_table_name, $data);

            if ($wpdb->last_error) {
                Helper::logData('Error creating template: ');
                Helper::logData($wpdb->last_error);
                Helper::logData('SQL: ' . $wpdb->last_query);
                return false;
            }

            return $wpdb->insert_id;
        }

        // phpcs:enable
    }


    public static function deleteTemplatesMetas($template_id, $meta_keys = array('all'))
    {
        global $wpdb;
        // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.DirectDatabaseQuery.NoCaching
        $template_metas_table_name = $wpdb->prefix . 'meliconnect_template_metas';

        if (in_array('all', $meta_keys)) {
            $deleted = $wpdb->delete($template_metas_table_name, array('template_id' => $template_id)) !== false;

            if ($wpdb->last_error) {
                Helper::logData('Error deleting all template metas: ' . $wpdb->last_error);
                return false;
            }

            return $deleted;
        }

        // Preparar la lista de meta_keys para la consulta SQL
        $placeholders = implode(',', array_fill(0, count($meta_keys), '%s'));

        $deleted = $wpdb->query(
            $wpdb->prepare(
                "DELETE FROM $template_metas_table_name WHERE template_id = %d AND meta_key IN ($placeholders)",
                array_merge(array($template_id), $meta_keys)
            )
        );

        if ($wpdb->last_error) {
            Helper::logData('Error deleting specific template metas: ');
            Helper::logData($wpdb->last_error);
            Helper::logData('SQL: ' . $wpdb->last_query);
            return false;
        }
        // phpcs:enable

        return $deleted !== false;
    }

    public static function createTemplateMetasFromPost($template_id, $post_meta_data)
    {
        $template_listing_metas = self::$template_listing_metas;

        foreach ($template_listing_metas as $meta_key) {
            $meta_value = isset($post_meta_data[$meta_key]) ? $post_meta_data[$meta_key] : null;
            self::createTemplateMeta($template_id, $meta_key, $meta_value);
        }
    }


    public static function createTemplateMetasFromMeliListing($template_id, $meli_listing_data)
    {
        $template_listing_metas = self::$template_listing_metas;

        foreach ($template_listing_metas as $meta_key) {
            $meta_value = isset($meli_listing_data->$meta_key) ? $meli_listing_data->$meta_key : null;
            self::createTemplateMeta($template_id, $meta_key, $meta_value);
        }

        // Some metas like sale terms are not present directly in meli listing data and need to be added manually
        $sale_terms = isset($meli_listing_data->sale_terms) ? $meli_listing_data->sale_terms : array();

        foreach ($sale_terms as $key => $term) {
            if (! isset($term->id)) {
                continue;
            }

            switch ($term->id) {
                case 'MANUFACTURING_TIME':
                    self::createTemplateMeta($template_id, 'manufacturing_time', $term->value_struct->number);
                    self::createTemplateMeta($template_id, 'manufacturing_time_unit', $term->value_struct->unit);
                    break;
                case 'WARRANTY_TYPE':
                    self::createTemplateMeta($template_id, 'warranty_type_id', $term->value_id);
                    self::createTemplateMeta($template_id, 'warranty_type_name', $term->value_name);
                    break;
                case 'WARRANTY_TIME':
                    self::createTemplateMeta($template_id, 'warranty_time', $term->value_struct->number);
                    self::createTemplateMeta($template_id, 'warranty_time_unit', $term->value_struct->unit);
                    break;
                default:
                    break;
            }
        }

        return true;
    }

    public static function createCustomTemplateMetas($template_id, $template_data)
    {
        $template_custom_metas = self::$template_custom_metas;

        foreach ($template_custom_metas as $meta_key => $default_value) {
            // Verificar si el meta_key ya existe en $template_data
            if (! isset($template_data[$meta_key])) {
                // Si no existe, usar el valor por defecto
                $meta_value = $default_value;
            } else {
                // Si existe, usar el valor proporcionado en $template_data
                $meta_value = $template_data[$meta_key];
            }

            self::createTemplateMeta($template_id, $meta_key, $meta_value);
        }

        return true;
    }

    public static function createTemplateMeta($template_id, $meta_key, $meta_value)
    {
        global $wpdb;

        $table = $wpdb->prefix . 'meliconnect_template_metas';

        $template_id = intval($template_id);
        $meta_key    = sanitize_text_field($meta_key);
        $meta_value  = maybe_serialize($meta_value);

        $existing = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT meta_id FROM $table WHERE template_id = %d AND meta_key = %s LIMIT 1",
                $template_id,
                $meta_key
            )
        );

        if ($existing) {

            $updated = $wpdb->update(
                $table,
                [
                    'meta_value' => $meta_value,
                ],
                [
                    'meta_id' => $existing->meta_id,
                ]
            );

            if ($updated === false) {

                Helper::logData('Error updating template meta');
                Helper::logData($wpdb->last_error);
                Helper::logData('SQL: ' . $wpdb->last_query);

                return false;
            }

            return $existing->meta_id;
        }

        $inserted = $wpdb->insert(
            $table,
            [
                'template_id' => $template_id,
                'meta_key'    => $meta_key,
                'meta_value'  => $meta_value,
            ]
        );

        if ($inserted === false) {

            Helper::logData('Error creating template meta');
            Helper::logData($wpdb->last_error);
            Helper::logData('SQL: ' . $wpdb->last_query);

            return false;
        }

        return $wpdb->insert_id;
    }

    public static function determineChannelsValue($channels)
    {
        if (in_array('marketplace', $channels) && in_array('mercadoshop', $channels)) {
            return 'all';
        } elseif (in_array('marketplace', $channels)) {
            return 'mercadolibre';
        } elseif (in_array('mercadoshop', $channels)) {
            return 'mercadoshop';
        }

        return '';
    }

    public static function deleteCategoryRelatedDataFromTemplate($template_id)
    {
        global $wpdb;
        self::init();

        // updates form template table (category_id,category_name, category_path)
        $template_data = array(
            'category_id'   => '',
            'category_name' => '',
            'category_path' => '',
        );

        $wpdb->update(
            self::$table_name,
            $template_data,
            array('id' => $template_id)
        );

        if ($wpdb->last_error) {
            Helper::logData('Error deleting template category: ');
            Helper::logData($wpdb->last_error);
            Helper::logData('SQL: ' . $wpdb->last_query);
            return false;
        }

        // Delete template attributes
        self::deleteTemplatesAttributes($template_id);

        // Deletes template metas (currency_id, listing_type_id, shipping_method, condition, catalog_domain, catalog_listing, official_store_id, warranty, permalink)
        self::deleteTemplatesMetas($template_id, array('currency_id', 'listing_type_id', 'shipping_method', 'condition', 'catalog_domain', 'catalog_listing', 'official_store_id', 'warranty', 'permalink'));

        return true;
    }


    public static function deleteProductSizeGuide($product_id)
    {
        delete_post_meta(
            $product_id,
            '_meliconnect_size_chart_id'
        );

        delete_post_meta(
            $product_id,
            '_meliconnect_size_chart_response'
        );

        global $wpdb;

        $wpdb->delete(
            $wpdb->prefix . 'meliconnect_size_grid_fields',
            [
                'grid_id' => $wpdb->get_var(
                    $wpdb->prepare(
                        "
                    SELECT id
                    FROM {$wpdb->prefix}meliconnect_size_grids
                    WHERE product_id = %d
                    ",
                        $product_id
                    )
                )
            ]
        );

        $wpdb->query(
            $wpdb->prepare(
                "
            DELETE f,r,g
            FROM {$wpdb->prefix}meliconnect_size_grids g
            LEFT JOIN {$wpdb->prefix}meliconnect_size_grid_fields f
                ON f.grid_id = g.id
            LEFT JOIN {$wpdb->prefix}meliconnect_size_grid_rows r
                ON r.grid_id = g.id
            WHERE g.product_id = %d
            ",
                $product_id
            )
        );
    }

    public static function deleteTemplate($template_id, $woo_product_id = '')
    {
        // Delete template attributes
        self::deleteTemplatesAttributes($template_id);

        // Delete template metas
        self::deleteTemplatesMetas($template_id);

        if (! empty($woo_product_id)) {
            self::deleteProductSizeGuide($woo_product_id);
        }

        // Delete template
        global $wpdb;
        self::init();

        $deleted = $wpdb->delete(
            self::$table_name,
            array('id' => $template_id)
        );

        if ($wpdb->last_error) {
            Helper::logData('Error deleting template: ');
            Helper::logData($wpdb->last_error);
            return false;
        }

        return $deleted !== false;
    }



    public static function deleteTemplatesAttributes($template_id)
    {
        //Helper::logData('Deleting template attrs for template ID: ' . $template_id);
        global $wpdb;
        $template_attributes_table_name = $wpdb->prefix . 'meliconnect_template_attributes';

        $deleted = $wpdb->delete(
            $template_attributes_table_name,
            array('template_id' => $template_id)
        );

        if ($wpdb->last_error) {
            Helper::logData('Error deleting template attrs: ');
            Helper::logData($wpdb->last_error);
            Helper::logData('SQL: ' . $wpdb->last_query);
            return false;
        }

        return $deleted !== false;
    }

    public static function createUpdateTemplateAttributes($used_by, $used_asoc_id, $meli_attribute_id, $data)
    {
        global $wpdb;
        $template_attributes_table_name = $wpdb->prefix . 'meliconnect_template_attributes';

        // Verificar si ya existe un registro con used_by, used_asoc_id, y meli_attribute_id
        // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

        $existing_row = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT id FROM $template_attributes_table_name WHERE used_by = %s AND used_asoc_id = %d AND meli_attribute_id = %s",
                $used_by,
                $used_asoc_id,
                $meli_attribute_id
            )
        );
        // phpcs:enable

        if ($existing_row) {
            // Intentar actualizar el registro existente
            $result = $wpdb->update(
                $template_attributes_table_name,
                $data,
                array('id' => $existing_row->id)
            );

            if ($result === false) {
                // En caso de error, registrar el error en el log y la última consulta SQL
                Helper::logData('Error updating the record in the table ' . $template_attributes_table_name);
                Helper::logData('Last SQL: ' . $wpdb->last_query);
                Helper::logData('Data sent: ' . wp_json_encode($data, true));
            }
        } else {
            // Intentar insertar un nuevo registro
            $result = $wpdb->insert(
                $template_attributes_table_name,
                $data
            );

            if ($result === false) {
                // En caso de error, registrar el error en el log y la última consulta SQL
                Helper::logData('Error inserting a new record in the table ' . $template_attributes_table_name);
                Helper::logData('Last SQL: ' . $wpdb->last_query);
                Helper::logData('Data sent: ' . wp_json_encode($data, true));
            }
        }
    }




    public static function getTemplateData($template_id)
    {
        global $wpdb;
        $template_table_name       = $wpdb->prefix . 'meliconnect_templates';
        $template_metas_table_name = $wpdb->prefix . 'meliconnect_template_metas';

        // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

        // Obtener la data del template
        $template_data = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM {$template_table_name} WHERE id = %d",
                $template_id
            ),
            ARRAY_A
        );

        // Verificar si se encontró el template
        if (! $template_data) {
            return null; // Retorna null si no se encontró el template
        }

        // Obtener los postmetas del template
        $template_meta = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT meta_key, meta_value FROM {$template_metas_table_name} WHERE template_id = %d",
                $template_id
            ),
            ARRAY_A
        );
        // phpcs:enable

        // Agregar los metadatos directamente al array del template
        foreach ($template_meta as $meta) {
            $template_data[$meta['meta_key']] = maybe_unserialize($meta['meta_value']);
        }

        return $template_data;
    }

    public static function getTemplateAttributeByIds(
        $template_id,
        $meli_attribute_id,
        $used_by = null,
        $used_asoc_id = null
    ) {
        global $wpdb;

        $table = $wpdb->prefix . 'meliconnect_template_attributes';

        $where = [];
        $params = [];

        // Required filters
        $where[] = "template_id = %s";
        $params[] = $template_id;

        $where[] = "meli_attribute_id = %s";
        $params[] = $meli_attribute_id;

        // Optional filters
        if (!empty($used_by)) {
            $where[] = "used_by = %s";
            $params[] = $used_by;
        }

        if (!is_null($used_asoc_id)) {
            $where[] = "used_asoc_id = %d";
            $params[] = $used_asoc_id;
        }

        $sql = "SELECT * FROM {$table} WHERE " . implode(' AND ', $where) . " LIMIT 1";

        $prepared = $wpdb->prepare($sql, $params);

        return $wpdb->get_row($prepared);
    }

    public static function getTemplateMeta($template_id, $meta_key, $default = null)
    {
        global $wpdb;

        $table = $wpdb->prefix . 'meliconnect_template_metas';

        $value = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT meta_value FROM $table WHERE template_id = %d AND meta_key = %s LIMIT 1",
                $template_id,
                $meta_key
            )
        );

        if ($value === null) {
            return $default;
        }

        return maybe_unserialize($value);
    }



    public static function getTemplateAttributes($template_id, $tags = [])
    {
        global $wpdb;

        $template_attributes_table_name = $wpdb->prefix . 'meliconnect_template_attributes';

        $where = ['template_id = %d'];
        $params = [$template_id];

        $allowed_tags = [
            'allow_variations_tag',
            'variation_attribute_tag',
            'required_tag',
            'not_apply',
            'grid_template_required_tag',
        ];

        foreach ($tags as $tag) {
            if (in_array($tag, $allowed_tags, true)) {
                $where[] = "{$tag} = 1";
            }
        }

        $query = sprintf(
            "SELECT * FROM %s WHERE %s",
            $template_attributes_table_name,
            implode(' AND ', $where)
        );

        // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

        $template_attributes = $wpdb->get_results(
            $wpdb->prepare($query, $params),
            ARRAY_A
        );

        // phpcs:enable

        return $template_attributes;
    }

    public static function getByVariationId($variationId)
    {
        global $wpdb;


        $table = $wpdb->prefix . 'meliconnect_template_attributes';


        return $wpdb->get_results(
            $wpdb->prepare(
                "
                SELECT *
                FROM {$table}
                WHERE used_by = %s
                AND used_asoc_id = %d
                ORDER BY id ASC
                ",
                'variation',
                $variationId
            )
        );
    }

    public static function selectCustomTemplateData($template_id, array $data)
    {
        global $wpdb;
        $template_table_name = $wpdb->prefix . 'meliconnect_templates';

        // Verificar que $data sea un string o un array de strings
        if (is_string($data)) {
            $data = array($data); // Convertir string a array
        }

        if (! is_array($data) || empty($data)) {
            return false; // Retornar false si no es un array válido
        }

        // Lista de columnas permitidas basada en la estructura de la tabla wp_meliconnect_templates
        $allowed_columns = array(
            'id',
            'used_by',
            'used_asoc_id',
            'template_parent_id',
            'seller_meli_id',
            'name',
            'short_description',
            'category_id',
            'category_name',
            'category_path',
            'channels',
            'status',
            'created_at',
            'updated_at',
        );

        // Filtrar el array para solo permitir columnas válidas
        $filtered_columns = array_intersect($data, $allowed_columns);

        if (empty($filtered_columns)) {
            return false; // Retornar false si no hay columnas válidas
        }

        // Convertir el array de columnas en una cadena separada por comas
        $columns = implode(', ', $filtered_columns);

        // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

        // Obtener la data del template
        $template_data = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT {$columns} FROM {$template_table_name} WHERE id = %d",
                $template_id
            ),
            ARRAY_A
        );
        // phpcs:enable

        return $template_data;
    }

    public static function updateTemplateData($template_id, array $data)
    {
        global $wpdb;

        // Nombre de la tabla
        $table_name = $wpdb->prefix . 'meliconnect_templates';

        // Validamos si el array de datos no está vacío
        if (empty($data)) {
            return false; // No hay datos para actualizar
        }

        // Actualizamos los datos en la tabla
        $updated = $wpdb->update(
            $table_name,
            $data,
            array('id' => $template_id),
            null,               // Formato de los valores a actualizar (null para que sea detectado automáticamente)
            array('%d')              // Formato del where (en este caso, %d porque es un id numérico)
        );

        if ($wpdb->last_error) {
            Helper::logData('Error updating template data: ');
            Helper::logData($wpdb->last_error);
            Helper::logData('SQL: ' . $wpdb->last_query);
            return false;
        }

        return true;
    }
}
