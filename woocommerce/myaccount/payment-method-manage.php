<?php
/**
 * Payment Method Manage Template
 *
 * Template for managing individual payment methods in my-account.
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

// Get payment method key from query string or endpoint value.
global $wp;
$method_key = '';
$is_edit_mode = false;

// First check GET parameter (most reliable after redirects)
if (isset($_GET['method'])) {
    $method_key = sanitize_text_field(wp_unslash($_GET['method']));
    $is_edit_mode = strpos($method_key, '-edit') !== false;
    $method_key = str_replace('-edit', '', $method_key);
}

// Fallback to query vars
if (empty($method_key) && isset($wp->query_vars['payment-method-manage'])) {
    $value = $wp->query_vars['payment-method-manage'];
    $method_key = str_replace('-edit', '', $value);
    $is_edit_mode = strpos($value, '-edit') !== false;
}

// Final fallback: check if method_key was passed in POST (for form submissions)
if (empty($method_key) && isset($_POST['payment_method_key'])) {
    $method_key = sanitize_text_field(wp_unslash($_POST['payment_method_key']));
    $is_edit_mode = strpos($method_key, '-edit') !== false;
    $method_key = str_replace('-edit', '', $method_key);
}

if (empty($method_key) || (!function_exists('dokan_withdraw_register_methods') && !function_exists('dokan_withdraw_get_methods'))) {
    echo '<div class="woocommerce-error">';
    echo '<p>' . esc_html__('Invalid payment method.', 'phlex-theme') . '</p>';
    echo '<a href="' . esc_url(wc_get_account_endpoint_url('payment-settings')) . '" class="button">' . esc_html__('Back to Payment Settings', 'phlex-theme') . '</a>';
    echo '</div>';
    return;
}

// Get full method data including callbacks, not just titles
if (function_exists('dokan_withdraw_register_methods')) {
    $all_methods = dokan_withdraw_register_methods();
} else {
    // Fallback if function doesn't exist
    $all_methods = dokan_withdraw_get_methods();
    // Convert to proper format if needed
    if (!empty($all_methods) && is_string(reset($all_methods))) {
        $registered = [];
        foreach ($all_methods as $key => $title) {
            $registered[$key] = [
                'title' => $title,
                'callback' => null, // Will need to be set manually
            ];
        }
        $all_methods = $registered;
    }
}

// Debug: Log available methods if WP_DEBUG is enabled
if (defined('WP_DEBUG') && WP_DEBUG && empty($method_key)) {
    error_log('Payment Method Debug - Available methods: ' . print_r(array_keys($all_methods), true));
    error_log('Payment Method Debug - Method key extracted: ' . $method_key);
}

if (!isset($all_methods[$method_key])) {
    echo '<div class="woocommerce-error">';
    echo '<p>' . esc_html__('Payment method not found.', 'phlex-theme') . '</p>';
    // Always show debug info to help diagnose the issue
    echo '<p><small><strong>Debug Info:</strong><br>';
    echo 'Method key extracted: "' . esc_html($method_key) . '"<br>';
    echo 'Available method keys: ' . esc_html(implode(', ', array_keys($all_methods))) . '<br>';
    echo 'GET method param: ' . (isset($_GET['method']) ? esc_html($_GET['method']) : 'not set') . '<br>';
    echo 'Query var: ' . (isset($wp->query_vars['payment-method-manage']) ? esc_html($wp->query_vars['payment-method-manage']) : 'not set');
    echo '</small></p>';
    echo '<a href="' . esc_url(wc_get_account_endpoint_url('payment-settings')) . '" class="button">' . esc_html__('Back to Payment Settings', 'phlex-theme') . '</a>';
    echo '</div>';
    return;
}

$method = $all_methods[$method_key];

// Ensure $method is an array, not a string.
if (!is_array($method)) {
    // If it's a string, convert it to array format.
    $method = [
        'title' => is_string($method) ? $method : $method_key,
        'callback' => null,
    ];
}

// Ensure method has required keys.
if (empty($method['title'])) {
    $method['title'] = $method_key;
}
$profile_info = get_user_meta($user_id, 'dokan_profile_settings', true);
if (empty($profile_info)) {
    $profile_info = [];
}

// Check if method is already configured.
$is_configured = false;
if (!empty($profile_info['payment'][$method_key])) {
    foreach ($profile_info['payment'][$method_key] as $key => $val) {
        if (!empty($val) && $key !== 'method') {
            $is_configured = true;
            break;
        }
    }
}

// Determine mode.
if ($is_configured) {
    $is_edit_mode = true;
}

$back_url = wc_get_account_endpoint_url('payment-settings');
?>

<div class="woocommerce-payment-method-manage">
    <div class="payment-method-header">
        <a href="<?php echo esc_url($back_url); ?>" class="button back-button">
            &larr; <?php esc_html_e('Back to Payment Settings', 'phlex-theme'); ?>
        </a>
        <h2>
            <?php
            if ($is_edit_mode) {
                $method_title = is_array($method) && isset($method['title']) ? $method['title'] : $method_key;
                printf(
                    /* translators: %s: payment method title */
                    esc_html__('Manage %s', 'phlex-theme'),
                    esc_html(apply_filters('dokan_payment_method_title', $method_title, $method))
                );
            } else {
                $method_title = is_array($method) && isset($method['title']) ? $method['title'] : $method_key;
                printf(
                    /* translators: %s: payment method title */
                    esc_html__('Setup %s', 'phlex-theme'),
                    esc_html(apply_filters('dokan_payment_method_title', $method_title, $method))
                );
            }
            ?>
        </h2>
    </div>

    <?php
    // Show status message if exists.
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    if (isset($_GET['status']) && isset($_GET['message'])) {
        $status = sanitize_text_field(wp_unslash($_GET['status']));
        $message = sanitize_text_field(wp_unslash($_GET['message']));
        $class = 'success' === $status ? 'woocommerce-message' : 'woocommerce-error';
        echo '<div class="' . esc_attr($class) . '"><p>' . esc_html($message) . '</p></div>';
    }
    ?>

    <form method="post" id="payment-form" action="<?php echo esc_url(wc_get_account_endpoint_url('payment-method-manage') . '?method=' . esc_attr($method_key)); ?>" class="payment-method-form">
        <?php wp_nonce_field('dokan_payment_settings_nonce'); ?>
        <input type="hidden" name="payment_method_key" value="<?php echo esc_attr($method_key); ?>">
        <input type="hidden" name="action" value="phlex_save_payment_method" id="phlex-payment-action">
        <input type="hidden" name="form_id" value="payment-form" id="dokan-form-id">

        <fieldset class="payment-field-<?php echo esc_attr($method_key); ?>">
            <?php
            // Call the payment method callback to render fields.
            if (isset($method['callback']) && is_callable($method['callback'])) {
                if ('bank' === $method_key) {
                    $profile_info['is_edit_mode'] = $is_edit_mode;
                    call_user_func($method['callback'], $profile_info);
                } else {
                    // For PayPal and other methods, ensure we pass the correct profile_info
                    // Ensure profile_info has the payment data structure
                    if (empty($profile_info['payment'])) {
                        $profile_info['payment'] = [];
                    }
                    ?>
                    <div class="form-group">
                        <label for="dokan_setting">
                            <?php 
                            $method_title = is_array($method) && isset($method['title']) ? $method['title'] : $method_key;
                            echo esc_html(apply_filters('dokan_payment_method_title', $method_title, $method)); 
                            ?>
                        </label>
                        <div class="form-fields">
                            <?php 
                            if (isset($method['callback']) && is_callable($method['callback'])) {
                                call_user_func($method['callback'], $profile_info);
                            } else {
                                echo '<p class="woocommerce-info">' . esc_html__('Payment method configuration form is not available.', 'phlex-theme') . '</p>';
                            }
                            ?>
                        </div>
                    </div>
                    <?php
                }
            } else {
                echo '<p class="woocommerce-info">' . esc_html__('Payment method configuration form is not available.', 'phlex-theme') . '</p>';
            }
            ?>
        </fieldset>

        <?php
        /**
         * Action hook for additional fields at bottom of payment settings form.
         */
        do_action('dokan_payment_settings_form_bottom', $user_id, $profile_info);
        ?>

        <?php if ('bank' !== $method_key) : ?>
            <div class="form-actions">
                <?php
                // Check if PayPal email is configured to show disconnect button
                $paypal_email = '';
                if ('paypal' === $method_key && !empty($profile_info['payment']['paypal']['email'])) {
                    $paypal_email = $profile_info['payment']['paypal']['email'];
                }
                ?>
                <button type="submit" name="dokan_update_payment_settings" class="ajax_prev button button-primary">
                    <?php esc_html_e('Update Settings', 'phlex-theme'); ?>
                </button>
                <?php if ('paypal' === $method_key && !empty($paypal_email)) : ?>
                    <button type="button" name="settings[paypal][disconnect]" class="ajax_prev disconnect dokan_payment_disconnect_btn button button-secondary" style="margin-left: 10px;">
                        <?php esc_html_e('Disconnect', 'phlex-theme'); ?>
                    </button>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </form>
</div>

