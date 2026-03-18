<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}
?>
<form id="meliconnect-sync-settings-form">

    <input type="hidden" name="checkbox_fields" id="checkbox_fields"
        value="meliconnect_sync_enable_auto_sync,meliconnect_sync_on_orders,meliconnect_sync_on_product_changes,meliconnect_sync_create_product">

    <section class="meliconnect-section">
        <div class="meliconnect-container">
            <div class="meliconnect-columns">
                <div class="meliconnect-column">

                    <?php if ( ! empty( $sellers_with_free_plan ) ) : ?>
                        <div class="meliconnect-notification meliconnect-is-warning">
                            <?php
                            printf(
                                'The following free plan users will not be able to perform automatic synchronizations: <strong>%s</strong>.',
                                implode( ', ', $sellers_with_free_plan )
                            );
                            ?>
                        </div>
                    <?php endif; ?>

                    <h2 class="meliconnect-title meliconnect-is-5">
                        <?php esc_html_e( 'Automatic Synchronization', 'meliconnect' ); ?>
                    </h2>

                    <div class="meliconnect-content">

                        <?php
                        self::print_setting_checkbox(
                            'meliconnect_sync_enable_auto_sync',
                            esc_html__( 'Enable automatic synchronization', 'meliconnect' ),
                            $sync_data['meliconnect_sync_enable_auto_sync'],
                            'true',
                            esc_html__(
                                'Automatically update WooCommerce products when MercadoLibre sends callbacks, such as product creation, updates, deletions, or order events.',
                                'meliconnect'
                            )
                        );
                        ?>

                        <hr>

                        <h3 class="meliconnect-title meliconnect-is-6">
                            <?php esc_html_e( 'Process callbacks for:', 'meliconnect' ); ?>
                        </h3>

                        <?php
                        self::print_setting_checkbox(
                            'meliconnect_sync_on_orders',
                            esc_html__( 'Order events', 'meliconnect' ),
                            $sync_data['meliconnect_sync_on_orders'],
                            'true',
                            esc_html__( 'Update WooCommerce stock when an order is created or updated in MercadoLibre.', 'meliconnect' )
                        );

                        self::print_setting_checkbox(
                            'meliconnect_sync_on_product_changes',
                            esc_html__( 'Product changes', 'meliconnect' ),
                            $sync_data['meliconnect_sync_on_product_changes'],
                            'true',
                            esc_html__( 'Update WooCommerce products when listings are modified in MercadoLibre.', 'meliconnect' )
                        );

                        self::print_setting_checkbox(
                            'meliconnect_sync_create_product',
                            esc_html__( 'Create products automatically', 'meliconnect' ),
                            $sync_data['meliconnect_sync_create_product'],
                            'true',
                            esc_html__( 'When enabled, a WooCommerce product will be created if a MercadoLibre listing does not exist yet during a product callback.', 'meliconnect' )
                        );
                        ?>

                        <div class="meliconnect-notification meliconnect-is-info">
                            <?php esc_html_e(
                                'Callbacks are always received and stored. These options only control when WooCommerce is updated.',
                                'meliconnect'
                            ); ?>
                        </div>

                        <div class="meliconnect-level">
                            <div class="meliconnect-level-right">
                                <button type="submit"
                                    class="meliconnect-button meliconnect-is-primary">
                                    <?php esc_html_e( 'Save Sync Settings', 'meliconnect' ); ?>
                                </button>
                            </div>
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </section>
</form>