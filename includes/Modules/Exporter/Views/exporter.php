<?php

if (! defined('ABSPATH')) {
    exit; // Exit if accessed directly
}


use Meliconnect\Meliconnect\Core\Helpers\Helper;
use Meliconnect\Meliconnect\Modules\Exporter\Controllers\ExportController;

$exportController = new ExportController();
$data             = $exportController->getData();


$headerTitle = esc_html__('Exporter', 'meliconnect');

$syncOptions = \Meliconnect\Meliconnect\Core\Helpers\Helper::getMeliconnectOptions('sync');

$autoSyncEnabled = ($syncOptions['meliconnect_sync_enable_auto_sync'] ?? 'false') === 'true';

$onProductChanges = ($syncOptions['meliconnect_sync_on_product_changes'] ?? 'false') === 'true';

$settings_url = admin_url('admin.php?page=meliconnect-settings#synchronization');

$hide_sync_notice = get_option('meliconnect_hide_sync_notice', false);

require MELICONNECT_PLUGIN_ROOT . 'includes/Core/Views/Partials/header.php';

?>
<!-- START MCSYNCAPP -->
<div id="meliconnect-page-exporter-main" class="meliconnect-app">
    <div class="meliconnect-main">
        <div class="meliconnect-container">

            <div id="meliconnect-exporter-container" class="meliconnect-container meliconnect-exporter-container meliconnect-overflow-x">

                <?php if (! empty($data['sellers_exceeding_limit'])) : ?>
                    <div class="meliconnect-notification meliconnect-is-warning meliconnect-is-light">
                        <button class="meliconnect-delete"></button>
                        <p>
                            <i class="fas fa-exclamation-triangle"></i>
                            <?php
                            printf(
                                'Sellers <strong>%s</strong> have exceeded their sync limit. <a href="https://www.meliconnect.com/" target="_blank"><strong>  Upgrade your plan to enable new exports. </strong></a>',
                                implode(', ', $data['sellers_exceeding_limit'])
                            );
                            ?>
                        </p>
                    </div>
                <?php endif; ?>

                <?php if ($autoSyncEnabled && $onProductChanges && ! $hide_sync_notice) : ?>
                    <div class="meliconnect-notification meliconnect-is-info meliconnect-is-light">
                        <button class="meliconnect-delete"></button>
                        <p>
                            <i class="fas fa-sync-alt"></i>
                            <strong><?php esc_html_e('Automatic synchronization is active.', 'meliconnect'); ?></strong>
                        <p><?php esc_html_e('If a MercadoLibre listing is canceled due to MercadoLibre policies during export, the WooCommerce product may be automatically updated based on your sync settings.', 'meliconnect'); ?></p>

                        <a href="<?php echo esc_url($settings_url); ?>" target="_blank" class="meliconnect-button meliconnect-is-small meliconnect-ml-2">
                            <span class="meliconnect-icon">
                                <i class="fas fa-cog"></i>
                            </span>
                            <span><?php esc_html_e('View sync settings', 'meliconnect'); ?></span>
                        </a>
                        </p>
                    </div>
                <?php endif; ?>
                <?php if (isset($data['export_process_data']->status) && $data['export_process_data']->status == 'processing') { ?>
                    <div id="meliconnect-process-in-progress" class="meliconnect-box">
                        <div class="meliconnect-columns meliconnect-is-align-items-center">
                            <!-- Progreso del proceso -->
                            <div class="meliconnect-column meliconnect-is-6">
                                <input type="hidden" id="meliconnect-process-id-hidden" name="process_id" value="<?php echo esc_attr($data['export_process_data']->process_id ?? 0); ?>">
                                <label class="meliconnect-label" id="meliconnect-process-text-title"><?php esc_html_e('Exporting is in progress', 'meliconnect'); ?></label>
                                <progress id="meliconnect-process-progress-bar" class="progress meliconnect-is-info meliconnect-mb-2" value="0" max="100">0%</progress>
                                <p><?php esc_html_e('Progress:', 'meliconnect'); ?><span id="meliconnect-process-progress">0%</span> </p>


                                <div class="meliconnect-buttons meliconnect-mt-4">
                                    <button id="meliconnect-exporter-cancel-process" data-process-id="<?php echo esc_attr($data['export_process_data']->process_id ?? 0); ?>" class="meliconnect-button meliconnect-is-danger">
                                        <span class="meliconnect-icon">
                                            <i class="fas fa-trash"></i>
                                        </span>
                                        <span><?php esc_html_e('Cancel', 'meliconnect'); ?></span>
                                    </button>
                                </div>
                            </div>

                            <div style="display: flex;">
                                <div style="flex: 1;height: 100px; background-color: #f4f5f8"></div>
                                <div class="divider meliconnect-is-vertical"> >> </div>
                                <div style="flex: 1;height: 100px; background-color: #f4f5f8"></div>
                            </div>

                            <!-- Información del proceso -->
                            <div class="meliconnect-column meliconnect-is-6">
                                <div class="meliconnect-columns">
                                    <div class="meliconnect-column meliconnect-is-6">
                                        <div class="content">
                                            <p><strong><?php esc_html_e('Executed:', 'meliconnect'); ?></strong><span id="meliconnect-process-executed"><?php echo esc_html($data['export_process_data']->executed ?? 0); ?></span> </p>
                                            <p><strong><?php esc_html_e('Total:', 'meliconnect'); ?></strong><span id="meliconnect-process-total"><?php echo esc_html($data['export_process_data']->total ?? 0); ?></span></p>
                                        </div>
                                    </div>
                                    <div class="meliconnect-column meliconnect-is-6">
                                        <div class="content">
                                            <p><strong><?php esc_html_e('Success:', 'meliconnect'); ?></strong><span id="meliconnect-process-total-success"> <?php echo esc_html($data['export_process_data']->total_success ?? 0); ?></span></p>
                                            <p><strong><?php esc_html_e('Fails:', 'meliconnect'); ?></strong><span id="meliconnect-process-total-fails"> <?php echo esc_html($data['export_process_data']->total_fails ?? 0); ?></span></p>
                                        </div>
                                    </div>
                                </div>
                                <div class="meliconnect-columns">
                                    <div class="meliconnect-column meliconnect-is-12">
                                        <p><strong><?php esc_html_e('Execution Time:', 'meliconnect'); ?></strong><span id="meliconnect-process-execution-time"> <?php echo esc_html($data['execution_time']); ?> </span> </p>
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div>
                <?php } elseif (isset($data['export_process_finished']->status) && $data['export_process_finished']->status == 'finished') { ?>
                    <div id="meliconnect-process-finished" class="meliconnect-box">
                        <div class="meliconnect-columns meliconnect-is-align-items-center">
                            <!-- Progreso del proceso -->
                            <div class="meliconnect-column meliconnect-is-6">
                                <label class="meliconnect-label" id="meliconnect-process-text-title"><?php esc_html_e('Exporting finished', 'meliconnect'); ?></label>

                                <div class="meliconnect-buttons meliconnect-mt-4">
                                    <button id="meliconnect-exporter-view-logs" class="meliconnect-button meliconnect-is-danger">
                                        <span class="meliconnect-icon">
                                            <i class="fas fa-solid fa-eye"></i>
                                        </span>
                                        <span><?php esc_html_e('View log details', 'meliconnect'); ?></span>
                                    </button>
                                    <button id="meliconnect-strat-new-export" data-process-id="<?php echo esc_attr($data['export_process_finished']->process_id ?? 0); ?>" class="meliconnect-button">
                                        <span class="meliconnect-icon">
                                            <i class="fas fa-play"></i>
                                        </span>
                                        <span><?php esc_html_e('Start new export', 'meliconnect'); ?></span>
                                    </button>
                                </div>
                            </div>

                            <div style="display: flex;">
                                <div style="flex: 1;height: 100px; background-color: #f4f5f8"></div>
                                <div class="divider meliconnect-is-vertical"> >> </div>
                                <div style="flex: 1;height: 100px; background-color: #f4f5f8"></div>
                            </div>

                            <!-- Información del proceso -->
                            <div class="meliconnect-column meliconnect-is-6">

                                <div class="meliconnect-content">
                                    <p><strong><?php esc_html_e('Success:', 'meliconnect'); ?></strong><span id="meliconnect-process-total-success"> <?php echo esc_html($data['export_process_finished']->total_success ?? 0); ?></span></p>
                                    <p><strong><?php esc_html_e('Fails:', 'meliconnect'); ?></strong><span id="meliconnect-process-total-fails"> <?php echo esc_html($data['export_process_finished']->total_fails ?? 0); ?></span></p>
                                </div>

                            </div>
                        </div>

                    </div>
                <?php } ?>


                <div id="meliconnect-exporter-table" class="meliconnect-card meliconnect-p-4">
                    <?php if (isset($data['export_process_data']->status) && $data['export_process_data']->status == 'processing') { ?>
                        <div id="meliconnect-export-table-overlay" class="active"></div>
                    <?php } ?>

                    <div class="meliconnect-columns">
                        <div class="meliconnect-column meliconnect-is-12">
                            <h2><?php esc_html_e('Woocommerce Products', 'meliconnect'); ?></h2>
                        </div>
                    </div>
                    <div class="meliconnect-columns">
                        <div class="meliconnect-column meliconnect-is-12">
                            <div class="meliconnect-columns">

                                <div class="meliconnect-column meliconnect-is-9">
                                    <div class="meliconnect-field">
                                        <label class="meliconnect-label">
                                            <?php esc_html_e('Default Seller for New Listings', 'meliconnect'); ?>
                                        </label>

                                        <?php
                                        $selectName = 'meliconnect_default_seller_id';
                                        $selected   = get_option('meliconnect_default_seller_id', '');
                                        include MELICONNECT_PLUGIN_ROOT . 'includes/Core/Views/Partials/meliconnect_sellers_select.php';
                                        ?>
                                    </div>
                                </div>
                                <div class="meliconnect-column meliconnect-is-2">
                                    <button
                                        type="button"
                                        id="meliconnect-fill-products-button"
                                        class="meliconnect-button meliconnect-is-primary">
                                        <span class="meliconnect-icon meliconnect-is-small">
                                            <i class="fas fa-sync-alt"></i>
                                        </span>
                                        <span> <?php esc_html_e('Refresh Table', 'meliconnect'); ?> </span>
                                    </button>

                                </div>
                            </div>
                            <div class="alignleft actions meliconnect-mt-4">
                                <!-- Filtros -->
                                <form method="get">
                                    <input type="hidden" name="page" value="meliconnect-exporter">
                                    <div class="actions-filter">
                                        <div class="meliconnect-columns">
                                            <div class="meliconnect-column">
                                                <?php
                                                // phpcs:disable WordPress.Security.NonceVerification.Recommended -- Solo lectura de parámetros de URL.
                                                $search_value                 = isset($_GET['search']) ? sanitize_text_field(wp_unslash($_GET['search'])) : '';
                                                $selected_product_vinculation = isset($_GET['product_vinculation_filter']) ? sanitize_text_field(wp_unslash($_GET['product_vinculation_filter'])) : '';
                                                $selected_product_type        = isset($_GET['product_type_filter']) ? sanitize_text_field(wp_unslash($_GET['product_type_filter'])) : '';
                                                $per_page                     = isset($_REQUEST['export_products_per_page']) ? absint(wp_unslash($_REQUEST['export_products_per_page'])) : 10;
                                                $selected_category_template   = isset($_GET['meli_category_filter']) ? absint(wp_unslash($_GET['meli_category_filter'])) : 0;
                                                // phpcs:enable WordPress.Security.NonceVerification.Recommended

                                                $category_templates = Meliconnect\Meliconnect\Core\Models\SharedTemplate::all();
                                                $category_sellers   = array_unique(array_column($category_templates, 'seller_meli_id'));
                                                $category_nicknames = array();

                                                foreach ((array) Meliconnect\Meliconnect\Core\Models\UserConnection::getConnectedUsers() as $category_seller) {
                                                    $category_nicknames[$category_seller->user_id] = $category_seller->nickname;
                                                }

                                                // Los productos de la categoría que falten en la tabla del exportador.
                                                if ($selected_category_template) {
                                                    Meliconnect\Meliconnect\Modules\Exporter\Services\ExportProductsTable::sync_category_filter_products($selected_category_template);
                                                }
                                                ?>

                                                <div class="meliconnect-field meliconnect-has-addons">
                                                    <div class="meliconnect-control">
                                                        <input id="user-search-input" class="meliconnect-input" type="search" placeholder="<?php esc_html_e('Search By Name, SKU, Meli listing id ...', 'meliconnect'); ?>" name="search" value="<?php echo esc_attr($search_value); ?>">
                                                    </div>

                                                    <div class="meliconnect-control meliconnect-is-expanded">
                                                        <div class="meliconnect-select meliconnect-is-fullwidth">
                                                            <select class="meliconnect-select" name="product_vinculation_filter">
                                                                <option value=""><?php esc_html_e('All Vinculations', 'meliconnect'); ?></option>
                                                                <option value="yes_product" <?php selected($selected_product_vinculation, 'yes_product'); ?>><?php esc_html_e('With Vinculated Product', 'meliconnect'); ?></option>
                                                                <option value="no_product" <?php selected($selected_product_vinculation, 'no_product'); ?>><?php esc_html_e('Without Vinculated Product', 'meliconnect'); ?></option>
                                                                <option value="yes_template" <?php selected($selected_product_vinculation, 'yes_template'); ?>><?php esc_html_e('With Vinculated Template', 'meliconnect'); ?></option>
                                                                <option value="no_template" <?php selected($selected_product_vinculation, 'no_template'); ?>><?php esc_html_e('Without Vinculated Template', 'meliconnect'); ?></option> -->
                                                            </select>
                                                        </div>
                                                    </div>


                                                    <div class="meliconnect-control meliconnect-is-expanded">
                                                        <div class="meliconnect-select meliconnect-is-fullwidth">
                                                            <select class="meliconnect-select" name="product_type_filter">
                                                                <option value=""><?php esc_html_e('All Types', 'meliconnect'); ?></option>
                                                                <option value="simple" <?php selected($selected_product_type, 'simple'); ?>><?php esc_html_e('Simple Products', 'meliconnect'); ?></option>
                                                                <option value="variable" <?php selected($selected_product_type, 'variable'); ?>><?php esc_html_e('Variable Products', 'meliconnect'); ?></option>
                                                            </select>
                                                        </div>
                                                    </div>

                                                    <?php if (! empty($category_templates)) : ?>
                                                        <div class="meliconnect-control meliconnect-is-expanded">
                                                            <div class="meliconnect-select meliconnect-is-fullwidth">
                                                                <select class="meliconnect-select" name="meli_category_filter" title="<?php esc_attr_e('Mercado Libre category of the template', 'meliconnect'); ?>">
                                                                    <option value=""><?php esc_html_e('All ML Categories', 'meliconnect'); ?></option>
                                                                    <?php foreach ($category_templates as $category_template) : ?>
                                                                        <?php
                                                                        $category_label = ($category_template['category_name'] ?: $category_template['name']) . ' (' . $category_template['category_id'] . ')';

                                                                        if (count($category_sellers) > 1) {
                                                                            $category_label .= ' - ' . ($category_nicknames[$category_template['seller_meli_id']] ?? $category_template['seller_meli_id']);
                                                                        }
                                                                        ?>
                                                                        <option value="<?php echo esc_attr($category_template['id']); ?>" title="<?php echo esc_attr($category_template['category_path']); ?>" <?php selected($selected_category_template, (int) $category_template['id']); ?>>
                                                                            <?php echo esc_html($category_label); ?>
                                                                        </option>
                                                                    <?php endforeach; ?>
                                                                </select>
                                                            </div>
                                                        </div>
                                                    <?php endif; ?>

                                                    <div class="meliconnect-control meliconnect-is-expanded">
                                                        <div class="meliconnect-select meliconnect-is-fullwidth">
                                                            <select class="meliconnect-select" name="export_products_per_page">
                                                                <option value="5" <?php selected($per_page, 5); ?>>5</option>
                                                                <option value="10" <?php selected($per_page, 10); ?>>10</option>
                                                                <option value="20" <?php selected($per_page, 20); ?>>20</option>
                                                                <option value="50" <?php selected($per_page, 50); ?>>50</option>
                                                                <option value="-1" <?php selected($per_page, -1); ?>><?php esc_html_e('All', 'meliconnect'); ?></option>
                                                            </select>
                                                        </div>
                                                    </div>


                                                    <div class="meliconnect-control">
                                                        <p class="meliconnect-buttons meliconnect-has-addons">
                                                            <!-- <?php submit_button(esc_html__('Filter', 'meliconnect'), 'meliconnect-button ', 'filter_action', false); ?> -->
                                                            <button type="submit" class="meliconnect-button ">
                                                                <span class="meliconnect-icon meliconnect-is-small">
                                                                    <i class="fas fa-search"></i>
                                                                </span>
                                                            </button>
                                                            <button type="button" class="meliconnect-button " onclick="window.location.href='?page=meliconnect-exporter';">
                                                                <span class="meliconnect-icon meliconnect-is-small">
                                                                    <i class="fas fa-sync"></i>
                                                                </span>
                                                            </button>
                                                        </p>
                                                    </div>
                                                </div>
                                            </div>

                                        </div>

                                    </div>
                                </form>

                                <form id="meliconnect-export-bulk-actions-form" method="post">
                                    <input type="hidden" name="meli-listings-ids-checked" id="meli-listings-ids-checked" value="">
                                    <div class="actions-bulk mb-4">
                                        <div class="meliconnect-columns">
                                            <div class="meliconnect-column meliconnect-select meliconnect-is-3">
                                                <select name="action-to-do" id="action-to-do">
                                                    <option value="-1"><?php esc_html_e('Bulk Actions', 'meliconnect'); ?></option>
                                                    <option value="export-selected"><?php esc_html_e('Export Selected', 'meliconnect'); ?></option>
                                                    <option value="create-templates"><?php esc_html_e('Create template (category by product name)', 'meliconnect'); ?></option>
                                                    <!-- <option value="match-items-products-by-name"><?php esc_html_e('Match selected with listings by name', 'meliconnect'); ?></option>
													<option value="match-items-products-by-sku"><?php esc_html_e('Match selected with listings by sku', 'meliconnect'); ?></option>
													<option value="match-items-products-by-sku"><?php esc_html_e('Unmatch selected', 'meliconnect'); ?></option>
													<option value="match-items-products-by-sku"><?php esc_html_e('Match selected with listings by gtin', 'meliconnect'); ?></option> -->
                                                    <option value="desvinculate-products"><?php esc_html_e('Desvinculate selected with listings', 'meliconnect'); ?></option>
                                                    <option value="desvinculate-products-and-pause"><?php esc_html_e('Desvinculate selected and pause in meli', 'meliconnect'); ?></option>
                                                    <option value="desvinculate-products-and-delete"><?php esc_html_e('Desvinculate selected and clouse in meli', 'meliconnect'); ?></option>
                                                </select>

                                            </div>

                                            <div class="meliconnect-column meliconnect-is-2">
                                                <input type="submit" name="meliconnect-export-bulk-actions" id="meliconnect-export-bulk-actions" class=" meliconnect-button  meliconnect-is-primary" value="<?php esc_html_e('Apply', 'meliconnect'); ?>">
                                            </div>
                                            <div class="meliconnect-column meliconnect-is-narrow">
                                                <?php $total_filtered_products = (int) Meliconnect\Meliconnect\Modules\Exporter\Services\ExportProductsTable::record_count(); ?>
                                                <div class="meliconnect-buttons meliconnect-has-addons">
                                                    <button type="button" id="meliconnect-select-all-filtered" class="meliconnect-button" data-total="<?php echo esc_attr($total_filtered_products); ?>" <?php disabled($total_filtered_products, 0); ?>>
                                                        <span class="meliconnect-icon meliconnect-is-small"><i class="fas fa-check-double"></i></span>
                                                        <span><?php esc_html_e('Select all', 'meliconnect'); ?> (<?php echo esc_html($total_filtered_products); ?>)</span>
                                                    </button>
                                                    <button type="button" id="meliconnect-deselect-all" class="meliconnect-button" disabled>
                                                        <span class="meliconnect-icon meliconnect-is-small"><i class="fas fa-times"></i></span>
                                                        <span><?php esc_html_e('Deselect all', 'meliconnect'); ?></span>
                                                    </button>
                                                </div>
                                            </div>
                                            <div class="meliconnect-column meliconnect-is-narrow meliconnect-export-selected-items-tag-column" style="display:none">
                                                <div style="display:flex;align-items:center;height:2.5em;">
                                                    <span class="meliconnect-tag meliconnect-is-success meliconnect-is-light meliconnect-is-medium">
                                                        <span id="selected-items-count"></span>&nbsp;<?php esc_html_e('Items selected', 'meliconnect'); ?>
                                                    </span>
                                                </div>
                                            </div>

                                        </div>
                                    </div>
                                </form>


                            </div>



                            <?php

                            $exportProductsTable = new Meliconnect\Meliconnect\Modules\Exporter\Services\ExportProductsTable();
                            $exportProductsTable->prepare_items();
                            $exportProductsTable->display();
                            ?>

                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>

    <?php require MELICONNECT_PLUGIN_ROOT . 'includes/Core/Views/Partials/footer.php'; ?>
</div>
<!-- END MCSYNCAPP -->