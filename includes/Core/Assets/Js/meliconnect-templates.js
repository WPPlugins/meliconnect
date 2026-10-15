jQuery(function ($) {

    const $page = $('#meliconnect-page-templates');

    if (!$page.length) {
        return;
    }

    const ajaxUrl = meliconnect_translations.admin_ajax_url;
    const nonce = meliconnect_translations.ajax_settings_nonce;
    const $form = $('#meliconnect-template-form');
    const $attributes = $('#meliconnect-template-attributes');
    const $results = $('#meliconnect-template-category-results');

    function escapeHtml(text) {
        return $('<div>').text(text == null ? '' : String(text)).html();
    }

    function showError(message) {
        Swal.fire({ icon: 'error', title: meliconnect_translations.error || 'Error', html: message });
    }

    function loadAttributes() {
        const categoryId = $('#meliconnect-template-category-id').val();

        if (!categoryId) {
            return;
        }

        $attributes.html('<p><i class="fas fa-spinner fa-spin"></i></p>');

        $.get(ajaxUrl, {
            action: 'meliconnect_templates_get_attributes_form',
            nonce: nonce,
            seller_id: $('#meliconnect-template-seller').val(),
            category_id: categoryId,
            template_id: $form.find('[name="template_id"]').val()
        }).done(function (response) {
            if (response.success) {
                $attributes.html(response.data.html);
                return;
            }

            $attributes.html('');

            if (response.data && response.data.edit_url) {
                showError(escapeHtml(response.data.message) + '<br><br><a href="' + response.data.edit_url + '">' + escapeHtml(response.data.edit_url) + '</a>');
                return;
            }

            showError(escapeHtml(response.data ? response.data.message : ''));
        }).fail(function () {
            $attributes.html('');
            showError('Request failed.');
        });
    }

    function searchCategories() {
        const query = $.trim($('#meliconnect-template-category-search').val());

        if (!query) {
            return;
        }

        const $button = $('#meliconnect-template-category-search-button').addClass('meliconnect-is-loading');

        $.post(ajaxUrl, {
            action: 'meliconnect_templates_search_categories',
            nonce: nonce,
            seller_id: $('#meliconnect-template-seller').val(),
            query: query
        }).done(function (response) {
            if (!response.success) {
                $results.html('<p>' + escapeHtml(response.data ? response.data.message : '') + '</p>');
                return;
            }

            const categories = response.data.categories || [];

            if (!categories.length) {
                $results.html('<p>-</p>');
                return;
            }

            let html = '<div class="meliconnect-buttons meliconnect-mt-3">';

            categories.forEach(function (category) {
                html += '<button type="button" class="meliconnect-button meliconnect-is-small meliconnect-template-category-option"'
                    + ' data-category-id="' + escapeHtml(category.id) + '"'
                    + ' data-category-path="' + escapeHtml(category.path) + '">'
                    + escapeHtml(category.path || category.name) + ' (' + escapeHtml(category.id) + ')</button>';
            });

            $results.html(html + '</div>');
        }).always(function () {
            $button.removeClass('meliconnect-is-loading');
        });
    }

    $('#meliconnect-template-category-search-button').on('click', searchCategories);

    $('#meliconnect-template-category-search').on('keydown', function (e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            searchCategories();
        }
    });

    $page.on('click', '.meliconnect-template-category-option', function () {
        const $option = $(this);

        $('#meliconnect-template-category-id').val($option.data('category-id'));
        $('#meliconnect-template-category-selected').html(
            '<strong>' + escapeHtml($option.data('category-path')) + '</strong> (' + escapeHtml($option.data('category-id')) + ')'
        );
        $results.html('');

        loadAttributes();
    });

    $('#meliconnect-template-seller').on('change', function () {
        if ($('#meliconnect-template-category-id').val()) {
            loadAttributes();
        }
    });

    $form.on('submit', function (e) {
        e.preventDefault();

        if (!$('#meliconnect-template-category-id').val()) {
            showError($('#meliconnect-template-category-selected').text());
            return;
        }

        const $button = $('#meliconnect-template-save').addClass('meliconnect-is-loading');
        const data = $form.serialize() + '&action=meliconnect_templates_save&nonce=' + encodeURIComponent(nonce);

        $.post(ajaxUrl, data).done(function (response) {
            if (!response.success) {
                showError(escapeHtml(response.data ? response.data.message : ''));
                return;
            }

            Swal.fire({ icon: 'success', title: response.data.message, timer: 1200, showConfirmButton: false })
                .then(function () {
                    window.location.href = response.data.edit_url;
                });
        }).always(function () {
            $button.removeClass('meliconnect-is-loading');
        });
    });

    $page.on('click', '.meliconnect-delete-template', function () {
        const templateId = $(this).data('template-id');

        Swal.fire({
            icon: 'warning',
            title: meliconnect_translations.confirm_message || 'Are you sure?',
            showCancelButton: true,
            confirmButtonText: meliconnect_translations.confirm || 'Yes',
            cancelButtonText: meliconnect_translations.cancel || 'Cancel'
        }).then(function (result) {
            if (!result.isConfirmed) {
                return;
            }

            $.post(ajaxUrl, {
                action: 'meliconnect_templates_delete',
                nonce: nonce,
                template_id: templateId
            }).done(function () {
                window.location.reload();
            });
        });
    });

    /* Fusionar plantillas: los productos de una pasan a la categoría de otra */
    function mergeRequest(step, fromId, toId, extra) {
        return $.post(ajaxUrl, $.extend({
            action: 'meliconnect_templates_merge',
            nonce: nonce,
            step: step,
            from_id: fromId,
            to_id: toId
        }, extra || {})).then(function (response) {
            if (!response || !response.success) {
                return $.Deferred().reject((response && response.data && response.data.message) || meliconnect_translations.error || 'Error');
            }

            return response.data;
        }, function () {
            return $.Deferred().reject(meliconnect_translations.error || 'Error');
        });
    }

    function htmlList(items) {
        if (!items || !items.length) {
            return '';
        }

        return '<ul style="text-align:left;margin:4px 0 12px 18px;list-style:disc;">' + items.map(function (item) {
            return '<li>' + escapeHtml(item) + '</li>';
        }).join('') + '</ul>';
    }

    $page.on('click', '.meliconnect-merge-template', function () {
        const $row = $(this).closest('.meliconnect-template-row');
        const fromId = $row.data('template-id');
        const sellerId = String($row.data('seller-id'));
        const options = {};

        $page.find('.meliconnect-template-row').each(function () {
            const $other = $(this);

            if (String($other.data('seller-id')) === sellerId && $other.data('template-id') !== fromId) {
                options[$other.data('template-id')] = $other.data('label');
            }
        });

        if (!Object.keys(options).length) {
            showError(escapeHtml(meliconnect_translations.merge_templates_no_targets));
            return;
        }

        Swal.fire({
            title: meliconnect_translations.merge_templates_title,
            html: '<p><strong>' + escapeHtml($row.data('label')) + '</strong></p><p>' + escapeHtml(meliconnect_translations.merge_templates_select) + '</p>',
            input: 'select',
            inputOptions: options,
            showCancelButton: true,
            confirmButtonText: meliconnect_translations.merge_templates_next,
            cancelButtonText: meliconnect_translations.cancel || 'Cancel'
        }).then(function (result) {
            if (result.isConfirmed && result.value) {
                previewMerge(fromId, result.value, $row.data('label'), options[result.value]);
            }
        });
    });

    function previewMerge(fromId, toId, fromLabel, toLabel) {
        Swal.fire({
            title: meliconnect_translations.merge_templates_loading,
            allowOutsideClick: false,
            didOpen: function () {
                Swal.showLoading();
            }
        });

        mergeRequest('preview', fromId, toId).then(function (data) {
            let html = '<p style="text-align:left;"><strong>' + escapeHtml(fromLabel) + '</strong><br>&rarr; <strong>' + escapeHtml(toLabel) + '</strong></p>';

            html += '<p style="text-align:left;">' + escapeHtml(meliconnect_translations.merge_templates_products) + ': <strong>' + data.products + '</strong><br>'
                + escapeHtml(meliconnect_translations.merge_templates_published) + ': <strong>' + data.published + '</strong></p>';

            if (data.published > 0) {
                html += '<p style="text-align:left;"><small>' + escapeHtml(meliconnect_translations.merge_templates_sales_note) + ' '
                    + escapeHtml(meliconnect_translations.merge_templates_reexport_note) + '</small></p>';
            }

            if (data.lost_attributes.length) {
                html += '<p style="text-align:left;">' + escapeHtml(meliconnect_translations.merge_templates_lost) + ':</p>' + htmlList(data.lost_attributes);
            }

            if (data.missing_required.length) {
                html += '<p style="text-align:left;">' + escapeHtml(meliconnect_translations.merge_templates_missing_required) + ':</p>' + htmlList(data.missing_required);
            }

            return Swal.fire({
                icon: 'warning',
                title: meliconnect_translations.merge_templates_title,
                html: html,
                showCancelButton: true,
                confirmButtonText: meliconnect_translations.merge_templates_confirm,
                cancelButtonText: meliconnect_translations.cancel || 'Cancel'
            }).then(function (result) {
                if (result.isConfirmed) {
                    runMerge(fromId, toId, data.products);
                }
            });
        }, function (message) {
            showError(escapeHtml(message));
        });
    }

    function runMerge(fromId, toId, total) {
        const summary = { moved: 0, movedPublished: [], skipped: [] };

        Swal.fire({
            title: meliconnect_translations.merge_templates_progress,
            html: '<p id="meliconnect-merge-progress">0 / ' + total + '</p>',
            allowOutsideClick: false,
            showConfirmButton: false,
            didOpen: function () {
                Swal.showLoading();
            }
        });

        function next(afterId) {
            mergeRequest('batch', fromId, toId, { after_id: afterId }).then(function (data) {
                summary.moved += data.moved.length;
                summary.movedPublished = summary.movedPublished.concat(data.moved_published);
                summary.skipped = summary.skipped.concat(data.skipped);

                $('#meliconnect-merge-progress').text((summary.moved + summary.skipped.length) + ' / ' + total);

                if (data.done) {
                    return mergeRequest('finish', fromId, toId).then(function (finish) {
                        showMergeResult(summary, finish);
                    }, function (message) {
                        showError(escapeHtml(message));
                    });
                }

                next(data.last_id);
            }, function (message) {
                showError(escapeHtml(message));
            });
        }

        next(0);
    }

    function showMergeResult(summary, finish) {
        let html = '<p style="text-align:left;">' + escapeHtml(meliconnect_translations.merge_templates_moved) + ': <strong>' + summary.moved + '</strong><br>'
            + escapeHtml(meliconnect_translations.merge_templates_skipped) + ': <strong>' + summary.skipped.length + '</strong></p>';

        if (summary.skipped.length) {
            html += htmlList(summary.skipped.map(function (item) {
                return '#' + item.id + ' ' + item.name + ': ' + item.reason;
            }));
        }

        if (finish.copied_defaults > 0) {
            html += '<p style="text-align:left;">' + escapeHtml(meliconnect_translations.merge_templates_copied_defaults) + ': <strong>' + finish.copied_defaults + '</strong></p>';
        }

        html += '<p style="text-align:left;">' + escapeHtml(finish.deleted ? meliconnect_translations.merge_templates_deleted : meliconnect_translations.merge_templates_kept) + '</p>';

        const canReexport = summary.movedPublished.length > 0;

        if (canReexport) {
            html += '<p style="text-align:left;"><small>' + escapeHtml(meliconnect_translations.merge_templates_reexport_note) + '</small></p>';
        }

        Swal.fire({
            icon: summary.skipped.length ? 'warning' : 'success',
            title: meliconnect_translations.merge_templates_done,
            html: html,
            showCancelButton: canReexport,
            showConfirmButton: true,
            confirmButtonText: canReexport
                ? meliconnect_translations.merge_templates_reexport + ' (' + summary.movedPublished.length + ')'
                : (meliconnect_translations.close || 'OK'),
            cancelButtonText: meliconnect_translations.close || 'Close'
        }).then(function (result) {
            if (!canReexport || !result.isConfirmed) {
                window.location.reload();
                return;
            }

            $.post(ajaxUrl, {
                action: 'meliconnect_templates_merge',
                nonce: nonce,
                step: 'export',
                product_ids: summary.movedPublished.join(',')
            }).done(function (response) {
                if (!response || !response.success) {
                    showError(escapeHtml((response && response.data && response.data.message) || meliconnect_translations.error || 'Error'));
                    return;
                }

                Swal.fire({
                    icon: 'success',
                    html: escapeHtml(meliconnect_translations.merge_templates_reexport_started)
                }).then(function () {
                    window.location.href = meliconnect_translations.merge_templates_exporter_url;
                });
            }).fail(function () {
                showError(escapeHtml(meliconnect_translations.error || 'Error'));
            });
        });
    }

    /* Medidas de la guía de talles */
    let sizeMeasuresIndex = 1000;

    $page.on('click', '#meliconnect-size-measures-add', function () {
        const template = document.getElementById('meliconnect-size-measures-row-template');

        if (!template) {
            return;
        }

        const html = template.innerHTML.replace(/__INDEX__/g, String(sizeMeasuresIndex++));

        $('#meliconnect-size-measures-table tbody').append(html);
    });

    $page.on('click', '.meliconnect-size-measures-remove', function () {
        $(this).closest('tr').remove();
    });

    loadAttributes();
});
