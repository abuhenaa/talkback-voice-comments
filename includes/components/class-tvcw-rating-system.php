<?php
/**
 * Rating System Component
 *
 * @package TalkBack_Voice_Comments
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Rating System Component
 */
class TVCW_Rating_System {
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
        check_ajax_referer( 'tvcw-comments', 'nonce' );

        $comment_id = isset( $_POST['comment_id'] ) ? absint( $_POST['comment_id'] ) : 0;
        if ( ! $comment_id ) {
            wp_send_json_error( __( 'Invalid comment ID.', 'tvc' ) );
        }

        $current_count = get_comment_meta( $comment_id, 'thumbs_up_count', true ) ?: 0;

        // Check if user has already rated this comment using cookie
        if ( isset( $_COOKIE[ 'tvcw_comments_rated_' . $comment_id ] ) ) {
            wp_send_json_error( array(
                'count'   => $current_count,
                'message' => __( 'You have already rated this comment.', 'tvc' ),
            ) );
        }

        // For logged-in users, also check database
        $user_id = get_current_user_id();
        if ( $user_id ) {
            global $wpdb;
            $table_name = $wpdb->prefix . 'tvcw_comment_ratings';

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
                        'message' => __( 'You have already rated this comment.', 'tvc' ),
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
                // Fallback to meta-based counting
                $count = $current_count + 1;
            }
        } else {
            // For non-logged-in users, use cookie-based approach
            $count = $current_count + 1;
        }

        // Update comment meta
        update_comment_meta( $comment_id, 'thumbs_up_count', $count );

        // Set cookie to prevent multiple ratings
        setcookie( 'tvcw_comments_rated_' . $comment_id, '1', time() + ( 365 * 24 * 60 * 60 ), '/' );

        wp_send_json_success( array(
            'count'   => $count,
            'message' => __( 'Comment rated successfully.', 'tvc' ),
        ) );
    }

    /**
     * Report a comment
     *
     * @return void
     */
    public function report_comment() {
        check_ajax_referer( 'tvcw-comments', 'nonce' );

        $comment_id = isset( $_POST['comment_id'] ) ? absint( $_POST['comment_id'] ) : 0;
        $reason = isset( $_POST['reason'] ) ? sanitize_text_field( $_POST['reason'] ) : '';

        if ( ! $comment_id ) {
            wp_send_json_error( __( 'Invalid comment ID.', 'tvc' ) );
        }

        if ( empty( $reason ) ) {
            wp_send_json_error( __( 'Please select a reason for reporting.', 'tvc' ) );
        }

        $comment = get_comment( $comment_id );
        if ( ! $comment ) {
            wp_send_json_error( __( 'Comment not found.', 'tvc' ) );
        }

        // Save report to database
        global $wpdb;
        $table_name = $wpdb->prefix . 'tvcw_comment_reports';
        
        // Create table if it doesn't exist
        $this->create_reports_table();

        $wpdb->insert(
            $table_name,
            array(
                'comment_id' => $comment_id,
                'user_id'    => get_current_user_id(),
                'reason'     => $reason,
                'reporter_ip' => $this->get_client_ip(),
                'created_at' => current_time( 'mysql' ),
            ),
            array( '%d', '%d', '%s', '%s', '%s' )
        );

        // Send email notification to admin
        $this->send_report_notification( $comment, $reason );

        wp_send_json_success( __( 'Comment reported successfully. Thank you for helping us maintain quality.', 'tvc' ) );
    }

    /**
     * Create reports table
     */
    private function create_reports_table() {
        global $wpdb;
        $table_name = $wpdb->prefix . 'tvcw_comment_reports';
        
        $charset_collate = $wpdb->get_charset_collate();
        
        $sql = "CREATE TABLE IF NOT EXISTS {$table_name} (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            comment_id bigint(20) NOT NULL,
            user_id bigint(20) DEFAULT 0,
            reason varchar(255) NOT NULL,
            reporter_ip varchar(45) NOT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY comment_id (comment_id),
            KEY user_id (user_id)
        ) $charset_collate;";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta( $sql );
    }

    /**
     * Get client IP address
     */
    private function get_client_ip() {
        $ip_keys = array( 'HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR' );
        foreach ( $ip_keys as $key ) {
            if ( array_key_exists( $key, $_SERVER ) === true ) {
                foreach ( explode( ',', $_SERVER[ $key ] ) as $ip ) {
                    $ip = trim( $ip );
                    if ( filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) !== false ) {
                        return $ip;
                    }
                }
            }
        }
        return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    }

    /**
     * Send report notification email
     */
    private function send_report_notification( $comment, $reason ) {
        $admin_email = get_option( 'admin_email' );
        $site_name = get_bloginfo( 'name' );
        
        $subject = sprintf( __( '[%s] Comment Reported', 'tvc' ), $site_name );
        
        $message = sprintf(
            __( 'A comment has been reported on your website.

Comment ID: %d
Comment Author: %s
Comment Content: %s
Reason: %s
Reporter IP: %s

You can review this comment at: %s

This is an automated message from TalkBack Voice Comments plugin.', 'tvc' ),
            $comment->comment_ID,
            $comment->comment_author,
            $comment->comment_content,
            $reason,
            $this->get_client_ip(),
            admin_url( 'comment.php?action=editcomment&c=' . $comment->comment_ID )
        );
        
        $headers = array( 'Content-Type: text/plain; charset=UTF-8' );
        
        wp_mail( $admin_email, $subject, $message, $headers );
    }
}
