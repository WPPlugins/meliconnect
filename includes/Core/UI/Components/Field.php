<?php

namespace Meliconnect\Meliconnect\Core\UI\Components;

if (!defined('ABSPATH')) {
    exit;
}


class Field
{

    public static function render($args = [])
    {

        $label = $args['label'] ?? '';

        $content = $args['content'] ?? null;

        ?>


        <div class="meliconnect-field">


            <?php if($label): ?>

                <label class="meliconnect-label">

                    <?php echo esc_html($label); ?>

                </label>

            <?php endif; ?>



            <div class="meliconnect-control">


                <?php

                if(is_callable($content)){

                    call_user_func($content);

                }

                ?>


            </div>


        </div>


        <?php

    }

}