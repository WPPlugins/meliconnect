<?php

if (! defined('ABSPATH')) {
    exit;
}

if (is_object($find_in_meli_attr)) {
    $find_in_meli_attr = json_decode(json_encode($find_in_meli_attr), true);
}

$is_match = ! empty($find_in_meli_attr);

$accordion_id = 'meli-attr-' . uniqid();

?>

<style>
    .meliconnect-accordion {
        margin: 12px 0 12px 15px;
        border: 1px solid #dbdbdb;
        border-radius: 6px;
        overflow: hidden;
        background: #fff;
    }

    .meliconnect-accordion-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        cursor: pointer;
        padding: 12px 14px;
        transition: background 0.2s ease;
        user-select: none;
    }

    .meliconnect-accordion-header:hover {
        background: #fafafa;
    }

    .meliconnect-accordion-header.is-success {
        border-left: 4px solid #48c78e;
    }

    .meliconnect-accordion-header.is-danger {
        border-left: 4px solid #f14668;
    }

    .meliconnect-accordion-title {
        display: flex;
        align-items: center;
        gap: 8px;
        font-weight: 600;
    }

    .meliconnect-accordion-icon {
        transition: transform 0.25s ease;
        font-size: 12px;
    }

    .meliconnect-accordion.active .meliconnect-accordion-icon {
        transform: rotate(180deg);
    }

    .meliconnect-accordion-content {
        display: none;
        padding: 14px;
        border-top: 1px solid #ededed;
    }

    .meliconnect-accordion.active .meliconnect-accordion-content {
        display: block;
    }

    .meliconnect-tags {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
    }

    .meliconnect-tag {
        margin-bottom: 0 !important;
    }
</style>

<div class="meliconnect-accordion" id="<?php echo esc_attr($accordion_id); ?>">

    <div class="meliconnect-accordion-header <?php echo $is_match ? 'is-success' : 'is-danger'; ?>">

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

        <?php if ($is_match) : ?>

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