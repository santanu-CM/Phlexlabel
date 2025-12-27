<?php
/**
 * Resell Items Template
 *
 * Displays list of resold products for the current user.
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
$handler = \Phlex_Theme\Resell_Items_Handler::get_instance();
$products = $handler->get_resold_products($user_id);
?>

<div class="woocommerce-resell-items">
    <h2><?php esc_html_e('Resell Items', 'phlex-theme'); ?></h2>
    <p class="resell-items-description">
        <?php esc_html_e('Manage your resold auction products here. You can edit product information, pricing, and images.', 'phlex-theme'); ?>
    </p>
    
    <?php if (empty($products)) : ?>
        <div class="woocommerce-info">
            <p><?php esc_html_e('You have no resold products yet. Resold products are created automatically when you win and pay for an auction.', 'phlex-theme'); ?></p>
            <a href="<?php echo esc_url(get_permalink(wc_get_page_id('shop'))); ?>" class="button">
                <?php esc_html_e('Browse Auctions', 'phlex-theme'); ?>
            </a>
        </div>
    <?php else : ?>
        <div class="resell-items-table-wrapper">
            <table class="woocommerce-orders-table shop_table shop_table_responsive my_account_orders resell-items-table">
                <thead>
                    <tr>
                        <th class="product-image"><?php esc_html_e('Image', 'phlex-theme'); ?></th>
                        <th class="product-name"><?php esc_html_e('Product', 'phlex-theme'); ?></th>
                        <th class="product-price"><?php esc_html_e('Price', 'phlex-theme'); ?></th>
                        <th class="product-status"><?php esc_html_e('Status', 'phlex-theme'); ?></th>
                        <th class="product-actions"><?php esc_html_e('Actions', 'phlex-theme'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($products as $product) : 
                        $product_id = $product->get_id();
                        $original_id = $product->get_meta('_original_product_id');
                        $edit_url = add_query_arg('edit', $product_id, wc_get_account_endpoint_url('resell-items'));
                    ?>
                        <tr class="resell-item-row">
                            <td class="product-image" data-title="<?php esc_attr_e('Image', 'phlex-theme'); ?>">
                                <a href="<?php echo esc_url($edit_url); ?>" class="resell-item-image-link">
                                    <?php 
                                    $product_image_id = get_post_thumbnail_id($product_id);
                                    if ($product_image_id) {
                                        $thumb_url = wp_get_attachment_image_url($product_image_id, [200, 200]);
                                        if (!$thumb_url) {
                                            $thumb_url = wp_get_attachment_image_url($product_image_id, 'thumbnail');
                                        }
                                        $full_url = wp_get_attachment_image_url($product_image_id, 'full');
                                        echo '<img src="' . esc_url($thumb_url) . '" alt="' . esc_attr($product->get_name()) . '" class="resell-item-thumbnail" data-full="' . esc_url($full_url) . '" width="200" height="200">';
                                    } else {
                                        echo '<span class="no-image-placeholder">' . esc_html__('No Image', 'phlex-theme') . '</span>';
                                    }
                                    ?>
                                </a>
                            </td>
                            <td class="product-name" data-title="<?php esc_attr_e('Product', 'phlex-theme'); ?>">
                                <strong>
                                    <a href="<?php echo esc_url($edit_url); ?>">
                                        <?php echo esc_html($product->get_name()); ?>
                                    </a>
                                </strong>
                            </td>
                            <td class="product-price" data-title="<?php esc_attr_e('Price', 'phlex-theme'); ?>">
                                <?php echo wp_kses_post($product->get_price_html()); ?>
                            </td>
                            <td class="product-status" data-title="<?php esc_attr_e('Status', 'phlex-theme'); ?>">
                                <span class="status-badge status-<?php echo esc_attr($product->get_status()); ?>">
                                    <?php echo esc_html(ucfirst($product->get_status())); ?>
                                </span>
                            </td>
                            <td class="product-actions" data-title="<?php esc_attr_e('Actions', 'phlex-theme'); ?>">
                                <a href="<?php echo esc_url($edit_url); ?>" class="button button-small edit-product">
                                    <?php esc_html_e('Edit', 'phlex-theme'); ?>
                                </a>
                                <?php if ($product->get_status() === 'pending') : ?>
                                    <a href="<?php echo esc_url(get_permalink($product_id)); ?>" class="button button-small view-product" target="_blank">
                                        <?php esc_html_e('View', 'phlex-theme'); ?>
                                    </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

