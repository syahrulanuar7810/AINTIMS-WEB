<?php

define( 'ABSPATH', __DIR__ );
define( 'AIN_ASSESSMENT_PATH', dirname( __DIR__ ) . DIRECTORY_SEPARATOR );
define( 'AIN_ASSESSMENT_URL', '/pilot/' );
class WP_REST_Response {
	public $data;
	public $status;
	public function __construct( $data, $status ) { $this->data = $data; $this->status = $status; }
	public function get_status() { return $this->status; }
}
class WP_Error {}
class Request {
	private $data;
	private $headers;
	public function __construct( $data = array(), $headers = array() ) { $this->data = $data; $this->headers = $headers; }
	public function get_param( $key ) { return $this->data[$key] ?? null; }
	public function get_header( $key ) { return $this->headers[$key] ?? ''; }
}
function sanitize_text_field( $value ) { return trim( strip_tags( $value ) ); }
function sanitize_textarea_field( $value ) { return trim( strip_tags( $value ) ); }
function wp_unslash( $value ) { return $value; }
function wp_json_encode( $value, $flags = 0 ) { return json_encode( $value, $flags ); }
function current_time( $type ) { return '2026-11-30 10:00:00'; }
function esc_attr( $value ) { return htmlspecialchars( $value, ENT_QUOTES ); }
function esc_url( $value ) { return htmlspecialchars( $value, ENT_QUOTES ); }
function rest_url( $path ) { return '/wp-json/' . $path; }
function register_rest_route( $namespace, $route, $args ) { $GLOBALS['routes'][] = array( $namespace, $route, $args ); }
function get_option( $key ) { return array( 'api_token' => 'synthetic-token' ); }
function check( $condition, $message ) {
	if ( ! $condition ) { throw new Exception( $message ); }
	$GLOBALS['checks']++;
}

class ObservationTestDB {
	public $prefix = 'wp_';
	public $users = 'wp_users';
	public $last_error = '';
	public $insert_id = 0;
	public $observations = array();
	public $templates = array();
	public $engine = 'InnoDB';
	public $fail = '';
	public $roster;
	public $held_lock = false;
	public $template_missing = false;
	public $observation_insert_locked = false;
	private $snapshot;
	public function esc_like( $value ) { return $value; }
	public function prepare( $sql, ...$args ) { return array( $sql, count( $args ) === 1 && is_array( $args[0] ) ? $args[0] : $args ); }
	public function get_var( $query ) {
		list( $sql, $args ) = $query;
		$this->last_error = '';
		if ( strpos( $sql, 'SHOW TABLES' ) !== false ) {
			if ( $this->fail === 'table_read' ) { $this->last_error = 'failed'; return null; }
			if ( $this->template_missing && strpos( $args[0], 'observation_templates' ) !== false ) return null;
			return strpos( $args[0], 'employees' ) === false ? $args[0] : null;
		}
		if ( strpos( $sql, 'GET_LOCK' ) !== false ) {
			if ( $this->fail === 'lock' || $this->held_lock ) return '0';
			$this->held_lock = true;
			return '1';
		}
		if ( strpos( $sql, 'RELEASE_LOCK' ) !== false ) { $this->held_lock = false; return '1'; }
		throw new Exception( 'Unexpected get_var' );
	}
	public function get_row( $query ) {
		list( $sql, $args ) = $query;
		$this->last_error = '';
		if ( strpos( $sql, 'SHOW TABLE STATUS' ) !== false ) return (object) array( 'Name' => $args[0], 'Engine' => $this->engine );
		if ( strpos( $sql, 'aintims_sessions' ) !== false ) {
			if ( $this->fail === 'session_read' ) { $this->last_error = 'failed'; return null; }
			if ( $args[0] !== 'TRS1' ) return null;
			return (object) array( 'title' => 'Training', 'date_from' => '2026-11-30', 'trainer' => 'Trainer',
				'participants_json' => $this->roster );
		}
		if ( strpos( $sql, 'aintims_observations' ) !== false ) {
			$rows = array_values( array_filter( $this->observations, function ( $row ) use ( $args ) { return $row['trs'] === $args[0] && in_array( $row['trainee_emp_no'], array_slice( $args, 1 ), true ); } ) );
			return $rows ? (object) end( $rows ) : null;
		}
		if ( strpos( $sql, 'wp_users' ) !== false ) return null;
		throw new Exception( 'Unexpected get_row: ' . $sql );
	}
	public function get_results( $query ) {
		$this->last_error = '';
		if ( $this->fail === 'records_read' ) { $this->last_error = 'failed'; return null; }
		$sql = is_array( $query ) ? $query[0] : $query;
		$args = is_array( $query ) ? $query[1] : array();
		if ( strpos( $sql, 'aintims_observation_templates' ) !== false ) {
			if ( $this->fail === 'template_read' ) { $this->last_error = 'failed'; return null; }
			return array_map( function ( $row ) { return (object) $row; }, array_values( array_filter( $this->templates, function ( $row ) use ( $args ) { return $row['trs'] === $args[0]; } ) ) );
		}
		$rows = array_values( array_filter( $this->observations, function ( $row ) use ( $args ) { return ! $row['synced_to_aintims'] && ( ! $args || $row['trs'] === $args[0] ); } ) );
		return array_map( function ( $row ) { return (object) $row; }, $args ? $rows : array_slice( $rows, 0, 100 ) );
	}
	public function insert( $table, $row ) {
		$this->last_error = '';
		if ( $this->fail === 'insert' || ( $this->fail === 'template_insert' && strpos( $table, 'templates' ) !== false ) ) { $this->last_error = 'failed'; return false; }
		if ( strpos( $table, 'templates' ) !== false ) { $this->templates[] = $row; return 1; }
		$this->observation_insert_locked = $this->held_lock;
		$row['id'] = ++$this->insert_id;
		$this->observations[] = $row;
		return 1;
	}
	public function delete( $table, $where, $format ) {
		$this->last_error = '';
		if ( $this->fail === 'delete' ) { $this->last_error = 'failed'; return false; }
		$this->templates = array_values( array_filter( $this->templates, function ( $row ) use ( $where ) { return $row['trs'] !== $where['trs']; } ) );
		return 1;
	}
	public function query( $query ) {
		$this->last_error = '';
		if ( $query === 'START TRANSACTION' ) { $this->snapshot = $this->templates; return 1; }
		if ( $query === 'ROLLBACK' ) { $this->templates = $this->snapshot; return 1; }
		if ( $query === 'COMMIT' ) return 1;
		if ( $this->fail === 'ack' ) { $this->last_error = 'failed'; return false; }
		$ids = array_slice( $query[1], 1 );
		$count = 0;
		foreach ( $this->observations as &$row ) {
			if ( in_array( $row['id'], $ids, true ) ) { $row['synced_to_aintims'] = 1; $count++; }
		}
		return $count;
	}
}

require __DIR__ . '/../includes/class-clock-events.php';
require __DIR__ . '/../includes/class-observation.php';
require __DIR__ . '/../includes/class-observation-view.php';
$wpdb = new ObservationTestDB();
$roster = array( array( 'emp_no' => '00123', 'emp_name' => 'Trainee' ), array( 'emp_no' => 'C1', 'emp_name' => 'Supervisor' ) );
$wpdb->roster = json_encode( $roster );
$checks = 0;
$routes = array();
AIN_Assessment_Observation::register_routes();
check( count( $routes ) === 5 && count( array_filter( $routes, function ( $r ) { return $r[0] !== 'ain-assessment/v1' || strpos( $r[1], '/observation/' ) !== 0; } ) ) === 0, 'Only pilot routes registered' );
foreach ( array_slice( $routes, 2 ) as $route ) {
	$callback = $route[2]['permission_callback'];
	check( call_user_func( $callback, new Request() ) instanceof WP_Error, 'Sync endpoint rejects missing token' );
	check( call_user_func( $callback, new Request( array(), array( 'X-API-Token' => 'synthetic-token' ) ) ) === true, 'Sync endpoint accepts configured token' );
}
$details = AIN_Assessment_Observation::rest_observation_details( new Request( array( 'trs' => 'TRS1', 'supervisor' => 'C1', 'trainee' => '123' ) ) );
check( $details->status === 200 && count( $details->data['criteria'] ) === 10 && $details->data['trainee_name'] === 'Trainee', 'Default criteria and padded roster name' );
$default_scores = array_map( function ( $item ) { $item['score'] = 3; return $item; }, $details->data['criteria'] );
$default_payload = array( 'trs' => 'TRS1', 'supervisor_emp_no' => 'C1', 'trainee_emp_no' => '123', 'scores' => $default_scores );
check( AIN_Assessment_Observation::rest_observation_submit( new Request( $default_payload ) )->status === 200, 'Configured default checklist is accepted when no custom rows exist' );
$wpdb->observations = array();
$wpdb->insert_id = 0;
$scores = array( array( 'task_description' => 'Task A', 'criteria' => 'Criterion A', 'score' => 4 ), array( 'task_description' => 'Task B', 'criteria' => 'Criterion B', 'score' => 2 ) );
$wpdb->templates = array(
	array( 'trs' => 'TRS1', 'task_description' => 'Task A', 'criteria' => 'Criterion A' ),
	array( 'trs' => 'TRS1', 'task_description' => 'Task B', 'criteria' => 'Criterion B' ),
);
$payload = array( 'trs' => 'TRS1', 'supervisor_emp_no' => 'C1', 'trainee_emp_no' => '123', 'scores' => $scores, 'supervisor_comments' => 'Test' );
$forged = $payload;
$forged['trs'] = 'UNKNOWN';
check( AIN_Assessment_Observation::rest_observation_details( new Request( array( 'trs' => 'UNKNOWN' ) ) )->status === 404, 'Unknown session details rejected' );
check( AIN_Assessment_Observation::rest_observation_submit( new Request( $forged ) )->status === 404 && count( $wpdb->observations ) === 0, 'Unknown session cannot submit' );
$forged = $payload;
$forged['trainee_emp_no'] = '999';
check( AIN_Assessment_Observation::rest_observation_submit( new Request( $forged ) )->status === 403 && count( $wpdb->observations ) === 0, 'Unregistered trainee cannot submit' );
$wpdb->roster = json_encode( array_merge( $roster, array( array( 'empno' => '123', 'name' => 'Duplicate' ) ) ) );
check( AIN_Assessment_Observation::rest_observation_submit( new Request( $payload ) )->status === 403 && count( $wpdb->observations ) === 0, 'Ambiguous padded trainee aliases rejected' );
$wpdb->roster = '{bad';
check( AIN_Assessment_Observation::rest_observation_submit( new Request( $payload ) )->status === 503 && count( $wpdb->observations ) === 0, 'Malformed roster fails closed' );
$wpdb->roster = json_encode( $roster );
$forged = $payload;
$forged['scores'][0]['task_description'] = 'Forged task';
check( AIN_Assessment_Observation::rest_observation_submit( new Request( $forged ) )->status === 409 && count( $wpdb->observations ) === 0 && ! $wpdb->held_lock, 'Forged task rejected and lock released' );
$forged = $payload;
$forged['scores'][0]['criteria'] = 'Forged criterion';
check( AIN_Assessment_Observation::rest_observation_submit( new Request( $forged ) )->status === 409 && count( $wpdb->observations ) === 0, 'Forged criterion rejected' );
$forged = $payload;
$forged['scores'] = array_reverse( $forged['scores'] );
check( AIN_Assessment_Observation::rest_observation_submit( new Request( $forged ) )->status === 409 && count( $wpdb->observations ) === 0, 'Reordered checklist rejected' );
$forged = $payload;
array_pop( $forged['scores'] );
check( AIN_Assessment_Observation::rest_observation_submit( new Request( $forged ) )->status === 409 && count( $wpdb->observations ) === 0, 'Incomplete checklist rejected' );
$forged = $payload;
unset( $forged['scores'][0]['criteria'] );
check( AIN_Assessment_Observation::rest_observation_submit( new Request( $forged ) )->status === 400 && count( $wpdb->observations ) === 0, 'Missing criterion rejected' );
$wpdb->fail = 'template_read';
check( AIN_Assessment_Observation::rest_observation_submit( new Request( $payload ) )->status === 503 && count( $wpdb->observations ) === 0 && ! $wpdb->held_lock, 'Template read failure does not fall back or write' );
$wpdb->fail = 'table_read';
check( AIN_Assessment_Observation::rest_observation_submit( new Request( $payload ) )->status === 503 && count( $wpdb->observations ) === 0, 'Table lookup failure does not fall back or write' );
$wpdb->fail = 'session_read';
check( AIN_Assessment_Observation::rest_observation_submit( new Request( $payload ) )->status === 503 && count( $wpdb->observations ) === 0, 'Session read failure does not write' );
$wpdb->fail = 'lock';
check( AIN_Assessment_Observation::rest_observation_submit( new Request( $payload ) )->status === 503 && count( $wpdb->observations ) === 0, 'Concurrent template update blocks submission' );
$wpdb->fail = '';
$wpdb->template_missing = true;
check( AIN_Assessment_Observation::rest_observation_submit( new Request( $default_payload ) )->status === 503 && count( $wpdb->observations ) === 0, 'Missing template table does not silently use defaults' );
$wpdb->template_missing = false;
$response = AIN_Assessment_Observation::rest_observation_submit( new Request( $payload ) );
check( $response->status === 200 && $response->data['total_score'] === 6 && $response->data['max_score'] === 8 && $response->data['compliance_rate'] == 75 && $response->data['overall_result'] === 'COMPETENT', 'Scoring at competency threshold' );
check( json_decode( $wpdb->observations[0]['scores_json'], true ) === $scores && $wpdb->observations[0]['synced_to_aintims'] === 0 && $wpdb->observations[0]['supervisor_name'] === 'Supervisor' && $wpdb->observations[0]['trainee_emp_no'] === '00123' && $response->data['trainee_emp_no'] === '00123' && $wpdb->observation_insert_locked && ! $wpdb->held_lock, 'Canonical roster identity and scores persisted under template lock' );
check( AIN_Assessment_Observation::rest_observation_details( new Request( array( 'trs' => 'TRS1', 'trainee' => '123' ) ) )->data['existing']->id === 1, 'Existing warning finds canonicalized trainee' );
$payload['scores'][0]['score'] = 3;
check( AIN_Assessment_Observation::rest_observation_submit( new Request( $payload ) )->data['overall_result'] === 'NOT YET COMPETENT', 'Below threshold is not competent' );
$payload['scores'][0]['score'] = 0;
check( AIN_Assessment_Observation::rest_observation_submit( new Request( $payload ) )->status === 400 && count( $wpdb->observations ) === 2, 'Invalid score rejected without write' );
$payload['scores'][0]['score'] = 4;
$payload['scores'][0]['task_description'] = str_repeat( 'x', 501 );
check( AIN_Assessment_Observation::rest_observation_submit( new Request( $payload ) )->status === 400, 'Unimportable oversized criterion rejected' );
$payload['scores'][0]['task_description'] = 'Task A';
$wpdb->fail = 'insert';
check( AIN_Assessment_Observation::rest_observation_submit( new Request( $payload ) )->status === 503, 'Failed observation insert is surfaced' );
$wpdb->fail = '';
$records = AIN_Assessment_Observation::rest_observation_records( new Request( array( 'trs' => 'TRS1' ) ) );
check( count( $records->data['observations'] ) === 2, 'Pull returns pending records' );
check( AIN_Assessment_Observation::rest_observation_mark_synced( new Request( array( 'ids' => array( 1 ) ) ) )->data['updated'] === 1, 'Acknowledgement marks requested record' );
check( count( AIN_Assessment_Observation::rest_observation_records( new Request() )->data['observations'] ) === 1, 'Acknowledged record is not pulled again' );
check( AIN_Assessment_Observation::rest_observation_mark_synced( new Request( array( 'ids' => array( 0, 2 ) ) ) )->status === 400 && ! $wpdb->observations[1]['synced_to_aintims'], 'Malformed IDs do not partially acknowledge' );
$wpdb->fail = 'ack';
check( AIN_Assessment_Observation::rest_observation_mark_synced( new Request( array( 'ids' => array( 2 ) ) ) )->status === 503, 'Failed acknowledgement is surfaced' );
$wpdb->fail = 'records_read';
check( AIN_Assessment_Observation::rest_observation_records( new Request() )->status === 503, 'Failed pull is surfaced' );
$wpdb->fail = '';
$template = new Request( array( 'trs' => 'TRS1', 'checklist' => array( array( 'task_description' => 'Custom', 'criteria' => 'Test' ) ) ) );
check( AIN_Assessment_Observation::rest_observation_sync_template( $template )->status === 200, 'Template sync succeeds' );
check( AIN_Assessment_Observation::rest_observation_details( new Request( array( 'trs' => 'TRS1' ) ) )->data['criteria'][0]['task_description'] === 'Custom', 'Custom criteria loaded' );
check( AIN_Assessment_Observation::rest_observation_submit( new Request( $payload ) )->status === 409 && count( $wpdb->observations ) === 2, 'Form with stale template rejected after replacement' );
$before = $wpdb->templates;
$wpdb->fail = 'template_insert';
check( AIN_Assessment_Observation::rest_observation_sync_template( $template )->status === 503 && $wpdb->templates === $before, 'Failed replacement rolls back original template' );
$wpdb->fail = 'delete';
check( AIN_Assessment_Observation::rest_observation_sync_template( $template )->status === 503 && $wpdb->templates === $before, 'Failed delete is surfaced' );
$wpdb->fail = '';
$wpdb->engine = 'MyISAM';
check( AIN_Assessment_Observation::rest_observation_sync_template( $template )->status === 503 && $wpdb->templates === $before, 'Nontransactional storage fails closed' );
$wpdb->engine = 'InnoDB';
check( AIN_Assessment_Observation::rest_observation_sync_template( new Request( array( 'trs' => 'TRS1', 'checklist' => array( 'bad' ) ) ) )->status === 400 && $wpdb->templates === $before, 'Malformed template does not delete data' );
$wpdb->fail = 'session_read';
check( AIN_Assessment_Observation::rest_observation_details( new Request( array( 'trs' => 'TRS1' ) ) )->status === 503, 'Session read errors are surfaced' );
$_GET = array( 'trs' => '</script><script>alert(1)</script>', 'supervisor' => array( 'bad' ) );
$html = ( new AIN_Assessment_Observation_View() )->render_ojt_observation_shortcode();
$normalized_html = str_replace( '\\/', '/', $html );
check( strpos( $normalized_html, '/wp-json/ain-assessment/v1/observation' ) !== false && strpos( $html, 'Assessment Recorded (Pending Sync)' ) !== false && strpos( $normalized_html, '/wp-json/scwp/v1/observation' ) === false, 'View targets pilot and does not claim sync' );
check( strpos( $html, '</script><script>alert(1)</script>' ) === false, 'View escapes query data' );
echo "Observation tests passed: {$checks} checks\n";
