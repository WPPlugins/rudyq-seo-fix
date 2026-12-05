<?php
/**
 * Simple Redirection Manager (free) – 404 → redirect
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class RudyQ_SEO_Fix_Redirects {

	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'template_redirect', array( $this, 'maybe_redirect' ), 1 );
	}

	/**
	 * Check stored redirects
	 */
	public function maybe_redirect() {
		if ( is_admin() ) {
			return;
		}

		$redirects = get_option( 'rudyq_seo_fix_redirects', array() );
		if ( empty( $redirects ) ) {
			return;
		}

		$request = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
		$path    = wp_parse_url( $request, PHP_URL_PATH );
		$path    = untrailingslashit( $path );

		foreach ( $redirects as $key => $rule ) {
			$from = untrailingslashit( wp_parse_url( $rule['from'], PHP_URL_PATH ) );
			if ( $from === $path || $rule['from'] === home_url( $path ) ) {
				// Update hit count
				$redirects[ $key ]['hits'] = isset( $rule['hits'] ) ? (int) $rule['hits'] + 1 : 1;
				update_option( 'rudyq_seo_fix_redirects', $redirects );

				wp_safe_redirect( $rule['to'], (int) $rule['code'] );
				exit;
			}
		}
	}

	/**
	 * Get all redirects
	 */
	public static function get_all() {
		return get_option( 'rudyq_seo_fix_redirects', array() );
	}

	/**
	 * Delete a redirect
	 */
	public static function delete( $key ) {
		$redirects = self::get_all();
		if ( isset( $redirects[ $key ] ) ) {
			unset( $redirects[ $key ] );
			update_option( 'rudyq_seo_fix_redirects', $redirects );
			return true;
		}
		return false;
	}
}
