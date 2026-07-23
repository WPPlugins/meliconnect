<?php

use Meliconnect\Meliconnect\Core\Helpers\Helper;
use Meliconnect\Meliconnect\Core\UI;


if (! defined('ABSPATH')) {
    exit;
}

?>

<div id="mercadolibre_product_data"
    class="meliconnect-product-tab hidden">
    <div class="mercadolibre_product_data_content">


        <!-- HEADER -->
        <?php UI::pageHeader([
            'title' => __('Mercado Libre Configuration', 'meliconnect'),

            'description' => __(
                'Configure how this product will be EXPORTED and synchronized with Mercado Libre.',
                'meliconnect'
            ),
        ]); ?>



        <!-- SELLER CARD -->
        <?php
        UI::card([
            'id' => 'meliconnect-seller-card',

            'class' => 'meliconnect-card-seller',


            'header' => function () {
                UI::cardHeader([
                    'title' => __('Seller', 'meliconnect'),
                    'description' => __('Select the Mercado Libre account where this product will be published.', 'meliconnect')
                ]);
            },


            'content_class' => 'meliconnect-card-form',


            'content' => function () use (
                $sellers_ids_and_names,
                $seller_meli_id,
                $has_seller_selected,
                $is_seller_locked,
                $is_single_seller
            ) {

                UI::select([
                    'name'    => 'template[seller_meli_id]',
                    'id'      => 'template[seller_meli_id]',
                    'value'   => $seller_meli_id,
                    'options' => $sellers_ids_and_names,

                    'disabled' => $is_seller_locked,
                    'wrapper_class' => $is_seller_locked ? 'meliconnect-is-disabled' : '',
                ]);

                if ($has_seller_selected && !$is_single_seller) {
                    UI::button([
                        'id' => 'meliconnect-change-seller',
                        'text' => __('Change Seller', 'meliconnect'),
                        'variant' => 'outlined',
                        'color' => 'primary',
                        'size' => 'small',
                        'type' => 'button',
                    ]);
                }
            }

        ]);
        ?>

        <?php if ($has_seller_selected || $is_single_seller) : ?>
            <input
                type="hidden"
                name="template[seller_meli_id]"
                value="<?php echo esc_attr($seller_meli_id); ?>">
        <?php endif; ?>





        <!-- CATEGORY CARD -->

        <?php
        if ($can_show_category_manager) :

            UI::card([

                'header' => function () {

                    UI::cardHeader([

                        'title' => __('Category', 'meliconnect'),

                        'description' => __(
                            'Select the Mercado Libre category where this product will be published.',
                            'meliconnect'
                        )

                    ]);
                },

                'description' => __(
                    'Configure the Mercado Libre category and attributes for this product.',
                    'meliconnect'
                ),

                'content_class' => 'meliconnect-category-content',

                'content' => function () use (
                    $can_show_category_manager,
                    $woo_product_id,
                    $form_values
                ) {


                    /* if ($can_show_category_manager) { */


                        Helper::load_partial(
                            'includes/Core/Views/Partials/Category/meliconnect-category-manager.php',
                            [
                                'woo_product_id' => $woo_product_id,
                                'form_values'    => $form_values
                            ]
                        );
                    /* } else {


                        UI::notice([

                            'type' => 'warning',

                            'message' => __(
                                'You must select and save a seller before configuring category options.',
                                'meliconnect'
                            )

                        ]);
                    } */
                }

            ]);
        ?>



                <?php

                UI::card([

                    'class' => 'meliconnect_hide_if_change_category',

                    'header' => function () {

                        UI::cardHeader([

                            'title' => __('Listing', 'meliconnect'),

                            'description' => __(
                                'Configure how this product will be published on Mercado Libre.',
                                'meliconnect'
                            )

                        ]);
                    },

                    'content' => function () use (
                        $select_options,
                        $form_values
                    ) {

                ?>

                    <div class="meliconnect-columns">


                        <div class="meliconnect-column">


                            <?php



                            UI::select([

                                'label' => __('Buying Mode', 'meliconnect'),

                                'name' => 'template[meta][buying_mode]',

                                'value' => $form_values['buying_mode'],

                                'options' => $select_options['buying_modes']

                            ]);

                            ?>


                        </div>



                        <div class="meliconnect-column">


                            <?php

                            UI::select([

                                'label' => __('Listing Type', 'meliconnect'),

                                'name' => 'template[meta][listing_type_id]',

                                'value' => $form_values['listing_type'],

                                'options' => $select_options['listing_types']

                            ]);

                            ?>


                        </div>

                        <div class="meliconnect-column">


                            <?php

                            UI::select([

                                'label' => __('Listing Status', 'meliconnect'),

                                'name' => 'template[meta][status]',

                                'value' => $form_values['status'],

                                'options' => $select_options['status']

                            ]);

                            ?>
                        </div>
                    </div>

                    <div class="meliconnect-columns">


                        <div class="meliconnect-column">


                            <?php

                            UI::select([

                                'label' => __('Product Condition', 'meliconnect'),

                                'name' => 'template[meta][condition]',

                                'value' => $form_values['condition'],

                                'options' => $select_options['conditions']

                            ]);

                            ?>


                        </div>


                        <div class="meliconnect-column">


                            <?php

                            UI::select([

                                'label' => __('Currency', 'meliconnect'),

                                'name' => 'template[meta][currency_id]',

                                'value' => $form_values['currency'],

                                'options' => $select_options['currencies']

                            ]);

                            ?>


                        </div>




                    </div>




                    <div class="meliconnect-columns">

                        <div class="meliconnect-column meliconnect-is-4">


                            <?php

                            UI::select([

                                'label' => __('Shipping Method', 'meliconnect'),

                                'name' => 'template[meta][shipping_method]',

                                'value' => $form_values['shipping_method'],

                                'options' => $select_options['shipping_methods']

                            ]);
                            ?>

                        </div>
                        <div class="meliconnect-column meliconnect-is-6">
                            <!-- SHIPPING OPTIONS -->
                            <div class="meliconnect-field">

                                <label class="meliconnect-label">

                                    <?php esc_html_e('Shipping Options', 'meliconnect'); ?>

                                </label>


                                <div class="meliconnect-checkbox-group meliconnect-checkbox-inline">

                                    <?php

                                    UI::checkbox([

                                        'id' => 'template_meta_local_pick_up',

                                        'name' => 'template[meta][local_pick_up]',

                                        'label' => __('Enable Local Pick Up', 'meliconnect'),

                                        'checked' => !empty($form_values['local_pick_up'])

                                    ]);


                                    UI::checkbox([

                                        'id' => 'template_meta_free_shipping',

                                        'name' => 'template[meta][free_shipping]',

                                        'label' => __('Enable Free Shipping', 'meliconnect'),

                                        'checked' => !empty($form_values['free_shipping'])

                                    ]);

                                    ?>

                                </div>

                            </div>
                        </div>
                        <div class="meliconnect-column">

                            <?php

                            if (!empty($select_options['official_stores'])) {


                                UI::select([

                                    'label' => __('Official Store', 'meliconnect'),

                                    'name' => 'template[meta][official_store_id]',

                                    'value' => $form_values['official_store'],

                                    'options' => $select_options['official_stores']

                                ]);
                            }

                            ?>

                        </div>

                    </div>

                    <div class="meliconnect-columns">

                        <div class="meliconnect-column">
                            <label class="meliconnect-label">

                                <?php esc_html_e('Catalog Listing', 'meliconnect'); ?>

                            </label>

                            <?php

                            UI::checkbox([

                                'id' => 'template[meta][catalog_listing]',

                                'name' => 'template[meta][catalog_listing]',

                                'label' => __('Enable Catalog Listing', 'meliconnect'),

                                'checked' => !empty($form_values['catalog_listing']),

                            ]);



                            ?>
                        </div>
                    </div>
                <?php

                    }

                ]);

                ?>
            <?php

            UI::card([
                
                'class' => 'meliconnect_hide_if_change_category',

                'header' => function () {

                    UI::cardHeader([

                        'title' => __('Warranty', 'meliconnect'),

                        'description' => __(
                            'Configure warranty and manufacturing time.',
                            'meliconnect'
                        )

                    ]);
                },

                'content' => function () use ($select_options, $form_values) {

            ?>

                <!-- WARRANTY -->

                <div class="meliconnect-field">

                    <label class="meliconnect-label">

                        <?php esc_html_e('Warranty', 'meliconnect'); ?>

                    </label>

                    <div class="meliconnect-columns">

                        <div class="meliconnect-column">

                            <?php

                            UI::select([

                                'id' => 'template[warranty_type]',

                                'name' => 'template[meta][warranty_type]',

                                'value' => $form_values['warranty_type'],

                                'options' => $select_options['warranty_types'],

                                'wrapper' => false

                            ]);

                            ?>

                        </div>

                        <div class="meliconnect-column">

                            <?php

                            UI::input([

                                'id' => 'meliconnect_general_warranty_time',

                                'type' => 'number',

                                'name' => 'template[meta][warranty_time]',

                                'value' => $form_values['warranty_time'],

                                'min' => 0,

                                'wrapper' => false

                            ]);

                            ?>

                        </div>

                        <div class="meliconnect-column">

                            <?php

                            UI::select([

                                'id' => 'template[warranty_time_unit]',

                                'name' => 'template[meta][warranty_time_unit]',

                                'value' => $form_values['warranty_time_unit'],

                                'options' => $select_options['warranty_time_units'],

                                'wrapper' => false

                            ]);

                            ?>

                        </div>

                    </div>

                </div>











                <!-- MANUFACTURING -->

                <div class="meliconnect-field">

                    <label class="meliconnect-label">

                        <?php esc_html_e('Manufacturing Time', 'meliconnect'); ?>

                    </label>

                    <div class="meliconnect-columns">

                        <div class="meliconnect-column">

                            <?php

                            UI::input([

                                'id' => 'meliconnect_general_manufacturing_time',

                                'type' => 'number',

                                'name' => 'template[meta][manufacturing_time]',

                                'value' => $form_values['manufacturing_time'],

                                'min' => 0,

                                'max' => 45,

                                'wrapper' => false

                            ]);

                            ?>

                        </div>

                        <div class="meliconnect-column">

                            <?php

                            UI::select([

                                'id' => 'template[manufacturing_time_unit]',

                                'name' => 'template[meta][manufacturing_time_unit]',

                                'value' => $form_values['manufacturing_time_unit'],

                                'options' => $select_options['manufacturing_time_units'],

                                'wrapper' => false

                            ]);

                            ?>

                        </div>

                    </div>

                </div>

            <?php
                }

            ]);

            ?>


            <!-- MODIFIERS CARD -->

            <?php
            UI::card([

                'class' => 'meliconnect_hide_if_change_category',

                'header' => function () {

                    UI::cardHeader([

                        'title' => __('Modifiers', 'meliconnect'),

                        'description' => __(
                            'Configure how product information is generated.',
                            'meliconnect'
                        )

                    ]);
                },

                'content' => function () use (
                    $form_values,

                ) {




                    UI::input([

                        'wrapper' => true,

                        'label' => __('Title Structure', 'meliconnect'),

                        'id' => 'meliconnect_general_title_structure',

                        'name' => 'template[meta][title_structure]',

                        'value' => $form_values['title_structure'],

                    ]);


                    UI::textarea([

                        'id' => 'meliconnect_general_description_structure',

                        'label' => __('Description Structure', 'meliconnect'),

                        'name' => 'template[meta][description_structure]',

                        'value' => $form_values['description_structure'],

                    ]);


                    UI::select([

                        'id' => 'template[meta][price_create_method]',

                        'label' => __('How is the price formed?', 'meliconnect'),

                        'name' => 'template[meta][price_create_method]',

                        'value' => $form_values['price_create_method'],

                        'options' => [

                            'sale_price' => __('Sale price', 'meliconnect'),

                            'regular_price' => __('Only regular price', 'meliconnect'),

                        ],

                    ]);

                    /* UI::select([

                'id' => 'template[meta][has_sync]',

                'label' => __('Synchronization', 'meliconnect'),

                'name' => 'template[meta][has_sync]',

                'value' => $form_values['has_sync'],

                'options' => [

                    '1' => __('Yes', 'meliconnect'),

                    '0' => __('No', 'meliconnect'),

                ]

            ]); */



            ?>

                <div class="meliconnect-columns">

                    <div class="meliconnect-column">

                        <?php

                        UI::adjustment([

                            'title' => __('Price Adjustment', 'meliconnect'),

                            'operand' => [
                                'id'      => 'meliconnect_general_price_variation_operand',
                                'name'    => 'template[meta][price_operand]',
                                'value'   => $form_values['price_operand'],
                                'options' => [
                                    'sum'  => '+ ' . __('Increase', 'meliconnect'),
                                    'rest' => '- ' . __('Decrease', 'meliconnect'),
                                ],
                            ],

                            'amount' => [
                                'id'    => 'meliconnect_general_price_variation_amount',
                                'name'  => 'template[meta][price_amount]',
                                'value' => $form_values['price_amount'],
                                'type'  => 'number',
                                'min'   => 0,
                                'step'  => '0.01',
                            ],

                            'unit' => [
                                'id'      => 'meliconnect_general_price_variation_type',
                                'name'    => 'template[meta][price_type]',
                                'value'   => $form_values['price_type'],
                                'options' => [
                                    'percent' => '%',
                                    'price'   => '$',
                                ],
                            ],

                        ]);

                        ?>

                    </div>

                    <div class="meliconnect-column">

                        <?php

                        UI::adjustment([

                            'title' => __('Stock Adjustment', 'meliconnect'),

                            'operand' => [
                                'id'      => 'meliconnect_general_stock_variation_operand',
                                'name'    => 'template[meta][stock_operand]',
                                'value'   => $form_values['stock_operand'],
                                'options' => [
                                    'sum'  => '+ ' . __('Increase', 'meliconnect'),
                                    'rest' => '- ' . __('Decrease', 'meliconnect'),
                                ],
                            ],

                            'amount' => [
                                'id'    => 'meliconnect_general_stock_variation_amount',
                                'name'  => 'template[meta][stock_amount]',
                                'value' => $form_values['stock_amount'],
                                'type'  => 'number',
                                'min'   => 0,
                                'step'  => 1,
                            ],

                            'unit' => [
                                'id'      => 'meliconnect_general_price_variation_type',
                                'name'    => 'template[meta][stock_type]',
                                'value'   => $form_values['stock_type'],
                                'options' => [
                                    'unit'   => 'unit',
                                ],
                            ],

                        ]);

                        ?>

                    </div>

                </div>

            <?php
                }

            ]);

            ?>

        <?php endif;  //end if can_show_category_manager main?>

        <!-- SAVE ACTION -->


        <div class="meliconnect-actions">

            <?php
            UI::button([
                'id'         => 'meliconnect_save_template_button',
                'class' => 'meliconnect_hide_if_change_category',
                'type'       => 'button',
                'variant'    => 'primary',
                'text'       => __('Save Template', 'meliconnect'),
                'loading'    => true,
                'full_width' => true,
            ]);
            ?>

        </div>



        <!-- HIDDEN DATA -->
        <input type="hidden" id="meliconnect_current_category_id" value="<?php echo esc_attr($form_values['category_id']); ?>">


        <input type="hidden" id="meliconnect_woo_product_id" value="<?php echo esc_attr($woo_product_id); ?>">

    </div>
</div>