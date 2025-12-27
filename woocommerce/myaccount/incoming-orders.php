<?php
/**
 * Incoming Orders Template
 *
 * Displays list of incoming orders for the current vendor/reseller.
 *
 * @package Phlex_Theme
 * @since 1.0.0
 */

declare(strict_types=1);

// Prevent direct access.
if (!defined('ABSPATH')) {
    exit;
}

// Variables passed from handler.
$orders = $orders ?? [];
$order_counts = $order_counts ?? [];
$current_page = $current_page ?? 1;
$status_filter = $status_filter ?? 'all';
$max_pages = $max_pages ?? 1;
$vendor_id = get_current_user_id();
$incoming_orders_url = wc_get_account_endpoint_url('incoming-orders');
?>

<div class="woocommerce-incoming-orders">
    <h2><?php esc_html_e('Incoming Orders', 'phlex-theme'); ?></h2>
    
    <?php if (empty($orders)) : ?>
        <div class="woocommerce-info">
            <p><?php esc_html_e('No orders found.', 'phlex-theme'); ?></p>
        </div>
    <?php else : ?>
        
        <!-- Status Filter -->
        <ul class="order-status-filter">
            <li>
                <a href="<?php echo esc_url($incoming_orders_url); ?>" class="<?php echo $status_filter === 'all' ? 'active' : ''; ?>">
                    <?php esc_html_e('All', 'phlex-theme'); ?> (<?php echo esc_html($order_counts['all'] ?? 0); ?>)
                </a>
            </li>
            <li>
                <a href="<?php echo esc_url(add_query_arg('status', 'pending', $incoming_orders_url)); ?>" class="<?php echo $status_filter === 'pending' ? 'active' : ''; ?>">
                    <?php esc_html_e('Pending', 'woocommerce'); ?> (<?php echo esc_html($order_counts['pending'] ?? 0); ?>)
                </a>
            </li>
            <li>
                <a href="<?php echo esc_url(add_query_arg('status', 'processing', $incoming_orders_url)); ?>" class="<?php echo $status_filter === 'processing' ? 'active' : ''; ?>">
                    <?php esc_html_e('Processing', 'woocommerce'); ?> (<?php echo esc_html($order_counts['processing'] ?? 0); ?>)
                </a>
            </li>
            <li>
                <a href="<?php echo esc_url(add_query_arg('status', 'on-hold', $incoming_orders_url)); ?>" class="<?php echo $status_filter === 'on-hold' ? 'active' : ''; ?>">
                    <?php esc_html_e('On Hold', 'woocommerce'); ?> (<?php echo esc_html($order_counts['on-hold'] ?? 0); ?>)
                </a>
            </li>
            <li>
                <a href="<?php echo esc_url(add_query_arg('status', 'completed', $incoming_orders_url)); ?>" class="<?php echo $status_filter === 'completed' ? 'active' : ''; ?>">
                    <?php esc_html_e('Completed', 'woocommerce'); ?> (<?php echo esc_html($order_counts['completed'] ?? 0); ?>)
                </a>
            </li>
            <li>
                <a href="<?php echo esc_url(add_query_arg('status', 'cancelled', $incoming_orders_url)); ?>" class="<?php echo $status_filter === 'cancelled' ? 'active' : ''; ?>">
                    <?php esc_html_e('Cancelled', 'woocommerce'); ?> (<?php echo esc_html($order_counts['cancelled'] ?? 0); ?>)
                </a>
            </li>
        </ul>

        <!-- Orders Table -->
        <table class="woocommerce-orders-table shop_table shop_table_responsive my_account_orders incoming-orders-table">
            <thead>
                <tr>
                    <th class="order-number"><?php esc_html_e('Order', 'woocommerce'); ?></th>
                    <th class="order-date"><?php esc_html_e('Date', 'woocommerce'); ?></th>
                    <th class="order-status"><?php esc_html_e('Status', 'woocommerce'); ?></th>
                    <th class="order-total"><?php esc_html_e('Total', 'woocommerce'); ?></th>
                    <th class="order-actions"><?php esc_html_e('Actions', 'woocommerce'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($orders as $order) : 
                    if (!$order instanceof \WC_Order) {
                        continue;
                    }
                    $order_id = $order->get_id();
                    ?>
                    <tr class="woocommerce-orders-table__row woocommerce-orders-table__row--status-<?php echo esc_attr($order->get_status()); ?> order">
                        <td class="woocommerce-orders-table__cell woocommerce-orders-table__cell-order-number" data-title="<?php esc_attr_e('Order', 'woocommerce'); ?>">
                            <a href="<?php echo esc_url(add_query_arg('view', $order_id, $incoming_orders_url)); ?>">
                                #<?php echo esc_html($order->get_order_number()); ?>
                            </a>
                        </td>
                        <td class="woocommerce-orders-table__cell woocommerce-orders-table__cell-order-date" data-title="<?php esc_attr_e('Date', 'woocommerce'); ?>">
                            <time datetime="<?php echo esc_attr($order->get_date_created()->date('c')); ?>">
                                <?php echo esc_html(wc_format_datetime($order->get_date_created())); ?>
                            </time>
                        </td>
                        <td class="woocommerce-orders-table__cell woocommerce-orders-table__cell-order-status" data-title="<?php esc_attr_e('Status', 'woocommerce'); ?>">
                            <span class="order-status status-<?php echo esc_attr($order->get_status()); ?>">
                                <?php echo esc_html(wc_get_order_status_name($order->get_status())); ?>
                            </span>
                        </td>
                        <td class="woocommerce-orders-table__cell woocommerce-orders-table__cell-order-total" data-title="<?php esc_attr_e('Total', 'woocommerce'); ?>">
                            <?php echo wp_kses_post($order->get_formatted_order_total()); ?>
                        </td>
                        <td class="woocommerce-orders-table__cell woocommerce-orders-table__cell-order-actions" data-title="<?php esc_attr_e('Actions', 'woocommerce'); ?>">
                            <a href="<?php echo esc_url(add_query_arg('view', $order_id, $incoming_orders_url)); ?>" class="woocommerce-button button view">
                                <?php esc_html_e('View', 'woocommerce'); ?>
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <!-- Pagination -->
        <?php if ($max_pages > 1) : ?>
            <div class="woocommerce-pagination woocommerce-pagination--without-numbers woocommerce-Pagination">
                <?php if ($current_page > 1) : ?>
                    <a class="woocommerce-button woocommerce-button--previous woocommerce-Button woocommerce-Button--previous button" 
                       href="<?php echo esc_url(add_query_arg('paged', $current_page - 1, $incoming_orders_url)); ?>">
                        <?php esc_html_e('Previous', 'woocommerce'); ?>
                    </a>
                <?php endif; ?>

                <?php if ($current_page < $max_pages) : ?>
                    <a class="woocommerce-button woocommerce-button--next woocommerce-Button woocommerce-Button--next button" 
                       href="<?php echo esc_url(add_query_arg('paged', $current_page + 1, $incoming_orders_url)); ?>">
                        <?php esc_html_e('Next', 'woocommerce'); ?>
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        
    <?php endif; ?>
</div>

