<?php

$error = $data['error'] ?? [];


/**
 * HUB ERROR
 */
if (!empty($error['hub_error'])) :
?>


    <article class="meliconnect-message meliconnect-is-danger">

        <div class="meliconnect-message-header">
            <?php esc_html_e('Connection Error', 'meliconnect'); ?>
        </div>

        <div class="meliconnect-message-body">

            <p>
                <?php echo esc_html($error['hub_error']); ?>
            </p>

        </div>

    </article>

<?php

/**
 * SPLIT MODE
 */
elseif (
    is_array($error) &&
    isset($error['mode']) &&
    $error['mode'] === 'split' &&
    !empty($error['variations'])
) :

?>

    <div class="meliconnect-content meliconnect-has-text-left">

        <div class="meliconnect-notification meliconnect-is-warning meliconnect-mb-4">

            <strong>
                <?php echo (int) ($error['summary']['failed_variations'] ?? 0); ?>
            </strong>

            failed variations of

            <strong>
                <?php echo (int) ($error['summary']['total_variations'] ?? 0); ?>
            </strong>

        </div>

        <?php foreach ($error['variations'] as $variation) : ?>

            <?php if (($variation['status'] ?? '') !== 'failed') continue; ?>

            <details class="meliconnect-box meliconnect-mb-3">

                <summary style="cursor:pointer;font-weight:600">

                    <?php
                    // La variación puede haber sido borrada después del error guardado.
                    $variation_id = (int) ($variation['variation_id'] ?? 0);
                    $wc_variation = $variation_id ? wc_get_product($variation_id) : false;

                    if ($wc_variation instanceof \WC_Product) {
                        $variation_name = trim(
                            wp_strip_all_tags(
                                $wc_variation->get_formatted_name()
                            )
                        );
                    } else {
                        // Nombre guardado en el reporte al exportar (no está en reportes viejos).
                        $stored_name = is_string($variation['variation_name'] ?? null)
                            ? trim(wp_strip_all_tags($variation['variation_name']))
                            : '';

                        $variation_name = $stored_name !== ''
                            /* translators: 1: variation name, 2: variation ID */
                            ? sprintf(__('%1$s (variation #%2$d no longer exists)', 'meliconnect'), $stored_name, $variation_id)
                            /* translators: %d: variation ID */
                            : sprintf(__('Variation #%d (no longer exists)', 'meliconnect'), $variation_id);
                    }

                    echo esc_html($variation_name);
                    ?>

                </summary>

                <div class="meliconnect-mt-3">

                    <div style="margin-bottom:10px;">

                        <a
                            href="#"
                            class="meliconnect-button meliconnect-is-info meliconnect-copy-variation-json"
                            data-variation-id="<?php echo (int) ($variation['variation_id'] ?? 0); ?>">
                            <?php esc_html_e('Copy JSON Sent', 'meliconnect'); ?>
                        </a>

                    </div>

                    <?php if (!empty($variation['errors']['item'])) : ?>

                        <article class="meliconnect-message meliconnect-is-danger meliconnect-mb-3">

                            <div class="meliconnect-message-header">
                                <?php esc_html_e('Item errors', 'meliconnect'); ?>
                            </div>

                            <div class="meliconnect-message-body">

                                <ul>

                                    <?php foreach ($variation['errors']['item'] as $itemError) : ?>

                                        <li>
                                            <?php echo esc_html($itemError); ?>
                                        </li>

                                    <?php endforeach; ?>

                                </ul>

                            </div>

                        </article>

                    <?php endif; ?>

                    <?php if (!empty($variation['errors']['description'])) : ?>

                        <article class="meliconnect-message meliconnect-is-warning">

                            <div class="meliconnect-message-header">
                                <?php esc_html_e('Description errors', 'meliconnect'); ?>
                            </div>

                            <div class="meliconnect-message-body">

                                <ul>

                                    <?php foreach ($variation['errors']['description'] as $descriptionError) : ?>

                                        <li>
                                            <?php echo esc_html($descriptionError); ?>
                                        </li>

                                    <?php endforeach; ?>

                                </ul>

                            </div>

                        </article>

                    <?php endif; ?>

                </div>

            </details>

        <?php endforeach; ?>

        <!-- <details class="meliconnect-mt-4">

            <summary style="cursor:pointer">
                Raw JSON
            </summary>

            <pre
                style="
                margin-top:10px;
                max-height:300px;
                overflow:auto;
                text-align:left;
            "><?php echo esc_html(wp_json_encode($error, JSON_PRETTY_PRINT)); ?></pre>

        </details> -->

    </div>

<?php

/**
 * SINGLE MODE
 */
elseif (
    is_array($error) &&
    isset($error['mode']) &&
    $error['mode'] === 'single'
) :

?>

    <div class="meliconnect-content meliconnect-has-text-left">

        <?php if (!empty($error['errors']['item'])) : ?>

            <article class="meliconnect-message meliconnect-is-danger meliconnect-mb-3">

                <div class="meliconnect-message-header">
                    <?php esc_html_e('Item errors', 'meliconnect'); ?>
                </div>

                <div class="meliconnect-message-body">

                    <ul>

                        <?php foreach ($error['errors']['item'] as $itemError) : ?>

                            <li>
                                <?php echo esc_html($itemError); ?>
                            </li>

                        <?php endforeach; ?>

                    </ul>

                </div>

            </article>

        <?php endif; ?>

        <?php if (!empty($error['errors']['description'])) : ?>

            <article class="meliconnect-message meliconnect-is-warning">

                <div class="meliconnect-message-header">
                    <?php esc_html_e('Description errors', 'meliconnect'); ?>
                </div>

                <div class="meliconnect-message-body">

                    <ul>

                        <?php foreach ($error['errors']['description'] as $descriptionError) : ?>

                            <li>
                                <?php echo esc_html($descriptionError); ?>
                            </li>

                        <?php endforeach; ?>

                    </ul>

                </div>

            </article>

        <?php endif; ?>

    </div>

<?php else : ?>

    <pre style="text-align:left">
<?php echo esc_html(wp_json_encode($error, JSON_PRETTY_PRINT)); ?>
    </pre>

<?php endif; ?>