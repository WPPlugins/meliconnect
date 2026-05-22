<?php

if (! defined('ABSPATH')) {
    exit;
}

$meli_attrs                   = $data['meli_attrs'] ?? array();
$pending_required_attrs_names = $data['pending_required_attrs_names'] ?? array();
$instance                     = $data['instance'] ?? null;

$accordion_id = 'meliconnect-meli-attrs-' . uniqid();

?>

<style>
    #meliconnect-mercadolibre-attributes {
        margin: 1rem;
    }

    /* BOX */

    #meliconnect-mercadolibre-attributes .meliconnect-meli-box {
        background: #fff;
        border: 1px solid #dbdbdb;
        border-radius: 8px;
        overflow: hidden;
    }

    /* HEADER */

    #meliconnect-mercadolibre-attributes .meliconnect-meli-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 16px 18px;
        cursor: pointer;
        background: #fafafa;
        border-bottom: 1px solid #ededed;
        user-select: none;
        transition: background 0.2s ease;
    }

    #meliconnect-mercadolibre-attributes .meliconnect-match-icon {
        color: #16a34a;
        font-size: 14px;
        display: inline-flex;
        align-items: center;
        cursor: help;
        flex-shrink: 0;
    }

    #meliconnect-mercadolibre-attributes .meliconnect-column-type {
        width: 200px;
        max-width: 200px;
        min-width: 200px;
    }

    #meliconnect-mercadolibre-attributes .meliconnect-type-tag {
        display: inline-block;
        max-width: 100%;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        vertical-align: middle;
    }



    #meliconnect-mercadolibre-attributes .meliconnect-meli-header:hover {
        background: #f5f5f5;
    }

    #meliconnect-mercadolibre-attributes .meliconnect-meli-header-left {
        display: flex;
        flex-direction: column;
        gap: 4px;
    }

    #meliconnect-mercadolibre-attributes .meliconnect-meli-title {
        font-size: 15px;
        font-weight: 600;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    #meliconnect-mercadolibre-attributes .meliconnect-meli-subtitle {
        font-size: 12px;
        color: #6b7280;
    }

    #meliconnect-mercadolibre-attributes .meliconnect-meli-header-right {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    #meliconnect-mercadolibre-attributes .meliconnect-meli-chevron {
        transition: transform 0.25s ease;
        font-size: 12px;
    }

    #meliconnect-mercadolibre-attributes .meliconnect-meli-box.active .meliconnect-meli-chevron {
        transform: rotate(180deg);
    }

    /* CONTENT */

    #meliconnect-mercadolibre-attributes .meliconnect-meli-content {
        display: none;
        padding: 18px;
        background: #fff;
    }

    #meliconnect-mercadolibre-attributes .meliconnect-meli-box.active .meliconnect-meli-content {
        display: block;
    }

    /* TAGS */

    #meliconnect-mercadolibre-attributes .meliconnect-tags {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
    }

    #meliconnect-mercadolibre-attributes .meliconnect-tag {
        margin: 0 !important;
    }

    /* WARNING */

    #meliconnect-mercadolibre-attributes .meliconnect-warning-box {
        margin-bottom: 18px;
        padding: 14px;
        border-radius: 6px;
        background: #fff5f5;
        border: 1px solid #ffd6d6;
    }

    #meliconnect-mercadolibre-attributes .meliconnect-warning-title {
        display: flex;
        align-items: center;
        gap: 8px;
        font-weight: 600;
        margin-bottom: 10px;
        color: #b42318;
    }

    /* TABLE */

    #meliconnect-mercadolibre-attributes .meliconnect-table-wrapper {
        max-height: 550px;
        overflow: auto;
        border: 1px solid #e5e7eb;
        border-radius: 8px;
    }

    #meliconnect-mercadolibre-attributes .meliconnect-table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
        table-layout: fixed;
    }

    #meliconnect-mercadolibre-attributes .meliconnect-table th {
        position: sticky;
        top: 0;
        background: #fff;
        z-index: 2;
        font-weight: 600;
        font-size: 13px;
        padding: 12px;
        border-bottom: 1px solid #e5e7eb;
        text-align: left;
    }

    #meliconnect-mercadolibre-attributes .meliconnect-table td {
        padding: 12px;
        vertical-align: top;
        border-bottom: 1px solid #f1f1f1;
        font-size: 13px;
    }

    #meliconnect-mercadolibre-attributes .meliconnect-table tr:hover {
        background: #fafafa;
    }

    /* ATTR */

    #meliconnect-mercadolibre-attributes .meliconnect-attr-name {
        display: flex;
        align-items: center;
        gap: 8px;
        font-weight: 600;
    }

    /* VALUE CHIPS */

    #meliconnect-mercadolibre-attributes .meliconnect-values {
        display: flex;
        flex-wrap: wrap;
        gap: 5px;
        max-width: 420px;
        max-height: 72px;
        overflow-y: auto;
    }

    #meliconnect-mercadolibre-attributes .meliconnect-value-chip {
        background: #f3f4f6;
        border-radius: 999px;
        padding: 3px 10px;
        font-size: 12px;
        line-height: 1.4;
    }

    /* TYPE */

    #meliconnect-mercadolibre-attributes .meliconnect-type-tag {
        white-space: nowrap;
    }

    /* STATUS */

    #meliconnect-mercadolibre-attributes .meliconnect-status-cell {
        text-align: center;
        white-space: nowrap;
    }

    /* PROBLEM ROW */

    #meliconnect-mercadolibre-attributes .meliconnect-row-warning {
        background: #fff8f8;
    }

    #meliconnect-mercadolibre-attributes .meliconnect-column-flags {
        width: 180px;
        min-width: 180px;
    }

    #meliconnect-mercadolibre-attributes .meliconnect-flags {
        display: flex;
        flex-direction: column;
        gap: 6px;
    }

    #meliconnect-mercadolibre-attributes .meliconnect-flag {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        width: fit-content;

        padding: 4px 10px;
        border-radius: 999px;

        font-size: 11px;
        font-weight: 500;
        line-height: 1.2;
    }

    #meliconnect-mercadolibre-attributes .meliconnect-flag-success {
        background: #ecfdf3;
        color: #027a48;
        border: 1px solid #abefc6;
    }

    #meliconnect-mercadolibre-attributes .meliconnect-flag-info {
        background: #eff8ff;
        color: #175cd3;
        border: 1px solid #b2ddff;
    }

    #meliconnect-mercadolibre-attributes .meliconnect-flag-warning {
        background: #fffaeb;
        color: #b54708;
        border: 1px solid #fedf89;
    }

    #meliconnect-mercadolibre-attributes .meliconnect-flag-light {
        background: #f9fafb;
        color: #667085;
        border: 1px solid #eaecf0;
    }

    #meliconnect-mercadolibre-attributes .meliconnect-type-main {
        font-weight: 500;
        line-height: 1.3;
    }

    #meliconnect-mercadolibre-attributes .meliconnect-type-units {
        margin-top: 4px;

        font-size: 11px;
        line-height: 1.4;

        color: #6b7280;

        word-break: break-word;
    }
</style>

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

                                            <span>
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