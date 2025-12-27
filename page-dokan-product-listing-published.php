<?php
global $post;
?>

<?php do_action( 'dokan_dashboard_wrap_start' ); ?>

<div class="dokan-dashboard-wrap">

    <?php
        do_action( 'dokan_dashboard_content_before' );
    ?>

    <div class="dokan-dashboard-content dokan-product-listing">

        <?php
            do_action( 'dokan_dashboard_content_inside_before' );
            do_action( 'dokan_before_listing_product' );
        ?>

        <article class="dokan-product-listing-area">
            <?php
            $product_listing_args = [
                'author'         => dokan_get_current_user_id(),
                'posts_per_page' => 15,
                'post_status'    => 'publish', // Only show published products
            ];
            $product_query = dokan()->product->all( $product_listing_args );

            if ( $product_query->have_posts() ) {
                ?>
                <div class="dokan-dashboard-product-listing-wrapper">
                    <form id="product-filter" method="POST" class="items-wrapper">
                        <table class="dokan-table dokan-table-striped product-listing-table dokan-inline-editable-table">
                            <tbody>
                                <?php
                                while ( $product_query->have_posts() ) {
                                    $product_query->the_post();
                                    $product = wc_get_product( $post->ID );

                                    $row_args = [
                                        'post'      => $post,
                                        'product'   => $product,
                                        'tr_class'  => '',
                                        'row_actions' => dokan_product_get_row_action( $post ),
                                    ];

                                    dokan_get_template_part( 'products/products-listing-row', '', $row_args );
                                }
                                ?>
                            </tbody>
                        </table>
                    </form>
                </div>

                <?php
                wp_reset_postdata();

                // Pagination
                $pagenum  = isset( $_GET['pagenum'] ) ? absint( $_GET['pagenum'] ) : 1;
                $base_url = dokan_get_navigation_url( 'published-products' );

                if ( $product_query->max_num_pages > 1 ) {
                    echo '<div class="pagination-wrap">';
                    $page_links = paginate_links( [
                        'current'   => $pagenum,
                        'total'     => $product_query->max_num_pages,
                        'base'      => $base_url . '%_%',
                        'format'    => '?pagenum=%#%',
                        'type'      => 'array',
                        'prev_text' => esc_html__( '&laquo; Previous', 'dokan-lite' ),
                        'next_text' => esc_html__( 'Next &raquo;', 'dokan-lite' ),
                    ] );

                    echo '<ul class="pagination"><li>';
                    echo implode( "</li>\n\t<li>", $page_links );
                    echo "</li>\n</ul>\n";
                    echo '</div>';
                }
                ?>
            <?php } else { ?>
                <div class="dokan-dashboard-product-listing-wrapper dokan-dashboard-not-product-found">
                    <h4 class="dokan-blank-product-message">
                        <?php esc_html_e( 'No Published Products Found!', 'dokan-lite' ); ?>
                    </h4>
                </div>
            <?php } ?>
        </article>

        <?php
            do_action( 'dokan_dashboard_content_inside_after' );
            do_action( 'dokan_after_listing_product' );
        ?>

    </div><!-- #primary .content-area -->

    <?php do_action( 'dokan_dashboard_content_after' ); ?>

</div><!-- .dokan-dashboard-wrap -->

<?php do_action( 'dokan_dashboard_wrap_end' ); ?>

<?php get_footer(); ?>
