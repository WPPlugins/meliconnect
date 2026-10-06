<div id="meliconnect-category-predictions-section" class="meliconnect-my-4">
    <?php if (empty($predictions)) : ?>

        <div class="meliconnect-notification meliconnect-is-warning">
            <?php esc_html_e('No categories found.', 'meliconnect'); ?>
        </div>

    <?php else : ?>

        <div class="meliconnect-category-predictions">

            <?php foreach ($predictions as $prediction) : ?>

                <?php
                $path = [];

                foreach ($prediction->path_from_root ?? [] as $node) {
                    $path[] = $node->name;
                }

                $category_path = implode(' > ', $path);
                ?>

                <a
                    href="#"
                    class="meliconnect-category-link meliconnect-category-card meliconnect-use-category"
                    data-category-id="<?php echo esc_attr($prediction->category_id); ?>"
                    data-category-path="<?php echo esc_attr($category_path); ?>"
                    data-category-name="<?php echo esc_attr($prediction->category_name); ?>">

                    <div class="meliconnect-category-card__content">

                        <div class="meliconnect-category-card__title">
                            <?php echo esc_html($prediction->category_name); ?>
                        </div>

                        <div class="meliconnect-category-card__path">
                            <?php echo esc_html($category_path); ?>
                        </div>

                        <div class="meliconnect-category-card__stats meliconnect-mt-2">
                            <span><?php esc_html_e('Attributes', 'meliconnect'); ?></span>
                            <span class="meliconnect-flag meliconnect-flag-success">
                                <i class="fas fa-asterisk"></i>
                                <?php echo (int) $prediction->stats['required_attributes']; ?>
                                <?php esc_html_e('Required', 'meliconnect'); ?>
                            </span>

                            <?php if ($prediction->stats['catalog_required_attributes'] > 0) : ?>

                                <span class="meliconnect-flag meliconnect-flag-info">
                                    <i class="fas fa-book"></i>
                                    <?php echo (int) $prediction->stats['catalog_required_attributes']; ?>
                                    <?php esc_html_e('Catalog', 'meliconnect'); ?>
                                </span>

                            <?php endif; ?>

                            <?php if ($prediction->stats['variation_attributes'] > 0) : ?>

                                <span class="meliconnect-flag meliconnect-flag-warning">
                                    <i class="fas fa-layer-group"></i>
                                    <?php echo (int) $prediction->stats['variation_attributes']; ?>
                                    <?php esc_html_e('Variations', 'meliconnect'); ?>
                                </span>

                            <?php endif; ?>

                            <?php if ($prediction->stats['supports_size_guide']) : ?>

                                <span class="meliconnect-flag meliconnect-flag-primary">
                                    <i class="fas fa-ruler"></i>
                                    <?php esc_html_e('Size Guide', 'meliconnect'); ?>
                                </span>

                            <?php endif; ?>

                        </div>

                    </div>



                    <div class="meliconnect-category-card__action">
                        <i class="fas fa-chevron-right"></i>
                    </div>

                </a>





            <?php endforeach; ?>

        </div>

    <?php endif; ?>
</div>