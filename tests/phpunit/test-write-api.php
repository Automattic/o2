<?php

class WriteAPITest extends WP_UnitTestCase {

	function test_write_without_a_nonce_fails_as_invalid_nonce() {
		wp_set_current_user( $this->factory->user->create( array( 'role' => 'editor' ) ) );
		add_filter( 'wp_doing_ajax', '__return_true' );
		add_filter( 'wp_die_ajax_handler', array( $this, 'get_die_handler' ) );
		$request  = $_REQUEST;
		$_REQUEST = array(
			'method'  => 'create',
			'message' => '{}',
		);

		$died = false;
		ob_start();
		try {
			o2_Write_API::init();
		} catch ( WPDieException $e ) {
			$died = true;
		} finally {
			$_REQUEST = $request;
		}
		$response = json_decode( ob_get_clean(), true );

		$this->assertTrue( $died );
		$this->assertFalse( $response['success'] );
		$this->assertSame( 'invalid_nonce', $response['data']['error'] );
	}

	function get_die_handler() {
		return array( $this, 'die_handler' );
	}

	function die_handler( $message ) {
		throw new WPDieException( $message );
	}
}
