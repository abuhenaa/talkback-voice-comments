<?php
/**
 * Plugin Name: TalkBack – Voice Comments for WordPress
 * Description: A plugin to add voice comments to WordPress websites with sentiment analysis and rating system.
 * Version: 1.0.0
 * Author: Abu Hena
 * Author URI: https://profiles.wordpress.org/codexa
 * Text Domain: tvc
 * Domain Path: /languages
 * License: GPL2
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Requires at least: 5.0
 * Requires PHP: 7.4
 * WC requires at least: 3.0
 * WC tested up to: 8.0
 *
 * @package TalkBack_Voice_Comments
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Define plugin constants.
define( 'TVC_VERSION', '1.0.0' );
define( 'TVC_PLUGIN_FILE', __FILE__ );
define( 'TVC_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'TVC_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

// Include the autoloader.
require_once TVC_PLUGIN_DIR . 'includes/class-tvcw-autoloader.php';
new TVCW_Autoloader();

// Initialize the plugin.
if ( ! function_exists( 'tvcw_init' ) ) {
    /**
     * Initialize the plugin
     *
     * @return void
     */
    function tvcw_init() {
        if ( ! class_exists( 'WooCommerce' ) ) {
            add_action( 'admin_notices', function() {
                ?>
                <div class="notice notice-error">
                    <p><?php esc_html_e( 'TalkBack Voice Comments requires WooCommerce to be installed and active.', 'tvc' ); ?></p>
                </div>
                <?php
            } );
            return;
        }

        // Initialize the main plugin class.
        TVCW_Plugin::instance();
    }
}

// Hook into WordPress init.
add_action( 'plugins_loaded', 'tvcw_init' );

// Activation hook.
register_activation_hook( __FILE__, array( 'TVCW_Installer', 'activate' ) );

// Deactivation hook.
register_deactivation_hook( __FILE__, array( 'TVCW_Installer', 'deactivate' ) );
