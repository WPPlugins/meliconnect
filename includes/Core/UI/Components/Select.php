<?php

namespace Meliconnect\Meliconnect\Core\UI\Components;

if (!defined('ABSPATH')) {
    exit;
}

class Select
{

    public static function render(array $args = [])
    {

        $id = $args['id'] ?? '';

        $name = $args['name'] ?? '';

        $label = $args['label'] ?? '';

        $options = $args['options'] ?? [];

        $value = $args['value'] ?? '';

        $placeholder = $args['placeholder'] ?? '';

        $disabled = $args['disabled'] ?? false;

        $multiple = $args['multiple'] ?? false;

        $required = $args['required'] ?? false;

        $class = $args['class'] ?? '';

        $attributes = $args['attributes'] ?? [];

?>


        <div class="meliconnect-field <?php echo esc_attr($class); ?>">


            <?php if (!empty($label)) : ?>

                <label class="meliconnect-label">

                    <?php echo esc_html($label); ?>

                </label>

            <?php endif; ?>



            <div class="meliconnect-control">


                <div class="meliconnect-select meliconnect-is-fullwidth">


                    <select


                        <?php if (!empty($id)) : ?>

                        id="<?php echo esc_attr($id); ?>"

                        <?php endif; ?>


                        <?php if (!empty($name)) : ?>

                        name="<?php echo esc_attr($name); ?>"

                        <?php endif; ?>


                        <?php if ($multiple) : ?>

                        multiple

                        <?php endif; ?>


                        <?php if ($required) : ?>

                        required

                        <?php endif; ?>


                        <?php disabled($disabled); ?>


                        <?php foreach ($attributes as $attribute => $attribute_value) : ?>

                        <?php echo esc_attr($attribute); ?>="<?php echo esc_attr($attribute_value); ?>"

                        <?php endforeach; ?>>



                        <?php if (!empty($placeholder)) : ?>

                            <option value="">

                                <?php echo esc_html($placeholder); ?>

                            </option>

                        <?php endif; ?>




                        <?php foreach ($options as $key => $label) : ?>


                            <option

                                value="<?php echo esc_attr($key); ?>"

                                <?php selected($value, $key); ?>>

                                <?php echo esc_html($label); ?>

                            </option>


                        <?php endforeach; ?>



                    </select>


                </div>


            </div>


        </div>


<?php

    }
}
