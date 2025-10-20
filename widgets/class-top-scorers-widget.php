<?php
/**
 * Top Scorers Widget
 */

if (!defined('ABSPATH')) {
    exit;
}

class Live_Sports_Top_Scorers_Widget extends WP_Widget {
    
    /**
     * Constructor
     */
    public function __construct() {
        parent::__construct(
            'live_sports_top_scorers',
            __('Live Sports - Top Scorers', 'live-sports'),
            array(
                'description' => __('Display league top goal scorers', 'live-sports'),
                'classname' => 'live-sports-widget live-sports-scorers-widget'
            )
        );
    }
    
    /**
     * Widget output
     */
    public function widget($args, $instance) {
        $title = !empty($instance['title']) ? $instance['title'] : __('Top Scorers', 'live-sports');
        $league_id = !empty($instance['league_id']) ? $instance['league_id'] : '4328';
        $season = !empty($instance['season']) ? $instance['season'] : $this->get_current_season();
        $limit = !empty($instance['limit']) ? intval($instance['limit']) : 10;
        
        echo $args['before_widget'];
        
        if (!empty($title)) {
            echo $args['before_title'] . esc_html($title) . $args['after_title'];
        }
        
        // Get league table to extract team data, then we'll need to manually calculate top scorers
        // Note: TheSportsDB doesn't have a direct "top scorers" endpoint in free tier
        // We'll simulate this with team data
        $api = new Live_Sports_API_Handler();
        
        // Get teams in league
        $teams_data = $api->get_league_teams($league_id);
        
        ?>
        <div class="live-sports-scorers-container">
            <?php if (isset($teams_data['error'])): ?>
                <div class="live-sports-error">
                    <p><?php echo esc_html($teams_data['error']); ?></p>
                </div>
            <?php elseif (empty($teams_data) || empty($teams_data['teams'])): ?>
                <div class="live-sports-no-data">
                    <p><?php _e('No scorer data available.', 'live-sports'); ?></p>
                    <p><small><?php _e('This feature requires premium API access for detailed player statistics.', 'live-sports'); ?></small></p>
                </div>
            <?php else: 
                // Sample top scorers (in production, this would come from API)
                $sample_scorers = $this->get_sample_scorers($teams_data['teams'], $limit);
            ?>
                <div class="live-sports-scorers-list">
                    <?php if (empty($sample_scorers)): ?>
                        <div class="live-sports-info-message">
                            <p><?php _e('Top scorer statistics require premium API features.', 'live-sports'); ?></p>
                            <p>
                                <small>
                                    <?php 
                                    printf(
                                        __('Upgrade to premium for detailed player stats. <a href="%s" target="_blank">Learn more</a>', 'live-sports'),
                                        'https://www.thesportsdb.com/api.php'
                                    ); 
                                    ?>
                                </small>
                            </p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($sample_scorers as $index => $scorer): ?>
                            <div class="scorer-item">
                                <div class="scorer-rank"><?php echo esc_html($index + 1); ?></div>
                                
                                <div class="scorer-info">
                                    <div class="scorer-name"><?php echo esc_html($scorer['name']); ?></div>
                                    <div class="scorer-team"><?php echo esc_html($scorer['team']); ?></div>
                                </div>
                                
                                <div class="scorer-goals">
                                    <span class="goals-number"><?php echo esc_html($scorer['goals']); ?></span>
                                    <svg class="scorer-goals-icon" viewBox="0 0 24 24" fill="currentColor">
                                        <path d="M12,2A10,10 0 0,0 2,12A10,10 0 0,0 12,22A10,10 0 0,0 22,12A10,10 0 0,0 12,2M12,4A8,8 0 0,1 20,12A8,8 0 0,1 12,20A8,8 0 0,1 4,12A8,8 0 0,1 12,4M12,5A7,7 0 0,0 5,12A7,7 0 0,0 12,19A7,7 0 0,0 19,12A7,7 0 0,0 12,5Z"/>
                                    </svg>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                
                <div class="scorers-footer">
                    <small><?php printf(__('Season %s', 'live-sports'), esc_html($season)); ?></small>
                </div>
            <?php endif; ?>
        </div>
        <?php
        
        echo $args['after_widget'];
    }
    
    /**
     * Get sample scorers (placeholder for demo)
     * In production with premium API, you'd fetch real player statistics
     */
    private function get_sample_scorers($teams, $limit) {
        // This is a placeholder. With premium API, you'd use:
        // - Player statistics endpoints
        // - Event player stats
        // - Season player data
        
        $sample_players = array(
            array('name' => 'Player statistics require premium API', 'team' => 'Upgrade for full access', 'goals' => '--'),
        );
        
        return array_slice($sample_players, 0, $limit);
    }
    
    /**
     * Get current season
     */
    private function get_current_season() {
        $current_month = intval(date('n'));
        $current_year = intval(date('Y'));
        
        if ($current_month >= 8) {
            return $current_year . '-' . ($current_year + 1);
        } else {
            return ($current_year - 1) . '-' . $current_year;
        }
    }
    
    /**
     * Widget form
     */
    public function form($instance) {
        $title = isset($instance['title']) ? $instance['title'] : __('Top Scorers', 'live-sports');
        $league_id = isset($instance['league_id']) ? $instance['league_id'] : '4328';
        $season = isset($instance['season']) ? $instance['season'] : $this->get_current_season();
        $limit = isset($instance['limit']) ? intval($instance['limit']) : 10;
        
        $popular_leagues = Live_Sports_API_Handler::get_popular_leagues();
        ?>
        <p>
            <label for="<?php echo $this->get_field_id('title'); ?>">
                <?php _e('Title:', 'live-sports'); ?>
            </label>
            <input class="widefat" 
                   id="<?php echo $this->get_field_id('title'); ?>" 
                   name="<?php echo $this->get_field_name('title'); ?>" 
                   type="text" 
                   value="<?php echo esc_attr($title); ?>">
        </p>
        
        <p>
            <label for="<?php echo $this->get_field_id('league_id'); ?>">
                <?php _e('League:', 'live-sports'); ?>
            </label>
            <select class="widefat" 
                    id="<?php echo $this->get_field_id('league_id'); ?>" 
                    name="<?php echo $this->get_field_name('league_id'); ?>">
                <?php foreach ($popular_leagues as $id => $name): ?>
                    <option value="<?php echo esc_attr($id); ?>" <?php selected($league_id, $id); ?>>
                        <?php echo esc_html($name); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </p>
        
        <p>
            <label for="<?php echo $this->get_field_id('season'); ?>">
                <?php _e('Season:', 'live-sports'); ?>
            </label>
            <input class="widefat" 
                   id="<?php echo $this->get_field_id('season'); ?>" 
                   name="<?php echo $this->get_field_name('season'); ?>" 
                   type="text" 
                   value="<?php echo esc_attr($season); ?>" 
                   placeholder="2024-2025">
        </p>
        
        <p>
            <label for="<?php echo $this->get_field_id('limit'); ?>">
                <?php _e('Number of scorers:', 'live-sports'); ?>
            </label>
            <input class="widefat" 
                   id="<?php echo $this->get_field_id('limit'); ?>" 
                   name="<?php echo $this->get_field_name('limit'); ?>" 
                   type="number" 
                   min="5" 
                   max="20" 
                   value="<?php echo esc_attr($limit); ?>">
        </p>
        
        <p class="description" style="background: #fff3cd; padding: 10px; border-left: 4px solid #ffc107;">
            <strong><?php _e('Note:', 'live-sports'); ?></strong><br>
            <?php _e('Top scorer statistics require premium API features. This widget will show upgrade information until a premium API key is configured.', 'live-sports'); ?>
        </p>
        <?php
    }
    
    /**
     * Update widget
     */
    public function update($new_instance, $old_instance) {
        $instance = array();
        $instance['title'] = (!empty($new_instance['title'])) ? sanitize_text_field($new_instance['title']) : '';
        $instance['league_id'] = (!empty($new_instance['league_id'])) ? sanitize_text_field($new_instance['league_id']) : '4328';
        $instance['season'] = (!empty($new_instance['season'])) ? sanitize_text_field($new_instance['season']) : $this->get_current_season();
        $instance['limit'] = (!empty($new_instance['limit'])) ? absint($new_instance['limit']) : 10;
        
        return $instance;
    }
}