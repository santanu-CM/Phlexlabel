<?php
/**
 * Recent Products Widget Template
 * 
 * Available variables:
 * @var WP_Product $product - The WooCommerce product object
 * @var string $product_name - The product title
 * @var string $product_image - The product thumbnail HTML
 * @var string $product_price - The formatted product price
 * @var string $product_url - The product permalink
 * @var int $product_id - The product ID
 * @var string $vendor_name - The vendor display name
 * @var string $store_name - The store name
 * @var string $store_url - The store URL
 */
?>

<div class="recent-product-item"
    style="max-width: 300px; text-align: center;">

    <?php if ($product_image): ?>
        <!-- Product image -->
        <div class="product-image" style="margin-bottom: 15px;">
            <a href="<?php echo esc_url($product_url); ?>"><?php echo $product_image; ?></a>
        </div>
    <?php endif; ?>

    <!-- Product price -->
    <div class="product-price" style="margin: 10px 0;  font-style:italic; font-family:  'Wensley'; color: #B79345; font-size: 40px; font-weight: bold;">
        <?php echo $product_price; ?>
    </div>
    <!-- Product title -->
    <div style="margin: 10px 0; font-size: 16px; font-weight: normal;">
        <a href="<?php echo esc_url($product_url); ?>" style="text-decoration: none; color:white;">
            <?php echo esc_html($product_name); ?>
        </a>
    </div>


</div>