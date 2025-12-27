<?php
/**
 * Auction Handler Class
 *
 * Handles auction-related functionality including creating simple products
 * from ended auctions, displaying auction widgets, and managing auction data.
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
 * Class Auction_Handler
 *
 * Manages all auction-related functionality for the theme.
 *
 * @since 1.0.0
 */
final class Auction_Handler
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
     * @return self The Auction_Handler instance.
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
        // Create simple product when auction ends.
        // Use priority 25 to run after notifications but ensure it runs.
        add_action('woocommerce_simple_auction_close', [$this, 'create_product_from_auction'], 25, 1);
        add_action('woocommerce_simple_auction_manual_close', [$this, 'create_product_from_auction'], 25, 1);
        
        // Also hook to woocommerce_simple_auction_won as backup.
        add_action('woocommerce_simple_auction_won', [$this, 'create_product_from_auction'], 25, 1);

        // Register shortcodes.
        add_shortcode('latest_auction', [$this, 'render_latest_auction']);
        add_shortcode('pf_custom_products', [$this, 'render_featured_products']);
        add_shortcode('auction_remaining_time', [$this, 'render_auction_remaining_time']);
        add_shortcode('latest_auction_end_time', [$this, 'render_latest_auction_end_time']);
        add_shortcode('pf_test', [$this, 'render_test_shortcode']);

        // Auction remaining time filter.
        add_filter('auctions_for_woocommerce_get_auction_end_time', [$this, 'get_remaining_time'], 10, 2);
    }

    /**
     * Get all auctions where user has placed bids.
     *
     * @param int $user_id The user ID.
     * @return array<int, array<string, mixed>> Array of auction data.
     */
    public function get_user_auctions(int $user_id): array
    {
        global $wpdb;

        $auctions = [];

        // Get auction products where user has bid.
        $auction_ids = $wpdb->get_col(
            $wpdb->prepare(
                "SELECT DISTINCT p.ID 
                FROM {$wpdb->posts} p
                INNER JOIN {$wpdb->prefix}simple_auction_log sal ON p.ID = sal.auction_id
                WHERE p.post_type = 'product'
                AND sal.userid = %d
                ORDER BY p.post_date DESC",
                $user_id
            )
        );

        if (empty($auction_ids)) {
            return $auctions;
        }

        foreach ($auction_ids as $auction_id) {
            $product = wc_get_product($auction_id);

            if (!$product instanceof \WC_Product) {
                continue;
            }

            $auction_data = $this->get_auction_details($product, $user_id);

            if ($auction_data) {
                $auctions[] = $auction_data;
            }
        }

        return $auctions;
    }

    /**
     * Get detailed auction information.
     *
     * @param \WC_Product $product The auction product.
     * @param int         $user_id The user ID.
     * @return array<string, mixed>|null Auction details or null.
     */
    private function get_auction_details(\WC_Product $product, int $user_id): ?array
    {
        $auction_id = $product->get_id();

        // Get user's highest bid for this auction.
        $user_max_bid = $this->get_user_max_bid($auction_id, $user_id);

        // Get auction meta data.
        $current_bid     = $product->get_meta('_auction_current_bid', true);
        $current_bidder  = $product->get_meta('_auction_current_bider', true);
        $auction_closed  = $product->get_meta('_auction_closed', true);
        $auction_end     = $product->get_meta('_auction_dates_to', true);
        $auction_start   = $product->get_meta('_auction_dates_from', true);
        $reserve_price   = $product->get_meta('_auction_reserved_price', true);
        $reserve_met     = $product->get_meta('_auction_reserved_price_met', true);
        $auction_payed   = $product->get_meta('_auction_payed', true);
        $is_relisted     = $product->get_meta('_auction_relisted', true);
        $post_status     = get_post_status($auction_id);

        // Determine auction status.
        $status = $this->determine_auction_status(
            $auction_closed,
            $auction_end,
            (int) $current_bidder,
            $user_id,
            $reserve_met
        );

        // Check if payment is available (user won, payment pending, not relisted, not deleted/trashed).
        $can_pay = false;
        $payment_url = '';
        if ($status === 'won' && (int) $current_bidder === $user_id) {
            // Payment is available if:
            // 1. Payment not made (_auction_payed != 1)
            // 2. Auction not relisted (_auction_relisted meta doesn't exist or is empty)
            // 3. Post status is publish (not deleted/trashed)
            if ($auction_payed != '1' && empty($is_relisted) && $post_status === 'publish') {
                $can_pay = true;
                $payment_url = add_query_arg('pay-auction', $auction_id, wc_get_checkout_url());
            }
        }

        return [
            'id'              => $auction_id,
            'title'           => $product->get_name(),
            'url'             => get_permalink($auction_id),
            'image'           => $product->get_image('thumbnail'),
            'current_bid'     => $current_bid ? (float) $current_bid : 0,
            'user_max_bid'    => $user_max_bid,
            'is_winning'      => (int) $current_bidder === $user_id,
            'status'          => $status,
            'status_label'    => $this->get_status_label($status),
            'auction_end'     => $auction_end,
            'auction_start'   => $auction_start,
            'reserve_price'   => $reserve_price ? (float) $reserve_price : 0,
            'reserve_met'     => $reserve_met === 'yes',
            'time_remaining'  => $this->calculate_time_remaining($auction_end),
            'can_pay'         => $can_pay,
            'payment_url'     => $payment_url,
        ];
    }

    /**
     * Get user's maximum bid for an auction.
     *
     * @param int $auction_id The auction product ID.
     * @param int $user_id    The user ID.
     * @return float The user's maximum bid.
     */
    private function get_user_max_bid(int $auction_id, int $user_id): float
    {
        global $wpdb;

        $max_bid = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT MAX(bid) FROM {$wpdb->prefix}simple_auction_log 
                WHERE auction_id = %d AND userid = %d",
                $auction_id,
                $user_id
            )
        );

        return $max_bid ? (float) $max_bid : 0;
    }

    /**
     * Determine the auction status for the user.
     *
     * @param string $auction_closed Is auction closed.
     * @param string $auction_end    Auction end date.
     * @param int    $current_bidder Current highest bidder ID.
     * @param int    $user_id        The user ID.
     * @param string $reserve_met    Is reserve price met.
     * @return string Status code.
     */
    private function determine_auction_status(
        string $auction_closed,
        string $auction_end,
        int $current_bidder,
        int $user_id,
        string $reserve_met
    ): string {
        $is_closed   = $auction_closed === '1' || $auction_closed === 'yes';
        $is_ended    = !empty($auction_end) && strtotime($auction_end) < time();
        $is_winning  = $current_bidder === $user_id;

        if ($is_closed || $is_ended) {
            if ($is_winning) {
                return $reserve_met === 'yes' || empty($reserve_met) ? 'won' : 'won_reserve_not_met';
            }
            return 'lost';
        }

        return $is_winning ? 'winning' : 'outbid';
    }

    /**
     * Get human-readable status label.
     *
     * @param string $status Status code.
     * @return string Status label.
     */
    private function get_status_label(string $status): string
    {
        $labels = [
            'winning'            => __('Winning', 'phlex-theme'),
            'outbid'             => __('Outbid', 'phlex-theme'),
            'won'                => __('Won', 'phlex-theme'),
            'won_reserve_not_met' => __('Won (Reserve Not Met)', 'phlex-theme'),
            'lost'               => __('Lost', 'phlex-theme'),
        ];

        return $labels[$status] ?? __('Unknown', 'phlex-theme');
    }

    /**
     * Calculate time remaining for auction.
     *
     * @param string $auction_end Auction end date.
     * @return string Formatted time remaining.
     */
    private function calculate_time_remaining(string $auction_end): string
    {
        if (empty($auction_end)) {
            return __('N/A', 'phlex-theme');
        }

        $end_timestamp = strtotime($auction_end);
        $now           = time();

        if ($end_timestamp <= $now) {
            return __('Ended', 'phlex-theme');
        }

        $diff    = $end_timestamp - $now;
        $days    = floor($diff / 86400);
        $hours   = floor(($diff % 86400) / 3600);
        $minutes = floor(($diff % 3600) / 60);

        if ($days > 0) {
            return sprintf(
                _n('%d day', '%d days', $days, 'phlex-theme'),
                $days
            ) . ', ' . sprintf(
                _n('%d hour', '%d hours', $hours, 'phlex-theme'),
                $hours
            );
        }

        if ($hours > 0) {
            return sprintf(
                _n('%d hour', '%d hours', $hours, 'phlex-theme'),
                $hours
            ) . ', ' . sprintf(
                _n('%d min', '%d mins', $minutes, 'phlex-theme'),
                $minutes
            );
        }

        return sprintf(
            _n('%d minute', '%d minutes', $minutes, 'phlex-theme'),
            $minutes
        );
    }

    /**
     * Render auctions table.
     *
     * @param array<int, array<string, mixed>> $auctions Array of auction data.
     * @return void
     */
    private function render_auctions_table(array $auctions): void
    {
        ?>
        <table class="woocommerce-orders-table woocommerce-MyAccount-orders shop_table shop_table_responsive my_account_orders my_account_auctions">
            <thead>
                <tr>
                    <th class="woocommerce-orders-table__header"><?php esc_html_e('Auction', 'phlex-theme'); ?></th>
                    <th class="woocommerce-orders-table__header"><?php esc_html_e('Your Bid', 'phlex-theme'); ?></th>
                    <th class="woocommerce-orders-table__header"><?php esc_html_e('Current Bid', 'phlex-theme'); ?></th>
                    <th class="woocommerce-orders-table__header"><?php esc_html_e('Status', 'phlex-theme'); ?></th>
                    <th class="woocommerce-orders-table__header"><?php esc_html_e('Time Left', 'phlex-theme'); ?></th>
                    <th class="woocommerce-orders-table__header"><?php esc_html_e('Actions', 'phlex-theme'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($auctions as $auction) : ?>
                    <tr class="woocommerce-orders-table__row auction-status-<?php echo esc_attr($auction['status']); ?>">
                        <td class="woocommerce-orders-table__cell" data-title="<?php esc_attr_e('Auction', 'phlex-theme'); ?>">
                            <a href="<?php echo esc_url($auction['url']); ?>">
                                <?php echo wp_kses_post($auction['image']); ?>
                                <span class="auction-title"><?php echo esc_html($auction['title']); ?></span>
                            </a>
                        </td>
                        <td class="woocommerce-orders-table__cell" data-title="<?php esc_attr_e('Your Bid', 'phlex-theme'); ?>">
                            <?php echo wp_kses_post(wc_price($auction['user_max_bid'])); ?>
                        </td>
                        <td class="woocommerce-orders-table__cell" data-title="<?php esc_attr_e('Current Bid', 'phlex-theme'); ?>">
                            <?php echo wp_kses_post(wc_price($auction['current_bid'])); ?>
                        </td>
                        <td class="woocommerce-orders-table__cell auction-status" data-title="<?php esc_attr_e('Status', 'phlex-theme'); ?>">
                            <span class="auction-status-badge status-<?php echo esc_attr($auction['status']); ?>">
                                <?php echo esc_html($auction['status_label']); ?>
                            </span>
                        </td>
                        <td class="woocommerce-orders-table__cell" data-title="<?php esc_attr_e('Time Left', 'phlex-theme'); ?>">
                            <?php echo esc_html($auction['time_remaining']); ?>
                        </td>
                        <td class="woocommerce-orders-table__cell" data-title="<?php esc_attr_e('Actions', 'phlex-theme'); ?>">
                            <a href="<?php echo esc_url($auction['url']); ?>" class="woocommerce-button button view">
                                <?php esc_html_e('View', 'phlex-theme'); ?>
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php
    }

    /**
     * Create simple product when auction ends.
     *
     * @param int $auction_id The auction product ID.
     * @return void
     */
    public function create_product_from_auction(int $auction_id): void
    {
        error_log('Phlex: create_product_from_auction called for auction ID: ' . $auction_id);
        
        try {
            $auction_product = wc_get_product($auction_id);

            if (!$auction_product instanceof \WC_Product) {
                error_log('Phlex: ERROR - Product ' . $auction_id . ' not found or not a WC_Product');
                return;
            }
            
            if ($auction_product->get_type() !== 'auction') {
                error_log('Phlex: ERROR - Product ' . $auction_id . ' is not an auction (type: ' . $auction_product->get_type() . ')');
                return;
            }

            // Only create product if auction was won (closed = '2'), not if it failed.
            $auction_closed = $auction_product->get_meta('_auction_closed', true);
            error_log('Phlex: Auction ' . $auction_id . ' closed status: ' . $auction_closed);
            
            if ($auction_closed !== '2') {
                error_log('Phlex: Auction ' . $auction_id . ' was not won (closed=' . $auction_closed . '), skipping product creation');
                return;
            }

            $winner_id = $auction_product->get_auction_current_bider();
            error_log('Phlex: Winner ID for auction ' . $auction_id . ': ' . ($winner_id ?: 'NONE') . ' (type: ' . gettype($winner_id) . ')');

            if (!$winner_id) {
                error_log('Phlex: ERROR - No winner found for auction ' . $auction_id);
                return;
            }

            // Ensure winner_id is an integer (get_auction_current_bider may return string).
            $winner_id = (int) $winner_id;
            
            if ($winner_id <= 0) {
                error_log('Phlex: ERROR - Invalid winner ID for auction ' . $auction_id);
                return;
            }

            error_log('Phlex: Winner ID after casting: ' . $winner_id . ' (type: ' . gettype($winner_id) . ')');

            // Check if product already exists to prevent duplicates.
            global $wpdb;
            $existing_product = $wpdb->get_var($wpdb->prepare(
                "SELECT p.ID FROM {$wpdb->posts} p
                INNER JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id
                WHERE p.post_type = 'product'
                AND p.post_author = %d
                AND pm.meta_key = '_original_product_id'
                AND pm.meta_value = %d
                LIMIT 1",
                $winner_id,
                $auction_id
            ));
            
            if ($existing_product) {
                error_log('Phlex: Product already exists for auction ' . $auction_id . ' and winner ' . $winner_id . ' (Product ID: ' . $existing_product . '), skipping duplicate');
                return;
            }

            // Use Ajax_Handler to create resold product with all proper meta.
            $ajax_handler = \Phlex_Theme\Ajax_Handler::get_instance();
            
            error_log('Phlex: Creating resold product for auction ' . $auction_id . ' and winner ' . $winner_id . ' (type: ' . gettype($winner_id) . ')');
            // Create the product using create_resold_product (item_id = 0 for auctions).
            // Ensure winner_id is explicitly cast to int.
            $new_product_id = $ajax_handler->create_resold_product($auction_product, (int) $winner_id, 0);

            if (!$new_product_id) {
                error_log('Phlex: ERROR - Failed to create resold product for auction ' . $auction_id);
                return;
            }
            
            error_log('Phlex: SUCCESS - Created product ' . $new_product_id . ' from auction ' . $auction_id);

            // Update pricing to use auction final bid price.
            $final_price = $auction_product->get_auction_current_bid();
            $price       = $final_price ?: $auction_product->get_regular_price();
            
            error_log('Phlex: Setting price for product ' . $new_product_id . ' to ' . $price);
            
            if ($price) {
                update_post_meta($new_product_id, '_price', $price);
                update_post_meta($new_product_id, '_regular_price', $price);
                
                // Update the product object to ensure consistency.
                $new_product = wc_get_product($new_product_id);
                if ($new_product instanceof \WC_Product) {
                    $new_product->set_price($price);
                    $new_product->set_regular_price($price);
                    $new_product->save();
                    error_log('Phlex: Updated product ' . $new_product_id . ' price via object');
                }
            }

            // Update SKU to include -SIMPLE suffix for clarity.
            $original_sku = $auction_product->get_sku();
            if ($original_sku) {
                $new_sku = $original_sku . '-SIMPLE';
                update_post_meta($new_product_id, '_sku', $new_sku);
                $new_product = wc_get_product($new_product_id);
                if ($new_product instanceof \WC_Product) {
                    $new_product->set_sku($new_sku);
                    $new_product->save();
                    error_log('Phlex: Updated product ' . $new_product_id . ' SKU to ' . $new_sku);
                }
            }
            
            error_log('Phlex: SUCCESS - Product duplication completed for auction ' . $auction_id . ' -> product ' . $new_product_id);
            
        } catch (\Exception $e) {
            // Log error but don't stop hook execution - notifications must still fire.
            error_log('Phlex: EXCEPTION - Error creating product from auction ' . $auction_id . ': ' . $e->getMessage());
            error_log('Phlex: Exception trace: ' . $e->getTraceAsString());
        }
    }

    /**
     * Render latest auction item shortcode.
     *
     * @param array<string, mixed> $atts Shortcode attributes.
     * @return string Rendered HTML.
     */
    public function render_latest_auction(array $atts = []): string
    {
        $args = [
            'post_type'      => 'product',
            'posts_per_page' => 1,
            'orderby'        => 'date',
            'order'          => 'DESC',
            'tax_query'      => [
                [
                    'taxonomy' => 'product_type',
                    'field'    => 'slug',
                    'terms'    => 'auction',
                ],
            ],
            'meta_query'     => [
                [
                    'key'     => '_auction_closed',
                    'compare' => 'NOT EXISTS',
                ],
            ],
        ];

        $query  = new \WP_Query($args);
        $output = '';

        if ($query->have_posts()) {
            while ($query->have_posts()) {
                $query->the_post();
                global $product;

                $output .= $this->render_auction_item($product);
            }
            wp_reset_postdata();
        } else {
            $output = $this->render_no_auctions();
        }

        return $output;
    }

    /**
     * Render single auction item.
     *
     * @param \WC_Product $product The product object.
     * @return string Rendered HTML.
     */
    private function render_auction_item(\WC_Product $product): string
    {
        $product_name  = get_the_title();
        $product_image = get_the_post_thumbnail(get_the_ID(), 'medium', ['style' => 'width: 400px; height: auto;']);
        $current_bid   = $product->get_auction_current_bid();
        $bid_value     = $current_bid ? wc_price($current_bid) : __('No bids yet', 'phlex-theme');
        $auction_end   = $product->get_auction_end_time();

        if (!is_numeric($auction_end)) {
            $auction_end = strtotime($auction_end);
        }

        $time_remaining = $product->get_seconds_remaining();

        if (!$time_remaining || $time_remaining <= 0) {
            $time_remaining = max(0, $auction_end - time());
        }

        $template_vars = [
            'product'        => $product,
            'product_name'   => $product_name,
            'product_image'  => $product_image,
            'current_bid'    => $current_bid,
            'bid_value'      => $bid_value,
            'auction_end'    => $auction_end,
            'time_remaining' => $time_remaining,
        ];

        return $this->load_template('latest-auction-item', $template_vars);
    }

    /**
     * Render no auctions message.
     *
     * @return string Rendered HTML.
     */
    private function render_no_auctions(): string
    {
        return $this->load_template('no-auction-items', []);
    }

    /**
     * Load partial template.
     *
     * @param string               $template_name Template file name.
     * @param array<string, mixed> $vars          Template variables.
     * @return string Rendered HTML or error message.
     */
    private function load_template(string $template_name, array $vars): string
    {
        $template_path = get_stylesheet_directory() . '/partials/' . $template_name . '.php';

        if (file_exists($template_path)) {
            extract($vars);

            ob_start();
            include $template_path;
            return ob_get_clean();
        }

        return '<div class="auction-template-error">' .
            esc_html__('Template not found:', 'phlex-theme') . ' ' .
            esc_html($template_name) .
            '</div>';
    }

    /**
     * Render featured products widget.
     *
     * @param array<string, mixed> $atts Shortcode attributes.
     * @return string Rendered HTML.
     */
    public function render_featured_products(array $atts = []): string
    {
        $args = [
            'post_type'      => 'product',
            'posts_per_page' => 2,
            'orderby'        => 'date',
            'order'          => 'DESC',
            'post_status'    => 'publish',
            'tax_query'      => [
                [
                    'taxonomy' => 'product_type',
                    'field'    => 'slug',
                    'terms'    => 'auction',
                    'operator' => 'NOT IN',
                ],
            ],
            'meta_query'     => [
                [
                    'key'     => '_stock_status',
                    'value'   => 'instock',
                    'compare' => '=',
                ],
            ],
        ];

        $query  = new \WP_Query($args);
        $output = '';

        if (!$query->have_posts()) {
            return $this->load_template('no-recent-products', []) ?:
                '<div class="no-featured-products" style="text-align: center; color: white; padding: 20px;">
                    <h3 style="color: #EBCC92;">' . esc_html__('No Featured Products Available', 'phlex-theme') . '</h3>
                </div>';
        }

        $output .= '<div class="featured-products-widget" style="display: flex; gap: 20px; flex-wrap: wrap; justify-content: center;">';

        while ($query->have_posts()) {
            $query->the_post();
            global $product;

            $product_id  = $product->get_id();
            $vendor_id   = (int) get_post_field('post_author', $product_id);
            $vendor_name = get_the_author_meta('display_name', $vendor_id);
            $store_info  = function_exists('dokan_get_store_info') ? dokan_get_store_info($vendor_id) : [];
            $store_name  = $store_info['store_name'] ?? $vendor_name;
            $store_url   = function_exists('dokan_get_store_url') ? dokan_get_store_url($vendor_id) : '#';

            $template_vars = [
                'product'       => $product,
                'product_name'  => get_the_title(),
                'product_image' => get_the_post_thumbnail(get_the_ID(), 'medium'),
                'product_price' => '<span style="font-size: 40px;">' . $product->get_price_html() . '</span>',
                'product_url'   => get_permalink(),
                'product_id'    => $product_id,
                'vendor_name'   => $vendor_name,
                'store_name'    => $store_name,
                'store_url'     => $store_url,
            ];

            $output .= $this->load_template('recent-products', $template_vars);
        }

        $output .= '</div>';
        wp_reset_postdata();

        return $output;
    }

    /**
     * Render auction remaining time shortcode.
     *
     * @param array<string, mixed> $atts Shortcode attributes.
     * @return string Rendered remaining time.
     */
    public function render_auction_remaining_time(array $atts = []): string
    {
        $args = [
            'post_type'      => 'product',
            'posts_per_page' => 1,
            'orderby'        => 'date',
            'order'          => 'DESC',
            'meta_key'       => '_auction_end_time',
            'meta_compare'   => 'EXISTS',
        ];

        $query = new \WP_Query($args);

        if (!$query->have_posts()) {
            return esc_html__('No auction found', 'phlex-theme');
        }

        $product    = $query->posts[0];
        $product_id = $product->ID;
        $end_time   = get_post_meta($product_id, '_auction_end_time', true);

        /** @var int|string $end_time */
        $end_time = apply_filters('auctions_for_woocommerce_get_auction_end_time', $end_time, $product_id);

        $current_time   = current_time('timestamp');
        $remaining_time = max(0, (int) $end_time - $current_time);

        $days    = floor($remaining_time / 86400);
        $hours   = floor(($remaining_time % 86400) / 3600);
        $minutes = floor(($remaining_time % 3600) / 60);
        $seconds = $remaining_time % 60;

        return sprintf(
            '%d %s, %d %s, %d %s, %d %s',
            $days,
            _n('day', 'days', $days, 'phlex-theme'),
            $hours,
            _n('hour', 'hours', $hours, 'phlex-theme'),
            $minutes,
            _n('minute', 'minutes', $minutes, 'phlex-theme'),
            $seconds,
            _n('second', 'seconds', $seconds, 'phlex-theme')
        );
    }

    /**
     * Render latest auction end time shortcode.
     *
     * @param array<string, mixed> $atts Shortcode attributes.
     * @return string The end time.
     */
    public function render_latest_auction_end_time(array $atts = []): string
    {
        // This method is deprecated - should query dynamically
        // Returning empty string as hardcoded date is not translatable
        return '';
    }

    /**
     * Get remaining time for auction.
     *
     * @param int|string $end_time   The auction end time.
     * @param int        $product_id The product ID.
     * @return int|string The remaining time or original end time.
     */
    public function get_remaining_time(int|string $end_time, int $product_id): int|string
    {
        if (!function_exists('wpas_is_auction') || get_post_type($product_id) !== 'product') {
            return $end_time;
        }

        if (!wpas_is_auction($product_id)) {
            return $end_time;
        }

        $current_time   = current_time('timestamp');
        $remaining_time = (int) $end_time - $current_time;

        return max(0, $remaining_time);
    }

    /**
     * Render test shortcode.
     *
     * @param array<string, mixed> $atts Shortcode attributes.
     * @return string Test HTML.
     */
    public function render_test_shortcode(array $atts = []): string
    {
        return '<div style="background: green; color: white; padding: 10px;">' .
            esc_html__('TEST SHORTCODE WORKING!', 'phlex-theme') .
            '</div>';
    }
}

