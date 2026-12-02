<?php

namespace Meliconnect\Meliconnect\Core\Services;

use Meliconnect\Meliconnect\Core\Helpers\Helper;
use Meliconnect\Meliconnect\Core\Models\SharedTemplate;
use Meliconnect\Meliconnect\Core\Models\Template;
use Meliconnect\Meliconnect\Core\Services\SizeChartSources\BodyReferenceSource;
use Meliconnect\Meliconnect\Core\Services\SizeChartSources\NovaSizeGuideSource;

if (! defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

/**
 * Arma la guía de talles de Mercado Libre a partir de los datos que ya tiene
 * el producto en WooCommerce:
 * - detecta el talle de cada variación,
 * - precarga las medidas desde fuentes de la tienda (Nova o el filtro
 *   `meliconnect_size_chart_measures`),
 * - elige la equivalencia (FILTRABLE_SIZE) del talle,
 * - y, antes de exportar, crea la guía sola cuando tiene datos suficientes.
 *
 * Nunca modifica guías ya asociadas al producto.
 */
class SizeChartAutoService
{
    const META_AUTO_HASH  = '_meliconnect_size_chart_auto_hash';
    const META_AUTO_ERROR = '_meliconnect_size_chart_auto_error';

    /* Claves que ya se usaban antes; se mantienen para no cambiar resultados previos */
    protected static $legacy_size_keys = [
        'pa_talle',
        'pa_size',
        'pa_sizes',
        'pa_geral',
        'talle',
        'size',
        'sizes',
    ];

    /* Palabras que identifican un atributo de talle (nombre o slug normalizado) */
    protected static $size_words = [
        'talle',
        'talles',
        'talla',
        'tallas',
        'size',
        'sizes',
        'tamano',
        'tamanos',
        'tamanho',
    ];

    /* Grupos de talles equivalentes entre países (AR / MX / BR / internacional) */
    protected static $size_equivalences = [
        ['XXS', '2XS', '2XCH', 'XXCH'],
        ['XS', 'XCH', 'PP'],
        ['S', 'CH', 'P'],
        ['M'],
        ['L', 'G'],
        ['XL', 'XG', 'GG'],
        ['XXL', '2XL', '2XG', 'XXG', 'EG'],
        ['XXXL', '3XL', '3XG', 'XXXG', 'EGG'],
        ['XXXXL', '4XL', '4XG'],
        ['UNICO', 'UNICA', 'U', 'TU'],
    ];

    /* Talle único: ML no lo tiene en las equivalencias (FILTRABLE_SIZE) ni hay medidas de referencia */
    protected static $one_size_tokens = ['UNICO', 'UNICA', 'U', 'TU'];

    /**
     * "Talle M" => "M", " talle único " => "UNICO", "38/40" => "38/40".
     */
    public static function normalizeSizeToken(string $size): string
    {
        $size = strtoupper(remove_accents(trim($size)));
        $size = preg_replace('/\s+/', ' ', $size);
        $size = preg_replace('/^(TALLES?|TALLAS?|SIZES?|TAMANO)\s*[:\-]?\s*/', '', $size);

        return trim($size);
    }

    /**
     * Etiqueta de talle aceptada por Mercado Libre: sin el prefijo "Talle",
     * "Talla" o "Size" (ML rechaza "Talle S"), conservando mayúsculas y
     * acentos. "Talle S" => "S", "Talle Único" => "Único", "M" => "M".
     */
    public static function cleanSizeLabel(string $size): string
    {
        $size = trim(preg_replace('/\s+/u', ' ', $size));
        $clean = trim(preg_replace('/^(talles?|tallas?|sizes?|tama(n|ñ)o)\s*[:\-]?\s*/iu', '', $size));

        return $clean !== '' ? $clean : $size;
    }

    public static function isSizeAttribute(string $attribute_key, $product = null): bool
    {
        $key = strtolower($attribute_key);

        if (in_array($key, self::$legacy_size_keys, true)) {
            return true;
        }

        $candidates = [preg_replace('/^pa_/', '', $key)];

        if (function_exists('wc_attribute_label')) {
            $candidates[] = wc_attribute_label($attribute_key, $product);
        }

        foreach ($candidates as $candidate) {

            $normalized = strtolower(remove_accents((string) $candidate));
            $words = preg_split('/[^a-z0-9]+/', $normalized, -1, PREG_SPLIT_NO_EMPTY);

            if (array_intersect($words, self::$size_words)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Talle de una variación tal como se muestra en la tienda (nombre del
     * término, no el slug). Devuelve '' si la variación no tiene talle.
     */
    public static function getVariationSizeLabel(\WC_Product $variation, $parent = null): string
    {
        foreach ($variation->get_attributes() as $attr_key => $attr_value) {

            if ($attr_value === '' || $attr_value === null) {
                continue;
            }

            if (!self::isSizeAttribute((string) $attr_key, $parent)) {
                continue;
            }

            if (taxonomy_exists($attr_key)) {

                $term = get_term_by('slug', $attr_value, $attr_key);

                if ($term && !is_wp_error($term)) {
                    return trim($term->name);
                }
            }

            return trim((string) $attr_value);
        }

        return '';
    }

    /**
     * Medidas disponibles para el producto, por talle normalizado y
     * atributo base de Mercado Libre. Los valores pueden ser un número
     * (ej: 45) o un rango ['from' => 86, 'to' => 90].
     *
     * Prioridad: medidas de la tienda (Nova o el filtro), después las de la
     * plantilla de la categoría (Plantillas) y por último la tabla de
     * referencia del cuerpo de Ajustes, cada una solo completa lo que falta.
     *
     * @param array  $size_labels Talles de las variaciones (ej: "Talle S").
     * @param string $gender      Género de la guía (ej: "Mujer").
     */
    public static function getMeasures(int $product_id, array $size_labels = [], string $gender = ''): array
    {
        $measures = NovaSizeGuideSource::getMeasures($product_id);

        /**
         * Permite a una tienda aportar las medidas de sus prendas.
         *
         * @param array $measures   [ 'M' => [ 'GARMENT_CHEST_WIDTH' => 50, ... ], ... ]
         * @param int   $product_id
         */
        $measures = apply_filters('meliconnect_size_chart_measures', $measures, $product_id);

        if (!is_array($measures)) {
            $measures = [];
        }

        // Medidas cargadas en la plantilla de la categoría (Plantillas).
        $template_measures = SharedTemplate::getSizeMeasuresForProduct($product_id, $gender);

        foreach ($size_labels as $size_label) {

            $token = self::normalizeSizeToken((string) $size_label);

            if ($token === '') {
                continue;
            }

            $template_size = $template_measures[$token] ?? null;

            // "CH" en la tienda y "S" en la plantilla (o al revés).
            if ($template_size === null) {

                $international = self::getInternationalSize($token);

                foreach ($template_measures as $template_token => $values) {
                    if (self::getInternationalSize((string) $template_token) === $international) {
                        $template_size = $values;
                        break;
                    }
                }
            }

            foreach ((array) $template_size as $attribute => $value) {
                if (!isset($measures[$token][$attribute])) {
                    $measures[$token][$attribute] = $value;
                }
            }
        }

        if ($gender === '') {
            return $measures;
        }

        // La tabla de Ajustes solo completa lo que todavía falta.
        foreach ($size_labels as $size_label) {

            $token = self::normalizeSizeToken((string) $size_label);

            if ($token === '') {
                continue;
            }

            $body = BodyReferenceSource::getMeasures($gender, self::getReferenceSize($token));

            foreach ($body as $attribute => $range) {
                if (!isset($measures[$token][$attribute])) {
                    $measures[$token][$attribute] = $range;
                }
            }
        }

        return $measures;
    }

    /**
     * "CH" => "S", "G" => "L", "2XG" => "XXL". Si no tiene equivalencia lo deja igual.
     */
    public static function getInternationalSize(string $token): string
    {
        foreach (self::$size_equivalences as $group) {
            if (in_array($token, $group, true)) {
                return $group[0];
            }
        }

        return $token;
    }

    public static function isOneSize(string $token): bool
    {
        return in_array($token, self::$one_size_tokens, true);
    }

    /**
     * Talle internacional que representa a un talle único ("Único", "TU"…)
     * cuando ML exige un talle real: la equivalencia (FILTRABLE_SIZE) solo
     * va de 3XS a 10XL. Por defecto "M".
     */
    public static function getOneSizeEquivalent(): string
    {
        /**
         * Talle que se usa como equivalencia y medidas de referencia de los talles únicos.
         *
         * @param string $size Talle internacional (ej: "M", "L").
         */
        $size = self::getInternationalSize(
            self::normalizeSizeToken((string) apply_filters('meliconnect_size_chart_one_size_equivalent', 'M'))
        );

        return ($size !== '' && !self::isOneSize($size)) ? $size : 'M';
    }

    /**
     * Talle con el que se buscan las medidas de referencia del cuerpo:
     * el internacional, o la equivalencia si es un talle único.
     */
    public static function getReferenceSize(string $token): string
    {
        return self::isOneSize($token)
            ? self::getOneSizeEquivalent()
            : self::getInternationalSize($token);
    }

    /**
     * Género cargado en la plantilla del producto (ej: "Mujer").
     */
    public static function getProductGender(int $product_id): string
    {
        $template_id = get_post_meta($product_id, 'meliconnect_asoc_template_id', true);

        if (empty($template_id)) {
            return '';
        }

        $attribute = Template::getTemplateAttributeByIds($template_id, 'GENDER');

        if (empty($attribute->meli_value_name)) {
            $attribute = SharedTemplate::getDefaultForProductTemplate($template_id, 'GENDER');
        }

        return (string) ($attribute->meli_value_name ?? '');
    }

    /**
     * Busca el valor de la lista (ej: equivalencias) que corresponde al talle.
     */
    public static function findEquivalentValue(string $size_label, array $values): ?array
    {
        $token = self::normalizeSizeToken($size_label);

        if ($token === '' || empty($values)) {
            return null;
        }

        $candidates = [$token];

        foreach (self::$size_equivalences as $group) {
            if (in_array($token, $group, true)) {
                $candidates = array_merge($candidates, $group);
                break;
            }
        }

        foreach ($candidates as $candidate) {
            foreach ($values as $value) {
                if (self::normalizeSizeToken((string) ($value['name'] ?? '')) === $candidate) {
                    return $value;
                }
            }
        }

        // La lista no tiene talle único (ej: FILTRABLE_SIZE): usa su equivalencia.
        if (self::isOneSize($token)) {
            return self::findEquivalentValue(self::getOneSizeEquivalent(), $values);
        }

        return null;
    }

    /**
     * Fila de la tabla precargada para un talle.
     *
     * @param bool $use_value_ids true para crear la guía (los select se envían por id),
     *                            false para mostrar el formulario (se comparan por nombre).
     */
    public static function buildPrefillRow(
        string $size_label,
        array $measures,
        array $row_attributes,
        bool $use_value_ids = false
    ): array {
        $row = [];

        if ($size_label === '') {
            return $row;
        }

        $size_measures = $measures[self::normalizeSizeToken($size_label)] ?? [];

        foreach ($row_attributes as $attribute) {

            $id = $attribute['id'] ?? '';

            if ($id === 'SIZE') {
                $row['SIZE'] = self::cleanSizeLabel($size_label);
                continue;
            }

            if (isset($attribute['type']) && $attribute['type'] === 'range') {

                $base = preg_replace('/_FROM$/', '', (string) $attribute['from']);

                if (isset($size_measures[$base])) {

                    $measure = $size_measures[$base];

                    if (is_array($measure)) {
                        $row[$attribute['from']] = (string) ($measure['from'] ?? '');

                        if (isset($measure['to']) && !empty($attribute['to'])) {
                            $row[$attribute['to']] = (string) $measure['to'];
                        }
                    } else {
                        $row[$attribute['from']] = (string) $measure;
                    }
                }

                continue;
            }

            if (!empty($attribute['values'])) {

                $value = self::findEquivalentValue($size_label, $attribute['values']);

                if ($value) {
                    $row[$id] = $use_value_ids
                        ? (string) ($value['id'] ?? '')
                        : (string) ($value['name'] ?? '');
                }

                continue;
            }

            if (isset($size_measures[$id])) {
                $row[$id] = is_array($size_measures[$id])
                    ? (string) ($size_measures[$id]['from'] ?? '')
                    : (string) $size_measures[$id];
            }
        }

        return $row;
    }

    /**
     * Agrupa las variaciones del producto por talle: [ talle => [variation_id, ...] ].
     */
    public static function groupVariationsBySize(\WC_Product $product): array
    {
        $groups = [];

        foreach ($product->get_children() as $variation_id) {

            $variation = wc_get_product($variation_id);

            if (!$variation) {
                continue;
            }

            $size = self::getVariationSizeLabel($variation, $product);

            if ($size === '') {
                continue;
            }

            $groups[$size][] = (int) $variation_id;
        }

        return $groups;
    }

    public static function categoryRequiresSizeGrid($category_id, $seller_id): bool
    {
        if (empty($category_id) || empty($seller_id)) {
            return false;
        }

        // Se exporta seguido (sync): cacheamos la respuesta para no consultar ML cada vez.
        $cache_key = 'meliconnect_size_grid_req_' . sanitize_key($category_id);
        $cached = get_transient($cache_key);

        if ($cached === 'yes' || $cached === 'no') {
            return $cached === 'yes';
        }

        $attributes = CategoryService::getCategoryAttributes($category_id, $seller_id);

        if (empty($attributes)) {
            return false;
        }

        $requires = false;

        foreach ((array) $attributes as $attribute) {

            $attribute_id = is_object($attribute)
                ? ($attribute->id ?? '')
                : ($attribute['id'] ?? '');

            if ($attribute_id === 'SIZE_GRID_ROW_ID') {
                $requires = true;
                break;
            }
        }

        set_transient($cache_key, $requires ? 'yes' : 'no', 12 * HOUR_IN_SECONDS);

        return $requires;
    }

    /**
     * La categoría tiene el atributo SIZE (lo pida o no con guía de talles).
     */
    public static function categoryHasSizeAttribute($category_id, $seller_id): bool
    {
        if (empty($category_id) || empty($seller_id)) {
            return false;
        }

        $cache_key = 'meliconnect_size_attr_' . sanitize_key($category_id);
        $cached = get_transient($cache_key);

        if ($cached === 'yes' || $cached === 'no') {
            return $cached === 'yes';
        }

        $attributes = CategoryService::getCategoryAttributes($category_id, $seller_id);

        if (empty($attributes)) {
            return false;
        }

        $has_size = false;

        foreach ((array) $attributes as $attribute) {

            $attribute_id = is_object($attribute)
                ? ($attribute->id ?? '')
                : ($attribute['id'] ?? '');

            if ($attribute_id === 'SIZE') {
                $has_size = true;
                break;
            }
        }

        set_transient($cache_key, $has_size ? 'yes' : 'no', 12 * HOUR_IN_SECONDS);

        return $has_size;
    }

    public static function getLastAutoError(int $product_id): string
    {
        return (string) get_post_meta($product_id, self::META_AUTO_ERROR, true);
    }

    /**
     * Crea la guía de talles del producto si la categoría la exige, el producto
     * todavía no tiene una y hay datos suficientes. Pensado para correr antes
     * de exportar: nunca lanza excepciones ni frena la exportación.
     *
     * @return array [ 'status' => skipped|exists|incomplete|error|created, 'message' => string ]
     */
    public static function ensureForProduct(int $product_id): array
    {
        try {

            $product = wc_get_product($product_id);

            if (!$product || !$product->is_type('variable') || empty($product->get_children())) {
                return self::result('skipped', 'Product is not variable.');
            }

            if (SizeChartService::getProductSizeChartData($product_id)) {
                return self::result('exists', 'Product already has a size chart.');
            }

            $category_id = get_post_meta($product_id, 'meliconnect_meli_category_id', true);
            $seller_id   = get_post_meta($product_id, 'meliconnect_meli_seller_id', true);

            if (!self::categoryRequiresSizeGrid($category_id, $seller_id)) {
                return self::result('skipped', 'Category does not require a size chart.');
            }

            $groups = self::groupVariationsBySize($product);

            if (empty($groups)) {
                return self::fail(
                    $product_id,
                    'incomplete',
                    __('Size guide could not be created automatically: no size attribute was found in the variations.', 'meliconnect')
                );
            }

            $measures = self::getMeasures(
                $product_id,
                array_keys($groups),
                self::getProductGender($product_id)
            );
            $sizes_with_measures = 0;

            foreach (array_keys($groups) as $size) {
                if (!empty($measures[self::normalizeSizeToken((string) $size)])) {
                    $sizes_with_measures++;
                }
            }

            if ($sizes_with_measures === 0) {
                return self::fail(
                    $product_id,
                    'incomplete',
                    __('Size guide could not be created automatically: no size measurements were found for this product. Complete it in the Size Guide tab.', 'meliconnect')
                );
            }

            $requirements = SizeChartService::getSizeChartRequirements($product_id);

            $service = new SizeChartService(
                $product_id,
                $requirements['meli'],
                $requirements['seller_data'],
                $requirements['domain_id'],
                $requirements['template_id']
            );

            $service
                ->fetchTechnicalSpecs($requirements['attributes'])
                ->parseSchema();

            $chart_values = $service->getDefaultChartValues();

            /*
             * No validamos acá los atributos de la guía (ej: Marca): ML los
             * marca como "required" pero acepta la guía sin ellos. Si falta
             * algo realmente obligatorio, el rechazo de ML queda en el aviso.
             */

            $rows = [];

            foreach ($groups as $size => $variation_ids) {

                $row = self::buildPrefillRow((string) $size, $measures, $service->getRowAttributes(), true);

                $row['variation_ids'] = $variation_ids;

                $rows[$size] = $row;
            }

            /*
             * Si ya fallamos con exactamente los mismos datos no volvemos a
             * llamar a Mercado Libre en cada exportación.
             */
            $hash = md5(wp_json_encode([$chart_values, $rows, $requirements['domain_id']]));

            if (
                get_post_meta($product_id, self::META_AUTO_HASH, true) === $hash
                && self::getLastAutoError($product_id) !== ''
            ) {
                return self::result('error', self::getLastAutoError($product_id));
            }

            $service
                ->deleteDraft()
                ->storeSchema()
                ->storeFields()
                ->storeRows($rows);

            $response = $service->createChart($chart_values, $rows);

            if (empty($response) || !empty($response['body']['error']) || empty($response['body']['id'])) {

                update_post_meta($product_id, self::META_AUTO_HASH, $hash);

                return self::fail(
                    $product_id,
                    'error',
                    __('Mercado Libre rejected the automatic size guide:', 'meliconnect')
                        . '<br>' . SizeChartService::getChartErrorMessage($response)
                );
            }

            $chart_id = $service->persistCreatedChart($response, '');

            delete_post_meta($product_id, self::META_AUTO_HASH);
            delete_post_meta($product_id, self::META_AUTO_ERROR);

            Helper::logData("Product {$product_id}: size chart {$chart_id} created automatically.", 'size-chart');

            return self::result('created', $chart_id);
        } catch (\Throwable $e) {

            Helper::logData("Product {$product_id}: automatic size chart skipped. " . $e->getMessage(), 'size-chart');

            return self::result('skipped', $e->getMessage());
        }
    }

    protected static function fail(int $product_id, string $status, string $message): array
    {
        update_post_meta($product_id, self::META_AUTO_ERROR, $message);

        Helper::logData("Product {$product_id}: " . wp_strip_all_tags($message), 'size-chart');

        return self::result($status, $message);
    }

    protected static function result(string $status, string $message): array
    {
        return [
            'status'  => $status,
            'message' => $message,
        ];
    }
}
