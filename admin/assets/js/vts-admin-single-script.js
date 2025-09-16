jQuery(document).ready(function($) {
    'use strict';

    // Check if the container for single product conversion tool exists
    if ($('#vts_single_converter_tool').length === 0) {
        return; // Exit if not on a page with this tool
    }

    var feedbackContainer = $('#vts_single_conversion_feedback');
    var convertButton = $('#vts_convert_variations_button');
    var spinner = convertButton.siblings('.spinner');

    convertButton.on('click', function() {
        if ( ! confirm( vts_single_params.text_confirm_conversion ) ) { // Use vts_single_params
            return;
        }

        var productId = $(this).data('product_id');

        feedbackContainer.html('').removeClass('error success warning notice-success notice-warning notice-error');
        spinner.css('visibility', 'visible');
        convertButton.prop('disabled', true).text(vts_single_params.text_converting); // Use vts_single_params

        $.ajax({
            url: vts_single_params.ajax_url, // Use vts_single_params
            type: 'POST',
            data: {
                action: 'vts_convert_variations', // This AJAX action handles single product conversion
                nonce: vts_single_params.nonce, // Use vts_single_params
                product_id: productId
            },
            success: function(response) {
                spinner.css('visibility', 'hidden');
                convertButton.prop('disabled', false).text(vts_single_params.text_convert_button); // Use vts_single_params

                if (response.success) {
                    var data = response.data;
                    var html = '<h4>' + vts_single_params.text_conversion_complete + '</h4>'; // Use vts_single_params
                    html += '<p>' + data.summary_message + '</p>';
                    html += '<ul>';
                    
                    if (data.messages && data.messages.length > 0) {
                        $.each(data.messages, function(index, msg) {
                            var itemClass = '';
                            if (msg.type === 'success') itemClass = 'vts-success';
                            if (msg.type === 'error') itemClass = 'vts-error';
                            if (msg.type === 'warning') itemClass = 'vts-warning';
                            if (msg.type === 'info') itemClass = 'vts-info';

                            html += '<li class="' + itemClass + '">' + msg.text;
                            if (msg.edit_link) {
                                html += ' <a href="' + msg.edit_link + '" target="_blank">' + vts_single_params.text_edit_product + '</a>'; // Use vts_single_params
                            }
                            html += '</li>';
                        });
                    }
                    html += '</ul>';
                    feedbackContainer.addClass('notice notice-success is-dismissible').html(html);

                    if (data.original_product_deleted) {
                        convertButton.prop('disabled', true).text(vts_single_params.text_original_deleted); // Use vts_single_params
                    }

                } else {
                    var errorMsg = response.data && response.data.message ? response.data.message : vts_single_params.text_error_occurred; // Use vts_single_params
                    feedbackContainer.addClass('notice notice-error is-dismissible').html('<p>' + errorMsg + '</p>');
                }
            },
            error: function(xhr, status, error) {
                spinner.css('visibility', 'hidden');
                convertButton.prop('disabled', false).text(vts_single_params.text_convert_button); // Use vts_single_params
                var errorMsg = xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message ? xhr.responseJSON.data.message : vts_single_params.text_error_occurred; // Use vts_single_params
                feedbackContainer.addClass('notice notice-error is-dismissible').html('<p>AJAX Error: ' + errorMsg + ' (' + status + ')</p>');
                console.error("AJAX Error (Single Product Conversion):", xhr, status, error);
            }
        });
    });

    feedbackContainer.on('click', '.notice-dismiss', function() {
        $(this).closest('.is-dismissible').remove();
    });
});