<?php

use Meliconnect\Meliconnect\Core\UI;


if (!defined('ABSPATH')) {
    exit;
}


UI::card([

    'class' => 'meliconnect-variation-sync-card',

    'collapse' => UI::COLLAPSE_EXPANDED,

    'header' => function () {

        UI::cardHeader([

            'title' => __('Mercado Libre Synchronization', 'meliconnect'),

            'description' => __(
                'Information generated after synchronization.',
                'meliconnect'
            ),

            'collapsible' => true,

        ]);
    },


    'content' => function () use (
        $meli_variation_id,
        $meli_user_product_id,
        $attributes
    ) {

?>

    <div class="meliconnect-columns">


        <div class="meliconnect-column">

            <?php

            UI::input([

                'label' => __('MELI Variation ID', 'meliconnect'),

                'value' => $meli_variation_id,

                'disabled' => true,

                'wrapper' => true

            ]);

            ?>

        </div>



        <div class="meliconnect-column">

            <?php

            UI::input([

                'label' => __('User Product ID', 'meliconnect'),

                'value' => $meli_user_product_id,

                'disabled' => true,

                'wrapper' => true

            ]);

            ?>

        </div>


    </div>


    <!-- <?php if (!empty($attributes)) : ?>

        <div class="meliconnect-table-container">

            <table class="meliconnect-table meliconnect-is-fullwidth">

                <thead>

                    <tr>

                        <th>
                            <?php esc_html_e('WooCommerce', 'meliconnect'); ?>
                        </th>

                        <th>
                            <?php esc_html_e('Mercado Libre', 'meliconnect'); ?>
                        </th>

                        <th class="meliconnect-has-text-centered">
                            <?php esc_html_e('Status', 'meliconnect'); ?>
                        </th>

                    </tr>

                </thead>

                <tbody>

                    <?php foreach ($attributes as $attribute) : ?>

                        <?php

                        $is_custom = !empty($attribute->is_custom_attribute);

                        $woo_attribute = $attribute->custom_attribute_name ?: $attribute->meli_attribute_name;

                        $woo_value = $attribute->meli_value_name;

                        $meli_attribute = $attribute->meli_attribute_name ?: __('Custom Attribute', 'meliconnect');

                        $meli_value = $attribute->meli_value_name;

                        ?>

                        <tr>

                            <td>

                                <strong>
                                    <?php echo esc_html($woo_attribute); ?>
                                </strong>

                                <br>

                                <small>
                                    <?php echo esc_html($woo_value); ?>
                                </small>

                            </td>

                            <td>

                                <strong>
                                    <?php echo esc_html($meli_attribute); ?>
                                </strong>

                                <br>

                                <small>
                                    <?php echo esc_html($meli_value); ?>
                                </small>

                            </td>

                            <td class="meliconnect-has-text-centered">

                                <?php if (!empty($is_custom)): ?>

                                    <span class="meliconnect-tag meliconnect-tag-warning">
                                        <?php esc_html_e('Custom', 'meliconnect'); ?>
                                    </span>

                                <?php else: ?>

                                    <span class="meliconnect-tag meliconnect-tag-success">
                                        <?php esc_html_e('Matched', 'meliconnect'); ?>
                                    </span>

                                <?php endif; ?>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>

    <?php endif; ?> -->

<?php

    }

]);

?>