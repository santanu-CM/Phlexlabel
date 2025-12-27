<?php
/**
 * Dokan Withdraw Status filter template (Customized for My Account)
 *
 * Custom version that uses My Account endpoint URLs instead of Dokan dashboard URLs.
 *
 * @package Phlex_Theme
 * @since 1.0.0
 */

// Prevent direct access.
if (!defined('ABSPATH')) {
    exit;
}

// Get URLs from variables set in parent template.
$withdraw_requests_url = isset($withdraw_requests_url) ? $withdraw_requests_url : wc_get_account_endpoint_url('resell-payment-requests');
$approve_menu_url = isset($approve_menu_url) ? $approve_menu_url : add_query_arg(['type' => 'approved', '_withdraw_link_nonce' => wp_create_nonce('dokan_withdraw_requests_link')], $withdraw_requests_url);
$cancelled_menu_url = isset($cancelled_menu_url) ? $cancelled_menu_url : add_query_arg(['type' => 'cancelled', '_withdraw_link_nonce' => wp_create_nonce('dokan_withdraw_requests_link')], $withdraw_requests_url);
$current = isset($current) ? $current : 'pending';
?>
<div class="dokan-withdraw-status-filter-container">
    <ul class="list-inline subsubsub" style="display: inline-block;">
        <li<?php echo $current === 'pending' ? ' class="active"' : ''; ?>>
            <a href="<?php echo esc_url($withdraw_requests_url); ?>"><?php esc_html_e('Pending Requests', 'dokan-lite'); ?></a>
        </li>
        <li<?php echo $current === 'approved' ? ' class="active"' : ''; ?>>
            <a href="<?php echo esc_url($approve_menu_url); ?>"><?php esc_html_e('Approved Requests', 'dokan-lite'); ?></a>
        </li>
        <li<?php echo $current === 'cancelled' ? ' class="active"' : ''; ?>>
            <a href="<?php echo esc_url($cancelled_menu_url); ?>"><?php esc_html_e('Cancelled Requests', 'dokan-lite'); ?></a>
        </li>
    </ul>
    <span class="dokan-add-product-link" style="float: right; display: inline-block;">
        <?php if (dokan_withdraw_is_manual_request_enabled()) : ?>
            <button class="dokan-btn" id="dokan-request-withdraw-button"><i class="fa fa-money">&nbsp;</i> <?php esc_html_e('Request Withdraw', 'dokan-lite'); ?> </button>
        <?php endif; ?>
        <a href="<?php echo esc_url(wc_get_account_endpoint_url('resell-payment')); ?>" class="dokan-btn"><?php esc_html_e('Withdraw Dashboard', 'dokan-lite'); ?> </a>
    </span>
</div>

