<?php

use Meliconnect\Meliconnect\Core\Helpers\Helper;

$children = $data['children'] ?? array();
?>

<div id="meliconnect-importer-table-family-modal" class="meliconnect-table-container">

    <table class="meliconnect-table meliconnect-is-bordered meliconnect-is-narrow meliconnect-is-fullwidth meliconnect-is-striped meliconnect-is-hoverable">

        <thead>
            <tr>
                <th><?php esc_html_e('Listing ID', 'meliconnect'); ?></th>
                <th><?php esc_html_e('Title', 'meliconnect'); ?></th>
                <th><?php esc_html_e('User Product ID', 'meliconnect'); ?></th>
                <th><?php esc_html_e('Family ID', 'meliconnect'); ?></th>
                <th><?php esc_html_e('Price', 'meliconnect'); ?></th>
                <th><?php esc_html_e('Stock', 'meliconnect'); ?></th>
                <th><?php esc_html_e('Status', 'meliconnect'); ?></th>
            </tr>
        </thead>

        <tbody>

            <?php foreach ($children as $child) : ?>

                <?php
                $response = json_decode(
                    $child['meli_response'] ?? '',
                    true
                );

                ?>

                <tr>
                    <td>

                        <?php if (! empty($response['permalink'])) : ?>

                            <a  
                                href="<?php echo esc_url($response['permalink']); ?>"
                                target="_blank"
                                rel="noopener noreferrer">
                                <?php echo esc_html($child['meli_listing_id']); ?>
                            </a>

                            <br>

                            <p class="meliconnect-mt-2">
                                <a
                                    class="meliconnect-is-link"
                                    href="<?php echo esc_url($response['permalink']); ?>"
                                    target="_blank"
                                    rel="noopener noreferrer">
                                    <?php echo Helper::meliconnectPrintTag(
                                        esc_html__('View in Meli', 'meliconnect'),
                                        'meliconnect-is-link'
                                    ); ?>
                                </a>
                        </p>

                        <?php else : ?>

                            <?php echo esc_html($child['meli_listing_id']); ?>

                        <?php endif; ?>

                    </td>

                    <td class="meliconnect-title-column">
                        <?php echo esc_html(
                            $response['title']
                                ?? $child['meli_listing_title']
                        ); ?>
                    </td>

                    <td>
                        <?php echo esc_html(
                            $child['meli_user_product_id']
                        ); ?>
                    </td>

                    <td>
                        <?php echo esc_html(
                            $response['family_id']
                        ); ?>
                    </td>

                    <td>
                        <?php echo esc_html(
                            $response['price'] ?? ''
                        ); ?>
                    </td>

                    <td>
                        <?php echo esc_html(
                            $response['available_quantity'] ?? ''
                        ); ?>
                    </td>

                    <td>
                        <?php
                        echo Helper::meliconnectPrintTag(
                            $child['meli_status'],
                            $child['meli_status'] === 'active'
                                ? 'meliconnect-is-success'
                                : 'meliconnect-is-danger'
                        );
                        ?>
                    </td>
                </tr>

            <?php endforeach; ?>

        </tbody>

    </table>

</div>