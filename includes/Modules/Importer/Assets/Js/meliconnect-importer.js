jQuery(document).ready(function ($) {



    const totalElement = $('#meliconnect-products-to-process-total');
    const totalLabel = $('#meliconnect-total-label');
    const originalTotal = parseInt(totalElement.text());


    $('#action-to-do').select2();

    $(document).on('click', '.meliconnect-show-family-children', function (e) {
        e.preventDefault();

        const parentListingId = $(this).data('parent-listing-id');
        console.log(parentListingId);

        MeliconSwal.fire({
            title: 'Loading...',
            allowOutsideClick: false,
            didOpen: () => {
                MeliconSwal.showLoading();
            }
        });

        $.post(
            ajaxurl,
            {
                action: 'meliconnect_get_family_children',
                parent_listing_id: parentListingId,
                nonce: meliconnect_translations.meliconnect_get_family_children_nonce
            },
            function (response) {

                if (!response.success) {

                    MeliconSwal.fire({
                        icon: 'error',
                        text: response.data
                    });

                    return;
                }

                MeliconSwal.fire({
                    title: 'Family Variations',
                    html: response.data.html,
                    width: 1000,
                    showConfirmButton: false
                });
            }
        );
    });

    $(document).on('click', '.meliconnect-remove-filter', function (e) {
        e.preventDefault();

        clearSelectedItems();
        console.log('meliconnect-remove-filter');

        const $tag = $(this).closest('.meliconnect-control');

        $tag.fadeOut(150, function () {
            const filterKey = $tag.find('.meliconnect-remove-filter').data('filter');
            console.log(filterKey);
            const url = new URL(window.location.href);
            console.log(url);

            url.searchParams.delete(filterKey);
            url.searchParams.delete('paged');

            window.location.href = url.toString();
        });
    });

    $('.match-all-listings-with-products').on('click', function (e) {
        e.preventDefault();
        let match_by = $(this).data('match-by');
        let $button = $(this);

        $button.addClass('disabled meliconnect-is-loading');

        $.ajax({
            url: meliconnect_translations.admin_ajax_url,
            type: 'POST',
            data: {
                action: 'meliconnect_match_listings_with_products',
                match_by: match_by,
                nonce: meliconnect_translations.match_listings_with_products_nonce
            },
            success: function (response) {
                if (response.success) {
                    // Recargar la página al completar con éxito
                    location.reload();
                } else {
                    // Mostrar un mensaje de error con SweetAlert
                    MeliconSwal.fire({
                        icon: 'error',
                        title: meliconnect_translations.error,
                        text: response.data.message || meliconnect_translations.default_error_message
                    });
                }
            },
            error: function (xhr, status, error) {
                // Mostrar un mensaje de error con SweetAlert en caso de error
                MeliconSwal.fire({
                    icon: 'error',
                    title: meliconnect_translations.error,
                    text: error
                });
            },
            complete: function () {
                // Remover las clases 'disabled' e 'meliconnect-is-loading' cuando la solicitud AJAX termine
                $button.removeClass('disabled meliconnect-is-loading');
            }
        });

    });

    $('#clear-all-matches').on('click', function (e) {
        e.preventDefault();

        $.ajax({
            url: meliconnect_translations.admin_ajax_url,
            type: 'POST',
            data: {
                action: 'meliconnect_clear_matches',
                nonce: meliconnect_translations.clear_all_matches_nonce
            },
            success: function (response) {
                // Recargar la página al completar con éxito
                location.reload();
            },
            error: function (xhr, status, error) {
                // Mostrar un mensaje de error con SweetAlert
                MeliconSwal.fire({
                    icon: 'error',
                    title: meliconnect_translations.error,
                    text: error || meliconnect_translations.default_error_message
                });
            }
        });

    });



    $('.meliconnect-clear-product-match').on('click', function (e) {
        e.preventDefault();
        let meliListingId = $(this).data('meli-listing-id');

        $.ajax({
            url: meliconnect_translations.admin_ajax_url,
            type: 'POST',
            data: {
                action: 'meliconnect_clear_selected_products_match',
                meli_listings_ids: meliListingId,
                nonce: meliconnect_translations.clear_selected_matches_nonce
            },
            success: function (response) {
                location.reload();
            },
            error: function (xhr, status, error) {
                MeliconSwal.fire({
                    icon: 'error',
                    title: meliconnect_translations.error,
                    text: error || meliconnect_translations.default_error_message
                });
            }
        });
    });

    $('#meliconnect-importer-view-logs').on('click', function () {
        window.open('/wp-admin/admin.php?page=wc-status&tab=logs&source=meliconnect-custom-import&orderby=created&order=asc', '_blank');
    });

    $('#meliconnect-importer-delete-finished').on('click', function (e) {
        e.preventDefault();
        $.ajax({
            url: meliconnect_translations.admin_ajax_url,
            type: 'POST',
            data: {
                action: 'meliconnect_cancel_finished_processes',
                nonce: meliconnect_translations.cancel_finished_processes_nonce
            },
            success: function (response) {
                location.reload();
            },
            error: function (xhr, status, error) {
                MeliconSwal.fire({
                    icon: 'error',
                    title: meliconnect_translations.error,
                    text: error || meliconnect_translations.default_error_message
                });
            }
        });
    });




    function askImportMode(callback) {

        if (!hasPreImportedListings) {
            callback(0);
            return;
        }

        MeliconSwal.fire({
            icon: 'question',
            title: 'Pre-imported listings already exist',
            html: '<p>How would you like to continue?</p>',
            showCancelButton: true,
            showDenyButton: true,
            confirmButtonText: 'Replace current listings',
            denyButtonText: 'Keep current listings and add new ones',
            cancelButtonText: 'Cancel',
            buttonsStyling: false,
            customClass: {
                popup: 'meliconnect-import-mode-modal',
                actions: 'meliconnect-import-mode-actions',
                confirmButton: 'meliconnect-button meliconnect-is-primary',
                denyButton: 'meliconnect-button meliconnect-is-info',
                cancelButton: 'meliconnect-button meliconnect-is-secondary'
            }
        }).then((result) => {

            if (result.isConfirmed) {
                callback(1);
            } else if (result.isDenied) {
                callback(0);
            }

        });
    }



    const MELICONNECT_IMPORT_BATCH_SIZE = 50;


    /*
     * ============================================================
     * INICIO IMPORTACIÓN
     * ============================================================
     */

    $(document).on('click', '#meliconnect-get-all-listings', function (e) {

        e.preventDefault();

        $(this)
            .closest('.meliconnect-dropdown')
            .removeClass('meliconnect-is-active');

        askImportMode((replaceExisting) => {

            getMeliUserListings(
                0,
                [],
                replaceExisting
            );

        });

    });


    $(document).on('click', '#meliconnect-get-active-listings', function (e) {

        e.preventDefault();

        $(this)
            .closest('.meliconnect-dropdown')
            .removeClass('meliconnect-is-active');

        askImportMode((replaceExisting) => {

            getMeliUserListings(
                1,
                [],
                replaceExisting
            );

        });

    });


    /*
     * ============================================================
     * IMPORTADOR
     * ============================================================
     */

    let meliconnectImportRunning = false;
    let meliconnectImportRequest = 0;

    function getMeliUserListings(
        onlyActive = 0,
        listingIds = [],
        replaceExisting = 0,
        processId = null
    ) {

        const requestId = ++meliconnectImportRequest;

        console.group(
            `%c[MELICONNECT] IMPORT REQUEST #${requestId}`,
            'background:#2271b1;color:white;font-weight:bold;'
        );

        console.log('Timestamp:', new Date().toISOString());
        console.log('Phase:', processId ? 'process' : 'start');
        console.log('Process ID:', processId);
        console.log('Only active:', onlyActive);
        console.log('Replace existing:', replaceExisting);
        console.log('Listing IDs:', listingIds);
        console.log('Batch size:', MELICONNECT_IMPORT_BATCH_SIZE);

        console.groupEnd();

        const form =
            $('#meliconnect-get-meli-user-listings')[0];

        if (!form) {
            return;
        }


        const formData =
            new FormData(form);


        const $button =
            $('#meliconnect-listings-dropdown-button');


        formData.append(
            'action',
            'meliconnect_get_meli_user_listings'
        );

        formData.append(
            'nonce',
            meliconnect_translations.get_listings_nonce
        );

        formData.append(
            'only_active_listings',
            onlyActive
        );

        formData.append(
            'replace_existing',
            replaceExisting
        );


        /*
         * start / process
         */
        formData.append(
            'import_phase',
            processId
                ? 'process'
                : 'start'
        );


        if (processId) {

            formData.append(
                'process_id',
                processId
            );

        }


        /*
         * Solo enviamos IDs cuando realmente
         * tenemos un batch.
         */
        listingIds.forEach(id => {

            formData.append(
                'listing_ids[]',
                id
            );

        });


        $.ajax({

            type: 'POST',

            url:
                meliconnect_translations.admin_ajax_url,

            data: formData,

            contentType: false,
            processData: false,

            dataType: 'json',


            beforeSend: function () {

                $button
                    .addClass('meliconnect-is-loading')
                    .prop('disabled', true);

            },


            success: function (response) {

                console.group(
                    `%c[MELICONNECT] AJAX SUCCESS #${requestId}`,
                    'background:#46b450;color:white;font-weight:bold;'
                );

                //console.log('HTTP status:', xhr.status);
                //console.log('textStatus:', textStatus);
                console.log('response:', response);
                console.log('response.success:', response?.success);
                console.log('response.data:', response?.data);
                console.log('phase:', response?.data?.phase);
                console.log('process_id:', response?.data?.process_id);
                console.log('processed:', response?.data?.processed);
                console.log('total:', response?.data?.total);
                console.log('finished:', response?.data?.finished);

                console.groupEnd();

                if (!response.success) {

                    console.error(
                        '[MELICONNECT] Backend returned an unsuccessful response',
                        response
                    );

                    showImportError(response);

                    return;
                }


                const data =
                    response.data || {};


                /*
                 * =================================================
                 * START
                 * =================================================
                 */

                if (data.phase === 'start') {

                    const newProcessId =
                        data.process_id;

                    const total =
                        parseInt(
                            data.total || 0,
                            10
                        );


                    if (!newProcessId) {

                        showImportError({
                            data: {
                                message:
                                    'Could not create import process.'
                            }
                        });

                        return;
                    }


                    if (!total) {

                        MeliconSwal.fire({
                            icon: 'info',
                            title:
                                meliconnect_translations.success_message,
                            text:
                                'No listings were found.',
                            timer: 2000,
                            showConfirmButton: false
                        }).then(() => {

                            location.reload();

                        });

                        return;
                    }


                    showImportProgress(
                        0,
                        total
                    );


                    /*
                     * El backend ya tiene todos los IDs.
                     *
                     * Pedimos el primer batch.
                     */
                    processNextBatch(
                        onlyActive,
                        replaceExisting,
                        newProcessId
                    );

                    return;
                }


                /*
                 * =================================================
                 * BATCH
                 * =================================================
                 */

                if (data.phase === 'batch') {

                    console.group(
                        '%c[MELICONNECT] BATCH RESPONSE',
                        'background:#996800;color:white;font-weight:bold;'
                    );

                    console.log('Process:', data.process_id);
                    console.log('Processed:', data.processed);
                    console.log('Total:', data.total);
                    console.log('Finished:', data.finished);
                    console.log('Remaining:', data.remaining);
                    console.log('Response:', data);

                    console.groupEnd();



                    showImportProgress(
                        data.processed,
                        data.total
                    );


                    if (data.finished) {

                        console.log(
                            '[MELICONNECT] All batches processed. Starting finalize.'
                        );


                        finalizeMeliUserListings(
                            data.process_id,
                            onlyActive,
                            replaceExisting
                        );

                        return;
                    }

                    console.log(
                        '[MELICONNECT] Requesting next batch...'
                    );

                    /*
                     * Todavía quedan publicaciones.
                     */
                    processNextBatch(
                        onlyActive,
                        replaceExisting,
                        data.process_id
                    );

                    return;
                }


                /*
                 * =================================================
                 * FINALIZE
                 * =================================================
                 */

                if (data.phase === 'finalize') {
                    console.log(
                        '[MELICONNECT] IMPORT FINISHED'
                    );
                    finishImport(
                        data
                    );

                }

            },


            error: function (xhr, status, error) {

                console.group(
                    '%c[MELICONNECT] AJAX ERROR',
                    'background:#dc3232;color:white;font-weight:bold;'
                );

                console.error('HTTP status:', xhr.status);
                console.error('status:', status);
                console.error('error:', error);

                console.error(
                    'responseText:',
                    xhr.responseText
                );

                console.error(
                    'responseJSON:',
                    xhr.responseJSON
                );

                console.groupEnd();

                showImportError(xhr);

            }

        });

    }


    /*
     * ============================================================
     * PROCESAR SIGUIENTE BATCH
     * ============================================================
     */

    function processNextBatch(
        onlyActive,
        replaceExisting,
        processId
    ) {

        getMeliUserListings(
            onlyActive,
            [],
            replaceExisting,
            processId
        );

    }


    /*
     * ============================================================
     * FINALIZAR
     * ============================================================
     */

    function finalizeMeliUserListings(
        processId,
        onlyActive,
        replaceExisting
    ) {

        const form =
            $('#meliconnect-get-meli-user-listings')[0];

        if (!form) {
            return;
        }


        const formData =
            new FormData(form);


        formData.append(
            'action',
            'meliconnect_get_meli_user_listings'
        );

        formData.append(
            'nonce',
            meliconnect_translations.get_listings_nonce
        );

        formData.append(
            'import_phase',
            'finalize'
        );

        formData.append(
            'process_id',
            processId
        );

        formData.append(
            'only_active_listings',
            onlyActive
        );

        formData.append(
            'replace_existing',
            replaceExisting
        );


        $.ajax({

            type: 'POST',

            url:
                meliconnect_translations.admin_ajax_url,

            data: formData,

            contentType: false,
            processData: false,


            success: function (response) {

                if (!response.success) {

                    showImportError(response);

                    return;
                }


                finishImport(
                    response.data || {}
                );

            },


            error: function (
                xhr,
                status,
                error
            ) {

                showImportError(
                    xhr
                );

            }

        });

    }


    /*
     * ============================================================
     * FIN DEL IMPORT
     * ============================================================
     */

    function finishImport(data) {
        console.warn(
            '[MELICONNECT] FINISH IMPORT CALLED',
            data
        );
        /*
        * Ocultar progreso.
        */
        $('#meliconnect-import-progress')
            .fadeOut(200);

        const $button =
            $('#meliconnect-listings-dropdown-button');


        $button
            .removeClass('meliconnect-is-loading')
            .prop('disabled', false);


        MeliconSwal.fire({

            icon: 'success',

            title:
                meliconnect_translations.success_message,

            text:
                data.message ||
                meliconnect_translations.all_items_imported,

            timer: 2000,

            showConfirmButton: false

        }).then(() => {

            //TO DEBUG
            location.reload();

        });

    }


    /*
     * ============================================================
     * ERROR
     * ============================================================
     */

    function showImportError(response) {

        $('#meliconnect-import-progress').hide();

        console.error(
            '[MELICONCONNECT] IMPORT ERROR RAW:',
            response
        );

        const message =
            response?.responseJSON?.data?.message ||
            response?.responseJSON?.data ||
            response?.data?.message ||
            response?.data ||
            response?.statusText ||
            meliconnect_translations.default_error_message;


        $('#meliconnect-listings-dropdown-button')
            .removeClass('meliconnect-is-loading')
            .prop('disabled', false);


        MeliconSwal.fire({

            icon: 'error',

            title:
                meliconnect_translations.error,

            html:
                `<pre style="text-align:left;white-space:pre-wrap;">${$('<div>').text(
                    typeof message === 'string'
                        ? message
                        : JSON.stringify(message, null, 2)
                ).html()
                }</pre>`,

        });

    }


    /*
     * ============================================================
     * PROGRESO
     * ============================================================
     */

    function showImportProgress(processed, total) {

        processed = parseInt(processed || 0, 10);
        total = parseInt(total || 0, 10);

        if (!total) {
            return;
        }

        const percentage = Math.min(
            100,
            Math.round(
                (processed / total) * 100
            )
        );


        /*
         * Mostrar contenedor.
         */
        $('#meliconnect-import-progress')
            .show();


        /*
         * Cantidades.
         */
        $('#meliconnect-import-progress-processed')
            .text(processed);

        $('#meliconnect-import-progress-total')
            .text(total);


        /*
         * Porcentaje.
         */
        $('#meliconnect-import-progress-percentage')
            .text(
                percentage + '%'
            );


        /*
         * Barra.
         */
        $('#meliconnect-import-progress-fill')
            .css(
                'width',
                percentage + '%'
            );
    }

    /* START functions to select items table */
    const storageKey = 'selected-listing-ids'; // Clave para localStorage

    // Este script también se carga en el exportador, que usa los mismos selectores
    // (.bulk-checkbox, #selected-items-count…) con su propia selección: solo
    // enganchar la selección en la página del importador.
    const isImporterSelectionPage = $('#meliconnect-page-importer-main').length > 0;

    // Manejar el clic en el checkbox "Seleccionar todos"
    isImporterSelectionPage && $('#cb-select-all-1').on('change', function () {
        const isChecked = $(this).is(':checked');

        let currentValues = localStorage.getItem(storageKey)
            ? localStorage.getItem(storageKey).split(',')
            : [];

        $('.bulk-checkbox').each(function () {
            const val = $(this).val();

            if (isChecked) {
                $(this).prop('checked', true);
                if (!currentValues.includes(val)) {
                    currentValues.push(val);
                }
            } else {
                $(this).prop('checked', false);
                currentValues = currentValues.filter(v => v !== val);
            }
        });

        saveSelectedIds(currentValues);
    });


    function updateSelectedCount() {
        let savedIds = localStorage.getItem(storageKey);
        let selectedCount = savedIds ? savedIds.split(',').filter(id => id).length : 0;

        $('#selected-items-count').text(selectedCount);

        // 🔥 mostrar tag
        if (selectedCount > 0) {
            $('#selected-items-tag').show();
            $('#meliconnect-no-active-filters-text').hide();
        } else {
            $('#selected-items-tag').hide();
            $('#meliconnect-no-active-filters-text').show();
        }
        console.log('selectedCount', selectedCount);

        // tu lógica actual
        if (selectedCount > 0) {
            totalElement.text(selectedCount);
            totalLabel.text('Selected to import');
        } else {
            totalElement.text(originalTotal);
            totalLabel.text('Total to import');
        }
    }

    $('#clear-selected-items-tag').on('click', function (e) {
        e.preventDefault();
        clearSelectedItems();
    });

    // Cargar los IDs seleccionados del localStorage al cargar la página
    function loadSelectedIds() {
        // El navegador restaura las casillas tildadas al recargar: lo que vale es lo guardado.
        $('.bulk-checkbox').prop('checked', false);
        let savedIds = localStorage.getItem(storageKey);
        if (savedIds) {
            savedIds.split(',').forEach(function (id) {
                $(`.bulk-checkbox[value="${id}"]`).prop('checked', true);
            });
        }
        updateSelectedCount();
    }

    // Guardar los IDs seleccionados en localStorage
    function saveSelectedIds(ids) {
        localStorage.setItem(storageKey, ids.join(','));
        updateSelectedCount();
    }

    // Inicializar la lista de IDs seleccionados
    if (isImporterSelectionPage) {
        loadSelectedIds();
    }

    isImporterSelectionPage && $('.bulk-checkbox').on('change', function () {
        let checkboxValue = $(this).val();
        let currentValues = localStorage.getItem(storageKey)
            ? localStorage.getItem(storageKey).split(',')
            : [];

        if ($(this).is(':checked')) {
            if (!currentValues.includes(checkboxValue)) {
                currentValues.push(checkboxValue);
            }
        } else {
            currentValues = currentValues.filter(value => value !== checkboxValue);
        }

        saveSelectedIds(currentValues);

        // 🔥 sync header checkbox
        const totalCheckboxes = $('.bulk-checkbox').length;
        const checkedCheckboxes = $('.bulk-checkbox:checked').length;

        $('#cb-select-all-1').prop(
            'checked',
            totalCheckboxes === checkedCheckboxes
        );
    });

    isImporterSelectionPage && $('#meliconnect-clear-selected-items').on('click', function () {
        clearSelectedItems();
    });

    function clearSelectedItems() {
        $('.bulk-checkbox:checked').prop('checked', false);
        localStorage.removeItem(storageKey);
        updateSelectedCount();
    }

    /* END functions to select items table */

    $('#meliconnect-reset-meli-user-listings-button').on('click', function (e) {
        e.preventDefault();

        MeliconSwal.fire({
            icon: 'warning',
            title: meliconnect_translations.reset_user_listings,
            text: meliconnect_translations.reset_user_listings_body,
            showCancelButton: true,
            confirmButtonText: meliconnect_translations.confirm,
            cancelButtonText: meliconnect_translations.cancel,
            customClass: {
                confirmButton: 'meliconnect-button meliconnect-is-primary',
                cancelButton: 'meliconnect-button meliconnect-is-secondary'
            }
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: meliconnect_translations.admin_ajax_url,
                    type: 'POST',
                    data: {
                        action: 'meliconnect_reset_user_listings',
                        nonce: meliconnect_translations.reset_listings_nonce
                    },
                    success: function (response) {
                        clearSelectedItems();
                        location.reload();
                    },
                    error: function (xhr, status, error) {
                        MeliconSwal.fire({
                            icon: 'error',
                            title: meliconnect_translations.error,
                            text: error || meliconnect_translations.default_error_message,
                        });
                    }
                });
            }
        });
    });

    $(document).on('click', '#meliconnect-listings-dropdown .meliconnect-dropdown-trigger', function (e) {

        e.preventDefault();

        $('#meliconnect-listings-dropdown').toggleClass('meliconnect-is-active');

    });

    $(document).on('click', function (e) {

        if (!$(e.target).closest('#meliconnect-listings-dropdown').length) {
            $('#meliconnect-listings-dropdown').removeClass('meliconnect-is-active');
        }

    });

    $(document).on('click', '.btn-import-listings', function () {

        MeliconSwal.fire({
            title: 'Importar publicaciones por ID',
            width: '700px',
            html: `
            <div class="meliconnect-text-start">

                <label class="meliconnect-form-label">
                    IDs de publicaciones Mercado Libre
                </label>

                <textarea
                    id="ml_listing_ids"
                    class="meliconnect-textarea meliconnect-mb-2"
                    rows="8"
                    placeholder="MLA123456789
MLA987654321
MLA111111111"
                    style="font-family: monospace;"
                ></textarea>

                <div class="meliconnect-mt-2 meliconnect-text-muted">
                    Separar por comas, espacios o saltos de línea.
                </div>

                <div class="meliconnect-mt-2">
                    <strong>IDs únicos detectados:</strong>
                    <span id="listing_count">0</span>
                </div>

            </div>
        `,
            showCancelButton: true,
            confirmButtonText: 'Get selected listings',
            cancelButtonText: 'Cancel',

            didOpen: () => {

                const textarea = document.getElementById('ml_listing_ids');
                const counter = document.getElementById('listing_count');

                const updateCount = () => {

                    const ids = [...new Set(
                        textarea.value
                            .split(/[\s,\n,]+/)
                            .map(id => id.trim().toUpperCase())
                            .filter(Boolean)
                    )];

                    counter.textContent = ids.length;
                };

                textarea.addEventListener('input', updateCount);

                textarea.focus();
            },

            preConfirm: () => {

                const listingIds = [...new Set(
                    document.getElementById('ml_listing_ids')
                        .value
                        .split(/[\s,\n,]+/)
                        .map(id => id.trim().toUpperCase())
                        .filter(Boolean)
                )];

                if (!listingIds.length) {
                    MeliconSwal.showValidationMessage(
                        'Debe ingresar al menos un ID.'
                    );
                    return false;
                }

                return listingIds;
            }

        }).then((result) => {

            if (!result.isConfirmed) {
                return;
            }

            const listingIds = result.value;

            askImportMode((replaceExisting) => {
                getMeliUserListings(0, listingIds, replaceExisting);
            });

        });

    });




    $('#meliconnect-process-import-button').on('click', function (e) {
        e.preventDefault();

        let selectedAction = $('#meliconnect-bulk-action-select').val();
        let selectedIds = localStorage.getItem('selected-listing-ids');

        if (!selectedAction) {
            MeliconSwal.fire({
                icon: 'warning',
                title: meliconnect_translations.error,
                text: meliconnect_translations.select_action_first
            });
            return;
        }

        MeliconSwal.fire({
            icon: 'warning',
            title: meliconnect_translations.confirm,
            text: meliconnect_translations.confirm_action_execution,
            showCancelButton: true,
            confirmButtonText: meliconnect_translations.confirm,
            cancelButtonText: meliconnect_translations.cancel,
            customClass: {
                confirmButton: 'meliconnect-button meliconnect-is-primary',
                cancelButton: 'meliconnect-button meliconnect-is-secondary'
            }
        }).then((result) => {

            if (!result.isConfirmed) return;

            $.ajax({
                url: meliconnect_translations.admin_ajax_url,
                type: 'POST',
                data: {
                    action: 'meliconnect_process_action_import',
                    nonce: meliconnect_translations.process_action_nonce,
                    action_to_do: selectedAction,
                    selected_ids: selectedIds, // puede ser null
                    filters: window.location.search
                },
                success: function (response) {
                    if (response.success) {
                        clearSelectedItems();
                        location.reload();
                    } else {
                        MeliconSwal.fire({
                            icon: 'error',
                            title: meliconnect_translations.error,
                            text: response.data.message || meliconnect_translations.default_error_message,
                        });
                    }
                },
                error: function (xhr, status, error) {
                    MeliconSwal.fire({
                        icon: 'error',
                        title: meliconnect_translations.error,
                        text: error || meliconnect_translations.default_error_message,
                    });
                }
            });

        });
    });

    $('#meliconnect-bulk-action-select').on('change', function () {

        let action = $(this).val();

        // defaults desde traducciones
        let label = meliconnect_translations.process_import_label || 'Process Import';
        let description = meliconnect_translations.action_desc_default;

        switch (action) {

            case 'import-selected':
                label = meliconnect_translations.label_import;
                description = meliconnect_translations.action_desc_import;
                break;

            case 'match-items-products-by-name':
                label = meliconnect_translations.label_match_name;
                description = meliconnect_translations.action_desc_match_name;
                break;

            case 'match-items-products-by-sku':
                label = meliconnect_translations.label_match_sku;
                description = meliconnect_translations.action_desc_match_sku;
                break;

            case 'desvinculate-items-products':
                label = meliconnect_translations.label_desvinculate;
                description = meliconnect_translations.action_desc_desvinculate;
                break;

            case 'delete-items-in-woocommerce':
                label = meliconnect_translations.label_delete;
                description = meliconnect_translations.action_desc_delete;
                break;

            case 'delete-items-in-woocommerce-and-images':
                label = meliconnect_translations.label_delete_with_images;
                description = meliconnect_translations.action_desc_delete_with_images;
                break;
        }

        // actualizar UI
        $('#meliconnect-process-import-button span:last').text(label);

        $('#meliconnect-action-description').removeClass('meliconnect-has-text-danger meliconnect-has-text-warning');
        $('#meliconnect-action-description').text(description);

        if (action.includes('delete')) {
            $('#meliconnect-action-description').addClass('meliconnect-has-text-danger');
        }

    });




    $('#meliconnect-importer-cancel-process').on('click', function (e) {
        e.preventDefault();

        var processId = $(this).data('process-id');

        MeliconSwal.fire({
            icon: 'warning',
            title: meliconnect_translations.alert_title_cancel_custom_import,
            text: meliconnect_translations.alert_body_cancel_custom_import,
            showCancelButton: true,
            confirmButtonText: meliconnect_translations.confirm,
            cancelButtonText: meliconnect_translations.cancel,
            customClass: {
                confirmButton: 'meliconnect-button meliconnect-is-primary',
                cancelButton: 'meliconnect-button meliconnect-is-secondary'
            }
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: meliconnect_translations.admin_ajax_url,
                    type: 'POST',
                    data: {
                        action: 'meliconnect_cancel_custom_import',
                        nonce: meliconnect_translations.cancel_custom_import_nonce,
                        process_id: processId
                    },
                    success: function (response) {
                        location.reload();
                    },
                    error: function (xhr, status, error) {
                        MeliconSwal.fire({
                            icon: 'error',
                            title: meliconnect_translations.error,
                            text: error || meliconnect_translations.default_error_message,
                        });
                    }
                });
            }
        });
    });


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





    $('.meliconnect-delete-product-vinculation').on('click', function (e) {
        e.preventDefault();

        var productType = $(this).data('product-type');
        var wooProductId = $(this).data('woo-product-id');
        var meliListingId = $(this).data('meli-listing-id');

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
            }
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: meliconnect_translations.admin_ajax_url,
                    type: 'POST',
                    data: {
                        action: 'meliconnect_desvinculate_woo_product',
                        nonce: meliconnect_translations.desvinculate_product_nonce,
                        wooProductId: wooProductId,
                        meliListingId: meliListingId,
                    },
                    success: function (response) {
                        location.reload();
                    },
                    error: function (xhr, status, error) {
                        MeliconSwal.fire({
                            icon: 'error',
                            title: meliconnect_translations.error,
                            text: error || meliconnect_translations.default_error_message,
                        });
                    }
                });
            }
        });
    });


    $('#meliconnect-apply-match-button').on('click', function (e) {
        e.preventDefault();

        var woo_product_id = $('#meliconnect-match-select-products-select').val();
        var user_listing_id = $("#meliconnect-match-modal_user-listing-id").val();

        if (!woo_product_id || !user_listing_id) {
            MeliconSwal.fire({
                icon: 'error',
                title: meliconnect_translations.error,
                text: meliconnect_translations.please_select_a_product_and_a_listing,
            });
            return;
        }

        $.ajax({
            url: meliconnect_translations.admin_ajax_url,
            type: 'POST',
            data: {
                action: 'meliconnect_apply_match',
                nonce: meliconnect_translations.apply_match_nonce,
                user_listing_id: user_listing_id,
                woo_product_id: woo_product_id
            },
            success: function (response) {
                location.reload();
            },
            error: function (xhr, status, error) {
                MeliconSwal.fire({
                    icon: 'error',
                    title: meliconnect_translations.error,
                    text: error || meliconnect_translations.default_error_message,
                });
            }
        });
    });



    $('.meliconnect-find-product-to-match').on('click', function (e) {
        e.preventDefault();

        // Obtener datos del botón
        var userListingId = $(this).data('user-listing-id')//id of user listing table item;
        var listingId = $(this).data('listing-id');
        var listingTitle = $(this).data('meli-listing-title');
        var listingType = $(this).data('meli-listing-type');
        var meliSku = $(this).data('meli-sku');
        var meliStatus = $(this).data('meli-status');
        var price = $(this).data('price');
        var availableQuantity = $(this).data('available-quantity');


        $('#meliconnect-meli-listing-title-to-match').text(listingTitle);

        // Mostrar el "loading" inicial en la primera columna
        var $listingInfo = $('#meliconnect-meli-listing-data-to-match');

        // Simular la carga de datos (podrías reemplazar esto con una llamada AJAX si lo necesitas)
        var listingContent = `
                <p><strong>ID:</strong> ${listingId}</p>
                <p><strong>SKU:</strong> ${meliSku}</p>
                <p><strong>Type:</strong> ${listingType}</p>
                <p><strong>Status:</strong> ${meliStatus}</p>
                <p><strong>Price:</strong> ${price}</p>
                <p><strong>Stock:</strong> ${availableQuantity}</p>        
            `;

        // Reemplazar el "loading" con la información del listing
        $listingInfo.html(listingContent);

        $("#meliconnect-match-modal_user-listing-id").val(userListingId);


        $.ajax({
            url: meliconnect_translations.admin_ajax_url,
            type: 'GET',
            data: {
                action: 'meliconnect_get_match_available_products',
                nonce: meliconnect_translations.get_match_available_products_nonce,
                productType: listingType,
            },
            success: function (response) {
                if (response.success) {
                    $('#meliconnect-match-select-products-select').html(response.data.options);
                    $('#meliconnect-match-select-products-select').select2({
                        dropdownParent: $("#meliconnect-find-match-modal")
                    });

                    $('#meliconnect-match-product-select-container').show();

                    $('#meliconnect-match-select-products-select').on('select2:select', function (e) {
                        var data = e.params.data;
                        var detailsHtml = `
                            <p><strong>ID:</strong> ${data.id}</p>
                            <p><strong>SKU:</strong> ${data.element.dataset.sku}</p>
                            <p><strong>Type:</strong> ${data.element.dataset.type}</p>
                            <p><strong>Status:</strong> ${data.element.dataset.status}</p>
                            <p><strong>Price:</strong> ${data.element.dataset.price}</p>
                            <p><strong>Stock:</strong> ${data.element.dataset.stock}</p>
                        `;
                        $('#meliconnect-matched-product-details').html(detailsHtml);
                    });
                    console.log('Products found:', response.data.options);

                } else {
                    console.log('No products found');
                }
            },
            error: function (xhr, status, error) {
                console.log('Error on meliconnect_get_match_available_products :', error);
            }
        });
    });
});