jQuery(document).ready(function ($) {

    var current_category = $('#meliconnect_general_category_id_input').val();
    var current_category_id = $('#meliconnect_current_category_id').val();
    var woo_product_id = $('#meliconnect_woo_product_id').val();


    showExportErrors();

    if (current_category == '') {
        $('.meliconnect_hide_if_change_category').hide();
        $('.meliconnect_show_if_change_category').show();
    }

    $('.wc-tabs li a').on('click', function (e) {
        e.preventDefault();

        // Obtener la clase del tab clicado
        var tabClass = $(this).closest('li').attr('class').split('_')[0];

        // Ocultar el contenido de Mercadolibre si se hace clic en otro tab
        if (tabClass !== 'mercadolibre') {
            $('#mercadolibre_product_data').addClass('hidden').removeClass('block');
            $('#mercadolibre_product_data').hide('fast');
        }

        // Ocultar todo el contenido de los tabs
        $('.wc-metaboxes-wrapper').addClass('hidden');

        // Mostrar el contenido correspondiente al tab clicado

        //console.log('#' + tabClass + '_product_data');
        $('#' + tabClass + '_product_data').removeClass('hidden').addClass('block');
    });

    function showExportErrors() {
        const params = new URLSearchParams(window.location.search);

        if (params.get('show_export_error') === 'true') {
            const tab = $('a[href="#meliconnect_logs_product_data"]');

            if (tab.length) {
                tab.trigger('click');

                setTimeout(function () {
                    const target = document.getElementById('meliconnect_logs_product_data');

                    if (target) {
                        window.scrollTo({
                            top: target.getBoundingClientRect().top + window.scrollY - 120,
                            behavior: 'smooth'
                        });
                    }

                    // limpiar URL
                    if (window.history.replaceState) {
                        const url = new URL(window.location.href);
                        url.searchParams.delete('show_export_error');
                        window.history.replaceState({}, document.title, url.toString());
                    }

                }, 300);
            }
        }
    }



    /*  // Inicializar Select2
     function initializeCategorySelect2(selectElement) {
         selectElement.select2({
             placeholder: "Select a category",
             width: '50%'
         });
     }
 
     function loadCategories(category_id) {
         var seller_id = $('#template\\[seller_meli_id\\]').val();
 
         $.ajax({
             url: meliconnect_translations.admin_ajax_url,
             type: 'POST',
             data: {
                 action: 'meliconnect_load_meli_categories',
                 category_id: category_id,
                 seller_id: seller_id,
                 nonce: meliconnect_translations.meliconnect_load_meli_categories_nonce
             },
             success: function (response) {
                 if (response.success) {
 
                     if (response.data.options !== null && response.data.options.trim() !== '') {
                         // Destruir la instancia anterior de Select2
                         $('#meliconnect_general_category_id').select2('destroy');
 
                         // Actualizar el <select> con las nuevas opciones
                         $('#meliconnect_general_category_id').html(response.data.options);
 
                         initializeCategorySelect2($('#meliconnect_general_category_id'));
 
                         $('#meliconnect_general_category_id_input').val('');
 
                     } else {
                         $('.meliconnect_general_category_id_field').hide();
 
                         $('#meliconnect_general_category_id_input').val(category_id).trigger('change');
                     }
 
                     // Actualizar el árbol de subcategorías
                     $('#subcategory-tree-container').html(response.data.path_from_route_html);
 
                     $('#subcategory-tree-input').val(JSON.stringify(response.data.path_from_route_json));
                     $('#meliconnect-category-name-input').val(response.data.category_name);
 
                 } else {
                     console.error(response.data.message);
                 }
             }
         });
     }
 
 
     // Cargar categorías principales al cargar la página
     loadCategories(current_category_id);
 
     // Manejar la selección de la primera categoría para cargar subcategorías
     $('#meliconnect_general_category_id').change(function () {
         var selectedCategory = $(this).val();
         if (selectedCategory) {
             loadCategories(selectedCategory);
         }
     });
 
 
     //When changes seller reload categories
     $('body').on('change', '#template\\[seller_meli_id\\]', function (e) {
         loadCategories(0);
         $('.meliconnect_general_category_id_field').show();
     });
 
     $('body').on('click', '.meliconnect-category-link', function (e) {
         e.preventDefault();
 
         console.log($('#meliconnect_general_category_id_input').val());
 
         var category_id = $(this).data('category-id');
 
         loadCategories(category_id);
 
         $('.meliconnect_general_category_id_field').show();
         $('.meliconnect_hide_if_change_category').hide();
     });
 
 
 
     $('body').on('change', '#meliconnect_general_category_id_input', function (e) {
 
         var newCategoryId = $(this).val();
         var product_title = $('#title').val();
         var seller_meli_id = $('#template\\[seller_meli_id\\]').val();
         var category_tree = $('#subcategory-tree-input').val();
         var category_name = $('#meliconnect-category-name-input').val();
 
 
         if (current_category_id !== newCategoryId) {
             // Only if selected category is different from the current category
             $('#meliconnect-update-category-button-container').show();
             $('.meliconnect_hide_if_change_category').hide();
             $('.meliconnect_show_if_change_category').show();
 
             var meliconSwalTitle, meliconSwalText;
 
             if (current_category_id === null || current_category_id === '') {
                 meliconSwalTitle = 'You have selected a category';
                 meliconSwalText = 'You must save template category to see the template attributes related. Page will be reloaded.';
                 meliconSwalConfirmButtonText = 'Save changes';
                 meliconSwalCancelButtonText = 'Maybe later';
             } else {
                 meliconSwalTitle = 'Are you sure you want to change the category?';
                 meliconSwalText = 'You have selected a different category. If you save the changes, page will be reloaded and related information will be updated.';
                 meliconSwalConfirmButtonText = 'Yes, save changes';
                 meliconSwalCancelButtonText = 'No, keep current category';
             }
 
             // Disparar el modal de SweetAlert2
             MeliconSwal.fire({
                 title: meliconSwalTitle,
                 text: meliconSwalText,
                 icon: 'warning',
                 showCancelButton: true,
                 confirmButtonText: meliconSwalConfirmButtonText,
                 cancelButtonText: meliconSwalCancelButtonText,
                 customClass: {
                     confirmButton: 'meliconnect-button meliconnect-is-primary',
                     cancelButton: 'meliconnect-button meliconnect-is-secondary'
                 }
             }).then((result) => {
                 if (result.isConfirmed) {
                     var category_id = $('#meliconnect_general_category_id_input').val();
                     if (category_id) {
 
                         $.ajax({
                             url: meliconnect_translations.admin_ajax_url,
                             type: 'POST',
                             data: {
                                 action: 'meliconnect_update_meli_category',
                                 nonce: meliconnect_translations.meliconnect_update_meli_category_nonce,
                                 category_id: category_id,
                                 woo_product_id: woo_product_id,
                                 product_title: product_title,
                                 seller_meli_id: seller_meli_id,
                                 category_tree: category_tree,
                                 category_name: category_name,
                             },
                             success: function (response) {
                                 if (response.success) {
                                     Toast.fire({
                                         icon: 'success',
                                         title: response.data.message,
                                         timer: 1000,
                                     });
                                     location.reload();
 
                                 } else {
                                     MeliconSwal.fire({
                                         icon: 'error',
                                         title: 'Error',
                                         text: response.data.message
                                     })
                                 }
                             }
                         });
                     }
 
                 } else if (result.isDismissed) {
                     $(this).val(current_category_id);
 
                     loadCategories(current_category_id);
                     $('.meliconnect_hide_if_change_category').show();
                     $('.meliconnect_show_if_change_category').hide();
                 }
             });
         }
 
         if (current_category_id === newCategoryId && current_category_id !== '') {
             $('#meliconnect-update-category-button-container').hide();
             $('.meliconnect_hide_if_change_category').show();
             $('.meliconnect_show_if_change_category').hide();
         }
 
     }); */



    $('body').on('click', '#sync-button', function (e) {
        e.preventDefault();

        // Get the selected action (import or export)
        var actionType = $('#meli_sync_action').val();

        // Get selected data to sync
        var syncOptions = $('#meli_sync_options').val() || [];

        // Example IDs (modify based on your data source)
        var woo_product_id = $(this).data('woo-product-id');
        var meli_listing_id = $(this).data('meli-listing-id');
        var template_id = $(this).data('template-id');
        var seller_id = $(this).data('seller-id');

        // Disable button to prevent multiple clicks
        $(this).prop('disabled', true);

        // Define the correct action for AJAX
        var ajaxAction = actionType === 'import' ? 'meliconnect_import_single_listing' : 'meliconnect_export_single_listing';
        var ajaxNonce = actionType === 'import' ? meliconnect_translations.meliconnect_import_single_listing_nonce : meliconnect_translations.meliconnect_export_single_listing_nonce;

        // Perform the AJAX request
        $.ajax({
            url: meliconnect_translations.admin_ajax_url,
            type: 'POST',
            data: {
                action: ajaxAction,
                nonce: ajaxNonce,
                woo_product_id: woo_product_id,
                meli_listing_id: meli_listing_id,
                template_id: template_id,
                seller_id: seller_id,
                sync_options: syncOptions
            },
            success: function (response) {
                console.log(response);

                // Enable the button again
                $('#sync-button').prop('disabled', false);

                if (response.success) {
                    // Show success message
                    MeliconSwal.fire({
                        icon: 'success',
                        title: 'Success',
                        text: response.data.message,
                        timer: 2000,
                        showConfirmButton: false
                    });

                    // Reload the page if necessary
                    location.reload();
                } else {
                    // Handle error response
                    var received_message = response.data && response.data.message ? response.data.message : 'Unknown Error';

                    MeliconSwal.fire({
                        icon: 'error',
                        title: 'Error',
                        html: `<p>${received_message}</p><p>Please check the logs for details.</p>`,
                        showCancelButton: true,
                        confirmButtonText: 'Reload Page',
                        cancelButtonText: 'Maybe Later',
                        customClass: {
                            confirmButton: 'meliconnect-button meliconnect-is-primary',
                            cancelButton: 'meliconnect-button meliconnect-is-secondary'
                        }
                    }).then((result) => {
                        if (result.isConfirmed) {
                            var currentUrl = window.location.href;
                            var newUrl = new URL(currentUrl);
                            newUrl.searchParams.set('show_sync_error', 'true');
                            //window.location.href = newUrl;
                        }
                    });
                }
            },
            error: function (xhr, status, error) {
                // Enable the button in case of error
                $('#sync-button').prop('disabled', false);

                // Show error message
                MeliconSwal.fire({
                    icon: 'error',
                    title: 'Request Error',
                    html: `<strong>Status:</strong> ${status}<br><strong>Error:</strong> ${error}<br><strong>Response:</strong> ${xhr.responseText || 'No additional details available'}`,
                    footer: 'There was a problem with the AJAX request'
                });
            }
        });
    });


    /* $('body').on('click', '#meliconnect_import_meli', function (e) {
        e.preventDefault();

        var woo_product_id = $(this).data('woo-product-id');
        var meli_listing_id = $(this).data('meli-listing-id');
        var template_id = $(this).data('template-id');
        var seller_id = $(this).data('seller-id');

        $.ajax({
            url: meliconnect_translations.admin_ajax_url,
            type: 'POST',
            data: {
                action: 'meliconnect_import_single_listing',
                nonce: meliconnect_translations.meliconnect_import_single_listing_nonce,
                woo_product_id: woo_product_id,
                meli_listing_id: meli_listing_id,
                template_id: template_id,
                seller_id: seller_id
            },
            success: function (response) {
                if (response.success) {
                    location.reload();
                } else {
                    console.error(response);
                }
            }
        });

    });
    */

    $('body').on('click', '#meliconnect_export_meli', function (e) {
        e.preventDefault();

        var $exportButton = $(this); // Almacena el botón en una variable
        var woo_product_id = $exportButton.data('woo-product-id');
        var meli_listing_id = $exportButton.data('meli-listing-id');
        var template_id = $exportButton.data('template-id');
        var seller_id = $exportButton.data('seller-id');

        // Deshabilita el botón de exportar para evitar múltiples clics
        $exportButton.prop('disabled', true);

        $.ajax({
            url: meliconnect_translations.admin_ajax_url,
            type: 'POST',
            data: {
                action: 'meliconnect_export_single_listing',
                nonce: meliconnect_translations.meliconnect_export_single_listing_nonce,
                woo_product_id: woo_product_id,
                meli_listing_id: meli_listing_id,
                template_id: template_id,
                seller_id: seller_id
            },
            success: function (response) {
                console.log(response);

                // Habilitar el botón de exportar nuevamente
                $exportButton.prop('disabled', false);

                // Si la exportación fue exitosa
                if (response.success) {
                    MeliconSwal.fire({
                        icon: 'success',
                        title: 'Listing Created',
                        html: `
                            <p>${response.data.message}</p>

                            <div class="meliconnect-content meliconnect-mt-3">
                                <p>
                                    If you made additional WooCommerce product changes,
                                    save the product before reloading the page.
                                </p>
                            </div>
                        `,
                        showCancelButton: true,
                        confirmButtonText: 'Reload Page',
                        cancelButtonText: 'Close'
                    }).then((result) => {

                        if (result.isConfirmed) {
                            window.location.reload();
                        }

                    });
                } else {

                    if (response.data && response.data.message) {
                        var received_message = response.data.message;
                    } else {
                        var received_message = 'Unknown Error';
                    }

                    MeliconSwal.fire({
                        icon: 'error',
                        title: 'Export Error',
                        html: `<p>${received_message}</p><p>An error occurred. Please reload the page and check in Export Logs tag to see full details.</p>`,
                        showCancelButton: true,
                        confirmButtonText: 'Reload Page',
                        cancelButtonText: 'Maybe Later'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            // Añadir una variable a la URL y recargar la página
                            var currentUrl = window.location.href;
                            var newUrl = new URL(currentUrl);
                            newUrl.searchParams.set('show_export_error', 'true'); // Añadir variable 'show_export_error'
                            window.location.href = newUrl;
                        }
                    });
                }
            },
            error: function (xhr, status, error) {
                // Habilitar el botón de exportar en caso de error
                $exportButton.prop('disabled', false);

                // Mensaje de error si la solicitud Ajax falla
                MeliconSwal.fire({
                    icon: 'error',
                    title: 'Request Error',
                    html: `<strong>Status:</strong> ${status}<br><strong>Error:</strong> ${error}<br><strong>Response:</strong> ${xhr.responseText || 'No additional details available'}`,
                    footer: 'There was a problem with the AJAX request'
                });
            }
        });
    });

    $('body').on('click', '#meliconnect_clean_export_errors_button', function (e) {
        e.preventDefault();

        const $button = $(this);

        $.ajax({
            url: meliconnect_translations.admin_ajax_url,
            type: 'POST',
            data: {
                action: 'meliconnect_clean_export_errors',
                nonce: meliconnect_translations.meliconnect_clean_export_errors_nonce,
                woo_product_id: woo_product_id
            },
            beforeSend: function () {
                $button.prop('disabled', true);
            },
            success: function (response) {
                if (response.success) {
                    Toast.fire({
                        icon: 'success',
                        title: response.data.message
                    });

                    location.reload();
                } else {
                    Toast.fire({
                        icon: 'error',
                        title: response.data?.message || 'Operation failed.'
                    });

                    console.error(response);
                }
            },
            error: function (xhr, status, error) {
                Toast.fire({
                    icon: 'error',
                    title: 'An unexpected error occurred.'
                });

                console.error(error);
            },
            complete: function () {
                $button.prop('disabled', false);
            }
        });
    });



    $('body').on('click', '#meliconnect_save_template_button', function (e) {
        e.preventDefault();

        // Crear un objeto para almacenar los valores
        var templateData = {};

        // Seleccionar todos los inputs con un name que comience con "template["
        $('input[name^="template["], select[name^="template["], textarea[name^="template["]').each(function () {
            var name = $(this).attr('name'); // Obtener el atributo name
            var value = $(this).val(); // Obtener el valor del input

            // Si es un checkbox, verificar si está marcado
            if ($(this).attr('type') === 'checkbox') {
                // Si no está marcado, saltar la adición a templateData
                if (!$(this).is(':checked')) {
                    return;
                }
            }

            setNestedValue(templateData, name, value);
        });

        meliconnectSetButtonLoading(true);

        //console.log(JSON.stringify(templateData, null, 2));
        $.ajax({
            url: meliconnect_translations.admin_ajax_url,
            type: 'POST',
            data: {
                action: 'meliconnect_save_template_data',
                nonce: meliconnect_translations.meliconnect_save_template_data_nonce,
                templateData: JSON.stringify(templateData),
                woo_product_id: woo_product_id,
                woo_product_title: $('#title').val(),
            },
            success: function (response) {
                //console.log(response);
                if (response.success) {
                    //console.log(response.data);
                    Toast.fire({
                        icon: "success",
                        title: response.data.message
                    });
                    location.reload();
                } else {
                    Toast.fire({
                        icon: "error",
                        title: response.data.message
                    });
                }
            },
            error: function (xhr, status, error) {
                //console.log(error);
                Toast.fire({
                    icon: "error",
                    title: error
                });
            },
            complete: function () {
                meliconnectSetButtonLoading(false);
            }
        });
    });

    function meliconnectSetButtonLoading(isLoading) {
        var $btn = $('#meliconnect_save_template_button');
        if (!$btn.length) return;

        $btn.toggleClass('is-loading', isLoading)
            .prop('disabled', isLoading);

        $btn.find('.meliconnect-spinner').toggleClass('is-hidden', !isLoading);
        $btn.find('.meliconnect-button-text').css('opacity', isLoading ? '0.6' : '1');
    }

    function setNestedValue(obj, path, value) {
        const keys = path.match(/[^\[\]]+/g);

        let current = obj;

        for (let i = 0; i < keys.length - 1; i++) {
            const key = keys[i];

            if (!(key in current)) {
                current[key] = {};
            }

            current = current[key];
        }

        current[keys[keys.length - 1]] = value;
    }

    $('body').on('click', '#meliconnect_create_template_button', function (e) {
        e.preventDefault();

        $('.mercadolibre_tab a').trigger('click');

        $('html, body').animate({
            scrollTop: $("#woocommerce-product-data").offset().top - 80
        }, 1000);

    });

    $('body').on('click', '#meliconnect_unlink_meli_listing', function (e) {
        e.preventDefault();

        MeliconSwal.fire({
            title: '¿Deseas desvincular el anuncio de Mercado Libre?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Desvincular',
            cancelButtonText: 'Cancelar',
            customClass: {
                confirmButton: 'meliconnect-button meliconnect-is-primary',
                cancelButton: 'meliconnect-button meliconnect-is-secondary'
            }
        }).then((result) => {
            if (result.isConfirmed) {
                var woo_product_id = $(this).data('woo-product-id');
                var unlink_type = $('#meliconnect-desviculate-type-select').val();

                $.ajax({
                    url: meliconnect_translations.admin_ajax_url,
                    type: 'POST',
                    data: {
                        action: 'meliconnect_unlink_single_listing',
                        nonce: meliconnect_translations.meliconnect_unlink_single_listing_nonce,
                        woo_product_id: woo_product_id,
                        unlink_type: unlink_type
                    },
                    success: function (response) {
                        if (response.success) {
                            //console.log(response.data);
                            Toast.fire({
                                icon: "success",
                                title: response.data.message
                            });
                            location.reload();
                        } else {
                            Toast.fire({
                                icon: "error",
                                title: response.data.message
                            });
                        }
                    }
                });
            }
        });

    });


    $('#mely_sync_all').on('change', function () {
        if (this.checked) {
            $('.select-data-to-sync-field').hide();
            $('#meli_sync_options').val(null).trigger('change');
        } else {
            $('.select-data-to-sync-field').show();
        }
    });

    if ($('#mely_sync_all').prop('checked')) {
        $('.select-data-to-sync-field').hide();
    }

    setTimeout(function () {
        $('#meliconnect-loader').hide();
        $('#meliconnect-box').fadeIn();
    }, 2000);

    $('#meli_sync_options').select2({
        placeholder: "Select fields to sync",
        allowClear: true,
        closeOnSelect: false,
        templateResult: function (option) {
            if (!option.id) {
                return option.text;
            }

            // Crear un checkbox dentro del dropdown
            let $checkbox = $('<input type="checkbox" class="sync-checkbox" value="' + option.id + '"/>');

            // Verificar si el elemento está seleccionado y marcar el checkbox
            let selectedValues = $('#meli_sync_options').val() || [];
            if (selectedValues.includes(option.id)) {
                $checkbox.prop('checked', true);
            }

            return $('<span>').append($checkbox).append(' ' + option.text);
        },
        templateSelection: function (option) {
            return option.text;
        }
    });

    // Evento para actualizar los checkboxes al seleccionar/deseleccionar
    $('#meli_sync_options').on('select2:select select2:unselect', function () {
        $('.sync-checkbox').each(function () {
            let checkbox = $(this);
            let value = checkbox.val();
            let selectedValues = $('#meli_sync_options').val() || [];
            checkbox.prop('checked', selectedValues.includes(value));
        });

        // Si hay al menos un elemento seleccionado, desmarcar "All Data"
        if ($(this).val().length > 0) {
            $('#meli_sync_all').prop('checked', false);
        }
    });

    $('#meli_sync_all').on('change', function () {
        if (this.checked) {
            $('#meli_sync_options').val(null).trigger('change');
        }
    });


    /*Copy last JSON sent to mercadolibre for debug purposes */
    const $copyBtn = $('#copy-last-json-button');
    const $jsonPre = $('#meliconnect-json-to-copy');

    if ($copyBtn.length && $jsonPre.length) {
        $copyBtn.on('click', function () {
            const text = $jsonPre.text();

            navigator.clipboard.writeText(text).then(function () {
                $copyBtn.text('Copied!');
                setTimeout(() => {
                    $copyBtn.text('Copy last JSON sent');
                }, 2000);
            }).catch(function (err) {
                alert('Error copying JSON: ' + err);
            });
        });
    }

});