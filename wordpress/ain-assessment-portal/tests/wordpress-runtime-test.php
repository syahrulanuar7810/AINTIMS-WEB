<?php

// Run only with the disposable server and copied WordPress core created by the test runner.
$port = (int) getenv( 'SCWP_TEST_PORT' );
$password = getenv( 'SCWP_TEST_PASSWORD' );
$nonce = getenv( 'SCWP_TEST_NONCE' );
$core = getenv( 'SCWP_WORDPRESS_CORE' );
if ( $port < 1024 || ! preg_match( '/^[a-f0-9]{16}$/D', $nonce ) || ! $password || ! is_file( $core . '/wp-settings.php' ) ) {
	throw new Exception( 'Disposable WordPress test parameters required.' );
}
mysqli_report( MYSQLI_REPORT_OFF );
$conn = new mysqli( '127.0.0.1', 'root', $password, '', $port );
if ( $conn->connect_error ) throw new Exception( 'Disposable database unavailable.' );
$database = 'wptest_' . $nonce;
if ( ! $conn->query( "CREATE DATABASE `{$database}`" ) ) throw new Exception( 'Could not create disposable database.' );
$conn->close();

define( 'ABSPATH', rtrim( $core, '/\\' ) . DIRECTORY_SEPARATOR );
define( 'WP_CONTENT_DIR', ABSPATH . 'wp-content' );
define( 'DB_NAME', $database );
define( 'DB_USER', 'root' );
define( 'DB_PASSWORD', $password );
define( 'DB_HOST', '127.0.0.1:' . $port );
define( 'DB_CHARSET', 'utf8mb4' );
define( 'DB_COLLATE', '' );
define( 'WP_HOME', 'http://127.0.0.1' );
define( 'WP_SITEURL', 'http://127.0.0.1' );
define( 'WP_INSTALLING', true );
define( 'DISALLOW_FILE_MODS', true );
define( 'AUTH_KEY', 'synthetic-auth-key' );
define( 'SECURE_AUTH_KEY', 'synthetic-secure-auth-key' );
define( 'LOGGED_IN_KEY', 'synthetic-logged-in-key' );
define( 'NONCE_KEY', 'synthetic-nonce-key' );
define( 'AUTH_SALT', 'synthetic-auth-salt' );
define( 'SECURE_AUTH_SALT', 'synthetic-secure-auth-salt' );
define( 'LOGGED_IN_SALT', 'synthetic-logged-in-salt' );
define( 'NONCE_SALT', 'synthetic-nonce-salt' );
define( 'AIN_ASSESSMENT_TEE_APP_URL', 'https://training.example.invalid/aintims' );
$table_prefix = 'wp_';
$_SERVER['HTTP_HOST'] = '127.0.0.1';
$_SERVER['SERVER_NAME'] = '127.0.0.1';
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['REQUEST_URI'] = '/';

require ABSPATH . 'wp-settings.php';
add_filter( 'pre_wp_mail', function () { return true; } );
add_filter( 'flush_rewrite_rules_hard', '__return_false' );
require_once ABSPATH . 'wp-admin/includes/upgrade.php';
$installed = wp_install( 'Synthetic assessment test', 'synthetic-admin', 'synthetic@example.invalid', false, '', 'synthetic-password' );
wp_set_current_user( $installed['user_id'] );
require __DIR__ . '/../ain-assessment-portal.php';

function assert_wordpress_test( $condition, $message ) {
	if ( ! $condition ) throw new Exception( $message );
}
function test_route( $method, $path, $params = array() ) {
	$request = new WP_REST_Request( $method, $path );
	foreach ( $params as $name => $value ) $request->set_param( $name, $value );
	return rest_do_request( $request );
}

$sessions = $wpdb->prefix . 'aintims_sessions';
$attendance = $wpdb->prefix . 'aintims_attendance';
$quizzes = $wpdb->prefix . 'aintims_quizzes';
$attempts = $wpdb->prefix . 'aintims_quiz_attempts';
$templates = $wpdb->prefix . 'aintims_observation_templates';
$observations = $wpdb->prefix . 'aintims_observations';
assert_wordpress_test( $wpdb->query( "CREATE TABLE `{$sessions}` (trs varchar(50), title varchar(255), venue varchar(255), trainer varchar(255), date_from date, participants_json text) ENGINE=InnoDB" ) !== false, 'Create session table' );
assert_wordpress_test( $wpdb->query( "CREATE TABLE `{$attendance}` (id bigint unsigned NOT NULL AUTO_INCREMENT PRIMARY KEY, trs varchar(50), emp_no varchar(50), emp_name varchar(255), checkin_at datetime, ip_address varchar(50), user_agent varchar(255), synced_to_aintims int, created_at datetime, updated_at datetime) ENGINE=InnoDB" ) !== false, 'Create attendance table' );
assert_wordpress_test( $wpdb->query( "CREATE TABLE `{$quizzes}` (trs varchar(50), title varchar(255), description text, passing_score int, time_limit_minutes int, questions_json text) ENGINE=InnoDB" ) !== false, 'Create quiz table' );
assert_wordpress_test( $wpdb->query( "CREATE TABLE `{$attempts}` (id bigint unsigned NOT NULL AUTO_INCREMENT PRIMARY KEY, trs varchar(50), emp_no varchar(50), emp_name varchar(255), total_points int, earned_points int, percentage decimal(5,1), passed int, answers_json text, completed_at datetime, ip_address varchar(50), user_agent varchar(255), synced_to_aintims int, created_at datetime, updated_at datetime) ENGINE=InnoDB" ) !== false, 'Create attempts table' );
assert_wordpress_test( $wpdb->query( "CREATE TABLE `{$templates}` (id bigint unsigned NOT NULL AUTO_INCREMENT PRIMARY KEY, trs varchar(50), sort_order int, task_description varchar(500), criteria varchar(500), created_at datetime, updated_at datetime) ENGINE=InnoDB" ) !== false, 'Create observation templates table' );
assert_wordpress_test( $wpdb->query( "CREATE TABLE `{$observations}` (id bigint unsigned NOT NULL AUTO_INCREMENT PRIMARY KEY, trs varchar(50), supervisor_emp_no varchar(50), supervisor_name varchar(100), trainee_emp_no varchar(50), trainee_name varchar(255), scores_json text, total_score int, max_score int, compliance_rate decimal(5,2), overall_result varchar(50), supervisor_comments text, evaluated_at datetime, ip_address varchar(50), user_agent varchar(255), synced_to_aintims int, created_at datetime, updated_at datetime) ENGINE=InnoDB" ) !== false, 'Create observations table' );
assert_wordpress_test( $wpdb->insert( $sessions, array(
	'trs' => 'TEST', 'title' => 'Synthetic', 'venue' => 'Room', 'trainer' => 'Trainer',
	'date_from' => '2026-11-30', 'participants_json' => wp_json_encode( array( array( 'emp_no' => '00123', 'emp_name' => 'Synthetic' ) ) ),
) ) !== false, 'Create synthetic session' );
assert_wordpress_test( $wpdb->insert( $quizzes, array(
	'trs' => 'TEST', 'title' => 'Synthetic', 'description' => '', 'passing_score' => 70, 'time_limit_minutes' => 15,
	'questions_json' => wp_json_encode( array( array( 'id' => 1, 'question_text' => 'Question', 'options' => array( 'A', 'B' ), 'correct_answer' => 1, 'points' => 1 ) ) ),
) ) !== false, 'Create synthetic quiz' );
AIN_Assessment_Clock_Events::install();

$verify = test_route( 'POST', '/ain-assessment/v1/self-attendance/verify', array( 'trs' => 'TEST', 'emp_no' => '123' ) );
assert_wordpress_test( $verify->get_status() === 200 && $verify->get_data()['direction'] === 'IN', 'WordPress REST verification' );
$in = test_route( 'POST', '/ain-assessment/v1/self-attendance/checkin', array(
	'trs' => 'TEST', 'emp_no' => '123', 'state_token' => $verify->get_data()['state_token'], 'request_id' => '00000000-0000-4000-8000-000000000001',
) );
assert_wordpress_test( $in->get_status() === 200 && $in->get_data()['direction'] === 'IN', 'WordPress REST clock-in' );
$verify = test_route( 'POST', '/ain-assessment/v1/self-attendance/verify', array( 'trs' => 'TEST', 'emp_no' => '123' ) );
assert_wordpress_test( $verify->get_data()['direction'] === 'OUT', 'WordPress REST clock-out state' );
$details = test_route( 'GET', '/ain-assessment/v1/quiz/details', array( 'trs' => 'TEST' ) );
assert_wordpress_test( $details->get_status() === 200 && ! isset( $details->get_data()['questions'][0]['correct_answer'] ), 'WordPress REST quiz details' );
$result = test_route( 'POST', '/ain-assessment/v1/quiz/submit', array( 'trs' => 'TEST', 'emp_no' => '123', 'answers' => array( 1 => 1 ) ) );
assert_wordpress_test( $result->get_status() === 200 && $result->get_data()['passed'], 'WordPress REST quiz submission' );
assert_wordpress_test( $wpdb->insert( $templates, array( 'trs' => 'TEST', 'sort_order' => 1, 'task_description' => 'Synthetic task', 'criteria' => 'Synthetic criterion' ) ) !== false, 'Create synthetic observation template' );
$observation = test_route( 'POST', '/ain-assessment/v1/observation/submit', array(
	'trs' => 'TEST', 'supervisor_emp_no' => 'SUP1', 'trainee_emp_no' => '123',
	'scores' => array( array( 'task_description' => 'Synthetic task', 'criteria' => 'Synthetic criterion', 'score' => 4 ) ),
) );
assert_wordpress_test( $observation->get_status() === 200 && $observation->get_data()['overall_result'] === 'COMPETENT', 'WordPress REST observation submission' );
$forged = test_route( 'POST', '/ain-assessment/v1/observation/submit', array(
	'trs' => 'TEST', 'supervisor_emp_no' => 'SUP1', 'trainee_emp_no' => '123',
	'scores' => array( array( 'task_description' => 'Forged task', 'criteria' => 'Synthetic criterion', 'score' => 4 ) ),
) );
assert_wordpress_test( $forged->get_status() === 409, 'WordPress REST rejects altered observation criteria' );
assert_wordpress_test( test_route( 'GET', '/ain-assessment/v1/observation/records' )->get_status() === 401, 'WordPress REST protects observation synchronization' );
update_option( 'scwp_settings', array( 'api_token' => 'synthetic-token' ) );
$records_request = new WP_REST_Request( 'GET', '/ain-assessment/v1/observation/records' );
$records_request->set_header( 'X-API-Token', 'synthetic-token' );
$records = rest_do_request( $records_request );
assert_wordpress_test( $records->get_status() === 200 && count( $records->get_data()['observations'] ) === 1, 'WordPress REST returns pending observation for synchronization' );
assert_wordpress_test( shortcode_exists( 'ain_assessment_attendance' ) && shortcode_exists( 'ain_assessment_quiz' ) && shortcode_exists( 'ain_assessment_ojt' ) && shortcode_exists( 'ain_assessment_tee' ), 'Pilot shortcodes registered' );
$_GET['teid'] = '123';
assert_wordpress_test( strpos( do_shortcode( '[ain_assessment_tee]' ), 'https://training.example.invalid/aintims/evaluations/123/evaluate' ) !== false, 'WordPress TEE link preserves the existing authenticated evaluation route' );
echo "Disposable WordPress runtime tests passed\n";
