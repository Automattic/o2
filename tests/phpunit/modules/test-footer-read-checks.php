<?php

class FooterReadChecksTest extends WP_UnitTestCase {

	function test_live_footer_lists_only_comments_on_readable_posts() {
		update_option( 'widget_o2-live-comments-widget', array( 2 => array( 'kind' => 'comment', 'number' => 10 ) ) );
		$posts = array(
			'public'   => self::factory()->post->create(),
			'private'  => self::factory()->post->create( array( 'post_status' => 'private' ) ),
			'draft'    => self::factory()->post->create( array( 'post_status' => 'draft' ) ),
			'password' => self::factory()->post->create( array( 'post_password' => 'secret' ) ),
		);
		foreach ( $posts as $post_id ) {
			self::factory()->comment->create( array( 'comment_post_ID' => $post_id ) );
		}

		wp_set_current_user( 0 );
		ob_start();
		o2_live_comments_widget_footer_bootstrap();
		preg_match( "#<script class='o2-live-widget-bootstrap-data'[^>]*>(.*)</script>#s", ob_get_clean(), $match );

		$this->assertSame( array( $posts['public'] ), array_map( 'intval', wp_list_pluck( json_decode( $match[1], true ), 'postID' ) ) );
	}

	function test_to_do_excerpt_is_empty_for_a_password_protected_post() {
		require_once dirname( __DIR__, 3 ) . '/modules/to-do/inc/class-to-do-widget.php';
		$post = get_post( self::factory()->post->create( array( 'post_content' => 'Hidden body', 'post_password' => 'secret' ) ) );

		$fragment = o2_ToDos_Widget::get_fragment_from_post( $post, 'unresolved', 'w' );

		$this->assertSame( '', $fragment['excerpt'] );
	}
}
