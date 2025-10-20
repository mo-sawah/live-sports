<?php
/**
 * API Handler for TheSportsDB
 * 
 * Handles all API requests to TheSportsDB with caching
 */

if (!defined('ABSPATH')) {
    exit;
}

class Live_Sports_API_Handler {
    
    private $api_key;
    private $base_url_v1 = 'https://www.thesportsdb.com/api/v1/json/';
    private $base_url_v2 = 'https://www.thesportsdb.com/api/v2/json/';
    private $cache_duration;
    
    /**
     * Constructor
     */
    public function __construct() {
        $settings = get_option('live_sports_settings', array());
        $this->api_key = isset($settings['api_key']) ? $settings['api_key'] : '123'; // 123 is free test key
        $this->cache_duration = isset($settings['cache_duration']) ? intval($settings['cache_duration']) : 120;
    }
    
    /**
     * Make API request with caching
     */
    private function make_request($url, $cache_key = null, $use_v2 = false) {
        // Check cache first if cache key provided
        if ($cache_key) {
            $cached = get_transient($cache_key);
            if (false !== $cached) {
                return $cached;
            }
        }
        
        // Add API key to URL
        if ($use_v2) {
            $args = array(
                'headers' => array(
                    'X-API-KEY' => $this->api_key
                ),
                'timeout' => 15
            );
            $response = wp_remote_get($url, $args);
        } else {
            $response = wp_remote_get($url, array('timeout' => 15));
        }
        
        if (is_wp_error($response)) {
            return array('error' => $response->get_error_message());
        }
        
        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);
        
        // Cache the result if cache key provided
        if ($cache_key && !empty($data)) {
            set_transient($cache_key, $data, $this->cache_duration);
        }
        
        return $data;
    }
    
    /**
     * Get live scores for a sport
     */
    public function get_live_scores($sport = 'Soccer') {
        // V2 endpoint for premium users with API key
        if ($this->api_key !== '123') {
            $url = $this->base_url_v2 . 'livescore/' . strtolower($sport);
            $cache_key = 'live_sports_livescore_' . strtolower($sport);
            return $this->make_request($url, $cache_key, true);
        }
        
        return array('error' => 'Live scores require premium API key');
    }
    
    /**
     * Get league standings/table
     */
    public function get_league_table($league_id, $season = null) {
        if (!$season) {
            $season = date('Y') . '-' . (date('Y') + 1);
        }
        
        $url = $this->base_url_v1 . $this->api_key . '/lookuptable.php?l=' . $league_id . '&s=' . $season;
        $cache_key = 'live_sports_table_' . $league_id . '_' . $season;
        
        return $this->make_request($url, $cache_key);
    }
    
    /**
     * Get next events for a league
     */
    public function get_next_events($league_id, $limit = 15) {
        $url = $this->base_url_v1 . $this->api_key . '/eventsnextleague.php?id=' . $league_id;
        $cache_key = 'live_sports_next_events_' . $league_id;
        
        $data = $this->make_request($url, $cache_key);
        
        // Limit results
        if (isset($data['events']) && is_array($data['events'])) {
            $data['events'] = array_slice($data['events'], 0, $limit);
        }
        
        return $data;
    }
    
    /**
     * Get previous events for a league
     */
    public function get_past_events($league_id, $limit = 10) {
        $url = $this->base_url_v1 . $this->api_key . '/eventspastleague.php?id=' . $league_id;
        $cache_key = 'live_sports_past_events_' . $league_id;
        
        $data = $this->make_request($url, $cache_key);
        
        // Limit results
        if (isset($data['results']) && is_array($data['results'])) {
            $data['results'] = array_slice($data['results'], 0, $limit);
        }
        
        return $data;
    }
    
    /**
     * Get team details
     */
    public function get_team_details($team_id) {
        $url = $this->base_url_v1 . $this->api_key . '/lookupteam.php?id=' . $team_id;
        $cache_key = 'live_sports_team_' . $team_id;
        
        return $this->make_request($url, $cache_key);
    }
    
    /**
     * Search teams by name
     */
    public function search_teams($team_name) {
        $url = $this->base_url_v1 . $this->api_key . '/searchteams.php?t=' . urlencode($team_name);
        $cache_key = 'live_sports_search_team_' . md5($team_name);
        
        return $this->make_request($url, $cache_key);
    }
    
    /**
     * Get all teams in a league
     */
    public function get_league_teams($league_id) {
        $url = $this->base_url_v1 . $this->api_key . '/lookup_all_teams.php?id=' . $league_id;
        $cache_key = 'live_sports_league_teams_' . $league_id;
        
        return $this->make_request($url, $cache_key);
    }
    
    /**
     * Get player details
     */
    public function get_player_details($player_id) {
        $url = $this->base_url_v1 . $this->api_key . '/lookupplayer.php?id=' . $player_id;
        $cache_key = 'live_sports_player_' . $player_id;
        
        return $this->make_request($url, $cache_key);
    }
    
    /**
     * Get all players for a team
     */
    public function get_team_players($team_id) {
        $url = $this->base_url_v1 . $this->api_key . '/lookup_all_players.php?id=' . $team_id;
        $cache_key = 'live_sports_team_players_' . $team_id;
        
        return $this->make_request($url, $cache_key);
    }
    
    /**
     * Get event details
     */
    public function get_event_details($event_id) {
        $url = $this->base_url_v1 . $this->api_key . '/lookupevent.php?id=' . $event_id;
        $cache_key = 'live_sports_event_' . $event_id;
        
        return $this->make_request($url, $cache_key);
    }
    
    /**
     * Get event lineup
     */
    public function get_event_lineup($event_id) {
        $url = $this->base_url_v1 . $this->api_key . '/lookuplineup.php?id=' . $event_id;
        $cache_key = 'live_sports_lineup_' . $event_id;
        
        return $this->make_request($url, $cache_key);
    }
    
    /**
     * Get event statistics
     */
    public function get_event_stats($event_id) {
        if ($this->api_key !== '123') {
            $url = $this->base_url_v2 . 'lookup/event_stats/' . $event_id;
            $cache_key = 'live_sports_event_stats_' . $event_id;
            return $this->make_request($url, $cache_key, true);
        }
        
        return array('error' => 'Event statistics require premium API key');
    }
    
    /**
     * Get all leagues
     */
    public function get_all_leagues() {
        $url = $this->base_url_v1 . $this->api_key . '/all_leagues.php';
        $cache_key = 'live_sports_all_leagues';
        
        return $this->make_request($url, $cache_key);
    }
    
    /**
     * Search for leagues
     */
    public function search_leagues($country = null, $sport = null) {
        $params = array();
        if ($country) $params[] = 'c=' . urlencode($country);
        if ($sport) $params[] = 's=' . urlencode($sport);
        
        $query = !empty($params) ? '?' . implode('&', $params) : '';
        $url = $this->base_url_v1 . $this->api_key . '/search_all_leagues.php' . $query;
        $cache_key = 'live_sports_search_leagues_' . md5($query);
        
        return $this->make_request($url, $cache_key);
    }
    
    /**
     * Get image preview URL (small, medium, tiny)
     */
    public function get_image_preview($image_url, $size = 'medium') {
        if (empty($image_url)) {
            return '';
        }
        
        // Valid sizes: small, medium, tiny
        $valid_sizes = array('small', 'medium', 'tiny');
        if (!in_array($size, $valid_sizes)) {
            $size = 'medium';
        }
        
        return rtrim($image_url, '/') . '/' . $size;
    }
    
    /**
     * Helper: Get popular league IDs
     */
    public static function get_popular_leagues() {
        return array(
            // Soccer
            '4328' => 'English Premier League',
            '4335' => 'Spanish La Liga',
            '4332' => 'Italian Serie A',
            '4331' => 'German Bundesliga',
            '4334' => 'French Ligue 1',
            '4480' => 'UEFA Champions League',
            // American Sports
            '4391' => 'NFL',
            '4387' => 'NBA',
            '4424' => 'MLB',
            '4380' => 'NHL',
        );
    }
}