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

        return $wpdb->get_results(
            $wpdb->prepare($sql, ...$query_params),
            ARRAY_A
        );
    }

    private static function get_family_visibility_condition()
    {

        return '(
            meli_family_id IS NULL
            OR meli_family_is_parent = 1
        )';
    }

    private static function build_filters_query($filters)
    {
        global $wpdb;

        $where_clauses = array();
        $query_params  = array();

        // phpcs:disable WordPress.Security.NonceVerification.Recommended -- Solo lectura de filtros de búsqueda.
        $filters = array(
            'search'       => isset($_REQUEST['search']) ? sanitize_text_field(wp_unslash($_REQUEST['search'])) : '',
            'vinculation'  => isset($_REQUEST['vinculation_filter']) ? sanitize_text_field(wp_unslash($_REQUEST['vinculation_filter'])) : '',
            'listing_type' => isset($_REQUEST['listing_type_filter']) ? sanitize_text_field(wp_unslash($_REQUEST['listing_type_filter'])) : '',
            'seller_id'    => isset($_REQUEST['seller_filter']) ? sanitize_text_field(wp_unslash($_REQUEST['seller_filter'])) : '',
            'status'       => isset($_REQUEST['listing_status_filter']) ? sanitize_text_field(wp_unslash($_REQUEST['listing_status_filter'])) : '',
        );
        // phpcs:enable WordPress.Security.NonceVerification.Recommended

        if (! empty($filters['search'])) {
            $search          = '%' . $wpdb->esc_like($filters['search']) . '%';
            $where_clauses[] = '(meli_listing_title LIKE %s OR meli_sku LIKE %s OR meli_listing_id LIKE %s)';
            $query_params[]  = $search;
            $query_params[]  = $search;
            $query_params[]  = $search;
        }

        if (! empty($filters['vinculation'])) {
            if ($filters['vinculation'] == 'yes_product') {
                $where_clauses[] = 'vinculated_product_id IS NOT NULL AND vinculated_product_id > 0';
            } elseif ($filters['vinculation'] == 'no_product') {
                $where_clauses[] = 'vinculated_product_id IS NULL OR vinculated_product_id = 0';
            } elseif ($filters['vinculation'] == 'yes_template') {
                $where_clauses[] = 'vinculated_template_id IS NOT NULL AND vinculated_template_id > 0';
            } elseif ($filters['vinculation'] == 'no_template') {
                $where_clauses[] = 'vinculated_template_id IS NULL OR vinculated_template_id = 0';
            }
        }

        if (! empty($filters['listing_type'])) {
            $where_clauses[] = 'meli_product_type = %s';
            $query_params[]  = $filters['listing_type'];
        }

        if (! empty($filters['seller_id']) && $filters['seller_id'] != 'all') {
            $where_clauses[] = 'meli_user_id = %s';
            $query_params[]  = $filters['seller_id'];
        }

        if (! empty($filters['status']) && $filters['status'] != 'all') {
            if ($filters['status'] == 'active') {
                $where_clauses[] = 'meli_status = %s';
                $query_params[]  = 'active';
            } else {
                $where_clauses[] = 'meli_status != %s';
                $query_params[]  = 'active';
            }
        }

        $where_sql = '';
        if (! empty($where_clauses)) {
            $where_sql = ' WHERE ' . implode(' AND ', $where_clauses);
        } else {
            $where_sql      = ' WHERE 1=%d';
            $query_params[] = 1;
        }

        return array($where_sql, $query_params);
    }


    public static function record_count($filters = array())
    {
        global $wpdb;

        // Nombre de la tabla seguro
        $table_name = esc_sql($wpdb->prefix . 'meliconnect_user_listings_to_import');

        // Construir cláusulas WHERE y parámetros
        list($where_sql, $query_params) = self::build_filters_query($filters);

        $sql = "
        SELECT COUNT(*)
        FROM {$table_name}
        {$where_sql}
        AND " . self::get_family_visibility_condition();

        // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, WordPress.DB.PreparedSQL.NotPrepared
        if (! empty($query_params)) {
            return (int) $wpdb->get_var($wpdb->prepare($sql, ...$query_params));
        }

        return (int) $wpdb->get_var($sql);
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
?>
        <div class="meliconnect-columns meliconnect-is-multiline">
            <!-- Primera Columna -->
            <div class="meliconnect-column meliconnect-is-5">
                <strong><?php esc_html_e('ID', 'meliconnect'); ?>:</strong> <?php echo isset($item['meli_listing_id']) ? esc_html($item['meli_listing_id']) : ''; ?><br>
                <strong><?php esc_html_e('User ID', 'meliconnect'); ?>:</strong> <?php echo isset($item['meli_user_id']) ? esc_html($item['meli_user_id']) : ''; ?><br>
                <?php if (! empty($item['meli_sku'])) : ?>
                    <strong><?php esc_html_e('SKU', 'meliconnect'); ?>:</strong> <?php echo esc_html($item['meli_sku']); ?>
                <?php endif; ?>
                <strong><?php esc_html_e('Status', 'meliconnect'); ?>:</strong>
                <span class="meliconnect-color-text <?php echo esc_attr($status_class); ?>"> <?php echo isset($item['meli_status']) ? esc_html($item['meli_status']) : ''; ?></span>
                <br>
                <strong><?php esc_html_e('Product Type', 'meliconnect'); ?>:</strong>
                <span class="meliconnect-color-text <?php echo esc_attr($product_type_class); ?>"> <?php echo isset($item['meli_product_type']) ? esc_html($item['meli_product_type']) : ''; ?></span>

            </div>

            <!-- Segunda Columna -->
            <div class="meliconnect-column meliconnect-is-6">
                <strong><?php esc_html_e('Price', 'meliconnect'); ?>:</strong> <?php echo isset($meli_response['price']) ? esc_html($meli_response['price']) : ''; ?><br>
                <strong><?php esc_html_e('Sold Quantity', 'meliconnect'); ?>:</strong> <?php echo isset($meli_response['sold_quantity']) ? esc_html($meli_response['sold_quantity']) : ''; ?><br>
                <strong><?php esc_html_e('Available Quantity', 'meliconnect'); ?>:</strong> <?php echo isset($meli_response['available_quantity']) ? esc_html($meli_response['available_quantity']) : ''; ?>
                <br>
                <strong><?php esc_html_e('Family ID', 'meliconnect'); ?>:</strong>
                <?php isset($item['meli_family_id']) ?  esc_html_e($item['meli_family_id'])  : ''; ?>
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
        $filters = array(
            'search'       => isset($_REQUEST['search']) ? sanitize_text_field(wp_unslash($_REQUEST['search'])) : '',
            'vinculation'  => isset($_REQUEST['vinculation_filter']) ? sanitize_key(wp_unslash($_REQUEST['vinculation_filter'])) : '',
            'listing_type' => isset($_REQUEST['listing_type_filter']) ? sanitize_key(wp_unslash($_REQUEST['listing_type_filter'])) : '',
            'seller_id'    => isset($_REQUEST['seller_filter']) ? sanitize_text_field(wp_unslash($_REQUEST['seller_filter'])) : '',
        );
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
