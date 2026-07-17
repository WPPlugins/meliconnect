<?php

namespace Meliconnect\Meliconnect\Core\Services;

if (! defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

use Meliconnect\Meliconnect\Core\Helpers\Helper;
use Meliconnect\Meliconnect\Core\Helpers\MeliconMeli;
use Meliconnect\Meliconnect\Core\Models\Template;
use Meliconnect\Meliconnect\Core\Models\UserConnection;

class CategoryService
{


    public static function handleLoadMeliCategories()
    {
        if (! isset($_POST['nonce']) || ! wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'])), 'meliconnect_load_meli_categories_nonce')) {
            wp_send_json_error(esc_html__('Invalid nonce', 'meliconnect'));
            return;
        }

        $category_id = isset($_POST['category_id']) ? sanitize_text_field(wp_unslash($_POST['category_id'])) : null;
        $seller_id   = isset($_POST['seller_id']) ? sanitize_text_field(wp_unslash($_POST['seller_id'])) : null;

        if (empty($seller_id)) {
            wp_send_json_error(array('message' => 'Seller ID is required'));
            wp_die();
        }

        $seller_data = UserConnection::getUser($seller_id);

        if (! $seller_data) {
            wp_send_json_error(array('message' => 'Seller data not found'));
            wp_die();
        }

        $meli           = new MeliconMeli($seller_data->app_id, $seller_data->secret_key, $seller_data->access_token);
        $categories     = array();
        $path_from_root = array();
        $category_name  = '';

        if (empty($category_id)) {
            $response   = $meli->get('/sites/' . $seller_data->site_id . '/categories', array('access_token' => $seller_data->access_token));
            $categories = $response['body'];
        } else {
            $response = $meli->get('/categories/' . $category_id, array('access_token' => $seller_data->access_token));
            if (isset($response['body']->children_categories) && ! empty($response['body']->children_categories)) {
                $categories = $response['body']->children_categories;
            }
            if (isset($response['body']->path_from_root) && ! empty($response['body']->path_from_root)) {
                $path_from_root = $response['body']->path_from_root;
            }

            $category_name = $response['body']->name;
        }

        if ($response['httpCode'] !== 200 || empty($response['body'])) {
            wp_send_json_error(
                array(
                    'message'  => 'Error fetching categories',
                    'response' => $response,
                )
            );
            wp_die();
        }

        // Datos para la vista
        $data = array(
            'categories'     => $categories,
            'path_from_root' => $path_from_root,
            'category_name'  => $category_name,
        );

        // Load category options from the partial view
        $options = Helper::load_partial('includes/Core/Views/Partials/meliconnect_product_edit_category_options.php', array('categories' => $categories), true, false);

        // Cargar la vista y obtener el HTML generado
        $path_from_route_html = Helper::load_partial('includes/Core/Views/Partials/meliconnect_product_edit_category_path.php', $data, true, false);


        $path_from_route_string = '';

        if (!empty($path_from_root)) {

            $path_parts = [];

            foreach ($path_from_root as $node) {
                $path_parts[] = $node->name;
            }

            $path_from_route_string = implode(' > ', $path_parts);
        }

        // Responder con JSON
        wp_send_json_success(
            array(
                'options'              => $options,
                'path_from_route_html' => $path_from_route_html,
                'path_from_route_json' => $path_from_root,
                'category_name'        => $category_name,
                'category_id'          => $category_id,
                'path_from_route_string' => $path_from_route_string

            )
        );

        wp_die();
    }

    public static function handleRemoveCategoryFromTemplate()
    {
        if (! isset($_POST['nonce']) || ! wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'])), 'meliconnect_remove_template_nonce')) {
            wp_send_json_error(esc_html__('Invalid nonce', 'meliconnect'));
            return;
        }

        if (! current_user_can('meliconnect_manage_plugin')) {
            wp_send_json_error(esc_html__('You do not have permission to perform this action', 'meliconnect'));
            return;
        }

        $woo_product_id = absint($_POST['woo_product_id']);

        $template_id = get_post_meta($woo_product_id, 'meliconnect_asoc_template_id', true);

        if (empty($template_id)) {
            wp_send_json_error(
                array(
                    'message' => __('Invalid template ID', 'meliconnect'),
                )
            );
        }

        Template::deleteCategoryRelatedDataFromTemplate($template_id);

        Template::deleteProductSizeGuide($woo_product_id);

        delete_post_meta($woo_product_id, 'meliconnect_meli_category_id');

        wp_send_json_success();
    }


    public static function handleSearchCategory()
    {
        if (!isset($_POST['nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'])), 'meliconnect_search_category_nonce')) {
            wp_send_json_error(['message' => __('Invalid nonce', 'meliconnect')]);
        }

        $query = sanitize_text_field(wp_unslash($_POST['query'] ?? ''));
        $seller_id = sanitize_text_field(wp_unslash($_POST['seller_id'] ?? ''));

        if (empty($query)) {
            wp_send_json_error(['message' => __('Search term is required', 'meliconnect')]);
        }

        $seller_data = UserConnection::getUser($seller_id);

        if (!$seller_data) {
            wp_send_json_error(['message' => __('Seller data not found', 'meliconnect')]);
        }

        $meli = new MeliconMeli(
            $seller_data->app_id,
            $seller_data->secret_key,
            $seller_data->access_token
        );

        $response = $meli->get(
            '/sites/' . $seller_data->site_id . '/domain_discovery/search',
            [
                'q' => $query,
                'access_token' => $seller_data->access_token
            ]
        );

        if ($response['httpCode'] !== 200 || empty($response['body'])) {
            wp_send_json_error(['message' => __('No categories found', 'meliconnect')]);
        }

        foreach ($response['body'] as &$prediction) {

            $category_response = $meli->get(
                '/categories/' . $prediction->category_id,
                [
                    'access_token' => $seller_data->access_token
                ]
            );

            $prediction->category = $category_response['body'];
            $prediction->path_from_root = $prediction->category->path_from_root ?? [];

            $category_attrs_response = $meli->get(
                '/categories/' . $prediction->category_id . '/attributes',
                [
                    'access_token' => $seller_data->access_token
                ]
            );

            $prediction->attributes = is_array($category_attrs_response['body'])
                ? $category_attrs_response['body']
                : [];

            $prediction->stats = self::getCategoryStats(
                $prediction->attributes,
            );
        }



        $html = Helper::load_partial(
            'includes/Core/Views/Partials/Category/meliconnect_category_predictions.php',
            [
                'predictions' => $response['body']
            ],
            true,
            false
        );

        wp_send_json_success([
            'html' => $html,
            'results' => $response['body']
        ]);
    }

    public static function handleUpdateMeliCategory()
    {
        if (!isset($_POST['nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'])), 'meliconnect_update_meli_category_nonce')) {
            wp_send_json_error(['message' => __('Invalid nonce', 'meliconnect')]);
        }

        $category_id = isset($_POST['category_id']) ? sanitize_text_field(wp_unslash($_POST['category_id'])) : '';
        $woo_product_id = isset($_POST['woo_product_id']) ? absint($_POST['woo_product_id']) : 0;
        $product_title = isset($_POST['product_title']) ? sanitize_text_field(wp_unslash($_POST['product_title'])) : '';
        $seller_meli_id = isset($_POST['seller_meli_id']) ? sanitize_text_field(wp_unslash($_POST['seller_meli_id'])) : '';
        $category_tree = isset($_POST['category_tree']) ? sanitize_text_field(wp_unslash($_POST['category_tree'])) : '';
        $category_name = isset($_POST['category_name']) ? sanitize_text_field(wp_unslash($_POST['category_name'])) : '';

        if (empty($category_id) || empty($woo_product_id)) {
            wp_send_json_error(['message' => __('Category ID and Product ID are required', 'meliconnect')]);
        }

        if (empty($seller_meli_id)) {
            wp_send_json_error(['message' => __('Seller is required', 'meliconnect')]);
        }

        $template_id = get_post_meta($woo_product_id, 'meliconnect_asoc_template_id', true);

        if (empty($template_id)) {

            $template_data = [
                'used_by' => 'product',
                'used_asoc_id' => $woo_product_id,
                'seller_meli_id' => $seller_meli_id,
                'name' => $product_title,
                'short_description' => 'Template created on edit product page',
                'category_id' => $category_id,
                'category_name' => $category_name,
                'category_path' => $category_tree,
                'status' => 1,
            ];

            $template_id = Template::createUpdateTemplate($template_data);

            if (!$template_id) {
                wp_send_json_error(['message' => __('Error creating template', 'meliconnect')]);
            }

            update_post_meta($woo_product_id, 'meliconnect_asoc_template_id', $template_id);
            update_post_meta($woo_product_id, 'meliconnect_meli_seller_id', $seller_meli_id);
            update_post_meta($woo_product_id, 'meliconnect_meli_category_id', $category_id);

            wp_send_json_success([
                'message' => __('Template created successfully', 'meliconnect'),
                'template_id' => $template_id,
            ]);
        }

        $template_data = Template::deleteCategoryRelatedDataFromTemplate($template_id);

        if (!$template_data) {
            wp_send_json_error(['message' => __('Error clearing category related data', 'meliconnect')]);
        }

        Template::deleteProductSizeGuide($woo_product_id);

        $updated = Template::updateTemplateData($template_id, [
            'seller_meli_id' => $seller_meli_id,
            'category_id' => $category_id,
            'category_name' => $category_name,
            'category_path' => $category_tree,
        ]);

        if (!$updated) {
            wp_send_json_error(['message' => __('Error updating template', 'meliconnect')]);
        }

        update_post_meta($woo_product_id, 'meliconnect_meli_seller_id', $seller_meli_id);
        update_post_meta($woo_product_id, 'meliconnect_meli_category_id', $category_id);
        update_post_meta($woo_product_id, 'meliconnect_asoc_template_id', $template_id);

        wp_send_json_success([
            'message' => __('Category updated successfully', 'meliconnect'),
            'template_id' => $template_id,
        ]);
    }

    public static function handleResetSeller()
    {
        if (! isset($_POST['nonce']) || ! wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'])), 'meliconnect_reset_seller_nonce')) {
            wp_send_json_error(esc_html__('Invalid nonce', 'meliconnect'));
            return;
        }

        if (! current_user_can('meliconnect_manage_plugin')) {
            wp_send_json_error(esc_html__('You do not have permission to perform this action', 'meliconnect'));
            return;
        }

        $woo_product_id = absint($_POST['woo_product_id']);

        $result = Template::resetSellerSelection($woo_product_id);



        if (!$result) {
            wp_send_json_error([
                'message' => __('Invalid template ID', 'meliconnect'),
            ]);
        }

        wp_send_json_success([
            'message' => __('Template deleted', 'meliconnect'),
        ]);
    }


    public static function getCategoryStats(array $attributes): array
    {
        $stats = [
            'required_attributes' => 0,
            'catalog_required_attributes' => 0,
            'variation_attributes' => 0,
            'supports_size_guide' => false,
        ];

        foreach ($attributes as $attribute) {

            if (self::isRequiredAttribute($attribute)) {
                $stats['required_attributes']++;
            }

            if (!empty($attribute->tags->catalog_required)) {
                $stats['catalog_required_attributes']++;
            }

            if (!empty($attribute->tags->allow_variations)) {
                $stats['variation_attributes']++;
            }

            if (($attribute->id ?? '') === 'SIZE_GRID_ROW_ID') {
                $stats['supports_size_guide'] = true;
            }
        }

        return $stats;
    }


    public static function getCategory($category_id, $seller_id)
    {
        $seller = UserConnection::getUser($seller_id);

        if (!$seller) {
            return null;
        }


        $meli = self::getSellerMeli($seller_id);

        $response = $meli->get(
            '/categories/' . $category_id,
            [
                'access_token' => $seller->access_token
            ]
        );

        if (
            $response['httpCode'] !== 200 ||
            empty($response['body'])
        ) {
            return null;
        }

        return $response['body'];
    }

    public static function getCategoryInfo(
        $category_id,
        $seller_id
    ) {
        $category = self::getCategory(
            $category_id,
            $seller_id
        );

        if (!$category) {
            return null;
        }

        $path = [];

        foreach ($category->path_from_root ?? [] as $node) {
            $path[] = $node->name;
        }

        return [
            'id' => $category->id,
            'name' => $category->name,
            'path' => implode(' > ', $path),
            'path_from_root' => $category->path_from_root ?? [],
            'domain_id' => $category->settings->catalog_domain ?? null,
            'children_categories' => $category->children_categories ?? [],
        ];
    }

    public static function getCategoryAttributes(
        $category_id,
        $seller_id
    ) {
        $seller = UserConnection::getUser($seller_id);

        if (!$seller) {
            return [];
        }

        $meli = self::getSellerMeli($seller_id);

        if (!$meli) {
            return [];
        }

        $response = $meli->get(
            '/categories/' . $category_id . '/attributes',
            [
                'access_token' => $seller->access_token
            ]
        );

        if (
            empty($response['body'])
        ) {
            return [];
        }

        return is_array($response['body'])
            ? $response['body']
            : [];
    }

    public static function getSellerMeli($seller_id)
    {
        $seller = UserConnection::getUser($seller_id);

        if (!$seller) {
            return null;
        }

        return new MeliconMeli(
            $seller->app_id,
            $seller->secret_key,
            $seller->access_token
        );
    }

    public static function getCategorySizeGuides(
        $category_id,
        $seller_id
    ) {
        $seller = UserConnection::getUser($seller_id);

        if (!$seller) {
            return [];
        }

        $meli = self::getSellerMeli($seller_id);

        $response = $meli->get(
            '/categories/' . $category_id . '/size_guides',
            [
                'access_token' => $seller->access_token
            ]
        );

        return is_array($response['body'])
            ? $response['body']
            : [];
    }

    public static function getCategorySaleTerms(
        $category_id,
        $seller_id
    ) {
        $seller = UserConnection::getUser($seller_id);

        if (!$seller) {
            return [];
        }

        $meli = self::getSellerMeli($seller_id);

        $response = $meli->get(
            '/categories/' . $category_id . '/sale_terms',
            [
                'access_token' => $seller->access_token
            ]
        );

        return is_array($response['body'])
            ? $response['body']
            : [];
    }

    public static function getCategoryShippingPreferences(
        $category_id,
        $seller_id
    ) {
        $seller = UserConnection::getUser($seller_id);

        if (!$seller) {
            return null;
        }

        $meli = self::getSellerMeli($seller_id);

        if (!$meli) {
            return null;
        }

        $response = $meli->get(
            '/categories/' . $category_id . '/shipping_preferences',
            [
                'access_token' => $seller->access_token
            ]
        );

        if (
            $response['httpCode'] !== 200 ||
            empty($response['body'])
        ) {
            return null;
        }

        return $response['body'];
    }

    public static function getAvailableListingTypes(
        $category_id,
        $seller_id
    ) {
        $seller = UserConnection::getUser($seller_id);

        if (!$seller) {
            return [];
        }

        $meli = self::getSellerMeli($seller_id);

        if (!$meli) {
            return [];
        }

        $response = $meli->get(
            '/users/' . $seller->user_id . '/available_listing_types',
            [
                'category_id'  => $category_id,
                'access_token' => $seller->access_token,
            ]
        );

        if (
            $response['httpCode'] !== 200 ||
            empty($response['body']->available)
        ) {
            return [];
        }

        return $response['body']->available;
    }


    public static function isRequiredAttribute($meli_attr)
    {
        if (is_object($meli_attr)) {
            $meli_attr = json_decode(json_encode($meli_attr), true);
        }

        return isset($meli_attr['tags']['required'])
            || isset($meli_attr['tags']['conditional_required'])
            || (isset($meli_attr['id']) && in_array($meli_attr['id'], array('BRAND', 'MODEL')));
    }
}
