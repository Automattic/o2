<?php

class LiveCommentsFooterTest extends WP_UnitTestCase {

	function test_footer_data_escapes_markup_that_breaks_its_script_tag() {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		update_option( 'widget_o2-live-comments-widget', array( 2 => array( 'kind' => 'post', 'number' => 5 ) ) );
		self::factory()->post->create( array( 'post_title' => '<!--<script>' ) );

		ob_start();
		o2_live_comments_widget_footer_bootstrap();
		$html = ob_get_clean();

		$this->assertStringNotContainsString( '<!--', $html );
		$this->assertStringContainsString( '\u003C!--\u003Cscript\u003E', $html );
	}
}
