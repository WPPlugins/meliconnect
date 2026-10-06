<?php

if (!defined('ABSPATH')) {
    exit;
}

use Meliconnect\Meliconnect\Core\UI;

$sync_options = isset($sync_options) && is_array($sync_options)
    ? $sync_options
    : array();

?>

<div
    id="meliconnect_product_sync_data"
    class="panel wc-metaboxes-wrapper hidden" style="display: block;"
>
    <div class="mercadolibre_product_data_content">



        <div class="options_group">

            <div class="meliconnect-column">
                <label class="meliconnect-label">
                    <?php esc_html_e('General Synchronization', 'meliconnect'); ?>
                </label>

                <?php

                UI::checkbox([
                    'id'      => 'meliconnect_product_sync[disabled]',
                    'name'    => 'meliconnect_product_sync[disabled]',
                    'label'   => __('Disable synchronization for this product', 'meliconnect'),
                    'checked' => !empty($sync_options['disabled']),
                ]);

                ?>

            </div>

            <div class="meliconnect-column">
                <label class="meliconnect-label">
                    <?php esc_html_e('Price Synchronization', 'meliconnect'); ?>
                </label>

                <?php

                UI::checkbox([
                    'id'      => 'meliconnect_product_sync[price]',
                    'name'    => 'meliconnect_product_sync[price]',
                    'label'   => __('Disable price synchronization', 'meliconnect'),
                    'checked' => !empty($sync_options['price']),
                ]);

                ?>

            </div>

            <div class="meliconnect-column">
                <label class="meliconnect-label">
                    <?php esc_html_e('Stock Synchronization', 'meliconnect'); ?>
                </label>

                <?php

                UI::checkbox([
                    'id'      => 'meliconnect_product_sync[stock]',
                    'name'    => 'meliconnect_product_sync[stock]',
                    'label'   => __('Disable stock synchronization', 'meliconnect'),
                    'checked' => !empty($sync_options['stock']),
                ]);

                ?>

            </div>

            <div class="meliconnect-column">
                <label class="meliconnect-label">
                    <?php esc_html_e('Status Synchronization', 'meliconnect'); ?>
                </label>

                <?php

                UI::checkbox([
                    'id'      => 'meliconnect_product_sync[status]',
                    'name'    => 'meliconnect_product_sync[status]',
                    'label'   => __('Disable status synchronization', 'meliconnect'),
                    'checked' => !empty($sync_options['status']),
                ]);

                ?>

            </div>

        </div>

    </div>
</div>