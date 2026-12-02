<?php

namespace Meliconnect\Meliconnect\Modules\Importer\Models;

if (! defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

use Error;
use Meliconnect\Meliconnect\Core\Helpers\Helper;
use Meliconnect\Meliconnect\Modules\Importer\Services\ListingGroupingService;
use Meliconnect\Meliconnect\Modules\Importer\Services\ListingDeduplicationService;
use Meliconnect\Meliconnect\Modules\Importer\Services\ListingParentResolver;

class UserListingToImport
{

    private static $table_name;

    // Este método se llama automáticamente cuando se accede por primera vez a la clase
    public static function init()
    {
        global $wpdb;

        self::$table_name = $wpdb->prefix . 'meliconnect_user_listings_to_import';
    }



    public static function apply_item_manual_match($meli_item_id, $woo_product_id) {}


    public static function getValidatedManualListingIds(): array
    {
        $listing_ids = self::getManualListingIds();

        return self::validateListingIds(
            $listing_ids
        );
    }

    public static function getManualListingIds(): array
    {
        $listing_ids = array_map(
            'sanitize_text_field',
            $_POST['listing_ids'] ?? []
        );

        $listing_ids = array_unique(
            array_filter($listing_ids)
        );

        return array_values($listing_ids);
    }

    public static function validateListingIds(array $listing_ids): array
    {
        return array_values(
            array_filter(
                $listing_ids,
                static function ($id) {

                    return preg_match(
                        '/^ML[A-Z]{1,3}[0-9]{5,}$/',
                        strtoupper($id)
                    );
                }
            )
        );
    }

    public static function getListingsByProcessId(
        string $process_id
    ): array {

        global $wpdb;

        self::init();

        $table_name =
            self::$table_name;


        $results =
            $wpdb->get_results(
                $wpdb->prepare(
                    "
                SELECT *
                FROM {$table_name}
                WHERE process_id = %s
                ORDER BY id ASC
                ",
                    $process_id
                )
            );


        return $results ?: [];
    }

    public static function finalizeImportProcess(
        $meli_user,
        string $process_id
    ) {

        global $wpdb;

        self::init();

        $table_name =
            self::$table_name;


        /*
        * ============================================================
        * OBTENER TODO LO DESCARGADO
        * ============================================================
        */

        $rows =
            self::getListingsByProcessId(
                $process_id
            );

        if (empty($rows)) {
            return [
                'count' => 0,
            ];
        }


        /*
        * ============================================================
        * RECONSTRUIR LISTINGS
        * ============================================================
        */

        $listings = [];

        foreach ($rows as $row) {

            $listing =
                json_decode(
                    $row->meli_response,
                    true
                );

            if (! is_array($listing)) {
                continue;
            }

            $listing_id =
                $row->meli_listing_id;

            $listings[$listing_id] =
                $listing;
        }

        if (empty($listings)) {
            return [
                'count' => 0,
            ];
        }


        /*
        * ============================================================
        * IDs ORIGINALES
        * ============================================================
        */

        $original_listing_ids =
            array_keys($listings);

        /*
        * ============================================================
        * MARCAR LISTINGS YA VINCULADOS A WOOCOMMERCE
        * ============================================================
        */

        $listings =
            self::markVinculatedListings(
                $listings
            );


        /*
        * ============================================================
        * AGRUPACIÓN
        * ============================================================
        */

        $groups =
            ListingGroupingService::group(
                $listings
            );


        /*
        * ============================================================
        * DEDUPLICACIÓN
        * ============================================================
        */

        $groups =
            ListingDeduplicationService::deduplicate(
                $groups
            );


        /*
        * ============================================================
        * RESOLVER PARENTS
        * ============================================================
        */

        $family_parents =
            ListingParentResolver::resolve(
                $groups
            );


        /*
        * ============================================================
        * APLANAR
        * ============================================================
        */

        $listings =
            ListingGroupingService::flatten(
                $groups
            );


        /*
        * ============================================================
        * ENRIQUECER
        * ============================================================
        */

        $listings =
            self::enrichListings(
                $listings,
                $groups,
                $family_parents
            );


        /*
     * ============================================================
     * IDs QUE SOBREVIVIERON AL DEDUPE
     * ============================================================
     */

        $final_listing_ids =
            array_keys(
                $listings
            );


        /*
     * ============================================================
     * ELIMINAR DUPLICADOS DESCARTADOS
     *
     * Solamente dentro de ESTE proceso.
     * ============================================================
     */

        $removed_ids =
            array_diff(
                $original_listing_ids,
                $final_listing_ids
            );


        if (! empty($removed_ids)) {

            $placeholders =
                implode(
                    ',',
                    array_fill(
                        0,
                        count($removed_ids),
                        '%s'
                    )
                );


            $args =
                array_merge(
                    [$process_id],
                    array_values(
                        $removed_ids
                    )
                );


            $wpdb->query(
                $wpdb->prepare(
                    "
                DELETE FROM {$table_name}
                WHERE process_id = %s
                AND meli_listing_id IN ($placeholders)
                ",
                    ...$args
                )
            );
        }


        /*
        * ============================================================
        * ACTUALIZAR LOS LISTINGS FINALES
        * ============================================================
        */

        foreach (
            $listings
            as $meli_listing_id => $listing
        ) {

            $wpdb->update(

                $table_name,

                [

                    'meli_listing_title' =>
                    $listing['family_name']
                        ?: ($listing['title'] ?? ''),

                    'meli_response' =>
                    wp_json_encode(
                        $listing
                    ),

                    'meli_status' =>
                    $listing['status'] ?? '',

                    'meli_sub_status' =>
                    wp_json_encode(
                        $listing['sub_status'] ?? []
                    ),

                    'meli_product_type' =>
                    $listing['meli_product_type']
                        ?? 'simple',

                    'meli_family_id' =>
                    $listing['family_id']
                        ?? '',

                    'meli_family_name' =>
                    $listing['family_name']
                        ?? '',

                    'meli_family_is_parent' =>
                    $listing['meli_family_is_parent']
                        ?? 1,

                    'meli_parent_listing_id' =>
                    $listing['meli_parent_listing_id']
                        ?? null,

                ],

                [

                    'process_id' =>
                    $process_id,

                    'meli_listing_id' =>
                    $meli_listing_id,

                ]

            );
        }


        /*
        * ============================================================
        * LOG
        * ============================================================
        */

        Helper::logData(
            [

                'process_id' =>
                $process_id,

                'original_count' =>
                count(
                    $original_listing_ids
                ),

                'final_count' =>
                count(
                    $final_listing_ids
                ),

                'removed_by_dedupe' =>
                count(
                    $removed_ids
                ),

            ],
            'import-actions'
        );


        return [

            'count' =>
            count(
                $final_listing_ids
            ),

            'original_count' =>
            count(
                $original_listing_ids
            ),

            'removed_by_dedupe' =>
            count(
                $removed_ids
            ),

        ];
    }


    private static function markVinculatedListings(
        array $listings
    ): array {

        global $wpdb;

        if (empty($listings)) {
            return $listings;
        }

        $listing_ids =
            array_keys($listings);

        $placeholders =
            implode(
                ',',
                array_fill(
                    0,
                    count($listing_ids),
                    '%s'
                )
            );

        $results =
            $wpdb->get_results(
                $wpdb->prepare(
                    "
                SELECT
                    post_id,
                    meta_value
                FROM {$wpdb->postmeta}
                WHERE meta_key = 'meliconnect_meli_listing_id'
                AND meta_value IN ($placeholders)
                ",
                    ...$listing_ids
                )
            );

        /*
     * Mapa:
     *
     * MLA123 => 456
     * MLA456 => 789
     */
        $vinculated =
            [];

        foreach ($results as $row) {

            $vinculated[(string) $row->meta_value] =
                (int) $row->post_id;
        }

        /*
        * Marcar cada listing.
        */
        foreach ($listings as $listing_id => &$listing) {

            $listing['is_vinculated'] =
                isset(
                    $vinculated[$listing_id]
                );

            $listing['vinculated_product_id'] =
                $vinculated[$listing_id]
                ?? null;
        }

        unset($listing);

        return $listings;
    }


    public static function enrichListings(
        array $listings,
        array $groups,
        array $family_parents
    ): array {

        /*
     * Crear mapa:
     *
     * listing_id => group_key
     */
        $listing_groups = [];

        foreach ($groups as $group_key => $group_listings) {

            foreach ($group_listings as $listing_id => $listing) {

                $listing_groups[$listing_id] =
                    $group_key;
            }
        }


        foreach ($listings as $listing_id => &$listing) {

            /*
         * Por defecto es parent.
         */
            $listing['meli_family_is_parent'] =
                1;

            $listing['meli_parent_listing_id'] =
                null;


            /*
         * Grupo al que pertenece.
         */
            $group_key =
                $listing_groups[$listing_id]
                ?? null;


            /*
         * Resolver parent.
         */
            if (
                $group_key !== null &&
                isset($family_parents[$group_key]) &&
                $family_parents[$group_key] !== $listing_id
            ) {

                $listing['meli_family_is_parent'] =
                    0;

                $listing['meli_parent_listing_id'] =
                    $family_parents[$group_key];
            }


            /*
         * Determinar simple / variable.
         */
            $family_size = 1;

            if (
                $group_key !== null &&
                isset($groups[$group_key])
            ) {

                $family_size =
                    count(
                        $groups[$group_key]
                    );
            }


            /*
         * Variable si agrupa varias publicaciones o si la
         * publicación tiene más de una variación propia.
         */
            $variations_count =
                is_array($listing['variations'] ?? null)
                ? count($listing['variations'])
                : 0;

            $listing['meli_product_type'] =
                ($family_size > 1 || $variations_count > 1)
                ? 'variable'
                : 'simple';
        }

        unset($listing);

        return $listings;
    }

    public static function persistListings(
        $meli_user,
        array $listings,
        string $process_id
    ) {
        global $wpdb;

        self::init();

        $table_name = self::$table_name;


        $vinculated_products =
            Helper::getPostsWithMetaArray(
                'meliconnect_meli_listing_id'
            );


        $vinculated_templates =
            Helper::getPostsWithMetaArray(
                'meliconnect_meli_template_id'
            );


        foreach ($listings as $meli_listing_id => $listing) {

            $sku = '';

            //Helper::logData('Listing: ' . var_export($listing, true));

            foreach ($listing['attributes'] ?? [] as $attribute) {

                $attribute_id = is_object($attribute)
                    ? ($attribute->id ?? '')
                    : ($attribute['id'] ?? '');

                $value_name = is_object($attribute)
                    ? ($attribute->value_name ?? '')
                    : ($attribute['value_name'] ?? '');

                if ($attribute_id === 'SELLER_SKU') {
                    $sku = $value_name;
                }

                if ($attribute_id === 'GTIN') {
                    $gtin = $value_name;
                }
            }



            $data = [

                'process_id' =>
                $process_id,

                'meli_listing_id' =>
                $meli_listing_id,

                'meli_user_id' =>
                $meli_user->user_id,

                'meli_sku' => $sku ?? '',

                'meli_gtin' => $gtin ?? '',

                'meli_listing_title' =>
                $listing['family_name']
                    ?: ($listing['title'] ?? ''),

                'meli_listing_type_id' => $listing['listing_type_id'] ?? '',

                'meli_is_catalog' => ($listing['catalog_listing'] ?? false) === true ? 1 : 0,

                'meli_response' =>
                wp_json_encode(
                    $listing
                ),

                'meli_status' =>
                $listing['status'] ?? '',

                'meli_sub_status' =>
                wp_json_encode(
                    $listing['sub_status'] ?? []
                ),

                /*
                * Todavía no sabemos si será simple/variable
                * hasta finalizar todas las familias.
                */
                'meli_product_type' =>
                'simple',

                'meli_family_id' =>
                $listing['family_id'] ?? '',

                'meli_family_name' =>
                $listing['family_name'] ?? '',

                /*
             * Se resolverán al finalizar.
             */
                'meli_family_is_parent' =>
                1,

                'meli_parent_listing_id' =>
                null,

                'meli_user_product_id' =>
                $listing['user_product_id'] ?? '',

                'meli_seller_custom_field' =>
                $listing['seller_custom_field'] ?? '',

                /*
             * Conservamos las vinculaciones existentes.
             */
                'vinculated_product_id' =>
                $vinculated_products[$meli_listing_id] ?? null,

                'vinculated_template_id' =>
                $vinculated_templates[$meli_listing_id] ?? null,

                'import_status' =>
                'pending',
            ];


            /*
         * Buscar si ya existe.
         */
            $existing_id =
                $wpdb->get_var(
                    $wpdb->prepare(
                        "
                    SELECT id
                    FROM {$table_name}
                    WHERE meli_listing_id = %s
                    ",
                        $meli_listing_id
                    )
                );


            if ($existing_id) {

                /*
                * No modificamos el ID de la publicación
                * ni el user ID.
                *
                * Pero SÍ actualizamos process_id para saber
                * que pertenece a esta importación.
                */
                unset(
                    $data['meli_listing_id'],
                    $data['meli_user_id']
                );


                $result =
                    $wpdb->update(
                        $table_name,
                        $data,
                        [
                            'meli_listing_id' =>
                            $meli_listing_id,
                        ]
                    );
            } else {

                $result =
                    $wpdb->insert(
                        $table_name,
                        $data
                    );
            }


            if ($result === false) {

                Helper::logData(
                    [
                        'error' =>
                        $wpdb->last_error,

                        'listing_id' =>
                        $meli_listing_id,
                    ],
                    'import-actions'
                );
            }
        }
    }






























    /* public static function logFamilySummary($families)
    {
        $families_summary = [];

        foreach ($families as $family_id => $listings) {

            foreach ($listings as $listing_id => $listing) {

                $families_summary[$family_id][$listing_id] = [
                    'id'                 => $listing['id'] ?? '',
                    'title'              => $listing['title'] ?? '',
                    'family_name'        => $listing['family_name'] ?? '',
                    'family_id'          => $listing['family_id'] ?? '',
                    'user_product_id'    => $listing['user_product_id'] ?? '',
                    'price'              => $listing['price'] ?? '',
                    'available_quantity' => $listing['available_quantity'] ?? '',
                ];
            }
        }

        Helper::logData(
            [
                'families_received' => $families_summary,
            ],
            'import-actions'
        );
    } */




    public static function reset_meli_user_listings()
    {
        global $wpdb;
        self::init();

        $table_name = self::$table_name;

        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $result = $wpdb->query("DELETE FROM {$table_name}");

        return $result;
    }



    public static function get_user_listings_count()
    {
        global $wpdb;
        self::init();

        $table_name = self::$table_name;

        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $result = $wpdb->get_var("SELECT COUNT(*) FROM {$table_name}");

        return $result;
    }

    public static function get_user_listings_to_import($meli_listings_ids = array())
    {
        global $wpdb;

        self::init();

        $table_name = self::$table_name;

        // Solo parents
        $where = " WHERE(meli_family_is_parent = 1 OR meli_family_is_parent IS NULL)";

        if (empty($meli_listings_ids)) {
            $where .= "AND import_status = 'pending'";
        }

        if (! empty($meli_listings_ids)) {

            $placeholders = implode(
                ',',
                array_fill(0, count($meli_listings_ids), '%s')
            );

            $where .= $wpdb->prepare(
                " AND meli_listing_id IN ($placeholders)",
                $meli_listings_ids
            );
        }

        $query = "
            SELECT *
            FROM {$table_name}
            {$where}
            ORDER BY id ASC
        ";

        return $wpdb->get_results($query);
    }

    public static function get_user_listings_to_import_filtered(array $filters)
    {
        global $wpdb;
        self::init();

        $table_name = self::$table_name;
        $where      = [];
        $params     = [];

        // Solo pendientes
        if (empty($filters)) {
            $where[] = "(import_status = 'pending' )";
        }

        // Solo parents (evita duplicados de variaciones)
        $where[] = "(meli_family_is_parent = 1 OR meli_family_is_parent IS NULL)";

        // Search
        if (! empty($filters['search'])) {
            $where[] = "(meli_listing_title LIKE %s OR meli_listing_id LIKE %s OR meli_sku LIKE %s)";
            $search  = '%' . $wpdb->esc_like($filters['search']) . '%';

            $params[] = $search;
            $params[] = $search;
            $params[] = $search;
        }

        // Seller
        if (! empty($filters['seller'])) {
            $where[]  = "meli_user_id = %d";
            $params[] = (int) $filters['seller'];
        }

        // Vinculation
        if (! empty($filters['vinculation_filter'])) {

            if ($filters['vinculation_filter'] === 'no_product') {
                $where[] = "(vinculated_product_id IS NULL OR vinculated_product_id = 0)";
            }

            if ($filters['vinculation_filter'] === 'yes_product') {
                $where[] = "(vinculated_product_id IS NOT NULL AND vinculated_product_id > 0)";
            }
        }

        // Status
        if (! empty($filters['listing_status_filter'])) {
            $where[]  = "meli_status = %s";
            $params[] = $filters['listing_status_filter'];
        }

        // Listing type
        if (! empty($filters['listing_type_filter'])) {
            $where[]  = "meli_product_type = %s";
            $params[] = $filters['listing_type_filter'];
        }

        $sql = "SELECT * FROM {$table_name}";

        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }

        // phpcs:disable WordPress.DB.PreparedSQL.NotPrepared
        return $params
            ? $wpdb->get_results($wpdb->prepare($sql, ...$params))
            : $wpdb->get_results($sql);
        // phpcs:enable
    }


    public static function update_vinculated_product($user_listing_id, $product_id, $match_by)
    {
        global $wpdb;

        self::init();

        $table_name = self::$table_name;

        Helper::logData('Updating user listing with id: ' . $user_listing_id, 'import-actions');

        $is_match_by_sku   = ($match_by == 'sku') ? 1 : 0;
        $is_match_by_name  = ($match_by == 'name') ? 1 : 0;
        $is_match_manually = ($match_by == 'manual') ? 1 : 0;

        $data_to_update = array(
            'vinculated_product_id'     => $product_id,
            'is_product_match_by_sku'   => $is_match_by_sku,
            'is_product_match_by_name'  => $is_match_by_name,
            'is_product_match_manually' => $is_match_manually,
            'updated_at'                => current_time('mysql'),
        );

        Helper::logData('Data to update:' . wp_json_encode($data_to_update), 'import-actions');

        $result = $wpdb->update(
            $table_name,
            $data_to_update,
            array(
                'id' => $user_listing_id,
            ),
            array(
                '%d',  // Formato para vinculated_product_id
                '%d',  // Formato para is_product_match_by_sku
                '%d',  // Formato para is_product_match_by_name
                '%s',   // Formato para updated_at
            ),
            array(
                '%d',   // Formato para el campo id
            )
        );

        if ($result === false) {
            Helper::logData('Failed to update the vinculated product with id:' . $product_id, 'import-actions');
            $error = $wpdb->last_error;
            Helper::logData($error, 'import-actions');
            return false;
        }

        return true;
    }

    public static function update_processing_listings($status)
    {
        global $wpdb;

        self::init();

        $table_name = self::$table_name;

        // Validar el status
        if (empty($status)) {
            Helper::logData('Invalid status provided for update', 'import-actions');
            return false;
        }

        $result = $wpdb->update(
            $table_name,
            array('import_status' => $status),
            array('import_status' => 'processing'),
            array('%s'),
            array('%s')
        );

        if ($result === false) {
            $error = $wpdb->last_error;
            Helper::logData($error, 'import-actions');
            return false;
        }

        // Retornar el número de filas afectadas
        return $result;
    }

    public static function update_vinculated_product_ids($meliListingIds)
    {
        global $wpdb;

        if (empty($meliListingIds)) {
            return;
        }

        // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
        $placeholders = implode(',', array_fill(0, count($meliListingIds), '%s'));

        $postmeta_results = $wpdb->get_results(
            $wpdb->prepare(
                "
			SELECT post_id, meta_value
			FROM {$wpdb->postmeta}
			WHERE meta_key = 'meliconnect_meli_listing_id'
			AND meta_value IN ($placeholders)
			",
                ...$meliListingIds
            )
        );
        // phpcs:enable

        if (! empty($postmeta_results)) {
            foreach ($postmeta_results as $postmeta) {
                // phpcs:disable WordPress.DB.DirectDatabaseQuery.NoCaching
                $wpdb->update(
                    'wp_meliconnect_user_listings_to_import',
                    array('vinculated_product_id' => $postmeta->post_id),
                    array('meli_listing_id' => $postmeta->meta_value),
                    array('%d'),
                    array('%s')
                );
                // phpcs:enable
            }
        }
    }

    public static function clear_matches($meli_listing_ids = 'all')
    {
        global $wpdb;

        // Nombre de tabla seguro
        $table_name = esc_sql($wpdb->prefix . 'meliconnect_user_listings_to_import');

        // Asegurar que $meli_listing_ids sea array si no es 'all'
        if (! is_array($meli_listing_ids) && $meli_listing_ids !== 'all') {
            $meli_listing_ids = array($meli_listing_ids);
        }

        Helper::logData('Clearing matches for meli_listing_ids: ' . wp_json_encode($meli_listing_ids), 'import-actions');

        // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQL.NotPrepared
        // Construir query y argumentos dinámicamente
        if (is_array($meli_listing_ids) && ! empty($meli_listing_ids)) {
            // placeholders para los IDs
            $placeholders = implode(',', array_fill(0, count($meli_listing_ids), '%s'));

            // argumentos para $wpdb->prepare(): primero updated_at, luego IDs
            $args = array_merge(array(current_time('mysql')), $meli_listing_ids);

            $sql = "
            UPDATE {$table_name}
            SET vinculated_product_id = NULL,
                is_product_match_by_sku = 0,
                is_product_match_by_name = 0,
                is_product_match_manually = 0,
                updated_at = %s
            WHERE meli_listing_id IN ($placeholders)
            AND (
                is_product_match_by_sku = 1
                OR is_product_match_by_name = 1
                OR is_product_match_manually = 1
            )
        ";
            Helper::logData('SQL: ' . $sql, 'import-actions');

            $result = $wpdb->query($wpdb->prepare($sql, ...$args));
        } else {
            // Caso "all": no hay IDs, solo updated_at
            $sql = "
            UPDATE {$table_name}
            SET vinculated_product_id = NULL,
                is_product_match_by_sku = 0,
                is_product_match_by_name = 0,
                is_product_match_manually = 0,
                updated_at = %s
            WHERE is_product_match_by_sku = 1
                OR is_product_match_by_name = 1
                OR is_product_match_manually = 1
        ";
            Helper::logData('SQL: ' . $sql, 'import-actions');

            $result = $wpdb->query($wpdb->prepare($sql, current_time('mysql')));
        }
        // phpcs:enable

        // Manejo de errores
        if ($result === false) {
            Helper::logData('Failed to clear the matches: ' . $wpdb->last_error, 'import-actions');
            return false;
        }

        return true;
    }








    public static function get_not_vinculated_user_listings_to_import()
    {
        global $wpdb;
        self::init();

        $table_name = self::$table_name;

        // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared	
        return $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM {$table_name} 
            WHERE vinculated_product_id IS NULL 
            OR vinculated_product_id = '' 
            OR vinculated_product_id = %d",
                0
            )
        );
        // phpcs:enable
    }

    public static function update_user_listing_item_import_status($meli_listing_ids, $import_status)
    {
        global $wpdb;
        self::init();

        $table_name = self::$table_name;

        if (empty($meli_listing_ids) || empty($import_status)) {
            return false;
        }

        if (! is_array($meli_listing_ids)) {
            $meli_listing_ids = array($meli_listing_ids);
        }

        $placeholders = implode(',', array_fill(0, count($meli_listing_ids), '%s'));

        // argumentos dinámicos: primero import_status, luego los IDs
        $args = array_merge(array($import_status), $meli_listing_ids);
        // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
        return $wpdb->query(
            $wpdb->prepare(
                "UPDATE {$table_name} 
             SET import_status = %s 
             WHERE meli_listing_id IN ($placeholders)",
                ...$args
            )
        );
        // phpcs:enable
    }



    public static function get_user_listings_count_by_status($status)
    {
        global $wpdb;
        self::init();

        $table_name = self::$table_name;

        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $result = $wpdb->get_var("SELECT COUNT(*) FROM {$table_name} WHERE meli_status = '{$status}'");

        return $result;
    }

    public static function get_user_listing_by_listing_id($meli_listing_id)
    {
        global $wpdb;
        self::init();

        $table_name = self::$table_name;

        // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        return $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM {$table_name} WHERE meli_listing_id = %s",
                $meli_listing_id
            )
        );
        // phpcs:enable
    }





    public static function unlink_woo_product($meli_listing_id)
    {
        if (empty($meli_listing_id)) {
            return false;
        }

        global $wpdb;
        self::init();

        $table_name = self::$table_name;

        // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $result = $wpdb->query(
            $wpdb->prepare(
                "UPDATE {$table_name} SET vinculated_product_id = 0 WHERE meli_listing_id = %s",
                $meli_listing_id
            )
        );
        // phpcs:enable

        if ($result === false) {
            Helper::logData('Error unlinking product from user listing: ' . $wpdb->last_error);
            return false;
        }

        return $result;
    }

    public static function mark_as_deleted($meli_listing_id)
    {
        if (empty($meli_listing_id)) {
            return false;
        }

        global $wpdb;
        self::init();

        $table_name = self::$table_name;

        $result = $wpdb->update(
            $table_name,
            [
                'vinculated_product_id' => 0,
                'import_status'         => 'pending',
            ],
            [
                'meli_listing_id' => $meli_listing_id,
            ]
        );

        if ($result === false) {
            Helper::logData('Error updating listing: ' . $wpdb->last_error, 'delete-worker');
            return false;
        }

        return $result;
    }
}
