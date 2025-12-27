<?php
/**
 * Payment Settings Template
 *
 * Common payment module for resellers and vendors.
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
$handler = \Phlex_Theme\Payment_Handler::get_instance();

// Get Dokan payment methods data.
$active_methods = [];
$connected_methods = [];
$disconnected_methods = [];
$store_settings = [];
$profile_info = [];

if (function_exists('dokan_get_seller_active_withdraw_methods')) {
    $store_settings = get_user_meta($user_id, 'dokan_profile_settings', true);
    $profile_info = !empty($store_settings) ? $store_settings : [];
    
    // Get payment methods from Dokan Settings API.
    if (class_exists('\WeDevs\Dokan\Dashboard\Templates\Settings')) {
        $settings_api = new \WeDevs\Dokan\Dashboard\Templates\Settings();
        if (method_exists($settings_api, 'get_seller_payment_methods')) {
            $methods_data = $settings_api->get_seller_payment_methods($user_id);
            $active_methods = $methods_data['active_methods'] ?? [];
            $connected_methods = $methods_data['connected_methods'] ?? [];
            $disconnected_methods = $methods_data['disconnected_methods'] ?? [];
        }
    }
    
    // Fallback: manually categorize methods if API method not available.
    if (empty($active_methods)) {
        $active_methods = dokan_get_seller_active_withdraw_methods($user_id);
    }
    
    if (empty($connected_methods) && empty($disconnected_methods) && !empty($active_methods)) {
        $all_methods = dokan_withdraw_get_methods();
        $payment_settings = !empty($profile_info['payment']) ? $profile_info['payment'] : [];
        
        foreach ($active_methods as $method_key) {
            if (isset($all_methods[$method_key])) {
                $is_connected = false;
                
                // Check if method is connected using Dokan API.
                if (class_exists('\WeDevs\Dokan\Dashboard\Templates\Settings')) {
                    $settings_api = new \WeDevs\Dokan\Dashboard\Templates\Settings();
                    if (method_exists($settings_api, 'is_seller_connected')) {
                        $is_connected = $settings_api->is_seller_connected($method_key, $user_id);
                    }
                }
                
                // Fallback check in user meta.
                if (!$is_connected && !empty($payment_settings[$method_key])) {
                    foreach ($payment_settings[$method_key] as $key => $value) {
                        if (!empty($value) && $key !== 'method') {
                            $is_connected = true;
                            break;
                        }
                    }
                }
                
                if ($is_connected) {
                    $connected_methods[$method_key] = $all_methods[$method_key];
                } else {
                    $disconnected_methods[$method_key] = $all_methods[$method_key];
                }
            }
        }
    }
}

$is_configured = $handler->is_payment_configured($user_id);
?>

<div class="woocommerce-payment-settings">
    <h2><?php esc_html_e('Payment Settings', 'phlex-theme'); ?></h2>
    <p class="payment-settings-description">
        <?php esc_html_e('Configure your payment methods to receive payments for your products. You can add multiple payment methods.', 'phlex-theme'); ?>
    </p>
    
    <?php if (!$is_configured) : ?>
        <div class="woocommerce-info payment-not-configured-notice">
            <p>
                <strong><?php esc_html_e('Payment Method Not Configured', 'phlex-theme'); ?></strong>
            </p>
            <p>
                <?php esc_html_e('Please configure at least one payment method to receive payments. Without payment setup, customers cannot purchase your products.', 'phlex-theme'); ?>
            </p>
        </div>
    <?php else : ?>
        <div class="woocommerce-message payment-configured-notice">
            <p>
                <strong>✓ <?php esc_html_e('Payment Method Configured', 'phlex-theme'); ?></strong>
            </p>
            <p>
                <?php esc_html_e('Your payment method is set up and ready to receive payments.', 'phlex-theme'); ?>
            </p>
        </div>
    <?php endif; ?>

    <?php if (function_exists('dokan_get_navigation_url') && function_exists('dokan_withdraw_get_methods')) : ?>
        <div class="payment-methods-section">
            <h3><?php esc_html_e('Available Payment Methods', 'phlex-theme'); ?></h3>
            
            <?php if (!empty($active_methods)) : ?>
                <!-- Connected Payment Methods -->
                <?php if (!empty($connected_methods)) : ?>
                    <div class="payment-methods-connected">
                        <h4><?php esc_html_e('Configured Payment Methods', 'phlex-theme'); ?></h4>
                        <ul class="payment-methods-list connected-methods">
                            <?php foreach ($connected_methods as $method_key => $method) : 
                                $method_icon = function_exists('dokan_withdraw_get_method_icon') ? dokan_withdraw_get_method_icon($method_key) : '';
                                $manage_url = add_query_arg('method', $method_key, wc_get_account_endpoint_url('payment-method-manage'));
                            ?>
                                <li class="payment-method-item connected">
                                    <div class="method-info">
                                        <?php if ($method_icon) : ?>
                                            <img src="<?php echo esc_url($method_icon); ?>" alt="<?php echo esc_attr($method_key); ?>" class="method-icon">
                                        <?php endif; ?>
                                        <div class="method-details">
                                            <strong><?php echo esc_html(apply_filters('dokan_payment_method_title', $method['title'], $method)); ?></strong>
                                            <?php /*if (function_exists('dokan_withdraw_get_method_additional_info') && !empty(dokan_withdraw_get_method_additional_info($method_key))) : ?>
                                                <small><?php echo esc_html(dokan_withdraw_get_method_additional_info($method_key)); ?></small>
                                            <?php endif;*/ ?>
                                        </div>
                                    </div>
                                    <div class="method-actions">
                                        <a href="<?php echo esc_url($manage_url); ?>" class="button button-small">
                                            <?php esc_html_e('Manage', 'phlex-theme'); ?>
                                        </a>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <!-- Available but Not Configured Payment Methods -->
                <?php if (!empty($disconnected_methods)) : ?>
                    <div class="payment-methods-available">
                        <h4><?php esc_html_e('Available Payment Methods', 'phlex-theme'); ?></h4>
                        <p class="section-description">
                            <?php esc_html_e('Click on a payment method below to configure it:', 'phlex-theme'); ?>
                        </p>
                        <ul class="payment-methods-list available-methods">
                            <?php foreach ($disconnected_methods as $method_key => $method) : 
                                $method_icon = function_exists('dokan_withdraw_get_method_icon') ? dokan_withdraw_get_method_icon($method_key) : '';
                                $setup_url = add_query_arg('method', $method_key, wc_get_account_endpoint_url('payment-method-manage'));
                            ?>
                                <li class="payment-method-item available">
                                    <a href="<?php echo esc_url($setup_url); ?>" class="method-link">
                                        <div class="method-info">
                                            <?php if ($method_icon) : ?>
                                                <img src="<?php echo esc_url($method_icon); ?>" alt="<?php echo esc_attr($method_key); ?>" class="method-icon">
                                            <?php endif; ?>
                                            <div class="method-details">
                                                <strong>
                                                    <?php
                                                    printf(
                                                        /* translators: %s: payment method title */
                                                        esc_html__('Setup %s', 'phlex-theme'),
                                                        esc_html(apply_filters('dokan_payment_method_title', $method['title'], $method))
                                                    );
                                                    ?>
                                                </strong>
                                                <?php /*if (isset($method['description'])) : ?>
                                                    <small><?php echo esc_html($method['description']); ?></small>
                                                <?php endif;*/ ?>
                                            </div>
                                        </div>
                                        <span class="method-arrow">→</span>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
            <?php else : ?>
                <div class="woocommerce-info">
                    <p><?php esc_html_e('No payment methods are currently available. Please contact the administrator.', 'phlex-theme'); ?></p>
                </div>
            <?php endif; ?>
        </div>

        <div class="payment-settings-help">
            <h3><?php esc_html_e('Need Help?', 'phlex-theme'); ?></h3>
            <p>
                <?php esc_html_e('For detailed payment settings and management, you can also access the Dokan vendor dashboard:', 'phlex-theme'); ?>
            </p>
            <a href="<?php echo esc_url(dokan_get_navigation_url('settings/payment')); ?>" class="button">
                <?php esc_html_e('Open Dokan Payment Settings', 'phlex-theme'); ?>
            </a>
        </div>
    <?php else : ?>
        <div class="woocommerce-error">
            <p><?php esc_html_e('Dokan plugin is required for payment settings. Please ensure Dokan is installed and activated.', 'phlex-theme'); ?></p>
        </div>
    <?php endif; ?>
</div>

