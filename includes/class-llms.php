<?php
/**
 * Simple llms.txt generator (free)
 * Helps AI search tools (ChatGPT, Perplexity, etc.) understand the site
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class RudyQ_SEO_Fix_LLMs {

	/**
	 * Generate default llms.txt content
	 */
	public static function generate() {
		$site_name = get_bloginfo( 'name' );
		$site_desc = get_bloginfo( 'description' );
		$home      = home_url( '/' );

		$content  = "# {$site_name}\n";
		$content .= "> {$site_desc}\n\n";
		$content .= "## About\n";
		$content .= "This is the official website of {$site_name}.\n\n";

		$content .= "## Key Pages\n";
		$content .= "- [Home]({$home})\n";

		// Add a few important pages
		$pages = get_posts( array(
			'post_type'      => 'page',
			'post_status'    => 'publish',
			'posts_per_page' => 8,
			'orderby'        => 'menu_order title',
			'order'          => 'ASC',
		) );

		foreach ( $pages as $page ) {
			$content .= '- [' . get_the_title( $page ) . '](' . get_permalink( $page ) . ")\n";
		}

		$content .= "\n## Recent Posts\n";
		$posts = get_posts( array(
			'post_type'      => 'post',
			'post_status'    => 'publish',
			'posts_per_page' => 10,
		) );

		foreach ( $posts as $post ) {
			$content .= '- [' . get_the_title( $post ) . '](' . get_permalink( $post ) . ")\n";
		}

		$content .= "\n## Sitemap\n";
		$content .= '- [XML Sitemap](' . home_url( '/sitemap.xml' ) . ")\n";

		$content .= "\n## Contact\n";
		$content .= "For questions about this site, please visit the contact page or use the contact form if available.\n";

		return $content;
	}

	/**
	 * Get saved or generated content
	 */
	public static function get_content() {
		$settings = get_option( 'rudyq_seo_fix_settings', array() );
		if ( ! empty( $settings['llms_custom'] ) ) {
			return $settings['llms_custom'];
		}
		return self::generate();
	}

	/**
	 * Save custom llms.txt
	 */
	public static function save_content( $content ) {
		$settings = get_option( 'rudyq_seo_fix_settings', array() );
		$settings['llms_custom'] = wp_kses_post( $content );
		update_option( 'rudyq_seo_fix_settings', $settings );
		return true;
	}

	/**
	 * Serve /llms.txt
	 */
	public static function maybe_serve() {
		$request = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
		$path    = wp_parse_url( $request, PHP_URL_PATH );

		if ( '/llms.txt' === $path || '/llms.txt/' === $path ) {
			$settings = get_option( 'rudyq_seo_fix_settings', array() );
			if ( empty( $settings['llms_enabled'] ) ) {
				return;
			}

			header( 'Content-Type: text/plain; charset=utf-8' );
			header( 'X-Robots-Tag: noindex' );
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- plain-text llms.txt, sanitized on save
			echo self::get_content();
			exit;
		}
	}
}

add_action( 'init', array( 'RudyQ_SEO_Fix_LLMs', 'maybe_serve' ), 1 );
