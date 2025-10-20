<?php
/**
 * Shortcodes Handler
 */

if (!defined('ABSPATH')) {
    exit;
}

class Live_Sports_Shortcodes {
    
    /**
     * Constructor
     */
    public function __construct() {
        add_shortcode('live_sports_scores', array($this, 'render_live_scores'));
        add_shortcode('live_sports_standings', array($this, 'render_standings'));
        add_shortcode('live_sports_fixtures', array($this, 'render_fixtures'));
        add_shortcode('live_sports_team', array($this, 'render_team_profile'));
        add_shortcode('live_sports_scorers', array($this, 'render_top_scorers'));
    }
    
    /**
     * Live Scores Shortcode
     * Usage: [live_sports_scores sport="Soccer"]
     */
    public function render_live_scores($atts) {
        $atts = shortcode_atts(array(
            'sport' => 'Soccer',
            'title' => __('Live Scores', 'live-sports'),
            'auto_refresh' => 'yes'
        ), $atts, 'live_sports_scores');
        
        $api = new Live_Sports_API_Handler();
        $scores = $api->get_live_scores($atts['sport']);
        
        ob_start();
        ?>
        <div class="live-sports-shortcode live-sports-scores-shortcode">
            <?php if (!empty($atts['title'])): ?>
                <h3 class="live-sports-shortcode-title"><?php echo esc_html($atts['title']); ?></h3>
            <?php endif; ?>
            
            <div class="live-sports-scores-container" 
                 data-sport="<?php echo esc_attr($atts['sport']); ?>" 
                 data-auto-refresh="<?php echo ($atts['auto_refresh'] === 'yes') ? '1' : '0'; ?>">
                
                <?php if (isset($scores['error']) || empty($scores['events'])): ?>
                    <div class="live-sports-no-matches">
                        <p><?php _e('No live matches at the moment.', 'live-sports'); ?></p>
                    </div>
                <?php else: ?>
                    <div class="live-sports-matches-list">
                        <?php foreach ($scores['events'] as $match): ?>
                            <div class="live-sports-match-item">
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
                                        <span><?php echo esc_html($match['intHomeScore'] ?? '-'); ?></span>
                                        <span>:</span>
                                        <span><?php echo esc_html($match['intAwayScore'] ?? '-'); ?></span>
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
                <?php endif; ?>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Standings Shortcode
     * Usage: [live_sports_standings league="4328" season="2024-2025"]
     */
    public function render_standings($atts) {
        $atts = shortcode_atts(array(
            'league' => '4328',
            'season' => $this->get_current_season(),
            'title' => __('Standings', 'live-sports'),
            'limit' => 20
        ), $atts, 'live_sports_standings');
        
        $api = new Live_Sports_API_Handler();
        $standings = $api->get_league_table($atts['league'], $atts['season']);
        
        ob_start();
        ?>
        <div class="live-sports-shortcode live-sports-standings-shortcode">
            <?php if (!empty($atts['title'])): ?>
                <h3 class="live-sports-shortcode-title"><?php echo esc_html($atts['title']); ?></h3>
            <?php endif; ?>
            
            <div class="live-sports-standings-container">
                <?php if (empty($standings['table'])): ?>
                    <div class="live-sports-no-data">
                        <p><?php _e('No standings data available.', 'live-sports'); ?></p>
                    </div>
                <?php else: ?>
                    <div class="live-sports-standings-table-wrapper">
                        <table class="live-sports-standings-table">
                            <thead>
                                <tr>
                                    <th><?php _e('#', 'live-sports'); ?></th>
                                    <th><?php _e('Team', 'live-sports'); ?></th>
                                    <th><?php _e('P', 'live-sports'); ?></th>
                                    <th><?php _e('W', 'live-sports'); ?></th>
                                    <th><?php _e('D', 'live-sports'); ?></th>
                                    <th><?php _e('L', 'live-sports'); ?></th>
                                    <th><?php _e('GD', 'live-sports'); ?></th>
                                    <th><?php _e('Pts', 'live-sports'); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $count = 0;
                                foreach ($standings['table'] as $team): 
                                    if (++$count > $atts['limit']) break;
                                ?>
                                    <tr>
                                        <td><?php echo esc_html($team['intRank']); ?></td>
                                        <td>
                                            <div class="team-info">
                                                <?php if (!empty($team['strTeamBadge'])): ?>
                                                    <img src="<?php echo esc_url($api->get_image_preview($team['strTeamBadge'], 'tiny')); ?>" 
                                                         alt="<?php echo esc_attr($team['strTeam']); ?>" 
                                                         class="team-badge-small">
                                                <?php endif; ?>
                                                <?php echo esc_html($team['strTeam']); ?>
                                            </div>
                                        </td>
                                        <td><?php echo esc_html($team['intPlayed']); ?></td>
                                        <td><?php echo esc_html($team['intWin']); ?></td>
                                        <td><?php echo esc_html($team['intDraw']); ?></td>
                                        <td><?php echo esc_html($team['intLoss']); ?></td>
                                        <td><?php echo esc_html($team['intGoalDifference']); ?></td>
                                        <td><strong><?php echo esc_html($team['intPoints']); ?></strong></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Fixtures Shortcode
     * Usage: [live_sports_fixtures league="4328" type="next" limit="10"]
     */
    public function render_fixtures($atts) {
        $atts = shortcode_atts(array(
            'league' => '4328',
            'type' => 'next',
            'limit' => 10,
            'title' => __('Fixtures', 'live-sports')
        ), $atts, 'live_sports_fixtures');
        
        $api = new Live_Sports_API_Handler();
        
        if ($atts['type'] === 'next') {
            $fixtures = $api->get_next_events($atts['league'], $atts['limit']);
            $events_key = 'events';
        } else {
            $fixtures = $api->get_past_events($atts['league'], $atts['limit']);
            $events_key = 'results';
        }
        
        ob_start();
        ?>
        <div class="live-sports-shortcode live-sports-fixtures-shortcode">
            <?php if (!empty($atts['title'])): ?>
                <h3 class="live-sports-shortcode-title"><?php echo esc_html($atts['title']); ?></h3>
            <?php endif; ?>
            
            <div class="live-sports-fixtures-container">
                <?php if (empty($fixtures[$events_key])): ?>
                    <div class="live-sports-no-data">
                        <p><?php _e('No fixtures available.', 'live-sports'); ?></p>
                    </div>
                <?php else: ?>
                    <div class="live-sports-fixtures-list">
                        <?php foreach ($fixtures[$events_key] as $match): ?>
                            <div class="live-sports-fixture-item">
                                <div class="fixture-date">
                                    <?php echo esc_html(date('M j, Y', strtotime($match['dateEvent']))); ?>
                                    <?php if (!empty($match['strTime'])): ?>
                                        - <?php echo esc_html($match['strTime']); ?>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="fixture-teams">
                                    <div class="team home-team">
                                        <?php if (!empty($match['strHomeTeamBadge'])): ?>
                                            <img src="<?php echo esc_url($api->get_image_preview($match['strHomeTeamBadge'], 'tiny')); ?>" 
                                                 alt="<?php echo esc_attr($match['strHomeTeam']); ?>" 
                                                 class="team-badge">
                                        <?php endif; ?>
                                        <span class="team-name"><?php echo esc_html($match['strHomeTeam']); ?></span>
                                    </div>
                                    
                                    <div class="match-vs"><span>VS</span></div>
                                    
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
                <?php endif; ?>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Team Profile Shortcode
     * Usage: [live_sports_team id="133602"]
     */
    public function render_team_profile($atts) {
        $atts = shortcode_atts(array(
            'id' => '',
            'name' => '',
            'title' => ''
        ), $atts, 'live_sports_team');
        
        $api = new Live_Sports_API_Handler();
        $team_data = null;
        
        if (!empty($atts['id'])) {
            $team_data = $api->get_team_details($atts['id']);
        } elseif (!empty($atts['name'])) {
            $search_results = $api->search_teams($atts['name']);
            if (!empty($search_results['teams'])) {
                $team_data = array('teams' => array($search_results['teams'][0]));
            }
        }
        
        if (empty($team_data['teams'])) {
            return '<p>' . __('Team not found.', 'live-sports') . '</p>';
        }
        
        $team = $team_data['teams'][0];
        
        ob_start();
        ?>
        <div class="live-sports-shortcode live-sports-team-shortcode">
            <div class="live-sports-team-profile">
                <div class="team-profile-header">
                    <?php if (!empty($team['strTeamBadge'])): ?>
                        <img src="<?php echo esc_url($api->get_image_preview($team['strTeamBadge'], 'medium')); ?>" 
                             alt="<?php echo esc_attr($team['strTeam']); ?>" 
                             class="team-profile-badge">
                    <?php endif; ?>
                    
                    <h3 class="team-profile-name"><?php echo esc_html($team['strTeam']); ?></h3>
                    
                    <?php if (!empty($team['strStadium'])): ?>
                        <div class="team-profile-stadium"><?php echo esc_html($team['strStadium']); ?></div>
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
                </div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Top Scorers Shortcode
     * Usage: [live_sports_scorers league="4328" limit="10"]
     */
    public function render_top_scorers($atts) {
        $atts = shortcode_atts(array(
            'league' => '4328',
            'limit' => 10,
            'title' => __('Top Scorers', 'live-sports')
        ), $atts, 'live_sports_scorers');
        
        ob_start();
        ?>
        <div class="live-sports-shortcode live-sports-scorers-shortcode">
            <?php if (!empty($atts['title'])): ?>
                <h3 class="live-sports-shortcode-title"><?php echo esc_html($atts['title']); ?></h3>
            <?php endif; ?>
            
            <div class="live-sports-scorers-container">
                <div class="live-sports-info-message">
                    <p><?php _e('Top scorer statistics require premium API features.', 'live-sports'); ?></p>
                </div>
            </div>
        </div>
        <?php
        return ob_get_clean();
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
}

// Initialize shortcodes
new Live_Sports_Shortcodes();