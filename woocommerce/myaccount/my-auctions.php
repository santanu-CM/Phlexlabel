<?php
/**
 * My Auctions Template
 *
 * Shows user's auction bids and their statuses in WooCommerce My Account.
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

// Get Auction Handler instance.
$auction_handler = \Phlex_Theme\Auction_Handler::get_instance();
$auctions = $auction_handler->get_user_auctions($user_id);

// Separate auctions by status.
$active_auctions = array_filter($auctions, fn($a) => in_array($a['status'], ['winning', 'outbid'], true));
$ended_auctions = array_filter($auctions, fn($a) => in_array($a['status'], ['won', 'won_reserve_not_met', 'lost'], true));
?>

<div class="woocommerce-my-auctions">
    <h2><?php esc_html_e('My Auctions', 'phlex-theme'); ?></h2>
    
    <?php if (empty($auctions)) : ?>
        <div class="woocommerce-info">
            <p><?php esc_html_e('You have not participated in any auctions yet.', 'phlex-theme'); ?></p>
            <a href="<?php echo esc_url(get_permalink(wc_get_page_id('shop'))); ?>" class="woocommerce-button button">
                <?php esc_html_e('Browse Auctions', 'phlex-theme'); ?>
            </a>
        </div>
    <?php else : ?>

        <!-- Active Auctions Section -->
        <?php if (!empty($active_auctions)) : ?>
            <div class="auctions-section active-auctions">
                <h3><?php esc_html_e('Active Auctions', 'phlex-theme'); ?></h3>
                <p class="section-description"><?php esc_html_e('Auctions you are currently participating in.', 'phlex-theme'); ?></p>
                
                <table class="woocommerce-orders-table woocommerce-MyAccount-orders shop_table shop_table_responsive my_account_orders my_account_auctions">
                    <thead>
                        <tr>
                            <th class="woocommerce-orders-table__header auction-image"><?php esc_html_e('', 'phlex-theme'); ?></th>
                            <th class="woocommerce-orders-table__header auction-name"><?php esc_html_e('Auction', 'phlex-theme'); ?></th>
                            <th class="woocommerce-orders-table__header auction-your-bid"><?php esc_html_e('Your Bid', 'phlex-theme'); ?></th>
                            <th class="woocommerce-orders-table__header auction-current-bid"><?php esc_html_e('Current Bid', 'phlex-theme'); ?></th>
                            <th class="woocommerce-orders-table__header auction-status"><?php esc_html_e('Status', 'phlex-theme'); ?></th>
                            <th class="woocommerce-orders-table__header auction-time"><?php esc_html_e('Time Left', 'phlex-theme'); ?></th>
                            <th class="woocommerce-orders-table__header auction-actions"><?php esc_html_e('Actions', 'phlex-theme'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($active_auctions as $auction) : ?>
                            <tr class="woocommerce-orders-table__row auction-row auction-status-<?php echo esc_attr($auction['status']); ?>">
                                <td class="woocommerce-orders-table__cell auction-image-cell" data-title="<?php esc_attr_e('Image', 'phlex-theme'); ?>">
                                    <a href="<?php echo esc_url($auction['url']); ?>">
                                        <?php echo wp_kses_post($auction['image']); ?>
                                    </a>
                                </td>
                                <td class="woocommerce-orders-table__cell auction-name-cell" data-title="<?php esc_attr_e('Auction', 'phlex-theme'); ?>">
                                    <a href="<?php echo esc_url($auction['url']); ?>" class="auction-title-link">
                                        <?php echo esc_html($auction['title']); ?>
                                    </a>
                                </td>
                                <td class="woocommerce-orders-table__cell auction-your-bid-cell" data-title="<?php esc_attr_e('Your Bid', 'phlex-theme'); ?>">
                                    <span class="bid-amount"><?php echo wp_kses_post(wc_price($auction['user_max_bid'])); ?></span>
                                </td>
                                <td class="woocommerce-orders-table__cell auction-current-bid-cell" data-title="<?php esc_attr_e('Current Bid', 'phlex-theme'); ?>">
                                    <span class="bid-amount current"><?php echo wp_kses_post(wc_price($auction['current_bid'])); ?></span>
                                </td>
                                <td class="woocommerce-orders-table__cell auction-status-cell" data-title="<?php esc_attr_e('Status', 'phlex-theme'); ?>">
                                    <span class="auction-status-badge status-<?php echo esc_attr($auction['status']); ?>">
                                        <?php if ($auction['status'] === 'winning') : ?>
                                            <span class="dashicons dashicons-yes-alt"></span>
                                        <?php else : ?>
                                            <span class="dashicons dashicons-warning"></span>
                                        <?php endif; ?>
                                        <?php echo esc_html($auction['status_label']); ?>
                                    </span>
                                </td>
                                <td class="woocommerce-orders-table__cell auction-time-cell" data-title="<?php esc_attr_e('Time Left', 'phlex-theme'); ?>">
                                    <span class="time-remaining"><?php echo esc_html($auction['time_remaining']); ?></span>
                                </td>
                                <td class="woocommerce-orders-table__cell auction-actions-cell" data-title="<?php esc_attr_e('Actions', 'phlex-theme'); ?>">
                                    <a href="<?php echo esc_url($auction['url']); ?>" class="woocommerce-button button view">
                                        <?php echo $auction['status'] === 'outbid' ? esc_html__('Bid Again', 'phlex-theme') : esc_html__('View', 'phlex-theme'); ?>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <!-- Summary Stats -->
        <div class="auctions-summary">
            <h3><?php esc_html_e('Auction Summary', 'phlex-theme'); ?></h3>
            <div class="summary-stats">
                <div class="stat-box">
                    <span class="stat-number"><?php echo count($auctions); ?></span>
                    <span class="stat-label"><?php esc_html_e('Total Auctions', 'phlex-theme'); ?></span>
                </div>
                <div class="stat-box stat-winning">
                    <span class="stat-number"><?php echo count(array_filter($auctions, fn($a) => $a['status'] === 'winning')); ?></span>
                    <span class="stat-label"><?php esc_html_e('Currently Winning', 'phlex-theme'); ?></span>
                </div>
                <div class="stat-box stat-won">
                    <span class="stat-number"><?php echo count(array_filter($auctions, fn($a) => $a['status'] === 'won')); ?></span>
                    <span class="stat-label"><?php esc_html_e('Auctions Won', 'phlex-theme'); ?></span>
                </div>
                <div class="stat-box stat-outbid">
                    <span class="stat-number"><?php echo count(array_filter($auctions, fn($a) => $a['status'] === 'outbid')); ?></span>
                    <span class="stat-label"><?php esc_html_e('Currently Outbid', 'phlex-theme'); ?></span>
                </div>
            </div>
        </div>

        <!-- Ended Auctions Section -->
        <?php if (!empty($ended_auctions)) : ?>
            <div class="auctions-section ended-auctions">
                <h3><?php esc_html_e('Ended Auctions', 'phlex-theme'); ?></h3>
                <p class="section-description"><?php esc_html_e('History of auctions you have participated in.', 'phlex-theme'); ?></p>
                
                <table class="woocommerce-orders-table woocommerce-MyAccount-orders shop_table shop_table_responsive my_account_orders my_account_auctions">
                    <thead>
                        <tr>
                            <th class="woocommerce-orders-table__header auction-image"><?php esc_html_e('', 'phlex-theme'); ?></th>
                            <th class="woocommerce-orders-table__header auction-name"><?php esc_html_e('Auction', 'phlex-theme'); ?></th>
                            <th class="woocommerce-orders-table__header auction-your-bid"><?php esc_html_e('Your Bid', 'phlex-theme'); ?></th>
                            <th class="woocommerce-orders-table__header auction-final-bid"><?php esc_html_e('Final Price', 'phlex-theme'); ?></th>
                            <th class="woocommerce-orders-table__header auction-status"><?php esc_html_e('Result', 'phlex-theme'); ?></th>
                            <th class="woocommerce-orders-table__header auction-date"><?php esc_html_e('Ended', 'phlex-theme'); ?></th>
                            <th class="woocommerce-orders-table__header auction-actions"><?php esc_html_e('Actions', 'phlex-theme'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($ended_auctions as $auction) : ?>
                            <tr class="woocommerce-orders-table__row auction-row auction-status-<?php echo esc_attr($auction['status']); ?>">
                                <td class="woocommerce-orders-table__cell auction-image-cell" data-title="<?php esc_attr_e('Image', 'phlex-theme'); ?>">
                                    <a href="<?php echo esc_url($auction['url']); ?>">
                                        <?php echo wp_kses_post($auction['image']); ?>
                                    </a>
                                </td>
                                <td class="woocommerce-orders-table__cell auction-name-cell" data-title="<?php esc_attr_e('Auction', 'phlex-theme'); ?>">
                                    <a href="<?php echo esc_url($auction['url']); ?>" class="auction-title-link">
                                        <?php echo esc_html($auction['title']); ?>
                                    </a>
                                </td>
                                <td class="woocommerce-orders-table__cell auction-your-bid-cell" data-title="<?php esc_attr_e('Your Bid', 'phlex-theme'); ?>">
                                    <span class="bid-amount"><?php echo wp_kses_post(wc_price($auction['user_max_bid'])); ?></span>
                                </td>
                                <td class="woocommerce-orders-table__cell auction-final-bid-cell" data-title="<?php esc_attr_e('Final Price', 'phlex-theme'); ?>">
                                    <span class="bid-amount final"><?php echo wp_kses_post(wc_price($auction['current_bid'])); ?></span>
                                </td>
                                <td class="woocommerce-orders-table__cell auction-status-cell" data-title="<?php esc_attr_e('Result', 'phlex-theme'); ?>">
                                    <span class="auction-status-badge status-<?php echo esc_attr($auction['status']); ?>">
                                        <?php if ($auction['status'] === 'won') : ?>
                                            <span class="dashicons dashicons-trophy"></span>
                                        <?php elseif ($auction['status'] === 'won_reserve_not_met') : ?>
                                            <span class="dashicons dashicons-info"></span>
                                        <?php else : ?>
                                            <span class="dashicons dashicons-dismiss"></span>
                                        <?php endif; ?>
                                        <?php echo esc_html($auction['status_label']); ?>
                                    </span>
                                </td>
                                <td class="woocommerce-orders-table__cell auction-date-cell" data-title="<?php esc_attr_e('Ended', 'phlex-theme'); ?>">
                                    <?php 
                                    if (!empty($auction['auction_end'])) {
                                        echo esc_html(date_i18n(get_option('date_format'), strtotime($auction['auction_end'])));
                                    } else {
                                        esc_html_e('N/A', 'phlex-theme');
                                    }
                                    ?>
                                </td>
                                <td class="woocommerce-orders-table__cell auction-actions-cell" data-title="<?php esc_attr_e('Actions', 'phlex-theme'); ?>">
                                    <div class="auction-actions-buttons">
                                        <?php if (!empty($auction['can_pay']) && !empty($auction['payment_url'])) : ?>
                                            <a href="<?php echo esc_url($auction['payment_url']); ?>" class="woocommerce-button button pay">
                                                <?php esc_html_e('Pay Now', 'phlex-theme'); ?>
                                            </a>
                                        <?php endif; ?>
                                        <a href="<?php echo esc_url($auction['url']); ?>" class="woocommerce-button button view">
                                            <?php esc_html_e('View', 'phlex-theme'); ?>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

    <?php endif; ?>
</div>

<style>
/* My Auctions Styles */
.woocommerce-my-auctions {
    margin-bottom: 40px;
}

.woocommerce-my-auctions h2 {
    margin-bottom: 20px;
    font-size: 1.75em;
    border-bottom: 2px solid #EBCC92;
    padding-bottom: 10px;
}

.woocommerce-my-auctions h3 {
    margin-top: 30px;
    margin-bottom: 10px;
    font-size: 1.3em;
}

.auctions-section {
    margin-bottom: 40px;
}

.section-description {
    color: #666;
    margin-bottom: 15px;
    font-size: 0.95em;
}

/* Table Styles */
.my_account_auctions {
    width: 100%;
    border-collapse: collapse;
}

.my_account_auctions th {
    text-align: left;
    padding: 12px 10px;
    border-bottom: 2px solid #ddd;
    font-weight: 600;
}

.my_account_auctions td {
    padding: 15px 10px;
    border-bottom: 1px solid #eee;
    vertical-align: middle;
}

.my_account_auctions .auction-image-cell img {
    width: 60px;
    height: 60px;
    object-fit: cover;
    border-radius: 4px;
}

.auction-title-link {
    font-weight: 500;
    color: #333;
    text-decoration: none;
}

.auction-title-link:hover {
    color: #EBCC92;
}

/* Status Badges */
.auction-status-badge {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 0.85em;
    font-weight: 600;
}

.auction-status-badge .dashicons {
    font-size: 16px;
    width: 16px;
    height: 16px;
}

.status-winning {
    background-color: #d4edda;
    color: #155724;
}

.status-outbid {
    background-color: #fff3cd;
    color: #856404;
}

.status-won {
    background-color: #28a745;
    color: #fff;
}

.status-won_reserve_not_met {
    background-color: #17a2b8;
    color: #fff;
}

.status-lost {
    background-color: #f8d7da;
    color: #721c24;
}

/* Row highlighting */
.auction-row.auction-status-winning {
    background-color: rgba(212, 237, 218, 0.3);
}

.auction-row.auction-status-outbid {
    background-color: rgba(255, 243, 205, 0.3);
}

.auction-row.auction-status-won {
    background-color: rgba(40, 167, 69, 0.1);
}

/* Bid Amount Styles */
.bid-amount {
    font-weight: 600;
}

.bid-amount.current {
    color: #EBCC92;
}

.bid-amount.final {
    color: #28a745;
}

/* Time Remaining */
.time-remaining {
    font-weight: 500;
    color: #e74c3c;
}

/* Summary Stats */
.auctions-summary {
    margin-top: 40px;
    padding-top: 20px;
    border-top: 1px solid #eee;
}

.summary-stats {
    display: flex;
    flex-wrap: wrap;
    gap: 20px;
    margin-top: 15px;
}

.stat-box {
    flex: 1;
    min-width: 150px;
    padding: 20px;
    background: #f8f9fa;
    border-radius: 8px;
    text-align: center;
    border: 1px solid #eee;
}

.stat-box .stat-number {
    display: block;
    font-size: 2em;
    font-weight: 700;
    color: #333;
}

.stat-box .stat-label {
    display: block;
    font-size: 0.85em;
    color: #666;
    margin-top: 5px;
}

.stat-box.stat-winning .stat-number {
    color: #28a745;
}

.stat-box.stat-won .stat-number {
    color: #EBCC92;
}

.stat-box.stat-outbid .stat-number {
    color: #ffc107;
}

/* Button Styles */
.auction-actions-buttons {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
}

.my_account_auctions .button.view,
.my_account_auctions .button.pay {
    padding: 8px 16px;
    font-size: 0.85em;
    background-color: #EBCC92;
    color: #000;
    border: none;
    border-radius: 4px;
    text-decoration: none;
    transition: background-color 0.3s ease;
    display: inline-block;
}

.my_account_auctions .button.view:hover {
    background-color: #d4b67a;
    color: #000;
}

.my_account_auctions .button.pay {
    background-color: #28a745;
    color: #fff;
}

.my_account_auctions .button.pay:hover {
    background-color: #218838;
    color: #fff;
}

/* Responsive */
@media (max-width: 768px) {
    .my_account_auctions thead {
        display: none;
    }
    
    .my_account_auctions tr {
        display: block;
        margin-bottom: 20px;
        border: 1px solid #eee;
        border-radius: 8px;
        padding: 15px;
    }
    
    .my_account_auctions td {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 10px 0;
        border-bottom: 1px solid #f5f5f5;
    }
    
    .my_account_auctions td:last-child {
        border-bottom: none;
    }
    
    .my_account_auctions td::before {
        content: attr(data-title);
        font-weight: 600;
        margin-right: 10px;
    }
    
    .my_account_auctions .auction-image-cell {
        justify-content: center;
    }
    
    .my_account_auctions .auction-image-cell::before {
        display: none;
    }
    
    .summary-stats {
        flex-direction: column;
    }
    
    .stat-box {
        min-width: 100%;
    }
}
</style>



