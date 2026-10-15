<?php

namespace Meliconnect\Meliconnect\Modules\Exporter\Services;

if (! defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

use Meliconnect\Meliconnect\Core\Helpers\Helper;
use Meliconnect\Meliconnect\Core\Helpers\MeliconMeli;
use Meliconnect\Meliconnect\Core\Models\Template;
use Meliconnect\Meliconnect\Core\Models\UserConnection;
use Meliconnect\Meliconnect\Modules\Exporter\Models\ProductToExport;
use Meliconnect\Meliconnect\Modules\Exporter\Services\MercadoLibreListingAdapter;

/**
 * Orchestrates the process of obtaining transformed product data from
 * the MercadoLibreListingAdapter and creating or updating products in
 * WooCommerce.
 */

class ListingDataFacade
{

    protected $mercadoLibreListingAdapter;

    /** true mientras se exportan las variaciones de un vendedor "User Products" */
    protected $user_product_mode = false;

    public function __construct(
        MercadoLibreListingAdapter $mercadoLibreListingAdapter,
    ) {
        $this->mercadoLibreListingAdapter = $mercadoLibreListingAdapter;
    }

    public function getAndExportListing($meli_user_id, $woo_product_id, $template_id, $meliListingId = null, $sync_options = null, $retry_generated_gtin = false)
    {
        $meli_user_data = UserConnection::getUser($meli_user_id);

        if (! $meli_user_data) {
            Helper::logData('User not found: ' . $meli_user_id, 'custom-export');
            return false;
        }

        $product = wc_get_product($woo_product_id);

        // Vendedor "User Products": Mercado Libre no acepta title + variations, cada variación es un ítem.
        if ($product && $product->is_type('variable') && UserConnection::isUserProductSeller($meli_user_data)) {
            return $this->exportUserProductVariations($meli_user_id, $product, $template_id, $sync_options);
        }

        // Una variación sola (una publicación por variación): si ya se publicó, actualizar esa publicación.
        if (empty($meliListingId) && $product && $product->is_type('variation')) {
            $meliListingId = self::getVariationListingId($woo_product_id);
        }

        // Obtener datos transformados desde el servidor usando el adaptador
        $exportedResponse = $this->mercadoLibreListingAdapter->getTransformedListingData($meli_user_data, $woo_product_id, $template_id, $meliListingId, $sync_options);



        if ((! isset($exportedResponse['status']) || $exportedResponse['status'] !== 200 || ! isset($exportedResponse['data']) || empty($exportedResponse['data']))) {
            Helper::logData('Hub error exporting listing data: ' . wp_json_encode($exportedResponse), 'custom-export');

            // Mensaje amigable para el usuario
            $error_message = array(
                'hub_error' => 'There was an issue communicating with the Meliconnect server. Please try again. If the problem persists, contact support via private message and include the last exported JSON data.'
            );

            // Guardar estado en tabla
            ProductToExport::update_product_to_export_status(
                $woo_product_id,
                'failed',
                $error_message
            );

            // Guardar error en meta (para mostrar en UI)
            update_post_meta(
                $woo_product_id,
                'meliconnect_export_meli_errors',
                maybe_serialize($error_message)
            );

            update_post_meta(
                $woo_product_id,
                'meliconnect_export_meli_error_time',
                time()
            );

            return false;
        } else {
            //Helper::logData('Exported listing data: ' . wp_json_encode($exportedResponse), 'custom-export');
        }
        if (Helper::canGenerateInternalGtin()) {
            $retryResponse = $this->retryExportWithGeneratedGtin(
                $exportedResponse,
                $meli_user_id,
                $woo_product_id,
                $template_id,
                $meliListingId,
                $sync_options,
                $retry_generated_gtin
            );

            if ($retryResponse !== null) {
                return $retryResponse;
            }
        }

        $this->processExportedResponse($exportedResponse, $woo_product_id);

        return $exportedResponse;
    }

    /**
     * Exporta cada variación como un ítem de Mercado Libre (modelo User
     * Products). Devuelve la respuesta de todas juntas con la forma de una
     * sola exportación; los ítems con error van primero.
     */
    private function exportUserProductVariations($meli_user_id, \WC_Product $product, $template_id, $sync_options = null)
    {
        $variation_ids = $product->get_children();

        if (empty($variation_ids)) {
            return false;
        }

        Helper::logData('User Products seller: exporting ' . count($variation_ids) . ' variations of product ' . $product->get_id() . ' as separate items', 'custom-export');

        $responses = [];

        $this->user_product_mode = true;

        try {
            foreach ($variation_ids as $variation_id) {
                $responses[$variation_id] = $this->getAndExportListing(
                    $meli_user_id,
                    $variation_id,
                    $template_id,
                    self::getVariationListingId($variation_id),
                    $sync_options
                );
            }
        } finally {
            $this->user_product_mode = false;
        }

        $failed    = [];
        $succeeded = [];
        $items     = []; // variation_id => body del ítem publicado

        foreach ($responses as $variation_id => $response) {
            if (!isset($response['status']) || (int) $response['status'] !== 200 || empty($response['data'])) {
                continue;
            }

            foreach ($response['data'] as $listing) {
                if (!empty($listing['item']['success'])) {
                    $succeeded[]           = $listing;
                    $items[$variation_id]  = $listing['item']['body'] ?? [];
                } else {
                    $failed[] = $listing;
                }
            }
        }

        if (empty($failed) && empty($succeeded)) {
            // Ninguna respuesta válida del hub: devolver la primera (ya se guardó el error).
            return reset($responses);
        }

        if (!empty($items)) {
            $this->linkUserProductFamily($product, $items, empty($failed));
        }

        return [
            'status' => 200,
            'data'   => array_merge($failed, $succeeded),
        ];
    }

    /**
     * Publicación de ML de una variación exportada como ítem propio. Las
     * familias importadas de ML guardan el ítem en meliconnect_meli_asoc_variation_id.
     */
    public static function getVariationListingId($variation_id): ?string
    {
        $listing_id = (string) get_post_meta($variation_id, 'meliconnect_meli_listing_id', true);

        if ($listing_id !== '') {
            return $listing_id;
        }

        $asoc = (string) get_post_meta($variation_id, 'meliconnect_meli_asoc_variation_id', true);

        // Un id de ítem (MLA123…), no un id de variación clásica (numérico).
        return preg_match('/^[A-Z]{3}\d+$/', $asoc) ? $asoc : null;
    }

    /**
     * Vincula el producto con la familia de ítems de ML, igual que cuando se
     * importa una familia (User Products): cada variación con su ítem y el
     * padre con el ítem de la primera variación y la lista de todos.
     *
     * @param array $items variation_id => body del ítem publicado
     */
    private function linkUserProductFamily(\WC_Product $product, array $items, bool $all_succeeded)
    {
        $product_id = $product->get_id();

        foreach ($items as $variation_id => $body) {
            if (empty($body['id'])) {
                continue;
            }

            update_post_meta($variation_id, 'meliconnect_meli_asoc_variation_id', $body['id']);

            // Como en las familias importadas: el ítem va en asoc_variation_id; con listing_id la
            // búsqueda por publicación (Helper::meliconnect_find_product_by_listing_id) daría la variación.
            delete_post_meta($variation_id, 'meliconnect_meli_listing_id');

            if (!empty($body['user_product_id'])) {
                update_post_meta($variation_id, 'meliconnect_meli_variation_user_product_id', $body['user_product_id']);
            }

            if (!empty($body['family_id'])) {
                update_post_meta($variation_id, 'meliconnect_meli_family_id', $body['family_id']);
            }
        }

        // Todos los ítems de la familia (los ya publicados en exportaciones anteriores también).
        $listing_ids = [];

        foreach ($product->get_children() as $variation_id) {
            $listing_id = self::getVariationListingId($variation_id);

            if ($listing_id) {
                $listing_ids[] = $listing_id;
            }
        }

        $first = reset($items);

        $this->updateProductMetas($product_id, ['body' => $first]);

        update_post_meta($product_id, 'meliconnect_meli_family_id', $first['family_id'] ?? '');
        update_post_meta($product_id, 'meliconnect_meli_family_name', $first['family_name'] ?? '');
        update_post_meta($product_id, 'meliconnect_meli_deduped_listing_ids', array_values(array_unique($listing_ids)));

        // En la tabla del exportador queda vinculado al ítem de la primera variación.
        if ($all_succeeded) {
            ProductToExport::mark_as_finished_with_listing_data(
                $product_id,
                $first['id'] ?? null,
                $first['permalink'] ?? null,
                $first['seller_id'] ?? null
            );
        }

        Helper::logData('User Products family linked to product ' . $product_id . ': ' . wp_json_encode($listing_ids), 'custom-export');
    }

    private function retryExportWithGeneratedGtin(
        $exportedResponse,
        $meli_user_id,
        $woo_product_id,
        $template_id,
        $meliListingId = null,
        $sync_options = null,
        $retry_generated_gtin = false
    ) {

        /**
         * Evitar loops infinitos
         */
        if ($retry_generated_gtin) {
            return null;
        }

        if (
            empty($exportedResponse['data']) ||
            !is_array($exportedResponse['data'])
        ) {
            return null;
        }

        foreach ($exportedResponse['data'] as $listing) {

            $itemResponse = $listing['item'] ?? [];

            if (
                !$this->hasMissingGtinError($itemResponse) ||
                !Helper::canGenerateInternalGtin()
            ) {
                continue;
            }

            Helper::logData(
                'Retrying export with generated GTIN',
                'custom-export'
            );

            $generatedGtin = $this->generateInternalGtin($woo_product_id);

            update_post_meta(
                $woo_product_id,
                '_meliconnect_generated_gtin',
                $generatedGtin
            );

            Helper::logData([
                'Generated GTIN',
                'woo_product_id' => $woo_product_id,
                'gtin' => $generatedGtin,
            ], 'custom-export');

            /**
             * Retry export
             */
            return $this->getAndExportListing(
                $meli_user_id,
                $woo_product_id,
                $template_id,
                $meliListingId,
                $sync_options,
                true
            );
        }

        return null;
    }

    private function generateInternalGtin($woo_product_id)
    {
        /**
         * 12 digits base for EAN13
         */
        $numericId = preg_replace('/\D/', '', (string) $woo_product_id);

        $numericId = substr($numericId, -9);

        $base = '200' . str_pad($numericId, 9, '0', STR_PAD_LEFT);

        /**
         * checksum EAN13
         */
        $sum = 0;

        foreach (str_split($base) as $i => $digit) {

            $digit = (int) $digit;

            $sum += ($i % 2 === 0)
                ? $digit
                : $digit * 3;
        }

        $check = (10 - ($sum % 10)) % 10;

        return $base . $check;
    }

    private function extractListingErrors(array $exportedResponse, $woo_product_id): array
    {
        if (empty($exportedResponse['data']) || !is_array($exportedResponse['data'])) {
            return [];
        }

        //Helper::logData('Exported listing data: ' . var_export($exportedResponse,true), 'custom-export');



        $result = [
            'mode' => 'unknown',
            'items' => []
        ];

        foreach ($exportedResponse['data'] as $listing) {

            $item_errors = $this->processItemResponse($woo_product_id, $listing['item']);
            $description_errors = $this->processDescriptionResponse($woo_product_id, $listing['description']);


            $listing_errors = [];

            if ($item_errors) {
                $listing_errors['item'] = $item_errors;
            }

            if ($description_errors) {
                $listing_errors['description'] = $description_errors;
            }

            if (!empty($listing_errors)) {
                $result['items'][] = [
                    'woo_product_id' => $woo_product_id,
                    'variation_id' => $listing['variation_id'] ?? null,
                    'meli_item_id' => $listing['item']['body']['id'] ?? null,
                    'errors' => $listing_errors,
                ];
            }
        }

        return $result;
    }




    private function processExportedResponse($exportedResponse, $woo_product_id)
    {
        if (empty($exportedResponse['data'])) {
            return;
        }

        $storage_product_id = $this->getParentProductId($woo_product_id);

        Helper::logData([
            'STEP' => 'processExportedResponse START',
            'woo_product_id' => $woo_product_id,
            'storage_product_id' => $storage_product_id,
            'data_count' => count($exportedResponse['data'] ?? []),
        ], 'custom-export');

        $product = wc_get_product($storage_product_id);

        $split_enabled = Helper::getOption('export_invalid_variations_mode', 'fail');

        $is_split_mode = $product && $product->is_type('variable') && ($split_enabled === 'split' || $this->user_product_mode);

        $current_report = get_post_meta(
            $storage_product_id,
            'meliconnect_export_meli_errors',
            true
        );

        $current_report = maybe_unserialize($current_report);

        Helper::logData([
            'STEP' => 'META RAW',
            'storage_product_id' => $storage_product_id,
            'current_report' => $current_report,
        ], 'custom-export');

        $defaults = [
            'mode' => $is_split_mode ? 'split' : 'single',
            'variations' => [],
            'summary' => [
                'total_variations' => 0,
                'failed_variations' => 0,
            ],
        ];

        if (!is_array($current_report)) {
            $current_report = [];
        }

        $report = wp_parse_args(
            $current_report,
            $defaults
        );

        // El reporte guardado era de una exportación "single": empezar uno nuevo por variación.
        if ($is_split_mode && ($report['mode'] ?? '') !== 'split') {
            $report = $defaults;
        }

        if (!isset($report['variations']) || !is_array($report['variations'])) {

            Helper::logData([
                'STEP' => 'FIXING INVALID VARIATIONS',
                'variations' => $report['variations'] ?? null,
            ], 'custom-export');

            $report['variations'] = [];
        }

        if (!isset($report['summary']) || !is_array($report['summary'])) {

            Helper::logData([
                'STEP' => 'FIXING INVALID SUMMARY',
                'old_value' => $report['summary'] ?? null,
            ], 'custom-export');

            $report['summary'] = $defaults['summary'];
        }

        Helper::logData([
            'STEP' => 'REPORT NORMALIZED',
            'report' => $report,
        ], 'custom-export');

        foreach ($exportedResponse['data'] as $listing) {


            $item_errors = $this->processItemResponse(
                $woo_product_id,
                $listing['item']
            );

            $map_variation_metas = $this->updateVariationMetas($woo_product_id, $listing['variation_mapping'] ?? []);



            $desc_errors = $this->processDescriptionResponse(
                $woo_product_id,
                $listing['description']
            );


            $is_failed = !empty($item_errors) || !empty($desc_errors);

            Helper::logData([
                'STEP' => 'ERROR ANALYSIS',
                'variation_id' => $woo_product_id,
                'item_errors' => $item_errors,
                'desc_errors' => $desc_errors,
                'is_failed' => $is_failed,
            ], 'custom-export');


            if (!$is_split_mode) {

                $report = [
                    'mode' => 'single',
                    'errors' => [
                        'item' => $item_errors,
                        'description' => $desc_errors,
                    ],
                ];

                $has_failure = $is_failed;

                break;
            }

            // Eliminar estado previo de esta variación
            $report['variations'] = array_values(
                array_filter(
                    $report['variations'],
                    function ($variation) use ($woo_product_id) {
                        return (int) ($variation['variation_id'] ?? 0)
                            !== (int) $woo_product_id;
                    }
                )
            );

            Helper::logData([
                'STEP' => 'AFTER FILTER',
                'variations' => $report['variations'],
            ], 'custom-export');

            $product = wc_get_product($woo_product_id);

            $variation_name = $product
                ? wc_get_formatted_variation($product, true, false, true)
                : '';

            // Guardar estado actualizado
            $report['variations'][] = [
                'variation_id' => $woo_product_id,
                'variation_name' => $variation_name,

                'status' => $is_failed ? 'failed' : 'success',
                'errors' => [
                    'item' => $item_errors,
                    'description' => $desc_errors,
                ],
            ];

            /* Helper::logData([
                'STEP' => 'AFTER APPEND',
                'variations' => $report['variations'],
            ], 'custom-export'); */
        }

        Helper::logData([
            'STEP' => 'BEFORE SUMMARY',
            'variations' => $report['variations'],
        ], 'custom-export');

        if ($is_split_mode) {

            if (!isset($report['summary']) || !is_array($report['summary'])) {
                $report['summary'] = [
                    'total_variations' => 0,
                    'failed_variations' => 0,
                ];
            }

            // Recalcular resumen completo

            $report['summary']['total_variations'] = count(
                $report['variations']
            );

            $report['summary']['failed_variations'] = count(
                array_filter(
                    $report['variations'],
                    fn($variation) => ($variation['status'] ?? '') === 'failed'
                )
            );

            $has_failure = $report['summary']['failed_variations'] > 0;
        }

        Helper::logData([
            'STEP' => 'AFTER SUMMARY',
            'summary' => $report['summary'],
        ], 'custom-export');

        Helper::logData([
            'STEP' => 'SAVING REPORT',
            'storage_product_id' => $storage_product_id,
            'report' => $report,
        ], 'custom-export');

        update_post_meta(
            $woo_product_id,
            'meliconnect_last_export_time',
            time()
        );






        if ($has_failure) {

            ProductToExport::update_product_to_export_status(
                $storage_product_id,
                'failed',
                $report
            );

            update_post_meta(
                $storage_product_id,
                'meliconnect_export_meli_errors',
                $report
            );

            update_post_meta(
                $storage_product_id,
                'meliconnect_export_meli_error_time',
                time()
            );
        } else {

            ProductToExport::update_product_to_export_status(
                $storage_product_id,
                'finished',
                ''
            );

            delete_post_meta(
                $storage_product_id,
                'meliconnect_export_meli_errors'
            );

            delete_post_meta(
                $storage_product_id,
                'meliconnect_export_meli_error_time'
            );
        }

        $saved = get_post_meta(
            $storage_product_id,
            'meliconnect_export_meli_errors',
            true
        );

        Helper::logData([
            'STEP' => 'AFTER SAVE META',
            'saved_value' => $saved,
        ], 'custom-export');
    }

    private function getParentProductId($woo_product_id)
    {
        $product = wc_get_product($woo_product_id);

        if (
            $product &&
            $product->is_type('variation')
        ) {
            return $product->get_parent_id();
        }

        return $woo_product_id;
    }

    private function hasMissingGtinError($response)
    {
        if (
            empty($response['body']['cause']) ||
            !is_array($response['body']['cause'])
        ) {
            return false;
        }

        foreach ($response['body']['cause'] as $cause) {

            $message = $cause['message'] ?? '';
            $code    = $cause['code'] ?? '';

            if (
                $code === 'item.attribute.missing_conditional_required' &&
                strpos($message, '[GTIN]') !== false
            ) {
                return true;
            }
        }

        return false;
    }

    private function processItemResponse($woo_product_id, $response)
    {
        // Caso éxito
        if (!empty($response['success'])) {

            $body = $response['body'] ?? [];

            $listing_id = $body['id'] ?? null;
            $permalink  = $body['permalink'] ?? null;
            $seller_id  = $body['seller_id'] ?? null;


            delete_post_meta($woo_product_id, 'meliconnect_export_meli_errors');
            delete_post_meta($woo_product_id, 'meliconnect_export_meli_error_time');
            //delete_post_meta($woo_product_id, 'meliconnect_last_export_json_sent');
            //delete_post_meta($woo_product_id, 'meliconnect_last_export_json_received');
            //delete_post_meta($woo_product_id, 'meliconnect_last_export_data_sent_to_meli');

            ProductToExport::mark_as_finished_with_listing_data(
                $woo_product_id,
                $listing_id,
                $permalink,
                $seller_id
            );

            $this->updateProductMetas($woo_product_id, $response);

            

            return null;
        }

        // Caso error
        $errors   = [];
        $warnings = [];

        //Helper::logData('ITEM response: ' . wp_json_encode($response), 'custom-export');

        // Parsear cause si existe
        if (!empty($response['body']['cause']) && is_array($response['body']['cause'])) {

            foreach ($response['body']['cause'] as $cause) {

                if (!empty($cause['type']) && $cause['type'] === 'error') {
                    $errors[] = $cause['message'] ?? 'Unknown error';
                }

                if (!empty($cause['type']) && $cause['type'] === 'warning') {
                    $warnings[] = $cause['message'] ?? 'Unknown warning';
                }
            }
        }

        // Callback si no vino cause
        if (empty($errors) && !empty($response['errors'])) {

            $errors[] = is_array($response['errors'])
                ? implode(', ', $response['errors'])
                : $response['errors'];
        }

        // log de warnings (no rompen flujo)
        if (!empty($warnings)) {
            //Helper::logData('ITEM warnings: ' . wp_json_encode($warnings), 'custom-export');
        }

        return $errors ?: null;
    }


    private function updateVariationMetas($wooProductId, array $mapping)
    {


        if (empty($mapping)) {
            return;
        }

        Helper::logData('MAPPING:' . var_export($mapping, true));

        foreach ($mapping as $variation) {

            if (
                empty($variation['woo_variation_id']) ||
                empty($variation['meli_variation_id'])
            ) {
                continue;
            }


            $wooVariationId = $variation['woo_variation_id'];


            update_post_meta(
                $wooVariationId,
                'meliconnect_meli_asoc_variation_id',
                $variation['meli_variation_id']
            );


            if (!empty($variation['user_product_id'])) {

                update_post_meta(
                    $wooVariationId,
                    'meliconnect_meli_variation_user_product_id',
                    $variation['user_product_id']
                );
            }


            update_post_meta(
                $wooVariationId,
                'meliconnect_meli_attribute_combinations',
                $variation['attribute_combinations']
            );
        }


        if (!empty($variationMapping)) {

            update_post_meta(
                $wooProductId,
                'meliconnect_variation_mapping',
                $mapping
            );
        }
    }

    private function processDescriptionResponse($woo_product_id, $response)
    {

        //Helper::logData('DESCRIPTION response: ' . wp_json_encode($response));

        if ($response['success'] === true) {

            ProductToExport::update_product_to_export_status(
                $woo_product_id,
                'finished',
                ''
            );

            return null;
        }

        return $response['errors'] ?? ['Unknown error'];
    }





    private function updateProductMetas($woo_product_id, $listing_item)
    {

        $listing_item = $listing_item['body'] ?? array();

        // Helper::logData( 'listing_item: ' . wp_json_encode( $listing_item ) );

        update_post_meta(
            $woo_product_id,
            'meliconnect_meli_seller_id',
            $listing_item['seller_id'] ?? ''
        );

        update_post_meta(
            $woo_product_id,
            'meliconnect_meli_category_id',
            $listing_item['category_id'] ?? ''
        );

        update_post_meta(
            $woo_product_id,
            'meliconnect_meli_listing_id',
            $listing_item['id'] ?? ''
        );

        update_post_meta(
            $woo_product_id,
            'meliconnect_meli_permalink',
            $listing_item['permalink'] ?? ''
        );

        update_post_meta(
            $woo_product_id,
            'meliconnect_meli_listing_type_id',
            $listing_item['listing_type_id'] ?? ''
        );

        update_post_meta(
            $woo_product_id,
            'meliconnect_meli_user_product_id',
            $listing_item['user_product_id'] ?? ''
        );

        update_post_meta(
            $woo_product_id,
            'meliconnect_meli_status',
            $listing_item['status'] ?? ''
        );

        update_post_meta(
            $woo_product_id,
            'meliconnect_meli_sub_status',
            $listing_item['sub_status'] ?? ''
        );

        update_post_meta(
            $woo_product_id,
            'meliconnect_meli_site_id',
            $listing_item['site_id'] ?? ''
        );

        update_post_meta(
            $woo_product_id,
            'meliconnect_meli_catalog_product_id',
            $listing_item['catalog_product_id'] ?? ''
        );

        update_post_meta(
            $woo_product_id,
            'meliconnect_meli_domain_id',
            $listing_item['domain_id'] ?? ''
        );

        update_post_meta(
            $woo_product_id,
            'meliconnect_meli_sold_quantity',
            $listing_item['sold_quantity'] ?? 0
        );

        update_post_meta(
            $woo_product_id,
            'meliconnect_meli_shipping_mode',
            $listing_item['shipping']['mode'] ?? ''
        );
    }
}
