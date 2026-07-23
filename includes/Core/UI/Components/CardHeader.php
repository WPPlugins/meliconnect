<?php

namespace Meliconnect\Meliconnect\Core\UI\Components;

if (!defined('ABSPATH')) {
    exit;
}

class CardHeader
{
    public static function render(array $args = [])
    {
        $title         = $args['title'] ?? '';
        $description   = $args['description'] ?? '';
        $collapsible   = !empty($args['collapsible']);
?>

<div class="meliconnect-card-header">

    <div class="meliconnect-columns meliconnect-is-vcentered">

        <div class="meliconnect-column">

            <?php if (!empty($title)) : ?>

                <h3 class="meliconnect-card-title">
                    <?php echo esc_html($title); ?>
                </h3>

            <?php endif; ?>

            <?php if (!empty($description)) : ?>

                <p class="meliconnect-card-description">
                    <?php echo esc_html($description); ?>
                </p>

            <?php endif; ?>

        </div>

        <?php if ($collapsible) : ?>

            <div class="meliconnect-column meliconnect-is-narrow">

                <button
                    type="button"
                    class="meliconnect-card-toggle">

                    <span class="dashicons dashicons-arrow-down-alt2"></span>

                </button>

            </div>

        <?php endif; ?>

    </div>

</div>

<?php
    }
}