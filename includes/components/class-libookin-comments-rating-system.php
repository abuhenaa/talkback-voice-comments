<?php
/**
 * Rating System Component
 *
 * @package Libookin_Comments
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Rating System Component
 */
class Libookin_Comments_Rating_System {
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
        add_action( 'wp_ajax_rate_comment', array( $this, 'rate_comment' ) );
        add_action( 'wp_ajax_nopriv_rate_comment', array( $this, 'rate_comment' ) );
        add_action( 'wp_ajax_report_comment', array( $this, 'report_comment' ) );
        add_action( 'wp_ajax_nopriv_report_comment', array( $this, 'report_comment' ) );
        
    
    }

    /**
     * Rate a comment
     *
     * @return void
     */
    public function rate_comment() {
        
        // Temporarily comment out nonce check for debugging
        check_ajax_referer( 'libookin-comments', 'nonce' );

        $comment_id = isset( $_POST['comment_id'] ) ? absint( $_POST['comment_id'] ) : 0;
        if ( ! $comment_id ) {
            wp_send_json_error( __( 'Invalid comment ID.', 'libookin-comments' ) );
        }

        $current_count = get_comment_meta( $comment_id, 'thumbs_up_count', true ) ?: 0;

        // Check if user has already rated this comment using cookie
        if ( isset( $_COOKIE[ 'libookin_comments_rated_' . $comment_id ] ) ) {
            wp_send_json_error( array(
                'count'   => $current_count,
                'message' => __( 'You have already rated this comment.', 'libookin-comments' ),
            ) );
        }

        // For logged-in users, also check database
        $user_id = get_current_user_id();
        if ( $user_id ) {
            global $wpdb;
            $table_name = $wpdb->prefix . 'libookin_comment_ratings';

            // Check if table exists, if not, just use cookie-based approach
            $table_exists = $wpdb->get_var( "SHOW TABLES LIKE '{$table_name}'" );
            
            if ( $table_exists ) {
                // Check if user has already rated this comment in database
                $existing_rating = $wpdb->get_var( $wpdb->prepare(
                    "SELECT id FROM {$table_name} WHERE comment_id = %d AND user_id = %d",
                    $comment_id,
                    $user_id
                ) );

                if ( $existing_rating ) {
                    wp_send_json_error( array(
                        'count'   => $current_count,
                        'message' => __( 'You have already rated this comment.', 'libookin-comments' ),
                    ) );
                }

                // Add new rating to database for logged-in users
                $wpdb->insert(
                    $table_name,
                    array(
                        'comment_id' => $comment_id,
                        'user_id'    => $user_id,
                        'rating'     => 1,
                        'created_at' => current_time( 'mysql' ),
                    ),
                    array( '%d', '%d', '%d', '%s' )
                );

                // Get count from database
                $count = $wpdb->get_var( $wpdb->prepare(
                    "SELECT COUNT(*) FROM {$table_name} WHERE comment_id = %d",
                    $comment_id
                ) );
            } else {
                // Table doesn't exist, just increment the count
                $count = $current_count + 1;
            }
        } else {
            // For non-logged-in users, just increment the count
            $count = $current_count + 1;
        }

        // Update comment meta with new count
        update_comment_meta( $comment_id, 'thumbs_up_count', $count );

        // Set cookie to prevent multiple ratings
        setcookie( 'libookin_comments_rated_' . $comment_id, 'true', time() + 3600 * 24 * 30, '/' );

        wp_send_json_success( array(
            'count'   => $count,
            'message' => __( 'Comment rated successfully.', 'libookin-comments' ),
        ) );
    }

    /**
     * Report a comment
     *
     * @return void
     */
    public function report_comment() {

        check_ajax_referer( 'libookin-comments', 'nonce' );

        $comment_id = isset( $_POST['comment_id'] ) ? absint( $_POST['comment_id'] ) : 0;
        $reason = isset( $_POST['reason'] ) ? sanitize_text_field( wp_unslash( $_POST['reason'] ) ) : '';

        if ( ! $comment_id || ! $reason ) {
            wp_send_json_error( __( 'Invalid request parameters.', 'libookin-comments' ) );
        }

        $comment = get_comment( $comment_id );
        if ( ! $comment ) {
            wp_send_json_error( __( 'Comment not found.', 'libookin-comments' ) );
        }

        $post = get_post( $comment->comment_post_ID );
        $admin_email = get_option( 'libookin_comments_report_email', 'contact@libookin.com' );

        $subject = sprintf(
            /* translators: %s: Site name */
            __( '[%s] Comment Reported', 'libookin-comments' ),
            get_bloginfo( 'name' )
        );

        $message = sprintf(
            /* translators: 1: Product title, 2: Comment author, 3: Comment content, 4: Report reason, 5: Comment URL */
            __(
                'A comment has been reported on %1$s

Comment by: %2$s
Content: %3$s
Report reason: %4$s

View comment: %5$s',
                'libookin-comments'
            ),
            $post->post_title,
            $comment->comment_author,
            $comment->comment_content,
            $reason,
            get_comment_link( $comment )
        );

        wp_mail( $admin_email, $subject, $message );

        // Save report details to comment meta (like the comment system did)
        $reports = get_comment_meta( $comment_id, 'reports', true ) ?: array();
        $reports[] = array(
            'reason'  => $reason,
            'user_id' => get_current_user_id(),
            'date'    => current_time( 'mysql' ),
        );
        update_comment_meta( $comment_id, 'reports', $reports );

        // Increment report count.
        $report_count = (int) get_comment_meta( $comment_id, 'report_count', true );
        update_comment_meta( $comment_id, 'report_count', ++$report_count );

        // Auto-moderate if report threshold is reached.
        $threshold = apply_filters( 'libookin_comments_report_threshold', 5 );
        if ( $report_count >= $threshold ) {
            wp_set_comment_status( $comment_id, 'hold' );
        }

        wp_send_json_success( __( 'Comment reported successfully.', 'libookin-comments' ) );
    }

    /**
     * Test endpoint for debugging
     *
     * @return void
     */
    public function test_rating() {
        wp_send_json_success( array(
            'message' => 'Test endpoint working',
            'nonce_valid' => wp_verify_nonce( $_POST['nonce'] ?? '', 'libookin-comments' ),
            'user_id' => get_current_user_id(),
        ) );
    }
}
