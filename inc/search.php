<?php
/**
 * Search comments.
 *
 * @package o2
 */

class o2_Search {

	function __construct() {

		// Bind search query filters
		add_filter( 'posts_search', array( &$this, 'search_comments' ), 10, 2 );
	}

	/**
	 * Let the main search query match posts through their approved comments.
	 *
	 * @param string   $search Search SQL for the WHERE clause.
	 * @param WP_Query $query  The query being built.
	 * @return string
	 */
	public function search_comments( $search, $query ) {
		global $wpdb;

		if ( empty( $search ) || ! $query->is_search() || ! $query->is_main_query() ) {
			return $search;
		}

		$n = $query->get( 'exact' ) ? '' : '%';

		foreach ( array_unique( (array) $query->get( 'search_terms' ) ) as $term ) {
			$like = $n . $wpdb->esc_like( $term ) . $n;

			// Find the term's group by its first column condition; exclusion groups use NOT LIKE and never match.
			$needles = array(
				$wpdb->prepare( "({$wpdb->posts}.post_title LIKE %s)", $like ),
				$wpdb->prepare( "({$wpdb->posts}.post_excerpt LIKE %s)", $like ),
				$wpdb->prepare( "({$wpdb->posts}.post_content LIKE %s)", $like ),
			);
			foreach ( $needles as $needle ) {
				if ( false === strpos( $search, $needle ) ) {
					continue;
				}

				$comment_match = $wpdb->prepare(
					"EXISTS ( SELECT 1 FROM {$wpdb->comments} c WHERE c.comment_post_ID = {$wpdb->posts}.ID AND c.comment_approved = '1' AND c.comment_content LIKE %s )",
					$like
				);

				$search = str_replace( $needle, "($needle OR $comment_match)", $search );
				break;
			}
		}

		return $search;
	}
}
