<?php

require __DIR__ . '/attendance-test.php';

class QuizTestDB extends PortalTestDB {
	public $quiz;
	public $attempts = array();
	public $fail_insert = false;
	public $fail_quiz = false;

	public function get_row( $query ) {
		if ( is_array( $query ) && strpos( $query[0], 'aintims_quizzes' ) !== false ) {
			$this->last_error = $this->fail_quiz ? 'database failure' : '';
			return $this->fail_quiz || $query[1][0] !== 'TRS1' ? null : $this->quiz;
		}
		if ( is_array( $query ) && strpos( $query[0], 'aintims_quiz_attempts' ) !== false ) {
			$this->last_error = '';
			return $this->attempts ? (object) end( $this->attempts ) : null;
		}
		return parent::get_row( $query );
	}

	public function insert( $table, $row ) {
		if ( strpos( $table, 'aintims_quiz_attempts' ) !== false ) {
			if ( $this->fail_insert ) return false;
			$this->attempts[] = $row;
			return 1;
		}
		return parent::insert( $table, $row );
	}
}

$wpdb = new QuizTestDB();
$wpdb->roster = json_encode( array( array( 'emp_no' => '00123', 'emp_name' => 'Test', 'department' => 'Dept' ) ) );
$questions = array(
	array( 'id' => 1, 'question_text' => 'First', 'options' => array( 'A', 'B' ), 'correct_answer' => 1, 'points' => 2 ),
	array( 'id' => 2, 'question_text' => 'Second', 'options' => array( 'C', 'D' ), 'correct_answer' => 0, 'points' => 1 ),
);
$wpdb->quiz = (object) array( 'trs' => 'TRS1', 'title' => 'Training', 'description' => '', 'passing_score' => 70,
	'time_limit_minutes' => 15, 'questions_json' => json_encode( $questions ) );
$now = '2026-11-29 08:15:00';
$request = new Request( array( 'trs' => 'TRS1', 'emp_no' => '123' ) );
$details = AIN_Assessment_Quiz::details( $request );
assert_test( $details->get_status() === 200 && count( $details->data['questions'] ) === 2, 'Quiz details returned' );
assert_test( ! array_key_exists( 'correct_answer', $details->data['questions'][0] ), 'Answer key is not included in quiz details' );
assert_test( AIN_Assessment_Quiz::verify( $request )->data['has_attempted'] === false, 'No previous attempt initially' );
$submit = new Request( array( 'trs' => 'TRS1', 'emp_no' => '123', 'emp_name' => 'Spoofed', 'answers' => array( 1 => 1, 2 => 1 ) ) );
$result = AIN_Assessment_Quiz::submit( $submit );
assert_test( $result->get_status() === 200 && $result->data['percentage'] === 66.7 && $result->data['passed'] === false, 'Weighted quiz grading uses configured passing score' );
assert_test( $wpdb->attempts[0]['emp_no'] === '00123' && $wpdb->attempts[0]['emp_name'] === 'Test' && $wpdb->attempts[0]['synced_to_aintims'] === 0, 'Saved attempt uses roster identity and awaits sync' );
assert_test( AIN_Assessment_Quiz::verify( $request )->data['has_attempted'] === true, 'Previous attempt is returned' );
$wpdb->quiz->passing_score = 0;
$zero = AIN_Assessment_Quiz::submit( new Request( array( 'trs' => 'TRS1', 'emp_no' => '123', 'answers' => array( 1 => 0 ) ) ) );
assert_test( $zero->data['passing_score'] === 0 && $zero->data['passed'] === true, 'A configured zero passing score is consistently applied' );
$wpdb->quiz->passing_score = 70;
$unregistered = new Request( array( 'trs' => 'TRS1', 'emp_no' => '999', 'answers' => array( 1 => 1 ) ) );
assert_test( AIN_Assessment_Quiz::submit( $unregistered )->get_status() === 403 && count( $wpdb->attempts ) === 2, 'Unregistered submission is rejected' );
$invalid = new Request( array( 'trs' => 'TRS1', 'emp_no' => '123', 'answers' => array( 1 => 10 ) ) );
assert_test( AIN_Assessment_Quiz::submit( $invalid )->get_status() === 400, 'Out-of-range answer is rejected' );
$wpdb->fail_insert = true;
assert_test( AIN_Assessment_Quiz::submit( $submit )->get_status() === 503 && count( $wpdb->attempts ) === 2, 'Failed insert never reports success' );
$questions[0]['correct_answer'] = 10;
$wpdb->quiz->questions_json = json_encode( $questions );
assert_test( AIN_Assessment_Quiz::details( $request )->get_status() === 503, 'Invalid quiz configuration fails closed' );
$wpdb->fail_quiz = true;
assert_test( AIN_Assessment_Quiz::details( $request )->get_status() === 503, 'Quiz database errors are reported' );
$routes = array();
AIN_Assessment_Quiz::register_routes();
assert_test( count( $routes ) === 3 && count( array_filter( $routes, function ( $route ) { return $route[0] !== 'ain-assessment/v1'; } ) ) === 0, 'Quiz routes use only the pilot namespace' );
$_GET['trs'] = 'TRS1';
$html = ( new AIN_Assessment_Quiz_View() )->render_quiz_shortcode();
assert_test( strpos( $html, '/wp-json/ain-assessment/v1/quiz' ) !== false, 'Quiz interface targets pilot routes' );
assert_test( strpos( $html, 'id="btnSubmitQuiz"' ) !== false, 'Quiz interface includes submission control' );
echo "Assessment quiz tests passed\n";
