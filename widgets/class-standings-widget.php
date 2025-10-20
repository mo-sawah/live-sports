<?php
/**
 * Standings/League Table Widget
 */

if (!defined('ABSPATH')) {
    exit;
}

class Live_Sports_Standings_Widget extends WP_Widget {
    
    /**
     * Constructor
     */
    public function __construct() {
        parent::__construct(
            'live_sports_standings',
            __('Live Sports - Standings', 'live-sports'),
            array(
                'description' => __('Display league standings/table', 'live-sports'),
                'classname' => 'live-sports-widget live-sports-standings-widget'
            )
        );
    }
    
    /**
     * Widget output
     */
    public function widget($args, $instance) {
        $title = !empty($instance['title']) ? $instance['title'] : __('Standings', 'live-sports');
        $league_id = !empty($instance['league_id']) ? $instance['league_id'] : '4328'; // Default: Premier League
        $season = !empty($instance['season']) ? $instance['season'] : $this->get_current_season();
        $show_form = isset($instance['show_form']) ? (bool) $instance['show_form'] : true;
        $max_teams = !empty($instance['max_teams']) ? intval($instance['max_teams']) : 20;
        
        echo $args['before_widget'];
        
        if (!empty($title)) {
            echo $args['before_title'] . esc_html($title) . $args['after_title'];
        }
        
        // Get standings
        $api = new Live_Sports_API_Handler();
        $standings = $api->get_league_table($league_id, $season);
        
        ?>
        <div class="live-sports-standings-container">
            <?php if (isset($standings['error'])): ?>
                <div class="live-sports-error">
                    <p><?php echo esc_html($standings['error']); ?></p>
                </div>
            <?php elseif (empty($standings) || !isset($standings['table'])): ?>
                <div class="live-sports-no-data">
                    <p><?php _e('No standings data available.', 'live-sports'); ?></p>
                </div>
            <?php else: ?>
                <div class="live-sports-standings-table-wrapper">
                    <table class="live-sports-standings-table">
                        <thead>
                            <tr>
                                <th class="pos-col"><?php _e('#', 'live-sports'); ?></th>
                                <th class="team-col"><?php _e('Team', 'live-sports'); ?></th>
                                <th class="stats-col"><?php _e('P', 'live-sports'); ?></th>
                                <th class="stats-col"><?php _e('W', 'live-sports'); ?></th>
                                <th class="stats-col"><?php _e('D', 'live-sports'); ?></th>
                                <th class="stats-col"><?php _e('L', 'live-sports'); ?></th>
                                <th class="stats-col"><?php _e('GD', 'live-sports'); ?></th>
                                <th class="pts-col"><?php _e('Pts', 'live-sports'); ?></th>
                                <?php if ($show_form): ?>
                                    <th class="form-col"><?php _e('Form', 'live-sports'); ?></th>
                                <?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $count = 0;
                            foreach ($standings['table'] as $team): 
                                if (++$count > $max_teams) break;
                                $position_class = $this->get_position_class(intval($team['intRank']));
                            ?>
                                <tr class="<?php echo esc_attr($position_class); ?>">
                                    <td class="pos-col">
                                        <span class="position-badge"><?php echo esc_html($team['intRank']); ?></span>
                                    </td>
                                    <td class="team-col">
                                        <div class="team-info">
                                            <?php if (!empty($team['strTeamBadge'])): ?>
                                                <img src="<?php echo esc_url($api->get_image_preview($team['strTeamBadge'], 'tiny')); ?>" 
                                                     alt="<?php echo esc_attr($team['strTeam']); ?>" 
                                                     class="team-badge-small">
                                            <?php endif; ?>
                                            <span class="team-name"><?php echo esc_html($team['strTeam']); ?></span>
                                        </div>
                                    </td>
                                    <td class="stats-col"><?php echo esc_html($team['intPlayed']); ?></td>
                                    <td class="stats-col"><?php echo esc_html($team['intWin']); ?></td>
                                    <td class="stats-col"><?php echo esc_html($team['intDraw']); ?></td>
                                    <td class="stats-col"><?php echo esc_html($team['intLoss']); ?></td>
                                    <td class="stats-col <?php echo intval($team['intGoalDifference']) >= 0 ? 'positive' : 'negative'; ?>">
                                        <?php echo esc_html($team['intGoalDifference']); ?>
                                    </td>
                                    <td class="pts-col">
                                        <strong><?php echo esc_html($team['intPoints']); ?></strong>
                                    </td>
                                    <?php if ($show_form && !empty($team['strForm'])): ?>
                                        <td class="form-col">
                                            <?php echo $this->render_form($team['strForm']); ?>
                                        </td>
                                    <?php elseif ($show_form): ?>
                                        <td class="form-col">-</td>
                                    <?php endif; ?>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <div class="standings-legend">
                    <div class="legend-item">
                        <span class="legend-badge position-champions"></span>
                        <span class="legend-text"><?php _e('Champions League', 'live-sports'); ?></span>
                    </div>
                    <div class="legend-item">
                        <span class="legend-badge position-relegation"></span>
                        <span class="legend-text"><?php _e('Relegation', 'live-sports'); ?></span>
                    </div>
                </div>
            <?php endif; ?>
        </div>
        <?php
        
        echo $args['after_widget'];
    }
    
    /**
     * Render form (last 5 matches)
     */
    private function render_form($form) {
        $form_array = str_split($form);
        $output = '<div class="form-indicators">';
        
        foreach ($form_array as $result) {
            $class = '';
            $title = '';
            
            switch (strtoupper($result)) {
                case 'W':
                    $class = 'form-win';
                    $title = __('Win', 'live-sports');
                    break;
                case 'D':
                    $class = 'form-draw';
                    $title = __('Draw', 'live-sports');
                    break;
                case 'L':
                    $class = 'form-loss';
                    $title = __('Loss', 'live-sports');
                    break;
            }
            
            $output .= sprintf(
                '<span class="form-dot %s" title="%s">%s</span>',
                esc_attr($class),
                esc_attr($title),
                esc_html($result)
            );
        }
        
        $output .= '</div>';
        return $output;
    }
    
    /**
     * Get position class for highlighting
     */
    private function get_position_class($position) {
        if ($position <= 4) {
            return 'position-champions';
        } elseif ($position >= 18) {
            return 'position-relegation';
        }
        return '';
    }
    
    /**
     * Get current season
     */
    private function get_current_season() {
        $current_month = intval(date('n'));
        $current_year = intval(date('Y'));
        
        // Most leagues start in August/September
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
        $title = isset($instance['title']) ? $instance['title'] : __('League Standings', 'live-sports');
        $league_id = isset($instance['league_id']) ? $instance['league_id'] : '4328';
        $season = isset($instance['season']) ? $instance['season'] : $this->get_current_season();
        $show_form = isset($instance['show_form']) ? (bool) $instance['show_form'] : true;
        $max_teams = isset($instance['max_teams']) ? intval($instance['max_teams']) : 20;
        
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
            <small><?php _e('Format: YYYY-YYYY (e.g., 2024-2025)', 'live-sports'); ?></small>
        </p>
        
        <p>
            <label for="<?php echo $this->get_field_id('max_teams'); ?>">
                <?php _e('Max teams to show:', 'live-sports'); ?>
            </label>
            <input class="widefat" 
                   id="<?php echo $this->get_field_id('max_teams'); ?>" 
                   name="<?php echo $this->get_field_name('max_teams'); ?>" 
                   type="number" 
                   min="5" 
                   max="30" 
                   value="<?php echo esc_attr($max_teams); ?>">
        </p>
        
        <p>
            <input class="checkbox" 
                   type="checkbox" 
                   <?php checked($show_form); ?> 
                   id="<?php echo $this->get_field_id('show_form'); ?>" 
                   name="<?php echo $this->get_field_name('show_form'); ?>">
            <label for="<?php echo $this->get_field_id('show_form'); ?>">
                <?php _e('Show form (last 5 matches)', 'live-sports'); ?>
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
        $instance['season'] = (!empty($new_instance['season'])) ? sanitize_text_field($new_instance['season']) : $this->get_current_season();
        $instance['show_form'] = isset($new_instance['show_form']) ? (bool) $new_instance['show_form'] : false;
        $instance['max_teams'] = (!empty($new_instance['max_teams'])) ? absint($new_instance['max_teams']) : 20;
        
        return $instance;
    }
}