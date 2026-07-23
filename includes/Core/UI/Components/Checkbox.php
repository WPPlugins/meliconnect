<?php

namespace Meliconnect\Meliconnect\Core\UI\Components;

if (!defined('ABSPATH')) {
    exit;
}

class Checkbox
{

    public static function render(array $args = [])
    {

        $id = $args['id'] ?? '';

        $name = $args['name'] ?? '';

        $label = $args['label'] ?? '';

        $value = $args['value'] ?? '1';

        $checked = $args['checked'] ?? false;

        $disabled = $args['disabled'] ?? false;

        $help = $args['help'] ?? '';

        $class = $args['class'] ?? '';


        ?>

        <div class="meliconnect-field">


            <input

                type="checkbox"

                id="<?php echo esc_attr($id); ?>"

                name="<?php echo esc_attr($name); ?>"

                class="switch meliconnect-is-rounded is-warning <?php echo esc_attr($class); ?>"

                value="<?php echo esc_attr($value); ?>"

                <?php checked($checked); ?>

                <?php disabled($disabled); ?>

            >



            <?php if (!empty($label)) : ?>

                <label
                    for="<?php echo esc_attr($id); ?>"
                    class="meliconnect-label">

                    <?php echo esc_html($label); ?>

                </label>

            <?php endif; ?>


        </div>



        <?php if (!empty($help)) : ?>

            <div class="meliconnect-checkbox-help">

                <p class="meliconnect-help">

                    <?php echo esc_html($help); ?>

                </p>

            </div>

        <?php endif; ?>


        <?php

    }

}