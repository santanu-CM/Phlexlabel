<?php
/**
 * Incoming Orders Handler Class
 *
 * Handles the Resell → Incoming Orders dashboard page for managing vendor orders.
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
 * Class Incoming_Orders_Handler
 *
 * Manages incoming orders dashboard functionality for vendors/resellers.
 *
 * @since 1.0.0
 */
final class Incoming_Orders_Handler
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
     * @return self The Incoming_Orders_Handler instance.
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
        add_action('init', [$this, 'register_incoming_orders_endpoint']);
        add_filter('woocommerce_get_query_vars', [$this, 'add_incoming_orders_query_var']);
        add_action('woocommerce_account_incoming-orders_endpoint', [$this, 'render_incoming_orders_content'], 10, 1);

        // AJAX handlers for order management.
        add_action('wp_ajax_phlex_update_order_status', [$this, 'ajax_update_order_status']);
        add_action('wp_ajax_phlex_add_order_note', [$this, 'ajax_add_order_note']);
        add_action('wp_ajax_phlex_send_invoice', [$this, 'ajax_send_invoice']);

        // Enqueue scripts and styles for shipment tracking.
        add_action('wp_enqueue_scripts', [$this, 'enqueue_shipment_tracking_assets']);
    }

    /**
     * Register incoming-orders endpoint.
     *
     * @return void
     */
    public function register_incoming_orders_endpoint(): void
    {
        add_rewrite_endpoint('incoming-orders', EP_ROOT | EP_PAGES);

        // Flush rewrite rules once.
        if (get_option('phlex_incoming_orders_endpoint_registered') !== '1') {
            flush_rewrite_rules();
            update_option('phlex_incoming_orders_endpoint_registered', '1');
        }
    }

    /**
     * Add incoming-orders query var.
     *
     * @param array<string> $vars Query vars.
     * @return array<string>
     */
    public function add_incoming_orders_query_var(array $vars): array
    {
        $vars[] = 'incoming-orders';
        return $vars;
    }

    /**
     * Render incoming orders content.
     *
     * @param string|int $value Endpoint value (may contain page number or be empty).
     * @return void
     */
    public function render_incoming_orders_content($value = ''): void
    {
        $current_user_id = get_current_user_id();
        
        // Check if user is a vendor.
        if (!function_exists('dokan_is_user_seller') || !dokan_is_user_seller($current_user_id)) {
            echo '<div class="woocommerce-message woocommerce-message--info woocommerce-info">';
            echo esc_html__('You must be a verified vendor to view incoming orders.', 'phlex-theme');
            echo '</div>';
            return;
        }

        // Get order ID from query string if viewing order details.
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $order_id = isset($_GET['view']) ? absint($_GET['view']) : 0;

        if ($order_id > 0) {
            $this->render_order_details($order_id, $current_user_id);
        } else {
            // Get current page from query string or endpoint value.
            $current_page = 1;
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            if (isset($_GET['paged'])) {
                $current_page = absint($_GET['paged']);
            } elseif (!empty($value)) {
                $current_page = absint($value);
            }
            if ($current_page < 1) {
                $current_page = 1;
            }
            $this->render_orders_list($current_user_id, $current_page);
        }
    }

    /**
     * Render orders list.
     *
     * @param int $vendor_id Vendor ID.
     * @param int $current_page Current page number.
     * @return void
     */
    private function render_orders_list(int $vendor_id, int $current_page): void
    {
        // Get orders for this vendor using Dokan.
        $orders_per_page = 20;
        $args = [
            'seller_id' => $vendor_id,
            'limit' => $orders_per_page,
            'paged' => $current_page,
            'return' => 'objects',
        ];

        // Get status filter.
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $status_filter = isset($_GET['status']) ? sanitize_text_field(wp_unslash($_GET['status'])) : 'all';
        if ($status_filter !== 'all') {
            $args['status'] = $status_filter;
        }

        $orders = [];
        if (function_exists('dokan')) {
            $orders = dokan()->order->all($args);
        }

        // Get order counts by status.
        $order_counts = $this->get_order_counts($vendor_id);

        // Load template.
        $template_path = get_stylesheet_directory() . '/woocommerce/myaccount/incoming-orders.php';
        if (file_exists($template_path)) {
            include $template_path;
        } else {
            // Fallback template.
            $this->render_orders_list_fallback($orders, $order_counts, $current_page, $status_filter);
        }
    }

    /**
     * Render order details page.
     *
     * @param int $order_id Order ID.
     * @param int $vendor_id Vendor ID.
     * @return void
     */
    private function render_order_details(int $order_id, int $vendor_id): void
    {
        $order = wc_get_order($order_id);
        
        if (!$order) {
            echo '<div class="woocommerce-error">';
            echo esc_html__('Order not found.', 'phlex-theme');
            echo '</div>';
            return;
        }

        // Verify order belongs to this vendor.
        $is_vendor_order = $this->is_vendor_order($order_id, $vendor_id);
        
        // If Dokan check fails, try to get seller ID from order items directly.
        if (!$is_vendor_order && function_exists('dokan_get_sellers_by')) {
            $sellers = dokan_get_sellers_by($order);
            if (!empty($sellers) && isset($sellers[$vendor_id])) {
                $is_vendor_order = true;
            }
        }
        
        if (!$is_vendor_order) {
            echo '<div class="woocommerce-error">';
            echo esc_html__('You do not have permission to view this order.', 'phlex-theme');
            echo '</div>';
            return;
        }

        // Pass variables to template.
        $order_details_url = wc_get_account_endpoint_url('incoming-orders');
        
        // Load template.
        $template_path = get_stylesheet_directory() . '/woocommerce/myaccount/incoming-order-details.php';
        if (file_exists($template_path)) {
            // Make variables available to template.
            $order = $order;
            $order_details_url = $order_details_url;
            include $template_path;
        } else {
            // Fallback template.
            $this->render_order_details_fallback($order);
        }
    }

    /**
     * Get order counts by status for vendor.
     *
     * @param int $vendor_id Vendor ID.
     * @return array<string, int>
     */
    private function get_order_counts(int $vendor_id): array
    {
        $counts = [
            'all' => 0,
            'pending' => 0,
            'processing' => 0,
            'on-hold' => 0,
            'completed' => 0,
            'cancelled' => 0,
            'refunded' => 0,
            'failed' => 0,
        ];

        if (function_exists('dokan_count_orders')) {
            $dokan_counts = dokan_count_orders($vendor_id);
            if ($dokan_counts && is_object($dokan_counts)) {
                $counts['all'] = $dokan_counts->total ?? 0;
                $counts['pending'] = $dokan_counts->{'wc-pending'} ?? 0;
                $counts['processing'] = $dokan_counts->{'wc-processing'} ?? 0;
                $counts['on-hold'] = $dokan_counts->{'wc-on-hold'} ?? 0;
                $counts['completed'] = $dokan_counts->{'wc-completed'} ?? 0;
                $counts['cancelled'] = $dokan_counts->{'wc-cancelled'} ?? 0;
                $counts['refunded'] = $dokan_counts->{'wc-refunded'} ?? 0;
                $counts['failed'] = $dokan_counts->{'wc-failed'} ?? 0;
            }
        }

        return $counts;
    }

    /**
     * Check if order belongs to vendor.
     *
     * @param int $order_id Order ID.
     * @param int $vendor_id Vendor ID.
     * @return bool
     */
    private function is_vendor_order(int $order_id, int $vendor_id): bool
    {
        $order = wc_get_order($order_id);
        if (!$order) {
            return false;
        }

        // Use Dokan's function if available (checks dokan_orders table).
        if (function_exists('dokan_is_seller_has_order')) {
            $dokan_check = dokan_is_seller_has_order($order_id, $vendor_id);
            if ($dokan_check) {
                return true;
            }
        }

        // Use Dokan's get_seller_id_by_order function (more comprehensive).
        if (function_exists('dokan_get_seller_id_by_order')) {
            $seller_id = dokan_get_seller_id_by_order($order);
            if ($seller_id && (int) $seller_id === $vendor_id) {
                return true;
            }
        }

        // Check Dokan order table directly.
        global $wpdb;
        $dokan_order = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT seller_id FROM {$wpdb->prefix}dokan_orders WHERE order_id = %d AND seller_id = %d LIMIT 1",
                $order_id,
                $vendor_id
            )
        );
        if ($dokan_order) {
            return true;
        }

        // Check order meta for vendor ID.
        $order_vendor_id = absint($order->get_meta('_dokan_vendor_id', true));
        if ($order_vendor_id && $order_vendor_id === $vendor_id) {
            return true;
        }

        // Check if order is a sub-order and parent has vendor.
        if ($order->get_parent_id() > 0) {
            $parent_order = wc_get_order($order->get_parent_id());
            if ($parent_order) {
                $parent_vendor_id = absint($parent_order->get_meta('_dokan_vendor_id', true));
                if ($parent_vendor_id && $parent_vendor_id === $vendor_id) {
                    return true;
                }
            }
        }

        // Check if any order items belong to this vendor by product author.
        foreach ($order->get_items() as $item) {
            // Check variation product if it's a variation.
            $variation_id = $item->get_variation_id();
            if ($variation_id > 0) {
                $variation_product = wc_get_product($variation_id);
                if ($variation_product) {
                    $variation_author = get_post_field('post_author', $variation_id);
                    if ($variation_author && (int) $variation_author === $vendor_id) {
                        return true;
                    }
                }
            }

            $product_id = $item->get_product_id();
            if (!$product_id) {
                continue;
            }

            // Check product meta for vendor.
            $product = wc_get_product($product_id);
            if ($product) {
                // Check _product_author meta (for resold products).
                $product_author = $product->get_meta('_product_author', true);
                if (!empty($product_author) && (int) $product_author === $vendor_id) {
                    return true;
                }

                // Check dokan_product_author meta.
                $dokan_product_author = $product->get_meta('_dokan_product_author', true);
                if (!empty($dokan_product_author) && (int) $dokan_product_author === $vendor_id) {
                    return true;
                }

                // Check _dokan_product_author meta (alternative key).
                $dokan_product_author_alt = $product->get_meta('dokan_product_author', true);
                if (!empty($dokan_product_author_alt) && (int) $dokan_product_author_alt === $vendor_id) {
                    return true;
                }
            }

            // Check post author (most reliable for product ownership).
            $post_author = get_post_field('post_author', $product_id);
            if ($post_author && (int) $post_author === $vendor_id) {
                return true;
            }
        }

        return false;
    }

    /**
     * Fallback orders list template.
     *
     * @param array<\WC_Order> $orders Orders array.
     * @param array<string, int> $order_counts Order counts by status.
     * @param int $current_page Current page.
     * @param string $status_filter Status filter.
     * @param int $max_pages Maximum pages.
     * @return void
     */
    private function render_orders_list_fallback(array $orders, array $order_counts, int $current_page, string $status_filter, int $max_pages = 1): void
    {
        ?>
        <div class="woocommerce-incoming-orders">
            <h2><?php esc_html_e('Incoming Orders', 'phlex-theme'); ?></h2>
            
            <?php if (empty($orders)) : ?>
                <p><?php esc_html_e('No orders found.', 'phlex-theme'); ?></p>
            <?php else : ?>
                <table class="woocommerce-orders-table">
                    <thead>
                        <tr>
                            <th><?php esc_html_e('Order', 'woocommerce'); ?></th>
                            <th><?php esc_html_e('Date', 'woocommerce'); ?></th>
                            <th><?php esc_html_e('Status', 'woocommerce'); ?></th>
                            <th><?php esc_html_e('Total', 'woocommerce'); ?></th>
                            <th><?php esc_html_e('Actions', 'woocommerce'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $order) : ?>
                            <tr>
                                <td>#<?php echo esc_html($order->get_order_number()); ?></td>
                                <td><?php echo esc_html(wc_format_datetime($order->get_date_created())); ?></td>
                                <td><?php echo esc_html(wc_get_order_status_name($order->get_status())); ?></td>
                                <td><?php echo wp_kses_post($order->get_formatted_order_total()); ?></td>
                                <td>
                                    <a href="<?php echo esc_url(wc_get_account_endpoint_url('incoming-orders') . '?view=' . $order->get_id()); ?>" class="button">
                                        <?php esc_html_e('View', 'woocommerce'); ?>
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

    /**
     * Fallback order details template.
     *
     * @param \WC_Order $order Order object.
     * @return void
     */
    private function render_order_details_fallback(\WC_Order $order): void
    {
        ?>
        <div class="woocommerce-order-details">
            <h2><?php esc_html_e('Order Details', 'phlex-theme'); ?></h2>
            <p><strong><?php esc_html_e('Order Number:', 'phlex-theme'); ?></strong> #<?php echo esc_html($order->get_order_number()); ?></p>
            <p><strong><?php esc_html_e('Status:', 'phlex-theme'); ?></strong> <?php echo esc_html(wc_get_order_status_name($order->get_status())); ?></p>
            <p><strong><?php esc_html_e('Total:', 'phlex-theme'); ?></strong> <?php echo wp_kses_post($order->get_formatted_order_total()); ?></p>
        </div>
        <?php
    }

    /**
     * AJAX handler to update order status.
     *
     * @return void
     */
    public function ajax_update_order_status(): void
    {
        check_ajax_referer('phlex_order_management', 'nonce');

        $order_id = isset($_POST['order_id']) ? absint($_POST['order_id']) : 0;
        // Accept both 'status' and 'order_status' for compatibility.
        $status = isset($_POST['order_status']) ? sanitize_text_field(wp_unslash($_POST['order_status'])) : (isset($_POST['status']) ? sanitize_text_field(wp_unslash($_POST['status'])) : '');

        if (!$order_id || !$status) {
            wp_send_json_error(['message' => __('Invalid request.', 'phlex-theme')]);
        }

        $order = wc_get_order($order_id);
        if (!$order) {
            wp_send_json_error(['message' => __('Order not found.', 'phlex-theme')]);
        }

        $vendor_id = get_current_user_id();
        if (!$this->is_vendor_order($order_id, $vendor_id)) {
            wp_send_json_error(['message' => __('Permission denied.', 'phlex-theme')]);
        }

        $order->update_status($status);
        wp_send_json_success(['message' => __('Order status updated.', 'phlex-theme')]);
    }

    /**
     * AJAX handler to add order note.
     *
     * @return void
     */
    public function ajax_add_order_note(): void
    {
        check_ajax_referer('phlex_order_management', 'nonce');

        $order_id = isset($_POST['order_id']) ? absint($_POST['order_id']) : 0;
        $note = isset($_POST['note']) ? sanitize_textarea_field(wp_unslash($_POST['note'])) : '';
        // phpcs:ignore WordPress.Security.NonceVerification.Missing
        $is_customer_note = isset($_POST['note_type']) && $_POST['note_type'] === 'customer';

        if (!$order_id || !$note) {
            wp_send_json_error(['message' => __('Invalid request.', 'phlex-theme')]);
        }

        $order = wc_get_order($order_id);
        if (!$order) {
            wp_send_json_error(['message' => __('Order not found.', 'phlex-theme')]);
        }

        $vendor_id = get_current_user_id();
        if (!$this->is_vendor_order($order_id, $vendor_id)) {
            wp_send_json_error(['message' => __('Permission denied.', 'phlex-theme')]);
        }

        $order->add_order_note($note, $is_customer_note);
        wp_send_json_success(['message' => __('Note added.', 'phlex-theme')]);
    }

    /**
     * AJAX handler to send invoice.
     *
     * @return void
     */
    public function ajax_send_invoice(): void
    {
        check_ajax_referer('phlex_order_management', 'nonce');

        $order_id = isset($_POST['order_id']) ? absint($_POST['order_id']) : 0;

        if (!$order_id) {
            wp_send_json_error(['message' => __('Invalid request.', 'phlex-theme')]);
        }

        $order = wc_get_order($order_id);
        if (!$order) {
            wp_send_json_error(['message' => __('Order not found.', 'phlex-theme')]);
        }

        $vendor_id = get_current_user_id();
        if (!$this->is_vendor_order($order_id, $vendor_id)) {
            wp_send_json_error(['message' => __('Permission denied.', 'phlex-theme')]);
        }

        // Send customer invoice email.
        do_action('woocommerce_before_resend_order_emails', $order);
        WC()->mailer()->emails['WC_Email_Customer_Invoice']->trigger($order->get_id(), $order);
        do_action('woocommerce_after_resend_order_email', $order, 'customer_invoice');

        wp_send_json_success(['message' => __('Invoice sent.', 'phlex-theme')]);
    }

    /**
     * Enqueue shipment tracking assets.
     *
     * @return void
     */
    public function enqueue_shipment_tracking_assets(): void
    {
        // Only enqueue on incoming-orders endpoint.
        if (!is_wc_endpoint_url('incoming-orders')) {
            return;
        }

        // Check if Advanced Shipment Tracking plugin is active.
        if (!function_exists('wc_advanced_shipment_tracking')) {
            return;
        }

        // Get order ID and check if it has products with resold_tracked_shipping.
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $order_id = isset($_GET['view']) ? absint($_GET['view']) : 0;
        if ($order_id > 0) {
            $order = wc_get_order($order_id);
            if (!$order || !$this->has_resold_tracked_shipping($order)) {
                return;
            }
        }

        $ast = wc_advanced_shipment_tracking();
        
        // Enqueue AST styles.
        if (method_exists($ast, 'plugin_dir_url')) {
            $plugin_url = $ast->plugin_dir_url();
            
            // Enqueue jQuery UI datepicker if not already enqueued.
            wp_enqueue_script('jquery-ui-datepicker');
            
            wp_enqueue_style(
                'ast_styles',
                $plugin_url . 'assets/css/admin.css',
                [],
                $ast->version ?? '1.0.0'
            );
            wp_enqueue_style(
                'ast_slideout_styles',
                $plugin_url . 'assets/css/slideout.css',
                [],
                $ast->version ?? '1.0.0'
            );
            wp_enqueue_style(
                'jquery-ui-datepicker',
                'https://code.jquery.com/ui/1.12.1/themes/smoothness/jquery-ui.css',
                [],
                '1.12.1'
            );
            
            // Enqueue Select2 if WooCommerce provides it.
            if (!wp_script_is('select2', 'enqueued') && !wp_script_is('selectWoo', 'enqueued')) {
                wp_enqueue_script('select2');
                wp_enqueue_style('select2');
            }

            // Enqueue jQuery BlockUI for blocking UI during AJAX (required by AST plugin).
            if (!wp_script_is('wc-jquery-blockui', 'enqueued')) {
                $suffix = defined('SCRIPT_DEBUG') && SCRIPT_DEBUG ? '' : '.min';
                wp_enqueue_script('wc-jquery-blockui', WC()->plugin_url() . '/assets/js/jquery-blockui/jquery.blockUI' . $suffix . '.js', ['jquery'], '2.70', true);
            }

            wp_enqueue_script(
                'woocommerce-advanced-shipment-tracking-js',
                $plugin_url . 'assets/js/admin.js',
                ['jquery', 'jquery-ui-datepicker', 'select2', 'wc-jquery-blockui'],
                $ast->version ?? '1.0.0',
                true
            );
            
            // Localize script with nonce.
            wp_localize_script(
                'woocommerce-advanced-shipment-tracking-js',
                'ast_orders_params',
                [
                    'order_nonce' => wp_create_nonce('ast-order-list'),
                ]
            );
        }

        // Enqueue frontend script (contains tracking widget functionality).
        $theme_url = get_stylesheet_directory_uri();
        if (!wp_script_is('phlex-frontend', 'enqueued')) {
            wp_enqueue_script(
                'phlex-frontend',
                $theme_url . '/js/frontend.js',
                ['jquery', 'jquery-ui-datepicker'],
                '1.0.0',
                true
            );
        }

        // Order ID already retrieved above.
        
        // Localize script with order ID, nonce, and AJAX URL for AST plugin compatibility.
        if ($order_id > 0) {
            wp_localize_script(
                'phlex-frontend',
                'woocommerce_admin_meta_boxes',
                [
                    'post_id' => $order_id,
                    'ajax_url' => admin_url('admin-ajax.php'),
                ]
            );
            
            // Also localize ajaxurl for AST plugin compatibility.
            wp_localize_script(
                'woocommerce-advanced-shipment-tracking-js',
                'ajaxurl',
                admin_url('admin-ajax.php')
            );
        }
        
        // Ensure ajaxurl is available globally for AST plugin (must be before AST script loads).
        wp_add_inline_script(
            'woocommerce-advanced-shipment-tracking-js',
            'var ajaxurl = typeof ajaxurl !== "undefined" ? ajaxurl : "' . esc_js(admin_url('admin-ajax.php')) . '";',
            'before'
        );
    }

    /**
     * Check if order has any products with resold_tracked_shipping enabled.
     *
     * @param \WC_Order $order Order object.
     * @return bool True if at least one product has resold_tracked_shipping = yes.
     */
    private function has_resold_tracked_shipping(\WC_Order $order): bool
    {
        foreach ($order->get_items() as $item) {
            $product_id = $item->get_product_id();
            $variation_id = $item->get_variation_id();
            
            // Check variation first if it exists (variations can have their own meta).
            if ($variation_id > 0) {
                $variation_product = wc_get_product($variation_id);
                if ($variation_product) {
                    $tracked_shipping = $variation_product->get_meta('_resold_tracked_shipping', true);
                    if ($tracked_shipping === 'yes') {
                        return true;
                    }
                }
            }
            
            // Check parent product.
            if ($product_id > 0) {
                $product = wc_get_product($product_id);
                if ($product) {
                    $tracked_shipping = $product->get_meta('_resold_tracked_shipping', true);
                    if ($tracked_shipping === 'yes') {
                        return true;
                    }
                }
            }
        }
        
        return false;
    }

    /**
     * Render shipment tracking widget.
     *
     * @param \WC_Order $order Order object.
     * @return void
     */
    public function render_shipment_tracking_widget(\WC_Order $order): void
    {
        // Check if Advanced Shipment Tracking plugin is active.
        if (!function_exists('wc_advanced_shipment_tracking')) {
            return;
        }

        // Only show widget if at least one product in the order has resold_tracked_shipping = yes.
        if (!$this->has_resold_tracked_shipping($order)) {
            return;
        }

        $ast_actions = \WC_Advanced_Shipment_Tracking_Actions::get_instance();
        if (!$ast_actions) {
            return;
        }

        $order_id = $order->get_id();
        $tracking_items = $ast_actions->get_tracking_items($order_id, true);

        // Check if user can add tracking (vendor/reseller/admin).
        $current_user_id = get_current_user_id();
        $can_add_tracking = false;
        
        // Check if user is admin or has edit_shop_order capability.
        if (current_user_can('manage_woocommerce') || current_user_can('edit_shop_order', $order_id)) {
            $can_add_tracking = true;
        } elseif ($current_user_id > 0) {
            // Check if user is a vendor/reseller and owns this order.
            if (function_exists('dokan_is_user_seller') && dokan_is_user_seller($current_user_id)) {
                // Verify order belongs to this vendor/reseller.
                $vendor_id = $current_user_id;
                if ($this->is_vendor_order($order_id, $vendor_id)) {
                    $can_add_tracking = true;
                }
            }
        }

        ?>
        <div class="order-section order-shipment-tracking-section">
            <div class="order-section-header">
                <h3><?php esc_html_e('Shipment Tracking', 'phlex-theme'); ?></h3>
            </div>
            <div class="order-section-body">
                <div id="tracking-items">
                    <?php
                    if (!empty($tracking_items)) {
                        foreach ($tracking_items as $tracking_item) {
                            $this->display_tracking_item($order_id, $tracking_item, $ast_actions, $can_add_tracking);
                        }
                    } else {
                        echo '<p class="no-tracking-items">' . esc_html__('No tracking information available.', 'phlex-theme') . '</p>';
                    }
                    ?>
                </div>
                <?php
                // Show add tracking button if user has permission.
                if ($can_add_tracking) {
                    ?>
                    <a class="button button-primary btn_ast2 btn_full add_tracking_inside" href="javascript:void(0)" style="line-height: 32px; margin-top: 10px; text-align: center; display: block;">
                        <?php esc_html_e('Add Tracking Info', 'woo-advanced-shipment-tracking'); ?>
                    </a>
                    <?php
                    $this->render_tracking_form($order, $ast_actions);
                }
                ?>
            </div>
        </div>
        <?php
    }

    /**
     * Display a single tracking item.
     *
     * @param int    $order_id       Order ID.
     * @param array  $tracking_item  Tracking item data.
     * @param object $ast_actions    AST Actions instance.
     * @param bool   $can_edit       Whether user can edit/delete tracking items.
     * @return void
     */
    private function display_tracking_item(int $order_id, array $tracking_item, $ast_actions, bool $can_edit = false): void
    {
        $formatted = $ast_actions->get_formatted_tracking_item($order_id, $tracking_item);

        $shipping_provider = '';
        if (!empty($formatted['formatted_tracking_provider'])) {
            $shipping_provider = $formatted['formatted_tracking_provider'];
        } else {
            if (!empty($tracking_item['tracking_provider'])) {
                $shipping_provider = $tracking_item['tracking_provider'];
            } elseif (!empty($tracking_item['custom_tracking_provider'])) {
                $shipping_provider = $tracking_item['custom_tracking_provider'];
            }
        }
        ?>
        <div class="tracking-item" id="tracking-item-<?php echo esc_attr($tracking_item['tracking_id']); ?>">
            <div class="tracking-content">
                <div class="tracking-content-div">
                    <strong><?php echo esc_html($shipping_provider); ?></strong>
                    <?php if (!empty($formatted['ast_tracking_link'])) : ?>
                        - 
                        <a href="<?php echo esc_url($formatted['ast_tracking_link']); ?>" target="_blank" title="<?php esc_attr_e('Track Shipment', 'woo-advanced-shipment-tracking'); ?>">
                            <?php echo esc_html($tracking_item['tracking_number']); ?>
                        </a>
                    <?php else : ?>
                        <span> - <?php echo esc_html($tracking_item['tracking_number']); ?></span>
                    <?php endif; ?>
                </div>
                <?php
                do_action('ast_after_tracking_number', $order_id, $tracking_item['tracking_id']);
                do_action('ast_shipment_tracking_end', $order_id, $tracking_item);
                ?>
            </div>
            <p class="meta">
                <?php
                if (!empty($tracking_item['date_shipped'])) {
                    $shipped_date = date_i18n(get_option('date_format'), $tracking_item['date_shipped']);
                    /* translators: 1: shipping date */
                    echo esc_html(sprintf(__('Shipped on %1s', 'woo-advanced-shipment-tracking'), $shipped_date));
                    
                    if (!empty($tracking_item['user_id'])) {
                        $user_info = get_userdata($tracking_item['user_id']);
                        if ($user_info) {
                            $display_name = $user_info->display_name;
                            $source_label = '';
                            if (!empty($tracking_item['source'])) {
                                $source_label = sprintf(
                                    __(' (Added via %s)', 'woo-advanced-shipment-tracking'),
                                    str_replace('_', ' ', $tracking_item['source'])
                                );
                            }
                            /* translators: 1: display name, 2: source text */
                            echo esc_html(sprintf(__(' by %1s%2s', 'woo-advanced-shipment-tracking'), $display_name, $source_label));
                        }
                    }
                    echo ' ';
                }
                
                // Only show delete if user can edit.
                if ($can_edit) {
                    ?>
                    <a href="#" class="delete-tracking" rel="<?php echo esc_attr($tracking_item['tracking_id']); ?>" data-nonce="<?php echo esc_attr(wp_create_nonce('delete-tracking-item')); ?>">
                        <?php esc_html_e('Delete', 'woocommerce'); ?>
                    </a>
                    <?php
                }
                ?>
            </p>
        </div>
        <?php
    }

    /**
     * Render tracking form.
     *
     * @param \WC_Order $order      Order object.
     * @param object    $ast_actions AST Actions instance.
     * @return void
     */
    private function render_tracking_form(\WC_Order $order, $ast_actions): void
    {
        global $wpdb;

        $order_id = $order->get_id();
        $WC_Countries = new \WC_Countries();
        
        // Get shipping providers.
        $table = $wpdb->prefix . 'woo_shippment_provider';
        $shippment_countries = $wpdb->get_results($wpdb->prepare('SELECT shipping_country FROM %1s WHERE display_in_order = 1 GROUP BY shipping_country', $table));
        $shippment_providers = $wpdb->get_results($wpdb->prepare('SELECT * FROM %1s', $table));
        $default_provider = get_option('wc_ast_default_provider');

        // Build provider array for JavaScript.
        $provider_array = [];
        foreach ($shippment_providers as $provider) {
            $provider_array[$provider->ts_slug] = urlencode($provider->provider_url);
        }

        // Get order status options.
        $wc_ast_status_shipped = get_ast_settings('ast_general_settings', 'wc_ast_status_shipped', 0);
        $shipped_label = (1 == $wc_ast_status_shipped) ? __('Shipped', 'woo-advanced-shipment-tracking') : __('Completed', 'woo-advanced-shipment-tracking');
        $wc_ast_default_mark_shipped = apply_filters('wc_ast_default_mark_shipped', 1);
        $wc_ast_status_partial_shipped = get_ast_settings('ast_general_settings', 'wc_ast_status_partial_shipped', '');

        $order_status_array = apply_filters(
            'mark_order_as_fields_data',
            [
                'change_order_to_shipped' => [
                    'name' => 'change_order_to_shipped',
                    'class' => 'mark_shipped_checkbox',
                    'label' => $shipped_label,
                    'checked' => (1 == $wc_ast_default_mark_shipped) ? true : false,
                    'show' => true,
                ],
                'change_order_to_partial_shipped' => [
                    'name' => 'change_order_to_shipped',
                    'class' => 'mark_shipped_checkbox',
                    'label' => __('Partially Shipped', 'woo-advanced-shipment-tracking'),
                    'checked' => false,
                    'show' => (1 == $wc_ast_status_partial_shipped) ? true : false,
                ],
            ]
        );

        ?>
        <div class="slidout_container add_inside_tracking_popup" style="display: none;" data-providers="<?php echo esc_attr(wp_json_encode($provider_array)); ?>">
            <div class="slidout_header">
                <div class="slidout_header_title">
                    <h3 class="slidout_title">
                        <?php
                        /* translators: %s: order number */
                        printf(esc_html__('Add Tracking - order', 'woo-advanced-shipment-tracking') . ' - #%s', esc_html($order->get_order_number()));
                        ?>
                    </h3>
                </div>
                <div class="slidout_header_action">
                    <span class="dashicons dashicons-no-alt popup_close_icon slidout_close"></span>
                </div>
            </div>
            <div class="slidout_body">
                <?php do_action('ast_tracking_form_between_form', $order_id, 'inline'); ?>
                <p class="form-field tracking_number_field">
                    <label for="tracking_number"><?php esc_html_e('Tracking number:', 'woo-advanced-shipment-tracking'); ?></label>
                    <input type="text" class="short" name="tracking_number" id="tracking_number" value="" autocomplete="off">
                </p>
                <p class="form-field">
                    <label for="tracking_provider"><?php esc_html_e('Shipping Provider:', 'woo-advanced-shipment-tracking'); ?></label>
                    <select class="chosen_select tracking_provider_dropdown" id="tracking_provider" name="tracking_provider">
                        <option value=""><?php esc_html_e('Shipping Provider:', 'woo-advanced-shipment-tracking'); ?></option>
                        <?php
                        foreach ($shippment_countries as $s_c) {
                            if ('Global' != $s_c->shipping_country) {
                                $country_name = esc_attr($WC_Countries->countries[$s_c->shipping_country]);
                            } else {
                                $country_name = 'Global';
                            }

                            echo '<optgroup label="' . esc_html($country_name) . '">';

                            $country = $s_c->shipping_country;
                            $shippment_providers_by_country = $wpdb->get_results($wpdb->prepare('SELECT * FROM %1s WHERE shipping_country = %s AND display_in_order = 1', $table, $country));

                            foreach ($shippment_providers_by_country as $providers) {
                                $selected = (esc_attr($providers->id) == $default_provider) ? 'selected' : '';
                                echo '<option value="' . esc_attr($providers->ts_slug) . '" ' . esc_html($selected) . '>' . esc_html($providers->provider_name) . '</option>';
                            }

                            echo '</optgroup>';
                        }
                        ?>
                    </select>
                </p>
                <p class="form-field date_shipped_field">
                    <label for="date_shipped"><?php esc_html_e('Date shipped:', 'woo-advanced-shipment-tracking'); ?></label>
                    <input type="text" class="ast-date-picker-field" name="date_shipped" id="date_shipped" value="<?php echo esc_attr(date_i18n('Y-m-d', current_time('timestamp'))); ?>" placeholder="<?php echo esc_attr(date_i18n('Y-m-d', time())); ?>">
                </p>
                <?php do_action('ast_after_tracking_field', $order_id); ?>
                <fieldset class="form-field change_order_to_shipped_field">
                    <span><?php esc_html_e('Mark order as:', 'woo-advanced-shipment-tracking'); ?></span>
                    <ul class="wc-radios">
                        <?php
                        foreach ($order_status_array as $value => $data) {
                            if (isset($data['show']) && true == $data['show']) {
                                $checked = $data['checked'] ? 'checked' : '';
                                ?>
                                <li>
                                    <label>
                                        <input name="<?php echo esc_attr($data['name']); ?>" value="<?php echo esc_attr($value); ?>" type="checkbox" class="select short mark_shipped_checkbox" <?php echo esc_attr($checked); ?>>
                                        <?php echo esc_html($data['label']); ?>
                                    </label>
                                </li>
                                <?php
                            }
                        }
                        ?>
                    </ul>
                </fieldset>
                <hr>
                <p class="fulfill_order_btn_sidebar">
                    <?php 
                    $nonce = wp_create_nonce('wc_ast_inline_tracking_form');
                    echo '<input type="hidden" id="wc_ast_inline_tracking_form_nonce" name="wc_ast_inline_tracking_form_nonce" value="' . esc_attr($nonce) . '">';
                    ?>
                    <input type="hidden" name="order_id" id="order_id" value="<?php echo esc_attr($order_id); ?>">
                    <input type="button" value="<?php esc_attr_e('Fulfill Order', 'woo-advanced-shipment-tracking'); ?>" class="button-primary btn_green add_inside_tracking_button">
                </p>
            </div>
        </div>
        <?php
    }
}

