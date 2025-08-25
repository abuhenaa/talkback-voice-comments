<?php
/**
 * Voice Recorder Component
 *
 * @package Libookin_Comments
 */

if ( !defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Voice Recorder Component
 */
class Libookin_Comments_Voice_Recorder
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
        add_action( 'wp_ajax_save_voice_comment', array( $this, 'save_voice_comment' ) );
        add_action( 'wp_ajax_nopriv_save_voice_comment', array( $this, 'save_voice_comment' ) );
        add_action( 'wp_ajax_delete_voice_comment', array( $this, 'delete_voice_comment' ) );
    }

    /**
     * Save voice comment
     *
     * @return void
     */
    public function save_voice_comment()
    {
        check_ajax_referer( 'libookin-comments', 'nonce' );

        if ( !isset( $_FILES[ 'voice_comment' ] ) ) {
            wp_send_json_error( __( 'No voice comment file provided.', 'libookin-comments' ) );
        }

        $file            = $_FILES[ 'voice_comment' ];
        $product_id      = isset( $_POST[ 'product_id' ] ) ? absint( $_POST[ 'product_id' ] ) : 0;
        $sentiment       = isset( $_POST[ 'comment_sentiment' ] ) ? sanitize_text_field( wp_unslash( $_POST[ 'comment_sentiment' ] ) ) : '';
        $comment_content = isset( $_POST[ 'comment_content' ] ) ? sanitize_text_field( wp_unslash( $_POST[ 'comment_content' ] ) ) : '';
        if ( !$product_id || !$sentiment ) {
            wp_send_json_error( __( 'Invalid request parameters.', 'libookin-comments' ) );
        }

        // Verify purchase (commented out for development)
        // if ( ! wc_customer_bought_product( '', get_current_user_id(), $product_id ) ) {
        //     wp_send_json_error( __( 'You must purchase this product to leave a voice comment.', 'libookin-comments' ) );
        // }

        // Check file type - accept WebM audio files
        $allowed_types = array( 'audio/webm', 'audio/webm;codecs=opus', 'audio/mp3', 'audio/mpeg' );
        if ( !in_array( $file[ 'type' ], $allowed_types, true ) ) {
            wp_send_json_error( __( 'Invalid audio file type. Please use WebM or MP3 format.', 'libookin-comments' ) );
        }

        // Check file size (max 1MB)
        $max_size = 1 * 1024 * 1024; // 1MB
        if ( $file[ 'size' ] > $max_size ) {
            wp_send_json_error( __( 'Audio file is too large. Maximum size is 1MB.', 'libookin-comments' ) );
        }

        // Generate unique filename
        $upload_dir = wp_upload_dir();
        $voice_dir  = $upload_dir[ 'basedir' ] . '/voice-comments';

        // Create voice-comments directory if it doesn't exist
        if ( !file_exists( $voice_dir ) ) {
            if ( !wp_mkdir_p( $voice_dir ) ) {
                wp_send_json_error( __( 'Failed to create voice comments directory.', 'libookin-comments' ) );
            }

            // Create .htaccess to protect the directory
            $htaccess_content = "Order deny,allow\nDeny from all\n";
            file_put_contents( $voice_dir . '/.htaccess', $htaccess_content );
        }

        $file_extension = pathinfo( $file[ 'name' ], PATHINFO_EXTENSION );
        if ( empty( $file_extension ) ) {
            $file_extension = 'webm'; // Default to webm if no extension
        }

        $filename = sprintf(
            'voice-comment-%d-%s.%s',
            $product_id,
            uniqid(),
            $file_extension
        );
        $file_path = $voice_dir . '/' . $filename;

        // Move file to upload directory
        if ( !move_uploaded_file( $file[ 'tmp_name' ], $file_path ) ) {
            wp_send_json_error( __( 'Failed to save voice comment file.', 'libookin-comments' ) );
        }

        // Create comment
        $comment_data = array(
            'comment_post_ID'      => $product_id,
            'comment_author'       => wp_get_current_user()->display_name,
            'comment_author_email' => wp_get_current_user()->user_email,
            'comment_author_url'   => '',
            'comment_content'      => $comment_content,
            'comment_type'         => 'review',
            'comment_parent'       => 0,
            'user_id'              => get_current_user_id(),
            'comment_approved'     => 1,
        );

        $comment_id = wp_insert_comment( $comment_data );

        if ( !$comment_id ) {
            unlink( $file_path );
            wp_send_json_error( __( 'Failed to create comment.', 'libookin-comments' ) );
        }

        // Save comment meta
        update_comment_meta( $comment_id, 'voice_comment_path', $upload_dir[ 'baseurl' ] . '/voice-comments/' . $filename );
        update_comment_meta( $comment_id, 'comment_sentiment', $sentiment );
        update_comment_meta( $comment_id, 'voice_comment_file_size', $file[ 'size' ] );
        update_comment_meta( $comment_id, 'voice_comment_duration', 0 ); // Will be updated if we can detect duration
        //external link
        if ( isset( $_POST[ 'external_link' ] ) ) {
            update_comment_meta( $comment_id, 'external_link', sanitize_text_field( wp_unslash( $_POST[ 'external_link' ] ) ) );
        }
        wp_send_json_success( array(
            'comment_id' => $comment_id,
            'comment_content' => $comment_content,
            'message'    => __( 'Voice comment saved successfully.', 'libookin-comments' ),
        ) );
    }

    /**
     * Delete voice comment
     *
     * @return void
     */
    public function delete_voice_comment()
    {
        check_ajax_referer( 'libookin-comments', 'nonce' );

        $comment_id = isset( $_POST[ 'comment_id' ] ) ? absint( $_POST[ 'comment_id' ] ) : 0;
        if ( !$comment_id ) {
            wp_send_json_error( __( 'Invalid comment ID.', 'libookin-comments' ) );
        }

        $comment = get_comment( $comment_id );
        if ( !$comment || $comment->user_id !== get_current_user_id() ) {
            wp_send_json_error( __( 'You do not have permission to delete this comment.', 'libookin-comments' ) );
        }

        $voice_path = get_comment_meta( $comment_id, 'voice_comment_path', true );
        if ( $voice_path ) {
            $file_path = str_replace(
                wp_upload_dir()[ 'baseurl' ],
                wp_upload_dir()[ 'basedir' ],
                $voice_path
            );
            if ( file_exists( $file_path ) ) {
                unlink( $file_path );
            }
        }

        wp_delete_comment( $comment_id, true );

        wp_send_json_success( __( 'Voice comment deleted successfully.', 'libookin-comments' ) );
    }
}
