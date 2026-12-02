<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AIN_Assessment_Quiz {
	private static function error( $message, $status ) {
		return new WP_REST_Response( array( 'success' => false, 'error' => $message ), $status );
	}

	public static function register_routes() {
		foreach ( array( 'details' => 'GET', 'verify' => 'POST', 'submit' => 'POST' ) as $action => $method ) {
			register_rest_route( 'ain-assessment/v1', '/quiz/' . $action, array(
				'methods' => $method, 'callback' => array( __CLASS__, $action ), 'permission_callback' => '__return_true',
			) );
		}
	}

	private static function load_quiz( $trs ) {
		global $wpdb;
		$table = $wpdb->prefix . 'aintims_quizzes';
		$quiz = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM `{$table}` WHERE trs = %s LIMIT 1", $trs ) );
		if ( $wpdb->last_error ) {
			error_log( 'AIN Assessment Portal: unable to read the quiz.' );
			return self::error( 'Quiz information is temporarily unavailable.', 503 );
		}
		if ( ! $quiz ) {
			return self::error( 'Quiz not found.', 404 );
		}
		if ( ! is_scalar( $quiz->passing_score ) || ! ctype_digit( (string) $quiz->passing_score ) || (int) $quiz->passing_score > 100 ) {
			error_log( 'AIN Assessment Portal: invalid quiz passing score.' );
			return self::error( 'Quiz passing score is not configured correctly.', 503 );
		}
		$questions = json_decode( $quiz->questions_json, true );
		$ids = array();
		if ( ! is_array( $questions ) || ! $questions ) {
			return self::error( 'Quiz questions are not configured.', 503 );
		}
		foreach ( $questions as $question ) {
			$id = is_array( $question ) ? (string) ( $question['id'] ?? '' ) : '';
			$options = $question['options'] ?? null;
			$correct = $question['correct_answer'] ?? null;
			$points = $question['points'] ?? 1;
			if ( $id === '' || ! ctype_digit( $id ) || (string) (int) $id !== $id || isset( $ids[$id] )
				|| ! is_string( $question['question_text'] ?? '' )
				|| ! is_array( $options ) || ! $options || array_values( $options ) !== $options
				|| count( array_filter( $options, 'is_string' ) ) !== count( $options )
				|| ! is_scalar( $correct ) || ! ctype_digit( (string) $correct ) || (int) $correct >= count( $options )
				|| ! is_scalar( $points ) || ! ctype_digit( (string) $points ) || (int) $points < 1 ) {
				error_log( 'AIN Assessment Portal: invalid quiz question configuration.' );
				return self::error( 'Quiz questions are not configured correctly.', 503 );
			}
			$ids[$id] = true;
		}
		return array( $quiz, $questions );
	}

	public static function details( $request ) {
		$trs = trim( sanitize_text_field( $request->get_param( 'trs' ) ) );
		if ( $trs === '' ) {
			return self::error( 'TRS is required.', 400 );
		}
		$loaded = self::load_quiz( $trs );
		if ( $loaded instanceof WP_REST_Response ) {
			return $loaded;
		}
		list( $quiz, $questions ) = $loaded;
		$safe = array();
		foreach ( $questions as $question ) {
			$safe[] = array(
				'id' => (int) $question['id'],
				'question_text' => (string) ( $question['question_text'] ?? '' ),
				'options' => $question['options'],
				'points' => (int) ( $question['points'] ?? 1 ),
				'sort_order' => (int) ( $question['sort_order'] ?? 0 ),
			);
		}
		return new WP_REST_Response( array(
			'success' => true, 'trs' => $quiz->trs, 'title' => $quiz->title,
			'description' => $quiz->description, 'passing_score' => (int) $quiz->passing_score,
			'time_limit_minutes' => (int) $quiz->time_limit_minutes,
			'questions' => $safe, 'total_questions' => count( $safe ),
		), 200 );
	}

	public static function verify( $request ) {
		global $wpdb;
		$participant = AIN_Assessment_Attendance::participant( $request );
		if ( $participant->get_status() !== 200 ) {
			return $participant;
		}
		$data = $participant->get_data();
		$trs = trim( sanitize_text_field( $request->get_param( 'trs' ) ) );
		$table = $wpdb->prefix . 'aintims_quiz_attempts';
		$previous = $wpdb->get_row( $wpdb->prepare(
			"SELECT percentage, passed, earned_points, total_points, completed_at FROM `{$table}` WHERE trs = %s AND UPPER(TRIM(LEADING '0' FROM TRIM(emp_no))) = %s ORDER BY id DESC LIMIT 1",
			$trs, ltrim( strtoupper( $data['emp_no'] ), '0' )
		) );
		if ( $wpdb->last_error ) {
			error_log( 'AIN Assessment Portal: unable to read the quiz attempt.' );
			return self::error( 'Quiz history is temporarily unavailable.', 503 );
		}
		$data['has_attempted'] = (bool) $previous;
		$data['previous_attempt'] = $previous ? array(
			'percentage' => (float) $previous->percentage, 'passed' => (bool) $previous->passed,
			'earned_points' => (int) $previous->earned_points, 'total_points' => (int) $previous->total_points,
			'completed_at' => $previous->completed_at,
		) : null;
		return new WP_REST_Response( $data, 200 );
	}

	public static function submit( $request ) {
		global $wpdb;
		$participant = AIN_Assessment_Attendance::participant( $request );
		if ( $participant->get_status() !== 200 ) {
			return $participant;
		}
		$data = $participant->get_data();
		$trs = trim( sanitize_text_field( $request->get_param( 'trs' ) ) );
		$answers = $request->get_param( 'answers' );
		if ( ! is_array( $answers ) ) {
			return self::error( 'Quiz answers are required.', 400 );
		}
		$loaded = self::load_quiz( $trs );
		if ( $loaded instanceof WP_REST_Response ) {
			return $loaded;
		}
		list( $quiz, $questions ) = $loaded;
		$total = 0;
		$earned = 0;
		$review = array();
		foreach ( $questions as $question ) {
			$id = (string) $question['id'];
			$answer = $answers[$id] ?? null;
			if ( $answer !== null && ( ! is_scalar( $answer ) || ! ctype_digit( (string) $answer ) || (int) $answer >= count( $question['options'] ) ) ) {
				return self::error( 'Invalid quiz answer.', 400 );
			}
			$answer = $answer === null ? -1 : (int) $answer;
			$points = (int) ( $question['points'] ?? 1 );
			$correct = (int) $question['correct_answer'];
			$is_correct = $answer === $correct;
			$total += $points;
			$earned += $is_correct ? $points : 0;
			$review[] = array(
				'question_id' => $id, 'question_text' => $question['question_text'] ?? '',
				'user_answer' => $answer, 'correct_answer' => $correct, 'is_correct' => $is_correct,
				'points' => $is_correct ? $points : 0,
			);
		}
		$percentage = round( $earned / $total * 100, 1 );
		$passing_score = (int) $quiz->passing_score;
		$passed = $percentage >= $passing_score;
		$now = current_time( 'mysql' );
		$table = $wpdb->prefix . 'aintims_quiz_attempts';
		$encoded_review = wp_json_encode( $review );
		if ( $encoded_review === false ) {
			error_log( 'AIN Assessment Portal: unable to encode the quiz result.' );
			return self::error( 'Quiz result could not be saved.', 503 );
		}
		$result = $wpdb->insert( $table, array(
			'trs' => $trs, 'emp_no' => $data['emp_no'], 'emp_name' => $data['name'],
			'total_points' => $total, 'earned_points' => $earned, 'percentage' => $percentage, 'passed' => (int) $passed,
			'answers_json' => $encoded_review, 'completed_at' => $now,
			'ip_address' => sanitize_text_field( $_SERVER['REMOTE_ADDR'] ?? '' ),
			'user_agent' => sanitize_text_field( substr( $_SERVER['HTTP_USER_AGENT'] ?? '', 0, 250 ) ),
			'synced_to_aintims' => 0, 'created_at' => $now, 'updated_at' => $now,
		) );
		if ( $result === false ) {
			error_log( 'AIN Assessment Portal: unable to save the quiz attempt.' );
			return self::error( 'Quiz result could not be saved.', 503 );
		}
		return new WP_REST_Response( array(
			'success' => true, 'trs' => $trs, 'emp_no' => $data['emp_no'],
			'percentage' => $percentage, 'earned_points' => $earned, 'total_points' => $total,
			'passed' => $passed, 'passing_score' => $passing_score, 'review' => $review, 'completed_at' => $now,
		), 200 );
	}
}
