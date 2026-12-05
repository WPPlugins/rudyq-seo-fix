<?php
/**
 * Basic robots.txt viewer & editor (free)
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class RudyQ_SEO_Fix_Robots {

	/**
	 * Common AI / search bots for quick add/remove
	 */
	public static function known_bots() {
		return array(
			'Googlebot'          => 'Google Search',
			'Bingbot'            => 'Bing Search',
			'Slurp'              => 'Yahoo',
			'DuckDuckBot'        => 'DuckDuckGo',
			'YandexBot'          => 'Yandex',
			'GPTBot'             => 'OpenAI GPTBot (ChatGPT training)',
			'ChatGPT-User'       => 'ChatGPT browsing',
			'CCBot'              => 'Common Crawl',
			'anthropic-ai'       => 'Anthropic Claude',
			'Claude-Web'         => 'Claude Web',
			'Google-Extended'    => 'Google Gemini / AI training',
			'Bytespider'         => 'ByteDance / TikTok',
			'FacebookBot'        => 'Meta / Facebook',
			'Applebot'           => 'Apple',
			'PerplexityBot'      => 'Perplexity AI',
		);
	}

	/**
	 * Get current robots.txt content (virtual or physical)
	 */
	public static function get_content() {
		$settings = get_option( 'rudyq_seo_fix_settings', array() );
		$custom   = isset( $settings['robots_custom'] ) ? $settings['robots_custom'] : '';

		if ( ! empty( $custom ) ) {
			return $custom;
		}

		// Default WordPress-style robots
		$content  = "User-agent: *\n";
		$content .= "Disallow: /wp-admin/\n";
		$content .= "Allow: /wp-admin/admin-ajax.php\n\n";
		$content .= 'Sitemap: ' . home_url( '/sitemap.xml' ) . "\n";

		return $content;
	}

	/**
	 * Save custom robots.txt content
	 */
	public static function save_content( $content ) {
		$settings = get_option( 'rudyq_seo_fix_settings', array() );
		$settings['robots_custom'] = sanitize_textarea_field( $content );
		update_option( 'rudyq_seo_fix_settings', $settings );
		return true;
	}

	/**
	 * Add or remove a User-agent block for a bot
	 */
	public static function toggle_bot( $bot, $allow = true ) {
		$content = self::get_content();
		$lines   = preg_split( '/\r\n|\r|\n/', $content );
		$new     = array();
		$skip    = false;

		foreach ( $lines as $line ) {
			if ( preg_match( '/^User-agent:\s*' . preg_quote( $bot, '/' ) . '\s*$/i', $line ) ) {
				$skip = true;
				continue;
			}
			if ( $skip && ( preg_match( '/^User-agent:/i', $line ) || preg_match( '/^Sitemap:/i', $line ) ) ) {
				$skip = false;
			}
			if ( $skip && ( preg_match( '/^Disallow:/i', $line ) || preg_match( '/^Allow:/i', $line ) || trim( $line ) === '' ) ) {
				continue;
			}
			if ( ! $skip ) {
				$new[] = $line;
			}
		}

		if ( ! $allow ) {
			// Block the bot
			$new[] = '';
			$new[] = 'User-agent: ' . $bot;
			$new[] = 'Disallow: /';
		} else {
			// Explicitly allow (optional)
			$new[] = '';
			$new[] = 'User-agent: ' . $bot;
			$new[] = 'Allow: /';
		}

		return self::save_content( implode( "\n", $new ) );
	}

	/**
	 * Serve virtual robots.txt if no physical file exists
	 */
	public static function maybe_serve() {
		if ( is_robots() ) {
			$physical = ABSPATH . 'robots.txt';
			if ( file_exists( $physical ) ) {
				return; // Let the file take precedence
			}

			header( 'Content-Type: text/plain; charset=utf-8' );
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- plain-text robots.txt content, already sanitized on save
			echo self::get_content();
			exit;
		}
	}
}

// Hook early
add_action( 'init', array( 'RudyQ_SEO_Fix_Robots', 'maybe_serve' ), 1 );
