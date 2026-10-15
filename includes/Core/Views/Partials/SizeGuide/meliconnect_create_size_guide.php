<?php

if (!defined('ABSPATH')) {
    exit;
}



?>

<div
    id="meliconnect_product_edit_mercadolibre_size_guide_tab"
    class="panel woocommerce_options_panel hidden">

    <div class="options_group">

        <div class="meliconnect-box">

            <div class="meliconnect-content">

               <!--  <?php if (!empty($edit_mode)) : ?>

                    <div class="notice notice-info inline">

                        <p>

                            <?php
                            printf(
                                esc_html__(
                                    'A Mercado Libre size guide is already associated with this product (ID: %s). Saving changes will create a new size guide and replace the current one.',
                                    'meliconnect'
                                ),
                                esc_html($size_guide_id)
                            );
                            ?>

                        </p>

                    </div>

                <?php endif; ?> -->

                <div id="meliconnect-size-guide-intro">

                    <p class="meliconnect-title meliconnect-is-4">

                        <?php if (!empty($edit_mode)) : ?>

                            <?php esc_html_e(
                                'Edit Size Guide',
                                'meliconnect'
                            ); ?>

                        <?php else : ?>

                            <?php esc_html_e(
                                'Publish Size Guide',
                                'meliconnect'
                            ); ?>

                        <?php endif; ?>

                    </p>

                    <p class="meliconnect-subtitle meliconnect-is-5">

                        <?php if (!empty($edit_mode)) : ?>

                            <?php esc_html_e(
                                'Review and update the size guide information before saving.',
                                'meliconnect'
                            ); ?>

                        <?php endif; ?>

                    </p>

                    <?php if (!empty($size_guide_id)) : ?>

                        <p>

                            <strong>

                                <?php esc_html_e(
                                    'Current Size Guide ID',
                                    'meliconnect'
                                ); ?>

                            </strong>

                            :

                            <?php echo esc_html(
                                $size_guide_id
                            ); ?>

                        </p>

                    <?php endif; ?>

                </div>

                <?php if (!empty($auto_error)) : ?>

                    <div class="meliconnect-notification meliconnect-is-warning meliconnect-is-light meliconnect-mt-4">

                        <?php echo wp_kses_post($auto_error); ?>

                    </div>

                <?php endif; ?>

                <div
                    id="meliconnect-size-guide-response"
                    class="meliconnect-mt-4">
                </div>

                <input type="hidden" id="meliconnect-size-guide-edit-mode" value="<?php echo !empty($edit_mode) ? '1' : '0'; ?>">

                <div
                    id="meliconnect-size-guide-builder"
                    class="meliconnect-mt-5">

                    <?php
                    echo $size_chart_table_html;
                    ?>

                </div>

                <div class="meliconnect-mt-5">



                    <!-- <?php if (!empty($edit_mode)) : ?>

                        <p class="description meliconnect-mt-2">

                            <?php esc_html_e(
                                    'Saving changes will generate a new Mercado Libre size guide and replace the current association.',
                                    'meliconnect'
                                ); ?>

                        </p>

                    <?php endif; ?> -->

                </div>

            </div>

        </div>

    </div>

</div>