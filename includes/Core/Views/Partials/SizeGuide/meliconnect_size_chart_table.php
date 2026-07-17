<?php

if (!defined('ABSPATH')) {
    exit;
}

$table_attributes = $row_attributes;



$optional_attributes = array_filter(
    $row_attributes,
    function ($attribute) {

        return
            !$attribute['required']
            &&
            in_array(
                $attribute['group'],
                ['body', 'garment'],
                true
            );
    }
);

$chart_values = $chart_values ?? [];
$row_values   = $row_values ?? [];



?>

<div id="meliconnect-size-chart-table" class="meliconnect-box">

    <?php if (!empty($chart_attributes)) : ?>

        <h3 class="meliconnect-title meliconnect-is-5">
            <?php esc_html_e(
                'Chart Attributes',
                'meliconnect'
            ); ?>
        </h3>

        <div class="meliconnect-columns meliconnect-is-multiline">

            <?php foreach ($chart_attributes as $attribute) : ?>

                <?php

                $current_value =
                    $chart_values[$attribute['id']]
                    ?? ($attribute['values'][0]['name'] ?? '');

                ?>

                <div class="meliconnect-column meliconnect-is-3">

                    <p>
                        <strong>
                            <?php echo esc_html(
                                $attribute['name']
                            ); ?>
                        </strong>
                    </p>

                    <?php if (!empty($attribute['values'])) : ?>

                        <?php

                        $selected_label = '';

                        foreach ($attribute['values'] as $value) {

                            if (
                                (string) ($value['name'] ?? '')
                                === (string) $current_value
                            ) {
                                $selected_label =
                                    $value['name'];
                                break;
                            }
                        }

                        ?>

                        <p>
                            <?php echo esc_html(
                                $selected_label ?: '-'
                            ); ?>
                        </p>

                        <input
                            type="hidden"
                            name="chart_attributes[<?php echo esc_attr($attribute['id']); ?>]"
                            value="<?php echo esc_attr($current_value); ?>">

                    <?php else : ?>

                        <input
                            class="meliconnect-input"
                            type="text"
                            name="chart_attributes[<?php echo esc_attr($attribute['id']); ?>]"
                            value="<?php echo esc_attr($current_value); ?>">

                    <?php endif; ?>

                </div>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>

    <?php if (!empty($optional_attributes)) : ?>

        <div class="columns">

            <div class="column">

                <h5 class="meliconnect-subtitle meliconnect-is-6">

                    <strong>

                        <?php esc_html_e(
                            'Show Optional Data',
                            'meliconnect'
                        ); ?>

                    </strong>

                </h5>

            </div>

        </div>

        <div class="meliconnect-checkboxes meliconnect-mb-6">

            <?php foreach ($optional_attributes as $attribute) : ?>

                <label class="meliconnect-checkbox">

                    <input
                        type="checkbox"
                        class="meliconnect-column-toggle"
                        data-column="<?php echo esc_attr($attribute['id']); ?>">

                    <?php echo esc_html(
                        $attribute['name']
                    ); ?>

                </label>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>

    <div class="meliconnect-table-container">

        <table class="meliconnect-table meliconnect-is-striped meliconnect-is-hoverable meliconnect-is-fullwidth">

            <thead>

                <tr>

                    <th>
                        <?php esc_html_e(
                            'Variation Sizes : ',
                            'meliconnect'
                        ); ?>
                    </th>

                    <?php foreach ($table_attributes as $attribute) : ?>

                        <?php

                        $is_optional =
                            !$attribute['required']
                            &&
                            in_array(
                                $attribute['group'],
                                ['body', 'garment'],
                                true
                            );

                        ?>

                        <th
                            class="meliconnect-size-column column-<?php echo esc_attr($attribute['id']); ?>
                            <?php echo $is_optional ? ' meliconnect-hidden-column' : ''; ?>">

                            <?php echo esc_html(
                                $attribute['name']
                            ); ?>

                        </th>

                    <?php endforeach; ?>

                </tr>

            </thead>

            <tbody>

                <?php foreach ($grouped_variations as $group): ?>

                    <?php

                    $existing_row = $group['row_values'];

                    $size_key = $group['size'];

                    ?>

                    <tr>

                        <td class="meliconnect-size-column">

                            <?php echo esc_html(
                                $group['size']
                            ); ?>

                            <input
                                type="hidden"
                                name="size_chart_groups[<?php echo esc_attr($group['size']); ?>]"
                                value="<?php echo esc_attr(
                                            wp_json_encode(
                                                $group['variation_ids']
                                            )
                                        ); ?>">

                        </td>
                        <?php foreach ($table_attributes as $attribute) : ?>

                            <?php

                            $field_name = sprintf(
                                'size_chart[%s][%s]',
                                $size_key,
                                $attribute['id']
                            );

                            $is_optional =
                                !$attribute['required']
                                &&
                                in_array(
                                    $attribute['group'],
                                    ['body', 'garment'],
                                    true
                                );

                            ?>

                            <td
                                class="meliconnect-size-column column-<?php echo esc_attr($attribute['id']); ?>
                                <?php echo $is_optional ? ' meliconnect-hidden-column' : ''; ?>">

                                <?php if (
                                    isset($attribute['type'])
                                    && $attribute['type'] === 'range'
                                ) : ?>

                                    <?php

                                    $from_value =
                                        $existing_row[$attribute['from']]
                                        ?? '';

                                    $to_value =
                                        $existing_row[$attribute['to']]
                                        ?? '';

                                    ?>

                                    <div class="meliconnect-range-container">

                                        <input
                                            class="meliconnect-input meliconnect-input-range-1"
                                            type="number"
                                            placeholder="Desde"
                                            value="<?php echo esc_attr($from_value); ?>"
                                            name="size_chart[<?php echo esc_attr($size_key); ?>][<?php echo esc_attr($attribute['from']); ?>]">

                                        <input
                                            class="meliconnect-input meliconnect-input-range-2"
                                            type="number"
                                            placeholder="Hasta"
                                            value="<?php echo esc_attr($to_value); ?>"
                                            name="size_chart[<?php echo esc_attr($size_key); ?>][<?php echo esc_attr($attribute['to']); ?>]">

                                    </div>

                                <?php elseif (!empty($attribute['values'])) : ?>

                                    <?php

                                    $selected =
                                        $existing_row[$attribute['id']]
                                        ?? '';
                                    ?>



                                    <div class="meliconnect-select">

                                        <select
                                            name="<?php echo esc_attr($field_name); ?>">

                                            <option value="">
                                                Seleccionar
                                            </option>

                                            <?php foreach ($attribute['values'] as $value) : ?>

                                                <option
                                                    value="<?php echo esc_attr($value['id']); ?>"
                                                    <?php selected(
                                                        (string) $selected,
                                                        (string) $value['name']
                                                    ); ?>>

                                                    <?php echo esc_html(
                                                        $value['name']
                                                    ); ?>

                                                </option>

                                            <?php endforeach; ?>

                                        </select>

                                    </div>

                                <?php else : ?>

                                    <?php

                                    $value =
                                        $existing_row[$attribute['id']]
                                        ?? '';

                                    ?>

                                    <input
                                        class="meliconnect-input"
                                        type="text"
                                        name="<?php echo esc_attr($field_name); ?>"
                                        value="<?php echo esc_attr($value); ?>">

                                <?php endif; ?>

                            </td>

                        <?php endforeach; ?>

                    </tr>

                <?php endforeach; ?>

            </tbody>

        </table>

    </div>


    <div class="meliconnect-mt-4">

        <button
            type="button"
            class="meliconnect-button meliconnect-is-primary"
            id="meliconnect-save-size-chart">

            <?php esc_html_e(
                'Save Size Guide',
                'meliconnect'
            ); ?>

        </button>

    </div>

</div>