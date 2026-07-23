<?php

namespace Meliconnect\Meliconnect\Core\UI\Components;

if (!defined('ABSPATH')) {
    exit;
}

class Card
{



    public static function render(array $args = []): void
    {
        $id = $args['id'] ?? '';
        $class = $args['class'] ?? '';

        $content_class = $args['content_class'] ?? '';
        $footer_class  = $args['footer_class'] ?? '';

        $header  = $args['header'] ?? null;
        $content = $args['content'] ?? null;
        $footer  = $args['footer'] ?? null;

        /*
        |--------------------------------------------------------------------------
        | Collapse
        |--------------------------------------------------------------------------
        */

        $collapse = $args['collapse'] ?? 'never';

        $isCollapsible = in_array(
            $collapse,
            ['expanded', 'collapsed'],
            true
        );

        $isCollapsed = $collapse === 'collapsed';

?>

        <div

            <?php if (!empty($id)) : ?>
            id="<?php echo esc_attr($id); ?>"
            <?php endif; ?>

            class="
                meliconnect-card
                <?php echo esc_attr($class); ?>
                <?php echo $isCollapsible ? ' meliconnect-card-collapsible' : ''; ?>
                <?php echo $isCollapsed ? ' meliconnect-is-collapsed' : ''; ?>
            "

            <?php if ($isCollapsible) : ?>
            data-collapse="<?php echo esc_attr($collapse); ?>"
            <?php endif; ?>>

            <?php if ($header) : ?>

                <?php
                if (is_callable($header)) {
                    $header();
                } else {
                    echo $header;
                }
                ?>

            <?php endif; ?>


            <?php if ($content) : ?>

                <div class="meliconnect-card-content <?php echo esc_attr($content_class); ?>">

                    <?php

                    if (is_callable($content)) {
                        $content();
                    } else {
                        echo $content;
                    }

                    ?>

                </div>

            <?php endif; ?>


            <?php if ($footer) : ?>

                <div class="meliconnect-card-footer <?php echo esc_attr($footer_class); ?>">

                    <?php

                    if (is_callable($footer)) {
                        $footer();
                    } else {
                        echo $footer;
                    }

                    ?>

                </div>

            <?php endif; ?>

        </div>

<?php
    }
}
