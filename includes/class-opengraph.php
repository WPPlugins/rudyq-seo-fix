<?php
/**
 * Basic Open Graph & Twitter Cards (free)
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class RudyQ_SEO_Fix_OpenGraph {

	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'wp_head', array( $this, 'output' ), 1 );
	}

	public function output() {
		$settings = get_option( 'rudyq_seo_fix_settings', array() );
		if ( empty( $settings['og_enabled'] ) ) {
			return;
		}

		if ( is_singular() ) {
			$title = get_post_meta( get_the_ID(), '_rudyq_seo_title', true );
			if ( empty( $title ) ) {
				$title = get_the_title();
			}
			$desc = get_post_meta( get_the_ID(), '_rudyq_meta_description', true );
			if ( empty( $desc ) ) {
				$desc = has_excerpt() ? get_the_excerpt() : wp_trim_words( get_the_content(), 25 );
			}
			$url   = get_permalink();
			$image = has_post_thumbnail() ? get_the_post_thumbnail_url( null, 'large' ) : '';
			$type  = is_singular( 'post' ) ? 'article' : 'website';
		} else {
			$title = get_bloginfo( 'name' );
			$desc  = get_bloginfo( 'description' );
			$url   = home_url( '/' );
			$image = '';
			$type  = 'website';
		}

		$this->tag( 'og:title', $title );
		$this->tag( 'og:description', $desc );
		$this->tag( 'og:url', $url );
		$this->tag( 'og:type', $type );
		$this->tag( 'og:site_name', get_bloginfo( 'name' ) );
		if ( $image ) {
			$this->tag( 'og:image', $image );
		}

		// Twitter Card
		$this->tag( 'twitter:card', $image ? 'summary_large_image' : 'summary', 'name' );
		$this->tag( 'twitter:title', $title, 'name' );
		$this->tag( 'twitter:description', $desc, 'name' );
		if ( $image ) {
			$this->tag( 'twitter:image', $image, 'name' );
		}
	}

	private function tag( $property, $content, $attr = 'property' ) {
		if ( empty( $content ) ) {
			return;
		}
		printf(
			'<meta %s="%s" content="%s" />' . "\n",
			esc_attr( $attr ),
			esc_attr( $property ),
			esc_attr( wp_strip_all_tags( $content ) )
		);
	}
}
