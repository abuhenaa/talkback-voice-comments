<?php
/**
 * Admin Settings Component
 *
 * @package TalkBack_Voice_Comments
 */

if ( !defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Admin Settings Component
 */
class TVCW_Admin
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
            __( 'TalkBack Voice Comments Settings', 'tvc' ),
            __( 'Voice Comments', 'tvc' ),
            'manage_woocommerce',
            'tvcw-settings',
            array( $this, 'render_settings_page' )
        );
    }

    /**
     * Initialize settings
     */
    public function init_settings()
    {
        // Register settings
        register_setting( 'tvcw_settings', 'tvcw_comments_max_voice_duration' );
        register_setting( 'tvcw_settings', 'tvcw_comments_max_words' );
        register_setting( 'tvcw_settings', 'tvcw_comments_report_threshold' );
        register_setting( 'tvcw_settings', 'tvcw_comments_reviews_per_page' );
        register_setting( 'tvcw_settings', 'tvcw_comments_enable_voice_comments' );
        register_setting( 'tvcw_settings', 'tvcw_comments_enable_rating' );
        register_setting( 'tvcw_settings', 'tvcw_comments_enable_reporting' );
        register_setting( 'tvcw_settings', 'tvcw_comments_enable_external_links' );
        register_setting( 'tvcw_settings', 'tvcw_comments_require_purchase' );
        register_setting( 'tvcw_settings', 'tvcw_comments_auto_approve' );
        register_setting( 'tvcw_settings', 'tvcw_comments_notification_email' );

        // Add settings sections
        add_settings_section(
            'tvcw_general',
            __( 'General Settings', 'tvc' ),
            array( $this, 'render_general_section' ),
            'tvcw_settings'
        );

        add_settings_section(
            'tvcw_limits',
            __( 'Limits & Restrictions', 'tvc' ),
            array( $this, 'render_limits_section' ),
            'tvcw_settings'
        );

        add_settings_section(
            'tvcw_features',
            __( 'Feature Settings', 'tvc' ),
            array( $this, 'render_features_section' ),
            'tvcw_settings'
        );

        add_settings_section(
            'tvcw_moderation',
            __( 'Moderation Settings', 'tvc' ),
            array( $this, 'render_moderation_section' ),
            'tvcw_settings'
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
            'tvcw_comments_reviews_per_page',
            __( 'Reviews per Page', 'tvc' ),
            array( $this, 'render_number_field' ),
            'tvcw_settings',
            'tvcw_general',
            array(
                'name' => 'tvcw_comments_reviews_per_page',
                'default' => 5,
                'min' => 1,
                'max' => 50,
            )
        );

        add_settings_field(
            'tvcw_comments_notification_email',
            __( 'Notification Email', 'tvc' ),
            array( $this, 'render_email_field' ),
            'tvcw_settings',
            'tvcw_general',
            array(
                'name' => 'tvcw_comments_notification_email',
                'default' => get_option( 'admin_email' ),
            )
        );

        // Limits & Restrictions
        add_settings_field(
            'tvcw_comments_max_voice_duration',
            __( 'Maximum Voice Duration (seconds)', 'tvc' ),
            array( $this, 'render_number_field' ),
            'tvcw_settings',
            'tvcw_limits',
            array(
                'name' => 'tvcw_comments_max_voice_duration',
                'default' => 60,
                'min' => 10,
                'max' => 300,
            )
        );

        add_settings_field(
            'tvcw_comments_max_words',
            __( 'Maximum Words per Comment', 'tvc' ),
            array( $this, 'render_number_field' ),
            'tvcw_settings',
            'tvcw_limits',
            array(
                'name' => 'tvcw_comments_max_words',
                'default' => 200,
                'min' => 50,
                'max' => 1000,
            )
        );

        add_settings_field(
            'tvcw_comments_require_purchase',
            __( 'Require Purchase for Reviews', 'tvc' ),
            array( $this, 'render_checkbox_field' ),
            'tvcw_settings',
            'tvcw_limits',
            array(
                'name' => 'tvcw_comments_require_purchase',
                'default' => true,
            )
        );

        // Feature Settings
        add_settings_field(
            'tvcw_comments_enable_voice_comments',
            __( 'Enable Voice Comments', 'tvc' ),
            array( $this, 'render_checkbox_field' ),
            'tvcw_settings',
            'tvcw_features',
            array(
                'name' => 'tvcw_comments_enable_voice_comments',
                'default' => true,
            )
        );

        add_settings_field(
            'tvcw_comments_enable_rating',
            __( 'Enable Comment Rating', 'tvc' ),
            array( $this, 'render_checkbox_field' ),
            'tvcw_settings',
            'tvcw_features',
            array(
                'name' => 'tvcw_comments_enable_rating',
                'default' => true,
            )
        );

        add_settings_field(
            'tvcw_comments_enable_reporting',
            __( 'Enable Comment Reporting', 'tvc' ),
            array( $this, 'render_checkbox_field' ),
            'tvcw_settings',
            'tvcw_features',
            array(
                'name' => 'tvcw_comments_enable_reporting',
                'default' => true,
            )
        );

        add_settings_field(
            'tvcw_comments_enable_external_links',
            __( 'Enable External Links', 'tvc' ),
            array( $this, 'render_checkbox_field' ),
            'tvcw_settings',
            'tvcw_features',
            array(
                'name' => 'tvcw_comments_enable_external_links',
                'default' => true,
            )
        );

        // Moderation Settings
        add_settings_field(
            'tvcw_comments_auto_approve',
            __( 'Auto-approve Comments', 'tvc' ),
            array( $this, 'render_checkbox_field' ),
            'tvcw_settings',
            'tvcw_moderation',
            array(
                'name' => 'tvcw_comments_auto_approve',
                'default' => false,
            )
        );

        add_settings_field(
            'tvcw_comments_report_threshold',
            __( 'Report Threshold', 'tvc' ),
            array( $this, 'render_number_field' ),
            'tvcw_settings',
            'tvcw_moderation',
            array(
                'name' => 'tvcw_comments_report_threshold',
                'default' => 3,
                'min' => 1,
                'max' => 10,
                'description' => __( 'Number of reports before comment is flagged for review', 'tvc' ),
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
            <h1><?php esc_html_e( 'TalkBack Voice Comments Settings', 'tvc' ); ?></h1>
            <form method="post" action="options.php">
                <?php
                settings_fields( 'tvcw_settings' );
                do_settings_sections( 'tvcw_settings' );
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
        echo '<p>' . esc_html__( 'Configure general settings for the voice comments system.', 'tvc' ) . '</p>';
    }

    /**
     * Render limits section
     */
    public function render_limits_section()
    {
        echo '<p>' . esc_html__( 'Set limits and restrictions for voice comments and reviews.', 'tvc' ) . '</p>';
    }

    /**
     * Render features section
     */
    public function render_features_section()
    {
        echo '<p>' . esc_html__( 'Enable or disable specific features of the voice comments system.', 'tvc' ) . '</p>';
    }

    /**
     * Render moderation section
     */
    public function render_moderation_section()
    {
        echo '<p>' . esc_html__( 'Configure moderation settings for comments and reviews.', 'tvc' ) . '</p>';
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
        <?php if ( $description ) : ?>
            <p class="description"><?php echo esc_html( $description ); ?></p>
        <?php endif; ?>
        <?php
    }

    /**
     * Render email field
     */
    public function render_email_field( $args )
    {
        $name = $args['name'];
        $value = get_option( $name, $args['default'] );
        ?>
        <input type="email" 
               name="<?php echo esc_attr( $name ); ?>" 
               value="<?php echo esc_attr( $value ); ?>" 
               class="regular-text" />
        <?php
    }

    /**
     * Render checkbox field
     */
    public function render_checkbox_field( $args )
    {
        $name = $args['name'];
        $value = get_option( $name, $args['default'] );
        ?>
        <input type="checkbox" 
               name="<?php echo esc_attr( $name ); ?>" 
               value="1" 
               <?php checked( $value, 1 ); ?> />
        <?php
    }

    /**
     * Enqueue admin assets
     */
    public function enqueue_admin_assets( $hook )
    {
        if ( 'woocommerce_page_tvcw-settings' !== $hook ) {
            return;
        }

        wp_enqueue_style(
            'tvcw-admin',
            TVC_PLUGIN_URL . 'assets/css/admin.css',
            array(),
            TVC_VERSION
        );
    }
}
