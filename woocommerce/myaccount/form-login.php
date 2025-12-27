<?php
/**
 * Login Form
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/myaccount/form-login.php.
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
	exit; // Exit if accessed directly.
}

do_action( 'woocommerce_before_customer_login_form' ); ?>

<?php if ( 'yes' === get_option( 'woocommerce_enable_myaccount_registration' ) ) : ?>

<div class="u-columns col2-set" id="customer_login">

	<div class="u-column1 col-1">

<?php endif; ?>

		<h2><?php esc_html_e( 'Login', 'woocommerce' ); ?></h2>

		<?php
		/**
		 * CUSTOM: Nextend Social Login Buttons for Phlex theme.
		 */
		if ( class_exists( 'NextendSocialLogin' ) ||
			function_exists( 'nextend_social_login' ) ||
			function_exists( 'is_plugin_active' ) && is_plugin_active( 'nextend-social-login/nextend-social-login.php' ) ||
			shortcode_exists( 'nextend_social_login' ) ) :
		?>
		<div class="social-login-section" style="margin-bottom: 20px;">
			<?php
			// Try different methods to display Nextend Social Login.
			if ( shortcode_exists( 'nextend_social_login' ) ) {
				echo do_shortcode( '[nextend_social_login]' );
			} elseif ( class_exists( 'NextendSocialLogin' ) && method_exists( 'NextendSocialLogin', 'renderButtonsWithContainer' ) ) {
				echo NextendSocialLogin::renderButtonsWithContainer(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			} elseif ( function_exists( 'nextend_social_login' ) ) {
				nextend_social_login();
			} else {
				// Fallback manual button.
				echo '<div class="nsl-container">';
				echo '<a href="' . esc_url( wp_login_url() . '?loginSocial=google' ) . '" class="nsl-button nsl-button-google">';
				echo '<span>' . esc_html__( 'Continue with Google', 'phlex-theme' ) . '</span>';
				echo '</a>';
				echo '</div>';
			}
			?>
		</div>

		<div class="login-divider" style="text-align: center; margin: 20px 0; position: relative;">
			<span style="background: white; padding: 0 15px; color: #666; position: relative; z-index: 1;"><?php esc_html_e( 'OR', 'phlex-theme' ); ?></span>
			<hr style="position: absolute; top: 50%; left: 0; right: 0; margin: 0; border: none; border-top: 1px solid #ddd; z-index: 0;">
		</div>
		<?php endif; ?>

		<form class="woocommerce-form woocommerce-form-login login" method="post">

			<?php do_action( 'woocommerce_login_form_start' ); ?>

			<p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide">
				<label for="username"><?php esc_html_e( 'Username or email address', 'woocommerce' ); ?>&nbsp;<span class="required" aria-hidden="true">*</span><span class="screen-reader-text"><?php esc_html_e( 'Required', 'woocommerce' ); ?></span></label>
				<input type="text" class="woocommerce-Input woocommerce-Input--text input-text" name="username" id="username" autocomplete="username" value="<?php echo ( ! empty( $_POST['username'] ) ) ? esc_attr( wp_unslash( $_POST['username'] ) ) : ''; ?>" required aria-required="true" /><?php // @codingStandardsIgnoreLine ?>
			</p>
			<p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide">
				<label for="password"><?php esc_html_e( 'Password', 'woocommerce' ); ?>&nbsp;<span class="required" aria-hidden="true">*</span><span class="screen-reader-text"><?php esc_html_e( 'Required', 'woocommerce' ); ?></span></label>
				<input class="woocommerce-Input woocommerce-Input--text input-text" type="password" name="password" id="password" autocomplete="current-password" required aria-required="true" />
			</p>

			<?php do_action( 'woocommerce_login_form' ); ?>

			<p class="form-row">
				<label class="woocommerce-form__label woocommerce-form__label-for-checkbox woocommerce-form-login__rememberme">
					<input class="woocommerce-form__input woocommerce-form__input-checkbox" name="rememberme" type="checkbox" id="rememberme" value="forever" /> <span><?php esc_html_e( 'Remember me', 'woocommerce' ); ?></span>
				</label>
				<?php wp_nonce_field( 'woocommerce-login', 'woocommerce-login-nonce' ); ?>
				<button type="submit" class="woocommerce-button button woocommerce-form-login__submit<?php echo esc_attr( wc_wp_theme_get_element_class_name( 'button' ) ? ' ' . wc_wp_theme_get_element_class_name( 'button' ) : '' ); ?>" name="login" value="<?php esc_attr_e( 'Log in', 'woocommerce' ); ?>"><?php esc_html_e( 'Log in', 'woocommerce' ); ?></button>
			</p>
			<p class="woocommerce-LostPassword lost_password">
				<a href="<?php echo esc_url( wp_lostpassword_url() ); ?>"><?php esc_html_e( 'Lost your password?', 'woocommerce' ); ?></a>
			</p>

			<?php
			/**
			 * CUSTOM: Registration link for Phlex theme.
			 */
			?>
			<p style="color:white;"><?php esc_html_e( "Don't have an account?", 'phlex-theme' ); ?> <a href="<?php echo esc_url( home_url( '/register' ) ); ?>"><?php esc_html_e( 'Click here to register', 'phlex-theme' ); ?></a></p>

			<?php do_action( 'woocommerce_login_form_end' ); ?>

		</form>

<?php if ( 'yes' === get_option( 'woocommerce_enable_myaccount_registration' ) ) : ?>

	</div>

	<div class="u-column2 col-2">

		<h2><?php esc_html_e( 'Register', 'woocommerce' ); ?></h2>

		<?php
		/**
		 * CUSTOM: Nextend Social Login for Registration.
		 */
		if ( class_exists( 'NextendSocialLogin' ) ||
			function_exists( 'nextend_social_login' ) ||
			function_exists( 'is_plugin_active' ) && is_plugin_active( 'nextend-social-login/nextend-social-login.php' ) ||
			shortcode_exists( 'nextend_social_login' ) ) :
		?>
		<div class="social-login-section" style="margin-bottom: 20px;">
			<?php
			if ( shortcode_exists( 'nextend_social_login' ) ) {
				echo do_shortcode( '[nextend_social_login]' );
			}
			?>
		</div>

		<div class="register-divider" style="text-align: center; margin: 20px 0; position: relative;">
			<span style="background: white; padding: 0 15px; color: #666; position: relative; z-index: 1;"><?php esc_html_e( 'OR', 'phlex-theme' ); ?></span>
			<hr style="position: absolute; top: 50%; left: 0; right: 0; margin: 0; border: none; border-top: 1px solid #ddd; z-index: 0;">
		</div>
		<?php endif; ?>

		<form method="post" class="woocommerce-form woocommerce-form-register register" <?php do_action( 'woocommerce_register_form_tag' ); ?> >

			<?php do_action( 'woocommerce_register_form_start' ); ?>

			<?php if ( 'no' === get_option( 'woocommerce_registration_generate_username' ) ) : ?>

				<p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide">
					<label for="reg_username"><?php esc_html_e( 'Username', 'woocommerce' ); ?>&nbsp;<span class="required" aria-hidden="true">*</span><span class="screen-reader-text"><?php esc_html_e( 'Required', 'woocommerce' ); ?></span></label>
					<input type="text" class="woocommerce-Input woocommerce-Input--text input-text" name="username" id="reg_username" autocomplete="username" value="<?php echo ( ! empty( $_POST['username'] ) ) ? esc_attr( wp_unslash( $_POST['username'] ) ) : ''; ?>" required aria-required="true" /><?php // @codingStandardsIgnoreLine ?>
				</p>

			<?php endif; ?>

			<p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide">
				<label for="reg_email"><?php esc_html_e( 'Email address', 'woocommerce' ); ?>&nbsp;<span class="required" aria-hidden="true">*</span><span class="screen-reader-text"><?php esc_html_e( 'Required', 'woocommerce' ); ?></span></label>
				<input type="email" class="woocommerce-Input woocommerce-Input--text input-text" name="email" id="reg_email" autocomplete="email" value="<?php echo ( ! empty( $_POST['email'] ) ) ? esc_attr( wp_unslash( $_POST['email'] ) ) : ''; ?>" required aria-required="true" /><?php // @codingStandardsIgnoreLine ?>
			</p>

			<?php if ( 'no' === get_option( 'woocommerce_registration_generate_password' ) ) : ?>

				<p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide">
					<label for="reg_password"><?php esc_html_e( 'Password', 'woocommerce' ); ?>&nbsp;<span class="required" aria-hidden="true">*</span><span class="screen-reader-text"><?php esc_html_e( 'Required', 'woocommerce' ); ?></span></label>
					<input type="password" class="woocommerce-Input woocommerce-Input--text input-text" name="password" id="reg_password" autocomplete="new-password" required aria-required="true" />
				</p>

			<?php else : ?>

				<p><?php esc_html_e( 'A link to set a new password will be sent to your email address.', 'woocommerce' ); ?></p>

			<?php endif; ?>

			<?php do_action( 'woocommerce_register_form' ); ?>

			<p class="woocommerce-form-row form-row">
				<?php wp_nonce_field( 'woocommerce-register', 'woocommerce-register-nonce' ); ?>
				<button type="submit" class="woocommerce-button button woocommerce-form-register__submit<?php echo esc_attr( wc_wp_theme_get_element_class_name( 'button' ) ? ' ' . wc_wp_theme_get_element_class_name( 'button' ) : '' ); ?>" name="register" value="<?php esc_attr_e( 'Register', 'woocommerce' ); ?>"><?php esc_html_e( 'Register', 'woocommerce' ); ?></button>
			</p>

			<?php do_action( 'woocommerce_register_form_end' ); ?>

		</form>

	</div>

</div>
<?php endif; ?>

<style>
/* Social Login Styling - Blended with WooCommerce theme */
.social-login-section {
	margin-bottom: 20px;
	background: transparent;
	padding: 0;
	border: none;
	border-radius: 0;
}

.social-login-section .nsl-container {
	text-align: center;
	max-width: 100%;
	margin: 0;
}

.social-login-section .nsl-button,
.social-login-section a.nsl-button {
	display: block !important;
	width: 100% !important;
	max-width: 100% !important;
	margin: 0 0 15px 0 !important;
	padding: 15px 20px !important;
	border-radius: 4px !important;
	text-decoration: none !important;
	font-size: 16px !important;
	font-weight: 500 !important;
	transition: all 0.3s ease !important;
	box-sizing: border-box !important;
	text-align: center !important;
	min-height: 48px !important;
	display: flex !important;
	align-items: center !important;
	justify-content: center !important;
	position: relative !important;
}

.social-login-section .nsl-button-google,
.social-login-section a.nsl-button-google {
	background: #fff !important;
	color: #333 !important;
	border: 1px solid #ddd !important;
	box-shadow: 0 1px 3px rgba(0,0,0,0.1) !important;
}

.social-login-section .nsl-button-google:hover,
.social-login-section a.nsl-button-google:hover {
	background: #f8f9fa !important;
	border-color: #999 !important;
	box-shadow: 0 2px 5px rgba(0,0,0,0.15) !important;
	transform: translateY(-1px) !important;
}

.social-login-section .nsl-button-facebook,
.social-login-section a.nsl-button-facebook {
	background: #1877f2 !important;
	color: white !important;
	border: 1px solid #1877f2 !important;
	box-shadow: 0 1px 3px rgba(24,119,242,0.2) !important;
}

.social-login-section .nsl-button-facebook:hover,
.social-login-section a.nsl-button-facebook:hover {
	background: #166fe5 !important;
	border-color: #166fe5 !important;
	box-shadow: 0 2px 5px rgba(24,119,242,0.3) !important;
	transform: translateY(-1px) !important;
}

/* Button text styling */
.social-login-section .nsl-button span,
.social-login-section a.nsl-button span {
	font-weight: 500 !important;
	letter-spacing: 0.2px !important;
	font-family: inherit !important;
}

/* Divider styling - match WooCommerce form style */
.login-divider, .register-divider {
	margin: 20px 0;
	position: relative;
	text-align: center;
}

.login-divider span, .register-divider span {
	background: var(--woocommerce-color-background, #fff);
	padding: 0 15px;
	color: #666;
	font-size: 13px;
	font-weight: 400;
	text-transform: uppercase;
	letter-spacing: 0.5px;
}

.login-divider hr, .register-divider hr {
	border: none;
	border-top: 1px solid #e1e1e1;
	margin: 0;
	position: absolute;
	top: 50%;
	left: 0;
	right: 0;
	z-index: 0;
}

/* Make sure icons have proper spacing */
.social-login-section .nsl-button .nsl-button-icon,
.social-login-section a.nsl-button .nsl-button-icon {
	margin-right: 10px !important;
	width: 18px !important;
	height: 18px !important;
}

/* Responsive adjustments */
@media (max-width: 768px) {
	.social-login-section .nsl-button,
	.social-login-section a.nsl-button {
		padding: 12px 16px !important;
		font-size: 15px !important;
		min-height: 44px !important;
	}

	.login-divider, .register-divider {
		margin: 15px 0;
	}
}

/* Match WooCommerce button height and styling */
.social-login-section .nsl-button,
.social-login-section a.nsl-button {
	height: auto !important;
	line-height: 1.4 !important;
	font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen-Sans, Ubuntu, Cantarell, "Helvetica Neue", sans-serif !important;
}

/* Remove conflicting inline styles */
.social-login-section[style] {
	margin-bottom: 20px !important;
}

.login-divider[style], .register-divider[style] {
	text-align: center !important;
	margin: 20px 0 !important;
	position: relative !important;
}

.login-divider span[style], .register-divider span[style] {
	background: var(--woocommerce-color-background, #fff) !important;
	padding: 0 15px !important;
	color: #666 !important;
	position: relative !important;
	z-index: 1 !important;
}

.login-divider hr[style], .register-divider hr[style] {
	position: absolute !important;
	top: 50% !important;
	left: 0 !important;
	right: 0 !important;
	margin: 0 !important;
	border: none !important;
	border-top: 1px solid #e1e1e1 !important;
	z-index: 0 !important;
}
</style>

<?php do_action( 'woocommerce_after_customer_login_form' ); ?>
