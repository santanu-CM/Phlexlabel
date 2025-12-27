<?php
/**
 * Messages Handler Class
 *
 * Handles user notification messages for auctions, orders, profile updates,
 * verification status, and payment reminders.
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
 * Class Messages_Handler
 *
 * Manages all user notification messages for the theme.
 *
 * @since 1.0.0
 */
final class Messages_Handler
{
    /**
     * Singleton instance.
     */
    private static ?self $instance = null;

    /**
     * Messages table name.
     */
    private string $table_name;

    /**
     * Private constructor to enforce singleton pattern.
     */
    private function __construct()
    {
        global $wpdb;
        $this->table_name = $wpdb->prefix . 'phlex_user_messages';
        $this->init_hooks();
        $this->create_table();
    }

    /**
     * Get singleton instance.
     *
     * @return self The Messages_Handler instance.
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
        // My Messages endpoint registration.
        add_action('init', [$this, 'register_my_messages_endpoint']);
        add_filter('woocommerce_get_query_vars', [$this, 'add_my_messages_query_var']);
        add_action('woocommerce_account_my-messages_endpoint', [$this, 'render_my_messages_content'], 10, 1);

        // Account menu customizations.
        add_filter('woocommerce_account_menu_items', [$this, 'add_my_messages_menu_item'], 50);

        // Mark message as read via AJAX.
        add_action('wp_ajax_phlex_mark_message_read', [$this, 'mark_message_read']);
        add_action('wp_ajax_phlex_mark_all_read', [$this, 'mark_all_read']);

        // Hook into events to create messages.
        // Use priority 5 to ensure we catch the event very early (before other plugins).
        add_action('woocommerce_simple_auction_won', [$this, 'handle_auction_won'], 5, 1);
        add_action('woocommerce_simple_auction_won_notification', [$this, 'create_auction_win_message'], 5, 1);
        // Use priority 5 for closed to ensure we catch it early.
        add_action('woocommerce_simple_auction_close', [$this, 'handle_auction_closed'], 5, 1);
        
        // Also hook directly to woocommerce_simple_auction_close to trigger product creation immediately.
        add_action('woocommerce_simple_auction_close', [$this, 'trigger_product_creation_on_close'], 15, 1);
        
        // Register scheduled event for auction win notification.
        add_action('phlex_send_auction_win_notification', [$this, 'send_auction_win_notification'], 10, 1);
        
        // Schedule 6-hour payment reminders.
        add_action('phlex_send_payment_reminder', [$this, 'send_single_payment_reminder'], 10, 2);
        add_action('phlex_send_admin_payment_notification', [$this, 'send_admin_payment_notification'], 10, 1);
        
        add_action('woocommerce_order_status_changed', [$this, 'create_order_status_message'], 10, 4);
        add_action('profile_update', [$this, 'create_profile_update_message'], 10, 2);
        add_filter('update_user_metadata', [$this, 'check_verification_status_before_update'], 10, 5);
        
        // WordPress cron for payment reminders (legacy - now using 6-hour intervals).
        add_action('phlex_payment_reminder_cron', [$this, 'send_payment_reminders']);
        add_action('init', [$this, 'schedule_payment_reminders']);
        
        // Auction relist notifications.
        add_action('woocommerce_simple_auction_do_relist', [$this, 'handle_auction_relist'], 10, 3);
        add_action('woocomerce_after_relist_not_paid_auction', [$this, 'handle_auction_relist_not_paid'], 10, 1);
        
        // Auction trash/deletion notifications.
        add_action('wp_trash_post', [$this, 'handle_auction_trash'], 10, 1);
        add_action('before_delete_post', [$this, 'handle_auction_trash'], 10, 1);
        
        // Check for 48-hour deadline and send final reminders.
        add_action('phlex_payment_reminder_cron', [$this, 'check_48_hour_deadline']);
        
        // Verify hooks are registered (for debugging).
        add_action('init', [$this, 'verify_hooks_registered'], 999);
        
        // Fallback: Check for missed auction wins on admin pages (runs every 5 minutes).
        add_action('admin_init', [$this, 'check_missed_auction_wins'], 1);
    }
    
    /**
     * Check for auctions that were won but notifications weren't sent (fallback mechanism).
     * This runs on admin pages to catch any missed notifications.
     *
     * @return void
     */
    public function check_missed_auction_wins(): void
    {
        // Only run once every 5 minutes to avoid performance issues.
        $last_check = get_transient('phlex_last_auction_win_check');
        if ($last_check && (time() - $last_check) < 300) {
            return;
        }
        
        set_transient('phlex_last_auction_win_check', time(), 300);
        
        global $wpdb;
        
        // Find auctions that were won (closed = '2') in the last 24 hours but have no notification.
        $won_auctions = $wpdb->get_results(
            "SELECT p.ID, pm1.meta_value as winner_id, pm2.meta_value as auction_closed
            FROM {$wpdb->posts} p
            INNER JOIN {$wpdb->postmeta} pm1 ON p.ID = pm1.post_id AND pm1.meta_key = '_auction_current_bider'
            INNER JOIN {$wpdb->postmeta} pm2 ON p.ID = pm2.post_id AND pm2.meta_key = '_auction_closed'
            LEFT JOIN {$wpdb->postmeta} pm3 ON p.ID = pm3.post_id AND pm3.meta_key = '_auction_win_processed'
            WHERE p.post_type = 'product'
            AND p.post_status = 'publish'
            AND pm2.meta_value = '2'
            AND pm1.meta_value > 0
            AND (pm3.meta_value IS NULL OR pm3.meta_value != '1')
            AND p.post_modified >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
            LIMIT 10"
        );
        
        if (empty($won_auctions)) {
            return;
        }
        
        error_log('Phlex: Found ' . count($won_auctions) . ' missed auction wins, processing...');
        
        foreach ($won_auctions as $auction) {
            $product_id = (int) $auction->ID;
            $winner_id = (int) $auction->winner_id;
            
            error_log('Phlex: Processing missed auction win: Product ' . $product_id . ', Winner ' . $winner_id);
            
            // Check if notification was already sent.
            $existing_message = $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM {$this->table_name}
                WHERE user_id = %d
                AND type = 'auction_win'
                AND created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)",
                $winner_id
            ));
            
            if ($existing_message > 0) {
                // Notification exists, mark as processed.
                update_post_meta($product_id, '_auction_win_processed', '1');
                continue;
            }
            
            // Send notification.
            $this->send_auction_win_notification($product_id);
            
            // Trigger product creation.
            $auction_handler = \Phlex_Theme\Auction_Handler::get_instance();
            if ($auction_handler) {
                $auction_handler->create_product_from_auction($product_id);
            }
            
            // Mark as processed.
            update_post_meta($product_id, '_auction_win_processed', '1');
        }
    }
    
    /**
     * Verify that auction hooks are registered (for debugging).
     *
     * @return void
     */
    public function verify_hooks_registered(): void
    {
        if (!defined('WP_DEBUG') || !WP_DEBUG) {
            return;
        }
        
        $hooks_to_check = [
            'woocommerce_simple_auction_won' => 'handle_auction_won',
            'woocommerce_simple_auction_won_notification' => 'create_auction_win_message',
            'woocommerce_simple_auction_close' => 'handle_auction_closed',
        ];
        
        foreach ($hooks_to_check as $hook => $method) {
            $has_action = has_action($hook, [$this, $method]);
            if ($has_action) {
                error_log('Phlex: Hook ' . $hook . ' is registered (priority: ' . $has_action . ')');
            } else {
                error_log('Phlex: WARNING - Hook ' . $hook . ' is NOT registered!');
            }
        }
    }

    /**
     * Create messages table if it doesn't exist.
     *
     * @return void
     */
    private function create_table(): void
    {
        global $wpdb;

        $charset_collate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE IF NOT EXISTS {$this->table_name} (
            id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id bigint(20) UNSIGNED NOT NULL,
            type varchar(50) NOT NULL,
            title varchar(255) NOT NULL,
            message text NOT NULL,
            action_url varchar(500) DEFAULT NULL,
            action_text varchar(100) DEFAULT NULL,
            is_read tinyint(1) DEFAULT 0,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY user_id (user_id),
            KEY is_read (is_read),
            KEY type (type),
            KEY created_at (created_at),
            KEY user_read_created (user_id, is_read, created_at),
            KEY user_type_created (user_id, type, created_at)
        ) $charset_collate ENGINE=InnoDB;";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);
        
        // Update existing tables to add composite indexes if they don't exist.
        $this->update_table_indexes();
    }

    /**
     * Update table indexes for better performance.
     *
     * @return void
     */
    private function update_table_indexes(): void
    {
        global $wpdb;

        // Check if composite indexes exist.
        $indexes = $wpdb->get_results("SHOW INDEXES FROM {$this->table_name}", ARRAY_A);
        $existing_indexes = [];
        
        foreach ($indexes as $index) {
            $existing_indexes[] = $index['Key_name'];
        }

        // Add composite index for user_id, is_read, created_at if it doesn't exist.
        if (!in_array('user_read_created', $existing_indexes, true)) {
            // Note: MySQL doesn't support DESC in CREATE INDEX, but the index will work for both directions.
            $wpdb->query("CREATE INDEX user_read_created ON {$this->table_name} (user_id, is_read, created_at)");
        }

        // Add composite index for user_id, type, created_at if it doesn't exist.
        if (!in_array('user_type_created', $existing_indexes, true)) {
            $wpdb->query("CREATE INDEX user_type_created ON {$this->table_name} (user_id, type, created_at)");
        }
    }

    /**
     * Register My Messages endpoint.
     *
     * @return void
     */
    public function register_my_messages_endpoint(): void
    {
        add_rewrite_endpoint('my-messages', EP_ROOT | EP_PAGES);

        // Flush rewrite rules once.
        if (get_option('phlex_messages_endpoint_registered') !== '1') {
            flush_rewrite_rules();
            update_option('phlex_messages_endpoint_registered', '1');
        }
    }

    /**
     * Add My Messages query var.
     *
     * @param array<string, string> $vars Query vars.
     * @return array<string, string> Modified query vars.
     */
    public function add_my_messages_query_var(array $vars): array
    {
        $vars['my-messages'] = 'my-messages';
        return $vars;
    }

    /**
     * Add My Messages menu item with unread count badge.
     *
     * @param array<string, string> $items Menu items.
     * @return array<string, string> Modified menu items.
     */
    public function add_my_messages_menu_item(array $items): array
    {
        $new_items = [];
        $unread_count = $this->get_unread_count(get_current_user_id());

        foreach ($items as $key => $label) {
            $new_items[$key] = $label;

            // Add after my-auctions or orders
            if ($key === 'my-auctions' || ($key === 'orders' && !isset($items['my-auctions']))) {
                $label_text = __('My Messages', 'phlex-theme');
                if ($unread_count > 0) {
                    $label_text .= ' <span class="unread-count">(' . $unread_count . ')</span>';
                }
                $new_items['my-messages'] = $label_text;
            }
        }

        // Fallback: add if not yet added
        if (!isset($new_items['my-messages'])) {
            $label_text = __('My Messages', 'phlex-theme');
            if ($unread_count > 0) {
                $label_text .= ' <span class="unread-count">(' . $unread_count . ')</span>';
            }
            $new_items['my-messages'] = $label_text;
        }

        return $new_items;
    }

    /**
     * Render My Messages content.
     *
     * @param string|int $value Endpoint value (may contain page number).
     * @return void
     */
    public function render_my_messages_content($value = ''): void
    {
        // Pass the endpoint value and query vars to template for pagination.
        $template_path = get_stylesheet_directory() . '/woocommerce/myaccount/my-messages.php';

        if (file_exists($template_path)) {
            // Make endpoint value and query vars available to template.
            global $wp;
            $GLOBALS['phlex_messages_endpoint_value'] = $value;
            $GLOBALS['phlex_messages_query_vars'] = isset($wp->query_vars) ? $wp->query_vars : [];
            include $template_path;
            unset($GLOBALS['phlex_messages_endpoint_value']);
            unset($GLOBALS['phlex_messages_query_vars']);
        } else {
            echo '<div class="woocommerce-info">';
            echo '<h2>' . esc_html__('My Messages', 'phlex-theme') . '</h2>';
            echo '<p>' . esc_html__('No messages found.', 'phlex-theme') . '</p>';
            echo '</div>';
        }
    }

    /**
     * Get unread message count for a user (with caching).
     *
     * @param int $user_id User ID.
     * @return int Unread count.
     */
    public function get_unread_count(int $user_id): int
    {
        // Use cache to avoid repeated queries.
        $cache_key = 'phlex_unread_count_' . $user_id;
        $count = wp_cache_get($cache_key, 'phlex_messages');

        if (false === $count) {
            global $wpdb;

            // Optimized query using composite index.
            $count = $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM {$this->table_name} 
                WHERE user_id = %d AND is_read = 0",
                $user_id
            ));

            $count = (int) $count;
            
            // Cache for 5 minutes.
            wp_cache_set($cache_key, $count, 'phlex_messages', 300);
        }

        return $count;
    }

    /**
     * Clear unread count cache for a user.
     *
     * @param int $user_id User ID.
     * @return void
     */
    private function clear_unread_count_cache(int $user_id): void
    {
        $cache_key = 'phlex_unread_count_' . $user_id;
        wp_cache_delete($cache_key, 'phlex_messages');
    }

    /**
     * Get messages for a user with pagination (optimized query).
     *
     * @param int $user_id User ID.
     * @param int $limit Optional limit (default 10).
     * @param int $offset Optional offset.
     * @return array<array<string, mixed>> Messages array.
     */
    public function get_messages(int $user_id, int $limit = 10, int $offset = 0): array
    {
        global $wpdb;

        // Optimized query using composite index - only select needed columns.
        // ORDER BY optimized: unread messages first (is_read=0), then by date descending.
        $messages = $wpdb->get_results($wpdb->prepare(
            "SELECT id, user_id, type, title, message, action_url, action_text, is_read, created_at
            FROM {$this->table_name} 
            WHERE user_id = %d 
            ORDER BY is_read ASC, created_at DESC 
            LIMIT %d OFFSET %d",
            $user_id,
            absint($limit),
            absint($offset)
        ), ARRAY_A);

        return $messages ?: [];
    }

    /**
     * Get total message count for a user.
     *
     * @param int $user_id User ID.
     * @return int Total count.
     */
    public function get_total_count(int $user_id): int
    {
        // Use cache to avoid repeated queries.
        $cache_key = 'phlex_total_count_' . $user_id;
        $count = wp_cache_get($cache_key, 'phlex_messages');

        if (false === $count) {
            global $wpdb;

            $count = $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM {$this->table_name} WHERE user_id = %d",
                $user_id
            ));

            $count = (int) $count;
            
            // Cache for 5 minutes.
            wp_cache_set($cache_key, $count, 'phlex_messages', 300);
        }

        return $count;
    }

    /**
     * Clear total count cache for a user.
     *
     * @param int $user_id User ID.
     * @return void
     */
    private function clear_total_count_cache(int $user_id): void
    {
        $cache_key = 'phlex_total_count_' . $user_id;
        wp_cache_delete($cache_key, 'phlex_messages');
    }

    /**
     * Create a new message.
     *
     * @param int $user_id User ID.
     * @param string $type Message type (auction_win, order_status, profile_update, verification, payment_reminder).
     * @param string $title Message title.
     * @param string $message Message content.
     * @param string|null $action_url Optional action URL.
     * @param string|null $action_text Optional action button text.
     * @return int|false Message ID on success, false on failure.
     */
    public function create_message(
        int $user_id,
        string $type,
        string $title,
        string $message,
        ?string $action_url = null,
        ?string $action_text = null
    ) {
        global $wpdb;

        $result = $wpdb->insert(
            $this->table_name,
            [
                'user_id' => $user_id,
                'type' => $type,
                'title' => $title,
                'message' => $message,
                'action_url' => $action_url,
                'action_text' => $action_text,
                'is_read' => 0,
            ],
            ['%d', '%s', '%s', '%s', '%s', '%s', '%d']
        );

        if ($result) {
            // Clear caches when new message is created.
            $this->clear_unread_count_cache($user_id);
            $this->clear_total_count_cache($user_id);
            
            return $wpdb->insert_id;
        }

        return false;
    }

    /**
     * Mark message as read.
     *
     * @return void
     */
    public function mark_message_read(): void
    {
        check_ajax_referer('phlex_messages_nonce', 'nonce');

        $message_id = isset($_POST['message_id']) ? (int) $_POST['message_id'] : 0;
        $user_id = get_current_user_id();

        if (!$message_id || !$user_id) {
            wp_send_json_error(['message' => __('Invalid request.', 'phlex-theme')]);
        }

        global $wpdb;

        $updated = $wpdb->update(
            $this->table_name,
            ['is_read' => 1],
            [
                'id' => $message_id,
                'user_id' => $user_id,
            ],
            ['%d'],
            ['%d', '%d']
        );

        if ($updated) {
            // Clear cache before getting new count.
            $this->clear_unread_count_cache($user_id);
            $unread_count = $this->get_unread_count($user_id);
            wp_send_json_success([
                'message' => __('Message marked as read.', 'phlex-theme'),
                'unread_count' => $unread_count,
            ]);
        }

        wp_send_json_error(['message' => __('Failed to update message.', 'phlex-theme')]);
    }

    /**
     * Mark all messages as read.
     *
     * @return void
     */
    public function mark_all_read(): void
    {
        check_ajax_referer('phlex_messages_nonce', 'nonce');

        $user_id = get_current_user_id();

        if (!$user_id) {
            wp_send_json_error(['message' => __('Invalid request.', 'phlex-theme')]);
        }

        global $wpdb;

        $updated = $wpdb->update(
            $this->table_name,
            ['is_read' => 1],
            ['user_id' => $user_id, 'is_read' => 0],
            ['%d'],
            ['%d', '%d']
        );

        // Clear cache after marking all as read.
        $this->clear_unread_count_cache($user_id);

        wp_send_json_success([
            'message' => __('All messages marked as read.', 'phlex-theme'),
            'unread_count' => 0,
        ]);
    }

    /**
     * Handle auction won event (from woocommerce_simple_auction_won hook).
     *
     * @param int $product_id Product ID.
     * @return void
     */
    public function handle_auction_won(int $product_id): void
    {
        // Always log for debugging.
            error_log('Phlex: handle_auction_won called for product ID: ' . $product_id);
        
        // Verify product exists and is an auction.
        $product = wc_get_product($product_id);
        if (!$product) {
            error_log('Phlex: ERROR - Product ' . $product_id . ' not found in handle_auction_won');
            return;
        }
        
        if (!method_exists($product, 'get_type') || $product->get_type() !== 'auction') {
            error_log('Phlex: ERROR - Product ' . $product_id . ' is not an auction product');
            return;
        }
        
        // Check if auction was actually won.
        $auction_closed = $product->get_meta('_auction_closed', true);
        if ($auction_closed !== '2') {
            error_log('Phlex: Auction ' . $product_id . ' not won (closed=' . $auction_closed . '), skipping');
            return;
        }
        
        $winner_id = $product->get_auction_current_bider();
        if (!$winner_id) {
            error_log('Phlex: ERROR - No winner found for auction ' . $product_id);
            return;
        }
        
        // Ensure winner_id is an integer (get_auction_current_bider may return string).
        $winner_id = (int) $winner_id;
        
        if ($winner_id <= 0) {
            error_log('Phlex: ERROR - Invalid winner ID for auction ' . $product_id);
            return;
        }
        
        error_log('Phlex: Auction ' . $product_id . ' won by user ' . $winner_id . ', sending notifications');
        
        // Send notification immediately - don't wait for scheduled event.
        error_log('Phlex: Calling send_auction_win_notification immediately');
        $this->send_auction_win_notification($product_id);
        
        // Also schedule the notification to run in 2 seconds as backup.
        $scheduled = wp_schedule_single_event(time() + 2, 'phlex_send_auction_win_notification', [$product_id]);
        if ($scheduled === false) {
            error_log('Phlex: WARNING - Failed to schedule notification event for auction ' . $product_id . ' (may already be scheduled)');
        } else {
            error_log('Phlex: Scheduled backup notification event for auction ' . $product_id . ' in 2 seconds');
        }
        
        // Schedule first payment reminder for 6 hours after auction end.
        try {
            $this->schedule_payment_reminders_for_auction($product_id);
        } catch (\Exception $e) {
            error_log('Phlex: ERROR scheduling payment reminders: ' . $e->getMessage());
        }
        
        error_log('Phlex: ========== handle_auction_won COMPLETED for product ID: ' . $product_id . ' ==========');
    }

    /**
     * Send auction win notification (called immediately and via scheduled event).
     *
     * @param int $product_id Product ID.
     * @return void
     */
    public function send_auction_win_notification(int $product_id): void
    {
        error_log('Phlex: send_auction_win_notification called for product ID: ' . $product_id);
        
        // Get winner directly from meta (most reliable).
        $user_id = get_post_meta($product_id, '_auction_current_bider', true);
        
        // Ensure user_id is an integer (meta may return string).
        $user_id = $user_id ? (int) $user_id : 0;
        
        if ($user_id <= 0) {
            // Try getting from product object as fallback.
            $product = wc_get_product($product_id);
            if ($product && method_exists($product, 'get_auction_current_bider')) {
                $user_id = $product->get_auction_current_bider();
                $user_id = $user_id ? (int) $user_id : 0;
            }
            
            if ($user_id <= 0) {
                error_log('Phlex: ERROR - No winner found for auction ' . $product_id . ' in send_auction_win_notification');
                return;
            }
        }
        error_log('Phlex: Winner ID for auction ' . $product_id . ': ' . $user_id);

        // Check if we already sent notification (within last hour) to avoid duplicates.
        global $wpdb;
        $product_title = get_the_title($product_id);
        
        if (empty($product_title)) {
            $product = wc_get_product($product_id);
            $product_title = $product ? $product->get_name() : '';
        }
        
        if (empty($product_title)) {
            error_log('Phlex: ERROR - Could not get product title for auction ' . $product_id);
            return;
        }
        
        error_log('Phlex: Product title: ' . $product_title);
        
        $existing_message = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$this->table_name}
            WHERE user_id = %d
            AND type = 'auction_win'
            AND message LIKE %s
            AND created_at >= DATE_SUB(NOW(), INTERVAL 1 HOUR)",
            $user_id,
            '%' . $wpdb->esc_like($product_title) . '%'
        ));

        if ($existing_message > 0) {
            error_log('Phlex: Win notification already sent for auction ' . $product_id . ' to user ' . $user_id . ' (skipping duplicate)');
            return;
        }

        // Get product data.
        $product = wc_get_product($product_id);
        if (!$product) {
            // Fallback to meta if product not accessible.
            $winning_bid = get_post_meta($product_id, '_auction_current_bid', true);
            $winning_bid = $winning_bid ? (float) $winning_bid : 0;
            error_log('Phlex: WARNING - Product object not accessible, using meta for bid: ' . $winning_bid);
        } else {
            $product_title = $product->get_name();
            $winning_bid = $product->get_curent_bid();
            error_log('Phlex: Winning bid: ' . $winning_bid);
        }

        $payment_url = add_query_arg('pay-auction', $product_id, wc_get_checkout_url());
        error_log('Phlex: Payment URL: ' . $payment_url);

        // Send email to winner.
        error_log('Phlex: Attempting to send email to user ' . $user_id);
        $email_sent = $this->send_auction_win_email($user_id, $product_id, $product_title, $winning_bid);
        error_log('Phlex: Auction win email sent to user ' . $user_id . ' for auction ' . $product_id . ': ' . ($email_sent ? 'SUCCESS' : 'FAILED'));

        // Create dashboard message.
        $title = __('Auction Win - Payment Required', 'phlex-theme');
        $message = sprintf(
            __('Congratulations! You have won the auction for "%s" with a winning bid of %s. Please complete your payment to secure your purchase.', 'phlex-theme'),
            $product_title,
            wc_price($winning_bid)
        );

        error_log('Phlex: Creating dashboard message for user ' . $user_id);
        $message_id = $this->create_message(
            $user_id,
            'auction_win',
            $title,
            $message,
            $payment_url,
            __('Pay Now', 'phlex-theme')
        );

        if ($message_id) {
            error_log('Phlex: SUCCESS - Auction win message created for user ' . $user_id . ' for auction ' . $product_id . ': Message ID ' . $message_id);
        } else {
            error_log('Phlex: ERROR - Failed to create dashboard message for user ' . $user_id . ' for auction ' . $product_id);
        }
        
        // Trigger plugin's notification hook if it exists (for compatibility).
        do_action('woocommerce_simple_auction_won_notification', $product_id);
        error_log('Phlex: Triggered woocommerce_simple_auction_won_notification hook for product ' . $product_id);
    }
    
    /**
     * Trigger product creation when auction closes (called directly from hook).
     * This ensures product creation happens even if Auction_Handler hook doesn't fire.
     *
     * @param int $product_id Product ID.
     * @return void
     */
    public function trigger_product_creation_on_close(int $product_id): void
    {
        error_log('Phlex: trigger_product_creation_on_close called for product ID: ' . $product_id);
        
        // Get the Auction_Handler instance and call its method directly.
        $auction_handler = \Phlex_Theme\Auction_Handler::get_instance();
        if ($auction_handler) {
            error_log('Phlex: Calling create_product_from_auction via Messages_Handler');
            $auction_handler->create_product_from_auction($product_id);
        } else {
            error_log('Phlex: ERROR - Auction_Handler instance not available');
        }
    }

    /**
     * Create auction win message (from woocommerce_simple_auction_won_notification hook - backup).
     *
     * @param int $product_id Product ID.
     * @return void
     */
    public function create_auction_win_message(int $product_id): void
    {
        // This is a backup hook in case the main one doesn't fire.
        // Check if we already created a message to avoid duplicates.
        global $wpdb;
        
        $product = wc_get_product($product_id);
        if (!$product || !method_exists($product, 'get_auction_current_bider')) {
            return;
        }

        $user_id = $product->get_auction_current_bider();
        if (!$user_id) {
            return;
        }

        $product_title = $product->get_name();
        
        // Check if message already exists (within last hour).
        $existing_message = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$this->table_name}
            WHERE user_id = %d
            AND type = 'auction_win'
            AND message LIKE %s
            AND created_at >= DATE_SUB(NOW(), INTERVAL 1 HOUR)",
            $user_id,
            '%' . $wpdb->esc_like($product_title) . '%'
        ));

        if ($existing_message > 0) {
            return;
        }

        // If no message exists, create one.
        $this->handle_auction_won($product_id);
    }

    /**
     * Handle auction closed event - notify users who lost.
     *
     * @param int $product_id Product ID.
     * @return void
     */
    public function handle_auction_closed(int $product_id): void
    {
        $product = wc_get_product($product_id);

        if (!$product || !method_exists($product, 'get_type') || $product->get_type() !== 'auction') {
            return;
        }

        $auction_closed = $product->get_meta('_auction_closed', true);
        $winner_id = $product->get_auction_current_bider();
        
        // Ensure winner_id is an integer.
        $winner_id = $winner_id ? (int) $winner_id : 0;
        
        // Only notify losers if auction was won (closed = '2').
        // If auction failed (closed = '1'), no one won, so no need to notify.
        if ($auction_closed !== '2' || $winner_id <= 0) {
            return;
        }

        global $wpdb;

        // Get all participants who placed bids but didn't win.
        $participants = $wpdb->get_col($wpdb->prepare(
            "SELECT DISTINCT userid 
            FROM {$wpdb->prefix}simple_auction_log 
            WHERE auction_id = %d
            AND userid > 0
            AND userid != %d",
            $product_id,
            $winner_id
        ));

        if (empty($participants)) {
            return;
        }

        $product_title = $product->get_name();
        $winning_bid = $product->get_curent_bid();

        foreach ($participants as $user_id) {
            $user_id = (int) $user_id;
            if ($user_id <= 0) {
                continue;
            }

            // Check if we already sent notification (within last hour).
            $existing_message = $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM {$this->table_name}
                WHERE user_id = %d
                AND type = 'auction_lost'
                AND message LIKE %s
                AND created_at >= DATE_SUB(NOW(), INTERVAL 1 HOUR)",
                $user_id,
                '%' . $wpdb->esc_like($product_title) . '%'
            ));

            if ($existing_message > 0) {
                continue;
            }

            // Send email to loser.
            $this->send_auction_lost_email($user_id, $product_id, $product_title, $winning_bid);

            // Create dashboard message.
            $title = __('Auction Ended - You Did Not Win', 'phlex-theme');
            $message = sprintf(
                __('The auction "%s" has ended. Unfortunately, you did not win this auction. The winning bid was %s.', 'phlex-theme'),
                $product_title,
                wc_price($winning_bid)
            );

            $this->create_message(
                $user_id,
                'auction_lost',
                $title,
                $message,
                get_permalink($product_id),
                __('View Auction', 'phlex-theme')
            );
        }
    }

    /**
     * Send email to user about auction win.
     *
     * @param int $user_id User ID.
     * @param int $product_id Product ID.
     * @param string $product_title Product title.
     * @param float $winning_bid Winning bid amount.
     * @return bool True if email was sent successfully.
     */
    private function send_auction_win_email(int $user_id, int $product_id, string $product_title, float $winning_bid): bool
    {
        error_log('Phlex: send_auction_win_email called for user ' . $user_id . ', product ' . $product_id);
        
        $user = get_userdata($user_id);
        if (!$user) {
            error_log('Phlex: ERROR - User ' . $user_id . ' not found');
            return false;
        }
        
        if (empty($user->user_email)) {
            error_log('Phlex: ERROR - User ' . $user_id . ' has no email address');
            return false;
        }

        $subject = sprintf(
            __('Congratulations! You Won the Auction: %s', 'phlex-theme'),
            $product_title
        );

        $payment_url = add_query_arg('pay-auction', $product_id, wc_get_checkout_url());

        $message = sprintf(
            __('Hello %s,<br><br>Congratulations! You have won the auction for "%s" with a winning bid of %s.<br><br>Please complete your payment to secure your purchase by clicking the link below:<br><a href="%s">Pay Now</a><br><br>Best regards,<br>%s', 'phlex-theme'),
            $user->display_name,
            $product_title,
            wc_price($winning_bid),
            $payment_url,
            get_bloginfo('name')
        );

        $headers = ['Content-Type: text/html; charset=UTF-8'];
        
        error_log('Phlex: Sending email to ' . $user->user_email . ' with subject: ' . $subject);
        $sent = wp_mail($user->user_email, $subject, $message, $headers);
        
        if ($sent) {
            error_log('Phlex: SUCCESS - Email sent to ' . $user->user_email);
        } else {
            error_log('Phlex: ERROR - Failed to send email to ' . $user->user_email);
            // Log last error if available.
            global $phpmailer;
            if (isset($phpmailer) && !empty($phpmailer->ErrorInfo)) {
                error_log('Phlex: PHPMailer error: ' . $phpmailer->ErrorInfo);
            }
        }
        
        return $sent;
    }

    /**
     * Send email to user about auction loss.
     *
     * @param int $user_id User ID.
     * @param int $product_id Product ID.
     * @param string $product_title Product title.
     * @param float $winning_bid Winning bid amount.
     * @return bool True if email was sent successfully.
     */
    private function send_auction_lost_email(int $user_id, int $product_id, string $product_title, float $winning_bid): bool
    {
        $user = get_userdata($user_id);
        if (!$user) {
            return false;
        }

        $subject = sprintf(
            __('Auction Ended: %s', 'phlex-theme'),
            $product_title
        );

        $message = sprintf(
            __('Hello %s,<br><br>The auction "%s" has ended. Unfortunately, you did not win this auction. The winning bid was %s.<br><br>Thank you for participating!<br><br>Best regards,<br>%s', 'phlex-theme'),
            $user->display_name,
            $product_title,
            wc_price($winning_bid),
            get_bloginfo('name')
        );

        $headers = ['Content-Type: text/html; charset=UTF-8'];
        $sent = wp_mail($user->user_email, $subject, $message, $headers);
        
        if (!$sent && defined('WP_DEBUG') && WP_DEBUG) {
            error_log('Phlex: Failed to send auction lost email to ' . $user->user_email);
        }
        
        return $sent;
    }

    /**
     * Create order status message.
     *
     * @param int $order_id Order ID.
     * @param string $old_status Old status.
     * @param string $new_status New status.
     * @param \WC_Order $order Order object.
     * @return void
     */
    public function create_order_status_message(int $order_id, string $old_status, string $new_status, \WC_Order $order): void
    {
        $user_id = $order->get_user_id();

        if (!$user_id) {
            return;
        }

        $order_number = $order->get_order_number();
        $order_url = $order->get_view_order_url();

        $status_labels = [
            'pending' => __('Pending', 'phlex-theme'),
            'processing' => __('Processing', 'phlex-theme'),
            'on-hold' => __('On Hold', 'phlex-theme'),
            'completed' => __('Completed', 'phlex-theme'),
            'cancelled' => __('Cancelled', 'phlex-theme'),
            'refunded' => __('Refunded', 'phlex-theme'),
            'failed' => __('Failed', 'phlex-theme'),
        ];

        $status_label = $status_labels[$new_status] ?? ucfirst($new_status);

        $title = sprintf(__('Order #%s Status Update', 'phlex-theme'), $order_number);
        $message = sprintf(
            __('Your order #%s status has been updated to: %s', 'phlex-theme'),
            $order_number,
            $status_label
        );

        $this->create_message(
            $user_id,
            'order_status',
            $title,
            $message,
            $order_url,
            __('View Order', 'phlex-theme')
        );
    }

    /**
     * Create password change message.
     *
     * @param int $user_id User ID.
     * @return void
     */
    public function create_password_change_message(int $user_id): void
    {
        // Prevent duplicate messages within 60 seconds.
        $transient_key = 'phlex_password_change_msg_' . $user_id;
        if (get_transient($transient_key)) {
            return;
        }

        // Also check database for recent duplicate messages (within last minute).
        global $wpdb;
        $recent_message = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$this->table_name}
            WHERE user_id = %d
            AND type = 'password_change'
            AND title = %s
            AND created_at >= DATE_SUB(NOW(), INTERVAL 1 MINUTE)",
            $user_id,
            __('Password Changed', 'phlex-theme')
        ));

        if ($recent_message > 0) {
            return;
        }

        // Set transient for 60 seconds to prevent duplicates.
        set_transient($transient_key, true, 60);

        $title = __('Password Changed', 'phlex-theme');
        $message = __('Your account password has been successfully changed. If you did not make this change, please contact us immediately.', 'phlex-theme');

        $this->create_message(
            $user_id,
            'password_change',
            $title,
            $message,
            wc_get_account_endpoint_url('settings'),
            __('View Settings', 'phlex-theme')
        );
    }

    /**
     * Create profile update message.
     *
     * @param int $user_id User ID.
     * @param object $old_user_data Old user data.
     * @return void
     */
    public function create_profile_update_message(int $user_id, object $old_user_data): void
    {
        // Only create message if profile was actually updated (not just a login).
        if (did_action('wp_login')) {
            return;
        }

        // Prevent duplicate messages within 60 seconds (profile_update can fire multiple times).
        $transient_key = 'phlex_profile_update_msg_' . $user_id;
        if (get_transient($transient_key)) {
            return;
        }

        // Also check database for recent duplicate messages (within last minute).
        global $wpdb;
        $recent_message = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$this->table_name}
            WHERE user_id = %d
            AND type = 'profile_update'
            AND title = %s
            AND created_at >= DATE_SUB(NOW(), INTERVAL 1 MINUTE)",
            $user_id,
            __('Profile Updated', 'phlex-theme')
        ));

        if ($recent_message > 0) {
            return;
        }

        // Set transient for 60 seconds to prevent duplicates.
        set_transient($transient_key, true, 60);

        $title = __('Profile Updated', 'phlex-theme');
        $message = __('Your profile information has been successfully updated.', 'phlex-theme');

        $this->create_message(
            $user_id,
            'profile_update',
            $title,
            $message,
            wc_get_account_endpoint_url('edit-account'),
            __('View Profile', 'phlex-theme')
        );
    }

    /**
     * Check for verification status changes before update.
     *
     * @param null|bool $check Whether to allow updating metadata for the given type.
     * @param int $user_id User ID.
     * @param string $meta_key Meta key.
     * @param mixed $meta_value Meta value.
     * @param mixed $prev_value Previous value.
     * @return null|bool Return value (null to allow update).
     */
    public function check_verification_status_before_update($check, int $user_id, string $meta_key, $meta_value, $prev_value)
    {
        if ($meta_key !== 'vendor_verification_status') {
            return $check;
        }

        $old_status = $prev_value ?: get_user_meta($user_id, 'vendor_verification_status', true);
        
        // If old status is the same as new, don't create message.
        if ($old_status === $meta_value) {
            return $check;
        }

        $new_status = $meta_value;

        // Schedule message creation after meta is updated.
        add_action('updated_user_meta', function($meta_id, $user_id_check, $meta_key_check, $meta_value_check) use ($user_id, $new_status, $old_status) {
            if ($user_id_check === $user_id && $meta_key_check === 'vendor_verification_status') {
                $this->create_verification_status_message($user_id, $old_status, $new_status);
            }
        }, 10, 4);

        return $check;
    }

    /**
     * Create verification status message.
     *
     * @param int $user_id User ID.
     * @param string $old_status Old verification status.
     * @param string $new_status New verification status.
     * @return void
     */
    private function create_verification_status_message(int $user_id, string $old_status, string $new_status): void
    {
        if ($new_status === 'approved') {
            $title = __('Verification Approved', 'phlex-theme');
            $message = __('Congratulations! Your reseller verification has been approved. You can now access all vendor features.', 'phlex-theme');
        } elseif ($new_status === 'rejected') {
            $title = __('Verification Rejected', 'phlex-theme');
            $message = __('Your reseller verification request has been rejected. Please review your information and try again.', 'phlex-theme');
        } elseif ($new_status === 'pending') {
            // Only create message if it's a new submission (old status was empty or different).
            if (empty($old_status) || $old_status === 'rejected') {
                $title = __('Verification Pending', 'phlex-theme');
                $message = __('Your reseller verification request is being reviewed. We will notify you once a decision has been made.', 'phlex-theme');
            } else {
                return;
            }
        } else {
            return;
        }

        $this->create_message(
            $user_id,
            'verification',
            $title,
            $message,
            wc_get_account_endpoint_url('verify-yourself'),
            __('View Status', 'phlex-theme')
        );
    }

    /**
     * Schedule payment reminder cron job.
     *
     * @return void
     */
    public function schedule_payment_reminders(): void
    {
        if (!wp_next_scheduled('phlex_payment_reminder_cron')) {
            // Run every 6 hours to check for payment reminders.
            wp_schedule_event(time(), 'phlex_6hours', 'phlex_payment_reminder_cron');
        }
        
        // Register custom 6-hour interval.
        add_filter('cron_schedules', function($schedules) {
            $schedules['phlex_6hours'] = [
                'interval' => 6 * HOUR_IN_SECONDS,
                'display' => __('Every 6 Hours', 'phlex-theme')
            ];
            return $schedules;
        });
    }
    
    /**
     * Schedule payment reminders for a specific auction after win.
     *
     * @param int $product_id Auction product ID.
     * @return void
     */
    private function schedule_payment_reminders_for_auction(int $product_id): void
    {
        $product = wc_get_product($product_id);
        if (!$product || !method_exists($product, 'get_type') || $product->get_type() !== 'auction') {
            return;
        }
        
        $winner_id = $product->get_auction_current_bider();
        if (!$winner_id) {
            return;
        }
        
        $auction_dates_to = $product->get_meta('_auction_dates_to', true);
        if (empty($auction_dates_to)) {
            return;
        }
        
        $end_timestamp = strtotime($auction_dates_to);
        $automatic_relist = $product->get_meta('_auction_automatic_relist', true);
        $relist_not_paid_time = $product->get_meta('_auction_relist_not_paid_time', true);
        
        // Calculate reminder schedule.
        $reminder_count = 0;
        $max_reminders = 0;
        
        if ($automatic_relist === 'yes' && !empty($relist_not_paid_time)) {
            // Condition 1: Auto-relist enabled - send reminders every 6 hours until relist time.
            $relist_timestamp = $end_timestamp + ($relist_not_paid_time * HOUR_IN_SECONDS);
            $max_reminders = floor(($relist_timestamp - $end_timestamp) / (6 * HOUR_IN_SECONDS));
        } else {
            // Condition 2: Auto-relist disabled - send one reminder after 6 hours.
            $max_reminders = 1;
        }
        
        // Schedule reminders at 6-hour intervals.
        for ($i = 1; $i <= $max_reminders; $i++) {
            $reminder_time = $end_timestamp + ($i * 6 * HOUR_IN_SECONDS);
            
            // Don't schedule if it's in the past.
            if ($reminder_time <= time()) {
                continue;
            }
            
            // Schedule single reminder event.
            $hook_name = 'phlex_send_payment_reminder';
            $args = [$product_id, $winner_id];
            
            // Check if already scheduled to avoid duplicates.
            $scheduled = wp_next_scheduled($hook_name, $args);
            if ($scheduled && abs($scheduled - $reminder_time) < 60) {
                continue; // Already scheduled at this time.
            }
            
            wp_schedule_single_event($reminder_time, $hook_name, $args);
            
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log(sprintf(
                    'Phlex: Scheduled payment reminder #%d for auction %d at %s',
                    $i,
                    $product_id,
                    date('Y-m-d H:i:s', $reminder_time)
                ));
            }
        }
        
        // If auto-relist disabled, schedule admin notification after first reminder.
        if ($automatic_relist !== 'yes' && $max_reminders > 0) {
            $admin_notification_time = $end_timestamp + (6 * HOUR_IN_SECONDS) + 300; // 5 minutes after first reminder.
            wp_schedule_single_event($admin_notification_time, 'phlex_send_admin_payment_notification', [$product_id]);
        }
    }
    
    /**
     * Send a single payment reminder (called by scheduled event).
     *
     * @param int $product_id Auction product ID.
     * @param int $winner_id Winner user ID.
     * @return void
     */
    public function send_single_payment_reminder(int $product_id, int $winner_id): void
    {
        // Check if payment was already made.
        $auction_payed = get_post_meta($product_id, '_auction_payed', true);
        if ($auction_payed === '1') {
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('Phlex: Payment already made for auction ' . $product_id . ', skipping reminder');
            }
            return;
        }
        
        // Check if auction was relisted.
        $auction_relisted = get_post_meta($product_id, '_auction_relisted', true);
        if (!empty($auction_relisted)) {
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('Phlex: Auction ' . $product_id . ' was relisted, skipping reminder');
            }
            return;
        }
        
        $product = wc_get_product($product_id);
        if (!$product || !method_exists($product, 'get_type') || $product->get_type() !== 'auction') {
            return;
        }
        
        $product_title = $product->get_name();
        $winning_bid = $product->get_curent_bid();
        $auction_dates_to = $product->get_meta('_auction_dates_to', true);
        $automatic_relist = $product->get_meta('_auction_automatic_relist', true);
        $relist_not_paid_time = $product->get_meta('_auction_relist_not_paid_time', true);
        
        // Calculate payment deadline.
        $payment_deadline = '';
        if ($automatic_relist === 'yes' && !empty($relist_not_paid_time)) {
            $deadline_timestamp = strtotime($auction_dates_to) + ($relist_not_paid_time * HOUR_IN_SECONDS);
            $payment_deadline = date_i18n(get_option('date_format') . ' ' . get_option('time_format'), $deadline_timestamp);
        }
        
        // Check if we already sent a reminder in the last 5 hours (to avoid duplicates).
        global $wpdb;
        $recent_reminder = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$this->table_name}
            WHERE user_id = %d
            AND type = 'payment_reminder'
            AND message LIKE %s
            AND created_at >= DATE_SUB(NOW(), INTERVAL 5 HOUR)",
            $winner_id,
            '%' . $wpdb->esc_like($product_title) . '%'
        ));
        
        if ($recent_reminder > 0) {
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('Phlex: Recent reminder already sent for auction ' . $product_id);
            }
            return;
        }
        
        $payment_url = add_query_arg('pay-auction', $product_id, wc_get_checkout_url());
        
        // Send email.
        $this->send_payment_reminder_email($winner_id, $product_id, $product_title, $winning_bid, $payment_deadline);
        
        // Create dashboard message.
        $title = __('Payment Reminder - Auction Win', 'phlex-theme');
        $message = sprintf(
            __('This is a reminder that payment is still pending for your auction win: "%s" (Winning bid: %s).', 'phlex-theme'),
            $product_title,
            wc_price($winning_bid)
        );
        
        if (!empty($payment_deadline)) {
            $message .= ' ' . sprintf(__('Payment deadline: %s', 'phlex-theme'), $payment_deadline);
        }
        
        $this->create_message(
            $winner_id,
            'payment_reminder',
            $title,
            $message,
            $payment_url,
            __('Pay Now', 'phlex-theme')
        );
        
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log('Phlex: Payment reminder sent to user ' . $winner_id . ' for auction ' . $product_id);
        }
    }
    
    /**
     * Send admin notification about pending payment (auto-relist disabled).
     *
     * @param int $product_id Auction product ID.
     * @return void
     */
    public function send_admin_payment_notification(int $product_id): void
    {
        // Check if payment was already made.
        $auction_payed = get_post_meta($product_id, '_auction_payed', true);
        if ($auction_payed === '1') {
            return;
        }
        
        $product = wc_get_product($product_id);
        if (!$product || !method_exists($product, 'get_type') || $product->get_type() !== 'auction') {
            return;
        }
        
        $winner_id = $product->get_auction_current_bider();
        if (!$winner_id) {
            return;
        }
        
        // Check if we already sent admin notification.
        global $wpdb;
        $product_title = $product->get_name();
        $recent_notification = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$this->table_name}
            WHERE type = 'admin_payment_notification'
            AND message LIKE %s
            AND created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)",
            '%' . $wpdb->esc_like($product_title) . '%'
        ));
        
        if ($recent_notification > 0) {
            return;
        }
        
        $winning_bid = $product->get_curent_bid();
        $user = get_userdata($winner_id);
        
        $this->send_admin_pending_payment_email($product_id, $winner_id, $product_title, $winning_bid);
        
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log('Phlex: Admin payment notification sent for auction ' . $product_id);
        }
    }
    
    /**
     * Send payment reminder email to winner.
     *
     * @param int $user_id User ID.
     * @param int $product_id Product ID.
     * @param string $product_title Product title.
     * @param float $winning_bid Winning bid amount.
     * @param string $payment_deadline Payment deadline (optional).
     * @return bool True if email was sent successfully.
     */
    private function send_payment_reminder_email(int $user_id, int $product_id, string $product_title, float $winning_bid, string $payment_deadline = ''): bool
    {
        $user = get_userdata($user_id);
        if (!$user) {
            return false;
        }
        
        $subject = sprintf(
            __('Payment Reminder - Auction Win: %s', 'phlex-theme'),
            $product_title
        );
        
        $payment_url = add_query_arg('pay-auction', $product_id, wc_get_checkout_url());
        
        $message = sprintf(
            __('Hello %s,<br><br>This is a reminder that payment is still pending for your auction win:<br><br><strong>Auction:</strong> %s<br><strong>Winning Bid:</strong> %s', 'phlex-theme'),
            $user->display_name,
            $product_title,
            wc_price($winning_bid)
        );
        
        if (!empty($payment_deadline)) {
            $message .= '<br><strong>Payment Deadline:</strong> ' . esc_html($payment_deadline);
        }
        
        $message .= '<br><br>Please complete your payment by clicking the link below:<br><a href="' . esc_url($payment_url) . '">Pay Now</a><br><br>Best regards,<br>' . get_bloginfo('name');
        
        $headers = ['Content-Type: text/html; charset=UTF-8'];
        $sent = wp_mail($user->user_email, $subject, $message, $headers);
        
        if (!$sent && defined('WP_DEBUG') && WP_DEBUG) {
            error_log('Phlex: Failed to send payment reminder email to ' . $user->user_email);
        }
        
        return $sent;
    }

    /**
     * Send payment reminders for unpaid auction wins.
     *
     * Handles Condition 1 and Condition 2:
     * - Condition 1: If automatic relist enabled, keep notifying until relist
     * - Condition 2: If relist not enabled, send daily reminders for 48 hours
     *
     * @return void
     */
    public function send_payment_reminders(): void
    {
        if (!class_exists('WooCommerce') || !function_exists('wc_get_product')) {
            return;
        }

        global $wpdb;

        // Get all auction products that are closed and have a winner but no payment.
        $auction_products = $wpdb->get_results(
            "SELECT p.ID, p.post_title, p.post_date, 
                    pm1.meta_value as winner_id, 
                    pm2.meta_value as current_bid,
                    pm3.meta_value as auction_closed,
                    pm4.meta_value as automatic_relist,
                    pm5.meta_value as auction_dates_to,
                    pm6.meta_value as auction_relisted
            FROM {$wpdb->posts} p
            INNER JOIN {$wpdb->postmeta} pm1 ON p.ID = pm1.post_id AND pm1.meta_key = '_auction_current_bider'
            INNER JOIN {$wpdb->postmeta} pm2 ON p.ID = pm2.post_id AND pm2.meta_key = '_auction_current_bid'
            LEFT JOIN {$wpdb->postmeta} pm3 ON p.ID = pm3.post_id AND pm3.meta_key = '_auction_payed'
            LEFT JOIN {$wpdb->postmeta} pm4 ON p.ID = pm4.post_id AND pm4.meta_key = '_auction_closed'
            LEFT JOIN {$wpdb->postmeta} pm5 ON p.ID = pm5.post_id AND pm5.meta_key = '_auction_automatic_relist'
            LEFT JOIN {$wpdb->postmeta} pm6 ON p.ID = pm6.post_id AND pm6.meta_key = '_auction_dates_to'
            LEFT JOIN {$wpdb->postmeta} pm7 ON p.ID = pm7.post_id AND pm7.meta_key = '_auction_relisted'
            WHERE p.post_type = 'product'
            AND p.post_status = 'publish'
            AND pm1.meta_value > 0
            AND (pm3.meta_value IS NULL OR pm3.meta_value != '1')
            AND pm4.meta_value = '2'"
        );

        foreach ($auction_products as $auction) {
            $user_id = (int) $auction->winner_id;
            $product_id = (int) $auction->ID;
            $product_title = $auction->post_title;
            $winning_bid = (float) $auction->current_bid;
            $automatic_relist = $auction->automatic_relist === 'yes';
            $auction_dates_to = $auction->auction_dates_to;
            $is_relisted = !empty($auction->auction_relisted);
            
            // Condition 1: If automatic relist enabled and already relisted, skip reminders.
            if ($automatic_relist && $is_relisted) {
                continue;
            }
            
            // Condition 2: If relist not enabled, check if 48 hours have passed.
            if (!$automatic_relist && !empty($auction_dates_to)) {
                $end_time = strtotime($auction_dates_to);
                $hours_since_end = (time() - $end_time) / 3600;
                
                // If more than 48 hours, skip daily reminders (handled by check_48_hour_deadline).
                if ($hours_since_end > 48) {
                    continue;
                }
            }
            
            // Condition 1: If automatic relist enabled but not yet relisted, send reminder.
            if ($automatic_relist && !$is_relisted) {
                // Check if we already sent a reminder today.
                $recent_reminder = $wpdb->get_var($wpdb->prepare(
                    "SELECT COUNT(*) FROM {$this->table_name}
                    WHERE user_id = %d
                    AND type = 'payment_reminder'
                    AND message LIKE %s
                    AND created_at >= DATE_SUB(NOW(), INTERVAL 1 DAY)",
                    $user_id,
                    '%' . $wpdb->esc_like($product_title) . '%'
                ));

                if ($recent_reminder > 0) {
                    continue;
                }
            } else {
                // Condition 2: If relist not enabled, check if we sent a reminder today.
                $recent_reminder = $wpdb->get_var($wpdb->prepare(
                    "SELECT COUNT(*) FROM {$this->table_name}
                    WHERE user_id = %d
                    AND type = 'payment_reminder'
                    AND message LIKE %s
                    AND created_at >= DATE_SUB(NOW(), INTERVAL 1 DAY)",
                    $user_id,
                    '%' . $wpdb->esc_like($product_title) . '%'
                ));

                if ($recent_reminder > 0) {
                    continue;
                }
            }

            $payment_url = add_query_arg('pay-auction', $product_id, wc_get_checkout_url());

            $title = __('Payment Reminder - Auction Win', 'phlex-theme');
            $message = sprintf(
                __('This is a reminder that payment is still pending for your auction win: "%s" (Winning bid: %s). Please complete your payment to secure your purchase.', 'phlex-theme'),
                $product_title,
                wc_price($winning_bid)
            );

            $this->create_message(
                $user_id,
                'payment_reminder',
                $title,
                $message,
                $payment_url,
                __('Pay Now', 'phlex-theme')
            );
        }
    }

    /**
     * Check for 48-hour deadline and send final reminders (Condition 2).
     *
     * @return void
     */
    public function check_48_hour_deadline(): void
    {
        if (!class_exists('WooCommerce') || !function_exists('wc_get_product')) {
            return;
        }

        global $wpdb;

        // Get auctions where relist is not enabled, payment not made, and 48 hours have passed.
        $auction_products = $wpdb->get_results(
            "SELECT p.ID, p.post_title, 
                    pm1.meta_value as winner_id, 
                    pm2.meta_value as current_bid,
                    pm3.meta_value as auction_dates_to,
                    pm4.meta_value as automatic_relist
            FROM {$wpdb->posts} p
            INNER JOIN {$wpdb->postmeta} pm1 ON p.ID = pm1.post_id AND pm1.meta_key = '_auction_current_bider'
            INNER JOIN {$wpdb->postmeta} pm2 ON p.ID = pm2.post_id AND pm2.meta_key = '_auction_current_bid'
            LEFT JOIN {$wpdb->postmeta} pm3 ON p.ID = pm3.post_id AND pm3.meta_key = '_auction_payed'
            LEFT JOIN {$wpdb->postmeta} pm4 ON p.ID = pm4.post_id AND pm4.meta_key = '_auction_closed'
            LEFT JOIN {$wpdb->postmeta} pm5 ON p.ID = pm5.post_id AND pm5.meta_key = '_auction_dates_to'
            LEFT JOIN {$wpdb->postmeta} pm6 ON p.ID = pm6.post_id AND pm6.meta_key = '_auction_automatic_relist'
            WHERE p.post_type = 'product'
            AND p.post_status = 'publish'
            AND pm1.meta_value > 0
            AND (pm3.meta_value IS NULL OR pm3.meta_value != '1')
            AND pm4.meta_value = '2'
            AND (pm6.meta_value IS NULL OR pm6.meta_value != 'yes')
            AND pm5.meta_value IS NOT NULL
            AND STR_TO_DATE(pm5.meta_value, '%Y-%m-%d %H:%i:%s') < DATE_SUB(NOW(), INTERVAL 48 HOUR)"
        );

        foreach ($auction_products as $auction) {
            $user_id = (int) $auction->winner_id;
            $product_id = (int) $auction->ID;
            $product_title = $auction->post_title;
            $winning_bid = (float) $auction->current_bid;
            
            // Check if we already sent the final reminder.
            $final_reminder_sent = $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM {$this->table_name}
                WHERE user_id = %d
                AND type = 'payment_final_reminder'
                AND message LIKE %s",
                $user_id,
                '%' . $wpdb->esc_like($product_title) . '%'
            ));

            if ($final_reminder_sent > 0) {
                continue;
            }

            // Send email to admin.
            $this->send_admin_pending_payment_email($product_id, $user_id, $product_title, $winning_bid);
            
            // Send email to user (final reminder).
            $this->send_user_final_payment_reminder_email($user_id, $product_id, $product_title, $winning_bid);
            
            // Create dashboard message for user.
            $title = __('Final Payment Reminder - Auction Win', 'phlex-theme');
            $message = sprintf(
                __('This is your final reminder that payment is still pending for your auction win: "%s" (Winning bid: %s). Please complete your payment immediately.', 'phlex-theme'),
                $product_title,
                wc_price($winning_bid)
            );

            $this->create_message(
                $user_id,
                'payment_final_reminder',
                $title,
                $message,
                add_query_arg('pay-auction', $product_id, wc_get_checkout_url()),
                __('Pay Now', 'phlex-theme')
            );
        }
    }

    /**
     * Handle auction relist (Condition 1) - called from woocommerce_simple_auction_do_relist hook.
     *
     * @param int $post_id The auction product ID.
     * @param string|null $relist_from Relist start date.
     * @param string|null $relist_to Relist end date.
     * @return void
     */
    public function handle_auction_relist(int $post_id, ?string $relist_from = null, ?string $relist_to = null): void
    {
        // Check if this is a not-paid relist by checking if there was a winner before relist.
        // The meta is cleared during relist, so we need to check before it's cleared.
        // This hook fires before the relist happens, so we can still get the winner.
        $this->handle_auction_relist_not_paid($post_id);
    }

    /**
     * Handle auction relist for not paid auctions (Condition 1).
     *
     * @param int $post_id The auction product ID.
     * @return void
     */
    public function handle_auction_relist_not_paid(int $post_id): void
    {
        global $wpdb;
        
        $product = wc_get_product($post_id);
        
        if (!$product || !method_exists($product, 'get_type') || $product->get_type() !== 'auction') {
            return;
        }

        // Check if automatic relist is enabled.
        $automatic_relist = $product->get_meta('_auction_automatic_relist', true);
        
        // Only handle if automatic relist was enabled.
        if ($automatic_relist !== 'yes') {
            return;
        }

        // Get the relist timestamp.
        $is_relisted = $product->get_meta('_auction_relisted', true);
        
        if (empty($is_relisted)) {
            return;
        }

        // Get the highest bid before relist from auction log.
        // This should be the winner before relist.
        $last_bid = $wpdb->get_row($wpdb->prepare(
            "SELECT userid, bid 
            FROM {$wpdb->prefix}simple_auction_log 
            WHERE auction_id = %d 
            AND CAST(date AS DATETIME) < %s
            ORDER BY bid DESC, date DESC 
            LIMIT 1",
            $post_id,
            $is_relisted
        ));

        if (!$last_bid || !$last_bid->userid) {
            return;
        }

        $winner_id = (int) $last_bid->userid;
        $product_title = $product->get_name();
        $winning_bid = (float) $last_bid->bid;

        // Check if we already sent notification for this relist (within last hour).
        $recent_notification = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$this->table_name}
            WHERE user_id = %d
            AND type = 'auction_relisted'
            AND message LIKE %s
            AND created_at >= DATE_SUB(NOW(), INTERVAL 1 HOUR)",
            $winner_id,
            '%' . $wpdb->esc_like($product_title) . '%'
        ));

        if ($recent_notification > 0) {
            return;
        }

        // Send email to winner.
        $this->send_auction_relist_email($winner_id, $post_id, $product_title, $winning_bid);

        // Create dashboard message for winner.
        $title = __('Auction Relisted - Payment Not Received', 'phlex-theme');
        $message = sprintf(
            __('The auction "%s" has been relisted because payment was not received. Your winning bid of %s is no longer valid.', 'phlex-theme'),
            $product_title,
            wc_price($winning_bid)
        );

        $this->create_message(
            $winner_id,
            'auction_relisted',
            $title,
            $message,
            get_permalink($post_id),
            __('View Auction', 'phlex-theme')
        );
    }

    /**
     * Handle auction trash/deletion (Condition 3).
     *
     * @param int $post_id The auction product ID.
     * @return void
     */
    public function handle_auction_trash(int $post_id): void
    {
        // Check post type first before trying to get product.
        $post_type = get_post_type($post_id);
        if ($post_type !== 'product') {
            return;
        }

        // Debug logging (remove in production if needed).
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log('Phlex: handle_auction_trash called for post ID: ' . $post_id);
        }

        // Check if it's an auction product by checking taxonomy first.
        $terms = wp_get_object_terms($post_id, 'product_type', ['fields' => 'slugs']);
        if (empty($terms) || !in_array('auction', $terms, true)) {
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('Phlex: Post ' . $post_id . ' is not an auction product');
            }
            return;
        }

        // Get product data - try wc_get_product first, fallback to direct meta.
        $product = wc_get_product($post_id);
        $is_product_loaded = $product && method_exists($product, 'get_type');

        if ($is_product_loaded && $product->get_type() === 'auction') {
            // Product is accessible and is an auction.
            $product_title = $product->get_name();
            $winner_id = $product->get_auction_current_bider();
            $auction_closed = $product->get_meta('_auction_closed', true);
            $auction_payed = $product->get_meta('_auction_payed', true);
            $winning_bid = $product->get_auction_current_bid();
        } else {
            // Product can't be loaded (already trashed), get data from post meta directly.
            $product_title = get_the_title($post_id);
            $winner_id = get_post_meta($post_id, '_auction_current_bider', true);
            $auction_closed = get_post_meta($post_id, '_auction_closed', true);
            $auction_payed = get_post_meta($post_id, '_auction_payed', true);
            $winning_bid = get_post_meta($post_id, '_auction_current_bid', true);
        }

        if (empty($product_title)) {
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('Phlex: Could not get product title for post ' . $post_id);
            }
            return;
        }

        // Check if we already sent notification for this auction (prevent duplicates).
        global $wpdb;
        $existing_notification = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$this->table_name}
            WHERE type = 'auction_deleted'
            AND message LIKE %s
            AND created_at >= DATE_SUB(NOW(), INTERVAL 1 HOUR)",
            '%' . $wpdb->esc_like($product_title) . '%'
        ));

        if ($existing_notification > 0) {
            return;
        }

        $is_ongoing = empty($auction_closed) || $auction_closed === '0' || $auction_closed === '';

        if ($is_ongoing) {
            // Get all participants (users who placed bids).
            $participants = $wpdb->get_col($wpdb->prepare(
                "SELECT DISTINCT userid 
                FROM {$wpdb->prefix}simple_auction_log 
                WHERE auction_id = %d
                AND userid > 0",
                $post_id
            ));

            if (empty($participants)) {
                return;
            }

            foreach ($participants as $user_id) {
                $user_id = (int) $user_id;
                if ($user_id <= 0) {
                    continue;
                }

                // Send email.
                $email_sent = $this->send_auction_deleted_email($user_id, $post_id, $product_title, false);
                
                if (defined('WP_DEBUG') && WP_DEBUG) {
                    error_log('Phlex: Auction deleted email sent to user ' . $user_id . ' for auction ' . $post_id . ': ' . ($email_sent ? 'Yes' : 'No'));
                }

                // Create dashboard message.
                $title = __('Auction Deleted', 'phlex-theme');
                $message = sprintf(
                    __('The auction "%s" you were participating in has been deleted by the administrator.', 'phlex-theme'),
                    $product_title
                );

                $message_id = $this->create_message(
                    $user_id,
                    'auction_deleted',
                    $title,
                    $message,
                    null,
                    null
                );
                
                if (defined('WP_DEBUG') && WP_DEBUG) {
                    error_log('Phlex: Auction deleted message created for user ' . $user_id . ' for auction ' . $post_id . ': Message ID ' . ($message_id ?: 'Failed'));
                }
            }
        } else {
            // Auction already won - only notify winner if payment not settled.
            $winner_id = (int) $winner_id;
            if ($winner_id > 0 && ($auction_payed != '1')) {
                // Send email.
                $email_sent = $this->send_auction_deleted_email($winner_id, $post_id, $product_title, true);
                
                if (defined('WP_DEBUG') && WP_DEBUG) {
                    error_log('Phlex: Auction deleted email sent to winner ' . $winner_id . ' for auction ' . $post_id . ': ' . ($email_sent ? 'Yes' : 'No'));
                }

                // Create dashboard message.
                $title = __('Auction Deleted - Payment Pending', 'phlex-theme');
                $message = sprintf(
                    __('The auction "%s" you won (Winning bid: %s) has been deleted by the administrator. Payment was not yet received.', 'phlex-theme'),
                    $product_title,
                    wc_price($winning_bid)
                );

                $message_id = $this->create_message(
                    $winner_id,
                    'auction_deleted',
                    $title,
                    $message,
                    null,
                    null
                );
                
                if (defined('WP_DEBUG') && WP_DEBUG) {
                    error_log('Phlex: Auction deleted message created for winner ' . $winner_id . ' for auction ' . $post_id . ': Message ID ' . ($message_id ?: 'Failed'));
                }
            } else {
                if (defined('WP_DEBUG') && WP_DEBUG) {
                    error_log('Phlex: Auction ' . $post_id . ' was won but winner_id=' . $winner_id . ', paid=' . $auction_payed . ' - skipping notification');
                }
            }
        }
    }

    /**
     * Send email to user about auction relist.
     *
     * @param int $user_id User ID.
     * @param int $product_id Product ID.
     * @param string $product_title Product title.
     * @param float $winning_bid Winning bid amount.
     * @return void
     */
    private function send_auction_relist_email(int $user_id, int $product_id, string $product_title, float $winning_bid): void
    {
        $user = get_userdata($user_id);
        if (!$user) {
            return;
        }

        $subject = sprintf(
            __('Auction Relisted - %s', 'phlex-theme'),
            $product_title
        );

        $message = sprintf(
            __('Hello %s,<br><br>The auction "%s" has been relisted because payment was not received. Your winning bid of %s is no longer valid.<br><br>You can view the relisted auction by clicking the link below:<br><a href="%s">%s</a><br><br>Best regards,<br>%s', 'phlex-theme'),
            $user->display_name,
            $product_title,
            wc_price($winning_bid),
            get_permalink($product_id),
            get_permalink($product_id),
            get_bloginfo('name')
        );

        $headers = ['Content-Type: text/html; charset=UTF-8'];
        wp_mail($user->user_email, $subject, $message, $headers);
    }

    /**
     * Send email to admin about pending payment.
     *
     * @param int $product_id Product ID.
     * @param int $user_id User ID.
     * @param string $product_title Product title.
     * @param float $winning_bid Winning bid amount.
     * @return void
     */
    private function send_admin_pending_payment_email(int $product_id, int $user_id, string $product_title, float $winning_bid): void
    {
        $admin_email = get_option('admin_email');
        $user = get_userdata($user_id);

        if (!$user || !$admin_email) {
            return;
        }

        $subject = sprintf(
            __('Pending Payment Alert - Auction: %s', 'phlex-theme'),
            $product_title
        );

        $message = sprintf(
            __('Hello Administrator,<br><br>Payment is still pending for the following auction:<br><br><strong>Auction:</strong> %s<br><strong>Product ID:</strong> %d<br><strong>Winning User:</strong> %s (%s)<br><strong>Winning Bid:</strong> %s<br><strong>Auction End Date:</strong> More than 48 hours ago<br><br>Please review and take appropriate action.<br><br>Best regards,<br>%s', 'phlex-theme'),
            $product_title,
            $product_id,
            $user->display_name,
            $user->user_email,
            wc_price($winning_bid),
            get_bloginfo('name')
        );

        $headers = ['Content-Type: text/html; charset=UTF-8'];
        wp_mail($admin_email, $subject, $message, $headers);
    }

    /**
     * Send final payment reminder email to user.
     *
     * @param int $user_id User ID.
     * @param int $product_id Product ID.
     * @param string $product_title Product title.
     * @param float $winning_bid Winning bid amount.
     * @return void
     */
    private function send_user_final_payment_reminder_email(int $user_id, int $product_id, string $product_title, float $winning_bid): void
    {
        $user = get_userdata($user_id);
        if (!$user) {
            return;
        }

        $subject = sprintf(
            __('Final Payment Reminder - %s', 'phlex-theme'),
            $product_title
        );

        $payment_url = add_query_arg('pay-auction', $product_id, wc_get_checkout_url());

        $message = sprintf(
            __('Hello %s,<br><br>This is your final reminder that payment is still pending for your auction win:<br><br><strong>Auction:</strong> %s<br><strong>Winning Bid:</strong> %s<br><br>Please complete your payment immediately by clicking the link below:<br><a href="%s">Pay Now</a><br><br>Best regards,<br>%s', 'phlex-theme'),
            $user->display_name,
            $product_title,
            wc_price($winning_bid),
            $payment_url,
            get_bloginfo('name')
        );

        $headers = ['Content-Type: text/html; charset=UTF-8'];
        wp_mail($user->user_email, $subject, $message, $headers);
    }

    /**
     * Send email to user about auction deletion.
     *
     * @param int $user_id User ID.
     * @param int $product_id Product ID.
     * @param string $product_title Product title.
     * @param bool $is_winner Whether user is the winner.
     * @return bool True if email was sent successfully.
     */
    private function send_auction_deleted_email(int $user_id, int $product_id, string $product_title, bool $is_winner): bool
    {
        $user = get_userdata($user_id);
        if (!$user) {
            return false;
        }

        if ($is_winner) {
            $subject = sprintf(
                __('Auction Deleted - Payment Pending: %s', 'phlex-theme'),
                $product_title
            );

            // Get winning bid from meta since product might be trashed.
            $winning_bid = get_post_meta($product_id, '_auction_current_bid', true);
            $winning_bid = $winning_bid ? (float) $winning_bid : 0;

            $message = sprintf(
                __('Hello %s,<br><br>The auction "%s" you won (Winning bid: %s) has been deleted by the administrator. Payment was not yet received at the time of deletion.<br><br>If you have any questions, please contact us.<br><br>Best regards,<br>%s', 'phlex-theme'),
                $user->display_name,
                $product_title,
                wc_price($winning_bid),
                get_bloginfo('name')
            );
        } else {
            $subject = sprintf(
                __('Auction Deleted: %s', 'phlex-theme'),
                $product_title
            );

            $message = sprintf(
                __('Hello %s,<br><br>The auction "%s" you were participating in has been deleted by the administrator.<br><br>If you have any questions, please contact us.<br><br>Best regards,<br>%s', 'phlex-theme'),
                $user->display_name,
                $product_title,
                get_bloginfo('name')
            );
        }

        $headers = ['Content-Type: text/html; charset=UTF-8'];
        $sent = wp_mail($user->user_email, $subject, $message, $headers);
        
        if (!$sent && defined('WP_DEBUG') && WP_DEBUG) {
            error_log('Phlex: Failed to send auction deleted email to ' . $user->user_email);
        }
        
        return $sent;
    }
}

