<?php
/**
 * Plugin Name: Simple Instagram Feed
 * Plugin URI: https://github.com/seltzertime/IG-Display
 * Description: Display your Instagram business account photos and reels in a clean responsive grid
 * Version: 1.0.0
 * Author: Your Name
 * Author URI: https://github.com/seltzertime
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: simple-instagram-feed
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

class Simple_Instagram_Feed {

    private $option_name = 'simple_instagram_feed_settings';
    private $cache_key = 'simple_instagram_feed_cache';

    public function __construct() {
        // Admin hooks
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_init', array($this, 'register_settings'));
        add_action('admin_notices', array($this, 'admin_notices'));

        // Frontend hooks
        add_shortcode('instagram_feed', array($this, 'instagram_feed_shortcode'));

        // AJAX hooks for cache clearing
        add_action('wp_ajax_clear_instagram_cache', array($this, 'clear_cache'));
    }

    /**
     * Add admin menu page
     */
    public function add_admin_menu() {
        add_options_page(
            'Instagram Feed Settings',
            'Instagram Feed',
            'manage_options',
            'simple-instagram-feed',
            array($this, 'settings_page')
        );
    }

    /**
     * Register plugin settings
     */
    public function register_settings() {
        register_setting(
            'simple_instagram_feed_group',
            $this->option_name,
            array($this, 'sanitize_settings')
        );
    }

    /**
     * Sanitize settings input
     */
    public function sanitize_settings($input) {
        $sanitized = array();

        if (isset($input['user_id'])) {
            $sanitized['user_id'] = sanitize_text_field($input['user_id']);
        }

        if (isset($input['access_token'])) {
            $sanitized['access_token'] = sanitize_text_field($input['access_token']);
        }

        if (isset($input['posts_count'])) {
            $sanitized['posts_count'] = absint($input['posts_count']);
            if ($sanitized['posts_count'] < 1) {
                $sanitized['posts_count'] = 12;
            }
        }

        if (isset($input['cache_duration'])) {
            $sanitized['cache_duration'] = absint($input['cache_duration']);
            if ($sanitized['cache_duration'] < 1) {
                $sanitized['cache_duration'] = 6;
            }
        }

        return $sanitized;
    }

    /**
     * Settings page HTML
     */
    public function settings_page() {
        if (!current_user_can('manage_options')) {
            return;
        }

        $options = get_option($this->option_name, array(
            'user_id' => '',
            'access_token' => '',
            'posts_count' => 12,
            'cache_duration' => 6
        ));

        // Check token expiration
        $token_warning = $this->check_token_expiration($options['access_token']);

        ?>
        <div class="wrap">
            <h1><?php echo esc_html(get_admin_page_title()); ?></h1>

            <?php if ($token_warning): ?>
                <div class="notice notice-warning">
                    <p><?php echo esc_html($token_warning); ?></p>
                </div>
            <?php endif; ?>

            <form method="post" action="options.php">
                <?php
                settings_fields('simple_instagram_feed_group');
                ?>

                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="user_id">Instagram User ID</label>
                        </th>
                        <td>
                            <input type="text"
                                   id="user_id"
                                   name="<?php echo esc_attr($this->option_name); ?>[user_id]"
                                   value="<?php echo esc_attr($options['user_id']); ?>"
                                   class="regular-text" />
                            <p class="description">Your Instagram Business Account User ID</p>
                        </td>
                    </tr>

                    <tr>
                        <th scope="row">
                            <label for="access_token">Access Token</label>
                        </th>
                        <td>
                            <input type="password"
                                   id="access_token"
                                   name="<?php echo esc_attr($this->option_name); ?>[access_token]"
                                   value="<?php echo esc_attr($options['access_token']); ?>"
                                   class="large-text" />
                            <p class="description">Your Instagram Graph API long-lived access token (expires every ~60 days)</p>
                        </td>
                    </tr>

                    <tr>
                        <th scope="row">
                            <label for="posts_count">Number of Posts</label>
                        </th>
                        <td>
                            <input type="number"
                                   id="posts_count"
                                   name="<?php echo esc_attr($this->option_name); ?>[posts_count]"
                                   value="<?php echo esc_attr($options['posts_count']); ?>"
                                   min="1"
                                   max="100"
                                   class="small-text" />
                            <p class="description">Default number of posts to display (default: 12)</p>
                        </td>
                    </tr>

                    <tr>
                        <th scope="row">
                            <label for="cache_duration">Cache Duration (hours)</label>
                        </th>
                        <td>
                            <input type="number"
                                   id="cache_duration"
                                   name="<?php echo esc_attr($this->option_name); ?>[cache_duration]"
                                   value="<?php echo esc_attr($options['cache_duration']); ?>"
                                   min="1"
                                   max="48"
                                   class="small-text" />
                            <p class="description">How long to cache Instagram data (default: 6 hours)</p>
                        </td>
                    </tr>
                </table>

                <?php submit_button('Save Settings'); ?>
            </form>

            <hr>

            <h2>Cache Management</h2>
            <p>Clear the cached Instagram data to force a fresh fetch from the API.</p>
            <button type="button" id="clear-instagram-cache" class="button button-secondary">Clear Cache</button>
            <span id="cache-clear-message" style="margin-left: 10px;"></span>

            <hr>

            <h2>Usage</h2>
            <p>Use the shortcode <code>[instagram_feed]</code> to display your Instagram feed.</p>
            <p><strong>Optional parameters:</strong></p>
            <ul style="list-style: disc; margin-left: 20px;">
                <li><code>count</code> - Number of posts to display (e.g., <code>[instagram_feed count="6"]</code>)</li>
                <li><code>columns</code> - Number of columns in grid (e.g., <code>[instagram_feed columns="3"]</code>)</li>
            </ul>
        </div>

        <script type="text/javascript">
        jQuery(document).ready(function($) {
            $('#clear-instagram-cache').on('click', function() {
                var button = $(this);
                var message = $('#cache-clear-message');

                button.prop('disabled', true);
                message.text('Clearing...');

                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'clear_instagram_cache',
                        nonce: '<?php echo wp_create_nonce('clear_instagram_cache'); ?>'
                    },
                    success: function(response) {
                        button.prop('disabled', false);
                        if (response.success) {
                            message.css('color', 'green').text('Cache cleared successfully!');
                        } else {
                            message.css('color', 'red').text('Error clearing cache.');
                        }
                        setTimeout(function() {
                            message.text('');
                        }, 3000);
                    },
                    error: function() {
                        button.prop('disabled', false);
                        message.css('color', 'red').text('Error clearing cache.');
                    }
                });
            });
        });
        </script>
        <?php
    }

    /**
     * Check token expiration (basic check)
     */
    private function check_token_expiration($token) {
        if (empty($token)) {
            return null;
        }

        // Check when we last successfully fetched data
        $last_success = get_transient($this->cache_key . '_last_success');

        if ($last_success) {
            $days_since = (time() - $last_success) / DAY_IN_SECONDS;
            if ($days_since > 50) {
                return 'Warning: Your access token may expire soon. Long-lived tokens typically last ~60 days. Consider refreshing your token.';
            }
        }

        return null;
    }

    /**
     * Clear cache AJAX handler
     */
    public function clear_cache() {
        check_ajax_referer('clear_instagram_cache', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error('Unauthorized');
        }

        delete_transient($this->cache_key);

        wp_send_json_success();
    }

    /**
     * Display admin notices for API errors
     */
    public function admin_notices() {
        $error = get_transient($this->cache_key . '_error');

        if ($error && current_user_can('manage_options')) {
            ?>
            <div class="notice notice-error is-dismissible">
                <p><strong>Instagram Feed Error:</strong> <?php echo esc_html($error); ?></p>
            </div>
            <?php
        }
    }

    /**
     * Fetch Instagram data from API
     */
    private function fetch_instagram_data($user_id, $access_token, $limit = 12) {
        // Check cache first
        $cached = get_transient($this->cache_key);
        if ($cached !== false) {
            return $cached;
        }

        // Build API URL
        $url = sprintf(
            'https://graph.instagram.com/%s/media?fields=id,caption,media_type,media_url,thumbnail_url,permalink,timestamp&limit=%d&access_token=%s',
            $user_id,
            $limit,
            $access_token
        );

        // Fetch data
        $response = wp_remote_get($url, array(
            'timeout' => 15,
            'sslverify' => true
        ));

        if (is_wp_error($response)) {
            $error_message = 'Failed to connect to Instagram API: ' . $response->get_error_message();
            set_transient($this->cache_key . '_error', $error_message, HOUR_IN_SECONDS);
            return false;
        }

        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);

        if (isset($data['error'])) {
            $error_message = 'Instagram API Error: ' . $data['error']['message'];
            set_transient($this->cache_key . '_error', $error_message, HOUR_IN_SECONDS);
            return false;
        }

        if (!isset($data['data'])) {
            set_transient($this->cache_key . '_error', 'Invalid API response format', HOUR_IN_SECONDS);
            return false;
        }

        // Clear any previous errors
        delete_transient($this->cache_key . '_error');

        // Set successful fetch timestamp
        set_transient($this->cache_key . '_last_success', time(), 60 * DAY_IN_SECONDS);

        // Cache the data
        $options = get_option($this->option_name);
        $cache_duration = isset($options['cache_duration']) ? absint($options['cache_duration']) : 6;
        set_transient($this->cache_key, $data['data'], $cache_duration * HOUR_IN_SECONDS);

        return $data['data'];
    }

    /**
     * Instagram feed shortcode handler
     */
    public function instagram_feed_shortcode($atts) {
        $atts = shortcode_atts(array(
            'count' => null,
            'columns' => 4
        ), $atts, 'instagram_feed');

        $options = get_option($this->option_name);

        if (empty($options['user_id']) || empty($options['access_token'])) {
            if (current_user_can('manage_options')) {
                return '<p style="color: red;">Instagram Feed: Please configure your settings in the admin panel.</p>';
            }
            return '';
        }

        $count = $atts['count'] ? absint($atts['count']) : (isset($options['posts_count']) ? absint($options['posts_count']) : 12);
        $columns = absint($atts['columns']);
        if ($columns < 1) $columns = 4;

        $posts = $this->fetch_instagram_data($options['user_id'], $options['access_token'], $count);

        if (!$posts) {
            if (current_user_can('manage_options')) {
                return '<p style="color: red;">Instagram Feed: Unable to fetch posts. Check settings and API credentials.</p>';
            }
            return '';
        }

        return $this->render_instagram_grid($posts, $columns);
    }

    /**
     * Render Instagram grid HTML
     */
    private function render_instagram_grid($posts, $columns) {
        if (empty($posts)) {
            return '<p>No Instagram posts to display.</p>';
        }

        ob_start();
        ?>
        <style>
            .sif-grid {
                display: grid;
                grid-template-columns: repeat(<?php echo esc_attr($columns); ?>, 1fr);
                gap: 15px;
                margin: 20px 0;
            }

            @media (max-width: 768px) {
                .sif-grid {
                    grid-template-columns: repeat(2, 1fr);
                    gap: 10px;
                }
            }

            @media (max-width: 480px) {
                .sif-grid {
                    gap: 8px;
                }
            }

            .sif-item {
                position: relative;
                aspect-ratio: 1 / 1;
                overflow: hidden;
                background: #f0f0f0;
                border-radius: 4px;
            }

            .sif-item a {
                display: block;
                width: 100%;
                height: 100%;
                text-decoration: none;
            }

            .sif-item img {
                width: 100%;
                height: 100%;
                object-fit: cover;
                display: block;
                transition: transform 0.3s ease;
            }

            .sif-item:hover img {
                transform: scale(1.05);
            }

            .sif-item-icon {
                position: absolute;
                top: 10px;
                right: 10px;
                background: rgba(0, 0, 0, 0.6);
                color: white;
                padding: 5px 8px;
                border-radius: 3px;
                font-size: 12px;
                font-weight: bold;
                z-index: 1;
            }

            .sif-item-overlay {
                position: absolute;
                top: 0;
                left: 0;
                right: 0;
                bottom: 0;
                background: rgba(0, 0, 0, 0);
                transition: background 0.3s ease;
            }

            .sif-item:hover .sif-item-overlay {
                background: rgba(0, 0, 0, 0.1);
            }
        </style>

        <div class="sif-grid">
            <?php foreach ($posts as $post): ?>
                <?php
                $media_type = $post['media_type'];
                $image_url = $media_type === 'VIDEO' && isset($post['thumbnail_url'])
                    ? $post['thumbnail_url']
                    : $post['media_url'];
                $permalink = $post['permalink'];
                $caption = isset($post['caption']) ? $post['caption'] : '';

                // Get icon for media type
                $icon = '';
                if ($media_type === 'VIDEO') {
                    $icon = '▶';
                } elseif ($media_type === 'CAROUSEL_ALBUM') {
                    $icon = '⋮⋮';
                }
                ?>

                <div class="sif-item">
                    <a href="<?php echo esc_url($permalink); ?>"
                       target="_blank"
                       rel="noopener noreferrer"
                       title="<?php echo esc_attr(wp_trim_words($caption, 10)); ?>">

                        <?php if ($icon): ?>
                            <span class="sif-item-icon"><?php echo $icon; ?></span>
                        <?php endif; ?>

                        <img src="<?php echo esc_url($image_url); ?>"
                             alt="<?php echo esc_attr(wp_trim_words($caption, 10)); ?>"
                             loading="lazy" />

                        <div class="sif-item-overlay"></div>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
        <?php

        return ob_get_clean();
    }
}

// Initialize the plugin
new Simple_Instagram_Feed();
