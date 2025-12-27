<?php
/**
 * My Messages Template
 *
 * Shows user notification messages in WooCommerce My Account.
 *
 * @package Phlex_Theme
 * @since 1.0.0
 */

declare(strict_types=1);

// Prevent direct access.
if (!defined('ABSPATH')) {
    exit;
}

$user_id = get_current_user_id();

// Get Messages Handler instance.
$messages_handler = \Phlex_Theme\Messages_Handler::get_instance();

// Pagination settings.
$per_page = 10;

// Get current page from various sources (WooCommerce endpoint structure).
global $wp;
$current_page = 1;

// First, try to parse URL directly (most reliable for WooCommerce endpoints)
$request_uri = isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '';
// Pattern: /my-account/my-messages/page/2/ or /my-account/my-messages/page/2
if (preg_match('#/my-messages/page/(\d+)/?#', $request_uri, $matches)) {
    $current_page = max(1, (int) $matches[1]);
} else {
    // Fallback to query vars if URL parsing didn't work
    $query_vars = isset($GLOBALS['phlex_messages_query_vars']) ? $GLOBALS['phlex_messages_query_vars'] : (isset($wp->query_vars) ? $wp->query_vars : []);
    
    // Check if endpoint value is 'page' and look for numeric value in query vars
    if (isset($GLOBALS['phlex_messages_endpoint_value']) && $GLOBALS['phlex_messages_endpoint_value'] === 'page') {
        // If endpoint value is 'page', the page number should be in query vars
        // Check all query vars for numeric values that could be page numbers
        foreach ($query_vars as $key => $val) {
            if (is_numeric($val) && (int) $val > 0 && $key !== 'pagename') {
                $current_page = max(1, (int) $val);
                break;
            }
        }
    } elseif (isset($query_vars['page']) && is_numeric($query_vars['page'])) {
        // Direct page query var
        $current_page = max(1, (int) $query_vars['page']);
    } elseif (isset($GLOBALS['phlex_messages_endpoint_value']) && is_numeric($GLOBALS['phlex_messages_endpoint_value'])) {
        // If endpoint value is numeric, use it as page number.
        $current_page = max(1, (int) $GLOBALS['phlex_messages_endpoint_value']);
    } elseif (isset($query_vars['my-messages']) && is_numeric($query_vars['my-messages'])) {
        // If endpoint value is numeric, use it as page number.
        $current_page = max(1, (int) $query_vars['my-messages']);
    } elseif (isset($_GET['paged']) && is_numeric($_GET['paged'])) {
        $current_page = max(1, (int) $_GET['paged']);
    } elseif (get_query_var('paged')) {
        $current_page = max(1, (int) get_query_var('paged'));
    }
}

$offset = ($current_page - 1) * $per_page;

// Debug output (remove after testing)
// Uncomment the line below to see what page number is being detected:
// echo '<!-- Debug: Current Page = ' . esc_html($current_page) . ', Offset = ' . esc_html($offset) . ' -->';

// Get messages with pagination.
$messages = $messages_handler->get_messages($user_id, $per_page, $offset);
$total_count = $messages_handler->get_total_count($user_id);
$total_pages = (int) ceil($total_count / $per_page);
$unread_count = $messages_handler->get_unread_count($user_id);
?>

<div class="woocommerce-my-messages">
    <div class="messages-header">
        <h2><?php esc_html_e('My Messages', 'phlex-theme'); ?></h2>
        <?php if ($unread_count > 0) : ?>
            <div class="unread-info">
                <span class="unread-count-badge"><?php echo esc_html($unread_count); ?> <?php esc_html_e('unread', 'phlex-theme'); ?></span>
                <button type="button" class="button mark-all-read" data-nonce="<?php echo esc_attr(wp_create_nonce('phlex_messages_nonce')); ?>">
                    <?php esc_html_e('Mark All as Read', 'phlex-theme'); ?>
                </button>
            </div>
        <?php endif; ?>
    </div>
    
    <?php if (empty($messages)) : ?>
        <div class="woocommerce-info">
            <p><?php esc_html_e('You have no messages yet.', 'phlex-theme'); ?></p>
        </div>
    <?php else : ?>
        <?php if ($total_count > 0) : ?>
            <div class="messages-summary">
                <?php
                $start = $offset + 1;
                $end = min($offset + $per_page, $total_count);
                printf(
                    esc_html__('Showing %1$d to %2$d of %3$d messages', 'phlex-theme'),
                    $start,
                    $end,
                    $total_count
                );
                ?>
            </div>
        <?php endif; ?>
        <div class="messages-list">
            <?php foreach ($messages as $message) : ?>
                <div class="message-item <?php echo $message['is_read'] ? 'read' : 'unread'; ?>" data-message-id="<?php echo esc_attr($message['id']); ?>">
                    <div class="message-content">
                        <div class="message-header">
                            <h3 class="message-title <?php echo $message['is_read'] ? '' : 'unread-bold'; ?>">
                                <?php echo esc_html($message['title']); ?>
                            </h3>
                            <span class="message-date"><?php echo esc_html(human_time_diff(strtotime($message['created_at']), current_time('timestamp')) . ' ' . __('ago', 'phlex-theme')); ?></span>
                        </div>
                        <div class="message-body <?php echo $message['is_read'] ? '' : 'unread-bold'; ?>">
                            <?php echo wp_kses_post(nl2br($message['message'])); ?>
                        </div>
                        <?php if (!empty($message['action_url']) && !empty($message['action_text'])) : ?>
                            <div class="message-action">
                                <a href="<?php echo esc_url($message['action_url']); ?>" class="woocommerce-button button">
                                    <?php echo esc_html($message['action_text']); ?>
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                    <?php if (!$message['is_read']) : ?>
                        <button type="button" class="mark-read-button" data-message-id="<?php echo esc_attr($message['id']); ?>" data-nonce="<?php echo esc_attr(wp_create_nonce('phlex_messages_nonce')); ?>" title="<?php esc_attr_e('Mark as read', 'phlex-theme'); ?>">
                            <span class="dashicons dashicons-yes"></span>
                        </button>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if ($total_pages > 1) : ?>
            <nav class="messages-pagination">
                <?php
                $base_url = wc_get_account_endpoint_url('my-messages');
                
                // WooCommerce endpoint pagination format: my-account/my-messages/page/2/
                $pagination_args = [
                    'base' => trailingslashit($base_url) . 'page/%#%/',
                    'format' => '',
                    'current' => $current_page,
                    'total' => $total_pages,
                    'prev_text' => __('&laquo; Previous', 'phlex-theme'),
                    'next_text' => __('Next &raquo;', 'phlex-theme'),
                    'type' => 'list',
                    'end_size' => 2,
                    'mid_size' => 2,
                ];
                echo paginate_links($pagination_args);
                ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</div>

