<?php
/**
 * Email Handler Class
 *
 * Handles email notifications including blocking specific emails,
 * disabling WordPress core notifications, and Nextend Social Login integration.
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
 * Class Email_Handler
 *
 * Manages email notification blocking and modifications.
 *
 * @since 1.0.0
 */
final class Email_Handler
{
    /**
     * Singleton instance.
     */
    private static ?self $instance = null;

    /**
     * Email subjects to block.
     *
     * @var array<string>
     */
    private array $blocked_subjects = [];

    /**
     * Email content patterns to block.
     *
     * @var array<string>
     */
    private array $blocked_content = [];

    /**
     * Private constructor to enforce singleton pattern.
     */
    private function __construct()
    {
        $this->set_blocked_patterns();
        $this->init_hooks();
    }

    /**
     * Get singleton instance.
     *
     * @return self The Email_Handler instance.
     */
    public static function get_instance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Set blocked email patterns.
     *
     * @return void
     */
    private function set_blocked_patterns(): void
    {
        $site_name = get_bloginfo('name');

        $this->blocked_subjects = [
            'New User Registration',
            'Password Reset',
            'Email Changed',
            'Password Changed',
            '[' . $site_name . '] New User Registration',
            '[' . $site_name . '] Password Reset',
            '[' . $site_name . '] Notice of Password Change',
            '[' . $site_name . '] Notice of Email Change',
            'New user submitted',
            'New user submitted -',
        ];

        $this->blocked_content = [
            'Someone has requested a password reset',
            'This notice confirms that your password was changed',
            'This notice confirms that your email address was changed',
            'New user registration on your site',
            'Thank you for signing up! Please verify your email address',
            'Verify My Email',
            'Thank you for signing up! Please verify your email address by clicking the link below:',
            'This link will expire in 24 hours',
            'PHLEX Label - ELEVATE YOUR STYLE WITH PHLEX',
            'Welcome aboard',
        ];
    }

    /**
     * Initialize WordPress hooks.
     *
     * @return void
     */
    private function init_hooks(): void
    {
        // Disable WordPress core notification emails.
        add_filter('wp_new_user_notification_email_admin', '__return_false');
        add_filter('wp_new_user_notification_email', '__return_false');
        add_filter('send_password_change_email', '__return_false');
        add_filter('send_email_change_email', '__return_false');
        add_filter('wp_send_new_user_notifications', '__return_false');

        // Remove WordPress core registration notification actions.
        remove_action('register_new_user', 'wp_send_new_user_notifications');
        remove_action('edit_user_created_user', 'wp_send_new_user_notifications');

        // Block specific emails via wp_mail filter.
        add_filter('wp_mail', [$this, 'block_wordpress_emails'], 10, 1);

        // Nextend Social Login integration.
        add_action('plugins_loaded', [$this, 'setup_nextend_integration'], 20);
        add_filter('wp_mail', [$this, 'block_nextend_emails'], 5, 1);
        add_action('init', [$this, 'force_nextend_notification_setting']);

        // Text translations for error messages.
        add_filter('gettext', [$this, 'change_vendor_error_message'], 20, 3);
        add_filter('dokan_get_message', [$this, 'change_dokan_message'], 10, 2);
        add_filter('dokan_seller_registration_required_fields_message', [$this, 'change_dokan_error']);
        add_action('template_redirect', [$this, 'modify_woocommerce_notices']);
    }

    /**
     * Block WordPress core emails.
     *
     * @param array<string, mixed>|false $args Email arguments.
     * @return array<string, mixed>|false Modified arguments or false to block.
     */
    public function block_wordpress_emails(array|false $args): array|false
    {
        if (!$args) {
            return $args;
        }

        $subject = $args['subject'] ?? '';
        $message = $args['message'] ?? '';

        // Check blocked subjects.
        foreach ($this->blocked_subjects as $blocked) {
            if (stripos($subject, $blocked) !== false) {
                return false;
            }
        }

        // Check blocked content.
        foreach ($this->blocked_content as $blocked) {
            if (stripos($message, $blocked) !== false) {
                return false;
            }
        }

        return $args;
    }

    /**
     * Setup Nextend Social Login integration.
     *
     * @return void
     */
    public function setup_nextend_integration(): void
    {
        if (!class_exists('NextendSocialLogin')) {
            return;
        }

        // Disable Nextend registration notification emails.
        add_filter('nsl_register_new_user_email_notification', '__return_false');
        add_filter('nsl_register_new_user_admin_email_notification', '__return_false');

        // Hook into registration process.
        add_action('nsl_register_new_user', [$this, 'disable_nextend_registration_emails'], 1, 2);

        // Remove existing email notification hooks.
        remove_all_actions('nsl_register_new_user_email_notification');
        remove_all_actions('nsl_register_new_user_admin_email_notification');

        // Override notification setting.
        add_filter('pre_option_nsl_registration_notification', fn() => 'nobody');
        add_filter('nsl_settings', [$this, 'force_nextend_settings']);
    }

    /**
     * Disable Nextend registration emails.
     *
     * @param int    $user_id  The user ID.
     * @param string $provider The social provider.
     * @return void
     */
    public function disable_nextend_registration_emails(int $user_id, string $provider): void
    {
        remove_action('register_new_user', 'wp_send_new_user_notifications');
        remove_action('edit_user_created_user', 'wp_send_new_user_notifications');
    }

    /**
     * Force Nextend notification settings.
     *
     * @param array<string, mixed> $settings Nextend settings.
     * @return array<string, mixed> Modified settings.
     */
    public function force_nextend_settings(array $settings): array
    {
        if (isset($settings['registration'])) {
            $settings['registration']['notification'] = 'nobody';
        }

        return $settings;
    }

    /**
     * Force Nextend notification setting on init.
     *
     * @return void
     */
    public function force_nextend_notification_setting(): void
    {
        if (!class_exists('NextendSocialLogin')) {
            return;
        }

        update_option('nsl_registration_notification', 'nobody');

        $nsl_options = get_option('nextend_social_login', []);

        if (is_array($nsl_options)) {
            if (!isset($nsl_options['registration'])) {
                $nsl_options['registration'] = [];
            }
            $nsl_options['registration']['notification'] = 'nobody';
            update_option('nextend_social_login', $nsl_options);
        }
    }

    /**
     * Block Nextend registration emails.
     *
     * @param array<string, mixed>|false $args Email arguments.
     * @return array<string, mixed>|false Modified arguments or false to block.
     */
    public function block_nextend_emails(array|false $args): array|false
    {
        if (!$args) {
            return $args;
        }

        $subject = $args['subject'] ?? '';
        $message = $args['message'] ?? '';

        $nextend_patterns = [
            'social login',
            'nextend',
            'registration via',
            'signed up with',
            'social registration',
        ];

        foreach ($nextend_patterns as $pattern) {
            if (stripos($subject, $pattern) !== false || stripos($message, $pattern) !== false) {
                return false;
            }
        }

        return $args;
    }

    /**
     * Change vendor error message.
     *
     * @param string|null $translated_text The translated text.
     * @param string|null $text            The original text.
     * @param string|null $domain          The text domain.
     * @return string Modified translated text.
     */
    public function change_vendor_error_message(?string $translated_text, ?string $text, ?string $domain): string
    {
        if ($domain === null || !in_array($domain, ['woocommerce', 'dokan-lite', 'dokan'], true)) {
            return $translated_text ?? '';
        }

        if ($text === 'You are already a vendor.' || $translated_text === 'You are already a vendor.') {
            return __('You Must Verify Your Account to Access Resale Settings', 'phlex-theme');
        }

        return $translated_text ?? '';
    }

    /**
     * Change Dokan message.
     *
     * @param string $message The message.
     * @param string $type    The message type.
     * @return string Modified message.
     */
    public function change_dokan_message(string $message, string $type): string
    {
        if (strpos($message, 'You are already a vendor') !== false) {
            return __('You Must Verify Your Account to Access Resale Settings', 'phlex-theme');
        }

        return $message;
    }

    /**
     * Change Dokan error message.
     *
     * @param string $message The error message.
     * @return string Modified message.
     */
    public function change_dokan_error(string $message): string
    {
        if (strpos($message, 'You are already a vendor') !== false) {
            return __('You Must Verify Your Account to Access Resale Settings', 'phlex-theme');
        }

        return $message;
    }

    /**
     * Modify WooCommerce notices.
     *
     * @return void
     */
    public function modify_woocommerce_notices(): void
    {
        if (is_admin() || !function_exists('wc_get_notices')) {
            return;
        }

        $notices = wc_get_notices();

        if (empty($notices['error'])) {
            return;
        }

        $modified         = false;
        $new_message      = __('You Must Verify Your Account to Access Resale Settings', 'phlex-theme');
        $search_string    = 'You are already a vendor';

        foreach ($notices['error'] as $key => $notice) {
            if (is_string($notice) && strpos($notice, $search_string) !== false) {
                $notices['error'][$key] = $new_message;
                $modified               = true;
            } elseif (is_array($notice) && isset($notice['notice']) && strpos($notice['notice'], $search_string) !== false) {
                $notices['error'][$key]['notice'] = $new_message;
                $modified                         = true;
            }
        }

        if ($modified) {
            wc_clear_notices();

            foreach ($notices as $type => $type_notices) {
                foreach ($type_notices as $notice) {
                    if (is_array($notice)) {
                        wc_add_notice($notice['notice'], $type, $notice);
                    } else {
                        wc_add_notice($notice, $type);
                    }
                }
            }
        }
    }
}



