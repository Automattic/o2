<?php

class SearchTest extends WP_UnitTestCase {

	function test_comment_match_keeps_private_and_draft_posts_out_for_visitors() {
		$public  = self::factory()->post->create( array( 'post_title' => 'Public post' ) );
		$private = self::factory()->post->create( array( 'post_title' => 'Private post', 'post_status' => 'private' ) );
		$draft   = self::factory()->post->create( array( 'post_title' => 'Draft post', 'post_status' => 'draft' ) );
		foreach ( array( $public, $private, $draft ) as $post_id ) {
			self::factory()->comment->create( array( 'comment_post_ID' => $post_id, 'comment_content' => 'zebrafish' ) );
		}

		wp_set_current_user( 0 );
		$this->go_to( '/?s=zebrafish' );

		$this->assertSame( array( $public ), wp_list_pluck( $GLOBALS['wp_query']->posts, 'ID' ) );
	}

	function test_comment_match_needs_an_approved_comment() {
		$approved = self::factory()->post->create();
		$pending  = self::factory()->post->create();
		self::factory()->comment->create( array( 'comment_post_ID' => $approved, 'comment_content' => 'axolotl' ) );
		self::factory()->comment->create( array( 'comment_post_ID' => $pending, 'comment_content' => 'axolotl', 'comment_approved' => '0' ) );

		$this->go_to( '/?s=axolotl' );

		$this->assertSame( array( $approved ), wp_list_pluck( $GLOBALS['wp_query']->posts, 'ID' ) );
	}
}
