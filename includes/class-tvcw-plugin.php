<?php
/**
 * Main plugin class
 *
 * @package TalkBack_Voice_Comments
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Main plugin class
 */
class TVCW_Plugin {
    /**
     * Plugin instance
     *
     * @var TVCW_Plugin
     */
    private static $instance = null;

    /**
     * Get plugin instance
     *
     * @return TVCW_Plugin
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
                TVC_PLUGIN_FILE,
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
        new TVCW_Comment_System();
        new TVCW_Voice_Recorder();
        //new TVCW_Purchase_Verifier();
        new TVCW_Rating_System();
        new TVCW_Statistics();
        
        // Initialize admin settings only in admin
        if ( is_admin() ) {
            new TVCW_Admin();
        }
    }

    /**
     * Load plugin textdomain
     *
     * @return void
     */
    public function load_textdomain() {
        load_plugin_textdomain(
            'tvc',
            false,
            dirname( plugin_basename( TVC_PLUGIN_FILE ) ) . '/languages'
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
            'tvcw-comments',
            TVC_PLUGIN_URL . 'assets/css/style.css',
            array(),
            TVC_VERSION
        );

        // Enqueue JavaScript
        wp_enqueue_script( 'tvcw-comments', plugin_dir_url( dirname( __FILE__ ) ) . 'assets/js/comments.js', array( 'jquery' ), '1.0.0', true );
        
        // Add Lame.js for MP3 encoding - enables client-side audio compression
        wp_enqueue_script( 'lamejs', 'https://cdn.jsdelivr.net/npm/lamejs@1.2.1/lame.min.js', array(), '1.2.1', true );
        
        wp_localize_script( 
            'tvcw-comments', 
            'tvcwComments', 
            array(
                'ajaxUrl' => admin_url( 'admin-ajax.php' ),
                'nonce'   => wp_create_nonce( 'tvcw-comments' ),
                'i18n'    => array(
                    'recordingLimit'   => __( 'Recording time limit: ', 'tvc' ),
                    'seconds'          => __( 'seconds', 'tvc' ),
                    'processing'       => __( 'Processing...', 'tvc' ),
                    'listen'           => __( 'Listen', 'tvc' ),
                    'delete'           => __( 'Delete', 'tvc' ),
                    'submit'           => __( 'Submit', 'tvc' ),
                    'selectSentiment'  => __( 'Please select your sentiment', 'tvc' ),
                    'reportComment'    => __( 'Report Comment', 'tvc' ),
                    'selectReason'     => __( 'Select a reason', 'tvc' ),
                    'inappropriate'    => __( 'Inappropriate content', 'tvc' ),
                    'spam'             => __( 'Spam', 'tvc' ),
                    'questionableLink' => __( 'Questionable link', 'tvc' ),
                    'cancel'           => __( 'Cancel', 'tvc' ),
                    'selectReasonError' => __( 'Please select a reason', 'tvc' ),
                    'wordCount'        => __( 'words', 'tvc' ),
                    'maxWords'         => __( 'Maximum words reached', 'tvc' ),
                    'mustPurchase'     => __( 'You must purchase this product to leave a review', 'tvc' ),
                    'alreadyReviewed'  => __( 'You have already reviewed this product', 'tvc' ),
                ),
                'maxWords' => get_option( 'tvcw_comments_max_words', 200 ),
                'maxVoiceDuration' => get_option( 'tvcw_comments_max_voice_duration', 60 ),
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
