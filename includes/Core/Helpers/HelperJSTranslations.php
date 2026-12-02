<?php

namespace Meliconnect\Meliconnect\Core\Helpers;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

class HelperJSTranslations {

	public static function getTranslations() {
		return array(
			'admin_ajax_url'                          => admin_url( 'admin-ajax.php' ),
			'ajax_settings_nonce'                     => wp_create_nonce( 'ajax_settings_nonce' ),
			'confirm_message'                         => esc_html__( 'Are you sure?', 'meliconnect' ),
			'cancel_message'                          => esc_html__( 'Action cancelled', 'meliconnect' ),
			'success_message'                         => esc_html__( 'Action successful', 'meliconnect' ),
			'reset_user_listings'                     => esc_html__( 'Reset User Listings', 'meliconnect' ),
			'reset_user_listings_body'                => esc_html__( 'You are going to reset all user listings pre-imported. Are you sure?', 'meliconnect' ),
			'confirm'                                 => esc_html__( 'Yes, confirm', 'meliconnect' ),
			'cancel'                                  => esc_html__( 'Cancel', 'meliconnect' ),
			'select_or_upload_media'                  => esc_html__( 'Select or Upload Media', 'meliconnect' ),
			'no_image_selected'                       => esc_html__( 'No image selected', 'meliconnect' ),

			'reset_listings_nonce'                    => wp_create_nonce( 'reset_listings_nonce' ),
			'error'                                   => esc_html__( 'Error', 'meliconnect' ),
			'get_listings_nonce'                      => wp_create_nonce( 'get_meli_user_listings_nonce' ),
			'all_items_imported'                      => esc_html__( 'All items imported successfully', 'meliconnect' ),
			'alert_title_import_process_init'         => esc_html__( 'You are going to start the import process', 'meliconnect' ),
			'alert_body_import_process_init'          => esc_html__( 'Are you sure you want to create or update woocommerce products as can be seen in the table below?', 'meliconnect' ),
			'init_import_process_nonce'               => wp_create_nonce( 'init_import_process_nonce' ),
			'cancel_finished_processes_nonce'         => wp_create_nonce( 'cancel_finished_processes_nonce' ),
			'pause_import_process_nonce'              => wp_create_nonce( 'pause_import_process_nonce' ),
			'alert_title_disable_import'              => esc_html__( 'You are going to disable the import functionality', 'meliconnect' ),
			'alert_body_disable_import'               => esc_html__( 'All pending import processes (custom and automatic) will be terminated, and you will not be able to execute any new imports until it is reactivated. Are you sure you want to proceed?', 'meliconnect' ),
			'alert_title_disable_export'              => esc_html__( 'You are going to disable the export functionality', 'meliconnect' ),
			'alert_body_disable_export'               => esc_html__( 'All pending export processes (custom and automatic) will be terminated, and you will not be able to execute any new imports until it is reactivated. Are you sure you want to proceed?', 'meliconnect' ),
			'alert_title_cancel_custom_import'        => esc_html__( 'You are going to cancel the import process', 'meliconnect' ),
			'alert_body_cancel_custom_import'         => esc_html__( 'Pending items will be removed from the processing queue. Are you sure you want to proceed?', 'meliconnect' ),
			'cancel_custom_import_nonce'              => wp_create_nonce( 'cancel_custom_import_nonce' ),
			'pause_custom_import_nonce'               => wp_create_nonce( 'pause_custom_import_nonce' ),
			'process_finished'                        => esc_html__( 'Process finished', 'meliconnect' ),
			'alert_title_apply_bulk_action'           => esc_html__( 'Confirm Bulk Action', 'meliconnect' ),
			'alert_body_apply_bulk_action'            => esc_html__( 'Are you sure you want to apply this bulk action?', 'meliconnect' ),
			/* translators: %d: number of selected products */
			'selected_products_count'                 => esc_html__( 'It will be applied to %d selected products.', 'meliconnect' ),
			'no_items_selected'                       => esc_html__( 'No items selected', 'meliconnect' ),
			'select_items_to_apply_action'            => esc_html__( 'Please select items before proceeding', 'meliconnect' ),
			'import_bulk_action_nonce'                => wp_create_nonce( 'import_bulk_action_nonce' ),
            
            'process_action_nonce'                    => wp_create_nonce( 'process_action_nonce' ),
            'select_action_first'                     => esc_html__( 'Please select an action first.', 'meliconnect' ),
            'confirm_action_execution' => esc_html__( 'Are you sure you want to execute this action?', 'meliconnect' ),
			'confirm_bulk_action' => esc_html__( 'This action will be applied to the selected or filtered items.', 'meliconnect' ),
            'action_completed' => esc_html__( 'Action completed successfully.', 'meliconnect' ),
			'process_started' => esc_html__( 'The process has been started successfully.', 'meliconnect' ),

            'action_desc_default' => esc_html__( 'Select an action to see details.', 'meliconnect' ),

			'action_desc_import' => esc_html__( 'Create or update WooCommerce products from selected listings.', 'meliconnect' ),

			'action_desc_match_name' => esc_html__( 'Match listings with WooCommerce products using the product name.', 'meliconnect' ),

			'action_desc_match_sku' => esc_html__( 'Match listings with WooCommerce products using the SKU.', 'meliconnect' ),

			'action_desc_desvinculate' => esc_html__( 'Unlink listings from their associated WooCommerce products.', 'meliconnect' ),

			'action_desc_delete' => esc_html__( 'Move linked WooCommerce products to trash.', 'meliconnect' ),

			'action_desc_delete_with_images' => esc_html__( 'Delete WooCommerce products and their associated images permanently.', 'meliconnect' ),
            'process_import_label' => esc_html__( 'Process Import', 'meliconnect' ),

            'label_import' => esc_html__( 'Import listings', 'meliconnect' ),
            'label_match_name' => esc_html__( 'Match by name', 'meliconnect' ),
            'label_match_sku' => esc_html__( 'Match by SKU', 'meliconnect' ),
            'label_desvinculate' => esc_html__( 'Unlink products', 'meliconnect' ),
            'label_delete' => esc_html__( 'Delete products', 'meliconnect' ),
            'label_delete_with_images' => esc_html__( 'Delete products + images', 'meliconnect' ),

			'invalid_action'                          => esc_html__( 'Invalid Action', 'meliconnect' ),
			'please_select_a_valid_bulk_action'       => esc_html__( 'Please select a valid bulk action', 'meliconnect' ),
			'alert_title_desvinculate_product'        => esc_html__( 'Are you sure you want to unlink this product?', 'meliconnect' ),
			'alert_body_desvinculate_product'         => esc_html__( 'Woocommerce products will be desvinculated from Mercadolibre listing', 'meliconnect' ),
			'desvinculate_product_nonce'              => wp_create_nonce( 'desvinculate_product_nonce' ),
			'match_listings_with_products_nonce'      => wp_create_nonce( 'match_listings_with_products_nonce' ),
			'clear_all_matches_nonce'                 => wp_create_nonce( 'clear_all_matches_nonce' ),
			'please_select_a_product_and_a_listing'   => esc_html__( 'Please select a product and a listing', 'meliconnect' ),
			'apply_match_nonce'                       => wp_create_nonce( 'apply_match_nonce' ),
			'clear_selected_matches_nonce'            => wp_create_nonce( 'clear_selected_matches_nonce' ),

			'cancel_custom_export_nonce'              => wp_create_nonce( 'cancel_custom_export_nonce' ),
			'alert_title_cancel_custom_export'        => esc_html__( 'You are going to cancel the export process', 'meliconnect' ),
			'alert_body_cancel_custom_export'         => esc_html__( 'Pending items will be removed from the processing queue. Are you sure you want to proceed?', 'meliconnect' ),
			'get_match_available_products_nonce'      => wp_create_nonce( 'get_match_available_products_nonce' ),
			'export_bulk_action_nonce'                => wp_create_nonce( 'export_bulk_action_nonce' ),
			'create_templates_title'                  => esc_html__( 'Create templates', 'meliconnect' ),
			'create_templates_confirm'                => esc_html__( 'A Mercado Libre category will be searched by product name and a template will be created for each selected product without one. If the category already has a template in Templates, its values are copied.', 'meliconnect' ),
			'create_templates_progress'               => esc_html__( 'Creating templates...', 'meliconnect' ),
			'create_templates_done'                   => esc_html__( 'Templates processed', 'meliconnect' ),
			'create_templates_created'                => esc_html__( 'Created', 'meliconnect' ),
			'create_templates_copied'                 => esc_html__( 'Copied from category template', 'meliconnect' ),
			'create_templates_skipped'                => esc_html__( 'Already had a template', 'meliconnect' ),
			'create_templates_errors'                 => esc_html__( 'Errors', 'meliconnect' ),
			'create_templates_size_guide_ok'          => esc_html__( 'Size guide: the category template has measurements', 'meliconnect' ),
			'create_templates_size_guide_missing'     => esc_html__( 'Size guide required: load the measurements in the category template', 'meliconnect' ),
			'merge_templates_title'                   => esc_html__( 'Merge into another template', 'meliconnect' ),
			'merge_templates_select'                  => esc_html__( 'The products of this template will move to the category of the selected template.', 'meliconnect' ),
			'merge_templates_no_targets'              => esc_html__( 'There is no other template for this seller. Create the destination template first.', 'meliconnect' ),
			'merge_templates_next'                    => esc_html__( 'Continue', 'meliconnect' ),
			'merge_templates_loading'                 => esc_html__( 'Checking products...', 'meliconnect' ),
			'merge_templates_products'                => esc_html__( 'Products to move', 'meliconnect' ),
			'merge_templates_published'               => esc_html__( 'Published in Mercado Libre', 'meliconnect' ),
			'merge_templates_sales_note'              => esc_html__( 'Products whose listing has sales stay in the current template: Mercado Libre does not allow changing their category.', 'meliconnect' ),
			'merge_templates_reexport_note'           => esc_html__( 'Published products change category in Mercado Libre when they are exported again.', 'meliconnect' ),
			'merge_templates_lost'                    => esc_html__( 'Attribute values that will be removed (they do not exist in the destination category)', 'meliconnect' ),
			'merge_templates_missing_required'        => esc_html__( 'Required attributes of the destination category without a default value', 'meliconnect' ),
			'merge_templates_confirm'                 => esc_html__( 'Merge', 'meliconnect' ),
			'merge_templates_progress'                => esc_html__( 'Moving products...', 'meliconnect' ),
			'merge_templates_done'                    => esc_html__( 'Templates merged', 'meliconnect' ),
			'merge_templates_moved'                   => esc_html__( 'Moved', 'meliconnect' ),
			'merge_templates_skipped'                 => esc_html__( 'Not moved', 'meliconnect' ),
			'merge_templates_copied_defaults'         => esc_html__( 'Default values copied to the destination template', 'meliconnect' ),
			'merge_templates_deleted'                 => esc_html__( 'The source template was deleted.', 'meliconnect' ),
			'merge_templates_kept'                    => esc_html__( 'The source template was kept because it still has products.', 'meliconnect' ),
			'merge_templates_reexport'                => esc_html__( 'Export the moved published products', 'meliconnect' ),
			'merge_templates_reexport_started'        => esc_html__( 'Export started. You can follow it in the Exporter.', 'meliconnect' ),
			'merge_templates_exporter_url'            => admin_url( 'admin.php?page=meliconnect-exporter' ),
			'close'                                   => esc_html__( 'Close', 'meliconnect' ),
			'get_process_progress_nonce'              => wp_create_nonce( 'get_process_progress_nonce' ),
			'clean_custom_export_nonce'               => wp_create_nonce( 'clean_custom_export_nonce' ),
			'alert_last_json_sent_title'              => esc_html__( 'Last JSON sent to HUB', 'meliconnect' ),
			'back'                                    => esc_html__( 'Return', 'meliconnect' ),
			'copy_to_clipboard'                       => esc_html__( 'Copy to clipboard', 'meliconnect' ),
			'copy_to_clipboard_success'               => esc_html__( 'Successfully copied to clipboard', 'meliconnect' ),
			'default_error_message'                   => esc_html__( 'Something went wrong', 'meliconnect' ),

			'meliconnect_load_meli_categories_nonce'  => wp_create_nonce( 'meliconnect_load_meli_categories_nonce' ),
			'meliconnect_update_meli_category_nonce'  => wp_create_nonce( 'meliconnect_update_meli_category_nonce' ),
			'meliconnect_import_single_listing_nonce' => wp_create_nonce( 'meliconnect_import_single_listing_nonce' ),
			'meliconnect_export_single_listing_nonce' => wp_create_nonce( 'meliconnect_export_single_listing_nonce' ),
			'meliconnect_unlink_single_listing_nonce' => wp_create_nonce( 'meliconnect_unlink_single_listing_nonce' ),
			'meliconnect_save_template_data_nonce'    => wp_create_nonce( 'meliconnect_save_template_data_nonce' ),
            'meliconnect_clean_export_errors_nonce'   => wp_create_nonce( 'meliconnect_clean_export_errors_nonce' ),
            'meliconnect_get_export_error_nonce'      => wp_create_nonce( 'meliconnect_get_export_error_nonce' ),
            'meliconnect_get_variation_listings_nonce'       => wp_create_nonce( 'meliconnect_get_variation_listings_nonce' ),
            'meliconnect_get_variation_json_sent_nonce'      => wp_create_nonce( 'meliconnect_get_variation_json_sent_nonce' ),
            'meliconnect_get_family_children_nonce'          => wp_create_nonce( 'meliconnect_get_family_children_nonce' ),
            'meliconnect_remove_template_nonce'              => wp_create_nonce( 'meliconnect_remove_template_nonce' ),
            'meliconnect_search_category_nonce'              => wp_create_nonce( 'meliconnect_search_category_nonce' ),
            'meliconnect_reset_seller_nonce'                 => wp_create_nonce( 'meliconnect_reset_seller_nonce' ),
            
			'current_category_id'                     => isset( $form_values['category_id'] ) ? $form_values['category_id'] : '',
			'woo_product_id'                          => isset( $woo_product_id ) ? $woo_product_id : '',

            'meliconnect_notifications_nonce'                => wp_create_nonce( 'meliconnect_notifications_nonce' ),

            'fill_products_nonce' => wp_create_nonce('fill_products_nonce'),

            // Massive export fill table button
            'sync_products_title' => __('Sync products?', 'meliconnect'),
            'sync_products_text'  => __('This will update the products table.', 'meliconnect'),

            'processing' => __('Processing...', 'meliconnect'),
            'please_wait' => __('Please wait...', 'meliconnect'),

            'success' => __('Success', 'meliconnect'),
            'error'   => __('Error', 'meliconnect'),

            'products_synced' => __('Products synchronized successfully', 'meliconnect'),

            'confirm' => __('Confirm', 'meliconnect'),
            'cancel'  => __('Cancel', 'meliconnect'),

            'meliconnect_sync_nonce' => wp_create_nonce( 'meliconnect_sync_nonce' ),


		);
	}

	public static function localizeScript( $script_handle ) {
		wp_localize_script( $script_handle, 'meliconnect_translations', self::getTranslations() );
	}
}
