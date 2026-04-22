<?php

namespace Meliconnect\Meliconnect\Modules\Exporter\Services;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

use Meliconnect\Meliconnect\Core\Helpers\Helper;
use Meliconnect\Meliconnect\Core\Helpers\MeliconMeli;
use Meliconnect\Meliconnect\Core\Models\Template;
use Meliconnect\Meliconnect\Core\Models\UserConnection;

/**
 * Handles communication with the external server to processs and get raw listing data
 * to send to Mercado Libre API.
 */
class MercadoLibreListingAdapter {

	protected $apiEndpoint;

	public function __construct() {

			$this->apiEndpoint = 'https://meliconnect.com/api/v1/process-listing-data-to-export';
	}

	public function getTransformedListingData( $meli_user_data, $woo_product_id, $template_id, $meliListingId = null, $sync_options = null ) {
        
        if (empty($template_id)) {
            $saved_template_id = get_post_meta($woo_product_id, 'meliconnect_template_id', true);

            if (!empty($saved_template_id)) {
                $template_id = $saved_template_id;
            }
        }

        $template_id = $this->resolveOrCreateTemplate($woo_product_id, $meli_user_data, $template_id);

        Helper::logData('Template resolved', 'custom-export');
        Helper::logData([
            'woo_product_id' => $woo_product_id,
            'template_id'    => $template_id,
        ], 'custom-export');

		$rawData = array(
			'extra_data'      => array(
				'meli_user_id'   => $meli_user_data->user_id,
				'woo_product_id' => $woo_product_id,
				'template_id'    => $template_id,
				'meliListingId'  => $meliListingId,
				'domain'         => Helper::getDomainName(),
			),
			'meli_user'       => $meli_user_data,
			'export_settings' => Helper::getMeliconnectOptions( 'export' ),
			'meli_listing'    => MeliconMeli::getMercadoLibreListingData( $meliListingId, $meli_user_data->access_token ),
			'woo_product'     => $this->getWooProductData( $woo_product_id ),
			'template'        => $this->getMeliconTemplateData( $template_id ),
			'sync_options'    => $sync_options,
		);

		// Helper::logData('Raw data sent to hub: ' . wp_json_encode($rawData), 'custom-export');
		update_post_meta( $woo_product_id, 'meliconnect_last_export_json_sent', $rawData );


		// Enviar datos sin procesar al servidor y recibir datos transformados
		$server_response = $this->sendDataToServer( $rawData );


		//Helper::logData( 'Server response:' . $server_response, 'custom-export' );

		return json_decode( $server_response, true );
	}

    protected function resolveOrCreateTemplate($woo_product_id, $meli_user_data, $template_id)
    {
        Helper::logData('Resolving template...', 'custom-export');
        Helper::logData([
            'woo_product_id' => $woo_product_id,
            'incoming_template_id' => $template_id,
        ], 'custom-export');

        // Si ya tiene template válido → usarlo
        if (!empty($template_id)) {
            $existing = Template::getTemplateData($template_id);
            
            if (!empty($existing)) {
                Helper::logData('Template found and reused', 'custom-export');
                Helper::logData(['template_id' => $template_id], 'custom-export');
                
                return $template_id;
            }
        }

        // 1. Obtener producto
        $product = wc_get_product($woo_product_id);
        if (!$product) {
            return null;
        }

        // 2. Detectar categoría ML automáticamente
        $category_id = $this->detectMeliCategory($product->get_name(),$meli_user_data);

        if (!$category_id) {

            Helper::logData('No category detected. Using fallback', 'custom-export');
            Helper::logData(['category_id' => 'MLA3530'], 'custom-export');
            
            $category_id = 'MLA3530';
        }

        Helper::logData('Category detected', 'custom-export');
        Helper::logData(['category_id' => $category_id], 'custom-export');

        // 3. Crear template automático
        $data = [
            'used_by'        => 'product',
            'used_asoc_id'   => $woo_product_id,
            'seller_meli_id' => $meli_user_data->user_id,
            'name'           => $product->get_name(),
            'category_id'    => $category_id,
            'status'         => 1,
        ];

        Helper::logData('Creating new template...', 'custom-export');
        Helper::logData(['data' => $data], 'custom-export');

        $new_template_id = Template::createUpdateTemplate($data);

        Helper::logData('Template created', 'custom-export');
        Helper::logData(['template_id' => $new_template_id], 'custom-export');

        update_post_meta($woo_product_id, 'meliconnect_asoc_template_id', $new_template_id);

        if (!$new_template_id) {
            return null;
        }

        // 4. Armar metas dinámicas
        $template_metas = $this->buildTemplateMetas($meli_user_data, $category_id);

        Helper::logData('Creating template metas...', 'custom-export');
        Helper::logData($template_metas, 'custom-export');

        // 5. Crear metas
        Template::createCustomTemplateMetas($new_template_id, $template_metas);

        return $new_template_id;
    }

    protected function buildTemplateMetas($meli_user_data, $category_id)
    {
        
        $meli_countries = [
            "MCR" => "CRC",
            "MLA" => "ARS",
            "MLM" => "MXN",
            "MLV" => "VES",
            "MPY" => "PYG",
            "MLC" => "CLP",
            "MLU" => "UYU",
            "MPA" => "PAB",
            "MRD" => "DOP",
            "MCU" => "CUP",
            "MPE" => "PEN",
            "MCO" => "COP",
            "MLB" => "BRL",
            "MHN" => "HNL",
            "MEC" => "USD",
            "MBO" => "BOB",
            "MSV" => "USD",
            "MNI" => "NIO",
            "MGT" => "GTQ",
        ];

        $siteId = $meli_user_data->site_id ?? 'MLA';

        $currency = $meli_countries[$siteId] ?? 'USD';

        // (opcional) obtener domain desde categoría si ya lo tenés cacheado
        $catalog_domain = $this->getDomainFromCategory($category_id);

        return [
            'currency_id'     => $currency,
            'domain_id'       => '',
            'catalog_domain'  => $catalog_domain, // o null si no aplica
            'listing_type_id' => 'gold_special',
            'buying_mode'     => 'buy_it_now',
            'condition'       => 'new',
        ];
    }

    protected function getDomainFromCategory($category_id)
    {
        Helper::logData('Getting domain from category ', 'custom-export');
        $meli_category_data =  MeliconMeli::simpleGet( 'https://api.mercadolibre.com/categories/' . $category_id );


        Helper::logData($meli_category_data, 'custom-export');
        return $meli_category_data['settings']['catalog_domain'] ?? null;
    }

    protected function detectMeliCategory($query, $meli_user_data)
    {
        $site_id = $meli_user_data->site_id ?? 'MLA';

        $url = 'https://api.mercadolibre.com/sites/' . $site_id . '/domain_discovery/search?q=' . urlencode($query);

        Helper::logData('Calling ML domain_discovery', 'custom-export');
        Helper::logData(['url' => $url], 'custom-export');

        $response = wp_remote_get($url);

        if (is_wp_error($response)) {
            Helper::logData('ML request error', 'custom-export');
            Helper::logData($response->get_error_message(), 'custom-export');
            return null;
        }

        $body = json_decode(wp_remote_retrieve_body($response), true);

        Helper::logData('ML response', 'custom-export');
        Helper::logData($body, 'custom-export');

        return $body[0]['category_id'] ?? null;
    }

	public function getMeliconTemplateData( $template_id ) {
		$template['data'] = Template::getTemplateData( $template_id );

		if ( empty( $template['data'] ) ) {
			return null;
		}
		$template['attributes'] = Template::getTemplateAttributes( $template_id );
		return $template;
	}

	public function getWooProductData( $woo_product_id ) {
		$product = wc_get_product( $woo_product_id );
		if ( ! $product ) {
			return null;
		}

		$product_meta = $this->getWooProductMeta( $woo_product_id );

		// Obtener la URL y los metadatos de la imagen principal
		$image_id   = $product->get_image_id();
		$image_data = $this->getImageData( $image_id );

		// Obtener las URLs y los metadatos de la galería de imágenes
		$gallery_image_ids = $product->get_gallery_image_ids();
		$gallery_images    = array();
		foreach ( $gallery_image_ids as $gallery_image_id ) {
			$gallery_images[] = $this->getImageData( $gallery_image_id );
		}

		$product_data = array(
			'data' => array(
				'id'                 => $product->get_id(),
				'name'               => $product->get_name(),
				'price'              => $product->get_price(),
				'regular_price'      => $product->get_regular_price(),
				'sale_price'         => $product->get_sale_price(),
				'sku'                => $product->get_sku(),
				'description'        => $product->get_description(),
				'short_description'  => $product->get_short_description(),
				'status'             => $product->get_status(),
				'date_created'       => $product->get_date_created(),
				'date_modified'      => $product->get_date_modified(),
				'stock_quantity'     => $product->get_stock_quantity(),
				'stock_status'       => $product->get_stock_status(),
				'weight'             => $product->get_weight(),
				'dimensions'         => $product->get_dimensions( false ),
				'shipping_class'     => $product->get_shipping_class(),
				'image'              => $image_data,
				'gallery_images'     => $gallery_images,
				'category_ids'       => $product->get_category_ids(),
				'tag_ids'            => $product->get_tag_ids(),
				'total_sales'        => $product->get_total_sales(),
				'manage_stock'       => $product->get_manage_stock(),
				'type'               => $product->get_type(),
				'catalog_visibility' => $product->get_catalog_visibility(),
			),
			'meta' => $product_meta,
		);

		if ( $product->is_type( 'variable' ) ) {
			$variations    = array();
			$variation_ids = $product->get_children();

			foreach ( $variation_ids as $variation_id ) {
				$variation      = wc_get_product( $variation_id );
				$variation_meta = $this->getWooProductMeta( $variation_id );

				// Obtener la URL y los metadatos de la imagen de la variación
				$variation_image_id   = $variation->get_image_id();
				$variation_image_data = $this->getImageData( $variation_image_id );

				$variations[] = array(
					'variations_data' => array(
						'id'                => $variation->get_id(),
						'price'             => $variation->get_price(),
						'regular_price'     => $variation->get_regular_price(),
						'sale_price'        => $variation->get_sale_price(),
						'sku'               => $variation->get_sku(),
						'stock_status'      => $variation->get_stock_status(),
						'attributes'        => $variation->get_attributes(),
						'weight'            => $variation->get_weight(),
						'dimensions'        => $variation->get_dimensions( false ),
						'shipping_class_id' => $variation->get_shipping_class_id(),
						'image'             => $variation_image_data,
					),
					'variations_meta' => $variation_meta,
				);
			}

			$product_data['variations'] = $variations;
		}

		return $product_data;
	}

	private function getWooProductMeta( $product_id ) {
		$meta_data   = array();
		$meta_fields = get_post_meta( $product_id );

		$metas_to_send = array(
			'meliconnect_meli_listing_id',
			'meliconnect_meli_seller_id',
			'meliconnect_meli_permalink',
			'meliconnect_meli_listing_type_id',
			'meliconnect_meli_category_id',
			'meliconnect_meli_status',
			'meliconnect_meli_sub_status',
			'meliconnect_meli_site_id',
			'meliconnect_meli_catalog_product_id',
			'meliconnect_meli_domain_id',
			'meliconnect_asoc_template_id',
			'meliconnect_last_export_time',
			'meliconnect_meli_channels',
			'meliconnect_meli_sold_quantity',
			'meliconnect_meli_shipping_mode',
			'meliconnect_meli_shipping_logistic_type',
			'meliconnect_meli_shipping_has_free_shipping',
			'total_sales',
			'_thumbnail_id',
			'_manage_stock',
			'_sold_individually',
			'_stock',
			'_stock_status',
			'_product_image_gallery',
			'_price',
			'_sale_price',
			'_regular_price',
			'_product_attributes',
		);

		foreach ( $meta_fields as $key => $value ) {
			if ( ! in_array( $key, $metas_to_send ) ) {
				continue;
			}
			$meta_data[ $key ] = maybe_unserialize( $value[0] );
		}

		return $meta_data;
	}

	private function getImageData( $woo_image_id ) {
		if ( ! $woo_image_id ) {
			return null;
		}

		$image_url = wp_get_attachment_url( $woo_image_id );

		// Obtiene el ID de MercadoLibre asociado desde los meta datos de la imagen en WooCommerce
		$ml_image_id        = get_post_meta( $woo_image_id, 'meliconnect_meli_image_id', true );
		$ml_image_seller_id = get_post_meta( $woo_image_id, 'meliconnect_meli_image_seller_id', true );
		$ml_image_url       = get_post_meta( $woo_image_id, 'meliconnect_meli_image_url', true );

        $access_token = UserConnection::get_meli_access_token_by_seller( $ml_image_seller_id );

		// Si existe un ID de MercadoLibre, verifica que la imagen exista en MercadoLibre
		if ( ! empty( $ml_image_id ) ) {
			$ml_image_data = MeliconMeli::getMeliImageData( $ml_image_id, $access_token );

			if ( isset( $ml_image_data['id'] ) && ! empty( $ml_image_data['id'] ) ) {
				$ml_image_id = $ml_image_data['id'];
			}
		}

		// Si no hay un ID de MercadoLibre o la imagen no existe en MercadoLibre, sube la imagen
		/*
		if (empty($ml_image_id)) {
			$acces_token = '';
			$ml_image_id = MeliconMeli::uploadPictureToMeli($woo_image_id, $acces_token);
		} */

		return array(
			'woo_id'             => $woo_image_id,
			'ml_image_id'        => ! empty( $ml_image_id ) ? $ml_image_id : null,
			'ml_image_url'       => ! empty( $ml_image_url ) ? $ml_image_url : null,
			'ml_image_seller_id' => ! empty( $ml_image_seller_id ) ? $ml_image_seller_id : null,
			'url'                => $image_url,
		);
	}



	private function sendDataToServer( array $productData ) {
		$response = wp_remote_post(
			$this->apiEndpoint,
			array(
				'method'  => 'POST',
				'body'    => wp_json_encode( $productData ),
				'headers' => array(
					'Content-Type' => 'application/json',
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			// Manejo de error en la conexión
			return false;
		}

		$body = wp_remote_retrieve_body( $response );

		if ( isset( $body['data'] ) && ! empty( $body['data'] ) ) {
			return $body['data'];
		}

		return $body;
	}
}
