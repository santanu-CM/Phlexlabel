<?php
/**
 * Dokan Update Customer to Vendor Template.
 *
 * @since 3.7.21
 *
 * @var int    $user_id
 * @var string $first_name
 * @var string $last_name
 * @var string $shop_url
 * @var string $show_toc
 * @var string $shop_name
 * @var string $phone
 * @var string $toc_page_id
 */

$home_url         = untrailingslashit( home_url() );
$custom_store_url = dokan_get_option( 'custom_store_url', 'dokan_general', 'store' );
$current_user = wp_get_current_user();
$user_fname = !empty($first_name) ? $first_name : $current_user->display_name;
$user_lname = !empty($last_name) ? $last_name : $current_user->display_name;
$user_email = $current_user->user_email;
$default_shop_name = !empty($shop_name) ? $shop_name : $current_user->display_name;
$default_shop_url = !empty($shop_url) ? $shop_url : sanitize_title($current_user->display_name);
$phone = "000000000";
$phone = !empty($phone) ? $phone : $current_user->billing_phone;
?>

<h2 id="account_migration"><?php esc_html_e( 'Upgrade Account to Profile', 'dokan-lite' ); ?></h2>
<form method="post" action="" class="update-customer-to-vendor register">
    <div class="dokan-become-seller">
        <div class="split-row form-row-wide" style="display: none !important;">
            <p class="form-row form-group">
                <label for="first-name"><?php esc_html_e( 'First Name', 'dokan-lite' ); ?> <span class="required">*</span></label>
                <input type="text" class="input-text form-control" name="fname" id="first-name" value="<?php echo esc_attr( $user_fname ); ?>" required="required" />
            </p>
            <p class="form-row form-group">
                <label for="last-name"><?php esc_html_e( 'Last Name', 'dokan-lite' ); ?> <span class="required">*</span></label>
                <input type="text" class="input-text form-control" name="lname" id="last-name" value="<?php echo esc_attr( $user_lname ); ?>" required="required" />
            </p>
        </div>

        <p class="form-row form-group form-row-wide">
            <label for="company-name"><?php esc_html_e( 'Full Name', 'dokan-lite' ); ?> <span class="required">*</span></label>
            <input type="text" class="input-text form-control" name="shopname" id="company-name" value="<?php echo esc_attr( $default_shop_name ); ?>" />
        </p>

        <p class="form-row form-group form-row-wide" style="display: none !important;">
            <label for="shop-phone"><?php esc_html_e( 'Phone Number', 'dokan-lite' ); ?><span class="required">*</span></label>
            <input type="text" class="input-text form-control" name="phone" id="shop-phone" value="<?php echo esc_attr( $phone ); ?>"  />
        </p>

        <?php
        /**
         * Hook for adding fields after vendor migration.
         *
         * @since 3.7.21
         */
        do_action( 'dokan_after_seller_migration_fields' );

        if ( $show_toc === 'on' && ! empty( $toc_page_id ) ) {
            $toc_page_url = get_permalink( $toc_page_id );
            ?>
            <p class="form-row form-group form-row-wide">
                <input class="tc_check_box" type="checkbox" id="tc_agree" name="tc_agree" required="required">
                <label style="display: inline" for="tc_agree">
                    <?php
                    $tc_link = sprintf( '<a target="_blank" href="%1$s">%2$s</a>', esc_url( $toc_page_url ), __( 'Terms &amp; Conditions', 'dokan-lite' ) );
                    // translators: 1. Terms and conditions of agreement link.
                    printf( __( 'I have read and agree to the %1$s.', 'dokan-lite' ), $tc_link );
                    ?>
                </label>
            </p>
        <?php } ?>

        <p class="form-row">
            <?php wp_nonce_field( 'account_migration', 'dokan_nonce' ); ?>
            <input type="hidden" name="user_id" value="<?php echo esc_attr( $user_id ); ?>">
            <input type="submit" class="dokan-btn dokan-btn-default" name="dokan_migration" value="<?php esc_attr_e( 'Create Profile', 'dokan-lite' ); ?>" />
        </p>
    </div>
</form>

<script>
    (function($) {
        // Sanitize phone input characters.
        //$( 'form.update-customer-to-vendor.register input#shop-phone' ).on( 'keydown', dokan_sanitize_phone_number );
    })(jQuery);
</script>
<style>
    p#account_migration {
        display: none !important;
    }
</style>