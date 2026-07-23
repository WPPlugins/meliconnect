<?php

namespace Meliconnect\Meliconnect\Core\UI\Components;



if (!defined('ABSPATH')) {
    exit;
}


class Notice
{


    public static function render(array $args = [])
    {


        $type = $args['type'] ?? 'info';

        $message = $args['message'] ?? '';

        ?>


        <div class="
            meliconnect-notification
            meliconnect-notification-<?php echo esc_attr($type); ?>
        ">


            <p>

                <?php echo esc_html($message); ?>

            </p>


        </div>


        <?php

    }


}