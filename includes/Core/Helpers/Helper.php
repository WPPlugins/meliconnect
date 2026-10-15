<?php

namespace Meliconnect\Meliconnect\Core\Helpers;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

use Meliconnect\Meliconnect\Core\Models\Template;
use Meliconnect\Meliconnect\Core\Models\UserConnection;

class Helper {


	private static $optionPrefix = 'meliconnect_';

	public static function getOption( $optionName, $default = null ) {
		return get_option( self::$optionPrefix . $optionName, $default );
	}

	public static function setOption( $optionName, $optionValue, $autoLoad = null ) {
		return update_option( self::$optionPrefix . $optionName, $optionValue, $autoLoad );
	}

	public static function deleteOption( $optionName ) {
		return delete_option( self::$optionPrefix . $optionName );
	}

	/**
	 * Indica si la pantalla actual del admin es una página propia del plugin (?page=meliconnect*).
	 */
	public static function isPluginPage() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Solo lectura de parámetros de URL.
		if ( ! isset( $_GET['page'] ) ) {
			return false;
		}

		$page = sanitize_text_field( wp_unslash( $_GET['page'] ) );
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		return strpos( $page, 'meliconnect' ) !== false;
	}

	public static function meliconnectPrintTag( $name, $class ) {
		return '<span class="meliconnect-tag tag ' . $class . '"> ' . $name . '</span>';
	}

	public static function get_active_product_id_by_sku( $sku ) {
		if ( empty( $sku ) ) {
			return null;
		}

		// WooCommerce ya maneja la consulta internamente
		$product_id = wc_get_product_id_by_sku( $sku );

		return $product_id ? (int) $product_id : null;
	}

    public static function getProductSyncOptions($product_id)
    {
        if (!$product_id) {
            return [];
        }

        $options = get_post_meta(
            $product_id,
            'meliconnect_product_sync',
            true
        );

        return is_array($options) ? $options : [];
    }


	public static function canSetSku( $sku, $variation_id = null ) {

        $sku = trim( (string) $sku );

        if ( $sku === '' ) {
            return false;
        }

        $existing_id = wc_get_product_id_by_sku( $sku );

        if ( ! $existing_id ) {
            return true;
        }

        // Permitir si es la misma variación (update)
        if ( $variation_id && (int) $existing_id === (int) $variation_id ) {
            return true;
        }

        return false;
    }






	/**
	 * Method printMessageBox
	 * Generates HTML for a message box to display information based on the parameters provided.
	 *
	 * @param string $text The text to be displayed in the message box.
	 * @param string $alert Optional. The type of alert for the message box (e.g., 'is-info', 'is-warning', etc.). Defaults to 'is-info'.
	 * @param bool   $canDelete Optional. Whether a delete button should be included in the message box. Defaults to false.
	 *
	 * @return string HTML markup for the message box.
	 */
	public static function printMessageBox( $text, $alert = 'is-info', $canDelete = false ) {
		// Escape the text to prevent XSS attacks
		$escapedText = esc_html( $text );
		$alertClass  = esc_attr( $alert );

		if ( empty( $escapedText ) ) {
			return '';
		}

		$deleteButton = $canDelete ? '<button class="delete"></button>' : '';

		$messageBox = sprintf(
			'<div class="meliconnect-notification %s">%s%s</div>',
			$alertClass,
			$deleteButton,
			$escapedText
		);

		return $messageBox;
	}

    public static function canGenerateInternalGtin()
    {
        $settings = Helper::getMeliconnectOptions('export');

        return (
            !empty($settings['meliconnect_export_generate_internal_gtin']) &&
            $settings['meliconnect_export_generate_internal_gtin'] === 'true'
        );
    }


	public static function getDomainName() {
		/*
		// Verificar si HTTPS está habilitado
		$https  = isset( $_SERVER['HTTPS'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTPS'] ) ) : '';
		$scheme = ( ! empty( $https ) && strtolower( $https ) === 'on' ) ? 'https' : 'http';

		// Obtener solo el dominio sin rutas adicionales
		$host = isset( $_SERVER['HTTP_HOST'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) ) : '';

		// Construir y devolver la URL base
		return "$scheme://$host"; */

		if ( defined( 'WP_CLI' ) || php_sapi_name() === 'cli' ) {
			$_SERVER['HTTPS'] = 'on';
		}

		return get_site_url();
	}

	public static function getMeliconnectOptions( $type = 'all' ) {
		$options = array();

		// Definir prefijos según el tipo
		switch ( $type ) {
			case 'general':
				$prefix = 'meliconnect_general';
				break;
			case 'export':
				$prefix = 'meliconnect_export';
				break;
			case 'import':
				$prefix = 'meliconnect_import';
				break;
			case 'sync':
				$prefix = 'meliconnect_sync';
				break;
			default:
				$prefix = 'meliconnect_';
				break;
		}

		// Recuperar todas las opciones en caché
		$all_options = wp_load_alloptions();

		foreach ( $all_options as $name => $value ) {
			if ( strpos( $name, $prefix ) === 0 ) {
				$options[ $name ] = maybe_unserialize( $value );
			}
		}

		// Agregar 'meliconnect_general_sync_type' si corresponde
		if ( $type === 'export' || $type === 'import' ) {
			$general_sync_type                        = get_option( 'meliconnect_general_sync_type' );
			$options['meliconnect_general_sync_type'] = maybe_unserialize( $general_sync_type );
		}

		return $options;
	}





	public static function getSellersIdsAndNames() {

		$sellers = UserConnection::getUser();

		$sellersList = array();

		if ( is_object( $sellers ) ) {
			$sellers = array( $sellers );
		}

		if ( empty( $sellers ) || ! is_array( $sellers ) ) {
			// return empty array
			return $sellersList;
		}

		foreach ( $sellers as $seller ) {

			// if is not object
			if ( ! is_object( $seller ) ) {
				continue;
			}

			if ( isset( $seller->user_id ) && isset( $seller->nickname ) ) {
				$sellersList[ $seller->user_id ] = $seller->nickname;
			}
		}

		return $sellersList;
	}

	public static function getSellersSelect( $selectName = 'user_id', $addAll = false, $default = null ) {
		$sellers = UserConnection::getUser();

		$output = '';

		if ( empty( $sellers ) ) {
			$output .= '<p>' . esc_html__( 'Please connect a user to your account.', 'meliconnect' ) . '</p>';
		} elseif ( count( $sellers ) === 1 ) {
			$seller  = $sellers[0];
			$output .= '<p>' . esc_html( $seller->nickname ) . '</p>';
			$output .= '<input type="hidden" name="' . esc_attr( $selectName ) . '" value="' . esc_attr( $seller->user_id ) . '">';
		} else {
			$output .= '<div class="meliconnect-control">';
			$output .= '<div class="meliconnect-select">';
			$output .= '<select name="' . esc_attr( $selectName ) . '">';

			if ( $addAll ) {
				$output .= '<option value="all"' . selected( $default, 'all', false ) . '>' . esc_html__( 'All Sellers', 'meliconnect' ) . '</option>';
			}

			foreach ( $sellers as $seller ) {
				$output .= '<option value="' . esc_attr( $seller->user_id ) . '"'
					. selected( $default, $seller->user_id, false ) . '>'
					. esc_html( $seller->nickname ) . '</option>';
			}

			$output .= '</select>';
			$output .= '</div>';
			$output .= '</div>';
		}

		return $output;
	}

	public static function logData( $data, $log_name = 'errors' ) {
		$logger  = new \WC_Logger();
		$context = array( 'source' => 'meliconnect-' . $log_name );

		if ( is_array( $data ) || is_object( $data ) ) {
			$data = wp_json_encode( $data, JSON_PRETTY_PRINT );
		}

		$logger->info( $data, $context );
	}

	public static function getProductsWithMeta( $meta_key ) {
		$args = array(
			'post_type'      => 'product',
			'post_status'    => 'publish',
			'meta_key'       => $meta_key,  // Meta key to filter
			'meta_compare'   => 'EXISTS', // Ensures that the meta key exists
			'fields'         => 'ids',     // Retrieve only product IDs
			'posts_per_page' => -1,
		);

		$query = new \WP_Query( $args );
		return $query->posts; // Returns an array of product IDs
	}

	public static function getPostsWithMetaArray( $meta_key ) {
		$args = array(
			'post_type'      => 'any',
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'meta_query'     => array(
				array(
					'key'     => $meta_key,
					'compare' => 'EXISTS',
				),
			),
		);

		$posts = get_posts( $args );

		$formatted_results = array();

		if ( $posts ) {
			foreach ( $posts as $post_id ) {
				$value                       = get_post_meta( $post_id, $meta_key, true );
				$formatted_results[ $value ] = $post_id;
			}
		}

		return $formatted_results;
	}

	public static function getPostByMeta( $meta_key, $meta_value ) {
		$args = array(
			'post_type'      => 'any',
			'post_status'    => 'any',
			'posts_per_page' => 1,
			'meta_query'     => array(
				array(
					'key'   => $meta_key,
					'value' => $meta_value,
				),
			),
		);

		$posts = get_posts( $args );

		return ! empty( $posts ) ? $posts[0] : null;
	}


	public static function unlinkProduct( $woo_product_id ) {

        self::maybeDeleteUnusedTemplate( $woo_product_id );

        self::clearProductMeta( $woo_product_id );

        self::clearVariationMeta( $woo_product_id );

        clean_post_cache( $woo_product_id );

        return true;
    }

    private static function maybeDeleteUnusedTemplate( $woo_product_id ) {

        $template_id = get_post_meta(
            $woo_product_id,
            'meliconnect_asoc_template_id',
            true
        );

        if ( empty( $template_id ) ) {
            return;
        }

        if ( ! self::isTemplateUsedByOtherProducts( $template_id, $woo_product_id ) ) {

            Template::deleteTemplate( $template_id, $woo_product_id );
        }
    }

    private static function isTemplateUsedByOtherProducts( $template_id,$excluded_product_id ) {

        global $wpdb;

        $count = $wpdb->get_var(
            $wpdb->prepare(
                "
                SELECT COUNT(post_id)
                FROM {$wpdb->postmeta}
                WHERE meta_key = %s
                AND meta_value = %s
                AND post_id != %d
                ",
                'meliconnect_asoc_template_id',
                $template_id,
                $excluded_product_id
            )
        );

        return intval( $count ) > 0;
    }

    public static function clearProductMeta( $product_id ) {

        foreach ( self::getUnlinkMetaKeys() as $meta_key ) {

            delete_post_meta( $product_id, $meta_key );
        }
    }

    public static function clearVariationMeta( $woo_product_id ) {

        $product = wc_get_product( $woo_product_id );

        if ( ! $product || ! $product->is_type( 'variable' ) ) {
            return;
        }

        foreach ( $product->get_children() as $variation_id ) {

            self::clearProductMeta( $variation_id );
        }
    }

    private static function getUnlinkMetaKeys() {

        return array(

            // Association
            'meliconnect_meli_listing_id',
            'meliconnect_meli_permalink',
            'meliconnect_meli_seller_id',
            'meliconnect_meli_status',
            'meliconnect_meli_sub_status',
            'meliconnect_meli_catalog_product_id',
            'meliconnect_meli_sold_quantity',
            'meliconnect_meli_asoc_variation_id',
            'meliconnect_meli_family_id',
            'meliconnect_meli_family_name',
            'meliconnect_meli_family_is_parent',
            'meliconnect_meli_family_parent_id',
            'meliconnect_meli_user_product_id',
            'meliconnect_meli_variation_user_product_id',
            'meliconnect_meli_deduped_listing_ids',
            'meliconnect_meli_dedupe_info',

            'meliconnect_meli_image_id',
            'meliconnect_meli_image_url',
            'meliconnect_meli_image_hash',
            'meliconnect_meli_image_seller_id',

            // Template
            'meliconnect_asoc_template_id',
        );
    }

	public static function change_woo_product_status( $product_id, $status = 'draft' ) {

		if ( empty( $product_id ) || ! is_numeric( $product_id ) ) {
			return false;
		}

		$post_data = array(
			'ID'          => $product_id,
			'post_status' => $status,
		);

		$result = wp_update_post( $post_data, true );

		if ( is_wp_error( $result ) ) {
			self::logData( 'Error al cambiar el estado del producto ' . $product_id . ' a borrador: ' . $result->get_error_message() );
			return false;
		}

		return true;
	}


	public static function get_product_by_name( $name ) {
		$args = array(
			'post_type'      => 'product',
			'title'          => trim( $name ),
			'posts_per_page' => 1,
			'post_status'    => 'publish',
		);

		$products = get_posts( $args );

		return ! empty( $products ) ? $products[0] : null;
	}

	public static function get_product_by_sku( $sku ) {
		if ( empty( $sku ) ) {
			return null;
		}

		// WooCommerce ya maneja la query y cache interno
		$product_id = wc_get_product_id_by_sku( $sku );

		return $product_id ? wc_get_product( $product_id ) : null;
	}

	/**
	 * @param int[] $product_ids opcional: solo esos productos.
	 */
	public static function get_woo_active_products($limit = 500, $offset = 0, $product_ids = array()) {

        global $wpdb;

        $product_ids = array_values(array_filter(array_map('absint', (array) $product_ids)));
        $ids_sql     = empty($product_ids) ? '' : 'AND p.ID IN (' . implode(',', $product_ids) . ')';

        $sql = "
            SELECT 
                p.ID AS product_id,
                p.post_title AS product_name,
                pm_sku.meta_value AS sku,
                pm_gtin.meta_value AS gtin,
                pm_asoc_template.meta_value AS vinculated_template_id,
                pm_asoc_listing.meta_value AS vinculated_listing_id,
                pm_listing_permalink.meta_value AS meli_permalink,
                pm_listing_seller_id.meta_value AS meli_seller_id,
                p.post_status AS status,

                CASE 
                    WHEN EXISTS (
                        SELECT 1 FROM {$wpdb->posts} v
                        WHERE v.post_parent = p.ID
                        AND v.post_type = 'product_variation'
                    )
                    THEN 'variable'
                    ELSE 'simple'
                END AS product_type

            FROM {$wpdb->posts} p

            LEFT JOIN {$wpdb->postmeta} pm_sku 
                ON p.ID = pm_sku.post_id AND pm_sku.meta_key = '_sku'

            LEFT JOIN {$wpdb->postmeta} pm_gtin 
                ON p.ID = pm_gtin.post_id AND pm_gtin.meta_key = '_global_unique_id'

            LEFT JOIN {$wpdb->postmeta} pm_asoc_template 
                ON p.ID = pm_asoc_template.post_id AND pm_asoc_template.meta_key = 'meliconnect_asoc_template_id'

            LEFT JOIN {$wpdb->postmeta} pm_asoc_listing 
                ON p.ID = pm_asoc_listing.post_id AND pm_asoc_listing.meta_key = 'meliconnect_meli_listing_id'

            LEFT JOIN {$wpdb->postmeta} pm_listing_permalink 
                ON p.ID = pm_listing_permalink.post_id AND pm_listing_permalink.meta_key = 'meliconnect_meli_permalink'

            LEFT JOIN {$wpdb->postmeta} pm_listing_seller_id 
                ON p.ID = pm_listing_seller_id.post_id AND pm_listing_seller_id.meta_key = 'meliconnect_meli_seller_id'

            WHERE p.post_type = 'product'
            AND p.post_status = 'publish'
            {$ids_sql}

            LIMIT %d OFFSET %d
            ";

        return $wpdb->get_results(
            $wpdb->prepare($sql, $limit, $offset),
            ARRAY_A
        );
    }



	public static function normalizeString( $string ) {
		// Convertir a minúsculas
		$string = strtolower( $string );

		// Reemplazar caracteres acentuados
		$string = str_replace(
			array( 'á', 'é', 'í', 'ó', 'ú', 'ñ' ),
			array( 'a', 'e', 'i', 'o', 'u', 'n' ),
			$string
		);

		// Reemplazar espacios y guiones por una cadena vacía
		$string = str_replace([' ', '-', '_'], '', $string);
        
		return $string;
	}


	public static function get_woo_active_products_count() {
		$count_posts = wp_count_posts( 'product' );
		return isset( $count_posts->publish ) ? (int) $count_posts->publish : 0;
	}

	public static function change_meli_listing_status( $product_id, $status ) {
		// Obtener IDs asociados
		$asoc_listing = get_post_meta( $product_id, 'meliconnect_meli_listing_id', true );
		$seller_id    = get_post_meta( $product_id, 'meliconnect_meli_seller_id', true );

		// Validar si los datos requeridos están presentes
		if ( ! $asoc_listing || ! $seller_id ) {
			self::logData( "Error changing product {$product_id} status: 'asoc_listing' or 'seller_id' not found." );
			return false;
		}

		// Obtener datos del vendedor
		$seller_data = UserConnection::getUser( $seller_id );
		if ( ! $seller_data ) {
			self::logData( "Error changing product {$product_id} status: Seller data not found for seller_id {$seller_id}." );
			return false;
		}

		// Crear instancia de MeliconMeli
		$meli = new MeliconMeli( $seller_data->app_id, $seller_data->secret_key, $seller_data->access_token );

		// Actualizar el estado del producto en MercadoLibre
		$response = $meli->put_v2( "/items/{$asoc_listing}", array( 'status' => $status ), array( 'access_token' => $seller_data->access_token ) );

        //self::logData( "Response: " . json_encode( $response ) );

		// Verificar el código de respuesta HTTP
		if ( $response['httpCode'] !== 200 ) {
			self::logData(
                "Error changing status of Listing {$asoc_listing} for product {$product_id}: " .
                wp_json_encode($response['body'])
            );
			return false;
		}

		// Verificar si el estado se actualizó correctamente
		if ( isset( $response['body']->status ) && $response['body']->status === $status ) {
            self::logData( "Listing {$asoc_listing} status was successfully updated for product {$product_id}." );
			return $response['body'];
		}

		self::logData( "Unexpected error: Listing {$asoc_listing} status was not correctly updated for product {$product_id}." );
		return false;
	}

	public static function load_partial( $template_path, $data = array(), $once = true, $print = true ) {
		$full_path = MELICONNECT_PLUGIN_ROOT . $template_path;

		if ( ! file_exists( $full_path ) ) {
			/* translators: %s is the template path that could not be found. */
			printf( esc_html__( 'View: %s not found.', 'meliconnect' ), esc_html( $template_path ) );
			return;
		}

		extract( $data ); // Extract variables for use in the template

		ob_start();
		if ( $once ) {
			include_once $full_path;
		} else {
			include $full_path;
		}
		$output = ob_get_clean();

		if ( $print ) {
            // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo $output;
		} else {
			return $output;
		}
	}

	public static function handleDismissNotifications() {
		global $wpdb;

		if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'meliconnect_notifications_nonce' ) ) {
			wp_send_json_error( esc_html__( 'Invalid nonce', 'meliconnect' ) );
			return;
		}
		$table_name = $wpdb->prefix . 'meliconnect_notifications';

		$notification_id = isset( $_POST['notificationId'] )
		? sanitize_text_field( wp_unslash( $_POST['notificationId'] ) )
		: '';

		if ( empty( $notification_id ) ) {
			wp_send_json_error( array( 'message' => 'Notification ID missing' ) );
		}

		// hide all
		if ( $notification_id === 'all' ) {

			$updated = $wpdb->update(
				$table_name,
				array(
					'status'     => 'hide',
					'updated_at' => current_time( 'mysql' ),
				),
				array( 'status' => 'show' )  // Solo las visibles
			);

			wp_send_json_success(
				array(
					'notification_id' => 'all',
					'updated'         => $updated,
				)
			);
		}

		// hide single
		$updated = $wpdb->update(
			$table_name,
			array(
				'status'     => 'hide',
				'updated_at' => current_time( 'mysql' ),
			),
			array( 'unique_id' => $notification_id )
		);

		wp_send_json_success(
			array(
				'notification_id' => $notification_id,
				'updated'         => $updated,
			)
		);
	}

	




	



    public static function meliconnect_find_product_by_listing_id(
        string $listingId,
        $logChannel = 'sync_product_callback'
    ): ?int {

        global $wpdb;

        // =========================================================
        // 1. Buscar producto padre
        // =========================================================

        $postId = $wpdb->get_var(
            $wpdb->prepare(
                "
                SELECT post_id
                FROM {$wpdb->postmeta}
                WHERE meta_key = 'meliconnect_meli_listing_id'
                AND meta_value = %s
                LIMIT 1
                ",
                $listingId
            )
        );

        if ($postId) {
            return (int) $postId;
        }

        // =========================================================
        // 2. Buscar variación
        // =========================================================

        Helper::logData(
            'Listing no encontrado como producto. Buscando como variación: ' . $listingId,
            $logChannel
        );

        $variationId = $wpdb->get_var(
            $wpdb->prepare(
                "
                SELECT p.ID
                FROM {$wpdb->posts} p
                INNER JOIN {$wpdb->postmeta} pm
                    ON p.ID = pm.post_id
                WHERE pm.meta_key = 'meliconnect_meli_asoc_variation_id'
                AND pm.meta_value = %s
                AND p.post_type = 'product_variation'
                LIMIT 1
                ",
                $listingId
            )
        );

        if ($variationId) {

            $parentId = $wpdb->get_var(
                $wpdb->prepare(
                    "
                    SELECT post_parent
                    FROM {$wpdb->posts}
                    WHERE ID = %d
                    LIMIT 1
                    ",
                    $variationId
                )
            );

            if ($parentId) {

                Helper::logData(
                    'Variación encontrada. Parent product ID: ' . $parentId,
                    $logChannel
                );

                return (int) $parentId;
            }

            Helper::logData(
                'Variación encontrada pero sin parent válido. Variation ID: ' . $variationId,
                $logChannel
            );
        }

        // =========================================================
        // 3. Buscar como listing deduplicado
        // =========================================================

        Helper::logData(
            'Listing no encontrado como variación. Buscando como deduped listing: ' . $listingId,
            $logChannel
        );

        $dedupedRows = $wpdb->get_results(
            $wpdb->prepare(
                "
                SELECT post_id, meta_value
                FROM {$wpdb->postmeta}
                WHERE meta_key = 'meliconnect_meli_deduped_listing_ids'
                ",
            )
        );

        foreach ($dedupedRows as $row) {

            $dedupedIds = maybe_unserialize($row->meta_value);

            if (!is_array($dedupedIds)) {
                $dedupedIds = json_decode($row->meta_value, true);
            }

            if (!is_array($dedupedIds)) {
                continue;
            }

            if (in_array($listingId, $dedupedIds, true)) {

                Helper::logData(
                    'Deduped listing encontrado. Parent product ID: ' . $row->post_id .
                    ' listing=' . $listingId,
                    $logChannel
                );

                return (int) $row->post_id;
            }
        }

        // =========================================================
        // No encontrado
        // =========================================================

        Helper::logData(
            'Listing no encontrado: ' . $listingId,
            $logChannel
        );

        return null;
    }

    public static function meliconnect_convert_weight_to_store_unit( $grams ) {
        $unit = get_option( 'woocommerce_weight_unit', 'kg' );

        return match ( $unit ) {
            'kg' => $grams / 1000,
            'g'  => $grams,
            'lbs'=> $grams * 0.00220462,
            'oz' => $grams * 0.035274,
            default => $grams,
        };
    }

    public static function meliconnect_convert_dimension_to_store_unit( $cm ) {
        $unit = get_option( 'woocommerce_dimension_unit', 'cm' );

        return match ( $unit ) {
            'cm' => $cm,
            'm'  => $cm / 100,
            'mm' => $cm * 10,
            'in' => $cm * 0.393701,
            default => $cm,
        };
    }
}
