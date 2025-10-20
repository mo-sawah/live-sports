<?php
/**
 * Team Profile Widget
 */

if (!defined('ABSPATH')) {
    exit;
}

class Live_Sports_Team_Profile_Widget extends WP_Widget {
    
    /**
     * Constructor
     */
    public function __construct() {
        parent::__construct(
            'live_sports_team_profile',
            __('Live Sports - Team Profile', 'live-sports'),
            array(
                'description' => __('Display detailed team information and profile', 'live-sports'),
                'classname' => 'live-sports-widget live-sports-team-profile-widget'
            )
        );
    }
    
    /**
     * Widget output
     */
    public function widget($args, $instance) {
        $title = !empty($instance['title']) ? $instance['title'] : '';
        $team_id = !empty($instance['team_id']) ? $instance['team_id'] : '';
        $team_name = !empty($instance['team_name']) ? $instance['team_name'] : '';
        $show_description = isset($instance['show_description']) ? (bool) $instance['show_description'] : true;
        $show_social = isset($instance['show_social']) ? (bool) $instance['show_social'] : false;
        
        echo $args['before_widget'];
        
        // Get team details
        $api = new Live_Sports_API_Handler();
        $team_data = null;
        
        // Try by team ID first
        if (!empty($team_id)) {
            $team_data = $api->get_team_details($team_id);
        } 
        // Try by team name search
        elseif (!empty($team_name)) {
            $search_results = $api->search_teams($team_name);
            if (!empty($search_results['teams'])) {
                $team_data = array('teams' => array($search_results['teams'][0]));
            }
        }
        
        ?>
        <div class="live-sports-team-profile">
            <?php if (isset($team_data['error']) || empty($team_data) || empty($team_data['teams'])): ?>
                <div class="live-sports-error">
                    <p><?php _e('Team not found. Please check team ID or name.', 'live-sports'); ?></p>
                </div>
            <?php else: 
                $team = $team_data['teams'][0];
                
                // Use custom title or team name
                $display_title = !empty($title) ? $title : $team['strTeam'];
                
                if (!empty($display_title)) {
                    echo $args['before_title'] . esc_html($display_title) . $args['after_title'];
                }
            ?>
                <div class="team-profile-header">
                    <?php if (!empty($team['strTeamBadge'])): ?>
                        <img src="<?php echo esc_url($api->get_image_preview($team['strTeamBadge'], 'medium')); ?>" 
                             alt="<?php echo esc_attr($team['strTeam']); ?>" 
                             class="team-profile-badge">
                    <?php endif; ?>
                    
                    <h3 class="team-profile-name"><?php echo esc_html($team['strTeam']); ?></h3>
                    
                    <?php if (!empty($team['strStadium'])): ?>
                        <div class="team-profile-stadium">
                            <span class="dashicons dashicons-location-alt"></span>
                            <?php echo esc_html($team['strStadium']); ?>
                        </div>
                    <?php endif; ?>
                </div>
                
                <div class="team-profile-info">
                    <?php if (!empty($team['strLeague'])): ?>
                        <div class="team-info-item">
                            <span class="info-label"><?php _e('League:', 'live-sports'); ?></span>
                            <span class="info-value"><?php echo esc_html($team['strLeague']); ?></span>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($team['intFormedYear'])): ?>
                        <div class="team-info-item">
                            <span class="info-label"><?php _e('Founded:', 'live-sports'); ?></span>
                            <span class="info-value"><?php echo esc_html($team['intFormedYear']); ?></span>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($team['strCountry'])): ?>
                        <div class="team-info-item">
                            <span class="info-label"><?php _e('Country:', 'live-sports'); ?></span>
                            <span class="info-value"><?php echo esc_html($team['strCountry']); ?></span>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($team['intStadiumCapacity'])): ?>
                        <div class="team-info-item">
                            <span class="info-label"><?php _e('Stadium Capacity:', 'live-sports'); ?></span>
                            <span class="info-value"><?php echo esc_html(number_format($team['intStadiumCapacity'])); ?></span>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($team['strManager'])): ?>
                        <div class="team-info-item">
                            <span class="info-label"><?php _e('Manager:', 'live-sports'); ?></span>
                            <span class="info-value"><?php echo esc_html($team['strManager']); ?></span>
                        </div>
                    <?php endif; ?>
                </div>
                
                <?php if ($show_description && !empty($team['strDescriptionEN'])): ?>
                    <div class="team-profile-description">
                        <h4><?php _e('About', 'live-sports'); ?></h4>
                        <p><?php echo esc_html(wp_trim_words($team['strDescriptionEN'], 50, '...')); ?></p>
                    </div>
                <?php endif; ?>
                
                <?php if ($show_social): ?>
                    <div class="team-profile-social">
                        <?php if (!empty($team['strWebsite'])): ?>
                            <a href="<?php echo esc_url($team['strWebsite']); ?>" target="_blank" rel="noopener" class="team-social-link">
                                <span class="dashicons dashicons-admin-site"></span>
                                <?php _e('Website', 'live-sports'); ?>
                            </a>
                        <?php endif; ?>
                        
                        <?php if (!empty($team['strFacebook'])): ?>
                            <a href="https://www.facebook.com/<?php echo esc_attr($team['strFacebook']); ?>" target="_blank" rel="noopener" class="team-social-link">
                                <span class="dashicons dashicons-facebook"></span>
                                <?php _e('Facebook', 'live-sports'); ?>
                            </a>
                        <?php endif; ?>
                        
                        <?php if (!empty($team['strTwitter'])): ?>
                            <a href="https://twitter.com/<?php echo esc_attr($team['strTwitter']); ?>" target="_blank" rel="noopener" class="team-social-link">
                                <span class="dashicons dashicons-twitter"></span>
                                <?php _e('Twitter', 'live-sports'); ?>
                            </a>
                        <?php endif; ?>
                        
                        <?php if (!empty($team['strInstagram'])): ?>
                            <a href="https://www.instagram.com/<?php echo esc_attr($team['strInstagram']); ?>" target="_blank" rel="noopener" class="team-social-link">
                                <span class="dashicons dashicons-instagram"></span>
                                <?php _e('Instagram', 'live-sports'); ?>
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
        <?php
        
        echo $args['after_widget'];
    }
    
    /**
     * Widget form
     */
    public function form($instance) {
        $title = isset($instance['title']) ? $instance['title'] : '';
        $team_id = isset($instance['team_id']) ? $instance['team_id'] : '';
        $team_name = isset($instance['team_name']) ? $instance['team_name'] : '';
        $show_description = isset($instance['show_description']) ? (bool) $instance['show_description'] : true;
        $show_social = isset($instance['show_social']) ? (bool) $instance['show_social'] : false;
        ?>
        <p>
            <label for="<?php echo $this->get_field_id('title'); ?>">
                <?php _e('Title (optional):', 'live-sports'); ?>
            </label>
            <input class="widefat" 
                   id="<?php echo $this->get_field_id('title'); ?>" 
                   name="<?php echo $this->get_field_name('title'); ?>" 
                   type="text" 
                   value="<?php echo esc_attr($title); ?>" 
                   placeholder="<?php esc_attr_e('Leave empty to use team name', 'live-sports'); ?>">
        </p>
        
        <p>
            <label for="<?php echo $this->get_field_id('team_id'); ?>">
                <?php _e('Team ID:', 'live-sports'); ?>
            </label>
            <input class="widefat" 
                   id="<?php echo $this->get_field_id('team_id'); ?>" 
                   name="<?php echo $this->get_field_name('team_id'); ?>" 
                   type="text" 
                   value="<?php echo esc_attr($team_id); ?>" 
                   placeholder="<?php esc_attr_e('e.g., 133602', 'live-sports'); ?>">
            <small><?php _e('Preferred method. Find team IDs on TheSportsDB.com', 'live-sports'); ?></small>
        </p>
        
        <p>
            <strong><?php _e('OR', 'live-sports'); ?></strong>
        </p>
        
        <p>
            <label for="<?php echo $this->get_field_id('team_name'); ?>">
                <?php _e('Team Name:', 'live-sports'); ?>
            </label>
            <input class="widefat" 
                   id="<?php echo $this->get_field_id('team_name'); ?>" 
                   name="<?php echo $this->get_field_name('team_name'); ?>" 
                   type="text" 
                   value="<?php echo esc_attr($team_name); ?>" 
                   placeholder="<?php esc_attr_e('e.g., Arsenal', 'live-sports'); ?>">
            <small><?php _e('Alternative method. Use exact team name.', 'live-sports'); ?></small>
        </p>
        
        <p>
            <input class="checkbox" 
                   type="checkbox" 
                   <?php checked($show_description); ?> 
                   id="<?php echo $this->get_field_id('show_description'); ?>" 
                   name="<?php echo $this->get_field_name('show_description'); ?>">
            <label for="<?php echo $this->get_field_id('show_description'); ?>">
                <?php _e('Show team description', 'live-sports'); ?>
            </label>
        </p>
        
        <p>
            <input class="checkbox" 
                   type="checkbox" 
                   <?php checked($show_social); ?> 
                   id="<?php echo $this->get_field_id('show_social'); ?>" 
                   name="<?php echo $this->get_field_name('show_social'); ?>">
            <label for="<?php echo $this->get_field_id('show_social'); ?>">
                <?php _e('Show social media links', 'live-sports'); ?>
            </label>
        </p>
        
        <p class="description">
            <?php _e('Note: Leave Team ID empty if using Team Name, and vice versa.', 'live-sports'); ?>
        </p>
        <?php
    }
    
    /**
     * Update widget
     */
    public function update($new_instance, $old_instance) {
        $instance = array();
        $instance['title'] = (!empty($new_instance['title'])) ? sanitize_text_field($new_instance['title']) : '';
        $instance['team_id'] = (!empty($new_instance['team_id'])) ? sanitize_text_field($new_instance['team_id']) : '';
        $instance['team_name'] = (!empty($new_instance['team_name'])) ? sanitize_text_field($new_instance['team_name']) : '';
        $instance['show_description'] = isset($new_instance['show_description']) ? (bool) $new_instance['show_description'] : false;
        $instance['show_social'] = isset($new_instance['show_social']) ? (bool) $new_instance['show_social'] : false;
        
        return $instance;
    }
}