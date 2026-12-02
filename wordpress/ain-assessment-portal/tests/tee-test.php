<?php

require __DIR__ . '/attendance-test.php';

$_GET = array();
assert_test( strpos( AIN_Assessment_Tee::render(), 'not configured' ) !== false, 'Missing TEE app URL fails visibly' );
define( 'AIN_ASSESSMENT_TEE_APP_URL', 'https://training.example.invalid/aintims' );
$dashboard = AIN_Assessment_Tee::render();
assert_test( strpos( $dashboard, 'https://training.example.invalid/aintims/evaluations' ) !== false, 'TEE dashboard points to configured application' );
$_GET['teid'] = '123';
$form = AIN_Assessment_Tee::render();
assert_test( strpos( $form, 'https://training.example.invalid/aintims/evaluations/123/evaluate' ) !== false, 'TEE ID points to existing authenticated evaluation form' );
foreach ( array( '../1', '123?redirect=evil', '001', '-1', '0', '99999999999999999999999999999999' ) as $id ) {
	$_GET['teid'] = $id;
	assert_test( strpos( AIN_Assessment_Tee::render(), 'Invalid evaluation reference' ) !== false, 'Invalid TEE identifier rejected' );
}
$_GET['teid'] = array( '123' );
assert_test( strpos( AIN_Assessment_Tee::render(), 'Invalid evaluation reference' ) !== false, 'Non-string TEE identifier rejected' );
echo "Assessment TEE link tests passed\n";
