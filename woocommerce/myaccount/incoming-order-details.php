<?php
/**
 * Incoming Order Details Template
 *
 * Displays order details with management capabilities for vendors/resellers.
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
$order = $order ?? null;
$order_details_url = $order_details_url ?? wc_get_account_endpoint_url('incoming-orders');
$statuses = wc_get_order_statuses();
$vendor_id = get_current_user_id();

if (!$order instanceof \WC_Order) {
    echo '<div class="woocommerce-error">';
    echo esc_html__('Order not found.', 'phlex-theme');
    echo '</div>';
    return;
}

$order_id = $order->get_id();
$order_items = $order->get_items(['line_item', 'fee']);
$order_totals = $order->get_order_item_totals();

// Get order notes
$order_notes = [];
if (function_exists('wc_get_order_notes')) {
    $order_notes = wc_get_order_notes([
        'order_id' => $order_id,
        'limit' => 100,
    ]);
} else {
    // Fallback: get comments as order notes
    $args = [
        'post_id' => $order_id,
        'approve' => 'approve',
        'type' => 'order_note',
        'status' => 1,
    ];
    remove_filter('comments_clauses', ['WC_Comments', 'exclude_order_comments'], 10);
    $comments = get_comments($args);
    add_filter('comments_clauses', ['WC_Comments', 'exclude_order_comments'], 10);
    
    foreach ($comments as $comment) {
        $order_notes[] = (object) [
            'content' => $comment->comment_content,
            'date_created' => (object) ['date' => $comment->comment_date],
            'customer_note' => get_comment_meta($comment->comment_ID, 'is_customer_note', true),
        ];
    }
}
?>

<div class="woocommerce-incoming-order-details">
    <!-- Back Button -->
    <div class="order-details-header">
        <a href="<?php echo esc_url($order_details_url); ?>" class="button back-to-orders">
            &larr; <?php esc_html_e('Back to Orders', 'phlex-theme'); ?>
        </a>
        <h2><?php printf(esc_html__('Order #%s', 'phlex-theme'), esc_html($order->get_order_number())); ?></h2>
    </div>

    <div class="order-details-wrapper">
        <!-- Left Column: Order Items and Addresses -->
        <div class="order-details-left">
            
            <!-- Order Items -->
            <div class="order-section order-items-section">
                <div class="order-section-header">
                    <h3><?php esc_html_e('Order Items', 'phlex-theme'); ?></h3>
                </div>
                <div class="order-section-body">
                    <table class="woocommerce-table order-items-table">
                        <thead>
                            <tr>
                                <th class="item-name" colspan="2"><?php esc_html_e('Item', 'woocommerce'); ?></th>
                                <th class="item-quantity"><?php esc_html_e('Qty', 'woocommerce'); ?></th>
                                <th class="item-total"><?php esc_html_e('Total', 'woocommerce'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            foreach ($order_items as $item_id => $item) {
                                if ($item->is_type('line_item')) {
                                    $product = $item->get_product();
                                    ?>
                                    <tr class="order-item">
                                        <td class="item-image">
                                            <?php
                                            if ($product && $product->get_image_id()) {
                                                echo wp_kses_post($product->get_image('thumbnail'));
                                            } else {
                                                echo wc_placeholder_img('thumbnail');
                                            }
                                            ?>
                                        </td>
                                        <td class="item-name">
                                            <strong><?php echo esc_html($item->get_name()); ?></strong>
                                            <?php
                                            if ($item->get_meta_data()) {
                                                echo '<ul class="item-meta">';
                                                foreach ($item->get_meta_data() as $meta) {
                                                    if (is_object($meta)) {
                                                        $label = $meta->key;
                                                        $value = $meta->value;
                                                        // Skip meta keys that start with underscore and dokan_commission_meta
                                                        if (strpos($label, '_') !== 0 && $label !== 'dokan_commission_meta') {
                                                            // Skip array values (like dokan_commission_meta which is an array)
                                                            if (!is_array($value)) {
                                                                echo '<li><strong>' . esc_html($label) . ':</strong> ' . esc_html($value) . '</li>';
                                                            }
                                                        }
                                                    }
                                                }
                                                echo '</ul>';
                                            }
                                            ?>
                                        </td>
                                        <td class="item-quantity">
                                            <?php echo esc_html($item->get_quantity()); ?>
                                        </td>
                                        <td class="item-total">
                                            <?php echo wp_kses_post($order->get_formatted_line_subtotal($item)); ?>
                                        </td>
                                    </tr>
                                    <?php
                                } elseif ($item->is_type('fee')) {
                                    ?>
                                    <tr class="order-item order-fee">
                                        <td colspan="2" class="item-name">
                                            <strong><?php echo esc_html($item->get_name()); ?></strong>
                                        </td>
                                        <td class="item-quantity">-</td>
                                        <td class="item-total">
                                            <?php echo wp_kses_post($order->get_formatted_line_subtotal($item)); ?>
                                        </td>
                                    </tr>
                                    <?php
                                }
                            }
                            ?>
                        </tbody>
                        <tfoot>
                            <?php
                            if ($order_totals) {
                                foreach ($order_totals as $key => $total) {
                                    // Skip commission if it exists
                                    if (strpos($key, 'commission') !== false) {
                                        continue;
                                    }
                                    ?>
                                    <tr>
                                        <th colspan="3" class="total-label"><?php echo wp_kses_data($total['label']); ?></th>
                                        <td class="total-value"><?php echo wp_kses_post($total['value']); ?></td>
                                    </tr>
                                    <?php
                                }
                            }
                            ?>
                        </tfoot>
                    </table>

                    <?php
                    // Display coupons if any
                    $coupons = $order->get_items('coupon');
                    if ($coupons) {
                        ?>
                        <div class="order-coupons">
                            <strong><?php esc_html_e('Coupons Used:', 'phlex-theme'); ?></strong>
                            <ul>
                                <?php
                                foreach ($coupons as $coupon_item) {
                                    echo '<li>' . esc_html($coupon_item->get_name()) . ' - ' . wp_kses_post(wc_price($coupon_item->get_discount())) . '</li>';
                                }
                                ?>
                            </ul>
                        </div>
                        <?php
                    }
                    ?>
                </div>
            </div>

            <!-- Reseller Earnings Section -->
            <?php
            // Calculate reseller earnings breakdown
            $total_order_amount = $order->get_total();
            $vendor_earning = 0;
            $admin_commission = 0;
            
            if (function_exists('dokan') && method_exists(dokan()->commission, 'get_earning_by_order')) {
                $vendor_earning = dokan()->commission->get_earning_by_order($order, 'seller');
                $admin_commission = dokan()->commission->get_earning_by_order($order, 'admin');
                
                // Handle errors (when function returns WP_Error)
                if (is_wp_error($vendor_earning)) {
                    $vendor_earning = 0;
                }
                if (is_wp_error($admin_commission)) {
                    $admin_commission = 0;
                }
            }
            
            // Calculate net earning (vendor earning after commission)
            $net_earning = $vendor_earning;
            ?>
            <div class="order-section order-reseller-earnings-section">
                <div class="order-section-header">
                    <h3><?php esc_html_e('Reseller Earnings', 'phlex-theme'); ?></h3>
                </div>
                <div class="order-section-body">
                    <table class="reseller-earnings-table">
                        <tbody>
                            <tr class="earnings-row total-order">
                                <th><?php esc_html_e('Total Order Amount', 'phlex-theme'); ?></th>
                                <td class="amount"><?php echo wp_kses_post(wc_price($total_order_amount)); ?></td>
                            </tr>
                            <?php if ($admin_commission > 0) : ?>
                            <tr class="earnings-row commission">
                                <th><?php esc_html_e('Site Commission', 'phlex-theme'); ?></th>
                                <td class="amount deduction">-<?php echo wp_kses_post(wc_price($admin_commission)); ?></td>
                            </tr>
                            <?php endif; ?>
                            <?php
                            // Check for other deductions (refunds, fees, etc.)
                            $total_refunded = $order->get_total_refunded();
                            if ($total_refunded > 0) :
                            ?>
                            <tr class="earnings-row refund">
                                <th><?php esc_html_e('Refunded', 'phlex-theme'); ?></th>
                                <td class="amount deduction">-<?php echo wp_kses_post(wc_price($total_refunded)); ?></td>
                            </tr>
                            <?php endif; ?>
                            <tr class="earnings-row net-earning">
                                <th><strong><?php esc_html_e('Net Earning', 'phlex-theme'); ?></strong></th>
                                <td class="amount net"><strong><?php echo wp_kses_post(wc_price($net_earning)); ?></strong></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Billing and Shipping Addresses -->
            <div class="order-addresses">
                <div class="order-address billing-address">
                    <div class="order-section-header">
                        <h3><?php esc_html_e('Billing Address', 'woocommerce'); ?></h3>
                    </div>
                    <div class="order-section-body">
                        <address>
                            <?php
                            if ($order->get_formatted_billing_address()) {
                                echo wp_kses_post($order->get_formatted_billing_address());
                            } else {
                                esc_html_e('No billing address set.', 'woocommerce');
                            }
                            ?>
                        </address>
                        <?php if ($order->get_billing_phone()) : ?>
                            <p><strong><?php esc_html_e('Phone:', 'woocommerce'); ?></strong> <?php echo esc_html($order->get_billing_phone()); ?></p>
                        <?php endif; ?>
                        <?php if ($order->get_billing_email()) : ?>
                            <p><strong><?php esc_html_e('Email:', 'woocommerce'); ?></strong> <?php echo esc_html($order->get_billing_email()); ?></p>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if ($order->needs_shipping_address() && $order->has_shipping_address()) : ?>
                    <div class="order-address shipping-address">
                        <div class="order-section-header">
                            <h3><?php esc_html_e('Shipping Address', 'woocommerce'); ?></h3>
                        </div>
                        <div class="order-section-body">
                            <address>
                                <?php
                                if ($order->get_formatted_shipping_address()) {
                                    echo wp_kses_post($order->get_formatted_shipping_address());
                                } else {
                                    esc_html_e('No shipping address set.', 'woocommerce');
                                }
                                ?>
                            </address>
                            <?php if ($order->get_shipping_method()) : ?>
                                <p><strong><?php esc_html_e('Shipping Method:', 'woocommerce'); ?></strong> <?php echo esc_html($order->get_shipping_method()); ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

        </div>

        <!-- Right Column: Order Management -->
        <div class="order-details-right">
            
            <!-- General Details -->
            <div class="order-section order-general-details">
                <div class="order-section-header">
                    <h3><?php esc_html_e('General Details', 'phlex-theme'); ?></h3>
                </div>
                <div class="order-section-body">
                    <ul class="order-details-list">
                        <li>
                            <strong><?php esc_html_e('Order Status:', 'phlex-theme'); ?></strong>
                            <span class="order-status status-<?php echo esc_attr($order->get_status()); ?>">
                                <?php echo esc_html(wc_get_order_status_name($order->get_status())); ?>
                            </span>
                            <?php if ($order->get_status() !== 'cancelled' && $order->get_status() !== 'refunded') : ?>
                                <a href="#" class="edit-order-status-link"><?php esc_html_e('Edit', 'phlex-theme'); ?></a>
                            <?php endif; ?>
                        </li>
                        <li class="order-status-edit-form" style="display: none;">
                            <form id="order-status-form" method="post" action="">
                                <select name="order_status" id="order_status" class="order-status-select">
                                    <?php
                                    foreach ($statuses as $status => $label) {
                                        $status_value = str_replace('wc-', '', $status);
                                        echo '<option value="' . esc_attr($status_value) . '" ' . selected($status_value, $order->get_status(), false) . '>' . esc_html($label) . '</option>';
                                    }
                                    ?>
                                </select>
                                <input type="hidden" name="order_id" value="<?php echo esc_attr($order_id); ?>">
                                <input type="hidden" name="action" value="phlex_update_order_status">
                                <input type="hidden" name="nonce" value="<?php echo esc_attr(wp_create_nonce('phlex_order_management')); ?>">
                                <button type="submit" class="button update-status-btn"><?php esc_html_e('Update', 'phlex-theme'); ?></button>
                                <a href="#" class="cancel-status-edit"><?php esc_html_e('Cancel', 'phlex-theme'); ?></a>
                            </form>
                        </li>
                        <li>
                            <strong><?php esc_html_e('Order Date:', 'phlex-theme'); ?></strong>
                            <?php echo esc_html(wc_format_datetime($order->get_date_created())); ?>
                        </li>
                        <li>
                            <strong><?php esc_html_e('Payment Method:', 'woocommerce'); ?></strong>
                            <?php echo esc_html($order->get_payment_method_title()); ?>
                        </li>
                        <?php if ($order->get_customer_note()) : ?>
                            <li class="customer-note">
                                <strong><?php esc_html_e('Customer Note:', 'woocommerce'); ?></strong>
                                <div class="note-content"><?php echo wp_kses_post(nl2br(esc_html($order->get_customer_note()))); ?></div>
                            </li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>

            <!-- Customer Information -->
            <div class="order-section order-customer-info">
                <div class="order-section-header">
                    <h3><?php esc_html_e('Customer Information', 'phlex-theme'); ?></h3>
                </div>
                <div class="order-section-body">
                    <ul class="order-details-list">
                        <li>
                            <strong><?php esc_html_e('Customer:', 'phlex-theme'); ?></strong>
                            <?php echo esc_html($order->get_formatted_billing_full_name()); ?>
                        </li>
                        <li>
                            <strong><?php esc_html_e('Email:', 'phlex-theme'); ?></strong>
                            <a href="mailto:<?php echo esc_attr($order->get_billing_email()); ?>">
                                <?php echo esc_html($order->get_billing_email()); ?>
                            </a>
                        </li>
                        <?php if ($order->get_billing_phone()) : ?>
                            <li>
                                <strong><?php esc_html_e('Phone:', 'phlex-theme'); ?></strong>
                                <a href="tel:<?php echo esc_attr($order->get_billing_phone()); ?>">
                                    <?php echo esc_html($order->get_billing_phone()); ?>
                                </a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>

            <!-- Shipment Tracking -->
            <?php
            $incoming_orders_handler = \Phlex_Theme\Incoming_Orders_Handler::get_instance();
            $incoming_orders_handler->render_shipment_tracking_widget($order);
            ?>

            <!-- Order Actions -->
            <div class="order-section order-actions-section">
                <div class="order-section-header">
                    <h3><?php esc_html_e('Order Actions', 'phlex-theme'); ?></h3>
                </div>
                <div class="order-section-body">
                    <form id="send-invoice-form" method="post" action="">
                        <input type="hidden" name="order_id" value="<?php echo esc_attr($order_id); ?>">
                        <input type="hidden" name="action" value="phlex_send_invoice">
                        <input type="hidden" name="nonce" value="<?php echo esc_attr(wp_create_nonce('phlex_order_management')); ?>">
                        <button type="submit" class="button send-invoice-btn"><?php esc_html_e('Send Invoice', 'phlex-theme'); ?></button>
                    </form>
                </div>
            </div>

            <!-- Order Notes -->
            <div class="order-section order-notes-section">
                <div class="order-section-header">
                    <h3><?php esc_html_e('Order Notes', 'phlex-theme'); ?></h3>
                </div>
                <div class="order-section-body">
                    <div class="order-notes-list">
                        <?php if (!empty($order_notes)) : ?>
                            <ul class="notes-list">
                                <?php
                                foreach ($order_notes as $note) {
                                    $note_classes = [];
                                    if (isset($note->customer_note) && $note->customer_note) {
                                        $note_classes[] = 'customer-note';
                                    }
                                    $note_classes[] = 'note';
                                    ?>
                                    <li class="<?php echo esc_attr(implode(' ', $note_classes)); ?>">
                                        <div class="note-content">
                                            <?php echo wp_kses_post(wpautop(wptexturize($note->content))); ?>
                                        </div>
                                        <p class="note-meta">
                                            <?php
                                            printf(
                                                esc_html__('Added %s ago', 'phlex-theme'),
                                                esc_html(human_time_diff(strtotime($note->date_created->date('Y-m-d H:i:s')), current_time('timestamp')))
                                            );
                                            ?>
                                        </p>
                                    </li>
                                    <?php
                                }
                                ?>
                            </ul>
                        <?php else : ?>
                            <p class="no-notes"><?php esc_html_e('There are no notes for this order yet.', 'phlex-theme'); ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="add-order-note">
                        <h4><?php esc_html_e('Add Note', 'phlex-theme'); ?></h4>
                        <form id="add-order-note-form" method="post" action="">
                            <p>
                                <textarea name="note" id="order-note-content" rows="3" cols="50" class="order-note-textarea" placeholder="<?php esc_attr_e('Add a note...', 'phlex-theme'); ?>"></textarea>
                            </p>
                            <p>
                                <label>
                                    <input type="checkbox" name="note_type" value="customer" id="customer-note-checkbox">
                                    <?php esc_html_e('Send to customer', 'phlex-theme'); ?>
                                </label>
                            </p>
                            <input type="hidden" name="order_id" value="<?php echo esc_attr($order_id); ?>">
                            <input type="hidden" name="action" value="phlex_add_order_note">
                            <input type="hidden" name="nonce" value="<?php echo esc_attr(wp_create_nonce('phlex_order_management')); ?>">
                            <button type="submit" class="button add-note-btn"><?php esc_html_e('Add Note', 'phlex-theme'); ?></button>
                        </form>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

