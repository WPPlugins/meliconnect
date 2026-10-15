<?php

namespace Meliconnect\Meliconnect\Core\Services;

if (! defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

use Meliconnect\Meliconnect\Core\Controllers\TemplateController;
use Meliconnect\Meliconnect\Core\Helpers\Helper;
use Meliconnect\Meliconnect\Core\Helpers\MeliconMeli;
use Meliconnect\Meliconnect\Core\Models\SharedTemplate;
use Meliconnect\Meliconnect\Core\Models\Template;
use Meliconnect\Meliconnect\Core\Models\UserConnection;

/**
 * Fusión de plantillas de categoría (Plantillas → "Fusionar en…").
 *
 * Pasa los productos de la categoría origen (B) a la categoría destino (X) del
 * mismo vendedor: cambia la categoría de la plantilla propia de cada producto,
 * conserva los atributos que también existen en X y borra los que no.
 *
 * Los productos con una publicación con ventas en ML quedan en B: ML no deja
 * cambiarles la categoría y la próxima importación la volvería a B.
 *
 * Se ejecuta por tandas, recorriendo los productos por ID (cursor `after_id`),
 * así se puede volver a correr si se corta.
 */
class TemplateMergeService
{
    /* Máximo de ids por consulta multiget de ML */
    const BATCH_SIZE = 20;

    /**
     * @return array [ from, to ] plantillas compartidas
     *
     * @throws \Exception si no se pueden fusionar
     */
    public static function getTemplates($from_id, $to_id): array
    {
        $from = SharedTemplate::get($from_id);
        $to   = SharedTemplate::get($to_id);

        if (!$from || !$to || (int) $from['id'] === (int) $to['id']) {
            throw new \Exception(esc_html__('Select two different templates.', 'meliconnect'));
        }

        if ((string) $from['seller_meli_id'] !== (string) $to['seller_meli_id']) {
            throw new \Exception(esc_html__('Both templates must belong to the same seller.', 'meliconnect'));
        }

        if ((string) $from['category_id'] === (string) $to['category_id']) {
            throw new \Exception(esc_html__('Both templates have the same category.', 'meliconnect'));
        }

        if (!UserConnection::getUser($from['seller_meli_id'])) {
            throw new \Exception(esc_html__('The seller of the templates is not connected.', 'meliconnect'));
        }

        return [$from, $to];
    }

    /**
     * Resumen para confirmar antes de fusionar.
     */
    public static function preview(array $from, array $to): array
    {
        global $wpdb;

        $to_attrs = self::getCategoryAttributes($to);

        $products  = self::getProductTemplates($from, 0, 0);
        $published = 0;

        foreach ($products as $row) {
            if (!empty(self::getListingIds((int) $row->product_id))) {
                $published++;
            }
        }

        // Atributos cargados en los productos de B que no existen en X.
        $lost = [];

        $template_ids = array_values(array_unique(array_map(function ($row) {
            return (int) $row->template_id;
        }, $products)));

        if (!empty($template_ids)) {
            $placeholders = implode(',', array_fill(0, count($template_ids), '%d'));

            // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
            $rows = $wpdb->get_results(
                $wpdb->prepare(
                    "SELECT DISTINCT meli_attribute_id, meli_attribute_name
                    FROM {$wpdb->prefix}meliconnect_template_attributes
                    WHERE template_id IN ({$placeholders})
                        AND is_custom_attribute = 0
                        AND meli_attribute_id IS NOT NULL
                        AND meli_attribute_id <> ''",
                    $template_ids
                )
            );
            // phpcs:enable

            foreach ((array) $rows as $row) {
                if (!isset($to_attrs[$row->meli_attribute_id])) {
                    $lost[$row->meli_attribute_id] = $row->meli_attribute_name ?: $row->meli_attribute_id;
                }
            }
        }

        // Obligatorios de X que la plantilla X no completa con un valor por defecto.
        $to_defaults      = SharedTemplate::getDefaults($to['id']);
        $missing_required = [];

        foreach ($to_attrs as $attribute_id => $attr) {
            if (
                !empty($attr['tags']['required'])
                && !isset($to_defaults[$attribute_id])
                && !in_array($attribute_id, TemplateController::SKIPPED_ATTRIBUTES, true)
            ) {
                $missing_required[$attribute_id] = $attr['name'] ?? $attribute_id;
            }
        }

        return [
            'products'         => count($products),
            'published'        => $published,
            'lost_attributes'  => array_values($lost),
            'missing_required' => array_values($missing_required),
        ];
    }

    /**
     * Procesa una tanda de productos de B con ID mayor a $after_id.
     */
    public static function runBatch(array $from, array $to, int $after_id): array
    {
        $result = [
            'moved'           => [],
            'moved_published' => [],
            'skipped'         => [],
            'last_id'         => $after_id,
            'done'            => false,
        ];

        $products = self::getProductTemplates($from, $after_id, self::BATCH_SIZE);

        if (empty($products)) {
            $result['done'] = true;
            return $result;
        }

        $to_attrs = self::getCategoryAttributes($to);

        if (empty($to_attrs)) {
            throw new \Exception(esc_html__('The attributes of the destination category could not be loaded from Mercado Libre. Try again later.', 'meliconnect'));
        }

        $seller_id = $from['seller_meli_id'];
        $from_info = CategoryService::getCategoryInfo($from['category_id'], $seller_id);
        $to_info   = CategoryService::getCategoryInfo($to['category_id'], $seller_id);

        // Misma familia de guía de talles: la guía del producto sigue sirviendo.
        $same_domain = !empty($from_info['domain_id']) && ($from_info['domain_id'] ?? '') === ($to_info['domain_id'] ?? '');

        // Publicaciones en ML de la tanda, para no mover las que tienen ventas.
        $listing_ids = [];

        foreach ($products as $row) {
            $listing_ids[(int) $row->product_id] = self::getListingIds((int) $row->product_id);
        }

        $listings = self::getListingsData(array_merge([], ...array_values($listing_ids)), $seller_id);

        foreach ($products as $row) {

            $product_id        = (int) $row->product_id;
            $result['last_id'] = $product_id;
            $name              = get_the_title($product_id);

            $reason = self::getSkipReason($listing_ids[$product_id], $listings, $to['category_id']);

            if ($reason !== '') {
                $result['skipped'][] = [
                    'id'     => $product_id,
                    'name'   => $name,
                    'reason' => $reason,
                ];
                continue;
            }

            try {
                self::moveProduct($product_id, (int) $row->template_id, (int) $row->template_owner_id ?: $product_id, $to, $to_info, $to_attrs, $same_domain);
            } catch (\Throwable $e) {
                Helper::logData('Template merge: error moving product ' . $product_id . ': ' . $e->getMessage(), 'templates');

                $result['skipped'][] = [
                    'id'     => $product_id,
                    'name'   => $name,
                    'reason' => esc_html__('Error updating its template.', 'meliconnect'),
                ];
                continue;
            }

            $result['moved'][] = $product_id;

            if (!empty($listing_ids[$product_id])) {
                $result['moved_published'][] = $product_id;
            }
        }

        $result['done'] = count($products) < self::BATCH_SIZE;

        return $result;
    }

    /**
     * Al terminar: pasa a X los valores por defecto de B que X no tiene y,
     * si B quedó sin productos, la borra.
     */
    public static function finish(array $from, array $to): array
    {
        $to_attrs    = self::getCategoryAttributes($to);
        $from_values = SharedTemplate::getDefaults($from['id']);
        $to_values   = SharedTemplate::getDefaults($to['id']);
        $copied      = 0;

        if (!empty($to_attrs)) {

            foreach ($from_values as $attribute_id => $row) {

                if (isset($to_values[$attribute_id]) || !isset($to_attrs[$attribute_id])) {
                    continue;
                }

                $to_values[$attribute_id] = $row;
                $copied++;
            }

            if ($copied > 0) {
                SharedTemplate::saveDefaults($to['id'], array_map(function ($row) {
                    return [
                        'id'         => $row['meli_attribute_id'],
                        'name'       => $row['meli_attribute_name'],
                        'value_id'   => $row['meli_value_id'] ?? '',
                        'value_name' => $row['meli_value_name'] ?? '',
                        'required'   => !empty($row['required_tag']),
                    ];
                }, array_values($to_values)));
            }
        }

        $remaining = count(self::getProductTemplates($from, 0, 0));
        $deleted   = false;

        if ($remaining === 0) {
            SharedTemplate::delete($from['id']);
            $deleted = true;
        }

        return [
            'copied_defaults' => $copied,
            'remaining'       => $remaining,
            'deleted'         => $deleted,
        ];
    }

    /**
     * Productos (no en papelera) cuya plantilla propia es del vendedor y la
     * categoría de la plantilla compartida. Mismo criterio que
     * SharedTemplate::productCounts().
     *
     * @param int $limit 0 = todos
     *
     * @return object[] { product_id, template_id, template_owner_id }
     */
    protected static function getProductTemplates(array $shared, int $after_id, int $limit): array
    {
        global $wpdb;

        $templates = $wpdb->prefix . 'meliconnect_templates';
        $limit_sql = $limit > 0 ? $wpdb->prepare('LIMIT %d', $limit) : '';

        // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $rows = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT p.ID AS product_id, MAX(t.id) AS template_id, MAX(t.used_asoc_id) AS template_owner_id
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
                    AND t.category_id = %s
                    AND p.ID > %d
                GROUP BY p.ID
                ORDER BY p.ID ASC
                {$limit_sql}",
                (string) $shared['seller_meli_id'],
                (string) $shared['category_id'],
                $after_id
            )
        );
        // phpcs:enable

        return $rows ?: [];
    }

    /**
     * Cambia la categoría de la plantilla del producto a la de X.
     */
    protected static function moveProduct(int $product_id, int $template_id, int $template_owner_id, array $to, ?array $to_info, array $to_attrs, bool $same_domain): void
    {
        global $wpdb;

        $updated = Template::updateTemplateData($template_id, [
            'category_id'   => $to['category_id'],
            'category_name' => $to['category_name'] ?: ($to_info['name'] ?? ''),
            'category_path' => $to['category_path'] ?: ($to_info['path'] ?? ''),
        ]);

        if (!$updated) {
            throw new \Exception('Template ' . $template_id . ' could not be updated');
        }

        update_post_meta($product_id, 'meliconnect_meli_category_id', $to['category_id']);

        if (!empty($to_info['domain_id'])) {
            Template::createTemplateMeta($template_id, 'catalog_domain', $to_info['domain_id']);
        }

        Template::generateTemplateRulesSnapshot($template_id, $to['category_id'], $to['seller_meli_id'], array_values($to_attrs));

        // Atributos: se conservan los que existen en X (con los tags de X) y los custom.
        $table = $wpdb->prefix . 'meliconnect_template_attributes';

        foreach (Template::getTemplateAttributes($template_id) as $attr) {

            $attribute_id = (string) ($attr['meli_attribute_id'] ?? '');

            if (!empty($attr['is_custom_attribute']) || $attribute_id === '') {
                continue;
            }

            if (!isset($to_attrs[$attribute_id])) {
                $wpdb->delete($table, ['id' => $attr['id']]);
                continue;
            }

            $tags = $to_attrs[$attribute_id]['tags'] ?? [];

            $wpdb->update(
                $table,
                [
                    'allow_variations_tag'       => !empty($tags['allow_variations']) ? 1 : 0,
                    'variation_attribute_tag'    => !empty($tags['variation_attribute']) ? 1 : 0,
                    'grid_template_required_tag' => !empty($tags['grid_template_required']) ? 1 : 0,
                    'required_tag'               => !empty($tags['required']) ? 1 : 0,
                ],
                ['id' => $attr['id']]
            );
        }

        // Otra familia de talles: la guía de talles del producto ya no sirve.
        if (!$same_domain) {
            Template::deleteProductSizeGuide($product_id);
        }

        SharedTemplate::copyDefaultsToProductTemplate($to['id'], $template_id, $template_owner_id, $to_attrs);
    }

    /**
     * Motivo para no mover el producto, o '' si se puede mover.
     */
    protected static function getSkipReason(array $product_listing_ids, array $listings, string $to_category_id): string
    {
        foreach ($product_listing_ids as $listing_id) {

            if (!isset($listings[$listing_id])) {
                return esc_html__('Its Mercado Libre listing could not be checked.', 'meliconnect');
            }

            $listing = $listings[$listing_id];

            // La publicación ya no existe en ML: no hay nada que cambiar allá.
            if (!empty($listing['not_found'])) {
                continue;
            }

            // Ya está en X en ML (se cambió a mano): se puede mover.
            if ((string) ($listing['category_id'] ?? '') === $to_category_id) {
                continue;
            }

            if ((int) ($listing['sold_quantity'] ?? 0) > 0) {
                return esc_html__('Its listing has sales: Mercado Libre does not allow changing its category.', 'meliconnect');
            }
        }

        return '';
    }

    /**
     * Publicaciones de ML del producto: la principal y las deduplicadas.
     */
    protected static function getListingIds(int $product_id): array
    {
        $ids = [];

        $listing_id = get_post_meta($product_id, 'meliconnect_meli_listing_id', true);

        if (is_string($listing_id) && $listing_id !== '') {
            $ids[] = $listing_id;
        }

        $deduped = get_post_meta($product_id, 'meliconnect_meli_deduped_listing_ids', true);

        if (is_string($deduped) && $deduped !== '') {
            $decoded = json_decode($deduped, true);
            $deduped = is_array($decoded) ? $decoded : [];
        }

        foreach ((array) $deduped as $id) {
            if (is_scalar($id) && (string) $id !== '') {
                $ids[] = (string) $id;
            }
        }

        return array_values(array_unique($ids));
    }

    /**
     * @return array [ listing_id => [ category_id, sold_quantity ] | [ not_found => true ] ]
     *               (solo las que respondió ML)
     */
    protected static function getListingsData(array $listing_ids, $seller_id): array
    {
        $listing_ids = array_values(array_unique($listing_ids));
        $seller      = UserConnection::getUser($seller_id);
        $listings    = [];

        if (empty($listing_ids) || !$seller) {
            return $listings;
        }

        foreach (array_chunk($listing_ids, self::BATCH_SIZE) as $chunk) {

            $response = MeliconMeli::getWithHeader(
                'items?ids=' . implode(',', array_map('rawurlencode', $chunk)) . '&attributes=id,category_id,sold_quantity',
                $seller->access_token,
                true
            );

            // ML responde en el mismo orden pedido; en los 404 no siempre viene el id.
            foreach (array_values((array) ($response['body'] ?? [])) as $index => $item) {

                $code = (int) ($item['code'] ?? 0);
                $id   = $item['body']['id'] ?? ($chunk[$index] ?? '');

                if ($id === '') {
                    continue;
                }

                if ($code === 404) {
                    $listings[$id] = ['not_found' => true];
                    continue;
                }

                if ($code === 200) {
                    $listings[$id] = $item['body'];
                }
            }
        }

        return $listings;
    }

    /**
     * @return array [ meli_attribute_id => atributo ] de la categoría de la plantilla
     */
    protected static function getCategoryAttributes(array $shared): array
    {
        $attrs = [];

        foreach ((array) CategoryService::getCategoryAttributes($shared['category_id'], $shared['seller_meli_id']) as $attr) {
            $attr = json_decode(wp_json_encode($attr), true);

            if (!empty($attr['id'])) {
                $attrs[$attr['id']] = $attr;
            }
        }

        return $attrs;
    }
}
