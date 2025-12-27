<?php
/**
 * Resell Items Edit Template
 *
 * Edit form for resold products.
 *
 * @package Phlex_Theme
 * @since 1.0.0
 */

declare(strict_types=1);

// Prevent direct access.
if (!defined('ABSPATH')) {
    exit;
}

$user_id = get_current_user_id();
$product_id = isset($_GET['edit']) ? (int) $_GET['edit'] : 0;
$product = wc_get_product($product_id);

if (!$product) {
    echo '<div class="woocommerce-error"><p>' . esc_html__('Product not found.', 'phlex-theme') . '</p></div>';
    return;
}

$original_id = $product->get_meta('_original_product_id');
$featured_image_id = get_post_thumbnail_id($product_id);
$gallery_ids = $product->get_gallery_image_ids();
?>

<div class="woocommerce-resell-items-edit">
    <div class="resell-items-header">
        <h2><?php esc_html_e('Edit Resold Product', 'phlex-theme'); ?></h2>
        <a href="<?php echo esc_url(wc_get_account_endpoint_url('resell-items')); ?>" class="button back-button">
            <?php esc_html_e('← Back to List', 'phlex-theme'); ?>
        </a>
    </div>


    <form id="resold-product-edit-form" class="resold-product-form" method="post" enctype="multipart/form-data">
        <?php wp_nonce_field('phlex_update_resold_product', 'phlex_resold_product_nonce'); ?>
        <input type="hidden" name="action" value="phlex_update_resold_product">
        <input type="hidden" name="product_id" value="<?php echo esc_attr($product_id); ?>">
        <input type="hidden" name="nonce" value="<?php echo esc_attr(wp_create_nonce('phlex_update_resold_product')); ?>">

        <div class="resold-product-fields">
            <!-- Product Title -->
            <div class="form-field">
                <label for="product_title"><?php esc_html_e('Product Name', 'phlex-theme'); ?> <span class="required">*</span></label>
                <input type="text" id="product_title" name="product_title" value="<?php echo esc_attr($product->get_name()); ?>" readonly class="regular-text" style="background-color: #f5f5f5; cursor: not-allowed;">
                <p class="description"><?php esc_html_e('Product name cannot be modified.', 'phlex-theme'); ?></p>
            </div>

            <!-- Short Description -->
            <div class="form-field">
                <label for="product_short_description"><?php esc_html_e('Short Description', 'phlex-theme'); ?></label>
                <textarea id="product_short_description" name="product_short_description" rows="3" class="large-text" readonly style="background-color: #f5f5f5; cursor: not-allowed;"><?php echo esc_textarea($product->get_short_description()); ?></textarea>
            </div>

            <!-- Description -->
            <div class="form-field">
                <label for="product_description"><?php esc_html_e('Description', 'phlex-theme'); ?></label>
                <div id="product_description_readonly" style="background-color: #f5f5f5; padding: 10px; border: 1px solid #ddd; border-radius: 4px; min-height: 200px; cursor: not-allowed;">
                    <?php echo wp_kses_post($product->get_description()); ?>
                </div>
                <input type="hidden" name="product_description" value="<?php echo esc_attr($product->get_description()); ?>">
                <p class="description"><?php esc_html_e('Description cannot be modified.', 'phlex-theme'); ?></p>
            </div>

            <!-- Product Status -->
            <div class="form-field">
                <label for="product_status"><?php esc_html_e('Product Status', 'phlex-theme'); ?></label>
                <select id="product_status" name="product_status" class="regular-text">
                    <option value="draft" <?php selected($product->get_status(), 'draft'); ?>><?php esc_html_e('Draft', 'phlex-theme'); ?></option>
                    <option value="pending" <?php selected($product->get_status(), 'pending'); ?>><?php esc_html_e('Pending Review', 'phlex-theme'); ?></option>
                    <option value="publish" <?php selected($product->get_status(), 'publish'); ?>><?php esc_html_e('Published', 'phlex-theme'); ?></option>
                </select>
                <p class="description"><?php esc_html_e('Set the product status. Published products will be visible to customers.', 'phlex-theme'); ?></p>
            </div>

            <!-- Pricing -->
            <div class="form-field-group pricing-fields">
                <h3><?php esc_html_e('Pricing', 'phlex-theme'); ?></h3>
                
                <div class="form-field">
                    <label for="regular_price"><?php esc_html_e('Regular Price', 'phlex-theme'); ?> (<?php echo esc_html(get_woocommerce_currency_symbol()); ?>) <span class="required">*</span></label>
                    <input type="number" id="regular_price" name="regular_price" step="0.01" min="0" value="<?php echo esc_attr($product->get_regular_price()); ?>" required class="regular-text">
                </div>

                <div class="form-field">
                    <label for="sale_price"><?php esc_html_e('Sale Price', 'phlex-theme'); ?> (<?php echo esc_html(get_woocommerce_currency_symbol()); ?>)</label>
                    <input type="number" id="sale_price" name="sale_price" step="0.01" min="0" value="<?php echo esc_attr($product->get_sale_price()); ?>" class="regular-text">
                    <p class="description"><?php esc_html_e('Leave empty to remove sale price.', 'phlex-theme'); ?></p>
                </div>
            </div>

            <!-- Additional Description -->
            <div class="form-field-group additional-info-fields">
                <h3><?php esc_html_e('Additional Information', 'phlex-theme'); ?></h3>
                
                <div class="form-field">
                    <label for="additional_description"><?php esc_html_e('Additional Description', 'phlex-theme'); ?></label>
                    <textarea id="additional_description" name="additional_description" rows="5" class="large-text" placeholder="<?php esc_attr_e('Add condition notes, context, extras, etc.', 'phlex-theme'); ?>"><?php echo esc_textarea($product->get_meta('_resold_additional_description', true)); ?></textarea>
                    <p class="description"><?php esc_html_e('Optional: Add any additional information such as condition notes, context, or extras.', 'phlex-theme'); ?></p>
                </div>
            </div>

            <!-- Required Items Included -->
            <div class="form-field-group required-items-fields">
                <h3><?php esc_html_e('Items Included', 'phlex-theme'); ?></h3>
                <p class="description"><?php esc_html_e('Please select at least one item that is included with this product.', 'phlex-theme'); ?></p>
                
                <div class="form-field checkbox-group" id="required-items-group">
                    <label class="checkbox-label">
                        <input type="checkbox" name="resold_display_box" value="yes" <?php checked($product->get_meta('_resold_display_box', true), 'yes'); ?>>
                        <span><?php esc_html_e('Original display box included', 'phlex-theme'); ?></span>
                    </label>
                    
                    <label class="checkbox-label">
                        <input type="checkbox" name="resold_certificate" value="yes" <?php checked($product->get_meta('_resold_certificate', true), 'yes'); ?>>
                        <span><?php esc_html_e('Certificate of authenticity included', 'phlex-theme'); ?></span>
                    </label>
                    
                    <label class="checkbox-label">
                        <input type="checkbox" name="resold_screen_print" value="yes" <?php checked($product->get_meta('_resold_screen_print', true), 'yes'); ?>>
                        <span><?php esc_html_e('Original screen print', 'phlex-theme'); ?></span>
                    </label>
                </div>
                <p class="error-message" id="required-items-error" style="display: none; color: #dc3232; margin-top: 10px;">
                    <?php esc_html_e('Please select at least one item that is included.', 'phlex-theme'); ?>
                </p>
            </div>

            <!-- Shipping Options -->
            <div class="form-field-group shipping-fields">
                <h3><?php esc_html_e('Shipping Options', 'phlex-theme'); ?></h3>
                
                <div class="form-field">
                    <label class="checkbox-label">
                        <input type="checkbox" name="resold_tracked_shipping" value="yes" <?php checked($product->get_meta('_resold_tracked_shipping', true), 'yes'); ?>>
                        <span><?php esc_html_e('I offer tracked shipping for this product', 'phlex-theme'); ?></span>
                    </label>
                    <p class="description"><?php esc_html_e('Check this box if you provide tracked shipping for this resold product.', 'phlex-theme'); ?></p>
                </div>
            </div>

            <!-- Featured Image -->
            <div class="form-field-group image-fields">
                <h3><?php esc_html_e('Product Images', 'phlex-theme'); ?></h3>
                
                <div class="form-field">
                    <label><?php esc_html_e('Featured Image', 'phlex-theme'); ?></label>
                    <div class="custom-image-upload-wrapper featured-image-upload">
                        <div class="image-preview-container">
                            <?php if ($featured_image_id) : 
                                // Get 200x200 thumbnail
                                $featured_thumb = wp_get_attachment_image_url($featured_image_id, [200, 200]);
                                if (!$featured_thumb) {
                                    // Fallback: generate thumbnail URL
                                    $featured_thumb = wp_get_attachment_image_url($featured_image_id, 'thumbnail');
                                }
                                $featured_full = wp_get_attachment_image_url($featured_image_id, 'full');
                            ?>
                                <div class="image-preview-item" data-image-id="<?php echo esc_attr($featured_image_id); ?>">
                                    <div class="image-wrapper">
                                        <img src="<?php echo esc_url($featured_thumb); ?>" alt="Featured" class="preview-image" data-full="<?php echo esc_url($featured_full); ?>" width="200" height="200">
                                        <div class="image-overlay">
                                            <button type="button" class="zoom-image" title="<?php esc_attr_e('Zoom', 'phlex-theme'); ?>">
                                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                    <circle cx="11" cy="11" r="8"></circle>
                                                    <path d="m21 21-4.35-4.35"></path>
                                                </svg>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                        <p class="description"><?php esc_html_e('Featured image cannot be modified.', 'phlex-theme'); ?></p>
                        <input type="hidden" name="featured_image_id" id="featured_image_id" value="<?php echo esc_attr($featured_image_id); ?>">
                    </div>
                </div>

                <!-- Gallery Images -->
                <div class="form-field">
                    <label><?php esc_html_e('Gallery Images', 'phlex-theme'); ?></label>
                    <div class="custom-image-upload-wrapper gallery-images-upload">
                        <div class="drag-drop-zone" data-type="gallery" id="gallery-upload-zone">
                            <div class="drag-drop-content">
                                <svg class="upload-icon" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                    <polyline points="17 8 12 3 7 8"></polyline>
                                    <line x1="12" y1="3" x2="12" y2="15"></line>
                                </svg>
                                <p class="upload-text"><?php esc_html_e('Drag & drop images here or click to browse', 'phlex-theme'); ?></p>
                                <p class="upload-hint"><?php esc_html_e('Multiple images allowed. Images will be converted to WebP format', 'phlex-theme'); ?></p>
                            </div>
                            <input type="file" class="file-input" accept="image/*" multiple data-type="gallery" style="display: none;">
                        </div>
                        <div class="gallery-images-grid">
                            <?php if (!empty($gallery_ids)) : ?>
                                <?php foreach ($gallery_ids as $gallery_id) : 
                                    // Get 200x200 thumbnail
                                    $gallery_thumb = wp_get_attachment_image_url($gallery_id, [200, 200]);
                                    if (!$gallery_thumb) {
                                        // Fallback: generate thumbnail URL
                                        $gallery_thumb = wp_get_attachment_image_url($gallery_id, 'thumbnail');
                                    }
                                    $gallery_full = wp_get_attachment_image_url($gallery_id, 'full');
                                ?>
                                    <div class="image-preview-item existing-gallery-image" data-image-id="<?php echo esc_attr($gallery_id); ?>" data-is-existing="true">
                                        <div class="image-wrapper">
                                            <img src="<?php echo esc_url($gallery_thumb); ?>" alt="Gallery" class="preview-image" data-full="<?php echo esc_url($gallery_full); ?>" width="200" height="200">
                                            <div class="image-overlay">
                                                <button type="button" class="zoom-image" title="<?php esc_attr_e('Zoom', 'phlex-theme'); ?>">
                                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                        <circle cx="11" cy="11" r="8"></circle>
                                                        <path d="m21 21-4.35-4.35"></path>
                                                    </svg>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                        <div class="upload-progress" style="display: none;">
                            <div class="progress-bar">
                                <div class="progress-fill"></div>
                            </div>
                            <span class="progress-text">0%</span>
                        </div>
                        <input type="hidden" name="gallery_image_ids" id="gallery_image_ids" value="<?php echo esc_attr(implode(',', $gallery_ids)); ?>">
                    </div>
                </div>
            </div>

            <!-- Submit Button -->
            <div class="form-actions">
                <button type="submit" class="button button-primary button-large">
                    <?php esc_html_e('Update Product', 'phlex-theme'); ?>
                </button>
                <a href="<?php echo esc_url(wc_get_account_endpoint_url('resell-items')); ?>" class="button">
                    <?php esc_html_e('Cancel', 'phlex-theme'); ?>
                </a>
            </div>
        </div>
    </form>

    <div id="resold-product-messages" class="resold-product-messages"></div>
</div>

