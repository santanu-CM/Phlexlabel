<?php
/**
 * Resell Payment Handler Class
 *
 * Handles the Resell → Payment dashboard page with Dokan withdraw functionality.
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
 * Class Resell_Payment_Handler
 *
 * Manages resell payment (withdraw) page functionality.
 *
 * @since 1.0.0
 */
final class Resell_Payment_Handler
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
     * @return self The Resell_Payment_Handler instance.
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
        // Register endpoints.
        add_action('init', [$this, 'register_resell_payment_endpoint']);
        add_filter('woocommerce_get_query_vars', [$this, 'add_resell_payment_query_var']);
        add_action('woocommerce_account_resell-payment_endpoint', [$this, 'render_resell_payment_content']);

        // Register withdraw requests endpoint.
        add_action('init', [$this, 'register_resell_payment_requests_endpoint']);
        add_filter('woocommerce_get_query_vars', [$this, 'add_resell_payment_requests_query_var']);
        add_action('woocommerce_account_resell-payment-requests_endpoint', [$this, 'render_resell_payment_requests_content']);

        // Add menu item.
        add_filter('woocommerce_account_menu_items', [$this, 'add_resell_payment_menu_item'], 50);
    }

    /**
     * Register resell-payment endpoint.
     *
     * @return void
     */
    public function register_resell_payment_endpoint(): void
    {
        add_rewrite_endpoint('resell-payment', EP_ROOT | EP_PAGES);

        // Flush rewrite rules once.
        if (get_option('phlex_resell_payment_endpoint_registered') !== '1') {
            flush_rewrite_rules();
            update_option('phlex_resell_payment_endpoint_registered', '1');
        }
    }

    /**
     * Add resell-payment query var.
     *
     * @param array<string, string> $vars Query vars.
     * @return array<string, string> Modified query vars.
     */
    public function add_resell_payment_query_var(array $vars): array
    {
        $vars['resell-payment'] = 'resell-payment';
        return $vars;
    }

    /**
     * Register resell-payment-requests endpoint.
     *
     * @return void
     */
    public function register_resell_payment_requests_endpoint(): void
    {
        add_rewrite_endpoint('resell-payment-requests', EP_ROOT | EP_PAGES);

        // Flush rewrite rules once.
        if (get_option('phlex_resell_payment_requests_endpoint_registered') !== '1') {
            flush_rewrite_rules();
            update_option('phlex_resell_payment_requests_endpoint_registered', '1');
        }
    }

    /**
     * Add resell-payment-requests query var.
     *
     * @param array<string, string> $vars Query vars.
     * @return array<string, string> Modified query vars.
     */
    public function add_resell_payment_requests_query_var(array $vars): array
    {
        $vars['resell-payment-requests'] = 'resell-payment-requests';
        return $vars;
    }

    /**
     * Check if user has access to payment page.
     * Requirements:
     * 1. Reseller Verification is approved
     * 2. User won at least one auction and paid for the winning bid amount
     *
     * @param int $user_id User ID.
     * @return bool True if user has access.
     */
    public function user_has_payment_access(int $user_id): bool
    {
        // Check verification status.
        $verification_status = get_user_meta($user_id, 'dokan_verification_status', true);
        if (empty($verification_status)) {
            $verification_status = get_user_meta($user_id, 'vendor_verification_status', true);
        }
        
        if ($verification_status !== 'approved') {
            return false;
        }

        // Check if user won at least one auction and paid for it.
        return $this->has_won_and_paid_auction($user_id);
    }

    /**
     * Check if user has won and paid for at least one auction.
     *
     * @param int $user_id User ID.
     * @return bool True if user has won and paid for at least one auction.
     */
    private function has_won_and_paid_auction(int $user_id): bool
    {
        global $wpdb;

        // Get orders where user is the customer and order status is completed or processing.
        $orders = wc_get_orders([
            'customer_id' => $user_id,
            'status' => ['completed', 'processing'],
            'limit' => -1,
            'return' => 'ids',
        ]);

        if (empty($orders)) {
            return false;
        }

        // Check each order for auction products.
        foreach ($orders as $order_id) {
            $order = wc_get_order($order_id);
            if (!$order) {
                continue;
            }

            // Check if order contains an auction product that user won.
            foreach ($order->get_items() as $item) {
                $product_id = $item->get_product_id();
                $product = wc_get_product($product_id);

                if (!$product) {
                    continue;
                }

                // Check if this is an auction product.
                if ($product->get_type() === 'auction') {
                    $auction_closed = $product->get_meta('_auction_closed', true);
                    $current_bidder = $product->get_meta('_auction_current_bider', true);
                    $auction_payed = $product->get_meta('_auction_payed', true);

                    // Check if user won this auction (closed = '2' and user is the winner) and payment was made.
                    if ($auction_closed === '2' && (int) $current_bidder === $user_id && $auction_payed === '1') {
                        return true;
                    }
                } else {
                    // Check if this product was created from an auction (resold product).
                    $original_product_id = $product->get_meta('_original_product_id', true);
                    if ($original_product_id) {
                        $original_product = wc_get_product($original_product_id);
                        if ($original_product && $original_product->get_type() === 'auction') {
                            $auction_closed = $original_product->get_meta('_auction_closed', true);
                            $current_bidder = $original_product->get_meta('_auction_current_bider', true);
                            $auction_payed = $original_product->get_meta('_auction_payed', true);

                            // Check if user won this auction and payment was made.
                            if ($auction_closed === '2' && (int) $current_bidder === $user_id && $auction_payed === '1') {
                                return true;
                            }
                        }
                    }
                }
            }
        }

        return false;
    }

    /**
     * Add Resell Payment menu item (only for verified resellers who won and paid for auction).
     *
     * @param array<string, string> $items Menu items.
     * @return array<string, string> Modified menu items.
     */
    public function add_resell_payment_menu_item(array $items): array
    {
        $user_id = get_current_user_id();
        
        if (!$user_id) {
            return $items;
        }

        // Check if user has access.
        if (!$this->user_has_payment_access($user_id)) {
            return $items;
        }

        // Add menu item.
        $items['resell-payment'] = __('Payment', 'phlex-theme');

        return $items;
    }

    /**
     * Render resell payment content.
     *
     * @return void
     */
    public function render_resell_payment_content(): void
    {
        $user_id = get_current_user_id();

        if (!$user_id) {
            wc_add_notice(__('Please log in to view this page.', 'phlex-theme'), 'error');
            wp_safe_redirect(wc_get_page_permalink('myaccount'));
            exit;
        }

        // Check if user has access.
        if (!$this->user_has_payment_access($user_id)) {
            wc_add_notice(__('You do not have access to this page. You must be a verified reseller and have won and paid for at least one auction.', 'phlex-theme'), 'error');
            wp_safe_redirect(wc_get_account_endpoint_url('dashboard'));
            exit;
        }

        // Check if Dokan is active and user can manage withdraw.
        if (!function_exists('dokan_withdraw_is_disabled') || !current_user_can('dokan_manage_withdraw')) {
            wc_add_notice(__('Withdraw functionality is not available.', 'phlex-theme'), 'error');
            wp_safe_redirect(wc_get_account_endpoint_url('dashboard'));
            exit;
        }

        // Redirect if withdraw is disabled.
        if (dokan_withdraw_is_disabled()) {
            wc_add_notice(__('Withdraw functionality is currently disabled.', 'phlex-theme'), 'error');
            wp_safe_redirect(wc_get_account_endpoint_url('dashboard'));
            exit;
        }

        // Load Dokan withdraw template.
        $this->render_dokan_withdraw_content();
    }

    /**
     * Render resell payment requests (withdraw records) content.
     *
     * @return void
     */
    public function render_resell_payment_requests_content(): void
    {
        $user_id = get_current_user_id();

        if (!$user_id) {
            wc_add_notice(__('Please log in to view this page.', 'phlex-theme'), 'error');
            wp_safe_redirect(wc_get_page_permalink('myaccount'));
            exit;
        }

        // Check if user has access.
        if (!$this->user_has_payment_access($user_id)) {
            wc_add_notice(__('You do not have access to this page. You must be a verified reseller and have won and paid for at least one auction.', 'phlex-theme'), 'error');
            wp_safe_redirect(wc_get_account_endpoint_url('dashboard'));
            exit;
        }

        // Check if Dokan is active and user can manage withdraw.
        if (!function_exists('dokan_withdraw_is_disabled') || !current_user_can('dokan_manage_withdraw')) {
            wc_add_notice(__('Withdraw functionality is not available.', 'phlex-theme'), 'error');
            wp_safe_redirect(wc_get_account_endpoint_url('dashboard'));
            exit;
        }

        // Redirect if withdraw is disabled.
        if (dokan_withdraw_is_disabled()) {
            wc_add_notice(__('Withdraw functionality is currently disabled.', 'phlex-theme'), 'error');
            wp_safe_redirect(wc_get_account_endpoint_url('dashboard'));
            exit;
        }

        // Load Dokan withdraw requests template.
        $this->render_dokan_withdraw_requests_content();
    }

    /**
     * Render Dokan withdraw content.
     *
     * @return void
     */
    private function render_dokan_withdraw_content(): void
    {
        // Check if Dokan templates are available.
        if (!function_exists('dokan_get_template_part')) {
            echo '<p>' . esc_html__('Dokan is not properly configured.', 'phlex-theme') . '</p>';
            return;
        }

        // Get Dokan withdraw template class instance and ensure it's initialized.
        $withdraw_template = dokan()->dashboard->templates->withdraw;
        if (!$withdraw_template) {
            echo '<p>' . esc_html__('Withdraw functionality is not available.', 'phlex-theme') . '</p>';
            return;
        }

        // Set up query vars to match Dokan's expected structure for withdraw page.
        // This must be done before including the template.
        global $wp;
        $wp->query_vars['withdraw'] = 'withdraw';

        // Use WooCommerce template loader to render the template.
        wc_get_template('myaccount/resell-payment.php', [], '', get_stylesheet_directory() . '/woocommerce/');
    }

    /**
     * Render Dokan withdraw requests content.
     *
     * @return void
     */
    private function render_dokan_withdraw_requests_content(): void
    {
        // Check if Dokan templates are available.
        if (!function_exists('dokan_get_template_part')) {
            echo '<p>' . esc_html__('Dokan is not properly configured.', 'phlex-theme') . '</p>';
            return;
        }

        // Get Dokan withdraw template class instance.
        $withdraw_template = dokan()->dashboard->templates->withdraw;
        if (!$withdraw_template) {
            echo '<p>' . esc_html__('Withdraw functionality is not available.', 'phlex-theme') . '</p>';
            return;
        }

        // Use WooCommerce template loader to render the template.
        wc_get_template('myaccount/resell-payment-requests.php', [], '', get_stylesheet_directory() . '/woocommerce/');
    }
}

