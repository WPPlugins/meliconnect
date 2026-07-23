<?php

namespace Meliconnect\Meliconnect\Core\UI\Components;

use Meliconnect\Meliconnect\Core\UI;

if (!defined('ABSPATH')) {
    exit;
}

class Adjustment
{
    public static function render(array $args = []): void
    {
?>

        <div class="meliconnect-adjustment-card">

            <h3 class="meliconnect-adjustment-title">
                <?php echo esc_html($args['title'] ?? ''); ?>
            </h3>


            <div class="meliconnect-columns">

                <?php if (!empty($args['operand'])) : ?>

                    <div class="meliconnect-column">

                        <?php UI::select($args['operand']); ?>

                    </div>

                <?php endif; ?>

                <div class="meliconnect-column">

                    <?php UI::input($args['amount']); ?>

                </div>

                <?php if (!empty($args['unit'])) : ?>

                    <div class="meliconnect-column">

                        <?php UI::select($args['unit']); ?>

                    </div>

                <?php endif; ?>

            </div>

        </div>

<?php
    }
}
