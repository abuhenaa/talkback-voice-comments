<?php
/**
 * Main plugin class
 *
 * @package Libookin_Comments
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Main plugin class
 */
class Libookin_Comments_Plugin {
    /**
     * Plugin instance
     *
     * @var Libookin_Comments_Plugin
     */
    private static $instance = null;

    /**
     * Get plugin instance
     *
     * @return Libookin_Comments_Plugin
     */
    public static function instance() {
        if ( is_null( self::$instance ) ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructor
     */
    private function __construct() {
        $this->init_hooks();
        $this->init_components();
    }

    /**
     * Initialize hooks
     *
     * @return void
     */
    private function init_hooks() {
        add_action( 'init', array( $this, 'load_textdomain' ) );
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
        add_action( 'wp_footer', array( $this, 'activate_reviews_tab_on_pagination' ) );
        add_action( 'before_woocommerce_init', array( $this, 'check_HPOS_compatibility' ) );
    }

    /**
     * Check HPOS compatibility
     *
     * @return void
     */
    public function check_HPOS_compatibility() {
        if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
            \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
                'custom_order_tables', // HPOS feature slug
                LIBOOKIN_COMMENTS_PLUGIN_FILE,
                true
            );
        }
    }

    /**
     * Initialize components
     *
     * @return void
     */
    private function init_components() {
        new Libookin_Comments_Comment_System();
        new Libookin_Comments_Voice_Recorder();
        //new Libookin_Comments_Purchase_Verifier();
        new Libookin_Comments_Rating_System();
        new Libookin_Comments_Statistics();
        
        // Initialize admin settings only in admin
        if ( is_admin() ) {
            new Libookin_Comments_Admin();
        }
    }

    /**
     * Load plugin textdomain
     *
     * @return void
     */
    public function load_textdomain() {
        load_plugin_textdomain(
            'libookin-comments',
            false,
            dirname( plugin_basename( LIBOOKIN_COMMENTS_PLUGIN_FILE ) ) . '/languages'
        );
    }

    /**
     * Enqueue assets
     *
     * @return void
     */
    public function enqueue_assets() {
        if ( ! is_product() ) {
            return;
        }

        // Enqueue main styles.
        wp_enqueue_style(
            'libookin-comments',
            LIBOOKIN_COMMENTS_PLUGIN_URL . 'assets/css/style.css',
            array(),
            LIBOOKIN_COMMENTS_VERSION
        );

        // Enqueue JavaScript
        wp_enqueue_script( 'libookin-comments', plugin_dir_url( dirname( __FILE__ ) ) . 'assets/js/comments.js', array( 'jquery' ), '1.0.0', true );
        
        // Add Lame.js for MP3 encoding - enables client-side audio compression
        wp_enqueue_script( 'lamejs', 'https://cdn.jsdelivr.net/npm/lamejs@1.2.1/lame.min.js', array(), '1.2.1', true );
        
        wp_localize_script( 
            'libookin-comments', 
            'libookinComments', 
            array(
                'ajaxUrl' => admin_url( 'admin-ajax.php' ),
                'nonce'   => wp_create_nonce( 'libookin-comments' ),
                'i18n'    => array(
                    'recordingLimit'   => __( 'Recording time limit: ', 'libookin-comments' ),
                    'seconds'          => __( 'seconds', 'libookin-comments' ),
                    'processing'       => __( 'Processing...', 'libookin-comments' ),
                    'listen'           => __( 'Listen', 'libookin-comments' ),
                    'delete'           => __( 'Delete', 'libookin-comments' ),
                    'submit'           => __( 'Submit', 'libookin-comments' ),
                    'selectSentiment'  => __( 'Please select your sentiment', 'libookin-comments' ),
                    'reportComment'    => __( 'Report Comment', 'libookin-comments' ),
                    'selectReason'     => __( 'Select a reason', 'libookin-comments' ),
                    'inappropriate'    => __( 'Inappropriate content', 'libookin-comments' ),
                    'spam'             => __( 'Spam', 'libookin-comments' ),
                    'questionableLink' => __( 'Questionable link', 'libookin-comments' ),
                    'cancel'           => __( 'Cancel', 'libookin-comments' ),
                    'selectReasonError' => __( 'Please select a reason', 'libookin-comments' ),
                    'wordCount'        => __( 'words', 'libookin-comments' ),
                    'maxWords'         => __( 'Maximum words reached', 'libookin-comments' ),
                    'mustPurchase'     => __( 'You must purchase this product to leave a review', 'libookin-comments' ),
                    'alreadyReviewed'  => __( 'You have already reviewed this product', 'libookin-comments' ),
                ),
                'maxWords' => get_option( 'libookin_comments_max_words', 200 ),
                'maxVoiceDuration' => get_option( 'libookin_comments_max_voice_duration', 60 ),
            )
        );
    }

    /**
     * Activate reviews tab when on paginated pages
     */
    public function activate_reviews_tab_on_pagination() {
        if ( is_product() && isset( $_GET['review_page'] ) ) {
            ?>
            <script>
            jQuery(document).ready(function($) {
                // Remove active class from all tabs
                $('.woocommerce-tabs .tabs li').removeClass('active');
                
                // Add active class to reviews tab
                $('.woocommerce-tabs .tabs li a[href="#tab-reviews"]').parent().addClass('active');
                
                // Hide all tab content
                $('.woocommerce-tabs .woocommerce-Tabs-panel').removeClass('active');
                
                // Show reviews tab content
                $('#tab-reviews').addClass('active');
                
                // Scroll to reviews section
                $('html, body').animate({
                    scrollTop: $('.woocommerce-tabs').offset().top - 100
                }, 500);
            });
            </script>
            <?php
        }
    }
}
