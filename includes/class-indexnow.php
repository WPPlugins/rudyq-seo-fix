<?php
/**
 * IndexNow – fast indexing for Bing, Yandex, etc. (free)
 * Automatic submission is OFF by default (opt-in only).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class RudyQ_SEO_Fix_IndexNow {

	const ENDPOINT = 'https://api.indexnow.org/indexnow';

	/**
	 * Get or generate API key
	 */
	public static function get_key() {
		$settings = get_option( 'rudyq_seo_fix_settings', array() );
		if ( empty( $settings['indexnow_key'] ) ) {
			$settings['indexnow_key'] = wp_generate_password( 32, false );
			update_option( 'rudyq_seo_fix_settings', $settings );
		}
		return $settings['indexnow_key'];
	}

	/**
	 * Whether automatic submit on publish is enabled (opt-in).
	 */
	public static function is_auto_enabled() {
		$settings = get_option( 'rudyq_seo_fix_settings', array() );
		return ! empty( $settings['indexnow_auto'] );
	}

	/**
	 * Key location for verification: /{key}.txt
	 */
	public static function key_location() {
		return home_url( '/' . self::get_key() . '.txt' );
	}

	/**
	 * Serve the key file
	 */
	public static function maybe_serve_key() {
		$key  = self::get_key();
		$uri  = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
		$path = wp_parse_url( $uri, PHP_URL_PATH );

		if ( '/' . $key . '.txt' === $path ) {
			header( 'Content-Type: text/plain; charset=utf-8' );
			echo esc_html( $key );
			exit;
		}
	}

	/**
	 * Submit one or more URLs (manual or opt-in auto).
	 *
	 * @param string|array $urls URLs to submit.
	 * @return array { success: bool, message: string }
	 */
	public static function submit( $urls ) {
		$urls = (array) $urls;
		$urls = array_filter( array_map( 'esc_url_raw', $urls ) );

		if ( empty( $urls ) ) {
			return array(
				'success' => false,
				'message' => __( 'No valid URLs to submit.', 'rudyq-seo-fix' ),
			);
		}

		$key  = self::get_key();
		$host = wp_parse_url( home_url(), PHP_URL_HOST );

		$body = array(
			'host'        => $host,
			'key'         => $key,
			'keyLocation' => self::key_location(),
			'urlList'     => array_values( $urls ),
		);

		$response = wp_remote_post(
			self::ENDPOINT,
			array(
				'timeout' => 15,
				'headers' => array( 'Content-Type' => 'application/json; charset=utf-8' ),
				'body'    => wp_json_encode( $body ),
			)
		);

		if ( is_wp_error( $response ) ) {
			return array(
				'success' => false,
				'message' => $response->get_error_message(),
			);
		}

		$code = wp_remote_retrieve_response_code( $response );
		if ( $code >= 200 && $code < 300 ) {
			return array(
				'success' => true,
				'message' => sprintf(
					/* translators: %d: number of URLs */
					__( 'Successfully submitted %d URL(s) to IndexNow.', 'rudyq-seo-fix' ),
					count( $urls )
				),
			);
		}

		return array(
			'success' => false,
			'message' => sprintf(
				/* translators: %d: HTTP status */
				__( 'IndexNow returned HTTP %d. Check your key file is publicly accessible.', 'rudyq-seo-fix' ),
				$code
			),
		);
	}

	/**
	 * Auto-submit on publish / update — only when user has opted in.
	 *
	 * @param int     $post_id Post ID.
	 * @param WP_Post $post    Post object.
	 * @param bool    $update  Whether this is an update.
	 */
	public static function auto_submit( $post_id, $post, $update ) {
		if ( ! self::is_auto_enabled() ) {
			return;
		}
		if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}
		if ( 'publish' !== $post->post_status ) {
			return;
		}
		if ( ! in_array( $post->post_type, array( 'post', 'page' ), true ) ) {
			return;
		}

		self::submit( get_permalink( $post_id ) );
	}
}

add_action( 'init', array( 'RudyQ_SEO_Fix_IndexNow', 'maybe_serve_key' ), 1 );
add_action( 'save_post', array( 'RudyQ_SEO_Fix_IndexNow', 'auto_submit' ), 20, 3 );
