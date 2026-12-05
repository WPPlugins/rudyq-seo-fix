<?php
/**
 * One-click / bulk free fixes
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class RudyQ_SEO_Fix_Fixer {

	/**
	 * Auto-generate a basic meta description from content
	 */
	public static function fix_missing_description( $post_id ) {
		$post = get_post( $post_id );
		if ( ! $post ) {
			return false;
		}

		$existing = get_post_meta( $post_id, '_rudyq_meta_description', true );
		if ( ! empty( $existing ) ) {
			return true;
		}

		$text = $post->post_excerpt ? $post->post_excerpt : $post->post_content;
		$text = wp_strip_all_tags( $text );
		$text = preg_replace( '/\s+/', ' ', $text );
		$desc = wp_trim_words( $text, 25, '...' );

		if ( empty( $desc ) ) {
			$desc = get_the_title( $post_id );
		}

		update_post_meta( $post_id, '_rudyq_meta_description', $desc );
		return true;
	}

	/**
	 * Assign a basic Schema type
	 */
	public static function fix_schema_type( $post_id, $type = null ) {
		if ( null === $type ) {
			$type = ( 'page' === get_post_type( $post_id ) ) ? 'WebPage' : 'Article';
		}
		$allowed = array( 'Article', 'WebPage', 'BlogPosting', 'Organization', 'WebSite' );
		if ( ! in_array( $type, $allowed, true ) ) {
			$type = 'Article';
		}
		update_post_meta( $post_id, '_rudyq_schema_type', $type );
		return true;
	}

	/**
	 * Create a simple 404 redirect entry
	 */
	public static function add_redirect( $from, $to, $code = 301 ) {
		$redirects = get_option( 'rudyq_seo_fix_redirects', array() );
		$key = md5( $from );
		$redirects[ $key ] = array(
			'from' => esc_url_raw( $from ),
			'to'   => esc_url_raw( $to ),
			'code' => (int) $code,
			'hits' => 0,
		);
		update_option( 'rudyq_seo_fix_redirects', $redirects );
		return true;
	}

	/**
	 * Bulk fix missing descriptions for a list of post IDs
	 */
	public static function bulk_fix_descriptions( $post_ids ) {
		$done = 0;
		foreach ( (array) $post_ids as $id ) {
			if ( self::fix_missing_description( (int) $id ) ) {
				$done++;
			}
		}
		return $done;
	}

	/**
	 * Bulk assign default schema
	 */
	public static function bulk_fix_schema( $post_ids ) {
		$done = 0;
		foreach ( (array) $post_ids as $id ) {
			if ( self::fix_schema_type( (int) $id ) ) {
				$done++;
			}
		}
		return $done;
	}
}
