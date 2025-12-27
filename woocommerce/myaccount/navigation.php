<?php
/**
 * My Account navigation
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/myaccount/navigation.php.
 *
 * HOWEVER, on occasion WooCommerce will need to update template files and you
 * (the theme developer) will need to copy the new files to your theme to
 * maintain compatibility. We try to do this as little as possible, but it does
 * happen. When this occurs the version of the template file will be bumped and
 * the readme will list any important changes.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 10.1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

do_action( 'woocommerce_before_account_navigation' );

// Get hierarchical menu structure
$woocommerce_handler = \Phlex_Theme\Woocommerce_Handler::get_instance();
$menu_items = wc_get_account_menu_items();
$hierarchical_menu = $woocommerce_handler->get_hierarchical_menu_structure( $menu_items );
?>

<nav class="woocommerce-MyAccount-navigation" aria-label="<?php esc_attr_e( 'Account pages', 'woocommerce' ); ?>">
	<ul>
		<?php foreach ( $hierarchical_menu as $key => $menu_item ) : ?>
			<?php if ( $menu_item['type'] === 'top' ) : ?>
				<!-- Top level menu item -->
				<li class="<?php echo esc_attr( wc_get_account_menu_item_classes( $menu_item['endpoint'] ) ); ?><?php echo $menu_item['is_active'] ? ' is-active' : ''; ?>">
					<a href="<?php echo esc_url( $menu_item['url'] ); ?>"><?php echo wp_kses_post( $menu_item['label'] ); ?></a>
				</li>
			<?php elseif ( $menu_item['type'] === 'parent' && ! empty( $menu_item['children'] ) ) : ?>
				<!-- Parent menu item with children -->
				<li class="woocommerce-MyAccount-navigation-link woocommerce-MyAccount-navigation-link--<?php echo esc_attr( $key ); ?> has-children<?php echo $menu_item['is_active'] ? ' is-active is-open' : ''; ?>">
					<a href="javascript:void(0);" class="parent-menu-toggle" data-menu-key="<?php echo esc_attr( $key ); ?>" role="button" aria-expanded="<?php echo $menu_item['is_active'] ? 'true' : 'false'; ?>">
						<?php echo esc_html( $menu_item['label'] ); ?>
						<span class="toggle-icon"><?php echo $menu_item['is_active'] ? '−' : '+'; ?></span>
					</a>
					<ul class="sub-menu">
						<?php foreach ( $menu_item['children'] as $child_key => $child ) : ?>
							<li class="woocommerce-MyAccount-navigation-link woocommerce-MyAccount-navigation-link--<?php echo esc_attr( $child['endpoint'] ); ?><?php echo $child['is_active'] ? ' is-active' : ''; ?>">
								<a href="<?php echo esc_url( $child['url'] ); ?>"><?php echo esc_html( $child['label'] ); ?></a>
							</li>
						<?php endforeach; ?>
					</ul>
				</li>
			<?php endif; ?>
		<?php endforeach; ?>
	</ul>
</nav>

<?php do_action( 'woocommerce_after_account_navigation' ); ?>
