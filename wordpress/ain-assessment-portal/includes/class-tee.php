<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AIN_Assessment_Tee {
	public static function render() {
		if ( ! defined( 'AIN_ASSESSMENT_TEE_APP_URL' ) || ! is_string( AIN_ASSESSMENT_TEE_APP_URL ) ) {
			return '<p>Training effectiveness evaluation is not configured. Please contact TND.</p>';
		}
		$base = rtrim( trim( AIN_ASSESSMENT_TEE_APP_URL ), '/' );
		$parts = parse_url( $base );
		if ( ! filter_var( $base, FILTER_VALIDATE_URL ) || ! is_array( $parts )
			|| strtolower( $parts['scheme'] ?? '' ) !== 'https' || empty( $parts['host'] )
			|| isset( $parts['user'] ) || isset( $parts['pass'] ) || isset( $parts['query'] ) || isset( $parts['fragment'] ) ) {
			error_log( 'AIN Assessment Portal: invalid TEE application URL.' );
			return '<p>Training effectiveness evaluation is not configured correctly. Please contact TND.</p>';
		}
		if ( isset( $_GET['teid'] ) && ! is_string( $_GET['teid'] ) ) {
			return '<p>Invalid evaluation reference. Please contact TND.</p>';
		}
		$id = isset( $_GET['teid'] ) ? trim( wp_unslash( $_GET['teid'] ) ) : '';
		if ( $id !== '' && ( ! ctype_digit( $id ) || (string) (int) $id !== $id || (int) $id < 1 ) ) {
			return '<p>Invalid evaluation reference. Please contact TND.</p>';
		}
		$url = $base . '/evaluations' . ( $id === '' ? '' : '/' . $id . '/evaluate' );
		return '<div class="ain-assessment-tee"><h2>Training effectiveness evaluation</h2>'
			. '<p>Continue to the training system. The assigned evaluator must sign in to complete the evaluation.</p>'
			. '<a href="' . esc_url( $url ) . '">Open training effectiveness evaluation</a></div>';
	}
}
