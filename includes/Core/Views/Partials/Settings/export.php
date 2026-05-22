<?php
if (! defined('ABSPATH')) {
    exit; // Exit if accessed directly
}
?>
<form id="meliconnect-export-settings-form">
    <input type="hidden" name="checkbox_fields" id="checkbox_fields" value="meliconnect_export_is_disabled,meliconnect_export_state_paused,meliconnect_export_state_closed, meliconnect_export_use_generic_attributes, meliconnect_export_generate_gtin">
    <section class="meliconnect-section">
        <div class="meliconnect-container">

            <div class="meliconnect-columns">
                <div class="meliconnect-column">
                    <h2 class="meliconnect-title meliconnect-is-5"><?php esc_html_e('Export', 'meliconnect'); ?></h2>
                    <div class="meliconnect-content">

                        <div class="mb-6">
                            <?php self::print_setting_checkbox('meliconnect_export_is_disabled', esc_html__('Disable Export', 'meliconnect'), $export_data['meliconnect_export_is_disabled'], 'true'); ?>
                        </div>

                        <?php if (isset($export_data['meliconnect_general_sync_type']) && $export_data['meliconnect_general_sync_type'] != 'export') : ?>
                            <div class="meliconnect-notification meliconnect-is-warning">
                                <?php esc_html_e('Exporting is disabled for automatic jobs in the general plugin settings. The current settings will only be applied to bulk or individual custom exports.', 'meliconnect'); ?>
                            </div>
                        <?php endif; ?>
                        <div id="meliconnect-export-settings-meliconnect-columns" class="meliconnect-columns">
                            <div id="export-setting-left-meliconnect-column" class="meliconnect-column">
                                <div class="meliconnect-columns">
                                    <div class="meliconnect-column">
                                        <h3 class="meliconnect-title meliconnect-is-6"><?php esc_html_e('Product Information', 'meliconnect'); ?></h3>
                                    </div>
                                </div>

                                <div id="meliconnect-export-product-info">
                                    <?php
                                    self::print_setting_select(
                                        'meliconnect_export_title',
                                        esc_html__('Title', 'meliconnect'),
                                        $export_data['meliconnect_export_title'],
                                        array(
                                            'always'    => esc_html__('Always', 'meliconnect'),
                                            'on_create' => esc_html__('On Create', 'meliconnect'),
                                        )
                                    );
                                    ?>

                                    <?php
                                    self::print_setting_select(
                                        'meliconnect_export_stock',
                                        esc_html__('Stock', 'meliconnect'),
                                        $export_data['meliconnect_export_stock'],
                                        array(
                                            'always'    => esc_html__('Always', 'meliconnect'),
                                            'on_create' => esc_html__('On Create', 'meliconnect'),
                                        )
                                    );
                                    ?>

                                    <?php
                                    self::print_setting_select(
                                        'meliconnect_export_price',
                                        esc_html__('Price', 'meliconnect'),
                                        $export_data['meliconnect_export_price'],
                                        array(
                                            'always'    => esc_html__('Always', 'meliconnect'),
                                            'on_create' => esc_html__('On Create', 'meliconnect'),
                                        )
                                    );
                                    ?>

                                    <?php self::print_setting_select('meliconnect_export_images', esc_html__('Images', 'meliconnect'), $export_data['meliconnect_export_images']); ?>

                                    <?php self::print_setting_select('meliconnect_export_sku', esc_html__('SKU', 'meliconnect'), $export_data['meliconnect_export_sku']); ?>

                                    <?php self::print_setting_select('meliconnect_export_product_attributes', esc_html__('Product Attributes', 'meliconnect'), $export_data['meliconnect_export_product_attributes']); ?>



                                    <?php self::print_setting_select('meliconnect_export_ml_status', esc_html__('Woo Status', 'meliconnect'), $export_data['meliconnect_export_ml_status']); ?>

                                    <hr>
                                    <?php self::print_setting_select('meliconnect_export_variations', esc_html__('Variations', 'meliconnect'), $export_data['meliconnect_export_variations']); ?>



                                    <?php
                                    self::print_setting_select(
                                        'meliconnect_export_invalid_variations_mode',
                                        esc_html__('Invalid variation handling', 'meliconnect'),
                                        isset($export_data['meliconnect_export_invalid_variations_mode']) ? $export_data['meliconnect_export_invalid_variations_mode'] : 'single',
                                        array(
                                            'single' => esc_html__('Export as single product (ignore variations)', 'meliconnect'),
                                            'split'  => esc_html__('Create one publication per variation', 'meliconnect'),
                                            'fail'   => esc_html__('Do not export (mark as error)', 'meliconnect'),
                                        )
                                    );
                                    ?>

                                    <div class="meliconnect-columns">
                                        <div class="meliconnect-column">
                                            <p>
                                                <?php esc_html_e('When WooCommerce variations are not supported by MercadoLibre category', 'meliconnect'); ?>
                                            </p>
                                        </div>
                                    </div>

                                    <hr>

                                    <?php self::print_setting_select('meliconnect_export_description', esc_html__('Description', 'meliconnect'), $export_data['meliconnect_export_description']); ?>

                                    <?php
                                    self::print_setting_select(
                                        'meliconnect_export_description_to',
                                        esc_html__('Use description:', 'meliconnect'),
                                        $export_data['meliconnect_export_description_to'],
                                        array(
                                            'description' => esc_html__('Long Description', 'meliconnect'),
                                            'short_description' => esc_html__('Short Description', 'meliconnect'),
                                        )
                                    );
                                    ?>
                                </div>
                            </div>
                            <div id="export-setting-right-meliconnect-column" class="meliconnect-column">
                                <div class="meliconnect-columns">
                                    <div class="meliconnect-column">
                                        <h3 class="meliconnect-title meliconnect-is-6"><?php esc_html_e('Actions', 'meliconnect'); ?></h3>
                                    </div>
                                </div>

                                <div class="meliconnect-columns meliconnect-mt-5">
                                    <div class="meliconnect-column meliconnect-is-4">
                                        <label for="meliconnect_export_type" class="meliconnect-label"><?php esc_html_e('Exporter Actions', 'meliconnect'); ?></label>
                                    </div>
                                    <div class="meliconnect-column meliconnect-is-8">
                                        <div class="meliconnect-select  meliconnect-is-fullwidth">
                                            <select name="meliconnect_export_type" id="meliconnect_export_type">
                                                <option value="onlyUpdate" <?php selected($export_data['meliconnect_export_type'], 'onlyUpdate'); ?>><?php esc_html_e('Update Products Only', 'meliconnect'); ?></option>
                                                <option value="createAndUpdate" <?php selected($export_data['meliconnect_export_type'], 'createAndUpdate'); ?>><?php esc_html_e('Create and Update Products', 'meliconnect'); ?></option>
                                            </select>
                                        </div>
                                    </div>
                                </div>

                                <div class="meliconnect-columns meliconnect-mt-5">
                                    <div class="meliconnect-column meliconnect-is-4">
                                        <label for="meliconnect_export_finalize_ml" class="meliconnect-label"><?php esc_html_e('When deleting the product', 'meliconnect'); ?></label>
                                    </div>
                                    <div class="meliconnect-column meliconnect-is-8">
                                        <div class="meliconnect-select meliconnect-is-fullwidth">
                                            <select name="meliconnect_export_finalize_ml" id="meliconnect_export_finalize_ml">
                                                <option value="none" <?php selected($export_data['meliconnect_export_finalize_ml'], 'none'); ?>><?php esc_html_e('Do nothing', 'meliconnect'); ?></option>
                                                <option value="pause" <?php selected($export_data['meliconnect_export_finalize_ml'], 'pause'); ?>><?php esc_html_e('Pause publication', 'meliconnect'); ?></option>
                                                <option value="delete" <?php selected($export_data['meliconnect_export_finalize_ml'], 'delete'); ?>><?php esc_html_e('Delete publication', 'meliconnect'); ?></option>
                                            </select>
                                        </div>
                                    </div>
                                </div>

                                <hr>

                                <?php self::print_setting_checkbox(
                                    'meliconnect_export_generate_gtin',
                                    esc_html__('Generate internal GTIN when product does not have one', 'meliconnect'),
                                    isset($export_data['meliconnect_export_generate_gtin'])
                                        ? $export_data['meliconnect_export_generate_gtin']
                                        : 'false',
                                    'true'
                                ); ?>

                                <div id="meliconnect-generate-gtin-warning" class="meliconnect-notification meliconnect-is-warning meliconnect-mt-4" style="display:none;">
                                    <strong>
                                        <?php esc_html_e('Important:', 'meliconnect'); ?>
                                    </strong>

                                    <ul style="margin-top:10px; padding-left:20px;">
                                        <li>
                                            <?php esc_html_e(
                                                'Generated values are NOT official GS1 registered GTINs.',
                                                'meliconnect'
                                            ); ?>
                                        </li>

                                        <li>
                                            <?php esc_html_e(
                                                'Mercado Libre may reject, pause, or moderate publications using generated identifiers.',
                                                'meliconnect'
                                            ); ?>
                                        </li>

                                        <li>
                                            <?php esc_html_e(
                                                'This feature is used entirely under the seller responsibility.',
                                                'meliconnect'
                                            ); ?>
                                        </li>
                                    </ul>
                                </div>

                                <?php self::print_setting_checkbox('meliconnect_export_state_paused', esc_html__('Create product from paused publications', 'meliconnect'), $export_data['meliconnect_export_state_paused'], 'true'); ?>

                                <?php self::print_setting_checkbox('meliconnect_export_state_closed', esc_html__('If the publication ends, move to trash', 'meliconnect'), $export_data['meliconnect_export_state_closed'], 'true'); ?>

                                <?php self::print_setting_checkbox(
                                    'meliconnect_export_use_generic_attributes',
                                    esc_html__('Use generic values when WooCommerce attributes do not match MercadoLibre required attributes', 'meliconnect'),
                                    isset($export_data['meliconnect_export_use_generic_attributes']) ? $export_data['meliconnect_export_use_generic_attributes'] : 'false',
                                    'true'
                                ); ?>
                            </div>
                        </div>

                        <hr>
                        <div class="meliconnect-columns">
                            <div class="meliconnect-column">
                                <div class="meliconnect-level">
                                    <div class="meliconnect-level-left"></div>
                                    <div class="meliconnect-level-right">
                                        <div class="meliconnect-field meliconnect-is-grouped">
                                            <p class="meliconnect-control">
                                                <button id="save-export-button" type="submit" class="meliconnect-button  meliconnect-is-primary"><?php esc_html_e('Save export settings', 'meliconnect'); ?></button>
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </section>
</form>