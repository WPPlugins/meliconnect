<?php

namespace Meliconnect\Meliconnect\Core\Controllers;

if (! defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

use Meliconnect\Meliconnect\Core\Helpers\Helper;
use Meliconnect\Meliconnect\Core\Helpers\MeliconMeli;
use Meliconnect\Meliconnect\Core\Models\SharedTemplate;
use Meliconnect\Meliconnect\Core\Models\UserConnection;
use Meliconnect\Meliconnect\Core\Services\CategoryService;
use Meliconnect\Meliconnect\Core\Services\SizeChartAutoService;
use Meliconnect\Meliconnect\Core\Services\SizeChartService;
use Meliconnect\Meliconnect\Core\Services\TemplateMergeService;
use Meliconnect\Meliconnect\Modules\Exporter\Controllers\ExportController;
use Meliconnect\Meliconnect\Modules\Exporter\Models\ProductToExport;

/**
 * Página "Templates": plantillas por categoría + vendedor con valores por
 * defecto de atributos de Mercado Libre.
 */
class TemplateController
{
    /* Atributos que el plugin maneja solo (guía de talles, variaciones) */
    const SKIPPED_ATTRIBUTES = [
        'SIZE',
        'FILTRABLE_SIZE',
        'SIZE_GRID_ID',
        'SIZE_GRID_ROW_ID',
        'GTIN',
        'EMPTY_GTIN_REASON',
        'SELLER_SKU',
    ];

    protected static function checkRequest(string $method = 'POST')
    {
        $source = $method === 'GET' ? $_GET : $_POST; // phpcs:ignore WordPress.Security.NonceVerification

        if (
            ! isset($source['nonce']) ||
            ! wp_verify_nonce(sanitize_text_field(wp_unslash($source['nonce'])), 'ajax_settings_nonce')
        ) {
            wp_send_json_error(['message' => 'Nonce verification failed.']);
        }

        if (! current_user_can('meliconnect_manage_plugin')) {
            wp_send_json_error(['message' => esc_html__('You do not have permission to perform this action', 'meliconnect')]);
        }
    }

    /**
     * Atributos de la categoría que vale la pena tener por defecto,
     * separados en obligatorios y opcionales.
     */
    public static function getEditableAttributes($category_id, $seller_id): array
    {
        $result = [
            'required' => [],
            'optional' => [],
        ];

        foreach ((array) CategoryService::getCategoryAttributes($category_id, $seller_id) as $attribute) {

            $attribute = json_decode(wp_json_encode($attribute), true);
            $tags = $attribute['tags'] ?? [];

            if (
                empty($attribute['id'])
                || in_array($attribute['id'], self::SKIPPED_ATTRIBUTES, true)
                || !empty($tags['read_only'])
                || !empty($tags['hidden'])
                || !empty($tags['inferred'])
                || !empty($tags['fixed'])
            ) {
                continue;
            }

            $is_required = !empty($tags['required'])
                || !empty($tags['catalog_required'])
                || !empty($tags['grid_template_required'])
                || !empty($tags['grid_filter']);

            $result[$is_required ? 'required' : 'optional'][] = $attribute;
        }

        return $result;
    }

    public static function handleSearchCategories()
    {
        self::checkRequest();

        $query     = sanitize_text_field(wp_unslash($_POST['query'] ?? ''));
        $seller_id = sanitize_text_field(wp_unslash($_POST['seller_id'] ?? ''));
        $seller    = UserConnection::getUser($seller_id);

        if ($query === '' || !$seller) {
            wp_send_json_error(['message' => esc_html__('Select a seller and write a search term.', 'meliconnect')]);
        }

        $meli = new MeliconMeli($seller->app_id, $seller->secret_key, $seller->access_token);

        $response = $meli->get(
            '/sites/' . $seller->site_id . '/domain_discovery/search',
            [
                'q'            => $query,
                'limit'        => 8,
                'access_token' => $seller->access_token,
            ]
        );

        $categories = [];

        foreach ((array) ($response['body'] ?? []) as $prediction) {

            if (empty($prediction->category_id) || isset($categories[$prediction->category_id])) {
                continue;
            }

            $info = CategoryService::getCategoryInfo($prediction->category_id, $seller_id);

            $categories[$prediction->category_id] = [
                'id'   => $prediction->category_id,
                'name' => $info['name'] ?? ($prediction->category_name ?? $prediction->category_id),
                'path' => $info['path'] ?? ($prediction->category_name ?? ''),
            ];
        }

        wp_send_json_success(['categories' => array_values($categories)]);
    }

    public static function handleGetAttributesForm()
    {
        self::checkRequest('GET');

        $seller_id   = sanitize_text_field(wp_unslash($_GET['seller_id'] ?? ''));
        $category_id = sanitize_text_field(wp_unslash($_GET['category_id'] ?? ''));
        $template_id = absint($_GET['template_id'] ?? 0);

        if ($seller_id === '' || $category_id === '') {
            wp_send_json_error(['message' => esc_html__('Select a seller and a category.', 'meliconnect')]);
        }

        $existing = SharedTemplate::findFor($seller_id, $category_id);

        if ($existing && (int) $existing['id'] !== $template_id) {
            wp_send_json_error([
                'message' => esc_html__('There is already a template for this category and seller. Edit that one instead.', 'meliconnect'),
                'edit_url' => admin_url('admin.php?page=meliconnect-templates&edit=' . $existing['id']),
            ]);
        }

        $attributes = self::getEditableAttributes($category_id, $seller_id);
        $defaults   = $template_id ? SharedTemplate::getDefaults($template_id) : [];

        ob_start();

        Helper::load_partial(
            'includes/Core/Views/Partials/Templates/attributes-form.php',
            [
                'attributes' => $attributes,
                'defaults'   => $defaults,
            ]
        );

        if (SizeChartAutoService::categoryRequiresSizeGrid($category_id, $seller_id)) {

            $saved_template = $template_id ? SharedTemplate::get($template_id) : null;

            // La tabla depende de los valores guardados (ej: Género): solo con la plantilla guardada.
            $size_guide = $saved_template
                && (string) $saved_template['category_id'] === (string) $category_id
                && (string) $saved_template['seller_meli_id'] === (string) $seller_id
                ? self::getSizeGuideColumns($category_id, $seller_id, $defaults)
                : ['status' => 'unsaved'];

            $size_guide['measures'] = $saved_template ? SharedTemplate::getSizeMeasures($template_id) : ['gender' => '', 'sizes' => []];
            $size_guide['gender']   = (string) ($defaults['GENDER']['meli_value_name'] ?? '');

            Helper::load_partial(
                'includes/Core/Views/Partials/Templates/size-guide-form.php',
                ['size_guide' => $size_guide]
            );
        }

        wp_send_json_success(['html' => ob_get_clean()]);
    }

    /**
     * Columnas (medidas) de la guía de talles del dominio de la categoría,
     * según lo que devuelve ML en technical_specs con los valores por defecto
     * de la plantilla (ej: Género).
     *
     * @return array [ status: ok|missing|error, columns, missing, message ]
     */
    protected static function getSizeGuideColumns($category_id, $seller_id, array $defaults): array
    {
        try {
            $seller = UserConnection::getUser($seller_id);

            if (!is_object($seller)) {
                return ['status' => 'error', 'message' => esc_html__('Seller not found.', 'meliconnect')];
            }

            $info = CategoryService::getCategoryInfo($category_id, $seller_id);

            if (empty($info['domain_id'])) {
                return ['status' => 'error', 'message' => esc_html__('Category domain not found.', 'meliconnect')];
            }

            $attributes = [];
            $missing    = [];

            foreach ((array) CategoryService::getCategoryAttributes($category_id, $seller_id) as $attribute) {

                $attribute = json_decode(wp_json_encode($attribute), true);
                $tags      = $attribute['tags'] ?? [];
                $id        = $attribute['id'] ?? '';

                if ($id === '' || (empty($tags['grid_template_required']) && empty($tags['grid_filter']))) {
                    continue;
                }

                $default = $defaults[$id] ?? null;

                if (empty($default['meli_value_id']) && empty($default['meli_value_name'])) {

                    if (!empty($tags['grid_template_required'])) {
                        $missing[] = $attribute['name'] ?? $id;
                    }

                    continue;
                }

                $attributes[] = [
                    'id'         => $id,
                    'name'       => $default['meli_attribute_name'] ?: ($attribute['name'] ?? $id),
                    'value_id'   => $default['meli_value_id'],
                    'value_name' => $default['meli_value_name'],
                    'values'     => [
                        [
                            'id'   => $default['meli_value_id'],
                            'name' => $default['meli_value_name'],
                        ],
                    ],
                ];
            }

            if (!empty($missing)) {
                return ['status' => 'missing', 'missing' => $missing];
            }

            $meli = new MeliconMeli($seller->app_id, $seller->secret_key, $seller->access_token);

            $service = new SizeChartService(0, $meli, $seller, $info['domain_id']);
            $service->fetchTechnicalSpecs($attributes)->parseSchema();

            $columns = [];

            foreach ($service->getRowAttributes() as $attribute) {

                if (($attribute['id'] ?? '') === 'SIZE') {
                    continue;
                }

                $is_range = ($attribute['type'] ?? '') === 'range';

                if (
                    !$is_range
                    && (!empty($attribute['values']) || !in_array($attribute['value_type'] ?? '', ['number', 'number_unit'], true))
                ) {
                    continue;
                }

                $columns[] = [
                    'key'      => $is_range ? preg_replace('/_FROM$/', '', (string) $attribute['from']) : $attribute['id'],
                    'name'     => $attribute['name'] ?? $attribute['id'],
                    'unit'     => $attribute['default_unit_id'] ?? '',
                    'range'    => $is_range,
                    'required' => !empty($attribute['required']),
                    'group'    => $attribute['group'] ?? 'basic',
                ];
            }

            if (empty($columns)) {
                return ['status' => 'error', 'message' => esc_html__('Mercado Libre did not return measurements for the size guide of this category.', 'meliconnect')];
            }

            return ['status' => 'ok', 'columns' => $columns];
        } catch (\Throwable $e) {
            Helper::logData('Template size guide columns: ' . $e->getMessage(), 'size-chart');

            return ['status' => 'error', 'message' => $e->getMessage()];
        }
    }

    /**
     * Filas de medidas enviadas por el formulario, listas para guardar.
     */
    protected static function sanitizeSizeMeasures($posted): array
    {
        $number = function ($value) {
            $value = str_replace(',', '.', trim((string) $value));

            return is_numeric($value) ? (float) $value : null;
        };

        $sizes = [];

        foreach ((array) $posted as $row) {

            if (!is_array($row)) {
                continue;
            }

            $size = sanitize_text_field($row['size'] ?? '');

            if ($size === '' || SizeChartAutoService::normalizeSizeToken($size) === '') {
                continue;
            }

            $measures = [];

            foreach ((array) ($row['measures'] ?? []) as $key => $value) {

                $key = preg_replace('/[^A-Z0-9_]/', '', strtoupper((string) $key));

                if ($key === '' || !is_array($value)) {
                    continue;
                }

                $from = $number($value['from'] ?? '');
                $to   = $number($value['to'] ?? '');

                if ($from === null) {
                    continue;
                }

                $measures[$key] = !empty($value['range'])
                    ? array_filter(['from' => $from, 'to' => $to], function ($v) {
                        return $v !== null;
                    })
                    : $from;
            }

            if (!empty($measures)) {
                $sizes[] = [
                    'size'     => $size,
                    'measures' => $measures,
                ];
            }
        }

        return $sizes;
    }

    public static function handleSaveTemplate()
    {
        self::checkRequest();

        $template_id = absint($_POST['template_id'] ?? 0);
        $seller_id   = sanitize_text_field(wp_unslash($_POST['seller_id'] ?? ''));
        $category_id = sanitize_text_field(wp_unslash($_POST['category_id'] ?? ''));
        $name        = sanitize_text_field(wp_unslash($_POST['name'] ?? ''));

        if ($seller_id === '' || $category_id === '') {
            wp_send_json_error(['message' => esc_html__('Select a seller and a category.', 'meliconnect')]);
        }

        $info = CategoryService::getCategoryInfo($category_id, $seller_id);

        $id = SharedTemplate::save([
            'id'             => $template_id,
            'seller_meli_id' => $seller_id,
            'category_id'    => $category_id,
            'category_name'  => $info['name'] ?? '',
            'category_path'  => $info['path'] ?? '',
            'name'           => $name !== '' ? $name : ($info['name'] ?? $category_id),
        ]);

        if (!$id) {
            wp_send_json_error(['message' => esc_html__('The template could not be saved. There may already be a template for this category and seller.', 'meliconnect')]);
        }

        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- se sanitiza abajo valor por valor.
        $posted = isset($_POST['defaults']) && is_array($_POST['defaults']) ? wp_unslash($_POST['defaults']) : [];
        $defaults = [];

        foreach ($posted as $attribute_id => $values) {

            if (!is_array($values)) {
                continue;
            }

            $value = sanitize_text_field($values['value'] ?? '');

            if ($value === '') {
                continue;
            }

            $value_id   = '';
            $value_name = $value;

            // Valores de lista: "id|||nombre"
            if (strpos($value, '|||') !== false) {
                list($value_id, $value_name) = explode('|||', $value, 2);
            }

            $defaults[] = [
                'id'         => sanitize_text_field($attribute_id),
                'name'       => sanitize_text_field($values['name'] ?? ''),
                'value_id'   => $value_id,
                'value_name' => $value_name,
                'required'   => !empty($values['required']),
            ];
        }

        SharedTemplate::saveDefaults($id, $defaults);

        // Solo si se mostró la tabla de medidas (si no, se conservan las guardadas).
        if (!empty($_POST['size_measures_form'])) {

            $saved_defaults = SharedTemplate::getDefaults($id);

            SharedTemplate::saveSizeMeasures(
                $id,
                (string) ($saved_defaults['GENDER']['meli_value_name'] ?? ''),
                // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- se sanitiza en sanitizeSizeMeasures().
                self::sanitizeSizeMeasures(isset($_POST['size_measures']) ? wp_unslash($_POST['size_measures']) : [])
            );
        }

        wp_send_json_success([
            'message'  => esc_html__('Template saved.', 'meliconnect'),
            'edit_url' => admin_url('admin.php?page=meliconnect-templates&edit=' . $id),
        ]);
    }

    public static function handleDeleteTemplate()
    {
        self::checkRequest();

        SharedTemplate::delete(absint($_POST['template_id'] ?? 0));

        wp_send_json_success(['message' => esc_html__('Template deleted.', 'meliconnect')]);
    }

    /**
     * Fusionar plantillas: pasa los productos de la plantilla origen a la
     * categoría de la destino. Pasos (POST step): preview, batch (con
     * after_id) y finish. Ver TemplateMergeService.
     */
    public static function handleMergeTemplates()
    {
        self::checkRequest();

        $step = sanitize_text_field(wp_unslash($_POST['step'] ?? ''));

        // Re-exportar los productos publicados que se movieron (la plantilla origen ya puede no existir).
        if ($step === 'export') {
            self::exportMergedProducts();
        }

        try {
            list($from, $to) = TemplateMergeService::getTemplates(
                absint($_POST['from_id'] ?? 0),
                absint($_POST['to_id'] ?? 0)
            );

            switch ($step) {
                case 'preview':
                    $data = TemplateMergeService::preview($from, $to);
                    break;

                case 'batch':
                    $data = TemplateMergeService::runBatch($from, $to, absint($_POST['after_id'] ?? 0));
                    break;

                case 'finish':
                    $data = TemplateMergeService::finish($from, $to);
                    break;

                default:
                    throw new \Exception(esc_html__('Invalid data', 'meliconnect'));
            }
        } catch (\Throwable $e) {
            Helper::logData('Template merge (' . $step . '): ' . $e->getMessage(), 'templates');

            wp_send_json_error(['message' => $e->getMessage()]);
        }

        wp_send_json_success($data);
    }

    /**
     * Encola la exportación de los productos movidos. Los agrega antes a la
     * tabla del exportador, que puede no tenerlos si no se refrescó.
     */
    protected static function exportMergedProducts()
    {
        $ids = array_values(array_unique(array_filter(array_map(
            'absint',
            explode(',', sanitize_text_field(wp_unslash($_POST['product_ids'] ?? '')))
        ))));

        if (empty($ids)) {
            wp_send_json_error(['message' => esc_html__('Invalid data', 'meliconnect')]);
        }

        ProductToExport::fill_products_table(Helper::get_woo_active_products(count($ids), 0, $ids));

        if (!ExportController::initExportProcess($ids)) {
            wp_send_json_error(['message' => esc_html__('The export could not be started.', 'meliconnect')]);
        }

        wp_send_json_success(['message' => esc_html__('Export started. You can follow it in the Exporter.', 'meliconnect')]);
    }
}
