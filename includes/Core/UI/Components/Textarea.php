<?php

namespace Meliconnect\Meliconnect\Core\UI\Components;

if (!defined('ABSPATH')) {
    exit;
}

class Textarea
{
    public static function render(array $args = []): void
    {
        $id          = $args['id'] ?? '';
        $name        = $args['name'] ?? '';
        $label       = $args['label'] ?? '';
        $value       = $args['value'] ?? '';
        $placeholder = $args['placeholder'] ?? '';
        $rows        = $args['rows'] ?? 5;
        $required    = $args['required'] ?? false;
        $disabled    = $args['disabled'] ?? false;
        $readonly    = $args['readonly'] ?? false;
        $class       = $args['class'] ?? '';
        $wrapper     = $args['wrapper'] ?? true;
        $attributes  = $args['attributes'] ?? [];

        if ($wrapper) :
?>
            <div class="meliconnect-field <?php echo esc_attr($class); ?>">

                <?php if (!empty($label)) : ?>
                    <label class="meliconnect-label" for="<?php echo esc_attr($id); ?>">
                        <?php echo esc_html($label); ?>
                    </label>
                <?php endif; ?>

                <div class="meliconnect-control">
                <?php
            endif;
                ?>

                <textarea
                    class="meliconnect-textarea"

                    <?php if (!empty($id)) : ?>
                    id="<?php echo esc_attr($id); ?>"
                    <?php endif; ?>

                    <?php if (!empty($name)) : ?>
                    name="<?php echo esc_attr($name); ?>"
                    <?php endif; ?>

                    rows="<?php echo (int) $rows; ?>"

                    <?php disabled($disabled); ?>

                    <?php echo $readonly ? 'readonly' : ''; ?>

                    <?php if ($required) : ?>
                    required
                    <?php endif; ?>

                    <?php foreach ($attributes as $attribute => $attribute_value) : ?>
                    <?php echo esc_attr($attribute); ?>="<?php echo esc_attr($attribute_value); ?>"
                    <?php endforeach; ?>><?php echo esc_textarea($value); ?></textarea>

                <?php
                if ($wrapper) :
                ?>
                </div>

            </div>
<?php
                endif;
            }
        }
