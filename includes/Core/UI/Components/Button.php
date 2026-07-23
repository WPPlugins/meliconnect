<?php

namespace Meliconnect\Meliconnect\Core\UI\Components;

if (!defined('ABSPATH')) {
    exit;
}

class Button
{
    public static function render(array $args = []): void
    {
        $id         = $args['id'] ?? '';
        $type       = $args['type'] ?? 'button';
        $variant    = $args['variant'] ?? 'primary';
        $text       = $args['text'] ?? '';
        $loading    = $args['loading'] ?? false;
        $disabled   = $args['disabled'] ?? false;
        $fullWidth  = $args['full_width'] ?? false;
        $class      = $args['class'] ?? '';
        $attributes = $args['attributes'] ?? [];

        $classes = [
            'meliconnect-button',
            'meliconnect-button-' . $variant,
        ];

        if ($fullWidth) {
            $classes[] = 'meliconnect-is-fullwidth';
        }

        if (!empty($class)) {
            $classes[] = $class;
        }

        ?>

        <button

            <?php if ($id) : ?>
                id="<?php echo esc_attr($id); ?>"
            <?php endif; ?>

            type="<?php echo esc_attr($type); ?>"

            class="<?php echo esc_attr(implode(' ', array_filter($classes))); ?>"

            <?php disabled($disabled); ?>

            <?php foreach ($attributes as $name => $value) : ?>
                <?php echo esc_attr($name); ?>="<?php echo esc_attr($value); ?>"
            <?php endforeach; ?>

        >

            <span class="meliconnect-button-text">
                <?php echo esc_html($text); ?>
            </span>

            <?php if ($loading) : ?>

                <span class="meliconnect-spinner meliconnect-is-hidden">

                    <span class="meliconnect-loader"></span>

                </span>

            <?php endif; ?>

        </button>

        <?php
    }
}