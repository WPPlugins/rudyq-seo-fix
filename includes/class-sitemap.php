<?php
/**
 * Basic XML Sitemap (free)
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class RudyQ_SEO_Fix_Sitemap {

	/** @var RudyQ_SEO_Fix_Sitemap */
	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'init', array( $this, 'add_rewrite' ) );
		add_action( 'template_redirect', array( $this, 'render' ) );
	}

	public function add_rewrite() {
		add_rewrite_rule( '^sitemap\.xml$', 'index.php?rudyq_sitemap=1', 'top' );
		add_rewrite_tag( '%rudyq_sitemap%', '1' );
	}

	public function render() {
		if ( ! get_query_var( 'rudyq_sitemap' ) ) {
			return;
		}

		$settings = get_option( 'rudyq_seo_fix_settings', array() );
		if ( empty( $settings['sitemap_enabled'] ) ) {
			status_header( 404 );
			exit;
		}

		header( 'Content-Type: application/xml; charset=UTF-8' );

		$xml  = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
		$xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

		// Homepage
		$xml .= $this->url_entry( home_url( '/' ), get_lastpostmodified( 'gmt' ), '1.0', 'daily' );

		// Posts & Pages
		$items = get_posts( array(
			'post_type'      => array( 'post', 'page' ),
			'post_status'    => 'publish',
			'posts_per_page' => 1000,
			'orderby'        => 'modified',
			'order'          => 'DESC',
		) );

		foreach ( $items as $item ) {
			$priority = ( 'page' === $item->post_type ) ? '0.8' : '0.6';
			$xml     .= $this->url_entry(
				get_permalink( $item ),
				get_post_modified_time( 'c', true, $item ),
				$priority,
				'weekly'
			);
		}

		$xml .= '</urlset>';

		// url_entry() already runs esc_url / esc_html on all dynamic values.
		echo $xml; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		exit;
	}

	private function url_entry( $loc, $lastmod, $priority = '0.5', $changefreq = 'weekly' ) {
		$xml  = "  <url>\n";
		$xml .= '    <loc>' . esc_url( $loc ) . "</loc>\n";
		if ( $lastmod ) {
			$xml .= '    <lastmod>' . esc_html( $lastmod ) . "</lastmod>\n";
		}
		$xml .= '    <changefreq>' . esc_html( $changefreq ) . "</changefreq>\n";
		$xml .= '    <priority>' . esc_html( $priority ) . "</priority>\n";
		$xml .= "  </url>\n";
		return $xml;
	}

	/**
	 * Submit sitemap URL to IndexNow / search engines (simple ping)
	 */
	public static function submit_to_engines() {
		$sitemap = home_url( '/sitemap.xml' );
		$pings   = array(
			'https://www.google.com/ping?sitemap=' . rawurlencode( $sitemap ),
			'https://www.bing.com/ping?sitemap=' . rawurlencode( $sitemap ),
		);

		$results = array();
		foreach ( $pings as $ping ) {
			$response = wp_remote_get( $ping, array( 'timeout' => 10 ) );
			$results[] = array(
				'url'    => $ping,
				'code'   => is_wp_error( $response ) ? 0 : wp_remote_retrieve_response_code( $response ),
			);
		}

		// Also submit homepage via IndexNow
		RudyQ_SEO_Fix_IndexNow::submit( array( home_url( '/' ), $sitemap ) );

		return $results;
	}
}
