<?php
/**
 * Plugin Name: Live Sports
 * Plugin URI: https://sawahsolutions.com
 * Description: Comprehensive sports widgets powered by TheSportsDB API - Live scores, standings, fixtures, player stats and more for NFL, NBA, MLB, NHL, Soccer and other sports.
 * Version: 1.0.0
 * Author: Mohamed Sawah
 * Author URI: https://sawahsolutions.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: live-sports
 * Domain Path: /languages
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('LIVE_SPORTS_VERSION', '1.0.0');
define('LIVE_SPORTS_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('LIVE_SPORTS_PLUGIN_URL', plugin_dir_url(__FILE__));
define('LIVE_SPORTS_PLUGIN_BASENAME', plugin_basename(__FILE__));

/**
 * Main Live Sports Plugin Class
 */
class Live_Sports_Plugin {
    
    /**
     * Instance of this class
     */
    private static $instance = null;
    
    /**
     * Get instance
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Constructor
     */
    private function __construct() {
        $this->load_dependencies();
        $this->init_hooks();
    }
    
    /**
     * Load required dependencies
     */
    private function load_dependencies() {
        // Load API handler
        require_once LIVE_SPORTS_PLUGIN_DIR . 'includes/class-api-handler.php';
        
        // Load admin settings
        require_once LIVE_SPORTS_PLUGIN_DIR . 'admin/class-settings.php';
        
        // Load widgets
        require_once LIVE_SPORTS_PLUGIN_DIR . 'widgets/class-live-scores-widget.php';
        require_once LIVE_SPORTS_PLUGIN_DIR . 'widgets/class-standings-widget.php';
        require_once LIVE_SPORTS_PLUGIN_DIR . 'widgets/class-fixtures-widget.php';
        require_once LIVE_SPORTS_PLUGIN_DIR . 'widgets/class-team-profile-widget.php';
        require_once LIVE_SPORTS_PLUGIN_DIR . 'widgets/class-top-scorers-widget.php';
        
        // Load shortcodes
        require_once LIVE_SPORTS_PLUGIN_DIR . 'includes/class-shortcodes.php';
    }
    
    /**
     * Initialize hooks
     */
    private function init_hooks() {
        // Activation and deactivation hooks
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));
        
        // Enqueue scripts and styles
        add_action('wp_enqueue_scripts', array($this, 'enqueue_frontend_assets'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_assets'));
        
        // Register widgets
        add_action('widgets_init', array($this, 'register_widgets'));
        
        // Add settings link on plugins page
        add_filter('plugin_action_links_' . LIVE_SPORTS_PLUGIN_BASENAME, array($this, 'add_action_links'));
        
        // Load text domain for translations
        add_action('plugins_loaded', array($this, 'load_textdomain'));
    }
    
    /**
     * Plugin activation
     */
    public function activate() {
        // Set default options
        $default_options = array(
            'api_key' => '',
            'cache_duration' => 120, // 2 minutes for premium live scores
            'default_sport' => 'Soccer',
        );
        
        if (!get_option('live_sports_settings')) {
            add_option('live_sports_settings', $default_options);
        }
        
        flush_rewrite_rules();
    }
    
    /**
     * Plugin deactivation
     */
    public function deactivate() {
        // Clean up transients
        global $wpdb;
        $wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_live_sports_%'");
        $wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_timeout_live_sports_%'");
        
        flush_rewrite_rules();
    }
    
    /**
     * Enqueue frontend assets
     */
    public function enqueue_frontend_assets() {
        // Enqueue CSS
        wp_enqueue_style(
            'live-sports-style',
            LIVE_SPORTS_PLUGIN_URL . 'assets/css/live-sports.css',
            array(),
            LIVE_SPORTS_VERSION
        );
        
        // Enqueue JavaScript
        wp_enqueue_script(
            'live-sports-script',
            LIVE_SPORTS_PLUGIN_URL . 'assets/js/live-sports.js',
            array('jquery'),
            LIVE_SPORTS_VERSION,
            true
        );
        
        // Localize script with AJAX URL and nonce
        wp_localize_script('live-sports-script', 'liveSportsAjax', array(
            'ajaxurl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('live_sports_nonce'),
            'refreshInterval' => 120000 // 2 minutes in milliseconds
        ));
    }
    
    /**
     * Enqueue admin assets
     */
    public function enqueue_admin_assets($hook) {
        // Only load on plugin settings page
        if ('settings_page_live-sports-settings' !== $hook) {
            return;
        }
        
        wp_enqueue_style(
            'live-sports-admin-style',
            LIVE_SPORTS_PLUGIN_URL . 'assets/css/admin-style.css',
            array(),
            LIVE_SPORTS_VERSION
        );
    }
    
    /**
     * Register widgets
     */
    public function register_widgets() {
        register_widget('Live_Sports_Live_Scores_Widget');
        register_widget('Live_Sports_Standings_Widget');
        register_widget('Live_Sports_Fixtures_Widget');
        register_widget('Live_Sports_Team_Profile_Widget');
        register_widget('Live_Sports_Top_Scorers_Widget');
    }
    
    /**
     * Add action links on plugins page
     */
    public function add_action_links($links) {
        $settings_link = '<a href="' . admin_url('options-general.php?page=live-sports-settings') . '">' . __('Settings', 'live-sports') . '</a>';
        array_unshift($links, $settings_link);
        return $links;
    }
    
    /**
     * Load text domain for translations
     */
    public function load_textdomain() {
        load_plugin_textdomain(
            'live-sports',
            false,
            dirname(LIVE_SPORTS_PLUGIN_BASENAME) . '/languages'
        );
    }
}

/**
 * Initialize the plugin
 */
function live_sports_init() {
    return Live_Sports_Plugin::get_instance();
}

// Start the plugin
live_sports_init();