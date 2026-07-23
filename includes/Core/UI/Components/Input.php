<?php

namespace Meliconnect\Meliconnect\Core\UI\Components;

if (!defined('ABSPATH')) {
    exit;
}

class Input
{

    public static function render(array $args = [])
    {

        $type = $args['type'] ?? 'text';

        $id = $args['id'] ?? '';

        $name = $args['name'] ?? '';

        $value = $args['value'] ?? '';

        $placeholder = $args['placeholder'] ?? '';

        $label = $args['label'] ?? '';

        $help = $args['help'] ?? '';

        $class = $args['class'] ?? '';

        $disabled = $args['disabled'] ?? false;

        $readonly = $args['readonly'] ?? false;

        $required = $args['required'] ?? false;

        $wrapper = $args['wrapper'] ?? false;

        $attributes = $args['attributes'] ?? [];


        if ($wrapper) :
        ?>

            <div class="meliconnect-field">


                <?php if (!empty($label)) : ?>

                    <label
                        class="meliconnect-label"
                        <?php if ($id) : ?>
                            for="<?php echo esc_attr($id); ?>"
                        <?php endif; ?>
                    >

                        <?php echo esc_html($label); ?>

                    </label>

                <?php endif; ?>



                <div class="meliconnect-control">

        <?php
        endif;
        ?>



        <input

            class="meliconnect-input <?php echo esc_attr($class); ?>"

            type="<?php echo esc_attr($type); ?>"


            <?php if ($id) : ?>

                id="<?php echo esc_attr($id); ?>"

            <?php endif; ?>


            <?php if ($name) : ?>

                name="<?php echo esc_attr($name); ?>"

            <?php endif; ?>


            value="<?php echo esc_attr($value); ?>"


            <?php if ($placeholder) : ?>

                placeholder="<?php echo esc_attr($placeholder); ?>"

            <?php endif; ?>


            <?php disabled($disabled); ?>


            <?php if ($readonly) : ?>

                readonly

            <?php endif; ?>


            <?php if ($required) : ?>

                required

            <?php endif; ?>



            <?php foreach ($attributes as $key => $attribute_value) : ?>

                <?php echo esc_attr($key); ?>="<?php echo esc_attr($attribute_value); ?>"

            <?php endforeach; ?>


        >




        <?php if (!empty($help)) : ?>

            <p class="meliconnect-help">

                <?php echo esc_html($help); ?>

            </p>

        <?php endif; ?>




        <?php

        if ($wrapper) :
        ?>

                </div>

            </div>

        <?php
        endif;


    }

}