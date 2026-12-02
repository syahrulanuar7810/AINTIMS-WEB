<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AIN_Assessment_Attendance {
	private static function error( $message, $status ) {
		return new WP_REST_Response( array( 'success' => false, 'error' => $message ), $status );
	}

	private static function identity( $employee ) {
		return ltrim( strtoupper( trim( $employee ) ), '0' );
	}

	public static function register_routes() {
		$base = '/self-attendance/';
		register_rest_route( 'ain-assessment/v1', $base . 'session', array(
			'methods' => 'GET', 'callback' => array( __CLASS__, 'session' ), 'permission_callback' => '__return_true',
		) );
		register_rest_route( 'ain-assessment/v1', $base . 'verify', array(
			'methods' => 'POST', 'callback' => array( __CLASS__, 'verify' ), 'permission_callback' => '__return_true',
		) );
		register_rest_route( 'ain-assessment/v1', $base . 'checkin', array(
			'methods' => 'POST', 'callback' => array( __CLASS__, 'checkin' ), 'permission_callback' => '__return_true',
		) );
		register_rest_route( 'ain-assessment/v1', $base . 'clock-events', array(
			'methods' => 'GET', 'callback' => array( 'AIN_Assessment_Clock_Events', 'records' ),
			'permission_callback' => array( 'AIN_Assessment_Clock_Events', 'authorize' ),
		) );
	}

	private static function find_session( $trs ) {
		global $wpdb;
		$table = $wpdb->prefix . 'aintims_sessions';
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT trs, title, venue, trainer, date_from, participants_json FROM `{$table}` WHERE trs = %s LIMIT 1", $trs ) );
		if ( $wpdb->last_error ) {
			error_log( 'AIN Assessment Portal: unable to read the attendance session.' );
			return self::error( 'Session information is temporarily unavailable.', 503 );
		}
		return $row ?: self::error( 'Training session not found.', 404 );
	}

	public static function session( $request ) {
		$trs = trim( sanitize_text_field( $request->get_param( 'trs' ) ) );
		if ( $trs === '' ) {
			return self::error( 'TRS is required.', 400 );
		}
		$session = self::find_session( $trs );
		if ( $session instanceof WP_REST_Response ) {
			return $session;
		}
		return new WP_REST_Response( array(
			'success' => true, 'trs' => $session->trs, 'title' => $session->title,
			'venue' => $session->venue, 'trainer' => $session->trainer, 'date' => $session->date_from,
		), 200 );
	}

	public static function participant( $request ) {
		$trs = trim( sanitize_text_field( $request->get_param( 'trs' ) ) );
		$employee = trim( sanitize_text_field( $request->get_param( 'emp_no' ) ) );
		$identity = self::identity( $employee );
		if ( $trs === '' || $identity === '' ) {
			return self::error( 'TRS and employee number are required.', 400 );
		}
		$session = self::find_session( $trs );
		if ( $session instanceof WP_REST_Response ) {
			return $session;
		}
		$participants = json_decode( $session->participants_json, true );
		if ( ! is_array( $participants ) ) {
			error_log( 'AIN Assessment Portal: attendance roster is unavailable or invalid.' );
			return self::error( 'Training roster is temporarily unavailable.', 503 );
		}
		$matches = array();
		foreach ( $participants as $participant ) {
			if ( ! is_array( $participant ) ) {
				continue;
			}
			$number = trim( (string) ( $participant['emp_no'] ?? $participant['empno'] ?? '' ) );
			if ( $number !== '' && self::identity( $number ) === $identity ) {
				$matches[] = $participant;
			}
		}
		if ( count( $matches ) !== 1 ) {
			return self::error( count( $matches ) ? 'Employee number is ambiguous. Please contact TND.' : 'You are not registered for this training. Please contact TND.', 403 );
		}
		$participant = $matches[0];
		$canonical = trim( (string) ( $participant['emp_no'] ?? $participant['empno'] ?? '' ) );
		$name = trim( (string) ( $participant['emp_name'] ?? '' ) ) ?: trim( (string) ( $participant['name'] ?? '' ) );
		if ( $name === '' ) {
			return self::error( 'Employee details are incomplete. Please contact TND.', 503 );
		}
		return new WP_REST_Response( array(
			'success' => true,
			'emp_no' => $canonical,
			'name' => $name,
			'department' => trim( (string) ( $participant['department'] ?? $participant['dept'] ?? '' ) ) ?: 'General Staff',
			'supervisor' => trim( (string) ( $participant['supervisor'] ?? $participant['supervisor_name'] ?? '' ) ) ?: 'Department Head',
		), 200 );
	}

	public static function verify( $request ) {
		$participant = self::participant( $request );
		if ( $participant->get_status() !== 200 ) {
			return $participant;
		}
		$data = $participant->get_data();
		$clock = AIN_Assessment_Clock_Events::verified_state( trim( sanitize_text_field( $request->get_param( 'trs' ) ) ), $data['emp_no'] );
		if ( $clock instanceof WP_REST_Response ) {
			return $clock;
		}
		return new WP_REST_Response( array_merge( $clock, $data ), 200 );
	}

	public function rest_self_attendance_verify( $request ) {
		return self::verify( $request );
	}

	public static function checkin( $request ) {
		return AIN_Assessment_Clock_Events::submit( $request, new self() );
	}

	public static function render() {
		$trs = isset( $_GET['trs'] ) ? sanitize_text_field( wp_unslash( $_GET['trs'] ) ) : '';
		ob_start();
		?>
		<div class="ain-assessment-attendance">
			<style>
				.ain-assessment-attendance { max-width: 520px; margin: 24px auto; padding: 20px; font-family: sans-serif; background: #fff; border: 1px solid #cbd5e1; border-radius: 12px; }
				.ain-assessment-attendance label, .ain-assessment-attendance input, .ain-assessment-attendance button { display: block; margin: 10px 0; }
				.ain-assessment-attendance input { width: 100%; box-sizing: border-box; padding: 10px; }
				.ain-assessment-attendance button { padding: 10px 16px; }
				.ain-assessment-attendance dialog { max-width: calc(100% - 32px); border-radius: 8px; }
				.ain-assessment-attendance dialog::backdrop { background: rgba(15, 23, 42, .65); }
				#scwpErrorBox { color: #b91c1c; }
			</style>
			<h2>Training attendance</h2>
			<?php if ( $trs === '' ) : ?>
				<p>Open the attendance QR code for your training session.</p>
			<?php else : ?>
				<p id="scwpPortalLoading">Loading session...</p>
				<p id="scwpErrorBox" role="alert" style="display:none"></p>
				<div id="scwpPortalContent" style="display:none">
					<h3 id="lblTrsTitle"></h3>
					<p>Session: <span id="lblTrsCode"></span><br>Venue: <span id="lblTrsVenue"></span><br>Trainer: <span id="lblTrsTrainer"></span></p>
					<label for="txtEmpNo">Employee number</label>
					<input id="txtEmpNo" maxlength="50" autocomplete="off">
					<button type="button" id="btnVerifyEmp">Verify Details</button>
					<dialog id="cardClockOut" aria-labelledby="clockOutTitle" aria-describedby="clockOutDescription">
						<h3 id="clockOutTitle">Clock out?</h3>
						<p id="clockOutDescription">You clocked in today at <strong id="clockInTime"></strong>. Select Yes to confirm your identity and record your clock-out, or Cancel to record nothing.</p>
						<button type="button" id="btnCancelClock" autofocus>Cancel</button>
						<button type="button" id="btnYesClock">Yes</button>
					</dialog>
					<div id="cardEmpVerify" style="display:none">
						<h3>Confirm participant identity</h3>
						<p>Name: <span id="valEmpName"></span><br>Department: <span id="valEmpDept"></span><br>Supervisor: <span id="valEmpSuper"></span></p>
						<button type="button" id="btnCancelEmp">Cancel</button>
						<button type="button" id="btnConfirmEmp">Confirm &amp; Record Attendance</button>
					</div>
				</div>
				<div id="scwpSuccessScreen" style="display:none">
					<h3>Attendance recorded</h3>
					<p>Training: <span id="lblSuccessTraining"></span><br>Session: <span id="lblSuccessTrs"></span><br>Name: <span id="lblSuccessName"></span><br>Time: <span id="lblSuccessTime"></span></p>
				</div>
				<script src="<?php echo esc_url( add_query_arg( 'ver', '0.3.0', plugins_url( 'assets/js/attendance.js', dirname( __DIR__ ) . '/ain-assessment-portal.php' ) ) ); ?>" data-trs="<?php echo esc_attr( $trs ); ?>" data-rest-url="<?php echo esc_url( rest_url( 'ain-assessment/v1/self-attendance' ) ); ?>"></script>
			<?php endif; ?>
		</div>
		<?php
		return ob_get_clean();
	}
}
