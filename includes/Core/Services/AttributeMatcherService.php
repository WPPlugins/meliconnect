<?php

namespace Meliconnect\Meliconnect\Core\Services;

if (! defined('ABSPATH')) {
    exit;
}

use Meliconnect\Meliconnect\Core\Helpers\Helper;

class AttributeMatcherService
{
    protected static $attribute_synonyms = [

        'marca' => [
            'marca',
            'brand',
            'fabricante',
            'maker',
            'manufacturer',
            'marca del producto',
            'marca fabricante',
            'marca do produto',
        ],

        'modelo' => [
            'modelo',
            'model',
            'modelo del producto',
            'modelo do produto',
            'referencia',
            'ref',
        ],

        'color' => [
            'color',
            'colour',
            'cor',
            'color principal',
            'color del producto',
        ],

        'talle' => [
            'talle',
            'talla',
            'size',
            'sizes',
            'size name',
            'tamaño',
            'tamano',
            'tamanho',
            'medida',
        ],

        'material' => [
            'material',
            'materia',
            'material principal',
            'material do produto',
        ],

        'genero' => [
            'genero',
            'género',
            'gender',
            'sexo',
            'gênero',
        ],

        'peso' => [
            'peso',
            'weight',
            'peso del producto',
            'peso do produto',
        ],

        'dimensiones' => [
            'dimensiones',
            'dimensions',
            'medidas',
            'tamaño del producto',
            'dimensoes',
            'dimensões',
        ],

        'capacidad' => [
            'capacidad',
            'capacity',
            'volumen',
            'volume',
            'capacidade',
        ],

        'linea' => [
            'linea',
            'línea',
            'line',
            'linha',
        ],
    ];


    public static function resolveWooAttributeValue($woo_product_id, $meli_attr)
    {
        Helper::logData('--- PRODUCT Attribute Matching ---', 'custom-export');

        Helper::logData('meli_attr:' . var_export($meli_attr['id'], true), 'custom-export');

        $product = wc_get_product($woo_product_id);

        if (!$product) {
            //Helper::logData('Product not found', 'custom-export');
            return null;
        }

        /**
         * Si es variación, también traer atributos del padre
         */
        $woo_attributes = $product->get_attributes();

        if ($product->is_type('variation')) {
            $parent = wc_get_product($product->get_parent_id());

            if ($parent) {
                $woo_attributes = array_merge(
                    $parent->get_attributes(),
                    $woo_attributes
                );
            }
        }



        $meli_name  = self::normalize($meli_attr['name']);
        $meli_id    = strtoupper($meli_attr['id'] ?? '');


        /**
         * GTIN should never use fuzzy matching
         */
        if (self::isGtinAttribute($meli_id)) {
            Helper::logData('GTIN attribute detected: ' . var_export($meli_id, true) . '. Skipping fuzzy matching', 'custom-export');
            return self::resolveGtinValue($product);
        }


        // =========================
        // FALLBACK BRAND -> Use WooCommerce Brands
        // =========================
        if ($meli_id === 'BRAND') {

            $brands = wp_get_post_terms($product->get_id(), 'product_brand');

            if (!is_wp_error($brands) && !empty($brands)) {

                $brand = reset($brands);

                Helper::logData(
                    'Brand resolved from WooCommerce Brand taxonomy: ' . $brand->name,
                    'custom-export'
                );

                return [
                    'id'     => null,
                    'name'   => $brand->name,
                    'struct' => null,
                ];
            }
        }

        $meli_group = self::getSynonymGroup($meli_name);
        $tokenized_meli_name = self::tokenize($meli_name);

        $best_match = null;
        $best_score = 0;



        // =========================
        // 1. MATCH CONTRA ATRIBUTOS WOO
        // =========================
        foreach ($woo_attributes as $key => $attribute) {
            /* if($key == 'genero') { */
            Helper::logData('Woo attribute KEY: ' . var_export($key, true), 'custom-export');
            /* } */


            $woo_name = null;

            /**
             * ✔ Caso 1: atributo estándar
             */
            if (is_object($attribute) && method_exists($attribute, 'get_name')) {

                $woo_name = wc_attribute_label($attribute->get_name());
            }

            /**
             * ✔ Caso 2: variación (attribute_pa_color)
             */
            elseif (is_string($key)) {

                $woo_name = str_replace('attribute_', '', $key);
                $woo_name = str_replace('pa_', '', $woo_name);
            }

            if (!$woo_name) {
                Helper::logData('Attribute skipped', 'custom-export');
                continue;
            }

            $woo_name = self::normalize($woo_name);

            /* Helper::logData('Key: ' . var_export($key, true), 'custom-export');
            Helper::logData('Woo name: ' . var_export($woo_name, true), 'custom-export'); */

            /**
             * Exact match shortcut
             */
            $exactMatch = self::resolveExactAttributeMatch($meli_name, $woo_name, $attribute, $key, $product, $woo_product_id, $meli_attr);

            if ($exactMatch !== null) {
                return $exactMatch;
            }


            $tokenized_woo_name = self::tokenize($woo_name);


            $score = self::scoreAttributeMatch($tokenized_meli_name, $tokenized_woo_name);

            $woo_group = self::getSynonymGroup($woo_name);

            if ($meli_group && $woo_group && $meli_group === $woo_group) {
                $score += 5;
            }

            /* if ($meli_attr['id'] == 'GENDER') { */
            if ($key == 'genero') {
                Helper::logData(['meli'  => $tokenized_meli_name, 'woo'   => $tokenized_woo_name, 'score' => $score], 'custom-export');
            }

            if ($score > $best_score) {
                $best_score = $score;
                $best_match = [
                    'attribute' => $attribute,
                    'key'       => $key
                ];
            }
        }


        $required_score = max(3, count($tokenized_meli_name) * 3);

        //Helper::logData(['Best match score' => $best_score], 'custom-export');
        //Helper::logData('Compare best score' . $required_score, 'custom-export');

        /**
         * ✔ MATCH ENCONTRADO
         */
        if (
            !empty($tokenized_meli_name) &&
            $best_score >= $required_score &&
            $best_match
        ) {

            //Helper::logData(['BEST MATCH FOUND', 'score' => $best_score], 'custom-export');

            $attribute = $best_match['attribute'];
            $key       = $best_match['key'];

            /**
             * 🔥 Caso 1: objeto (producto normal)
             */
            if (is_object($attribute) && method_exists($attribute, 'get_name')) {
                return self::extractWooAttributeValue($attribute, $woo_product_id, $meli_attr);
            }

            /**
             * 🔥 Caso 2: variación (key => value)
             */
            if (is_string($key)) {

                $variation_attributes = $product->get_attributes();

                if (isset($variation_attributes[$key])) {

                    $value = $variation_attributes[$key];

                    if (!empty($value)) {

                        return [
                            'id'     => null,
                            'name'   => $value,
                            'struct' => null
                        ];
                    }
                }
            }
        }

        // =========================
        // 2. FALLBACK DIMENSIONES
        // =========================
        //Helper::logData('No attribute match, trying dimensions...', 'custom-export');

        $dimension_attrs = ['WIDTH', 'HEIGHT', 'DEPTH', 'LENGTH', 'MAX_HEIGHT'];

        if (in_array($meli_id, $dimension_attrs)) {

            $length = $product->get_length();
            $width  = $product->get_width();
            $height = $product->get_height();

            //Helper::logData(['length' => $length, 'width'  => $width, 'height' => $height, 'meli_attr_id' => $meli_id], 'custom-export');

            $value = null;

            switch ($meli_id) {
                case 'WIDTH':
                    $value = $width;
                    break;

                case 'HEIGHT':
                case 'MAX_HEIGHT':
                    $value = $height;
                    break;

                case 'DEPTH':
                case 'LENGTH':
                    $value = $length;
                    break;
            }

            if (!empty($value)) {

                $unit = get_option('woocommerce_dimension_unit', 'cm');
                $unit = strtolower($unit);

                $unit_map = [
                    'cm' => 'cm',
                    'm'  => 'm',
                    'mm' => 'mm',
                    'in' => 'in',
                ];

                $unit = $unit_map[$unit] ?? 'cm';

                return [
                    'id'   => null,
                    'name' => $value . ' ' . $unit,
                    'struct' => [
                        'number' => (float) $value,
                        'unit'   => strtoupper($unit),
                    ]
                ];
            }
        }


        

        Helper::logData('No match found at all for ' . $woo_name . ' (' . $woo_product_id . ')', 'custom-export');

        return null;
    }

    public static function isGtinAttribute($attrId)
    {
        return in_array($attrId, ['GTIN', 'EAN', 'UPC', 'ISBN'], true);
    }

    protected static function resolveExactAttributeMatch($meli_name, $woo_name, $attribute, $key, $product, $woo_product_id, $meli_attr = [])
    {

        if ($meli_name !== $woo_name) {
            return null;
        }

        Helper::logData([
            'EXACT MATCH FOUND',
            'meli_attr' => json_encode($meli_attr,  JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'meli' => $meli_name,
            'woo'  => $woo_name,
            'attribute' => json_encode($attribute,   JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ], 'custom-export');

        /**
         * Caso atributo Woo normal
         */
        if (is_object($attribute) && method_exists($attribute, 'get_name')) {

            return self::extractWooAttributeValue(
                $attribute,
                $woo_product_id,
                $meli_attr
            );
        }


        /**
         * Caso variación
         */
        if (is_string($key)) {

            $variation_attributes = $product->get_attributes();

            if (isset($variation_attributes[$key])) {

                $value = $variation_attributes[$key];

                $matchedValue = self::resolveMeliValue($value, $meli_attr);


                if (!empty($value)) {

                    return [
                        'id'     => $matchedValue['id'] ?? null,
                        'name'   => $matchedValue['name'] ?? $value,
                        'struct' => null,
                    ];
                }
            }
        }

        return null;
    }

    /**
     * Busca el atributo MELI que mejor coincide con un nombre Woo.
     */
    public static function findBestMatch(
        string $wooName,
        array $meliAttributes
    ) {

        $bestMatch = null;
        $bestScore = 0;

        $wooNameNormalized = self::normalize($wooName);
        $wooTokens         = self::tokenize($wooNameNormalized);
        $wooGroup          = self::getSynonymGroup($wooNameNormalized);

        foreach ($meliAttributes as $attribute) {

            if (empty($attribute->name)) {
                continue;
            }

            $meliNameNormalized = self::normalize($attribute->name);

            /**
             * Exact match
             */
            if ($meliNameNormalized === $wooNameNormalized) {
                return $attribute;
            }

            $meliTokens = self::tokenize($meliNameNormalized);

            $score = self::scoreAttributeMatch(
                $wooTokens,
                $meliTokens
            );

            $meliGroup = self::getSynonymGroup(
                $meliNameNormalized
            );

            if (
                $wooGroup &&
                $meliGroup &&
                $wooGroup === $meliGroup
            ) {
                $score += 5;
            }

            if ($score > $bestScore) {
                $bestScore = $score;
                $bestMatch = $attribute;
            }
        }

        $requiredScore = max(
            3,
            count($wooTokens) * 3
        );

        if ($bestScore >= $requiredScore) {
            return $bestMatch;
        }

        return null;
    }

    protected static function resolveGtinValue($product)
    {
        if (!$product) {
            return null;
        }

        /**
         * Posibles fuentes de GTIN
         */
        $possibleValues = [];

        /**
         * SKU
         */
        $sku = $product->get_sku();

        if (!empty($sku)) {
            $possibleValues[] = $sku;
        }

        /**
         * Meta comunes
         */
        $metaKeys = [
            '_gtin',
            '_ean',
            '_upc',
            '_isbn',
            'gtin',
            'ean',
            'upc',
            'isbn',
        ];

        foreach ($metaKeys as $metaKey) {

            $metaValue = get_post_meta(
                $product->get_id(),
                $metaKey,
                true
            );

            if (!empty($metaValue)) {
                Helper::logData('POSIBLE GTIN in metaKeys using ' . $metaKey . ' value: ', $metaValue);
                $possibleValues[] = $metaValue;
            }
        }


        /**
         * Buscar también en atributos Woo
         */
        $attributes = $product->get_attributes();

        foreach ($attributes as $attribute) {

            if (!is_object($attribute) || !method_exists($attribute, 'get_name')) {
                continue;
            }

            $attrName = self::normalize(
                wc_attribute_label($attribute->get_name())
            );

            $gtinAliases = [
                'gtin',
                'ean',
                'upc',
                'isbn',
                'codigo de barras',
                'codigo universal de producto',
                'codigo universal',
            ];

            if (!in_array($attrName, $gtinAliases, true)) {
                continue;
            }

            $value = self::extractWooAttributeValue(
                $attribute,
                $product->get_id()
            );

            if (!empty($value['name'])) {
                Helper::logData('POSIBLE GTIN in attributes using ' . $attrName . ' value: ' . $value['name'], 'custom-export');
                $possibleValues[] = $value['name'];
            }
        }

        /**
         * Limpiar y validar
         */
        foreach ($possibleValues as $value) {

            $value = trim((string) $value);

            /**
             * dejar solo números y X
             */
            $normalized = preg_replace('/[^0-9X]/i', '', $value);

            if (empty($normalized)) {
                continue;
            }

            /**
             * Longitudes válidas:
             * EAN8  = 8
             * UPC   = 12
             * EAN13 = 13
             * GTIN14= 14
             * ISBN10= 10
             */
            $length = strlen($normalized);

            $validLengths = [8, 10, 12, 13, 14];

            if (!in_array($length, $validLengths, true)) {
                continue;
            }

            /**
             * Evitar valores basura
             */
            if (!preg_match('/^[0-9X]+$/i', $normalized)) {
                continue;
            }

            /**
             * GTIN válido encontrado
             */
            Helper::logData(['Found valid GTIN : ' . json_encode(['woo_product_id' => $product->get_id(), 'gtin' => $normalized, 'length' => $length]), 'custom-export']);

            return [
                'id'   => null,
                'name' => $normalized,
            ];
        }

        if (Helper::canGenerateInternalGtin()) {
            $generated = get_post_meta($product->get_id(), '_meliconnect_generated_gtin', true);

            if (!empty($generated)) {

                Helper::logData([
                    'Using previously generated internal GTIN',
                    'woo_product_id' => $product->get_id(),
                    'gtin' => $generated,
                ], 'custom-export');

                return [
                    'id'   => null,
                    'name' => $generated,
                ];
            }
        }

        return null;
    }


    protected static function extractWooAttributeValue(
        $attribute,
        $woo_product_id,
        $meli_attr = []
    ) {
        if ($attribute->is_taxonomy()) {

            $terms = wc_get_product_terms(
                $woo_product_id,
                $attribute->get_name(),
                ['fields' => 'names']
            );

            if (!empty($terms)) {
                return self::resolveMeliValue(
                    $terms[0],
                    $meli_attr
                );
            }
        } else {

            $options = $attribute->get_options();

            if (!empty($options)) {
                return self::resolveMeliValue(
                    $options[0],
                    $meli_attr
                );
            }
        }

        return null;
    }

    protected static function resolveMeliValue($value, $meli_attr = [])
    {
        $result = [
            'id'   => null,
            'name' => $value,
        ];

        if (
            empty($meli_attr['values'])
            || !is_array($meli_attr['values'])
        ) {
            return $result;
        }

        $normalizedValue = self::normalize($value);

        foreach ($meli_attr['values'] as $meliValue) {

            if (
                empty($meliValue['name'])
            ) {
                continue;
            }

            if (
                self::normalize($meliValue['name']) === $normalizedValue
            ) {
                $result['id']   = $meliValue['id'];
                $result['name'] = $meliValue['name'];

                return $result;
            }
        }

        return $result;
    }

    public static function normalize(string $string): string
    {
        return strtolower(
            remove_accents(
                trim($string)
            )
        );
    }

    public static function tokenize(string $string): array
    {
        $stopwords = [
            'de',
            'del',
            'la',
            'el',
            'los',
            'las',
            'y',
            'en',
            'para',
            'con',
            'sin',
            'producto',
            'item',
        ];

        $tokens = explode(
            ' ',
            self::normalize($string)
        );

        return array_values(
            array_filter(
                $tokens,
                function ($token) use ($stopwords) {

                    return
                        mb_strlen($token) > 2 &&
                        !in_array(
                            $token,
                            $stopwords,
                            true
                        );
                }
            )
        );
    }

    public static function scoreAttributeMatch(
        array $wooTokens,
        array $meliTokens
    ): int {

        $score = 0;

        foreach ($wooTokens as $wooToken) {

            foreach ($meliTokens as $meliToken) {

                if ($wooToken === $meliToken) {

                    $score += 3;
                } elseif (

                    mb_strlen($wooToken) > 3 &&
                    mb_strlen($meliToken) > 3 &&
                    (
                        strpos($wooToken, $meliToken) !== false ||
                        strpos($meliToken, $wooToken) !== false
                    )
                ) {

                    $score += 1;
                }
            }
        }

        return $score;
    }

    public static function getSynonymGroup(
        string $name
    ): ?string {

        foreach (
            self::$attribute_synonyms as $group => $synonyms
        ) {

            $normalized = array_map(
                [self::class, 'normalize'],
                $synonyms
            );

            if (
                in_array(
                    self::normalize($name),
                    $normalized,
                    true
                )
            ) {
                return $group;
            }
        }

        return null;
    }
}
