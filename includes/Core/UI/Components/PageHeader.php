<?php

namespace Meliconnect\Meliconnect\Core\UI\Components;

if (!defined('ABSPATH')) {
    exit;
}

class PageHeader
{
    public static function render(array $args = []): void
    {
        $title = $args['title'] ?? '';
        $description = $args['description'] ?? '';

        ?>

        <div class="meliconnect-page-header">

            <?php if (!empty($title)) : ?>

                <h2 class="meliconnect-page-title">
                    <?php echo esc_html($title); ?>
                </h2>

            <?php endif; ?>

            <?php if (!empty($description)) : ?>

                <p class="meliconnect-page-description">
                    <?php echo esc_html($description); ?>
                </p>

            <?php endif; ?>

        </div>

        <?php
    }
}