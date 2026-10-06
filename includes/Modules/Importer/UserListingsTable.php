<?php

namespace Meliconnect\Meliconnect\Modules\Importer;

if (! defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

use Meliconnect\Meliconnect\Core\Helpers\Helper;

// includes/Core/Controllers/ProductsListTableController.php
if (! class_exists('WP_List_Table')) {
    require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

class UserListingsTable extends \WP_List_Table
{


    public function __construct()
    {
        parent::__construct(
            array(
                'singular' => esc_html__('User Listing', 'meliconnect'), // Singular name of the listed records.
                'plural'   => esc_html__('User Listings', 'meliconnect'), // Plural name of the listed records.
                'ajax'     => false, // Does this table support ajax?
            )
        );
    }





    public static function get_user_listings($per_page, $page_number, $filters = array(), $orderby = 'meli_listing_title', $order = 'asc')
    {

        global $wpdb;

        $table_name = esc_sql($wpdb->prefix . 'meliconnect_user_listings_to_import');

        $allowed_columns = array('meli_listing_title', 'price', 'created_at');

        if (! in_array($orderby, $allowed_columns, true)) {
            $orderby = 'meli_listing_title';
        }

        $order = strtoupper($order);

        if (! in_array($order, array('ASC', 'DESC'), true)) {
            $order = 'ASC';
        }

        list($where_sql, $query_params) = self::build_filters_query($filters);

        $family_condition = self::get_family_visibility_condition();

        if (empty($where_sql)) {
            $where_sql = "WHERE {$family_condition}";
        } else {
            $where_sql .= " AND {$family_condition}";
        }

        $offset = ($page_number - 1) * $per_page;

        $query_params[] = $per_page;
        $query_params[] = $offset;

        $sql = "
             SELECT
                p.*,
                (
                    SELECT COUNT(*)
                    FROM {$table_name} c
                    WHERE c.meli_parent_listing_id = p.meli_listing_id
                ) + 1 AS family_variations_count
            FROM {$table_name} p
            {$where_sql}
            ORDER BY {$orderby} {$order}
            LIMIT %d OFFSET %d
        ";

        $prepared_sql = $wpdb->prepare(
            $sql,
            ...$query_params
        );

        /* Helper::logData(
            array(
                'sql'         => $prepared_sql,
                'query_params' => $query_params,
                'wpdb_error'  => $wpdb->last_error,
            ),
            'sql-listings'
        ); */

        $results = $wpdb->get_results(
            $prepared_sql,
            ARRAY_A
        );

        /* Helper::logData(
            array(
                'result_count' => count($results),
                'wpdb_error'   => $wpdb->last_error,
            ),
            'sql-listings-result'
        ); */

        return $results;
    }

    private static function get_family_visibility_condition()
    {

        return '(
            meli_family_id IS NULL
            OR meli_family_is_parent = 1
        )';
    }



    /**
     * ============================================================
     * RELEASE FINALIZE LOCK
     * ============================================================
     */
    private static function releaseFinalizeLock(
        string $process_id
    ): void {

        $lock_key =
            'meliconnect_finalize_lock_' .
            $process_id;

        wp_cache_delete(
            $lock_key,
            'meliconnect'
        );

        delete_transient(
            $lock_key
        );
    }

    private static function build_filters_query($filters)
    {
        global $wpdb;

        $where_clauses = array();
        $query_params  = array();

        $table_name = $wpdb->prefix . 'meliconnect_user_listings_to_import';

        /*
        * Normalizar filtros
        */
        $filters = self::get_current_filters();

        /*
        * =========================================================
        * SEARCH
        * =========================================================
        *
        * Busca en:
        *
        * 1.  ID del padre
        * 2.  ID de una variación
        * 3.  SKU del padre
        * 4.  SKU de una variación
        * 5.  Título del padre
        * 6.  Título de una variación
        * 7.  family_id del padre
        * 8.  family_id de una variación
        * 9.  user_product_id del padre
        * 10. user_product_id de una variación
        * 11. vinculated_product_id del padre
        * 12. vinculated_product_id de una variación
        *
        * Si encuentra una variación, el resultado sigue siendo
        * el registro padre gracias a get_family_visibility_condition().
        */
        if (! empty($filters['search'])) {

            $search = '%' . $wpdb->esc_like($filters['search']) . '%';

            $where_clauses[] = "(
                p.meli_listing_id LIKE %s
                OR p.meli_listing_title LIKE %s
                OR p.meli_sku LIKE %s
                OR p.meli_gtin LIKE %s
                OR p.meli_seller_custom_field LIKE %s
                OR p.meli_family_id LIKE %s
                OR p.meli_user_product_id LIKE %s
                OR p.vinculated_product_id LIKE %s

                OR JSON_CONTAINS(
                    p.meli_response,
                    JSON_QUOTE(%s),
                    '$.meli_deduped_listing_ids'
                )

                OR EXISTS (
                    SELECT 1
                    FROM {$table_name} child
                    WHERE child.meli_parent_listing_id = p.meli_listing_id
                    AND (
                        child.meli_listing_id LIKE %s
                        OR child.meli_listing_title LIKE %s
                        OR child.meli_sku LIKE %s
                        OR child.meli_gtin LIKE %s
                        OR child.meli_seller_custom_field LIKE %s
                        OR child.meli_family_id LIKE %s
                        OR child.meli_user_product_id LIKE %s
                        OR child.vinculated_product_id LIKE %s

                        OR JSON_CONTAINS(
                            child.meli_response,
                            JSON_QUOTE(%s),
                            '$.meli_deduped_listing_ids'
                        )
                    )
                )
            )";

            // Padre
            $query_params[] = $search; // meli_listing_id
            $query_params[] = $search; // meli_listing_title
            $query_params[] = $search; // meli_sku
            $query_params[] = $search; // meli_gtin
            $query_params[] = $search; // meli_seller_custom_field
            $query_params[] = $search; // meli_family_id
            $query_params[] = $search; // meli_user_product_id
            $query_params[] = $search; // vinculated_product_id

            // ID dentro de meli_deduped_listing_ids del padre
            $query_params[] = $filters['search']; // deduped IDs

            // Variación
            $query_params[] = $search; // meli_listing_id
            $query_params[] = $search; // meli_listing_title
            $query_params[] = $search; // meli_sku
            $query_params[] = $search; // meli_gtin
            $query_params[] = $search; // meli_seller_custom_field
            $query_params[] = $search; // meli_family_id
            $query_params[] = $search; // meli_user_product_id
            $query_params[] = $search; // vinculated_product_id

            // ID dentro de meli_deduped_listing_ids de la variación
            $query_params[] = $filters['search']; // deduped IDs
        }

        /*
        * =========================================================
        * VINCULATION
        * =========================================================
        */
        if (! empty($filters['vinculation'])) {

            if ($filters['vinculation'] === 'yes_product') {

                $where_clauses[] =
                    '(p.vinculated_product_id IS NOT NULL
              AND p.vinculated_product_id > 0)';
            } elseif ($filters['vinculation'] === 'no_product') {

                $where_clauses[] =
                    '(p.vinculated_product_id IS NULL
              OR p.vinculated_product_id = 0)';
            } elseif ($filters['vinculation'] === 'yes_template') {

                $where_clauses[] =
                    '(p.vinculated_template_id IS NOT NULL
              AND p.vinculated_template_id > 0)';
            } elseif ($filters['vinculation'] === 'no_template') {

                $where_clauses[] =
                    '(p.vinculated_template_id IS NULL
              OR p.vinculated_template_id = 0)';
            }
        }

        /*
        * =========================================================
        * LISTING TYPE
        * =========================================================
        */
        if (! empty($filters['listing_type'])) {

            $where_clauses[] = 'meli_product_type = %s';
            $query_params[]  = $filters['listing_type'];
        }


        /*
        * =========================================================
        * PUBLICATION TYPE
        * =========================================================
        */
        if (! empty($filters['publication_type'])) {

            $where_clauses[] = 'meli_listing_type_id = %s';

            $query_params[] = $filters['publication_type'];
        }

        /*
        * =========================================================
        * IS CATALOG
        * =========================================================
        */
        if (! empty($filters['is_catalog'])) {

            if ($filters['is_catalog'] === 'yes') {

                $where_clauses[] = 'meli_is_catalog = %d';
                $query_params[]  = 1;

            } elseif ($filters['is_catalog'] === 'no') {

                $where_clauses[] = 'meli_is_catalog = %d';
                $query_params[]  = 0;
            }
        }

        /*
        * =========================================================
        * SELLER
        * =========================================================
        */
        if (
            ! empty($filters['seller_id'])
            && $filters['seller_id'] !== 'all'
        ) {

            $where_clauses[] = 'meli_user_id = %s';
            $query_params[]  = $filters['seller_id'];
        }

        /*
        * =========================================================
        * STATUS
        * =========================================================
        */
        if (
            ! empty($filters['status'])
            && $filters['status'] !== 'all'
        ) {

            if ($filters['status'] === 'active') {

                $where_clauses[] = 'meli_status = %s';
                $query_params[]  = 'active';
            } else {

                $where_clauses[] = 'meli_status != %s';
                $query_params[]  = 'active';
            }
        }

        /*
        * =========================================================
        * WHERE
        * =========================================================
        */
        if (! empty($where_clauses)) {

            $where_sql = ' WHERE ' . implode(
                ' AND ',
                $where_clauses
            );

            // wpdb::prepare() necesita al menos un placeholder.
            if (empty($query_params)) {
                $where_sql .= ' AND 1=%d';
                $query_params[] = 1;
            }
        } else {

            $where_sql      = ' WHERE 1=%d';
            $query_params[] = 1;
        }

        /* Helper::logData(
            array(
                'filters'       => $filters,
                'where_sql'     => $where_sql,
                'query_params'  => $query_params,
            ),
            'sql-filters'
        ); */

        return array(
            $where_sql,
            $query_params
        );
    }

    public static function get_publication_types()
    {
        global $wpdb;

        $table_name = $wpdb->prefix . 'meliconnect_user_listings_to_import';

        $sql = "
            SELECT DISTINCT
                JSON_UNQUOTE(
                    JSON_EXTRACT(meli_response, '$.listing_type_id')
                ) AS listing_type_id
            FROM {$table_name}
            WHERE meli_response IS NOT NULL
            AND JSON_EXTRACT(meli_response, '$.listing_type_id') IS NOT NULL
            AND JSON_UNQUOTE(
                    JSON_EXTRACT(meli_response, '$.listing_type_id')
            ) != ''
            ORDER BY listing_type_id ASC
        ";

        return $wpdb->get_col($sql);
    }

    public static function get_publication_type_label($type)
    {
        $labels = array(
            'gold_special' => __('Classic', 'meliconnect'),
            'gold_pro'     => __('Premium', 'meliconnect'),
            'gold_premium' => __('Premium', 'meliconnect'),
        );

        return $labels[$type] ?? ucfirst(str_replace('_', ' ', $type));
    }

    public static function get_current_filters()
    {
        // phpcs:disable WordPress.Security.NonceVerification.Recommended

        return array(
            'search' => isset($_REQUEST['search'])
                ? sanitize_text_field(wp_unslash($_REQUEST['search']))
                : '',

            'vinculation' => isset($_REQUEST['vinculation_filter'])
                ? sanitize_key(wp_unslash($_REQUEST['vinculation_filter']))
                : '',

            'listing_type' => isset($_REQUEST['listing_type_filter'])
                ? sanitize_key(wp_unslash($_REQUEST['listing_type_filter']))
                : '',

            'publication_type' => isset($_REQUEST['publication_type_filter'])
                ? sanitize_key(wp_unslash($_REQUEST['publication_type_filter']))
                : '',
            'is_catalog' => isset($_REQUEST['is_catalog_filter'])
                ? sanitize_key(wp_unslash($_REQUEST['is_catalog_filter']))
                : '',

            'seller_id' => isset($_REQUEST['seller_filter'])
                ? sanitize_text_field(wp_unslash($_REQUEST['seller_filter']))
                : '',

            'status' => isset($_REQUEST['listing_status_filter'])
                ? sanitize_key(wp_unslash($_REQUEST['listing_status_filter']))
                : '',


        );

        // phpcs:enable
    }


    public static function record_count($filters = array())
    {
        global $wpdb;

        $table_name = esc_sql(
            $wpdb->prefix . 'meliconnect_user_listings_to_import'
        );

        /*
        * Construir filtros.
        *
        * build_filters_query() ya contempla:
        *
        * - ID padre
        * - ID variación
        * - SKU padre
        * - SKU variación
        * - título padre
        * - título variación
        * - family_id padre/variación
        * - user_product_id padre/variación
        * - vinculated_product_id padre/variación
        */
        list($where_sql, $query_params) = self::build_filters_query($filters);

        /*
        * Mantener únicamente los padres/familias principales.
        *
        * La búsqueda puede haber encontrado una variación,
        * pero el COUNT cuenta el padre que será mostrado.
        */
        $family_condition = self::get_family_visibility_condition();

        if (empty($where_sql)) {
            $where_sql = "WHERE {$family_condition}";
        } else {
            $where_sql .= " AND {$family_condition}";
        }

        $sql = "
            SELECT COUNT(*)
            FROM {$table_name} p
            {$where_sql}
        ";

        // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.Placeholders.ReplacementsWrongNumber, WordPress.DB.PreparedSQL.NotPrepared
        $prepared_sql = $wpdb->prepare(
            $sql,
            ...$query_params
        );

        /* Helper::logData(
            array(
                'sql'          => $prepared_sql,
                'query_params' => $query_params,
                'wpdb_error'   => $wpdb->last_error,
            ),
            'sql-count'
        ); */

        $result = $wpdb->get_var($prepared_sql);

        /* Helper::logData(
            array(
                'count'      => $result,
                'wpdb_error' => $wpdb->last_error,
            ),
            'sql-count-result'
        ); */

        return (int) $result;

        // phpcs:enable
    }

    public function no_items()
    {
        esc_html_e('No user listings available.', 'meliconnect');
    }

    public function column_default($item, $column_name)
    {
        if (isset($item[$column_name])) {
            return $item[$column_name];
        }

        return esc_html__('No data available', 'meliconnect');
    }

    public function column_meli_listing_title($item)
    {

        $title = '<strong>' . esc_html($item['meli_listing_title']) . '</strong>';

        $response  = json_decode($item['meli_response'], true);
        $permalink = isset($response['permalink']) ? $response['permalink'] : '#';

        $actions = array();

        if (! empty($item['family_variations_count']) && $item['family_variations_count'] > 1) {

            $title .= sprintf(
                '<p>
            <a href="#"
               class="meliconnect-show-family-children"
               data-parent-listing-id="%s">
                %s
            </a>
        </p>',
                esc_attr($item['meli_listing_id']),
                Helper::meliconnectPrintTag(
                    sprintf(
                        esc_html__('%d Variations', 'meliconnect'),
                        (int) $item['family_variations_count']
                    ),
                    'meliconnect-is-info meliconnect-is-link'
                )
            );
        } else {

            $actions = array(
                'view' => sprintf(
                    '<a href="%s" target="_blank">%s</a>',
                    esc_url($permalink),
                    esc_html__('View in Meli', 'meliconnect')
                ),
            );
        }

        return $title . $this->row_actions($actions);
    }

    public function column_has_product_vinculation($item)
    {
        /*         echo PHP_EOL . '-------------------- item --------------------' . PHP_EOL;
        echo '<pre>' . var_export( $item, true) . '</pre>';
        echo PHP_EOL . '-------------------  FINISHED  ---------------------' . PHP_EOL; */

        $product_exists = false;
        $vinculated_product_id = absint($item['vinculated_product_id'] ?? 0);

        if ($vinculated_product_id > 0) {
            $product = get_post($vinculated_product_id);

            if ($product instanceof \WP_Post && $product->post_type === 'product') {
                $product_exists = true;
            }
        }

        $text = $product_exists
            ? Helper::meliconnectPrintTag(
                esc_html__('To update', 'meliconnect'),
                'meliconnect-is-warning'
            )
            : Helper::meliconnectPrintTag(
                esc_html__('To create', 'meliconnect'),
                'meliconnect-is-danger'
            );

        $subText = '';



        if ($product_exists) {
            $matchMessages = array(
                'is_product_match_by_name'  => esc_html__('Match by same Name', 'meliconnect'),
                'is_product_match_by_sku'   => esc_html__('Match by same SKU', 'meliconnect'),
                'is_product_match_manually' => esc_html__('Custom Match', 'meliconnect'),
            );

            foreach ($matchMessages as $key => $message) {
                if (! empty($item[$key])) {
                    $subText .= '<p class="mt-2">' . Helper::meliconnectPrintTag($message, ' meliconnect-is-link meliconnect-is-light') . '</p>';
                }
            }
        }

        $hasMatch = (
            ($item['is_product_match_by_name'] == 1 ||
                $item['is_product_match_by_sku'] == 1 ||
                $item['is_product_match_manually'] == 1)
            && $product_exists
        );

        $product_type  = esc_sql($item['product_type'] ?? 'simple');


        $meli_response = array();

        if (! empty($item['meli_response']) && is_string($item['meli_response'])) {
            $decoded = json_decode($item['meli_response'], true);

            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                $meli_response = $decoded;
            }
        }


        if ($hasMatch) {
            // Si hay coincidencia, mostrar solo la opción "Clear Match"
            $actions = array(
                'view'               => sprintf('<a href="%s" target="_blank">' . esc_html__('View', 'meliconnect') . '</a>', esc_url(get_permalink($item['vinculated_product_id']))),
                'edit'               => sprintf('<a href="%s" target="_blank">' . esc_html__('Edit', 'meliconnect') . '</a>', esc_url(get_edit_post_link($item['vinculated_product_id']))),
                'clear-match' => sprintf(
                    '<a href="#" class="meliconnect-clear-product-match" data-meli-listing-id="%s">' . esc_html__('Clear Match', 'meliconnect') . '</a>',
                    esc_attr($item['meli_listing_id'])
                ),
            );
        } else {
            $actions = $product_exists
                ? array(
                    'view'               => sprintf('<a href="%s" target="_blank">' . esc_html__('View', 'meliconnect') . '</a>', esc_url(get_permalink($item['vinculated_product_id']))),
                    'edit'               => sprintf('<a href="%s" target="_blank">' . esc_html__('Edit', 'meliconnect') . '</a>', esc_url(get_edit_post_link($item['vinculated_product_id']))),
                    'delete-vinculation' => sprintf('<a href="#" class="meliconnect-delete-product-vinculation" data-product-type="%s" data-woo-product-id="%d" data-meli-listing-id="%s">' . esc_html__('Desvinculate', 'meliconnect') . '</a>', esc_attr($product_type), esc_attr($item['vinculated_product_id']), esc_attr($item['meli_listing_id'])),
                )
                : array(
                    'find-a-match' => sprintf(
                        '<a href="#" class="meliconnect-find-product-to-match meliconnect-js-modal-trigger" 
                    data-user-listing-id ="%s"
                    data-product-type="%s"  
                    data-listing-id="%s"
                    data-meli-listing-title="%s"
                    data-meli-listing-type="%s" 
                    data-meli-sku="%s" 
                    data-meli-status="%s" 
                    data-price="%s" 
                    data-available-quantity="%s" 
                    data-target="meliconnect-find-match-modal">' . esc_html__('Find match', 'meliconnect') . '</a>',
                        esc_attr($item['id']),
                        esc_attr($product_type),
                        esc_attr($item['meli_listing_id']),
                        esc_attr($item['meli_listing_title']),
                        esc_attr($item['meli_product_type']),
                        esc_attr($item['meli_sku']),
                        esc_attr($item['meli_status']),
                        esc_attr($meli_response['price'] ?? ''),
                        esc_attr($meli_response['available_quantity'] ?? '')
                    ),
                );
        }

        return '<div style="text-align: center;">' . $text . $subText . $this->row_actions($actions) . '</div>';
    }


    public function column_meli_listing_id($item)
    {


        // Decodificar la respuesta JSON de MercadoLibre
        $meli_response = ! empty($item['meli_response']) ? json_decode($item['meli_response'], true) : array();

        $product_type_class = isset($item['meli_product_type']) && $item['meli_product_type'] === 'simple' ? 'has-text-link' : 'has-text-success';
        $status_class       = isset($item['meli_status']) && $item['meli_status'] === 'active' ? 'has-text-success' : 'has-text-danger';


        /* echo PHP_EOL . '-------------------- item --------------------' . PHP_EOL;
        echo '<pre>' . var_export($item , true) . '</pre>';
        echo PHP_EOL . '-------------------  FINISHED  ---------------------' . PHP_EOL; */
?>
        <div class="meliconnect-columns meliconnect-is-multiline">
            <!-- Primera Columna -->
            <div class="meliconnect-column meliconnect-is-5">
                <strong><?php esc_html_e('ID', 'meliconnect'); ?>:</strong> <?php echo isset($item['meli_listing_id']) ? esc_html($item['meli_listing_id']) : ''; ?><br>
                <strong><?php esc_html_e('User ID', 'meliconnect'); ?>:</strong> <?php echo isset($item['meli_user_id']) ? esc_html($item['meli_user_id']) : ''; ?><br>
                <?php if (! empty($item['meli_sku'])) : ?>
                    <strong><?php esc_html_e('SKU', 'meliconnect'); ?>:</strong> <?php echo esc_html($item['meli_sku']); ?>
                    <br>
                <?php endif; ?>
                <?php if (! empty($item['meli_gtin'])) : ?>
                    <strong><?php esc_html_e('GTIN', 'meliconnect'); ?>:</strong> <?php echo esc_html($item['meli_gtin']); ?>
                    <br>
                <?php endif; ?>
                <?php if (! empty($item['meli_seller_custom_field'])) : ?>
                    <strong><?php esc_html_e('Seller Custom Field', 'meliconnect'); ?>:</strong> <?php echo esc_html($item['meli_seller_custom_field']); ?>
                    <br>
                <?php endif; ?>
                <strong><?php esc_html_e('Status', 'meliconnect'); ?>:</strong>
                <span class="meliconnect-color-text <?php echo esc_attr($status_class); ?>"> <?php echo isset($item['meli_status']) ? esc_html($item['meli_status']) : ''; ?></span>
                <br>
                <strong><?php esc_html_e('Product Type', 'meliconnect'); ?>:</strong>
                <span class="meliconnect-color-text <?php echo esc_attr($product_type_class); ?>"> <?php echo isset($item['meli_product_type']) ? esc_html($item['meli_product_type']) : ''; ?></span>
                <br>
                <strong><?php esc_html_e('Listing Type', 'meliconnect'); ?>:</strong>
                <?php
                echo esc_html(UserListingsTable::get_publication_type_label($item['meli_listing_type_id'] ?? ''));
                ?>
                <br>
                <strong><?php esc_html_e('Is catalog', 'meliconnect'); ?>:</strong>
                <?php echo !empty($item['meli_is_catalog'])
                    ? esc_html__('YES', 'meliconnect')
                    : esc_html__('NO', 'meliconnect');
                ?>

            </div>

            <!-- Segunda Columna -->
            <div class="meliconnect-column meliconnect-is-6">
                <strong><?php esc_html_e('Price', 'meliconnect'); ?>:</strong> <?php echo isset($meli_response['price']) ? esc_html($meli_response['price']) : ''; ?><br>
                <strong><?php esc_html_e('Sold Quantity', 'meliconnect'); ?>:</strong> <?php echo isset($meli_response['sold_quantity']) ? esc_html($meli_response['sold_quantity']) : ''; ?><br>
                <strong><?php esc_html_e('Available Quantity', 'meliconnect'); ?>:</strong> <?php echo isset($meli_response['available_quantity']) ? esc_html($meli_response['available_quantity']) : ''; ?>
                <br>
                <strong><?php esc_html_e('Family ID', 'meliconnect'); ?>:</strong>
                <?php isset($item['meli_family_id']) ?  esc_html_e($item['meli_family_id'])  : ''; ?>
                <br>
                <strong><?php esc_html_e('User Product ID', 'meliconnect'); ?>:</strong>
                <?php isset($item['meli_user_product_id']) ?  esc_html_e($item['meli_user_product_id'])  : ''; ?>
                <br>
                <strong><?php esc_html_e('Family name', 'meliconnect'); ?>:</strong>
                <?php isset($item['meli_family_name']) ?  esc_html_e($item['meli_family_name'])  : ''; ?>
                <br>
                <strong><?php esc_html_e('Deduped Listing IDs', 'meliconnect'); ?>:</strong>
                <?php
                echo isset($meli_response['meli_deduped_listing_ids'])
                    ? esc_html(implode(', ', $meli_response['meli_deduped_listing_ids']))
                    : '';
                ?>
                <!-- <br>
            <strong><?php esc_html_e('Is parent', 'meliconnect'); ?>:</strong> 
            <?php !empty($item['meli_family_is_parent']) ? esc_html_e('Yes', 'meliconnect') : esc_html_e('No', 'meliconnect'); ?> -->
            </div>
        </div>
<?php
    }

    public function column_has_template_vinculation($item)
    {
        $text = $item['vinculated_template_id']
            ? Helper::meliconnectPrintTag(esc_html__('Using template', 'meliconnect'), 'meliconnect-is-warning')
            : Helper::meliconnectPrintTag(esc_html__('To create', 'meliconnect'), 'meliconnect-is-danger');

        $actions = array();

        if (! empty($item['vinculated_template_id'])) {
            // phpcs:disable WordPress.Security.NonceVerification.Recommended -- Solo lectura del parámetro `page` de WP admin.
            $url = add_query_arg(
                array(
                    'page'    => isset($_REQUEST['page']) ? sanitize_key(wp_unslash($_REQUEST['page'])) : '',
                    'action'  => 'delete',
                    'listing' => absint($item['id']),
                ),
                admin_url('admin.php')
            );
            // phpcs:enable WordPress.Security.NonceVerification.Recommended

            $actions['delete-vinculation'] = sprintf(
                '<a class="meliconnect-delete-template-vinculation" data-listing-id="%s" data-template-id="%s" href="%s">%s</a>',
                esc_attr($item['meli_listing_id']),
                esc_attr($item['vinculated_template_id']),
                esc_url($url),
                esc_html__('Desvinculate', 'meliconnect')
            );
        } else {
            // Si en algún momento querés habilitar el "Find match"
            // podés construirlo de forma similar con add_query_arg y esc_url().
            $actions = array();
        }

        return $text . $this->row_actions($actions);
    }


    public function column_import_status($item)
    {
        switch ($item['import_status']) {

            case 'processing':
                $html = Helper::meliconnectPrintTag(esc_html__('Processing', 'meliconnect'), 'meliconnect-is-info');
                break;
            case 'paused':
                $html = Helper::meliconnectPrintTag(esc_html__('Paused', 'meliconnect'), 'meliconnect-is-secondary');
                break;
            case 'failed':
                $html = Helper::meliconnectPrintTag(esc_html__('Failed', 'meliconnect'), 'meliconnect-is-danger');
                break;
            case 'finished':
                $html = Helper::meliconnectPrintTag(esc_html__('Imported', 'meliconnect'), 'meliconnect-is-success');
                break;
            default:
                $html = Helper::meliconnectPrintTag(esc_html__('Pending', 'meliconnect'), 'meliconnect-is-warning');
                break;
        }

        return '<div style="text-align: center;">' . $html . '</div>';
    }

    public function column_cb($item)
    {
        return sprintf('<input type="checkbox" name="bulk-actions[]"  class="bulk-checkbox" value="%s" />', $item['meli_listing_id']);
    }


    public function get_columns()
    {
        $columns = array(
            'cb'                      => '<input type="checkbox" />',
            'meli_listing_title'      => esc_html__('Listing', 'meliconnect'),
            'meli_listing_id'         => esc_html__('Listing Data', 'meliconnect'),
            /*
			'meli_user_id' => esc_html__('User ID', 'meliconnect'),
			'meli_product_type' => esc_html__('Product Type', 'meliconnect'),
			'meli_status' => esc_html__('Meli Status', 'meliconnect'), */
            'has_product_vinculation' => '<div style="text-align: center; font-weight: bold">' . esc_html__('Woo Product', 'meliconnect') . '</div>',
            /* 'has_template_vinculation' => esc_html__('Meliconnect Template', 'meliconnect'), */
            'import_status'           => '<div style="text-align: center; font-weight: bold">' . esc_html__('Import Status', 'meliconnect') . '</div>',
        );

        return $columns;
    }

    public function get_sortable_columns()
    {
        $sortable_columns = array(
            'meli_listing_title' => array('meli_listing_title', true),
            'meli_user_id'       => array('meli_user_id', true),
            'meli_product_type'  => array('meli_product_type', true),
            'meli_status'        => array('meli_status', true),
        );

        return $sortable_columns;
    }

    // Overrides method to not show pagination on top page


    public function prepare_items()
    {
        $columns               = $this->get_columns();
        $hidden                = array('meli_user_id');
        $sortable              = $this->get_sortable_columns();
        $this->_column_headers = array($columns, $hidden, $sortable);

        $per_page     = $this->get_items_per_page('user_listings_per_page', 10);
        $current_page = $this->get_pagenum();

        // phpcs:disable WordPress.Security.NonceVerification.Recommended -- Solo lectura de filtros de búsqueda.
        $filters = self::get_current_filters();



        // phpcs:enable WordPress.Security.NonceVerification.Recommended

        // Obtener el conteo total basado en los filtros
        $total_items = self::record_count($filters);

        // Configurar la paginación
        $this->set_pagination_args(
            array(
                'total_items' => $total_items,
                'per_page'    => $per_page,
            )
        );

        // phpcs:disable WordPress.Security.NonceVerification.Recommended -- Solo lectura de filtros de búsqueda.
        $orderby = ! empty($_REQUEST['orderby']) ? sanitize_key(wp_unslash($_REQUEST['orderby'])) : 'meli_listing_title';
        $order   = ! empty($_REQUEST['order']) ? sanitize_key(wp_unslash($_REQUEST['order'])) : 'asc';
        // phpcs:enable WordPress.Security.NonceVerification.Recommended

        $this->items = self::get_user_listings($per_page, $current_page, $filters, $orderby, $order);
    }
}
