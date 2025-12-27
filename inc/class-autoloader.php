<?php
/**
 * PSR-4 Autoloader for Phlex Theme Classes
 *
 * Handles automatic loading of class files based on namespace.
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
 * Class Autoloader
 *
 * Implements PSR-4 autoloading for the theme's class files.
 *
 * @since 1.0.0
 */
final class Autoloader
{
    /**
     * Namespace prefix for theme classes.
     */
    private const NAMESPACE_PREFIX = 'Phlex_Theme\\';

    /**
     * Base directory for class files.
     */
    private string $base_dir;

    /**
     * Singleton instance.
     */
    private static ?self $instance = null;

    /**
     * Private constructor to enforce singleton pattern.
     */
    private function __construct()
    {
        $this->base_dir = get_stylesheet_directory() . '/inc/';
    }

    /**
     * Get singleton instance.
     *
     * @return self The autoloader instance.
     */
    public static function get_instance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Register the autoloader with SPL.
     *
     * @return void
     */
    public function register(): void
    {
        spl_autoload_register([$this, 'autoload']);
    }

    /**
     * Autoload callback function.
     *
     * Converts namespace to file path and includes the class file.
     *
     * @param string $class The fully-qualified class name.
     * @return void
     */
    public function autoload(string $class): void
    {
        // Check if class uses our namespace prefix.
        if (!str_starts_with($class, self::NAMESPACE_PREFIX)) {
            return;
        }

        // Get the relative class name (e.g., "Theme_Setup" from "Phlex_Theme\Theme_Setup").
        $relative_class = substr($class, strlen(self::NAMESPACE_PREFIX));

        // Convert class name to file name:
        // 1. Replace underscores with hyphens (Theme_Setup -> Theme-Setup)
        // 2. Convert CamelCase to kebab-case (ThemeSetup -> theme-setup)
        // 3. Make lowercase
        $class_name = str_replace('_', '-', $relative_class);
        $class_name = preg_replace('/([a-z])([A-Z])/', '$1-$2', $class_name);
        $class_name = strtolower($class_name);

        // Build file path: class-{class-name}.php
        $file_name = 'class-' . $class_name . '.php';
        $file = $this->base_dir . str_replace('\\', '/', $file_name);

        // Include the file if it exists.
        if (file_exists($file)) {
            require_once $file;
        }
    }
}

// Initialize and register the autoloader.
Autoloader::get_instance()->register();
