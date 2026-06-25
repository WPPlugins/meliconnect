<?php

if (! defined('ABSPATH')) {
    exit;
}

$meli_attrs                   = $data['meli_attrs'] ?? array();
$pending_required_attrs_names = $data['pending_required_attrs_names'] ?? array();
$instance                     = $data['instance'] ?? null;

$accordion_id = 'meliconnect-meli-attrs-' . uniqid();

?>

<div
    id="meliconnect-mercadolibre-attributes"
    class="meliconnect_hide_if_change_category">

    <div
        class="meliconnect-meli-box"
        id="<?php echo esc_attr($accordion_id); ?>">

        <!-- HEADER -->

        <div class="meliconnect-meli-header">

            <div class="meliconnect-meli-header-left">

                <div class="meliconnect-meli-title">

                    <i class="fas fa-tags"></i>

                    <span>
                        <?php esc_html_e(
                            'MercadoLibre Attributes',
                            'meliconnect'
                        ); ?>
                    </span>

                </div>

                <div class="meliconnect-meli-subtitle">

                    <?php esc_html_e(
                        'Attributes available for synchronization with Mercado Libre.',
                        'meliconnect'
                    ); ?>

                </div>

            </div>

            <div class="meliconnect-meli-header-right">

                <span class="meliconnect-tag meliconnect-is-info">

                    <?php echo count($meli_attrs); ?>

                    <?php esc_html_e('Attributes', 'meliconnect'); ?>

                </span>

                <?php if (! empty($pending_required_attrs_names)) : ?>

                    <span class="meliconnect-tag meliconnect-is-danger">

                        <?php echo count($pending_required_attrs_names); ?>

                        <?php esc_html_e('Missing Required', 'meliconnect'); ?>

                    </span>

                <?php endif; ?>

                <span class="meliconnect-meli-chevron">
                    <i class="fas fa-chevron-down"></i>
                </span>

            </div>

        </div>

        <!-- CONTENT -->

        <div class="meliconnect-meli-content">

            <!-- WARNING -->

            <?php if (! empty($pending_required_attrs_names)) : ?>

                <div class="meliconnect-warning-box">

                    <div class="meliconnect-warning-title">

                        <i class="fas fa-exclamation-triangle"></i>

                        <span>

                            <?php esc_html_e(
                                'Required attributes missing',
                                'meliconnect'
                            ); ?>

                        </span>

                    </div>

                    <div class="meliconnect-tags">

                        <?php foreach ($pending_required_attrs_names as $attr_name) : ?>

                            <span class="meliconnect-tag meliconnect-is-danger">

                                <?php echo esc_html($attr_name); ?>

                            </span>

                        <?php endforeach; ?>

                    </div>

                </div>

            <?php endif; ?>

            <!-- TABLE -->

            <?php if (! empty($meli_attrs) && is_array($meli_attrs)) : ?>

                <div class="meliconnect-table-wrapper">

                    <table class="meliconnect-table">

                        <thead>

                            <tr>

                                <th>
                                    <?php esc_html_e('Attribute', 'meliconnect'); ?>
                                </th>

                                <th class="meliconnect-column-type">
                                    <?php esc_html_e('Type', 'meliconnect'); ?>
                                </th>

                                <th>
                                    <?php esc_html_e('Possible Values', 'meliconnect'); ?>
                                </th>

                                <th class="meliconnect-column-flags">
                                    <?php esc_html_e('Properties', 'meliconnect'); ?>
                                </th>


                            </tr>

                        </thead>

                        <tbody>

                            <?php foreach ($meli_attrs as $attr) : ?>

                                <?php

                                $is_required = $instance->isRequiredAttribute($attr);

                                $is_matched = $instance->attr_is_matched(
                                    $attr->name
                                );

                                $is_problem = $is_required && ! $is_matched;

                                $value_names = array();

                                if (
                                    isset($attr->values) &&
                                    is_array($attr->values)
                                ) {
                                    $value_names = array_map(
                                        function ($value) {
                                            return $value->name;
                                        },
                                        $attr->values
                                    );
                                }

                                ?>

                                <tr class="<?php echo $is_problem ? 'meliconnect-row-warning' : ''; ?>">

                                    <!-- NAME -->

                                    <td>

                                        <div class="meliconnect-attr-name">

                                            <span
                                                class="meliconnect-create-attribute"
                                                data-attribute-name="<?php echo esc_attr($attr->name); ?>"
                                                data-value-type="<?php echo esc_attr($instance->get_attr_value_type($attr)); ?>"
                                                data-values="<?php echo esc_attr(wp_json_encode($value_names)); ?>">
                                                <?php echo esc_html($attr->name); ?>
                                            </span>

                                            <?php if ($is_matched) : ?>

                                                <span
                                                    class="meliconnect-match-icon"
                                                    title="<?php esc_attr_e('Matched', 'meliconnect'); ?>">
                                                    <i class="fas fa-check-circle"></i>
                                                </span>

                                            <?php endif; ?>

                                        </div>

                                    </td>

                                    <!-- TYPE -->

                                    <td class="meliconnect-column-type">

                                        <span class="meliconnect-tag meliconnect-is-info meliconnect-type-tag">

                                            <?php
                                            echo esc_html(
                                                $instance->get_attr_value_type(
                                                    $attr
                                                )
                                            );
                                            ?>

                                        </span>

                                    </td>

                                    <!-- VALUES -->

                                    <td>

                                        <?php if (! empty($value_names)) : ?>

                                            <div class="meliconnect-values">

                                                <?php foreach ($value_names as $value_name) : ?>

                                                    <span class="meliconnect-value-chip">

                                                        <?php echo esc_html($value_name); ?>

                                                    </span>

                                                <?php endforeach; ?>

                                            </div>

                                        <?php else : ?>

                                            <span style="color:#9ca3af">
                                                —
                                            </span>

                                        <?php endif; ?>

                                    </td>

                                    <!-- PROPERTIES -->


                                    <td class="meliconnect-column-flags">

                                        <div class="meliconnect-flags">

                                            <?php if ($is_required) : ?>

                                                <span class="meliconnect-flag meliconnect-flag-success">
                                                    <i class="fas fa-asterisk"></i>

                                                    <?php esc_html_e(
                                                        'Required',
                                                        'meliconnect'
                                                    ); ?>
                                                </span>

                                            <?php endif; ?>

                                            <?php if (! empty($attr->tags->catalog_required)) : ?>

                                                <span class="meliconnect-flag meliconnect-flag-info">
                                                    <i class="fas fa-book"></i>

                                                    <?php esc_html_e(
                                                        'Catalog Required',
                                                        'meliconnect'
                                                    ); ?>
                                                </span>

                                            <?php endif; ?>

                                            <?php if (! empty($attr->tags->grid_filter)) : ?>

                                                <span class="meliconnect-flag meliconnect-flag-info">
                                                    <i class="fas fa-filter"></i>

                                                    <?php esc_html_e(
                                                        'Grid Filter',
                                                        'meliconnect'
                                                    ); ?>
                                                </span>

                                            <?php endif; ?>

                                            <?php if (! empty($attr->tags->grid_template_required)) : ?>

                                                <span class="meliconnect-flag meliconnect-flag-warning">
                                                    <i class="fas fa-asterisk"></i>

                                                    <?php esc_html_e(
                                                        'Grid Template Required',
                                                        'meliconnect'
                                                    ); ?>
                                                </span>

                                            <?php endif; ?>

                                            <?php if (! empty($attr->tags->allow_variations)) : ?>

                                                <span class="meliconnect-flag meliconnect-flag-warning">
                                                    <i class="fas fa-layer-group"></i>

                                                    <?php esc_html_e(
                                                        'Used In Variations',
                                                        'meliconnect'
                                                    ); ?>
                                                </span>

                                            <?php endif; ?>

                                            <?php if (
                                                ! $is_required &&
                                                empty($attr->tags->catalog_required) &&
                                                empty($attr->tags->allow_variations)
                                            ) : ?>

                                                <span class="meliconnect-flag meliconnect-flag-light">

                                                    <?php esc_html_e(
                                                        'Optional',
                                                        'meliconnect'
                                                    ); ?>

                                                </span>

                                            <?php endif; ?>

                                        </div>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            <?php endif; ?>

        </div>

    </div>

</div>

<script>
    document.addEventListener('click', function(e) {

        const header = e.target.closest('.meliconnect-meli-header');

        if (!header) {
            return;
        }

        const box = header.parentElement;

        box.classList.toggle('active');

    });
</script>