<?php
/**
 * Dokan Handler Class
 *
 * Handles Dokan marketplace customizations including vendor verification,
 * store management, product listing, and vendor-specific features.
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
 * Class Dokan_Handler
 *
 * Manages all Dokan marketplace customizations for the theme.
 *
 * @since 1.0.0
 */
final class Dokan_Handler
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
     * @return self The Dokan_Handler instance.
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
        // Admin notices for required functions.
        add_action('admin_notices', [$this, 'check_required_functions']);

        // Custom product fields for Dokan.
        add_action('dokan_product_edit_after_inventory_variants', [$this, 'add_dokan_product_fields']);
        add_action('dokan_process_product_meta', [$this, 'save_dokan_product_fields']);

        // Vendor product quantity management.
        add_action('dokan_new_product_added', [$this, 'set_initial_product_quantity'], 10, 2);
        add_action('dokan_product_updated', [$this, 'set_initial_product_quantity'], 10, 2);
        add_action('woocommerce_checkout_order_processed', [$this, 'update_stock_on_purchase']);

        // Social fields customization.
        add_filter('dokan_profile_social_fields', [$this, 'remove_social_fields']);

        // Text translations.
        add_filter('gettext', [$this, 'translate_dokan_text'], 20, 3);

        // Remove profile completeness bar.
        remove_action('dokan_store_profile_frame_after', 'dokan_profile_completion_widget', 10);

        // Vendor migration redirect.
        add_action('dokan_new_seller_created', [$this, 'redirect_after_migration'], 10, 2);

        // Store sorting.
        add_action('pre_get_posts', [$this, 'custom_store_sorting']);

        // Product removal handling.
        add_action('template_redirect', [$this, 'handle_product_removal']);

        // Customer dashboard redirection - DISABLED: Customers can access my-account without migration redirect.
        // add_action('template_redirect', [$this, 'redirect_customer_to_migration']);

        // Restrict product creation/selling unless verification is approved.
        add_filter('dokan_can_add_product', [$this, 'check_verification_before_product_creation'], 10, 1);
        add_action('dokan_before_product_listing', [$this, 'check_verification_on_product_listing']);
        add_action('template_redirect', [$this, 'prevent_unverified_product_creation']);
    }

    /**
     * Check for required Dokan and WooCommerce functions.
     *
     * @return void
     */
    public function check_required_functions(): void
    {
        $required_functions = [
            'wc_get_order',
            'dokan_is_user_seller',
            'dokan_get_seller_id_by_order',
        ];

        $missing = array_filter($required_functions, fn($func) => !function_exists($func));

        if (!empty($missing)) {
            printf(
                '<div class="error"><p>%s</p></div>',
                esc_html(sprintf(
                    /* translators: %s: comma-separated list of missing functions */
                    __('Missing required functions: %s. Please ensure WooCommerce and Dokan are activated.', 'phlex-theme'),
                    implode(', ', $missing)
                ))
            );
        }
    }

    /**
     * Check if vendor is verified.
     *
     * @param int $vendor_id The vendor user ID.
     * @return bool True if vendor is verified.
     */
    public function is_vendor_verified(int $vendor_id): bool
    {
        $status = get_user_meta($vendor_id, 'dokan_verification_status', true);
        return $status === 'approved';
    }

    /**
     * Add custom fields to Dokan product editor.
     *
     * @return void
     */
    public function add_dokan_product_fields(): void
    {
        global $post;

        if (!$post) {
            return;
        }

        $product = wc_get_product($post->ID);

        if (!$product instanceof \WC_Product) {
            return;
        }

        $checkbox_1      = $product->get_meta('_custom_checkbox_1', true);
        $checkbox_2      = $product->get_meta('_custom_checkbox_2', true);
        $checkbox_3      = $product->get_meta('_custom_checkbox_3', true);
        $checkbox_4      = $product->get_meta('_custom_checkbox_4', true);
        $color_condition = $product->get_meta('_color_condition', true);

        $this->render_dokan_product_fields(
            $checkbox_1,
            $checkbox_2,
            $checkbox_3,
            $checkbox_4,
            $color_condition
        );
    }

    /**
     * Render Dokan-specific product condition fields.
     *
     * @param string $checkbox_1 Display Box value.
     * @param string $checkbox_2 Label value.
     * @param string $checkbox_3 Poster value.
     * @param string $checkbox_4 Certificate value.
     * @param string $color_condition Color condition value.
     * @return void
     */
    private function render_dokan_product_fields(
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

        $checkboxes = [
            'custom_checkbox_1' => ['value' => $checkbox_1, 'label' => __('Display Box', 'phlex-theme')],
            'custom_checkbox_2' => ['value' => $checkbox_2, 'label' => __('Label', 'phlex-theme')],
            'custom_checkbox_3' => ['value' => $checkbox_3, 'label' => __('Poster', 'phlex-theme')],
            'custom_checkbox_4' => ['value' => $checkbox_4, 'label' => __('Certificate', 'phlex-theme')],
        ];
        ?>
        <div class="cstm-checks">
            <label class="my-input-label"><?php esc_html_e('Product Condition', 'phlex-theme'); ?></label>
            <div style="display: flex; flex-direction: row;">
                <?php foreach ($checkboxes as $name => $checkbox) : ?>
                    <div class="dokan-form-group">
                        <label>
                            <input type="checkbox" name="<?php echo esc_attr($name); ?>" value="yes" 
                                   <?php checked($checkbox['value'], 'yes'); ?> />
                            <?php echo esc_html($checkbox['label']); ?>
                        </label>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="dokan-form-group">
                <label for="color_condition"><?php esc_html_e('Color condition', 'phlex-theme'); ?></label>
                <select name="color_condition" id="color_condition">
                    <?php foreach ($conditions as $value => $label) : ?>
                        <option value="<?php echo esc_attr($value); ?>" <?php selected($color_condition, $value); ?>>
                            <?php echo esc_html($label); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <?php
    }

    /**
     * Save Dokan product custom fields.
     *
     * @param int $post_id The product post ID.
     * @return void
     */
    public function save_dokan_product_fields(int $post_id): void
    {
        $product = wc_get_product($post_id);

        if (!$product instanceof \WC_Product) {
            return;
        }

        $checkboxes = ['custom_checkbox_1', 'custom_checkbox_2', 'custom_checkbox_3', 'custom_checkbox_4'];

        foreach ($checkboxes as $checkbox) {
            // phpcs:ignore WordPress.Security.NonceVerification.Missing
            $value = isset($_POST[$checkbox]) ? 'yes' : 'no';
            $product->update_meta_data('_' . $checkbox, $value);
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Missing
        $color_condition = isset($_POST['color_condition'])
            ? sanitize_text_field(wp_unslash($_POST['color_condition']))
            : '';
        $product->update_meta_data('_color_condition', $color_condition);

        $product->save();
    }

    /**
     * Set initial product quantity to 1 when vendor adds product.
     *
     * @param int              $product_id The product ID.
     * @param array<string, mixed> $postdata   The post data.
     * @return void
     */
    public function set_initial_product_quantity(int $product_id, array $postdata): void
    {
        update_post_meta($product_id, '_stock', 1);
        update_post_meta($product_id, '_stock_status', 'instock');
        update_post_meta($product_id, '_manage_stock', 'yes');

        if (function_exists('wc_update_product_stock')) {
            $product = wc_get_product($product_id);
            if ($product instanceof \WC_Product) {
                wc_update_product_stock($product, 1, 'set');
            }
        }
    }

    /**
     * Update stock to 0 when vendor product is purchased.
     *
     * @param int $order_id The order ID.
     * @return void
     */
    public function update_stock_on_purchase(int $order_id): void
    {
        $order = wc_get_order($order_id);

        if (!$order instanceof \WC_Order) {
            return;
        }

        if (!function_exists('dokan_get_seller_id_by_order') || !function_exists('dokan_is_user_seller')) {
            return;
        }

        foreach ($order->get_items() as $item) {
            $product_id = $item->get_product_id();
            $product    = wc_get_product($product_id);

            if (!$product instanceof \WC_Product) {
                continue;
            }

            $vendor_id      = dokan_get_seller_id_by_order($order_id);
            $product_author = (int) get_post_field('post_author', $product_id);

            if ($vendor_id && dokan_is_user_seller($vendor_id) && $product_author === $vendor_id) {
                update_post_meta($product_id, '_stock', 0);
                update_post_meta($product_id, '_stock_status', 'outofstock');

                if (function_exists('wc_update_product_stock')) {
                    wc_update_product_stock($product, 0, 'set');
                }
            }
        }
    }

    /**
     * Remove unwanted social fields from Dokan profile.
     *
     * @param array<string, mixed> $social_fields Social fields array.
     * @return array<string, mixed> Modified social fields.
     */
    public function remove_social_fields(array $social_fields): array
    {
        $fields_to_remove = ['flickr', 'pinterest', 'threads'];

        foreach ($fields_to_remove as $field) {
            unset($social_fields[$field]);
        }

        return $social_fields;
    }

    /**
     * Translate Dokan text strings.
     *
     * @param string|null $translated_text The translated text.
     * @param string|null $text            The original text.
     * @param string|null $domain          The text domain.
     * @return string Modified translated text.
     */
    public function translate_dokan_text(?string $translated_text, ?string $text, ?string $domain): string
    {
        if ($domain === 'dokan-lite' && $text === 'Go to Vendor Dashboard') {
            return __('Go to Seller Dashboard', 'phlex-theme');
        }

        return $translated_text ?? '';
    }

    /**
     * Redirect to profile settings after vendor migration.
     *
     * @param int                  $user_id        The user ID.
     * @param array<string, mixed> $dokan_settings The Dokan settings.
     * @return void
     */
    public function redirect_after_migration(int $user_id, array $dokan_settings): void
    {
        // phpcs:ignore WordPress.Security.NonceVerification.Missing
        if (!isset($_POST['dokan_migration'])) {
            return;
        }

        if (function_exists('dokan_get_navigation_url')) {
            $profile_settings_url = dokan_get_navigation_url('settings/store');
            wp_safe_redirect(add_query_arg('message', 'migration_success', $profile_settings_url));
            exit;
        }
    }

    /**
     * Apply custom sorting for store listing.
     *
     * @param \WP_Query $query The WordPress query object.
     * @return void
     */
    public function custom_store_sorting(\WP_Query $query): void
    {
        if (is_admin() || !$query->is_main_query()) {
            return;
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if (!isset($_GET['stores_orderby']) || !is_post_type_archive('dokan_store')) {
            return;
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $orderby = sanitize_text_field(wp_unslash($_GET['stores_orderby']));

        $sorting_options = [
            'alphabetical_asc'  => ['orderby' => 'title', 'order' => 'ASC'],
            'alphabetical_desc' => ['orderby' => 'title', 'order' => 'DESC'],
            'most_items'        => ['meta_key' => '_count_products', 'orderby' => 'meta_value_num', 'order' => 'DESC'],
            'least_items'       => ['meta_key' => '_count_products', 'orderby' => 'meta_value_num', 'order' => 'ASC'],
            'rating'            => ['meta_key' => '_store_rating', 'orderby' => 'meta_value_num', 'order' => 'DESC'],
            'latest'            => ['orderby' => 'date', 'order' => 'DESC'],
        ];

        if (isset($sorting_options[$orderby])) {
            foreach ($sorting_options[$orderby] as $key => $value) {
                $query->set($key, $value);
            }
        }
    }

    /**
     * Handle vendor product removal.
     *
     * @return void
     */
    public function handle_product_removal(): void
    {
        if (!isset($_POST['remove_product_id'], $_POST['dokan_remove_product_nonce'])) {
            return;
        }

        if (!wp_verify_nonce(
            sanitize_text_field(wp_unslash($_POST['dokan_remove_product_nonce'])),
            'dokan_remove_vendor_product'
        )) {
            return;
        }

        $product_id = (int) $_POST['remove_product_id'];

        if (current_user_can('edit_post', $product_id)) {
            wp_update_post([
                'ID'          => $product_id,
                'post_status' => 'pending',
            ]);
        }

        wp_safe_redirect(esc_url_raw(wp_unslash($_SERVER['REQUEST_URI'] ?? '')));
        exit;
    }

    /**
     * Redirect customers to migration page when visiting My Account.
     *
     * @return void
     */
    public function redirect_customer_to_migration(): void
    {
        if (!is_user_logged_in() || !function_exists('dokan_is_user_seller')) {
            return;
        }

        $current_user = wp_get_current_user();

        if (!is_account_page() || dokan_is_user_seller($current_user->ID)) {
            return;
        }

        // Check for allowed endpoints.
        $current_url       = isset($_SERVER['REQUEST_URI']) ? esc_url_raw(wp_unslash($_SERVER['REQUEST_URI'])) : '';
        $allowed_endpoints = [
            'account-migration',
            'orders',
            'my-orders',
            'view-order',
            'downloads',
            'payment-methods',
            'edit-address',
            'edit-account',
            'social-profiles',
            'settings',
        ];

        foreach ($allowed_endpoints as $endpoint) {
            if (is_wc_endpoint_url($endpoint) || strpos($current_url, $endpoint) !== false) {
                return;
            }
        }

        wp_safe_redirect(home_url('/my-account/account-migration/'));
        exit;
    }

    /**
     * Check if vendor is verified before allowing product creation.
     *
     * @param bool $can_add Whether vendor can add products.
     * @return bool Modified permission.
     */
    public function check_verification_before_product_creation(bool $can_add): bool
    {
        if (!$can_add) {
            return $can_add;
        }

        $user_id = get_current_user_id();
        if (!$user_id) {
            return false;
        }

        // Check verification status.
        $verification_status = get_user_meta($user_id, 'vendor_verification_status', true);
        
        if ($verification_status !== 'approved') {
            wc_add_notice(__('You must be verified before you can create products. Please complete your verification first.', 'phlex-theme'), 'error');
            return false;
        }

        return $can_add;
    }

    /**
     * Check verification on product listing page.
     *
     * @return void
     */
    public function check_verification_on_product_listing(): void
    {
        $user_id = get_current_user_id();
        if (!$user_id) {
            return;
        }

        // Check verification status.
        $verification_status = get_user_meta($user_id, 'vendor_verification_status', true);
        
        if ($verification_status !== 'approved') {
            wc_add_notice(__('You must be verified before you can manage products. Please complete your verification first.', 'phlex-theme'), 'error');
        }
    }

    /**
     * Prevent unverified vendors from accessing product creation/editing pages.
     *
     * @return void
     */
    public function prevent_unverified_product_creation(): void
    {
        if (!function_exists('dokan_is_user_seller') || !dokan_is_user_seller(get_current_user_id())) {
            return;
        }

        // Check if we're on a Dokan product page.
        if (!function_exists('dokan_get_navigation_url')) {
            return;
        }

        $user_id = get_current_user_id();
        $verification_status = get_user_meta($user_id, 'vendor_verification_status', true);

        // Skip check for admins.
        if (current_user_can('manage_options')) {
            return;
        }

        // Only check on product-related pages.
        $current_url = isset($_SERVER['REQUEST_URI']) ? esc_url_raw(wp_unslash($_SERVER['REQUEST_URI'])) : '';
        $product_pages = ['/dashboard/products/', '/dashboard/products/new/', '/dashboard/products/edit/'];
        
        $is_product_page = false;
        foreach ($product_pages as $page) {
            if (strpos($current_url, $page) !== false) {
                $is_product_page = true;
                break;
            }
        }

        if (!$is_product_page) {
            return;
        }

        // Block access if not verified.
        if ($verification_status !== 'approved') {
            wc_add_notice(__('You must be verified before you can create or edit products. Please complete your verification first.', 'phlex-theme'), 'error');
            wp_safe_redirect(wc_get_account_endpoint_url('verify-yourself'));
            exit;
        }
    }
}


