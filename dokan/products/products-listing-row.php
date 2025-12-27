<?php
$img_kses = apply_filters(
    'dokan_product_image_attributes',
    [
        'img' => [
            'alt'         => [],
            'class'       => [],
            'height'      => [],
            'src'         => [],
            'width'       => [],
            'srcset'      => [],
            'data-srcset' => [],
            'data-src'    => [],
        ],
    ]
);

$row_actions_kses = apply_filters(
    'dokan_row_actions_kses',
    [
        'span' => [
            'class' => [],
        ],
        'a' => [
            'href'    => [],
            'onclick' => [],
        ],
    ]
);

$price_kses = apply_filters(
    'dokan_price_kses',
    [
        'span' => [
            'class' => [],
        ],
    ]
);
?>
<div class="item-card">
    <?php echo wp_kses($product->get_image('thumbnail'), $img_kses) ?>
    <div class="item-name-container">
        <p class="item-name"><?php echo esc_html($product->get_title()); ?></p>
        <a href="<?php echo esc_url( dokan_edit_product_url($product->get_id()) ) ?>" class="item-action" data-product-id="<?php echo $product->get_id() ?>" type="button">
            <i class="fa fa-check"></i>
            Resell        
        </a>
    </div>
</div>
