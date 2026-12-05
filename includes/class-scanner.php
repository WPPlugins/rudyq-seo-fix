<?php
/**
 * Website scanner – detects free-tier SEO issues
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class RudyQ_SEO_Fix_Scanner {

	/**
	 * Run a full free scan and return structured results
	 *
	 * @return array
	 */
	public static function run_scan() {
		$results = array(
			'broken_links'       => self::scan_broken_links(),
			'missing_metadata'   => self::scan_missing_metadata(),
			'duplicate_titles'   => self::scan_duplicate_titles(),
			'duplicate_descriptions' => self::scan_duplicate_descriptions(),
			'orphaned_pages'     => self::scan_orphaned_pages(),
			'structured_data'    => self::scan_structured_data(),
			'summary'            => array(),
		);

		// Build summary counts
		$results['summary'] = array(
			'broken_links'           => count( $results['broken_links'] ),
			'missing_metadata'       => count( $results['missing_metadata'] ),
			'duplicate_titles'       => count( $results['duplicate_titles'] ),
			'duplicate_descriptions' => count( $results['duplicate_descriptions'] ),
			'orphaned_pages'         => count( $results['orphaned_pages'] ),
			'structured_data'        => count( $results['structured_data'] ),
			'total_issues'           => 0,
		);

		$results['summary']['total_issues'] =
			$results['summary']['broken_links'] +
			$results['summary']['missing_metadata'] +
			$results['summary']['duplicate_titles'] +
			$results['summary']['duplicate_descriptions'] +
			$results['summary']['orphaned_pages'] +
			$results['summary']['structured_data'];

		update_option( 'rudyq_seo_fix_last_scan', array(
			'time'    => current_time( 'mysql' ),
			'results' => $results,
		) );

		return $results;
	}

	/**
	 * Detect broken internal & external links (sample of recent content)
	 */
	private static function scan_broken_links() {
		$issues = array();
		$posts  = get_posts( array(
			'post_type'      => array( 'post', 'page' ),
			'post_status'    => 'publish',
			'posts_per_page' => 30,
			'orderby'        => 'modified',
			'order'          => 'DESC',
		) );

		foreach ( $posts as $post ) {
			$content = $post->post_content;
			if ( empty( $content ) ) {
				continue;
			}

			// Extract hrefs
			preg_match_all( '/<a[^>]+href=["\']([^"\']+)["\']/i', $content, $matches );
			if ( empty( $matches[1] ) ) {
				continue;
			}

			$links = array_unique( $matches[1] );
			foreach ( $links as $url ) {
				$url = trim( $url );
				if ( empty( $url ) || 0 === strpos( $url, '#' ) || 0 === strpos( $url, 'mailto:' ) || 0 === strpos( $url, 'tel:' ) || 0 === strpos( $url, 'javascript:' ) ) {
					continue;
				}

				// Make absolute if relative
				if ( 0 === strpos( $url, '/' ) ) {
					$url = home_url( $url );
				}

				$status = self::check_url_status( $url );
				if ( $status >= 400 || 0 === $status ) {
					$issues[] = array(
						'post_id'   => $post->ID,
						'post_title'=> get_the_title( $post ),
						'url'       => $url,
						'status'    => $status ? $status : 'unreachable',
						'type'      => self::is_internal( $url ) ? 'internal' : 'external',
					);
				}
			}
		}

		return $issues;
	}

	/**
	 * Check HTTP status (lightweight HEAD request)
	 */
	private static function check_url_status( $url ) {
		$response = wp_remote_head( $url, array(
			'timeout'     => 8,
			'redirection' => 3,
			'sslverify'   => false,
			'user-agent'  => 'RudyQ-SEO-Fix/' . RUDYQ_SEO_FIX_VERSION,
		) );

		if ( is_wp_error( $response ) ) {
			return 0;
		}
		return (int) wp_remote_retrieve_response_code( $response );
	}

	private static function is_internal( $url ) {
		$host = wp_parse_url( home_url(), PHP_URL_HOST );
		$link_host = wp_parse_url( $url, PHP_URL_HOST );
		return empty( $link_host ) || $link_host === $host;
	}

	/**
	 * Posts / pages missing title or meta description
	 */
	private static function scan_missing_metadata() {
		$issues = array();
		$posts  = get_posts( array(
			'post_type'      => array( 'post', 'page' ),
			'post_status'    => 'publish',
			'posts_per_page' => 100,
		) );

		foreach ( $posts as $post ) {
			$title = get_the_title( $post );
			$meta  = get_post_meta( $post->ID, '_rudyq_meta_description', true );
			if ( empty( $meta ) ) {
				// Fallback to excerpt
				$meta = $post->post_excerpt;
			}

			$missing = array();
			if ( empty( $title ) ) {
				$missing[] = 'title';
			}
			if ( empty( $meta ) ) {
				$missing[] = 'description';
			}

			if ( ! empty( $missing ) ) {
				$issues[] = array(
					'post_id'    => $post->ID,
					'post_title' => $title ? $title : '(no title)',
					'missing'    => $missing,
					'edit_link'  => get_edit_post_link( $post->ID, 'raw' ),
				);
			}
		}

		return $issues;
	}

	/**
	 * Duplicate post titles
	 */
	private static function scan_duplicate_titles() {
		global $wpdb;

		$cache_key  = 'rudyq_dup_titles';
		$duplicates = wp_cache_get( $cache_key, 'rudyq_seo_fix' );
		if ( false === $duplicates ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- aggregated scan query; result cached below
			$duplicates = $wpdb->get_results(
				"SELECT post_title, COUNT(*) as cnt, GROUP_CONCAT(ID) as ids
				 FROM {$wpdb->posts}
				 WHERE post_status = 'publish' AND post_type IN ('post','page')
				 GROUP BY post_title
				 HAVING cnt > 1
				 LIMIT 50",
				ARRAY_A
			);
			wp_cache_set( $cache_key, $duplicates, 'rudyq_seo_fix', 5 * MINUTE_IN_SECONDS );
		}

		$issues = array();
		foreach ( $duplicates as $row ) {
			$ids = array_map( 'intval', explode( ',', $row['ids'] ) );
			$issues[] = array(
				'title'     => $row['post_title'],
				'count'     => (int) $row['cnt'],
				'post_ids'  => $ids,
			);
		}
		return $issues;
	}

	/**
	 * Duplicate meta descriptions (stored by this plugin)
	 */
	private static function scan_duplicate_descriptions() {
		global $wpdb;

		$cache_key  = 'rudyq_dup_descriptions';
		$duplicates = wp_cache_get( $cache_key, 'rudyq_seo_fix' );
		if ( false === $duplicates ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- aggregated scan query; result cached below
			$duplicates = $wpdb->get_results(
				"SELECT meta_value, COUNT(*) as cnt, GROUP_CONCAT(post_id) as ids
				 FROM {$wpdb->postmeta}
				 WHERE meta_key = '_rudyq_meta_description' AND meta_value != ''
				 GROUP BY meta_value
				 HAVING cnt > 1
				 LIMIT 50",
				ARRAY_A
			);
			wp_cache_set( $cache_key, $duplicates, 'rudyq_seo_fix', 5 * MINUTE_IN_SECONDS );
		}

		$issues = array();
		foreach ( $duplicates as $row ) {
			$ids = array_map( 'intval', explode( ',', $row['ids'] ) );
			$issues[] = array(
				'description' => wp_trim_words( $row['meta_value'], 12 ),
				'count'       => (int) $row['cnt'],
				'post_ids'    => $ids,
			);
		}
		return $issues;
	}

	/**
	 * Orphaned pages (no internal links pointing to them)
	 * Simple heuristic: pages that are not linked from any other published content
	 */
	private static function scan_orphaned_pages() {
		$pages = get_posts( array(
			'post_type'      => 'page',
			'post_status'    => 'publish',
			'posts_per_page' => 50,
			'post__not_in'   => array( (int) get_option( 'page_on_front' ), (int) get_option( 'page_for_posts' ) ),
		) );

		if ( empty( $pages ) ) {
			return array();
		}

		// Collect all internal links from recent content
		$linked_ids = array();
		$sources = get_posts( array(
			'post_type'      => array( 'post', 'page' ),
			'post_status'    => 'publish',
			'posts_per_page' => 80,
		) );

		foreach ( $sources as $src ) {
			preg_match_all( '/href=["\']([^"\']+)["\']/i', $src->post_content, $m );
			foreach ( $m[1] as $href ) {
				$id = url_to_postid( $href );
				if ( $id ) {
					$linked_ids[ $id ] = true;
				}
			}
		}

		// Also check menus
		$menus = wp_get_nav_menus();
		foreach ( $menus as $menu ) {
			$items = wp_get_nav_menu_items( $menu->term_id );
			if ( $items ) {
				foreach ( $items as $item ) {
					if ( 'post_type' === $item->type && 'page' === $item->object ) {
						$linked_ids[ (int) $item->object_id ] = true;
					}
				}
			}
		}

		$orphans = array();
		foreach ( $pages as $page ) {
			if ( ! isset( $linked_ids[ $page->ID ] ) ) {
				$orphans[] = array(
					'post_id'    => $page->ID,
					'post_title' => get_the_title( $page ),
					'permalink'  => get_permalink( $page ),
					'edit_link'  => get_edit_post_link( $page->ID, 'raw' ),
				);
			}
		}

		return $orphans;
	}

	/**
	 * Basic structured data validation (check for presence of JSON-LD on singular)
	 * This is a lightweight check – looks for common missing schema on posts/pages
	 */
	private static function scan_structured_data() {
		$issues = array();
		$posts  = get_posts( array(
			'post_type'      => array( 'post', 'page' ),
			'post_status'    => 'publish',
			'posts_per_page' => 40,
		) );

		$schema_enabled = (bool) ( get_option( 'rudyq_seo_fix_settings' )['schema_enabled'] ?? true );

		foreach ( $posts as $post ) {
			$has_schema = get_post_meta( $post->ID, '_rudyq_schema_type', true );
			if ( empty( $has_schema ) && $schema_enabled ) {
				$issues[] = array(
					'post_id'    => $post->ID,
					'post_title' => get_the_title( $post ),
					'message'    => __( 'No basic Schema.org type assigned', 'rudyq-seo-fix' ),
					'edit_link'  => get_edit_post_link( $post->ID, 'raw' ),
				);
			}
		}

		return $issues;
	}
}
