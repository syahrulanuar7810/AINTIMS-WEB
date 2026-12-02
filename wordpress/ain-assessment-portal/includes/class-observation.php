<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AIN_Assessment_Observation {
	private static function error( $message, $status = 503 ) {
		return new WP_REST_Response( array( 'success' => false, 'error' => $message ), $status );
	}

	public static function register_routes() {
		foreach ( array(
			'details' => array( 'GET', 'rest_observation_details', '__return_true' ),
			'submit' => array( 'POST', 'rest_observation_submit', '__return_true' ),
			'records' => array( 'GET', 'rest_observation_records', array( 'AIN_Assessment_Clock_Events', 'authorize' ) ),
			'mark-synced' => array( 'POST', 'rest_observation_mark_synced', array( 'AIN_Assessment_Clock_Events', 'authorize' ) ),
			'sync-template' => array( 'POST', 'rest_observation_sync_template', array( 'AIN_Assessment_Clock_Events', 'authorize' ) ),
		) as $path => $route ) {
			register_rest_route( 'ain-assessment/v1', '/observation/' . $path, array(
				'methods' => $route[0], 'callback' => array( __CLASS__, $route[1] ), 'permission_callback' => $route[2],
			) );
		}
	}

	private static function text( $value ) {
		return is_string( $value ) ? trim( sanitize_text_field( $value ) ) : '';
	}

	private static function fits( $value, $limit ) {
		return is_string( $value ) && preg_match( '//u', $value ) && preg_match_all( '/./us', $value ) <= $limit;
	}

	private static function db_check() {
		global $wpdb;
		if ( $wpdb->last_error ) {
			throw new RuntimeException( 'Observation database operation failed.' );
		}
	}

	private static function table_exists( $table ) {
		global $wpdb;
		$found = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) );
		self::db_check();
		return $found === $table;
	}

	private static function template_lock( $trs ) {
		global $wpdb;
		return 'ain_obs_' . substr( hash( 'sha256', $wpdb->prefix . 'aintims_observation_templates:' . $trs ), 0, 48 );
	}

	private static function trainee_from_roster( $session, $employee ) {
		$identity = ltrim( strtoupper( $employee ), '0' );
		if ( $identity === '' ) {
			return self::error( 'Invalid trainee employee number.', 400 );
		}
		$participants = is_string( $session->participants_json ?? null ) ? json_decode( $session->participants_json, true ) : null;
		if ( ! is_array( $participants ) || array_values( $participants ) !== $participants ) {
			return self::error( 'Training roster is temporarily unavailable.', 503 );
		}
		$matches = array();
		foreach ( $participants as $participant ) {
			if ( ! is_array( $participant ) ) {
				return self::error( 'Training roster is temporarily unavailable.', 503 );
			}
			$number = $participant['emp_no'] ?? $participant['empno'] ?? null;
			if ( ! is_string( $number ) && ! is_int( $number ) ) {
				return self::error( 'Training roster is temporarily unavailable.', 503 );
			}
			$number = trim( (string) $number );
			if ( $number === '' || ! self::fits( $number, 30 ) || self::text( $number ) !== $number || ltrim( strtoupper( $number ), '0' ) === '' ) {
				return self::error( 'Training roster is temporarily unavailable.', 503 );
			}
			if ( ltrim( strtoupper( $number ), '0' ) === $identity ) {
				$matches[] = array( $number, $participant );
			}
		}
		if ( count( $matches ) !== 1 ) {
			return self::error( count( $matches ) ? 'Trainee employee number is ambiguous.' : 'Trainee is not registered for this training.', 403 );
		}
		return $matches[0];
	}

	private static function get_default_tnd_criteria() {
		return array(
			array(
				'task_description' => 'Understands the objective and purpose of the training',
				'criteria'         => 'Employee can explain the purpose, objective and expected outcome of the task/process',
			),
			array(
				'task_description' => 'Understands the process flow and work procedure',
				'criteria'         => 'Employee can explain the sequence of activities and key steps required to perform the task',
			),
			array(
				'task_description' => 'Performs the task according to the applicable SOP / Work Instruction',
				'criteria'         => 'Employee performs the task correctly and follows the current approved SOP/WI or established work process',
			),
			array(
				'task_description' => 'Demonstrates correct use of system, tools or equipment',
				'criteria'         => 'Employee can correctly use the relevant system, equipment, tools or forms required to perform the task',
			),
			array(
				'task_description' => 'Applies Good Documentation Practice (GDocP) and Data Integrity requirements',
				'criteria'         => 'Employee records information accurately, completely, legibly and contemporaneously, where applicable',
			),
			array(
				'task_description' => 'Completes the task accurately and within the required timeframe',
				'criteria'         => 'Employee completes the assigned task correctly within the expected time without compromising quality or compliance',
			),
			array(
				'task_description' => 'Demonstrates ability to identify and respond to errors/deviations',
				'criteria'         => 'Employee knows what to do when an error, discrepancy, abnormal condition or deviation is identified, including escalation where required',
			),
			array(
				'task_description' => 'Performs the task with minimal supervision',
				'criteria'         => 'Employee is able to perform the task correctly with minimal guidance after training',
			),
			array(
				'task_description' => 'Demonstrates understanding of safety and compliance requirements',
				'criteria'         => 'Employee follows applicable safety, GMP, regulatory and departmental requirements related to the task',
			),
			array(
				'task_description' => 'Overall competency demonstrated',
				'criteria'         => 'Employee demonstrates sufficient knowledge, skill and understanding to perform the assigned task independently',
			),
		);
	}

	private static function resolve_aintims_emp_name( $emp_no, $trs ) {
		global $wpdb;
		$unpadded = ltrim( $emp_no, '0' );
		$padded = str_pad( $unpadded, 5, '0', STR_PAD_LEFT );
		$sessions = $wpdb->prefix . 'aintims_sessions';
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT participants_json FROM `{$sessions}` WHERE trs = %s LIMIT 1", $trs ) );
		self::db_check();
		if ( $row && ! empty( $row->participants_json ) ) {
			$parts = json_decode( $row->participants_json, true );
			if ( ! is_array( $parts ) ) {
				throw new RuntimeException( 'Invalid roster.' );
			}
			foreach ( $parts as $p ) {
				if ( is_array( $p ) && isset( $p['emp_no'], $p['emp_name'] ) && is_scalar( $p['emp_no'] ) && is_string( $p['emp_name'] )
					&& in_array( trim( (string) $p['emp_no'] ), array( $emp_no, $unpadded, $padded ), true ) && trim( $p['emp_name'] ) !== '' ) {
					return trim( $p['emp_name'] );
				}
			}
		}
		$employees = $wpdb->prefix . 'aintims_employees';
		if ( self::table_exists( $employees ) ) {
			$row = $wpdb->get_row( $wpdb->prepare( "SELECT emp_name FROM `{$employees}` WHERE emp_no = %s OR emp_no = %s OR emp_no = %s LIMIT 1", $emp_no, $unpadded, $padded ) );
			self::db_check();
			if ( $row && ! empty( $row->emp_name ) ) {
				return trim( $row->emp_name );
			}
		}
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT display_name FROM `{$wpdb->users}` WHERE user_login = %s OR user_login = %s OR user_login = %s LIMIT 1", $emp_no, $unpadded, $padded ) );
		self::db_check();
		return $row && ! empty( $row->display_name ) ? trim( $row->display_name ) : $emp_no;
	}

	private static function criteria( $trs ) {
		global $wpdb;
		$table = $wpdb->prefix . 'aintims_observation_templates';
		if ( ! self::table_exists( $table ) ) {
			throw new RuntimeException( 'Checklist table unavailable.' );
		}
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT task_description, criteria FROM `{$table}` WHERE trs = %s ORDER BY sort_order ASC, id ASC", $trs ) );
		self::db_check();
		if ( ! is_array( $rows ) ) {
			throw new RuntimeException( 'Checklist read failed.' );
		}
		if ( ! $rows ) {
			return self::get_default_tnd_criteria();
		}
		$items = array();
		foreach ( $rows as $row ) {
			if ( ! isset( $row->task_description ) || ! self::fits( $row->task_description, 500 ) || trim( $row->task_description ) === '' || ! self::fits( $row->criteria ?? '', 500 ) ) {
				throw new RuntimeException( 'Invalid checklist.' );
			}
			$items[] = array( 'task_description' => $row->task_description, 'criteria' => $row->criteria ?? '' );
		}
		if ( count( $items ) > 255 ) {
			throw new RuntimeException( 'Invalid checklist.' );
		}
		return $items;
	}

	public static function rest_observation_details( $request ) {
		global $wpdb;
		$trs = self::text( $request->get_param( 'trs' ) );
		$supervisor = $request->get_param( 'supervisor' );
		$trainee = $request->get_param( 'trainee' );
		if ( $trs === '' || ( $supervisor !== null && ! is_string( $supervisor ) ) || ( $trainee !== null && ! is_string( $trainee ) ) ) {
			return self::error( 'Valid TRS, supervisor and trainee values are required.', 400 );
		}
		$supervisor = self::text( $supervisor );
		$trainee = self::text( $trainee );
		try {
			$sessions = $wpdb->prefix . 'aintims_sessions';
			$session = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM `{$sessions}` WHERE trs = %s LIMIT 1", $trs ) );
			self::db_check();
			if ( ! $session ) {
				return self::error( 'Training session not found.', 404 );
			}
			$criteria = self::criteria( $trs );
			$sup_name = $supervisor !== '' ? self::resolve_aintims_emp_name( $supervisor, $trs ) : '';
			$trainee_name = $trainee !== '' ? self::resolve_aintims_emp_name( $trainee, $trs ) : '';
			$existing = null;
			$table = $wpdb->prefix . 'aintims_observations';
			if ( $trainee !== '' && self::table_exists( $table ) ) {
				$match = self::trainee_from_roster( $session, $trainee );
				$canonical = $match instanceof WP_REST_Response ? $trainee : $match[0];
				$existing = $wpdb->get_row( $wpdb->prepare( "SELECT id, compliance_rate, overall_result, evaluated_at, supervisor_emp_no, supervisor_name FROM `{$table}` WHERE trs = %s AND (trainee_emp_no = %s OR trainee_emp_no = %s) ORDER BY id DESC LIMIT 1", $trs, $trainee, $canonical ) );
				self::db_check();
			}
			return new WP_REST_Response( array(
				'success' => true, 'trs' => $trs,
				'title' => $session && ! empty( $session->title ) ? $session->title : 'On-Job Observation Session (' . $trs . ')',
				'date_from' => $session->date_from ?? '', 'trainer' => $session->trainer ?? '',
				'supervisor' => $supervisor, 'supervisor_name' => $sup_name,
				'trainee' => $trainee, 'trainee_name' => $trainee_name, 'criteria' => $criteria, 'existing' => $existing,
			), 200 );
		} catch ( RuntimeException $e ) {
			error_log( 'AIN observation details unavailable.' );
			return self::error( 'Observation details are temporarily unavailable.' );
		}
	}

	public static function rest_observation_submit( $request ) {
		global $wpdb;
		$trs = self::text( $request->get_param( 'trs' ) );
		$sup = self::text( $request->get_param( 'supervisor_emp_no' ) );
		$trainee = self::text( $request->get_param( 'trainee_emp_no' ) );
		$comments = $request->get_param( 'supervisor_comments' );
		$scores = $request->get_param( 'scores' );
		if ( $trs === '' || $sup === '' || $trainee === '' || ! self::fits( $trs, 30 ) || ! self::fits( $sup, 30 ) || ! self::fits( $trainee, 30 ) || ( $comments !== null && ! is_string( $comments ) )
			|| ! is_array( $scores ) || ! $scores || count( $scores ) > 255 || array_values( $scores ) !== $scores ) {
			return self::error( 'Valid TRS, supervisor, trainee and criteria scores are required.', 400 );
		}
		foreach ( $scores as $item ) {
			if ( ! is_array( $item ) || ! isset( $item['task_description'], $item['criteria'], $item['score'] )
				|| ! self::fits( $item['task_description'], 500 ) || self::text( $item['task_description'] ) === ''
				|| ! self::fits( $item['criteria'], 500 )
				|| ! ( is_int( $item['score'] ) || is_string( $item['score'] ) )
				|| ! in_array( (string) $item['score'], array( '1', '2', '3', '4' ), true ) ) {
				return self::error( 'Invalid checklist score or description.', 400 );
			}
		}
		try {
			$sessions = $wpdb->prefix . 'aintims_sessions';
			$session = $wpdb->get_row( $wpdb->prepare( "SELECT participants_json FROM `{$sessions}` WHERE trs = %s LIMIT 1", $trs ) );
			self::db_check();
			if ( ! $session ) {
				return self::error( 'Training session not found.', 404 );
			}
			$match = self::trainee_from_roster( $session, $trainee );
			if ( $match instanceof WP_REST_Response ) {
				return $match;
			}
			list( $trainee, $participant ) = $match;
			$sup_name = self::resolve_aintims_emp_name( $sup, $trs );
			$trainee_name = $participant['emp_name'] ?? '';
			if ( ! is_string( $trainee_name ) ) {
				throw new RuntimeException( 'Invalid trainee name.' );
			}
			$trainee_name = trim( $trainee_name );
			if ( $trainee_name === '' && isset( $participant['name'] ) ) {
				if ( ! is_string( $participant['name'] ) ) {
					throw new RuntimeException( 'Invalid trainee name.' );
				}
				$trainee_name = trim( $participant['name'] );
			}
			if ( $trainee_name === '' ) {
				$trainee_name = self::resolve_aintims_emp_name( $trainee, $trs );
			}
			if ( ! self::fits( $sup_name, 100 ) ) {
				throw new RuntimeException( 'Invalid supervisor name.' );
			}
			$lock = self::template_lock( $trs );
			$acquired = $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 5)', $lock ) );
			if ( $wpdb->last_error || (string) $acquired !== '1' ) {
				return self::error( 'Observation template is busy or unavailable.' );
			}
			try {
				$criteria = self::criteria( $trs );
				if ( count( $scores ) !== count( $criteria ) ) {
					return self::error( 'Assessment criteria changed or do not match. Reload the form.', 409 );
				}
				$items = array();
				$total = 0;
				foreach ( $scores as $index => $item ) {
					if ( $item['task_description'] !== $criteria[$index]['task_description'] || $item['criteria'] !== $criteria[$index]['criteria'] ) {
						return self::error( 'Assessment criteria changed or do not match. Reload the form.', 409 );
					}
					$score = (int) $item['score'];
					$total += $score;
					$items[] = array( 'task_description' => $criteria[$index]['task_description'], 'criteria' => $criteria[$index]['criteria'], 'score' => $score );
				}
				$json = wp_json_encode( $items );
				if ( $json === false ) {
					return self::error( 'Invalid checklist encoding.', 400 );
				}
				$max = count( $items ) * 4;
				$rate = round( $total / $max * 100, 2 );
				$result = $rate >= 75 ? 'COMPETENT' : 'NOT YET COMPETENT';
				$now = current_time( 'mysql' );
				$inserted = $wpdb->insert( $wpdb->prefix . 'aintims_observations', array(
					'trs' => $trs, 'supervisor_emp_no' => $sup, 'supervisor_name' => $sup_name,
					'trainee_emp_no' => $trainee, 'trainee_name' => $trainee_name, 'scores_json' => $json,
					'total_score' => $total, 'max_score' => $max, 'compliance_rate' => $rate, 'overall_result' => $result,
					'supervisor_comments' => sanitize_textarea_field( $comments ?? '' ), 'evaluated_at' => $now,
					'ip_address' => sanitize_text_field( $_SERVER['REMOTE_ADDR'] ?? '' ),
					'user_agent' => sanitize_text_field( substr( $_SERVER['HTTP_USER_AGENT'] ?? '', 0, 250 ) ),
					'synced_to_aintims' => 0, 'created_at' => $now, 'updated_at' => $now,
				) );
				if ( $inserted !== 1 || $wpdb->last_error || ! $wpdb->insert_id ) {
					throw new RuntimeException( 'Insert failed.' );
				}
				return new WP_REST_Response( array(
					'success' => true, 'id' => $wpdb->insert_id, 'trs' => $trs, 'trainee_emp_no' => $trainee,
					'trainee_name' => $trainee_name, 'supervisor_name' => $sup_name, 'total_score' => $total,
					'max_score' => $max, 'compliance_rate' => $rate, 'overall_result' => $result, 'evaluated_at' => $now,
				), 200 );
			} finally {
				$wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $lock ) );
			}
		} catch ( RuntimeException $e ) {
			error_log( 'AIN observation save failed.' );
			return self::error( 'Observation could not be saved.' );
		}
	}

	public static function rest_observation_records( $request ) {
		global $wpdb;
		$raw = $request->get_param( 'trs' );
		if ( $raw !== null && ( ! is_string( $raw ) || self::text( $raw ) === '' ) ) {
			return self::error( 'Invalid TRS.', 400 );
		}
		$table = $wpdb->prefix . 'aintims_observations';
		$query = $raw === null
			? "SELECT * FROM `{$table}` WHERE synced_to_aintims = 0 ORDER BY id ASC LIMIT 100"
			: $wpdb->prepare( "SELECT * FROM `{$table}` WHERE trs = %s AND synced_to_aintims = 0 ORDER BY id ASC", self::text( $raw ) );
		$rows = $wpdb->get_results( $query );
		if ( $wpdb->last_error || ! is_array( $rows ) ) {
			return self::error( 'Observation records are temporarily unavailable.' );
		}
		return new WP_REST_Response( array( 'success' => true, 'observations' => $rows ), 200 );
	}

	public static function rest_observation_mark_synced( $request ) {
		global $wpdb;
		$ids = $request->get_param( 'ids' );
		if ( ! is_array( $ids ) || ! $ids || array_values( $ids ) !== $ids ) {
			return self::error( 'A list of observation IDs is required.', 400 );
		}
		foreach ( $ids as $id ) {
			if ( ( ! is_int( $id ) && ! is_string( $id ) ) || ! preg_match( '/^[1-9][0-9]*$/D', (string) $id ) || (string) (int) $id !== (string) $id ) {
				return self::error( 'Invalid observation ID.', 400 );
			}
		}
		$ids = array_values( array_unique( array_map( 'intval', $ids ) ) );
		$table = $wpdb->prefix . 'aintims_observations';
		$placeholders = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
		$updated = $wpdb->query( $wpdb->prepare(
			"UPDATE `{$table}` SET synced_to_aintims = 1, updated_at = %s WHERE id IN ({$placeholders})",
			array_merge( array( current_time( 'mysql' ) ), $ids )
		) );
		if ( $updated === false || $wpdb->last_error ) {
			return self::error( 'Observation acknowledgement failed.' );
		}
		return new WP_REST_Response( array( 'success' => true, 'updated' => (int) $updated ), 200 );
	}

	public static function rest_observation_sync_template( $request ) {
		global $wpdb;
		$trs = self::text( $request->get_param( 'trs' ) );
		$items = $request->get_param( 'checklist' );
		if ( $trs === '' || ! is_array( $items ) || count( $items ) > 255 || array_values( $items ) !== $items ) {
			return self::error( 'Valid TRS and checklist items are required.', 400 );
		}
		foreach ( $items as $item ) {
			if ( ! is_array( $item ) || ! isset( $item['task_description'] ) || ! is_string( $item['task_description'] )
				|| self::text( $item['task_description'] ) === '' || ! self::fits( $item['task_description'], 500 )
				|| ! self::fits( $item['criteria'] ?? '', 500 ) ) {
				return self::error( 'Invalid checklist item.', 400 );
			}
		}
		$table = $wpdb->prefix . 'aintims_observation_templates';
		$status = $wpdb->get_row( $wpdb->prepare( 'SHOW TABLE STATUS LIKE %s', $wpdb->esc_like( $table ) ) );
		if ( $wpdb->last_error || ! $status || $status->Name !== $table || strcasecmp( $status->Engine ?? '', 'InnoDB' ) !== 0 ) {
			return self::error( 'Transactional observation template storage is required.' );
		}
		$lock = self::template_lock( $trs );
		$acquired = $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 5)', $lock ) );
		if ( $wpdb->last_error || (string) $acquired !== '1' ) {
			return self::error( 'Observation template is busy or unavailable.' );
		}
		$transaction = false;
		try {
			if ( $wpdb->query( 'START TRANSACTION' ) === false ) {
				throw new RuntimeException( 'Transaction failed.' );
			}
			$transaction = true;
			if ( $wpdb->delete( $table, array( 'trs' => $trs ), array( '%s' ) ) === false || $wpdb->last_error ) {
				throw new RuntimeException( 'Delete failed.' );
			}
			$now = current_time( 'mysql' );
			foreach ( $items as $idx => $item ) {
				if ( $wpdb->insert( $table, array(
					'trs' => $trs, 'sort_order' => $idx + 1,
					'task_description' => self::text( $item['task_description'] ), 'criteria' => sanitize_text_field( $item['criteria'] ?? '' ),
					'created_at' => $now, 'updated_at' => $now,
				) ) !== 1 || $wpdb->last_error ) {
					throw new RuntimeException( 'Insert failed.' );
				}
			}
			if ( $wpdb->query( 'COMMIT' ) === false ) {
				throw new RuntimeException( 'Commit failed.' );
			}
			$transaction = false;
			return new WP_REST_Response( array( 'success' => true, 'count' => count( $items ) ), 200 );
		} catch ( RuntimeException $e ) {
			if ( $transaction && $wpdb->query( 'ROLLBACK' ) === false ) {
				error_log( 'AIN observation template rollback failed; outcome uncertain.' );
			}
			error_log( 'AIN observation template sync failed.' );
			return self::error( 'Observation template could not be saved; verify before retrying.' );
		} finally {
			$wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $lock ) );
		}
	}
}
