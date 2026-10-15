<?php

namespace Meliconnect\Meliconnect\Modules\Exporter\Services;

if (! defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

use Meliconnect\Meliconnect\Core\Helpers\Helper;
use Meliconnect\Meliconnect\Core\Models\SharedTemplate;
use Meliconnect\Meliconnect\Modules\Exporter\Models\ProductToExport;

if (! class_exists('WP_List_Table')) {
    require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

class ExportProductsTable extends \WP_List_Table
{

    public function __construct()
    {
        parent::__construct(
            array(
                'singular' => esc_html__('Exported Product', 'meliconnect'), // Singular name of the listed records
                'plural'   => esc_html__('Exported Products', 'meliconnect'), // Plural name of the listed records
                'ajax'     => false,
            )
        );

        /* if ( get_option( 'meliconnect_products_filled' ) !== '1' ) {

            $this->maybe_fill_products_table();

            update_option( 'meliconnect_products_filled', '1' );
        } */
    }


    // Define the columns to display in the table
    public function get_columns()
    {
        $columns = array(
            'cb'                       => '<input type="checkbox" />',
            'woo_product_name'         => '<div style="text-align: center; font-weight: bold">' . esc_html__('Product Name', 'meliconnect') . '</div>',
            'product_id'               => '<div style="font-weight: bold">' . esc_html__('Woo Product Data', 'meliconnect') . '</div>',
            'has_template_vinculation' => '<div style="text-align: center; font-weight: bold">' . esc_html__('Template', 'meliconnect') . '</div>',
            'has_listing_vinculation'  => '<div style="text-align: center; font-weight: bold">' . esc_html__('Meli Listing', 'meliconnect') . '</div>',
            'export_status'            => '<div style="text-align: center; font-weight: bold">' . esc_html__('Export Status', 'meliconnect') . '</div>',
        );

        return $columns;
    }

    // Retrieve the data from the database
    // phpcs:disable WordPress.Security.NonceVerification.Recommended

    public static function get_products_data($per_page, $page_number)
    {
        global $wpdb;

        // Validar columnas permitidas para ORDER BY
        $allowed_columns = array(
            'woo_product_name',
            'woo_sku',
            'woo_gtin',
            'meli_seller_id',
            'vinculated_listing_id',
        );

        $orderby = isset($_REQUEST['orderby']) ? sanitize_key($_REQUEST['orderby']) : 'woo_product_name';
        if (! in_array($orderby, $allowed_columns, true)) {
            $orderby = 'woo_product_name';
        }

        $order = isset($_REQUEST['order']) ? strtoupper(sanitize_key($_REQUEST['order'])) : 'ASC';
        if (! in_array($order, array('ASC', 'DESC'), true)) {
            $order = 'ASC';
        }

        // Nombre de tabla seguro
        $table_name = esc_sql($wpdb->prefix . 'meliconnect_products_to_export');

        // Construir filtros
        list($where_sql, $query_params) = self::build_filters_query($_REQUEST);

        if ($per_page == -1) {
            // Si no hay placeholders, no usar prepare
            // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQL.NotPrepared
            if (! empty($query_params)) {
                $sql    = "SELECT * FROM {$table_name} {$where_sql} ORDER BY {$orderby} {$order}";
                $result = $wpdb->get_results($wpdb->prepare($sql, ...$query_params), ARRAY_A);
            } else {
                $result = $wpdb->get_results(
                    "SELECT * FROM {$table_name} {$where_sql} ORDER BY {$orderby} {$order}",
                    ARRAY_A
                );
            }
            // phpcs:enable
            return $result;
        } else {
            $offset = ($page_number - 1) * $per_page;

            // Siempre limitar y sanitizar LIMIT/OFFSET
            $sql = "SELECT * FROM {$table_name} {$where_sql} ORDER BY {$orderby} {$order} LIMIT %d OFFSET %d";

            if (! empty($query_params)) {
                // placeholders = los de $where_sql + 2 por LIMIT y OFFSET
                $placeholders_count = substr_count($where_sql, '%s') + substr_count($where_sql, '%d') + 2;
                if (count($query_params) === $placeholders_count - 2) {
                    // añadir LIMIT y OFFSET
                    $query_params[] = $per_page;
                    $query_params[] = $offset;
                    // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
                    $result = $wpdb->get_results($wpdb->prepare($sql, ...$query_params), ARRAY_A);
                } else {
                    // fallback: usar solo LIMIT/OFFSET
                    // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
                    $result = $wpdb->get_results($wpdb->prepare($sql, $per_page, $offset), ARRAY_A);
                }
            } else {
                // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
                $result = $wpdb->get_results($wpdb->prepare($sql, $per_page, $offset), ARRAY_A);
            }

            return $result;
        }
    }

    private function getVariableExportedListings(int $productId): array
    {
        $product = wc_get_product($productId);

        if (!$product || !$product->is_type('variable')) {
            return [];
        }

        $listings = [];

        foreach ($product->get_children() as $variationId) {

            $listingId = get_post_meta(
                $variationId,
                'meliconnect_meli_listing_id',
                true
            );

            if (empty($listingId)) {
                continue;
            }

            $listings[] = [
                'variation_id' => $variationId,
                'listing_id'   => $listingId,
                'permalink'    => get_post_meta(
                    $variationId,
                    'meliconnect_meli_permalink',
                    true
                ),
            ];
        }

        return $listings;
    }




    // Prepare the items for the table to display
    public function prepare_items()
    {
        $columns               = $this->get_columns();
        $hidden                = array();
        $sortable              = $this->get_sortable_columns();
        $this->_column_headers = array($columns, $hidden, $sortable);

        // phpcs:ignore: WordPress.Security.NonceVerification.Recommended
        $per_page = isset($_REQUEST['export_products_per_page']) ? (int) $_REQUEST['export_products_per_page'] : $this->get_items_per_page('export_products_per_page', 10);

        // $per_page = $this->get_items_per_page('export_products_per_page', 10);
        $current_page = $this->get_pagenum();

        // Obtener el conteo total basado en los filtros
        $total_items = self::record_count();

        // Configurar la paginación
        $this->set_pagination_args(
            array(
                'total_items' => $total_items,
                'per_page'    => $per_page,
            )
        );

        $this->items = self::get_products_data($per_page, $current_page);
    }
    // phpcs:enable WordPress.Security.NonceVerification.Recommended

    public function get_items_per_page($option, $default = 10)
    {
        $per_page = get_user_option($option, get_current_user_id());

        if ($per_page === false) {
            $per_page = $default;
        }

        // Permitir "Todos" con un valor de -1
        return (int) $per_page;
    }

    // Default method for displaying a column
    public function column_default($item, $column_name)
    {
        if (isset($item[$column_name])) {
            return $item[$column_name];
        }

        return esc_html__('No data available', 'meliconnect');
    }

    public function column_cb($item)
    {
        return sprintf('<input type="checkbox" name="bulk-actions[]"  class="bulk-checkbox" value="%s" />', $item['woo_product_id']);
    }

    public function column_product_id($item)
    {
        $woo_product = wc_get_product($item['woo_product_id']);

        if (! $woo_product) {
            return esc_html__('Product not found. Please refresh export table.', 'meliconnect') . $item['woo_product_id'];
        }

        $type               = $woo_product->get_type();
        $price              = $woo_product->get_price();
        $stock_quantity     = $woo_product->get_stock_quantity();
        $sold_quantity      = $woo_product->get_total_sales();
        $sku                = $woo_product->get_sku();
        $gtin               = $woo_product->get_meta('_gtin'); // Asegúrate de que el meta key sea el correcto para GTIN
        $product_type_class = $type === 'simple' ? 'has-text-link' : 'has-text-success';

?>

        <div class="meliconnect-columns meliconnect-is-multiline">
            <!-- Primera Columna -->
            <div class="meliconnect-column meliconnect-is-5">
                <strong><?php esc_html_e('ID', 'meliconnect'); ?>:</strong> <?php echo esc_html($item['woo_product_id']); ?><br>
                <strong><?php esc_html_e('SKU', 'meliconnect'); ?>:</strong> <?php echo esc_html($sku ? $sku : esc_html__('No SKU', 'meliconnect')); ?><br>
                <strong><?php esc_html_e('GTIN', 'meliconnect'); ?>:</strong> <?php echo esc_html($gtin ? $gtin : esc_html__('No GTIN', 'meliconnect')); ?><br>
                <strong><?php esc_html_e('Product Type', 'meliconnect'); ?>:</strong>
                <span class="meliconnect-color-text '<?php echo esc_attr($product_type_class); ?>'"> <?php echo esc_html($type); ?></span>

            </div>

            <!-- Segunda Columna -->
            <div class="meliconnect-column meliconnect-is-6">
                <strong><?php esc_html_e('Price', 'meliconnect'); ?>:</strong> <?php echo esc_html($price); ?><br>
                <strong><?php esc_html_e('Sold Quantity', 'meliconnect'); ?>:</strong> <?php echo esc_html($sold_quantity); ?><br>
                <strong><?php esc_html_e('Available Quantity', 'meliconnect'); ?>:</strong> <?php echo esc_html($stock_quantity); ?>
            </div>
        </div>
<?php
    }

    public function column_woo_product_name($item)
    {
        $product = wc_get_product($item['woo_product_id']);

        if (! $product) {
            return '<div style="text-align:center;color:red;">' .
                esc_html__('Product not found', 'meliconnect') .
                '</div>';
        };

        $text = isset($item['woo_product_name']) ? (string) $item['woo_product_name'] : '';

        $actions = array(
            'view' => sprintf(
                '<a href="%s" target="_blank">%s</a>',
                esc_url(get_permalink($item['woo_product_id'])),
                esc_html__('View', 'meliconnect')
            ),
            'edit' => sprintf(
                '<a href="%s" target="_blank">%s</a>',
                esc_url(get_edit_post_link($item['woo_product_id'])),
                esc_html__('Edit', 'meliconnect')
            ),
        );

        return '<div class="meliconnect-columns" style="text-align: center;"><div class="meliconnect-column meliconnect-is-12"><strong>' . esc_html($text) . '</strong><p>' . $this->row_actions($actions) . '</p></div></div>';
    }

    public function column_has_template_vinculation($item)
    {
        $meta_matched_template = get_post_meta($item['woo_product_id'], 'meliconnect_matched_template_id', true);
        $meta_asoc_template_id = get_post_meta($item['woo_product_id'], 'meliconnect_asoc_template_id', true);

        $text = ($meta_matched_template || $meta_asoc_template_id)
            ? Helper::meliconnectPrintTag(esc_html__('Using Template', 'meliconnect'), 'meliconnect-is-warning')
            : Helper::meliconnectPrintTag(esc_html__('To create', 'meliconnect'), 'meliconnect-is-danger');

        $subText = '';

        if ($meta_matched_template) {
            $subText .= '<p class="mt-2">' . Helper::meliconnectPrintTag(esc_html__('Custom match', 'meliconnect'), ' meliconnect-is-link meliconnect-is-light') . '</p>';
            $actions  = array(
                'clear-match' => sprintf(
                    '<a href="#" class="meliconnect-clear-product-match" data-woo-product-id="%s">' . esc_html__('Clear Match', 'meliconnect') . '</a>',
                    esc_attr($item['woo_product_id'])
                ),
            );
        } elseif ($meta_asoc_template_id) {

            /*
				$actions = [
					'edit' => sprintf('<a href="%s" target="_blank">' . esc_html__('Edit', 'meliconnect') . '</a>', esc_url(get_edit_post_link($item['woo_product_id']))),
					'delete-vinculation' => sprintf('<a href="#" class="meliconnect-delete-template-vinculation" data-woo-product-id="%d">' . esc_html__('Desvinculate', 'meliconnect') . '</a>', esc_attr($item['woo_product_id']))
				]; */
            $actions = array();
        } else {
            $actions = array();
            /* $actions = array(
                'find-a-match' => sprintf(
                    '<a href="#" class="meliconnect-find-template-to-match meliconnect-js-modal-trigger" 
                            data-woo-product-id ="%s"
                            data-target="meliconnect-find-match-modal">' . esc_html__('Find match', 'meliconnect') . '</a>',
                    esc_attr($item['woo_product_id']),
                ),
            ); */
        }

        return '<div style="text-align: center;">' . $text . $subText . $this->row_actions($actions) . '</div>';
    }

    public function column_has_listing_vinculation($item)
    {
        $variationListings = $this->getVariableExportedListings(
            (int) $item['woo_product_id']
        );

        $hasParentListing = !empty($item['vinculated_listing_id']);

        if (!empty($variationListings)) {
            return $this->renderVariableListingsColumn(
                (int) $item['woo_product_id'],
                count($variationListings)
            );
        }

        if ($hasParentListing) {

            $actions = [];

            if (!empty($item['meli_permalink'])) {
                $actions['view'] = sprintf(
                    '<a href="%s" target="_blank">%s</a>',
                    esc_url($item['meli_permalink']),
                    esc_html__('View', 'meliconnect')
                );
            }

            $actions['delete-vinculation'] = sprintf(
                '<a href="#" class="meliconnect-delete-listing-vinculation" data-woo-product-id="%d">%s</a>',
                esc_attr($item['woo_product_id']),
                esc_html__('Desvinculate', 'meliconnect')
            );

            return '<div style="text-align:center;">'
                . Helper::meliconnectPrintTag(
                    esc_html__('To update', 'meliconnect'),
                    'meliconnect-is-warning'
                )
                . $this->row_actions($actions)
                . '</div>';
        }

        return '<div style="text-align:center;">'
            . Helper::meliconnectPrintTag(
                esc_html__('To create', 'meliconnect'),
                'meliconnect-is-danger'
            )
            . '</div>';
    }

    private function renderVariableListingsColumn(
        int $productId,
        int $count
    ): string {

        $html = Helper::meliconnectPrintTag(
            sprintf(
                esc_html__('%d Variations Exported', 'meliconnect'),
                $count
            ),
            'meliconnect-is-success'
        );

        $html .= sprintf(
            '<p>
            <a href="#"
            class="meliconnect-show-variation-listings"
            data-product-id="%d">
                %s
            </a>
        </p>',
            $productId,
            esc_html__(
                'View listings',
                'meliconnect'
            ),
        );

        return '<div style="text-align:center;">' . $html . '</div>';
    }



    public function column_export_status($item)
    {
        $last_json_sent         = get_post_meta($item['woo_product_id'], 'meliconnect_last_export_json_sent', true);
        $escaped_last_json_sent = self::unserialize_column_data($last_json_sent);

        $html_last_json_sent_link = '<p>
            <a href="#" 
            class="meliconnect-toggle-json" 
            data-json-sent=\'' . esc_attr($escaped_last_json_sent) . '\'>
            ' . esc_html__('Last Json Sent', 'meliconnect') . '
            </a>
        </p>';

        switch ($item['export_status']) {

            case 'processing':
                $html = Helper::meliconnectPrintTag(esc_html__('Processing', 'meliconnect'), 'meliconnect-is-info');
                break;
            case 'paused':
                $html = Helper::meliconnectPrintTag(esc_html__('Paused', 'meliconnect'), 'meliconnect-is-secondary');
                break;
            case 'failed':
                $html = Helper::meliconnectPrintTag(
                    esc_html__('Failed', 'meliconnect'),
                    'meliconnect-is-danger'
                );


                if (!empty($item['export_error'])) {

                    $html .= '<p class="mb-0">
                        <a href="#"
                        class="meliconnect-toggle-error"
                        data-export-woo-id="' . $item['woo_product_id'] . '">
                        ' . esc_html__('Show error', 'meliconnect') . '
                        </a>
                    </p>';
                }
                //$html .= $html_last_json_sent_link;

                break;
            case 'finished':
            case 'finished':

                $html = Helper::meliconnectPrintTag(
                    esc_html__('Exported', 'meliconnect'),
                    'meliconnect-is-success'
                );

                $html .= $html_last_json_sent_link;

                break;
            default:
                $html = Helper::meliconnectPrintTag(esc_html__('Pending', 'meliconnect'), 'meliconnect-is-warning');
                break;
        }

        return '<div style="text-align: center;">' . $html . '</div>';
    }

    private static function unserialize_column_data($column_data)
    {

        $unserialized = maybe_unserialize($column_data);

        return wp_json_encode($unserialized, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_TAG);
    }


    // Define sortable columns
    protected function get_sortable_columns()
    {
        return array(
            'woo_product_name' => array('woo_product_name', false),
        );
    }

    // Custom methods
    /* public function maybe_fill_products_table() {
		check_ajax_referer('meliconnect_export','nonce');

        $offset = intval($_POST['offset'] ?? 0);
        $limit  = 500;

        $products = Helper::get_woo_active_products($limit,$offset);

        if(empty($products)){

            update_option('meliconnect_products_filled','1');

            wp_send_json_success([
                'finished'=>true
            ]);
        }

        ProductToExport::fill_products_table($products);

        wp_send_json_success([
            'finished'=>false,
            'next_offset'=>$offset + $limit
        ]);
	} */

    /**
     * $source: filtros a usar (mismas claves que la URL de la página). Si es null, usa $_REQUEST.
     */
    private static function build_filters_query($source = null)
    {
        global $wpdb;

        $where_clauses = array();
        $query_params  = array();
        // phpcs:disable WordPress.Security.NonceVerification.Recommended -- Solo lectura de filtros de búsqueda.
        if (! is_array($source)) {
            $source = $_REQUEST;
        }

        $filters = array(
            'search'       => isset($source['search']) ? sanitize_text_field(wp_unslash($source['search'])) : '',
            'vinculation'  => isset($source['product_vinculation_filter']) ? sanitize_text_field(wp_unslash($source['product_vinculation_filter'])) : '',
            'listing_type' => isset($source['product_type_filter']) ? sanitize_text_field(wp_unslash($source['product_type_filter'])) : '',
            'template'     => isset($source['meli_category_filter']) ? absint(wp_unslash($source['meli_category_filter'])) : 0,
        );


        // phpcs:enable WordPress.Security.NonceVerification.Recommended
        if (! empty($filters['search'])) {
            $search          = '%' . $wpdb->esc_like($filters['search']) . '%';
            $where_clauses[] = '(woo_product_name LIKE %s OR woo_sku LIKE %s OR woo_gtin LIKE %s)';
            $query_params[]  = $search;
            $query_params[]  = $search;
            $query_params[]  = $search;
        }

        if (! empty($filters['vinculation'])) {
            if ($filters['vinculation'] == 'yes_product') {
                $where_clauses[] = '(vinculated_listing_id IS NOT NULL AND vinculated_listing_id != "")';
            } elseif ($filters['vinculation'] == 'no_product') {
                $where_clauses[] = '(vinculated_listing_id IS NULL OR vinculated_listing_id = "")';
            } elseif ($filters['vinculation'] == 'yes_template') {
                $where_clauses[] = '(vinculated_template_id IS NOT NULL AND vinculated_template_id != "")';
            } elseif ($filters['vinculation'] == 'no_template') {
                $where_clauses[] = '(vinculated_template_id IS NULL OR vinculated_template_id = 0 OR vinculated_template_id = "")';
            }
        }

        if (! empty($filters['listing_type'])) {
            $where_clauses[] = 'woo_product_type = %s';
            $query_params[]  = $filters['listing_type'];
        }

        // Categoría de ML: productos cuya plantilla actual es de la categoría + vendedor de la plantilla compartida.
        if (! empty($filters['template'])) {
            $shared      = SharedTemplate::get($filters['template']);
            $product_ids = $shared ? SharedTemplate::productIds($shared) : array();

            if (empty($product_ids)) {
                $where_clauses[] = '1=%d';
                $query_params[]  = 0;
            } else {
                $where_clauses[] = 'woo_product_id IN (' . implode(',', array_fill(0, count($product_ids), '%d')) . ')';
                array_push($query_params, ...$product_ids);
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

    /**
     * Agrega a la tabla del exportador los productos de la categoría filtrada
     * que todavía no están (la tabla solo se llena con "Refresh Table").
     */
    public static function sync_category_filter_products($shared_template_id)
    {
        $shared = SharedTemplate::get(absint($shared_template_id));

        if (! $shared) {
            return;
        }

        $product_ids = SharedTemplate::productIds($shared);

        if (empty($product_ids)) {
            return;
        }

        ProductToExport::fill_products_table(Helper::get_woo_active_products(count($product_ids), 0, $product_ids));
    }

    /**
     * IDs de todos los productos que coinciden con los filtros (sin paginar).
     * Lo usa "Seleccionar todos" de la página de exportación.
     */
    public static function get_filtered_product_ids(array $filters)
    {
        global $wpdb;

        $table_name = esc_sql($wpdb->prefix . 'meliconnect_products_to_export');

        list($where_sql, $query_params) = self::build_filters_query($filters);

        $sql = "SELECT woo_product_id FROM {$table_name} {$where_sql} ORDER BY woo_product_name ASC";

        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- $where_sql solo tiene placeholders, los valores van en $query_params
        $ids = $wpdb->get_col($wpdb->prepare($sql, ...$query_params));

        return array_values(array_unique(array_filter(array_map('absint', $ids))));
    }

    public static function record_count()
    {
        global $wpdb;

        $table_name = esc_sql($wpdb->prefix . 'meliconnect_products_to_export');

        // Construir las cláusulas WHERE y los parámetros de consulta
        list($where_sql, $query_params) = self::build_filters_query();

        $sql = "SELECT COUNT(*) FROM {$table_name} " . $where_sql;

        if (! empty($query_params)) {
            // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- $sql no contiene datos de usuario aquí
            return $wpdb->get_var($wpdb->prepare($sql, ...$query_params));
        } else {
            // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- $sql no contiene datos de usuario aquí
            return $wpdb->get_var($sql);
        }
    }
}
