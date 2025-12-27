<?php
/**
 * Dokan Become A Vendor Section Template.
 *
 * @since 3.7.21
 *
 * @package dokan
 */

// Don't show "Become a Seller" section for customers
$current_user = wp_get_current_user();
if ( ! empty( $current_user->ID ) && in_array( 'customer', (array) $current_user->roles, true ) && ! dokan_is_user_seller( $current_user->ID ) ) {
    return;
}
?>

<p>&nbsp;</p>

<ul class="dokan-account-migration-lists">
    <li>
        <div class="dokan-w8 left-content">
            <p><strong><?php esc_html_e( 'Become a Seller', 'dokan-lite' ); ?></strong></p>
            <p><?php esc_html_e( 'Sellers can sell products and manage a store with a Seller dashboard.', 'dokan-lite' ); ?></p>
        </div>
        <div class="dokan-w4 right-content">
            <a href="<?php echo esc_url( dokan_get_page_url( 'myaccount', 'woocommerce', 'account-migration' ) ); ?>" class="become-seller btn btn-primary"><?php esc_html_e( 'Become a Seller', 'dokan-lite' ); ?></a>
        </div>
        <div class="dokan-clearfix"></div>
    </li>

    <?php do_action( 'dokan_customer_account_migration_list' ); ?>
</ul>
