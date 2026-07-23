<div id="meliconnect-category-manager-section">
    <p class="form-field meliconnect_general_category_field">



        <span class="wrap">

            <div class="meliconnect-category-manager">

                <input
                    type="hidden"
                    id="meliconnect_selected_category_id"
                    value="">

                <input type="text" id="subcategory-tree-input" name="template[subcategory_tree]" style="display:none;" value="<?php echo esc_attr($form_values['category_path'] ?? ''); ?>">
                <input type="text" id="meliconnect-category-name-input" name="template[category_name]" style="display:none;" value="<?php echo esc_attr($form_values['category_name'] ?? ''); ?>">
                <input type="text" id="meliconnect_general_category_id_input" name="template[category_id]" value="<?php echo esc_attr($form_values['category_id'] ?? ''); ?>" style="display: none;">


                <?php if (!empty($form_values['category_id'])) : ?>

                    <div class="meliconnect-step-row meliconnect-column-disabled">

                        <div class="meliconnect-columns">
                            <div class="meliconnect-column meliconnect-is-9 meliconnect-step-content">
                                <div><?php echo esc_html($form_values['category_name'] ?? 'undefined name'); ?></div>

                                <div>
                                    <?php echo esc_html($form_values['category_path'] ?? 'undefined path'); ?>
                                </div>
                            </div>

                            <div class="meliconnect-column meliconnect-is-3 meliconnect-step-action">
                                <button
                                    type="button"
                                    id="meliconnect-remove-category"
                                    class="meliconnect-button meliconnect-is-small meliconnect-is-outlined meliconnect-is-primary">
                                    <?php esc_html_e('Change Category', 'meliconnect'); ?>
                                </button>
                            </div>
                        </div>


                    </div>

                <?php endif; ?>

                <div
                    id="meliconnect-category-selector"
                    <?php echo !empty($form_values['category_id'])
                        ? 'style="display:none;"'
                        : ''; ?>>

                    <!-- Predictor -->

                    <div id="meliconnect-predictor-section">
                        <p>
                            <?php esc_html_e('Search Category', 'meliconnect'); ?>
                        </p>
                        <div class="meliconnect-search-row">

                            <input
                                type="text"
                                id="meliconnect-category-search"
                                class="meliconnect-input"
                                value="<?php echo esc_attr(get_the_title($woo_product_id)); ?>">

                            <button
                                type="button"
                                id="meliconnect-search-category"
                                class="meliconnect-button meliconnect-is-primary">

                                <?php esc_html_e('Search', 'meliconnect'); ?>

                            </button>

                        </div>

                        <div id="meliconnect-predictor-root" style="margin-bottom:10px;"></div>

                        <div
                            id="meliconnect-predictor-results"
                            style="display:none;">
                        </div>

                        <button
                            type="button"
                            id="meliconnect-toggle-manual"
                            class="meliconnect-button meliconnect-is-outlined meliconnect-is-primary meliconnect-is-small meliconnect-mt-5">

                            <i class="fas fa-sitemap meliconnect-mr-2"></i>

                            <?php esc_html_e(
                                'Browse Categories Manually',
                                'meliconnect'
                            ); ?>

                        </button>
                    </div>

                    <!-- Manual selector -->

                    <div
                        id="meliconnect-manual-selector"
                        style="display:none;">
                        <p>
                            <?php esc_html_e('Select Category', 'meliconnect'); ?>
                        </p>
                        <p>

                            <select id="meliconnect_general_category_id">

                                <option value="">
                                    <?php esc_html_e(
                                        'Select a category',
                                        'meliconnect'
                                    ); ?>
                                </option>

                            </select>

                        </p>

                        <div id="subcategory-tree-selector"></div>

                        <p class="meliconnect-mt-3">

                            <button
                                type="button"
                                id="meliconnect-toggle-manual-back"
                                class="meliconnect-button meliconnect-is-outlined meliconnect-is-primary meliconnect-is-small meliconnect-mt-5">

                                <i class="fas fa-arrow-left meliconnect-mr-2"></i>

                                <?php esc_html_e(
                                    'Back to Category Suggestions',
                                    'meliconnect'
                                ); ?>

                            </button>

                        </p>

                    </div>

                </div>

                <div
                    id="meliconnect-category-actions"
                    style="display:none;">

                    <p id="meliconnect-selected-category-path" class="meliconnect-mb-5"></p>

                    <div class="meliconnect-buttons meliconnect-are-small meliconnect-m-2">
                        <button
                            type="button"
                            id="meliconnect-save-category"
                            class="meliconnect-button meliconnect-is-success meliconnect-is-outlined">

                            <?php esc_html_e(
                                'Save Category',
                                'meliconnect'
                            ); ?>

                        </button>

                        <button
                            type="button"
                            id="meliconnect-cancel-category"
                            class="meliconnect-button">

                            <?php esc_html_e(
                                'Cancel',
                                'meliconnect'
                            ); ?>

                        </button>
                    </div>

                </div>

            </div>

        </span>

    </p>

</div>