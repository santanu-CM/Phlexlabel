<?php
/**
 * Admin Handler Class
 *
 * Handles WordPress admin customizations including custom columns,
 * admin notices, media library enhancements, and dashboard modifications.
 *
 * @package Phlex_Theme
 * @since 1.0.0
 * @requires PHP 8.4
 */

declare(strict_types=1);

namespace Phlex_Theme;

// Prevent direct access.
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class Admin_Handler
 *
 * Manages all admin-related customizations for the theme.
 *
 * @since 1.0.0
 */
final class Admin_Handler
{
    /**
     * Singleton instance.
     */
    private static ?self $instance = null;

    /**
     * Private constructor to enforce singleton pattern.
     */
    private function __construct()
    {
        $this->init_hooks();
    }

    /**
     * Get singleton instance.
     *
     * @return self The Admin_Handler instance.
     */
    public static function get_instance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Initialize WordPress hooks.
     *
     * @return void
     */
    private function init_hooks(): void
    {
        // User list columns.
        add_filter('manage_users_columns', [$this, 'add_verification_column']);
        add_action('manage_users_custom_column', [$this, 'display_verification_column'], 10, 3);

        // Media library columns.
        add_filter('manage_media_columns', [$this, 'add_upload_context_column']);
        add_action('manage_media_custom_column', [$this, 'display_upload_context_column'], 10, 2);

        // Admin notices.
        add_action('admin_notices', [$this, 'display_upload_limit_notice']);

        // Admin footer scripts.
        add_action('admin_footer', [$this, 'add_admin_footer_scripts']);

        // Dokan verification column value.
        add_action('dokan_verification_request_listing_column_value', [$this, 'display_social_verification'], 10, 3);

        // WPForms integration.
        add_filter('wpforms_process_filter', [$this, 'add_user_id_to_form'], 10, 3);
        add_action('wpforms_process_complete', [$this, 'handle_wpforms_submission'], 10, 3);
        add_filter('query', [$this, 'monitor_wpforms_updates']);

        // Hide payment settings button on account page.
        add_action('wp_head', [$this, 'hide_payment_settings_button']);

        // Vendor verification management.
        add_action('admin_menu', [$this, 'add_verification_admin_menu']);
        add_action('admin_init', [$this, 'handle_verification_action']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_verification_admin_assets']);
        add_action('wp_ajax_get_reseller_details', [$this, 'ajax_get_reseller_details']);
        
        // Clear verification cache when data is updated.
        add_action('updated_user_meta', [$this, 'clear_verification_cache'], 10, 3);

        // Rename Dokan "Vendor" menu to "Reseller".
        add_filter('dokan_admin_menu_title', [$this, 'rename_vendor_menu_to_reseller'], 10, 1);
        add_filter('admin_menu', [$this, 'rename_dokan_vendor_menu'], 999);
    }

    /**
     * Add verification status column to users list.
     *
     * @param array<string, string> $columns User columns.
     * @return array<string, string> Modified columns.
     */
    public function add_verification_column(array $columns): array
    {
        $columns['verification_status'] = __('Verification Status', 'phlex-theme');
        return $columns;
    }

    /**
     * Display verification status in user column.
     *
     * @param string $value       Column value.
     * @param string $column_name Column name.
     * @param int    $user_id     User ID.
     * @return string Column content.
     */
    public function display_verification_column(string $value, string $column_name, int $user_id): string
    {
        if ($column_name !== 'verification_status') {
            return $value;
        }

        $status = get_user_meta($user_id, 'dokan_verification_status', true);

        if ($status === 'approved') {
            return '<span style="color: green;">&#10004; ' . esc_html__('Verified', 'phlex-theme') . '</span>';
        }

        return '<span style="color: red;">&#10008; ' . esc_html__('Not Verified', 'phlex-theme') . '</span>';
    }

    /**
     * Add upload context column to media library.
     *
     * @param array<string, string> $columns Media columns.
     * @return array<string, string> Modified columns.
     */
    public function add_upload_context_column(array $columns): array
    {
        $columns['upload_context'] = __('Upload Type', 'phlex-theme');
        return $columns;
    }

    /**
     * Display upload context in media column.
     *
     * @param string $column_name   Column name.
     * @param int    $attachment_id Attachment ID.
     * @return void
     */
    public function display_upload_context_column(string $column_name, int $attachment_id): void
    {
        if ($column_name !== 'upload_context') {
            return;
        }

        $context = get_post_meta($attachment_id, '_upload_context', true);

        if ($context === 'admin') {
            echo '<span style="color: green; font-weight: bold;">' . esc_html__('Admin', 'phlex-theme') . '</span>';
        } else {
            echo esc_html($context ? ucfirst($context) : 'General');
        }
    }

    /**
     * Display upload limit admin notice.
     *
     * @return void
     */
    public function display_upload_limit_notice(): void
    {
        $screen = get_current_screen();

        if (!$screen || ($screen->post_type !== 'product' && $screen->id !== 'upload')) {
            return;
        }

        $is_admin = current_user_can('administrator');
        ?>
        <div class="notice notice-info">
            <p>
                <strong><?php esc_html_e('Upload Limits:', 'phlex-theme'); ?></strong>
                <?php if ($is_admin) : ?>
                    <span style="color: green;"><?php esc_html_e('Admin users: No limits', 'phlex-theme'); ?></span> |
                <?php endif; ?>
                <?php esc_html_e('Product images: 4 files max, 1MB each | General uploads: 2 files max, 2MB each | Images are automatically compressed to 1200x1200px max.', 'phlex-theme'); ?>
                <?php if ($is_admin) : ?>
                    <br><em><?php esc_html_e('Note: As an admin, you have unlimited upload privileges and no image compression.', 'phlex-theme'); ?></em>
                <?php endif; ?>
            </p>
        </div>
        <?php
    }

    /**
     * Add admin footer scripts.
     *
     * @return void
     */
    public function add_admin_footer_scripts(): void
    {
        $this->add_social_links_header_script();
        $this->add_upload_limit_script();
    }

    /**
     * Add script to change column header text.
     *
     * @return void
     */
    private function add_social_links_header_script(): void
    {
        ?>
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                const noteHeaders = document.querySelectorAll('.column.note');
                noteHeaders.forEach(header => {
                    header.textContent = '<?php echo esc_js(__('Social Links', 'phlex-theme')); ?>';
                });
            });
        </script>
        <?php
    }

    /**
     * Add upload limit JavaScript.
     *
     * @return void
     */
    private function add_upload_limit_script(): void
    {
        $screen = get_current_screen();

        if (!$screen || ($screen->post_type !== 'product' && $screen->id !== 'upload')) {
            return;
        }

        $is_admin = current_user_can('administrator');
        ?>
        <script>
            jQuery(document).ready(function($) {
                if (typeof wp !== 'undefined' && wp.media) {
                    var originalUploader = wp.media.view.UploaderInline;
                    wp.media.view.UploaderInline = originalUploader.extend({
                        ready: function() {
                            originalUploader.prototype.ready.apply(this, arguments);

                            <?php if ($is_admin) : ?>
                                var limitText = '<?php echo esc_js(__('Admin User: No upload limits or restrictions', 'phlex-theme')); ?>';
                                var bgColor = '#d1edff';
                                var borderColor = '#0073aa';
                            <?php else : ?>
                                var isProduct = window.location.href.indexOf('post_type=product') > -1 ||
                                    window.location.href.indexOf('dashboard/products') > -1;
                                var limitText = isProduct ?
                                    '<?php echo esc_js(__('Product Images: 4 files max, 1MB each', 'phlex-theme')); ?>' :
                                    '<?php echo esc_js(__('General Uploads: 2 files max, 2MB each', 'phlex-theme')); ?>';
                                var bgColor = '#f0f0f1';
                                var borderColor = '#0073aa';
                            <?php endif; ?>

                            this.$el.find('.upload-ui').append(
                                '<div style="background: ' + bgColor + '; padding: 10px; margin: 10px 0; border-left: 4px solid ' + borderColor + ';">' +
                                '<strong><?php echo esc_js(__('Upload Limits:', 'phlex-theme')); ?></strong> ' + limitText +
                                '</div>'
                            );
                        }
                    });
                }
            });
        </script>
        <?php
    }

    /**
     * Display social verification in Dokan column.
     *
     * @param string               $column_name Column name.
     * @param int                  $user_id     User ID.
     * @param array<string, mixed> $store_info  Store information.
     * @return void
     */
    public function display_social_verification(string $column_name, int $user_id, array $store_info): void
    {
        if ($column_name !== 'social_verification') {
            return;
        }

        $facebook_url  = get_user_meta($user_id, '_facebook_url', true);
        $instagram_url = get_user_meta($user_id, '_instagram_url', true);

        if (!$facebook_url && !$instagram_url) {
            echo esc_html__('Pending', 'phlex-theme');
            return;
        }

        $output = '';

        if ($facebook_url) {
            $output .= sprintf(
                '<a href="%s" target="_blank">%s <i class="fa fa-facebook"></i></a><br>',
                esc_url($facebook_url),
                esc_html__('Facebook', 'phlex-theme')
            );
        }

        if ($instagram_url) {
            $output .= sprintf(
                '<a href="%s" target="_blank">%s <i class="fa fa-instagram"></i></a>',
                esc_url($instagram_url),
                esc_html__('Instagram', 'phlex-theme')
            );
        }

        echo wp_kses_post($output);
    }

    /**
     * Add user ID to WPForms submission.
     *
     * @param array<string, mixed> $fields    Form fields.
     * @param array<string, mixed> $entry     Entry data.
     * @param array<string, mixed> $form_data Form data.
     * @return array<string, mixed> Modified fields.
     */
    public function add_user_id_to_form(array $fields, array $entry, array $form_data): array
    {
        if (isset($form_data['id']) && $form_data['id'] === '6204') {
            $fields['hidden_user_id'] = get_current_user_id();
        }

        return $fields;
    }

    /**
     * Handle WPForms submission.
     *
     * @param array<string, mixed> $fields    Form fields.
     * @param array<string, mixed> $entry     Entry data.
     * @param array<string, mixed> $form_data Form data.
     * @return void
     */
    public function handle_wpforms_submission(array $fields, array $entry, array $form_data): void
    {
        $current_user_id    = get_current_user_id();
        $fields['user_id']  = $current_user_id;
    }

    /**
     * Monitor WPForms entry updates for verification status.
     *
     * @param string $query The SQL query.
     * @return string The query.
     */
    public function monitor_wpforms_updates(string $query): string
    {
        global $wpdb;

        if (strpos($query, 'UPDATE `wp_wpforms_entries`') === false) {
            return $query;
        }

        // Extract entry ID from query.
        $start_pos = strpos($query, "`entry_id` = '");
        if ($start_pos === false) {
            return $query;
        }

        $start_pos += strlen("`entry_id` = '");
        $end_pos   = strpos($query, "'", $start_pos);
        $entry_id  = substr($query, $start_pos, $end_pos - $start_pos);

        // Determine status.
        $status = strpos($query, 'Approved') !== false ? 'approved' : 'rejected';

        // Get entry data.
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $entry = $wpdb->get_row(
            $wpdb->prepare("SELECT * FROM wp_wpforms_entries WHERE entry_id = %d", (int) $entry_id)
        );

        if (!$entry) {
            return $query;
        }

        if ($status === 'approved') {
            $this->approve_vendor_verification($entry);
        } else {
            $this->reject_vendor_verification($entry);
        }

        return $query;
    }

    /**
     * Approve vendor verification.
     *
     * @param object $entry The entry object.
     * @return void
     */
    private function approve_vendor_verification(object $entry): void
    {
        global $wpdb;

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
        $wpdb->insert(
            'wp_usermeta',
            [
                'user_id'    => $entry->user_id,
                'meta_key'   => 'dokan_verification_status',
                'meta_value' => 'approved',
            ],
            ['%d', '%s', '%s']
        );

        // Update social links.
        if (function_exists('dokan_get_store_info')) {
            $profile_info  = dokan_get_store_info($entry->user_id);
            $entry_fields  = json_decode($entry->fields);

            if (isset($entry_fields->{2}->value)) {
                $profile_info['social']['fb'] = $entry_fields->{2}->value;
            }

            if (isset($entry_fields->{3}->value)) {
                $profile_info['social']['instagram'] = $entry_fields->{3}->value;
            }

            update_user_meta($entry->user_id, 'dokan_profile_settings', $profile_info);
        }
    }

    /**
     * Reject vendor verification.
     *
     * @param object $entry The entry object.
     * @return void
     */
    private function reject_vendor_verification(object $entry): void
    {
        global $wpdb;

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
        $wpdb->delete(
            'wp_usermeta',
            [
                'user_id'  => $entry->user_id,
                'meta_key' => 'dokan_verification_status',
            ],
            ['%d', '%s']
        );
    }

    /**
     * Hide payment settings button on account page.
     *
     * @return void
     */
    public function hide_payment_settings_button(): void
    {
        if (!function_exists('is_account_page') || !is_account_page()) {
            return;
        }

        // CSS moved to admin-style.css - hide payment settings button
        echo '<button name="dokan_update_payment_settings" class="phlex-hide-payment-settings" style="display: none !important;"></button>';
    }

    /**
     * Add verification admin menu.
     *
     * @return void
     */
    public function add_verification_admin_menu(): void
    {
        add_submenu_page(
            'users.php',
            __('Reseller Verification', 'phlex-theme'),
            __('Reseller Verification', 'phlex-theme'),
            'manage_options',
            'vendor-verifications',
            [$this, 'render_verification_admin_page']
        );
    }

    /**
     * Handle verification actions (approve/reject).
     *
     * @return void
     */
    public function handle_verification_action(): void
    {
        // Check if we're on the verification page and action is requested.
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if (!isset($_GET['page']) || $_GET['page'] !== 'vendor-verifications') {
            return;
        }

        // Check user capability.
        if (!current_user_can('manage_options')) {
            return;
        }

        // Verify nonce.
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if (!isset($_GET['_wpnonce']) || !wp_verify_nonce($_GET['_wpnonce'], 'verification_action')) {
            return;
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $action = isset($_GET['action']) ? sanitize_text_field(wp_unslash($_GET['action'])) : '';
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $user_id = isset($_GET['user_id']) ? absint($_GET['user_id']) : 0;

        if (empty($action) || empty($user_id)) {
            return;
        }

        $user = get_userdata($user_id);
        if (!$user) {
            return;
        }

        // Get current verification data.
        $verification_data = get_user_meta($user_id, 'vendor_verification_data', true);
        if (!is_array($verification_data)) {
            $verification_data = [];
        }

        if ($action === 'approve') {
            // Approve verification.
            update_user_meta($user_id, 'vendor_verification_status', 'approved');
            $verification_data['approved_at'] = current_time('mysql');
            $verification_data['approved_by'] = get_current_user_id();
            $verification_data['rejection_reason'] = '';
            update_user_meta($user_id, 'vendor_verification_data', $verification_data);

            // Convert customer to vendor if not already a vendor.
            if (function_exists('dokan_user_update_to_seller') && 
                function_exists('dokan_is_user_seller') && 
                !dokan_is_user_seller($user_id)) {
                
                // Get user data for vendor conversion.
                $first_name = get_user_meta($user_id, 'first_name', true);
                $last_name = get_user_meta($user_id, 'last_name', true);
                $billing_phone = get_user_meta($user_id, 'billing_phone', true);
                $billing_address = get_user_meta($user_id, 'billing_address_1', true);
                
                // Use display name parts or default to display name.
                if (empty($first_name) || empty($last_name)) {
                    $display_name_parts = explode(' ', $user->display_name, 2);
                    $first_name = !empty($first_name) ? $first_name : (isset($display_name_parts[0]) ? $display_name_parts[0] : $user->display_name);
                    $last_name = !empty($last_name) ? $last_name : (isset($display_name_parts[1]) ? $display_name_parts[1] : '');
                }
                
                // Default shop name to display name if not set.
                $shop_name = $user->display_name;
                $shop_url = sanitize_title($user->user_login);
                
                // Default phone if not available.
                $phone = !empty($billing_phone) ? $billing_phone : '000000000';
                
                // Default address if not available.
                $address = !empty($billing_address) ? $billing_address : '';
                
                // Convert customer to vendor.
                dokan_user_update_to_seller(
                    $user,
                    [
                        'fname' => $first_name,
                        'lname' => $last_name ?: $first_name,
                        'shopname' => $shop_name,
                        'phone' => $phone,
                        'address' => $address,
                        'shopurl' => $shop_url,
                    ]
                );
            }

            // Send approval email.
            $account_url = wc_get_account_endpoint_url('dashboard');
            $subject = sprintf(__('[%s] Your Reseller Verification Has Been Approved', 'phlex-theme'), get_bloginfo('name'));
            $message = sprintf(
                /* translators: %1$s: user display name, %2$s: site name, %3$s: account dashboard URL */
                __('Hello %1$s,

Congratulations! Your reseller verification request has been reviewed and approved by our admin team.

You can now access all reseller features on our platform, including:
- Product management
- Order management
- Store settings
- And more reseller-specific features

Your account has been upgraded to reseller status. You can access your reseller dashboard at: %3$s

If you have any questions or need assistance, please don\'t hesitate to contact our support team.

Thank you for your patience during the verification process.

Best regards,
%2$s Team', 'phlex-theme'),
                $user->display_name,
                get_bloginfo('name'),
                $account_url
            );
            
            // Add HTML content type for better email formatting
            add_filter('wp_mail_content_type', [$this, 'set_html_content_type']);
            wp_mail($user->user_email, $subject, nl2br($message));
            remove_filter('wp_mail_content_type', [$this, 'set_html_content_type']);

            // Set success notice in transient (since we're redirecting).
            set_transient('reseller_verification_notice_' . get_current_user_id(), [
                'type' => 'success',
                'message' => __('Verification approved successfully.', 'phlex-theme'),
            ], 30);
        } elseif ($action === 'reject') {
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            $rejection_reason = isset($_GET['reason']) ? sanitize_textarea_field(wp_unslash($_GET['reason'])) : '';
            
            // Reject verification.
            $update_status = update_user_meta($user_id, 'vendor_verification_status', 'rejected');
            $verification_data['rejected_at'] = current_time('mysql');
            $verification_data['rejected_by'] = get_current_user_id();
            $verification_data['rejection_reason'] = $rejection_reason;
            $update_data = update_user_meta($user_id, 'vendor_verification_data', $verification_data);

            // Clear cache after status update.
            $this->clear_verification_cache(0, $user_id, 'vendor_verification_status');

            // Send rejection email.
            $verify_url = wc_get_account_endpoint_url('verify-yourself');
            $subject = sprintf(__('[%s] Reseller Verification Request Update', 'phlex-theme'), get_bloginfo('name'));
            $message = sprintf(
                /* translators: %1$s: user display name, %2$s: site name, %3$s: verify yourself URL */
                __('Hello %1$s,

Your reseller verification request has been reviewed by our admin team. Unfortunately, your request was not approved at this time.', 'phlex-theme'),
                $user->display_name,
                get_bloginfo('name'),
                $verify_url
            );
            
            // Add rejection reason if provided
            if (!empty($rejection_reason)) {
                $message .= "\n\n" . __('Reason for Rejection:', 'phlex-theme') . "\n" . $rejection_reason;
            }
            
            $message .= sprintf(
                /* translators: %1$s: verify yourself URL, %2$s: site name */
                __('

You can review your submission and submit a new verification request with updated information. Please ensure all required documents are clear and valid before resubmitting.

To submit a new verification request, please visit: %1$s

If you have any questions about this decision or need assistance, please contact our support team.

Thank you for your interest in becoming a reseller with %2$s.

Best regards,
%2$s Team', 'phlex-theme'),
                $verify_url,
                get_bloginfo('name')
            );
            
            // Add HTML content type for better email formatting
            add_filter('wp_mail_content_type', [$this, 'set_html_content_type']);
            wp_mail($user->user_email, $subject, nl2br($message));
            remove_filter('wp_mail_content_type', [$this, 'set_html_content_type']);

            // Set success notice in transient (since we're redirecting).
            set_transient('reseller_verification_notice_' . get_current_user_id(), [
                'type' => 'success',
                'message' => __('Verification rejected successfully.', 'phlex-theme'),
            ], 30);
        }

        // Build redirect URL preserving current status tab and search params.
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $status_tab = isset($_GET['status']) ? sanitize_text_field($_GET['status']) : '';
        $redirect_url = admin_url('users.php?page=vendor-verifications');
        
        // Preserve status tab in redirect (redirect to appropriate tab after action).
        if ($action === 'reject') {
            $redirect_url = add_query_arg('status', 'rejected', $redirect_url);
        } elseif ($action === 'approve') {
            $redirect_url = add_query_arg('status', 'approved', $redirect_url);
        } elseif ($status_tab) {
            $redirect_url = add_query_arg('status', $status_tab, $redirect_url);
        }
        
        // Preserve search parameters if they exist.
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if (isset($_GET['search_email']) && !empty($_GET['search_email'])) {
            $redirect_url = add_query_arg('search_email', sanitize_email($_GET['search_email']), $redirect_url);
        }
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if (isset($_GET['search_reseller']) && !empty($_GET['search_reseller'])) {
            $redirect_url = add_query_arg('search_reseller', sanitize_text_field($_GET['search_reseller']), $redirect_url);
        }
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if (isset($_GET['search_status']) && !empty($_GET['search_status'])) {
            $redirect_url = add_query_arg('search_status', sanitize_text_field($_GET['search_status']), $redirect_url);
        }
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if (isset($_GET['date_from']) && !empty($_GET['date_from'])) {
            $redirect_url = add_query_arg('date_from', sanitize_text_field($_GET['date_from']), $redirect_url);
        }
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if (isset($_GET['date_to']) && !empty($_GET['date_to'])) {
            $redirect_url = add_query_arg('date_to', sanitize_text_field($_GET['date_to']), $redirect_url);
        }

        // Redirect to remove action query params but preserve others.
        wp_safe_redirect($redirect_url);
        exit;
    }

    /**
     * Render verification admin page.
     *
     * @return void
     */
    public function render_verification_admin_page(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have sufficient permissions to access this page.', 'phlex-theme'));
        }

        // Display success/error notices from transient.
        $notice = get_transient('reseller_verification_notice_' . get_current_user_id());
        if ($notice) {
            delete_transient('reseller_verification_notice_' . get_current_user_id());
            $notice_class = isset($notice['type']) && $notice['type'] === 'success' ? 'notice-success' : 'notice-error';
            echo '<div class="notice ' . esc_attr($notice_class) . ' is-dismissible"><p>' . esc_html($notice['message']) . '</p></div>';
        }

        // Get search parameters.
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $search_email = isset($_GET['search_email']) ? sanitize_email($_GET['search_email']) : '';
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $search_reseller = isset($_GET['search_reseller']) ? sanitize_text_field($_GET['search_reseller']) : '';
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $search_status = isset($_GET['search_status']) ? sanitize_text_field($_GET['search_status']) : '';
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $date_from = isset($_GET['date_from']) ? sanitize_text_field($_GET['date_from']) : '';
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $date_to = isset($_GET['date_to']) ? sanitize_text_field($_GET['date_to']) : '';
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $current_status_tab = isset($_GET['status']) ? sanitize_text_field($_GET['status']) : 'pending';
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $paged = isset($_GET['paged']) ? absint($_GET['paged']) : 1;
        $per_page = 20;

        // Create cache key based on search parameters.
        $cache_key = 'reseller_verifications_' . md5(serialize([
            'status' => $current_status_tab,
            'search_email' => $search_email,
            'search_reseller' => $search_reseller,
            'search_status' => $search_status,
            'date_from' => $date_from,
            'date_to' => $date_to,
        ]));

        // Try to get cached data (cache for 5 minutes using transients).
        $filtered_vendors = get_transient($cache_key);

        if (false === $filtered_vendors) {
            // Build optimized query arguments.
            // Query all users (customers and sellers) who have submitted verification requests
            $args = [
                'number' => -1,
                'meta_query' => [
                    [
                        'key' => 'vendor_verification_status',
                        'compare' => 'EXISTS',
                    ],
                ],
            ];

            // Optimize: Filter by status in query only if we have search_status (not status tab).
            // Status tab is for display only, search_status is for actual filtering.
            if ($search_status) {
                $args['meta_query'][] = [
                    'key' => 'vendor_verification_status',
                    'value' => $search_status,
                    'compare' => '=',
                ];
                // Combine meta queries.
                $args['meta_query']['relation'] = 'AND';
            }

            // Optimize: Filter by search terms if provided.
            // WordPress search can handle email, login, or display name in one search.
            if ($search_email || $search_reseller) {
                // Use the first provided search term (email takes priority if both provided).
                $search_term = $search_email ? $search_email : $search_reseller;
                $args['search'] = '*' . $search_term . '*';
                if ($search_email && !$search_reseller) {
                    // Email only search.
                    $args['search_columns'] = ['user_email'];
                } elseif (!$search_email && $search_reseller) {
                    // Name/username only search.
                    $args['search_columns'] = ['user_login', 'display_name'];
                } else {
                    // Both provided - search all columns.
                    $args['search_columns'] = ['user_email', 'user_login', 'display_name'];
                }
            }

            $vendors = get_users($args);

            // Get all verification data in bulk (more efficient than individual calls).
            $all_verification_statuses = [];
            $all_verification_data = [];
            if (!empty($vendors)) {
                $user_ids = wp_list_pluck($vendors, 'ID');
                foreach ($user_ids as $user_id) {
                    $all_verification_statuses[$user_id] = get_user_meta($user_id, 'vendor_verification_status', true);
                    $all_verification_data[$user_id] = get_user_meta($user_id, 'vendor_verification_data', true);
                }
            }

            // Filter vendors based on remaining search criteria (date range and additional filters).
            $filtered_vendors = [];
            foreach ($vendors as $vendor) {
                $status = $all_verification_statuses[$vendor->ID] ?? '';
                $verification_data = $all_verification_data[$vendor->ID] ?? [];

                // Filter by search_status if provided (not status tab).
                if ($search_status && $status !== $search_status) {
                    continue;
                }

                // Filter by email - always check in PHP for accuracy.
                if ($search_email && stripos($vendor->user_email, $search_email) === false) {
                    continue;
                }

                // Filter by reseller name/username - always check in PHP for accuracy.
                if ($search_reseller) {
                    $search_lower = strtolower($search_reseller);
                    $display_name = strtolower($vendor->display_name);
                    $user_login = strtolower($vendor->user_login);
                    if (strpos($display_name, $search_lower) === false && strpos($user_login, $search_lower) === false) {
                        continue;
                    }
                }

                // Filter by date range.
                if ($date_from || $date_to) {
                    $submitted_at = isset($verification_data['submitted_at']) ? $verification_data['submitted_at'] : '';
                    if (!$submitted_at) {
                        continue;
                    }
                    $submitted_timestamp = strtotime($submitted_at);
                    if ($date_from && $submitted_timestamp < strtotime($date_from)) {
                        continue;
                    }
                    if ($date_to && $submitted_timestamp > strtotime($date_to . ' 23:59:59')) {
                        continue;
                    }
                }

                $vendor_data = [
                    'user_id' => $vendor->ID,
                    'user' => $vendor,
                    'status' => $status,
                    'data' => $verification_data,
                ];

                $filtered_vendors[] = $vendor_data;
            }

            // Cache the results for 5 minutes using transients.
            set_transient($cache_key, $filtered_vendors, 300);
        }

        // Separate by status for counts (ALL filtered vendors, not filtered by tab).
        $pending = [];
        $approved = [];
        $rejected = [];

        foreach ($filtered_vendors as $vendor_data) {
            $status = $vendor_data['status'];
            if ($status === 'pending') {
                $pending[] = $vendor_data;
            } elseif ($status === 'approved') {
                $approved[] = $vendor_data;
            } elseif ($status === 'rejected') {
                $rejected[] = $vendor_data;
            }
        }

        // Get current status list for pagination (filter by status tab for display only).
        $current_list = [];
        if ($current_status_tab === 'pending') {
            $current_list = $pending;
        } elseif ($current_status_tab === 'approved') {
            $current_list = $approved;
        } elseif ($current_status_tab === 'rejected') {
            $current_list = $rejected;
        }

        // Pagination.
        $total_items = count($current_list);
        $total_pages = ceil($total_items / $per_page);
        $offset = ($paged - 1) * $per_page;
        $paginated_list = array_slice($current_list, $offset, $per_page);

        // Build pagination links with all query parameters preserved.
        $pagination_base = add_query_arg([
            'page' => 'vendor-verifications',
            'status' => $current_status_tab,
            'search_email' => $search_email,
            'search_reseller' => $search_reseller,
            'search_status' => $search_status,
            'date_from' => $date_from,
            'date_to' => $date_to,
            'paged' => '%#%',
        ], admin_url('users.php'));

        $page_links = paginate_links([
            'base' => $pagination_base,
            'format' => '',
            'prev_text' => __('&laquo;'),
            'next_text' => __('&raquo;'),
            'total' => $total_pages,
            'current' => $paged,
        ]);

        ?>
        <div class="wrap">
            <h1><?php esc_html_e('Reseller Verification', 'phlex-theme'); ?></h1>

            <!-- Search Form -->
            <div class="reseller-verification-search">
                <h2><?php esc_html_e('Search Resellers', 'phlex-theme'); ?></h2>
                <form id="reseller-verification-search-form" method="get" action="">
                    <input type="hidden" name="page" value="vendor-verifications">
                    <input type="hidden" name="status" value="<?php echo esc_attr($current_status_tab); ?>">
                    <div class="search-form-row">
                        <div class="search-form-group">
                            <label for="search_reseller"><?php esc_html_e('Reseller Name', 'phlex-theme'); ?></label>
                            <input type="text" id="search_reseller" name="search_reseller" value="<?php echo esc_attr($search_reseller); ?>" placeholder="<?php esc_attr_e('Search by name or username', 'phlex-theme'); ?>">
                        </div>
                        <div class="search-form-group">
                            <label for="search_email"><?php esc_html_e('Email', 'phlex-theme'); ?></label>
                            <input type="email" id="search_email" name="search_email" value="<?php echo esc_attr($search_email); ?>" placeholder="<?php esc_attr_e('Search by email', 'phlex-theme'); ?>">
                        </div>
                        <div class="search-form-group">
                            <label for="search_status"><?php esc_html_e('Status', 'phlex-theme'); ?></label>
                            <select id="search_status" name="search_status">
                                <option value=""><?php esc_html_e('All Statuses', 'phlex-theme'); ?></option>
                                <option value="pending" <?php selected($search_status, 'pending'); ?>><?php esc_html_e('Pending', 'phlex-theme'); ?></option>
                                <option value="approved" <?php selected($search_status, 'approved'); ?>><?php esc_html_e('Approved', 'phlex-theme'); ?></option>
                                <option value="rejected" <?php selected($search_status, 'rejected'); ?>><?php esc_html_e('Rejected', 'phlex-theme'); ?></option>
                            </select>
                        </div>
                        <div class="search-form-group">
                            <label for="date_from"><?php esc_html_e('Submitted From', 'phlex-theme'); ?></label>
                            <input type="date" id="date_from" name="date_from" value="<?php echo esc_attr($date_from); ?>">
                        </div>
                        <div class="search-form-group">
                            <label for="date_to"><?php esc_html_e('Submitted To', 'phlex-theme'); ?></label>
                            <input type="date" id="date_to" name="date_to" value="<?php echo esc_attr($date_to); ?>">
                        </div>
                        <div class="search-form-actions">
                            <input type="submit" class="button button-primary" value="<?php esc_attr_e('Search', 'phlex-theme'); ?>">
                            <a href="<?php echo esc_url(admin_url('users.php?page=vendor-verifications')); ?>" class="button clear-search"><?php esc_html_e('Clear', 'phlex-theme'); ?></a>
                        </div>
                    </div>
                </form>
            </div>

            <ul class="subsubsub">
                <li>
                    <a href="<?php echo esc_url(add_query_arg('status', 'pending', remove_query_arg(['paged']))); ?>" class="<?php echo $current_status_tab === 'pending' ? 'current' : ''; ?>">
                        <?php esc_html_e('Pending', 'phlex-theme'); ?> 
                        <span class="count">(<?php echo count($pending); ?>)</span>
                    </a> |
                </li>
                <li>
                    <a href="<?php echo esc_url(add_query_arg('status', 'approved', remove_query_arg(['paged']))); ?>" class="<?php echo $current_status_tab === 'approved' ? 'current' : ''; ?>">
                        <?php esc_html_e('Approved', 'phlex-theme'); ?> 
                        <span class="count">(<?php echo count($approved); ?>)</span>
                    </a> |
                </li>
                <li>
                    <a href="<?php echo esc_url(add_query_arg('status', 'rejected', remove_query_arg(['paged']))); ?>" class="<?php echo $current_status_tab === 'rejected' ? 'current' : ''; ?>">
                        <?php esc_html_e('Rejected', 'phlex-theme'); ?> 
                        <span class="count">(<?php echo count($rejected); ?>)</span>
                    </a>
                </li>
            </ul>

            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th><?php esc_html_e('Reseller', 'phlex-theme'); ?></th>
                        <th><?php esc_html_e('Email', 'phlex-theme'); ?></th>
                        <th><?php esc_html_e('Facebook', 'phlex-theme'); ?></th>
                        <th><?php esc_html_e('Instagram', 'phlex-theme'); ?></th>
                        <th><?php esc_html_e('ID Photo', 'phlex-theme'); ?></th>
                        <th><?php esc_html_e('Status', 'phlex-theme'); ?></th>
                        <th><?php esc_html_e('Submitted', 'phlex-theme'); ?></th>
                        <th><?php esc_html_e('Actions', 'phlex-theme'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    if (empty($paginated_list)) :
                        ?>
                        <tr>
                            <td colspan="8"><?php esc_html_e('No verification requests found.', 'phlex-theme'); ?></td>
                        </tr>
                    <?php else : ?>
                        <?php foreach ($paginated_list as $verification) : 
                            $user_id = $verification['user_id'];
                            $user = $verification['user'];
                            $status = $verification['status'];
                            $data = $verification['data'];
                            $facebook_url = isset($data['facebook_url']) ? esc_url($data['facebook_url']) : '';
                            $instagram_url = isset($data['instagram_url']) ? esc_url($data['instagram_url']) : '';
                            $id_photo_id = isset($data['id_photo_id']) ? absint($data['id_photo_id']) : 0;
                            $submitted_at = isset($data['submitted_at']) ? $data['submitted_at'] : '';
                            $rejection_reason = isset($data['rejection_reason']) ? esc_html($data['rejection_reason']) : '';
                            ?>
                            <tr data-status="<?php echo esc_attr($status); ?>">
                                <td>
                                    <a href="#" class="view-reseller-details" data-user-id="<?php echo esc_attr($user_id); ?>" style="text-decoration: none; color: #0073aa; cursor: pointer;">
                                        <strong><?php echo esc_html($user->display_name); ?></strong><br>
                                        <small><?php echo esc_html($user->user_login); ?></small>
                                    </a>
                                </td>
                                <td><?php echo esc_html($user->user_email); ?></td>
                                <td>
                                    <?php if ($facebook_url) : ?>
                                        <a href="<?php echo esc_url($facebook_url); ?>" target="_blank" rel="noopener"><?php esc_html_e('View Profile', 'phlex-theme'); ?></a>
                                    <?php else : ?>
                                        <span class="dashicons dashicons-minus"></span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($instagram_url) : ?>
                                        <a href="<?php echo esc_url($instagram_url); ?>" target="_blank" rel="noopener"><?php esc_html_e('View Profile', 'phlex-theme'); ?></a>
                                    <?php else : ?>
                                        <span class="dashicons dashicons-minus"></span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($id_photo_id) : 
                                        // Get attachment URL (works for both images and PDFs)
                                        $id_photo_url = wp_get_attachment_url($id_photo_id);
                                        $mime_type = get_post_mime_type($id_photo_id);
                                        $is_pdf = $mime_type === 'application/pdf';
                                        ?>
                                        <a href="<?php echo esc_url($id_photo_url); ?>" class="view-id-photo" data-photo-id="<?php echo esc_attr($id_photo_id); ?>" data-photo-url="<?php echo esc_url($id_photo_url); ?>" data-mime-type="<?php echo esc_attr($mime_type); ?>">
                                            <?php echo $is_pdf ? esc_html__('View PDF', 'phlex-theme') : esc_html__('View Photo', 'phlex-theme'); ?>
                                        </a>
                                    <?php else : ?>
                                        <span class="dashicons dashicons-minus"></span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php
                                    if ($status === 'pending') {
                                        echo '<span class="status-pending">' . esc_html__('Pending', 'phlex-theme') . '</span>';
                                    } elseif ($status === 'approved') {
                                        echo '<span class="status-approved" style="color: green;">' . esc_html__('Approved', 'phlex-theme') . '</span>';
                                    } elseif ($status === 'rejected') {
                                        echo '<span class="status-rejected" style="color: red;">' . esc_html__('Rejected', 'phlex-theme') . '</span>';
                                        if ($rejection_reason) {
                                            echo '<br><small>' . esc_html($rejection_reason) . '</small>';
                                        }
                                    }
                                    ?>
                                </td>
                                <td>
                                    <?php
                                    if ($submitted_at) {
                                        echo esc_html(date_i18n(get_option('date_format') . ' ' . get_option('time_format'), strtotime($submitted_at)));
                                    } else {
                                        echo '&mdash;';
                                    }
                                    ?>
                                </td>
                                <td>
                                    <?php if ($status === 'pending') : ?>
                                        <?php
                                        $approve_url = wp_nonce_url(
                                            admin_url('users.php?page=vendor-verifications&action=approve&user_id=' . $user_id),
                                            'verification_action'
                                        );
                                        $reject_url = wp_nonce_url(
                                            admin_url('users.php?page=vendor-verifications&action=reject&user_id=' . $user_id),
                                            'verification_action'
                                        );
                                        ?>
                                        <a href="<?php echo esc_url($approve_url); ?>" class="button button-small button-primary approve-verification">
                                            <?php esc_html_e('Approve', 'phlex-theme'); ?>
                                        </a>
                                        <a href="#" class="button button-small reject-verification" data-user-id="<?php echo esc_attr($user_id); ?>" data-reject-url="<?php echo esc_url($reject_url); ?>">
                                            <?php esc_html_e('Reject', 'phlex-theme'); ?>
                                        </a>
                                    <?php elseif ($status === 'rejected') : ?>
                                        <?php
                                        $approve_url = wp_nonce_url(
                                            admin_url('users.php?page=vendor-verifications&action=approve&user_id=' . $user_id),
                                            'verification_action'
                                        );
                                        ?>
                                        <a href="<?php echo esc_url($approve_url); ?>" class="button button-small button-primary approve-verification">
                                            <?php esc_html_e('Approve', 'phlex-theme'); ?>
                                        </a>
                                    <?php else : ?>
                                        <?php
                                        $reject_url = wp_nonce_url(
                                            admin_url('users.php?page=vendor-verifications&action=reject&user_id=' . $user_id),
                                            'verification_action'
                                        );
                                        ?>
                                        <a href="#" class="button button-small reject-verification" data-user-id="<?php echo esc_attr($user_id); ?>" data-reject-url="<?php echo esc_url($reject_url); ?>">
                                            <?php esc_html_e('Reject', 'phlex-theme'); ?>
                                        </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>

            <!-- Pagination -->
            <?php if ($total_pages > 1) : ?>
                <div class="pagination-wrapper tablenav">
                    <div class="tablenav-pages">
                        <?php echo $page_links; ?>
                        <span class="displaying-num">
                            <?php
                            printf(
                                /* translators: %1$s: current page items, %2$s: total items */
                                esc_html__('%1$s of %2$s items', 'phlex-theme'),
                                number_format_i18n(count($paginated_list)),
                                number_format_i18n($total_items)
                            );
                            ?>
                        </span>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Rejection reason modal -->
            <div id="rejection-modal" style="display: none;">
                <div class="rejection-modal-content">
                    <h3><?php esc_html_e('Reject Verification', 'phlex-theme'); ?></h3>
                    <p><?php esc_html_e('Please provide a reason for rejection (optional):', 'phlex-theme'); ?></p>
                    <textarea id="rejection-reason" rows="4" style="width: 100%;"></textarea>
                    <p>
                        <button type="button" class="button button-primary confirm-reject"><?php esc_html_e('Confirm Rejection', 'phlex-theme'); ?></button>
                        <button type="button" class="button cancel-reject"><?php esc_html_e('Cancel', 'phlex-theme'); ?></button>
                    </p>
                </div>
            </div>

            <!-- ID Photo modal -->
            <div id="id-photo-modal" style="display: none;">
                <div class="id-photo-modal-content">
                    <span class="close-modal">&times;</span>
                    <div id="id-photo-container">
                        <img id="id-photo-preview" src="" alt="<?php esc_attr_e('ID Photo', 'phlex-theme'); ?>" style="display: none; max-width: 100%; height: auto;" />
                        <iframe id="id-pdf-preview" src="" style="display: none; width: 100%; height: 80vh; border: none;"></iframe>
                    </div>
                </div>
            </div>

            <!-- Reseller Details Modal -->
            <div id="reseller-details-modal" style="display: none;">
                <div class="reseller-modal-content">
                    <span class="close-modal">&times;</span>
                    <h2><?php esc_html_e('Reseller Details', 'phlex-theme'); ?></h2>
                    <div id="reseller-details-content">
                        <p class="loading"><?php esc_html_e('Loading...', 'phlex-theme'); ?></p>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Enqueue verification admin assets.
     *
     * @param string $hook Current admin page hook.
     * @return void
     */
    public function enqueue_verification_admin_assets(string $hook): void
    {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if ($hook !== 'users_page_vendor-verifications') {
            return;
        }

        // Enqueue CSS file.
        $css_path = get_stylesheet_directory() . '/admin-style.css';
        $css_url = get_stylesheet_directory_uri() . '/admin-style.css';
        wp_enqueue_style('phlex-admin', $css_url, [], file_exists($css_path) ? filemtime($css_path) : '1.0');

        // Enqueue JavaScript file (admin.js contains all admin scripts).
        $js_path = get_stylesheet_directory() . '/js/admin.js';
        $js_url = get_stylesheet_directory_uri() . '/js/admin.js';
        wp_enqueue_script('phlex-admin', $js_url, ['jquery'], file_exists($js_path) ? filemtime($js_path) : '1.0', true);

        // Localize script with AJAX data.
        wp_localize_script('phlex-admin', 'resellerVerificationAdmin', [
            'ajaxurl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('get_reseller_details'),
        ]);
    }

    /**
     * Rename Dokan "Vendor" admin menu to "Reseller".
     *
     * @param string $title Menu title.
     * @return string Modified title.
     */
    public function rename_vendor_menu_to_reseller(string $title): string
    {
        if ($title === 'Vendor' || $title === __('Vendor', 'dokan-lite')) {
            return __('Reseller', 'phlex-theme');
        }
        return $title;
    }

    /**
     * Rename Dokan "Vendor" submenu in admin.
     *
     * @return void
     */
    public function rename_dokan_vendor_menu(): void
    {
        global $submenu;
        if (isset($submenu['dokan'])) {
            foreach ($submenu['dokan'] as $key => $menu_item) {
                if (isset($menu_item[0]) && ($menu_item[0] === 'Vendor' || $menu_item[0] === __('Vendor', 'dokan-lite'))) {
                    $submenu['dokan'][$key][0] = __('Reseller', 'phlex-theme');
                }
            }
        }
    }

    /**
     * AJAX handler to get reseller details.
     *
     * @return void
     */
    public function ajax_get_reseller_details(): void
    {
        // Verify nonce.
        // phpcs:ignore WordPress.Security.NonceVerification.Missing
        if (!isset($_POST['nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'])), 'get_reseller_details')) {
            wp_send_json_error(['message' => __('Security check failed.', 'phlex-theme')]);
            return;
        }

        // Check user capability.
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('Insufficient permissions.', 'phlex-theme')]);
            return;
        }

        // Get user ID.
        // phpcs:ignore WordPress.Security.NonceVerification.Missing
        $user_id = isset($_POST['user_id']) ? absint($_POST['user_id']) : 0;

        if (!$user_id) {
            wp_send_json_error(['message' => __('Invalid user ID.', 'phlex-theme')]);
            return;
        }

        $user = get_userdata($user_id);
        if (!$user) {
            wp_send_json_error(['message' => __('User not found.', 'phlex-theme')]);
            return;
        }

        // Get user meta information.
        $store_info = function_exists('dokan_get_store_info') ? dokan_get_store_info($user_id) : [];
        $store_name = isset($store_info['store_name']) ? $store_info['store_name'] : '';
        $phone = isset($store_info['phone']) ? $store_info['phone'] : '';
        $address = isset($store_info['address']) ? $store_info['address'] : [];

        // Get verification data.
        $verification_data = get_user_meta($user_id, 'vendor_verification_data', true);
        $verification_status = get_user_meta($user_id, 'vendor_verification_status', true);

        // Get user auctions.
        $auctions = [];
        if (class_exists('\Phlex_Theme\Auction_Handler')) {
            $auction_handler = \Phlex_Theme\Auction_Handler::get_instance();
            $auctions = $auction_handler->get_user_auctions($user_id);
        }

        // Get reposted products (simple products created from auctions where user was winner).
        $reposts = $this->get_user_reposted_products($user_id);

        ob_start();
        ?>
        <div class="reseller-details-wrapper">
            <!-- User Information Section -->
            <div class="reseller-details-section">
                <h3><?php esc_html_e('User Information', 'phlex-theme'); ?></h3>
                <table class="reseller-info-table">
                    <tr>
                        <td><?php esc_html_e('Display Name:', 'phlex-theme'); ?></td>
                        <td><?php echo esc_html($user->display_name); ?></td>
                    </tr>
                    <tr>
                        <td><?php esc_html_e('Username:', 'phlex-theme'); ?></td>
                        <td><?php echo esc_html($user->user_login); ?></td>
                    </tr>
                    <tr>
                        <td><?php esc_html_e('Email:', 'phlex-theme'); ?></td>
                        <td><?php echo esc_html($user->user_email); ?></td>
                    </tr>
                    <?php if ($store_name) : ?>
                        <tr>
                            <td><?php esc_html_e('Store Name:', 'phlex-theme'); ?></td>
                            <td><?php echo esc_html($store_name); ?></td>
                        </tr>
                    <?php endif; ?>
                    <?php if ($phone) : ?>
                        <tr>
                            <td><?php esc_html_e('Phone:', 'phlex-theme'); ?></td>
                            <td><?php echo esc_html($phone); ?></td>
                        </tr>
                    <?php endif; ?>
                    <?php if (!empty($address)) : ?>
                        <tr>
                            <td><?php esc_html_e('Address:', 'phlex-theme'); ?></td>
                            <td>
                                <?php
                                if (is_array($address)) {
                                    echo esc_html(implode(', ', array_filter($address)));
                                } else {
                                    echo esc_html($address);
                                }
                                ?>
                            </td>
                        </tr>
                    <?php endif; ?>
                    <tr>
                        <td><?php esc_html_e('Registration Date:', 'phlex-theme'); ?></td>
                        <td><?php echo esc_html(date_i18n(get_option('date_format'), strtotime($user->user_registered))); ?></td>
                    </tr>
                    <tr>
                        <td><?php esc_html_e('Verification Status:', 'phlex-theme'); ?></td>
                        <td>
                            <?php
                            $status_labels = [
                                'pending' => __('Pending', 'phlex-theme'),
                                'approved' => __('Approved', 'phlex-theme'),
                                'rejected' => __('Rejected', 'phlex-theme'),
                            ];
                            $status_label = isset($status_labels[$verification_status]) ? $status_labels[$verification_status] : __('Not Submitted', 'phlex-theme');
                            echo esc_html($status_label);
                            ?>
                        </td>
                    </tr>
                </table>
            </div>

            <!-- Auction Participation Section -->
            <div class="reseller-details-section">
                <h3><?php esc_html_e('Auction Participation', 'phlex-theme'); ?></h3>
                <?php if (empty($auctions)) : ?>
                    <p><?php esc_html_e('No auction participation found.', 'phlex-theme'); ?></p>
                <?php else : ?>
                    <div class="auction-list">
                        <?php foreach ($auctions as $auction) : 
                            $status_class = 'active';
                            if ($auction['status'] === 'won') {
                                $status_class = 'won';
                            } elseif ($auction['status'] === 'lost') {
                                $status_class = 'lost';
                            } elseif ($auction['status'] === 'closed') {
                                $status_class = 'closed';
                            }
                            ?>
                            <div class="auction-item">
                                <h4>
                                    <a href="<?php echo esc_url($auction['url']); ?>" target="_blank">
                                        <?php echo esc_html($auction['title']); ?>
                                    </a>
                                </h4>
                                <p>
                                    <strong><?php esc_html_e('User Max Bid:', 'phlex-theme'); ?></strong>
                                    <?php echo wc_price($auction['user_max_bid']); ?>
                                </p>
                                <?php if ($auction['is_winning']) : ?>
                                    <p><strong><?php esc_html_e('Winning Bid:', 'phlex-theme'); ?></strong> <?php esc_html_e('Yes', 'phlex-theme'); ?></p>
                                <?php endif; ?>
                                <?php if ($auction['auction_end']) : ?>
                                    <p>
                                        <strong><?php esc_html_e('End Date:', 'phlex-theme'); ?></strong>
                                        <?php echo esc_html(date_i18n(get_option('date_format') . ' ' . get_option('time_format'), strtotime($auction['auction_end']))); ?>
                                    </p>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Reposted Products Section -->
            <div class="reseller-details-section">
                <h3><?php esc_html_e('Reposted Products', 'phlex-theme'); ?></h3>
                <?php if (empty($reposts)) : ?>
                    <p><?php esc_html_e('No reposted products found.', 'phlex-theme'); ?></p>
                <?php else : ?>
                    <div class="repost-list">
                        <?php foreach ($reposts as $repost) : 
                            $product = wc_get_product($repost['product_id']);
                            if (!$product) {
                                continue;
                            }
                            ?>
                            <div class="repost-item">
                                <h4>
                                    <a href="<?php echo esc_url(get_edit_post_link($repost['product_id'])); ?>" target="_blank">
                                        <?php echo esc_html($product->get_name()); ?>
                                    </a>
                                </h4>
                                <p>
                                    <strong><?php esc_html_e('Original Auction:', 'phlex-theme'); ?></strong>
                                    <?php if ($repost['auction_url']) : ?>
                                        <a href="<?php echo esc_url($repost['auction_url']); ?>" target="_blank">
                                            <?php echo esc_html($repost['auction_title']); ?>
                                        </a>
                                    <?php else : ?>
                                        <?php esc_html_e('N/A', 'phlex-theme'); ?>
                                    <?php endif; ?>
                                </p>
                                <p>
                                    <strong><?php esc_html_e('Product Status:', 'phlex-theme'); ?></strong>
                                    <?php echo esc_html(ucfirst($product->get_status())); ?>
                                </p>
                                <p>
                                    <strong><?php esc_html_e('Price:', 'phlex-theme'); ?></strong>
                                    <?php echo $product->get_price_html(); ?>
                                </p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <?php
        $html = ob_get_clean();
        wp_send_json_success($html);
    }

    /**
     * Get reposted products for a user (simple products created from auctions they won).
     *
     * @param int $user_id User ID.
     * @return array<int, array<string, mixed>> Array of repost data.
     */
    private function get_user_reposted_products(int $user_id): array
    {
        global $wpdb;

        $reposts = [];

        // Get simple products where user is author and might be from auction.
        // Check for products with SKU ending in '-SIMPLE' or check meta for auction relationship.
        $args = [
            'post_type' => 'product',
            'post_status' => 'any',
            'author' => $user_id,
            'posts_per_page' => -1,
            'meta_query' => [
                'relation' => 'OR',
                [
                    'key' => '_sku',
                    'value' => '-SIMPLE',
                    'compare' => 'LIKE',
                ],
            ],
        ];

        $products = get_posts($args);

        foreach ($products as $product_post) {
            $product = wc_get_product($product_post->ID);
            if (!$product || $product->get_type() !== 'simple') {
                continue;
            }

            // Try to find related auction by SKU or name.
            $sku = $product->get_sku();
            $auction_id = null;
            $auction_title = '';

            if ($sku && strpos($sku, '-SIMPLE') !== false) {
                // Extract original SKU.
                $original_sku = str_replace('-SIMPLE', '', $sku);
                // Find auction with this SKU.
                $auction_posts = get_posts([
                    'post_type' => 'product',
                    'meta_key' => '_sku',
                    'meta_value' => $original_sku,
                    'posts_per_page' => 1,
                ]);
                if (!empty($auction_posts)) {
                    $auction_id = $auction_posts[0]->ID;
                    $auction_product = wc_get_product($auction_id);
                    if ($auction_product && $auction_product->get_type() === 'auction') {
                        $auction_title = $auction_product->get_name();
                    }
                }
            }

            // If no auction found by SKU, try matching by name.
            if (!$auction_id) {
                $auction_posts = get_posts([
                    'post_type' => 'product',
                    'title' => $product->get_name(),
                    'posts_per_page' => 1,
                ]);
                foreach ($auction_posts as $ap) {
                    $ap_product = wc_get_product($ap->ID);
                    if ($ap_product && $ap_product->get_type() === 'auction') {
                        $auction_id = $ap->ID;
                        $auction_title = $ap_product->get_name();
                        break;
                    }
                }
            }

            $reposts[] = [
                'product_id' => $product_post->ID,
                'product_title' => $product->get_name(),
                'auction_id' => $auction_id,
                'auction_title' => $auction_title,
                'auction_url' => $auction_id ? get_permalink($auction_id) : null,
            ];
        }

        return $reposts;
    }

    /**
     * Clear verification cache when user meta is updated.
     *
     * @param int    $meta_id    ID of updated metadata entry.
     * @param int    $user_id    User ID.
     * @param string $meta_key   Metadata key.
     * @return void
     */
    /**
     * Set HTML content type for email.
     *
     * @return string Content type.
     */
    public function set_html_content_type(): string
    {
        return 'text/html';
    }

    /**
     * Clear verification cache when data is updated.
     *
     * @param int    $meta_id    Meta ID.
     * @param int    $user_id    User ID.
     * @param string $meta_key   Meta key.
     * @return void
     */
    public function clear_verification_cache(int $meta_id, int $user_id, string $meta_key): void
    {
        if ($meta_key === 'vendor_verification_status' || $meta_key === 'vendor_verification_data') {
            // Clear all cached verification data by deleting transients with our prefix.
            global $wpdb;
            $wpdb->query(
                $wpdb->prepare(
                    "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
                    '_transient_reseller_verifications_%'
                )
            );
            $wpdb->query(
                $wpdb->prepare(
                    "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
                    '_transient_timeout_reseller_verifications_%'
                )
            );
        }
    }
}


