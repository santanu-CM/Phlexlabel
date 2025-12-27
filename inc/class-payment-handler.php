<?php
/**
 * Payment Handler Class
 *
 * Handles common payment module for resellers and vendors in user dashboard.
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
 * Class Payment_Handler
 *
 * Manages payment settings for resellers and vendors.
 *
 * @since 1.0.0
 */
final class Payment_Handler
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
     * @return self The Payment_Handler instance.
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
        add_action('init', [$this, 'register_payment_endpoint']);
        add_filter('woocommerce_get_query_vars', [$this, 'add_payment_query_var']);
        add_action('woocommerce_account_payment-settings_endpoint', [$this, 'render_payment_content'], 10, 1);

        // Register payment method manage endpoint.
        add_action('init', [$this, 'register_payment_method_manage_endpoint']);
        add_filter('woocommerce_get_query_vars', [$this, 'add_payment_method_manage_query_var']);
        add_action('woocommerce_account_payment-method-manage_endpoint', [$this, 'render_payment_method_manage_content'], 10, 1);

        // Add menu item (only for verified resellers).
        add_filter('woocommerce_account_menu_items', [$this, 'add_payment_menu_item'], 50);

        // Show notification in dashboard if payment not configured.
        add_action('woocommerce_account_dashboard', [$this, 'show_payment_setup_notification'], 5);

        // Handle payment settings save.
        add_action('wp_loaded', [$this, 'save_payment_settings'], 20);
    }

    /**
     * Register payment-settings endpoint.
     *
     * @return void
     */
    public function register_payment_endpoint(): void
    {
        add_rewrite_endpoint('payment-settings', EP_ROOT | EP_PAGES);

        // Flush rewrite rules once.
        if (get_option('phlex_payment_endpoint_registered') !== '1') {
            flush_rewrite_rules();
            update_option('phlex_payment_endpoint_registered', '1');
        }
    }

    /**
     * Add payment-settings query var.
     *
     * @param array<string, string> $vars Query vars.
     * @return array<string, string> Modified query vars.
     */
    public function add_payment_query_var(array $vars): array
    {
        $vars['payment-settings'] = 'payment-settings';
        return $vars;
    }

    /**
     * Add Payment Settings menu item (only for verified resellers).
     *
     * @param array<string, string> $items Menu items.
     * @return array<string, string> Modified menu items.
     */
    public function add_payment_menu_item(array $items): array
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

        // Add payment menu item.
        $items['payment-settings'] = __('Payment Settings', 'phlex-theme');

        return $items;
    }

    /**
     * Show payment setup notification on dashboard.
     *
     * @return void
     */
    public function show_payment_setup_notification(): void
    {
        $user_id = get_current_user_id();
        
        if (!$user_id) {
            return;
        }

        // Check if user is verified reseller.
        $verification_status = get_user_meta($user_id, 'dokan_verification_status', true);
        if (empty($verification_status)) {
            $verification_status = get_user_meta($user_id, 'vendor_verification_status', true);
        }
        
        if ($verification_status !== 'approved') {
            return;
        }

        // Check if payment is configured.
        if ($this->is_payment_configured($user_id)) {
            return; // Payment is configured, no notification needed.
        }

        // Show notification.
        $payment_url = wc_get_account_endpoint_url('payment-settings');
        ?>
        <div class="woocommerce-info woocommerce-message payment-setup-notification">
            <p>
                <strong><?php esc_html_e('Payment Setup Required', 'phlex-theme'); ?></strong>
            </p>
            <p>
                <?php esc_html_e('Please configure your payment method to receive payments for your products. Without payment setup, customers cannot purchase your products.', 'phlex-theme'); ?>
            </p>
            <p>
                <a href="<?php echo esc_url($payment_url); ?>" class="button button-primary">
                    <?php esc_html_e('Setup Payment Method', 'phlex-theme'); ?>
                </a>
            </p>
        </div>
        <?php
    }

    /**
     * Render payment settings content.
     *
     * @param string|int $value Endpoint value.
     * @return void
     */
    public function render_payment_content($value = ''): void
    {
        $user_id = get_current_user_id();

        if (!$user_id) {
            wp_die(__('You must be logged in to view this page.', 'phlex-theme'));
        }

        // Check verification status.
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

        // Check if Dokan is available.
        if (!function_exists('dokan_get_seller_active_withdraw_methods')) {
            echo '<div class="woocommerce-error">';
            echo '<p>' . esc_html__('Dokan plugin is required for payment settings.', 'phlex-theme') . '</p>';
            echo '</div>';
            return;
        }

        // Check if payment is configured.
        $is_configured = $this->is_payment_configured($user_id);

        $template_path = get_stylesheet_directory() . '/woocommerce/myaccount/payment-settings.php';

        if (file_exists($template_path)) {
            include $template_path;
        } else {
            // Fallback template - get payment methods data.
            $active_methods = [];
            $connected_methods = [];
            $disconnected_methods = [];
            
            if (class_exists('\WeDevs\Dokan\Dashboard\Templates\Settings')) {
                $settings_api = new \WeDevs\Dokan\Dashboard\Templates\Settings();
                if (method_exists($settings_api, 'get_seller_payment_methods')) {
                    $methods_data = $settings_api->get_seller_payment_methods($user_id);
                    $active_methods = $methods_data['active_methods'] ?? [];
                    $connected_methods = $methods_data['connected_methods'] ?? [];
                    $disconnected_methods = $methods_data['disconnected_methods'] ?? [];
                }
            }
            
            // Fallback if method doesn't exist.
            if (empty($active_methods) && function_exists('dokan_get_seller_active_withdraw_methods')) {
                $active_methods = dokan_get_seller_active_withdraw_methods($user_id);
            }
            
            $store_settings = get_user_meta($user_id, 'dokan_profile_settings', true);
            $payment_settings = !empty($store_settings['payment']) ? $store_settings['payment'] : [];
            
            $this->render_payment_template($user_id, $active_methods, $payment_settings, $is_configured);
        }
    }

    /**
     * Render payment settings template (fallback).
     *
     * @param int   $user_id         User ID.
     * @param array $active_methods  Active payment methods.
     * @param array $payment_settings Payment settings.
     * @param bool  $is_configured   Whether payment is configured.
     * @return void
     */
    private function render_payment_template(int $user_id, array $active_methods, array $payment_settings, bool $is_configured): void
    {
        ?>
        <div class="woocommerce-payment-settings">
            <h2><?php esc_html_e('Payment Settings', 'phlex-theme'); ?></h2>
            
            <?php if (!$is_configured) : ?>
                <div class="woocommerce-info payment-not-configured">
                    <p>
                        <strong><?php esc_html_e('Payment Method Not Configured', 'phlex-theme'); ?></strong>
                    </p>
                    <p>
                        <?php esc_html_e('Please configure at least one payment method to receive payments for your products.', 'phlex-theme'); ?>
                    </p>
                </div>
            <?php else : ?>
                <div class="woocommerce-message payment-configured">
                    <p>
                        <strong><?php esc_html_e('Payment Method Configured', 'phlex-theme'); ?></strong>
                    </p>
                    <p>
                        <?php esc_html_e('Your payment method is set up and ready to receive payments.', 'phlex-theme'); ?>
                    </p>
                </div>
            <?php endif; ?>

            <?php if (function_exists('dokan_get_navigation_url')) : ?>
                <div class="payment-settings-redirect">
                    <p>
                        <?php esc_html_e('To manage your payment settings, please visit the Dokan vendor dashboard.', 'phlex-theme'); ?>
                    </p>
                    <a href="<?php echo esc_url(dokan_get_navigation_url('settings/payment')); ?>" class="button button-primary">
                        <?php esc_html_e('Go to Payment Settings', 'phlex-theme'); ?>
                    </a>
                </div>
            <?php else : ?>
                <p><?php esc_html_e('Dokan vendor dashboard is not available.', 'phlex-theme'); ?></p>
            <?php endif; ?>
        </div>
        <?php
    }

    /**
     * Check if payment is configured for user.
     *
     * @param int $user_id User ID.
     * @return bool True if payment is configured, false otherwise.
     */
    public function is_payment_configured(int $user_id): bool
    {
        if (!function_exists('dokan_get_seller_active_withdraw_methods')) {
            return false;
        }

        $active_methods = dokan_get_seller_active_withdraw_methods($user_id);

        // If no active payment methods, not configured.
        if (empty($active_methods) || !is_array($active_methods) || count($active_methods) === 0) {
            return false;
        }

        // Check if at least one payment method is properly configured.
        if (class_exists('\WeDevs\Dokan\Dashboard\Templates\Settings')) {
            $settings_api = new \WeDevs\Dokan\Dashboard\Templates\Settings();
            
            foreach ($active_methods as $method_id) {
                if (method_exists($settings_api, 'is_seller_connected')) {
                    if ($settings_api->is_seller_connected($method_id, $user_id)) {
                        return true;
                    }
                }
            }
        }

        // Fallback: check payment settings in user meta.
        $store_settings = get_user_meta($user_id, 'dokan_profile_settings', true);
        if (!empty($store_settings['payment']) && is_array($store_settings['payment'])) {
            foreach ($store_settings['payment'] as $method_id => $method_settings) {
                if (!empty($method_settings) && is_array($method_settings)) {
                    // Check if at least one required field is filled.
                    foreach ($method_settings as $key => $value) {
                        if (!empty($value) && $key !== 'method') {
                            return true;
                        }
                    }
                }
            }
        }

        return false;
    }

    /**
     * Register payment-method-manage endpoint.
     *
     * @return void
     */
    public function register_payment_method_manage_endpoint(): void
    {
        add_rewrite_endpoint('payment-method-manage', EP_ROOT | EP_PAGES);

        // Flush rewrite rules once.
        if (get_option('phlex_payment_method_manage_endpoint_registered') !== '1') {
            flush_rewrite_rules();
            update_option('phlex_payment_method_manage_endpoint_registered', '1');
        }
    }

    /**
     * Add payment-method-manage query var.
     *
     * @param array<string, string> $vars Query vars.
     * @return array<string, string> Modified query vars.
     */
    public function add_payment_method_manage_query_var(array $vars): array
    {
        $vars['payment-method-manage'] = 'payment-method-manage';
        return $vars;
    }

    /**
     * Render payment method management content.
     *
     * @param string|int $value Endpoint value (contains payment method key).
     * @return void
     */
    public function render_payment_method_manage_content($value = ''): void
    {
        $user_id = get_current_user_id();

        if (!$user_id) {
            wp_die(__('You must be logged in to view this page.', 'phlex-theme'));
        }

        // Check verification status.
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

        // Check if Dokan is available.
        if (!function_exists('dokan_get_seller_active_withdraw_methods') || !function_exists('dokan_withdraw_get_methods')) {
            echo '<div class="woocommerce-error">';
            echo '<p>' . esc_html__('Dokan plugin is required for payment settings.', 'phlex-theme') . '</p>';
            echo '</div>';
            return;
        }

        // Extract payment method key from value.
        $method_key = '';
        $is_edit_mode = false;
        
        if (!empty($value)) {
            // Value format: "METHOD_KEY" or "METHOD_KEY-edit"
            $method_key = str_replace('-edit', '', $value);
            $is_edit_mode = strpos($value, '-edit') !== false;
        } else {
            // Try to get from query string.
            global $wp;
            if (isset($wp->query_vars['payment-method-manage'])) {
                $method_key = str_replace('-edit', '', $wp->query_vars['payment-method-manage']);
                $is_edit_mode = strpos($wp->query_vars['payment-method-manage'], '-edit') !== false;
            }
        }

        // If still no method key, try GET parameter.
        if (empty($method_key) && isset($_GET['method'])) {
            $method_key = sanitize_text_field(wp_unslash($_GET['method']));
        }

        if (empty($method_key)) {
            echo '<div class="woocommerce-error">';
            echo '<p>' . esc_html__('Invalid payment method.', 'phlex-theme') . '</p>';
            echo '<a href="' . esc_url(wc_get_account_endpoint_url('payment-settings')) . '" class="button">' . esc_html__('Back to Payment Settings', 'phlex-theme') . '</a>';
            echo '</div>';
            return;
        }

        // Get all available payment methods - use register_methods to get full data with callbacks.
        if (function_exists('dokan_withdraw_register_methods')) {
            $all_methods = dokan_withdraw_register_methods();
        } else {
            // Fallback if function doesn't exist
            $all_methods = dokan_withdraw_get_methods();
            // Convert to proper format if needed
            if (!empty($all_methods) && is_string(reset($all_methods))) {
                $registered = [];
                foreach ($all_methods as $key => $title) {
                    $registered[$key] = [
                        'title' => $title,
                        'callback' => null, // Will need to be set manually
                    ];
                }
                $all_methods = $registered;
            }
        }
        
        if (!isset($all_methods[$method_key])) {
            echo '<div class="woocommerce-error">';
            echo '<p>' . esc_html__('Payment method not found.', 'phlex-theme') . '</p>';
            echo '<a href="' . esc_url(wc_get_account_endpoint_url('payment-settings')) . '" class="button">' . esc_html__('Back to Payment Settings', 'phlex-theme') . '</a>';
            echo '</div>';
            return;
        }

        $method = $all_methods[$method_key];
        $profile_info = get_user_meta($user_id, 'dokan_profile_settings', true);
        if (empty($profile_info)) {
            $profile_info = [];
        }

        // Check if method is already configured.
        $is_configured = false;
        if (!empty($profile_info['payment'][$method_key])) {
            foreach ($profile_info['payment'][$method_key] as $key => $val) {
                if (!empty($val) && $key !== 'method') {
                    $is_configured = true;
                    break;
                }
            }
        }

        // If not configured and not in edit mode, treat as setup mode.
        if (!$is_configured && !$is_edit_mode) {
            $is_edit_mode = false; // Setup mode
        } else if ($is_configured) {
            $is_edit_mode = true; // Edit mode
        }

        // Load template.
        $template_path = get_stylesheet_directory() . '/woocommerce/myaccount/payment-method-manage.php';

        if (file_exists($template_path)) {
            include $template_path;
        } else {
            // Fallback template.
            $this->render_payment_method_manage_template($method_key, $method, $profile_info, $is_edit_mode, $user_id);
        }
    }

    /**
     * Render payment method manage template (fallback).
     *
     * @param string $method_key Payment method key.
     * @param array  $method Payment method data.
     * @param array  $profile_info Profile info.
     * @param bool   $is_edit_mode Whether in edit mode.
     * @param int    $user_id User ID.
     * @return void
     */
    private function render_payment_method_manage_template(string $method_key, array $method, array $profile_info, bool $is_edit_mode, int $user_id): void
    {
        $back_url = wc_get_account_endpoint_url('payment-settings');
        ?>
        <div class="woocommerce-payment-method-manage">
            <div class="payment-method-header">
                <a href="<?php echo esc_url($back_url); ?>" class="button back-button">
                    &larr; <?php esc_html_e('Back to Payment Settings', 'phlex-theme'); ?>
                </a>
                <h2>
                    <?php
                    if ($is_edit_mode) {
                        printf(
                            /* translators: %s: payment method title */
                            esc_html__('Manage %s', 'phlex-theme'),
                            esc_html(apply_filters('dokan_payment_method_title', $method['title'], $method))
                        );
                    } else {
                        printf(
                            /* translators: %s: payment method title */
                            esc_html__('Setup %s', 'phlex-theme'),
                            esc_html(apply_filters('dokan_payment_method_title', $method['title'], $method))
                        );
                    }
                    ?>
                </h2>
            </div>

            <?php
            // Show status message if exists.
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            if (isset($_GET['status']) && isset($_GET['message'])) {
                $status = sanitize_text_field(wp_unslash($_GET['status']));
                $message = sanitize_text_field(wp_unslash($_GET['message']));
                $class = 'success' === $status ? 'woocommerce-message' : 'woocommerce-error';
                echo '<div class="' . esc_attr($class) . '"><p>' . esc_html($message) . '</p></div>';
            }
            ?>

            <form method="post" id="payment-method-form" action="" class="payment-method-form">
                <?php wp_nonce_field('dokan_payment_settings_nonce'); ?>
                <input type="hidden" name="payment_method_key" value="<?php echo esc_attr($method_key); ?>">
                <input type="hidden" name="action" value="phlex_save_payment_method">

                <fieldset class="payment-field-<?php echo esc_attr($method_key); ?>">
                    <?php
                    // Call the payment method callback to render fields.
                    if (isset($method['callback']) && is_callable($method['callback'])) {
                        if ('bank' === $method_key) {
                            $profile_info['is_edit_mode'] = $is_edit_mode;
                            call_user_func($method['callback'], $profile_info);
                        } else {
                            ?>
                            <div class="form-group">
                                <label for="dokan_setting">
                                    <?php echo esc_html(apply_filters('dokan_payment_method_title', $method['title'], $method)); ?>
                                </label>
                                <div class="form-fields">
                                    <?php call_user_func($method['callback'], $profile_info); ?>
                                </div>
                            </div>
                            <?php
                        }
                    }
                    ?>
                </fieldset>

                <?php
                /**
                 * Action hook for additional fields at bottom of payment settings form.
                 */
                do_action('dokan_payment_settings_form_bottom', $user_id, $profile_info);
                ?>

                <?php if ('bank' !== $method_key) : ?>
                    <div class="form-actions">
                        <button type="submit" name="dokan_update_payment_settings" class="button button-primary">
                            <?php esc_html_e('Update Settings', 'phlex-theme'); ?>
                        </button>
                    </div>
                <?php endif; ?>
            </form>
        </div>
        <?php
    }

    /**
     * Save payment settings.
     *
     * @return void
     */
    public function save_payment_settings(): void
    {
        // Check if this is our payment method form submission.
        // phpcs:ignore WordPress.Security.NonceVerification.Missing
        if (!isset($_POST['action']) || $_POST['action'] !== 'phlex_save_payment_method') {
            return;
        }

        // Verify nonce.
        if (!isset($_POST['_wpnonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_wpnonce'])), 'dokan_payment_settings_nonce')) {
            wp_die(__('Security check failed.', 'phlex-theme'));
        }

        $user_id = get_current_user_id();
        if (!$user_id) {
            wp_die(__('You must be logged in.', 'phlex-theme'));
        }

        // Check verification status.
        $verification_status = get_user_meta($user_id, 'dokan_verification_status', true);
        if (empty($verification_status)) {
            $verification_status = get_user_meta($user_id, 'vendor_verification_status', true);
        }
        
        if ($verification_status !== 'approved') {
            wp_die(__('You must be an approved reseller.', 'phlex-theme'));
        }

        // Get payment method key.
        // phpcs:ignore WordPress.Security.NonceVerification.Missing
        $method_key = isset($_POST['payment_method_key']) ? sanitize_text_field(wp_unslash($_POST['payment_method_key'])) : '';

        if (empty($method_key)) {
            wp_die(__('Invalid payment method.', 'phlex-theme'));
        }

        // Use Dokan's insert_settings_info() method directly if available.
        if (class_exists('\WeDevs\Dokan\Dashboard\Templates\Settings')) {
            $settings_api = new \WeDevs\Dokan\Dashboard\Templates\Settings();
            if (method_exists($settings_api, 'insert_settings_info')) {
                // Ensure dokan_update_payment_settings is set for Dokan's method to recognize it.
                // phpcs:ignore WordPress.Security.NonceVerification.Missing
                if (!isset($_POST['dokan_update_payment_settings'])) {
                    // phpcs:ignore WordPress.Security.NonceVerification.Missing
                    $_POST['dokan_update_payment_settings'] = '1';
                }
                
                // Call Dokan's save method directly - it will handle everything.
                $settings_api->insert_settings_info();
                
                // Handle disconnect action after Dokan's method (Dokan doesn't clear settings on disconnect).
                // phpcs:ignore WordPress.Security.NonceVerification.Missing
                if (isset($_POST['settings'][$method_key]['disconnect'])) {
                    // For disconnect, clear the payment method settings.
                    $updated_settings = get_user_meta($user_id, 'dokan_profile_settings', true);
                    if (empty($updated_settings)) {
                        $updated_settings = [];
                    }
                    if (empty($updated_settings['payment'])) {
                        $updated_settings['payment'] = [];
                    }
                    
                    // Clear the payment method settings.
                    $updated_settings['payment'][$method_key] = [];
                    
                    // Save the cleared settings.
                    update_user_meta($user_id, 'dokan_profile_settings', $updated_settings);
                }
                
                // Check if save was successful by checking if settings were updated.
                $updated_settings = get_user_meta($user_id, 'dokan_profile_settings', true);
                $save_successful = false;
                
                if (!empty($updated_settings['payment'][$method_key])) {
                    // Check if at least one field was saved (excluding declaration).
                    foreach ($updated_settings['payment'][$method_key] as $key => $val) {
                        if (!empty($val) && $key !== 'method' && $key !== 'declaration') {
                            $save_successful = true;
                            break;
                        }
                    }
                }
                
                // Always redirect with just the method key (without -edit)
                // The page will determine edit mode based on saved data
                $redirect_url = add_query_arg(
                    [
                        'method' => $method_key,
                        'status' => $save_successful ? 'success' : 'error',
                        'message' => urlencode($save_successful 
                            ? __('Payment settings updated successfully.', 'phlex-theme')
                            : __('Failed to save payment settings. Please check your input and try again.', 'phlex-theme')),
                    ],
                    wc_get_account_endpoint_url('payment-method-manage')
                );
                wp_safe_redirect($redirect_url);
                exit;
            }
        }

        // Fallback: Manual save if Dokan's method is not available.
        $store_settings = get_user_meta($user_id, 'dokan_profile_settings', true);
        if (empty($store_settings)) {
            $store_settings = [];
        }

        if (empty($store_settings['payment'])) {
            $store_settings['payment'] = [];
        }

        // Process payment method fields - use Dokan's save mechanism.
        // Bank method might submit without dokan_update_payment_settings button, so check for our action instead.
        // phpcs:ignore WordPress.Security.NonceVerification.Missing
        if (isset($_POST['dokan_update_payment_settings']) || (isset($_POST['action']) && $_POST['action'] === 'phlex_save_payment_method')) {
            // Get all available payment methods to validate.
            if (function_exists('dokan_withdraw_register_methods')) {
                $all_methods = dokan_withdraw_register_methods();
            } else {
                $all_methods = dokan_withdraw_get_methods();
            }
            if (!isset($all_methods[$method_key])) {
                wp_die(__('Invalid payment method.', 'phlex-theme'));
            }

            // Validate payment settings (replicate Dokan's validation logic).
            $validation_error = new \WP_Error();
            
            // Validate bank payment method.
            // phpcs:ignore WordPress.Security.NonceVerification.Missing
            if ($method_key === 'bank' && isset($_POST['settings']['bank'])) {
                // phpcs:ignore WordPress.Security.NonceVerification.Missing
                $is_disconnect = isset($_POST['settings']['bank']['disconnect']);
                // phpcs:ignore WordPress.Security.NonceVerification.Missing
                if (!empty($_POST['settings']['bank']) && !$is_disconnect) {
                    if (function_exists('dokan_bank_payment_required_fields')) {
                        $payment_fields = dokan_bank_payment_required_fields();
                        // phpcs:ignore WordPress.Security.NonceVerification.Missing
                        foreach ($payment_fields as $key => $payment_field) {
                            // phpcs:ignore WordPress.Security.NonceVerification.Missing
                            if (!empty($payment_field) && empty($_POST['settings']['bank'][$key])) {
                                $validation_error->add('dokan_bank_' . $key, $payment_field);
                            }
                            // phpcs:ignore WordPress.Security.NonceVerification.Missing
                            elseif (!empty($payment_field) && $key === 'ac_type' && isset($_POST['settings']['bank'][$key]) && !in_array($_POST['settings']['bank'][$key], ['personal', 'business'], true)) {
                                $validation_error->add('dokan_bank_ac_type', __('Invalid Account Type', 'dokan-lite'));
                            }
                        }
                        // phpcs:ignore WordPress.Security.NonceVerification.Missing
                        if (empty($_POST['settings']['bank']['declaration'])) {
                            $validation_error->add('dokan_bank_declaration', __('You must attest that the bank account is yours.', 'dokan-lite'));
                        }
                    }
                }
            }
            
            // Validate PayPal payment method.
            // phpcs:ignore WordPress.Security.NonceVerification.Missing
            if ($method_key === 'paypal' && isset($_POST['settings']['paypal']['email'])) {
                // phpcs:ignore WordPress.Security.NonceVerification.Missing
                $email = sanitize_email(wp_unslash($_POST['settings']['paypal']['email']));
                // phpcs:ignore WordPress.Security.NonceVerification.Missing
                if (isset($_POST['settings']['paypal']['disconnect'])) {
                    // phpcs:ignore WordPress.Security.NonceVerification.Missing
                    $_POST['settings']['paypal']['email'] = '';
                } elseif (empty($email)) {
                    $validation_error->add('dokan_email', __('Invalid email', 'dokan-lite'));
                }
            }

            // Apply filter for custom validation (Dokan's approach).
            $validation_error = apply_filters('dokan_bank_payment_validation_error', $validation_error);

            // If validation failed, redirect with error.
            if ($validation_error->has_errors()) {
                $error_messages = $validation_error->get_error_messages();
                $error_message = !empty($error_messages) ? implode(' ', $error_messages) : __('Validation failed. Please check your input.', 'phlex-theme');
                
                // Check if method was already configured to determine edit mode.
                $was_configured = false;
                if (!empty($store_settings['payment'][$method_key])) {
                    foreach ($store_settings['payment'][$method_key] as $key => $val) {
                        if (!empty($val) && $key !== 'method' && $key !== 'declaration') {
                            $was_configured = true;
                            break;
                        }
                    }
                }
                
                // Always redirect with just the method key (without -edit)
                // The page will determine edit mode based on saved data
                $redirect_url = add_query_arg(
                    [
                        'method' => $method_key,
                        'status' => 'error',
                        'message' => urlencode($error_message),
                    ],
                    wc_get_account_endpoint_url('payment-method-manage')
                );
                wp_safe_redirect($redirect_url);
                exit;
            }

            // Process payment settings using Dokan's format.
            // Initialize payment array if needed.
            if (empty($store_settings['payment'])) {
                $store_settings['payment'] = [];
            }

            // Process bank payment method (uses settings[bank][field_name] format).
            // phpcs:ignore WordPress.Security.NonceVerification.Missing
            if (isset($_POST['settings'][$method_key]) && is_array($_POST['settings'][$method_key])) {
                if ($method_key === 'bank') {
                    // phpcs:ignore WordPress.Security.NonceVerification.Missing
                    $bank = wc_clean(wp_unslash($_POST['settings']['bank']));
                    
                    // Check if disconnect button was clicked.
                    // phpcs:ignore WordPress.Security.NonceVerification.Missing
                    $is_disconnect = isset($bank['disconnect']);
                    
                    if ($is_disconnect) {
                        // Clear all bank payment settings.
                        $store_settings['payment']['bank'] = [];
                    } else {
                        $store_settings['payment']['bank'] = [
                            'ac_name'        => isset($bank['ac_name']) ? $bank['ac_name'] : '',
                            'ac_number'      => isset($bank['ac_number']) ? $bank['ac_number'] : '',
                            'bank_name'      => isset($bank['bank_name']) ? $bank['bank_name'] : '',
                            'bank_addr'      => isset($bank['bank_addr']) ? $bank['bank_addr'] : '',
                            'routing_number' => isset($bank['routing_number']) ? $bank['routing_number'] : '',
                            'iban'           => isset($bank['iban']) ? $bank['iban'] : '',
                            'swift'          => isset($bank['swift']) ? $bank['swift'] : '',
                            'ac_type'        => isset($bank['ac_type']) ? $bank['ac_type'] : '',
                            'declaration'    => isset($bank['declaration']) ? $bank['declaration'] : '',
                        ];
                    }
                } else {
                    // For other payment methods (like PayPal).
                    // phpcs:ignore WordPress.Security.NonceVerification.Missing
                    $method_data = wc_clean(wp_unslash($_POST['settings'][$method_key]));
                    
                    // Check if disconnect button was clicked.
                    // phpcs:ignore WordPress.Security.NonceVerification.Missing
                    if (isset($method_data['disconnect'])) {
                        // Clear payment method settings.
                        $store_settings['payment'][$method_key] = [];
                    } else {
                        $store_settings['payment'][$method_key] = $method_data;
                    }
                }
            }

            // Merge with previous settings (Dokan's approach).
            $prev_dokan_settings = get_user_meta($user_id, 'dokan_profile_settings', true);
            if (empty($prev_dokan_settings)) {
                $prev_dokan_settings = [];
            }
            if (empty($prev_dokan_settings['payment'])) {
                $prev_dokan_settings['payment'] = [];
            }

            // Merge payment settings.
            $dokan_settings = [
                'payment' => array_merge($prev_dokan_settings['payment'], $store_settings['payment']),
            ];
            $dokan_settings = array_merge($prev_dokan_settings, $dokan_settings);

            // Allow filters to modify settings.
            $dokan_settings = apply_filters('dokan_store_profile_settings_args', $dokan_settings, $user_id);

            // Save settings.
            $result = update_user_meta($user_id, 'dokan_profile_settings', $dokan_settings);

            // Trigger Dokan's action hook.
            do_action('dokan_store_profile_saved', $user_id, $dokan_settings, $prev_dokan_settings);

            // update_user_meta returns meta_id (int) on success, false on failure
            // But it can also return false if value hasn't changed, so check if settings were actually saved
            // Always redirect with just the method key (without -edit)
            // The page will determine edit mode based on saved data
            $save_successful = ($result !== false);
            
            $redirect_url = add_query_arg(
                [
                    'method' => $method_key,
                    'status' => $save_successful ? 'success' : 'error',
                    'message' => urlencode($save_successful 
                        ? __('Payment settings updated successfully.', 'phlex-theme')
                        : __('Failed to save payment settings. Please try again.', 'phlex-theme')),
                ],
                wc_get_account_endpoint_url('payment-method-manage')
            );
            wp_safe_redirect($redirect_url);
            exit;
        }
    }
}

