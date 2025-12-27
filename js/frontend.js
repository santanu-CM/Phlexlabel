/**
 * Frontend JavaScript - Consolidated
 * 
 * This file contains all frontend JavaScript functionality including:
 * - Registration form validation
 * - WooCommerce account navigation
 * - Store filtering
 * - Dashboard functionality
 * - Audio/Video lightbox
 * - Verification forms
 * - Vendor profile fields
 * - Custom scripts
 * 
 * @package Phlex_Theme
 * @since 1.0.0
 */

(function($) {
    'use strict';

    $(document).ready(function() {
        // Initialize all frontend functionality
        initRegistrationForm();
        initWooCommerceNavigation();
        initStoreFilters();
        initDashboardScripts();
        initAudioVideoLightbox();
        initVerificationForm();
        initVerificationIDUpload(); // Initialize ID upload here like other functions
        initVendorFields();
        initTextReplacements();
        initDropdownMenu();
        initAccountPageScripts();
        initVendorVerificationRestrictions();
        initErrorMessageReplacement();
        initSellAgainButton();
        initMessages();
        initResellItems();
        initPaymentMethodManage();
        initResoldProductQuantityLimit();
        initIncomingOrderDetails();
        initIncomingOrdersTracking();
    });

    // ============================================================================
    // REGISTRATION FORM FUNCTIONALITY
    // Originally from: page-register.php inline JS (now frontend.js)
    // ============================================================================

    /**
     * Initialize registration form validation and social login fallback
     */
    function initRegistrationForm() {
        // Handle Nextend Social Login fallback when plugin is not properly configured
        var $socialButton = $('.nsl-button-google[href="#"], .nsl-button-google[data-social-fallback="true"]');
        
        if ($socialButton.length > 0) {
            $socialButton.off('click').on('click', function(e) {
                e.preventDefault();
                alert('Please configure Nextend Social Login plugin');
                return false;
            });
        }

        // Handle registration form client-side validation
        var $form = $('.register-container form');
        
        if ($form.length === 0) {
            return;
        }

        $form.on('submit', function(e) {
            var $form = $(this);
            var isValid = true;

            // Remove previous error highlights
            $form.find('input').removeClass('error-input');
            $form.find('.field-error').remove();

            // Validate username
            var $username = $form.find('input[name="username"]');
            if (!$username.val() || $username.val().trim() === '') {
                isValid = false;
                $username.addClass('error-input');
                showFieldError($username, 'Username is required.');
            } else if ($username.val().length < 3) {
                isValid = false;
                $username.addClass('error-input');
                showFieldError($username, 'Username must be at least 3 characters long.');
            }

            // Validate email
            var $email = $form.find('input[name="email"]');
            var emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!$email.val() || $email.val().trim() === '') {
                isValid = false;
                $email.addClass('error-input');
                showFieldError($email, 'Email is required.');
            } else if (!emailPattern.test($email.val())) {
                isValid = false;
                $email.addClass('error-input');
                showFieldError($email, 'Please enter a valid email address.');
            }

            // Validate password
            var $password = $form.find('input[name="password"]');
            if (!$password.val() || $password.val().trim() === '') {
                isValid = false;
                $password.addClass('error-input');
                showFieldError($password, 'Password is required.');
            } else if ($password.val().length < 6) {
                isValid = false;
                $password.addClass('error-input');
                showFieldError($password, 'Password must be at least 6 characters long.');
            }

            // Validate terms checkbox
            var $terms = $form.find('input[name="terms"]');
            if (!$terms.is(':checked')) {
                isValid = false;
                $terms.closest('.terms-container').addClass('error-container');
                if ($form.find('.terms-error').length === 0) {
                    $terms.closest('.terms-container').after('<div class="terms-error error">You must agree to our Terms of Service and Privacy Policy.</div>');
                }
            } else {
                $terms.closest('.terms-container').removeClass('error-container');
                $form.find('.terms-error').remove();
            }

            if (!isValid) {
                e.preventDefault();
                // Scroll to first error
                var $firstError = $form.find('.error-input').first();
                if ($firstError.length > 0) {
                    $('html, body').animate({
                        scrollTop: $firstError.offset().top - 100
                    }, 500);
                }
                return false;
            }
        });

        // Clear errors on input
        $form.find('input').on('input', function() {
            $(this).removeClass('error-input');
            $(this).siblings('.field-error').remove();
            $(this).closest('.terms-container').removeClass('error-container');
            $form.find('.terms-error').remove();
        });
    }

    /**
     * Show field error message
     */
    function showFieldError($field, message) {
        if ($field.siblings('.field-error').length === 0) {
            $field.after('<div class="field-error error">' + message + '</div>');
        }
    }

    // ============================================================================
    // WOOCOMMERCE ACCOUNT NAVIGATION
    // Originally from: class-woocommerce-handler.php inline JS
    // ============================================================================

    /**
     * Initialize WooCommerce My Account hierarchical navigation toggle
     */
    function initWooCommerceNavigation() {
        $('.woocommerce-MyAccount-navigation .parent-menu-toggle').on('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            
            var $parent = $(this).closest('.has-children');
            var $toggleIcon = $(this).find('.toggle-icon');
            
            $parent.toggleClass('is-open');
            
            // Update toggle icon
            if ($parent.hasClass('is-open')) {
                $toggleIcon.text('−');
            } else {
                $toggleIcon.text('+');
            }
            
            return false;
        });

        // Auto-open parent menu if child is active
        $('.woocommerce-MyAccount-navigation .sub-menu li.is-active').each(function() {
            $(this).closest('.has-children').addClass('is-open');
            $(this).closest('.has-children').find('.toggle-icon').text('−');
        });
    }

    // ============================================================================
    // STORE FILTERING (DOKAN STORES)
    // Originally from: custom-dokan-stores.js
    // ============================================================================

    /**
     * Initialize Dokan store filtering functionality
     */
    function initStoreFilters() {
        // Handle filter button click
        $('.filter-button').on('click', function() {
            var filter = $(this).data('filter');
            var sort = $(this).data('sort');

            // Remove active class from all buttons
            $('.filter-button').removeClass('active');

            // Add active class to the clicked button
            $(this).addClass('active');

            // Get all vendor store elements
            var $stores = $('#dokan-stores-container .dokan-single-seller, .dokan-single-seller');

            if (filter == 'alphabetical') {
                // Sort stores alphabetically
                var $sortedStores = $stores.sort(function(a, b) {
                    var nameA = $(a).find('.store-name').text().toUpperCase();
                    var nameB = $(b).find('.store-name').text().toUpperCase();
                    return (nameA < nameB) ? -1 : (nameA > nameB) ? 1 : 0;
                });
                $('#dokan-stores-container, .dokan-store-list').html($sortedStores);
                $stores.show();
                return;
            } else if (filter == 'reverse') {
                $stores.sort(function(a, b) {
                    var nameA = $(a).find('.store-name').text().toUpperCase();
                    var nameB = $(b).find('.store-name').text().toUpperCase();
                    return (nameA > nameB) ? -1 : (nameA < nameB) ? 1 : 0;
                });
                $('#dokan-stores-container, .dokan-store-list').html($stores);
                $stores.show();
                return;
            }

            // Show or hide stores based on filter
            $stores.each(function() {
                var $store = $(this);
                if (filter === 'all') {
                    $store.show();
                } else if (filter === 'verified' && ($store.hasClass('verified') || $store.find('.tips').length > 0)) {
                    $store.show();
                } else if (filter === 'unverified' && !$store.hasClass('verified') && $store.find('.tips').length === 0) {
                    $store.show();
                } else {
                    $store.hide();
                }
            });
        });

        // Trigger click on the "All" button to show all stores by default
        $('.filter-button[data-filter="all"]').click();
    }

    // ============================================================================
    // DASHBOARD SCRIPTS
    // Originally from: class-scripts-handler.php - get_dashboard_script()
    // ============================================================================

    /**
     * Initialize dashboard active link tracking
     */
    function initDashboardScripts() {
        var activeLink = localStorage.getItem("activeLink");
        if (activeLink) {
            $(".seller-dashboard-list .elementor-icon-list-items a").each(function() {
                if ($(this).attr("href") === activeLink) {
                    $(this).addClass("active");
                }
            });
        }

        $(".seller-dashboard-list .elementor-icon-list-items a").on("click", function() {
            localStorage.setItem("activeLink", $(this).attr("href"));
        });
    }

    // ============================================================================
    // AUDIO/VIDEO LIGHTBOX
    // Originally from: class-scripts-handler.php - get_av_script()
    // ============================================================================

    /**
     * Initialize audio/video lightbox functionality
     */
    function initAudioVideoLightbox() {
        // Open lightbox
        $(document).on("click", ".av-icon", function() {
            var mediaId = $(this).data("media-id");
            var mediaType = $(this).data("media-type");
            var mediaUrl = $(this).data("media-url");
            
            var lightboxContent = "";
            if (mediaType === "video") {
                lightboxContent = "<video controls><source src=\"" + mediaUrl + "\"></video>" +
                                "<div class=\"av-close-btn\"><i class=\"fas fa-times\"></i></div>";
            } else {
                lightboxContent = "<audio controls><source src=\"" + mediaUrl + "\"></audio>" +
                                "<div class=\"av-close-btn\"><i class=\"fas fa-times\"></i></div>";
            }
            
            $("#" + mediaId + "-lightbox .av-lightbox-content").html(lightboxContent);
            $("#" + mediaId + "-lightbox").addClass("active");
            
            if (mediaType === "video") {
                var videoElement = $("#" + mediaId + "-lightbox video")[0];
                if (videoElement) {
                    videoElement.load();
                    videoElement.play();
                }
            }
        });
        
        // Close lightbox on close button click
        $(document).on("click", ".av-close-btn", function() {
            $(this).closest(".av-lightbox").removeClass("active");
            var mediaElement = $(this).siblings("video, audio")[0];
            if (mediaElement) {
                mediaElement.pause();
                mediaElement.currentTime = 0;
            }
        });
        
        // Close lightbox on background click
        $(document).on("click", ".av-lightbox", function(e) {
            if (e.target === this) {
                $(this).removeClass("active");
                var mediaElement = $(this).find("video, audio")[0];
                if (mediaElement) {
                    mediaElement.pause();
                    mediaElement.currentTime = 0;
                }
            }
        });
    }

    // ============================================================================
    // VERIFICATION FORM
    // Originally from: check-verification-form.js
    // ============================================================================

    /**
     * Initialize verification form validation
     */
    function initVerificationForm() {
        const fileField = document.querySelector("#wpforms-6204-field_1"); // Required file field
        const fbField = document.querySelector("#wpforms-6204-field_2"); // Facebook field (optional)
        const igField = document.querySelector("#wpforms-6204-field_3"); // Instagram field (optional)
        const submitButton = document.querySelector("#wpforms-submit-6204"); // Submit button

        // Exit early if form elements don't exist on this page
        if (!fileField || !fbField || !igField || !submitButton) {
            return;
        }

        function validateForm() {
            const hasFile = fileField.files.length > 0;
            const hasSocial = fbField.value.trim() !== "" || igField.value.trim() !== "";
            
            if (hasFile && hasSocial) {
                submitButton.removeAttribute("disabled");
            } else {
                submitButton.setAttribute("disabled", "disabled");
            }
        }

        // Add event listeners
        fileField.addEventListener("change", validateForm);
        fbField.addEventListener("input", validateForm);
        igField.addEventListener("input", validateForm);

        // Initial validation
        validateForm();
    }

    /**
     * Initialize ID photo upload for verification with drag and drop
     */
    function initVerificationIDUpload() {
        var $fileInput = $('#verification_id_photo_file');
        var $uploadArea = $('.id-photo-upload-area');
        var $dragDropArea = $('.drag-drop-area');
        var $fileSelected = $('.file-selected');
        var $preview = $('.id-photo-preview');
        var $errorMsg = $('.upload-error');
        var maxFileSize = 5 * 1024 * 1024; // 5MB in bytes
        var allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp', 'application/pdf'];

        if ($fileInput.length === 0) {
            return; // Not on verification page
        }

        // Validate file
        function validateFile(file) {
            $errorMsg.hide();
            
            // Check file type
            var fileExtension = file.name.split('.').pop().toLowerCase();
            var validExtensions = ['jpg', 'jpeg', 'png', 'webp', 'pdf'];
            
            if (!allowedTypes.includes(file.type) && !validExtensions.includes(fileExtension)) {
                $errorMsg.text('Invalid file type. Please upload JPG, PNG, WEBP, or PDF files only.').show();
                return false;
            }

            // Check file size
            if (file.size > maxFileSize) {
                $errorMsg.text('File size exceeds 5MB limit. Please upload a smaller file.').show();
                return false;
            }

            return true;
        }

        // Handle file selection
        function handleFile(file) {
            if (!validateFile(file)) {
                $fileInput.val('');
                return;
            }

            // Show file info
            $fileSelected.find('.file-name').text(file.name);
            $fileSelected.removeClass('hidden');
            $dragDropArea.addClass('hidden');

            // If it's an image, show preview
            if (file.type.startsWith('image/')) {
                var reader = new FileReader();
                reader.onload = function(e) {
                    var previewHtml = '<img src="' + e.target.result + '" alt="ID Photo" class="id-photo-preview-img" />' +
                        '<button type="button" class="remove-id-photo button">Remove</button>';
                    
                    if ($preview.length === 0) {
                        $preview = $('<div class="id-photo-preview"></div>');
                        $('#verification-id-wrapper').prepend($preview);
                    }
                    $preview.removeClass('hidden').html(previewHtml);
                };
                reader.readAsDataURL(file);
            } else {
                // For PDF, just show file name
                if ($preview.length > 0) {
                    $preview.addClass('hidden').html('');
                }
            }
        }

        // Click to select file
        $('.select-file-button, .drag-drop-area').on('click', function(e) {
            e.preventDefault();
            $fileInput.click();
        });

        // File input change
        $fileInput.on('change', function(e) {
            var file = e.target.files[0];
            if (file) {
                handleFile(file);
            }
        });

        // Drag and drop handlers
        $dragDropArea.on('dragover', function(e) {
            e.preventDefault();
            e.stopPropagation();
            $(this).addClass('dragover');
        });

        $dragDropArea.on('dragleave', function(e) {
            e.preventDefault();
            e.stopPropagation();
            $(this).removeClass('dragover');
        });

        $dragDropArea.on('drop', function(e) {
            e.preventDefault();
            e.stopPropagation();
            $(this).removeClass('dragover');

            var files = e.originalEvent.dataTransfer.files;
            if (files.length > 0) {
                handleFile(files[0]);
                // Set file input (for form submission)
                var dataTransfer = new DataTransfer();
                dataTransfer.items.add(files[0]);
                $fileInput[0].files = dataTransfer.files;
            }
        });

        // Remove file button
        $(document).on('click', '.remove-file', function(e) {
            e.preventDefault();
            $fileInput.val('');
            $fileSelected.addClass('hidden');
            $dragDropArea.removeClass('hidden');
            $preview.addClass('hidden').html('');
            $errorMsg.hide();
            $('#verification_id_photo_id').val('0');
        });

        // Remove ID photo (for existing uploads)
        $(document).on('click', '.remove-id-photo', function(e) {
            e.preventDefault();
            $('#verification_id_photo_id').val('0');
            $fileInput.val('');
            $preview.addClass('hidden').html('');
            $fileSelected.addClass('hidden');
            $dragDropArea.removeClass('hidden');
            $uploadArea.removeClass('hidden'); // Show upload area again
            $errorMsg.hide();
        });

        // Prevent form submission if no file selected
        $('.woocommerce-VerifyYourselfForm').on('submit', function(e) {
            var hasExistingPhoto = $('#verification_id_photo_id').val() && $('#verification_id_photo_id').val() !== '0';
            var hasNewFile = $fileInput[0].files.length > 0;

            if (!hasExistingPhoto && !hasNewFile) {
                e.preventDefault();
                $errorMsg.text('Please upload an ID photo or passport.').show();
                $('html, body').animate({
                    scrollTop: $errorMsg.offset().top - 100
                }, 500);
                return false;
            }
        });
    }

    // ============================================================================
    // VENDOR PROFILE FIELDS
    // Originally from: custom-script.js
    // ============================================================================

    /**
     * Initialize vendor profile fields (banner and gravatar upload) with drag and drop
     */
    function initVendorFields() {
        var $bannerInput = $('#vendor_banner_file');
        var $bannerUploadArea = $('.banner-upload-area');
        var $bannerDragDrop = $('.banner-drag-drop');
        var $bannerFileSelected = $('.banner-file-selected');
        var $bannerPreview = $('.banner-preview');
        var $bannerError = $('.banner-upload-error');

        var $gravatarInput = $('#vendor_gravatar_file');
        var $gravatarUploadArea = $('.gravatar-upload-area');
        var $gravatarDragDrop = $('.gravatar-drag-drop');
        var $gravatarFileSelected = $('.gravatar-file-selected');
        var $gravatarPreview = $('.gravatar-preview');
        var $gravatarError = $('.gravatar-upload-error');

        var maxFileSize = 5 * 1024 * 1024; // 5MB
        var allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
        var bannerMinWidth = 1300;
        var bannerMinHeight = 150;
        var bannerTargetWidth = 1300;
        var bannerTargetHeight = 150;
        var gravatarMinWidth = 200;
        var gravatarMinHeight = 200;
        var gravatarTargetWidth = 200;
        var gravatarTargetHeight = 200;
        var bannerCropper = null;
        var gravatarCropper = null;

        // Basic file validation
        function validateFileBasic(file) {
            // Check file type
            var fileExtension = file.name.split('.').pop().toLowerCase();
            var validExtensions = ['jpg', 'jpeg', 'png', 'webp'];
            if (!allowedTypes.includes(file.type) && !validExtensions.includes(fileExtension)) {
                return { valid: false, error: 'Invalid file type. Please upload JPG, PNG, or WEBP files only.' };
            }

            // Check file size
            if (file.size > maxFileSize) {
                return { valid: false, error: 'File size exceeds 5MB limit. Please upload a smaller file.' };
            }

            return { valid: true };
        }

        // Check image dimensions
        function checkImageDimensions(file, minWidth, minHeight) {
            return new Promise(function(resolve) {
                var reader = new FileReader();
                reader.onload = function(e) {
                    var img = new Image();
                    img.onload = function() {
                        resolve({
                            width: img.width,
                            height: img.height,
                            needsCrop: img.width > minWidth || img.height > minHeight,
                            isValid: img.width >= minWidth && img.height >= minHeight,
                            dataUrl: e.target.result
                        });
                    };
                    img.onerror = function() {
                        resolve({ isValid: false, error: 'Invalid image file.' });
                    };
                    img.src = e.target.result;
                };
                reader.onerror = function() {
                    resolve({ isValid: false, error: 'Error reading file.' });
                };
                reader.readAsDataURL(file);
            });
        }

        // Show crop modal
        function showCropModal(imageDataUrl, targetWidth, targetHeight, onCropComplete, type) {
            var modalHtml = '<div id="image-crop-modal" style="display: block; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.8); z-index: 10000; overflow: auto;">' +
                '<div style="max-width: 90%; margin: 50px auto; background: #fff; padding: 20px; border-radius: 8px;">' +
                '<h3 style="margin-top: 0;">Crop Image to ' + targetWidth + 'x' + targetHeight + ' pixels</h3>' +
                '<div style="max-width: 100%; margin: 20px 0;">' +
                '<img id="crop-image" src="' + imageDataUrl + '" style="max-width: 100%; height: auto; display: block;" />' +
                '</div>' +
                '<div style="margin-top: 20px;">' +
                '<button type="button" id="crop-apply" class="button button-primary" style="margin-right: 10px;">Apply Crop</button>' +
                '<button type="button" id="crop-cancel" class="button">Cancel</button>' +
                '</div>' +
                '</div>' +
                '</div>';

            $('body').append(modalHtml);
            var $modal = $('#image-crop-modal');
            var $cropImage = $('#crop-image');

            // Initialize cropper
            var cropper = new Cropper($cropImage[0], {
                aspectRatio: targetWidth / targetHeight,
                viewMode: 1,
                dragMode: 'move',
                autoCropArea: 1,
                restore: false,
                guides: true,
                center: true,
                highlight: false,
                cropBoxMovable: true,
                cropBoxResizable: true,
                toggleDragModeOnDblclick: false,
            });

            // Apply crop
            $('#crop-apply').on('click', function() {
                var canvas = cropper.getCroppedCanvas({
                    width: targetWidth,
                    height: targetHeight,
                });
                var croppedDataUrl = canvas.toDataURL('image/jpeg', 0.9);
                cropper.destroy();
                $modal.remove();
                onCropComplete(croppedDataUrl);
            });

            // Cancel crop
            $('#crop-cancel').on('click', function() {
                cropper.destroy();
                $modal.remove();
            });

            // Store cropper instance
            if (type === 'banner') {
                bannerCropper = cropper;
            } else {
                gravatarCropper = cropper;
            }
        }

        // Handle banner file
        function handleBannerFile(file) {
            var basicValidation = validateFileBasic(file);
            if (!basicValidation.valid) {
                $bannerError.text(basicValidation.error).show();
                $bannerInput.val('');
                return;
            }

            checkImageDimensions(file, bannerMinWidth, bannerMinHeight).then(function(result) {
                if (result.error) {
                    $bannerError.text(result.error).show();
                    $bannerInput.val('');
                    return;
                }

                if (!result.isValid) {
                    $bannerError.text('Banner dimensions must be at least ' + bannerMinWidth + 'x' + bannerMinHeight + ' pixels. Current: ' + result.width + 'x' + result.height).show();
                    $bannerInput.val('');
                    return;
                }

                // If image needs cropping, show crop modal
                if (result.needsCrop && typeof Cropper !== 'undefined') {
                    showCropModal(result.dataUrl, bannerTargetWidth, bannerTargetHeight, function(croppedDataUrl) {
                        // Convert data URL to blob and create new file
                        var blob = dataURLtoBlob(croppedDataUrl);
                        var croppedFile = new File([blob], file.name, { type: 'image/jpeg' });
                        
                        // Update file input
                        var dataTransfer = new DataTransfer();
                        dataTransfer.items.add(croppedFile);
                        $bannerInput[0].files = dataTransfer.files;

                        // Show preview
                        displayBannerPreview(croppedDataUrl, file.name);
                    }, 'banner');
                } else {
                    // No cropping needed - ensure file input has the file
                    var dataTransfer = new DataTransfer();
                    dataTransfer.items.add(file);
                    $bannerInput[0].files = dataTransfer.files;
                    
                    // Show preview
                    displayBannerPreview(result.dataUrl, file.name);
                }
            });
        }

        // Display banner preview
        function displayBannerPreview(imageDataUrl, fileName) {
            $bannerFileSelected.find('.file-name').text(fileName);
            $bannerFileSelected.find('.file-dimensions').text(bannerTargetWidth + 'x' + bannerTargetHeight + ' pixels');
            $bannerFileSelected.removeClass('hidden');
            $bannerDragDrop.addClass('hidden');

            var previewHtml = '<img src="' + imageDataUrl + '" alt="Banner" class="banner-preview-img" />' +
                '<button type="button" class="remove-banner button" style="margin-top: 10px;">Remove</button>';
            if ($bannerPreview.length === 0) {
                $bannerPreview = $('<div class="banner-preview"></div>');
                $('#vendor-banner-wrapper').prepend($bannerPreview);
            }
            $bannerPreview.removeClass('hidden').html(previewHtml);
            $('#dokan_banner').val('0'); // Clear existing banner ID
        }

        // Handle gravatar file
        function handleGravatarFile(file) {
            var basicValidation = validateFileBasic(file);
            if (!basicValidation.valid) {
                $gravatarError.text(basicValidation.error).show();
                $gravatarInput.val('');
                return;
            }

            checkImageDimensions(file, gravatarMinWidth, gravatarMinHeight).then(function(result) {
                if (result.error) {
                    $gravatarError.text(result.error).show();
                    $gravatarInput.val('');
                    return;
                }

                if (!result.isValid) {
                    $gravatarError.text('Profile picture dimensions must be at least ' + gravatarMinWidth + 'x' + gravatarMinHeight + ' pixels. Current: ' + result.width + 'x' + result.height).show();
                    $gravatarInput.val('');
                    return;
                }

                // If image needs cropping, show crop modal
                if (result.needsCrop && typeof Cropper !== 'undefined') {
                    showCropModal(result.dataUrl, gravatarTargetWidth, gravatarTargetHeight, function(croppedDataUrl) {
                        // Convert data URL to blob and create new file
                        var blob = dataURLtoBlob(croppedDataUrl);
                        var croppedFile = new File([blob], file.name, { type: 'image/jpeg' });
                        
                        // Update file input
                        var dataTransfer = new DataTransfer();
                        dataTransfer.items.add(croppedFile);
                        $gravatarInput[0].files = dataTransfer.files;

                        // Show preview
                        displayGravatarPreview(croppedDataUrl, file.name);
                    }, 'gravatar');
                } else {
                    // No cropping needed - ensure file input has the file
                    var dataTransfer = new DataTransfer();
                    dataTransfer.items.add(file);
                    $gravatarInput[0].files = dataTransfer.files;
                    
                    // Show preview
                    displayGravatarPreview(result.dataUrl, file.name);
                }
            });
        }

        // Display gravatar preview
        function displayGravatarPreview(imageDataUrl, fileName) {
            $gravatarFileSelected.find('.file-name').text(fileName);
            $gravatarFileSelected.removeClass('hidden');
            $gravatarDragDrop.addClass('hidden');

            var previewHtml = '<img src="' + imageDataUrl + '" alt="Profile Picture" class="gravatar-preview-img" />' +
                '<button type="button" class="remove-gravatar button" style="margin-top: 10px;">Remove</button>';
            if ($gravatarPreview.length === 0) {
                $gravatarPreview = $('<div class="gravatar-preview"></div>');
                $('#vendor-gravatar-wrapper').prepend($gravatarPreview);
            }
            $gravatarPreview.removeClass('hidden').html(previewHtml);
            $('#dokan_gravatar').val('0'); // Clear existing gravatar ID
        }

        // Convert data URL to blob
        function dataURLtoBlob(dataurl) {
            var arr = dataurl.split(','), mime = arr[0].match(/:(.*?);/)[1],
                bstr = atob(arr[1]), n = bstr.length, u8arr = new Uint8Array(n);
            while(n--){
                u8arr[n] = bstr.charCodeAt(n);
            }
            return new Blob([u8arr], {type:mime});
        }

        // Banner: Click to select
        $('.banner-drag-drop, .banner-drag-drop .select-file-button').on('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            $bannerInput.click();
        });

        // Banner: File input change
        $bannerInput.on('change', function(e) {
            var file = e.target.files[0];
            if (file) {
                handleBannerFile(file);
            }
        });

        // Banner: Drag and drop
        $bannerDragDrop.on('dragover', function(e) {
            e.preventDefault();
            e.stopPropagation();
            $(this).addClass('dragover');
        });

        $bannerDragDrop.on('dragleave', function(e) {
            e.preventDefault();
            e.stopPropagation();
            $(this).removeClass('dragover');
        });

        $bannerDragDrop.on('drop', function(e) {
            e.preventDefault();
            e.stopPropagation();
            $(this).removeClass('dragover');
            var files = e.originalEvent.dataTransfer.files;
            if (files.length > 0) {
                // Store file temporarily - it will be updated after validation/crop
                var dataTransfer = new DataTransfer();
                dataTransfer.items.add(files[0]);
                $bannerInput[0].files = dataTransfer.files;
                handleBannerFile(files[0]);
            }
        });

        // Banner: Remove
        $(document).on('click', '.remove-banner', function(e) {
            e.preventDefault();
            $('#dokan_banner').val('0');
            $bannerInput.val('');
            $bannerPreview.addClass('hidden').html('');
            $bannerFileSelected.addClass('hidden');
            $bannerDragDrop.removeClass('hidden');
            $bannerUploadArea.removeClass('hidden');
            $bannerError.hide();
        });

        // Banner: Remove file (before upload)
        $(document).on('click', '.banner-file-selected .remove-file', function(e) {
            e.preventDefault();
            $bannerInput.val('');
            $bannerFileSelected.addClass('hidden');
            $bannerDragDrop.removeClass('hidden');
            $bannerPreview.addClass('hidden').html('');
            $bannerError.hide();
        });

        // Gravatar: Click to select
        $('.gravatar-drag-drop, .gravatar-drag-drop .select-file-button').on('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            $gravatarInput.click();
        });

        // Gravatar: File input change
        $gravatarInput.on('change', function(e) {
            var file = e.target.files[0];
            if (file) {
                handleGravatarFile(file);
            }
        });

        // Gravatar: Drag and drop
        $gravatarDragDrop.on('dragover', function(e) {
            e.preventDefault();
            e.stopPropagation();
            $(this).addClass('dragover');
        });

        $gravatarDragDrop.on('dragleave', function(e) {
            e.preventDefault();
            e.stopPropagation();
            $(this).removeClass('dragover');
        });

        $gravatarDragDrop.on('drop', function(e) {
            e.preventDefault();
            e.stopPropagation();
            $(this).removeClass('dragover');
            var files = e.originalEvent.dataTransfer.files;
            if (files.length > 0) {
                // Store file temporarily - it will be updated after validation/crop
                var dataTransfer = new DataTransfer();
                dataTransfer.items.add(files[0]);
                $gravatarInput[0].files = dataTransfer.files;
                handleGravatarFile(files[0]);
                dataTransfer.items.add(files[0]);
                $gravatarInput[0].files = dataTransfer.files;
            }
        });

        // Gravatar: Remove
        $(document).on('click', '.remove-gravatar', function(e) {
            e.preventDefault();
            $('#dokan_gravatar').val('0');
            $gravatarInput.val('');
            $gravatarPreview.addClass('hidden').html('');
            $gravatarFileSelected.addClass('hidden');
            $gravatarDragDrop.removeClass('hidden');
            $gravatarUploadArea.removeClass('hidden');
            $gravatarError.hide();
        });

        // Gravatar: Remove file (before upload)
        $(document).on('click', '.gravatar-file-selected .remove-file', function(e) {
            e.preventDefault();
            $gravatarInput.val('');
            $gravatarFileSelected.addClass('hidden');
            $gravatarDragDrop.removeClass('hidden');
            $gravatarPreview.addClass('hidden').html('');
            $gravatarError.hide();
        });
    }

    // ============================================================================
    // TEXT REPLACEMENTS
    // Originally from: class-scripts-handler.php - add_text_replacement_scripts()
    // ============================================================================

    /**
     * Initialize text replacements on the page
     */
    function initTextReplacements() {
        document.addEventListener('DOMContentLoaded', function() {
            var storeCountElement = document.querySelector('.item.store-count');
            if (storeCountElement) {
                storeCountElement.innerHTML = storeCountElement.innerHTML.replace(
                    'Total stores showing',
                    'Total Profiles'
                );
            }
        });

        function updateButtons() {
            var buttons = document.querySelectorAll('a.product_type_simple, a.button.product_type_simple');
            buttons.forEach(function(button) {
                if (button.innerText.toLowerCase().trim() === 'read more') {
                    button.innerText = 'View Item';
                }
            });
        }
        document.addEventListener('DOMContentLoaded', updateButtons);
        setTimeout(updateButtons, 1000);
    }

    // ============================================================================
    // DROPDOWN MENU
    // Originally from: class-scripts-handler.php - add_dropdown_script()
    // ============================================================================

    /**
     * Initialize dropdown menu functionality for logged-in users
     */
    function initDropdownMenu() {
        if (!$('body').hasClass('logged-in')) {
            return;
        }

        document.addEventListener("DOMContentLoaded", function() {
            document.querySelectorAll(".dropdown-toggle").forEach(function(toggle) {
                toggle.addEventListener("click", function(e) {
                    e.preventDefault();
                    const dropdown = this.nextElementSibling;
                    const isExpanded = this.getAttribute("aria-expanded") === "true";
                    
                    document.querySelectorAll(".dropdown-menu").forEach(function(menu) {
                        if (menu !== dropdown) {
                            menu.style.display = "none";
                            var prevSibling = menu.previousElementSibling;
                            if (prevSibling) {
                                prevSibling.setAttribute("aria-expanded", "false");
                            }
                        }
                    });
                    
                    this.setAttribute("aria-expanded", isExpanded ? "false" : "true");
                    dropdown.style.display = isExpanded ? "none" : "block";
                });
            });
            
            document.addEventListener("click", function(e) {
                if (!e.target.closest(".user-profile-dropdown")) {
                    document.querySelectorAll(".dropdown-menu").forEach(function(menu) {
                        menu.style.display = "none";
                        var prevSibling = menu.previousElementSibling;
                        if (prevSibling) {
                            prevSibling.setAttribute("aria-expanded", "false");
                        }
                    });
                }
            });
        });
    }

    // ============================================================================
    // ACCOUNT PAGE SCRIPTS
    // Originally from: class-scripts-handler.php - add_account_page_scripts()
    // ============================================================================

    /**
     * Initialize account page specific scripts
     */
    function initAccountPageScripts() {
        if (!$('body').hasClass('woocommerce-account')) {
            return;
        }

        // Handle empty links for customers (redirect to migration)
        $('a[href="#"]').on('click', function(event) {
            var $link = $(this);
            // Only redirect if it's a customer-specific link (can be enhanced with data attributes)
            if ($link.closest('.woocommerce-MyAccount-navigation').length > 0) {
                var migrationUrl = phlexFrontendParams?.migration_url || '/my-account/account-migration/';
                event.preventDefault();
                window.location.href = migrationUrl;
            }
        });

        // Handle verification links
        $('li.verifications a[href="/#"]').on('click', function(event) {
            var migrationUrl = phlexFrontendParams?.migration_url || '/my-account/account-migration/';
            event.preventDefault();
            window.location.href = migrationUrl;
        });
    }

    // ============================================================================
    // VENDOR VERIFICATION RESTRICTIONS
    // Originally from: class-scripts-handler.php - add_vendor_verification_script()
    // ============================================================================

    /**
     * Initialize vendor verification restrictions for unverified sellers
     */
    function initVendorVerificationRestrictions() {
        if (!$('body').hasClass('dokan-dashboard')) {
            return;
        }

        var restrictedLinks = [
            '/dashboard/reviews/',
            '/dashboard/orders/',
            '/dashboard/settings/payment/',
            '/dashboard/withdraw/'
        ];

        var migrationUrl = phlexFrontendParams?.migration_url || '/my-account/account-migration/';

        $('a').each(function() {
            var href = $(this).attr('href') || '';
            var normalizedHref = href.endsWith('/') ? href.slice(0, -1) : href;

            if (restrictedLinks.some(function(link) {
                var normalizedLink = link.endsWith('/') ? link.slice(0, -1) : link;
                return normalizedHref.indexOf(normalizedLink) !== -1;
            })) {
                $(this).on('click', function(event) {
                    event.preventDefault();
                    window.location.href = migrationUrl;
                });
                $(this).css({
                    'opacity': '0.7',
                    'pointer-events': 'auto',
                    'cursor': 'not-allowed'
                });
            }
        });
    }

    // ============================================================================
    // ERROR MESSAGE REPLACEMENT
    // Originally from: class-scripts-handler.php - add_error_message_replacement_script()
    // ============================================================================

    /**
     * Initialize error message text replacement
     */
    function initErrorMessageReplacement() {
        var oldMessage = 'You are already a vendor.';
        var newMessage = 'You Must Verify Your Account to Access Resale Settings';

        function replaceErrorMessage() {
            $('.woocommerce-error, .woocommerce-message, .dokan-alert').each(function() {
                var text = $(this).text();
                if (text.indexOf(oldMessage) !== -1) {
                    var newText = text.replace(oldMessage, newMessage);
                    $(this).text(newText);
                }
            });
        }

        // Initial replacement
        replaceErrorMessage();

        // Watch for dynamically added error messages
        var observer = new MutationObserver(function(mutations) {
            mutations.forEach(function(mutation) {
                if (mutation.type === 'childList') {
                    $(mutation.addedNodes).find('.woocommerce-error, .woocommerce-message, .dokan-alert').each(function() {
                        var text = $(this).text();
                        if (text.indexOf(oldMessage) !== -1) {
                            var newText = text.replace(oldMessage, newMessage);
                            $(this).text(newText);
                        }
                    });
                }
            });
        });

        if (document.body) {
            observer.observe(document.body, { childList: true, subtree: true });
        }
    }

    // ============================================================================
    // SELL AGAIN BUTTON
    // Originally from: custom-script.js - sell-again-button AJAX
    // ============================================================================

    /**
     * Initialize "Sell Again" button functionality
     */
    function initSellAgainButton() {
        $('.sell-again-button').on('click', function(e) {
            e.preventDefault();
            
            var productId = $(this).data('product-id');
            var $button = $(this);
            
            if (typeof sell_again_params === 'undefined') {
                console.error('sell_again_params is not defined');
                return;
            }
            
            $button.prop('disabled', true).text('Processing...');
            
            $.ajax({
                url: sell_again_params.ajax_url,
                type: 'POST',
                data: {
                    action: 'sell_again_order_product',
                    product_id: productId,
                    nonce: sell_again_params.nonce
                },
                success: function(response) {
                    if (response.success) {
                        alert('Success: ' + response.data);
                    } else {
                        if (response.data && response.data.redirect) {
                            alert('You are not verified. To add products, first verify yourself.');
                            window.location.href = response.data.redirect;
                        } else {
                            alert('Error: ' + (response.data || 'Unknown error occurred'));
                        }
                    }
                },
                error: function(xhr, status, error) {
                    try {
                        var responseJson = JSON.parse(xhr.responseText);
                        alert('Error: ' + (responseJson.data || 'An unknown error occurred'));
                    } catch (e) {
                        console.error('AJAX Error:', status, error);
                    }
                },
                complete: function() {
                    $button.prop('disabled', false).text('Sell Again');
                }
            });
        });
    }

    // ============================================================================
    // MY MESSAGES FUNCTIONALITY
    // Originally from: woocommerce/myaccount/my-messages.php inline JS
    // ============================================================================

    /**
     * Initialize My Messages functionality
     */
    function initMessages() {
        // Only run on my-messages endpoint
        if (!$('.woocommerce-my-messages').length) {
            return;
        }

        // Get AJAX URL from available localized scripts or use default
        var ajaxUrl = '/wp-admin/admin-ajax.php';
        if (typeof sell_again_params !== 'undefined' && sell_again_params.ajax_url) {
            ajaxUrl = sell_again_params.ajax_url;
        }
        
        // Mark single message as read
        $(document).on('click', '.mark-read-button', function(e) {
            e.preventDefault();
            var $button = $(this);
            var $message = $button.closest('.message-item');
            var messageId = $button.data('message-id');
            var nonce = $button.data('nonce');

            $.ajax({
                url: ajaxUrl,
                type: 'POST',
                data: {
                    action: 'phlex_mark_message_read',
                    message_id: messageId,
                    nonce: nonce
                },
                success: function(response) {
                    if (response.success) {
                        $message.removeClass('unread').addClass('read');
                        $message.find('.message-title, .message-body').removeClass('unread-bold');
                        $button.remove();
                        
                        // Update unread count
                        if (response.data.unread_count > 0) {
                            $('.unread-count-badge').text(response.data.unread_count + ' unread');
                        } else {
                            $('.unread-info').remove();
                        }
                    }
                }
            });
        });

        // Mark all messages as read
        $(document).on('click', '.mark-all-read', function(e) {
            e.preventDefault();
            var $button = $(this);
            var nonce = $button.data('nonce');

            $.ajax({
                url: ajaxUrl,
                type: 'POST',
                data: {
                    action: 'phlex_mark_all_read',
                    nonce: nonce
                },
                success: function(response) {
                    if (response.success) {
                        $('.message-item').removeClass('unread').addClass('read');
                        $('.message-title, .message-body').removeClass('unread-bold');
                        $('.mark-read-button').remove();
                        $('.unread-info').remove();
                    }
                }
            });
        });
    }


    // ============================================================================
    // RESELL ITEMS FUNCTIONALITY
    // ============================================================================

    /**
     * Initialize resell items page functionality
     */
    function initResellItems() {
        // Only run on resell items pages
        if (!$('.woocommerce-resell-items, .woocommerce-resell-items-edit').length) {
            return;
        }

        // Handle product edit form submission
        $('#resold-product-edit-form').on('submit', function(e) {
            e.preventDefault();
            
            var $form = $(this);
            var $submitBtn = $form.find('button[type="submit"]');
            var $messages = $('#resold-product-messages');
            
            // Validate required items checkboxes
            var $requiredItemsGroup = $('#required-items-group');
            var $requiredCheckboxes = $requiredItemsGroup.find('input[type="checkbox"]');
            var $errorMessage = $('#required-items-error');
            var atLeastOneChecked = false;
            
            $requiredCheckboxes.each(function() {
                if ($(this).is(':checked')) {
                    atLeastOneChecked = true;
                    return false; // break
                }
            });
            
            if (!atLeastOneChecked) {
                $errorMessage.show();
                $requiredItemsGroup.addClass('has-error');
                $('html, body').animate({ scrollTop: $requiredItemsGroup.offset().top - 100 }, 300);
                return false;
            } else {
                $errorMessage.hide();
                $requiredItemsGroup.removeClass('has-error');
            }
            
            // Disable submit button
            $submitBtn.prop('disabled', true).text('Updating...');
            $messages.empty().removeClass('success error');
            
            // Collect form data
            var formData = new FormData($form[0]);
            
            // Add description from editor
            if (typeof tinymce !== 'undefined' && tinymce.get('product_description')) {
                formData.set('product_description', tinymce.get('product_description').getContent());
            }
            
            $.ajax({
                url: typeof phlexAjax !== 'undefined' ? phlexAjax.ajaxurl : ajaxurl,
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function(response) {
                    if (response.success) {
                        $messages.addClass('success').html('<p>' + response.data.message + '</p>');
                        // Scroll to top
                        $('html, body').animate({ scrollTop: 0 }, 300);
                    } else {
                        $messages.addClass('error').html('<p>' + (response.data.message || 'An error occurred.') + '</p>');
                    }
                },
                error: function() {
                    $messages.addClass('error').html('<p>An error occurred while updating the product.</p>');
                },
                complete: function() {
                    $submitBtn.prop('disabled', false).text('Update Product');
                }
            });
        });

        // Initialize drag and drop uploaders
        initDragDropUploader();
        
        // Initialize image zoom
        initImageZoom();
        
        // Hide error message when any required checkbox is checked
        $('#required-items-group input[type="checkbox"]').on('change', function() {
            var $group = $('#required-items-group');
            var $errorMessage = $('#required-items-error');
            var atLeastOneChecked = false;
            
            $group.find('input[type="checkbox"]').each(function() {
                if ($(this).is(':checked')) {
                    atLeastOneChecked = true;
                    return false; // break
                }
            });
            
            if (atLeastOneChecked) {
                $errorMessage.hide();
                $group.removeClass('has-error');
            }
        });
    }

    /**
     * Initialize drag and drop image uploader with WebP conversion
     */
    function initDragDropUploader() {
        var $zones = $('.drag-drop-zone');
        
        if (!$zones.length) {
            return;
        }

        $zones.each(function() {
            var $zone = $(this);
            var $fileInput = $zone.find('.file-input');
            var imageType = $zone.data('type');
            var $previewContainer = imageType === 'featured' 
                ? $zone.closest('.custom-image-upload-wrapper').find('.image-preview-container')
                : $zone.closest('.custom-image-upload-wrapper').find('.gallery-images-grid');
            var $progress = $zone.closest('.custom-image-upload-wrapper').find('.upload-progress');
            var $hiddenInput = imageType === 'featured' 
                ? $('#featured_image_id')
                : $('#gallery_image_ids');
            var productId = $('#resold-product-edit-form input[name="product_id"]').val();
            
            // Get nonce - try both possible input names
            var nonce = $('#resold-product-edit-form input[name="nonce"]').val() || 
                       $('#resold-product-edit-form input[name="phlex_resold_product_nonce"]').val();
            
            if (!nonce) {
                console.error('Nonce not found for image upload');
                alert('Security error: Please refresh the page and try again.');
                return;
            }

            // Click to browse
            $zone.on('click', function(e) {
                if (!$(e.target).is('.file-input')) {
                    $fileInput.trigger('click');
                }
            });

            // File input change
            $fileInput.on('change', function(e) {
                var files = e.target.files;
                if (files.length > 0) {
                    if (imageType === 'featured' && files.length > 1) {
                        alert('Please select only one image for featured image.');
                        return;
                    }
                    uploadFiles(files, imageType, $previewContainer, $progress, $hiddenInput, productId, nonce);
                }
            });

            // Drag and drop events
            $zone.on('dragover', function(e) {
                e.preventDefault();
                e.stopPropagation();
                $zone.addClass('dragover');
            });

            $zone.on('dragleave', function(e) {
                e.preventDefault();
                e.stopPropagation();
                $zone.removeClass('dragover');
            });

            $zone.on('drop', function(e) {
                e.preventDefault();
                e.stopPropagation();
                $zone.removeClass('dragover');
                
                var files = e.originalEvent.dataTransfer.files;
                if (files.length > 0) {
                    if (imageType === 'featured' && files.length > 1) {
                        alert('Please drop only one image for featured image.');
                        return;
                    }
                    uploadFiles(files, imageType, $previewContainer, $progress, $hiddenInput, productId, nonce);
                }
            });
        });
    }

    /**
     * Upload files with WebP conversion
     */
    function uploadFiles(files, imageType, $previewContainer, $progress, $hiddenInput, productId, nonce) {
        var ajaxUrl = typeof phlexAjax !== 'undefined' ? phlexAjax.ajaxurl : ajaxurl;
        var totalFiles = files.length;
        var uploadedCount = 0;

        // Show full-page loading overlay
        showUploadLoader();

        $progress.show().find('.progress-fill').css('width', '0%').siblings('.progress-text').text('0%');

        Array.from(files).forEach(function(file, index) {
            // Validate file type
            if (!file.type.match('image.*')) {
                alert(file.name + ' is not an image file.');
                uploadedCount++;
                if (uploadedCount === totalFiles) {
                    $progress.hide();
                }
                return;
            }

            // Create FormData
            var formData = new FormData();
            formData.append('action', 'phlex_upload_resold_product_image');
            formData.append('nonce', nonce);
            formData.append('product_id', productId);
            formData.append('image_type', imageType);
            formData.append('image', file);

            // Upload via AJAX
            $.ajax({
                url: ajaxUrl,
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                xhr: function() {
                    var xhr = new window.XMLHttpRequest();
                    xhr.upload.addEventListener('progress', function(e) {
                        if (e.lengthComputable) {
                            var percentComplete = ((index + 1) / totalFiles) * 100;
                            var currentProgress = (uploadedCount / totalFiles) * 100 + (percentComplete / totalFiles);
                            $progress.find('.progress-fill').css('width', currentProgress + '%');
                            $progress.find('.progress-text').text(Math.round(currentProgress) + '%');
                        }
                    }, false);
                    return xhr;
                },
                success: function(response) {
                    uploadedCount++;
                    
                    if (response.success) {
                        var attachmentId = response.data.attachment_id;
                        var imageUrl = response.data.url;
                        var fullUrl = response.data.full_url;

                        // Add preview with 200x200 thumbnail
                        // Mark newly uploaded images so they can be removed (not existing images)
                        var $previewItem = $('<div class="image-preview-item" data-image-id="' + attachmentId + '" data-is-existing="false">' +
                            '<div class="image-wrapper">' +
                            '<img src="' + imageUrl + '" alt="" class="preview-image" data-full="' + fullUrl + '" width="200" height="200">' +
                            '<div class="image-overlay">' +
                            '<button type="button" class="zoom-image" title="Zoom">' +
                            '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">' +
                            '<circle cx="11" cy="11" r="8"></circle>' +
                            '<path d="m21 21-4.35-4.35"></path>' +
                            '</svg></button>' +
                            '<button type="button" class="remove-image" data-type="' + imageType + '" title="Remove">' +
                            '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">' +
                            '<line x1="18" y1="6" x2="6" y2="18"></line>' +
                            '<line x1="6" y1="6" x2="18" y2="18"></line>' +
                            '</svg></button>' +
                            '</div></div></div>');

                        if (imageType === 'featured') {
                            $previewContainer.empty().append($previewItem);
                            $hiddenInput.val(attachmentId);
                        } else {
                            $previewContainer.append($previewItem);
                            var currentIds = $hiddenInput.val().split(',').filter(Boolean);
                            currentIds.push(String(attachmentId));
                            $hiddenInput.val(currentIds.join(','));
                        }
                    } else {
                        alert('Error uploading ' + file.name + ': ' + (response.data.message || 'Unknown error'));
                    }

                    // Update progress
                    var finalProgress = (uploadedCount / totalFiles) * 100;
                    $progress.find('.progress-fill').css('width', finalProgress + '%');
                    $progress.find('.progress-text').text(Math.round(finalProgress) + '%');

                    if (uploadedCount === totalFiles) {
                        setTimeout(function() {
                            $progress.hide();
                            hideUploadLoader();
                        }, 500);
                    }
                },
                error: function() {
                    uploadedCount++;
                    alert('Error uploading ' + file.name);
                    
                    var finalProgress = (uploadedCount / totalFiles) * 100;
                    $progress.find('.progress-fill').css('width', finalProgress + '%');
                    $progress.find('.progress-text').text(Math.round(finalProgress) + '%');

                    if (uploadedCount === totalFiles) {
                        setTimeout(function() {
                            $progress.hide();
                            hideUploadLoader();
                        }, 500);
                    }
                },
                error: function() {
                    uploadedCount++;
                    alert('Error uploading ' + file.name);
                    
                    var finalProgress = (uploadedCount / totalFiles) * 100;
                    $progress.find('.progress-fill').css('width', finalProgress + '%');
                    $progress.find('.progress-text').text(Math.round(finalProgress) + '%');

                    if (uploadedCount === totalFiles) {
                        setTimeout(function() {
                            $progress.hide();
                            hideUploadLoader();
                        }, 500);
                    }
                }
            });
        });
    }

    /**
     * Show full-page upload loader
     */
    function showUploadLoader() {
        if ($('#resell-upload-loader').length === 0) {
            $('body').append(
                '<div id="resell-upload-loader" class="resell-upload-loader">' +
                '<div class="loader-content">' +
                '<div class="loader-spinner"></div>' +
                '<p class="loader-text">Uploading images...</p>' +
                '<p class="loader-hint">Please wait, do not close this page</p>' +
                '</div></div>'
            );
        }
        $('#resell-upload-loader').fadeIn(200);
        $('body').addClass('upload-in-progress');
    }

    /**
     * Hide full-page upload loader
     */
    function hideUploadLoader() {
        $('#resell-upload-loader').fadeOut(200, function() {
            $('body').removeClass('upload-in-progress');
        });
    }

    /**
     * Initialize image zoom functionality
     */
    function initImageZoom() {
        // Create zoom modal
        if ($('#image-zoom-modal').length === 0) {
            $('body').append(
                '<div id="image-zoom-modal" class="image-zoom-modal">' +
                '<div class="zoom-modal-content">' +
                '<span class="zoom-close">&times;</span>' +
                '<img src="" alt="" class="zoom-image-full">' +
                '</div></div>'
            );
        }

        var $modal = $('#image-zoom-modal');
        var $modalImg = $modal.find('.zoom-image-full');

        // Open zoom on click (for edit page)
        $(document).on('click', '.zoom-image', function(e) {
            e.preventDefault();
            var $img = $(this).closest('.image-wrapper').find('.preview-image');
            var fullUrl = $img.data('full') || $img.attr('src');
            $modalImg.attr('src', fullUrl);
            $modal.addClass('active');
            $('body').addClass('zoom-modal-open');
        });

        // Open zoom on click (for listing page)
        $(document).on('click', '.resell-item-image-link', function(e) {
            e.preventDefault();
            var $img = $(this).find('.resell-item-thumbnail');
            if ($img.length && $img.data('full')) {
                var fullUrl = $img.data('full') || $img.attr('src');
                $modalImg.attr('src', fullUrl);
                $modal.addClass('active');
                $('body').addClass('zoom-modal-open');
            } else {
                // If no zoom data, allow normal link behavior
                window.location.href = $(this).attr('href');
            }
        });

        // Close zoom
        $modal.on('click', function(e) {
            if ($(e.target).is($modal) || $(e.target).is('.zoom-close')) {
                $modal.removeClass('active');
                $('body').removeClass('zoom-modal-open');
            }
        });

        // Remove image
        $(document).on('click', '.remove-image', function(e) {
            e.preventDefault();
            var $item = $(this).closest('.image-preview-item');
            
            // Check if this is an existing gallery image that cannot be removed
            if ($item.hasClass('existing-gallery-image') || $item.data('is-existing') === true) {
                alert('You cannot remove existing gallery images. Only newly uploaded images can be removed.');
                return;
            }
            
            var imageId = $item.data('image-id');
            var imageType = $(this).data('type');
            var $hiddenInput = imageType === 'featured' 
                ? $('#featured_image_id')
                : $('#gallery_image_ids');

            if (!confirm('Are you sure you want to remove this image?')) {
                return;
            }

            $item.fadeOut(300, function() {
                $(this).remove();
                
                if (imageType === 'featured') {
                    $hiddenInput.val('');
                } else {
                    var currentIds = $hiddenInput.val().split(',').filter(function(id) {
                        return id !== String(imageId);
                    });
                    $hiddenInput.val(currentIds.join(','));
                }
            });
        });
    }

    // ============================================================================
    // PAYMENT METHOD MANAGE FUNCTIONALITY
    // Handles AJAX form submissions for payment method settings
    // ============================================================================

    /**
     * Initialize payment method manage form AJAX handling
     */
    function initPaymentMethodManage() {
        var $form = $('#payment-form');
        
        // Only initialize if the form exists
        if ($form.length === 0) {
            return;
        }
        
        // Ensure form_id is set correctly for Dokan AJAX
        // Dokan's JavaScript might be reading form_id from the form ID attribute
        $form.find('input[name="form_id"]').remove();
        $form.append('<input type="hidden" name="form_id" value="payment-form" id="dokan-form-id">');
        
        // Store original button text on page load to prevent concatenation
        // Handle all ajax_prev buttons (submit and disconnect)
        $form.find('.ajax_prev').each(function() {
            var $btn = $(this);
            if (!$btn.data('original-text')) {
                var originalText = $btn.is('button') ? $btn.text().trim() : $btn.val();
                $btn.data('original-text', originalText);
            }
            if (!$btn.data('original-html')) {
                $btn.data('original-html', $btn.html());
            }
        });
        
        // Prevent multiple simultaneous submissions
        var isSubmitting = false;
        
        // Intercept AJAX form submissions to handle responses
        $form.on('submit', function(e) {
            var $submitBtn = $form.find('.ajax_prev').not('.disconnect').first();
            
            // Only handle AJAX if ajax_prev button is clicked
            if ($submitBtn.length > 0 && !$form.data('regular-submit')) {
                e.preventDefault();
                
                // Prevent multiple submissions
                if (isSubmitting) {
                    return false;
                }
                
                // Ensure action and form_id are set correctly
                $form.find('input[name="action"][value="phlex_save_payment_method"]').remove();
                if (!$form.find('input[name="action"][value="dokan_settings"]').length) {
                    $form.append('<input type="hidden" name="action" value="dokan_settings">');
                }
                if (!$form.find('input[name="form_id"]').length || $form.find('input[name="form_id"]').val() !== 'payment-form') {
                    $form.find('input[name="form_id"]').remove();
                    $form.append('<input type="hidden" name="form_id" value="payment-form">');
                }
                
                // Mark as submitting
                isSubmitting = true;
                
                // Show loading state
                $submitBtn.prop('disabled', true);
                var originalText = $submitBtn.data('original-text') || ($submitBtn.is('button') ? $submitBtn.text().trim() : $submitBtn.val());
                
                // Store original HTML if button contains HTML elements
                if (!$submitBtn.data('original-html')) {
                    $submitBtn.data('original-html', $submitBtn.html());
                }
                
                if ($submitBtn.is('button')) {
                    $submitBtn.html('Processing...');
                } else {
                    $submitBtn.val('Processing...');
                }
                
                // Submit via AJAX
                $.ajax({
                    url: (typeof dokan !== 'undefined' && dokan.ajaxurl) ? dokan.ajaxurl : (typeof ajaxurl !== 'undefined' ? ajaxurl : '/wp-admin/admin-ajax.php'),
                    type: 'POST',
                    data: $form.serialize(),
                    dataType: 'json',
                    success: function(response) {
                        // Remove any existing messages
                        $('.woocommerce-message, .woocommerce-error, .woocommerce-info').remove();
                        
                        if (response.success) {
                            // Show success message
                            var message = response.data && response.data.msg ? response.data.msg : 'Payment settings updated successfully.';
                            var $message = $('<div class="woocommerce-message" role="alert">' + 
                                '<p>' + message + '</p>' +
                                '</div>');
                            $form.before($message);
                            
                            // Scroll to message
                            $('html, body').animate({
                                scrollTop: $message.offset().top - 100
                            }, 300);
                            
                            // Reload page after 1.5 seconds to show updated form
                            setTimeout(function() {
                                window.location.reload();
                            }, 1500);
                        } else {
                            // Show error message(s) - format as list if multiple errors
                            var $error = $('<div class="woocommerce-error" role="alert"></div>');
                            
                            if (response.data && Array.isArray(response.data) && response.data.length > 0) {
                                // Multiple errors - display as list
                                if (response.data.length > 1) {
                                    var $errorList = $('<ul></ul>');
                                    response.data.forEach(function(errorMsg) {
                                        $errorList.append($('<li>' + errorMsg + '</li>'));
                                    });
                                    $error.append($errorList);
                                } else {
                                    // Single error
                                    $error.append($('<p>' + response.data[0] + '</p>'));
                                }
                            } else if (response.data && typeof response.data === 'string') {
                                $error.append($('<p>' + response.data + '</p>'));
                            } else {
                                $error.append($('<p>Failed to save payment settings.</p>'));
                            }
                            
                            $form.before($error);
                            
                            // Scroll to error
                            $('html, body').animate({
                                scrollTop: $error.offset().top - 100
                            }, 300);
                        }
                        
                        // Reset button state
                        isSubmitting = false;
                        $submitBtn.prop('disabled', false);
                        var originalHtml = $submitBtn.data('original-html');
                        if ($submitBtn.is('button')) {
                            // Restore original HTML if available, otherwise use text
                            if (originalHtml) {
                                $submitBtn.html(originalHtml);
                            } else {
                                $submitBtn.text(originalText);
                            }
                        } else {
                            $submitBtn.val(originalText);
                        }
                    },
                    error: function(xhr, status, error) {
                        // Show error message
                        var $error = $('<div class="woocommerce-error" role="alert">' + 
                            '<p>An error occurred while saving payment settings. Please try again.</p>' +
                            '</div>');
                        $form.before($error);
                        
                        // Scroll to error
                        $('html, body').animate({
                            scrollTop: $error.offset().top - 100
                        }, 300);
                        
                        // Reset button state
                        isSubmitting = false;
                        $submitBtn.prop('disabled', false);
                        var originalHtml = $submitBtn.data('original-html');
                        if ($submitBtn.is('button')) {
                            // Restore original HTML if available, otherwise use text
                            if (originalHtml) {
                                $submitBtn.html(originalHtml);
                            } else {
                                $submitBtn.text(originalText);
                            }
                        } else {
                            $submitBtn.val(originalText);
                        }
                    }
                });
                
                return false;
            }
        });
        
        // Handle disconnect button specifically
        $('.dokan_payment_disconnect_btn').on('click', function(e) {
            e.preventDefault();
            var $btn = $(this);
            $form.data('regular-submit', false);
            $btn.closest('form').submit();
        });
    }

    // ============================================================================
    // RESOLD PRODUCT QUANTITY LIMIT
    // Limits quantity to 1 for resold products
    // ============================================================================

    /**
     * Initialize resold product quantity limit
     */
    function initResoldProductQuantityLimit() {
        // Check if we're on a product page with resold product
        var $quantityInput = $('input.qty, input[name="quantity"]');
        var $productForm = $('form.cart, form.variations_form');
        
        if ($quantityInput.length === 0 || $productForm.length === 0) {
            return;
        }

        // Check if product is resold (via data attribute or meta)
        var isResold = $productForm.data('is-resold') === true || 
                       $('body').hasClass('product-is-resold') ||
                       $productForm.find('[data-is-resold="yes"]').length > 0;

        // If not detected via data, check via quantity max attribute
        if (!isResold && $quantityInput.attr('max') === '1') {
            isResold = true;
        }

        if (isResold) {
            // Set max to 1
            $quantityInput.attr('max', '1');
            $quantityInput.attr('min', '1');

            // Prevent quantity change above 1
            $quantityInput.on('change input', function() {
                var value = parseInt($(this).val(), 10) || 1;
                if (value > 1) {
                    $(this).val(1);
                    // Show notice
                    if ($('.resold-quantity-notice').length === 0) {
                        $quantityInput.after('<p class="resold-quantity-notice" style="color: #d63638; font-size: 0.875em; margin-top: 5px;">' + 
                            'Resold products can only be purchased with quantity 1.' + 
                            '</p>');
                    }
                } else {
                    $('.resold-quantity-notice').remove();
                }
            });

            // Prevent quantity buttons from increasing above 1
            $(document).on('click', '.quantity .plus, .qty-button-plus', function(e) {
                var $input = $(this).siblings('input.qty, input[name="quantity"]');
                if ($input.length === 0) {
                    $input = $(this).closest('.quantity').find('input.qty, input[name="quantity"]');
                }
                var currentVal = parseInt($input.val(), 10) || 1;
                if (currentVal >= 1) {
                    e.preventDefault();
                    $input.val(1);
                    if ($('.resold-quantity-notice').length === 0) {
                        $input.after('<p class="resold-quantity-notice" style="color: #d63638; font-size: 0.875em; margin-top: 5px;">' + 
                            'Resold products can only be purchased with quantity 1.' + 
                            '</p>');
                    }
                    return false;
                }
            });
        }
    }

    // ============================================================================
    // INCOMING ORDER DETAILS MANAGEMENT
    // Handles order status updates, notes, and invoice sending
    // ============================================================================

    /**
     * Initialize incoming order details functionality
     */
    function initIncomingOrderDetails() {
        // Order status edit toggle
        $('.edit-order-status-link').on('click', function(e) {
            e.preventDefault();
            $('.order-status-edit-form').slideDown();
            $(this).hide();
        });

        $('.cancel-status-edit').on('click', function(e) {
            e.preventDefault();
            $('.order-status-edit-form').slideUp();
            $('.edit-order-status-link').show();
        });

        // Order status update form
        $('#order-status-form').on('submit', function(e) {
            e.preventDefault();
            var $form = $(this);
            var $button = $form.find('.update-status-btn');
            var originalText = $button.text();
            
            $button.prop('disabled', true).text('Updating...');

            $.ajax({
                url: (typeof phlexAjax !== 'undefined' && phlexAjax.ajaxurl) ? phlexAjax.ajaxurl : (typeof ajaxurl !== 'undefined' ? ajaxurl : '/wp-admin/admin-ajax.php'),
                type: 'POST',
                data: $form.serialize(),
                success: function(response) {
                    if (response.success) {
                        location.reload();
                    } else {
                        alert(response.data.message || 'Failed to update order status.');
                        $button.prop('disabled', false).text(originalText);
                    }
                },
                error: function() {
                    alert('An error occurred. Please try again.');
                    $button.prop('disabled', false).text(originalText);
                }
            });
        });

        // Add order note form
        $('#add-order-note-form').on('submit', function(e) {
            e.preventDefault();
            var $form = $(this);
            var $button = $form.find('.add-note-btn');
            var $textarea = $form.find('#order-note-content');
            var originalText = $button.text();
            var noteContent = $textarea.val().trim();

            if (!noteContent) {
                alert('Please enter a note.');
                return;
            }

            $button.prop('disabled', true).text('Adding...');

            $.ajax({
                url: (typeof phlexAjax !== 'undefined' && phlexAjax.ajaxurl) ? phlexAjax.ajaxurl : (typeof ajaxurl !== 'undefined' ? ajaxurl : '/wp-admin/admin-ajax.php'),
                type: 'POST',
                data: $form.serialize(),
                success: function(response) {
                    if (response.success) {
                        location.reload();
                    } else {
                        alert(response.data.message || 'Failed to add note.');
                        $button.prop('disabled', false).text(originalText);
                    }
                },
                error: function() {
                    alert('An error occurred. Please try again.');
                    $button.prop('disabled', false).text(originalText);
                }
            });
        });

        // Send invoice form
        $('#send-invoice-form').on('submit', function(e) {
            e.preventDefault();
            var $form = $(this);
            var $button = $form.find('.send-invoice-btn');
            var originalText = $button.text();

            if (!confirm('Send invoice email to customer?')) {
                return;
            }

            $button.prop('disabled', true).text('Sending...');

            $.ajax({
                url: (typeof phlexAjax !== 'undefined' && phlexAjax.ajaxurl) ? phlexAjax.ajaxurl : (typeof ajaxurl !== 'undefined' ? ajaxurl : '/wp-admin/admin-ajax.php'),
                type: 'POST',
                data: $form.serialize(),
                success: function(response) {
                    if (response.success) {
                        alert('Invoice sent successfully!');
                    } else {
                        alert(response.data.message || 'Failed to send invoice.');
                    }
                    $button.prop('disabled', false).text(originalText);
                },
                error: function() {
                    alert('An error occurred. Please try again.');
                    $button.prop('disabled', false).text(originalText);
                }
            });
        });
    }

    // ============================================================================
    // INCOMING ORDERS SHIPMENT TRACKING WIDGET
    // Handles shipment tracking functionality on the incoming orders page.
    // ============================================================================

    /**
     * Initialize incoming orders shipment tracking widget
     */
    function initIncomingOrdersTracking() {
        var trackingWidget = {
            init: function() {
                this.initAjaxUrl();
                this.bindEvents();
                this.initDatePicker();
                this.handleFulfillOrder();
            },

            bindEvents: function() {
                var self = this;
                
                // Show/hide tracking form popup.
                $('.add_tracking_inside').on('click', function(e) {
                    e.preventDefault();
                    $('.add_inside_tracking_popup').show();
                    // Initialize Select2 if available.
                    if ($.fn.select2 && $('#tracking_provider').length && !$('#tracking_provider').hasClass('select2-hidden-accessible')) {
                        $('#tracking_provider').select2();
                    }
                });

                $('.popup_close_icon, .slidout_close').on('click', function(e) {
                    e.preventDefault();
                    $('.add_inside_tracking_popup').hide();
                });

                // Handle provider selection changes and tracking link preview.
                $(document).on('change', '#tracking_number, #tracking_provider', function() {
                    self.updateTrackingLinkPreview();
                });

                // Handle provider selection for special fields.
                $(document).on('change', '#tracking_provider', function() {
                    var selected_provider = $(this).val();
                    var specialProviders = ['nz-couriers', 'post-haste', 'castle-parcels', 'dx-mail', 'now-couriers'];
                    if (specialProviders.indexOf(selected_provider) !== -1) {
                        $('.tracking_product_code_field').show();
                    } else {
                        $('.tracking_product_code_field').hide();
                    }
                });

                // Delete tracking item handler - custom handler for frontend.
                $(document).on('click', '.delete-tracking', function(e) {
                    e.preventDefault();
                    
                    if (!confirm('Are you sure you want to delete this tracking item?')) {
                        return false;
                    }
                    
                    var $button = $(this);
                    var tracking_id = $button.attr('rel');
                    var nonce = $button.data('nonce');
                    var $trackingItem = $('#tracking-item-' + tracking_id);
                    
                    if (!tracking_id || !nonce) {
                        alert('Error: Missing tracking information. Please refresh the page and try again.');
                        return false;
                    }
                    
                    // Get order ID from woocommerce_admin_meta_boxes or from hidden input.
                    var order_id = null;
                    if (typeof woocommerce_admin_meta_boxes !== 'undefined' && woocommerce_admin_meta_boxes.post_id) {
                        order_id = woocommerce_admin_meta_boxes.post_id;
                    } else {
                        var $orderIdInput = $('.add_inside_tracking_popup #order_id, #order_id');
                        if ($orderIdInput.length) {
                            order_id = $orderIdInput.val();
                        }
                    }
                    
                    if (!order_id) {
                        alert('Error: Order ID not found. Please refresh the page and try again.');
                        return false;
                    }
                    
                    // Get AJAX URL.
                    var ajax_url = (typeof woocommerce_admin_meta_boxes !== 'undefined' && woocommerce_admin_meta_boxes.ajax_url) 
                        ? woocommerce_admin_meta_boxes.ajax_url 
                        : (typeof ajaxurl !== 'undefined' ? ajaxurl : '/wp-admin/admin-ajax.php');
                    
                    // Block the tracking item (if blockUI is available).
                    if ($.fn.block) {
                        $trackingItem.block({
                            message: null,
                            overlayCSS: {
                                background: '#fff',
                                opacity: 0.6
                            }
                        });
                    } else {
                        $trackingItem.css('opacity', '0.5').css('pointer-events', 'none');
                    }
                    
                    // Send AJAX request.
                    $.ajax({
                        url: ajax_url,
                        type: 'POST',
                        data: {
                            action: 'wc_shipment_tracking_delete_item',
                            order_id: order_id,
                            tracking_id: tracking_id,
                            security: nonce
                        },
                        success: function(response) {
                            if ($.fn.unblock) {
                                $trackingItem.unblock();
                            } else {
                                $trackingItem.css('opacity', '1').css('pointer-events', 'auto');
                            }
                            // AST plugin returns 0 (no output) on success, or -1 on failure (nonce error)
                            // The admin.js checks: if ( response != '-1' ) - so anything not -1 is success
                            if (response != '-1') {
                                $trackingItem.fadeOut(300, function() {
                                    $(this).remove();
                                    // If no tracking items remain, reload page to update UI.
                                    if ($('.order-shipment-tracking-section #tracking-items .tracking-item').length === 0) {
                                        location.reload();
                                    }
                                });
                            } else {
                                alert('Error deleting tracking item. Security check failed. Please refresh the page and try again.');
                            }
                        },
                        error: function(xhr, status, error) {
                            if ($.fn.unblock) {
                                $trackingItem.unblock();
                            } else {
                                $trackingItem.css('opacity', '1').css('pointer-events', 'auto');
                            }
                            console.error('Delete tracking error:', error);
                            alert('Error deleting tracking item. Please refresh the page and try again.');
                        }
                    });
                    
                    return false;
                });
            },
            
            initAjaxUrl: function() {
                // Ensure ajaxurl is available globally for AST plugin handlers.
                if (typeof window.ajaxurl === 'undefined') {
                    window.ajaxurl = (typeof woocommerce_admin_meta_boxes !== 'undefined' && woocommerce_admin_meta_boxes.ajax_url) 
                        ? woocommerce_admin_meta_boxes.ajax_url 
                        : '/wp-admin/admin-ajax.php';
                }
            },

            updateTrackingLinkPreview: function() {
                var $popup = $('.add_inside_tracking_popup');
                if (!$popup.length || !$popup.data('providers')) {
                    return;
                }

                var tracking = $('#tracking_number').val();
                var provider = $('#tracking_provider').val();
                var providers = $popup.data('providers');
                var postcode = $('input[name="_shipping_postcode"]').val();

                if (!postcode || !postcode.length) {
                    postcode = $('input[name="_billing_postcode"]').val();
                }

                postcode = encodeURIComponent(postcode || '');

                if (providers[provider]) {
                    var link = providers[provider];
                    link = link.replace('%25number%25', tracking);
                    link = link.replace('%252%24s', postcode);
                    link = decodeURIComponent(link);
                    $('.custom_tracking_link_field, .custom_tracking_provider_field').hide();
                } else {
                    $('.custom_tracking_link_field, .custom_tracking_provider_field').show();
                    link = $('input#custom_tracking_link').val();
                }

                if (link && $('.preview_tracking_link').length) {
                    $('.preview_tracking_link a').attr('href', link);
                    $('.preview_tracking_link').show();
                } else if ($('.preview_tracking_link').length) {
                    $('.preview_tracking_link').hide();
                }
            },

            initDatePicker: function() {
                if ($.fn.datepicker && $('.ast-date-picker-field').length) {
                    $('.ast-date-picker-field').datepicker({
                        dateFormat: 'yy-mm-dd',
                        changeMonth: true,
                        changeYear: true
                    });
                }
            },
            
            handleFulfillOrder: function() {
                // Handle Fulfill Order button click - custom handler for frontend.
                $(document).on('click', '.add_inside_tracking_button', function(e) {
                    e.preventDefault();
                    
                    var $button = $(this);
                    var $form = $('.add_inside_tracking_popup');
                    
                    // Validation
                    var $trackingNumber = $form.find('#tracking_number');
                    var $trackingProvider = $form.find('#tracking_provider');
                    var $dateShipped = $form.find('#date_shipped');
                    var error = false;
                    
                    // Validate tracking number
                    if (!$trackingNumber.val() || $trackingNumber.val().trim() === '') {
                        $trackingNumber.css('border-color', 'red');
                        error = true;
                    } else {
                        $trackingNumber.css('border-color', '');
                    }
                    
                    // Validate tracking provider
                    if (!$trackingProvider.val() || $trackingProvider.val().trim() === '') {
                        if ($trackingProvider.siblings('.select2-container').length) {
                            $trackingProvider.siblings('.select2-container').find('.select2-selection').css('border-color', 'red');
                        } else {
                            $trackingProvider.css('border-color', 'red');
                        }
                        error = true;
                    } else {
                        if ($trackingProvider.siblings('.select2-container').length) {
                            $trackingProvider.siblings('.select2-container').find('.select2-selection').css('border-color', '#ddd');
                        } else {
                            $trackingProvider.css('border-color', '');
                        }
                    }
                    
                    // Validate date shipped
                    if (!$dateShipped.val() || $dateShipped.val().trim() === '') {
                        $dateShipped.css('border-color', 'red');
                        error = true;
                    } else {
                        $dateShipped.css('border-color', '');
                    }
                    
                    if (error) {
                        alert('Please fill in all required fields.');
                        return false;
                    }
                    
                    // Get order ID
                    var order_id = $form.find('#order_id').val();
                    if (!order_id) {
                        if (typeof woocommerce_admin_meta_boxes !== 'undefined' && woocommerce_admin_meta_boxes.post_id) {
                            order_id = woocommerce_admin_meta_boxes.post_id;
                        }
                    }
                    
                    if (!order_id) {
                        alert('Error: Order ID not found. Please refresh the page and try again.');
                        return false;
                    }
                    
                    // Get nonce
                    var nonce = $form.find('#wc_ast_inline_tracking_form_nonce').val();
                    if (!nonce) {
                        alert('Error: Security token is missing. Please refresh the page and try again.');
                        return false;
                    }
                    
                    // Get AJAX URL
                    var ajax_url = (typeof woocommerce_admin_meta_boxes !== 'undefined' && woocommerce_admin_meta_boxes.ajax_url) 
                        ? woocommerce_admin_meta_boxes.ajax_url 
                        : (typeof ajaxurl !== 'undefined' ? ajaxurl : '/wp-admin/admin-ajax.php');
                    
                    // Get change_order_to_shipped checkbox value
                    var change_order_to_shipped = $('input[name=change_order_to_shipped]:checked').val();
                    var checked = 'no';
                    if (change_order_to_shipped == 'change_order_to_partial_shipped') {
                        checked = 'change_order_to_partial_shipped';
                    } else if (change_order_to_shipped == 'change_order_to_shipped') {
                        checked = 'change_order_to_shipped';
                    } else if ($('input#change_order_to_shipped').prop('checked') == true) {
                        checked = 'change_order_to_shipped';
                    }
                    
                    // Block the popup
                    if ($.fn.block) {
                        $form.block({
                            message: null,
                            overlayCSS: {
                                background: '#fff',
                                opacity: 0.6
                            }
                        });
                    }
                    
                    // Send AJAX request
                    $.ajax({
                        url: ajax_url,
                        type: 'POST',
                        data: {
                            action: 'wc_shipment_tracking_save_form',
                            order_id: order_id,
                            tracking_provider: $trackingProvider.val(),
                            custom_tracking_provider: $form.find('#custom_tracking_provider').val() || '',
                            custom_tracking_link: $form.find('input#custom_tracking_link').val() || '',
                            tracking_number: $trackingNumber.val(),
                            tracking_product_code: $form.find('input#tracking_product_code').val() || '',
                            date_shipped: $dateShipped.val(),
                            change_order_to_shipped: checked,
                            security: nonce
                        },
                        success: function(response) {
                            if ($.fn.unblock) {
                                $form.unblock();
                            }
                            // Reload page to show new tracking item
                            location.reload();
                        },
                        error: function(xhr, status, error) {
                            if ($.fn.unblock) {
                                $form.unblock();
                            }
                            console.error('Fulfill order error:', error, xhr);
                            alert('Error adding tracking information. Please try again.');
                        }
                    });
                    
                    return false;
                });
            }
        };

        trackingWidget.init();
    }

})(jQuery);
