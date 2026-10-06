<?php

namespace Meliconnect\Meliconnect\Modules\Importer\Services;

if (! defined('ABSPATH')) {
    exit;
}

use Meliconnect\Meliconnect\Core\Helpers\Helper;

class ListingDeduplicationService
{
    public static function deduplicate(
        array $groups
    ): array {

        $settings =
            Helper::getMeliconnectOptions('import');

        /*
         * =========================================================
         * VERIFICAR SI EL DEDUPE ESTÁ HABILITADO
         * =========================================================
         */

        $enabled =
            ($settings['meliconnect_import_dedupe_variations'] ?? 'false')
            === 'true';

        if (! $enabled) {
            return $groups;
        }

        /*
         * =========================================================
         * ESTRATEGIA
         * =========================================================
         */

        $strategy =
            $settings['meliconnect_import_dedupe_strategy']
            ?? 'lowest_price';


        /*
         * =========================================================
         * PROCESAR CADA GRUPO
         * =========================================================
         */

        foreach ($groups as $group_key => $listings) {

            /*
             * No hay nada que deduplicar.
             */
            if (count($listings) <= 1) {
                continue;
            }


            /*
             * =====================================================
             * GUARDAR TODOS LOS IDS QUE PARTICIPARON DEL GRUPO
             * =====================================================
             *
             * Esto después queda almacenado en:
             *
             * meli_deduped_listing_ids
             *
             * del listing ganador.
             */

            $deduped_listing_ids =
                array_values(
                    array_unique(
                        array_keys($listings)
                    )
                );


            /*
             * =====================================================
             * SELECCIONAR GANADOR
             * =====================================================
             */

            $selected =
                self::selectPreferredListing(
                    $listings,
                    $strategy
                );


            /*
             * =====================================================
             * SKU
             * =====================================================
             */

            $selected['meli_sku'] =
                ListingGroupingService::getSellerSku(
                    $selected
                );


            /*
             * =====================================================
             * IDS
             * =====================================================
             */

            $selected_id =
                $selected['id']
                ?? array_key_first($listings);


            /*
             * =====================================================
             * GUARDAR IDS DEDUPLICADOS
             * =====================================================
             */

            $selected['meli_deduped_listing_ids'] =
                $deduped_listing_ids;


            /*
             * =====================================================
             * REEMPLAZAR GRUPO POR EL GANADOR
             * =====================================================
             */

            $groups[$group_key] = [
                $selected_id => $selected
            ];


            /*
             * =====================================================
             * LOG
             * =====================================================
             */

            Helper::logData(
                [
                    'group_key' =>
                    $group_key,

                    'before_count' =>
                    count($listings),

                    'after_count' =>
                    1,

                    'strategy' =>
                    $strategy,

                    'selected' =>
                    $selected_id,

                    'sku' =>
                    $selected['meli_sku'] ?? '',

                    'deduped_listing_ids' =>
                    $deduped_listing_ids,

                    'candidates' =>
                    array_map(
                        function ($item) {

                            return [
                                'id' =>
                                $item['id'] ?? null,

                                'sku' =>
                                ListingGroupingService::getSellerSku(
                                    $item
                                ),

                                'title' =>
                                $item['title'] ?? null,

                                'family_id' =>
                                $item['family_id'] ?? null,

                                'user_product_id' =>
                                $item['user_product_id'] ?? null,

                                'listing_type_id' =>
                                $item['listing_type_id'] ?? null,

                                'price' =>
                                $item['price'] ?? null,

                                'stock' =>
                                $item['available_quantity'] ?? null,

                                'is_vinculated' =>
                                ! empty($item['is_vinculated']),

                                'vinculated_product_id' =>
                                $item['vinculated_product_id']
                                    ?? null,
                            ];
                        },
                        $listings
                    ),
                ],
                'import-actions'
            );
        }

        return $groups;
    }


    /**
     * =============================================================
     * BUSCAR LISTING VINCULADO
     * =============================================================
     *
     * Si existe un listing ya vinculado a WooCommerce dentro
     * del grupo, tiene prioridad sobre la estrategia de precio/stock.
     */
    private static function getVinculatedListing(
        array $listings
    ): ?string {

        foreach ($listings as $listing_id => $listing) {

            if (
                ! empty($listing['is_vinculated']) &&
                ! empty($listing['vinculated_product_id'])
            ) {
                return (string) $listing_id;
            }
        }

        return null;
    }


    /**
     * =============================================================
     * SELECCIONAR LISTING PREFERIDO
     * =============================================================
     */
    private static function selectPreferredListing(
        array $listings,
        string $strategy
    ): array {

        /*
         * =========================================================
         * PRIORIDAD 1: LISTING YA VINCULADO
         * =========================================================
         *
         * Esto evita que una publicación nueva reemplace a una
         * publicación que ya representa un producto WooCommerce.
         */

        $vinculated_listing_id =
            self::getVinculatedListing(
                $listings
            );

        if (
            $vinculated_listing_id !== null &&
            isset($listings[$vinculated_listing_id])
        ) {

            return $listings[$vinculated_listing_id];
        }


        /*
         * =========================================================
         * PRIORIDAD 2: ESTRATEGIA CONFIGURADA
         * =========================================================
         */

        $listings =
            array_values(
                $listings
            );


        usort(
            $listings,
            function ($a, $b) use ($strategy) {

                switch ($strategy) {

                    /*
                     * =============================================
                     * PRECIO MÁS ALTO
                     * =============================================
                     */

                    case 'highest_price':

                        return ($b['price'] ?? 0)
                            <=>
                            ($a['price'] ?? 0);


                        /*
                     * =============================================
                     * PRECIO MÁS BAJO
                     * =============================================
                     */

                    case 'lowest_price':

                        return ($a['price'] ?? 0)
                            <=>
                            ($b['price'] ?? 0);


                        /*
                     * =============================================
                     * MAYOR STOCK
                     * =============================================
                     */

                    case 'highest_stock':

                        return ($b['available_quantity'] ?? 0)
                            <=>
                            ($a['available_quantity'] ?? 0);


                        /*
                     * =============================================
                     * MENOR STOCK
                     * =============================================
                     */

                    case 'lowest_stock':

                        return ($a['available_quantity'] ?? 0)
                            <=>
                            ($b['available_quantity'] ?? 0);


                        /*
                     * =============================================
                     * PUBLICACIÓN MÁS NUEVA
                     * =============================================
                     */

                    case 'newest_listing':

                        return strcmp(
                            (string) ($b['id'] ?? ''),
                            (string) ($a['id'] ?? '')
                        );


                        /*
                     * =============================================
                     * PUBLICACIÓN MÁS ANTIGUA
                     * =============================================
                     */

                    case 'oldest_listing':

                        return strcmp(
                            (string) ($a['id'] ?? ''),
                            (string) ($b['id'] ?? '')
                        );


                        /*
                     * =============================================
                     * DEFAULT
                     * =============================================
                     */

                    default:

                        return ($a['price'] ?? 0)
                            <=>
                            ($b['price'] ?? 0);
                }
            }
        );


        return $listings[0];
    }
}
