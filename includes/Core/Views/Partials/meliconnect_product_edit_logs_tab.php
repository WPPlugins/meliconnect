<?php
if (! defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

use Meliconnect\Meliconnect\Core\Helpers\Helper;

?>
<div id="meliconnect_logs_product_data" class="panel wc-metaboxes-wrapper hidden" style="display: block;">
    <div class="meliconnect-container meliconnect-m-4">
        <!-- <?php if (empty($item_export_error) && empty($description_export_error)) : ?>
            <p class="meliconnect-is-size-5 meliconnect-m-2 meliconnect-has-text-success"><?php esc_html_e('Last export was successful', 'meliconnect'); ?></p>
        <?php endif; ?> -->

        <!-- <?php if ($last_export_time != '') : ?>
            <p class="meliconnect-is-size-5 meliconnect-m-2"><?php esc_html_e('Last export time: ', 'meliconnect'); ?> <?php echo esc_html($last_export_time); ?></p>
        <?php endif; ?>
 -->
        <?php if ($export_error_time != '') : ?>
            <p class="meliconnect-is-size-5 meliconnect-m-2"><?php esc_html_e('Last time error: ', 'meliconnect'); ?> <?php echo esc_html($export_error_time); ?></p>
        <?php endif; ?>
        <div class="wc-metaboxes meliconnect-mt-2">

            <div class="meliconnect_log_container wc-metabox postbox open">
                <h3>
                    <div class="handlediv" aria-expanded="true"></div>
                    <div class="tips sort"></div>
                    <strong class="log_name meliconnect-is-size-6">
                        <?php esc_html_e('Export Errors', 'meliconnect'); ?>
                    </strong>
                </h3>

                <div class="woocommerce_log_data wc-metabox-content hidden" style="display:block;">

                    <?php
                    Helper::load_partial(
                        'includes/Modules/Exporter/Views/Partials/meliconnect_export_error_modal_content.php',
                        [
                            'data' => [
                                'error'          => $error,
                                'woo_product_id' => $woo_product_id,
                            ]
                        ],
                        false
                    );
                    ?>

                </div>
            </div>


        </div>
        <div class="meliconnect_log_container wc-metabox postbox   closed open">
            <h3 class="">
                <div class="handlediv" aria-expanded="true"></div>
                <div class="tips sort"></div>
                <strong class="log_name meliconnect-is-size-6"><?php esc_html_e('Last JSON sent to HUB', 'meliconnect'); ?></strong>
            </h3>
            <div class="woocommerce_log_data wc-metabox-content hidden" style="display: block;">
                <button type="button" style="position:absolute;right:20px;" class="meliconnect-button meliconnect-is-link meliconnect-m-2 meliconnect-is-small" id="copy-last-json-button">
                    <?php esc_html_e('Copy to clipboard', 'meliconnect'); ?>
                </button>
                <pre id="meliconnect-json-to-copy"><?php echo wp_json_encode($last_json_sent, JSON_PRETTY_PRINT); ?></pre>
            </div>
        </div>
        <div class="meliconnect_log_container wc-metabox postbox closed open">
            <h3>
                <div class="handlediv" aria-expanded="true"></div>
                <div class="tips sort"></div>
                <strong class="log_name meliconnect-is-size-6">
                    <?php esc_html_e('Last JSON sent to Mercado Libre', 'meliconnect'); ?>
                </strong>
            </h3>

            <div class="woocommerce_log_data wc-metabox-content hidden" style="display:block;">
                <button
                    type="button"
                    style="position:absolute;right:20px;"
                    class="meliconnect-button meliconnect-is-link meliconnect-m-2 meliconnect-is-small"
                    id="copy-last-json-meli-button">

                    <?php esc_html_e('Copy to clipboard', 'meliconnect'); ?>
                </button>

                <pre id="meliconnect-json-to-copy-meli"><?php echo wp_json_encode($last_json_sent_to_meli, JSON_PRETTY_PRINT); ?></pre>
            </div>
        </div>
        <div class="meliconnect-mt-4">
            <button id="meliconnect_clean_export_errors_button" type="button" class="meliconnect-button meliconnect-is-primary "><?php esc_html_e('Clean Export Errors', 'meliconnect'); ?></button>
        </div>
    </div>





</div>