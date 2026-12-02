<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'AIN_Assessment_Clock_Events' ) ) {
class AIN_Assessment_Clock_Events {
	const VERSION = '1';

	public static function install() {
		if ( ! current_user_can( 'manage_options' ) || get_option( 'scwp_clock_schema_version' ) === self::VERSION ) {
			return;
		}
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$table = $wpdb->prefix . 'aintims_clock_events';
		$charset = $wpdb->get_charset_collate();
		dbDelta( "CREATE TABLE {$table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			trs varchar(50) NOT NULL,
			emp_no varchar(50) NOT NULL,
			direction varchar(3) NOT NULL,
			scanned_at datetime NOT NULL,
			request_id char(36) NOT NULL,
			attendance_id bigint(20) unsigned DEFAULT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY request_id (request_id),
			KEY employee_day (trs,emp_no,scanned_at)
		) ENGINE=InnoDB {$charset};" );
		if ( self::schema_ready() ) {
			update_option( 'scwp_clock_schema_version', self::VERSION );
		}
	}

	private static function fail( $message, $status = 503 ) {
		return new WP_REST_Response( array( 'success' => false, 'error' => $message ), $status );
	}

	private static function log_exception( $operation, $exception ) {
		$known = array(
			'Clock state unavailable.', 'Invalid clock state.', 'Attendance state unavailable.',
			'Transaction failed.', 'Retry lookup failed.', 'Rollback failed.', 'Commit failed.',
			'Attendance lookup failed.', 'Attendance insert failed.', 'Clock insert failed.',
		);
		$reason = in_array( $exception->getMessage(), $known, true ) ? $exception->getMessage() : 'Unexpected exception.';
		error_log( 'SCWP clock ' . $operation . ': ' . $reason );
	}

	private static function schema_ready() {
		global $wpdb;
		$events = $wpdb->prefix . 'aintims_clock_events';
		$attendance = $wpdb->prefix . 'aintims_attendance';
		foreach ( array( $events, $attendance ) as $table ) {
			$status = $wpdb->get_row( $wpdb->prepare( 'SHOW TABLE STATUS LIKE %s', $wpdb->esc_like( $table ) ) );
			if ( $wpdb->last_error || ! $status || $status->Name !== $table || strcasecmp( $status->Engine, 'InnoDB' ) !== 0 ) {
				return false;
			}
		}
		$columns = $wpdb->get_col( "SHOW COLUMNS FROM `{$events}`", 0 );
		if ( $wpdb->last_error || array_diff( array( 'id', 'trs', 'emp_no', 'direction', 'scanned_at', 'request_id', 'attendance_id' ), $columns ) ) {
			return false;
		}
		$indexes = $wpdb->get_results( "SHOW INDEX FROM `{$events}`" );
		if ( $wpdb->last_error ) {
			return false;
		}
		$unique = array();
		foreach ( $indexes as $index ) {
			if ( (int) $index->Non_unique === 0 ) {
				$unique[ $index->Key_name ][ (int) $index->Seq_in_index ] = $index->Sub_part === null ? $index->Column_name : null;
			}
		}
		if ( ! isset( $unique['PRIMARY'] ) || count( $unique['PRIMARY'] ) !== 1 || reset( $unique['PRIMARY'] ) !== 'id' ) {
			return false;
		}
		foreach ( $unique as $parts ) {
			if ( count( $parts ) === 1 && reset( $parts ) === 'request_id' ) {
				return true;
			}
		}
		return false;
	}

	private static function identity( $value ) {
		return ltrim( strtoupper( trim( $value ) ), '0' );
	}

	private static function state( $trs, $emp, $now ) {
		global $wpdb;
		$day = substr( $now, 0, 10 );
		$end = gmdate( 'Y-m-d', strtotime( $day . ' +1 day UTC' ) );
		$events = $wpdb->prefix . 'aintims_clock_events';
		$attendance = $wpdb->prefix . 'aintims_attendance';
		$last = $wpdb->get_row( $wpdb->prepare(
			"SELECT id, direction FROM `{$events}` WHERE trs = %s AND UPPER(TRIM(LEADING '0' FROM TRIM(emp_no))) = %s AND scanned_at >= %s AND scanned_at < %s ORDER BY id DESC LIMIT 1",
			$trs, $emp, $day . ' 00:00:00', $end . ' 00:00:00'
		) );
		if ( $wpdb->last_error ) {
			throw new Exception( 'Clock state unavailable.' );
		}
		if ( $last && ! in_array( $last->direction, array( 'IN', 'OUT' ), true ) ) {
			throw new Exception( 'Invalid clock state.' );
		}
		$legacy = $wpdb->get_row( $wpdb->prepare(
			"SELECT id, checkin_at FROM `{$attendance}` WHERE trs = %s AND UPPER(TRIM(LEADING '0' FROM TRIM(emp_no))) = %s AND checkin_at >= %s AND checkin_at < %s ORDER BY checkin_at DESC, id DESC LIMIT 1",
			$trs, $emp, $day . ' 00:00:00', $end . ' 00:00:00'
		) );
		if ( $wpdb->last_error ) {
			throw new Exception( 'Attendance state unavailable.' );
		}
		$direction = $last ? ( $last->direction === 'IN' ? 'OUT' : 'IN' ) : ( $legacy ? 'OUT' : 'IN' );
		$in_time = null;
		if ( $direction === 'OUT' ) {
			if ( $last ) {
				$in_time = $wpdb->get_var( $wpdb->prepare( "SELECT scanned_at FROM `{$events}` WHERE id = %d", $last->id ) );
				if ( $wpdb->last_error || ! $in_time ) {
					throw new Exception( 'Clock state unavailable.' );
				}
			} else {
				$in_time = $legacy->checkin_at;
			}
		}
		$version = implode( '|', array( $trs, $emp, $day, $last ? $last->id : 0, $legacy ? $legacy->id : 0, $direction ) );
		return array( 'direction' => $direction, 'clock_in_at' => $in_time, 'state_token' => hash_hmac( 'sha256', $version, wp_salt( 'auth' ) ) );
	}

	public static function verified_state( $trs, $emp ) {
		if ( ! trim( $trs ) || ! self::identity( $emp ) ) {
			return self::fail( 'TRS and Employee number are required.', 400 );
		}
		if ( ! self::schema_ready() ) {
			return self::fail( 'Clock service is not configured.' );
		}
		try {
			return self::state( trim( $trs ), self::identity( $emp ), current_time( 'mysql' ) );
		} catch ( Throwable $e ) {
			self::log_exception( 'state', $e );
			return self::fail( 'Clock state unavailable.' );
		}
	}

	public static function submit( $request, $gate ) {
		global $wpdb;
		$trs = trim( sanitize_text_field( $request->get_param( 'trs' ) ) );
		$raw_emp = trim( sanitize_text_field( $request->get_param( 'emp_no' ) ) );
		$emp = self::identity( $raw_emp );
		$id = strtolower( trim( (string) $request->get_param( 'request_id' ) ) );
		$token = (string) $request->get_param( 'state_token' );
		if ( ! $trs || ! $emp || strlen( $trs ) > 50 || strlen( $emp ) > 50 || ! preg_match( '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/D', $id ) || ! preg_match( '/^[0-9a-f]{64}$/D', $token ) ) {
			return self::fail( 'Invalid clock request.', 400 );
		}
		if ( ! self::schema_ready() ) {
			return self::fail( 'Clock service is not configured.' );
		}
		// Reuse each plugin copy's existing identity and registration rules.
		$verification = $gate->rest_self_attendance_verify( $request );
		if ( $verification->get_status() !== 200 ) {
			return $verification;
		}
		$verified = $verification->get_data();
		$canonical_emp = $verified['emp_no'];
		if ( self::identity( $canonical_emp ) !== $emp ) {
			return self::fail( 'Employee identity changed. Please verify again.', 409 );
		}
		$events = $wpdb->prefix . 'aintims_clock_events';
		$attendance = $wpdb->prefix . 'aintims_attendance';
		// Serialize all clock writes, including aliases equal under the database collation.
		$lock = 'scwp:' . substr( hash( 'sha256', $wpdb->dbname . "\0" . $wpdb->prefix ), 0, 59 );
		if ( (string) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 10)', $lock ) ) !== '1' ) {
			return self::fail( 'Clock service is busy. Please retry.' );
		}
		$transaction = false;
		try {
			if ( false === $wpdb->query( 'START TRANSACTION' ) ) {
				throw new Exception( 'Transaction failed.' );
			}
			$transaction = true;
			$prior = $wpdb->get_row( $wpdb->prepare( "SELECT trs, emp_no, direction, scanned_at, request_id, attendance_id FROM `{$events}` WHERE request_id = %s", $id ) );
			if ( $wpdb->last_error ) {
				throw new Exception( 'Retry lookup failed.' );
			}
			if ( $prior ) {
				if ( $prior->trs !== $trs || self::identity( $prior->emp_no ) !== $emp ) {
					if ( false === $wpdb->query( 'ROLLBACK' ) ) {
						throw new Exception( 'Rollback failed.' );
					}
					$transaction = false;
					return self::fail( 'Request ID already used.', 409 );
				}
				if ( false === $wpdb->query( 'COMMIT' ) ) {
					throw new Exception( 'Commit failed.' );
				}
				$transaction = false;
				return new WP_REST_Response( array( 'success' => true, 'direction' => $prior->direction, 'scanned_at' => $prior->scanned_at ), 200 );
			}
			$now = current_time( 'mysql' );
			$state = self::state( $trs, $emp, $now );
			if ( ! hash_equals( $state['state_token'], $token ) ) {
				if ( false === $wpdb->query( 'ROLLBACK' ) ) {
					throw new Exception( 'Rollback failed.' );
				}
				$transaction = false;
				return self::fail( 'Clock state changed. Please verify again.', 409 );
			}
			$attendance_id = null;
			if ( $state['direction'] === 'IN' ) {
				$existing = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM `{$attendance}` WHERE trs = %s AND UPPER(TRIM(LEADING '0' FROM TRIM(emp_no))) = %s LIMIT 1", $trs, $emp ) );
				if ( $wpdb->last_error ) {
					throw new Exception( 'Attendance lookup failed.' );
				}
				if ( ! $existing ) {
					$result = $wpdb->insert( $attendance, array(
						'trs' => $trs, 'emp_no' => $canonical_emp, 'emp_name' => $verified['name'],
						'checkin_at' => $now, 'ip_address' => sanitize_text_field( $_SERVER['REMOTE_ADDR'] ?? '' ),
						'user_agent' => sanitize_text_field( substr( $_SERVER['HTTP_USER_AGENT'] ?? '', 0, 250 ) ),
						'synced_to_aintims' => 0, 'created_at' => $now, 'updated_at' => $now,
					) );
					if ( false === $result ) {
						throw new Exception( 'Attendance insert failed.' );
					}
					$attendance_id = (int) $wpdb->insert_id;
				}
			}
			if ( false === $wpdb->insert( $events, array( 'trs' => $trs, 'emp_no' => $canonical_emp, 'direction' => $state['direction'], 'scanned_at' => $now, 'request_id' => $id, 'attendance_id' => $attendance_id ) ) ) {
				throw new Exception( 'Clock insert failed.' );
			}
			if ( false === $wpdb->query( 'COMMIT' ) ) {
				throw new Exception( 'Commit failed.' );
			}
			$transaction = false;
			return new WP_REST_Response( array( 'success' => true, 'direction' => $state['direction'], 'scanned_at' => $now ), 200 );
		} catch ( Throwable $e ) {
			self::log_exception( 'submit', $e );
			if ( $transaction && false === $wpdb->query( 'ROLLBACK' ) ) {
				error_log( 'SCWP clock rollback failed; transaction outcome is uncertain.' );
			}
			return self::fail( 'Clock could not be saved. Retry with the same request.' );
		} finally {
			$wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $lock ) );
		}
	}

	public static function authorize( $request ) {
		$settings = get_option( 'scwp_settings' );
		$expected = is_array( $settings ) && isset( $settings['api_token'] ) && is_string( $settings['api_token'] ) ? $settings['api_token'] : '';
		$provided = (string) $request->get_header( 'X-API-Token' );
		if ( trim( $expected ) === '' || $provided === '' || ! hash_equals( $expected, $provided ) ) {
			return new WP_Error( 'scwp_unauthorized', 'Unauthorized.', array( 'status' => 401 ) );
		}
		return true;
	}

	public static function records( $request ) {
		global $wpdb;
		$trs = trim( sanitize_text_field( $request->get_param( 'trs' ) ) );
		if ( ! $trs ) {
			return self::fail( 'TRS is required.', 400 );
		}
		if ( ! self::schema_ready() ) {
			return self::fail( 'Clock service is not configured.' );
		}
		$table = $wpdb->prefix . 'aintims_clock_events';
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT trs, emp_no, direction, scanned_at, request_id, attendance_id FROM `{$table}` WHERE trs = %s ORDER BY id ASC", $trs ), ARRAY_A );
		if ( $wpdb->last_error ) {
			return self::fail( 'Clock events unavailable.' );
		}
		foreach ( $rows as &$row ) {
			$row['attendance_id'] = $row['attendance_id'] === null ? null : (int) $row['attendance_id'];
		}
		return new WP_REST_Response( array( 'success' => true, 'events' => $rows ), 200 );
	}
}
}
