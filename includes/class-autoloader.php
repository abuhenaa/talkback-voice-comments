<?php
/**
 * Custom autoloader for the plugin
 *
 * @package Libookin_Comments
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class Autoloader
 */
class Libookin_Comments_Autoloader {
    /**
     * Path to the includes directory
     *
     * @var string
     */
    private $include_path = '';

    /**
     * The Constructor
     */
    public function __construct() {
        if ( function_exists( '__autoload' ) ) {
            spl_autoload_register( '__autoload' );
        }

        spl_autoload_register( array( $this, 'autoload' ) );

        $this->include_path = untrailingslashit( plugin_dir_path( LIBOOKIN_COMMENTS_PLUGIN_FILE ) ) . '/includes/';
    }

    /**
     * Take a class name and turn it into a file name
     *
     * @param string $class Class name.
     * @return string
     */
    private function get_file_name_from_class( $class ) {
        return 'class-' . str_replace( '_', '-', strtolower( $class ) ) . '.php';
    }

    /**
     * Include a class file
     *
     * @param string $path File path.
     * @return bool Successful or not
     */
    private function load_file( $path ) {
        if ( $path && is_readable( $path ) ) {
            include_once $path;
            return true;
        }
        return false;
    }

    /**
     * Auto-load plugin classes on demand
     *
     * @param string $class Class name.
     */
    public function autoload( $class ) {
        $class = strtolower( $class );

        if ( 0 !== strpos( $class, 'libookin_comments_' ) ) {
            return;
        }

        $file = $this->get_file_name_from_class( $class );
        $path = $this->include_path;

        // Look in classes/abstracts directory first.
        if ( strpos( $class, 'abstract_' ) === 0 ) {
            $path .= 'abstracts/';
        } elseif ( strpos( $class, 'trait_' ) === 0 ) {
            $path .= 'traits/';
        }

        if ( ! $this->load_file( $path . $file ) ) {
            // Try loading from subdirectories.
            $dirs = array( 'components', 'admin', 'frontend' );
            foreach ( $dirs as $dir ) {
                if ( $this->load_file( $path . $dir . '/' . $file ) ) {
                    break;
                }
            }
        }
    }
}
