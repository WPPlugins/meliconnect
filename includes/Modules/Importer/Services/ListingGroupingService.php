<?php

namespace Meliconnect\Meliconnect\Modules\Importer\Services;

if (! defined('ABSPATH')) {
    exit;
}

use Meliconnect\Meliconnect\Core\Helpers\Helper;

class ListingGroupingService
{
    /**
     * Agrupa listings utilizando la configuración
     * de importación de Meliconnect.
     *
     * Settings:
     *
     * meliconnect_import_grouping_method
     * - sku
     * - family
     * - title
     *
     * meliconnect_import_grouping_separate_listing_type
     * - true
     * - false
     */
    public static function group(array $listings): array
    {
        $settings =
            Helper::getMeliconnectOptions('import');

        $grouping_method =
            $settings['meliconnect_import_grouping_method']
            ?? 'sku';

        $separate_listing_type =
            ($settings['meliconnect_import_grouping_separate_listing_type'] ?? 'false')
            === 'true';

        $separate_catalog =
            ($settings['meliconnect_import_grouping_separate_catalog'] ?? 'false')
            === 'true';

        $groups = [];

        foreach ($listings as $listing_id => $listing) {

            $group_key =
                self::getGroupKey(
                    $listing,
                    $grouping_method,
                    $separate_listing_type,
                    $separate_catalog
                );

            $groups[$group_key][$listing_id] =
                $listing;
        }

        return $groups;
    }

    /**
     * Genera la clave de agrupación de un listing.
     */
    public static function getGroupKey(
        array $listing,
        string $grouping_method = 'sku',
        bool $separate_listing_type = false,
        bool $separate_catalog = false
    ): string {

        switch ($grouping_method) {

            case 'sku':

                $sku =
                    self::getSellerSku($listing);

                if ($sku !== '') {

                    $group_key =
                        'sku|' .
                        mb_strtolower(
                            trim($sku),
                            'UTF-8'
                        );
                } else {

                    $group_key =
                        self::getFamilyGroupKey($listing);
                }

                break;

            case 'gtin':

                $gtin =
                    self::getGtin($listing);

                if ($gtin !== '') {

                    $group_key =
                        'gtin|' .
                        mb_strtolower(
                            trim($gtin),
                            'UTF-8'
                        );
                } else {

                    $group_key =
                        self::getFamilyGroupKey($listing);
                }

                break;

            case 'family':

                $group_key =
                    self::getFamilyGroupKey($listing);

                break;

            case 'none':

                $group_key =
                    'listing|' .
                    ($listing['id'] ?? uniqid());

                break;

            case 'title':

                $group_key =
                    'title|' .
                    self::normalizeTitle(
                        $listing['title'] ?? ''
                    );

                break;

            default:

                $group_key =
                    self::getFamilyGroupKey($listing);

                break;
        }

        /*
     * ============================================================
     * SEPARAR POR TIPO DE PUBLICACIÓN
     * ============================================================
     */

        if ($separate_listing_type) {

            $listing_type_id =
                $listing['listing_type_id'] ?? '';

            $group_key .=
                '|listing_type|' .
                mb_strtolower(
                    trim((string) $listing_type_id),
                    'UTF-8'
                );
        }

        /*
     * ============================================================
     * SEPARAR CATÁLOGO / NO CATÁLOGO
     * ============================================================
     */

        if ($separate_catalog) {

            $catalog_key =
                self::isCatalogListing($listing)
                ? 'catalog'
                : 'non_catalog';

            $group_key .=
                '|catalog|' .
                $catalog_key;
        }

        return $group_key;
    }


    public static function isCatalogListing(
        array $listing
    ): bool {

        return isset($listing['catalog_listing'])
            && $listing['catalog_listing'] === true;
    }


    /**
     * Obtiene el SKU desde meli_sku o attributes.
     */
    public static function getSellerSku(array $listing): string
    {
        /*
         * Primero utilizar meli_sku si ya fue persistido.
         */
        if (! empty($listing['meli_sku'])) {

            return trim(
                (string) $listing['meli_sku']
            );
        }

        /*
         * Fallback: attributes -> SELLER_SKU
         */
        foreach ($listing['attributes'] ?? [] as $attribute) {

            $attribute_id =
                is_object($attribute)
                ? ($attribute->id ?? '')
                : ($attribute['id'] ?? '');

            $value_name =
                is_object($attribute)
                ? ($attribute->value_name ?? '')
                : ($attribute['value_name'] ?? '');

            if ($attribute_id === 'SELLER_SKU') {

                return trim(
                    (string) $value_name
                );
            }
        }

        return '';
    }

    /**
     * Obtiene el GTIN desde meli_gtin o attributes.
     */
    public static function getGtin(array $listing): string
    {
        /*
         * Primero utilizar meli_gtin si ya fue persistido.
         */
        if (! empty($listing['meli_gtin'])) {

            return trim(
                (string) $listing['meli_gtin']
            );
        }

        /*
         * Fallback: attributes -> GTIN
         */
        foreach ($listing['attributes'] ?? [] as $attribute) {

            $attribute_id =
                is_object($attribute)
                ? ($attribute->id ?? '')
                : ($attribute['id'] ?? '');

            $value_name =
                is_object($attribute)
                ? ($attribute->value_name ?? '')
                : ($attribute['value_name'] ?? '');

            if ($attribute_id === 'GTIN') {

                return trim(
                    (string) $value_name
                );
            }
        }

        return '';
    }

    /**
     * Agrupación basada en family_id + user_product_id.
     */
    private static function getFamilyGroupKey(
        array $listing
    ): string {

        $family_id =
            $listing['family_id'] ?? null;

        $user_product_id =
            $listing['user_product_id'] ?? null;

        if (
            ! empty($family_id) &&
            ! empty($user_product_id)
        ) {

            return
                'family|' .
                $family_id .
                '|' .
                $user_product_id;
        }

        /*
         * Si MercadoLibre no proporciona familia,
         * evitamos agrupar listings distintos por accidente.
         */
        return
            'single|' .
            ($listing['id'] ?? uniqid());
    }

    private static function normalizeTitle(
        string $title
    ): string {

        $title =
            mb_strtolower(
                $title,
                'UTF-8'
            );

        $title =
            preg_replace(
                '/\s+/',
                ' ',
                $title
            );

        return trim($title);
    }

    /**
     * Aplana los grupos nuevamente a listings.
     */
    public static function flatten(array $groups): array
    {
        $listings = [];

        foreach ($groups as $group) {

            foreach ($group as $listing_id => $listing) {

                $listings[$listing_id] =
                    $listing;
            }
        }

        return $listings;
    }
}
