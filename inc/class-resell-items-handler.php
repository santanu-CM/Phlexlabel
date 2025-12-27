<?php
/**
 * Resell Items Handler Class
 *
 * Handles the Resell → Items dashboard page for managing resold auction products.
 *
 * @package Phlex_Theme
 * @since 1.0.0
 * @requires PHP 8.4
 */

declare(strict_types=1);

namespace Phlex_Theme;

// Prevent direct access.
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class Resell_Items_Handler
 *
 * Manages resold products dashboard functionality.
 *
 * @since 1.0.0
 */
final class Resell_Items_Handler
{
    /**
     * Singleton instance.
     */
    private static ?self $instance = null;

    /**
     * Private constructor to enforce singleton pattern.
     */
    private function __construct()
    {
        $this->init_hooks();
    }

    /**
     * Get singleton instance.
     *
     * @return self The Resell_Items_Handler instance.
     */
    public static function get_instance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Initialize WordPress hooks.
     *
     * @return void
     */
    private function init_hooks(): void
    {
        // Register endpoint.
        add_action('init', [$this, 'register_resell_items_endpoint']);
        add_filter('woocommerce_get_query_vars', [$this, 'add_resell_items_query_var']);
        add_action('woocommerce_account_resell-items_endpoint', [$this, 'render_resell_items_content'], 10, 1);

        // Add menu item.
        add_filter('woocommerce_account_menu_items', [$this, 'add_resell_items_menu_item'], 50);

        // AJAX handlers.
        add_action('wp_ajax_phlex_update_resold_product', [$this, 'ajax_update_resold_product']);
        add_action('wp_ajax_phlex_delete_resold_product_image', [$this, 'ajax_delete_product_image']);
        add_action('wp_ajax_phlex_upload_resold_product_image', [$this, 'ajax_upload_product_image']);

        // Prevent purchasing resold products if vendor hasn't set up payment methods.
        add_filter('woocommerce_is_purchasable', [$this, 'check_resold_product_purchasable'], 20, 2);
        
        // Show notice on product page if payment not configured.
        add_action('woocommerce_single_product_summary', [$this, 'show_payment_setup_notice'], 25);
    }

    /**
     * Register resell-items endpoint.
     *
     * @return void
     */
    public function register_resell_items_endpoint(): void
    {
        add_rewrite_endpoint('resell-items', EP_ROOT | EP_PAGES);

        // Flush rewrite rules once.
        if (get_option('phlex_resell_items_endpoint_registered') !== '1') {
            flush_rewrite_rules();
            update_option('phlex_resell_items_endpoint_registered', '1');
        }
    }

    /**
     * Add resell-items query var.
     *
     * @param array<string, string> $vars Query vars.
     * @return array<string, string> Modified query vars.
     */
    public function add_resell_items_query_var(array $vars): array
    {
        $vars['resell-items'] = 'resell-items';
        return $vars;
    }

    /**
     * Add Resell Items menu item (only for verified resellers).
     *
     * @param array<string, string> $items Menu items.
     * @return array<string, string> Modified menu items.
     */
    public function add_resell_items_menu_item(array $items): array
    {
        $user_id = get_current_user_id();
        
        if (!$user_id) {
            return $items;
        }

        // Check if user is verified reseller (check both meta keys for compatibility).
        $verification_status = get_user_meta($user_id, 'dokan_verification_status', true);
        if (empty($verification_status)) {
            $verification_status = get_user_meta($user_id, 'vendor_verification_status', true);
        }
        
        if ($verification_status !== 'approved') {
            return $items;
        }

        // Add or update resell-items menu item.
        // The Woocommerce_Handler will handle the parent structure.
        $items['resell-items'] = __('Items', 'phlex-theme');

        return $items;
    }

    /**
     * Render resell items content.
     *
     * @param string|int $value Endpoint value (may contain page number).
     * @return void
     */
    public function render_resell_items_content($value = ''): void
    {
        $user_id = get_current_user_id();

        if (!$user_id) {
            wp_die(__('You must be logged in to view this page.', 'phlex-theme'));
        }

        // Check verification status (check both meta keys for compatibility).
        $verification_status = get_user_meta($user_id, 'dokan_verification_status', true);
        if (empty($verification_status)) {
            $verification_status = get_user_meta($user_id, 'vendor_verification_status', true);
        }
        
        if ($verification_status !== 'approved') {
            echo '<div class="woocommerce-error">';
            echo '<p>' . esc_html__('You must be an approved reseller to access this page. Please complete your reseller verification.', 'phlex-theme') . '</p>';
            echo '<a href="' . esc_url(wc_get_account_endpoint_url('verify-yourself')) . '" class="button">' . esc_html__('Verify Yourself', 'phlex-theme') . '</a>';
            echo '</div>';
            return;
        }

        // Handle edit mode.
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $edit_id = isset($_GET['edit']) ? (int) $_GET['edit'] : 0;
        
        if ($edit_id > 0) {
            $this->render_edit_product($edit_id, $user_id);
        } else {
            $this->render_product_list($user_id);
        }
    }

    /**
     * Render product list.
     *
     * @param int $user_id User ID.
     * @return void
     */
    private function render_product_list(int $user_id): void
    {
        $products = $this->get_resold_products($user_id);
        
        $template_path = get_stylesheet_directory() . '/woocommerce/myaccount/resell-items.php';

        if (file_exists($template_path)) {
            include $template_path;
        } else {
            // Fallback template.
            ?>
            <div class="woocommerce-resell-items">
                <h2><?php esc_html_e('Resell Items', 'phlex-theme'); ?></h2>
                
                <?php if (empty($products)) : ?>
                    <div class="woocommerce-info">
                        <p><?php esc_html_e('You have no resold products yet.', 'phlex-theme'); ?></p>
                    </div>
                <?php else : ?>
                    <table class="woocommerce-orders-table shop_table shop_table_responsive my_account_orders">
                        <thead>
                            <tr>
                                <th><?php esc_html_e('Product', 'phlex-theme'); ?></th>
                                <th><?php esc_html_e('Price', 'phlex-theme'); ?></th>
                                <th><?php esc_html_e('Status', 'phlex-theme'); ?></th>
                                <th><?php esc_html_e('Actions', 'phlex-theme'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($products as $product) : ?>
                                <tr>
                                    <td>
                                        <?php echo wp_kses_post($product->get_image('thumbnail')); ?>
                                        <strong><?php echo esc_html($product->get_name()); ?></strong>
                                    </td>
                                    <td><?php echo wp_kses_post($product->get_price_html()); ?></td>
                                    <td><?php echo esc_html(ucfirst($product->get_status())); ?></td>
                                    <td>
                                        <a href="<?php echo esc_url(add_query_arg('edit', $product->get_id(), wc_get_account_endpoint_url('resell-items'))); ?>" class="button">
                                            <?php esc_html_e('Edit', 'phlex-theme'); ?>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
            <?php
        }
    }

    /**
     * Render edit product form.
     *
     * @param int $product_id Product ID.
     * @param int $user_id User ID.
     * @return void
     */
    private function render_edit_product(int $product_id, int $user_id): void
    {
        $product = wc_get_product($product_id);

        if (!$product) {
            echo '<div class="woocommerce-error"><p>' . esc_html__('Product not found.', 'phlex-theme') . '</p></div>';
            return;
        }

        // Verify ownership.
        if ((int) $product->get_meta('_dokan_product_author') !== $user_id && (int) get_post_field('post_author', $product_id) !== $user_id) {
            wp_die(__('You do not have permission to edit this product.', 'phlex-theme'));
        }

        // Verify it's a resold product.
        if ($product->get_meta('_is_resold_product') !== 'yes') {
            wp_die(__('This is not a resold product.', 'phlex-theme'));
        }

        $template_path = get_stylesheet_directory() . '/woocommerce/myaccount/resell-items-edit.php';

        if (file_exists($template_path)) {
            include $template_path;
        } else {
            // Fallback template.
            ?>
            <div class="woocommerce-resell-items-edit">
                <h2><?php esc_html_e('Edit Resold Product', 'phlex-theme'); ?></h2>
                <a href="<?php echo esc_url(wc_get_account_endpoint_url('resell-items')); ?>" class="button">
                    <?php esc_html_e('← Back to List', 'phlex-theme'); ?>
                </a>
                <form id="resold-product-edit-form" method="post">
                    <?php wp_nonce_field('phlex_update_resold_product', 'phlex_resold_product_nonce'); ?>
                    <input type="hidden" name="product_id" value="<?php echo esc_attr($product_id); ?>">
                    
                    <p>
                        <label><?php esc_html_e('Product Name', 'phlex-theme'); ?></label>
                        <input type="text" name="product_title" value="<?php echo esc_attr($product->get_name()); ?>" required>
                    </p>
                    
                    <p>
                        <label><?php esc_html_e('Description', 'phlex-theme'); ?></label>
                        <?php
                        wp_editor(
                            $product->get_description(),
                            'product_description',
                            [
                                'textarea_name' => 'product_description',
                                'media_buttons' => true,
                                'textarea_rows' => 10,
                            ]
                        );
                        ?>
                    </p>
                    
                    <p>
                        <label><?php esc_html_e('Regular Price', 'phlex-theme'); ?></label>
                        <input type="number" name="regular_price" step="0.01" value="<?php echo esc_attr($product->get_regular_price()); ?>" required>
                    </p>
                    
                    <p>
                        <label><?php esc_html_e('Sale Price', 'phlex-theme'); ?></label>
                        <input type="number" name="sale_price" step="0.01" value="<?php echo esc_attr($product->get_sale_price()); ?>">
                    </p>
                    
                    <p>
                        <button type="submit" class="button button-primary">
                            <?php esc_html_e('Update Product', 'phlex-theme'); ?>
                        </button>
                    </p>
                </form>
            </div>
            <?php
        }
    }

    /**
     * Get resold products for user.
     *
     * @param int $user_id User ID.
     * @return array<\WC_Product> Array of product objects.
     */
    public function get_resold_products(int $user_id): array
    {
        global $wpdb;

        // Get products that:
        // 1. Belong to user (post_author or _dokan_product_author)
        // 2. Have _is_resold_product = 'yes'
        // 3. Have _original_product_id
        // 4. Original auction was paid (_auction_payed = '1')
        $product_ids = $wpdb->get_col($wpdb->prepare(
            "SELECT DISTINCT p.ID
            FROM {$wpdb->posts} p
            INNER JOIN {$wpdb->postmeta} pm1 ON p.ID = pm1.post_id AND pm1.meta_key = '_is_resold_product' AND pm1.meta_value = 'yes'
            INNER JOIN {$wpdb->postmeta} pm2 ON p.ID = pm2.post_id AND pm2.meta_key = '_original_product_id'
            LEFT JOIN {$wpdb->postmeta} pm3 ON p.ID = pm3.post_id AND pm3.meta_key = '_dokan_product_author' AND pm3.meta_value = %d
            LEFT JOIN {$wpdb->posts} orig_p ON orig_p.ID = CAST(pm2.meta_value AS UNSIGNED)
            LEFT JOIN {$wpdb->postmeta} orig_pm ON orig_p.ID = orig_pm.post_id AND orig_pm.meta_key = '_auction_payed' AND orig_pm.meta_value = '1'
            WHERE p.post_type = 'product'
            AND p.post_status != 'trash'
            AND (p.post_author = %d OR pm3.meta_value = %d)
            AND (orig_pm.meta_value = '1' OR orig_p.ID IS NULL)
            ORDER BY p.post_date DESC",
            $user_id,
            $user_id,
            $user_id
        ));

        $products = [];
        foreach ($product_ids as $product_id) {
            $product = wc_get_product($product_id);
            if ($product instanceof \WC_Product) {
                $products[] = $product;
            }
        }

        return $products;
    }

    /**
     * AJAX handler to update resold product.
     *
     * @return void
     */
    public function ajax_update_resold_product(): void
    {
        check_ajax_referer('phlex_update_resold_product', 'nonce');

        $user_id = get_current_user_id();
        if (!$user_id) {
            wp_send_json_error(['message' => __('You must be logged in.', 'phlex-theme')]);
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Missing
        $product_id = isset($_POST['product_id']) ? (int) $_POST['product_id'] : 0;
        
        if ($product_id <= 0) {
            wp_send_json_error(['message' => __('Invalid product ID.', 'phlex-theme')]);
        }

        $product = wc_get_product($product_id);
        if (!$product) {
            wp_send_json_error(['message' => __('Product not found.', 'phlex-theme')]);
        }

        // Verify ownership.
        if ((int) $product->get_meta('_dokan_product_author') !== $user_id && (int) get_post_field('post_author', $product_id) !== $user_id) {
            wp_send_json_error(['message' => __('You do not have permission to edit this product.', 'phlex-theme')]);
        }

        // Verify it's a resold product.
        if ($product->get_meta('_is_resold_product') !== 'yes') {
            wp_send_json_error(['message' => __('This is not a resold product.', 'phlex-theme')]);
        }

        // Product title, description, and short description cannot be modified
        // These fields are disabled in the form and should not be updated

        // Update additional description.
        // phpcs:ignore WordPress.Security.NonceVerification.Missing
        if (isset($_POST['additional_description'])) {
            $additional_description = sanitize_textarea_field(wp_unslash($_POST['additional_description']));
            $product->update_meta_data('_resold_additional_description', $additional_description);
        }

        // Update required items checkboxes (at least one must be selected).
        // phpcs:ignore WordPress.Security.NonceVerification.Missing
        $display_box = isset($_POST['resold_display_box']) && $_POST['resold_display_box'] === 'yes' ? 'yes' : 'no';
        $certificate = isset($_POST['resold_certificate']) && $_POST['resold_certificate'] === 'yes' ? 'yes' : 'no';
        $screen_print = isset($_POST['resold_screen_print']) && $_POST['resold_screen_print'] === 'yes' ? 'yes' : 'no';

        // Validate that at least one checkbox is selected.
        if ($display_box !== 'yes' && $certificate !== 'yes' && $screen_print !== 'yes') {
            wp_send_json_error(['message' => __('Please select at least one item that is included with this product.', 'phlex-theme')]);
        }

        $product->update_meta_data('_resold_display_box', $display_box);
        $product->update_meta_data('_resold_certificate', $certificate);
        $product->update_meta_data('_resold_screen_print', $screen_print);

        // Update tracked shipping.
        // phpcs:ignore WordPress.Security.NonceVerification.Missing
        $tracked_shipping = isset($_POST['resold_tracked_shipping']) && $_POST['resold_tracked_shipping'] === 'yes' ? 'yes' : 'no';
        $product->update_meta_data('_resold_tracked_shipping', $tracked_shipping);

        // Update prices.
        // phpcs:ignore WordPress.Security.NonceVerification.Missing
        $regular_price = isset($_POST['regular_price']) ? sanitize_text_field(wp_unslash($_POST['regular_price'])) : '';
        // phpcs:ignore WordPress.Security.NonceVerification.Missing
        $sale_price = isset($_POST['sale_price']) ? sanitize_text_field(wp_unslash($_POST['sale_price'])) : '';

        if ($regular_price !== '') {
            $product->set_regular_price($regular_price);
        }

        if ($sale_price !== '') {
            $product->set_sale_price($sale_price);
        } else {
            $product->set_sale_price('');
        }

        // Update product status.
        // phpcs:ignore WordPress.Security.NonceVerification.Missing
        if (isset($_POST['product_status'])) {
            $status = sanitize_text_field(wp_unslash($_POST['product_status']));
            if (in_array($status, ['draft', 'pending', 'publish'], true)) {
                $product->set_status($status);
            }
        }

        // Save product before updating images (status needs to be saved first).
        $product->save();

        // Featured image cannot be modified - keep existing featured image
        // The form does not allow changing the featured image

        // Update gallery images.
        // phpcs:ignore WordPress.Security.NonceVerification.Missing
        if (isset($_POST['gallery_image_ids'])) {
            $gallery_ids_str = sanitize_text_field(wp_unslash($_POST['gallery_image_ids']));
            $gallery_ids = array_filter(array_map('intval', explode(',', $gallery_ids_str)));
            $product->set_gallery_image_ids($gallery_ids);
            $product->save();
        }

        wp_send_json_success(['message' => __('Product updated successfully.', 'phlex-theme')]);
    }

    /**
     * AJAX handler to delete product image.
     *
     * @return void
     */
    public function ajax_delete_product_image(): void
    {
        check_ajax_referer('phlex_resold_product_nonce', 'nonce');

        $user_id = get_current_user_id();
        if (!$user_id) {
            wp_send_json_error(['message' => __('You must be logged in.', 'phlex-theme')]);
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Missing
        $product_id = isset($_POST['product_id']) ? (int) $_POST['product_id'] : 0;
        // phpcs:ignore WordPress.Security.NonceVerification.Missing
        $image_id = isset($_POST['image_id']) ? (int) $_POST['image_id'] : 0;

        if ($product_id <= 0 || $image_id <= 0) {
            wp_send_json_error(['message' => __('Invalid parameters.', 'phlex-theme')]);
        }

        $product = wc_get_product($product_id);
        if (!$product) {
            wp_send_json_error(['message' => __('Product not found.', 'phlex-theme')]);
        }

        // Verify ownership.
        if ((int) $product->get_meta('_dokan_product_author') !== $user_id) {
            wp_send_json_error(['message' => __('You do not have permission.', 'phlex-theme')]);
        }

        // Check if it's featured image.
        $featured_id = get_post_thumbnail_id($product_id);
        if ($image_id === (int) $featured_id) {
            delete_post_thumbnail($product_id);
        } else {
            // Remove from gallery.
            $gallery_ids = $product->get_gallery_image_ids();
            $gallery_ids = array_diff($gallery_ids, [$image_id]);
            $product->set_gallery_image_ids($gallery_ids);
            $product->save();
        }

        wp_send_json_success(['message' => __('Image removed successfully.', 'phlex-theme')]);
    }

    /**
     * AJAX handler to upload product image with WebP conversion.
     *
     * @return void
     */
    public function ajax_upload_product_image(): void
    {
        // Verify nonce - use the same nonce action as the form
        // phpcs:ignore WordPress.Security.NonceVerification.Missing
        if (!isset($_POST['nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'])), 'phlex_update_resold_product')) {
            wp_send_json_error(['message' => __('Security check failed.', 'phlex-theme')]);
            return;
        }

        $user_id = get_current_user_id();
        if (!$user_id) {
            wp_send_json_error(['message' => __('You must be logged in.', 'phlex-theme')]);
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Missing
        $product_id = isset($_POST['product_id']) ? (int) $_POST['product_id'] : 0;
        // phpcs:ignore WordPress.Security.NonceVerification.Missing
        $image_type = isset($_POST['image_type']) ? sanitize_text_field(wp_unslash($_POST['image_type'])) : '';

        if ($product_id <= 0) {
            wp_send_json_error(['message' => __('Invalid product ID.', 'phlex-theme')]);
        }

        if (!in_array($image_type, ['featured', 'gallery'], true)) {
            wp_send_json_error(['message' => __('Invalid image type.', 'phlex-theme')]);
        }

        $product = wc_get_product($product_id);
        if (!$product) {
            wp_send_json_error(['message' => __('Product not found.', 'phlex-theme')]);
        }

        // Verify ownership.
        if ((int) $product->get_meta('_dokan_product_author') !== $user_id && (int) get_post_field('post_author', $product_id) !== $user_id) {
            wp_send_json_error(['message' => __('You do not have permission.', 'phlex-theme')]);
        }

        // Handle file upload.
        // phpcs:ignore WordPress.Security.NonceVerification.Missing
        if (empty($_FILES['image'])) {
            wp_send_json_error(['message' => __('No file uploaded.', 'phlex-theme')]);
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Missing
        $file = $_FILES['image'];

        // Validate file.
        if ($file['error'] !== UPLOAD_ERR_OK) {
            wp_send_json_error(['message' => __('File upload error.', 'phlex-theme')]);
        }

        // Convert to WebP.
        $webp_file = $this->convert_image_to_webp($file, $user_id);
        if (is_wp_error($webp_file)) {
            wp_send_json_error(['message' => $webp_file->get_error_message()]);
        }

        // Allow WebP uploads.
        add_filter('upload_mimes', [$this, 'allow_webp_upload']);
        add_filter('wp_check_filetype_and_ext', [$this, 'fix_webp_filetype'], 10, 5);

        // Upload file using wp_upload_bits (better for WebP files).
        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/media.php';
        require_once ABSPATH . 'wp-admin/includes/image.php';

        // Read the WebP file content.
        $webp_content = file_get_contents($webp_file['tmp_name']);
        if ($webp_content === false) {
            // Clean up temporary file.
            if (isset($webp_file['tmp_name']) && file_exists($webp_file['tmp_name']) && $webp_file['tmp_name'] !== $file['tmp_name']) {
                @unlink($webp_file['tmp_name']);
            }
            remove_filter('upload_mimes', [$this, 'allow_webp_upload']);
            remove_filter('wp_check_filetype_and_ext', [$this, 'fix_webp_filetype'], 10);
            wp_send_json_error(['message' => __('Failed to read converted file.', 'phlex-theme')]);
        }

        // Generate unique filename.
        $filename = sanitize_file_name('resold_' . $product_id . '_' . time() . '.webp');

        // Use wp_upload_bits to handle the upload properly.
        $upload_result = wp_upload_bits($filename, null, $webp_content);

        // Clean up temporary WebP file.
        if (isset($webp_file['tmp_name']) && file_exists($webp_file['tmp_name']) && $webp_file['tmp_name'] !== $file['tmp_name']) {
            @unlink($webp_file['tmp_name']);
        }

        remove_filter('upload_mimes', [$this, 'allow_webp_upload']);
        remove_filter('wp_check_filetype_and_ext', [$this, 'fix_webp_filetype'], 10);

        if ($upload_result['error']) {
            wp_send_json_error(['message' => $upload_result['error']]);
        }

        // Prepare upload result array in wp_handle_upload format.
        $uploaded = [
            'file' => $upload_result['file'],
            'url'  => $upload_result['url'],
            'type' => 'image/webp',
        ];

        // Create attachment.
        $attachment_data = [
            'post_mime_type' => 'image/webp',
            'post_title' => sanitize_file_name(pathinfo($uploaded['file'], PATHINFO_FILENAME)),
            'post_content' => '',
            'post_status' => 'inherit',
            'post_author' => $user_id,
        ];

        $attachment_id = wp_insert_attachment($attachment_data, $uploaded['file']);

        if (is_wp_error($attachment_id)) {
            if (file_exists($uploaded['file'])) {
                @unlink($uploaded['file']);
            }
            wp_send_json_error(['message' => __('Failed to create attachment.', 'phlex-theme')]);
        }

        // Generate attachment metadata.
        $attach_data = wp_generate_attachment_metadata($attachment_id, $uploaded['file']);
        wp_update_attachment_metadata($attachment_id, $attach_data);

        // Set as featured or add to gallery.
        if ($image_type === 'featured') {
            set_post_thumbnail($product_id, $attachment_id);
        } else {
            $gallery_ids = $product->get_gallery_image_ids();
            $gallery_ids[] = $attachment_id;
            $product->set_gallery_image_ids($gallery_ids);
            $product->save();
        }

        // Get 200x200 thumbnail URL
        $thumb_url = wp_get_attachment_image_url($attachment_id, [200, 200]);
        if (!$thumb_url) {
            // Fallback to thumbnail size
            $thumb_url = wp_get_attachment_image_url($attachment_id, 'thumbnail');
        }
        $full_url = wp_get_attachment_image_url($attachment_id, 'full');

        wp_send_json_success([
            'attachment_id' => $attachment_id,
            'url' => $thumb_url,
            'full_url' => $full_url,
            'message' => __('Image uploaded successfully.', 'phlex-theme'),
        ]);
    }

    /**
     * Convert image to WebP format.
     *
     * @param array<string, mixed> $file    Uploaded file data.
     * @param int                  $user_id User ID.
     * @return array<string, mixed>|\WP_Error Modified file array or WP_Error on failure.
     */
    private function convert_image_to_webp(array $file, int $user_id): array|\WP_Error
    {
        // Check if WebP conversion is available.
        if (!function_exists('imagecreatefromjpeg') && !function_exists('imagecreatefrompng') && !function_exists('imagewebp')) {
            return new \WP_Error('webp_not_available', __('WebP conversion is not available on this server.', 'phlex-theme'));
        }

        $image_info = getimagesize($file['tmp_name']);
        if ($image_info === false) {
            return new \WP_Error('invalid_image', __('Invalid image file.', 'phlex-theme'));
        }

        $mime_type = $image_info['mime'];
        $source_image = null;

        // Load source image based on type.
        switch ($mime_type) {
            case 'image/jpeg':
            case 'image/jpg':
                if (function_exists('imagecreatefromjpeg')) {
                    $source_image = imagecreatefromjpeg($file['tmp_name']);
                }
                break;
            case 'image/png':
                if (function_exists('imagecreatefrompng')) {
                    $source_image = imagecreatefrompng($file['tmp_name']);
                    // Preserve transparency for PNG.
                    imagealphablending($source_image, false);
                    imagesavealpha($source_image, true);
                }
                break;
            case 'image/webp':
                // Already WebP, return as-is.
                return $file;
            default:
                return new \WP_Error('unsupported_format', __('Unsupported image format. Only JPEG and PNG are supported.', 'phlex-theme'));
        }

        if ($source_image === null || $source_image === false) {
            return new \WP_Error('image_load_error', __('Failed to load image for conversion.', 'phlex-theme'));
        }

        // Create WebP file path.
        $webp_path = $file['tmp_name'] . '.webp';

        // Convert to WebP with quality 85.
        if (!function_exists('imagewebp')) {
            imagedestroy($source_image);
            return new \WP_Error('webp_not_supported', __('WebP conversion is not supported on this server.', 'phlex-theme'));
        }

        $quality = 85;
        if (!imagewebp($source_image, $webp_path, $quality)) {
            imagedestroy($source_image);
            return new \WP_Error('webp_conversion_error', __('Failed to convert image to WebP format.', 'phlex-theme'));
        }

        imagedestroy($source_image);

        // Update file array with WebP version.
        $file['tmp_name'] = $webp_path;
        $file['type'] = 'image/webp';
        $file['size'] = filesize($webp_path);
        $file['name'] = preg_replace('/\.(jpg|jpeg|png)$/i', '.webp', $file['name']);

        return $file;
    }

    /**
     * Allow WebP uploads.
     *
     * @param array<string, string> $mimes MIME types.
     * @return array<string, string> Modified MIME types.
     */
    public function allow_webp_upload(array $mimes): array
    {
        $mimes['webp'] = 'image/webp';
        return $mimes;
    }

    /**
     * Fix WebP filetype detection.
     *
     * @param array<string, string> $data     File data.
     * @param string                 $file     File path.
     * @param string                 $filename Filename.
     * @param array<string, string>  $mimes    MIME types.
     * @param string                 $real_mime Real MIME type.
     * @return array<string, string> Modified file data.
     */
    public function fix_webp_filetype(array $data, string $file, string $filename, array $mimes, string $real_mime): array
    {
        if (str_ends_with($filename, '.webp')) {
            $data['ext'] = 'webp';
            $data['type'] = 'image/webp';
        }
        return $data;
    }

    /**
     * Check if resold product is purchasable based on vendor payment setup.
     *
     * @param bool        $purchasable Whether product is purchasable.
     * @param \WC_Product $product     Product object.
     * @return bool Modified purchasable status.
     */
    public function check_resold_product_purchasable(bool $purchasable, \WC_Product $product): bool
    {
        // If already not purchasable, return early.
        if (!$purchasable) {
            return $purchasable;
        }

        // Check if this is a resold product.
        if ($product->get_meta('_is_resold_product') !== 'yes') {
            return $purchasable;
        }

        // Get vendor ID from product.
        $vendor_id = (int) $product->get_meta('_dokan_product_author');
        if (!$vendor_id) {
            $vendor_id = (int) get_post_field('post_author', $product->get_id());
        }

        if (!$vendor_id) {
            return false; // No vendor found, make non-purchasable.
        }

        // Check if vendor has payment methods configured.
        if (!function_exists('dokan_get_seller_active_withdraw_methods')) {
            return $purchasable; // Dokan not available, allow purchase.
        }

        $active_methods = dokan_get_seller_active_withdraw_methods($vendor_id);

        // If no active payment methods, make product non-purchasable.
        if (empty($active_methods) || !is_array($active_methods) || count($active_methods) === 0) {
            return false;
        }

        // Check if at least one payment method is properly configured.
        $has_configured_method = false;
        
        // Try to use Dokan's Settings API to check if payment method is connected.
        if (class_exists('\WeDevs\Dokan\Dashboard\Templates\Settings')) {
            $settings_api = new \WeDevs\Dokan\Dashboard\Templates\Settings();
            
            foreach ($active_methods as $method_id) {
                if (method_exists($settings_api, 'is_seller_connected')) {
                    if ($settings_api->is_seller_connected($method_id, $vendor_id)) {
                        $has_configured_method = true;
                        break;
                    }
                }
            }
        }
        
        // Fallback: check if payment settings exist in user meta.
        if (!$has_configured_method) {
            $store_settings = get_user_meta($vendor_id, 'dokan_profile_settings', true);
            if (!empty($store_settings['payment']) && is_array($store_settings['payment'])) {
                foreach ($store_settings['payment'] as $method_id => $method_settings) {
                    if (!empty($method_settings) && is_array($method_settings)) {
                        // Check if at least one required field is filled.
                        $has_data = false;
                        foreach ($method_settings as $key => $value) {
                            if (!empty($value) && $key !== 'method') {
                                $has_data = true;
                                break;
                            }
                        }
                        if ($has_data) {
                            $has_configured_method = true;
                            break;
                        }
                    }
                }
            }
        }

        return $has_configured_method;
    }

    /**
     * Show notice on product page if vendor hasn't set up payment methods.
     *
     * @return void
     */
    public function show_payment_setup_notice(): void
    {
        global $product;

        if (!$product instanceof \WC_Product) {
            return;
        }

        // Check if this is a resold product.
        if ($product->get_meta('_is_resold_product') !== 'yes') {
            return;
        }

        // Get vendor ID.
        $vendor_id = (int) $product->get_meta('_dokan_product_author');
        if (!$vendor_id) {
            $vendor_id = (int) get_post_field('post_author', $product->get_id());
        }

        if (!$vendor_id) {
            return;
        }

        // Check if product is purchasable (if not, payment likely not set up).
        if ($product->is_purchasable()) {
            return; // Product is purchasable, no notice needed.
        }

        // Check if vendor has payment methods configured.
        if (!function_exists('dokan_get_seller_active_withdraw_methods')) {
            return;
        }

        $active_methods = dokan_get_seller_active_withdraw_methods($vendor_id);

        // If no active payment methods or not properly configured, show notice.
        if (empty($active_methods) || !is_array($active_methods) || count($active_methods) === 0) {
            echo '<div class="woocommerce-info woocommerce-message resold-product-payment-notice">';
            echo '<p><strong>' . esc_html__('Product Currently Unavailable', 'phlex-theme') . '</strong></p>';
            echo '<p>' . esc_html__('This product is temporarily unavailable for purchase. The seller needs to complete their payment setup before orders can be accepted.', 'phlex-theme') . '</p>';
            echo '</div>';
            return;
        }

        // Check if payment methods are configured.
        $has_configured_method = false;
        if (class_exists('\WeDevs\Dokan\Dashboard\Templates\Settings')) {
            $settings_api = new \WeDevs\Dokan\Dashboard\Templates\Settings();
            foreach ($active_methods as $method_id) {
                if (method_exists($settings_api, 'is_seller_connected')) {
                    if ($settings_api->is_seller_connected($method_id, $vendor_id)) {
                        $has_configured_method = true;
                        break;
                    }
                }
            }
        }

        if (!$has_configured_method) {
            $store_settings = get_user_meta($vendor_id, 'dokan_profile_settings', true);
            if (!empty($store_settings['payment']) && is_array($store_settings['payment'])) {
                foreach ($store_settings['payment'] as $method_settings) {
                    if (!empty($method_settings) && is_array($method_settings)) {
                        foreach ($method_settings as $key => $value) {
                            if (!empty($value) && $key !== 'method') {
                                $has_configured_method = true;
                                break 2;
                            }
                        }
                    }
                }
            }
        }

        if (!$has_configured_method) {
            echo '<div class="woocommerce-info woocommerce-message resold-product-payment-notice">';
            echo '<p><strong>' . esc_html__('Product Currently Unavailable', 'phlex-theme') . '</strong></p>';
            echo '<p>' . esc_html__('This product is temporarily unavailable for purchase. The seller needs to complete their payment setup before orders can be accepted.', 'phlex-theme') . '</p>';
            echo '</div>';
        }
    }
}

