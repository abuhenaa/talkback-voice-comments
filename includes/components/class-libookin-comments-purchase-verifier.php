<?php
/**
 * Purchase Verifier Component
 *
 * @package Libookin_Comments
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Purchase Verifier Component
 */
class Libookin_Comments_Purchase_Verifier {
    /**
     * Constructor
     */
    public function __construct() {
        $this->init_hooks();
    }

    /**
     * Initialize hooks
     *
     * @return void
     */
    private function init_hooks() {
        add_filter( 'comments_open', array( $this, 'check_comment_permissions' ), 10, 2 );
        add_action( 'comment_form_top', array( $this, 'display_purchase_notice' ) );
    }

    /**
     * Check if comments should be open for the current user
     *
     * @param bool $open    Whether comments are open.
     * @param int  $post_id Post ID.
     * @return bool
     */
    public function check_comment_permissions( $open, $post_id ) {
        if ( ! $open || ! is_product() ) {
            return $open;
        }

        // Allow comments for administrators.
        if ( current_user_can( 'manage_options' ) ) {
            return true;
        }

        // Check if user has purchased the product.
        return $this->has_user_purchased_product( $post_id );
    }

    /**
     * Display notice for non-purchasers
     *
     * @return void
     */
    public function display_purchase_notice() {
        if ( ! is_product() ) {
            return;
        }

        if ( current_user_can( 'manage_options' ) ) {
            return;
        }

        global $product;
        if ( ! $product ) {
            return;
        }

        if ( ! $this->has_user_purchased_product( $product->get_id() ) ) {
            ?>
            <div class="woocommerce-info">
                <?php
                printf(
                    /* translators: %s: Product title */
                    esc_html__( 'Only customers who have purchased %s can leave a review.', 'libookin-comments' ),
                    '<strong>' . esc_html( $product->get_title() ) . '</strong>'
                );
                ?>
            </div>
            <?php
        }
    }

    /**
     * Check if user has purchased the product
     *
     * @param int $product_id Product ID.
     * @return bool
     */
    public function has_user_purchased_product( $product_id ) {
        if ( ! is_user_logged_in() ) {
            return false;
        }

        return wc_customer_bought_product( '', get_current_user_id(), $product_id );
    }
}
