<?php
/**
 * User Handler Class
 *
 * Handles user authentication, login redirects, password validation,
 * social login integration, and user role management.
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
 * Class User_Handler
 *
 * Manages all user-related functionality for the theme.
 *
 * @since 1.0.0
 */
final class User_Handler
{
    /**
     * Password minimum length.
     */
    private const PASSWORD_MIN_LENGTH = 8;

    /**
     * Password maximum length.
     */
    private const PASSWORD_MAX_LENGTH = 20;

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
     * @return self The User_Handler instance.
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
        // Password validation.
        add_action('woocommerce_save_account_details', [$this, 'validate_password'], 10, 1);

        // Login redirects.
        add_filter('woocommerce_login_redirect', [$this, 'woocommerce_login_redirect'], 10, 2);
        add_filter('login_redirect', [$this, 'wordpress_login_redirect'], 10, 3);

        // Social login handling.
        if (class_exists('NextendSocialLogin')) {
            add_action('user_register', [$this, 'handle_social_registration']);
            add_filter('login_redirect', [$this, 'handle_social_login_redirect'], 10, 3);
            add_filter('nsl_login_redirect_url', [$this, 'social_login_redirect_url'], 10, 2);
        }

        // Social login simple handler.
        add_action('wp_login', [$this, 'handle_new_user_login'], 10, 2);

        // WooCommerce settings endpoint.
        add_filter('woocommerce_account_menu_items', [$this, 'add_settings_menu'], 40);
        add_action('init', [$this, 'register_settings_endpoint']);
        add_action('woocommerce_account_settings_endpoint', [$this, 'render_settings_content']);
        add_filter('query_vars', [$this, 'add_settings_query_var']);
        add_action('wp_loaded', [$this, 'save_settings_password'], 20);

        // Social profiles endpoint.
        add_filter('woocommerce_account_menu_items', [$this, 'add_social_profiles_menu'], 45);
        add_action('init', [$this, 'register_social_profiles_endpoint']);
        add_action('woocommerce_account_social-profiles_endpoint', [$this, 'render_social_profiles_content']);
        add_filter('query_vars', [$this, 'add_social_profiles_query_var']);
        add_action('init', [$this, 'save_social_profiles']);

        // My Basic Settings menu.
        add_filter('woocommerce_account_menu_items', [$this, 'add_basic_settings_menu']);
        add_filter('woocommerce_get_endpoint_url', [$this, 'set_basic_settings_url'], 10, 2);

        // Add Dokan vendor fields to edit account form.
        if (function_exists('dokan_is_user_seller')) {
            add_action('woocommerce_edit_account_form_fields', [$this, 'add_vendor_fields_to_edit_account'], 10);
            add_action('woocommerce_save_account_details', [$this, 'save_vendor_fields_from_edit_account'], 10, 1);
            add_action('woocommerce_edit_account_form_tag', [$this, 'add_enctype_to_edit_account_form']);
            add_action('wp_enqueue_scripts', [$this, 'enqueue_vendor_field_assets']);
        }

        // Ensure display name is always set when saving account details (since it's hidden from frontend).
        add_filter('woocommerce_save_account_details_required_fields', [$this, 'remove_display_name_required'], 10, 1);
        add_action('woocommerce_save_account_details', [$this, 'ensure_display_name_on_save'], 5, 1);

        // Vendor verification endpoint (available for all user types).
        add_action('init', [$this, 'register_verify_yourself_endpoint']);
        add_filter('woocommerce_get_query_vars', [$this, 'add_verify_yourself_query_var']);
        add_action('woocommerce_account_verify-yourself_endpoint', [$this, 'render_verify_yourself_content']);
        add_filter('query_vars', [$this, 'add_verify_yourself_query_var']);
        add_action('wp_loaded', [$this, 'save_verification_submission'], 20);
        add_action('wp_enqueue_scripts', [$this, 'enqueue_verification_assets']);
    }

    /**
     * Validate password strength and length.
     *
     * @param int $user_id The user ID.
     * @return void
     */
    public function validate_password(int $user_id): void
    {
        // phpcs:ignore WordPress.Security.NonceVerification.Missing
        if (!isset($_POST['password_1'])) {
            return;
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Missing
        $password = sanitize_text_field(wp_unslash($_POST['password_1']));
        $password_length = strlen($password);

        // Check password length
        if ($password_length < self::PASSWORD_MIN_LENGTH || $password_length > self::PASSWORD_MAX_LENGTH) {
            wc_add_notice(
                sprintf(
                    /* translators: %1$d: minimum length, %2$d: maximum length */
                    __('Password must be between %1$d and %2$d characters long.', 'phlex-theme'),
                    self::PASSWORD_MIN_LENGTH,
                    self::PASSWORD_MAX_LENGTH
                ),
                'error'
            );
            return;
        }

        // Check password strength.
        if (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[\W_]).{' . self::PASSWORD_MIN_LENGTH . ',' . self::PASSWORD_MAX_LENGTH . '}$/', $password)) {
            wc_add_notice(
                __(
                    'Password must contain at least one uppercase letter, one lowercase letter, one number, and one special character.',
                    'phlex-theme'
                ),
                'error'
            );
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Missing
        if (isset($_POST['password_2'])) {
            // phpcs:ignore WordPress.Security.NonceVerification.Missing
            $password_confirm = sanitize_text_field(wp_unslash($_POST['password_2']));

            if ($password !== $password_confirm) {
                wc_add_notice(__('Passwords do not match.', 'phlex-theme'), 'error');
            }
        }
    }

    /**
     * Redirect after WooCommerce login.
     *
     * @param string   $redirect Default redirect URL.
     * @param \WP_User $user     The user object.
     * @return string Modified redirect URL.
     */
    public function woocommerce_login_redirect(string $redirect, \WP_User $user): string
    {
        return home_url('/');
    }

    /**
     * Redirect after WordPress login.
     *
     * @param string           $redirect_to Default redirect URL.
     * @param string           $request     The requested redirect URL.
     * @param \WP_User|\WP_Error $user       User object or error.
     * @return string Modified redirect URL.
     */
    public function wordpress_login_redirect(string $redirect_to, string $request, $user): string
    {
        if (isset($user->user_login)) {
            return home_url('/');
        }
        return $redirect_to;
    }

    /**
     * Handle social login registration.
     *
     * @param int $user_id The registered user ID.
     * @return void
     */
    public function handle_social_registration(int $user_id): void
    {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if (!isset($_REQUEST['loginSocial']) && !isset($_REQUEST['nsl'])) {
            return;
        }

        $user = new \WP_User($user_id);

        if ($user->exists()) {
            $user->set_role('customer');
            update_user_meta($user_id, 'social_login_verified', true);
        }
    }

    /**
     * Handle social login redirect.
     *
     * @param string           $redirect_to Default redirect URL.
     * @param string           $request     The requested redirect URL.
     * @param \WP_User|\WP_Error $user       User object or error.
     * @return string Modified redirect URL.
     */
    public function handle_social_login_redirect(string $redirect_to, string $request, $user): string
    {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if (!isset($_REQUEST['loginSocial']) || !$user instanceof \WP_User) {
            return $redirect_to;
        }

        if (function_exists('dokan_is_user_seller') && dokan_is_user_seller($user->ID)) {
            return function_exists('dokan_get_navigation_url') ? dokan_get_navigation_url() : home_url('/');
        }

        return home_url('/');
    }

    /**
     * Get social login redirect URL.
     *
     * @param string   $redirect_url Default redirect URL.
     * @param \WP_User $user         The user object.
     * @return string Modified redirect URL.
     */
    public function social_login_redirect_url(string $redirect_url, \WP_User $user): string
    {
        return home_url('/');
    }

    /**
     * Handle new user login to set customer role if needed.
     *
     * @param string   $user_login The username.
     * @param \WP_User $user       The user object.
     * @return void
     */
    public function handle_new_user_login(string $user_login, \WP_User $user): void
    {
        $user_registered = strtotime($user->user_registered);
        $now             = time();

        // User created within last minute - likely social registration.
        if (($now - $user_registered) < 60) {
            if (!in_array('seller', $user->roles, true) && !in_array('administrator', $user->roles, true)) {
                $user->set_role('customer');
            }
        }
    }

    /**
     * Add Settings menu item to WooCommerce account.
     *
     * @param array<string, string> $menu_links Menu items.
     * @return array<string, string> Modified menu items.
     */
    public function add_settings_menu(array $menu_links): array
    {
        return array_slice($menu_links, 0, 4, true)
            + ['settings' => __('Settings', 'phlex-theme')]
            + array_slice($menu_links, 4, null, true);
    }

    /**
     * Register settings endpoint.
     *
     * @return void
     */
    public function register_settings_endpoint(): void
    {
        add_rewrite_endpoint('settings', EP_ROOT | EP_PAGES);
    }

    /**
     * Render settings page content.
     *
     * @return void
     */
    public function render_settings_content(): void
    {
        // Display WooCommerce notices
        wc_print_notices();
        ?>
        <h3><?php esc_html_e('Change Password', 'phlex-theme'); ?></h3>
        <form method="post" class="woocommerce-EditAccountForm edit-account" action="<?php echo esc_url(wc_get_account_endpoint_url('settings')); ?>">
            <?php wp_nonce_field('save_settings_password', 'settings_password_nonce'); ?>
            <fieldset>
                <legend><?php esc_html_e('Password change', 'phlex-theme'); ?></legend>

                <p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide">
                    <label for="password_current"><?php esc_html_e('Current password', 'phlex-theme'); ?> <span class="required">*</span></label>
                    <input type="password" class="woocommerce-Input woocommerce-Input--password input-text"
                           name="password_current" id="password_current" autocomplete="current-password" required />
                </p>
                <p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide">
                    <label for="password_1"><?php esc_html_e('New password', 'phlex-theme'); ?> <span class="required">*</span></label>
                    <input type="password" class="woocommerce-Input woocommerce-Input--password input-text"
                           name="password_1" id="password_1" autocomplete="new-password" required />
                </p>
                <p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide">
                    <label for="password_2"><?php esc_html_e('Confirm new password', 'phlex-theme'); ?> <span class="required">*</span></label>
                    <input type="password" class="woocommerce-Input woocommerce-Input--password input-text"
                           name="password_2" id="password_2" autocomplete="new-password" required />
                </p>
            </fieldset>
            <p>
                <button type="submit" class="woocommerce-Button button save-social-profile" name="save_settings_password" value="<?php esc_attr_e('Save Password', 'phlex-theme'); ?>">
                    <?php esc_html_e('Save Password', 'phlex-theme'); ?>
                </button>
            </p>
        </form>
        <?php
    }

    /**
     * Add settings query var.
     *
     * @param array<string> $vars Query vars.
     * @return array<string> Modified query vars.
     */
    public function add_settings_query_var(array $vars): array
    {
        $vars[] = 'settings';
        return $vars;
    }

    /**
     * Save settings password change.
     *
     * @return void
     */
    public function save_settings_password(): void
    {
        // phpcs:ignore WordPress.Security.NonceVerification.Missing
        if (!isset($_POST['save_settings_password'])) {
            return;
        }

        // Verify nonce first
        // phpcs:ignore WordPress.Security.NonceVerification.Missing
        if (!isset($_POST['settings_password_nonce']) ||
            !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['settings_password_nonce'])), 'save_settings_password')) {
            wc_add_notice(__('Security check failed. Please try again.', 'phlex-theme'), 'error');
            return;
        }

        // Must be logged in
        if (!is_user_logged_in()) {
            wc_add_notice(__('You must be logged in to change your password.', 'phlex-theme'), 'error');
            return;
        }

        $user_id = get_current_user_id();
        $user = get_userdata($user_id);

        if (!$user) {
            wc_add_notice(__('User not found.', 'phlex-theme'), 'error');
            return;
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Missing
        $current_password = isset($_POST['password_current']) ? sanitize_text_field(wp_unslash($_POST['password_current'])) : '';
        // phpcs:ignore WordPress.Security.NonceVerification.Missing
        $new_password = isset($_POST['password_1']) ? sanitize_text_field(wp_unslash($_POST['password_1'])) : '';
        // phpcs:ignore WordPress.Security.NonceVerification.Missing
        $confirm_password = isset($_POST['password_2']) ? sanitize_text_field(wp_unslash($_POST['password_2'])) : '';

        // Validate current password
        if (empty($current_password)) {
            wc_add_notice(__('Please enter your current password.', 'phlex-theme'), 'error');
            return;
        }

        if (!wp_check_password($current_password, $user->user_pass, $user_id)) {
            wc_add_notice(__('Your current password is incorrect.', 'phlex-theme'), 'error');
            return;
        }

        // Validate new password
        if (empty($new_password)) {
            wc_add_notice(__('Please enter a new password.', 'phlex-theme'), 'error');
            return;
        }

        // Check password length
        $password_length = strlen($new_password);
        if ($password_length < self::PASSWORD_MIN_LENGTH || $password_length > self::PASSWORD_MAX_LENGTH) {
            wc_add_notice(
                sprintf(
                    /* translators: %1$d: minimum length, %2$d: maximum length */
                    __('Password must be between %1$d and %2$d characters long.', 'phlex-theme'),
                    self::PASSWORD_MIN_LENGTH,
                    self::PASSWORD_MAX_LENGTH
                ),
                'error'
            );
            return;
        }

        // Check password strength (must contain uppercase, lowercase, number, and special char, length 8-20)
        if (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[\W_]).{' . self::PASSWORD_MIN_LENGTH . ',' . self::PASSWORD_MAX_LENGTH . '}$/', $new_password)) {
            wc_add_notice(
                __(
                    'Password must contain at least one uppercase letter, one lowercase letter, one number, and one special character.',
                    'phlex-theme'
                ),
                'error'
            );
            return;
        }

        // Check password confirmation
        if ($new_password !== $confirm_password) {
            wc_add_notice(__('New passwords do not match.', 'phlex-theme'), 'error');
            return;
        }

        // Update password
        wp_set_password($new_password, $user_id);

        // Log the user back in after password change
        wp_set_current_user($user_id);
        wp_set_auth_cookie($user_id);

        // Create notification message for password change.
        if (class_exists('\Phlex_Theme\Messages_Handler')) {
            $messages_handler = \Phlex_Theme\Messages_Handler::get_instance();
            $messages_handler->create_password_change_message($user_id);
        }

        wc_add_notice(__('Password changed successfully.', 'phlex-theme'), 'success');

        // Redirect to prevent form resubmission and show notice
        wp_safe_redirect(add_query_arg('password-changed', 'true', wc_get_account_endpoint_url('settings')));
        exit;
    }

    /**
     * Add Social Profiles menu item.
     *
     * @param array<string, string> $menu_links Menu items.
     * @return array<string, string> Modified menu items.
     */
    public function add_social_profiles_menu(array $menu_links): array
    {
        // Only show for vendors.
        if (!function_exists('dokan_is_user_seller') || !dokan_is_user_seller(get_current_user_id())) {
            return $menu_links;
        }        
        
        return array_slice($menu_links, 0, 1, true)
            + ['social-profiles' => __('Social Profiles', 'phlex-theme')]
            + array_slice($menu_links, 1, null, true);
    }

    /**
     * Register social profiles endpoint.
     *
     * @return void
     */
    public function register_social_profiles_endpoint(): void
    {
        add_rewrite_endpoint('social-profiles', EP_ROOT | EP_PAGES);
    }

    /**
     * Render social profiles page content.
     *
     * @return void
     */
    public function render_social_profiles_content(): void
    {
        $user_id         = get_current_user_id();
        $social_networks = [
            'facebook'   => __('Facebook Link', 'phlex-theme'),
            'instagram'  => __('Instagram Link', 'phlex-theme'),
            'tiktok'     => __('TikTok Link', 'phlex-theme'),
            'x'          => __('X Link', 'phlex-theme'),
            'soundcloud' => __('SoundCloud Link', 'phlex-theme'),
            'spotify'    => __('Spotify Link', 'phlex-theme'),
            'website'    => __('Website Link', 'phlex-theme'),
        ];
        ?>
        <h3><?php esc_html_e('Social Profiles', 'phlex-theme'); ?></h3>
        <form method="post" class="woocommerce-SocialProfilesForm">
            <?php foreach ($social_networks as $network => $label) :
                $value = get_user_meta($user_id, 'social_' . $network, true);
                $placeholder = $network === 'website'
                    ? __('https://www.yourwebsite.com', 'phlex-theme')
                    : sprintf(__('https://%s.com/yourprofile', 'phlex-theme'), $network);
                ?>
                <p class="woocommerce-form-row form-row">
                    <label for="social_<?php echo esc_attr($network); ?>"><?php echo esc_html($label); ?></label>
                    <input type="url" class="woocommerce-Input input-text"
                           name="social_<?php echo esc_attr($network); ?>"
                           id="social_<?php echo esc_attr($network); ?>"
                           placeholder="<?php echo esc_attr($placeholder); ?>"
                           value="<?php echo esc_url($value); ?>" />
                </p>
            <?php endforeach; ?>
            <br>
            <p>
                <?php wp_nonce_field('save_social_profiles', 'social_profiles_nonce'); ?>
                <button type="submit" class="woocommerce-Button button social-profiles-button" name="save_social_profiles">
                    <?php esc_html_e('Save Social Links', 'phlex-theme'); ?>
                </button>
            </p>
        </form>
        <?php
    }

    /**
     * Add social profiles query var.
     *
     * @param array<string> $vars Query vars.
     * @return array<string> Modified query vars.
     */
    public function add_social_profiles_query_var(array $vars): array
    {
        $vars[] = 'social-profiles';
        return $vars;
    }

    /**
     * Save social profiles data.
     *
     * @return void
     */
    public function save_social_profiles(): void
    {
        if (!isset($_POST['save_social_profiles'])) {
            return;
        }

        if (!isset($_POST['social_profiles_nonce']) ||
            !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['social_profiles_nonce'])), 'save_social_profiles')) {
            return;
        }

        $user_id         = get_current_user_id();
        $social_networks = ['facebook', 'instagram', 'tiktok', 'x', 'soundcloud', 'spotify', 'website'];

        foreach ($social_networks as $network) {
            $field_name = 'social_' . $network;
            if (isset($_POST[$field_name])) {
                update_user_meta($user_id, $field_name, esc_url_raw(wp_unslash($_POST[$field_name])));
            }
        }

        wc_add_notice(__('Social profiles updated successfully!', 'phlex-theme'), 'success');
    }

    /**
     * Add My Basic Settings menu item.
     *
     * @param array<string, string> $menu_links Menu items.
     * @return array<string, string> Modified menu items.
     */
    public function add_basic_settings_menu(array $menu_links): array
    {
      
        // Only show for vendors.
        if (!function_exists('dokan_is_user_seller') || !dokan_is_user_seller(get_current_user_id())) {
            return $menu_links;
        }   
        
        $edit_account_pos = array_search('edit-account', array_keys($menu_links), true);
        if ($edit_account_pos !== false) {
            return array_slice($menu_links, 0, $edit_account_pos + 1, true)
                + ['my-basic-settings' => __('My Basic Settings', 'phlex-theme')]
                + array_slice($menu_links, $edit_account_pos + 1, null, true);
        }

        return $menu_links;
    }

    /**
     * Set My Basic Settings menu URL.
     *
     * @param string $url      The endpoint URL.
     * @param string $endpoint The endpoint slug.
     * @return string Modified URL.
     */
    public function set_basic_settings_url(string $url, string $endpoint): string
    {
        if ($endpoint === 'my-basic-settings') {
            return '#';
        }
        return $url;
    }

    /**
     * Add Dokan vendor fields to edit account form (only for vendors).
     *
     * @return void
     */
    public function add_vendor_fields_to_edit_account(): void
    {
        $user_id = get_current_user_id();

        if (!function_exists('dokan_is_user_seller') || !dokan_is_user_seller($user_id)) {
            return;
        }

        // Get vendor store info
        $store_info = dokan_get_store_info($user_id);
        $store_name = isset($store_info['store_name']) ? $store_info['store_name'] : '';
        $banner_id  = isset($store_info['banner']) ? absint($store_info['banner']) : 0;
        $gravatar_id = isset($store_info['gravatar']) ? absint($store_info['gravatar']) : 0;

        $banner_url = $banner_id ? wp_get_attachment_image_url($banner_id, 'full') : '';
        $gravatar_url = $gravatar_id ? wp_get_attachment_image_url($gravatar_id, 'thumbnail') : '';
        $banner_width = function_exists('dokan_get_vendor_store_banner_width') ? dokan_get_vendor_store_banner_width() : 625;
        $banner_height = function_exists('dokan_get_vendor_store_banner_height') ? dokan_get_vendor_store_banner_height() : 300;
        ?>
        <div class="vendor-profile-fields-wrapper">
            <!-- Profile Name Field -->
            <p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide">
                <label for="dokan_store_name"><?php esc_html_e('Profile Name', 'phlex-theme'); ?> <span class="required">*</span></label>
                <input type="text" class="woocommerce-Input woocommerce-Input--text input-text" name="dokan_store_name" id="dokan_store_name" value="<?php echo esc_attr($store_name); ?>" required />
            </p>

            <!-- Banner Upload Field -->
            <p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide vendor-banner-field">
                <label for="dokan_banner"><?php esc_html_e('Profile Banner', 'phlex-theme'); ?></label>
                <div id="vendor-banner-wrapper">
                    <div class="banner-preview<?php echo $banner_id ? '' : ' hidden'; ?>">
                        <?php if ($banner_id) : ?>
                            <img src="<?php echo esc_url($banner_url); ?>" alt="<?php esc_attr_e('Profile Banner', 'phlex-theme'); ?>" class="banner-preview-img" />
                            <button type="button" class="remove-banner button" style="margin-top: 10px;"><?php esc_html_e('Remove', 'phlex-theme'); ?></button>
                            <input type="hidden" name="dokan_banner" id="dokan_banner" value="<?php echo esc_attr($banner_id); ?>" />
                        <?php endif; ?>
                    </div>
                    <div class="banner-upload-area<?php echo $banner_id ? ' hidden' : ''; ?>">
                        <input type="file" name="vendor_banner_file" id="vendor_banner_file" accept=".jpg,.jpeg,.png,.webp" style="display: none;" />
                        <div class="drag-drop-area banner-drag-drop">
                            <div class="drag-drop-content">
                                <i class="fas fa-cloud-upload-alt"></i>
                                <p><?php esc_html_e('Drag and drop your banner here or', 'phlex-theme'); ?></p>
                                <button type="button" class="select-file-button button"><?php esc_html_e('Choose File', 'phlex-theme'); ?></button>
                                <p class="file-info"><?php esc_html_e('Allowed formats: JPG, PNG, WEBP. Minimum size: 1300x150 pixels. Max size: 5MB', 'phlex-theme'); ?></p>
                            </div>
                        </div>
                        <div class="file-selected banner-file-selected hidden">
                            <i class="fas fa-file-image"></i>
                            <span class="file-name"></span>
                            <span class="file-dimensions"></span>
                            <button type="button" class="remove-file button"><?php esc_html_e('Remove', 'phlex-theme'); ?></button>
                        </div>
                    </div>
                    <div class="banner-upload-error" style="display: none; color: red; margin-top: 0.5em;"></div>
                    <p class="description" style="margin-top: 0.5em;">
                        <?php
                        printf(
                            /* translators: %1$s: banner width, %2$s: banner height */
                            esc_html__('Minimum banner size: %1$sx%2$s pixels. Larger images will be cropped to %1$sx%2$s. Maximum file size: 5MB.', 'phlex-theme'),
                            '1300',
                            '150'
                        );
                        ?>
                    </p>
                </div>
            </p>

            <!-- Gravatar/Profile Picture Upload Field -->
            <p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide vendor-gravatar-field">
                <label for="dokan_gravatar"><?php esc_html_e('Profile Picture', 'phlex-theme'); ?></label>
                <div id="vendor-gravatar-wrapper">
                    <div class="gravatar-preview<?php echo $gravatar_id ? '' : ' hidden'; ?>">
                        <?php if ($gravatar_id) : ?>
                            <img src="<?php echo esc_url($gravatar_url); ?>" alt="<?php esc_attr_e('Profile Picture', 'phlex-theme'); ?>" class="gravatar-preview-img" />
                            <button type="button" class="remove-gravatar button" style="margin-top: 10px;"><?php esc_html_e('Remove', 'phlex-theme'); ?></button>
                            <input type="hidden" name="dokan_gravatar" id="dokan_gravatar" value="<?php echo esc_attr($gravatar_id); ?>" />
                        <?php endif; ?>
                    </div>
                    <div class="gravatar-upload-area<?php echo $gravatar_id ? ' hidden' : ''; ?>">
                        <input type="file" name="vendor_gravatar_file" id="vendor_gravatar_file" accept=".jpg,.jpeg,.png,.webp" style="display: none;" />
                        <div class="drag-drop-area gravatar-drag-drop">
                            <div class="drag-drop-content">
                                <i class="fas fa-cloud-upload-alt"></i>
                                <p><?php esc_html_e('Drag and drop your profile picture here or', 'phlex-theme'); ?></p>
                                <button type="button" class="select-file-button button"><?php esc_html_e('Choose File', 'phlex-theme'); ?></button>
                                <p class="file-info"><?php esc_html_e('Allowed formats: JPG, PNG, WEBP. Max size: 5MB', 'phlex-theme'); ?></p>
                            </div>
                        </div>
                        <div class="file-selected gravatar-file-selected hidden">
                            <i class="fas fa-file-image"></i>
                            <span class="file-name"></span>
                            <button type="button" class="remove-file button"><?php esc_html_e('Remove', 'phlex-theme'); ?></button>
                        </div>
                    </div>
                    <div class="gravatar-upload-error" style="display: none; color: red; margin-top: 0.5em;"></div>
                    <p class="description" style="margin-top: 0.5em;">
                        <?php esc_html_e('Required size: 200x200 pixels. Larger images will be cropped to 200x200. Maximum file size: 5MB.', 'phlex-theme'); ?>
                    </p>
                </div>
            </p>
        </div>
        <?php
    }

    /**
     * Save Dokan vendor fields from edit account form.
     *
     * @param int $user_id User ID.
     * @return void
     */
    public function save_vendor_fields_from_edit_account(int $user_id): void
    {
        if (!function_exists('dokan_is_user_seller') || !dokan_is_user_seller($user_id)) {
            return;
        }

        // Verify nonce (WooCommerce already does this, but extra safety)
        // phpcs:ignore WordPress.Security.NonceVerification.Missing
        if (!isset($_POST['save-account-details-nonce'])) {
            return;
        }

        // Get existing store info
        $store_info = dokan_get_store_info($user_id);

        // Save store name
        // phpcs:ignore WordPress.Security.NonceVerification.Missing
        if (isset($_POST['dokan_store_name'])) {
            $store_info['store_name'] = sanitize_text_field(wp_unslash($_POST['dokan_store_name']));
        }

        // Handle banner file upload
        // phpcs:ignore WordPress.Security.NonceVerification.Missing
        if (isset($_FILES['vendor_banner_file']) && $_FILES['vendor_banner_file']['error'] === UPLOAD_ERR_OK) {
            $banner_upload = $this->handle_vendor_image_upload($_FILES['vendor_banner_file'], $user_id, 'banner');
            if (!is_wp_error($banner_upload)) {
                $store_info['banner'] = $banner_upload;
            } else {
                wc_add_notice($banner_upload->get_error_message(), 'error');
            }
        } elseif (isset($_POST['dokan_banner'])) {
            // Handle existing banner ID or removal
            // phpcs:ignore WordPress.Security.NonceVerification.Missing
            $banner_id = absint($_POST['dokan_banner']);
            if ($banner_id > 0) {
                $attachment = get_post($banner_id);
                if ($attachment && ($attachment->post_author == $user_id || current_user_can('edit_post', $banner_id))) {
                    $store_info['banner'] = $banner_id;
                }
            } else {
                $store_info['banner'] = 0;
            }
        }

        // Handle gravatar file upload
        // phpcs:ignore WordPress.Security.NonceVerification.Missing
        if (isset($_FILES['vendor_gravatar_file']) && $_FILES['vendor_gravatar_file']['error'] === UPLOAD_ERR_OK) {
            $gravatar_upload = $this->handle_vendor_image_upload($_FILES['vendor_gravatar_file'], $user_id, 'gravatar');
            if (!is_wp_error($gravatar_upload)) {
                $store_info['gravatar'] = $gravatar_upload;
            } else {
                wc_add_notice($gravatar_upload->get_error_message(), 'error');
            }
        } elseif (isset($_POST['dokan_gravatar'])) {
            // Handle existing gravatar ID or removal
            // phpcs:ignore WordPress.Security.NonceVerification.Missing
            $gravatar_id = absint($_POST['dokan_gravatar']);
            if ($gravatar_id > 0) {
                $attachment = get_post($gravatar_id);
                if ($attachment && ($attachment->post_author == $user_id || current_user_can('edit_post', $gravatar_id))) {
                    $store_info['gravatar'] = $gravatar_id;
                }
            } else {
                $store_info['gravatar'] = 0;
            }
        }

        // Update store info
        update_user_meta($user_id, 'dokan_profile_settings', $store_info);
    }

    /**
     * Add enctype to edit account form for file uploads.
     *
     * @return void
     */
    public function add_enctype_to_edit_account_form(): void
    {
        if (!function_exists('dokan_is_user_seller') || !dokan_is_user_seller(get_current_user_id())) {
            return;
        }
        echo ' enctype="multipart/form-data"';
    }

    /**
     * Enqueue assets for vendor fields (drag and drop uploader).
     *
     * @return void
     */
    public function enqueue_vendor_field_assets(): void
    {
        if (!is_account_page() || !is_wc_endpoint_url('edit-account')) {
            return;
        }

        if (!function_exists('dokan_is_user_seller') || !dokan_is_user_seller(get_current_user_id())) {
            return;
        }

        // No longer using WordPress media uploader - using native file input with drag and drop
        // JavaScript is in frontend.js
        // Ensure jQuery is loaded as dependency
        wp_enqueue_script('jquery');
    }

    /**
     * Remove display name from required fields validation since it's hidden from frontend.
     *
     * @param array $required_fields Required fields array.
     * @return array Modified required fields array.
     */
    public function remove_display_name_required(array $required_fields): array
    {
        if (isset($required_fields['account_display_name'])) {
            unset($required_fields['account_display_name']);
        }
        return $required_fields;
    }

    /**
     * Ensure display name is set when saving account details (uses existing value if not provided).
     *
     * @param int $user_id User ID.
     * @return void
     */
    public function ensure_display_name_on_save(int $user_id): void
    {
        // phpcs:ignore WordPress.Security.NonceVerification.Missing
        if (!isset($_POST['account_display_name']) || empty($_POST['account_display_name'])) {
            // If display name is not provided, use the existing display name from user data.
            $user = get_userdata($user_id);
            if ($user && !empty($user->display_name)) {
                // phpcs:ignore WordPress.Security.NonceVerification.Missing
                $_POST['account_display_name'] = $user->display_name;
            }
        }
    }

    /**
     * Register verify-yourself endpoint.
     *
     * @return void
     */
    public function register_verify_yourself_endpoint(): void
    {
        add_rewrite_endpoint('verify-yourself', EP_ROOT | EP_PAGES);
        
        // Flush rewrite rules on activation (only once).
        if (get_option('phlex_verification_endpoint_flushed') !== 'yes') {
            flush_rewrite_rules();
            update_option('phlex_verification_endpoint_flushed', 'yes');
        }
    }

    /**
     * Add verify-yourself query var.
     *
     * @param array $vars Query vars.
     * @return array Modified query vars.
     */
    public function add_verify_yourself_query_var(array $vars): array
    {
        $vars['verify-yourself'] = 'verify-yourself';
        return $vars;
    }

    /**
     * Render verify yourself content.
     *
     * @return void
     */
    public function render_verify_yourself_content(): void
    {
        $user_id = get_current_user_id();

        // Get current verification status.
        $verification_data = get_user_meta($user_id, 'vendor_verification_data', true);
        $verification_status = get_user_meta($user_id, 'vendor_verification_status', true);
        $facebook_url = isset($verification_data['facebook_url']) ? esc_url($verification_data['facebook_url']) : '';
        $instagram_url = isset($verification_data['instagram_url']) ? esc_url($verification_data['instagram_url']) : '';
        $id_photo_id = isset($verification_data['id_photo_id']) ? absint($verification_data['id_photo_id']) : 0;
        // Get attachment URL - use wp_get_attachment_url for all file types (works for both images and PDFs)
        $id_photo_url = $id_photo_id ? wp_get_attachment_url($id_photo_id) : '';

        // Display notices.
        wc_print_notices();
        
        // Check if user is a vendor.
        $is_vendor = function_exists('dokan_is_user_seller') && dokan_is_user_seller($user_id);
        ?>
        <div class="woocommerce-verify-yourself">
            <h2><?php esc_html_e('Verify Yourself', 'phlex-theme'); ?></h2>
            
            <?php if (!$is_vendor && empty($verification_status)) : ?>
                <div class="woocommerce-message woocommerce-message--info">
                    <p><?php esc_html_e('Submit your verification details below. Once approved by our admin team, you will automatically become a reseller and gain access to reseller features.', 'phlex-theme'); ?></p>
                </div>
            <?php endif; ?>

            <?php if ($verification_status === 'approved') : ?>
                <div class="woocommerce-message woocommerce-message--success">
                    <p><strong><?php esc_html_e('Verification Status:', 'phlex-theme'); ?></strong> 
                    <?php esc_html_e('Approved', 'phlex-theme'); ?></p>
                </div>
            <?php elseif ($verification_status === 'rejected') : ?>
                <div class="woocommerce-message woocommerce-message--error">
                    <p><strong><?php esc_html_e('Verification Status:', 'phlex-theme'); ?></strong> 
                    <?php esc_html_e('Rejected', 'phlex-theme'); ?></p>
                    <?php if (!empty($verification_data['rejection_reason'])) : ?>
                        <p><strong><?php esc_html_e('Reason:', 'phlex-theme'); ?></strong> 
                        <?php echo esc_html($verification_data['rejection_reason']); ?></p>
                    <?php endif; ?>
                </div>
            <?php elseif ($verification_status === 'pending') : ?>
                <div class="woocommerce-message woocommerce-message--info">
                    <p><strong><?php esc_html_e('Verification Status:', 'phlex-theme'); ?></strong> 
                    <?php esc_html_e('Pending Review', 'phlex-theme'); ?></p>
                    <p><?php esc_html_e('Your verification request is being reviewed by our team. You will be notified once the review is complete.', 'phlex-theme'); ?></p>
                </div>
            <?php endif; ?>

            <form method="post" class="woocommerce-VerifyYourselfForm" action="<?php echo esc_url(wc_get_account_endpoint_url('verify-yourself')); ?>" enctype="multipart/form-data">
                <?php wp_nonce_field('save_verification_submission', 'verification_nonce'); ?>

                <p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide">
                    <label for="verification_facebook"><?php esc_html_e('Facebook Profile URL', 'phlex-theme'); ?></label>
                    <input type="url" class="woocommerce-Input woocommerce-Input--text input-text" name="verification_facebook" id="verification_facebook" value="<?php echo esc_attr($facebook_url); ?>" placeholder="<?php esc_attr_e('https://facebook.com/yourprofile', 'phlex-theme'); ?>" />
                    <small class="description"><?php esc_html_e('Provide your Facebook profile URL for verification. At least one social media URL (Facebook or Instagram) is required.', 'phlex-theme'); ?></small>
                </p>

                <p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide">
                    <label for="verification_instagram"><?php esc_html_e('Instagram Profile URL', 'phlex-theme'); ?></label>
                    <input type="url" class="woocommerce-Input woocommerce-Input--text input-text" name="verification_instagram" id="verification_instagram" value="<?php echo esc_attr($instagram_url); ?>" placeholder="<?php esc_attr_e('https://instagram.com/yourprofile', 'phlex-theme'); ?>" />
                    <small class="description"><?php esc_html_e('Provide your Instagram profile URL for verification. At least one social media URL (Facebook or Instagram) is required.', 'phlex-theme'); ?></small>
                </p>

                <p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide">
                    <label for="verification_id_photo"><?php esc_html_e('ID Photo / Passport', 'phlex-theme'); ?> <span class="required">*</span></label>
                    <div id="verification-id-wrapper">
                        <div class="id-photo-preview<?php echo $id_photo_id ? '' : ' hidden'; ?>">
                            <?php if ($id_photo_id) : 
                                $mime_type = get_post_mime_type($id_photo_id);
                                $is_pdf = $mime_type === 'application/pdf';
                                $file_url = wp_get_attachment_url($id_photo_id);
                                ?>
                                <?php if ($is_pdf) : ?>
                                    <div class="existing-pdf-preview">
                                        <i class="fas fa-file-pdf" style="font-size: 48px; color: #dc3232; margin-bottom: 10px;"></i>
                                        <p><?php esc_html_e('PDF Document', 'phlex-theme'); ?></p>
                                        <a href="<?php echo esc_url($file_url); ?>" target="_blank" class="button"><?php esc_html_e('View PDF', 'phlex-theme'); ?></a>
                                    </div>
                                <?php else : ?>
                                    <img src="<?php echo esc_url($id_photo_url); ?>" alt="<?php esc_attr_e('ID Photo', 'phlex-theme'); ?>" class="id-photo-preview-img" />
                                <?php endif; ?>
                                <button type="button" class="remove-id-photo button" style="margin-top: 10px;"><?php esc_html_e('Remove', 'phlex-theme'); ?></button>
                                <input type="hidden" name="verification_id_photo_id" id="verification_id_photo_id" value="<?php echo esc_attr($id_photo_id); ?>" />
                            <?php endif; ?>
                        </div>
                        <div class="id-photo-upload-area<?php echo $id_photo_id ? ' hidden' : ''; ?>">
                            <input type="file" name="verification_id_photo_file" id="verification_id_photo_file" accept=".jpg,.jpeg,.png,.webp,.pdf" style="display: none;" />
                            <div class="drag-drop-area">
                                <div class="drag-drop-content">
                                    <i class="fas fa-cloud-upload-alt"></i>
                                    <p><?php esc_html_e('Drag and drop your file here or', 'phlex-theme'); ?></p>
                                    <button type="button" class="select-file-button button"><?php esc_html_e('Choose File', 'phlex-theme'); ?></button>
                                    <p class="file-info"><?php esc_html_e('Allowed formats: JPG, PNG, WEBP, PDF', 'phlex-theme'); ?></p>
                                </div>
                            </div>
                            <div class="file-selected hidden">
                                <i class="fas fa-file"></i>
                                <span class="file-name"></span>
                                <button type="button" class="remove-file button"><?php esc_html_e('Remove', 'phlex-theme'); ?></button>
                            </div>
                        </div>
                        <small class="description" style="display: block; margin-top: 0.5em;"><?php esc_html_e('Required: Upload a clear photo of your ID or Passport for verification. Maximum file size: 5MB.', 'phlex-theme'); ?></small>
                        <div class="upload-error" style="display: none; color: red; margin-top: 0.5em;"></div>
                    </div>
                </p>

                <?php if ($verification_status !== 'pending') : ?>
                    <p class="woocommerce-form-row form-row">
                        <button type="submit" class="woocommerce-Button button" name="save_verification" value="<?php esc_attr_e('Submit Verification', 'phlex-theme'); ?>">
                            <?php esc_html_e('Submit Verification', 'phlex-theme'); ?>
                        </button>
                    </p>
                <?php endif; ?>
            </form>
        </div>
        <?php
    }

    /**
     * Save verification submission.
     *
     * @return void
     */
    public function save_verification_submission(): void
    {
        // Check if form was submitted.
        // phpcs:ignore WordPress.Security.NonceVerification.Missing
        if (!isset($_POST['save_verification'])) {
            return;
        }

        // Verify we're on account page or form was submitted from verify-yourself page.
        // phpcs:ignore WordPress.Security.NonceVerification.Missing
        if (!is_account_page()) {
            // Check referrer to see if form came from verify-yourself page.
            // phpcs:ignore WordPress.Security.NonceVerification.Missing
            $referer = isset($_POST['_wp_http_referer']) ? esc_url_raw(wp_unslash($_POST['_wp_http_referer'])) : '';
            if (empty($referer) || strpos($referer, 'verify-yourself') === false) {
                return;
            }
        }

        // Verify nonce.
        // phpcs:ignore WordPress.Security.NonceVerification.Missing
        if (!isset($_POST['verification_nonce']) || !wp_verify_nonce($_POST['verification_nonce'], 'save_verification_submission')) {
            wc_add_notice(__('Security check failed. Please try again.', 'phlex-theme'), 'error');
            wp_safe_redirect(wc_get_account_endpoint_url('verify-yourself'));
            exit;
        }

        $user_id = get_current_user_id();

        // Get current verification status.
        $current_status = get_user_meta($user_id, 'vendor_verification_status', true);
        
        // Don't allow resubmission if already pending.
        if ($current_status === 'pending') {
            wc_add_notice(__('You already have a pending verification request. Please wait for admin review.', 'phlex-theme'), 'error');
            wp_safe_redirect(wc_get_account_endpoint_url('verify-yourself'));
            exit;
        }

        // Get form data.
        // phpcs:ignore WordPress.Security.NonceVerification.Missing
        $facebook_url = isset($_POST['verification_facebook']) ? esc_url_raw(wp_unslash($_POST['verification_facebook'])) : '';
        // phpcs:ignore WordPress.Security.NonceVerification.Missing
        $instagram_url = isset($_POST['verification_instagram']) ? esc_url_raw(wp_unslash($_POST['verification_instagram'])) : '';
        // phpcs:ignore WordPress.Security.NonceVerification.Missing
        $id_photo_id = isset($_POST['verification_id_photo_id']) ? absint($_POST['verification_id_photo_id']) : 0;

        // Validate: At least one social URL (Facebook or Instagram) must be provided.
        if (empty($facebook_url) && empty($instagram_url)) {
            wc_add_notice(__('Please provide at least one social media profile URL (Facebook or Instagram) for verification.', 'phlex-theme'), 'error');
            wp_safe_redirect(wc_get_account_endpoint_url('verify-yourself'));
            exit;
        }

        // Handle file upload if new file is provided
        // phpcs:ignore WordPress.Security.NonceVerification.Missing
        if (isset($_FILES['verification_id_photo_file']) && $_FILES['verification_id_photo_file']['error'] === UPLOAD_ERR_OK) {
            $uploaded_file = $this->handle_id_photo_upload($_FILES['verification_id_photo_file'], $user_id);
            if (is_wp_error($uploaded_file)) {
                wc_add_notice($uploaded_file->get_error_message(), 'error');
                wp_safe_redirect(wc_get_account_endpoint_url('verify-yourself'));
                exit;
            }
            $id_photo_id = $uploaded_file;
        }

        // Validate: ID photo is required (either existing or newly uploaded).
        if (empty($id_photo_id)) {
            wc_add_notice(__('Please upload an ID photo or passport for verification.', 'phlex-theme'), 'error');
            wp_safe_redirect(wc_get_account_endpoint_url('verify-yourself'));
            exit;
        }

        // Validate ID photo if it's an existing attachment.
        if ($id_photo_id > 0) {
            $attachment = get_post($id_photo_id);
            if (!$attachment || ($attachment->post_author != $user_id && !current_user_can('edit_post', $id_photo_id))) {
                wc_add_notice(__('Invalid ID photo. Please upload a valid image.', 'phlex-theme'), 'error');
                wp_safe_redirect(wc_get_account_endpoint_url('verify-yourself'));
                exit;
            }
        }

        // Prepare verification data.
        $verification_data = [
            'facebook_url' => $facebook_url,
            'instagram_url' => $instagram_url,
            'id_photo_id' => $id_photo_id,
            'submitted_at' => current_time('mysql'),
            'submitted_by' => $user_id,
        ];

        // Save verification data.
        update_user_meta($user_id, 'vendor_verification_data', $verification_data);
        update_user_meta($user_id, 'vendor_verification_status', 'pending');

        // Add success notice.
        wc_add_notice(__('Verification request submitted successfully. Our team will review your submission shortly.', 'phlex-theme'), 'success');

        // Optionally send email notification to admin.
        $admin_email = get_option('admin_email');
        $user = get_userdata($user_id);
        $subject = sprintf(__('[%s] New Vendor Verification Request', 'phlex-theme'), get_bloginfo('name'));
        $message = sprintf(
            /* translators: %1$s: user display name, %2$s: user email */
            __('A new verification request has been submitted by %1$s (%2$s). Please review it in the admin panel.', 'phlex-theme'),
            $user->display_name,
            $user->user_email
        );
        wp_mail($admin_email, $subject, $message);

        // Redirect to prevent form resubmission on refresh.
        wp_safe_redirect(wc_get_account_endpoint_url('verify-yourself'));
        exit;
    }

    /**
     * Enqueue verification assets.
     *
     * @return void
     */
    public function enqueue_verification_assets(): void
    {
        if (!is_account_page() || !is_wc_endpoint_url('verify-yourself')) {
            return;
        }

        // No longer using WordPress media uploader - using native file input with drag and drop
        // JavaScript is in frontend.js
    }

    /**
     * Handle ID photo file upload.
     *
     * @param array<string, mixed> $file    Uploaded file data.
     * @param int                  $user_id User ID.
     * @return int|\WP_Error Attachment ID on success, WP_Error on failure.
     */
    private function handle_id_photo_upload(array $file, int $user_id): int|\WP_Error
    {
        // Allowed file types.
        $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp', 'application/pdf'];
        $max_file_size = 5 * 1024 * 1024; // 5MB.

        // Validate file type.
        $file_type = wp_check_filetype($file['name']);
        $mime_type = $file['type'];

        if (!in_array($mime_type, $allowed_types, true) && !in_array($file_type['type'], $allowed_types, true)) {
            return new \WP_Error(
                'invalid_file_type',
                __('Invalid file type. Please upload JPG, PNG, WEBP, or PDF files only.', 'phlex-theme')
            );
        }

        // Validate file size.
        if ($file['size'] > $max_file_size) {
            return new \WP_Error(
                'file_too_large',
                __('File size exceeds 5MB limit. Please upload a smaller file.', 'phlex-theme')
            );
        }

        // Use WordPress upload handler.
        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/media.php';
        require_once ABSPATH . 'wp-admin/includes/image.php';

        // Set upload overrides.
        $upload_overrides = [
            'test_form' => false,
            'unique_filename_callback' => function ($dir, $name, $ext) {
                return sanitize_file_name($name) . '_' . time() . $ext;
            },
        ];

        $uploaded = wp_handle_upload($file, $upload_overrides);

        if (isset($uploaded['error'])) {
            return new \WP_Error('upload_error', $uploaded['error']);
        }

        // Create attachment.
        $attachment_data = [
            'post_mime_type' => $uploaded['type'],
            'post_title'     => sanitize_file_name(pathinfo($uploaded['file'], PATHINFO_FILENAME)),
            'post_content'   => '',
            'post_status'    => 'inherit',
            'post_author'    => $user_id,
        ];

        $attachment_id = wp_insert_attachment($attachment_data, $uploaded['file']);

        if (is_wp_error($attachment_id)) {
            return $attachment_id;
        }

        // Generate attachment metadata for images.
        if (strpos($uploaded['type'], 'image/') === 0) {
            $attach_data = wp_generate_attachment_metadata($attachment_id, $uploaded['file']);
            wp_update_attachment_metadata($attachment_id, $attach_data);
        }

        return $attachment_id;
    }

    /**
     * Handle vendor image upload (banner or gravatar) with WebP conversion.
     *
     * @param array<string, mixed> $file      Uploaded file data.
     * @param int                  $user_id   User ID.
     * @param string               $type      Type: 'banner' or 'gravatar'.
     * @return int|\WP_Error Attachment ID on success, WP_Error on failure.
     */
    private function handle_vendor_image_upload(array $file, int $user_id, string $type): int|\WP_Error
    {
        // Allowed file types.
        $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
        $max_file_size = 5 * 1024 * 1024; // 5MB.

        // Validate file type.
        $file_type = wp_check_filetype($file['name']);
        $mime_type = $file['type'];

        if (!in_array($mime_type, $allowed_types, true) && !in_array($file_type['type'], $allowed_types, true)) {
            return new \WP_Error(
                'invalid_file_type',
                __('Invalid file type. Please upload JPG, PNG, or WEBP files only.', 'phlex-theme')
            );
        }

        // Validate file size.
        if ($file['size'] > $max_file_size) {
            return new \WP_Error(
                'file_too_large',
                __('File size exceeds 5MB limit. Please upload a smaller file.', 'phlex-theme')
            );
        }

        // Validate banner dimensions if it's a banner (minimum dimensions).
        if ($type === 'banner') {
            $image_info = getimagesize($file['tmp_name']);
            if ($image_info === false) {
                return new \WP_Error('invalid_image', __('Invalid image file.', 'phlex-theme'));
            }

            $width = $image_info[0];
            $height = $image_info[1];
            $min_width = 1300;
            $min_height = 150;

            if ($width < $min_width || $height < $min_height) {
                return new \WP_Error(
                    'invalid_dimensions',
                    sprintf(
                        /* translators: %1$s: minimum width, %2$s: minimum height */
                        __('Banner dimensions must be at least %1$sx%2$s pixels. Current dimensions: %3$sx%4$s pixels.', 'phlex-theme'),
                        $min_width,
                        $min_height,
                        $width,
                        $height
                    )
                );
            }
        }

        // Validate gravatar dimensions (minimum dimensions).
        if ($type === 'gravatar') {
            $image_info = getimagesize($file['tmp_name']);
            if ($image_info === false) {
                return new \WP_Error('invalid_image', __('Invalid image file.', 'phlex-theme'));
            }

            $width = $image_info[0];
            $height = $image_info[1];
            $min_width = 200;
            $min_height = 200;

            if ($width < $min_width || $height < $min_height) {
                return new \WP_Error(
                    'invalid_dimensions',
                    sprintf(
                        /* translators: %1$s: minimum width, %2$s: minimum height */
                        __('Profile picture dimensions must be at least %1$sx%2$s pixels. Current dimensions: %3$sx%4$s pixels.', 'phlex-theme'),
                        $min_width,
                        $min_height,
                        $width,
                        $height
                    )
                );
            }
        }

        // Use WordPress upload handler.
        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/media.php';
        require_once ABSPATH . 'wp-admin/includes/image.php';

        // Set upload overrides.
        $upload_overrides = [
            'test_form' => false,
            'unique_filename_callback' => function ($dir, $name, $ext) use ($type) {
                return sanitize_file_name($type . '_' . $name) . '_' . time() . '.webp';
            },
        ];

        // Convert to WebP before upload
        $webp_file = $this->convert_image_to_webp($file, $user_id);
        if (is_wp_error($webp_file)) {
            return $webp_file;
        }

        // Replace original file with WebP version for upload
        $file = $webp_file;

        // Ensure WebP is in allowed MIME types
        add_filter('upload_mimes', [$this, 'allow_webp_upload']);
        add_filter('wp_check_filetype_and_ext', [$this, 'fix_webp_filetype'], 10, 5);

        // Read the WebP file content
        $webp_content = file_get_contents($file['tmp_name']);
        if ($webp_content === false) {
            // Clean up temporary file
            if (isset($webp_file['tmp_name']) && file_exists($webp_file['tmp_name'])) {
                @unlink($webp_file['tmp_name']);
            }
                remove_filter('upload_mimes', [$this, 'allow_webp_upload']);
                remove_filter('wp_check_filetype_and_ext', [$this, 'fix_webp_filetype'], 10);
                return new \WP_Error('upload_error', __('Failed to read converted file.', 'phlex-theme'));
            }

        // Use wp_upload_bits to handle the upload properly
        $upload_result = wp_upload_bits($file['name'], null, $webp_content);

        // Clean up temporary WebP file
        if (isset($webp_file['tmp_name']) && file_exists($webp_file['tmp_name'])) {
            @unlink($webp_file['tmp_name']);
        }

        remove_filter('upload_mimes', [$this, 'allow_webp_upload']);
        remove_filter('wp_check_filetype_and_ext', [$this, 'fix_webp_filetype'], 10);

        if ($upload_result['error']) {
            return new \WP_Error('upload_error', $upload_result['error']);
        }

        // Prepare upload result array in wp_handle_upload format
        $uploaded = [
            'file' => $upload_result['file'],
            'url'  => $upload_result['url'],
            'type' => 'image/webp',
        ];

        // Create attachment.
        $attachment_data = [
            'post_mime_type' => 'image/webp',
            'post_title'     => sanitize_file_name(pathinfo($uploaded['file'], PATHINFO_FILENAME)),
            'post_content'   => '',
            'post_status'    => 'inherit',
            'post_author'    => $user_id,
        ];

        $attachment_id = wp_insert_attachment($attachment_data, $uploaded['file']);

        if (is_wp_error($attachment_id)) {
            // Clean up uploaded file
            if (file_exists($uploaded['file'])) {
                @unlink($uploaded['file']);
            }
            return $attachment_id;
        }

        // Generate attachment metadata.
        $attach_data = wp_generate_attachment_metadata($attachment_id, $uploaded['file']);
        wp_update_attachment_metadata($attachment_id, $attach_data);

        return $attachment_id;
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
        // Check if WebP conversion is available
        if (!function_exists('imagecreatefromjpeg') && !function_exists('imagecreatefrompng') && !function_exists('imagewebp')) {
            // If GD library doesn't support WebP, return original file
            return $file;
        }

        $image_info = getimagesize($file['tmp_name']);
        if ($image_info === false) {
            return new \WP_Error('invalid_image', __('Invalid image file.', 'phlex-theme'));
        }

        $mime_type = $image_info['mime'];
        $source_image = null;

        // Load source image based on type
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
                }
                break;
            case 'image/webp':
                // Already WebP, return as-is
                return $file;
            default:
                return new \WP_Error('unsupported_format', __('Unsupported image format.', 'phlex-theme'));
        }

        if ($source_image === null || $source_image === false) {
            return new \WP_Error('image_load_error', __('Failed to load image for conversion.', 'phlex-theme'));
        }

        // Create WebP file path
        $webp_path = $file['tmp_name'] . '.webp';

        // Convert to WebP with quality 85 (good balance between quality and file size)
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

        // Update file array with WebP version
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
     * @param array<string, mixed> $data     File data.
     * @param string               $file     File path.
     * @param string               $filename File name.
     * @param array<string, mixed> $mimes     MIME types.
     * @param string|false         $real_mime Real MIME type.
     * @return array<string, mixed> Modified file data.
     */
    public function fix_webp_filetype(array $data, string $file, string $filename, array $mimes, string|false $real_mime): array
    {
        if (strpos($filename, '.webp') !== false || $real_mime === 'image/webp') {
            $data['ext']  = 'webp';
            $data['type'] = 'image/webp';
        }
        return $data;
    }
}

