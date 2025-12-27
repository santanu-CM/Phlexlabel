<?php
/**
 * Phlex Theme Functions
 *
 * Main functions file for the Hello Elementor Child theme.
 * This file initializes the autoloader and all theme components.
 *
 * @package Phlex_Theme
 * @since 1.0.0
 * @requires PHP 8.4
 * @requires WordPress 6.0
 *
 * @wordpress-theme
 * Theme Name: Hello Elementor Child (Phlex)
 * Description: A customized child theme for Hello Elementor with WooCommerce and Dokan integration.
 * Version: 2.0.0
 * Requires PHP: 8.4
 * Author: Phlex Label
 * Text Domain: phlex-theme
 * License: GPL-2.0-or-later
 */

declare(strict_types=1);

// Prevent direct access.
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Define theme constants.
 */
define('PHLEX_THEME_VERSION', '2.0.0');
define('PHLEX_THEME_DIR', get_stylesheet_directory());
define('PHLEX_THEME_URI', get_stylesheet_directory_uri());
define('PHLEX_THEME_INC_DIR', PHLEX_THEME_DIR . '/inc');

/**
 * Load the autoloader.
 *
 * The autoloader handles automatic loading of all theme classes
 * following PSR-4 naming conventions.
 */
require_once PHLEX_THEME_INC_DIR . '/class-autoloader.php';

/**
 * Initialize theme components.
 *
 * This function initializes all singleton instances of theme classes.
 * Each class handles its own hooks and functionality.
 *
 * @since 1.0.0
 * @return void
 */
function phlex_theme_init(): void
{
    // Core theme setup.
    \Phlex_Theme\Theme_Setup::get_instance();

    // WooCommerce customizations.
    if (class_exists('WooCommerce')) {
        \Phlex_Theme\Woocommerce_Handler::get_instance();
    }

    // Dokan marketplace customizations.
    if (class_exists('WeDevs_Dokan') || function_exists('dokan')) {
        \Phlex_Theme\Dokan_Handler::get_instance();
    }

    // User management and authentication.
    \Phlex_Theme\User_Handler::get_instance();

    // Custom shortcodes.
    \Phlex_Theme\Shortcodes::get_instance();

    // Admin customizations.
    \Phlex_Theme\Admin_Handler::get_instance();

    // Media upload handling.
    \Phlex_Theme\Media_Handler::get_instance();

    // Scripts and styles.
    \Phlex_Theme\Scripts_Handler::get_instance();

    // AJAX handlers.
    \Phlex_Theme\Ajax_Handler::get_instance();

    // Email notifications.
    \Phlex_Theme\Email_Handler::get_instance();

    // Auction functionality - always load for My Auctions menu.
    // The class handles auction features gracefully if plugin is not active.
    \Phlex_Theme\Auction_Handler::get_instance();

    // User messages and notifications.
    \Phlex_Theme\Messages_Handler::get_instance();

    // Resell items management.
    \Phlex_Theme\Resell_Items_Handler::get_instance();
    \Phlex_Theme\Incoming_Orders_Handler::get_instance();
    \Phlex_Theme\Resell_Payment_Handler::get_instance();

    // Payment settings management.
    \Phlex_Theme\Payment_Handler::get_instance();
}

// Initialize theme on 'after_setup_theme' hook.
add_action('after_setup_theme', 'phlex_theme_init', 5);

/**
 * Manual test function to trigger auction win workflow.
 * Usage: Add ?test_auction_win=PRODUCT_ID to any URL (admin only).
 * 
 * @return void
 */
add_action('init', function() {
    if (current_user_can('administrator') && isset($_GET['test_auction_win'])) {
        $product_id = (int) $_GET['test_auction_win'];
        if ($product_id > 0) {
            error_log('Phlex: MANUAL TEST - Triggering auction win for product ' . $product_id);
            
            // Manually trigger the hooks.
            do_action('woocommerce_simple_auction_won', $product_id);
            do_action('woocommerce_simple_auction_close', $product_id);
            
            wp_die('Test triggered for product ' . $product_id . '. Check debug.log for results.');
        }
    }
});

/**
 * Start session for user file uploads.
 *
 * Initializes PHP session if not already started.
 * Required for audio/video upload functionality.
 *
 * @since 1.0.0
 * @return void
 */
function phlex_theme_start_session(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}
add_action('init', 'phlex_theme_start_session', 1);

/**
 * Flush rewrite rules on theme activation.
 *
 * Ensures custom endpoints are properly registered.
 *
 * @since 1.0.0
 * @return void
 */
function phlex_theme_activation(): void
{
    flush_rewrite_rules();
}
add_action('after_switch_theme', 'phlex_theme_activation');

/**
 * Helper function to load partial templates.
 *
 * Loads a template file from the partials directory
 * and makes variables available within the template scope.
 *
 * @since 1.0.0
 *
 * @param string               $template_name Template file name (without .php).
 * @param array<string, mixed> $vars          Variables to pass to template.
 * @return string Rendered template HTML or error message.
 */
function load_partial_template(string $template_name, array $vars = []): string
{
    $template_path = PHLEX_THEME_DIR . '/partials/' . $template_name . '.php';

    if (file_exists($template_path)) {
        extract($vars);

        ob_start();
        include $template_path;
        return ob_get_clean();
    }

    // Fallback if template file doesn't exist.
    // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
    error_log('Template not found: ' . $template_path);

    return '<div class="template-error">' .
        esc_html__('Template not found:', 'phlex-theme') . ' ' .
        esc_html($template_name) .
        '</div>';
}


add_filter( 'manage_pages_columns', 'revealid_add_id_column', 5 );
add_action( 'manage_pages_custom_column', 'revealid_id_column_content', 5, 2 );

function revealid_add_id_column( $columns ) {
   $columns['revealid_id'] = 'ID';
   return $columns;
}

function revealid_id_column_content( $column, $id ) {
  if( 'revealid_id' == $column ) {
    echo $id;
  }
}