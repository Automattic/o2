<?php

class o2_Terms_In_Comments_Helper extends o2_Terms_In_Comments {

	function update_comment_terms( $comment_id, $comment ) {
		return array( 'first_comment_term', 'second_comment_term' );
	}

	function update_post_terms( $post_id, $post ) {
		return array( 'first_post_term', 'second_post_term' );
	}

};

class TermsInCommentsTest extends WP_UnitTestCase {

	function test_explicit_constructor() {

		$tic = new o2_Terms_In_Comments( 'category', 'tic_category_meta_key' );

		$this->assertEquals(
			'category', $tic->taxonomy,
			'Taxonomy field should get set when object is created'
		);

		$this->assertEquals(
			'tic_category_meta_key', $tic->meta_key,
			'Meta key field should get set when object is created with a meta parameter'
		);

	}

	function test_default_constructor() {

		$tic = new o2_Terms_In_Comments( 'category' );

		$this->assertEquals(
			"_category_term_meta", $tic->meta_key,
			'Meta key should get a default key when object is created without a meta parameter'
		);
	}

	function test_should_process_terms() {

		$tic = new o2_Terms_In_Comments( 'category' );

		$this->assertTrue(
			$tic->should_process_terms(),
			'Terms should be processed by default'
		);
	}

	function test_should_process_terms_filter() {

		$tic = new o2_Terms_In_Comments( 'category' );

		add_filter( 'o2_should_process_terms', function( $process ){
			return false;
		});

		$this->assertFalse(
			$tic->should_process_terms(),
			'Whether terms should be processed should be modify-able with a filter'
		);
	}

	function test_update_comment() {

		$comment_post_id = $this->factory->post->create( array(
			'post_title' => 'Test Post'
		));

		$tic = new o2_Terms_In_Comments_Helper( 'category', 'test_key' );

		$comment_id = wp_insert_comment( array(
			'comment_content' => 'Test Comment',
			'comment_post_ID' => $comment_post_id
		));

		$comment_terms = get_comment_meta( $comment_id, $tic->meta_key, false );

		$this->assertTrue(
			in_array( 'first_comment_term', $comment_terms ),
			'Comments should automatically get terms added'
		);

		$this->assertTrue(
			in_array( 'second_comment_term', $comment_terms ),
			'Comments should get all terms added'
		);
	}

	function test_update_post() {

		$tic = new o2_Terms_In_Comments_Helper( 'category', 'test_key' );

		$post_id = wp_insert_post( array(
			'post_content' => 'Test Post'
		));

		$post_terms = get_post_meta( $post_id, $tic->meta_key, false );

		$this->assertTrue(
			in_array( 'first_post_term', $post_terms ),
			'Posts should automatically get terms added'
		);

		$this->assertTrue(
			in_array( 'second_post_term', $post_terms ),
			'Posts should get all terms added'
		);
	}

	function test_get_comment_meta_default() {

		$tic = new o2_Terms_In_Comments_Helper( 'category' );

		$comment_id = wp_insert_comment( array(
			'comment_content' => 'Test Comment'
		));

		add_comment_meta( $comment_id, $tic->meta_key, 'third_comment_term' );

		$comment_meta = $tic->get_comment_meta();

		$this->assertTrue(
			in_array( 'first_comment_term', $comment_meta ),
			'All the comment meta should be retrieved'
		);

		$this->assertTrue(
			in_array( 'second_comment_term', $comment_meta ),
			'All the comment meta should be retrieved'
		);

		$this->assertTrue(
			in_array( 'third_comment_term', $comment_meta ),
			'All the comment meta should be retrieved'
		);
	}

	function test_get_comment_meta_by_post_id() {

		$comment_post_id = $this->factory->post->create( array(
			'post_title' => 'Test Post'
		));

		$tic = new o2_Terms_In_Comments_Helper( 'category' );

		$comment_id = wp_insert_comment( array(
			'comment_content' => 'Test Comment',
			'comment_post_ID' => $comment_post_id
		));

		$comment2_id = wp_insert_comment( array(
			'comment_content' => 'Second Test Comment'
		));

		add_comment_meta( $comment2_id, $tic->meta_key, 'dont_fetch_this_value' );

		$comment_meta = $tic->get_comment_meta( array( 'post_id' => $comment_post_id ) );

		$this->assertTrue(
			in_array( 'first_comment_term', $comment_meta ),
			'All the comment meta for comments with a specified parent post should be retrieved'
		);

		$this->assertFalse(
			in_array( 'dont_fetch_this_value', $comment_meta ),
			'Comment meta for comments not in the specified parent post should not be retrieved'
		);

	}

	function test_get_comment_meta_with_max_number() {

		$tic = new o2_Terms_In_Comments_Helper( 'category' );

		$comment_id = wp_insert_comment( array(
			'comment_content' => 'Test Comment'
		));

		$comment_meta = $tic->get_comment_meta( array( 'number' => 1 ) );

		$this->assertTrue(
			in_array( 'first_comment_term', $comment_meta ),
			'The number param should restrict the maximum number of meta values that can be retrieved'
		);

		$this->assertFalse(
			in_array( 'second_comment_term', $comment_meta ),
			'The number param should restrict the maximum number of meta values that can be retrieved'
		);
	}


	function test_get_comment_meta_order() {

		$tic = new o2_Terms_In_Comments_Helper( 'category' );

		$comment_id = wp_insert_comment( array(
			'comment_content' => 'Test Comment'
		));

		$comment_meta = $tic->get_comment_meta( array( 'orderby' => 'meta_value', 'order' => 'DESC' ) );

		$this->assertEquals(
			'second_comment_term', $comment_meta[0],
			'The order param should allow modification of the result order'
		);
	}

	function test_get_comment_meta_offset() {

		$tic = new o2_Terms_In_Comments_Helper( 'category' );

		$comment_id = wp_insert_comment( array(
			'comment_content' => 'Test Comment'
		));

		$comment_meta = $tic->get_comment_meta( array( 'number' => '99', 'offset' => 1 ) );

		$this->assertEquals(
			'second_comment_term', $comment_meta[0],
			'The offset param should ignore the first query results'
		);
	}

	function test_update_terms() {

		$category1 = $this->factory->category->create_and_get( array(
			'name' => 'first_comment_term'
		));

		$category2 = $this->factory->category->create_and_get( array(
			'name' => 'second_comment_term'
		));

		$comment_post_id = $this->factory->post->create( array(
			'name' => 'Test Post'
		));

		$tic = new o2_Terms_In_Comments_Helper( 'category' );

		$comment_id = wp_insert_comment( array(
			'comment_content' => 'Test Comment',
			'comment_post_ID' => $comment_post_id
		));

		$object_terms = wp_get_object_terms( $comment_post_id, 'category', array( 'fields' => 'names' ) );

		$this->assertTrue(
			in_array( 'first_comment_term', $object_terms ),
			'Comment terms should propagate to the parent post'
		);

		$this->assertTrue(
			in_array( 'second_comment_term', $object_terms ),
			'Comment terms should propagate to the parent post'
		);
	}

	function test_comment_hashtags_count_only_while_the_comment_is_approved() {
		$terms = new class( 'post_tag' ) extends o2_Terms_In_Comments {
			function update_comment_terms( $comment_id, $comment ) {
				return o2_Tags::find_tags( $comment->comment_content );
			}

			function update_post_terms( $post_id, $post ) {
				return $this->tags()->update_post_terms( $post_id, $post );
			}

			function content_terms( $post ) {
				return $this->tags()->content_terms( $post );
			}

			private function tags() {
				return ( new ReflectionClass( 'o2_Tags' ) )->newInstanceWithoutConstructor();
			}
		};

		$post_id = $this->factory->post->create( array( 'post_content' => 'The plan #ownplantag' ) );
		wp_set_post_tags( $post_id, array( 'ownplantag', 'boxtag' ) );

		$tag_names = function () use ( $post_id ) {
			$names = wp_get_post_terms( $post_id, 'post_tag', array( 'fields' => 'names' ) );
			sort( $names );
			return $names;
		};
		$comment = function ( $content, $approved ) use ( $post_id ) {
			return wp_insert_comment( array(
				'comment_post_ID'  => $post_id,
				'comment_content'  => $content,
				'comment_approved' => $approved,
			) );
		};

		$held = $comment( 'Nice #heldcommenttag', 0 );
		$this->assertSame( array( 'boxtag', 'ownplantag' ), $tag_names(), 'A held comment adds no tags' );

		wp_set_comment_status( $held, 'approve' );
		$this->assertSame( array( 'boxtag', 'heldcommenttag', 'ownplantag' ), $tag_names(), 'Approving it adds its tags' );

		$comment( 'Agreed #heldcommenttag', 1 );
		wp_set_comment_status( $held, 'spam' );
		$this->assertSame( array( 'boxtag', 'heldcommenttag', 'ownplantag' ), $tag_names(), 'Another approved comment still has the tag' );

		$solo = $comment( 'Also #solocommenttag #boxtag', 1 );
		$this->assertContains( 'solocommenttag', $tag_names() );
		wp_set_comment_status( $solo, 'trash' );
		$this->assertSame( array( 'boxtag', 'heldcommenttag', 'ownplantag' ), $tag_names(), 'Trashing drops only the tag it added, not one the post already had' );

		$saved = $comment( 'Later #savedtag', 1 );
		wp_update_post( array( 'ID' => $post_id, 'post_content' => 'The plan #ownplantag, revised' ) );
		wp_set_comment_status( $saved, 'hold' );
		$this->assertNotContains( 'savedtag', $tag_names(), 'Saving the post does not make a comment tag the post\'s own' );

		$edited = $comment( 'First #oldcommenttag', 1 );
		wp_update_comment( array( 'comment_ID' => $edited, 'comment_content' => 'Then #newcommenttag', 'comment_approved' => 0 ) );
		$this->assertSame( array( 'boxtag', 'heldcommenttag', 'ownplantag' ), $tag_names(), 'Editing and unapproving together drops the old tag and adds no new one' );

		$first  = $comment( 'One #sharedtag', 1 );
		$second = $comment( 'Two #sharedtag', 1 );
		wp_set_comment_status( $first, 'trash' );
		$this->assertContains( 'sharedtag', $tag_names(), 'The other approved comment keeps the tag' );
		wp_set_comment_status( $second, 'spam' );
		$this->assertNotContains( 'sharedtag', $tag_names(), 'The tag goes with the last approved comment that had it' );

		$comment( 'Keep #keptcommenttag', 1 );
		$deleted = $comment( 'Gone #deletedtag #keptcommenttag #boxtag', 1 );
		wp_delete_comment( $deleted, true );
		$this->assertNotContains( 'deletedtag', $tag_names(), 'Deleting a comment outright drops the tag only it added' );
		$this->assertContains( 'keptcommenttag', $tag_names(), 'A tag another approved comment has stays' );

		$trashed = $comment( 'Mine #flagofftag', 1 );
		add_filter( 'o2_should_process_terms', '__return_false' );
		wp_trash_comment( $trashed );
		remove_filter( 'o2_should_process_terms', '__return_false' );
		$this->assertNotContains( 'flagofftag', $tag_names(), 'Turning term processing off does not keep a trashed comment\'s tag' );

		$parent      = $comment( 'Parent #parenttag', 1 );
		$placeholder = function ( $comment_id ) use ( $post_id, $parent ) {
			if ( (int) $comment_id === (int) $parent ) {
				wp_insert_comment( array(
					'comment_post_ID'  => $post_id,
					'comment_content'  => 'This comment was deleted.',
					'comment_approved' => 1,
				) );
			}
		};
		add_action( 'delete_comment', $placeholder );
		wp_delete_comment( $parent, true );
		remove_action( 'delete_comment', $placeholder );
		$this->assertNotContains( 'parenttag', $tag_names(), 'A placeholder inserted while the parent is deleted does not bring its tag back' );
	}
}
