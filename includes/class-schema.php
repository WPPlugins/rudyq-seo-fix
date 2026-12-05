<?php
/**
 * Basic Schema.org JSON-LD (free)
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class RudyQ_SEO_Fix_Schema {

	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'wp_head', array( $this, 'output' ), 5 );
	}

	public function output() {
		$settings = get_option( 'rudyq_seo_fix_settings', array() );
		if ( empty( $settings['schema_enabled'] ) ) {
			return;
		}

		if ( is_singular( array( 'post', 'page' ) ) ) {
			$this->singular_schema();
		} elseif ( is_front_page() ) {
			$this->website_schema();
		}
	}

	/**
	 * Encode JSON-LD safely for HTML <script> context.
	 *
	 * @param array $data Schema data.
	 */
	private function print_json_ld( $data ) {
		$json = wp_json_encode(
			$data,
			JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
		);
		if ( false === $json ) {
			return;
		}
		echo '<script type="application/ld+json">' . $json . '</script>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON_HEX_* flags make this safe in script context
	}

	private function singular_schema() {
		$post_id = get_the_ID();
		$type    = get_post_meta( $post_id, '_rudyq_schema_type', true );
		if ( empty( $type ) ) {
			$type = is_page() ? 'WebPage' : 'Article';
		}

		$data = array(
			'@context'      => 'https://schema.org',
			'@type'         => $type,
			'headline'      => get_the_title(),
			'url'           => get_permalink(),
			'datePublished' => get_the_date( 'c' ),
			'dateModified'  => get_the_modified_date( 'c' ),
			'author'        => array(
				'@type' => 'Person',
				'name'  => get_the_author(),
			),
			'publisher'     => array(
				'@type' => 'Organization',
				'name'  => get_bloginfo( 'name' ),
				'url'   => home_url( '/' ),
			),
		);

		$desc = get_post_meta( $post_id, '_rudyq_meta_description', true );
		if ( $desc ) {
			$data['description'] = $desc;
		}

		if ( has_post_thumbnail() ) {
			$data['image'] = get_the_post_thumbnail_url( $post_id, 'full' );
		}

		$this->print_json_ld( $data );
	}

	private function website_schema() {
		$data = array(
			'@context'        => 'https://schema.org',
			'@type'           => 'WebSite',
			'name'            => get_bloginfo( 'name' ),
			'url'             => home_url( '/' ),
			'potentialAction' => array(
				'@type'       => 'SearchAction',
				'target'      => home_url( '/?s={search_term_string}' ),
				'query-input' => 'required name=search_term_string',
			),
		);

		$this->print_json_ld( $data );
	}
}
