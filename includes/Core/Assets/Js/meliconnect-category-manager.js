jQuery(function ($) {

    var currentCategoryId =
        $('#meliconnect_current_category_id').val();

    var selectedCategoryId = null;
    var manualInitialized = false;



    if (currentCategoryId) {
        console.log('currentCategory', currentCategoryId);

        $('#meliconnect-current-category-container')
            .show();

        $('#meliconnect-category-selector')
            .hide();

        $('#meliconnect-category-actions')
            .hide();

    }

    /* ---------------------------------------------------
     * HELPERS
     * --------------------------------------------------- */

    function getSellerId() {
        return $('#template\\[seller_meli_id\\]').val();
    }

    function ajaxLoadCategory(categoryId) {
        return $.ajax({
            url: meliconnect_translations.admin_ajax_url,
            type: 'POST',
            data: {
                action: 'meliconnect_load_meli_categories',
                category_id: categoryId,
                seller_id: getSellerId(),
                nonce: meliconnect_translations.meliconnect_load_meli_categories_nonce
            }
        });
    }



    function showPendingCategory(categoryId, categoryName, categoryPath) {

        selectedCategoryId = categoryId;

        /* console.trace(
            'Selected category',
            categoryId, '--',
            categoryName, '--',
            categoryPath
        ); */

        $('#meliconnect_selected_category_id').val(categoryId);

        $('#meliconnect_general_category_id_input').val(categoryId);

        $('#subcategory-tree-input').val(categoryPath);

        $('#meliconnect-category-name-input').val(categoryName);

        $('#meliconnect-selected-category-path').html(categoryPath);

        $('#meliconnect-category-actions').show();

        $('#meliconnect-category-selector').hide();
    }

    function renderManualSelector(response) {

        const $select =
            $('#meliconnect_general_category_id');

        if ($select.hasClass('select2-hidden-accessible')) {
            $select.selectWoo('destroy');
        }

        $select.html(response.data.options || '');

        $select.selectWoo({
            width: '50%',
            placeholder: 'Search category...',
            allowClear: true
        });

        $('#subcategory-tree-selector')
            .html(response.data.path_from_route_html || '');
    }

    function handleManualResponse(response) {

        if (!response.success) return;

        const hasChildren =
            response.data.options &&
            response.data.options.trim() !== '';

        if (hasChildren) {

            renderManualSelector(response);
            return;
        }

        // leaf category
        //console.log('handleManualResponse');

        //console.log(response);

        showPendingCategory(
            response.data.category_id,
            response.data.category_name,
            response.data.path_from_route_string
        );
    }

    function initManualSelector() {

        const categoryId = currentCategoryId || 0;

        console.log('initManualSelector', categoryId);

        ajaxLoadCategory(categoryId)
            .done(function (response) {

                if (!response.success) return;

                renderManualSelector(response);
            });
    }

    function handleLeafCategory(response) {

        const categoryId = response.data.category_id;
        const categoryPath = response.data.path_from_route_html;
        const categoryName = response.data.category_name;

        MeliconSwal.fire({
            title: 'This is a final category',
            html: `
            <p>
                You have reached the last level category.
            </p>
            <p>
                Do you want to use it?
            </p>
        `,
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Use this category',
            cancelButtonText: 'Go back'
        }).then((result) => {

            if (result.isConfirmed) {
                console.log('handleLeafCategory');
                showPendingCategory(
                    categoryId,
                    categoryName,
                    categoryPath
                );

                $('#meliconnect-manual-selector').hide();
                $('#meliconnect-predictor-section').show();

            } else {

                // volver un nivel atrás (recomendado UX)
                const parentId =
                    $('#meliconnect_general_category_id')
                        .val();

                if (parentId) {

                    ajaxLoadCategory(parentId)
                        .done(handleManualResponse);
                }
            }
        });
    }

    /* ---------------------------------------------------
     * UI TOGGLES
     * --------------------------------------------------- */

    $('body').on('click', '#meliconnect-change-seller', function () {

        Swal.fire({
            title: 'Change seller?',
            text: 'Changing the seller will remove the current category and category-specific settings.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Yes, change seller',
            cancelButtonText: 'Cancel'
        }).then((result) => {

            if (!result.isConfirmed) {
                return;
            }

            $.ajax({
                url: meliconnect_translations.admin_ajax_url,
                type: 'POST',
                data: {
                    action: 'meliconnect_reset_seller',
                    woo_product_id: $('#meliconnect_woo_product_id').val(),
                    nonce: meliconnect_translations.meliconnect_reset_seller_nonce
                },
                success: function (response) {

                    if (response.success) {
                        location.reload();
                    }

                }
            });

        });

    });


    $('body').on(
        'click',
        '#meliconnect-toggle-manual',
        function (e) {

            e.preventDefault();

            $('#meliconnect-predictor-section').hide();
            $('#meliconnect-manual-selector').show();

            if (!manualInitialized) {

                initManualSelector();
                manualInitialized = true;
            }
        }
    );

    $('body').on(
        'click',
        '#meliconnect-toggle-manual-back',
        function (e) {

            e.preventDefault();

            $('#meliconnect-manual-selector').hide();
            $('#meliconnect-predictor-section').show();
        }
    );

    /* ---------------------------------------------------
     * PREDICTOR
     * --------------------------------------------------- */

    $('body').on(
        'click',
        '#meliconnect-search-category',
        function () {

            let query = $('#meliconnect-category-search').val();

            $(document).trigger(
                'meliconnect_predict_category',
                [query]
            );
        }
    );

    $('body').on('click', '.meliconnect-use-category', function (e) {

        e.preventDefault();

        const categoryId = $(this).data('category-id');
        const categoryName = $(this).data('category-name');
        const categoryPath = $(this).data('category-path');

        $('#subcategory-tree-input').val(categoryPath);
        $('#meliconnect-category-name-input').val(categoryName);
        $('#meliconnect_general_category_id_input').val(categoryId);
        $('#meliconnect_selected_category_id').val(categoryId);

        console.log('meliconnect-use-category');
        showPendingCategory(
            categoryId,
            categoryName,
            categoryPath
        );
    });

    /* ---------------------------------------------------
     * MANUAL TREE NAVIGATION
     * --------------------------------------------------- */

    $('body').on(
        'change',
        '#meliconnect_general_category_id',
        function () {

            const categoryId = $(this).val();

            if (!categoryId) return;

            ajaxLoadCategory(categoryId)
                .done(handleManualResponse);
        }
    );

    $('body').on(
        'click',
        '.meliconnect-category-link',
        function (e) {

            e.preventDefault();

            const categoryId = $(this).data('category-id');

            ajaxLoadCategory(categoryId)
                .done(handleManualResponse);

            $('#meliconnect-predictor-results').hide();
        }
    );

    /* ---------------------------------------------------
     * REMOVE CATEGORY
     * --------------------------------------------------- */

    $('body').on(
        'click',
        '#meliconnect-remove-category',
        function () {

            MeliconSwal.fire({
                title: 'Remove category?',
                html: '<p>All category related data will be deleted.</p>',
                icon: 'warning',
                showCancelButton: true
            }).then((result) => {

                if (!result.isConfirmed) {
                    return;
                }

                $.ajax({
                    url: meliconnect_translations.admin_ajax_url,
                    type: 'POST',
                    data: {
                        action: 'meliconnect_remove_category_from_template',
                        woo_product_id: $('#meliconnect_woo_product_id').val(),
                        nonce: meliconnect_translations.meliconnect_remove_template_nonce
                    },
                    beforeSend: function () {

                        MeliconSwal.showLoading();
                    },
                    success: function (response) {

                        if (!response.success) {

                            MeliconSwal.fire(
                                'Error',
                                response.data.message,
                                'error'
                            );

                            return;
                        }

                        window.location.reload();
                    },
                    error: function () {

                        MeliconSwal.fire(
                            'Error',
                            'Unexpected server error',
                            'error'
                        );
                    }
                });
            });
        }
    );

    /* ---------------------------------------------------
     * CATEGORY PREDICTOR SEARCH
     * --------------------------------------------------- */

    $(document).on('meliconnect_predict_category', function (e, query) {

        query = (query || '').trim();

        if (!query) {
            return;
        }

        $.ajax({
            url: meliconnect_translations.admin_ajax_url,
            type: 'POST',
            dataType: 'json',
            data: {
                action: 'meliconnect_search_category',
                query: query,
                seller_id: getSellerId(),
                nonce: meliconnect_translations.meliconnect_search_category_nonce
            },
            beforeSend: function () {
                $('#meliconnect-predictor-results').html('<p>Searching...</p>').show();
            },
            success: function (response) {

                if (!response.success) {
                    $('#meliconnect-predictor-results').html('<p>' + response.data.message + '</p>');
                    return;
                }

                $('#meliconnect-predictor-results').html(response.data.html).show();
            },
            error: function () {
                $('#meliconnect-predictor-results').html('<p>An unexpected error occurred.</p>');
            }
        });

    });

    $('body').on('click', '#meliconnect-search-category', function () {

        const query = $('#meliconnect-category-search').val();

        $(document).trigger(
            'meliconnect_predict_category',
            [query]
        );

    });

    /* ---------------------------------------------------
     * SAVE CATEGORY
     * --------------------------------------------------- */

    $('body').on('click', '#meliconnect-save-category', function () {

        if (!selectedCategoryId) {
            MeliconSwal.fire(
                'Error',
                'Please select a category',
                'error'
            )
            return;
        }

        MeliconSwal.fire({
            title: currentCategoryId
                ? 'Change category?'
                : 'Save category?',
            html: '<p>Category related information may be reset.</p>',
            icon: 'warning',
            showCancelButton: true
        }).then((result) => {

            if (!result.isConfirmed) {
                return;
            }

            $.ajax({
                url: meliconnect_translations.admin_ajax_url,
                type: 'POST',
                data: {
                    action: 'meliconnect_update_meli_category',
                    nonce: meliconnect_translations.meliconnect_update_meli_category_nonce,
                    category_id: selectedCategoryId,
                    woo_product_id: $('#meliconnect_woo_product_id').val(),
                    product_title: $('#title').val(),
                    seller_meli_id: getSellerId(),
                    category_tree: $('#subcategory-tree-input').val(),
                    category_name: $('#meliconnect-category-name-input').val()
                },
                beforeSend: function () {
                    MeliconSwal.showLoading();
                },
                success: function (response) {

                    if (!response.success) {

                        MeliconSwal.fire(
                            'Error',
                            response.data.message,
                            'error'
                        );

                        return;
                    }

                    window.location.reload();
                },
                error: function () {

                    MeliconSwal.fire(
                        'Error',
                        'Unexpected server error',
                        'error'
                    );
                }
            });
        });
    });

    /* ---------------------------------------------------
     * CANCEL PENDING
     * --------------------------------------------------- */

    $('body').on(
        'click',
        '#meliconnect-cancel-category',
        function () {

            selectedCategoryId = null;

            $('#meliconnect-category-actions')
                .hide();
            $('#meliconnect-category-selector')
                .show();
        }
    );

    /* ---------------------------------------------------
     * AUTO PREDICTOR INIT
     * --------------------------------------------------- */

    if (!currentCategoryId) {

        setTimeout(function () {

            let title = $('#title').val();

            if (title && title.length > 5) {

                $(document).trigger(
                    'meliconnect_predict_category',
                    [title]
                );
            }

        }, 300);
    }

    /* ---------------------------------------------------
     * Solution to press enter to search active product save
     * --------------------------------------------------- */

    $('body').on('keydown', '#meliconnect-category-search', function (e) {

        if (e.key !== 'Enter') {
            return;
        }

        e.preventDefault();

        $('#meliconnect-search-category').trigger('click');
    });




});