jQuery(document).ready(function ($) {

    let offset = 0;
    let running = false;

    $('#meliconnect-fill-products-button').on('click', function (e) {

        e.preventDefault();

        if (running) return;

        MeliconSwal.fire({

            icon: 'question',
            title: meliconnect_translations.sync_products_title,
            text: meliconnect_translations.sync_products_text,

            showCancelButton: true,

            confirmButtonText: meliconnect_translations.confirm,
            cancelButtonText: meliconnect_translations.cancel,

            customClass: {
                confirmButton: 'meliconnect-button meliconnect-is-primary',
                cancelButton: 'meliconnect-button meliconnect-is-secondary'
            }

        }).then((result) => {
            if (!result.isConfirmed) return;

            running = true;
            offset = 0;

            openProgressModal();
            startFill();
        });

    });

    jQuery(document).on('change', '[name="meliconnect_default_seller_id"]', function () {
        jQuery.post(ajaxurl, {
            action: 'meliconnect_save_default_seller',
            seller_id: jQuery(this).val(),
            nonce: meliconnect.nonce
        });
    });

    function openProgressModal() {

        MeliconSwal.fire({
            title: meliconnect_translations.processing,
            html: `
                <div style="margin-top:15px">
                    <progress id="meliconnect-progress-bar" value="0" max="100" style="width:100%"></progress>
                    <p id="meliconnect-progress-text">0%</p>
                </div>
            `,
            allowOutsideClick: false,
            showConfirmButton: false
        });

    }

    function startFill() {

        $.ajax({

            url: meliconnect_translations.admin_ajax_url,
            type: 'POST',

            data: {
                action: 'meliconnect_fill_products_step',
                offset: offset,
                nonce: meliconnect_translations.fill_products_nonce
            },

            success: function (res) {

                if (!res.success) {

                    running = false;

                    MeliconSwal.fire({
                        icon: 'error',
                        title: meliconnect_translations.error,
                        text: res.data || 'Error'
                    });

                    return;
                }

                // Actualizar progreso
                if (res.data.progress !== undefined) {

                    $('#meliconnect-progress-bar')
                        .val(res.data.progress);

                    $('#meliconnect-progress-text')
                        .text(res.data.progress + '%');
                }


                // Finalizó
                if (res.data.finished) {

                    running = false;

                    $('#meliconnect-progress-bar').val(100);
                    $('#meliconnect-progress-text').text('100%');

                    MeliconSwal.fire({
                        icon: 'success',
                        title: meliconnect_translations.success,
                        text: meliconnect_translations.products_synced
                    }).then((result) => {

                        if (result.isConfirmed) {
                            location.reload();
                        }

                    });;

                    return;
                }

                // Siguiente batch
                offset = res.data.next_offset;

                startFill();
            },

            error: function () {

                running = false;

                MeliconSwal.fire({
                    icon: 'error',
                    title: meliconnect_translations.error,
                    text: 'AJAX error'
                });
            }

        });

    }

    $('#meliconnect-export-bulk-actions-form').on('submit', function (e) {
        e.preventDefault();

        // Obtener los IDs seleccionados desde localStorage
        let selectedIds = localStorage.getItem('selected-export-listing-ids');

        // Asegurarse de que haya IDs seleccionados
        if (selectedIds) {

            let selectedAction = $('#action-to-do').val();

            if (selectedAction === 'create-templates') {
                confirmCreateTemplates(selectedIds.split(',').filter(Boolean));
            } else if (selectedAction === '-1') {
                // Alerta de SweetAlert para acción inválida
                MeliconSwal.fire({
                    icon: 'error',
                    title: meliconnect_translations.invalid_action,
                    text: meliconnect_translations.please_select_a_valid_bulk_action
                });
            } else {
                // Alerta de SweetAlert para confirmar la acción
                MeliconSwal.fire({
                    icon: 'warning',
                    title: meliconnect_translations.alert_title_apply_bulk_action,
                    text: meliconnect_translations.alert_body_apply_bulk_action + ' ' +
                        meliconnect_translations.selected_products_count.replace('%d', selectedIds.split(',').filter(Boolean).length),
                    showCancelButton: true,
                    confirmButtonText: meliconnect_translations.confirm,
                    cancelButtonText: meliconnect_translations.cancel,
                    customClass: {
                        confirmButton: 'meliconnect-button meliconnect-is-primary',
                        cancelButton: 'meliconnect-button meliconnect-is-secondary'
                    }
                }).then((result) => {
                    if (result.isConfirmed) {
                        // Enviar la solicitud AJAX
                        $.ajax({
                            url: meliconnect_translations.admin_ajax_url,
                            type: 'POST',
                            data: {
                                action: 'meliconnect_bulk_export_action',
                                action_to_do: selectedAction,
                                products_ids: selectedIds,
                                nonce: meliconnect_translations.export_bulk_action_nonce
                            },
                            success: function (response) {
                                // Manejar la respuesta
                                if (response.success) {
                                    // La selección ya se usó: si queda guardada se suma a la próxima.
                                    localStorage.removeItem('selected-export-listing-ids');
                                    location.reload();
                                } else {
                                    // Manejar el error si es necesario
                                    MeliconSwal.fire({
                                        icon: 'error',
                                        title: 'Error',
                                        text: response.data.message || 'An error occurred.'
                                    });
                                }
                            },
                            error: function (xhr, status, error) {
                                // Manejar error de la solicitud AJAX
                                MeliconSwal.fire({
                                    icon: 'error',
                                    title: 'Error',
                                    text: error
                                });
                            }
                        });
                    }
                });
            }

        } else {
            // Mostrar una alerta si no hay IDs seleccionados
            MeliconSwal.fire({
                icon: 'warning',
                title: meliconnect_translations.no_items_selected,
                text: meliconnect_translations.select_items_to_apply_action
            });
        }
    });

    /* START bulk create templates */
    function escapeHtml(text) {
        return $('<div>').text(text == null ? '' : String(text)).html();
    }

    function confirmCreateTemplates(ids) {
        MeliconSwal.fire({
            icon: 'question',
            title: meliconnect_translations.create_templates_title,
            text: meliconnect_translations.create_templates_confirm,
            showCancelButton: true,
            confirmButtonText: meliconnect_translations.confirm,
            cancelButtonText: meliconnect_translations.cancel,
            customClass: {
                confirmButton: 'meliconnect-button meliconnect-is-primary',
                cancelButton: 'meliconnect-button meliconnect-is-secondary'
            }
        }).then((result) => {
            if (result.isConfirmed) {
                runCreateTemplates(ids);
            }
        });
    }

    function runCreateTemplates(ids) {
        const chunkSize = 5;
        const results = [];
        let offset = 0;

        MeliconSwal.fire({
            title: meliconnect_translations.create_templates_progress,
            html: '<span id="meliconnect-create-templates-progress">0 / ' + ids.length + '</span>',
            allowOutsideClick: false,
            showConfirmButton: false,
            didOpen: () => MeliconSwal.showLoading()
        });

        function next() {
            if (offset >= ids.length) {
                showCreateTemplatesSummary(results);
                return;
            }

            const chunk = ids.slice(offset, offset + chunkSize);

            $.ajax({
                url: meliconnect_translations.admin_ajax_url,
                type: 'POST',
                data: {
                    action: 'meliconnect_bulk_create_templates',
                    products_ids: chunk.join(','),
                    nonce: meliconnect_translations.export_bulk_action_nonce
                }
            }).done(function (response) {
                if (response.success && response.data && Array.isArray(response.data.results)) {
                    results.push(...response.data.results);
                } else {
                    const message = (response.data && response.data.message) || meliconnect_translations.default_error_message;
                    chunk.forEach((id) => results.push({ woo_product_id: id, product_name: id, status: 'error', message: message }));
                }
            }).fail(function (xhr, status, error) {
                chunk.forEach((id) => results.push({ woo_product_id: id, product_name: id, status: 'error', message: error || meliconnect_translations.default_error_message }));
            }).always(function () {
                offset += chunk.length;
                $('#meliconnect-create-templates-progress').text(Math.min(offset, ids.length) + ' / ' + ids.length);
                next();
            });
        }

        next();
    }

    function showCreateTemplatesSummary(results) {
        const groups = [
            { status: 'created', label: meliconnect_translations.create_templates_created, color: 'success' },
            { status: 'copied', label: meliconnect_translations.create_templates_copied, color: 'info' },
            { status: 'skipped', label: meliconnect_translations.create_templates_skipped, color: 'warning' },
            { status: 'error', label: meliconnect_translations.create_templates_errors, color: 'danger' }
        ];

        let html = '<div style="text-align:left; max-height:50vh; overflow:auto;">';

        groups.forEach((group) => {
            const items = results.filter((r) => r.status === group.status);

            if (!items.length) {
                return;
            }

            html += '<p class="mt-3"><span class="meliconnect-tag meliconnect-is-' + group.color + '">' + escapeHtml(group.label) + ': ' + items.length + '</span></p><ul>';

            items.forEach((r) => {
                let line = '<strong>' + escapeHtml(r.product_name) + '</strong>';

                if (r.category_path || r.category_name) {
                    line += ' → ' + escapeHtml(r.category_path || r.category_name) + ' (' + escapeHtml(r.category_id) + ')';
                }

                if (group.status === 'error' || group.status === 'copied') {
                    line += '<br><small>' + escapeHtml(r.message) + '</small>';
                }

                if (r.size_guide && r.size_guide_url) {
                    const sizeGuideText = r.size_guide === 'configured'
                        ? meliconnect_translations.create_templates_size_guide_ok
                        : meliconnect_translations.create_templates_size_guide_missing;

                    line += '<br><small><a href="' + escapeHtml(r.size_guide_url) + '" target="_blank">' + escapeHtml(sizeGuideText) + '</a></small>';
                }

                html += '<li>' + line + '</li>';
            });

            html += '</ul>';
        });

        html += '</div>';

        MeliconSwal.fire({
            icon: results.some((r) => r.status === 'error') ? 'warning' : 'success',
            title: meliconnect_translations.create_templates_done,
            html: html,
            width: 700,
            confirmButtonText: meliconnect_translations.confirm,
            customClass: {
                confirmButton: 'meliconnect-button meliconnect-is-primary'
            }
        }).then(() => location.reload());
    }
    /* END bulk create templates */

    /* START functions to select items table */
    const storageKey = 'selected-export-listing-ids'; // Clave para localStorage

    // El script del importador también se carga acá (y este allá) con los mismos
    // selectores: solo enganchar esta selección en la página del exportador.
    const isExporterSelectionPage = $('#meliconnect-export-bulk-actions-form').length > 0;

    function getSavedIds() {
        let savedIds = localStorage.getItem(storageKey);
        return savedIds ? savedIds.split(',').filter(Boolean) : [];
    }

    // Manejar el clic en el checkbox "Seleccionar todos" (solo la página actual; se suma a lo ya seleccionado en otras páginas)
    isExporterSelectionPage && $('#cb-select-all-1, #cb-select-all-2').on('change', function () {
        const isChecked = $(this).is(':checked');
        let currentValues = getSavedIds();

        $('.bulk-checkbox').each(function () {
            const val = $(this).val();

            $(this).prop('checked', isChecked);

            if (isChecked) {
                if (!currentValues.includes(val)) {
                    currentValues.push(val);
                }
            } else {
                currentValues = currentValues.filter(v => v !== val);
            }
        });

        saveSelectedIds(currentValues);
    });

    // Seleccionar todos los productos que coinciden con los filtros (todas las páginas)
    $('#meliconnect-select-all-filtered').on('click', function (e) {
        e.preventDefault();

        const $button = $(this);
        $button.addClass('meliconnect-is-loading').prop('disabled', true);

        $.ajax({
            url: meliconnect_translations.admin_ajax_url,
            type: 'POST',
            data: {
                action: 'meliconnect_get_filtered_export_product_ids',
                filters: window.location.search,
                nonce: meliconnect_translations.export_bulk_action_nonce
            }
        }).done(function (response) {
            if (response.success && response.data && Array.isArray(response.data.ids)) {
                let currentValues = getSavedIds();

                response.data.ids.map(String).forEach(function (id) {
                    if (!currentValues.includes(id)) {
                        currentValues.push(id);
                    }
                });

                $('.bulk-checkbox').prop('checked', true);
                saveSelectedIds(currentValues);
            } else {
                MeliconSwal.fire({
                    icon: 'error',
                    title: meliconnect_translations.error,
                    text: (response.data && response.data.message) || meliconnect_translations.default_error_message
                });
            }
        }).fail(function (xhr, status, error) {
            MeliconSwal.fire({
                icon: 'error',
                title: meliconnect_translations.error,
                text: error || meliconnect_translations.default_error_message
            });
        }).always(function () {
            $button.removeClass('meliconnect-is-loading').prop('disabled', false);
        });
    });

    function updateSelectedCount() {
        let selectedCount = getSavedIds().length;
        $('#selected-items-count').text(selectedCount);
        $('.meliconnect-export-selected-items-tag-column').toggle(selectedCount > 0);
        $('#meliconnect-deselect-all').prop('disabled', selectedCount === 0);

        // Sincronizar el checkbox del encabezado con la página actual
        const totalCheckboxes = $('.bulk-checkbox').length;
        const checkedCheckboxes = $('.bulk-checkbox:checked').length;
        $('#cb-select-all-1, #cb-select-all-2').prop('checked', totalCheckboxes > 0 && totalCheckboxes === checkedCheckboxes);
    }

    // Cargar los IDs seleccionados del localStorage al cargar la página
    function loadSelectedIds() {
        // El navegador restaura las casillas tildadas al recargar: lo que vale es lo guardado.
        $('.bulk-checkbox').prop('checked', false);
        getSavedIds().forEach(function (id) {
            $(`.bulk-checkbox[value="${id}"]`).prop('checked', true);
        });
        updateSelectedCount();
    }

    // Guardar los IDs seleccionados en localStorage
    function saveSelectedIds(ids) {
        localStorage.setItem(storageKey, ids.join(','));
        updateSelectedCount();
    }

    // Inicializar la lista de IDs seleccionados
    if (isExporterSelectionPage) {
        loadSelectedIds();
    }

    isExporterSelectionPage && $('.bulk-checkbox').on('change', function () {
        let checkboxValue = $(this).val();
        let currentValues = getSavedIds();

        if ($(this).is(':checked')) {
            if (!currentValues.includes(checkboxValue)) {
                currentValues.push(checkboxValue);
            }
        } else {
            currentValues = currentValues.filter(function (value) {
                return value !== checkboxValue;
            });
        }

        saveSelectedIds(currentValues);
    });

    isExporterSelectionPage && $('#meliconnect-deselect-all').on('click', function () {
        clearSelectedItems();
    });

    function clearSelectedItems() {
        $('.bulk-checkbox:checked').prop('checked', false);
        $('#cb-select-all-1, #cb-select-all-2').prop('checked', false);
        localStorage.removeItem(storageKey);
        updateSelectedCount();
    }

    /* END functions to select items table */



    /* STRAT update progress */
    function updateProgress() {
        var processId = $('#meliconnect-process-id-hidden').val();

        if (!processId) {
            return;
        }
        $.ajax({
            url: meliconnect_translations.admin_ajax_url, // URL de AJAX en WordPress
            method: 'POST',
            data: {
                action: 'meliconnect_get_process_progress',
                nonce: meliconnect_translations.get_process_progress_nonce,
                process_id: processId
            },
            success: function (response) {
                if (response.success) {
                    var data = response.data;

                    // Si el proceso está terminado
                    if (data.status === "finished") {
                        $('#meliconnect-process-progress-bar')
                            .attr('value', 100)
                            .text(100 + '%')
                            .removeClass('is-info')
                            .addClass('is-success'); // Cambiar la clase CSS

                        $('#meliconnect-process-progress').text(100 + '%');
                        $('#meliconnect-process-text-title').text(meliconnect_translations.process_finished);

                        // Recargar la página
                        setTimeout(function () {
                            location.reload();
                        }, 1000); // Esperar un segundo antes de recargar
                    } else {
                        // Actualizar la barra de progreso normalmente
                        $('#meliconnect-process-progress-bar')
                            .attr('value', data.progress_value)
                            .text(data.progress_value + '%');

                        $('#meliconnect-process-progress').text(data.progress_value + '%');
                    }

                    // Actualizar otros datos en la UI
                    $('#meliconnect-process-executed').text(data.executed);
                    $('#meliconnect-process-total').text(data.total);
                    $('#meliconnect-process-total-success').text(data.total_success);
                    $('#meliconnect-process-total-fails').text(data.total_fails);
                    $('#meliconnect-process-execution-time').text(data.execution_time);
                } else {
                    console.error('Error retrieving process data:', response.data.message);
                }
            }
        });
    }

    setInterval(updateProgress, 5000);

    /* END update progress */

    $(document).on('click', '.meliconnect-toggle-error', function (e) {

        e.preventDefault();

        const exportWooId = $(this).data('export-woo-id');

        $.ajax({
            url: meliconnect_translations.admin_ajax_url,
            type: 'POST',
            data: {
                action: 'meliconnect_get_export_error_html',
                export_woo_id: exportWooId,
                nonce: meliconnect_translations.meliconnect_get_export_error_nonce
            },
            success: function (response) {

                if (!response.success) {
                    return;
                }

                MeliconSwal.fire({
                    icon: 'error',
                    title: meliconnect_translations.error,
                    html: response.data.html,
                    width: 900
                });
            }
        });

    });

    $(document).on('click', '.meliconnect-show-variation-listings', function (e) {

        e.preventDefault();

        let productId = $(this).data('product-id');

        $.ajax({
            url: meliconnect_translations.admin_ajax_url,
            type: 'POST',
            data: {
                action: 'meliconnect_get_variation_listings',
                product_id: productId,
                nonce: meliconnect_translations.meliconnect_get_variation_listings_nonce
            },
            success: function (response) {

                if (!response.success) {
                    return;
                }

                let html = '<table class="widefat">';

                html += `
                    <thead>
                        <tr>
                            <th>Variation</th>
                            <th>Listing</th>
                            <th>Link</th>
                        </tr>
                    </thead>
                    <tbody>
                `;

                response.data.forEach(item => {

                    html += `
                        <tr>
                            <td>${item.variation_name}</td>
                            <td>${item.listing_id}</td>
                            <td>
                                <a href="${item.permalink}" target="_blank">
                                    View
                                </a>
                            </td>
                        </tr>
                    `;
                });

                html += '</tbody></table>';

                MeliconSwal.fire({
                    title: 'Exported Listings',
                    html: html,
                    width: 900
                });
            }
        });
    }
    );

    $(document).on('click', '.meliconnect-copy-variation-json', function (e) {

        e.preventDefault();

        const variationId = $(this).data('variation-id');

        $.ajax({
            url: meliconnect_translations.admin_ajax_url,
            type: 'POST',
            data: {
                action: 'meliconnect_get_variation_json_sent',
                variation_id: variationId,
                nonce: meliconnect_translations.meliconnect_get_variation_json_sent_nonce
            },
            success: async function (response) {

                if (!response.success) {

                    MeliconSwal.fire({
                        icon: 'error',
                        title: meliconnect_translations.error,
                        text: response.data?.message || 'Error'
                    });

                    return;
                }

                try {

                    await navigator.clipboard.writeText(
                        response.data.json
                    );

                    MeliconSwal.fire({
                        icon: 'success',
                        title: 'JSON copied',
                        timer: 1200,
                        showConfirmButton: false
                    });

                } catch (e) {

                    const textarea = document.createElement('textarea');

                    textarea.value = response.data.json;

                    document.body.appendChild(textarea);

                    textarea.select();

                    document.execCommand('copy');

                    document.body.removeChild(textarea);

                    MeliconSwal.fire({
                        icon: 'success',
                        title: 'JSON copied',
                        timer: 1200,
                        showConfirmButton: false
                    });
                }
            }
        });

    });


    $(document).on('click', '.meliconnect-toggle-json', function (e) {
        e.preventDefault();

        let raw = $(this).attr('data-json-sent'); // usar attr, no data

        let jsonObj;
        let formattedJson;

        try {
            jsonObj = JSON.parse(raw);
            formattedJson = JSON.stringify(jsonObj, null, 2);
        } catch (e) {
            console.error('Error parseando JSON', e);
            formattedJson = raw; // fallback
        }

        MeliconSwal.fire({
            icon: 'info',
            title: meliconnect_translations.alert_last_json_sent_title,
            html: `
                <pre id="meliconnect-json-content" style="text-align:left; max-height:400px; overflow:auto;">
                ${formattedJson}
                </pre>

                <button id="meliconnect-copy-json-btn" class="meliconnect-button meliconnect-is-primary">
                    ${meliconnect_translations.copy_to_clipboard}
                </button>
            `,
            showConfirmButton: false,
            showCloseButton: true,
            customClass: {
                popup: 'meliconnect-swal-popup',
                title: 'meliconnect-swal-title',
                content: 'meliconnect-swal-content'
            },
            didOpen: () => {
                document.getElementById('meliconnect-copy-json-btn')
                    .addEventListener('click', () => {

                        const text = document.getElementById('meliconnect-json-content').innerText;

                        navigator.clipboard.writeText(text).then(() => {
                            MeliconSwal.fire({
                                icon: 'success',
                                title: meliconnect_translations.copy_to_clipboard_success,
                                timer: 1200,
                                showConfirmButton: false
                            });
                        }).catch(() => {
                            // fallback
                            const textarea = document.createElement('textarea');
                            textarea.value = text;
                            document.body.appendChild(textarea);
                            textarea.select();
                            document.execCommand('copy');
                            document.body.removeChild(textarea);

                            MeliconSwal.fire({
                                icon: 'success',
                                title: meliconnect_translations.copy_to_clipboard_success,
                                timer: 1200,
                                showConfirmButton: false
                            });
                        });

                    });
            }
        });
    });



    // Función para copiar el contenido al portapapeles


    $('#meliconnect-exporter-cancel-process').on('click', function (e) {
        e.preventDefault();

        var processId = $(this).data('process-id');

        MeliconSwal.fire({
            icon: 'warning',
            title: meliconnect_translations.alert_title_cancel_custom_export,
            text: meliconnect_translations.alert_body_cancel_custom_export,
            showCancelButton: true,
            confirmButtonText: meliconnect_translations.confirm,
            cancelButtonText: meliconnect_translations.cancel,
            customClass: {
                confirmButton: 'meliconnect-button meliconnect-is-primary',
                cancelButton: 'meliconnect-button meliconnect-is-secondary'
            },
            preConfirm: function () {
                // Realizar la solicitud AJAX si el usuario confirma la acción
                return $.ajax({
                    url: meliconnect_translations.admin_ajax_url,
                    type: 'POST',
                    data: {
                        action: 'meliconnect_cancel_custom_export',
                        nonce: meliconnect_translations.cancel_custom_export_nonce,
                        process_id: processId
                    }
                }).then(function (response) {
                    location.reload();
                }).catch(function (xhr, status, error) {
                    MeliconSwal.fire({
                        icon: 'error',
                        title: meliconnect_translations.error,
                        text: error
                    });
                });
            }
        });
    });


    $('#meliconnect-exporter-view-logs').on('click', function () {
        window.open('/wp-admin/admin.php?page=wc-status&tab=logs&source=meliconnect-custom-export&orderby=created&order=asc', '_blank');
    });


    $('.meliconnect-delete-listing-vinculation').on('click', function (e) {
        e.preventDefault();

        var wooProductId = $(this).data('woo-product-id');

        MeliconSwal.fire({
            icon: 'warning',
            title: meliconnect_translations.alert_title_desvinculate_product,
            text: meliconnect_translations.alert_body_desvinculate_product,
            showCancelButton: true,
            confirmButtonText: meliconnect_translations.confirm,
            cancelButtonText: meliconnect_translations.cancel,
            customClass: {
                confirmButton: 'meliconnect-button meliconnect-is-primary',
                cancelButton: 'meliconnect-button meliconnect-is-secondary'
            },
            preConfirm: function () {
                // Realizar la solicitud AJAX si el usuario confirma la desvinculación
                return $.ajax({
                    url: meliconnect_translations.admin_ajax_url,
                    type: 'POST',
                    data: {
                        action: 'meliconnect_desvinculate_listing',
                        nonce: meliconnect_translations.desvinculate_product_nonce,
                        wooProductId: wooProductId,
                    }
                }).then(function (response) {
                    // Recargar la página al recibir la respuesta
                    location.reload();
                }).catch(function (xhr, status, error) {
                    // Manejar el error si la solicitud AJAX falla
                    MeliconSwal.fire({
                        icon: 'error',
                        title: meliconnect_translations.error,
                        text: error
                    });
                });
            }
        });

    });

    $('#meliconnect-strat-new-export').on('click', function (e) {
        e.preventDefault();
        var processId = $(this).data('process-id');

        $.ajax({
            url: meliconnect_translations.admin_ajax_url,
            type: 'POST',
            data: {
                action: 'meliconnect_clean_custom_export_process',
                nonce: meliconnect_translations.clean_custom_export_nonce,
                processId: processId
            },
            success: function (response) {
                location.reload();
            },
            error: function (xhr, status, error) {
                MeliconSwal.fire({
                    icon: 'error',
                    title: meliconnect_translations.error,
                    text: error
                });
            }
        });
    });


});