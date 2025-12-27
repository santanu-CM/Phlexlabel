<?php
/**
 * Ajax Handler Class
 *
 * Handles all AJAX requests including sell again functionality,
 * product creation from orders, and other async operations.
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
 * Class Ajax_Handler
 *
 * Manages all AJAX callbacks for the theme.
 *
 * @since 1.0.0
 */
final class Ajax_Handler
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
     * @return self The Ajax_Handler instance.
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
        add_action('wp_ajax_sell_again_order_product', [$this, 'handle_sell_again']);
        add_action('wp_ajax_nopriv_sell_again_order_product', [$this, 'handle_sell_again']);

        // Verify AJAX action is registered.
        add_action('init', [$this, 'verify_ajax_action']);
    }

    /**
     * Verify AJAX action is registered (for debugging).
     *
     * @return void
     */
    public function verify_ajax_action(): void
    {
        // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
        error_log('Sell Again action exists: ' . (has_action('wp_ajax_sell_again_order_product') ? 'Yes' : 'No'));
    }

    /**
     * Handle sell again AJAX request.
     *
     * Publishes a product when vendor clicks "Sell Again" button.
     *
     * @return void
     */
    public function handle_sell_again(): void
    {
        try {
            ob_start();

            if (!check_ajax_referer('sell-again-nonce', 'nonce', false)) {
                throw new \Exception(__('Invalid nonce.', 'phlex-theme'));
            }

            $user_id = get_current_user_id();

            if (!$user_id) {
                throw new \Exception(__('User not logged in.', 'phlex-theme'));
            }

            // Check vendor verification.
            $verification_status = get_user_meta($user_id, 'dokan_verification_status', true);

            if ($verification_status !== 'approved') {
                wp_send_json_error(['redirect' => '/kyc-verification']);
                return;
            }

            // phpcs:ignore WordPress.Security.NonceVerification.Missing
            $product_id = isset($_POST['product_id']) ? (int) $_POST['product_id'] : 0;

            if ($product_id <= 0) {
                throw new \Exception(
                    sprintf(
                        /* translators: %d: product ID */
                        __('Invalid product ID: %d', 'phlex-theme'),
                        $product_id
                    )
                );
            }

            $product = wc_get_product($product_id);

            if (!$product instanceof \WC_Product) {
                throw new \Exception(__('Product not found.', 'phlex-theme'));
            }

            $updated = wp_update_post([
                'ID'          => $product_id,
                'post_status' => 'publish',
            ]);

            if (is_wp_error($updated)) {
                throw new \Exception(__('Failed to update product status.', 'phlex-theme'));
            }

            ob_end_clean();
            wp_send_json_success(__('Product has been published successfully.', 'phlex-theme'));

        } catch (\Exception $e) {
            ob_end_clean();
            // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
            error_log('Sell Again Error: ' . $e->getMessage());
            wp_send_json_error($e->getMessage());
        }
    }

    /**
     * Create product from order for vendor.
     *
     * @param \WC_Order $order     The order object.
     * @param int       $vendor_id The vendor ID.
     * @return array<int> Array of created product IDs.
     */
    public function create_product_from_order(\WC_Order $order, int $vendor_id): array
    {
        $items          = $order->get_items();
        $added_products = [];

        foreach ($items as $item) {
            $product = $item->get_product();

            if (!$product instanceof \WC_Product) {
                continue;
            }

            // Check if product was already added by vendor.
            if ($this->was_product_added_by_vendor($product, $vendor_id)) {
                continue;
            }

            $new_product_id = $this->create_resold_product($product, $vendor_id, $item->get_id());

            if ($new_product_id) {
                $added_products[] = $new_product_id;
            }
        }

        return $added_products;
    }

    /**
     * Check if product was previously added by vendor.
     *
     * @param \WC_Product $product   The original product.
     * @param int         $vendor_id The vendor ID.
     * @return bool True if already added.
     */
    private function was_product_added_by_vendor(\WC_Product $product, int $vendor_id): bool
    {
        $args = [
            'post_type'      => 'product',
            'post_status'    => 'any',
            'author'         => $vendor_id,
            'posts_per_page' => 1,
            'meta_query'     => [
                'relation' => 'AND',
                [
                    'key'     => '_dokan_product_author',
                    'value'   => $vendor_id,
                    'compare' => '=',
                ],
                [
                    'key'     => '_original_product_id',
                    'value'   => $product->get_id(),
                    'compare' => '=',
                ],
            ],
        ];

        $existing_products = get_posts($args);

        return !empty($existing_products);
    }

    /**
     * Create a resold product from original.
     *
     * @param \WC_Product $product   The original product.
     * @param int         $vendor_id The vendor ID.
     * @param int         $item_id   The order item ID (optional, defaults to product ID for auctions).
     * @return int|null New product ID or null on failure.
     */
    public function create_resold_product(\WC_Product $product, int $vendor_id, int $item_id = 0): ?int
    {
        // Use product ID if item_id is not provided (for auctions).
        $unique_id = $item_id > 0 ? $item_id : $product->get_id();
        $unique_date = gmdate('Y-m-d H:i:s', strtotime('-' . $unique_id . ' minutes', current_time('timestamp')));

        $new_product = [
            'post_content' => $product->get_description(),
            'post_status'  => 'pending',
            'post_title'   => $product->get_name(),
            'post_type'    => 'product',
            'post_author'  => $vendor_id,
            'post_date'    => $unique_date,
            'post_date_gmt' => get_gmt_from_date($unique_date),
        ];

        $new_product_id = wp_insert_post($new_product);

        if (is_wp_error($new_product_id)) {
            return null;
        }

        // Set product type.
        wp_set_object_terms($new_product_id, 'simple', 'product_type');

        // Set product meta.
        $this->set_resold_product_meta($new_product_id, $product, $vendor_id);

        // Set categories.
        $categories   = wp_get_post_terms($product->get_id(), 'product_cat');
        $category_ids = wp_list_pluck($categories, 'term_id');
        wp_set_object_terms($new_product_id, $category_ids, 'product_cat');

        // Set images.
        set_post_thumbnail($new_product_id, get_post_thumbnail_id($product->get_id()));
        $gallery_ids = $product->get_gallery_image_ids();
        update_post_meta($new_product_id, '_product_image_gallery', implode(',', $gallery_ids));

        // Dokan integration.
        if (function_exists('dokan_override_product_author')) {
            $new_product = wc_get_product($new_product_id);
            if ($new_product instanceof \WC_Product) {
                dokan_override_product_author($new_product, $vendor_id);
            } else {
                error_log('Phlex: ERROR - Could not load product ' . $new_product_id . ' for dokan_override_product_author');
            }
        }

        // Update status based on Dokan settings.
        if (function_exists('dokan_get_option')) {
            $product_status = dokan_get_option('product_status', 'dokan_selling', 'pending');
            wp_update_post(['ID' => $new_product_id, 'post_status' => $product_status]);
            update_post_meta($new_product_id, '_dokan_product_status', $product_status);
        }

        // Trigger Dokan hooks.
        if (function_exists('dokan_process_product_meta')) {
            dokan_process_product_meta($new_product_id);
        }

        return $new_product_id;
    }

    /**
     * Set meta data for resold product.
     *
     * @param int         $new_product_id The new product ID.
     * @param \WC_Product $product        The original product.
     * @param int         $vendor_id      The vendor ID.
     * @return void
     */
    public function set_resold_product_meta(int $new_product_id, \WC_Product $product, int $vendor_id): void
    {
        $meta_data = [
            '_regular_price'        => $product->get_regular_price(),
            '_sale_price'           => $product->get_sale_price(),
            '_price'                => $product->get_price(),
            '_sku'                  => $product->get_sku(),
            '_stock'                => $product->get_stock_quantity(),
            '_weight'               => $product->get_weight(),
            '_length'               => $product->get_length(),
            '_width'                => $product->get_width(),
            '_height'               => $product->get_height(),
            'dokan_product_author'  => $vendor_id,
            '_dokan_product_author' => $vendor_id,
            '_catalog_visibility'   => 'visible',
            '_manage_stock'         => 'no',
            '_stock_status'         => 'instock',
            '_sold_individually'    => 'yes', // Prevent multiple additions to cart.
            '_original_product_id'  => $product->get_id(),
            '_is_resold_product'    => 'yes',
        ];

        foreach ($meta_data as $key => $value) {
            update_post_meta($new_product_id, $key, $value);
        }
    }
}



