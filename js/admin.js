/**
 * Admin JavaScript
 * 
 * This file contains all admin panel JavaScript functionality.
 * 
 * @package Phlex_Theme
 * @since 1.0.0
 */

/**
 * Reseller Verification Admin Scripts
 * Originally from: reseller-verification-admin.js
 */
jQuery(document).ready(function($) {
    // Rejection modal
    var rejectionModal = $('#rejection-modal');
    var currentRejectUrl = '';

    $('.reject-verification').on('click', function(e) {
        e.preventDefault();
        currentRejectUrl = $(this).data('reject-url');
        rejectionModal.show();
    });

    $('.cancel-reject').on('click', function() {
        rejectionModal.hide();
        $('#rejection-reason').val('');
    });

    $('.confirm-reject').on('click', function() {
        var reason = encodeURIComponent($('#rejection-reason').val());
        var url = currentRejectUrl + (reason ? '&reason=' + reason : '');
        window.location.href = url;
    });

    // ID Photo modal - supports both images and PDFs
    var idPhotoModal = $('#id-photo-modal');
    $(document).on('click', '.view-id-photo', function(e) {
        e.preventDefault();
        var photoUrl = $(this).attr('href');
        if (!photoUrl || photoUrl === '#') {
            photoUrl = $(this).data('photo-url');
        }
        
        var mimeType = $(this).data('mime-type') || '';
        var isPdf = mimeType === 'application/pdf' || photoUrl.toLowerCase().endsWith('.pdf');
        
        // Hide both preview elements first and clear sources
        $('#id-photo-preview').hide().attr('src', '');
        $('#id-pdf-preview').hide().attr('src', '');
        
        if (photoUrl) {
            if (isPdf) {
                // Show PDF viewer with toolbar options
                $('#id-pdf-preview').attr('src', photoUrl + '#toolbar=1&navpanes=1&scrollbar=1').show();
            } else {
                // Show image
                $('#id-photo-preview').attr('src', photoUrl).show();
            }
            idPhotoModal.show();
        }
    });

    // Reseller Details modal
    var resellerModal = $('#reseller-details-modal');
    $(document).on('click', '.view-reseller-details', function(e) {
        e.preventDefault();
        var userId = $(this).data('user-id');
        
        if (!userId) {
            return;
        }
        
        // Show modal with loading
        $('#reseller-details-content').html('<p class="loading">Loading...</p>');
        resellerModal.show();
        
        // Fetch reseller details via AJAX
        $.ajax({
            url: typeof ajaxurl !== 'undefined' ? ajaxurl : (typeof resellerVerificationAdmin !== 'undefined' ? resellerVerificationAdmin.ajaxurl : ''),
            type: 'POST',
            data: {
                action: 'get_reseller_details',
                user_id: userId,
                nonce: typeof resellerVerificationAdmin !== 'undefined' ? resellerVerificationAdmin.nonce : ''
            },
            success: function(response) {
                if (response && response.success) {
                    if (response.data) {
                        $('#reseller-details-content').html(response.data);
                    } else {
                        $('#reseller-details-content').html('<p style="color: red;">No data received from server.</p>');
                    }
                } else {
                    var errorMsg = 'Error loading reseller details.';
                    if (response && response.data && response.data.message) {
                        errorMsg = response.data.message;
                    } else if (response && response.data) {
                        errorMsg = response.data;
                    }
                    $('#reseller-details-content').html('<p style="color: red;">' + errorMsg + '</p>');
                }
            },
            error: function(xhr, status, error) {
                $('#reseller-details-content').html('<p style="color: red;">Error loading reseller details. Status: ' + status + '</p>');
            }
        });
    });

    // Close modals
    $('.close-modal').on('click', function() {
        // Clear PDF iframe when closing
        $('#id-pdf-preview').attr('src', '').hide();
        $('#id-photo-preview').hide();
        idPhotoModal.hide();
        resellerModal.hide();
        rejectionModal.hide();
    });

    $(window).on('click', function(e) {
        if ($(e.target).is('#rejection-modal, #id-photo-modal, #reseller-details-modal')) {
            // Clear PDF iframe when closing
            $('#id-pdf-preview').attr('src', '').hide();
            $('#id-photo-preview').hide();
            rejectionModal.hide();
            idPhotoModal.hide();
            resellerModal.hide();
        }
    });

    // Search form submission
    $('#reseller-verification-search-form').on('submit', function(e) {
        // Allow form to submit normally
        return true;
    });

    // Clear search
    $('.clear-search').on('click', function(e) {
        e.preventDefault();
        $('#reseller-verification-search-form')[0].reset();
        var baseUrl = window.location.href.split('?')[0];
        window.location.href = baseUrl;
    });
});


