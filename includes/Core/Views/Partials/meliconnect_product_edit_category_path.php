<?php
if (!defined('ABSPATH')) {
    exit;
}
?>

<div id="meliconnect-category-path-section" class="meliconnect-mb-3">
    <div class="options_group">

        <?php if (!empty($category_name)) : ?>

            <p class="form-field meliconnect-mt-2">

                <label>
                    <?php esc_html_e('Selected Category', 'meliconnect'); ?>:
                </label>

                <strong class="meliconnect-selected-category-title">
                    <?php echo esc_html($category_name); ?>
                </strong>

            </p>

        <?php endif; ?>

        <div class="meliconnect-category-path-row meliconnect-mt-2">
            <?php if (!empty($path_from_root)) : ?>
                <label class="meliconnect-selected-category-span">
                    <?php esc_html_e('Category Root', 'meliconnect'); ?>:
                </label>
            <?php endif; ?>

            <nav class="meliconnect-category-path meliconnect-breadcrumb meliconnect-is-small meliconnect-has-succeeds-separator" aria-label="breadcrumbs">

                <ul>
                    <?php
                    $current_path = [];
                    ?>
                    <?php foreach ($path_from_root as $parent) : ?>

                        <?php
                        $current_path[] = $parent->name;
                        ?>

                        <li>

                            <a
                                href="#"
                                class="meliconnect-category-link meliconnect-use-category"
                                data-category-id="<?php echo esc_attr($parent->id); ?>"
                                data-category-name="<?php echo esc_attr($parent->name); ?>"
                                data-category-path="<?php echo esc_attr(implode(' > ', $current_path)); ?>">

                                <?php echo esc_html($parent->name); ?>

                            </a>

                        </li>

                    <?php endforeach; ?>

                    <?php if (!empty($path_from_root)) : ?>

                        <li>
                            <a href="#" class="meliconnect-category-link meliconnect-use-category" data-category-id="0" data-category-path="0">
                                <i class="fas fa-times" aria-hidden="true"></i>
                            </a>
                        </li>

                    <?php endif; ?>

                </ul>

            </nav>

        </div>

    </div>
</div>