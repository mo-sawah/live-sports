<?php
/**
 * Live Scores Widget
 */

if (!defined('ABSPATH')) {
    exit;
}

class Live_Sports_Live_Scores_Widget extends WP_Widget {
    
    /**
     * Constructor
     */
    public function __construct() {
        parent::__construct(
            'live_sports_live_scores',
            __('Live Sports - Live Scores', 'live-sports'),
            array(
                'description' => __('Display live scores with real-time updates', 'live-sports'),
                'classname' => 'live-sports-widget live-sports-scores-widget'
            )
        );
    }
    
    /**
     * Widget output
     */
    public function widget($args, $instance) {
        $title = !empty($instance['title']) ? $instance['title'] : __('Live Scores', 'live-sports');
        $sport = !empty($instance['sport']) ? $instance['sport'] : 'Soccer';
        $auto_refresh = isset($instance['auto_refresh']) ? (bool) $instance['auto_refresh'] : true;
        
        echo $args['before_widget'];
        
        if (!empty($title)) {
            echo $args['before_title'] . esc_html($title) . $args['after_title'];
        }
        
        // Get live scores
        $api = new Live_Sports_API_Handler();
        $scores = $api->get_live_scores($sport);
        
        ?>
        <div class="live-sports-scores-container" 
             data-sport="<?php echo esc_attr($sport); ?>" 
             data-auto-refresh="<?php echo $auto_refresh ? '1' : '0'; ?>">
            
            <?php if (isset($scores['error'])): ?>
                <div class="live-sports-error">
                    <p>
                        <span class="dashicons dashicons-info"></span>
                        <?php 
                        if ($scores['error'] === 'Live scores require premium API key') {
                            printf(
                                __('Live scores require a premium API key. <a href="%s">Get one for $9/month</a> or <a href="%s">configure it here</a>.', 'live-sports'),
                                'https://www.thesportsdb.com/api.php',
                                admin_url('options-general.php?page=live-sports-settings')
                            );
                        } else {
                            echo esc_html($scores['error']);
                        }
                        ?>
                    </p>
                </div>
            <?php elseif (empty($scores) || !isset($scores['events'])): ?>
                <div class="live-sports-no-matches">
                    <p><?php _e('No live matches at the moment.', 'live-sports'); ?></p>
                </div>
            <?php else: ?>
                <div class="live-sports-matches-list">
                    <?php foreach ($scores['events'] as $match): ?>
                        <div class="live-sports-match-item <?php echo esc_attr($this->get_match_status_class($match)); ?>">
                            <div class="match-header">
                                <span class="match-league"><?php echo esc_html($match['strLeague']); ?></span>
                                <?php if (!empty($match['strProgress'])): ?>
                                    <span class="match-time live-indicator">
                                        <span class="live-dot"></span>
                                        <?php echo esc_html($match['strProgress']); ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                            
                            <div class="match-teams">
                                <div class="team home-team">
                                    <?php if (!empty($match['strHomeTeamBadge'])): ?>
                                        <img src="<?php echo esc_url($api->get_image_preview($match['strHomeTeamBadge'], 'tiny')); ?>" 
                                             alt="<?php echo esc_attr($match['strHomeTeam']); ?>" 
                                             class="team-badge">
                                    <?php endif; ?>
                                    <span class="team-name"><?php echo esc_html($match['strHomeTeam']); ?></span>
                                </div>
                                
                                <div class="match-score">
                                    <span class="score-home"><?php echo esc_html($match['intHomeScore'] ?? '-'); ?></span>
                                    <span class="score-separator">:</span>
                                    <span class="score-away"><?php echo esc_html($match['intAwayScore'] ?? '-'); ?></span>
                                </div>
                                
                                <div class="team away-team">
                                    <span class="team-name"><?php echo esc_html($match['strAwayTeam']); ?></span>
                                    <?php if (!empty($match['strAwayTeamBadge'])): ?>
                                        <img src="<?php echo esc_url($api->get_image_preview($match['strAwayTeamBadge'], 'tiny')); ?>" 
                                             alt="<?php echo esc_attr($match['strAwayTeam']); ?>" 
                                             class="team-badge">
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <?php if ($auto_refresh): ?>
                    <div class="live-sports-refresh-info">
                        <small><?php _e('Auto-refreshes every 2 minutes', 'live-sports'); ?></small>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
        <?php
        
        echo $args['after_widget'];
    }
    
    /**
     * Get match status class
     */
    private function get_match_status_class($match) {
        $status = isset($match['strStatus']) ? strtoupper($match['strStatus']) : '';
        $progress = isset($match['strProgress']) ? $match['strProgress'] : '';
        
        if ($status === 'FT' || stripos($progress, 'Final') !== false) {
            return 'match-finished';
        } elseif (!empty($progress) && $progress !== 'NS') {
            return 'match-live';
        }
        
        return 'match-upcoming';
    }
    
    /**
     * Widget form
     */
    public function form($instance) {
        $title = isset($instance['title']) ? $instance['title'] : __('Live Scores', 'live-sports');
        $sport = isset($instance['sport']) ? $instance['sport'] : 'Soccer';
        $auto_refresh = isset($instance['auto_refresh']) ? (bool) $instance['auto_refresh'] : true;
        
        $sports = array(
            'Soccer' => __('Soccer/Football', 'live-sports'),
            'Basketball' => __('Basketball', 'live-sports'),
            'AmericanFootball' => __('American Football', 'live-sports'),
            'Baseball' => __('Baseball', 'live-sports'),
            'IceHockey' => __('Ice Hockey', 'live-sports'),
        );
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
            <label for="<?php echo $this->get_field_id('sport'); ?>">
                <?php _e('Sport:', 'live-sports'); ?>
            </label>
            <select class="widefat" 
                    id="<?php echo $this->get_field_id('sport'); ?>" 
                    name="<?php echo $this->get_field_name('sport'); ?>">
                <?php foreach ($sports as $value => $label): ?>
                    <option value="<?php echo esc_attr($value); ?>" <?php selected($sport, $value); ?>>
                        <?php echo esc_html($label); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </p>
        
        <p>
            <input class="checkbox" 
                   type="checkbox" 
                   <?php checked($auto_refresh); ?> 
                   id="<?php echo $this->get_field_id('auto_refresh'); ?>" 
                   name="<?php echo $this->get_field_name('auto_refresh'); ?>">
            <label for="<?php echo $this->get_field_id('auto_refresh'); ?>">
                <?php _e('Auto-refresh every 2 minutes', 'live-sports'); ?>
            </label>
        </p>
        
        <p class="description">
            <?php _e('Note: Live scores require a premium API key ($9/month)', 'live-sports'); ?>
        </p>
        <?php
    }
    
    /**
     * Update widget
     */
    public function update($new_instance, $old_instance) {
        $instance = array();
        $instance['title'] = (!empty($new_instance['title'])) ? sanitize_text_field($new_instance['title']) : '';
        $instance['sport'] = (!empty($new_instance['sport'])) ? sanitize_text_field($new_instance['sport']) : 'Soccer';
        $instance['auto_refresh'] = isset($new_instance['auto_refresh']) ? (bool) $new_instance['auto_refresh'] : false;
        
        return $instance;
    }
}