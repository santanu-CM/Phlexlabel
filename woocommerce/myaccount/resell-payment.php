<?php
/**
 * Resell Payment Template
 *
 * Displays Dokan withdraw functionality within My Account page.
 *
 * @package Phlex_Theme
 * @since 1.0.0
 */

declare(strict_types=1);

// Prevent direct access.
if (!defined('ABSPATH')) {
    exit;
}

// Query vars are set in the handler before this template is included.
?>

<div class="dokan-withdraw-content phlex-resell-payment">
    <?php
    /**
     *  Adding dokan_withdraw_content_inside_before hook
     *
     * @since 2.4
     */
    do_action('dokan_withdraw_content_inside_before');
    ?>

    <article class="dokan-withdraw-area">
        <?php
        /**
         * Adding dokan_withdraw_content_area_header hook
         *
         * @since  2.4
         */
        do_action('dokan_withdraw_content_area_header');
        ?>

        <div class="entry-content">
            <?php
            /**
             * Prepare withdraw data and load Dokan's withdraw dashboard template.
             * This displays balance, payment details, and payment methods.
             */
            global $wp;
            // Ensure query var is set.
            $wp->query_vars['withdraw'] = 'withdraw';
            
            // Get current user ID.
            $user_id = dokan_get_current_user_id();
            
            // Get last withdraw request.
            $last_withdraw = dokan()->withdraw->get_withdraw_requests($user_id, 1, 1);
            $last_withdraw = reset($last_withdraw);
            $payment_details = __('You do not have any approved withdraw yet.', 'dokan-lite');
            
            if (!empty($last_withdraw) && is_a($last_withdraw, '\WeDevs\Dokan\Withdraw\Withdraw')) {
                $last_withdraw_amount = '<strong>' . wc_price($last_withdraw->get_amount()) . '</strong>';
                $last_withdraw_date = '<strong><em>' . dokan_format_date($last_withdraw->get_date()) . '</em></strong>';
                $last_withdraw_method_used = '<strong>' . dokan_withdraw_get_method_title($last_withdraw->get_method()) . '</strong>';
                
                // translators: 1: Last formatted withdraw amount 2: Last formatted withdraw date 3: Last formatted withdraw method used.
                $payment_details = sprintf(__('%1$s on %2$s to %3$s', 'dokan-lite'), $last_withdraw_amount, $last_withdraw_date, $last_withdraw_method_used);
            }
            
            // Prepare template variables (extract for template usage).
            $balance = dokan_get_seller_balance($user_id, true);
            $withdraw_limit = dokan_get_option('withdraw_limit', 'dokan_withdraw', 0);
            $threshold = dokan_get_withdraw_threshold($user_id);
            $active_methods = dokan_withdraw_get_withdrawable_active_methods();
            $default_method = dokan_withdraw_get_default_method();
            $withdraw_requests_url = wc_get_account_endpoint_url('resell-payment-requests');
            
            // Load custom withdraw dashboard template that uses our endpoint URLs.
            include get_stylesheet_directory() . '/woocommerce/myaccount/resell-payment-dashboard.php';
            ?>
        </div><!-- .entry-content -->
    </article>

    <?php
    /**
     *  Adding dokan_withdraw_content_inside_after hook
     *
     * @since 2.4
     */
    do_action('dokan_withdraw_content_inside_after');
    ?>

    <?php
    /**
     *  Adding dokan_withdraw_content_after hook
     *
     * @since 2.4
     */
    do_action('dokan_withdraw_content_after');
    ?>
</div><!-- .dokan-withdraw-content -->

