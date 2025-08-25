<?php
/**
 * Comment System Component
 *
 * @package TalkBack_Voice_Comments
 */

if ( !defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Comment System Component
 */
class TVCW_Comment_System
{
    /**
     * Constructor
     */
    public function __construct()
    {
        $this->init_hooks();
    }

    /**
     * Initialize hooks
     *
     * @return void
     */
    private function init_hooks()
    {
        add_action( 'wp_ajax_filter_comments', array( $this, 'filter_comments' ) );
        add_action( 'wp_ajax_nopriv_filter_comments', array( $this, 'filter_comments' ) );
        add_action( 'comment_post', array( $this, 'save_comment_sentiment' ), 10, 3 );
        //save the external link to the comment meta
        add_action( 'comment_post', array( $this, 'save_external_link' ), 10, 3 );
        // Replace the reviews tab content with our custom review system
        add_filter( 'woocommerce_product_tabs', array( $this, 'replace_reviews_tab_content' ), 98 );
       
    }

    /**
     * Replace reviews tab content with our custom review system
     */
    public function replace_reviews_tab_content( $tabs ) {
        if ( isset( $tabs['reviews'] ) ) {
            $tabs['reviews']['callback'] = array( $this, 'render_custom_review_section' );
        }
        return $tabs;
    }

    /**
     * Render custom review section
     */
    public function render_custom_review_section(){
        global $product;

        if ( !$product ) {
            return;
        }

        // Get current page from URL parameter
        $current_page = isset( $_GET['review_page'] ) ? max( 1, intval( $_GET['review_page'] ) ) : 1;
        $comments_per_page = get_option( 'tvcw_comments_reviews_per_page', 5 ); // Number of comments per page
        
        $comments = get_comments( array(
            'post_id' => $product->get_id(),
            'status'  => 'approve',
            'type'    => 'review',
            'number'  => $comments_per_page,
            'paged'   => $current_page,
        ) );
        
        // Get total comments count for pagination
        $total_comments = get_comments( array(
            'post_id' => $product->get_id(),
            'status'  => 'approve',
            'type'    => 'review',
            'count'   => true,
        ) );
        
        $total_pages = ceil( $total_comments / $comments_per_page );

        $commenter          = wp_get_current_commenter();
        $user_has_purchased = $this->has_user_purchased_product();
        $user_has_reviewed  = $this->user_has_reviewed_product();
        $sentiment_stats    = $this->get_sentiment_statistics( $product->get_id() );

        ?>
        <div class="custom-review-section">

            <!-- Review Form (Left Side) -->
            <div class="review-form">
                <h3><?php esc_html_e( 'Leave Your Feedback', 'woocommerce' ); ?></h3>

                <?php if ( !$user_has_purchased ): ?>
                    <div class="purchase-required-notice">
                        <p><?php esc_html_e( 'You must purchase this product to leave a review.', 'tvc' ); ?></p>
                    </div>
                <?php elseif ( $user_has_reviewed ): ?>
                    <div class="already-reviewed-notice">
                        <p><?php esc_html_e( 'You have already reviewed this product.', 'tvc' ); ?></p>
                    </div>
                <?php else: ?>
                    <form id="custom-review-form" class="comment-form" method="post" action="<?php echo esc_url( site_url( '/wp-comments-post.php' ) ); ?>">
                        <?php wp_nonce_field( 'tvcw-comments' ); ?>
                        <input type="hidden" name="comment_post_ID" value="<?php echo esc_attr( $product->get_id() ); ?>">

                        <?php if ( !is_user_logged_in() ): ?>
                            <p class="comment-form-author">
                                <label for="author"><?php esc_html_e( 'Name', 'woocommerce' ); ?> <span class="required">*</span></label>
                                <input id="author" name="author" type="text" value="<?php echo esc_attr( $commenter[ 'comment_author' ] ); ?>" required />
                            </p>
                            <p class="comment-form-email">
                                <label for="email"><?php esc_html_e( 'Email', 'woocommerce' ); ?> <span class="required">*</span></label>
                                <input id="email" name="email" type="email" value="<?php echo esc_attr( $commenter[ 'comment_author_email' ] ); ?>" required />
                            </p>
                        <?php endif; ?>

                        <!-- Sentiment Selection -->
                        <div class="comment-form-sentiment">
                            <label><?php esc_html_e( 'Your Opinion', 'tvc' ); ?> <span class="required">*</span></label>
                            <div class="sentiment-options">
                                <label>
                                    <input type="radio" name="comment_sentiment" value="loved" required>
                                    <span class="sentiment-emoji">❤️</span>
                                    <span><?php esc_html_e( 'I loved it', 'tvc' ); ?></span>
                                </label>
                                <label>
                                    <input type="radio" name="comment_sentiment" value="enjoyed" required>
                                    <span class="sentiment-emoji">👍</span>
                                    <span><?php esc_html_e( 'I enjoyed it', 'tvc' ); ?></span>
                                </label>
                                <label>
                                    <input type="radio" name="comment_sentiment" value="not_for_me" required>
                                    <span class="sentiment-emoji">🙁</span>
                                    <span><?php esc_html_e( 'Not for me', 'tvc' ); ?></span>
                                </label>
                            </div>
                        </div>

                        <!-- Comment Textarea with Word Count -->
                        <p class="comment-form-comment">
                            <label for="comment"><?php esc_html_e( 'Your Comment', 'woocommerce' ); ?> <span class="required">*</span></label>
                            <textarea id="comment" name="comment" cols="45" rows="10" required maxlength="<?php echo esc_attr( get_option( 'tvcw_comments_max_words', 200 ) * 5 ); ?>"></textarea>
                            <div class="word-count">
                                <span id="word-count-display">0</span> / <?php echo esc_html( get_option( 'tvcw_comments_max_words', 200 ) ); ?> <?php esc_html_e( 'words', 'tvc' ); ?>
                            </div>
                        </p>

                        <!-- External Link Field -->
                        <?php if ( get_option( 'tvcw_comments_enable_external_links', true ) ): ?>
                        <p class="comment-form-external-link">
                            <label for="external_link"><?php esc_html_e( 'Have a full review Link ? (optional)', 'tvc' ); ?></label><br>
                            <input type="url" id="external_link" name="external_link" />
                        </p>
                        <?php endif; ?>

                        <!-- Voice Comment Button -->
                        <?php if ( get_option( 'tvcw_comments_enable_voice_comments', true ) ): ?>
                        <div class="voice-comment-section">
                            <button type="button" class="voice-comment-button">
                                <span class="dashicons dashicons-microphone"></span>
                                <?php esc_html_e( 'Record Voice Comment', 'tvc' ); ?>
                            </button>

                            <!-- Voice Recording Panel -->
                            <div class="voice-recording-panel">
                                <div class="recording-status">
                                    <span class="recording-indicator"></span>
                                    <span class="recording-text"><?php esc_html_e( 'Ready to record', 'tvc' ); ?></span>
                                    <span class="recording-timer"></span>
                                </div>
                                <div class="recording-controls">
                                    <button type="button" id="start-recording" class="button button-primary">
                                        <span class="dashicons dashicons-microphone"></span>
                                        <?php esc_html_e( 'Start Recording', 'tvc' ); ?>
                                    </button>
                                    <button type="button" id="stop-recording" class="button button-secondary">
                                        <span class="dashicons dashicons-controls-stop"></span>
                                        <?php esc_html_e( 'Stop Recording', 'tvc' ); ?>
                                    </button>
                                    <button type="button" id="play-recording" class="button">
                                        <span class="dashicons dashicons-controls-play"></span>
                                        <?php esc_html_e( 'Play Recording', 'tvc' ); ?>
                                    </button>
                                    <button type="button" id="restart-recording" class="button">
                                        <span class="dashicons dashicons-controls-repeat"></span>
                                        <?php esc_html_e( 'Restart Recording', 'tvc' ); ?>
                                    </button>
                                </div>
                                <div class="recording-progress">
                                    <div class="progress-bar">
                                        <div class="progress-fill"></div>
                                        <!-- Audio Pitch Visualization Bars -->
                                        <div class="audio-pitch-bars">
                                            <div class="pitch-bar"></div>
                                            <div class="pitch-bar"></div>
                                            <div class="pitch-bar"></div>
                                            <div class="pitch-bar"></div>
                                            <div class="pitch-bar"></div>
                                            <div class="pitch-bar"></div>
                                            <div class="pitch-bar"></div>
                                            <div class="pitch-bar"></div>
                                        </div>
                                    </div>
                                </div>
                                <input type="hidden" id="voice-recording-data" name="voice_recording_data" />
                            </div>
                        </div>
                        <?php endif; ?>

                        <p class="form-submit">
                            <input name="submit" type="submit" id="submit" class="submit" value="<?php esc_attr_e( 'Submit Review', 'tvc' ); ?>" />
                            <?php comment_id_fields(); ?>
                        </p>
                    </form>
                <?php endif; ?>
            </div>

            <!-- Submitted Reviews (Right Side) -->
            <div class="submitted-reviews">
                <h3><?php esc_html_e( 'Customer Reviews', 'woocommerce' ); ?></h3>
                
                <!-- Sentiment Statistics -->
                <?php if ( !empty( $sentiment_stats ) ): ?>
                <div class="sentiment-statistics">
                    <h4><?php esc_html_e( 'Review Summary', 'tvc' ); ?></h4>
                    <div class="sentiment-bars">
                        <?php foreach ( $sentiment_stats as $sentiment => $count ): ?>
                            <div class="sentiment-bar">
                                <span class="sentiment-label">
                                    <?php 
                                    switch( $sentiment ) {
                                        case 'loved':
                                            echo '❤️ ' . esc_html__( 'Loved it', 'tvc' );
                                            break;
                                        case 'enjoyed':
                                            echo '👍 ' . esc_html__( 'Enjoyed it', 'tvc' );
                                            break;
                                        case 'not_for_me':
                                            echo '🙁 ' . esc_html__( 'Not for me', 'tvc' );
                                            break;
                                    }
                                    ?>
                                </span>
                                <div class="bar-container">
                                    <div class="bar-fill" style="width: <?php echo esc_attr( ( $count / $total_comments ) * 100 ); ?>%"></div>
                                </div>
                                <span class="sentiment-count"><?php echo esc_html( $count ); ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Comments List -->
                <?php if ( !empty( $comments ) ): ?>
                    <div class="comments-list">
                        <?php foreach ( $comments as $comment ): ?>
                            <?php $this->render_comment( $comment ); ?>
                        <?php endforeach; ?>
                    </div>

                    <!-- Pagination -->
                    <?php if ( $total_pages > 1 ): ?>
                        <div class="reviews-pagination">
                            <?php
                            $current_url = remove_query_arg( 'review_page' );
                            for ( $i = 1; $i <= $total_pages; $i++ ):
                                $page_url = add_query_arg( 'review_page', $i, $current_url );
                                $class = ( $i === $current_page ) ? 'current' : '';
                            ?>
                                <a href="<?php echo esc_url( $page_url ); ?>" class="page-numbers <?php echo esc_attr( $class ); ?>"><?php echo esc_html( $i ); ?></a>
                            <?php endfor; ?>
                        </div>
                    <?php endif; ?>
                <?php else: ?>
                    <p><?php esc_html_e( 'No reviews yet. Be the first to review this product!', 'tvc' ); ?></p>
                <?php endif; ?>
            </div>
        </div>
        <?php
    }

    /**
     * Render individual comment
     */
    private function render_comment( $comment ) {
        $sentiment = get_comment_meta( $comment->comment_ID, 'comment_sentiment', true );
        $external_link = get_comment_meta( $comment->comment_ID, 'external_link', true );
        $voice_comment = $this->get_voice_comment( $comment->comment_ID );
        ?>
        <div class="comment-item">
            <div class="comment-header">
                <div class="comment-author">
                    <strong><?php echo esc_html( $comment->comment_author ); ?></strong>
                    <span class="comment-date"><?php echo esc_html( get_comment_date( 'F j, Y', $comment->comment_ID ) ); ?></span>
                </div>
                <?php if ( $sentiment ): ?>
                    <div class="comment-sentiment">
                        <?php 
                        switch( $sentiment ) {
                            case 'loved':
                                echo '❤️ ' . esc_html__( 'Loved it', 'tvc' );
                                break;
                            case 'enjoyed':
                                echo '👍 ' . esc_html__( 'Enjoyed it', 'tvc' );
                                break;
                            case 'not_for_me':
                                echo '🙁 ' . esc_html__( 'Not for me', 'tvc' );
                                break;
                        }
                        ?>
                    </div>
                <?php endif; ?>
            </div>
            
            <div class="comment-content">
                <?php echo wp_kses_post( $comment->comment_content ); ?>
                
                <?php if ( $external_link ): ?>
                    <div class="external-link">
                        <a href="<?php echo esc_url( $external_link ); ?>" target="_blank" rel="noopener noreferrer">
                            <?php esc_html_e( 'Read full review', 'tvc' ); ?>
                        </a>
                    </div>
                <?php endif; ?>
                
                <?php if ( $voice_comment ): ?>
                    <div class="voice-comment">
                        <audio controls>
                            <source src="<?php echo esc_url( $voice_comment->file_path ); ?>" type="audio/mpeg">
                            <?php esc_html_e( 'Your browser does not support the audio element.', 'tvc' ); ?>
                        </audio>
                        <?php if ( $voice_comment->transcription ): ?>
                            <div class="transcription">
                                <strong><?php esc_html_e( 'Transcription:', 'tvc' ); ?></strong>
                                <p><?php echo esc_html( $voice_comment->transcription ); ?></p>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
            
            <div class="comment-actions">
                <button type="button" class="report-comment" data-comment-id="<?php echo esc_attr( $comment->comment_ID ); ?>">
                    <?php esc_html_e( 'Report', 'tvc' ); ?>
                </button>
            </div>
        </div>
        <?php
    }

    /**
     * Get voice comment data
     */
    private function get_voice_comment( $comment_id ) {
        global $wpdb;
        return $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}tvcw_voice_comments WHERE comment_id = %d",
            $comment_id
        ) );
    }

    /**
     * Check if user has purchased the product
     */
    private function has_user_purchased_product() {
        global $product;
        
        if ( !is_user_logged_in() ) {
            return false;
        }
        
        $user_id = get_current_user_id();
        $product_id = $product->get_id();
        
        // Check if user has purchased this product
        $orders = wc_get_orders( array(
            'customer' => $user_id,
            'status'   => array( 'wc-completed', 'wc-processing' ),
            'limit'    => -1,
        ) );
        
        foreach ( $orders as $order ) {
            foreach ( $order->get_items() as $item ) {
                if ( $item->get_product_id() == $product_id ) {
                    return true;
                }
            }
        }
        
        return false;
    }

    /**
     * Check if user has already reviewed the product
     */
    private function user_has_reviewed_product() {
        global $product;
        
        if ( !is_user_logged_in() ) {
            return false;
        }
        
        $user_id = get_current_user_id();
        $product_id = $product->get_id();
        
        $comments = get_comments( array(
            'user_id' => $user_id,
            'post_id' => $product_id,
            'type'    => 'review',
            'status'  => 'approve',
            'number'  => 1,
        ) );
        
        return !empty( $comments );
    }

    /**
     * Get sentiment statistics
     */
    private function get_sentiment_statistics( $product_id ) {
        $comments = get_comments( array(
            'post_id' => $product_id,
            'status'  => 'approve',
            'type'    => 'review',
            'number'  => -1,
        ) );
        
        $stats = array(
            'loved' => 0,
            'enjoyed' => 0,
            'not_for_me' => 0,
        );
        
        foreach ( $comments as $comment ) {
            $sentiment = get_comment_meta( $comment->comment_ID, 'comment_sentiment', true );
            if ( isset( $stats[$sentiment] ) ) {
                $stats[$sentiment]++;
            }
        }
        
        return $stats;
    }

    /**
     * Save comment sentiment
     */
    public function save_comment_sentiment( $comment_id, $comment_approved = null, $commentdata = null ) {
        if ( isset( $_POST['comment_sentiment'] ) ) {
            $sentiment = sanitize_text_field( $_POST['comment_sentiment'] );
            update_comment_meta( $comment_id, 'comment_sentiment', $sentiment );
        }
    }

    /**
     * Save external link
     */
    public function save_external_link( $comment_id, $comment_approved = null, $commentdata = null ) {
        if ( isset( $_POST['external_link'] ) && !empty( $_POST['external_link'] ) ) {
            $external_link = esc_url_raw( $_POST['external_link'] );
            update_comment_meta( $comment_id, 'external_link', $external_link );
        }
    }

    /**
     * Filter comments AJAX handler
     */
    public function filter_comments() {
        // Verify nonce
        if ( !wp_verify_nonce( $_POST['nonce'], 'tvcw-comments' ) ) {
            wp_die( 'Security check failed' );
        }
        
        $product_id = intval( $_POST['product_id'] );
        $sentiment_filter = sanitize_text_field( $_POST['sentiment'] );
        
        $args = array(
            'post_id' => $product_id,
            'status'  => 'approve',
            'type'    => 'review',
            'number'  => 10,
        );
        
        if ( $sentiment_filter !== 'all' ) {
            // Add meta query for sentiment filter
            $args['meta_query'] = array(
                array(
                    'key' => 'comment_sentiment',
                    'value' => $sentiment_filter,
                ),
            );
        }
        
        $comments = get_comments( $args );
        
        ob_start();
        foreach ( $comments as $comment ) {
            $this->render_comment( $comment );
        }
        $html = ob_get_clean();
        
        wp_send_json_success( array( 'html' => $html ) );
    }
}
