<?php
/**
 * Comment System Component
 *
 * @package Libookin_Comments
 */

if ( !defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Comment System Component
 */
class Libookin_Comments_Comment_System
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
        $comments_per_page = get_option( 'libookin_comments_reviews_per_page', 5 ); // Number of comments per page
        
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
        <div class="custom-review-section" style="display: flex; gap: 40px; flex-wrap: wrap; margin-top: 40px;">

            <!-- Review Form (Left Side) -->
            <div class="review-form" style="flex: 1; min-width: 300px;">
                <h3><?php esc_html_e( 'Leave Your Feedback', 'woocommerce' ); ?></h3>

                <?php if ( !$user_has_purchased ): ?>
                    <div class="purchase-required-notice" style="background: #f8f9fa; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
                        <p><?php esc_html_e( 'You must purchase this product to leave a review.', 'libookin-comments' ); ?></p>
                    </div>
                <?php elseif ( $user_has_reviewed ): ?>
                    <div class="already-reviewed-notice" style="background: #e7f3ff; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
                        <p><?php esc_html_e( 'You have already reviewed this product.', 'libookin-comments' ); ?></p>
                    </div>
                <?php else: ?>
                    <form id="custom-review-form" class="comment-form" method="post" action="<?php echo esc_url( site_url( '/wp-comments-post.php' ) ); ?>">
                        <?php wp_nonce_field( 'libookin-comments' ); ?>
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
                        <div class="comment-form-sentiment" style="margin-bottom: 20px;">
                            <label><?php esc_html_e( 'Your Opinion', 'libookin-comments' ); ?> <span class="required">*</span></label>
                            <div class="sentiment-options" style="display: flex; flex-direction: column; gap: 10px; margin-top: 10px;">
                                <label style="display: flex; align-items: center; gap: 10px; cursor: pointer;">
                                    <input type="radio" name="comment_sentiment" value="loved" required style="margin: 0;">
                                    <span style="font-size: 20px;">❤️</span>
                                    <span><?php esc_html_e( 'I loved it', 'libookin-comments' ); ?></span>
                                </label>
                                <label style="display: flex; align-items: center; gap: 10px; cursor: pointer;">
                                    <input type="radio" name="comment_sentiment" value="enjoyed" required style="margin: 0;">
                                    <span style="font-size: 20px;">👍</span>
                                    <span><?php esc_html_e( 'I enjoyed it', 'libookin-comments' ); ?></span>
                                </label>
                                <label style="display: flex; align-items: center; gap: 10px; cursor: pointer;">
                                    <input type="radio" name="comment_sentiment" value="not_for_me" required style="margin: 0;">
                                    <span style="font-size: 20px;">🙁</span>
                                    <span><?php esc_html_e( 'Not for me', 'libookin-comments' ); ?></span>
                                </label>
                            </div>
                        </div>

                        <!-- Comment Textarea with Word Count -->
                        <p class="comment-form-comment">
                            <label for="comment"><?php esc_html_e( 'Your Comment', 'woocommerce' ); ?> <span class="required">*</span></label>
                            <textarea id="comment" name="comment" cols="45" rows="10" required maxlength="<?php echo esc_attr( get_option( 'libookin_comments_max_words', 200 ) * 5 ); ?>"></textarea>
                            <div class="word-count" style="text-align: right; font-size: 12px; color: #666; margin-top: 5px;">
                                <span id="word-count-display">0</span> / <?php echo esc_html( get_option( 'libookin_comments_max_words', 200 ) ); ?> <?php esc_html_e( 'words', 'libookin-comments' ); ?>
                            </div>
                        </p>

                                                 <!-- add a input feild for external link -->
                         <?php if ( get_option( 'libookin_comments_enable_external_links', true ) ): ?>
                         <p class="comment-form-external-link">
                             <label for="external_link"><?php esc_html_e( 'Have a full review Link ? (optional)', 'libookin-comments' ); ?></label><br>
                             <input type="url" id="external_link" name="external_link" />
                         </p>
                         <?php endif; ?>

                                                 <!-- Voice Comment Button -->
                         <?php if ( get_option( 'libookin_comments_enable_voice_comments', true ) ): ?>
                         <div class="voice-comment-section" style="margin-bottom: 20px;">
                             <button type="button" class="voice-comment-button" style="background: #007cba; color: white; border: none; padding: 10px 20px; border-radius: 5px; cursor: pointer;">
                                 <span class="dashicons dashicons-microphone" style="margin-right: 5px;"></span>
                                 <?php esc_html_e( 'Record Voice Comment', 'libookin-comments' ); ?>
                             </button>

                            <!-- Voice Recording Panel -->
                            <div class="voice-recording-panel" style="display: none; margin-top: 15px; padding: 15px; background: #f8f9fa; border-radius: 5px;">
                                <div class="recording-status" style="margin-bottom: 15px;">
                                    <span class="recording-indicator" style="display: inline-block; width: 12px; height: 12px; border-radius: 50%; background: #ccc; margin-right: 10px;"></span>
                                    <span class="recording-text"><?php esc_html_e( 'Ready to record', 'libookin-comments' ); ?></span>
                                    <span class="recording-timer" style="margin-left: 10px; font-weight: bold;"></span>
                                </div>
                                <div class="recording-controls" style="display: flex; gap: 10px; flex-wrap: wrap;">
                                    <button type="button" id="start-recording" class="button button-primary">
                                        <span class="dashicons dashicons-microphone"></span>
                                        <?php esc_html_e( 'Start Recording', 'libookin-comments' ); ?>
                                    </button>
                                    <button type="button" id="stop-recording" class="button button-secondary" style="display: none;">
                                        <span class="dashicons dashicons-controls-stop"></span>
                                        <?php esc_html_e( 'Stop Recording', 'libookin-comments' ); ?>
                                    </button>
                                    <button type="button" id="play-recording" class="button" style="display: none;">
                                        <span class="dashicons dashicons-controls-play"></span>
                                        <?php esc_html_e( 'Play Recording', 'libookin-comments' ); ?>
                                    </button>
                                    <button type="button" id="restart-recording" class="button" style="display: none;">
                                        <span class="dashicons dashicons-controls-repeat"></span>
                                        <?php esc_html_e( 'Restart Recording', 'libookin-comments' ); ?>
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
                                             <div class="pitch-bar"></div>
                                             <div class="pitch-bar"></div>
                                             <div class="pitch-bar"></div>
                                             <div class="pitch-bar"></div>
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
                            </div>
                        </div>
                        <?php endif; ?>

                        <p class="form-submit">
                            <input type="submit" name="submit" value="<?php esc_attr_e( 'Submit', 'woocommerce' ); ?>" class="submit" style="background: #007cba; color: white; border: none; padding: 12px 24px; border-radius: 5px; cursor: pointer;">
                        </p>
                    </form>
                <?php endif; ?>
            </div>

            <!-- Submitted Reviews (Right Side) -->
            <div class="submitted-reviews" style="flex: 1; min-width: 300px;">
                <h3><?php esc_html_e( 'What Readers Say', 'woocommerce' ); ?></h3>

                <!-- Review Statistics -->
                <div class="review-stats" style="background: #f8f9fa; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                        <strong><?php echo esc_html( count( $comments ) ); ?> <?php esc_html_e( 'Reviews', 'libookin-comments' ); ?></strong>
                        <div class="filter-controls" style="display: flex; gap: 10px;">
                            <select class="comment-sort-select" style="padding: 5px; border: 1px solid #ddd; border-radius: 3px;">
                                <option value="newest"><?php esc_html_e( 'Newest', 'libookin-comments' ); ?></option>
                                <option value="oldest"><?php esc_html_e( 'Oldest', 'libookin-comments' ); ?></option>
                            </select>
                            <select class="sentiment-filter-select" style="padding: 5px; border: 1px solid #ddd; border-radius: 3px;">
                                <option value=""><?php esc_html_e( 'All Sentiments', 'libookin-comments' ); ?></option>
                                <option value="loved">❤️ <?php esc_html_e( 'I loved it', 'libookin-comments' ); ?></option>
                                <option value="enjoyed">👍 <?php esc_html_e( 'I enjoyed it', 'libookin-comments' ); ?></option>
                                <option value="not_for_me">🙁 <?php esc_html_e( 'Not for me', 'libookin-comments' ); ?></option>
                            </select>
                        </div>
                    </div>

                    <!-- Sentiment Percentages -->
                    <div class="sentiment-percentages" style="display: flex; gap: 15px; flex-wrap: wrap;">
                        <?php foreach ( $sentiment_stats as $sentiment => $data ): ?>
                            <div class="sentiment-stat" style="text-align: center;">
                                <div style="font-size: 24px;"><?php echo esc_html( $data[ 'icon' ] ); ?></div>
                                <div style="font-weight: bold;"><?php echo esc_html( $data[ 'percentage' ] ); ?>%</div>
                                <div style="font-size: 12px; color: #666;"><?php echo esc_html( $data[ 'count' ] ); ?> <?php esc_html_e( 'reviews', 'libookin-comments' ); ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                                 <!-- Comments List -->
                 <div id="comments-list">
                     <?php if ( $comments ): ?>
                         <ul class="commentlist" style="list-style: none; padding: 0;">
                             <?php foreach ( $comments as $comment ): ?>
                                 <?php $this->render_comment_item( $comment ); ?>
                             <?php endforeach; ?>
                         </ul>
                         
                         <!-- Pagination -->
                         <?php if ( $total_pages > 1 ): ?>
                             <div class="comments-pagination">
                                 <div class="pagination-info">
                                     <?php 
                                     $start = ( $current_page - 1 ) * $comments_per_page + 1;
                                     $end = min( $current_page * $comments_per_page, $total_comments );
                                     printf( 
                                         esc_html__( 'Showing %1$d-%2$d of %3$d reviews', 'libookin-comments' ), 
                                         $start, 
                                         $end, 
                                         $total_comments 
                                     ); 
                                     ?>
                                 </div>
                                 
                                 <div class="pagination-links">
                                     <?php if ( $current_page > 1 ): ?>
                                         <a href="<?php echo esc_url( add_query_arg( 'review_page', $current_page - 1 ) ); ?>" class="pagination-link prev">
                                             <span class="dashicons dashicons-arrow-left-alt2"></span>
                                             <?php esc_html_e( 'Previous', 'libookin-comments' ); ?>
                                         </a>
                                     <?php endif; ?>
                                     
                                     <div class="pagination-numbers">
                                         <?php
                                         $start_page = max( 1, $current_page - 2 );
                                         $end_page = min( $total_pages, $current_page + 2 );
                                         
                                         if ( $start_page > 1 ): ?>
                                             <a href="<?php echo esc_url( add_query_arg( 'review_page', 1 ) ); ?>" class="pagination-link">1</a>
                                             <?php if ( $start_page > 2 ): ?>
                                                 <span class="pagination-dots">...</span>
                                             <?php endif; ?>
                                         <?php endif; ?>
                                         
                                         <?php for ( $i = $start_page; $i <= $end_page; $i++ ): ?>
                                             <a href="<?php echo esc_url( add_query_arg( 'review_page', $i ) ); ?>" 
                                                class="pagination-link <?php echo $i === $current_page ? 'current' : ''; ?>">
                                                 <?php echo esc_html( $i ); ?>
                                             </a>
                                         <?php endfor; ?>
                                         
                                         <?php if ( $end_page < $total_pages ): ?>
                                             <?php if ( $end_page < $total_pages - 1 ): ?>
                                                 <span class="pagination-dots">...</span>
                                             <?php endif; ?>
                                             <a href="<?php echo esc_url( add_query_arg( 'review_page', $total_pages ) ); ?>" class="pagination-link">
                                                 <?php echo esc_html( $total_pages ); ?>
                                             </a>
                                         <?php endif; ?>
                                     </div>
                                     
                                     <?php if ( $current_page < $total_pages ): ?>
                                         <a href="<?php echo esc_url( add_query_arg( 'review_page', $current_page + 1 ) ); ?>" class="pagination-link next">
                                             <?php esc_html_e( 'Next', 'libookin-comments' ); ?>
                                             <span class="dashicons dashicons-arrow-right-alt2"></span>
                                         </a>
                                     <?php endif; ?>
                                 </div>
                             </div>
                         <?php endif; ?>
                     <?php else: ?>
                         <p><?php esc_html_e( 'No reviews yet. Be the first to share your feedback!', 'woocommerce' ); ?></p>
                     <?php endif; ?>
                 </div>
            </div>
        </div>
        <?php
}

    /**
     * Render individual comment item
     */
    private function render_comment_item( $comment )
    {
        $sentiment       = get_comment_meta( $comment->comment_ID, 'comment_sentiment', true );
        $voice_comment   = get_comment_meta( $comment->comment_ID, 'voice_comment_path', true );
        $thumbs_up_count = get_comment_meta( $comment->comment_ID, 'thumbs_up_count', true ) ?: '0';
        $external_link   = get_comment_meta( $comment->comment_ID, 'external_link', true );

        $sentiment_icons = array(
            'loved'      => '❤️',
            'enjoyed'    => '👍',
            'not_for_me' => '🙁',
        );

        $sentiment_labels = array(
            'loved'      => __( 'I loved it', 'libookin-comments' ),
            'enjoyed'    => __( 'I enjoyed it', 'libookin-comments' ),
            'not_for_me' => __( 'Not for me', 'libookin-comments' ),
        );

        ?>
        <li class="comment-item" data-comment-id="<?php echo esc_attr( $comment->comment_ID ); ?>">
            <div class="comment-header">
                <div class="comment-info">
                    <div class="comment-author"><?php echo esc_html( $comment->comment_author ); ?></div>
                    <div class="comment-date"><?php echo esc_html( get_comment_date( 'F j, Y', $comment->comment_ID ) ); ?></div>
                </div>
            </div>

            <?php if ( $sentiment ): ?>
                <div class="comment-sentiment">
                    <span style="font-size: 16px;"><?php echo esc_html( $sentiment_icons[ $sentiment ] ?? '' ); ?></span>
                    <span><?php echo esc_html( $sentiment_labels[ $sentiment ] ?? '' ); ?></span>
                </div>
            <?php endif; ?>

            <div class="comment-content">
                <?php echo esc_html( $comment->comment_content ); ?>
            </div>
            <?php if ( get_option( 'libookin_comments_enable_external_links', true ) && $external_link ): ?>
            <div class="comment-external-link">
                <a href="<?php echo esc_url( $external_link ); ?>" rel="nofollow" target="_blank"><?php esc_html_e( 'Read Full Review', 'libookin-comments' ); ?></a>
            </div>
            <?php endif; ?>
             
             <?php if ( $voice_comment ): ?>
                 <div class="voice-comment-player">
                     <audio controls preload="metadata">
                         <source src="<?php echo esc_url( $voice_comment ); ?>" type="audio/webm">
                         <source src="<?php echo esc_url( $voice_comment ); ?>" type="audio/mpeg">
                         <?php esc_html_e( 'Your browser does not support the audio element.', 'libookin-comments' ); ?>
                     </audio>
                     <div class="voice-comment-info">
                         <?php
                         $file_size = get_comment_meta( $comment->comment_ID, 'voice_comment_file_size', true );
                         if ( $file_size ) {
                             echo esc_html( size_format( $file_size ) );
                         }
                         ?>
                     </div>
                 </div>                
             <?php endif; ?>
             <?php
             //add rated class if cookie is set
             $rated = isset( $_COOKIE[ 'libookin_comments_rated_' . $comment->comment_ID ] ) ? 'rated' : '';
             ?>
             
             <ul class="comment-actions">
                <?php if ( get_option( 'libookin_comments_enable_rating', true ) ): ?>
                <li class="comment-action-item thumbs-up" data-comment-id="<?php echo esc_attr( $comment->comment_ID ); ?>">
                    <span class="dashicons dashicons-thumbs-up <?php echo esc_attr( $rated ); ?>"></span>
                    <span class="count"><?php echo esc_html( $thumbs_up_count ); ?></span>
                </li>
                <?php endif; ?>
                <?php if ( get_option( 'libookin_comments_enable_reporting', true ) ): ?>
                <li class="comment-action-item report-comment" data-comment-id="<?php echo esc_attr( $comment->comment_ID ); ?>">
                    <span class="dashicons dashicons-flag"></span>
                    <?php esc_html_e( 'Report', 'libookin-comments' ); ?>
                </li>
                <?php endif; ?>
            </ul>
        </li>
        <?php
}

    /**
     * Get sentiment statistics
     */
    private function get_sentiment_statistics( $product_id ){
        $comments = get_comments( array(
            'post_id' => $product_id,
            'status'  => 'approve',
            'type'    => 'review',
        ) );

        $total_comments   = count( $comments );
        $sentiment_counts = array(
            'loved'      => 0,
            'enjoyed'    => 0,
            'not_for_me' => 0,
        );

        foreach ( $comments as $comment ) {
            $sentiment = get_comment_meta( $comment->comment_ID, 'comment_sentiment', true );
            if ( isset( $sentiment_counts[ $sentiment ] ) ) {
                $sentiment_counts[ $sentiment ]++;
            }
        }

        $sentiment_icons = array(
            'loved'      => '❤️',
            'enjoyed'    => '👍',
            'not_for_me' => '🙁',
        );

        $stats = array();
        foreach ( $sentiment_counts as $sentiment => $count ) {
            $percentage          = $total_comments > 0 ? round( ( $count / $total_comments ) * 100 ) : 0;
            $stats[ $sentiment ] = array(
                'count'      => $count,
                'percentage' => $percentage,
                'icon'       => $sentiment_icons[ $sentiment ],
            );
        }

        return $stats;
    }

    /**
     * Check if user has purchased the product
     */
    private function has_user_purchased_product() {
        // Check if purchase requirement is enabled
        if ( !get_option( 'libookin_comments_require_purchase', true ) ) {
            return true; 
        }

        if ( !is_product() ) {
            return false;
        }

        global $product;
        if ( !$product ) {
            return false;
        }

        if ( !is_user_logged_in() ) {
            return false;
        }

        return wc_customer_bought_product( '', get_current_user_id(), $product->get_id() );
        
    }

    /**
     * Check if user has already reviewed the product
     */
    private function user_has_reviewed_product()
    {
        if ( !is_user_logged_in() ) {
            return false;
        }

        global $product;
        if ( !$product ) {
            return false;
        }

        $existing_review = get_comments( array(
            'post_id' => $product->get_id(),
            'user_id' => get_current_user_id(),
            'type'    => 'review',
            'status'  => array( 'approve', 'pending', 'spam' ),
            'number'  => 1,
        ) );

        return false; //! empty( $existing_review ); // default to false for development purposes
    }

    /**
     * Save comment sentiment
     */
    public function save_comment_sentiment( $comment_id, $comment_approved, $comment_data )
    {
        if ( isset( $_POST[ 'comment_sentiment' ] ) ) {
            update_comment_meta(
                $comment_id,
                'comment_sentiment',
                sanitize_text_field( wp_unslash( $_POST[ 'comment_sentiment' ] ) )
            );
        }
    }

    /**
     * Save external link
     */
    public function save_external_link( $comment_id, $comment_approved, $comment_data ) {
        if ( isset( $_POST[ 'external_link' ] ) ) {
            update_comment_meta( $comment_id, 'external_link', sanitize_text_field( wp_unslash( $_POST[ 'external_link' ] ) ) );
        }
    }

    /**
     * Filter comments
     */
    public function filter_comments()
    {
        check_ajax_referer( 'libookin-comments', 'nonce' );

        $product_id       = isset( $_POST[ 'product_id' ] ) ? absint( $_POST[ 'product_id' ] ) : 0;
        $sort             = isset( $_POST[ 'sort' ] ) ? sanitize_text_field( wp_unslash( $_POST[ 'sort' ] ) ) : 'newest';
        $sentiment_filter = isset( $_POST[ 'sentiment' ] ) ? sanitize_text_field( wp_unslash( $_POST[ 'sentiment' ] ) ) : '';
        $page             = isset( $_POST[ 'page' ] ) ? max( 1, intval( $_POST[ 'page' ] ) ) : 1;
        $comments_per_page = get_option( 'libookin_comments_reviews_per_page', 5 );

        if ( !$product_id ) {
            wp_send_json_error( __( 'Invalid product ID.', 'libookin-comments' ) );
        }

        $args = array(
            'post_id' => $product_id,
            'status'  => 'approve',
            'type'    => 'review',
            'number'  => $comments_per_page,
            'paged'   => $page,
        );

        if ( $sort === 'oldest' ) {
            $args[ 'order' ] = 'ASC';
        } else {
            $args[ 'order' ] = 'DESC';
        }

        $comments = get_comments( $args );

        // Filter by sentiment if specified
        if ( $sentiment_filter ) {
            $filtered_comments = array();
            foreach ( $comments as $comment ) {
                $sentiment = get_comment_meta( $comment->comment_ID, 'comment_sentiment', true );
                if ( $sentiment === $sentiment_filter ) {
                    $filtered_comments[] = $comment;
                }
            }
            $comments = $filtered_comments;
        }

        // Get total comments for pagination
        $total_comments = get_comments( array(
            'post_id' => $product_id,
            'status'  => 'approve',
            'type'    => 'review',
            'count'   => true,
        ) );
        
        $total_pages = ceil( $total_comments / $comments_per_page );

        ob_start();
        if ( $comments ) {
            echo '<ul class="commentlist" style="list-style: none; padding: 0;">';
            foreach ( $comments as $comment ) {
                $this->render_comment_item( $comment );
            }
            echo '</ul>';
            
            // Generate pagination HTML
            if ( $total_pages > 1 ) {
                echo '<div class="comments-pagination">';
                echo '<div class="pagination-info">';
                $start = ( $page - 1 ) * $comments_per_page + 1;
                $end = min( $page * $comments_per_page, $total_comments );
                printf( 
                    esc_html__( 'Showing %1$d-%2$d of %3$d reviews', 'libookin-comments' ), 
                    $start, 
                    $end, 
                    $total_comments 
                );
                echo '</div>';
                
                echo '<div class="pagination-links">';
                if ( $page > 1 ) {
                    echo '<a href="' . esc_url( add_query_arg( 'review_page', $page - 1 ) ) . '" class="pagination-link prev">';
                    echo '<span class="dashicons dashicons-arrow-left-alt2"></span>';
                    esc_html_e( 'Previous', 'libookin-comments' );
                    echo '</a>';
                }
                
                echo '<div class="pagination-numbers">';
                $start_page = max( 1, $page - 2 );
                $end_page = min( $total_pages, $page + 2 );
                
                if ( $start_page > 1 ) {
                    echo '<a href="' . esc_url( add_query_arg( 'review_page', 1 ) ) . '" class="pagination-link">1</a>';
                    if ( $start_page > 2 ) {
                        echo '<span class="pagination-dots">...</span>';
                    }
                }
                
                for ( $i = $start_page; $i <= $end_page; $i++ ) {
                    $current_class = $i === $page ? 'current' : '';
                    echo '<a href="' . esc_url( add_query_arg( 'review_page', $i ) ) . '" class="pagination-link ' . $current_class . '">' . $i . '</a>';
                }
                
                if ( $end_page < $total_pages ) {
                    if ( $end_page < $total_pages - 1 ) {
                        echo '<span class="pagination-dots">...</span>';
                    }
                    echo '<a href="' . esc_url( add_query_arg( 'review_page', $total_pages ) ) . '" class="pagination-link">' . $total_pages . '</a>';
                }
                echo '</div>';
                
                if ( $page < $total_pages ) {
                    echo '<a href="' . esc_url( add_query_arg( 'review_page', $page + 1 ) ) . '" class="pagination-link next">';
                    esc_html_e( 'Next', 'libookin-comments' );
                    echo '<span class="dashicons dashicons-arrow-right-alt2"></span>';
                    echo '</a>';
                }
                echo '</div>';
                echo '</div>';
            }
        } else {
            echo '<p>' . esc_html__( 'No reviews found with the selected filters.', 'libookin-comments' ) . '</p>';
        }
        $html = ob_get_clean();

        wp_send_json_success( array(
            'html'  => $html,
            'count' => count( $comments ),
            'total_pages' => $total_pages,
            'current_page' => $page,
        ) );
    }

}
