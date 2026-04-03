<?php

namespace Meliconnect\Meliconnect\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

use Meliconnect\Meliconnect\Core\Helpers\Helper;
use Meliconnect\Meliconnect\Core\Models\UserConnection;
use Meliconnect\Meliconnect\Modules\Importer\Services\ProductDataFacade;
use Meliconnect\Meliconnect\Modules\Importer\Services\WooCommerceProductAdapter;
use Meliconnect\Meliconnect\Modules\Importer\Services\WooCommerceProductCreationService;

class ApiManager {


	public function __construct() {
		// Registrar la ruta de la API al inicializar el API REST
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Registrar las rutas de la API
	 */
	public function register_routes() {
		register_rest_route(
			'meliconnect/v1',
			'/update_domain',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'meliconnect_update_domains' ),
				'permission_callback' => '__return_true',
			)
		);

		register_rest_route(
			'meliconnect/v1',
			'/status',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'meliconnect_plugin_status' ),
				'permission_callback' => '__return_true',
			)
		);

        register_rest_route( 
            'meliconnect/v1', 
            '/sync/product', 
            array(
                'methods'               => 'POST',
                'callback'              => array( $this, 'meliconnect_sync_product_callback' ),
                //'permission_callback' => [ ApiAuth::class, 'authorize' ],
                'permission_callback' => '__return_true',
            )
		);
	}

    public static function meliconnect_sync_product_callback( $request )
    {
        $meli_listing_id = sanitize_text_field( $request->get_param( 'meli_listing_id' ) );
        $seller_id  = sanitize_text_field( $request->get_param( 'seller_id' ) );
        $topic      = sanitize_text_field( $request->get_param( 'topic' ) );
        

        Helper::logData(
            sprintf(
                'Sync product callback received: listing=%s seller=%s topic=%s',
                $meli_listing_id,
                $seller_id,
                $topic
            ),
            'sync_product_callback'
        );

        if ( empty( $meli_listing_id ) || empty( $seller_id ) ) {
            return new \WP_Error(
                'invalid_payload',
                'Missing parameters',
                [ 'status' => 400 ]
            );
        }

        $productTopics = [
            'items',
            'items_prices',
            'prices',
            'user-products-families',
        ];

        $isOrderTopic   = $topic === 'orders_v2';
        $isProductTopic = in_array( $topic, $productTopics, true );

        if ( ! $isOrderTopic && ! $isProductTopic ) {
            Helper::logData(
                'Sync skipped: unsupported topic ' . $topic,
                'sync_product_callback'
            );

            return rest_ensure_response([
                'success' => true,
                'skipped' => true,
                'reason'  => 'unsupported_topic',
            ]);
        }


        $syncOptions = Helper::getMeliconnectOptions( 'sync' );

        $autoSyncEnabled = ( $syncOptions['meliconnect_sync_enable_auto_sync'] ?? 'false' ) === 'true';

        if ( ! $autoSyncEnabled ) {
            Helper::logData(
                sprintf(
                    'Sync skipped by settings: topic=%s auto=%s',
                    $topic,
                    $autoSyncEnabled ? 'true' : 'false'
                ),
                'sync_product_callback'
            );

            return rest_ensure_response([
                'success' => true,
                'skipped' => true,
                'reason'  => 'auto_sync_disabled',
            ]);
        }

        if ( $isOrderTopic ) {
            $syncOrders = ( $syncOptions['meliconnect_sync_on_orders'] ?? 'false' ) === 'true';

            if ( ! $syncOrders ) {
                Helper::logData( 'Sync skipped by settings: topic=orders_v2', 'sync_product_callback' );
                
                return rest_ensure_response([
                    'success' => true,
                    'skipped' => true,
                    'reason'  => 'order_sync_disabled',
                ]);
            }
        }

        if ( $isProductTopic ) {
            $syncProducts = ( $syncOptions['meliconnect_sync_on_product_changes'] ?? 'false' ) === 'true';

            if ( ! $syncProducts ) {

                Helper::logData(
                    'Sync skipped by settings: topic=' . $topic,
                    'sync_product_callback'
                );
                
                return rest_ensure_response([
                    'success' => true,
                    'skipped' => true,
                    'reason'  => 'product_sync_disabled',
                ]);
            }
        }



        try {

            /* Returns the product id or null if not found */
            $woo_product_id = Helper::meliconnect_find_product_by_listing_id( $meli_listing_id );

            $autoCreateProducts = ( $syncOptions['meliconnect_sync_create_product'] ?? 'false' ) === 'true';


            if(! $woo_product_id ) {
                 if ( ! $autoCreateProducts ) {

                    Helper::logData(
                        'Product not found and auto creation disabled: ' . $meli_listing_id,
                        'sync_product_callback'
                    );

                    return rest_ensure_response([
                        'success' => true,
                        'skipped' => true,
                        'reason'  => 'product_not_found_auto_create_disabled',
                    ]);
                }

                Helper::logData(
                    'Product not found. Creating product for listing: ' . $meli_listing_id,
                    'sync_product_callback'
                );

            } else {
                Helper::logData(
                    'Product found: ' . $woo_product_id,
                    'sync_product_callback'
                );
            }
            

            $template_id = null;

            if ( $woo_product_id ) {
                $template_id = get_post_meta(
                    $woo_product_id,
                    'meliconnect_asoc_template_id',
                    true
                ) ?? null;

                if ( empty( $template_id ) ) {
                    Helper::logData(
                        'Template not found for product ' . $woo_product_id,
                        'sync_product_callback'
                    );
                }
            }

            
                
            $wooCommerceAdapter     = new WooCommerceProductAdapter();
            $productCreationService = new WooCommerceProductCreationService();
            $productDataFacade      = new ProductDataFacade( $wooCommerceAdapter, $productCreationService );


            // 2- Format items data to send, Send data to API server and Get response and process response creating or updating items in WooCommerce
            $isProductCreated = $productDataFacade->importAndCreateProduct(
                $meli_listing_id,
                $seller_id,
                $template_id,
                $woo_product_id
            );
            /* ---- */

            if( ! $isProductCreated ) {

                Helper::logData(
                    'Product NOT created for listing: ' . $meli_listing_id,
                    'sync_product_callback'
                );
            } else {
                Helper::logData(
                    'Product CREATED for listing: ' . $meli_listing_id,
                    'sync_product_callback'
                );
            }            

            return rest_ensure_response([
                'success' => true,
                'meli_listing_id' => $meli_listing_id,
                'woo_product_id' => $woo_product_id
            ]);

        } catch ( \Throwable $e ) {


            Helper::logData( 'Sync product failed: ' . $e->getMessage() . ' On listing: ' . $meli_listing_id, 'sync_product_callback' );

            return new \WP_Error(
                'sync_failed',
                'Could not sync product',
                [ 'status' => 500 ]
            );
        }
    }

	// Callback del endpoint
	public function meliconnect_plugin_status( $request ) {
		$plugin_slug = 'meliconnect/meliconnect.php';
		include_once ABSPATH . 'wp-admin/includes/plugin.php';

		return array(
			'plugin'             => 'meliconnect',
			'active'             => is_plugin_active( $plugin_slug ),
			'version'            => defined( 'MELICONNECT_VERSION' ) ? MELICONNECT_VERSION : 'unknown',
			'wp_version'         => get_bloginfo( 'version' ),
			'site_url'           => get_site_url(),
			'woocommerce_active' => class_exists( 'WooCommerce' ),
		);
	}

	/**
	 * Callback para procesar el dominio
	 */
	public function meliconnect_update_domains( $request ) {
		$users_in_domain = $request->get_param( 'users_in_domain' );

		if ( ! is_array( $users_in_domain ) ) {
			Helper::logData( 'Received bad parameters in request: ' . wp_json_encode( $request->get_params() ), 'users_in_domain' );

			return rest_ensure_response(
				array(
					'message' => 'Missing required parameters.',
					'success' => false,
				)
			);
		}

		Helper::logData( 'Received connected users: ' . wp_json_encode( $users_in_domain ) . '', 'users_in_domain' );

		UserConnection::update_users_connections( $users_in_domain );

		// Responder con el estado de la acción
		return rest_ensure_response(
			array(
				'message' => 'Users in domain updated successfully.',
				'success' => true,
			)
		);
	}
}
