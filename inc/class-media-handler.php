<?php
/**
 * Media Handler Class
 *
 * Handles media upload restrictions including file size limits,
 * upload count limits, image compression, and upload context tracking.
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
 * Class Media_Handler
 *
 * Manages all media upload restrictions and optimizations.
 *
 * @since 1.0.0
 */
final class Media_Handler
{
    /**
     * Maximum file size for general uploads (2MB).
     */
    private const MAX_SIZE_GENERAL = 2 * 1024 * 1024;

    /**
     * Maximum file size for product uploads (1MB).
     */
    private const MAX_SIZE_PRODUCT = 1024 * 1024;

    /**
     * Maximum files for general uploads.
     */
    private const MAX_FILES_GENERAL = 2;

    /**
     * Maximum files for product uploads.
     */
    private const MAX_FILES_PRODUCT = 4;

    /**
     * Maximum image dimension.
     */
    private const MAX_IMAGE_DIMENSION = 1200;

    /**
     * Image compression quality.
     */
    private const COMPRESSION_QUALITY = 80;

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
     * @return self The Media_Handler instance.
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
        add_filter('wp_handle_upload_prefilter', [$this, 'restrict_upload']);
        add_filter('wp_handle_upload', [$this, 'compress_image']);
        add_action('add_attachment', [$this, 'mark_upload_context']);
    }

    /**
     * Restrict upload based on size and count limits.
     *
     * @param array<string, mixed> $file The file data.
     * @return array<string, mixed> Modified file data with potential error.
     */
    public function restrict_upload(array $file): array
    {
        $user_id = get_current_user_id();

        if (!$user_id) {
            $file['error'] = __('You must be logged in to upload files.', 'phlex-theme');
            return $file;
        }

        // Allow unlimited uploads for administrators.
        if (current_user_can('administrator')) {
            return $file;
        }

        // Check if this is a vendor profile image upload (banner or gravatar)
        $is_vendor_profile_upload = $this->is_vendor_profile_upload();

        // Skip restrictions for vendor profile images (banner and gravatar)
        if ($is_vendor_profile_upload) {
            // Set transient flag for compress_image hook to skip compression
            $upload_id = 'vendor_profile_' . time() . '_' . wp_generate_password(8, false);
            set_transient($upload_id, true, 60); // Expires in 60 seconds
            $file['vendor_profile_upload'] = $upload_id;
            return $file;
        }

        $is_product_upload = $this->is_product_upload();
        $max_size          = $is_product_upload ? self::MAX_SIZE_PRODUCT : self::MAX_SIZE_GENERAL;
        $max_files         = $is_product_upload ? self::MAX_FILES_PRODUCT : self::MAX_FILES_GENERAL;
        $context           = $is_product_upload ? __('product images', 'phlex-theme') : __('general uploads', 'phlex-theme');

        // Check file size.
        if ($file['size'] > $max_size) {
            $max_size_mb    = $max_size / (1024 * 1024);
            $file['error']  = sprintf(
                /* translators: 1: upload context, 2: maximum file size in MB */
                __('File size too large. Maximum allowed size for %1$s is %2$sMB.', 'phlex-theme'),
                $context,
                $max_size_mb
            );
            return $file;
        }

        // Check upload count.
        $upload_count = $this->get_user_upload_count($user_id, $is_product_upload);

        if ($upload_count >= $max_files) {
            $file['error'] = sprintf(
                /* translators: 1: maximum files, 2: upload context */
                __('Upload limit reached. You can only upload %1$d files for %2$s. Please delete some files first.', 'phlex-theme'),
                $max_files,
                $context
            );
            return $file;
        }

        return $file;
    }

    /**
     * Check if current upload is for a product.
     *
     * @return bool True if product upload.
     */
    private function is_product_upload(): bool
    {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if (isset($_REQUEST['action']) && $_REQUEST['action'] === 'upload-attachment') {
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            if (isset($_REQUEST['post_id']) && get_post_type((int) $_REQUEST['post_id']) === 'product') {
                return true;
            }
        }

        if (isset($_SERVER['HTTP_REFERER'])) {
            $referer = esc_url_raw(wp_unslash($_SERVER['HTTP_REFERER']));

            if (strpos($referer, 'post_type=product') !== false ||
                strpos($referer, 'dashboard/products') !== false ||
                strpos($referer, 'new-product') !== false) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check if current upload is for vendor profile (banner or gravatar).
     *
     * @return bool True if vendor profile upload.
     */
    private function is_vendor_profile_upload(): bool
    {
        // Check if files are vendor_banner_file or vendor_gravatar_file
        // phpcs:ignore WordPress.Security.NonceVerification.Missing
        if (isset($_FILES['vendor_banner_file']) && $_FILES['vendor_banner_file']['error'] === UPLOAD_ERR_OK) {
            return true;
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Missing
        if (isset($_FILES['vendor_gravatar_file']) && $_FILES['vendor_gravatar_file']['error'] === UPLOAD_ERR_OK) {
            return true;
        }

        // Check if coming from edit-account page
        if (isset($_SERVER['HTTP_REFERER'])) {
            $referer = esc_url_raw(wp_unslash($_SERVER['HTTP_REFERER']));

            // Check if referer is edit-account page and user is a vendor
            if (strpos($referer, 'edit-account') !== false || strpos($referer, 'my-account/edit-account') !== false) {
                if (function_exists('dokan_is_user_seller') && dokan_is_user_seller(get_current_user_id())) {
                    // Check if filename suggests it's a profile image (banner or gravatar)
                    // phpcs:ignore WordPress.Security.NonceVerification.Recommended
                    if (isset($_FILES)) {
                        foreach ($_FILES as $key => $file_data) {
                            if (isset($file_data['name']) && 
                                (strpos($file_data['name'], 'banner') !== false || 
                                 strpos($file_data['name'], 'gravatar') !== false ||
                                 strpos($key, 'banner') !== false ||
                                 strpos($key, 'gravatar') !== false)) {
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
     * Get user upload count.
     *
     * @param int  $user_id           The user ID.
     * @param bool $is_product_upload Whether counting product uploads.
     * @return int Upload count.
     */
    private function get_user_upload_count(int $user_id, bool $is_product_upload): int
    {
        $args = [
            'post_type'      => 'attachment',
            'author'         => $user_id,
            'post_status'    => 'inherit',
            'posts_per_page' => -1,
            'meta_query'     => [],
        ];

        if ($is_product_upload) {
            $args['meta_query'][] = [
                'key'     => '_upload_context',
                'value'   => 'product',
                'compare' => '=',
            ];
        } else {
            $args['meta_query'][] = [
                'relation' => 'OR',
                [
                    'key'     => '_upload_context',
                    'value'   => ['product', 'vendor_profile'],
                    'compare' => 'NOT IN',
                ],
                [
                    'key'     => '_upload_context',
                    'compare' => 'NOT EXISTS',
                ],
            ];
        }

        $uploads = get_posts($args);

        return count($uploads);
    }

    /**
     * Compress uploaded images.
     *
     * @param array<string, mixed> $upload Upload data.
     * @return array<string, mixed> Upload data.
     */
    public function compress_image(array $upload): array
    {
        // Only process images.
        if (!isset($upload['type']) || strpos($upload['type'], 'image/') !== 0) {
            return $upload;
        }

        // Skip compression for administrators.
        if (current_user_can('administrator')) {
            return $upload;
        }

        // Skip compression for vendor profile images (banner and gravatar)
        // These are already processed with WebP conversion and must maintain exact dimensions
        // Check for transient flag set in restrict_upload
        if (isset($upload['vendor_profile_upload'])) {
            $transient_key = $upload['vendor_profile_upload'];
            if (get_transient($transient_key)) {
                delete_transient($transient_key);
                return $upload;
            }
        }
        
        // Also check filename pattern as fallback
        if (isset($upload['file'])) {
            $filename = basename($upload['file']);
            if (strpos($filename, 'banner_') === 0 || strpos($filename, 'gravatar_') === 0) {
                return $upload;
            }
        }

        $file_path = $upload['file'];
        $file_type = $upload['type'];

        if (!file_exists($file_path)) {
            return $upload;
        }

        $image_info = getimagesize($file_path);

        if (!$image_info) {
            return $upload;
        }

        $width  = $image_info[0];
        $height = $image_info[1];

        // Calculate new dimensions.
        if ($width > self::MAX_IMAGE_DIMENSION || $height > self::MAX_IMAGE_DIMENSION) {
            $ratio      = min(self::MAX_IMAGE_DIMENSION / $width, self::MAX_IMAGE_DIMENSION / $height);
            $new_width  = (int) ($width * $ratio);
            $new_height = (int) ($height * $ratio);
        } else {
            $new_width  = $width;
            $new_height = $height;
        }

        // Create image resource.
        $source = $this->create_image_resource($file_path, $file_type);

        if (!$source) {
            return $upload;
        }

        // Create and process new image.
        $destination = imagecreatetruecolor($new_width, $new_height);

        if (!$destination) {
            imagedestroy($source);
            return $upload;
        }

        // Preserve transparency.
        if ($file_type === 'image/png' || $file_type === 'image/gif') {
            imagealphablending($destination, false);
            imagesavealpha($destination, true);
            $transparent = imagecolorallocatealpha($destination, 255, 255, 255, 127);
            imagefilledrectangle($destination, 0, 0, $new_width, $new_height, $transparent);
        }

        // Resize image.
        imagecopyresampled($destination, $source, 0, 0, 0, 0, $new_width, $new_height, $width, $height);

        // Save compressed image.
        $this->save_image($destination, $file_path, $file_type);

        // Clean up.
        imagedestroy($source);
        imagedestroy($destination);

        return $upload;
    }

    /**
     * Create image resource from file.
     *
     * @param string $file_path File path.
     * @param string $file_type MIME type.
     * @return \GdImage|false Image resource or false.
     */
    private function create_image_resource(string $file_path, string $file_type): \GdImage|false
    {
        return match ($file_type) {
            'image/jpeg' => imagecreatefromjpeg($file_path),
            'image/png'  => imagecreatefrompng($file_path),
            'image/gif'  => imagecreatefromgif($file_path),
            default      => false,
        };
    }

    /**
     * Save image resource to file.
     *
     * @param \GdImage $image     Image resource.
     * @param string   $file_path File path.
     * @param string   $file_type MIME type.
     * @return void
     */
    private function save_image(\GdImage $image, string $file_path, string $file_type): void
    {
        match ($file_type) {
            'image/jpeg' => imagejpeg($image, $file_path, self::COMPRESSION_QUALITY),
            'image/png'  => imagepng($image, $file_path, 9),
            'image/gif'  => imagegif($image, $file_path),
            default      => null,
        };
    }

    /**
     * Mark upload with context metadata.
     *
     * @param int $attachment_id The attachment ID.
     * @return void
     */
    public function mark_upload_context(int $attachment_id): void
    {
        // Mark admin uploads.
        if (current_user_can('administrator')) {
            update_post_meta($attachment_id, '_upload_context', 'admin');
            return;
        }

        // Mark vendor profile uploads (banner and gravatar)
        if ($this->is_vendor_profile_upload()) {
            update_post_meta($attachment_id, '_upload_context', 'vendor_profile');
            return;
        }

        $context = $this->is_product_upload() ? 'product' : 'general';
        update_post_meta($attachment_id, '_upload_context', $context);
    }
}



