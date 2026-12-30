<?php

if ( ! class_exists( 'SyntaxHighlighter' ) ) {
	class SyntaxHighlighter {
		public $shortcodes = array( 'code' );
	}
}

class o2ChecklistsTest extends WP_UnitTestCase {

	private $list_creator;

	function setUp(): void {
		parent::setUp();
		$this->list_creator = new o2_List_Creator();
	}

	private function create_comment_on_another_authors_post( $commenter_id ) {
		$post_owner_id = $this->factory->user->create( array( 'role' => 'author' ) );
		$post_id = $this->factory->post->create( array( 'post_author' => $post_owner_id ) );

		return $this->factory->comment->create( array(
			'comment_post_ID' => $post_id,
			'user_id' => $commenter_id,
			'comment_content' => 'o my task',
		) );
	}

	function test_author_can_edit_checklist_in_own_comment_on_another_authors_post() {
		$author_id = $this->factory->user->create( array( 'role' => 'author' ) );
		$comment_id = $this->create_comment_on_another_authors_post( $author_id );

		wp_set_current_user( $author_id );

		$this->assertTrue(
			$this->list_creator->current_user_can_edit_checklist( 'comment', $comment_id ),
			'An author should be able to edit checklists in their own comment'
		);

		$rendered = $this->list_creator->parse_lists_in_comment( 'o my task', get_comment( $comment_id ) );

		$this->assertStringNotContainsString( 'disabled', $rendered, 'The checkbox should be enabled' );
		$this->assertStringContainsString( 'o2-task-tools', $rendered, 'The task tools should be rendered' );
	}

	function test_author_cannot_edit_checklist_in_another_users_comment() {
		$author_id = $this->factory->user->create( array( 'role' => 'author' ) );
		$other_author_id = $this->factory->user->create( array( 'role' => 'author' ) );
		$comment_id = $this->create_comment_on_another_authors_post( $other_author_id );

		wp_set_current_user( $author_id );

		$this->assertFalse(
			$this->list_creator->current_user_can_edit_checklist( 'comment', $comment_id ),
			'An author should not be able to edit checklists in another user\'s comment'
		);

		$rendered = $this->list_creator->parse_lists_in_comment( 'o my task', get_comment( $comment_id ) );

		$this->assertStringContainsString( 'disabled', $rendered, 'The checkbox should be disabled' );
		$this->assertStringNotContainsString( 'o2-task-tools', $rendered, 'The task tools should not be rendered' );
	}

	function test_editor_can_edit_checklist_in_another_users_comment() {
		$editor_id = $this->factory->user->create( array( 'role' => 'editor' ) );
		$author_id = $this->factory->user->create( array( 'role' => 'author' ) );
		$comment_id = $this->create_comment_on_another_authors_post( $author_id );

		wp_set_current_user( $editor_id );

		$this->assertTrue(
			$this->list_creator->current_user_can_edit_checklist( 'comment', $comment_id ),
			'An editor should be able to edit checklists in any comment'
		);
	}

	function test_logged_out_user_cannot_edit_checklist_in_comment() {
		$author_id = $this->factory->user->create( array( 'role' => 'author' ) );
		$comment_id = $this->create_comment_on_another_authors_post( $author_id );

		wp_set_current_user( 0 );

		$this->assertFalse( $this->list_creator->current_user_can_edit_checklist( 'comment', $comment_id ) );
	}

	function test_checklist_in_a_comment_that_is_not_saved_yet_is_not_editable() {
		$author_id = $this->factory->user->create( array( 'role' => 'author' ) );

		wp_set_current_user( $author_id );

		// The write API renders a new comment's content before the comment exists.
		$rendered = $this->list_creator->parse_lists_in_comment( 'o my task' );

		$this->assertStringContainsString( 'disabled', $rendered, 'The checkbox should be disabled' );
		$this->assertFalse( $this->list_creator->current_user_can_edit_checklist( 'comment', '' ) );
	}

	function test_a_block_on_a_checklist_line_shows_as_text_in_the_item_text_attribute() {
		$rendered = $this->list_creator->parse_lists( 'o task <pre>a < b</pre>' );

		$this->assertStringContainsString( "data-item-text='task &lt;pre&gt;a &lt; b&lt;/pre&gt;'", $rendered );
		$this->assertStringNotContainsString( '[preserved_text', $rendered );
	}

	function test_a_block_nested_in_another_is_restored() {
		$GLOBALS['SyntaxHighlighter'] = new SyntaxHighlighter();

		$rendered = $this->list_creator->parse_lists( "- a\n<pre>[code]x[/code]</pre>" );
		unset( $GLOBALS['SyntaxHighlighter'] );

		$this->assertStringContainsString( '<pre>[code]x[/code]</pre>', $rendered );
		$this->assertStringNotContainsString( '[preserved_text', $rendered );
	}

	function test_the_placeholder_is_the_same_on_every_request() {
		// on_ajax() matches checklist line hashes that include the placeholder.
		$this->assertSame(
			( new o2_List_Creator() )->preserve_text( '<pre>code</pre>' ),
			( new o2_List_Creator() )->preserve_text( '<pre>code</pre>' )
		);
	}

	/**
	 * @dataProvider provide_ajax_commands_that_write_task_text
	 */
	function test_task_text_saved_from_the_inline_editor_is_kept_literally( $command, $expected ) {
		$creator = new class() extends o2_List_Creator {
			public $saved = null;

			public function current_user_can_edit_checklist( $object_type, $object_id ) {
				return true;
			}

			function get_object_content( $object_type, $object_ID ) {
				return 'o old';
			}

			function update_object_content( $object_type, $object_ID, $updated_content ) {
				$this->saved = $updated_content;
				throw new RuntimeException( 'saved' );
			}
		};

		$_POST['data'] = array(
			'objectID'         => 1,
			'objectType'       => 'post',
			'nonce'            => wp_create_nonce( 'o2_nonce' ),
			'itemHash'         => $creator->hash_line( 'o old' ),
			'itemHashInstance' => 0,
			'command'          => $command,
			'arg1'             => wp_slash( "don't echo $1 \\1" ),
		);

		try {
			$creator->on_ajax();
		} catch ( RuntimeException $e ) {
		} finally {
			unset( $_POST['data'] );
		}

		$this->assertSame( $expected, $creator->saved );
	}

	public static function provide_ajax_commands_that_write_task_text() {
		return array(
			'update' => array( 'update', "o don't echo $1 \\1" ),
			'add'    => array( 'add', "o old\no don't echo $1 \\1" ),
		);
	}

	/**
	 * @dataProvider provide_wrapped_tags
	 */
	public function test_a_line_inside_a_tag_is_not_a_list_item( $content ) {
		$this->assertStringNotContainsString( '<li', $this->list_creator->parse_lists( $content ) );
	}

	public static function provide_wrapped_tags() {
		return array(
			'LF'           => array( "<img alt=\"\nx photo\">" ),
			'CRLF'         => array( "<img alt=\"\r\nx photo\">" ),
			'CR'           => array( "<img alt=\"\rx photo\">" ),
			'HTML comment' => array( "<!--\nx note\n-->" ),
			'pre'          => array( "<pre\nclass=\"a\">\nx line\n</pre>" ),
		);
	}

	public function test_a_wrapped_link_stays_in_its_task() {
		$rendered = $this->list_creator->parse_lists( "o see <a\nhref=\"https://example.org/\">this</a>\no two" );

		$this->assertSame( 2, substr_count( $rendered, '<li' ) );
		$this->assertStringContainsString( '<a href="https://example.org/">this</a>', $rendered );
	}

	public function test_a_less_than_sign_does_not_join_tasks() {
		$this->assertSame( 3, substr_count( $this->list_creator->parse_lists( "o a < b\no two\no three" ), '<li' ) );
	}

	public function test_a_heart_does_not_join_tasks() {
		$this->assertSame( 3, substr_count( $this->list_creator->parse_lists( "o i </3 mondays\no a -> b\no three" ), '<li' ) );
	}

	public function test_a_tag_outside_a_task_keeps_its_line_breaks() {
		$link = "<a href=\"https://example.org/docs/\nintro\">docs</a>";

		$this->assertStringContainsString( $link, $this->list_creator->parse_lists( "o one\n" . $link ) );
	}

	public function test_code_keeps_its_line_breaks() {
		$GLOBALS['SyntaxHighlighter'] = new SyntaxHighlighter();
		$code = "[code]<div\n  class=\"a\"\n>[/code]";

		$rendered = $this->list_creator->parse_lists( "o one\n" . $code );
		unset( $GLOBALS['SyntaxHighlighter'] );

		$this->assertStringContainsString( $code, $rendered );
	}

	public function test_updating_a_task_keeps_line_breaks_in_tags() {
		wp_set_current_user( $this->factory->user->create( array( 'role' => 'administrator' ) ) );
		$image   = "<img\n  alt=\"a\">";
		$post_id = $this->factory->post->create( array( 'post_content' => "o one\n" . $image ) );

		$this->send_checklist_command( 'post', $post_id, 'o one', 'update', 'two' );

		$this->assertSame( "o two\n" . $image, get_post( $post_id )->post_content );
	}

	/**
	 * @dataProvider provide_object_types
	 */
	public function test_a_task_saved_inline_keeps_its_text_after_another_task_changes( $object_type ) {
		wp_set_current_user( $this->factory->user->create( array( 'role' => 'administrator' ) ) );
		$post_id   = $this->factory->post->create( array( 'post_content' => "o one\no two" ) );
		$object_id = 'post' === $object_type ? $post_id : $this->factory->comment->create( array(
			'comment_post_ID' => $post_id,
			'user_id'         => get_current_user_id(),
			'comment_content' => "o one\no two",
		) );

		$this->send_checklist_command( $object_type, $object_id, 'o one', 'update', "don't a\\b $1" );
		$this->send_checklist_command( $object_type, $object_id, 'o two', 'check', 'true' );

		$this->assertStringStartsWith( "o don't a\\b $1\nx two", $this->list_creator->get_object_content( $object_type, $object_id ) );
	}

	public static function provide_object_types() {
		return array(
			'post'    => array( 'post' ),
			'comment' => array( 'comment' ),
		);
	}

	private function send_checklist_command( $object_type, $object_id, $line, $command, $arg1 ) {
		add_filter( 'wp_doing_ajax', '__return_true' );
		add_filter( 'wp_die_ajax_handler', function () {
			return function () {
				throw new RuntimeException( 'sent' );
			};
		} );
		$_POST['data'] = wp_slash( array(
			'objectID'         => $object_id,
			'objectType'       => $object_type,
			'nonce'            => wp_create_nonce( 'o2_nonce' ),
			'itemHash'         => $this->list_creator->hash_line( $line ),
			'itemHashInstance' => 0,
			'command'          => $command,
			'arg1'             => $arg1,
		) );

		try {
			ob_start();
			$this->list_creator->on_ajax();
		} catch ( RuntimeException $e ) {
		} finally {
			ob_end_clean();
			unset( $_POST['data'] );
			remove_all_filters( 'wp_die_ajax_handler' );
			remove_filter( 'wp_doing_ajax', '__return_true' );
		}
	}
}
