<?php

require __DIR__ . '/../../../Secret_Code_WPPlugin_Copy/tests/clock-events-test.php';

function add_action( ...$args ) {}
function add_shortcode( ...$args ) {}
function register_rest_route( $namespace, $route, $args ) {
	$GLOBALS['routes'][] = array( $namespace, $route, $args );
}
function wp_unslash( $value ) { return $value; }
function esc_url( $value ) { return htmlspecialchars( $value, ENT_QUOTES ); }
function esc_attr( $value ) { return htmlspecialchars( $value, ENT_QUOTES ); }
function esc_html( $value ) { return htmlspecialchars( $value, ENT_QUOTES ); }
function esc_url_raw( $value ) { return $value; }
function esc_js( $value ) { return addslashes( $value ); }
function add_query_arg( $key, $value, $url ) { return $url . '?' . $key . '=' . $value; }
function plugins_url( $path, $plugin ) { return '/plugin/' . $path; }
function plugin_dir_path( $file ) { return dirname( $file ) . '/'; }
function plugin_dir_url( $file ) { return '/plugin/'; }
function rest_url( $path ) { return '/wp-json/' . $path; }
function wp_json_encode( $value ) { return json_encode( $value ); }

class PortalTestDB extends FakeDB {
	public $roster;
	public $session_error = false;

	public function get_row( $query ) {
		if ( is_array( $query ) && strpos( $query[0], 'SELECT trs, title, venue, trainer, date_from, participants_json' ) !== false ) {
			$this->last_error = $this->session_error ? 'database failure' : '';
			if ( $this->session_error || $query[1][0] !== 'TRS1' ) {
				return null;
			}
			return (object) array(
				'trs' => 'TRS1', 'title' => 'Training', 'venue' => 'Room', 'trainer' => 'Trainer',
				'date_from' => '2026-11-29', 'participants_json' => $this->roster,
			);
		}
		return parent::get_row( $query );
	}
}

require __DIR__ . '/../ain-assessment-portal.php';
$wpdb = new PortalTestDB();
$wpdb->roster = json_encode( array( array( 'emp_no' => '00123', 'emp_name' => 'Test', 'department' => 'Dept', 'supervisor' => 'Boss' ) ) );
$settings = array( 'api_token' => 'private-test-token' );
$now = '2026-11-29 08:15:00';
$request = new Request( array( 'trs' => 'TRS1', 'emp_no' => '123' ) );
$verified = AIN_Assessment_Attendance::verify( $request );
assert_test( $verified->get_status() === 200 && $verified->data['emp_no'] === '00123' && $verified->data['direction'] === 'IN', 'Registered participant is canonicalized and starts IN' );
$submit = new Request( array( 'trs' => 'TRS1', 'emp_no' => '00123', 'state_token' => $verified->data['state_token'], 'request_id' => id_for( 41 ) ) );
assert_test( AIN_Assessment_Attendance::checkin( $submit )->data['direction'] === 'IN', 'IN creates an event' );
assert_test( AIN_Assessment_Attendance::checkin( $submit )->data['direction'] === 'IN' && count( $wpdb->events ) === 1, 'Retry is idempotent' );
$verified = AIN_Assessment_Attendance::verify( $request );
assert_test( $verified->data['direction'] === 'OUT' && $verified->data['clock_in_at'] === $now, 'Second verification requests OUT and shows prior IN' );
$out = new Request( array( 'trs' => 'TRS1', 'emp_no' => '00123', 'state_token' => $verified->data['state_token'], 'request_id' => id_for( 42 ) ) );
assert_test( AIN_Assessment_Attendance::checkin( $out )->data['direction'] === 'OUT', 'Confirmed clock-out is saved' );
assert_test( AIN_Assessment_Attendance::verify( new Request( array( 'trs' => 'TRS1', 'emp_no' => '999' ) ) )->get_status() === 403, 'Unregistered employee is rejected' );
$wpdb->roster = json_encode( array( array( 'emp_no' => '123', 'name' => 'First' ), array( 'emp_no' => '00123', 'name' => 'Second' ) ) );
assert_test( AIN_Assessment_Attendance::verify( $request )->get_status() === 403, 'Ambiguous aliases are rejected' );
$wpdb->roster = '{invalid';
assert_test( AIN_Assessment_Attendance::verify( $request )->get_status() === 503, 'Invalid roster fails closed' );
$wpdb->session_error = true;
assert_test( AIN_Assessment_Attendance::verify( $request )->get_status() === 503, 'Database failures are reported' );
AIN_Assessment_Attendance::register_routes();
assert_test( count( $GLOBALS['routes'] ) === 4 && count( array_filter( $GLOBALS['routes'], function ( $route ) { return $route[0] !== 'ain-assessment/v1'; } ) ) === 0, 'Pilot registers only its own namespace' );
$_GET['trs'] = 'TRS1';
$html = AIN_Assessment_Attendance::render();
foreach ( array( 'txtEmpNo', 'btnVerifyEmp', 'cardEmpVerify', 'cardClockOut', 'btnConfirmEmp', 'btnCancelEmp',
	'scwpErrorBox', 'btnCancelClock', 'btnYesClock', 'clockInTime', 'scwpPortalLoading', 'scwpPortalContent',
	'lblTrsTitle', 'lblTrsCode', 'lblTrsVenue', 'lblTrsTrainer', 'valEmpName', 'valEmpDept', 'valEmpSuper',
	'lblSuccessTraining', 'lblSuccessTrs', 'lblSuccessName', 'lblSuccessTime', 'scwpSuccessScreen' ) as $id ) {
	assert_test( substr_count( $html, 'id="' . $id . '"' ) === 1, 'Rendered portal contains ' . $id );
}
assert_test( strpos( $html, '/wp-json/ain-assessment/v1/self-attendance' ) !== false, 'Rendered portal targets its own routes' );
echo "Assessment attendance tests passed\n";
