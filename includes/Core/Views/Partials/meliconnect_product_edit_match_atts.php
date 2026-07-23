<?php

if (! defined('ABSPATH')) {
    exit;
}

if (is_object($find_in_meli_attr)) {
    $find_in_meli_attr = json_decode(json_encode($find_in_meli_attr), true);
}


$is_custom = !empty($find_in_meli_attr['custom_attribute']);

$is_match = !empty($find_in_meli_attr) && !$is_custom;

$is_custom_variation = $is_custom && !empty($is_variation_attribute);

$accordion_id = 'meli-attr-' . uniqid();

$statusClass = 'is-danger';


if ($is_match) {
    $statusClass = 'is-success';
}

if ($is_custom_variation) {
    $statusClass = 'is-warning';
}

?>



<div class="meliconnect-accordion" id="<?php echo esc_attr($accordion_id); ?>">

    <div class="meliconnect-accordion-header <?php echo esc_attr($statusClass); ?>">

        <div class="meliconnect-accordion-title">

            <?php if ($is_match) : ?>

                <span>
                    <i class="fas fa-check-circle"></i>
                </span>

                <span>
                    <?php
                    if (! empty($find_in_meli_attr['name'])) {

                        printf(
                            wp_kses(
                                __('Matched with MercadoLibre attribute: <strong>%s</strong>', 'meliconnect'),
                                array(
                                    'strong' => array(),
                                )
                            ),
                            esc_html($find_in_meli_attr['name'])
                        );
                    }
                    ?>
                </span>

            <?php elseif ($is_custom_variation) : ?>

                <span>
                    <i class="fas fa-magic"></i>
                </span>

                <span>

                    <?php
                    printf(
                        esc_html__(
                            'This WooCommerce attribute could be exported as a custom Mercado Libre variation: %s',
                            'meliconnect'
                        ),
                        esc_html($find_in_meli_attr['name'])
                    );
                    ?>

                </span>

            <?php else : ?>

                <span>
                    <i class="fas fa-times-circle"></i>
                </span>

                <span>
                    <?php esc_html_e(
                        'Attribute not matched with MercadoLibre attribute',
                        'meliconnect'
                    ); ?>
                </span>

            <?php endif; ?>

        </div>
        <?php if ($is_match) : ?>
            <span class="meliconnect-accordion-icon">
                <i class="fas fa-chevron-down"></i>
            </span>
        <?php endif; ?>

    </div>

    <div class="meliconnect-accordion-content">

        <?php if ($is_match && !$is_custom_variation) : ?>

            <?php
            $is_required = in_array(
                $find_in_meli_attr['value_type'],
                array('list', 'boolean'),
                true
            );

            $values = $find_in_meli_attr['values'] ?? array();
            ?>

            <div class="meliconnect-content">

                <p>
                    <strong>
                        <?php esc_html_e('Meli value type:', 'meliconnect'); ?>
                    </strong>

                    <span class="meliconnect-tag meliconnect-is-info">
                        <?php echo esc_html(
                            $instance->get_attr_value_type($find_in_meli_attr)
                        );
                        ?>
                    </span>
                </p>

                <?php if (! empty($values)) : ?>

                    <?php
                    $label = $is_required
                        ? esc_html__('Required values', 'meliconnect')
                        : esc_html__('Suggested values', 'meliconnect');

                    $value_names = array_column($values, 'name');
                    ?>

                    <p>
                        <strong><?php echo esc_html($label); ?></strong>
                    </p>

                    <div class="meliconnect-tags meliconnect-mb-4">

                        <?php foreach ($value_names as $value_name) : ?>

                            <span class="meliconnect-tag meliconnect-is-light">
                                <?php echo esc_html($value_name); ?>
                            </span>

                        <?php endforeach; ?>

                    </div>

                    <?php if ($is_required) : ?>

                        <?php
                        $not_exportable_values = array_diff(
                            $current_attr_options,
                            $value_names
                        );
                        ?>

                        <?php if (! empty($not_exportable_values)) : ?>

                            <div class="meliconnect-notification meliconnect-is-danger meliconnect-is-light">

                                <p>
                                    <strong>
                                        <?php esc_html_e(
                                            'Cannot export:',
                                            'meliconnect'
                                        ); ?>
                                    </strong>
                                </p>

                                <div class="meliconnect-tags">

                                    <?php foreach ($not_exportable_values as $value) : ?>

                                        <span class="meliconnect-tag meliconnect-is-danger">
                                            <?php echo esc_html($value); ?>
                                        </span>

                                    <?php endforeach; ?>

                                </div>

                            </div>

                        <?php else : ?>

                            <div class="meliconnect-notification meliconnect-is-success meliconnect-is-light">

                                <strong>
                                    <?php esc_html_e(
                                        'All values can be exported.',
                                        'meliconnect'
                                    ); ?>
                                </strong>

                            </div>

                        <?php endif; ?>

                    <?php endif; ?>

                <?php endif; ?>

            </div>
        <?php elseif ($is_custom_variation) : ?>

            <div class="meliconnect-notification meliconnect-is-warning">
                <?php esc_html_e(
                    'Mercado Libre does not provide a matching variation attribute for this WooCommerce attribute.',
                    'meliconnect'
                ); ?>

                <br><br>

                <?php esc_html_e(
                    'It will be exported as a custom variation attribute using the following name:',
                    'meliconnect'
                ); ?>


                <strong><?php echo esc_html($find_in_meli_attr['name']); ?></strong>

            </div>
        <?php endif; ?>

    </div>

</div>

<input
    type="hidden"
    class="meliconnect-mercadolibre-attr-input"
    name="template[attrs][<?php echo esc_attr($i); ?>]"
    value="<?php echo esc_attr($escaped_attr_value); ?>" />

<script>
    document.addEventListener('click', function(e) {

        const header = e.target.closest('.meliconnect-accordion-header');

        if (!header) {
            return;
        }

        const accordion = header.parentElement;

        accordion.classList.toggle('active');

    });
</script>