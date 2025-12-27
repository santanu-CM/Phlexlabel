<?php
$store_user    = dokan()->vendor->get( get_query_var( 'author' ) );
$store_info    = $store_user->get_shop_info();
$social_info   = $store_user->get_social_profiles();
$store_tabs    = dokan_get_store_tabs( $store_user->get_id() );
$social_fields = dokan_get_social_profile_fields();

$dokan_store_times = ! empty( $store_info['dokan_store_time'] ) ? $store_info['dokan_store_time'] : [];
$current_time      = dokan_current_datetime();
$today             = strtolower( $current_time->format( 'l' ) );

$dokan_appearance = get_option( 'dokan_appearance' );
$profile_layout   = empty( $dokan_appearance['store_header_template'] ) ? 'default' : $dokan_appearance['store_header_template'];
$store_address    = dokan_get_seller_short_address( $store_user->get_id(), false );

$dokan_store_time_enabled = isset( $store_info['dokan_store_time_enabled'] ) ? $store_info['dokan_store_time_enabled'] : '';
$store_open_notice        = isset( $store_info['dokan_store_open_notice'] ) && ! empty( $store_info['dokan_store_open_notice'] ) ? $store_info['dokan_store_open_notice'] : __( 'Store Open', 'dokan-lite' );
$store_closed_notice      = isset( $store_info['dokan_store_close_notice'] ) && ! empty( $store_info['dokan_store_close_notice'] ) ? $store_info['dokan_store_close_notice'] : __( 'Store Closed', 'dokan-lite' );
$show_store_open_close    = dokan_get_option( 'store_open_close', 'dokan_appearance', 'on' );

$general_settings = get_option( 'dokan_general', [] );
$banner_width     = dokan_get_vendor_store_banner_width();

if ( ( 'default' === $profile_layout ) || ( 'layout2' === $profile_layout ) ) {
    $profile_img_class = 'profile-img-circle';
} else {
    $profile_img_class = 'profile-img-square';
}

if ( 'layout3' === $profile_layout ) {
    unset( $store_info['banner'] );

    $no_banner_class      = ' profile-frame-no-banner';
    $no_banner_class_tabs = ' dokan-store-tabs-no-banner';
} else {
    $no_banner_class      = '';
    $no_banner_class_tabs = '';
}

?>
<style>
.dummy-image {
  background-image:url('https://phlexlabel.com/wp-content/uploads/2025/07/8f1d2b3593f506ed11b3a15843f7f288a7daeda2.png') !important;
  background-size:cover !important;
}
.profile-info-summery .profile-info i{
  margin-left:0px !important;
  padding:0px !important;
}
.dokan-info{
  margin-top:100px !important;
}
.site-main {
        max-width: 100vw !important;
 }
.dokan-info{
  max-width:1000px !important;
  margin:auto;
  color:black !important;
}
.seller-items {
  margin:150px auto !important;
  max-width:1200px !important;
}
.store-name{
  font-size:48px !important;
}
.dokan-single-store .profile-frame{
background-color:transparent !important;
}

.profile-info-head .profile-img.profile-img-circle img{
  background-color:black !important;
  border:solid 4px black !important;
}

.profile-info h5{
  font-size: 24px !important;
  font-weight:bold !important;
}

/* Center WooCommerce product cards without breaking the grid */
ul.products.columns-4 {
  --gap: 24px;
  display: flex !important;          /* works across themes (floats/grid) */
  flex-wrap: wrap;
  justify-content: center;           /* <— centers the row */
  gap: var(--gap);
  padding-left: 0;                   /* tidy UL default */
}

ul.products.columns-4 > li.product {
  list-style: none;
  float: none !important;            /* neutralize float-based themes */
  margin: 0 !important;              /* spacing handled by gap */
  flex: 0 1 calc(25% - var(--gap));  /* 4 columns on desktop */
  max-width: calc(25% - var(--gap));
}

/* Tablet: 3 columns */
@media (max-width: 1024px) {
  ul.products.columns-4 > li.product {
    flex-basis: calc(33.333% - var(--gap));
    max-width: calc(33.333% - var(--gap));
  }
}

/* Small tablet: 2 columns */
@media (max-width: 768px) {
  ul.products.columns-4 > li.product {
    flex-basis: calc(50% - var(--gap));
    max-width: calc(50% - var(--gap));
  }
  .edit-profile-btn{
    position:relative !important;
  }
}

/* Phones: 1 column */
@media (max-width: 480px) {
  ul.products.columns-4 > li.product {
    flex-basis: 100%;
    max-width: 100%;
  }
}


.profile-info-summery-wrapper{
  background-color:transparent !important;
  border:solid 1px transparent !important;
  color:white;
}

@media (max-width:1000px){
  .profile-info{
    flex-direction: column;
    align-items:center;
    position:relative !important;
  }
  .store-name{
  color:white !important;
  }
  .profile-info-img{
  height:200px !important;
  object-fit:cover;
  }
  .profile-info-box a{
    color: white !important;
  }
}




</style>
<div class="dokan-profile-frame-wrapper">
    <div class="profile-frame<?php echo esc_attr( $no_banner_class ); ?>">

        <div class="profile-info-box profile-layout-<?php echo esc_attr( $profile_layout ); ?>">
            <?php if ( $store_user->get_banner() ) { ?>
                <img src="<?php echo esc_url( $store_user->get_banner() ); ?>"
                    alt="<?php echo esc_attr( $store_user->get_shop_name() ); ?>"
                    title="<?php echo esc_attr( $store_user->get_shop_name() ); ?>"
                    class="profile-info-img">
            <?php } else { ?>
                <div class="profile-info-img dummy-image">&nbsp;</div>
            <?php } ?>

            <div class="profile-info-summery-wrapper dokan-clearfix" style="position:relative; width:100%;">
                <div class="profile-info-summery">
                    <div class="profile-info-head">
                        <div class="profile-img <?php echo esc_attr( $profile_img_class ); ?>">
                            <img src="<?php echo esc_url( $store_user->get_avatar() ); ?>"
                                alt="<?php echo esc_attr( $store_user->get_shop_name() ); ?>"
                                size="150">
                        </div>
                        <?php if ( ! empty( $store_user->get_shop_name() ) && 'default' === $profile_layout ) { ?>
                          <div style="display:flex; width:100%; max-width:800px; justify-content:space-between; position:absolute;">
                            <h1 class="store-name">
                                <?php echo esc_html( $store_user->get_shop_name() ); ?>
                                <?php do_action( 'dokan_store_header_after_store_name', $store_user ); ?>
                            </h1>
                          </div>
                        <?php } ?>
                    </div>

                    <div class="profile-info" style="display:flex; width:100%; max-width:1100px; justify-content:space-between; position:absolute; top:30px; left:50%; transform:translateX(-50%);">
                        <?php if ( ! empty( $store_user->get_shop_name() ) && 'default' !== $profile_layout ) { ?>
                            <div style="display:flex; flex:1; align-items:center; gap:10px;">
                              <h1 class="store-name">
                                  <?php echo esc_html( $store_user->get_shop_name() ); ?>
                                  <?php do_action( 'dokan_store_header_after_store_name', $store_user ); ?>
                              </h1>
                              <?php echo do_shortcode("[vendor_verified_badge]")?>
                            </div>
                          <div style="flex:1; max-width:260px; position:relative;">
                            <?php echo do_shortcode("[social_profiles]")?>
                            <div class="edit-profile-btn" style="position:absolute; top: 10px; right:0;">
                              <?php echo do_shortcode("[profile_edit_btn]")?>
                            </div>
                          </div>
                        <?php } ?>

                    </div> <!-- .profile-info -->
                </div><!-- .profile-info-summery -->
            </div><!-- .profile-info-summery-wrapper -->
        </div> <!-- .profile-info-box -->
    </div> <!-- .profile-frame -->
</div>
