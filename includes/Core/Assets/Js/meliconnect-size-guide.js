jQuery(function ($) {

    $(document).ready(function () {

        const isEditMode = $('#meliconnect-size-guide-edit-mode').val() === '1';

        if (!isEditMode) {
            loadSizeGuide();
        }

    });

    function loadSizeGuide() {

        const productId = $('#post_ID').val();


        $('#meliconnect-size-guide-response').html(
            '<div class="meliconnect-notification">Loading size guide requirements...</div>'
        );

        $.post(
            ajaxurl,
            {
                action: 'meliconnect_get_size_guide_requirements',
                product_id: productId
            },
            function (response) {


                if (response.success) {

                    $('#meliconnect-size-guide-intro').slideUp();

                    $('#meliconnect-size-guide-builder').html(
                        response.data.html
                    );

                    $('#meliconnect-size-guide-response').html('');

                } else {

                    $('#meliconnect-size-guide-response').html(
                        '<div class="meliconnect-notification meliconnect-is-danger">' +
                        response.data.message +
                        '</div>'
                    );

                }
            }
        );

    };


    $(document).on('click', '#meliconnect-save-size-chart', function () {

        const $button = $(this);

        const productId = $('#post_ID').val();

        const formData = {};

        $('#meliconnect-size-guide-builder')
            .find('input, select, textarea')
            .each(function () {

                const name = $(this).attr('name');

                if (!name) {
                    return;
                }

                formData[name] = $(this).val();
            });

        $button.prop('disabled', true);

        $('#meliconnect-size-guide-response').html(
            '<p>Saving size guide...</p>'
        );

        const product_id = $('#post_ID').val();

        const data =
            $('#meliconnect-size-guide-builder').find(':input').serialize() +
            '&action=meliconnect_save_size_chart' +
            '&product_id=' + product_id;


        $.ajax({
            url: ajaxurl,
            type: 'POST',

            data: data,

            success: function (response) {

                $button.prop('disabled', false);

                $('#meliconnect-size-guide-response').html('');

                if (response.success) {

                    MeliconSwal.fire({
                        icon: 'success',
                        title: 'Size Guide Created',
                        text: response.data.message ||
                            'The size guide was created successfully.'
                    }).then(() => {

                        window.location.reload();

                    });

                } else {

                    MeliconSwal.fire({
                        icon: 'error',
                        title: 'Validation Error',
                        html: response.data.message ||
                            'Unable to create size guide.'
                    });
                }
            },

            error: function () {

                $button.prop('disabled', false);

                $('#meliconnect-size-guide-response').html('');

                MeliconSwal.fire({
                    icon: 'error',
                    title: 'Server Error',
                    text: 'An unexpected error occurred.'
                });
            }
        });
    });

    $(document).on('change', '.meliconnect-column-toggle', function () {

        const column = $(this).data('column');

        const $cells = $('.column-' + column);


        if ($(this).is(':checked')) {
            $cells.removeClass('meliconnect-hidden-column');
        } else {
            $cells.addClass('meliconnect-hidden-column');
        }
    });

});






