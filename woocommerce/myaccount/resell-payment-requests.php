<?php
/**
 * Resell Payment Requests Template
 *
 * Displays Dokan withdraw requests listing within My Account page.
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

<div class="dokan-withdraw-content phlex-resell-payment-requests">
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
             * Get Dokan withdraw template instance and display withdraw requests.
             */
            $withdraw_template = dokan()->dashboard->templates->withdraw;
            
            if (!$withdraw_template) {
                echo '<p>' . esc_html__('Withdraw functionality is not available.', 'phlex-theme') . '</p>';
            } else {
                // Show alert messages.
                $withdraw_template->show_alert_messages();
                
                // Get current status from query params.
                $current_status = 'pending';
                if (isset($_GET['type'])) {
                    $type = sanitize_text_field(wp_unslash($_GET['type']));
                    if (in_array($type, ['approved', 'cancelled'], true)) {
                        $current_status = $type;
                    }
                }
                
                // Display status filter with custom URLs.
                $withdraw_requests_url = wc_get_account_endpoint_url('resell-payment-requests');
                $approve_menu_url = add_query_arg(
                    [
                        'type' => 'approved',
                        '_withdraw_link_nonce' => wp_create_nonce('dokan_withdraw_requests_link'),
                    ],
                    $withdraw_requests_url
                );
                $cancelled_menu_url = add_query_arg(
                    [
                        'type' => 'cancelled',
                        '_withdraw_link_nonce' => wp_create_nonce('dokan_withdraw_requests_link'),
                    ],
                    $withdraw_requests_url
                );
                
                // Load custom status listing template.
                include get_stylesheet_directory() . '/woocommerce/myaccount/resell-payment-status-listing.php';
                
                // Display withdraw requests based on status.
                $user_id = dokan_get_current_user_id();
                
                if ($current_status === 'pending') {
                    $withdraw_requests = dokan()->withdraw->get_withdraw_requests($user_id);
                    dokan_get_template_part(
                        'withdraw/pending-request-listing',
                        '',
                        [
                            'withdraw_requests' => $withdraw_requests,
                        ]
                    );
                } elseif ($current_status === 'approved') {
                    $requests = dokan()->withdraw->get_withdraw_requests($user_id, 1, 100);
                    if ($requests) {
                        dokan_get_template_part(
                            'withdraw/approved-request-listing',
                            '',
                            [
                                'requests' => $requests,
                            ]
                        );
                    } else {
                        echo '<div class="woocommerce-info"><p>' . esc_html__('Sorry, no transactions were found!', 'dokan-lite') . '</p></div>';
                    }
                } elseif ($current_status === 'cancelled') {
                    $requests = dokan()->withdraw->get_withdraw_requests($user_id, 2, 100);
                    if ($requests) {
                        dokan_get_template_part(
                            'withdraw/cancelled-request-listing',
                            '',
                            [
                                'requests' => $requests,
                            ]
                        );
                    } else {
                        echo '<div class="woocommerce-info"><p>' . esc_html__('Sorry, no transactions were found!', 'dokan-lite') . '</p></div>';
                    }
                }
            }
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

