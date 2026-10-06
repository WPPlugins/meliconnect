<?php

namespace Meliconnect\Meliconnect\Modules\Importer\Services;

if (! defined('ABSPATH')) {
    exit;
}

use Meliconnect\Meliconnect\Core\Helpers\Helper;

class ListingParentResolver
{
    /**
     * Devuelve:
     *
     * [
     *     'group_key' => 'MLA123456'
     * ]
     */
    public static function resolve(
        array $groups
    ): array {

        self::logSummary($groups);

        $parents = [];

        if (empty($groups)) {
            return $parents;
        }

        /*
         * Obtener family IDs.
         */
        $family_ids = [];

        foreach ($groups as $group_key => $listings) {

            /*
     * ============================================================
     * 1. SI HAY UNA PUBLICACIÓN YA VINCULADA,
     *    ESA PUBLICACIÓN TIENE PRIORIDAD COMO PARENT
     * ============================================================
     */

            $vinculated_parent =
                self::getVinculatedParent(
                    $listings
                );

            if ($vinculated_parent !== null) {

                $parents[$group_key] =
                    $vinculated_parent;

                continue;
            }


            /*
     * ============================================================
     * 2. REUTILIZAR PARENT EXISTENTE EN WOOCOMMERCE
     * ============================================================
     */

            if (
                isset(
                    $existing_parents[$group_key]
                )
            ) {

                $parents[$group_key] =
                    $existing_parents[$group_key];

                continue;
            }


            /*
            * ============================================================
            * 3. NO EXISTE NINGUNO:
            *    ELEGIR DETERMINÍSTICAMENTE
            * ============================================================
            */

            $listing_ids =
                array_keys(
                    $listings
                );

            sort(
                $listing_ids,
                SORT_STRING
            );

            if (! empty($listing_ids)) {

                $parents[$group_key] =
                    $listing_ids[0];
            }
        }

        $family_ids =
            array_values(
                array_unique($family_ids)
            );

        /*
         * Buscar parents existentes.
         */
        $existing_parents =
            self::getExistingParents(
                $family_ids
            );

        /*
         * Resolver cada grupo.
         */
        foreach ($groups as $group_key => $listings) {

            /*
             * Primero intentamos reutilizar
             * un parent existente.
             */
            if (
                isset(
                    $existing_parents[$group_key]
                )
            ) {

                $parents[$group_key] =
                    $existing_parents[$group_key];

                continue;
            }

            /*
             * Si no existe, elegimos uno
             * determinísticamente.
             */
            $listing_ids =
                array_keys($listings);

            sort(
                $listing_ids,
                SORT_STRING
            );

            if (! empty($listing_ids)) {

                $parents[$group_key] =
                    $listing_ids[0];
            }
        }

        return $parents;
    }

    private static function getVinculatedParent(
        array $listings
    ): ?string {

        foreach ($listings as $listing_id => $listing) {

            if (
                ! empty($listing['is_vinculated']) &&
                ! empty($listing['vinculated_product_id'])
            ) {
                return $listing_id;
            }
        }

        return null;
    }

    private static function getExistingParents(
        array $family_ids
    ): array {

        if (empty($family_ids)) {
            return [];
        }

        $posts =
            get_posts([
                'post_type'      => 'product',
                'posts_per_page' => -1,
                'fields'         => 'ids',

                'meta_query'     => [
                    [
                        'key'     =>
                        'meliconnect_meli_family_id',

                        'value'   =>
                        $family_ids,

                        'compare' =>
                        'IN',
                    ],

                    [
                        'key' =>
                        'meliconnect_meli_family_is_parent',

                        'value' =>
                        1,
                    ],
                ],
            ]);

        $map = [];

        foreach ($posts as $post_id) {

            $family_id =
                get_post_meta(
                    $post_id,
                    'meliconnect_meli_family_id',
                    true
                );

            $user_product_id =
                get_post_meta(
                    $post_id,
                    'meliconnect_meli_user_product_id',
                    true
                );

            $listing_id =
                get_post_meta(
                    $post_id,
                    'meliconnect_meli_listing_id',
                    true
                );

            if (
                ! $family_id ||
                ! $listing_id
            ) {
                continue;
            }

            /*
             * IMPORTANTE:
             *
             * El group key debe ser generado
             * exactamente igual al de GroupingService.
             */
            $listing = [
                'family_id' =>
                $family_id,

                'user_product_id' =>
                $user_product_id,
            ];

            /*
             * El tipo de publicación puede ser
             * necesario para que el parent coincida
             * con el grupo actual.
             */
            $listing_type_id =
                get_post_meta(
                    $post_id,
                    'meliconnect_meli_listing_type_id',
                    true
                );

            if ($listing_type_id) {

                $listing['listing_type_id'] =
                    $listing_type_id;
            }

            /*
             * En este punto no conocemos necesariamente
             * el grouping_method actual del import.
             *
             * Lo resolvemos usando los settings.
             */
            $settings =
                Helper::getMeliconnectOptions('import');

            $grouping_method =
                $settings['meliconnect_import_grouping_method']
                ?? 'sku';

            $separate_listing_type =
                ($settings['meliconnect_import_grouping_separate_listing_type'] ?? 'false')
                === 'true';

            /*
             * Para SKU necesitamos recuperar el SKU
             * del producto existente.
             */
            if ($grouping_method === 'sku') {

                $sku =
                    get_post_meta(
                        $post_id,
                        '_sku',
                        true
                    );

                if ($sku) {

                    $listing['meli_sku'] =
                        $sku;
                }
            }

            /*
             * Para TITLE recuperamos el título.
             */
            if ($grouping_method === 'title') {

                $listing['title'] =
                    get_the_title($post_id);
            }

            $group_key =
                ListingGroupingService::getGroupKey(
                    $listing,
                    $grouping_method,
                    $separate_listing_type
                );

            $map[$group_key] =
                $listing_id;
        }

        return $map;
    }

    private static function logSummary(
        array $groups
    ): void {

        $summary = [];

        foreach ($groups as $group_key => $listings) {

            foreach ($listings as $listing_id => $listing) {

                $summary[$group_key][$listing_id] = [
                    'id' =>
                    $listing['id'] ?? '',

                    'title' =>
                    $listing['title'] ?? '',

                    'family_name' =>
                    $listing['family_name'] ?? '',

                    'family_id' =>
                    $listing['family_id'] ?? '',

                    'user_product_id' =>
                    $listing['user_product_id'] ?? '',

                    'listing_type_id' =>
                    $listing['listing_type_id'] ?? '',

                    'price' =>
                    $listing['price'] ?? '',

                    'available_quantity' =>
                    $listing['available_quantity'] ?? '',
                ];
            }
        }

        Helper::logData(
            [
                'groups_received' =>
                $summary,
            ],
            'import-actions'
        );
    }
}
