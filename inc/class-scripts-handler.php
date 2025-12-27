<?php
/**
 * Scripts Handler Class
 *
 * Handles enqueueing of JavaScript and CSS files including
 * Font Awesome, custom scripts, and inline scripts.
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
 * Class Scripts_Handler
 *
 * Manages all script and style enqueueing for the theme.
 *
 * @since 1.0.0
 */
final class Scripts_Handler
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
     * @return self The Scripts_Handler instance.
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
        add_action('wp_enqueue_scripts', [$this, 'enqueue_font_awesome']);
        // enqueue_custom_scripts removed - functionality moved to frontend.js
        // enqueue_store_filter_scripts removed - functionality moved to frontend.js
        // enqueue_av_assets removed - functionality moved to frontend.js and frontend.css
        // enqueue_dashboard_scripts removed - functionality moved to frontend.js
        // enqueue_verification_script removed - functionality moved to frontend.js
        add_action('wp_enqueue_scripts', [$this, 'enqueue_frontend_assets']);

        add_action('wp_footer', [$this, 'add_footer_scripts']);
    }

    /**
     * Enqueue Font Awesome library.
     *
     * @return void
     */
    public function enqueue_font_awesome(): void
    {
        wp_enqueue_style(
            'font-awesome',
            'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css',
            [],
            '5.15.3'
        );
    }

    /**
     * Enqueue custom scripts.
     *
     * @deprecated All custom scripts have been consolidated into frontend.js
     * @return void
     */
    public function enqueue_custom_scripts(): void
    {
        // This method is deprecated - all functionality moved to frontend.js
        // Scripts are now enqueued via enqueue_frontend_assets()
    }

    /**
     * Enqueue store filter scripts.
     *
     * @return void
     */
    public function enqueue_store_filter_scripts(): void
    {
        // Store filter scripts are now in frontend.js
        // No inline code needed - assets are enqueued via Scripts_Handler::enqueue_frontend_assets()
    }

    /**
     * Enqueue audio/video lightbox assets.
     *
     * @return void
     */
    public function enqueue_av_assets(): void
    {
        // Audio/video lightbox CSS and JS are now in frontend.css and frontend.js
        // No inline code needed - assets are enqueued via Scripts_Handler::enqueue_frontend_assets()
    }

    /**
     * Enqueue dashboard scripts.
     *
     * @return void
     */
    public function enqueue_dashboard_scripts(): void
    {
        // Dashboard scripts are now in frontend.js
        // No inline code needed - assets are enqueued via Scripts_Handler::enqueue_frontend_assets()
    }

    /**
     * Enqueue verification form watcher script.
     *
     * @return void
     */
    public function enqueue_verification_script(): void
    {
        // Verification form script is now consolidated in frontend.js
        // No separate enqueue needed - assets are enqueued via Scripts_Handler::enqueue_frontend_assets()
    }

    /**
     * Enqueue frontend assets (CSS and JS for registration form and other frontend pages).
     *
     * @return void
     */
    public function enqueue_frontend_assets(): void
    {
        $css_path = get_stylesheet_directory() . '/css/frontend.css';
        $js_path = get_stylesheet_directory() . '/js/frontend.js';

        // Enqueue frontend CSS
        if (file_exists($css_path)) {
            wp_enqueue_style(
                'phlex-frontend',
                get_stylesheet_directory_uri() . '/css/frontend.css',
                [],
                file_exists($css_path) ? filemtime($css_path) : PHLEX_THEME_VERSION
            );
        }

        // Enqueue Cropper.js for image cropping (only on edit-account page for vendors)
        if (function_exists('is_account_page') && is_account_page() && 
            function_exists('is_wc_endpoint_url') && is_wc_endpoint_url('edit-account') &&
            function_exists('dokan_is_user_seller') && dokan_is_user_seller(get_current_user_id())) {
            // Cropper.js CSS
            wp_enqueue_style(
                'cropperjs',
                'https://cdn.jsdelivr.net/npm/cropperjs@1.6.2/dist/cropper.min.css',
                [],
                '1.6.2'
            );
            // Cropper.js JS
            wp_enqueue_script(
                'cropperjs',
                'https://cdn.jsdelivr.net/npm/cropperjs@1.6.2/dist/cropper.min.js',
                [],
                '1.6.2',
                true
            );
        }

        // Enqueue frontend JS (only if jQuery is available)
        if (file_exists($js_path)) {
            wp_enqueue_script('jquery');
            $deps = ['jquery'];
            if (function_exists('is_account_page') && is_account_page() && 
                function_exists('is_wc_endpoint_url') && is_wc_endpoint_url('edit-account') &&
                function_exists('dokan_is_user_seller') && dokan_is_user_seller(get_current_user_id())) {
                $deps[] = 'cropperjs';
            }
            wp_enqueue_script(
                'phlex-frontend',
                get_stylesheet_directory_uri() . '/js/frontend.js',
                $deps,
                file_exists($js_path) ? filemtime($js_path) : PHLEX_THEME_VERSION,
                true
            );

            // Localize script with AJAX data for sell-again functionality
            wp_localize_script('phlex-frontend', 'sell_again_params', [
                'ajax_url' => admin_url('admin-ajax.php'),
                'nonce'    => wp_create_nonce('sell-again-nonce'),
            ]);

            // Localize script with AJAX data for resell items
            wp_localize_script('phlex-frontend', 'phlexAjax', [
                'ajaxurl' => admin_url('admin-ajax.php'),
            ]);
        }
    }

    /**
     * Add footer scripts.
     *
     * @return void
     */
    public function add_footer_scripts(): void
    {
        // All footer scripts are now consolidated in frontend.js
        // No inline code needed - assets are enqueued via Scripts_Handler::enqueue_frontend_assets()
        
        // Localize script with migration URL for account page scripts
        if (function_exists('is_account_page') && is_account_page()) {
            $migration_url = esc_url(home_url('/my-account/account-migration/'));
            wp_localize_script('phlex-frontend', 'phlexFrontendParams', [
                'migration_url' => $migration_url,
            ]);
        }
    }
}



