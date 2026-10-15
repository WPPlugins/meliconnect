<?php

namespace Meliconnect\Meliconnect\Core\Models;

if (! defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

use Meliconnect\Meliconnect\Core\Services\SizeChartAutoService;

/**
 * Plantillas compartidas: valores por defecto de atributos de Mercado Libre
 * para todos los productos de una categoría y un vendedor.
 *
 * Reutiliza las tablas de plantillas existentes sin cambiar el esquema:
 * - `meliconnect_templates`: una fila con used_by = 'template' y
 *   used_asoc_id = 'shared:{vendedor}:{categoría}' (único por la clave
 *   unique_template_by_used_asoc).
 * - `meliconnect_template_attributes`: un valor por atributo, con
 *   template_id = id de la plantilla compartida y used_by = 'template'.
 *
 * Los valores solo completan atributos que el producto no tiene: lo que el
 * producto ya trae (atributos de WooCommerce o plantilla propia) siempre gana.
 */
class SharedTemplate
{
    const USED_BY = 'template';

    protected static function templatesTable(): string
    {
        global $wpdb;

        return $wpdb->prefix . 'meliconnect_templates';
    }

    protected static function attributesTable(): string
    {
        global $wpdb;

        return $wpdb->prefix . 'meliconnect_template_attributes';
    }

    public static function buildAsocId($seller_id, $category_id): string
    {
        return 'shared:' . $seller_id . ':' . $category_id;
    }

    /**
     * @return array[] Plantillas compartidas, con la cantidad de valores cargados.
     */
    public static function all(): array
    {
        global $wpdb;

        $templates  = self::templatesTable();
        $attributes = self::attributesTable();

        // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $rows = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT t.*, COUNT(a.id) AS defaults_count
                FROM {$templates} t
                LEFT JOIN {$attributes} a
                    ON a.template_id = t.id AND a.used_by = %s
                WHERE t.used_by = %s
                GROUP BY t.id
                ORDER BY t.category_path ASC, t.id ASC",
                self::USED_BY,
                self::USED_BY
            ),
            ARRAY_A
        );
        // phpcs:enable

        return $rows ?: [];
    }

    /**
     * Cantidad de productos de WooCommerce que usan cada plantilla compartida:
     * productos cuya plantilla propia (postmeta meliconnect_asoc_template_id)
     * es del mismo vendedor y categoría. No cuenta productos en la papelera.
     *
     * @return array [ id de la plantilla compartida => cantidad ]
     */
    public static function productCounts(): array
    {
        global $wpdb;

        $templates = self::templatesTable();

        // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $rows = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT s.id, COUNT(DISTINCT p.ID) AS products_count
                FROM {$templates} s
                INNER JOIN {$templates} t
                    ON t.used_by = 'product'
                    AND t.seller_meli_id = s.seller_meli_id
                    AND t.category_id = s.category_id
                INNER JOIN {$wpdb->postmeta} pm
                    ON pm.meta_key = 'meliconnect_asoc_template_id'
                    AND pm.meta_value = CAST(t.id AS CHAR)
                INNER JOIN {$wpdb->posts} p
                    ON p.ID = pm.post_id
                    AND p.post_type = 'product'
                    AND p.post_status NOT IN ('trash', 'auto-draft')
                WHERE s.used_by = %s
                GROUP BY s.id",
                self::USED_BY
            ),
            ARRAY_A
        );
        // phpcs:enable

        $counts = [];

        foreach ((array) $rows as $row) {
            $counts[(int) $row['id']] = (int) $row['products_count'];
        }

        return $counts;
    }

    /**
     * IDs de los productos que usan la plantilla compartida (mismo criterio
     * que productCounts()).
     *
     * @return int[]
     */
    public static function productIds(array $shared): array
    {
        global $wpdb;

        $templates = self::templatesTable();

        // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $ids = $wpdb->get_col(
            $wpdb->prepare(
                "SELECT DISTINCT p.ID
                FROM {$templates} t
                INNER JOIN {$wpdb->postmeta} pm
                    ON pm.meta_key = 'meliconnect_asoc_template_id'
                    AND pm.meta_value = CAST(t.id AS CHAR)
                INNER JOIN {$wpdb->posts} p
                    ON p.ID = pm.post_id
                    AND p.post_type = 'product'
                    AND p.post_status NOT IN ('trash', 'auto-draft')
                WHERE t.used_by = 'product'
                    AND t.seller_meli_id = %s
                    AND t.category_id = %s",
                (string) $shared['seller_meli_id'],
                (string) $shared['category_id']
            )
        );
        // phpcs:enable

        return array_map('intval', (array) $ids);
    }

    public static function get($id): ?array
    {
        global $wpdb;

        $templates = self::templatesTable();

        // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $row = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM {$templates} WHERE id = %d AND used_by = %s",
                $id,
                self::USED_BY
            ),
            ARRAY_A
        );
        // phpcs:enable

        return $row ?: null;
    }

    public static function findFor($seller_id, $category_id): ?array
    {
        if (empty($seller_id) || empty($category_id)) {
            return null;
        }

        global $wpdb;

        $templates = self::templatesTable();

        // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $row = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM {$templates} WHERE used_by = %s AND used_asoc_id = %s AND status = 1 LIMIT 1",
                self::USED_BY,
                self::buildAsocId($seller_id, $category_id)
            ),
            ARRAY_A
        );
        // phpcs:enable

        return $row ?: null;
    }

    /**
     * Crea o actualiza la plantilla de una categoría + vendedor.
     *
     * @return int|false id de la plantilla
     */
    public static function save(array $data)
    {
        global $wpdb;

        if (empty($data['seller_meli_id']) || empty($data['category_id'])) {
            return false;
        }

        $row = [
            'used_by'        => self::USED_BY,
            'used_asoc_id'   => self::buildAsocId($data['seller_meli_id'], $data['category_id']),
            'seller_meli_id' => (string) $data['seller_meli_id'],
            'name'           => mb_substr((string) ($data['name'] ?? $data['category_name'] ?? $data['category_id']), 0, 200),
            'category_id'    => (string) $data['category_id'],
            'category_name'  => mb_substr((string) ($data['category_name'] ?? ''), 0, 80),
            'category_path'  => (string) ($data['category_path'] ?? ''),
            'status'         => 1,
        ];

        $existing = !empty($data['id'])
            ? self::get($data['id'])
            : self::findFor($data['seller_meli_id'], $data['category_id']);

        if ($existing) {

            // Si se cambió la categoría y ya existe otra plantilla para la nueva, no pisarla.
            $other = self::findFor($data['seller_meli_id'], $data['category_id']);

            if ($other && (int) $other['id'] !== (int) $existing['id']) {
                return false;
            }

            $wpdb->update(self::templatesTable(), $row, ['id' => $existing['id']]);

            return $wpdb->last_error ? false : (int) $existing['id'];
        }

        $wpdb->insert(self::templatesTable(), $row);

        return $wpdb->last_error ? false : (int) $wpdb->insert_id;
    }

    /**
     * Crea la plantilla de la categoría + vendedor, sin valores por defecto,
     * si todavía no existe. Si ya existe no la toca.
     *
     * Se llama al crear o actualizar la plantilla de un producto (importar,
     * exportar, editar), para que la categoría aparezca en Plantillas.
     *
     * @return int|null id de la plantilla creada, o null si no se creó.
     */
    public static function createIfMissing(array $data): ?int
    {
        if (empty($data['seller_meli_id']) || empty($data['category_id'])) {
            return null;
        }

        global $wpdb;

        $templates = self::templatesTable();

        // Sin filtrar por status: la clave única es (used_by, used_asoc_id).
        // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $exists = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT id FROM {$templates} WHERE used_by = %s AND used_asoc_id = %s LIMIT 1",
                self::USED_BY,
                self::buildAsocId($data['seller_meli_id'], $data['category_id'])
            )
        );
        // phpcs:enable

        if ($exists) {
            return null;
        }

        $id = self::save([
            'seller_meli_id' => $data['seller_meli_id'],
            'category_id'    => $data['category_id'],
            'category_name'  => $data['category_name'] ?? '',
            'category_path'  => $data['category_path'] ?? '',
            'name'           => !empty($data['category_name']) ? $data['category_name'] : $data['category_id'],
        ]);

        return $id ?: null;
    }

    /**
     * Copia los valores por defecto de la plantilla compartida a la plantilla
     * de un producto, solo en los atributos que el producto no tiene.
     *
     * @param array $category_attrs [ meli_attribute_id => atributo de la categoría ] (para los tags)
     *
     * @return int cantidad de valores copiados
     */
    public static function copyDefaultsToProductTemplate($shared_id, $template_id, $template_owner_id, array $category_attrs): int
    {
        $defaults = self::getDefaults($shared_id);

        if (empty($defaults)) {
            return 0;
        }

        $copied = 0;

        foreach ($defaults as $attribute_id => $default) {

            $existing = Template::getTemplateAttributeByIds($template_id, $attribute_id, 'product', $template_owner_id);

            if (
                $existing
                && (
                    ($existing->meli_value_id ?? '') !== '' && $existing->meli_value_id !== null
                    || trim((string) ($existing->meli_value_name ?? '')) !== ''
                    || !empty($existing->not_apply)
                )
            ) {
                continue;
            }

            $tags = $category_attrs[$attribute_id]['tags'] ?? [];

            Template::createUpdateTemplateAttributes(
                'product',
                $template_owner_id,
                $attribute_id,
                [
                    'template_id'             => $template_id,
                    'used_by'                 => 'product',
                    'used_asoc_id'            => $template_owner_id,
                    'meli_attribute_id'       => $attribute_id,
                    'meli_attribute_name'     => $default['meli_attribute_name'] ?: ($category_attrs[$attribute_id]['name'] ?? ''),
                    'meli_value_type'         => $category_attrs[$attribute_id]['value_type'] ?? null,
                    'woo_attribute_id'        => '',
                    'product_parent_id'       => 0,
                    'allow_variations_tag'    => !empty($tags['allow_variations']) ? 1 : 0,
                    'variation_attribute_tag' => !empty($tags['variation_attribute']) ? 1 : 0,
                    'required_tag'            => (!empty($tags['required']) || !empty($default['required_tag'])) ? 1 : 0,
                    'meli_value_id'           => $default['meli_value_id'],
                    'meli_value_name'         => $default['meli_value_name'],
                ]
            );

            $copied++;
        }

        return $copied;
    }

    public static function delete($id): void
    {
        global $wpdb;

        if (!self::get($id)) {
            return;
        }

        $wpdb->delete(self::attributesTable(), ['template_id' => $id, 'used_by' => self::USED_BY]);
        $wpdb->delete($wpdb->prefix . 'meliconnect_template_metas', ['template_id' => $id]);
        $wpdb->delete(self::templatesTable(), ['id' => $id, 'used_by' => self::USED_BY]);
    }

    /**
     * @return array [ meli_attribute_id => fila de template_attributes ]
     */
    public static function getDefaults($id): array
    {
        global $wpdb;

        $attributes = self::attributesTable();

        // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $rows = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM {$attributes} WHERE template_id = %s AND used_by = %s",
                (string) $id,
                self::USED_BY
            ),
            ARRAY_A
        );
        // phpcs:enable

        $defaults = [];

        foreach ((array) $rows as $row) {
            $defaults[$row['meli_attribute_id']] = $row;
        }

        return $defaults;
    }

    /**
     * Reemplaza los valores por defecto.
     *
     * @param array $defaults [ [ 'id', 'name', 'value_id', 'value_name', 'required' ], ... ]
     */
    public static function saveDefaults($id, array $defaults): void
    {
        global $wpdb;

        $wpdb->delete(self::attributesTable(), ['template_id' => (string) $id, 'used_by' => self::USED_BY]);

        foreach ($defaults as $default) {

            if (empty($default['id']) || (($default['value_id'] ?? '') === '' && ($default['value_name'] ?? '') === '')) {
                continue;
            }

            $wpdb->insert(
                self::attributesTable(),
                [
                    'template_id'         => (string) $id,
                    'used_by'             => self::USED_BY,
                    'used_asoc_id'        => (int) $id,
                    'meli_attribute_id'   => mb_substr((string) $default['id'], 0, 100),
                    'meli_attribute_name' => mb_substr((string) ($default['name'] ?? ''), 0, 250),
                    'meli_value_id'       => ($default['value_id'] ?? '') !== '' ? mb_substr((string) $default['value_id'], 0, 250) : null,
                    'meli_value_name'     => mb_substr((string) ($default['value_name'] ?? ''), 0, 250),
                    'required_tag'        => !empty($default['required']) ? 1 : 0,
                ]
            );
        }
    }

    /**
     * Medidas por defecto de la guía de talles de la categoría.
     *
     * Se guardan en `meliconnect_template_metas` (meta SIZE_MEASURES_META):
     * [
     *   'gender' => 'Mujer',  // género con el que se armó la tabla ('' = cualquiera)
     *   'sizes'  => [
     *     [ 'size' => 'S', 'measures' => [ 'CHEST_CIRCUMFERENCE' => ['from' => 82, 'to' => 86], 'GARMENT_LENGTH' => 70 ] ],
     *   ],
     * ]
     * Las claves de medidas son las de SizeChartAutoService::buildPrefillRow():
     * atributo base de ML (sin _FROM) para rangos y el id del atributo para el resto.
     */
    const SIZE_MEASURES_META = 'size_chart_measures';

    public static function getSizeMeasures($id): array
    {
        $data = Template::getTemplateMeta($id, self::SIZE_MEASURES_META, []);

        if (!is_array($data)) {
            return ['gender' => '', 'sizes' => []];
        }

        return [
            'gender' => (string) ($data['gender'] ?? ''),
            'sizes'  => is_array($data['sizes'] ?? null) ? array_values($data['sizes']) : [],
        ];
    }

    public static function saveSizeMeasures($id, string $gender, array $sizes): void
    {
        global $wpdb;

        if (empty($sizes)) {
            $wpdb->delete(
                $wpdb->prefix . 'meliconnect_template_metas',
                ['template_id' => (int) $id, 'meta_key' => self::SIZE_MEASURES_META]
            );

            return;
        }

        Template::createTemplateMeta($id, self::SIZE_MEASURES_META, [
            'gender' => $gender,
            'sizes'  => array_values($sizes),
        ]);
    }

    /**
     * Medidas de la plantilla de la categoría del producto, por talle
     * normalizado: [ 'S' => [ ATRIBUTO => valor ], ... ].
     *
     * Si la tabla se armó para un género y el producto tiene otro, no aplica.
     */
    public static function getSizeMeasuresForProduct(int $product_id, string $product_gender = ''): array
    {
        $shared = self::findForProductTemplate(get_post_meta($product_id, 'meliconnect_asoc_template_id', true));

        if (!$shared) {
            return [];
        }

        $data = self::getSizeMeasures($shared['id']);

        if (empty($data['sizes'])) {
            return [];
        }

        $normalize = function ($text) {
            return strtolower(remove_accents(trim((string) $text)));
        };

        if ($data['gender'] !== '' && $product_gender !== '' && $normalize($data['gender']) !== $normalize($product_gender)) {
            return [];
        }

        $measures = [];

        foreach ($data['sizes'] as $row) {

            $token = SizeChartAutoService::normalizeSizeToken((string) ($row['size'] ?? ''));

            if ($token === '' || empty($row['measures']) || !is_array($row['measures'])) {
                continue;
            }

            $measures[$token] = $row['measures'];
        }

        return $measures;
    }

    /**
     * Plantilla compartida que corresponde a una plantilla de producto
     * (misma categoría y vendedor).
     */
    public static function findForProductTemplate($product_template_id): ?array
    {
        if (empty($product_template_id)) {
            return null;
        }

        $template = Template::getTemplateData($product_template_id);

        if (empty($template)) {
            return null;
        }

        return self::findFor($template['seller_meli_id'] ?? '', $template['category_id'] ?? '');
    }

    /**
     * Valor por defecto de un atributo para la plantilla de un producto, con la
     * misma forma que Template::getTemplateAttributeByIds() (objeto o null).
     */
    public static function getDefaultForProductTemplate($product_template_id, string $meli_attribute_id)
    {
        $shared = self::findForProductTemplate($product_template_id);

        if (!$shared) {
            return null;
        }

        $defaults = self::getDefaults($shared['id']);

        return isset($defaults[$meli_attribute_id]) ? (object) $defaults[$meli_attribute_id] : null;
    }

    /**
     * Completa los atributos de la plantilla de un producto con los valores
     * por defecto de su categoría, solo para los atributos que no tiene.
     *
     * @param array $template_data  Template::getTemplateData() del producto.
     * @param array $attributes     Template::getTemplateAttributes() del producto.
     * @return array atributos con los valores por defecto agregados.
     */
    public static function applyDefaults(array $template_data, array $attributes): array
    {
        $shared = self::findFor($template_data['seller_meli_id'] ?? '', $template_data['category_id'] ?? '');

        if (!$shared) {
            return $attributes;
        }

        $present = [];

        foreach ($attributes as $attribute) {

            $id = $attribute['meli_attribute_id'] ?? '';

            if ($id === '') {
                continue;
            }

            $has_value = ($attribute['meli_value_id'] ?? '') !== '' && $attribute['meli_value_id'] !== null
                || trim((string) ($attribute['meli_value_name'] ?? '')) !== ''
                || !empty($attribute['not_apply']);

            if ($has_value) {
                $present[$id] = true;
            }
        }

        foreach (self::getDefaults($shared['id']) as $id => $default) {

            if (isset($present[$id])) {
                continue;
            }

            $attributes[] = [
                'template_id'               => $template_data['id'] ?? '',
                'used_by'                   => 'product',
                'used_asoc_id'              => $template_data['used_asoc_id'] ?? null,
                'meli_variation_id'         => null,
                'meli_attribute_id'         => $id,
                'meli_attribute_name'       => $default['meli_attribute_name'],
                'custom_attribute_name'     => null,
                'meli_value_id'             => $default['meli_value_id'],
                'meli_value_name'           => $default['meli_value_name'],
                'meli_value_type'           => null,
                'product_parent_id'         => null,
                'woo_attribute_id'          => null,
                'allow_variations_tag'      => 0,
                'variation_attribute_tag'   => 0,
                'grid_template_required_tag' => 0,
                'required_tag'              => (int) $default['required_tag'],
                'is_custom_attribute'       => 0,
                'not_apply'                 => 0,
                'from_shared_template'      => (int) $shared['id'],
            ];
        }

        return $attributes;
    }
}
