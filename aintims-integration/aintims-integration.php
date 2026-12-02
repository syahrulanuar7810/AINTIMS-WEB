<?php
/**
 * Plugin Name: AINTRIMS Integration
 * Plugin URI:  https://ainmedicare.com.my
 * Description: Automatically syncs completed self-service training quiz and evaluation results from AINEdu to the AINTRIMS master engine.
 * Version:     1.0.0
 * Author:      Ain Medicare IT
 * Author URI:  https://ainmedicare.com.my
 * License:     GPL-2.0+
 */

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

class AINTIMS_Integration {

    const OPTION_ENDPOINT   = 'aintims_api_endpoint';
    const OPTION_TOKEN      = 'aintims_api_token';
    const OPTION_SSL_VERIFY = 'aintims_ssl_verify';

    public function __construct() {
        // Admin menu and settings
        add_action('admin_menu', [$this, 'add_admin_menu']);
        add_action('admin_init', [$this, 'register_settings']);

        // AJAX Handler for Testing Connection
        add_action('wp_ajax_aintims_test_connection', [$this, 'ajax_test_connection']);

        // Add Meta Box to Quiz Post Types to configure TRS code
        add_action('add_meta_boxes', [$this, 'add_quiz_meta_box']);
        add_action('save_post', [$this, 'save_quiz_meta_box']);

        // LMS Submission Hooks
        add_action('learndash_quiz_submitted', [$this, 'handle_learndash_submission'], 10, 2);
        add_action('tutor_quiz_completed', [$this, 'handle_tutorlms_submission'], 10, 2);
        add_action('wp_pro_quiz_completed_quiz', [$this, 'handle_wpproquiz_submission'], 10, 1);
    }

    /**
     * Register Admin Settings Menu under Settings
     */
    public function add_admin_menu() {
        add_options_page(
            'AINTRIMS Integration',
            'AINTRIMS Integration',
            'manage_options',
            'aintims-integration',
            [$this, 'render_settings_page']
        );
    }

    public function register_settings() {
        register_setting('aintims_settings_group', self::OPTION_ENDPOINT);
        register_setting('aintims_settings_group', self::OPTION_TOKEN);
        register_setting('aintims_settings_group', self::OPTION_SSL_VERIFY);
    }

    /**
     * Render Admin Settings Page
     */
    public function render_settings_page() {
        $endpoint  = get_option(self::OPTION_ENDPOINT, 'https://aintims.ainmedicare.com.my/api/external/quiz-result');
        $token     = get_option(self::OPTION_TOKEN, '');
        $sslVerify = get_option(self::OPTION_SSL_VERIFY, '0');
        ?>
        <div class="wrap" style="max-width: 900px;">
            <h1><span class="dashicons dashicons-networking" style="font-size:30px; margin-right:10px;"></span>AINTIMSystem Master Sync Settings</h1>
            <p>Connects <strong>AINEdu</strong> self-service training completions to the master <strong>AINTIMSystem Training Matrix</strong>.</p>

            <hr/>

            <form method="post" action="options.php">
                <?php settings_fields('aintims_settings_group'); ?>
                <table class="form-table">
                    <tr>
                        <th scope="row"><label for="aintims_api_endpoint">AINTRIMS API Endpoint</label></th>
                        <td>
                            <input type="url" name="<?php echo self::OPTION_ENDPOINT; ?>" id="aintims_api_endpoint" value="<?php echo esc_attr($endpoint); ?>" class="regular-text" style="width: 100%; max-width: 500px;" required>
                            <p class="description">URL to the AINTIMSystem external quiz result API. (Default: <code>https://aintims.ainmedicare.com.my/api/external/quiz-result</code>)</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="aintims_api_token">Bearer API Token</label></th>
                        <td>
                            <input type="password" name="<?php echo self::OPTION_TOKEN; ?>" id="aintims_api_token" value="<?php echo esc_attr($token); ?>" class="regular-text" style="width: 100%; max-width: 500px;" required>
                            <p class="description">Security token configured in AINTIMSystem <code>.env</code> (<code>AINEDU_API_TOKEN</code>).</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">SSL Verification</th>
                        <td>
                            <label>
                                <input type="checkbox" name="<?php echo self::OPTION_SSL_VERIFY; ?>" value="1" <?php checked($sslVerify, '1'); ?> />
                                Enforce Strict SSL Certificate Verification
                            </label>
                            <p class="description">Leave <strong>unchecked</strong> if using internal servers, self-signed SSL certificates, or internal domains without a public commercial SSL.</p>
                        </td>
                    </tr>
                </table>
                <?php submit_button('Save Configuration'); ?>
            </form>

            <hr/>

            <h3>Connection Test</h3>
            <p>Verify that AINEdu can communicate with your AINTIMSystem server:</p>
            <button type="button" class="button button-secondary" id="aintims-btn-test-conn">
                <span class="dashicons dashicons-update" style="vertical-align: middle;"></span> Test Connection
            </button>
            <div id="aintims-test-result" style="margin-top: 15px;"></div>
        </div>

        <script>
        jQuery(document).ready(function($) {
            $('#aintims-btn-test-conn').on('click', function(e) {
                e.preventDefault();
                var $btn = $(this);
                var $res = $('#aintims-test-result');
                $btn.prop('disabled', true).text('Testing connection...');
                $res.html('<p style="color:#666;">Contacting AINTIMSystem API...</p>');

                $.post(ajaxurl, {
                    action: 'aintims_test_connection',
                    _wpnonce: '<?php echo wp_create_nonce("aintims_test_conn_nonce"); ?>'
                }, function(resp) {
                    $btn.prop('disabled', false).html('<span class="dashicons dashicons-update" style="vertical-align: middle;"></span> Test Connection');
                    if (resp.success) {
                        $res.html('<div class="notice notice-success inline" style="padding:10px; border-left:4px solid #46b450; background:#fff;"><strong>' + resp.data.message + '</strong></div>');
                    } else {
                        $res.html('<div class="notice notice-error inline" style="padding:10px; border-left:4px solid #dc3232; background:#fff;"><strong>Error:</strong> ' + resp.data.message + '</div>');
                    }
                }).fail(function() {
                    $btn.prop('disabled', false).html('<span class="dashicons dashicons-update" style="vertical-align: middle;"></span> Test Connection');
                    $res.html('<div class="notice notice-error inline" style="padding:10px; border-left:4px solid #dc3232; background:#fff;"><strong>Network Request Failed:</strong> Could not connect to WordPress AJAX.</div>');
                });
            });
        });
        </script>
        <?php
    }

    /**
     * AJAX Test Connection
     */
    public function ajax_test_connection() {
        check_ajax_referer('aintims_test_conn_nonce', '_wpnonce');

        $endpoint  = get_option(self::OPTION_ENDPOINT, 'https://aintims.ainmedicare.com.my/api/external/quiz-result');
        $token     = get_option(self::OPTION_TOKEN, '');
        $sslVerify = get_option(self::OPTION_SSL_VERIFY, '0') === '1';

        if (empty($endpoint) || empty($token)) {
            wp_send_json_error(['message' => 'Endpoint or Token is empty in settings.']);
        }

        // Send a ping payload
        $response = wp_remote_post($endpoint, [
            'method'    => 'POST',
            'timeout'   => 15,
            'sslverify' => $sslVerify,
            'headers'   => [
                'Authorization' => 'Bearer ' . $token,
                'Content-Type'  => 'application/json',
                'Accept'        => 'application/json',
            ],
            'body'      => json_encode([
                'trs'          => 'PING_TEST',
                'emp_no'       => '00000',
                'percentage'   => 100,
                'status'       => 'PASSED',
                'remarks'      => 'AINEdu Connection Ping Test'
            ]),
        ]);

        if (is_wp_error($response)) {
            wp_send_json_error(['message' => 'Connection Failed: ' . $response->get_error_message()]);
        }

        $code = wp_remote_retrieve_response_code($response);
        $body = json_decode(wp_remote_retrieve_body($response), true);

        if ($code === 200 || $code === 404 || ($body && isset($body['success']))) {
            wp_send_json_success(['message' => 'Successfully connected to AINTIMSystem API! (HTTP Status ' . $code . ')']);
        } else {
            wp_send_json_error(['message' => 'Server responded with HTTP ' . $code . ': ' . wp_remote_retrieve_body($response)]);
        }
    }

    /**
     * Add Meta Box to Quiz Posts for setting TRS Training Session Code
     */
    public function add_quiz_meta_box() {
        $post_types = ['sfwd-quiz', 'tutor_quiz', 'quiz', 'post', 'page'];
        foreach ($post_types as $pt) {
            add_meta_box(
                'aintims_quiz_trs_box',
                'AINTIMSystem Training Link',
                [$this, 'render_quiz_meta_box'],
                $pt,
                'side',
                'high'
            );
        }
    }

    public function render_quiz_meta_box($post) {
        wp_nonce_field('aintims_save_trs_nonce', 'aintims_trs_nonce');
        $trs = get_post_meta($post->ID, '_aintims_trs', true);
        ?>
        <label for="aintims_trs_code"><strong>AINTRIMS TRS Code:</strong></label>
        <input type="text" id="aintims_trs_code" name="aintims_trs_code" value="<?php echo esc_attr($trs); ?>" style="width:100%; margin-top:5px;" placeholder="e.g. TRS2600044" />
        <p class="description" style="font-size:11px; margin-top:4px;">Enter the matching Training Session TRS code from AINTRIMS.</p>
        <?php
    }

    public function save_quiz_meta_box($post_id) {
        if (!isset($_POST['aintims_trs_nonce']) || !wp_verify_nonce($_POST['aintims_trs_nonce'], 'aintims_save_trs_nonce')) {
            return;
        }
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }
        if (isset($_POST['aintims_trs_code'])) {
            update_post_meta($post_id, '_aintims_trs', sanitize_text_field($_POST['aintims_trs_code']));
        }
    }

    /**
     * Core Sync Function — Transmits Result to AINTIMSystem
     */
    public static function send_quiz_result($trs, $emp_no, $percentage, $score = null, $total_points = null, $status = 'PASSED', $remarks = '') {
        $endpoint  = get_option(self::OPTION_ENDPOINT, 'https://aintims.ainmedicare.com.my/api/external/quiz-result');
        $token     = get_option(self::OPTION_TOKEN, '');
        $sslVerify = get_option(self::OPTION_SSL_VERIFY, '0') === '1';

        if (empty($endpoint) || empty($token) || empty($trs) || empty($emp_no)) {
            error_log('[AINTRIMS Plugin] Missing required sync parameters.');
            return false;
        }

        $payload = [
            'trs'          => trim($trs),
            'emp_no'       => trim($emp_no),
            'percentage'   => (float)$percentage,
            'status'       => $percentage >= 80 ? 'PASSED' : 'FAILED',
            'score'        => $score !== null ? (float)$score : (float)$percentage,
            'total_points' => $total_points !== null ? (float)$total_points : 100,
            'remarks'      => $remarks ?: 'Completed self-service online quiz on AINEdu',
        ];

        $response = wp_remote_post($endpoint, [
            'method'    => 'POST',
            'timeout'   => 15,
            'sslverify' => $sslVerify,
            'headers'   => [
                'Authorization' => 'Bearer ' . $token,
                'Content-Type'  => 'application/json',
                'Accept'        => 'application/json',
            ],
            'body'      => json_encode($payload),
        ]);

        if (is_wp_error($response)) {
            error_log('[AINTRIMS Plugin Error] ' . $response->get_error_message());
            return false;
        }

        $body = json_decode(wp_remote_retrieve_body($response), true);
        error_log('[AINTRIMS Plugin Synced] Staff=' . $emp_no . ' TRS=' . $trs . ' Score=' . $percentage . '%');
        return $body;
    }

    /**
     * LearnDash Quiz Hook
     */
    public function handle_learndash_submission($quiz_data, $user) {
        $user_id   = $user->ID ?? get_current_user_id();
        $emp_no    = get_user_meta($user_id, 'emp_no', true) ?: $user->user_login;
        $quiz_id   = $quiz_data['quiz']->ID ?? 0;
        
        $trs = get_post_meta($quiz_id, '_aintims_trs', true);
        if (empty($trs)) return;

        $percentage = $quiz_data['percentage'] ?? 0;
        $score      = $quiz_data['score'] ?? 0;
        $total      = $quiz_data['total_points'] ?? 0;

        self::send_quiz_result($trs, $emp_no, $percentage, $score, $total, $percentage >= 80 ? 'PASSED' : 'FAILED');
    }

    /**
     * TutorLMS Quiz Hook
     */
    public function handle_tutorlms_submission($attempt_id, $user_id) {
        global $wpdb;
        $attempt = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}tutor_quiz_attempts WHERE attempt_id = %d", $attempt_id));
        if (!$attempt) return;

        $user   = get_userdata($user_id);
        $emp_no = get_user_meta($user_id, 'emp_no', true) ?: ($user ? $user->user_login : '');
        $trs    = get_post_meta($attempt->quiz_id, '_aintims_trs', true);
        if (empty($trs)) return;

        $earned_marks = (float)$attempt->earned_marks;
        $total_marks  = (float)$attempt->total_marks;
        $percentage   = $total_marks > 0 ? round(($earned_marks / $total_marks) * 100, 2) : 0;

        self::send_quiz_result($trs, $emp_no, $percentage, $earned_marks, $total_marks, 'PASSED');
    }

    /**
     * WP Pro Quiz Hook
     */
    public function handle_wpproquiz_submission($quiz_result) {
        $user_id = get_current_user_id();
        if (!$user_id) return;
        $user   = get_userdata($user_id);
        $emp_no = get_user_meta($user_id, 'emp_no', true) ?: $user->user_login;
        $quiz_id = $quiz_result->getQuizId();
        $trs = get_post_meta($quiz_id, '_aintims_trs', true);
        if (empty($trs)) return;

        $percentage = round(($quiz_result->getPoints() / max(1, $quiz_result->getGPoints())) * 100, 2);
        self::send_quiz_result($trs, $emp_no, $percentage, $quiz_result->getPoints(), $quiz_result->getGPoints(), $percentage >= 80 ? 'PASSED' : 'FAILED');
    }
}

// Global Helper Function for Custom PHP Quiz Submissions
if (!function_exists('aintims_submit_quiz_result')) {
    function aintims_submit_quiz_result($trs, $emp_no, $percentage, $score = null, $total_points = null, $status = 'PASSED', $remarks = '') {
        return AINTIMS_Integration::send_quiz_result($trs, $emp_no, $percentage, $score, $total_points, $status, $remarks);
    }
}

new AINTIMS_Integration();
