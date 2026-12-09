<?php

class o2ToDosTest extends WP_UnitTestCase {

	function test_to_do_log_and_client_modified_are_protected_meta() {
		$this->assertTrue( is_protected_meta( o2_ToDos::audit_log_key, 'post' ) );
		$this->assertTrue( is_protected_meta( 'client-modified', 'post' ) );
	}

	function test_post_fragment_skips_to_do_log_values_o2_did_not_write() {
		$post_id = $this->factory->post->create();
		add_post_meta( $post_id, o2_ToDos::audit_log_key, array( 'user_login' => 'admin', 'new_state' => 'resolved', 'timestamp' => 1 ) );
		add_post_meta( $post_id, o2_ToDos::audit_log_key, 'x' );
		add_post_meta( $post_id, o2_ToDos::audit_log_key, array( 'user_login' => array( 'a' ), 'new_state' => 'resolved', 'timestamp' => 1 ) );
		add_post_meta( $post_id, o2_ToDos::audit_log_key, array( 'new_state' => 'resolved', 'timestamp' => 1 ) );

		$to_dos   = ( new ReflectionClass( 'o2_ToDos' ) )->newInstanceWithoutConstructor();
		$fragment = $to_dos->get_post_fragment( array( 'postMeta' => array() ), $post_id );

		$this->assertCount( 1, $fragment['postMeta']['resolvedPostsAuditLogs'] );
		$this->assertSame( 1, $fragment['postMeta']['resolvedPostsAuditLogs'][0]['timestamp'] );
	}
}
