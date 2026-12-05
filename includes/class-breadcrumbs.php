<?php
/**
 * Basic Breadcrumb trails (free)
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class RudyQ_SEO_Fix_Breadcrumbs {

	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_shortcode( 'rudyq_breadcrumbs', array( $this, 'shortcode' ) );
		add_action( 'wp_head', array( $this, 'schema' ), 6 );
	}

	/**
	 * [rudyq_breadcrumbs] shortcode
	 */
	public function shortcode( $atts ) {
		$settings = get_option( 'rudyq_seo_fix_settings', array() );
		if ( empty( $settings['breadcrumbs_enabled'] ) ) {
			return '';
		}

		$items = $this->get_items();
		if ( count( $items ) < 2 ) {
			return '';
		}

		$html = '<nav class="rudyq-breadcrumbs" aria-label="Breadcrumb"><ol>';
		$last = count( $items ) - 1;
		foreach ( $items as $i => $item ) {
			if ( $i === $last ) {
				$html .= '<li class="current" aria-current="page">' . esc_html( $item['name'] ) . '</li>';
			} else {
				$html .= '<li><a href="' . esc_url( $item['url'] ) . '">' . esc_html( $item['name'] ) . '</a></li>';
			}
		}
		$html .= '</ol></nav>';

		return $html;
	}

	public function get_items() {
		$items = array(
			array(
				'name' => __( 'Home', 'rudyq-seo-fix' ),
				'url'  => home_url( '/' ),
			),
		);

		if ( is_singular() ) {
			if ( is_singular( 'post' ) ) {
				$cats = get_the_category();
				if ( $cats ) {
					$items[] = array(
						'name' => $cats[0]->name,
						'url'  => get_category_link( $cats[0]->term_id ),
					);
				}
			}
			$items[] = array(
				'name' => get_the_title(),
				'url'  => get_permalink(),
			);
		} elseif ( is_category() ) {
			$items[] = array(
				'name' => single_cat_title( '', false ),
				'url'  => get_category_link( get_queried_object_id() ),
			);
		} elseif ( is_page() ) {
			// ancestors
			$ancestors = array_reverse( get_post_ancestors( get_the_ID() ) );
			foreach ( $ancestors as $aid ) {
				$items[] = array(
					'name' => get_the_title( $aid ),
					'url'  => get_permalink( $aid ),
				);
			}
			$items[] = array(
				'name' => get_the_title(),
				'url'  => get_permalink(),
			);
		}

		return $items;
	}

	/**
	 * BreadcrumbList schema
	 */
	public function schema() {
		$settings = get_option( 'rudyq_seo_fix_settings', array() );
		if ( empty( $settings['breadcrumbs_enabled'] ) || is_front_page() ) {
			return;
		}

		$items = $this->get_items();
		if ( count( $items ) < 2 ) {
			return;
		}

		$list = array();
		foreach ( $items as $i => $item ) {
			$list[] = array(
				'@type'    => 'ListItem',
				'position' => $i + 1,
				'name'     => $item['name'],
				'item'     => $item['url'],
			);
		}

		$data = array(
			'@context'        => 'https://schema.org',
			'@type'           => 'BreadcrumbList',
			'itemListElement' => $list,
		);

		$json = wp_json_encode(
			$data,
			JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
		);
		if ( false === $json ) {
			return;
		}
		// JSON_HEX_* flags keep this safe inside an HTML script element.
		echo '<script type="application/ld+json">' . $json . '</script>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}
