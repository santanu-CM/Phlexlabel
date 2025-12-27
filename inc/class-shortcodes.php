<?php
/**
 * Shortcodes Class
 *
 * Registers and handles all custom shortcodes for the theme including
 * vendor displays, product grids, social profiles, and various widgets.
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
 * Class Shortcodes
 *
 * Manages all shortcode registrations and rendering for the theme.
 *
 * @since 1.0.0
 */
final class Shortcodes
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
        $this->register_shortcodes();
    }

    /**
     * Get singleton instance.
     *
     * @return self The Shortcodes instance.
     */
    public static function get_instance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Register all shortcodes.
     *
     * @return void
     */
    private function register_shortcodes(): void
    {
        add_shortcode('custom_message', [$this, 'render_custom_message']);
        add_shortcode('filter-buttons', [$this, 'render_filter_buttons']);
        add_shortcode('login_register', [$this, 'render_login_register']);
        add_shortcode('resell_products_grid', [$this, 'render_resell_products_grid']);
        add_shortcode('dokan_vendor_bio', [$this, 'render_vendor_bio']);
        add_shortcode('dokan_vendor_bio_single', [$this, 'render_vendor_bio_single']);
        add_shortcode('vendor_store_link', [$this, 'render_vendor_store_link']);
        add_shortcode('user_vendor_status', [$this, 'render_vendor_status']);
        add_shortcode('vendor_verified_badge', [$this, 'render_verified_badge']);
        add_shortcode('social_profiles', [$this, 'render_social_profiles']);
        add_shortcode('vendor_author_name', [$this, 'render_vendor_author_name']);
        add_shortcode('display_custom_fields', [$this, 'render_custom_fields']);
        add_shortcode('audio_video_upload', [$this, 'render_audio_video_upload']);
        add_shortcode('display_uploads', [$this, 'render_uploaded_files']);
        add_shortcode('vendor_website_form', [$this, 'render_vendor_website_form']);
        add_shortcode('display_vendor_websites', [$this, 'render_vendor_websites']);
        add_shortcode('social_verification_form', [$this, 'render_social_verification_form']);
        add_shortcode('dokan_vendor_products', [$this, 'render_dokan_vendor_products']);
        add_shortcode('profile_edit_btn', [$this, 'render_profile_edit_button']);
        add_shortcode('item_number', [$this, 'render_item_number']);
    }

    /**
     * Render custom message for logged-in users.
     *
     * @param array<string, mixed> $atts Shortcode attributes.
     * @return string Rendered HTML.
     */
    public function render_custom_message(array $atts = []): string
    {
        if (!is_user_logged_in()) {
            return '';
        }

        $current_user = wp_get_current_user();

        if (in_array('vendor', $current_user->roles, true)) {
            return '';
        }

        return '';
    }

    /**
     * Render vendor filter buttons.
     *
     * @param array<string, mixed> $atts Shortcode attributes.
     * @return string Rendered HTML.
     */
    public function render_filter_buttons(array $atts = []): string
    {
        ob_start();
        ?>
        <div id="vendor-filters">
            <button class="filter-button active" data-filter="all">
                <?php esc_html_e('All Vendors', 'phlex-theme'); ?>
            </button>
            <button class="filter-button" data-filter="verified">
                <?php esc_html_e('Verified Only', 'phlex-theme'); ?>
            </button>
            <button class="filter-button" data-filter="unverified">
                <?php esc_html_e('Unverified Only', 'phlex-theme'); ?>
            </button>
            <button class="filter-button" data-filter="alphabetical">
                <?php esc_html_e('Sort A-Z', 'phlex-theme'); ?>
            </button>
            <button class="filter-button" data-filter="reverse">
                <?php esc_html_e('Sort Z-A', 'phlex-theme'); ?>
            </button>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Render login/register or user profile dropdown.
     *
     * @param array<string, mixed> $atts Shortcode attributes.
     * @return string Rendered HTML.
     */
    public function render_login_register(array $atts = []): string
    {
        if (!is_user_logged_in()) {
            return '<div class="guest-links">
                <a href="/dashboard">' . esc_html__('Login', 'phlex-theme') . '</a>
                <a href="/register">' . esc_html__('Register', 'phlex-theme') . '</a>
            </div>';
        }

        $current_user  = wp_get_current_user();
        $avatar        = get_avatar_url($current_user->ID);
        $avatar_html   = $avatar ? '<img src="' . esc_url($avatar) . '" alt="' . esc_attr__('Profile Image', 'phlex-theme') . '" class="user-avatar" />' : '';
        $logout_url    = wp_logout_url(home_url('/'));
        $verified_icon = '';
        $store_url     = home_url('/my-account/');
        $store_name    = $current_user->display_name;

        if (function_exists('dokan_is_user_seller') && dokan_is_user_seller($current_user->ID)) {
            $store_info = dokan_get_store_info($current_user->ID);
            $store_name = !empty($store_info['store_name']) ? $store_info['store_name'] : $current_user->display_name;
            $store_url  = dokan_get_store_url($current_user->ID);

            $is_verified = get_user_meta($current_user->ID, 'dokan_verification_status', true);
            if ($is_verified === 'approved') {
                $verified_icon = '<i class="fas fa-check-circle verified-icon"></i>';
            }
        }

        ob_start();
        ?>
        <div class="user-profile-dropdown">
            <button class="dropdown-toggle" aria-expanded="false">
                <?php echo wp_kses_post($avatar_html); ?>
                <span class="user-name"><?php echo esc_html($store_name) . wp_kses_post($verified_icon); ?></span>
                <i class="dropdown-arrow fas fa-chevron-down"></i>
            </button>
            <ul class="dropdown-menu">
                <li><a href="<?php echo esc_url($store_url); ?>"><i class="fas fa-user"></i> <?php esc_html_e('My Profile', 'phlex-theme'); ?></a></li>
                <li><a href="<?php echo esc_url(home_url('/dashboard/settings/store')); ?>"><i class="fas fa-gear"></i> <?php esc_html_e('Settings', 'phlex-theme'); ?></a></li>
                <li><a href="<?php echo esc_url($logout_url); ?>"><i class="fas fa-sign-out-alt"></i> <?php esc_html_e('Logout', 'phlex-theme'); ?></a></li>
            </ul>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Render resell products grid.
     *
     * @param array<string, mixed> $atts Shortcode attributes.
     * @return string Rendered HTML.
     */
    public function render_resell_products_grid(array $atts = []): string
    {
        $atts = shortcode_atts(['limit' => 30], $atts, 'resell_products_grid');

        $args = [
            'post_type'      => 'product',
            'posts_per_page' => (int) $atts['limit'],
            'meta_query'     => [
                [
                    'key'     => '_is_resold_product',
                    'value'   => 'yes',
                    'compare' => '=',
                ],
            ],
        ];

        $query = new \WP_Query($args);

        ob_start();

        if ($query->have_posts()) {
            echo '<ul class="products elementor-grid columns-4">';

            while ($query->have_posts()) {
                $query->the_post();
                global $product;

                $product_id    = get_the_ID();
                $product_link  = get_permalink($product_id);
                $product_title = get_the_title();
                $product_price = $product->get_price_html();
                $product_img   = has_post_thumbnail($product_id)
                    ? get_the_post_thumbnail($product_id, 'woocommerce_thumbnail')
                    : wc_placeholder_img('woocommerce_thumbnail');
                ?>
                <li class="product type-product">
                    <a href="<?php echo esc_url($product_link); ?>" class="woocommerce-LoopProduct-link">
                        <?php echo wp_kses_post($product_img); ?>
                        <h2 class="woocommerce-loop-product__title" style="color:#ebcc92;">
                            <?php echo esc_html($product_title); ?>
                        </h2>
                        <span class="price"><?php echo wp_kses_post($product_price); ?></span>
                    </a>
                    <a href="<?php echo esc_url($product_link); ?>" class="button explore-now">
                        <?php esc_html_e('Explore Now', 'phlex-theme'); ?>
                    </a>
                    <a href="<?php echo esc_url($product_link); ?>" class="button product_type_simple resell-read-more">
                        <?php esc_html_e('Read More', 'phlex-theme'); ?>
                    </a>
                    <br>
                    <?php echo do_shortcode('<p class="current-vendor-name">By: [vendor_author_name product_id="' . $product_id . '"]</p>'); ?>
                </li>
                <?php
            }

            echo '</ul>';
        } else {
            echo '<p>' . esc_html__('No products found.', 'phlex-theme') . '</p>';
        }

        wp_reset_postdata();

        return ob_get_clean();
    }

    /**
     * Render vendor biography.
     *
     * @param array<string, mixed> $atts Shortcode attributes.
     * @return string Rendered HTML.
     */
    public function render_vendor_bio(array $atts = []): string
    {
        if (!function_exists('dokan')) {
            return '';
        }

        $vendor     = dokan()->vendor->get(get_query_var('author'));
        $store_info = $vendor->get_shop_info();

        if (empty($store_info['vendor_biography'])) {
            return '';
        }

        return wp_kses_post(apply_filters('the_content', $store_info['vendor_biography']));
    }

    /**
     * Render vendor biography on single product page.
     *
     * @param array<string, mixed> $atts Shortcode attributes.
     * @return string Rendered HTML.
     */
    public function render_vendor_bio_single(array $atts = []): string
    {
        global $product;

        if (!$product instanceof \WC_Product || !function_exists('dokan')) {
            return '';
        }

        $seller     = (int) get_post_field('post_author', $product->get_id());
        $vendor     = dokan()->vendor->get($seller);
        $store_info = dokan_get_store_info($seller);

        if (empty($store_info['vendor_biography'])) {
            return '';
        }

        return sprintf(
            '<span class="details">%s</span>',
            wp_kses_post($vendor->get_vendor_biography())
        );
    }

    /**
     * Render vendor store link.
     *
     * @param array<string, mixed> $atts Shortcode attributes.
     * @return string Rendered HTML.
     */
    public function render_vendor_store_link(array $atts = []): string
    {
        $atts       = shortcode_atts(['product_id' => get_the_ID()], $atts, 'vendor_store_link');
        $product_id = (int) $atts['product_id'];
        $vendor_id  = (int) get_post_field('post_author', $product_id);

        $author_name = get_the_author_meta('display_name', $vendor_id);

        if (function_exists('dokan_is_user_seller') && dokan_is_user_seller($vendor_id)) {
            return sprintf(
                '<p class="current-seller">%s [vendor_author_name product_id="%d"]</p>',
                esc_html__('Owned by;', 'phlex-theme'),
                $product_id
            );
        }

        return sprintf(
            '<p class="current-seller">%s %s</p>',
            esc_html__('Owned by;', 'phlex-theme'),
            esc_html($author_name)
        );
    }

    /**
     * Render current user vendor status.
     *
     * @param array<string, mixed> $atts Shortcode attributes.
     * @return string Rendered HTML.
     */
    public function render_vendor_status(array $atts = []): string
    {
        if (!class_exists('WooCommerce')) {
            return esc_html__('WooCommerce is not active', 'phlex-theme');
        }

        $current_user = wp_get_current_user();

        if (!$current_user instanceof \WP_User || $current_user->ID === 0) {
            return esc_html__('No user is currently logged in', 'phlex-theme');
        }

        if (in_array('vendor', (array) $current_user->roles, true)) {
            $vendor_data = get_user_meta($current_user->ID, 'pv_shop_name', true);

            if (!empty($vendor_data)) {
                return sprintf(
                    /* translators: %s: vendor store name */
                    esc_html__('Current vendor: %s', 'phlex-theme'),
                    esc_html($vendor_data)
                );
            }

            return sprintf(
                /* translators: %s: username */
                esc_html__('Vendor name not set for %s', 'phlex-theme'),
                esc_html($current_user->user_login)
            );
        }

        return sprintf(
            /* translators: %s: username */
            esc_html__('%s is not a vendor', 'phlex-theme'),
            esc_html($current_user->user_login)
        );
    }

    /**
     * Render verified badge for vendor.
     *
     * @param array<string, mixed> $atts Shortcode attributes.
     * @return string Rendered HTML.
     */
    public function render_verified_badge(array $atts = []): string
    {
        $vendor_id   = get_user_by('slug', get_query_var('author_name'))?->ID ?? null;
        $is_verified = get_user_meta($vendor_id, 'dokan_verification_status', true);

        if ($is_verified !== 'approved') {
            return '';
        }

        return '<div class="tips verified-badge" title="' . esc_attr__('Verified', 'phlex-theme') . '" data-original-title="' . esc_attr__('Verified', 'phlex-theme') . '">
            <i class="fas fa-check-circle"></i>
        </div>';
    }

    /**
     * Render social profiles icons.
     *
     * @param array<string, mixed> $atts Shortcode attributes.
     * @return string Rendered HTML.
     */
    public function render_social_profiles(array $atts = []): string
    {
        $vendor_id = get_current_user_id();

        if (function_exists('dokan_is_store_page') && dokan_is_store_page()) {
            $store_user = dokan()->vendor->get(get_query_var('author'));
            $vendor_id  = $store_user->get_id();
        }

        $social_networks = [
            'facebook'   => ['label' => __('Facebook', 'phlex-theme'), 'icon' => 'fab fa-facebook'],
            'instagram'  => ['label' => __('Instagram', 'phlex-theme'), 'icon' => 'fab fa-instagram'],
            'tiktok'     => ['label' => __('TikTok', 'phlex-theme'), 'icon' => 'fab fa-tiktok'],
            'x'          => ['label' => __('X', 'phlex-theme'), 'icon' => 'fab fa-x'],
            'soundcloud' => ['label' => __('Sound Cloud', 'phlex-theme'), 'icon' => 'fa fa-soundcloud'],
            'spotify'    => ['label' => __('Spotify', 'phlex-theme'), 'icon' => 'fab fa-spotify'],
            'website'    => ['label' => __('Website', 'phlex-theme'), 'icon' => 'fa fa-globe'],
        ];

        ob_start();
        ?>
        <h5 class="social-profiles-title"><?php esc_html_e('Social Profiles', 'phlex-theme'); ?></h5>
        <div class="social-profiles">
            <?php
            $has_links = false;
            foreach ($social_networks as $network => $info) {
                $url = get_user_meta($vendor_id, 'social_' . $network, true);
                if ($url && is_string($url) && !empty($url)) {
                    $has_links = true;
                    printf(
                        '<a href="%s" target="_blank" rel="noopener noreferrer" title="%s"><i class="%s"></i></a>',
                        esc_url($url),
                        esc_attr($info['label']),
                        esc_attr($info['icon'])
                    );
                }
            }

            if (!$has_links) {
                echo '<p class="no-social-links" style="color: #eee; width: 100%; text-align: left;">';
                esc_html_e('No social profiles available', 'phlex-theme');
                echo '</p>';
            }
            ?>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Render vendor author name with avatar.
     *
     * @param array<string, mixed> $atts Shortcode attributes.
     * @return string Rendered HTML.
     */
    public function render_vendor_author_name(array $atts = []): string
    {
        $atts       = shortcode_atts(['product_id' => null], $atts, 'vendor_author_name');
        $product_id = $atts['product_id'];

        if (!$product_id) {
            global $post;
            if (isset($post) && $post->post_type === 'product') {
                $product_id = $post->ID;
            } else {
                return esc_html__('No product found.', 'phlex-theme');
            }
        }

        $vendor_id   = (int) get_post_field('post_author', $product_id);
        $vendor_name = get_the_author_meta('display_name', $vendor_id);
        $store_info  = function_exists('dokan_get_store_info') ? dokan_get_store_info($vendor_id) : [];
        $store_name  = $store_info['store_name'] ?? '';

        if (!$vendor_name) {
            return esc_html__('No vendor found.', 'phlex-theme');
        }

        $store_url = function_exists('dokan_get_store_url') ? dokan_get_store_url($vendor_id) : '#';
        $avatar    = get_avatar($vendor_id, 50);

        return sprintf(
            '<a class="avatar-with-name" href="%s">%s %s</a>',
            esc_url($store_url),
            wp_kses_post($avatar),
            esc_html($store_name)
        );
    }

    /**
     * Render custom product fields.
     *
     * @param array<string, mixed> $atts Shortcode attributes.
     * @return string Rendered HTML.
     */
    public function render_custom_fields(array $atts = []): string
    {
        global $product;

        if (!$product instanceof \WC_Product || !is_product()) {
            return '';
        }

        $checkbox_1      = $product->get_meta('_custom_checkbox_1', true);
        $checkbox_2      = $product->get_meta('_custom_checkbox_2', true);
        $color_condition = $product->get_meta('_color_condition', true);

        if ($checkbox_1 !== 'yes' && $checkbox_2 !== 'yes' && empty($color_condition)) {
            return '';
        }

        ob_start();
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

        return ob_get_clean();
    }

    /**
     * Render audio/video upload form.
     *
     * @param array<string, mixed> $atts Shortcode attributes.
     * @return string Rendered HTML.
     */
    public function render_audio_video_upload(array $atts = []): string
    {
        $user_id        = get_current_user_id();
        $uploaded_files = get_user_meta($user_id, 'uploaded_files', true);

        if (!is_array($uploaded_files)) {
            $uploaded_files = [];
        }

        $audio_files = array_filter($uploaded_files, fn($file) => $file['type'] === 'audio');
        $video_files = array_filter($uploaded_files, fn($file) => $file['type'] === 'video');

        $audio_count = count($audio_files);
        $video_count = count($video_files);

        ob_start();
        ?>
        <form class="upload-a-v-files" action="" method="post" enctype="multipart/form-data">
            <h4><?php esc_html_e('Upload Sound or Music', 'phlex-theme'); ?></h4>
            <?php for ($i = 0; $i < max(1, $audio_count + 1); $i++) : ?>
                <div class="file-upload">
                    <input type="file" name="audio_upload[]" accept="audio/*" id="audio_upload_<?php echo esc_attr($i); ?>">
                    <label for="audio_upload_<?php echo esc_attr($i); ?>" class="upload-btn">
                        <?php if ($i < $audio_count) : ?>
                            <i class="fas fa-volume-up"></i> <?php esc_html_e('Uploaded Audio', 'phlex-theme'); ?>
                        <?php else : ?>
                            <i class="fa-duotone fa-thin fa-plus"></i> <?php esc_html_e('Upload Audio', 'phlex-theme'); ?>
                        <?php endif; ?>
                    </label>
                </div>
            <?php endfor; ?>

            <h4><?php esc_html_e('Upload Video', 'phlex-theme'); ?></h4>
            <?php for ($i = 0; $i < max(1, $video_count + 1); $i++) : ?>
                <div class="file-upload">
                    <input type="file" name="video_upload[]" accept="video/*" id="video_upload_<?php echo esc_attr($i); ?>">
                    <label for="video_upload_<?php echo esc_attr($i); ?>" class="upload-btn">
                        <?php if ($i < $video_count) : ?>
                            <i class="fas fa-video"></i> <?php esc_html_e('Uploaded Video', 'phlex-theme'); ?>
                        <?php else : ?>
                            <i class="fa-duotone fa-thin fa-plus"></i> <?php esc_html_e('Upload Video', 'phlex-theme'); ?>
                        <?php endif; ?>
                    </label>
                </div>
            <?php endfor; ?>

            <hr>
            <div class="save-btn">
                <input type="submit" name="submit_upload" value="<?php esc_attr_e('Save', 'phlex-theme'); ?>" 
                       class="social-profiles-button" style="color:#111;">
            </div>
        </form>
        <br>
        <?php

        $this->handle_file_upload($user_id);

        return ob_get_clean();
    }

    /**
     * Handle file upload processing.
     *
     * @param int $user_id The user ID.
     * @return void
     */
    private function handle_file_upload(int $user_id): void
    {
        // phpcs:ignore WordPress.Security.NonceVerification.Missing
        if (!isset($_POST['submit_upload'])) {
            return;
        }

        $uploaded_files = get_user_meta($user_id, 'uploaded_files', true);
        if (!is_array($uploaded_files)) {
            $uploaded_files = [];
        }

        $upload_dir = wp_upload_dir();

        // phpcs:ignore WordPress.Security.NonceVerification.Missing
        if (isset($_FILES['audio_upload'])) {
            foreach ($_FILES['audio_upload']['name'] as $key => $file_name) {
                $file_tmp = $_FILES['audio_upload']['tmp_name'][$key];
                if ($file_name) {
                    $destination = $upload_dir['path'] . '/' . sanitize_file_name($file_name);
                    if (move_uploaded_file($file_tmp, $destination)) {
                        $file_url         = $upload_dir['url'] . '/' . sanitize_file_name($file_name);
                        $uploaded_files[] = ['type' => 'audio', 'url' => $file_url];
                    }
                }
            }
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Missing
        if (isset($_FILES['video_upload'])) {
            foreach ($_FILES['video_upload']['name'] as $key => $file_name) {
                $file_tmp = $_FILES['video_upload']['tmp_name'][$key];
                if ($file_name) {
                    $destination = $upload_dir['path'] . '/' . sanitize_file_name($file_name);
                    if (move_uploaded_file($file_tmp, $destination)) {
                        $file_url         = $upload_dir['url'] . '/' . sanitize_file_name($file_name);
                        $uploaded_files[] = ['type' => 'video', 'url' => $file_url];
                    }
                }
            }
        }

        update_user_meta($user_id, 'uploaded_files', $uploaded_files);
        echo '<p>' . esc_html__('Files uploaded successfully!', 'phlex-theme') . '</p>';
    }

    /**
     * Render uploaded files display.
     *
     * @param array<string, mixed> $atts Shortcode attributes.
     * @return string Rendered HTML.
     */
    public function render_uploaded_files(array $atts = []): string
    {
        $vendor_id = get_current_user_id();

        if (function_exists('dokan_is_store_page') && dokan_is_store_page()) {
            $store_user = dokan()->vendor->get(get_query_var('author'));
            $vendor_id  = $store_user->get_id();
        }

        $uploaded_files = get_user_meta($vendor_id, 'uploaded_files', true);

        if (!is_array($uploaded_files) || empty($uploaded_files)) {
            return '<p style="color: #eee;">' . esc_html__('No Audio/Video file uploaded yet.', 'phlex-theme') . '</p>';
        }

        $current_user_id = get_current_user_id();
        $is_vendor       = function_exists('dokan_is_user_seller')
            && dokan_is_user_seller($current_user_id)
            && $current_user_id === $vendor_id;

        ob_start();
        echo "<div class='av-file-row'>";

        foreach ($uploaded_files as $file) {
            $media_id = 'media-' . md5($file['url']);
            echo "<div class='av-file-column'>";

            $icon_class = $file['type'] === 'audio' ? 'fa-music' : 'fa-video';
            printf(
                "<i class='av-icon fas %s' data-media-id='%s' data-media-type='%s' data-media-url='%s'></i>",
                esc_attr($icon_class),
                esc_attr($media_id),
                esc_attr($file['type']),
                esc_url($file['url'])
            );

            printf(
                "<div id='%s-lightbox' class='av-lightbox'><div class='av-lightbox-content'></div></div>",
                esc_attr($media_id)
            );

            if ($is_vendor) {
                ?>
                <form method="post">
                    <input type="hidden" name="delete_file" value="<?php echo esc_url($file['url']); ?>">
                    <input type="submit" value="<?php esc_attr_e('Delete File', 'phlex-theme'); ?>" 
                           class="av-del-btn dokan-btn dokan-btn-danger dokan-btn-theme">
                </form>
                <?php
            }

            echo "</div>";
        }

        echo "</div>";

        return ob_get_clean();
    }

    /**
     * Render vendor website form.
     *
     * @param array<string, mixed> $atts Shortcode attributes.
     * @return string Rendered HTML.
     */
    public function render_vendor_website_form(array $atts = []): string
    {
        if (!is_user_logged_in()) {
            return '<p>' . esc_html__('You need to be logged in to add or edit websites.', 'phlex-theme') . '</p>';
        }

        $user_id         = get_current_user_id();
        $vendor_websites = get_user_meta($user_id, 'vendor_websites', true);

        if (!is_array($vendor_websites)) {
            $vendor_websites = [];
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Missing
        if (isset($_POST['submit_websites'])) {
            // phpcs:ignore WordPress.Security.NonceVerification.Missing
            $new_websites    = array_filter(array_map('sanitize_text_field', $_POST['websites'] ?? []));
            $vendor_websites = $new_websites;
            update_user_meta($user_id, 'vendor_websites', $new_websites);
            echo '<p>' . esc_html__('Websites updated successfully!', 'phlex-theme') . '</p>';
        }

        ob_start();
        ?>
        <form method="post">
            <h3><?php esc_html_e('Add or Edit Websites', 'phlex-theme'); ?></h3>
            <div id="website-fields">
                <?php if (!empty($vendor_websites)) : ?>
                    <?php foreach ($vendor_websites as $index => $website) : ?>
                        <div class="website-field">
                            <label for="website_<?php echo esc_attr($index); ?>">
                                <?php esc_html_e('Seller Website Link', 'phlex-theme'); ?>
                            </label>
                            <input type="text" name="websites[]" value="<?php echo esc_attr($website); ?>" 
                                   placeholder="<?php esc_attr_e('Enter website URL', 'phlex-theme'); ?>">
                        </div>
                    <?php endforeach; ?>
                <?php else : ?>
                    <div class="website-field">
                        <label for="website_0"><?php esc_html_e('Website 1:', 'phlex-theme'); ?></label>
                        <input type="text" name="websites[]" placeholder="<?php esc_attr_e('Enter website URL', 'phlex-theme'); ?>">
                    </div>
                <?php endif; ?>
            </div>
            <br>
            <input type="submit" name="submit_websites" value="<?php esc_attr_e('Save Websites', 'phlex-theme'); ?>" 
                   class="dokan-btn dokan-btn-danger dokan-btn-theme">
        </form>
        <?php
        return ob_get_clean();
    }

    /**
     * Render vendor websites display.
     *
     * @param array<string, mixed> $atts Shortcode attributes.
     * @return string Rendered HTML.
     */
    public function render_vendor_websites(array $atts = []): string
    {
        $output = '<h3 style="color: #eee;">' . esc_html__('Seller Websites', 'phlex-theme') . '</h3>';

        if (!function_exists('dokan_is_store_page') || !dokan_is_store_page()) {
            return $output . '<p>' . esc_html__("Please visit a vendor's profile to see their websites.", 'phlex-theme') . '</p>';
        }

        $store_user      = dokan()->vendor->get(get_query_var('author'));
        $vendor_id       = $store_user->get_id();
        $vendor_websites = get_user_meta($vendor_id, 'vendor_websites', true);

        if (is_array($vendor_websites) && !empty($vendor_websites)) {
            $output .= "<ul class='seller-web-links'>";
            foreach ($vendor_websites as $website) {
                $output .= sprintf(
                    '<li><a href="%s" target="_blank">%s</a></li>',
                    esc_url($website),
                    esc_html($website)
                );
            }
            $output .= "</ul>";
        } else {
            $output .= '<p style="color: #eee;">' . esc_html__('This Seller has not added any websites.', 'phlex-theme') . '</p>';
        }

        return $output;
    }

    /**
     * Render social verification form.
     *
     * @param array<string, mixed> $atts Shortcode attributes.
     * @return string Rendered HTML.
     */
    public function render_social_verification_form(array $atts = []): string
    {
        if (function_exists('dokan_get_current_user_type') && dokan_get_current_user_type() !== 'seller') {
            return '<p>' . esc_html__('You must be a vendor to verify social media.', 'phlex-theme') . '</p>';
        }

        $user_id = get_current_user_id();

        ob_start();
        ?>
        <div class="social-verification-form">
            <h3><?php esc_html_e('Social Verifications', 'phlex-theme'); ?></h3>
            <form action="" method="POST" id="social-verification-form">
                <?php wp_nonce_field('social_verification_nonce', 'social_verification_nonce_field'); ?>
                <p>
                    <label for="facebook_url"><?php esc_html_e('Facebook URL', 'phlex-theme'); ?></label>
                    <input type="url" id="facebook_url" name="facebook_url" 
                           value="<?php echo esc_url(get_user_meta($user_id, '_facebook_url', true)); ?>" />
                </p>
                <p>
                    <label for="instagram_url"><?php esc_html_e('Instagram URL', 'phlex-theme'); ?></label>
                    <input type="url" id="instagram_url" name="instagram_url" 
                           value="<?php echo esc_url(get_user_meta($user_id, '_instagram_url', true)); ?>" />
                </p>
                <p class="form-note"><?php esc_html_e('Please provide at least one social media URL', 'phlex-theme'); ?></p>
                <p>
                    <button type="submit" name="submit_social_verification" class="dokan-alert-info">
                        <?php esc_html_e('Submit Social Verification', 'phlex-theme'); ?>
                    </button>
                </p>
            </form>
        </div>
        <?php

        $this->handle_social_verification_submission($user_id);

        return ob_get_clean();
    }

    /**
     * Handle social verification form submission.
     *
     * @param int $user_id The user ID.
     * @return void
     */
    private function handle_social_verification_submission(int $user_id): void
    {
        // phpcs:ignore WordPress.Security.NonceVerification.Missing
        if (!isset($_POST['submit_social_verification'])) {
            return;
        }

        if (!isset($_POST['social_verification_nonce_field']) ||
            !wp_verify_nonce(
                sanitize_text_field(wp_unslash($_POST['social_verification_nonce_field'])),
                'social_verification_nonce'
            )) {
            echo '<p>' . esc_html__('Security check failed. Please try again.', 'phlex-theme') . '</p>';
            return;
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Missing
        if (empty($_POST['facebook_url']) && empty($_POST['instagram_url'])) {
            echo '<p class="error">' . esc_html__('Please provide at least one social media URL', 'phlex-theme') . '</p>';
            return;
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Missing
        update_user_meta($user_id, '_facebook_url', sanitize_text_field(wp_unslash($_POST['facebook_url'] ?? '')));
        // phpcs:ignore WordPress.Security.NonceVerification.Missing
        update_user_meta($user_id, '_instagram_url', sanitize_text_field(wp_unslash($_POST['instagram_url'] ?? '')));

        echo '<p>' . esc_html__('Your social verification has been submitted for review.', 'phlex-theme') . '</p>';
    }

    /**
     * Render Dokan vendor products.
     *
     * @param array<string, mixed> $atts Shortcode attributes.
     * @return string Rendered HTML.
     */
    public function render_dokan_vendor_products(array $atts = []): string
    {
        $current_path = trim(wp_parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?? '', '/');
        $parts        = explode('/', $current_path);
        $vendor_slug  = end($parts);

        $vendor_user = get_user_by('slug', $vendor_slug);

        if (!$vendor_user || !function_exists('dokan_is_user_seller') || !dokan_is_user_seller($vendor_user->ID)) {
            return '<p>' . esc_html__('Vendor not found or is not a seller.', 'phlex-theme') . '</p>';
        }

        $is_own_profile = get_current_user_id() === $vendor_user->ID;

        ob_start();

        if ($is_own_profile) {
            $this->render_vendor_product_list($vendor_user->ID, 'pending', '', $is_own_profile);
            $this->render_vendor_product_list($vendor_user->ID, 'publish', __('Resell Products', 'phlex-theme'), $is_own_profile);
        } else {
            $this->render_vendor_product_list($vendor_user->ID, 'pending', '', $is_own_profile);
        }

        return ob_get_clean();
    }

    /**
     * Render vendor product list.
     *
     * @param int    $vendor_id      The vendor ID.
     * @param string $status         Post status to query.
     * @param string $label          Section label.
     * @param bool   $is_own_profile Whether viewing own profile.
     * @return void
     */
    private function render_vendor_product_list(int $vendor_id, string $status, string $label, bool $is_own_profile): void
    {
        $args = [
            'post_type'      => 'product',
            'posts_per_page' => -1,
            'author'         => $vendor_id,
            'post_status'    => $status,
        ];

        $query = new \WP_Query($args);

        if (!$query->have_posts()) {
            echo '<p style="color: white;">' . esc_html__('No items owned.', 'phlex-theme') . '</p>';
            return;
        }

        if ($label !== '') {
            echo '<h3 style="margin-top: 30px; color: white">' . esc_html($label) . '</h3>';
        }

        echo '<div class="vendor-product-list" style="display: flex; flex-wrap: wrap; justify-content: flex-start; gap: 20px">';

        while ($query->have_posts()) {
            $query->the_post();
            global $product;

            $regular_price = $product->get_regular_price();
            $sale_price    = $product->get_sale_price();
            ?>
            <div class="item-card">
                <a href="<?php echo esc_url(get_permalink($product->get_id())); ?>" style="text-decoration: none;">
                    <?php echo wp_kses_post($product->get_image('thumbnail')); ?>
                    <p class="item-name" style="color: white;"><?php echo esc_html($product->get_title()); ?></p>
                </a>
                <div class="item-name-container">
                    <?php if ($sale_price && $sale_price < $regular_price) : ?>
                        <p style="margin: 5px 0; color: white;">
                            <span style="text-decoration: line-through; color: #aaa;">
                                <?php esc_html_e('Original:', 'phlex-theme'); ?> <?php echo wp_kses_post(wc_price($sale_price)); ?>
                            </span><br>
                            <span><?php esc_html_e('Resell:', 'phlex-theme'); ?> <?php echo wp_kses_post(wc_price($regular_price)); ?></span>
                        </p>
                    <?php else : ?>
                        <p style="margin: 5px 0; color: white;">
                            <?php esc_html_e('Price:', 'phlex-theme'); ?> <?php echo wp_kses_post(wc_price($regular_price)); ?>
                        </p>
                    <?php endif; ?>

                    <?php if ($is_own_profile && $status === 'publish') : ?>
                        <form method="post" style="margin-top: 10px;">
                            <input type="hidden" name="remove_product_id" value="<?php echo esc_attr($product->get_id()); ?>">
                            <?php wp_nonce_field('dokan_remove_vendor_product', 'dokan_remove_product_nonce'); ?>
                            <button type="submit" class="item-action" 
                                    onclick="return confirm('<?php esc_attr_e('Are you sure you want to remove this product?', 'phlex-theme'); ?>')">
                                <i class="fa fa-cancel"></i> <?php esc_html_e('Remove', 'phlex-theme'); ?>
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
            <?php
        }

        echo '</div>';
        wp_reset_postdata();
    }

    /**
     * Render profile edit button.
     *
     * @param array<string, mixed> $atts Shortcode attributes.
     * @return string Rendered HTML.
     */
    public function render_profile_edit_button(array $atts = []): string
    {
        if (!function_exists('dokan_is_store_page') || !dokan_is_store_page()) {
            return '';
        }

        if (get_current_user_id() !== (int) get_query_var('author')) {
            return '';
        }

        return sprintf(
            '<a href="%s" class="dokan-edit-button" style="color:white"><i class="fa fa-edit"></i>%s</a>',
            esc_url(home_url('dashboard/settings/store')),
            esc_html__('Edit Store', 'phlex-theme')
        );
    }

    /**
     * Render item number for limited stock products.
     *
     * @param array<string, mixed> $atts Shortcode attributes.
     * @return string Rendered HTML.
     */
    public function render_item_number(array $atts = []): string
    {
        global $product;

        if (!is_product() || !$product instanceof \WC_Product) {
            return '';
        }

        $product_id    = $product->get_id();
        $limited_count = get_post_meta($product_id, 'limited_stock', true);

        if (empty($limited_count) || !$product->managing_stock()) {
            return '';
        }

        $stock_count = $product->get_stock_quantity();
        $sold_count  = max(0, (int) $limited_count - (int) $stock_count);

        return sprintf(
            '<p style="color: white;"><strong>%s</strong> %d/%s</p>',
            esc_html__('Item Number:', 'phlex-theme'),
            $sold_count,
            esc_html($limited_count)
        );
    }
}



