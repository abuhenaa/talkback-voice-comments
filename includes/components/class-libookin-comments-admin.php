<?php
/**
 * Admin Settings Component
 *
 * @package Libookin_Comments
 */

if ( !defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Admin Settings Component
 */
class Libookin_Comments_Admin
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
        add_action( 'admin_menu', array( $this, 'add_admin_menu' ) );
        add_action( 'admin_init', array( $this, 'init_settings' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
    }

    /**
     * Add admin menu
     */
    public function add_admin_menu()
    {
        add_submenu_page(
            'woocommerce',
            __( 'Libookin Comments Settings', 'libookin-comments' ),
            __( 'Libookin Comments', 'libookin-comments' ),
            'manage_woocommerce',
            'libookin-comments-settings',
            array( $this, 'render_settings_page' )
        );
    }

    /**
     * Initialize settings
     */
    public function init_settings()
    {
        // Register settings
        register_setting( 'libookin_comments_settings', 'libookin_comments_max_voice_duration' );
        register_setting( 'libookin_comments_settings', 'libookin_comments_max_words' );
        register_setting( 'libookin_comments_settings', 'libookin_comments_report_threshold' );
        register_setting( 'libookin_comments_settings', 'libookin_comments_reviews_per_page' );
        register_setting( 'libookin_comments_settings', 'libookin_comments_enable_voice_comments' );
        register_setting( 'libookin_comments_settings', 'libookin_comments_enable_rating' );
        register_setting( 'libookin_comments_settings', 'libookin_comments_enable_reporting' );
        register_setting( 'libookin_comments_settings', 'libookin_comments_enable_external_links' );
        register_setting( 'libookin_comments_settings', 'libookin_comments_require_purchase' );
        register_setting( 'libookin_comments_settings', 'libookin_comments_auto_approve' );
        register_setting( 'libookin_comments_settings', 'libookin_comments_notification_email' );

        // Add settings sections
        add_settings_section(
            'libookin_comments_general',
            __( 'General Settings', 'libookin-comments' ),
            array( $this, 'render_general_section' ),
            'libookin_comments_settings'
        );

        add_settings_section(
            'libookin_comments_limits',
            __( 'Limits & Restrictions', 'libookin-comments' ),
            array( $this, 'render_limits_section' ),
            'libookin_comments_settings'
        );

        add_settings_section(
            'libookin_comments_features',
            __( 'Feature Settings', 'libookin-comments' ),
            array( $this, 'render_features_section' ),
            'libookin_comments_settings'
        );

        add_settings_section(
            'libookin_comments_moderation',
            __( 'Moderation Settings', 'libookin-comments' ),
            array( $this, 'render_moderation_section' ),
            'libookin_comments_settings'
        );

        // Add settings fields
        $this->add_settings_fields();
    }

    /**
     * Add settings fields
     */
    private function add_settings_fields()
    {
        // General Settings
        add_settings_field(
            'libookin_comments_reviews_per_page',
            __( 'Reviews per Page', 'libookin-comments' ),
            array( $this, 'render_number_field' ),
            'libookin_comments_settings',
            'libookin_comments_general',
            array(
                'name' => 'libookin_comments_reviews_per_page',
                'default' => 5,
                'min' => 1,
                'max' => 50,
                'description' => __( 'Number of reviews to display per page in pagination.', 'libookin-comments' )
            )
        );

        add_settings_field(
            'libookin_comments_enable_voice_comments',
            __( 'Enable Voice Comments', 'libookin-comments' ),
            array( $this, 'render_checkbox_field' ),
            'libookin_comments_settings',
            'libookin_comments_general',
            array(
                'name' => 'libookin_comments_enable_voice_comments',
                'default' => true,
                'description' => __( 'Allow users to record voice comments.', 'libookin-comments' )
            )
        );

        add_settings_field(
            'libookin_comments_enable_rating',
            __( 'Enable Comment Rating', 'libookin-comments' ),
            array( $this, 'render_checkbox_field' ),
            'libookin_comments_settings',
            'libookin_comments_general',
            array(
                'name' => 'libookin_comments_enable_rating',
                'default' => true,
                'description' => __( 'Allow users to rate comments with thumbs up.', 'libookin-comments' )
            )
        );

        add_settings_field(
            'libookin_comments_enable_reporting',
            __( 'Enable Comment Reporting', 'libookin-comments' ),
            array( $this, 'render_checkbox_field' ),
            'libookin_comments_settings',
            'libookin_comments_general',
            array(
                'name' => 'libookin_comments_enable_reporting',
                'default' => true,
                'description' => __( 'Allow users to report inappropriate comments.', 'libookin-comments' )
            )
        );

        add_settings_field(
            'libookin_comments_enable_external_links',
            __( 'Enable External Links', 'libookin-comments' ),
            array( $this, 'render_checkbox_field' ),
            'libookin_comments_settings',
            'libookin_comments_general',
            array(
                'name' => 'libookin_comments_enable_external_links',
                'default' => true,
                'description' => __( 'Allow users to add external review links.', 'libookin-comments' )
            )
        );

        // Limits & Restrictions
        add_settings_field(
            'libookin_comments_max_voice_duration',
            __( 'Max Voice Recording Duration (seconds)', 'libookin-comments' ),
            array( $this, 'render_number_field' ),
            'libookin_comments_settings',
            'libookin_comments_limits',
            array(
                'name' => 'libookin_comments_max_voice_duration',
                'default' => 60,
                'min' => 10,
                'max' => 300,
                'description' => __( 'Maximum duration for voice recordings in seconds.', 'libookin-comments' )
            )
        );

        add_settings_field(
            'libookin_comments_max_words',
            __( 'Max Text Comment Length (words)', 'libookin-comments' ),
            array( $this, 'render_number_field' ),
            'libookin_comments_settings',
            'libookin_comments_limits',
            array(
                'name' => 'libookin_comments_max_words',
                'default' => 200,
                'min' => 10,
                'max' => 1000,
                'description' => __( 'Maximum number of words allowed in text comments.', 'libookin-comments' )
            )
        );

        add_settings_field(
            'libookin_comments_require_purchase',
            __( 'Require Purchase', 'libookin-comments' ),
            array( $this, 'render_checkbox_field' ),
            'libookin_comments_settings',
            'libookin_comments_limits',
            array(
                'name' => 'libookin_comments_require_purchase',
                'default' => true,
                'description' => __( 'Only allow comments from users who have purchased the product.', 'libookin-comments' )
            )
        );

        // Moderation Settings
        add_settings_field(
            'libookin_comments_report_threshold',
            __( 'Report Threshold', 'libookin-comments' ),
            array( $this, 'render_number_field' ),
            'libookin_comments_settings',
            'libookin_comments_moderation',
            array(
                'name' => 'libookin_comments_report_threshold',
                'default' => 3,
                'min' => 1,
                'max' => 10,
                'description' => __( 'Number of reports before a comment is automatically flagged for moderation.', 'libookin-comments' )
            )
        );

        add_settings_field(
            'libookin_comments_auto_approve',
            __( 'Auto-approve Comments', 'libookin-comments' ),
            array( $this, 'render_checkbox_field' ),
            'libookin_comments_settings',
            'libookin_comments_moderation',
            array(
                'name' => 'libookin_comments_auto_approve',
                'default' => true,
                'description' => __( 'Automatically approve new comments without manual review.', 'libookin-comments' )
            )
        );

        add_settings_field(
            'libookin_comments_notification_email',
            __( 'Notification Email', 'libookin-comments' ),
            array( $this, 'render_email_field' ),
            'libookin_comments_settings',
            'libookin_comments_moderation',
            array(
                'name' => 'libookin_comments_notification_email',
                'default' => get_option( 'admin_email' ),
                'description' => __( 'Email address to receive notifications for reported comments.', 'libookin-comments' )
            )
        );
    }

    /**
     * Render settings page
     */
    public function render_settings_page()
    {
        ?>
        <div class="wrap">
            <h1><?php esc_html_e( 'Libookin Comments Settings', 'libookin-comments' ); ?></h1>
            
            <div class="libookin-admin-header">
                <div class="libookin-admin-info">
                    <h2><?php esc_html_e( 'Enhanced WooCommerce Product Reviews', 'libookin-comments' ); ?></h2>
                    <p><?php esc_html_e( 'Configure voice comments, sentiment analysis, and moderation settings for your WooCommerce products.', 'libookin-comments' ); ?></p>
                </div>
            </div>

            <form method="post" action="options.php">
                <?php
                settings_fields( 'libookin_comments_settings' );
                do_settings_sections( 'libookin_comments_settings' );
                submit_button();
                ?>
            </form>
        </div>
        <?php
    }

    /**
     * Render general section
     */
    public function render_general_section()
    {
        echo '<p>' . esc_html__( 'Configure the basic functionality and display options for the comment system.', 'libookin-comments' ) . '</p>';
    }

    /**
     * Render limits section
     */
    public function render_limits_section()
    {
        echo '<p>' . esc_html__( 'Set limits and restrictions for user comments and recordings.', 'libookin-comments' ) . '</p>';
    }

    /**
     * Render features section
     */
    public function render_features_section()
    {
        echo '<p>' . esc_html__( 'Enable or disable specific features of the comment system.', 'libookin-comments' ) . '</p>';
    }

    /**
     * Render moderation section
     */
    public function render_moderation_section()
    {
        echo '<p>' . esc_html__( 'Configure comment moderation and reporting settings.', 'libookin-comments' ) . '</p>';
    }

    /**
     * Render number field
     */
    public function render_number_field( $args )
    {
        $name = $args['name'];
        $value = get_option( $name, $args['default'] );
        $min = isset( $args['min'] ) ? $args['min'] : 0;
        $max = isset( $args['max'] ) ? $args['max'] : 999;
        $description = isset( $args['description'] ) ? $args['description'] : '';

        ?>
        <input type="number" 
               name="<?php echo esc_attr( $name ); ?>" 
               value="<?php echo esc_attr( $value ); ?>"
               min="<?php echo esc_attr( $min ); ?>"
               max="<?php echo esc_attr( $max ); ?>"
               class="regular-text" />
        <?php if ( $description ): ?>
            <p class="description"><?php echo esc_html( $description ); ?></p>
        <?php endif; ?>
        <?php
    }

    /**
     * Render checkbox field
     */
    public function render_checkbox_field( $args )
    {
        $name = $args['name'];
        $value = get_option( $name, $args['default'] );
        $description = isset( $args['description'] ) ? $args['description'] : '';

        ?>
        <label>
            <input type="checkbox" 
                   name="<?php echo esc_attr( $name ); ?>" 
                   value="1" 
                   <?php checked( $value, 1 ); ?> />
            <?php echo esc_html( $description ); ?>
        </label>
        <?php
    }

    /**
     * Render email field
     */
    public function render_email_field( $args )
    {
        $name = $args['name'];
        $value = get_option( $name, $args['default'] );
        $description = isset( $args['description'] ) ? $args['description'] : '';

        ?>
        <input type="email" 
               name="<?php echo esc_attr( $name ); ?>" 
               value="<?php echo esc_attr( $value ); ?>"
               class="regular-text" />
        <?php if ( $description ): ?>
            <p class="description"><?php echo esc_html( $description ); ?></p>
        <?php endif; ?>
        <?php
    }

    /**
     * Enqueue admin assets
     */
    public function enqueue_admin_assets( $hook )
    {
        if ( 'woocommerce_page_libookin-comments-settings' !== $hook ) {
            return;
        }

        wp_enqueue_style(
            'libookin-admin',
            LIBOOKIN_COMMENTS_PLUGIN_URL . 'assets/css/admin.css',
            array(),
            LIBOOKIN_COMMENTS_VERSION
        );
    }
}
