<?php

namespace Meliconnect\Meliconnect\Core;

if (! defined('ABSPATH')) {
    exit; // Exit if accessed directly
}


use Meliconnect\Meliconnect\Core\Controllers\SettingController;
use Meliconnect\Meliconnect\Core\Controllers\TemplateController;
use Meliconnect\Meliconnect\Core\Helpers\Helper;
use Meliconnect\Meliconnect\Core\Services\CategoryService;
use Meliconnect\Meliconnect\Core\Services\ProductEdit;
use Meliconnect\Meliconnect\Core\Services\SizeChartService;
use Meliconnect\Meliconnect\Modules\Exporter\Controllers\ExportController;
use Meliconnect\Meliconnect\Modules\Importer\Controllers\ImportController;

class AjaxManager
{

    public function __construct()
    {

        /* Settings Ajax */
        add_action('wp_ajax_meliconnect_settings_get_general_html', array(SettingController::class, 'handleSettingsGetGeneralHtml')); // ajax_settings_nonce
        add_action('wp_ajax_meliconnect_settings_get_export_html', array(SettingController::class, 'handleSettingsGetExportHtml')); // ajax_settings_nonce
        add_action('wp_ajax_meliconnect_settings_get_import_html', array(SettingController::class, 'handleSettingsGetImportHtml')); // ajax_settings_nonce
        add_action('wp_ajax_meliconnect_settings_get_sync_html', array(SettingController::class, 'handleSettingsGetSyncHtml')); // ajax_settings_nonce
        add_action('wp_ajax_meliconnect_settings_get_mlEvents_html', [SettingController::class, 'handleSettingsGetMlEventsHtml']); // ajax_settings_nonce

        add_action('wp_ajax_meliconnect_save_general_settings', array(SettingController::class, 'handleSaveGeneralSettings')); // ajax_settings_nonce
        add_action('wp_ajax_meliconnect_save_export_settings', array(SettingController::class, 'handleSaveExportSettings')); // ajax_settings_nonce
        add_action('wp_ajax_meliconnect_save_import_settings', array(SettingController::class, 'handleSaveImportSettings')); // ajax_settings_nonce
        add_action('wp_ajax_meliconnect_save_sync_settings', array(SettingController::class, 'handleSaveSyncSettings')); // ajax_settings_nonce
        add_action('wp_ajax_meliconnect_save_mlEvents_settings', [SettingController::class, 'handleSaveMlEventsSettings']); // ajax_settings_nonce
        add_action('wp_ajax_meliconnect_settings_get_sizeGuide_html', [SettingController::class, 'handleSettingsGetSizeGuideHtml']); // ajax_settings_nonce
        add_action('wp_ajax_meliconnect_save_sizeGuide_settings', [SettingController::class, 'handleSaveSizeGuideSettings']); // ajax_settings_nonce

        /* Templates page */
        add_action('wp_ajax_meliconnect_templates_search_categories', [TemplateController::class, 'handleSearchCategories']); // ajax_settings_nonce
        add_action('wp_ajax_meliconnect_templates_get_attributes_form', [TemplateController::class, 'handleGetAttributesForm']); // ajax_settings_nonce
        add_action('wp_ajax_meliconnect_templates_save', [TemplateController::class, 'handleSaveTemplate']); // ajax_settings_nonce
        add_action('wp_ajax_meliconnect_templates_delete', [TemplateController::class, 'handleDeleteTemplate']); // ajax_settings_nonce
        add_action('wp_ajax_meliconnect_templates_merge', [TemplateController::class, 'handleMergeTemplates']); // ajax_settings_nonce

        /* Import Ajax */
        add_action('wp_ajax_meliconnect_get_meli_user_listings', array(ImportController::class, 'handleGetMeliUserListings')); // get_meli_user_listings_nonce
        add_action('wp_ajax_meliconnect_reset_user_listings', array(ImportController::class, 'handleResetMeliUserListings')); // reset_listings_nonce
        //add_action( 'wp_ajax_meliconnect_init_import_process', array( ImportController::class, 'handleInitImportProcess' ) );// init_import_process_nonce

        add_action('wp_ajax_meliconnect_process_action_import', array(ImportController::class, 'handleProcessActionImport')); // process_action_nonce

        add_action('wp_ajax_meliconnect_cancel_custom_import', array(ImportController::class, 'handleCancelCustomImport')); // cancel_custom_import_nonce
        add_action('wp_ajax_meliconnect_cancel_finished_processes', array(ImportController::class, 'handleCancelFinishedProcesses')); // cancel_finished_processes_nonce
        //add_action( 'wp_ajax_meliconnect_bulk_import_action', array( ImportController::class, 'handleBulkImportAction' ) );// import_bulk_action_nonce

        add_action('wp_ajax_meliconnect_desvinculate_woo_product', array(ImportController::class, 'handleDesvinculateWooProduct')); // desvinculate_product_nonce
        add_action('wp_ajax_meliconnect_match_listings_with_products', array(ImportController::class, 'handleMatchListingsWithProducts')); // match_listings_with_products_nonce
        add_action('wp_ajax_meliconnect_clear_matches', array(ImportController::class, 'handleClearMatches')); // clear_all_matches_nonce
        add_action('wp_ajax_meliconnect_get_match_available_products', array(ImportController::class, 'handleGetMatchAvailableProducts')); // get_match_available_products_nonce
        add_action('wp_ajax_meliconnect_apply_match', array(ImportController::class, 'handleApplyMatch')); // apply_match_nonce
        add_action('wp_ajax_meliconnect_clear_selected_products_match', array(ImportController::class, 'handleClearSelectedProductsMatch')); // get_match_available_products_nonce
        add_action('wp_ajax_meliconnect_get_family_children', array(ImportController::class, 'handleGetFamilyChildren')); // meliconnect_get_family_children_nonce 

        /* Export Ajax */
        add_action('wp_ajax_meliconnect_bulk_export_action', array(ExportController::class, 'handleBulkExportAction')); // export_bulk_action_nonce
        add_action('wp_ajax_meliconnect_bulk_create_templates', array(ExportController::class, 'handleBulkCreateTemplates')); // export_bulk_action_nonce
        add_action('wp_ajax_meliconnect_get_filtered_export_product_ids', array(ExportController::class, 'handleGetFilteredExportProductIds')); // export_bulk_action_nonce
        add_action('wp_ajax_meliconnect_cancel_custom_export', array(ExportController::class, 'handleCancelCustomExport')); // cancel_custom_export_nonce
        add_action('wp_ajax_meliconnect_desvinculate_listing', array(ExportController::class, 'handleDesvinculateListing')); // desvinculate_product_nonce
        add_action('wp_ajax_meliconnect_clean_custom_export_process', array(ExportController::class, 'handleCleanCustomExportProcess')); // clean_custom_export_nonce
        /* add_action( 'wp_ajax_meliconnect_fill_products', array( ExportController::class, 'handleFillExportProductsTable' )); */
        add_action('wp_ajax_meliconnect_fill_products_step', array(ExportController::class, 'handleFillProductsStep'));
        add_action('wp_ajax_meliconnect_save_default_seller', array(ExportController::class, 'handleSaveDefaultSeller'));
        add_action('wp_ajax_meliconnect_get_export_error_html', array(ExportController::class, 'handleGetExportErrorHtml'));
        add_action('wp_ajax_meliconnect_get_variation_json_sent', array(ExportController::class, 'handleGetVariationJsonSent'));
        //meliconnect_get_variation_listings
        add_action('wp_ajax_meliconnect_get_variation_listings', array(ExportController::class, 'handleGetVariationListings'));

        /* Product Edit Ajax */
        add_action('wp_ajax_meliconnect_load_meli_categories', array(CategoryService::class, 'handleLoadMeliCategories')); // meliconnect_load_meli_categories_nonce
        add_action('wp_ajax_meliconnect_update_meli_category', array(CategoryService::class, 'handleUpdateMeliCategory')); // meliconnect_update_meli_category_nonce
        add_action('wp_ajax_meliconnect_remove_category_from_template', array(CategoryService::class, 'handleRemoveCategoryFromTemplate')); // meliconnect_remove_template_nonce
        add_action('wp_ajax_meliconnect_search_category',array(CategoryService::class,'handleSearchCategory'));//meliconnect_search_category_nonce

        add_action('wp_ajax_meliconnect_import_single_listing', array(ProductEdit::class, 'handleImportSingleListing')); // meliconnect_import_single_listing_nonce
        add_action('wp_ajax_meliconnect_export_single_listing', array(ProductEdit::class, 'handleExportSingleListing')); // meliconnect_export_single_listing_nonce
        add_action('wp_ajax_meliconnect_unlink_single_listing', array(ProductEdit::class, 'handleUnlinkSingleListing')); // meliconnect_unlink_single_listing_nonce
        add_action('wp_ajax_meliconnect_save_template_data', array(ProductEdit::class, 'handleSaveTemplateData')); // meliconnect_save_template_data_nonce
        add_action('wp_ajax_meliconnect_clean_export_errors', array(ProductEdit::class, 'handleCleanExportErrors')); //meliconnect_clean_export_errors_nonce

        add_action('wp_ajax_meliconnect_get_size_guide_requirements', array(ProductEdit::class, 'handleGetSizeGuideRequirements'));
        add_action('wp_ajax_meliconnect_save_size_chart', array(SizeChartService::class, 'handleSaveSizeChart'));
        
        add_action('wp_ajax_meliconnect_reset_seller', array(CategoryService::class, 'handleResetSeller'));//meliconnect_reset_seller_nonce

        /* Processes */
        add_action('wp_ajax_meliconnect_get_process_progress', array(ImportController::class, 'handleImportProcess')); // get_process_progress_nonce

        /* Notifications */
        add_action('wp_ajax_meliconnect_dismiss_message', array(Helper::class, 'handleDismissNotifications')); // ajax_settings_nonce

        /* Sync dashboard */
        add_action('wp_ajax_meliconnect_get_sync_items', array(SyncDashboard::class, 'ajaxGetItems'));
        add_action('wp_ajax_meliconnect_get_sync_logs', array(SyncDashboard::class, 'ajaxGetSyncLogs'));
        add_action('wp_ajax_meliconnect_update_item', array(SyncDashboard::class, 'ajaxUpdateItem'));
        add_action('wp_ajax_meliconnect_seed_sync_table', array(SyncDashboard::class, 'ajaxSeedSyncTable'));

        add_action('wp_ajax_meliconnect_clean_logs', array(SyncDashboard::class, 'ajaxCleanLogs'));

        add_action('wp_ajax_meliconnect_dismiss_pending_notice', function () {

            update_option(
                'meliconnect_dismiss_pending_connections',
                1
            );

            wp_send_json_success();
        });
    }
}
