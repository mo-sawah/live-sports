<?php
/**
 * Fixtures/Schedule Widget
 */

if (!defined('ABSPATH')) {
    exit;
}

class Live_Sports_Fixtures_Widget extends WP_Widget {
    
    /**
     * Constructor
     */
    public function __construct() {
        parent::__construct(
            'live_sports_fixtures',
            __('Live Sports - Fixtures', 'live-sports'),
            array(
                'description' => __('Display upcoming or past match fixtures', 'live-sports'),
                'classname' => 'live-sports-widget live-sports-fixtures-widget'
            )
        );
    }
    
    /**
     * Widget output
     */
    public function widget($args, $instance) {
        $title = !empty($instance['title']) ? $instance['title'] : __('Fixtures', 'live-sports');
        $league_id = !empty($instance['league_id']) ? $instance['league_id'] : '4328';
        $fixture_type = !empty($instance['fixture_type']) ? $instance['fixture_type'] : 'next';
        $limit = !empty($instance['limit']) ? intval($instance['limit']) : 10;
        $show_venue = isset($instance['show_venue']) ? (bool) $instance['show_venue'] : true;
        
        echo $args['before_widget'];
        
        if (!empty($title)) {
            echo $args['before_title'] . esc_html($title) . $args['after_title'];
        }
        
        // Get fixtures
        $api = new Live_Sports_API_Handler();
        
        if ($fixture_type === 'next') {
            $fixtures = $api->get_next_events($league_id, $limit);
            $events_key = 'events';
        } else {
            $fixtures = $api->get_past_events($league_id, $limit);
            $events_key = 'results';
        }
        
        ?>
        <div class="live-sports-fixtures-container">
            <?php if (isset($fixtures['error'])): ?>
                <div class="live-sports-error">
                    <p><?php echo esc_html($fixtures['error']); ?></p>
                </div>
            <?php elseif (empty($fixtures) || !isset($fixtures[$events_key])): ?>
                <div class="live-sports-no-data">
                    <p><?php _e('No fixtures available.', 'live-sports'); ?></p>
                </div>
            <?php else: ?>
                <div class="live-sports-fixtures-list">
                    <?php 
                    $current_date = '';
                    foreach ($fixtures[$events_key] as $match): 
                        $match_date = $this->format_date($match['dateEvent'], $match['strTime'] ?? null);
                        
                        // Show date header if date changed
                        if ($current_date !== $match['dateEvent']) {
                            $current_date = $match['dateEvent'];
                            echo '<div class="fixture-date-header">' . esc_html($this->format_date_header($match['dateEvent'])) . '</div>';
                        }
                    ?>
                        <div class="live-sports-fixture-item">
                            <?php if (!empty($match['strTime'])): ?>
                                <div class="fixture-time">
                                    <?php echo esc_html($match['strTime']); ?>
                                </div>
                            <?php endif; ?>
                            
                            <div class="fixture-teams">
                                <div class="team home-team">
                                    <?php if (!empty($match['strHomeTeamBadge'])): ?>
                                        <img src="<?php echo esc_url($api->get_image_preview($match['strHomeTeamBadge'], 'tiny')); ?>" 
                                             alt="<?php echo esc_attr($match['strHomeTeam']); ?>" 
                                             class="team-badge">
                                    <?php endif; ?>
                                    <span class="team-name"><?php echo esc_html($match['strHomeTeam']); ?></span>
                                </div>
                                
                                <?php if ($fixture_type === 'past' && isset($match['intHomeScore'])): ?>
                                    <div class="match-score">
                                        <span class="score-home"><?php echo esc_html($match['intHomeScore']); ?></span>
                                        <span class="score-separator">:</span>
                                        <span class="score-away"><?php echo esc_html($match['intAwayScore']); ?></span>
                                    </div>
                                <?php else: ?>
                                    <div class="match-vs">
                                        <span>VS</span>
                                    </div>
                                <?php endif; ?>
                                
                                <div class="team away-team">
                                    <span class="team-name"><?php echo esc_html($match['strAwayTeam']); ?></span>
                                    <?php if (!empty($match['strAwayTeamBadge'])): ?>
                                        <img src="<?php echo esc_url($api->get_image_preview($match['strAwayTeamBadge'], 'tiny')); ?>" 
                                             alt="<?php echo esc_attr($match['strAwayTeam']); ?>" 
                                             class="team-badge">
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <?php if ($show_venue && !empty($match['strVenue'])): ?>
                                <div class="fixture-venue">
                                    <span class="dashicons dashicons-location-alt"></span>
                                    <?php echo esc_html($match['strVenue']); ?>
                                </div>
                            <?php endif; ?>
                            
                            <?php if (!empty($match['strLeague'])): ?>
                                <div class="fixture-competition">
                                    <?php echo esc_html($match['strLeague']); ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        <?php
        
        echo $args['after_widget'];
    }
    
    /**
     * Format date for display
     */
    private function format_date($date, $time = null) {
        if ($time) {
            return date('M j, Y', strtotime($date)) . ' - ' . $time;
        }
        return date('M j, Y', strtotime($date));
    }
    
    /**
     * Format date header
     */
    private function format_date_header($date) {
        $timestamp = strtotime($date);
        $today = strtotime('today');
        $tomorrow = strtotime('tomorrow');
        
        if (date('Y-m-d', $timestamp) === date('Y-m-d', $today)) {
            return __('Today', 'live-sports') . ' - ' . date('M j', $timestamp);
        } elseif (date('Y-m-d', $timestamp) === date('Y-m-d', $tomorrow)) {
            return __('Tomorrow', 'live-sports') . ' - ' . date('M j', $timestamp);
        } else {
            return date('l, M j', $timestamp);
        }
    }
    
    /**
     * Widget form
     */
    public function form($instance) {
        $title = isset($instance['title']) ? $instance['title'] : __('Upcoming Fixtures', 'live-sports');
        $league_id = isset($instance['league_id']) ? $instance['league_id'] : '4328';
        $fixture_type = isset($instance['fixture_type']) ? $instance['fixture_type'] : 'next';
        $limit = isset($instance['limit']) ? intval($instance['limit']) : 10;
        $show_venue = isset($instance['show_venue']) ? (bool) $instance['show_venue'] : true;
        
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
            <label for="<?php echo $this->get_field_id('fixture_type'); ?>">
                <?php _e('Show:', 'live-sports'); ?>
            </label>
            <select class="widefat" 
                    id="<?php echo $this->get_field_id('fixture_type'); ?>" 
                    name="<?php echo $this->get_field_name('fixture_type'); ?>">
                <option value="next" <?php selected($fixture_type, 'next'); ?>>
                    <?php _e('Upcoming Matches', 'live-sports'); ?>
                </option>
                <option value="past" <?php selected($fixture_type, 'past'); ?>>
                    <?php _e('Past Results', 'live-sports'); ?>
                </option>
            </select>
        </p>
        
        <p>
            <label for="<?php echo $this->get_field_id('limit'); ?>">
                <?php _e('Number of matches:', 'live-sports'); ?>
            </label>
            <input class="widefat" 
                   id="<?php echo $this->get_field_id('limit'); ?>" 
                   name="<?php echo $this->get_field_name('limit'); ?>" 
                   type="number" 
                   min="1" 
                   max="25" 
                   value="<?php echo esc_attr($limit); ?>">
        </p>
        
        <p>
            <input class="checkbox" 
                   type="checkbox" 
                   <?php checked($show_venue); ?> 
                   id="<?php echo $this->get_field_id('show_venue'); ?>" 
                   name="<?php echo $this->get_field_name('show_venue'); ?>">
            <label for="<?php echo $this->get_field_id('show_venue'); ?>">
                <?php _e('Show venue/stadium', 'live-sports'); ?>
            </label>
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
        $instance['fixture_type'] = (!empty($new_instance['fixture_type'])) ? sanitize_text_field($new_instance['fixture_type']) : 'next';
        $instance['limit'] = (!empty($new_instance['limit'])) ? absint($new_instance['limit']) : 10;
        $instance['show_venue'] = isset($new_instance['show_venue']) ? (bool) $new_instance['show_venue'] : false;
        
        return $instance;
    }
}