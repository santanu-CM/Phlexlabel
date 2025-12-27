<?php
/**
 * Theme Setup Class
 *
 * Handles basic theme configuration including parent theme styles,
 * WooCommerce support, and child theme configuration.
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
 * Class Theme_Setup
 *
 * Initializes theme support, enqueues parent styles, and sets up
 * basic theme configuration following WordPress standards.
 *
 * @since 1.0.0
 */
final class Theme_Setup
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
     * @return self The Theme_Setup instance.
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
        add_filter('locale_stylesheet_uri', [$this, 'get_locale_css']);
        add_action('wp_enqueue_scripts', [$this, 'enqueue_child_theme_styles'], 10);
        add_action('after_setup_theme', [$this, 'add_woocommerce_support']);
    }

    /**
     * Get locale-specific CSS URI for RTL support.
     *
     * Provides RTL stylesheet URI when the site is in RTL mode
     * and no locale stylesheet is set.
     *
     * @param string $uri The current stylesheet URI.
     * @return string Modified or original URI.
     */
    public function get_locale_css(string $uri): string
    {
        if (empty($uri) && is_rtl() && file_exists(get_template_directory() . '/rtl.css')) {
            return get_template_directory_uri() . '/rtl.css';
        }
        return $uri;
    }

    /**
     * Enqueue child theme stylesheet.
     *
     * Loads the child theme's style.css with proper dependencies
     * on parent theme stylesheets.
     *
     * @return void
     */
    public function enqueue_child_theme_styles(): void
    {
        $dependencies = [
            'hello-elementor',
            'hello-elementor-theme-style',
            'hello-elementor-header-footer',
        ];

        wp_enqueue_style(
            'chld_thm_cfg_child',
            trailingslashit(get_stylesheet_directory_uri()) . 'style.css',
            $dependencies,
            wp_get_theme()->get('Version')
        );
    }

    /**
     * Add WooCommerce theme support.
     *
     * Enables WooCommerce functionality for the theme.
     *
     * @return void
     */
    public function add_woocommerce_support(): void
    {
        add_theme_support('woocommerce');
    }
}



