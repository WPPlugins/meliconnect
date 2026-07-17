<?php

namespace Meliconnect\Meliconnect\Core\Services;

if (! defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

use Meliconnect\Meliconnect\Core\Services\AttributeMatcherService;


class TemplateAttributeMatcherService
{

    public static function getMatchResult(
        \WC_Product $product,
        array $meliAttributes
    ) {

        $matches = self::matchProductAttributes(
            $product,
            $meliAttributes
        );

        $matchedIds = [];
        $matchedNames = [];

        foreach ($matches as $match) {

            if (!empty($match['meli']['id'])) {
                $matchedIds[] = $match['meli']['id'];
            }

            if (!empty($match['meli']['name'])) {
                $matchedNames[] = mb_strtolower($match['meli']['name']);
            }
        }

        $matchedIds = array_values(array_unique($matchedIds));
        $matchedNames = array_values(array_unique($matchedNames));

        $gtinIds = [
            'GTIN',
            'EAN',
            'UPC',
            'ISBN',
        ];

        $hasGtin = count(array_intersect(
            $matchedIds,
            $gtinIds
        )) > 0;

        $pendingRequired = [];

        foreach ($meliAttributes as $attribute) {

            $tags = (array) ($attribute->tags ?? []);

            $required =
                !empty($tags['required']) ||
                !empty($tags['catalog_required']);

            if (!$required) {
                continue;
            }

            if (
                $hasGtin &&
                $attribute->id === 'EMPTY_GTIN_REASON'
            ) {
                continue;
            }

            if (!in_array($attribute->id, $matchedIds, true)) {
                $pendingRequired[] = $attribute->name;
            }
        }

        return [
            'matches'            => $matches,
            'matched_ids'        => $matchedIds,
            'matched_names'      => $matchedNames,
            'pending_required'   => $pendingRequired,
            'has_gtin'           => $hasGtin,
        ];
    }

    public static function matchProductAttributes(
        \WC_Product $product,
        array $meliAttributes
    ) {

        $matches = [];

        foreach ($product->get_attributes() as $attribute) {

            $match = self::matchAttribute(
                $attribute,
                $meliAttributes
            );

            if ($match) {
                $matches[] = $match;
            }
        }

        return $matches;
    }

    public static function isMatchedAttribute(
        \WC_Product $product,
        array $meliAttributes,
        string $attributeName
    ) {
        $result = self::getMatchResult(
            $product,
            $meliAttributes
        );

        return in_array(
            mb_strtolower($attributeName),
            $result['matched_names'],
            true
        );
    }

    /* Get attributes that are pending to show in product edit pagetag */
    public static function getPendingRequiredAttributes(
        \WC_Product $product,
        array $meliAttributes
    ) {
        return self::getMatchResult(
            $product,
            $meliAttributes
        )['pending_required'];
    }


    public static function buildFromPostData(array $template_post_data)
    {
        $attributes = [];

        if (empty($template_post_data['attrs'])) {
            return $attributes;
        }

        foreach ($template_post_data['attrs'] as $attr) {

            if (empty($attr)) {
                continue;
            }

            $decoded = json_decode($attr, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                continue;
            }

            $attributes[] = $decoded;
        }

        return $attributes;
    }

    public static function buildFromMeliListing(
        \WC_Product $product,
        array $meliAttributeDefinitions,
        $meliListingData
    ) {

        $attributes = [];

        foreach ($product->get_attributes() as $attribute) {

            $wooData = self::buildWooData($attribute);

            /*
        |-------------------------------------------------------------
        | Buscar la definición del atributo (tiene tags)
        |-------------------------------------------------------------
        */
            $meliDefinition = AttributeMatcherService::findBestMatch(
                $wooData['name'],
                $meliAttributeDefinitions
            );

            if (! $meliDefinition) {
                continue;
            }

            /*
            |-------------------------------------------------------------
            | Buscar el valor real del listing
            |-------------------------------------------------------------
            */
            $meliValue = AttributeMatcherService::findBestMatch(
                $wooData['name'],
                $meliListingData->attributes
            );  

            $meliData = json_decode(
                wp_json_encode($meliDefinition),
                true
            );

            if ($meliValue) {

                $meliValue = json_decode(
                    wp_json_encode($meliValue),
                    true
                );

                $meliData['value_id']   = $meliValue['value_id']   ?? null;
                $meliData['value_name'] = $meliValue['value_name'] ?? null;
                $meliData['values']     = $meliValue['values']     ?? [];
            }

            $attributes[] = [
                'meli' => $meliData,
                'woo'  => $wooData,
            ];
        }

        return $attributes;
    }

    public static function matchAttribute(
        \WC_Product_Attribute $attribute,
        array $meliAttributes
    ) {

        $wooData = self::buildWooData($attribute);



        $meliData = AttributeMatcherService::findBestMatch(
            $wooData['name'],
            $meliAttributes
        );   

        if (!$meliData) {
            return null;
        }

        return [
            'meli' => json_decode(
                wp_json_encode($meliData),
                true
            ),
            'woo'  => $wooData,
        ];
    }

    private static function buildWooData(
        \WC_Product_Attribute $attribute
    ) {

        $taxonomy = $attribute->get_taxonomy_object();

        $name = !empty($taxonomy->attribute_label)
            ? $taxonomy->attribute_label
            : $attribute->get_name();

        $options = $attribute->get_options();

        if ($attribute->is_taxonomy()) {

            $values = [];

            foreach ($options as $term_id) {

                $term = get_term_by(
                    'id',
                    $term_id,
                    $attribute->get_name()
                );

                if ($term) {
                    $values[] = $term->name;
                }
            }

            $options = $values;
        }

        return [
            'attribute_id' => $attribute->get_id(),
            'name'         => $name,
            'values'       => $options,
        ];
    }


}
