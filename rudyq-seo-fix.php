<?php
/**
 * Plugin Name:       RudyQ SEO Fix
 * Description:       Find and fix common SEO problems on your WordPress site: broken links, missing metadata, duplicate titles, orphaned pages, sitemap, robots.txt, IndexNow, and more.
 * Version:           1.0.2
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            RudyQ
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       rudyq-seo-fix
 * Domain Path:       /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'RUDYQ_SEO_FIX_VERSION', '1.0.2' );
define( 'RUDYQ_SEO_FIX_FILE', __FILE__ );
define( 'RUDYQ_SEO_FIX_PATH', plugin_dir_path( __FILE__ ) );
define( 'RUDYQ_SEO_FIX_URL', plugin_dir_url( __FILE__ ) );
define( 'RUDYQ_SEO_FIX_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Main plugin class
 */
final class RudyQ_SEO_Fix {

	/** @var RudyQ_SEO_Fix */
	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		$this->includes();
		$this->hooks();
	}

	private function includes() {
		require_once RUDYQ_SEO_FIX_PATH . 'includes/class-scanner.php';
		require_once RUDYQ_SEO_FIX_PATH . 'includes/class-fixer.php';
		require_once RUDYQ_SEO_FIX_PATH . 'includes/class-robots.php';
		require_once RUDYQ_SEO_FIX_PATH . 'includes/class-llms.php';
		require_once RUDYQ_SEO_FIX_PATH . 'includes/class-indexnow.php';
		require_once RUDYQ_SEO_FIX_PATH . 'includes/class-sitemap.php';
		require_once RUDYQ_SEO_FIX_PATH . 'includes/class-metabox.php';
		require_once RUDYQ_SEO_FIX_PATH . 'includes/class-schema.php';
		require_once RUDYQ_SEO_FIX_PATH . 'includes/class-opengraph.php';
		require_once RUDYQ_SEO_FIX_PATH . 'includes/class-breadcrumbs.php';
		require_once RUDYQ_SEO_FIX_PATH . 'includes/class-redirects.php';
		require_once RUDYQ_SEO_FIX_PATH . 'admin/class-admin.php';
	}

	private function hooks() {
		register_activation_hook( RUDYQ_SEO_FIX_FILE, array( $this, 'activate' ) );
		register_deactivation_hook( RUDYQ_SEO_FIX_FILE, array( $this, 'deactivate' ) );
		add_action( 'init', array( $this, 'init' ) );
	}

	public function activate() {
		$defaults = array(
			'indexnow_key'           => wp_generate_password( 32, false ),
			'indexnow_auto'          => 0, // Opt-in only — no automatic external calls by default.
			'llms_enabled'           => 1,
			'robots_custom'          => '',
			'sitemap_enabled'        => 1,
			'og_enabled'             => 1,
			'schema_enabled'         => 1,
			'breadcrumbs_enabled'    => 1,
		);
		add_option( 'rudyq_seo_fix_settings', $defaults );
		flush_rewrite_rules();
	}

	public function deactivate() {
		flush_rewrite_rules();
	}

	public function init() {
		if ( ! is_admin() ) {
			RudyQ_SEO_Fix_OpenGraph::instance();
			RudyQ_SEO_Fix_Schema::instance();
			RudyQ_SEO_Fix_Breadcrumbs::instance();
		}

		RudyQ_SEO_Fix_Redirects::instance();
		RudyQ_SEO_Fix_Sitemap::instance();
		RudyQ_SEO_Fix_MetaBox::instance();

		if ( is_admin() ) {
			RudyQ_SEO_Fix_Admin::instance();
		}
	}
}

/**
 * Bootstrap
 */
function rudyq_seo_fix() {
	return RudyQ_SEO_Fix::instance();
}
rudyq_seo_fix();
