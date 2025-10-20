<?php
/**
 * Admin Settings Page
 */

if (!defined('ABSPATH')) {
    exit;
}

class Live_Sports_Admin_Settings {
    
    /**
     * Constructor
     */
    public function __construct() {
        add_action('admin_menu', array($this, 'add_settings_page'));
        add_action('admin_init', array($this, 'register_settings'));
    }
    
    /**
     * Add settings page to WordPress admin
     */
    public function add_settings_page() {
        add_options_page(
            __('Live Sports Settings', 'live-sports'),
            __('Live Sports', 'live-sports'),
            'manage_options',
            'live-sports-settings',
            array($this, 'render_settings_page')
        );
    }
    
    /**
     * Register settings
     */
    public function register_settings() {
        register_setting(
            'live_sports_settings_group',
            'live_sports_settings',
            array($this, 'sanitize_settings')
        );
        
        // General Settings Section
        add_settings_section(
            'live_sports_general_section',
            __('General Settings', 'live-sports'),
            array($this, 'general_section_callback'),
            'live-sports-settings'
        );
        
        // API Key field
        add_settings_field(
            'api_key',
            __('TheSportsDB API Key', 'live-sports'),
            array($this, 'api_key_callback'),
            'live-sports-settings',
            'live_sports_general_section'
        );
        
        // Cache Duration field
        add_settings_field(
            'cache_duration',
            __('Cache Duration (seconds)', 'live-sports'),
            array($this, 'cache_duration_callback'),
            'live-sports-settings',
            'live_sports_general_section'
        );
        
        // Default Sport field
        add_settings_field(
            'default_sport',
            __('Default Sport', 'live-sports'),
            array($this, 'default_sport_callback'),
            'live-sports-settings',
            'live_sports_general_section'
        );
    }
    
    /**
     * Sanitize settings
     */
    public function sanitize_settings($input) {
        $sanitized = array();
        
        if (isset($input['api_key'])) {
            $sanitized['api_key'] = sanitize_text_field($input['api_key']);
        }
        
        if (isset($input['cache_duration'])) {
            $sanitized['cache_duration'] = absint($input['cache_duration']);
        }
        
        if (isset($input['default_sport'])) {
            $sanitized['default_sport'] = sanitize_text_field($input['default_sport']);
        }
        
        return $sanitized;
    }
    
    /**
     * General section callback
     */
    public function general_section_callback() {
        echo '<p>' . __('Configure your Live Sports plugin settings below.', 'live-sports') . '</p>';
    }
    
    /**
     * API Key field callback
     */
    public function api_key_callback() {
        $settings = get_option('live_sports_settings', array());
        $api_key = isset($settings['api_key']) ? $settings['api_key'] : '';
        ?>
        <input type="text" 
               name="live_sports_settings[api_key]" 
               value="<?php echo esc_attr($api_key); ?>" 
               class="regular-text" 
               placeholder="<?php esc_attr_e('Enter your API key or leave empty for test key', 'live-sports'); ?>">
        <p class="description">
            <?php 
            printf(
                __('Get your premium API key from <a href="%s" target="_blank">TheSportsDB</a> for $9/month. Leave empty to use free test key (limited features).', 'live-sports'),
                'https://www.thesportsdb.com/api.php'
            ); 
            ?>
        </p>
        <?php
    }
    
    /**
     * Cache Duration field callback
     */
    public function cache_duration_callback() {
        $settings = get_option('live_sports_settings', array());
        $cache_duration = isset($settings['cache_duration']) ? $settings['cache_duration'] : 120;
        ?>
        <input type="number" 
               name="live_sports_settings[cache_duration]" 
               value="<?php echo esc_attr($cache_duration); ?>" 
               min="60" 
               max="3600" 
               step="60">
        <p class="description">
            <?php _e('How long to cache API responses (60-3600 seconds). Premium users get 2-minute live scores, so 120 seconds recommended.', 'live-sports'); ?>
        </p>
        <?php
    }
    
    /**
     * Default Sport field callback
     */
    public function default_sport_callback() {
        $settings = get_option('live_sports_settings', array());
        $default_sport = isset($settings['default_sport']) ? $settings['default_sport'] : 'Soccer';
        
        $sports = array(
            'Soccer' => __('Soccer/Football', 'live-sports'),
            'Basketball' => __('Basketball (NBA)', 'live-sports'),
            'AmericanFootball' => __('American Football (NFL)', 'live-sports'),
            'Baseball' => __('Baseball (MLB)', 'live-sports'),
            'IceHockey' => __('Ice Hockey (NHL)', 'live-sports'),
            'Tennis' => __('Tennis', 'live-sports'),
            'Rugby' => __('Rugby', 'live-sports'),
        );
        ?>
        <select name="live_sports_settings[default_sport]">
            <?php foreach ($sports as $value => $label) : ?>
                <option value="<?php echo esc_attr($value); ?>" <?php selected($default_sport, $value); ?>>
                    <?php echo esc_html($label); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <p class="description">
            <?php _e('Default sport for widgets when not specified.', 'live-sports'); ?>
        </p>
        <?php
    }
    
    /**
     * Render settings page
     */
    public function render_settings_page() {
        if (!current_user_can('manage_options')) {
            return;
        }
        
        // Check if settings saved
        if (isset($_GET['settings-updated'])) {
            add_settings_error(
                'live_sports_messages',
                'live_sports_message',
                __('Settings Saved', 'live-sports'),
                'updated'
            );
        }
        
        // Show error/update messages
        settings_errors('live_sports_messages');
        ?>
        <div class="wrap">
            <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
            
            <div class="live-sports-admin-header">
                <p><?php _e('Welcome to Live Sports! Configure your settings below to get started.', 'live-sports'); ?></p>
            </div>
            
            <div class="live-sports-admin-content">
                <div class="live-sports-main-settings">
                    <form action="options.php" method="post">
                        <?php
                        settings_fields('live_sports_settings_group');
                        do_settings_sections('live-sports-settings');
                        submit_button(__('Save Settings', 'live-sports'));
                        ?>
                    </form>
                </div>
                
                <div class="live-sports-sidebar">
                    <div class="live-sports-info-box">
                        <h3><?php _e('Available Widgets', 'live-sports'); ?></h3>
                        <ul>
                            <li><strong><?php _e('Live Scores Widget', 'live-sports'); ?></strong> - <?php _e('Real-time scores with 2-min updates', 'live-sports'); ?></li>
                            <li><strong><?php _e('Standings Widget', 'live-sports'); ?></strong> - <?php _e('League tables and rankings', 'live-sports'); ?></li>
                            <li><strong><?php _e('Fixtures Widget', 'live-sports'); ?></strong> - <?php _e('Upcoming matches schedule', 'live-sports'); ?></li>
                            <li><strong><?php _e('Team Profile Widget', 'live-sports'); ?></strong> - <?php _e('Team info with badges and stats', 'live-sports'); ?></li>
                            <li><strong><?php _e('Top Scorers Widget', 'live-sports'); ?></strong> - <?php _e('League top scorers list', 'live-sports'); ?></li>
                        </ul>
                        <p>
                            <a href="<?php echo admin_url('widgets.php'); ?>" class="button button-secondary">
                                <?php _e('Go to Widgets', 'live-sports'); ?>
                            </a>
                        </p>
                    </div>
                    
                    <div class="live-sports-info-box">
                        <h3><?php _e('Using Shortcodes', 'live-sports'); ?></h3>
                        <p><?php _e('You can also use shortcodes in posts and pages:', 'live-sports'); ?></p>
                        <code>[live_sports_scores league="4328"]</code><br>
                        <code>[live_sports_standings league="4328"]</code><br>
                        <code>[live_sports_fixtures league="4328"]</code>
                    </div>
                    
                    <div class="live-sports-info-box">
                        <h3><?php _e('Popular League IDs', 'live-sports'); ?></h3>
                        <ul style="font-size: 13px;">
                            <li><strong>4328</strong> - Premier League</li>
                            <li><strong>4335</strong> - La Liga</li>
                            <li><strong>4332</strong> - Serie A</li>
                            <li><strong>4331</strong> - Bundesliga</li>
                            <li><strong>4334</strong> - Ligue 1</li>
                            <li><strong>4480</strong> - Champions League</li>
                            <li><strong>4391</strong> - NFL</li>
                            <li><strong>4387</strong> - NBA</li>
                            <li><strong>4424</strong> - MLB</li>
                            <li><strong>4380</strong> - NHL</li>
                        </ul>
                    </div>
                    
                    <div class="live-sports-info-box">
                        <h3><?php _e('Need Help?', 'live-sports'); ?></h3>
                        <p>
                            <a href="https://www.thesportsdb.com/documentation" target="_blank">
                                <?php _e('API Documentation', 'live-sports'); ?>
                            </a>
                        </p>
                        <p>
                            <a href="https://sawahsolutions.com" target="_blank">
                                <?php _e('Support & More Plugins', 'live-sports'); ?>
                            </a>
                        </p>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }
}

// Initialize admin settings
new Live_Sports_Admin_Settings();