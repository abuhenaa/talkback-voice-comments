<?php
/**
 * Statistics Component
 *
 * @package Libookin_Comments
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Statistics Component
 */
class Libookin_Comments_Statistics {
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
        add_action( 'woocommerce_review_before_comments', array( $this, 'display_statistics' ) );
        add_filter( 'woocommerce_product_review_list_args', array( $this, 'modify_comment_list_args' ) );
    }

    /**
     * Display comment statistics
     *
     * @return void
     */
    public function display_statistics() {
        if ( ! is_product() ) {
            return;
        }

        global $product;
        if ( ! $product ) {
            return;
        }

        $stats = $this->get_comment_statistics( $product->get_id() );
        ?>
        <div class="comment-statistics">
            <h3><?php esc_html_e( 'Review Statistics', 'libookin-comments' ); ?></h3>
            
            <div class="total-reviews">
                <?php
                printf(
                    /* translators: %d: Number of reviews */
                    esc_html( _n( '%d Review', '%d Reviews', $stats['total'], 'libookin-comments' ) ),
                    $stats['total']
                );
                ?>
            </div>

            <div class="sentiment-breakdown">
                <?php foreach ( $stats['sentiments'] as $sentiment => $data ) : ?>
                    <div class="sentiment-bar">
                        <label>
                            <?php
                            switch ( $sentiment ) {
                                case 'loved':
                                    esc_html_e( 'Loved it', 'libookin-comments' );
                                    break;
                                case 'enjoyed':
                                    esc_html_e( 'Enjoyed it', 'libookin-comments' );
                                    break;
                                case 'not_for_me':
                                    esc_html_e( 'Not for me', 'libookin-comments' );
                                    break;
                            }
                            ?>
                        </label>
                        <div class="progress-bar">
                            <div class="progress" style="width: <?php echo esc_attr( $data['percentage'] ); ?>%"></div>
                        </div>
                        <span class="percentage"><?php echo esc_html( $data['percentage'] ); ?>%</span>
                        <span class="count">(<?php echo esc_html( $data['count'] ); ?>)</span>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="comment-sort">
                <label for="comment-sort"><?php esc_html_e( 'Sort by:', 'libookin-comments' ); ?></label>
                <select id="comment-sort" class="comment-sort-select">
                    <option value="newest"><?php esc_html_e( 'Newest', 'libookin-comments' ); ?></option>
                    <option value="oldest"><?php esc_html_e( 'Oldest', 'libookin-comments' ); ?></option>
                    <option value="rating"><?php esc_html_e( 'Most helpful', 'libookin-comments' ); ?></option>
                </select>
            </div>
        </div>
        <?php
    }

    /**
     * Get comment statistics for a product
     *
     * @param int $product_id Product ID.
     * @return array
     */
    private function get_comment_statistics( $product_id ) {
        $comments = get_comments( array(
            'post_id' => $product_id,
            'status'  => 'approve',
            'type'    => 'review',
        ) );

        $stats = array(
            'total'      => count( $comments ),
            'sentiments' => array(
                'loved'      => array( 'count' => 0, 'percentage' => 0 ),
                'enjoyed'    => array( 'count' => 0, 'percentage' => 0 ),
                'not_for_me' => array( 'count' => 0, 'percentage' => 0 ),
            ),
        );

        if ( $stats['total'] > 0 ) {
            foreach ( $comments as $comment ) {
                $sentiment = get_comment_meta( $comment->comment_ID, 'comment_sentiment', true );
                if ( isset( $stats['sentiments'][ $sentiment ] ) ) {
                    $stats['sentiments'][ $sentiment ]['count']++;
                }
            }

            foreach ( $stats['sentiments'] as &$data ) {
                $data['percentage'] = rou0nd( ( $data['count'] / $stats['total'] ) * 100 );
            }
        }

        return $stats;
    }

    /**
     * Modify comment list arguments for sorting
     *
     * @param array $args Comment list arguments.
     * @return array
     */
    public function modify_comment_list_args( $args ) {
        $sort = isset( $_GET['comment_sort'] ) ? sanitize_key( $_GET['comment_sort'] ) : 'newest';

        switch ( $sort ) {
            case 'oldest':
                $args['order'] = 'ASC';
                break;
            case 'rating':
                $args['meta_key'] = 'thumbs_up_count';
                $args['orderby']  = 'meta_value_num';
                $args['order']    = 'DESC';
                break;
            case 'newest':
            default:
                $args['order'] = 'DESC';
                break;
        }

        return $args;
    }
}
