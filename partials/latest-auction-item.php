<?php
/**
 * Template for displaying the latest auction item
 * 
 * Variables available:
 * $product - WC_Product object
 * $product_name - Product title
 * $product_image - Product featured image HTML
 * $current_bid - Current bid amount
 * $bid_value - Formatted bid value or "No bids yet"
 * $auction_end - Auction end time
 * $time_remaining - Seconds remaining
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}
?>

<style>
    .auction-countdown-flex {
        display: flex;
    }

    @media (max-width: 600px) {
        .auction-countdown-flex {
            flex-direction: column;
            align-items: center;
            background-color:transparent;
          padding:30px;
        }

        .auction-link {
            font-size: 24px !important;
            /* Adjust font size for smaller screens */
        }
    }

    .countdown-expired {
        animation: pulse 2s infinite;
    }

    .countdown-timer-box {
        font-weight: bold;
    }

    @keyframes pulse {
        0% {
            opacity: 1;
        }

        50% {
            opacity: 0.7;
        }

        100% {
            opacity: 1;
        }
    }
</style>

<div class="latest-auction-item" style="display: flex; flex-direction:column; align-items:center;">
    <div class="auction-image">
        <?php echo $product_image; ?>
    </div>
    <div class="auction-details" style="display: flex; align-items:center; flex-direction: column;">
        <h3 style="max-width:500px;">
            <a class="auction-link" href="<?php echo esc_url(get_permalink()); ?>"
                style="text-decoration:none; text-align:center; display: inline-block; font-size: 40px; color: #B79345; font-style:italic; font-family:  'Wensley'; text-transform:uppercase;">
                <?php echo esc_html($product_name); ?>
            </a>
        </h3>
        <?php
        // Debug output - remove this after testing
        echo "<!-- Debug: time_remaining = " . var_export($time_remaining, true) . " -->";
        echo "<!-- Debug: auction_end = " . var_export($auction_end, true) . " -->";
        echo "<!-- Debug: auction_end type = " . gettype($auction_end) . " -->";
        echo "<!-- Debug: current time = " . time() . " -->";
        ?>
        <?php if ($time_remaining > 0): ?>
            <div class="auction-countdown" style="margin: 10px 0px; color: white;">
                <div id="countdown-timer-<?php echo $product->get_id(); ?>"
                    data-end-time="<?php echo esc_attr($auction_end); ?>"
                    style="font-size: 18px; background-color: transparent; color:white; padding:0px 10px; margin-top: 10px;">
                    <div class="auction-countdown-flex" style="gap: 5px; text-transform:uppercase; align-items: center;">
                        <div style="text-align: center;">
                            <?php echo __('AUCTION ENDS AFTER', 'wc_simple_auctions'); ?>
                        </div>
                        <div style="text-align: center;">
                            <div class="countdown-timer-box">
                                <span class="days">00</span> days
                            </div>

                        </div>
                        <div style="text-align: center;">
                            <div class="countdown-timer-box">
                                <span class="hours">00</span> hours
                            </div>

                        </div>
                        <div style="text-align: center;">
                            <div class="countdown-timer-box">
                                : <span class="minutes">00</span> min
                            </div>

                        </div>
                        <div style="text-align: center;">
                            <div class="countdown-timer-box">
                                : <span class="seconds">00</span> sec
                            </div>

                        </div>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="auction-ended" style="margin: 20px 0px; text-transform:capitalize; max-width:180px; color: white;">
                <strong><?php echo __('Auction Ended', 'wc_simple_auctions'); ?></strong>
            </div>
        <?php endif; ?>
        <a style="background-color: white; color: black; text-transform: uppercase; text-decoration:none; font-weight:bold; max-width:180px; justify-content:center; padding: 10px 30px; align-items:center; display:flex; gap:10px; color:#B79345; border:solid 2px #B79345; margin-top:10px;"
            href="<?php echo esc_url(get_permalink()); ?>" class="button bid-now">
            <?php echo __('Enter Bid', 'wc_simple_auctions'); ?>
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M4 12H20M20 12L14 6M20 12L14 18" stroke="#B79345" stroke-width="3" stroke-linecap="round"
                    stroke-linejoin="round" />
            </svg>

        </a>
    </div>
</div>

<script type="text/javascript">
    jQuery(document).ready(function ($) {
        console.log('Countdown script loaded');

        function startCountdown(elementId, endTime) {
            console.log('Starting countdown for element:', elementId, 'End time:', endTime);

            var countdownElement = $('#' + elementId);
            if (!countdownElement.length) {
                console.log('Countdown element not found:', elementId);
                return;
            }

            // Parse the date string properly
            var endTimestamp;
            if (typeof endTime === 'string' && endTime.includes('-')) {
                // If it's a date string like "2025-08-12 00:00", parse it
                endTimestamp = new Date(endTime).getTime();
            } else {
                // If it's already a timestamp, convert to milliseconds
                endTimestamp = parseInt(endTime) * 1000;
            }

            console.log('End timestamp (ms):', endTimestamp);
            console.log('Current time (ms):', new Date().getTime());

            // Validate the timestamp
            if (isNaN(endTimestamp) || endTimestamp <= 0) {
                console.log('Invalid end timestamp:', endTimestamp);
                return;
            }

            function updateCountdown() {
                var now = new Date().getTime();
                var distance = endTimestamp - now;

                console.log('Distance remaining:', distance, 'ms');

                if (distance < 0) {
                    countdownElement.html('<span style="color: #fff; font-weight: bold; padding: 0px 20px;" class="countdown-expired">Auction Ended</span>');
                    console.log('Auction ended');
                    return false; // Signal to stop interval
                }

                var days = Math.floor(distance / (1000 * 60 * 60 * 24));
                var hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
                var minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
                var seconds = Math.floor((distance % (1000 * 60)) / 1000);

                // Pad with zeros
                days = days.toString().padStart(2, '0');
                hours = hours.toString().padStart(2, '0');
                minutes = minutes.toString().padStart(2, '0');
                seconds = seconds.toString().padStart(2, '0');

                console.log('Updating countdown:', days, 'days', hours, 'hours', minutes, 'min', seconds, 'sec');

                countdownElement.find('.days').text(days);
                countdownElement.find('.hours').text(hours);
                countdownElement.find('.minutes').text(minutes);
                countdownElement.find('.seconds').text(seconds);

                return true; // Continue interval
            }

            // Update immediately
            if (updateCountdown() === false) {
                return; // Don't start interval if already ended
            }

            // Update every second
            var countdownInterval = setInterval(function () {
                if (updateCountdown() === false) {
                    clearInterval(countdownInterval);
                    console.log('Countdown interval cleared');
                }
            }, 1000);

            console.log('Countdown interval started');
        }

        // Initialize countdown for this product
        <?php if ($time_remaining > 0): ?>
            console.log('Initializing countdown with time_remaining:', <?php echo $time_remaining; ?>);
            console.log('Auction end from PHP:', '<?php echo $auction_end; ?>', 'Type:', typeof '<?php echo $auction_end; ?>');

            // Pass the timestamp correctly
            startCountdown('countdown-timer-<?php echo $product->get_id(); ?>', <?php echo $auction_end; ?>);
        <?php else: ?>
            console.log('Not starting countdown - time_remaining:', <?php echo $time_remaining; ?>);
        <?php endif; ?>
    });
</script>