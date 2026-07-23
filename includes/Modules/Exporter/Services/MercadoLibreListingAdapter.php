<?php

namespace Meliconnect\Meliconnect\Modules\Exporter\Services;

if (! defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

use Meliconnect\Meliconnect\Core\Helpers\Helper;
use Meliconnect\Meliconnect\Core\Helpers\MeliconMeli;
use Meliconnect\Meliconnect\Core\Models\Template;
use Meliconnect\Meliconnect\Core\Models\UserConnection;
use Meliconnect\Meliconnect\Core\Services\CategoryService;
use Meliconnect\Meliconnect\Core\Services\SizeChartService;

use Meliconnect\Meliconnect\Core\Services\AttributeMatcherService;

/**
 * Handles communication with the external server to processs and get raw listing data
 * to send to Mercado Libre API.
 */
class MercadoLibreListingAdapter
{

    protected $apiEndpoint;
    protected $settings;


    public function __construct()
    {

        $this->apiEndpoint = 'https://meliconnect.com/api/v1/process-listing-data-to-export';
        $this->settings = Helper::getMeliconnectOptions('export');
    }

    public function getTransformedListingData($meli_user_data, $woo_product_id, $template_id, $meliListingId = null, $sync_options = null)
    {

        $template_owner_id = $this->getTemplateOwnerProductId($woo_product_id);

        update_post_meta(
            $template_owner_id,
            'meliconnect_meli_seller_id',
            $meli_user_data->user_id
        );

        if (empty($template_id)) {

            $saved_template_id = get_post_meta(
                $template_owner_id, // <-- padre
                'meliconnect_asoc_template_id',
                true
            );

            if (!empty($saved_template_id)) {
                $template_id = $saved_template_id;
            }
        }

        $template_id = $this->resolveOrUpdateTemplate(
            $woo_product_id,
            $meli_user_data,
            $template_id
        );

        Helper::logData('Template resolved. Template ID: ' . $template_id, 'custom-export');

        //$this->ensureRequiredAttributes($template_id, $meli_user_data);

        $rawData = array(
            'extra_data'      => array(
                'meli_user_id'   => $meli_user_data->user_id,
                'woo_product_id' => $woo_product_id,
                'template_id'    => $template_id,
                'meliListingId'  => $meliListingId,
                'domain'         => Helper::getDomainName(),
                'version'        => MELICONNECT_VERSION,
            ),
            'meli_user'       => $meli_user_data,
            'export_settings' => $this->settings,
            'meli_listing'    => MeliconMeli::getMercadoLibreListingData($meliListingId, $meli_user_data->access_token),
            'woo_product'     => $this->getWooProductData($woo_product_id, $meli_user_data),
            'template'        => $this->getMeliconTemplateData($template_id),
            'sync_options'    => $sync_options,
        );

        $size_chart = SizeChartService::getProductSizeChartData(
            $woo_product_id
        );

        if ($size_chart) {
            $rawData['size_chart'] = $size_chart;
        }

        //Helper::logData('Raw data sent to hub: ' . wp_json_encode($rawData), 'custom-export');
        update_post_meta($woo_product_id, 'meliconnect_last_export_json_sent', $rawData);


        // Enviar datos sin procesar al servidor y recibir datos transformados
        $server_response = $this->sendDataToServer($rawData);

        update_post_meta($woo_product_id, 'meliconnect_last_export_json_received', $server_response);

        $decoded_response = json_decode($server_response, true);

        $item_body = $decoded_response['data'][0]['item']['body'] ?? [];

        $data_sent_to_meli =  $decoded_response['data'][0]['data-sent-to-meli'] ?? [];

        $result = update_post_meta(
            $woo_product_id,
            'meliconnect_last_export_data_sent_to_meli',
            $data_sent_to_meli
        );

        Helper::logData([
            'result' => $result,
            'last_error' => $GLOBALS['wpdb']->last_error,
        ], 'custom-export');

        update_post_meta($woo_product_id, 'meliconnect_last_export_data_sent_to_meli', $data_sent_to_meli);

        $log_context = [
            'status'            => $decoded_response['status'] ?? null,
            'success'           => $decoded_response['data'][0]['item']['success'] ?? false,
            'meli_item_id'      => $item_body['id'] ?? null,
            'catalog_product'   => $item_body['catalog_product_id'] ?? null,
            'listing_type'      => $item_body['listing_type_id'] ?? null,
            'item_status'       => $item_body['status'] ?? null,
            'permalink'         => $item_body['permalink'] ?? null,
            'warnings_count'    => count($item_body['warnings'] ?? []),
        ];

        Helper::logData(
            'Server response summary: ' . wp_json_encode($log_context),
            'custom-export'
        );


        //Helper::logData( 'Server response:' . $server_response, 'custom-export' );

        return $decoded_response;
    }
    protected function resolveDefaultAttributeValue($attr)
    {
        //Helper::logData('Using default value for attribute: ' . var_export($attr, true), 'custom-export');
        $attrId = $attr['id'] ?? '';

        if ($attrId === 'BRAND') {
            return ['id' => null, 'name' => 'Genérica'];
        }

        if ($attrId === 'MODEL') {
            return ['id' => null, 'name' => 'Modelo genérico'];
        }

        /**
         * GTIN fallback
         */
        $gtinAttributes = ['GTIN', 'EAN', 'UPC', 'ISBN'];

        if (in_array($attrId, $gtinAttributes, true)) {
            return [
                'id'   => '-1'
            ];
        }

        if (!empty($attr['values'])) {
            return [
                'id'   => $attr['values'][0]['id'] ?? null,
                'name' => $attr['values'][0]['name'] ?? null,
            ];
        }

        return [
            'id'   => null,
            'name' => null,
        ];
    }


    protected function resolveOrUpdateTemplate($woo_product_id, $meli_user_data, $template_id)
    {
        $template_owner_id = $this->getTemplateOwnerProductId($woo_product_id);

        //Helper::logData('Template owner ID: ' . $template_owner_id, 'custom-export');
        //Helper::logData('Template ID: ' . $template_id, 'custom-export');

        if (!empty($template_id)) {

            $existing = Template::getTemplateData($template_id);

            //Helper::logData('Existing template data: ' . wp_json_encode($existing), 'custom-export');

            if (
                !empty($existing)
                && (int) $existing['used_asoc_id'] === (int) $template_owner_id
            ) {

                Helper::logData('Updating existing template', 'custom-export');

                $this->updateTemplateData(
                    $template_id,
                    $template_owner_id,
                    $meli_user_data
                );

                return $template_id;
            }
        }

        Helper::logData('Creating new template', 'custom-export');

        return $this->createTemplate(
            $template_owner_id,
            $meli_user_data
        );
    }

    protected function getTemplateOwnerProductId($woo_product_id)
    {
        $product = wc_get_product($woo_product_id);

        if ($product && $product->is_type('variation')) {
            return $product->get_parent_id();
        }

        return $woo_product_id;
    }

    protected function createTemplate($woo_product_id, $meli_user_data)
    {
        $product = wc_get_product($woo_product_id);

        if (!$product) {
            return null;
        }

        $template_owner_id = $this->getTemplateOwnerProductId($woo_product_id);

        //Helper::logData('Meli user data: ' . var_export($meli_user_data, true), 'custom-export');

        $category = $this->resolveCategory(
            $woo_product_id,
            $meli_user_data
        );

        $categoryInfo = CategoryService::getCategoryInfo(
            $category['category_id'],
            $meli_user_data->user_id
        );

        if ($categoryInfo) {

            $category['domain_id'] = $categoryInfo['domain_id'] ?? '';
            $category['category_name'] = $categoryInfo['name'];
            $category['category_path'] = $categoryInfo['path'];
        }

        $category_id = $category['category_id'];

        //Helper::logData('Meli category: ' . var_export($category, true), 'custom-export');

        $data = [
            'used_by'        => 'product',
            'used_asoc_id'   => $template_owner_id, // <-- padre
            'seller_meli_id' => $meli_user_data->user_id,
            'name'           => $product->get_name(),
            'category_id'    => $category_id,
            'category_name'  => $category['category_name'] ?? null,
            'category_path' => $category['category_path'] ?? '',
            'status'         => 1,
        ];

        $template_id = Template::createUpdateTemplate($data);

        if (!$template_id) {
            return null;
        }

        update_post_meta(
            $template_owner_id, // <-- padre
            'meliconnect_asoc_template_id',
            $template_id
        );

        $this->syncTemplateData(
            $template_id,
            $woo_product_id,
            $meli_user_data,
            $category,
            true
        );

        return $template_id;
    }

    protected function getDefaultCategoryBySite($site_id)
    {
        $site_id = strtoupper($site_id ?: 'MLA');

        // Brasil tiene una categoría distinta
        if ($site_id === 'MLB') {
            return [
                'category_id'   => $site_id . '3530',
                'category_name' => 'Outros',
            ];
        }

        if ($site_id === 'MPE') {
            return [
                'category_id'   => 'MPE112702',
                'category_name' => 'Otros',
            ];
        }

        return [
            'category_id'   => $site_id . '3530',
            'category_name' => 'Otros',
        ];
    }

    protected function resolveCategory($woo_product_id, $meli_user_data)
    {
        $category = $this->detectBestCategory(
            $woo_product_id,
            $meli_user_data
        );

        if (empty($category['category_id'])) {

            $site_id = $meli_user_data->site_id ?? 'MLA';

            Helper::logData(
                'No category detected. Using default category for site: ' . $site_id,
                'custom-export'
            );

            return $this->getDefaultCategoryBySite($site_id);
        }

        return $category;
    }

    protected function updateTemplateData(
        $template_id,
        $woo_product_id,
        $meli_user_data
    ) {

        $product = wc_get_product($woo_product_id);

        if (!$product) {
            return;
        }

        $template = Template::getTemplateData($template_id);

        if (!empty($template['category_id'])) {

            $categoryInfo = CategoryService::getCategoryInfo(
                $template['category_id'],
                $meli_user_data->user_id
            );

            if ($categoryInfo) {

                $category = [
                    'domain_id'     => $categoryInfo['domain_id'] ?? '',
                    'domain_name'   => '',
                    'category_id'   => $categoryInfo['id'],
                    'category_name' => $categoryInfo['name'],
                    'category_path' => $categoryInfo['path'],
                    'attributes'    => [],
                ];
            } else {

                $category = [
                    'domain_id'     => '',
                    'domain_name'   => '',
                    'category_id'   => $template['category_id'],
                    'category_name' => $template['category_name'],
                    'category_path' => $template['category_path'] ?? '',
                    'attributes'    => [],
                ];
            }
        } else {

            $category = $this->resolveCategory(
                $woo_product_id,
                $meli_user_data
            );
        }

        $category_id = $category['category_id'];

        Template::createUpdateTemplate([
            'id'             => $template_id,
            'used_by'        => 'product',
            'used_asoc_id'   => $woo_product_id,
            'seller_meli_id' => $meli_user_data->user_id,
            'name'           => $product->get_name(),
            'category_id'    => $category_id,
            'category_name'  => $category['category_name'] ?? null,
            'category_path'  => $category['category_path'] ?? '',
            'status'         => 1,
        ]);

        $this->syncTemplateData(
            $template_id,
            $woo_product_id,
            $meli_user_data,
            $category,
            false
        );
    }

    protected function getCategoryDetectionName($woo_product_id)
    {
        $product = wc_get_product($woo_product_id);

        if (!$product) {
            return '';
        }

        if ($product->is_type('variation')) {

            $parent = wc_get_product($product->get_parent_id());

            if ($parent && $parent->get_name()) {
                return trim($parent->get_name());
            }
        }

        return trim($product->get_name());
    }

    protected function detectBestCategory($woo_product_id, $meli_user_data)
    {
        $product = wc_get_product($woo_product_id);

        if (!$product) {
            return [];
        }

        $names_to_try = [
            $this->getCategoryDetectionName($woo_product_id), // padre o propio
            $product->get_name(), // fallback
        ];

        $names_to_try = array_unique(array_filter($names_to_try));

        foreach ($names_to_try as $name) {

            Helper::logData(
                'Trying category detection with: ' . $name,
                'custom-export'
            );

            $category = $this->detectMeliCategory(
                $name,
                $meli_user_data
            );


            if (!empty($category['category_id'])) {

                Helper::logData(
                    'Category found: ' . wp_json_encode($category),
                    'custom-export'
                );

                update_post_meta(
                    $woo_product_id,
                    'meliconnect_meli_category_id',
                    $category['category_id']
                );

                return $category;
            }
        }

        return [];
    }

    protected function syncTemplateData(
        $template_id,
        $woo_product_id,
        $meli_user_data,
        $category,
        $initialize = false
    ) {

        $template_metas = $this->buildTemplateMetas(
            $meli_user_data,
            $category
        );

        $this->saveListingMetas(
            $template_id,
            $template_metas
        );

        if ($initialize) {
            Template::createCustomTemplateMetas(
                $template_id,
                []
            );
        }

        $category_id = $category['category_id'];

        $category_attrs = CategoryService::getCategoryAttributes(
            $category_id,
            $meli_user_data->user_id
        );


        if (!empty($category_attrs)) {

            $relevant_attrs = [];
            $allows_variations = false;


            foreach ($category_attrs as $attr) {

                if (is_object($attr)) {
                    $attr = json_decode(
                        json_encode($attr),
                        true
                    );
                }

                $tags = $attr['tags'] ?? [];
                $attrId = $attr['id'] ?? '';


                if (
                    !$allows_variations &&
                    !empty($tags['allow_variations'])
                ) {
                    $allows_variations = true;
                }


                /**
                 * Ignorar hidden/read_only
                 * EXCEPTO EMPTY_GTIN_REASON
                 */
                $isEmptyGtinReason = (
                    $attrId === 'EMPTY_GTIN_REASON'
                );


                if (
                    !$isEmptyGtinReason &&
                    (
                        !empty($tags['hidden']) ||
                        !empty($tags['read_only'])
                    )
                ) {
                    continue;
                }


                if (
                    !empty($tags['required']) ||
                    !empty($tags['catalog_required']) ||
                    !empty($tags['conditional_required'])
                ) {
                    $relevant_attrs[] = $attr;
                }
            }



            Template::deleteTemplateAttributes(
                $template_id,
                'product',
                $woo_product_id
            );


            $this->createAttributesFromCategory(
                $template_id,
                $woo_product_id,
                $relevant_attrs
            );


            Template::createTemplateMeta(
                $template_id,
                'meliconnect_allows_variations',
                $allows_variations ? 1 : 0
            );
        }
    }



    protected function resolveEmptyGtinReason($attr)
    {
        if (
            empty($attr['values']) ||
            !is_array($attr['values'])
        ) {
            return null;
        }

        /**
         * Prioridades:
         * 1. producto sin código registrado
         * 2. otra razón
         * 3. primer valor disponible
         */

        $preferredReasons = [
            'El producto no tiene código registrado',
            'Otra razón',
        ];

        foreach ($preferredReasons as $preferredName) {

            foreach ($attr['values'] as $value) {

                if (
                    isset($value['name']) &&
                    mb_strtolower(trim($value['name'])) === mb_strtolower($preferredName)
                ) {
                    return [
                        'id'   => $value['id'] ?? null,
                        'name' => $value['name'] ?? null,
                    ];
                }
            }
        }

        /**
         * fallback al primero
         */
        $first = $attr['values'][0] ?? null;

        if ($first) {
            return [
                'id'   => $first['id'] ?? null,
                'name' => $first['name'] ?? null,
            ];
        }

        return null;
    }


    protected function createAttributesFromCategory($template_id, $woo_product_id, $required_attrs)
    {
        $useGenericAttributes =
            isset($this->settings['meliconnect_export_use_generic_attributes']) &&
            $this->settings['meliconnect_export_use_generic_attributes'] === 'true';

        /**
         * Detectar si falta GTIN
         */
        $hasEmptyGtin = false;

        foreach ($required_attrs as $attr) {

            if (!AttributeMatcherService::isGtinAttribute($attr['id'])) {
                continue;
            }

            $woo_value = AttributeMatcherService::resolveWooAttributeValue(
                $woo_product_id,
                $attr
            );

            if (empty($woo_value)) {
                $hasEmptyGtin = true;
                break;
            } else {
                /* Helper::logData('GTIN resuelto', 'custom-export');
                Helper::logData($woo_value, 'custom-export'); */
            }
        }

        foreach ($required_attrs as $attr) {

            $woo_value = AttributeMatcherService::resolveWooAttributeValue(
                $woo_product_id,
                $attr
            );

            $default = null;

            $isConditionalRequired =
                !empty($attr['tags']['conditional_required']);

            $isGtin = AttributeMatcherService::isGtinAttribute($attr['id']);

            if ($woo_value) {

                $default = $woo_value;
            } else {

                //Helper::logData('Infering required Attribute: ' . $attr['id'], 'custom-export');

                /**
                 * GTIN vacío
                 */
                if ($isGtin && $isConditionalRequired) {

                    $default = [
                        'id'   => '-1',
                        'name' => null,
                    ];
                }

                /**
                 * EMPTY_GTIN_REASON obligatorio
                 */
                elseif (
                    $attr['id'] === 'EMPTY_GTIN_REASON' &&
                    $hasEmptyGtin
                ) {

                    //Helper::logData('Has empty GTIN reason as required', 'custom-export');
                    //Helper::logData($attr, 'custom-export');

                    $default = $this->resolveEmptyGtinReason($attr);
                }

                /**
                 * Generic fallback
                 */
                elseif ($useGenericAttributes) {

                    $default = $this->resolveDefaultAttributeValue($attr);
                }

                if (empty($default)) {

                    /* Helper::logData([
                        'Attribute skipped',
                        'meli_attribute_id' => $attr['id'],
                    ], 'custom-export'); */

                    continue;
                } else {

                    //Helper::logData('Default value resolved for attribute:' . $attr['id'] .' .Default: ' . json_encode($default), 'custom-export');
                }
            }

            $data = [
                'template_id'             => $template_id,
                'used_by'                 => 'product',
                'used_asoc_id'            => $woo_product_id,
                'meli_attribute_id'       => $attr['id'],
                'meli_attribute_name'     => $attr['name'],
                'meli_value_type'         => $attr['value_type'],
                'woo_attribute_id'        => '',
                'product_parent_id'       => 0,
                'allow_variations_tag'    => !empty($attr['tags']['allow_variations']) ? 1 : 0,
                'variation_attribute_tag' => !empty($attr['tags']['variation_attribute']) ? 1 : 0,
                'required_tag'            => !empty($attr['tags']['required']) ? 1 : 0,
                'meli_value_id'           => $default['id'] ?? null,
                'meli_value_name'         => $default['name'] ?? null,
            ];

            Template::createUpdateTemplateAttributes(
                'product',
                $woo_product_id,
                $attr['id'],
                $data
            );
        }
    }





    protected function saveListingMetas($template_id, $metas)
    {
        foreach ($metas as $key => $value) {
            Template::createTemplateMeta($template_id, $key, $value);
        }
    }

    protected function buildTemplateMetas($meli_user_data, $category)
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


        return [
            'currency_id'     => $currency,
            'domain_id'       => $category['domain_id'] ?? null,
            'catalog_domain'  => $category['domain_id'] ?? null,
            'listing_type_id' => 'gold_special',
            'buying_mode'     => 'buy_it_now',
            'condition'       => 'new',
        ];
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

        //Helper::logData('ML response', 'custom-export');
        //Helper::logData($body, 'custom-export');

        if (!is_array($body) || empty($body[0]['category_id'])) {
            return null;
        }

        return $body[0] ?? null;
    }

    public function getMeliconTemplateData($template_id)
    {
        $template['data'] = Template::getTemplateData($template_id);

        if (empty($template['data'])) {
            return null;
        }
        $template['attributes'] = Template::getTemplateAttributes($template_id);
        return $template;
    }

    public function getWooProductData($woo_product_id, $meli_user_data)
    {
        $product = wc_get_product($woo_product_id);
        if (! $product) {
            return null;
        }

        //meliconnect_meli_seller_id

        $product_meta = $this->getWooProductMeta($woo_product_id);

        // Obtener la URL y los metadatos de la imagen principal
        $image_id   = $product->get_image_id();
        $image_data = $this->getImageData($image_id, $meli_user_data);

        // Obtener las URLs y los metadatos de la galería de imágenes
        $gallery_image_ids = $product->get_gallery_image_ids();
        $gallery_images    = array();
        foreach ($gallery_image_ids as $gallery_image_id) {
            $gallery_images[] = $this->getImageData($gallery_image_id, $meli_user_data);
        }

        $product_data = array(
            'data' => array(
                'id'                 => $product->get_id(),
                'name'               => $this->sanitizeTitle($product->get_name()),
                'price'              => $product->get_price(),
                'regular_price'      => $product->get_regular_price(),
                'sale_price'         => $product->get_sale_price(),
                'sku'                => $product->get_sku(),
                'description'        => $this->sanitizeText($product->get_description()),
                'short_description'  => $this->sanitizeText($product->get_short_description()),
                'status'             => $product->get_status(),
                'date_created'       => $product->get_date_created(),
                'date_modified'      => $product->get_date_modified(),
                'stock_quantity'     => $product->get_stock_quantity(),
                'stock_status'       => $product->get_stock_status(),
                'weight'             => $product->get_weight(),
                'dimensions'         => $product->get_dimensions(false),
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

        if ($product->is_type('variable')) {
            $variations    = array();
            $variation_ids = $product->get_children();

            foreach ($variation_ids as $variation_id) {
                $variation      = wc_get_product($variation_id);
                $variation_meta = $this->getWooProductMeta($variation_id);

                // Obtener la URL y los metadatos de la imagen de la variación
                $variation_image_id   = $variation->get_image_id();
                $variation_image_data = $this->getImageData($variation_image_id, $meli_user_data);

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
                        'dimensions'        => $variation->get_dimensions(false),
                        'shipping_class_id' => $variation->get_shipping_class_id(),
                        'image'             => $variation_image_data,
                        'status'            => $variation->get_status(),
                    ),
                    'variations_meta' => $variation_meta,
                );
            }

            $product_data['variations'] = $variations;
        }

        return $product_data;
    }


    private function sanitizeTitle(string $title, int $maxLength = 60): string
    {
        $title = $this->sanitizeText($title);

        if (mb_strlen($title) <= $maxLength) {
            return $title;
        }

        Helper::logData('Truncating title to ' . $maxLength . ' chars', 'custom-export');

        $words = preg_split('/\s+/', $title);

        $result = '';

        foreach ($words as $word) {

            $candidate = empty($result)
                ? $word
                : $result . ' ' . $word;

            if (mb_strlen($candidate) > $maxLength) {
                break;
            }

            $result = $candidate;
        }

        return trim($result);
    }

    private function sanitizeText($text)
    {
        if (empty($text)) return '';

        // Decode HTML entities
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        // Remove HTML
        $text = str_replace(['</p>', '</li>', '<br>', '<br/>'], "\n", $text);

        $text = wp_strip_all_tags($text);

        // Remove emojis (más completo)
        $text = preg_replace('/[\x{1F000}-\x{1FFFF}]/u', '', $text);

        // Replace problematic chars
        $replace = [
            '–' => '-',
            '—' => '-',
            '•' => '-',
            "\t" => ' ',
        ];
        $text = str_replace(array_keys($replace), array_values($replace), $text);

        // Normalize line breaks
        $text = str_replace(["\r\n", "\r"], "\n", $text);

        // Clean excessive line breaks
        $text = preg_replace("/\n{3,}/", "\n\n", $text);

        // Trim + limitar largo (ML safe)
        $text = trim($text);
        $text = mb_substr($text, 0, 5000);

        return $text;
    }

    private function getWooProductMeta($product_id)
    {
        $meta_data   = array();
        $meta_fields = get_post_meta($product_id);

        $metas_to_send = array(
            'meliconnect_meli_listing_id',//For single products
            'meliconnect_meli_asoc_variation_id',//Saves meli variation id for variations
            'meliconnect_meli_user_product_id',
            'meliconnect_meli_variation_user_product_id',//Saves meli variation user product id for variations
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

        foreach ($meta_fields as $key => $value) {
            if (! in_array($key, $metas_to_send)) {
                continue;
            }
            $meta_data[$key] = maybe_unserialize($value[0]);
        }

        return $meta_data;
    }

    private function getImageData($woo_image_id, $meli_user_data)
    {
        if (!$woo_image_id) {
            return null;
        }

        $image_url = wp_get_attachment_url($woo_image_id);


        // Datos previamente sincronizados
        $ml_image_id = get_post_meta(
            $woo_image_id,
            'meliconnect_meli_image_id',
            true
        );

        $ml_image_seller_id = get_post_meta(
            $woo_image_id,
            'meliconnect_meli_image_seller_id',
            true
        );


        // Si la imagen nunca fue subida, asignamos el vendedor actual
        if (empty($ml_image_seller_id)) {
            $ml_image_seller_id = $meli_user_data->user_id ?? null;
        }


        $ml_image_url = get_post_meta(
            $woo_image_id,
            'meliconnect_meli_image_url',
            true
        );


        $access_token = UserConnection::get_meli_access_token_by_seller(
            $ml_image_seller_id
        );


        /*
     * 1) Si existe imagen en Meli, validamos que siga existiendo
     */
        if (!empty($ml_image_id)) {

            $ml_image_data = MeliconMeli::getMeliImageData(
                $ml_image_id,
                $access_token
            );


            if (
                isset($ml_image_data['id']) &&
                !empty($ml_image_data['id'])
            ) {

                $ml_image_id = $ml_image_data['id'];


                // Recuperar URL si no estaba guardada
                if (empty($ml_image_url)) {
                    $ml_image_url = $ml_image_data['url'] ?? null;
                }
            }
        }


        /*
     * 2) Si no existe en Meli, subirla
     */
        if (empty($ml_image_id)) {

            Helper::logData('Uploading image to MercadoLibre', 'custom-export');

            $uploaded_image = MeliconMeli::uploadPictureToMeli(
                $woo_image_id,
                $access_token
            );

            Helper::logData('Image uploaded to MercadoLibre. Response: ' . wp_json_encode($uploaded_image), 'custom-export');


            if (!empty($uploaded_image['id'])) {

                $ml_image_id = $uploaded_image['id'];
                $ml_image_url = $uploaded_image['url'] ?? null;
                $ml_image_hash = $uploaded_image['hash'] ?? null;


                update_post_meta(
                    $woo_image_id,
                    'meliconnect_meli_image_id',
                    $ml_image_id
                );

                update_post_meta(
                    $woo_image_id,
                    'meliconnect_meli_image_hash',
                    $ml_image_hash
                );


                update_post_meta(
                    $woo_image_id,
                    'meliconnect_meli_image_url',
                    $ml_image_url
                );


                update_post_meta(
                    $woo_image_id,
                    'meliconnect_meli_image_seller_id',
                    $ml_image_seller_id
                );
            }
        }


        return [
            'woo_id' => $woo_image_id,

            'ml_image_id' => !empty($ml_image_id)
                ? $ml_image_id
                : null,

            'ml_image_url' => !empty($ml_image_url)
                ? $ml_image_url
                : null,

            'ml_image_seller_id' => !empty($ml_image_seller_id)
                ? $ml_image_seller_id
                : null,

            'url' => $image_url,
        ];
    }



    private function sendDataToServer(array $productData)
    {
        $response = wp_remote_post(
            $this->apiEndpoint,
            array(
                'method'  => 'POST',
                'body'    => wp_json_encode($productData),
                'headers' => array(
                    'Content-Type' => 'application/json',
                ),
            )
        );

        if (is_wp_error($response)) {
            // Manejo de error en la conexión
            return false;
        }

        $body = wp_remote_retrieve_body($response);

        if (isset($body['data']) && ! empty($body['data'])) {
            return $body['data'];
        }

        return $body;
    }
}
