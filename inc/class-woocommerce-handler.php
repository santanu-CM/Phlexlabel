<?php
/**
 * WooCommerce Handler Class
 *
 * Handles WooCommerce customizations including product display,
 * custom buttons, pricing modifications, and product meta fields.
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
 * Class Woocommerce_Handler
 *
 * Manages all WooCommerce-related customizations for the theme.
 *
 * @since 1.0.0
 */
final class Woocommerce_Handler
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
     * @return self The Woocommerce_Handler instance.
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
        // Product display hooks.
        add_action('wp', [$this, 'setup_product_grid_hooks']);

        // My Auctions endpoint registration.
        add_action('init', [$this, 'register_my_auctions_endpoint']);
        add_filter('woocommerce_get_query_vars', [$this, 'add_my_auctions_query_var']);
        add_action('woocommerce_account_my-auctions_endpoint', [$this, 'render_my_auctions_content']);

        // Account menu customizations.
        add_filter('woocommerce_account_menu_items', [$this, 'add_my_auctions_menu_item'], 50);
        add_filter('woocommerce_account_menu_items', [$this, 'rename_account_menu_items'], 9999);
        add_filter('woocommerce_account_menu_items', [$this, 'hide_auctions_settings_for_non_vendors'], 99);

        // Enqueue hierarchical menu styles and scripts.
        add_action('wp_enqueue_scripts', [$this, 'enqueue_hierarchical_menu_assets']);

        // Product meta fields.
        add_action('woocommerce_product_options_general_product_data', [$this, 'add_custom_product_fields']);
        add_action('woocommerce_process_product_meta', [$this, 'save_custom_product_fields']);
        add_action('woocommerce_product_meta_end', [$this, 'display_custom_fields_on_product']);

        // Resold product fields (only for resold products in admin).
        add_action('woocommerce_product_options_general_product_data', [$this, 'add_resold_product_fields']);
        add_action('woocommerce_process_product_meta', [$this, 'save_resold_product_fields']);

        // Resold product restrictions.
        add_filter('woocommerce_quantity_input_max', [$this, 'limit_resold_product_quantity'], 10, 2);
        add_filter('woocommerce_quantity_input_min', [$this, 'limit_resold_product_quantity_min'], 10, 2);
        add_filter('woocommerce_add_to_cart_validation', [$this, 'validate_resold_product_add_to_cart'], 10, 5);
        add_filter('woocommerce_is_purchasable', [$this, 'check_resold_product_purchasable'], 10, 2);
        add_filter('woocommerce_is_sold_individually', [$this, 'set_resold_product_sold_individually'], 10, 2);
        add_action('pre_get_posts', [$this, 'hide_rejected_vendor_products'], 10, 1);
        add_filter('woocommerce_product_is_visible', [$this, 'check_resold_product_visibility'], 10, 2);
        add_filter('body_class', [$this, 'add_resold_product_body_class'], 10, 1);

        // Conditional tracking information display on order view page.
        add_action('init', [$this, 'setup_conditional_tracking_display'], 999);

        // Remove shipping tab.
        add_filter('woocommerce_product_data_tabs', [$this, 'remove_shipping_tab']);

        // Remove related products.
        remove_action('woocommerce_after_single_product_summary', 'woocommerce_output_related_products', 20);

        // Checkout redirect for non-logged users.
        add_action('template_redirect', [$this, 'redirect_checkout_for_guests']);

        // Return URL after checkout.
        add_filter('woocommerce_get_return_url', [$this, 'custom_return_url'], 10, 2);

        // Add to cart button on single product.
        add_action('woocommerce_single_product_summary', [$this, 'ensure_add_to_cart_button'], 25);
        
        // Disable add to cart for sold resold products.
        add_filter('woocommerce_product_single_add_to_cart_text', [$this, 'modify_add_to_cart_text_for_sold_resold'], 10, 2);
        add_filter('woocommerce_loop_add_to_cart_link', [$this, 'disable_add_to_cart_for_sold_resold'], 10, 2);
        
        // Mark resold products as sold when order is completed/processing.
        add_action('woocommerce_order_status_completed', [$this, 'mark_resold_product_as_sold'], 10, 1);
        add_action('woocommerce_order_status_processing', [$this, 'mark_resold_product_as_sold'], 10, 1);
        
        // Ensure existing resold products are set as sold individually when saved.
        add_action('woocommerce_update_product', [$this, 'ensure_resold_product_sold_individually_on_save'], 10, 1);

        // Product sale price update handling.
        add_action('woocommerce_before_product_object_save', [$this, 'handle_resell_product_save'], 10, 2);
      
        
    }
  
    
    /**
     * Hide Auctions settings menu for non-vendor users.
     *
     * @param array<string, string> $items Menu items array.
     * @return array<string, string> Modified menu items.
     */
    public function hide_auctions_settings_for_non_vendors(array $items): array
    {
        // Only show for vendors.
        if (!function_exists('dokan_is_user_seller') || !dokan_is_user_seller(get_current_user_id())) {
            unset($items['auctions-endpoint']);
        }

        return $items;
    }

    /**
     * Get hierarchical menu structure for WooCommerce My Account.
     *
     * @param array<string, string> $items Flat menu items array.
     * @return array<string, array<string, mixed>> Hierarchical menu structure.
     */
    public function get_hierarchical_menu_structure(array $items): array
    {
        $is_vendor = function_exists('dokan_is_user_seller') && dokan_is_user_seller(get_current_user_id());
        $current_endpoint = $this->get_current_endpoint();

        $structure = [];

        // Dashboard (top level)
        if (isset($items['dashboard'])) {
            $structure['dashboard'] = [
                'type' => 'top',
                'label' => $items['dashboard'],
                'endpoint' => 'dashboard',
                'url' => wc_get_account_endpoint_url('dashboard'),
                'is_active' => $current_endpoint === 'dashboard',
            ];
            unset($items['dashboard']);
        }

        // My Account (parent)
        $my_account_children = [];
        
        // Profile
        if (isset($items['edit-account'])) {
            $my_account_children['profile'] = [
                'label' => $items['edit-account'],
                'endpoint' => 'edit-account',
                'url' => wc_get_account_endpoint_url('edit-account'),
                'is_active' => is_wc_endpoint_url('edit-account') || $current_endpoint === 'edit-account',
            ];
            unset($items['edit-account']);
        }

        // Social Profiles (vendor only)
        if ($is_vendor && isset($items['social-profiles'])) {
            $my_account_children['social-profiles'] = [
                'label' => $items['social-profiles'],
                'endpoint' => 'social-profiles',
                'url' => wc_get_account_endpoint_url('social-profiles'),
                'is_active' => is_wc_endpoint_url('social-profiles') || $current_endpoint === 'social-profiles',
            ];
            unset($items['social-profiles']);
        }

        // Payment Settings (verified resellers only)
        $current_user_id = get_current_user_id();
        $payment_verification_status = get_user_meta($current_user_id, 'dokan_verification_status', true);
        if (empty($payment_verification_status)) {
            $payment_verification_status = get_user_meta($current_user_id, 'vendor_verification_status', true);
        }
        if ($payment_verification_status === 'approved' && isset($items['payment-settings'])) {
            $my_account_children['payment-settings'] = [
                'label' => $items['payment-settings'],
                'endpoint' => 'payment-settings',
                'url' => wc_get_account_endpoint_url('payment-settings'),
                'is_active' => is_wc_endpoint_url('payment-settings') || $current_endpoint === 'payment-settings',
            ];
            unset($items['payment-settings']);
        }

        // Settings
        if (isset($items['settings'])) {
            $my_account_children['settings'] = [
                'label' => $items['settings'],
                'endpoint' => 'settings',
                'url' => wc_get_account_endpoint_url('settings'),
                'is_active' => is_wc_endpoint_url('settings') || $current_endpoint === 'settings',
            ];
            unset($items['settings']);
        }

        // Remove My Basic Settings from menu (not shown in navigation)
        unset($items['my-basic-settings']);

        // Verify Yourself (available for all user types)
        $my_account_children['verify-yourself'] = [
            'label' => __('Verify Yourself', 'phlex-theme'),
            'endpoint' => 'verify-yourself',
            'url' => wc_get_account_endpoint_url('verify-yourself'),
            'is_active' => is_wc_endpoint_url('verify-yourself') || $current_endpoint === 'verify-yourself',
        ];

        if (!empty($my_account_children)) {
            // Check if any child is active
            $has_active_child = false;
            foreach ($my_account_children as $child) {
                if ($child['is_active']) {
                    $has_active_child = true;
                    break;
                }
            }

            $structure['my-account'] = [
                'type' => 'parent',
                'label' => __('My Account', 'phlex-theme'),
                'children' => $my_account_children,
                'is_active' => $has_active_child || in_array($current_endpoint, ['edit-account', 'social-profiles', 'settings', 'verify-yourself'], true),
            ];
        }

        // My Orders (parent)
        $my_orders_children = [];

        // Orders
        if (isset($items['orders'])) {
            $my_orders_children['orders'] = [
                'label' => $items['orders'],
                'endpoint' => 'orders',
                'url' => wc_get_account_endpoint_url('orders'),
                'is_active' => is_wc_endpoint_url('orders') || is_wc_endpoint_url('view-order') || $current_endpoint === 'orders' || strpos($current_endpoint, 'view-order') !== false,
            ];
            unset($items['orders']);
        }

        // Downloads
        if (isset($items['downloads'])) {
            $my_orders_children['downloads'] = [
                'label' => $items['downloads'],
                'endpoint' => 'downloads',
                'url' => wc_get_account_endpoint_url('downloads'),
                'is_active' => is_wc_endpoint_url('downloads') || $current_endpoint === 'downloads',
            ];
            unset($items['downloads']);
        }

        // Payment methods
        if (isset($items['payment-methods'])) {
            $my_orders_children['payment-methods'] = [
                'label' => $items['payment-methods'],
                'endpoint' => 'payment-methods',
                'url' => wc_get_account_endpoint_url('payment-methods'),
                'is_active' => is_wc_endpoint_url('payment-methods') || is_wc_endpoint_url('add-payment-method') || $current_endpoint === 'payment-methods' || strpos($current_endpoint, 'add-payment-method') !== false,
            ];
            unset($items['payment-methods']);
        }

        // Addresses
        if (isset($items['edit-address'])) {
            $my_orders_children['addresses'] = [
                'label' => $items['edit-address'],
                'endpoint' => 'edit-address',
                'url' => wc_get_account_endpoint_url('edit-address'),
                'is_active' => is_wc_endpoint_url('edit-address') || $current_endpoint === 'edit-address',
            ];
            unset($items['edit-address']);
        }

        if (!empty($my_orders_children)) {
            // Check if any child is active
            $has_active_child = false;
            foreach ($my_orders_children as $child) {
                if ($child['is_active']) {
                    $has_active_child = true;
                    break;
                }
            }

            $structure['my-orders'] = [
                'type' => 'parent',
                'label' => __('My Orders', 'phlex-theme'),
                'children' => $my_orders_children,
                'is_active' => $has_active_child || in_array($current_endpoint, ['orders', 'downloads', 'payment-methods', 'edit-address'], true) || strpos($current_endpoint, 'view-order') !== false || strpos($current_endpoint, 'add-payment-method') !== false,
            ];
        }

        // My Auctions (top level, available for all users)
        if (isset($items['my-auctions'])) {
            $structure['my-auctions'] = [
                'type' => 'top',
                'label' => $items['my-auctions'],
                'endpoint' => 'my-auctions',
                'url' => wc_get_account_endpoint_url('my-auctions'),
                'is_active' => is_wc_endpoint_url('my-auctions') || $current_endpoint === 'my-auctions',
            ];
            unset($items['my-auctions']);
        }

        // My Messages (top level, available for all users)
        if (isset($items['my-messages'])) {
            $structure['my-messages'] = [
                'type' => 'top',
                'label' => $items['my-messages'],
                'endpoint' => 'my-messages',
                'url' => wc_get_account_endpoint_url('my-messages'),
                'is_active' => is_wc_endpoint_url('my-messages') || $current_endpoint === 'my-messages',
            ];
            unset($items['my-messages']);
        }

        // Resell (parent, Dokan features, vendor only, verified resellers only)
        $current_user_id = get_current_user_id();
        $verification_status = get_user_meta($current_user_id, 'dokan_verification_status', true);
        if (empty($verification_status)) {
            $verification_status = get_user_meta($current_user_id, 'vendor_verification_status', true);
        }
        if ($is_vendor && $verification_status === 'approved' && function_exists('dokan_get_navigation_url')) {
            $resell_children = [];

            // Items (Resold Products)
            $resell_children['items'] = [
                'label' => __('Items', 'phlex-theme'),
                'endpoint' => 'resell-items',
                'url' => wc_get_account_endpoint_url('resell-items'),
                'is_active' => is_wc_endpoint_url('resell-items'),
            ];

            // Incoming Orders
            $resell_children['incoming-orders'] = [
                'label' => __('Incoming Orders', 'phlex-theme'),
                'endpoint' => 'incoming-orders',
                'url' => wc_get_account_endpoint_url('incoming-orders'),
                'is_active' => is_wc_endpoint_url('incoming-orders'),
            ];

            // Payment (Dokan Withdraw) - only show if user has access
            if (\Phlex_Theme\Resell_Payment_Handler::get_instance()->user_has_payment_access($current_user_id)) {
                $resell_children['payment'] = [
                    'label' => __('Payment', 'phlex-theme'),
                    'endpoint' => 'resell-payment',
                    'url' => wc_get_account_endpoint_url('resell-payment'),
                    'is_active' => is_wc_endpoint_url('resell-payment'),
                ];
            }

            // Check if any child is active (though Dokan handles this differently)
            $has_active_child = false;
            foreach ($resell_children as $child) {
                if ($child['is_active']) {
                    $has_active_child = true;
                    break;
                }
            }

            $structure['resell'] = [
                'type' => 'parent',
                'label' => __('Resell', 'phlex-theme'),
                'children' => $resell_children,
                'is_active' => $has_active_child,
            ];
            
            // Remove resell-items from items array to prevent it from appearing as a top-level item
            // (it's already handled as a child under Resell)
            unset($items['resell-items']);
        }

        // Log Out (top level)
        if (isset($items['customer-logout'])) {
            $structure['logout'] = [
                'type' => 'top',
                'label' => $items['customer-logout'],
                'endpoint' => 'customer-logout',
                'url' => wc_get_account_endpoint_url('customer-logout'),
                'is_active' => false,
            ];
            unset($items['customer-logout']);
        }

        // Remove resell-items from items array to prevent it from appearing as a top-level item
        // (it's already handled as a child under Resell, but unset here as a safety measure)
        unset($items['resell-items']);

        // Remove auctions-endpoint to prevent Auctions settings from appearing in the menu
        unset($items['auctions-endpoint']);

        // Add any remaining items as top level (custom menus)
        foreach ($items as $endpoint => $label) {
            if ($endpoint !== 'dashboard' && $endpoint !== 'customer-logout') {
                // Check if it's a custom endpoint we know about
                $custom_endpoints = ['my-auctions'];
                
                // Use is_wc_endpoint_url for better detection, fallback to current_endpoint check
                $is_active = is_wc_endpoint_url($endpoint) || $current_endpoint === $endpoint;
                
                // For custom endpoints, also check query vars
                if (!$is_active && in_array($endpoint, $custom_endpoints, true)) {
                    global $wp;
                    if (isset($wp->query_vars[$endpoint])) {
                        $is_active = true;
                    }
                }
                
                $structure[$endpoint] = [
                    'type' => 'top',
                    'label' => $label,
                    'endpoint' => $endpoint,
                    'url' => wc_get_account_endpoint_url($endpoint),
                    'is_active' => $is_active,
                ];
            }
        }

        return $structure;
    }

    /**
     * Get current endpoint from query vars.
     *
     * @return string Current endpoint.
     */
    private function get_current_endpoint(): string
    {
        // Check if we're on an account page
        if (!is_account_page()) {
            return 'dashboard';
        }

        global $wp;

        // Try using WooCommerce's is_wc_endpoint_url to check each endpoint
        $endpoints = wc_get_account_menu_items();
        
        // Check each endpoint to see if it's the current one
        foreach (array_keys($endpoints) as $endpoint) {
            if (is_wc_endpoint_url($endpoint)) {
                return $endpoint;
            }
        }

        // Check query vars directly as fallback
        if (isset($wp->query_vars) && !empty($wp->query_vars)) {
            $endpoint_keys = array_keys($endpoints);

            foreach ($wp->query_vars as $key => $value) {
                // Skip common WordPress query vars
                if (in_array($key, ['page', 'paged', 'posts_per_page', 'orderby', 'order', 'my-account'], true)) {
                    continue;
                }

                // If it's a known endpoint, return it
                if (in_array($key, $endpoint_keys, true)) {
                    return $key;
                }

                // Handle custom endpoints (like settings, social-profiles)
                // Check if it's a custom endpoint we've registered
                if ($key && !empty($key) && !is_numeric($key)) {
                    // Verify it's actually a valid endpoint by checking query vars
                    $all_endpoints = wc_get_account_menu_items();
                    if (isset($all_endpoints[$key]) || in_array($key, ['settings', 'social-profiles', 'my-auctions', 'my-messages'], true)) {
                        return $key;
                    }
                }
            }
        }

        // Check if we're viewing a specific order
        if (isset($wp->query_vars['view-order'])) {
            return 'orders';
        }

        // Check if we're adding payment method
        if (isset($wp->query_vars['add-payment-method'])) {
            return 'payment-methods';
        }

        // Fallback to dashboard if no endpoint found
        return 'dashboard';
    }

    /**
     * Enqueue hierarchical menu styles and scripts.
     *
     * @return void
     */
    public function enqueue_hierarchical_menu_assets(): void
    {
        if (!is_account_page()) {
            return;
        }

        // CSS and JS for hierarchical menu are now in frontend.css and frontend.js
        // No inline code needed - assets are enqueued via Scripts_Handler::enqueue_frontend_assets()
    }
  

    /**
     * Set up hooks for product grid display.
     *
     * @return void
     */
    public function setup_product_grid_hooks(): void
    {
        add_action('woocommerce_after_shop_loop_item', [$this, 'render_explore_button'], 15);
        add_action('woocommerce_after_shop_loop_item', [$this, 'render_product_price'], 15);
    }

    /**
     * Render "Explore Now" button on product grid.
     *
     * @return void
     */
    public function render_explore_button(): void
    {
        global $product;

        if (!$product instanceof \WC_Product) {
            return;
        }

        $product_link = get_permalink($product->get_id());
        printf(
            '<a class="button explore-now" href="%s">%s</a>',
            esc_url($product_link),
            esc_html__('Explore Now', 'phlex-theme')
        );
    }

    /**
     * Render custom product price on grid.
     *
     * @return void
     */
    public function render_product_price(): void
    {
        global $product;

        if (!$product instanceof \WC_Product) {
            return;
        }

        $price = wc_price($product->get_price());
        printf('<span class="price">%s</span>', wp_kses_post($price));
    }

    /**
     * Register My Auctions endpoint.
     *
     * @return void
     */
    public function register_my_auctions_endpoint(): void
    {
        add_rewrite_endpoint('my-auctions', EP_ROOT | EP_PAGES);

        // Flush rewrite rules once.
        if (get_option('phlex_auctions_endpoint_registered') !== '1') {
            flush_rewrite_rules();
            update_option('phlex_auctions_endpoint_registered', '1');
        }
    }

    /**
     * Add My Auctions query var.
     *
     * @param array<string, string> $vars Query vars.
     * @return array<string, string> Modified query vars.
     */
    public function add_my_auctions_query_var(array $vars): array
    {
        $vars['my-auctions'] = 'my-auctions';
        return $vars;
    }

    /**
     * Add My Auctions menu item.
     *
     * @param array<string, string> $items Menu items.
     * @return array<string, string> Modified menu items.
     */
    public function add_my_auctions_menu_item(array $items): array
    {
        $new_items = [];

        foreach ($items as $key => $label) {
            $new_items[$key] = $label;

            // Add after orders or dashboard
            if ($key === 'orders' || ($key === 'dashboard' && !isset($items['orders']))) {
                $new_items['my-auctions'] = __('My Auctions', 'phlex-theme');
            }
        }

        // Fallback: add if not yet added
        if (!isset($new_items['my-auctions'])) {
            $new_items['my-auctions'] = __('My Auctions', 'phlex-theme');
        }

        return $new_items;
    }

    /**
     * Render My Auctions content.
     *
     * @return void
     */
    public function render_my_auctions_content(): void
    {
        $template_path = get_stylesheet_directory() . '/woocommerce/myaccount/my-auctions.php';

        if (file_exists($template_path)) {
            include $template_path;
        } else {
            echo '<div class="woocommerce-info">';
            echo '<h2>' . esc_html__('My Auctions', 'phlex-theme') . '</h2>';
            echo '<p>' . esc_html__('You have not participated in any auctions yet.', 'phlex-theme') . '</p>';
            echo '</div>';
        }
    }

    /**
     * Rename WooCommerce account menu items.
     *
     * @param array<string, string> $items Menu items array.
     * @return array<string, string> Modified menu items.
     */
    public function rename_account_menu_items(array $items): array
    {
        $renames = [
            'edit-account' => __('My Profile', 'phlex-theme'),
            'orders'       => __('My Orders', 'phlex-theme'),
            'edit-address' => __('My Addresses', 'phlex-theme'),
        ];

        foreach ($renames as $key => $label) {
            if (isset($items[$key])) {
                $items[$key] = $label;
            }
        }

        return $items;
    }

    /**
     * Add custom product fields to WooCommerce product editor.
     *
     * Adds checkboxes for product condition and color condition dropdown.
     *
     * @return void
     */
    public function add_custom_product_fields(): void
    {
        global $post;

        if (!$post) {
            return;
        }

        $product = wc_get_product($post->ID);

        if (!$product instanceof \WC_Product) {
            return;
        }

        // Retrieve saved values.
        $checkbox_1      = $product->get_meta('_custom_checkbox_1', true);
        $checkbox_2      = $product->get_meta('_custom_checkbox_2', true);
        $checkbox_3      = $product->get_meta('_custom_checkbox_3', true);
        $checkbox_4      = $product->get_meta('_custom_checkbox_4', true);
        $color_condition = $product->get_meta('_color_condition', true);

        $this->render_product_condition_fields(
            $checkbox_1,
            $checkbox_2,
            $checkbox_3,
            $checkbox_4,
            $color_condition
        );
    }

    /**
     * Render product condition fields HTML.
     *
     * @param string $checkbox_1 Display Box value.
     * @param string $checkbox_2 Label value.
     * @param string $checkbox_3 Poster value.
     * @param string $checkbox_4 Certificate value.
     * @param string $color_condition Color condition value.
     * @return void
     */
    private function render_product_condition_fields(
        string $checkbox_1,
        string $checkbox_2,
        string $checkbox_3,
        string $checkbox_4,
        string $color_condition
    ): void {
        $conditions = [
            ''          => __('Select condition', 'phlex-theme'),
            'excellent' => __('Excellent', 'phlex-theme'),
            '100%'      => __('100%', 'phlex-theme'),
            '90%'       => __('90%', 'phlex-theme'),
            '80%'       => __('80%', 'phlex-theme'),
            '70%'       => __('70%', 'phlex-theme'),
            '60%'       => __('60%', 'phlex-theme'),
            '50%'       => __('50%', 'phlex-theme'),
            '40%'       => __('40%', 'phlex-theme'),
            '30%'       => __('30%', 'phlex-theme'),
            '20%'       => __('20%', 'phlex-theme'),
            '10%'       => __('10%', 'phlex-theme'),
        ];
        ?>
        <div class="options_group">
            <p class="form-field">
                <label for="custom_checkbox_1"><?php esc_html_e('Display Box', 'phlex-theme'); ?></label>
                <input type="checkbox" class="checkbox" name="custom_checkbox_1" id="custom_checkbox_1" 
                       value="yes" <?php checked($checkbox_1, 'yes'); ?> />
            </p>
            <p class="form-field">
                <label for="custom_checkbox_2"><?php esc_html_e('Label', 'phlex-theme'); ?></label>
                <input type="checkbox" class="checkbox" name="custom_checkbox_2" id="custom_checkbox_2" 
                       value="yes" <?php checked($checkbox_2, 'yes'); ?> />
            </p>
            <p class="form-field">
                <label for="custom_checkbox_3"><?php esc_html_e('Poster', 'phlex-theme'); ?></label>
                <input type="checkbox" class="checkbox" name="custom_checkbox_3" id="custom_checkbox_3" 
                       value="yes" <?php checked($checkbox_3, 'yes'); ?> />
            </p>
            <p class="form-field">
                <label for="custom_checkbox_4"><?php esc_html_e('Certificate', 'phlex-theme'); ?></label>
                <input type="checkbox" class="checkbox" name="custom_checkbox_4" id="custom_checkbox_4" 
                       value="yes" <?php checked($checkbox_4, 'yes'); ?> />
            </p>
            <p class="form-field">
                <label for="color_condition"><?php esc_html_e('Color condition', 'phlex-theme'); ?></label>
                <select name="color_condition" id="color_condition" class="select short">
                    <?php foreach ($conditions as $value => $label) : ?>
                        <option value="<?php echo esc_attr($value); ?>" <?php selected($color_condition, $value); ?>>
                            <?php echo esc_html($label); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </p>
        </div>
        <?php
    }

    /**
     * Save custom product fields.
     *
     * @param int $post_id The product post ID.
     * @return void
     */
    public function save_custom_product_fields(int $post_id): void
    {
        $product = wc_get_product($post_id);

        if (!$product instanceof \WC_Product) {
            return;
        }

        // Sanitize and save checkbox values.
        $checkboxes = ['custom_checkbox_1', 'custom_checkbox_2', 'custom_checkbox_3', 'custom_checkbox_4'];

        foreach ($checkboxes as $checkbox) {
            $value = isset($_POST[$checkbox]) ? 'yes' : 'no';
            $product->update_meta_data('_' . $checkbox, $value);
        }

        // Sanitize and save color condition.
        $color_condition = isset($_POST['color_condition'])
            ? sanitize_text_field(wp_unslash($_POST['color_condition']))
            : '';
        $product->update_meta_data('_color_condition', $color_condition);

        $product->save();
    }

    /**
     * Display custom fields on single product page.
     *
     * @return void
     */
    public function display_custom_fields_on_product(): void
    {
        global $product;

        if (!$product instanceof \WC_Product || !is_product()) {
            return;
        }

        $checkbox_1      = $product->get_meta('_custom_checkbox_1', true);
        $checkbox_2      = $product->get_meta('_custom_checkbox_2', true);
        $color_condition = $product->get_meta('_color_condition', true);

        if ($checkbox_1 !== 'yes' && $checkbox_2 !== 'yes' && empty($color_condition)) {
            return;
        }

        echo '<div class="custom-fields">';

        if ($checkbox_1 === 'yes') {
            printf('<p>%s</p>', esc_html__('Original box: Yes', 'phlex-theme'));
        }

        if ($checkbox_2 === 'yes') {
            printf('<p>%s</p>', esc_html__('Label: Yes', 'phlex-theme'));
        }

        if (!empty($color_condition)) {
            printf(
                '<p>%s %s</p>',
                esc_html__('Color condition:', 'phlex-theme'),
                esc_html(ucfirst($color_condition))
            );
        }

        echo '</div>';
    }

    /**
     * Add resold product fields to WooCommerce product editor (admin only).
     *
     * Only shows for products with _is_resold_product = yes and _original_product_id exists.
     *
     * @return void
     */
    public function add_resold_product_fields(): void
    {
        global $post;

        if (!$post) {
            return;
        }

        $product = wc_get_product($post->ID);

        if (!$product instanceof \WC_Product) {
            return;
        }

        // Only show for resold products with original product ID.
        $is_resold = $product->get_meta('_is_resold_product', true) === 'yes';
        $original_id = $product->get_meta('_original_product_id', true);

        if (!$is_resold || empty($original_id)) {
            return;
        }

        // Retrieve saved values.
        $additional_description = $product->get_meta('_resold_additional_description', true);
        $display_box = $product->get_meta('_resold_display_box', true);
        $certificate = $product->get_meta('_resold_certificate', true);
        $screen_print = $product->get_meta('_resold_screen_print', true);
        $tracked_shipping = $product->get_meta('_resold_tracked_shipping', true);

        ?>
        <div class="options_group resold-product-fields">
            <h3 style="padding: 10px; background: #f5f5f5; margin: 20px 0 10px 0;">
                <?php esc_html_e('Resold Product Information', 'phlex-theme'); ?>
            </h3>

            <p class="form-field">
                <label for="resold_additional_description"><?php esc_html_e('Additional Description', 'phlex-theme'); ?></label>
                <textarea id="resold_additional_description" name="resold_additional_description" rows="5" class="large-text" placeholder="<?php esc_attr_e('Add condition notes, context, extras, etc.', 'phlex-theme'); ?>"><?php echo esc_textarea($additional_description); ?></textarea>
                <span class="description"><?php esc_html_e('Optional: Add any additional information such as condition notes, context, or extras.', 'phlex-theme'); ?></span>
            </p>

            <p class="form-field">
                <label><?php esc_html_e('Items Included', 'phlex-theme'); ?></label>
                <span class="description" style="display: block; margin-bottom: 10px;">
                    <?php esc_html_e('Please select at least one item that is included with this product.', 'phlex-theme'); ?>
                </span>
                <label style="display: block; margin: 5px 0;">
                    <input type="checkbox" name="resold_display_box" value="yes" <?php checked($display_box, 'yes'); ?>>
                    <?php esc_html_e('Original display box included', 'phlex-theme'); ?>
                </label>
                <label style="display: block; margin: 5px 0;">
                    <input type="checkbox" name="resold_certificate" value="yes" <?php checked($certificate, 'yes'); ?>>
                    <?php esc_html_e('Certificate of authenticity included', 'phlex-theme'); ?>
                </label>
                <label style="display: block; margin: 5px 0;">
                    <input type="checkbox" name="resold_screen_print" value="yes" <?php checked($screen_print, 'yes'); ?>>
                    <?php esc_html_e('Original screen print', 'phlex-theme'); ?>
                </label>
            </p>

            <p class="form-field">
                <label>
                    <input type="checkbox" name="resold_tracked_shipping" value="yes" <?php checked($tracked_shipping, 'yes'); ?>>
                    <?php esc_html_e('I offer tracked shipping for this product', 'phlex-theme'); ?>
                </label>
                <span class="description"><?php esc_html_e('Check this box if you provide tracked shipping for this resold product.', 'phlex-theme'); ?></span>
            </p>
        </div>
        <?php
    }

    /**
     * Save resold product fields.
     *
     * @param int $post_id The product post ID.
     * @return void
     */
    public function save_resold_product_fields(int $post_id): void
    {
        $product = wc_get_product($post_id);

        if (!$product instanceof \WC_Product) {
            return;
        }

        // Only save for resold products with original product ID.
        $is_resold = $product->get_meta('_is_resold_product', true) === 'yes';
        $original_id = $product->get_meta('_original_product_id', true);

        if (!$is_resold || empty($original_id)) {
            return;
        }

        // Save additional description.
        // phpcs:ignore WordPress.Security.NonceVerification.Missing
        if (isset($_POST['resold_additional_description'])) {
            $additional_description = sanitize_textarea_field(wp_unslash($_POST['resold_additional_description']));
            $product->update_meta_data('_resold_additional_description', $additional_description);
        }

        // Save required items checkboxes.
        // phpcs:ignore WordPress.Security.NonceVerification.Missing
        $display_box = isset($_POST['resold_display_box']) && $_POST['resold_display_box'] === 'yes' ? 'yes' : 'no';
        $certificate = isset($_POST['resold_certificate']) && $_POST['resold_certificate'] === 'yes' ? 'yes' : 'no';
        $screen_print = isset($_POST['resold_screen_print']) && $_POST['resold_screen_print'] === 'yes' ? 'yes' : 'no';

        $product->update_meta_data('_resold_display_box', $display_box);
        $product->update_meta_data('_resold_certificate', $certificate);
        $product->update_meta_data('_resold_screen_print', $screen_print);

        // Save tracked shipping.
        // phpcs:ignore WordPress.Security.NonceVerification.Missing
        $tracked_shipping = isset($_POST['resold_tracked_shipping']) && $_POST['resold_tracked_shipping'] === 'yes' ? 'yes' : 'no';
        $product->update_meta_data('_resold_tracked_shipping', $tracked_shipping);

        $product->save();
    }

    /**
     * Remove shipping tab from product data.
     *
     * @param array<string, array<string, mixed>> $tabs Product data tabs.
     * @return array<string, array<string, mixed>> Modified tabs.
     */
    public function remove_shipping_tab(array $tabs): array
    {
        unset($tabs['shipping']);
        return $tabs;
    }

    /**
     * Redirect non-logged in users from checkout.
     *
     * @return void
     */
    public function redirect_checkout_for_guests(): void
    {
        if (is_checkout() && !is_user_logged_in()) {
            wp_safe_redirect(home_url('/register'));
            exit;
        }
    }

    /**
     * Customize checkout return URL.
     *
     * @param string         $return_url Default return URL.
     * @param \WC_Order|null $order      The order object (can be null).
     * @return string Modified return URL.
     */
    public function custom_return_url(string $return_url, ?\WC_Order $order = null): string
    {
        if (!is_user_logged_in() || $order === null) {
            return $return_url;
        }

        return wc_get_account_endpoint_url('orders');
    }

    /**
     * Ensure add to cart button displays on single product.
     *
     * @return void
     */
    public function ensure_add_to_cart_button(): void
    {
        global $product;

        if (!$product instanceof \WC_Product) {
            return;
        }

        if ($product->is_purchasable() && $product->is_in_stock()) {
            if (!did_action('woocommerce_template_single_add_to_cart')) {
                woocommerce_template_single_add_to_cart();
            }
        }
    }

    /**
     * Handle resell product save to set proper status and meta.
     *
     * @param \WC_Product            $product    The product object.
     * @param \WC_Product_Data_Store $data_store The data store.
     * @return void
     */
    public function handle_resell_product_save(\WC_Product $product, $data_store): void
    {
        // phpcs:ignore WordPress.Security.NonceVerification.Missing
        if (!isset($_POST['is_from_resell']) || $_POST['is_from_resell'] !== 'yes') {
            return;
        }

        $product->set_status('publish');
        $product->update_meta_data('_is_resold_product', 'yes');
        $product->set_stock_status('instock');
        $product->set_manage_stock(false);
        $product->set_sold_individually(true); // Prevent multiple additions to cart.
    }

    /**
     * Limit quantity to 1 for resold products.
     *
     * @param int|string $max_quantity Maximum quantity.
     * @param \WC_Product $product Product object.
     * @return int|string
     */
    public function limit_resold_product_quantity($max_quantity, \WC_Product $product)
    {
        if ($this->is_resold_product($product)) {
            return 1;
        }
        return $max_quantity;
    }

    /**
     * Set minimum quantity to 1 for resold products.
     *
     * @param int|string $min_quantity Minimum quantity.
     * @param \WC_Product $product Product object.
     * @return int|string
     */
    public function limit_resold_product_quantity_min($min_quantity, \WC_Product $product)
    {
        if ($this->is_resold_product($product)) {
            return 1;
        }
        return $min_quantity;
    }

    /**
     * Set resold products as sold individually to prevent multiple additions.
     *
     * @param bool $sold_individually Whether product is sold individually.
     * @param \WC_Product $product Product object.
     * @return bool
     */
    public function set_resold_product_sold_individually($sold_individually, \WC_Product $product)
    {
        if ($this->is_resold_product($product)) {
            return true;
        }
        return $sold_individually;
    }

    /**
     * Validate add to cart for resold products.
     *
     * @param bool $passed Validation result.
     * @param int $product_id Product ID.
     * @param int $quantity Quantity.
     * @param int $variation_id Variation ID.
     * @param array $variations Variation data.
     * @return bool
     */
    public function validate_resold_product_add_to_cart($passed, $product_id, $quantity, $variation_id = 0, $variations = [])
    {
        $product = wc_get_product($variation_id ? $variation_id : $product_id);
        if (!$product instanceof \WC_Product) {
            return $passed;
        }

        if (!$this->is_resold_product($product)) {
            return $passed;
        }

        // Limit quantity to 1.
        if ($quantity > 1) {
            wc_add_notice(__('Resold products can only be purchased with quantity 1.', 'phlex-theme'), 'error');
            return false;
        }

        // Check if product is already in cart.
        if (WC()->cart && !WC()->cart->is_empty()) {
            foreach (WC()->cart->get_cart() as $cart_item_key => $cart_item) {
                $cart_product_id = $cart_item['variation_id'] ? $cart_item['variation_id'] : $cart_item['product_id'];
                if ($cart_product_id === $product_id || $cart_product_id === $variation_id) {
                    wc_add_notice(__('This resold product is already in your cart. You can only purchase one of each resold product.', 'phlex-theme'), 'error');
                    return false;
                }
            }
        }

        // Check if product is already sold.
        if ($this->is_resold_product_sold($product)) {
            wc_add_notice(__('This product has already been sold and is no longer available.', 'phlex-theme'), 'error');
            return false;
        }

        return $passed;
    }

    /**
     * Check if resold product is purchasable.
     *
     * @param bool $purchasable Whether product is purchasable.
     * @param \WC_Product $product Product object.
     * @return bool
     */
    public function check_resold_product_purchasable($purchasable, \WC_Product $product)
    {
        if (!$this->is_resold_product($product)) {
            return $purchasable;
        }

        // If already sold, not purchasable.
        if ($this->is_resold_product_sold($product)) {
            return false;
        }

        return $purchasable;
    }

    /**
     * Hide products from rejected vendors in frontend queries.
     *
     * @param \WP_Query $query WordPress query object.
     * @return void
     */
    public function hide_rejected_vendor_products(\WP_Query $query): void
    {
        // Only apply to frontend product queries (shop, archive, search, etc.).
        if (is_admin() || !$query->is_main_query()) {
            return;
        }

        // Don't apply to single product pages (visibility filter handles that).
        if (is_product()) {
            return;
        }

        // Only apply to product post type queries.
        $post_type = $query->get('post_type');
        if ($post_type !== 'product' && !in_array('product', (array) $post_type, true)) {
            return;
        }

        $current_user_id = get_current_user_id();

        // Get all products by rejected vendors.
        $rejected_vendor_ids = $this->get_rejected_vendor_ids();

        if (empty($rejected_vendor_ids)) {
            return;
        }

        // If current user is viewing, allow their own products by not excluding them.
        if ($current_user_id > 0) {
            // Remove current user from rejected list if they're in it.
            $rejected_vendor_ids = array_diff($rejected_vendor_ids, [$current_user_id]);
        }

        if (empty($rejected_vendor_ids)) {
            return;
        }

        // Exclude products from rejected vendors by post author.
        $author__not_in = $query->get('author__not_in');
        if (!is_array($author__not_in)) {
            $author__not_in = [];
        }
        $author__not_in = array_merge($author__not_in, $rejected_vendor_ids);
        $query->set('author__not_in', array_unique($author__not_in));

        // Also exclude products with _product_author meta matching rejected vendors.
        $meta_query = $query->get('meta_query');
        if (!is_array($meta_query)) {
            $meta_query = [];
        }

        // Add meta query to exclude products with _product_author in rejected list.
        $meta_query[] = [
            'relation' => 'OR',
            [
                'key' => '_product_author',
                'value' => $rejected_vendor_ids,
                'compare' => 'NOT IN',
            ],
            [
                'key' => '_product_author',
                'compare' => 'NOT EXISTS',
            ],
        ];

        $query->set('meta_query', $meta_query);
    }

    /**
     * Check if resold product is visible (hide if vendor is rejected).
     *
     * @param bool $visible Whether product is visible.
     * @param int $product_id Product ID.
     * @return bool
     */
    public function check_resold_product_visibility($visible, $product_id)
    {
        $product = wc_get_product($product_id);
        if (!$product instanceof \WC_Product) {
            return $visible;
        }

        // Get product author (check meta first, then post author).
        $author_id = $product->get_meta('_product_author', true);
        if (empty($author_id)) {
            $post = get_post($product_id);
            $author_id = $post ? $post->post_author : 0;
        }

        if (empty($author_id)) {
            return $visible;
        }

        // Check if vendor is rejected.
        $verification_status = get_user_meta($author_id, 'vendor_verification_status', true);
        if (empty($verification_status)) {
            $verification_status = get_user_meta($author_id, 'dokan_verification_status', true);
        }

        // If rejected, only visible to the author.
        if ($verification_status === 'rejected') {
            $current_user_id = get_current_user_id();
            return ($current_user_id === (int) $author_id);
        }

        return $visible;
    }

    /**
     * Check if product is a resold product.
     *
     * @param \WC_Product $product Product object.
     * @return bool
     */
    private function is_resold_product(\WC_Product $product): bool
    {
        $is_resold = $product->get_meta('_is_resold_product', true) === 'yes';
        $original_id = $product->get_meta('_original_product_id', true);
        return $is_resold && !empty($original_id);
    }

    /**
     * Check if resold product has been sold.
     *
     * @param \WC_Product $product Product object.
     * @return bool
     */
    private function is_resold_product_sold(\WC_Product $product): bool
    {
        $product_id = $product->get_id();

        // Check order items directly for completed/processing orders.
        global $wpdb;
        $order_ids = $wpdb->get_col(
            $wpdb->prepare(
                "SELECT DISTINCT oi.order_id 
                FROM {$wpdb->prefix}woocommerce_order_items oi
                INNER JOIN {$wpdb->prefix}woocommerce_order_itemmeta oim ON oi.order_item_id = oim.order_item_id
                INNER JOIN {$wpdb->posts} p ON oi.order_id = p.ID
                WHERE oim.meta_key IN ('_product_id', '_variation_id')
                AND oim.meta_value = %d
                AND p.post_status IN ('wc-completed', 'wc-processing')
                LIMIT 1",
                $product_id
            )
        );

        if (!empty($order_ids)) {
            return true;
        }

        // Also check if product is marked as out of stock (might be set when sold).
        if ($product->get_stock_status() === 'outofstock' && $product->get_meta('_is_resold_product', true) === 'yes') {
            // Double-check with orders to be sure.
            return !empty($order_ids);
        }

        return false;
    }

    /**
     * Get IDs of vendors with rejected verification status.
     *
     * @return array
     */
    private function get_rejected_vendor_ids(): array
    {
        global $wpdb;

        $user_ids = $wpdb->get_col(
            "SELECT user_id 
            FROM {$wpdb->usermeta} 
            WHERE meta_key = 'vendor_verification_status' 
            AND meta_value = 'rejected'
            UNION
            SELECT user_id 
            FROM {$wpdb->usermeta} 
            WHERE meta_key = 'dokan_verification_status' 
            AND meta_value = 'rejected'"
        );

        return array_map('intval', $user_ids);
    }

    /**
     * Add body class for resold products.
     *
     * @param array $classes Body classes.
     * @return array
     */
    public function add_resold_product_body_class(array $classes): array
    {
        if (is_product()) {
            global $product;
            if ($product instanceof \WC_Product && $this->is_resold_product($product)) {
                $classes[] = 'product-is-resold';
                if ($this->is_resold_product_sold($product)) {
                    $classes[] = 'product-is-sold';
                }
            }
        }
        return $classes;
    }

    /**
     * Modify add to cart button text for sold resold products.
     *
     * @param string $text Button text.
     * @param \WC_Product $product Product object.
     * @return string
     */
    public function modify_add_to_cart_text_for_sold_resold(string $text, \WC_Product $product): string
    {
        if ($this->is_resold_product($product) && $this->is_resold_product_sold($product)) {
            return __('Sold Out', 'phlex-theme');
        }
        return $text;
    }

    /**
     * Disable add to cart link for sold resold products in loops.
     *
     * @param string $link Add to cart link HTML.
     * @param \WC_Product $product Product object.
     * @return string
     */
    public function disable_add_to_cart_for_sold_resold(string $link, \WC_Product $product): string
    {
        if ($this->is_resold_product($product) && $this->is_resold_product_sold($product)) {
            return '<a class="button disabled" style="opacity: 0.6; cursor: not-allowed;">' . esc_html__('Sold Out', 'phlex-theme') . '</a>';
        }
        return $link;
    }

    /**
     * Setup conditional tracking information display.
     * Removes AST plugin's default hooks and adds conditional ones.
     *
     * @return void
     */
    public function setup_conditional_tracking_display(): void
    {
        // Only run if AST plugin is active.
        if (!function_exists('wc_advanced_shipment_tracking')) {
            return;
        }

        $ast_instance = wc_advanced_shipment_tracking();
        if (!$ast_instance || !isset($ast_instance->actions)) {
            return;
        }

        // Remove the default AST plugin hooks.
        remove_action('woocommerce_view_order', [$ast_instance->actions, 'show_tracking_info_order']);
        // Note: AST plugin uses add_action but this is actually a filter hook.
        remove_action('woocommerce_my_account_my_orders_actions', [$ast_instance->actions, 'add_column_my_account_orders_ast_track_column'], 10);
        remove_filter('woocommerce_my_account_my_orders_actions', [$ast_instance->actions, 'add_column_my_account_orders_ast_track_column'], 10);

        // Add our conditional hooks.
        add_action('woocommerce_view_order', [$this, 'conditionally_show_tracking_info'], 10, 1);
        add_filter('woocommerce_my_account_my_orders_actions', [$this, 'conditionally_add_track_action'], 10, 2);
    }

    /**
     * Conditionally show tracking information only if order has products with resold_tracked_shipping.
     *
     * @param int $order_id Order ID.
     * @return void
     */
    public function conditionally_show_tracking_info(int $order_id): void
    {
        // Check if AST plugin is active.
        if (!function_exists('wc_advanced_shipment_tracking')) {
            return;
        }

        $order = wc_get_order($order_id);
        if (!$order) {
            return;
        }

        // Check if order has products with resold_tracked_shipping = yes.
        if (!$this->has_resold_tracked_shipping($order)) {
            return;
        }

        // If condition is met, call AST plugin's tracking info display function.
        $ast_instance = wc_advanced_shipment_tracking();
        if ($ast_instance && isset($ast_instance->actions)) {
            $ast_instance->actions->show_tracking_info_order($order_id);
        }
    }

    /**
     * Conditionally add Track action button only if order has products with resold_tracked_shipping.
     *
     * @param array $actions Order actions array.
     * @param \WC_Order $order Order object.
     * @return array Modified actions array.
     */
    public function conditionally_add_track_action(array $actions, \WC_Order $order): array
    {
        // Check if AST plugin is active.
        if (!function_exists('wc_advanced_shipment_tracking')) {
            return $actions;
        }

        // Check if order has products with resold_tracked_shipping = yes.
        if (!$this->has_resold_tracked_shipping($order)) {
            return $actions;
        }

        // If condition is met, call AST plugin's track action function.
        $ast_instance = wc_advanced_shipment_tracking();
        if ($ast_instance && isset($ast_instance->actions)) {
            $actions = $ast_instance->actions->add_column_my_account_orders_ast_track_column($actions, $order);
        }

        return $actions;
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
     * Mark resold products as sold when order is completed/processing.
     *
     * @param int $order_id Order ID.
     * @return void
     */
    public function mark_resold_product_as_sold(int $order_id): void
    {
        $order = wc_get_order($order_id);
        if (!$order) {
            return;
        }

        foreach ($order->get_items() as $item) {
            $product_id = $item->get_product_id();
            $product = wc_get_product($product_id);
            
            if (!$product instanceof \WC_Product) {
                continue;
            }

            // If it's a resold product, mark it as out of stock.
            if ($this->is_resold_product($product)) {
                $product->set_stock_status('outofstock');
                $product->save();
            }
        }
    }

    /**
     * Ensure resold products are set as sold individually when saved.
     *
     * @param int $product_id Product ID.
     * @return void
     */
    public function ensure_resold_product_sold_individually_on_save(int $product_id): void
    {
        $product = wc_get_product($product_id);
        if (!$product instanceof \WC_Product) {
            return;
        }

        if ($this->is_resold_product($product) && !$product->is_sold_individually()) {
            $product->set_sold_individually(true);
            $product->save();
        }
    }
}

