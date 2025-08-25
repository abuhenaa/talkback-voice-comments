<?php
/**
 * Plugin installer class
 *
 * @package Libookin_Comments
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Plugin installer class
 */
class Libookin_Comments_Installer {
    /**
     * Activate the plugin
     *
     * @return void
     */
    public static function activate() {
        // Create necessary database tables.
        self::create_tables();

        // Set default options.
        self::set_default_options();

        // Create required directories.
        self::create_directories();
    }

    /**
     * Deactivate the plugin
     *
     * @return void
     */
    public static function deactivate() {
        // Cleanup if necessary.
    }

    /**
     * Create necessary database tables
     *
     * @return void
     */
    private static function create_tables() {
        global $wpdb;

        $charset_collate = $wpdb->get_charset_collate();

        // Table for storing voice comments.
        $sql = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}libookin_voice_comments (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            comment_id bigint(20) NOT NULL,
            file_path varchar(255) NOT NULL,
            duration int(11) NOT NULL,
            transcription text,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY comment_id (comment_id)
        ) $charset_collate;";

        // Table for storing comment ratings.
        $sql .= "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}libookin_comment_ratings (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            comment_id bigint(20) NOT NULL,
            user_id bigint(20) NOT NULL,
            rating tinyint(1) NOT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            UNIQUE KEY comment_user (comment_id,user_id)
        ) $charset_collate;";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta( $sql );
    }

    /**
     * Set default options
     *
     * @return void
     */
    private static function set_default_options() {
        $defaults = array(
            'max_voice_duration' => 60, // seconds.
            'max_text_length'    => 200, // words.
            'enable_transcription' => false,
            'report_email'       => 'contact@libookin.com',
        );

        foreach ( $defaults as $key => $value ) {
            if ( false === get_option( "libookin_comments_{$key}" ) ) {
                update_option( "libookin_comments_{$key}", $value );
            }
        }
    }

    /**
     * Create required directories
     *
     * @return void
     */
    private static function create_directories() {
        $upload_dir = wp_upload_dir();
        $voice_comments_dir = $upload_dir['basedir'] . '/voice-comments';

        if ( ! file_exists( $voice_comments_dir ) ) {
            wp_mkdir_p( $voice_comments_dir );
        }

        // Create .htaccess to protect direct access.
        $htaccess_file = $voice_comments_dir . '/.htaccess';
        if ( ! file_exists( $htaccess_file ) ) {
            file_put_contents( $htaccess_file, 'deny from all' );
        }
    }
}
