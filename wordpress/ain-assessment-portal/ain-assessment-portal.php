<?php
/**
 * Plugin Name: AIN Assessment Portal
 * Description: Staff training assessment portal for staged migration.
 * Version: 0.3.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/includes/class-clock-events.php';
require_once __DIR__ . '/includes/class-attendance.php';
require_once __DIR__ . '/includes/class-quiz.php';
require_once __DIR__ . '/includes/class-quiz-view.php';
require_once __DIR__ . '/includes/class-observation.php';
require_once __DIR__ . '/includes/class-observation-view.php';
require_once __DIR__ . '/includes/class-tee.php';

define( 'AIN_ASSESSMENT_PATH', plugin_dir_path( __FILE__ ) );
define( 'AIN_ASSESSMENT_URL', plugin_dir_url( __FILE__ ) );

add_action( 'admin_init', array( 'AIN_Assessment_Clock_Events', 'install' ) );
add_action( 'rest_api_init', array( 'AIN_Assessment_Attendance', 'register_routes' ) );
add_action( 'rest_api_init', array( 'AIN_Assessment_Quiz', 'register_routes' ) );
add_action( 'rest_api_init', array( 'AIN_Assessment_Observation', 'register_routes' ) );
add_shortcode( 'ain_assessment_attendance', array( 'AIN_Assessment_Attendance', 'render' ) );
add_shortcode( 'ain_assessment_quiz', array( new AIN_Assessment_Quiz_View(), 'render_quiz_shortcode' ) );
add_shortcode( 'ain_assessment_ojt', array( new AIN_Assessment_Observation_View(), 'render_ojt_observation_shortcode' ) );
add_shortcode( 'ain_assessment_tee', array( 'AIN_Assessment_Tee', 'render' ) );
