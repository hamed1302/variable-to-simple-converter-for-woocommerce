jQuery(document).ready(function($) {
    'use strict';

    // Check if we are on the bulk converter page
    if ($('#vts_bulk_converter_page').length === 0) {
        return; 
    }

    // DOM Element Selectors
    var feedbackContainer = $('#vts_bulk_conversion_feedback');
    var convertButton = $('#vts_bulk_convert_selected_button, #vts_bulk_convert_selected_button_footer');
    var cancelButton = $('#vts_cancel_batch_button');
    var spinner = $('#vts_bulk_spinner, #vts_bulk_spinner_footer'); // Target specific spinners
    var productCheckboxes = $('.vts-product-checkbox');
    var selectAllCheckbox = $('#vts-select-all-products, #vts-select-all-products-footer');

    // Progress UI Elements
    var progressArea = $('#vts_overall_progress_area');
    var progressTitle = $('#vts_overall_progress_title');
    var progressBar = $('#vts_overall_progress_bar');
    var progressTextOverall = $('#vts_overall_progress_text');
    var progressTextCurrentBatch = $('#vts_current_batch_progress_text');

    // Batch Processing Variables
    var BATCH_SIZE = 2; // تعداد محصول برای پردازش در هر دسته (می‌توانید این عدد را برای تست تنظیم کنید)
    var allSelectedProductIds = [];
    var currentProductIndex = 0; // Index of the first product in the current batch slice
    var totalProductsToProcess = 0;
    var productsProcessedInCurrentRun = 0; // Counts products successfully processed or failed within the current run
    
    var overallStats = {
        variationsConverted: 0,
        variationsSkipped: 0,
        variationsErrored: 0,
        productsSuccessfullyProcessed: 0, // Products where all variations processed without product-level error
        productsFailed: 0 // Products that had a product-level error or their batch AJAX failed critically
    };
    var batchCancelled = false;

    // Select/Deselect all checkboxes
    selectAllCheckbox.on('change', function() {
        var isChecked = $(this).is(':checked');
        productCheckboxes.prop('checked', isChecked);
        selectAllCheckbox.prop('checked', isChecked); // Sync both header/footer checkboxes
    });

    productCheckboxes.on('change', function() {
        if (!$(this).is(':checked')) {
            selectAllCheckbox.prop('checked', false);
        } else {
            if (productCheckboxes.length === productCheckboxes.filter(':checked').length) {
                selectAllCheckbox.prop('checked', true);
            }
        }
    });

    // Handle main convert button click
    convertButton.on('click', function() {
        console.log('VTS DEBUG JS: Convert button CLICKED!'); 

        allSelectedProductIds = [];
        productCheckboxes.filter(':checked').each(function() {
            allSelectedProductIds.push($(this).val());
        });
        console.log('VTS DEBUG JS: Initially collected selected IDs:', JSON.stringify(allSelectedProductIds));


        if (allSelectedProductIds.length === 0) {
            alert(vts_bulk_params.text_no_products_selected);
            console.log('VTS DEBUG JS: No products selected by user.');
            return;
        }

        if (!confirm(vts_bulk_params.text_confirm_bulk_conversion)) {
            console.log('VTS DEBUG JS: User cancelled confirmation dialog.');
            return;
        }

        // Initialize UI and variables for batch processing
        batchCancelled = false;
        currentProductIndex = 0;
        totalProductsToProcess = allSelectedProductIds.length;
        productsProcessedInCurrentRun = 0;
        
        overallStats.variationsConverted = 0;
        overallStats.variationsSkipped = 0;
        overallStats.variationsErrored = 0;
        overallStats.productsSuccessfullyProcessed = 0;
        overallStats.productsFailed = 0;
        
        console.log('VTS DEBUG JS: Initializing batch variables. Total products to process:', totalProductsToProcess);

        feedbackContainer.html('').removeClass('notice-error notice-success notice-warning'); 
        progressArea.show();
        progressBar.val(0).attr('max', totalProductsToProcess);
        progressTitle.text(vts_bulk_params.text_starting_conversion);
        progressTextOverall.text(vts_bulk_params.text_processing_products_overall
            .replace('{processed_count}', productsProcessedInCurrentRun)
            .replace('{total_count}', totalProductsToProcess)
        );
        progressTextCurrentBatch.text('');

        convertButton.prop('disabled', true).text(vts_bulk_params.text_button_processing);
        cancelButton.show().prop('disabled', false).text(vts_bulk_params.text_button_cancel); // Enable cancel button
        selectAllCheckbox.prop('disabled', true);
        productCheckboxes.prop('disabled', true);
        spinner.css('visibility', 'visible');

        processNextBatch(); 
        console.log('VTS DEBUG JS: processNextBatch() has been CALLED for the first time from click handler.');
    });

    cancelButton.on('click', function() {
        if (confirm(vts_bulk_params.text_confirm_bulk_conversion.replace('convert variations for all selected products', 'cancel the current conversion process'))) { // Re-use confirmation text with slight change
            batchCancelled = true;
            cancelButton.prop('disabled', true).text(vts_bulk_params.text_cancelling_conversion);
            progressTitle.text(vts_bulk_params.text_cancelling_conversion);
            console.log('VTS DEBUG JS: User initiated cancellation.');
            // The current AJAX might complete, but no new ones will be made.
            // The AJAX complete/error handler will check `batchCancelled`.
        }
    });

    function processNextBatch() {
        if (batchCancelled) {
            console.log('VTS DEBUG JS: Batch processing cancelled by user flag.');
            feedbackContainer.prepend('<div class="notice notice-warning is-dismissible"><p>' + vts_bulk_params.text_conversion_cancelled + '</p></div>');
            finalizeBatchProcessing(false); 
            return;
        }

        var productIdsForThisBatch = allSelectedProductIds.slice(currentProductIndex, currentProductIndex + BATCH_SIZE);

        // --- DEBUG LOGS FOR BATCH PREPARATION ---
        console.log('VTS DEBUG JS: processNextBatch() called. Current Index:', currentProductIndex, 'Batch Size:', BATCH_SIZE);
        console.log('VTS DEBUG JS: All selected IDs (within processNextBatch):', JSON.stringify(allSelectedProductIds));
        console.log('VTS DEBUG JS: Product IDs for THIS batch:', JSON.stringify(productIdsForThisBatch));
        console.log('VTS DEBUG JS: AJAX Action to be called:', vts_bulk_params.ajax_action_batch);
        console.log('VTS DEBUG JS: Nonce to be sent:', vts_bulk_params.nonce);
        // --- END DEBUG LOGS ---

        if (productIdsForThisBatch.length === 0) {
            if (currentProductIndex < totalProductsToProcess && totalProductsToProcess > 0) {
                console.error('VTS DEBUG JS: productIdsForThisBatch is unexpectedly empty before finishing all products. currentProductIndex:', currentProductIndex, 'totalProductsToProcess:', totalProductsToProcess);
                feedbackContainer.prepend('<div class="notice notice-error is-dismissible"><p>JavaScript Error: Attempted to process an empty batch unexpectedly. Please check console.</p></div>');
                finalizeBatchProcessing(false); 
                return;
            }
            // Normal completion
            console.log('VTS DEBUG JS: No more products in this batch slice, finalizing.');
            finalizeBatchProcessing(true); // True assuming no critical errors stopped us before this point
            return;
        }
        
        var currentBatchNumForDisplay = Math.floor(currentProductIndex / BATCH_SIZE) + 1;
        var totalBatchesNumForDisplay = Math.ceil(totalProductsToProcess / BATCH_SIZE);
        
        progressTitle.text(vts_bulk_params.text_button_processing); 
        progressTextCurrentBatch.text(
            vts_bulk_params.text_processing_batch_of
                .replace('{current_batch_num}', currentBatchNumForDisplay)
                .replace('{total_batches_num}', totalBatchesNumForDisplay)
        );

        $.ajax({
            url: vts_bulk_params.ajax_url,
            type: 'POST',
            data: {
                action: vts_bulk_params.ajax_action_batch, 
                nonce: vts_bulk_params.nonce,
                product_ids_batch: productIdsForThisBatch 
            },
            success: function(response) {
                console.log('VTS DEBUG JS: AJAX success response received:', response);
                if (batchCancelled) {
                    console.log('VTS DEBUG JS: Processing was cancelled during AJAX success callback.');
                    // Message already shown by cancel handler or next check in processNextBatch
                    finalizeBatchProcessing(false); 
                    return;
                }

                if (response.success && response.data) {
                    var batchData = response.data;
                    var batchHtml = '<div class="vts-batch-report"><h4>' + (batchData.batch_summary_message || 'Batch ' + currentBatchNumForDisplay + ' Report:') + '</h4><ul>';

                    if (batchData.product_reports && batchData.product_reports.length > 0) {
                        $.each(batchData.product_reports, function(index, productReport) {
                            productsProcessedInCurrentRun++;
                            
                            batchHtml += '<li><strong>' + productReport.product_name + ' (ID: ' + productReport.product_id + '):</strong> ';
                            if (productReport.error) { 
                                batchHtml += '<span class="vts-error" style="color:red;">' + productReport.error + '</span>';
                                overallStats.productsFailed++;
                            } else {
                                overallStats.productsSuccessfullyProcessed++;
                                batchHtml += productReport.summary_message;
                                overallStats.variationsConverted += productReport.success_count || 0;
                                overallStats.variationsSkipped += productReport.skipped_count || 0;
                                overallStats.variationsErrored += productReport.error_count || 0;

                                if (productReport.messages && productReport.messages.length > 0) {
                                    batchHtml += '<ul>';
                                    $.each(productReport.messages, function(i, msg) {
                                        var itemClass = 'vts-' + msg.type; 
                                        batchHtml += '<li class="' + itemClass + '">' + msg.text;
                                        if (msg.edit_link) {
                                             batchHtml += ' <a href="' + msg.edit_link + '" target="_blank">(' + vts_bulk_params.text_edit_product + ')</a>';
                                        }
                                        batchHtml += '</li>';
                                    });
                                    batchHtml += '</ul>';
                                }
                            }
                            batchHtml += '</li>';
                        });
                    }
                    batchHtml += '</ul></div><hr style="margin: 10px 0;">';
                    feedbackContainer.prepend(batchHtml); 
                    
                    progressBar.val(productsProcessedInCurrentRun);
                    progressTextOverall.text(vts_bulk_params.text_processing_products_overall
                        .replace('{processed_count}', productsProcessedInCurrentRun)
                        .replace('{total_count}', totalProductsToProcess)
                    );

                } else {
                    overallStats.productsFailed += productIdsForThisBatch.length; 
                    productsProcessedInCurrentRun += productIdsForThisBatch.length; // Count them as "processed" for progress bar
                    progressBar.val(productsProcessedInCurrentRun);

                    var errorMsg = response.data && response.data.message ? response.data.message : vts_bulk_params.text_error_occurred;
                    feedbackContainer.prepend('<div class="notice notice-error is-dismissible"><p>' + errorMsg + ' (Batch ' + currentBatchNumForDisplay + ')</p></div>');
                    console.error('VTS DEBUG JS: AJAX success but error in response data for batch:', batchData);
                }
            },
            error: function(xhr, status, error) {
                console.log('VTS DEBUG JS: AJAX error callback triggered. Status:', status, 'Error:', error, 'XHR:', xhr);
                if (batchCancelled) {
                    // Message already handled or will be by next processNextBatch call
                    finalizeBatchProcessing(false); 
                    return;
                }
                overallStats.productsFailed += productIdsForThisBatch.length; 
                productsProcessedInCurrentRun += productIdsForThisBatch.length;
                progressBar.val(productsProcessedInCurrentRun);
                
                var errorMsgText = xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message ? xhr.responseJSON.data.message : vts_bulk_params.text_batch_failed_contact_support;
                feedbackContainer.prepend('<div class="notice notice-error is-dismissible"><p>AJAX Error for Batch ' + currentBatchNumForDisplay + ': ' + errorMsgText + ' (' + status + ')</p></div>');
                
                finalizeBatchProcessing(false); // Stop on first critical AJAX error
            },
            complete: function() {
                console.log('VTS DEBUG JS: AJAX complete for batch. Cancelled:', batchCancelled);
                if (!batchCancelled) { // Only proceed if not cancelled
                    currentProductIndex += productIdsForThisBatch.length; // Advance index based on how many were attempted in this batch
                    if (currentProductIndex < totalProductsToProcess) {
                        console.log('VTS DEBUG JS: Scheduling next batch.');
                        processNextBatch(); 
                    } else {
                        console.log('VTS DEBUG JS: All products attempted, finalizing from complete callback.');
                        finalizeBatchProcessing(overallStats.productsFailed === 0);
                    }
                } else {
                     finalizeBatchProcessing(false); // If cancelled, finalize with non-success state
                }
            }
        });
    }

    function finalizeBatchProcessing(wasFullySuccessful) {
        console.log('VTS DEBUG JS: Finalizing batch processing. Fully successful:', wasFullySuccessful);
        spinner.css('visibility', 'hidden');
        convertButton.prop('disabled', false).text(vts_bulk_params.text_convert_selected_button);
        cancelButton.hide().prop('disabled', false).text(vts_bulk_params.text_button_cancel);
        selectAllCheckbox.prop('disabled', false);
        productCheckboxes.prop('disabled', false).prop('checked', false); 
        selectAllCheckbox.prop('checked', false);

        var finalSummaryTitleText = '';
        var finalSummaryNoticeClass = '';

        if (batchCancelled && productsProcessedInCurrentRun < totalProductsToProcess) {
            finalSummaryTitleText = vts_bulk_params.text_conversion_cancelled;
            finalSummaryNoticeClass = 'notice-warning';
        } else if (wasFullySuccessful && overallStats.productsFailed === 0) {
             finalSummaryTitleText = vts_bulk_params.text_all_batches_complete;
             finalSummaryNoticeClass = 'notice-success';
        } else {
            finalSummaryTitleText = vts_bulk_params.text_error_occurred; // Or a more specific summary like "Completed with errors"
            finalSummaryNoticeClass = 'notice-warning'; // Use warning if some failed but process completed iterations
            if (productsProcessedInCurrentRun < totalProductsToProcess) { // Critical failure, didn't even attempt all
                finalSummaryNoticeClass = 'notice-error';
            }
        }
        progressTitle.text(finalSummaryTitleText);
        progressTextCurrentBatch.text('');
        progressBar.val(productsProcessedInCurrentRun); // Show final processed count

        var finalSummaryHTML = '<h3>' + vts_bulk_params.text_conversion_summary + '</h3>';
        finalSummaryHTML += '<p>' + vts_bulk_params.text_processing_products_overall
            .replace('{processed_count}', productsProcessedInCurrentRun) // total actually attempted/iterated over
            .replace('{total_count}', totalProductsToProcess) + '</p>';
        finalSummaryHTML += '<ul>';
        finalSummaryHTML += '<li>' + vts_bulk_params.text_variations_converted + ': ' + overallStats.variationsConverted + '</li>'; // Add these to vts_bulk_params
        finalSummaryHTML += '<li>' + vts_bulk_params.text_variations_skipped + ': ' + overallStats.variationsSkipped + '</li>';
        finalSummaryHTML += '<li>' + vts_bulk_params.text_variations_errored + ': ' + overallStats.variationsErrored + '</li>';
        finalSummaryHTML += '<li>' + vts_bulk_params.text_products_successfully_processed + ': ' + overallStats.productsSuccessfullyProcessed + '</li>';
        finalSummaryHTML += '<li>' + vts_bulk_params.text_products_failed + ': ' + overallStats.productsFailed + '</li>';
        finalSummaryHTML += '</ul>';
        
        // Prepend the final summary as a notice too for high visibility
        feedbackContainer.prepend('<div class="notice ' + finalSummaryNoticeClass + ' is-dismissible"><p><strong>' + finalSummaryTitleText + '</strong></p>' + finalSummaryHTML + '</div>');


        // Reset global vars for next potential run
        allSelectedProductIds = [];
        currentProductIndex = 0;
        totalProductsToProcess = 0;
        productsProcessedInCurrentRun = 0;
        batchCancelled = false;
    }

    // Dismissible notices handler (if not already handled by WordPress default)
    feedbackContainer.on('click', '.notice-dismiss', function() {
        $(this).closest('.is-dismissible').remove();
    });
});