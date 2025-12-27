<?php
/**
 * Template for displaying when no auction items are found
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}
?>

<div>
    <h3 style="text-align: center; color: #EBCC92; font-family: 'Wensley Demo', Sans-serif;">
        <?php echo __('No Current Active Auction For Now.', 'wc_simple_auctions'); ?>
    </h3>
</div>