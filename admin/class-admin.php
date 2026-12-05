<?php
/**
 * Admin UI – tabbed interface
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class RudyQ_SEO_Fix_Admin {

	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
		add_action( 'wp_ajax_rudyq_run_scan', array( $this, 'ajax_run_scan' ) );
		add_action( 'wp_ajax_rudyq_fix_issue', array( $this, 'ajax_fix_issue' ) );
		add_action( 'admin_init', array( $this, 'handle_forms' ) );
	}

	public function menu() {
		add_menu_page(
			__( 'RudyQ SEO Fix', 'rudyq-seo-fix' ),
			__( 'RudyQ SEO Fix', 'rudyq-seo-fix' ),
			'manage_options',
			'rudyq-seo-fix',
			array( $this, 'page' ),
			'dashicons-hammer',
			58
		);
	}

	public function assets( $hook ) {
		if ( 'toplevel_page_rudyq-seo-fix' !== $hook ) {
			return;
		}
		wp_enqueue_style( 'rudyq-seo-fix-admin', RUDYQ_SEO_FIX_URL . 'assets/css/admin.css', array(), RUDYQ_SEO_FIX_VERSION );
		wp_enqueue_script( 'rudyq-seo-fix-admin', RUDYQ_SEO_FIX_URL . 'assets/js/admin.js', array( 'jquery' ), RUDYQ_SEO_FIX_VERSION, true );
		wp_localize_script( 'rudyq-seo-fix-admin', 'rudyqSeoFix', array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'nonce'   => wp_create_nonce( 'rudyq_seo_fix' ),
			'i18n'    => array(
				'scanning' => __( 'Scanning… please wait', 'rudyq-seo-fix' ),
				'fixing'   => __( 'Fixing…', 'rudyq-seo-fix' ),
				'done'     => __( 'Done!', 'rudyq-seo-fix' ),
			),
		) );
	}

	public function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only tab navigation, no state change
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'scan';
		$tabs = array(
			'scan'     => __( '1. Scan', 'rudyq-seo-fix' ),
			'fix'      => __( '2. Fix Issues', 'rudyq-seo-fix' ),
			'crawlers' => __( '3. IndexNow / LLMs / Robots', 'rudyq-seo-fix' ),
			'sitemap'  => __( '4. Sitemap', 'rudyq-seo-fix' ),
			'pro'      => __( '5. Credits & Pro', 'rudyq-seo-fix' ),
		);
		?>
		<div class="wrap rudyq-seo-fix-wrap">
			<h1>
				<span class="dashicons dashicons-hammer" style="font-size:28px;margin-right:8px;"></span>
				<?php esc_html_e( 'RudyQ SEO Fix', 'rudyq-seo-fix' ); ?>
				<span class="rudyq-version">v<?php echo esc_html( RUDYQ_SEO_FIX_VERSION ); ?> Free</span>
			</h1>
			<p class="rudyq-tagline">
				<?php esc_html_e( 'We fix your website to optimise before adding missing SEO options. If something is broken — we fix it.', 'rudyq-seo-fix' ); ?>
			</p>

			<nav class="nav-tab-wrapper rudyq-tabs">
				<?php foreach ( $tabs as $key => $label ) : ?>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=rudyq-seo-fix&tab=' . $key ) ); ?>"
					   class="nav-tab <?php echo $tab === $key ? 'nav-tab-active' : ''; ?>">
						<?php echo esc_html( $label ); ?>
					</a>
				<?php endforeach; ?>
			</nav>

			<div class="rudyq-tab-content">
				<?php
				switch ( $tab ) {
					case 'fix':
						$this->tab_fix();
						break;
					case 'crawlers':
						$this->tab_crawlers();
						break;
					case 'sitemap':
						$this->tab_sitemap();
						break;
					case 'pro':
						$this->tab_pro();
						break;
					default:
						$this->tab_scan();
				}
				?>
			</div>
		</div>
		<?php
	}

	/* ------------------------------------------------------------------ */
	/*  TAB 1 – Scan                                                      */
	/* ------------------------------------------------------------------ */
	private function tab_scan() {
		$last = get_option( 'rudyq_seo_fix_last_scan' );
		?>
		<div class="rudyq-card">
			<h2><?php esc_html_e( 'Website Health Scan', 'rudyq-seo-fix' ); ?></h2>
			<p><?php esc_html_e( 'Scan detects broken links, missing metadata, duplicates, orphaned pages and basic structured-data issues.', 'rudyq-seo-fix' ); ?></p>
			<div class="notice notice-info inline" style="margin:12px 0;">
				<p>
					<?php esc_html_e( 'External link checks: when you run a scan, the plugin may send lightweight HTTP HEAD requests from your server to external URLs found in your content to detect broken links. Those requests can expose your server IP address and the checked URL to the remote host. Only run a scan if you accept this. Internal links stay on your own site. See the plugin readme “External services” section for details.', 'rudyq-seo-fix' ); ?>
				</p>
			</div>

			<button type="button" id="rudyq-run-scan" class="button button-primary button-hero">
				<span class="dashicons dashicons-search"></span>
				<?php esc_html_e( 'Run Full Scan Now', 'rudyq-seo-fix' ); ?>
			</button>
			<span id="rudyq-scan-status" class="rudyq-status"></span>

			<?php if ( $last ) : ?>
				<p class="description" style="margin-top:12px;">
					<?php
					printf(
						/* translators: %s: date/time */
						esc_html__( 'Last scan: %s', 'rudyq-seo-fix' ),
						esc_html( $last['time'] )
					);
					?>
				</p>
			<?php endif; ?>
		</div>

		<div id="rudyq-scan-results">
			<?php
			if ( $last && ! empty( $last['results'] ) ) {
				$this->render_scan_results( $last['results'] );
			}
			?>
		</div>
		<?php
	}

	private function render_scan_results( $results ) {
		$summary = $results['summary'];
		?>
		<div class="rudyq-summary-grid">
			<div class="rudyq-stat <?php echo $summary['total_issues'] ? 'has-issues' : 'all-good'; ?>">
				<span class="num"><?php echo (int) $summary['total_issues']; ?></span>
				<span class="label"><?php esc_html_e( 'Total Issues', 'rudyq-seo-fix' ); ?></span>
			</div>
			<div class="rudyq-stat"><span class="num"><?php echo (int) $summary['broken_links']; ?></span><span class="label"><?php esc_html_e( 'Broken Links', 'rudyq-seo-fix' ); ?></span></div>
			<div class="rudyq-stat"><span class="num"><?php echo (int) $summary['missing_metadata']; ?></span><span class="label"><?php esc_html_e( 'Missing Meta', 'rudyq-seo-fix' ); ?></span></div>
			<div class="rudyq-stat"><span class="num"><?php echo (int) $summary['duplicate_titles']; ?></span><span class="label"><?php esc_html_e( 'Dup Titles', 'rudyq-seo-fix' ); ?></span></div>
			<div class="rudyq-stat"><span class="num"><?php echo (int) $summary['orphaned_pages']; ?></span><span class="label"><?php esc_html_e( 'Orphans', 'rudyq-seo-fix' ); ?></span></div>
			<div class="rudyq-stat"><span class="num"><?php echo (int) $summary['structured_data']; ?></span><span class="label"><?php esc_html_e( 'Schema', 'rudyq-seo-fix' ); ?></span></div>
		</div>

		<?php
		$this->render_issue_table( __( 'Broken Links', 'rudyq-seo-fix' ), $results['broken_links'], 'broken_links' );
		$this->render_issue_table( __( 'Missing Metadata', 'rudyq-seo-fix' ), $results['missing_metadata'], 'missing_metadata' );
		$this->render_issue_table( __( 'Duplicate Titles', 'rudyq-seo-fix' ), $results['duplicate_titles'], 'duplicate_titles' );
		$this->render_issue_table( __( 'Duplicate Descriptions', 'rudyq-seo-fix' ), $results['duplicate_descriptions'], 'duplicate_descriptions' );
		$this->render_issue_table( __( 'Orphaned Pages', 'rudyq-seo-fix' ), $results['orphaned_pages'], 'orphaned_pages' );
		$this->render_issue_table( __( 'Structured Data Issues', 'rudyq-seo-fix' ), $results['structured_data'], 'structured_data' );
	}

	private function render_issue_table( $title, $items, $type ) {
		if ( empty( $items ) ) {
			return;
		}
		?>
		<div class="rudyq-card rudyq-issue-card">
			<h3><?php echo esc_html( $title ); ?> <span class="count">(<?php echo count( $items ); ?>)</span></h3>
			<table class="widefat striped">
				<thead>
					<tr>
						<?php if ( 'broken_links' === $type ) : ?>
							<th><?php esc_html_e( 'Post', 'rudyq-seo-fix' ); ?></th>
							<th><?php esc_html_e( 'URL', 'rudyq-seo-fix' ); ?></th>
							<th><?php esc_html_e( 'Status', 'rudyq-seo-fix' ); ?></th>
							<th><?php esc_html_e( 'Type', 'rudyq-seo-fix' ); ?></th>
						<?php elseif ( 'missing_metadata' === $type || 'orphaned_pages' === $type || 'structured_data' === $type ) : ?>
							<th><?php esc_html_e( 'Post / Page', 'rudyq-seo-fix' ); ?></th>
							<th><?php esc_html_e( 'Details', 'rudyq-seo-fix' ); ?></th>
							<th><?php esc_html_e( 'Action', 'rudyq-seo-fix' ); ?></th>
						<?php else : ?>
							<th><?php esc_html_e( 'Value', 'rudyq-seo-fix' ); ?></th>
							<th><?php esc_html_e( 'Count', 'rudyq-seo-fix' ); ?></th>
							<th><?php esc_html_e( 'Post IDs', 'rudyq-seo-fix' ); ?></th>
						<?php endif; ?>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( array_slice( $items, 0, 20 ) as $item ) : ?>
						<tr>
							<?php if ( 'broken_links' === $type ) : ?>
								<td><?php echo esc_html( $item['post_title'] ); ?></td>
								<td><code><?php echo esc_html( $item['url'] ); ?></code></td>
								<td><span class="rudyq-badge bad"><?php echo esc_html( $item['status'] ); ?></span></td>
								<td><?php echo esc_html( $item['type'] ); ?></td>
							<?php elseif ( 'missing_metadata' === $type ) : ?>
								<td>
									<a href="<?php echo esc_url( $item['edit_link'] ); ?>" target="_blank">
										<?php echo esc_html( $item['post_title'] ); ?>
									</a>
								</td>
								<td><?php echo esc_html( implode( ', ', $item['missing'] ) ); ?></td>
								<td>
									<button type="button" class="button button-small rudyq-fix-btn"
										data-action="fix_description" data-id="<?php echo (int) $item['post_id']; ?>">
										<?php esc_html_e( 'Auto-fix Description', 'rudyq-seo-fix' ); ?>
									</button>
								</td>
							<?php elseif ( 'orphaned_pages' === $type ) : ?>
								<td>
									<a href="<?php echo esc_url( $item['edit_link'] ); ?>" target="_blank">
										<?php echo esc_html( $item['post_title'] ); ?>
									</a>
								</td>
								<td><a href="<?php echo esc_url( $item['permalink'] ); ?>" target="_blank"><?php esc_html_e( 'View', 'rudyq-seo-fix' ); ?></a></td>
								<td><span class="description"><?php esc_html_e( 'Add internal links or menu item', 'rudyq-seo-fix' ); ?></span></td>
							<?php elseif ( 'structured_data' === $type ) : ?>
								<td>
									<a href="<?php echo esc_url( $item['edit_link'] ); ?>" target="_blank">
										<?php echo esc_html( $item['post_title'] ); ?>
									</a>
								</td>
								<td><?php echo esc_html( $item['message'] ); ?></td>
								<td>
									<button type="button" class="button button-small rudyq-fix-btn"
										data-action="fix_schema" data-id="<?php echo (int) $item['post_id']; ?>">
										<?php esc_html_e( 'Assign Schema', 'rudyq-seo-fix' ); ?>
									</button>
								</td>
							<?php else : ?>
								<td><?php echo esc_html( isset( $item['title'] ) ? $item['title'] : $item['description'] ); ?></td>
								<td><?php echo (int) $item['count']; ?></td>
								<td><?php echo esc_html( implode( ', ', $item['post_ids'] ) ); ?></td>
							<?php endif; ?>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			<?php if ( count( $items ) > 20 ) : ?>
				<p class="description"><?php
					printf(
						/* translators: %d: total number of issues */
						esc_html__( 'Showing first 20 of %d issues.', 'rudyq-seo-fix' ),
						count( $items )
					);
				?></p>
			<?php endif; ?>
		</div>
		<?php
	}

	/* ------------------------------------------------------------------ */
	/*  TAB 2 – Fix                                                       */
	/* ------------------------------------------------------------------ */
	private function tab_fix() {
		$last = get_option( 'rudyq_seo_fix_last_scan' );
		$results = $last['results'] ?? null;
		?>
		<div class="rudyq-card">
			<h2><?php esc_html_e( 'One-Click Fixes (Free)', 'rudyq-seo-fix' ); ?></h2>
			<p><?php esc_html_e( 'Apply free automatic repairs. Run a scan first for the latest data.', 'rudyq-seo-fix' ); ?></p>

			<?php if ( ! $results ) : ?>
				<div class="notice notice-warning inline"><p><?php esc_html_e( 'No scan data yet. Go to the Scan tab and run a full scan.', 'rudyq-seo-fix' ); ?></p></div>
			<?php else : ?>
				<div class="rudyq-fix-actions">
					<?php if ( ! empty( $results['missing_metadata'] ) ) : ?>
						<div class="rudyq-fix-item">
							<strong><?php
								printf(
									/* translators: %d: number of posts missing meta descriptions */
									esc_html__( 'Missing Meta Descriptions (%d)', 'rudyq-seo-fix' ),
									count( $results['missing_metadata'] )
								);
							?></strong>
							<p><?php esc_html_e( 'Auto-generate descriptions from content/excerpt.', 'rudyq-seo-fix' ); ?></p>
							<button type="button" class="button button-primary rudyq-bulk-fix"
								data-action="bulk_descriptions"
								data-ids="<?php echo esc_attr( implode( ',', wp_list_pluck( $results['missing_metadata'], 'post_id' ) ) ); ?>">
								<?php esc_html_e( 'Fix All Descriptions', 'rudyq-seo-fix' ); ?>
							</button>
						</div>
					<?php endif; ?>

					<?php if ( ! empty( $results['structured_data'] ) ) : ?>
						<div class="rudyq-fix-item">
							<strong><?php
								printf(
									/* translators: %d: number of posts missing schema */
									esc_html__( 'Missing Schema (%d)', 'rudyq-seo-fix' ),
									count( $results['structured_data'] )
								);
							?></strong>
							<p><?php esc_html_e( 'Assign basic Article / WebPage schema.', 'rudyq-seo-fix' ); ?></p>
							<button type="button" class="button button-primary rudyq-bulk-fix"
								data-action="bulk_schema"
								data-ids="<?php echo esc_attr( implode( ',', wp_list_pluck( $results['structured_data'], 'post_id' ) ) ); ?>">
								<?php esc_html_e( 'Assign Schema to All', 'rudyq-seo-fix' ); ?>
							</button>
						</div>
					<?php endif; ?>

					<?php if ( empty( $results['missing_metadata'] ) && empty( $results['structured_data'] ) ) : ?>
						<div class="notice notice-success inline"><p><?php esc_html_e( 'No auto-fixable free issues found in the last scan. Great job!', 'rudyq-seo-fix' ); ?></p></div>
					<?php endif; ?>
				</div>
			<?php endif; ?>
		</div>

		<div class="rudyq-card">
			<h2><?php esc_html_e( 'Simple Redirection Manager', 'rudyq-seo-fix' ); ?></h2>
			<p><?php esc_html_e( 'Create 301/302 redirects to eliminate 404 errors.', 'rudyq-seo-fix' ); ?></p>

			<form method="post" action="">
				<?php wp_nonce_field( 'rudyq_redirect_add', 'rudyq_redirect_nonce' ); ?>
				<input type="hidden" name="rudyq_action" value="add_redirect">
				<table class="form-table">
					<tr>
						<th><label for="redirect_from"><?php esc_html_e( 'From (path or full URL)', 'rudyq-seo-fix' ); ?></label></th>
						<td><input type="text" name="redirect_from" id="redirect_from" class="regular-text" placeholder="/old-page/" required></td>
					</tr>
					<tr>
						<th><label for="redirect_to"><?php esc_html_e( 'To (full URL)', 'rudyq-seo-fix' ); ?></label></th>
						<td><input type="url" name="redirect_to" id="redirect_to" class="regular-text" placeholder="https://example.com/new-page/" required></td>
					</tr>
					<tr>
						<th><label for="redirect_code"><?php esc_html_e( 'Type', 'rudyq-seo-fix' ); ?></label></th>
						<td>
							<select name="redirect_code" id="redirect_code">
								<option value="301">301 Permanent</option>
								<option value="302">302 Temporary</option>
							</select>
						</td>
					</tr>
				</table>
				<?php submit_button( __( 'Add Redirect', 'rudyq-seo-fix' ) ); ?>
			</form>

			<?php
			$redirects = RudyQ_SEO_Fix_Redirects::get_all();
			if ( $redirects ) :
				?>
				<table class="widefat striped" style="margin-top:20px;">
					<thead>
						<tr>
							<th><?php esc_html_e( 'From', 'rudyq-seo-fix' ); ?></th>
							<th><?php esc_html_e( 'To', 'rudyq-seo-fix' ); ?></th>
							<th><?php esc_html_e( 'Code', 'rudyq-seo-fix' ); ?></th>
							<th><?php esc_html_e( 'Hits', 'rudyq-seo-fix' ); ?></th>
							<th></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $redirects as $key => $r ) : ?>
							<tr>
								<td><code><?php echo esc_html( $r['from'] ); ?></code></td>
								<td><?php echo esc_html( $r['to'] ); ?></td>
								<td><?php echo (int) $r['code']; ?></td>
								<td><?php echo (int) ( $r['hits'] ?? 0 ); ?></td>
								<td>
									<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin.php?page=rudyq-seo-fix&tab=fix&delete_redirect=' . $key ), 'rudyq_delete_redirect' ) ); ?>"
									   class="button button-small" onclick="return confirm('Delete this redirect?');">
										<?php esc_html_e( 'Delete', 'rudyq-seo-fix' ); ?>
									</a>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</div>
		<?php
	}

	/* ------------------------------------------------------------------ */
	/*  TAB 3 – Crawlers / IndexNow / LLMs / Robots                       */
	/* ------------------------------------------------------------------ */
	private function tab_crawlers() {
		$settings = get_option( 'rudyq_seo_fix_settings', array() );
		$key      = RudyQ_SEO_Fix_IndexNow::get_key();
		?>
		<div class="rudyq-card">
			<h2><?php esc_html_e( 'IndexNow', 'rudyq-seo-fix' ); ?></h2>
			<p><?php esc_html_e( 'Notify Bing, Yandex and other IndexNow partners when content changes. Automatic submission is off by default; enable it only if you want the plugin to contact IndexNow when you publish.', 'rudyq-seo-fix' ); ?></p>
			<p>
				<strong><?php esc_html_e( 'Your Key:', 'rudyq-seo-fix' ); ?></strong>
				<code><?php echo esc_html( $key ); ?></code><br>
				<strong><?php esc_html_e( 'Key File:', 'rudyq-seo-fix' ); ?></strong>
				<a href="<?php echo esc_url( RudyQ_SEO_Fix_IndexNow::key_location() ); ?>" target="_blank" rel="noopener noreferrer">
					<?php echo esc_html( RudyQ_SEO_Fix_IndexNow::key_location() ); ?>
				</a>
			</p>
			<form method="post">
				<?php wp_nonce_field( 'rudyq_indexnow_settings', 'rudyq_indexnow_settings_nonce' ); ?>
				<input type="hidden" name="rudyq_action" value="save_indexnow_settings">
				<p>
					<label>
						<input type="checkbox" name="indexnow_auto" value="1" <?php checked( ! empty( $settings['indexnow_auto'] ) ); ?>>
						<?php esc_html_e( 'Automatically submit published posts and pages to IndexNow (optional opt-in)', 'rudyq-seo-fix' ); ?>
					</label>
				</p>
				<?php submit_button( __( 'Save IndexNow Settings', 'rudyq-seo-fix' ), 'secondary' ); ?>
			</form>
			<form method="post" style="margin-top:16px;">
				<?php wp_nonce_field( 'rudyq_indexnow_submit', 'rudyq_indexnow_nonce' ); ?>
				<input type="hidden" name="rudyq_action" value="indexnow_submit">
				<p>
					<label><?php esc_html_e( 'URLs to submit manually (one per line)', 'rudyq-seo-fix' ); ?></label><br>
					<textarea name="indexnow_urls" rows="4" class="large-text"><?php echo esc_textarea( home_url( '/' ) . "\n" . home_url( '/sitemap.xml' ) ); ?></textarea>
				</p>
				<?php submit_button( __( 'Submit to IndexNow', 'rudyq-seo-fix' ), 'primary' ); ?>
			</form>
		</div>

		<div class="rudyq-card">
			<h2><?php esc_html_e( 'LLMs.txt Generator', 'rudyq-seo-fix' ); ?></h2>
			<p><?php esc_html_e( 'Create a llms.txt file so AI search tools (ChatGPT, Perplexity, etc.) can better understand and cite your content.', 'rudyq-seo-fix' ); ?></p>
			<p>
				<strong><?php esc_html_e( 'Public URL:', 'rudyq-seo-fix' ); ?></strong>
				<a href="<?php echo esc_url( home_url( '/llms.txt' ) ); ?>" target="_blank"><?php echo esc_html( home_url( '/llms.txt' ) ); ?></a>
			</p>
			<form method="post">
				<?php wp_nonce_field( 'rudyq_llms_save', 'rudyq_llms_nonce' ); ?>
				<input type="hidden" name="rudyq_action" value="save_llms">
				<textarea name="llms_content" rows="14" class="large-text code"><?php echo esc_textarea( RudyQ_SEO_Fix_LLMs::get_content() ); ?></textarea>
				<p>
					<label>
						<input type="checkbox" name="llms_enabled" value="1" <?php checked( ! empty( $settings['llms_enabled'] ) ); ?>>
						<?php esc_html_e( 'Enable /llms.txt endpoint', 'rudyq-seo-fix' ); ?>
					</label>
				</p>
				<?php submit_button( __( 'Save LLMs.txt', 'rudyq-seo-fix' ) ); ?>
				<button type="submit" name="rudyq_action" value="regenerate_llms" class="button">
					<?php esc_html_e( 'Regenerate from site data', 'rudyq-seo-fix' ); ?>
				</button>
			</form>
		</div>

		<div class="rudyq-card">
			<h2><?php esc_html_e( 'Robots.txt Manager', 'rudyq-seo-fix' ); ?></h2>
			<p><?php esc_html_e( 'View and edit robots.txt. Quickly block or allow AI crawlers and search bots.', 'rudyq-seo-fix' ); ?></p>

			<form method="post">
				<?php wp_nonce_field( 'rudyq_robots_save', 'rudyq_robots_nonce' ); ?>
				<input type="hidden" name="rudyq_action" value="save_robots">
				<textarea name="robots_content" rows="12" class="large-text code"><?php echo esc_textarea( RudyQ_SEO_Fix_Robots::get_content() ); ?></textarea>
				<?php submit_button( __( 'Save Robots.txt', 'rudyq-seo-fix' ) ); ?>
			</form>

			<h3><?php esc_html_e( 'Quick Bot Controls', 'rudyq-seo-fix' ); ?></h3>
			<div class="rudyq-bot-grid">
				<?php foreach ( RudyQ_SEO_Fix_Robots::known_bots() as $bot => $label ) : ?>
					<form method="post" style="display:inline-block;margin:4px;">
						<?php wp_nonce_field( 'rudyq_bot_toggle', 'rudyq_bot_nonce' ); ?>
						<input type="hidden" name="rudyq_action" value="toggle_bot">
						<input type="hidden" name="bot_name" value="<?php echo esc_attr( $bot ); ?>">
						<button type="submit" name="bot_action" value="block" class="button button-small">
							<?php
							echo esc_html(
								sprintf(
									/* translators: %s: bot / user-agent name */
									__( 'Block %s', 'rudyq-seo-fix' ),
									$bot
								)
							);
							?>
						</button>
						<button type="submit" name="bot_action" value="allow" class="button button-small">
							<?php
							echo esc_html(
								sprintf(
									/* translators: %s: bot / user-agent name */
									__( 'Allow %s', 'rudyq-seo-fix' ),
									$bot
								)
							);
							?>
						</button>
						<br><small><?php echo esc_html( $label ); ?></small>
					</form>
				<?php endforeach; ?>
			</div>
		</div>
		<?php
	}

	/* ------------------------------------------------------------------ */
	/*  TAB 4 – Sitemap                                                   */
	/* ------------------------------------------------------------------ */
	private function tab_sitemap() {
		$settings = get_option( 'rudyq_seo_fix_settings', array() );
		$sitemap_url = home_url( '/sitemap.xml' );
		?>
		<div class="rudyq-card">
			<h2><?php esc_html_e( 'XML Sitemap', 'rudyq-seo-fix' ); ?></h2>
			<p><?php esc_html_e( 'Automatically generated XML sitemap so search engines can understand your site structure.', 'rudyq-seo-fix' ); ?></p>

			<p>
				<strong><?php esc_html_e( 'Sitemap URL:', 'rudyq-seo-fix' ); ?></strong>
				<a href="<?php echo esc_url( $sitemap_url ); ?>" target="_blank"><?php echo esc_html( $sitemap_url ); ?></a>
			</p>

			<form method="post">
				<?php wp_nonce_field( 'rudyq_sitemap_settings', 'rudyq_sitemap_nonce' ); ?>
				<input type="hidden" name="rudyq_action" value="save_sitemap_settings">
				<label>
					<input type="checkbox" name="sitemap_enabled" value="1" <?php checked( ! empty( $settings['sitemap_enabled'] ) ); ?>>
					<?php esc_html_e( 'Enable XML Sitemap', 'rudyq-seo-fix' ); ?>
				</label>
				<?php submit_button( __( 'Save Settings', 'rudyq-seo-fix' ), 'secondary' ); ?>
			</form>

			<form method="post" style="margin-top:20px;">
				<?php wp_nonce_field( 'rudyq_sitemap_submit', 'rudyq_sitemap_submit_nonce' ); ?>
				<input type="hidden" name="rudyq_action" value="submit_sitemap">
				<?php submit_button( __( 'Ping Google & Bing + Submit via IndexNow', 'rudyq-seo-fix' ), 'primary' ); ?>
			</form>
		</div>
		<?php
	}

	/* ------------------------------------------------------------------ */
	/*  TAB 5 – Credits & Pro                                             */
	/* ------------------------------------------------------------------ */
	private function tab_pro() {
		?>
		<div class="rudyq-card">
			<h2><?php esc_html_e( 'What is included in the Free version', 'rudyq-seo-fix' ); ?></h2>
			<ul class="rudyq-feature-list">
				<li>Broken internal & external link detection</li>
				<li>Missing metadata detection + one-click auto-description</li>
				<li>Duplicate titles & descriptions detection</li>
				<li>Orphaned-page detection</li>
				<li>Basic structured-data validation + assign Schema</li>
				<li>XML Sitemap (auto-generation)</li>
				<li>SEO Meta Box (title, description, keyphrase, basic analysis)</li>
				<li>Breadcrumb trails + BreadcrumbList schema</li>
				<li>Open Graph & Twitter Card metadata</li>
				<li>Simple Redirection Manager (404 → redirect)</li>
				<li>IndexNow (manual submit + optional auto on publish)</li>
				<li>LLMs.txt Generator</li>
				<li>Robots.txt editor + AI / search bot controls</li>
				<li>Basic Schema.org (Article, WebPage, Organization…)</li>
			</ul>
		</div>

		<div class="rudyq-card rudyq-pro-card">
			<h2><?php esc_html_e( 'RudyQ SEO Fix Pro', 'rudyq-seo-fix' ); ?></h2>
			<p><?php esc_html_e( 'Unlock the full repair assistant experience:', 'rudyq-seo-fix' ); ?></p>
			<ul class="rudyq-feature-list pro">
				<li>Full Automatic SEO &amp; Content Auditor with actionable repair suggestions</li>
				<li>AI-assisted content improvement &amp; recommendations</li>
				<li>SEO Assistant – bulk generate SEO titles, meta descriptions &amp; image alt text across multiple posts</li>
				<li>REST API – direct HTTP access to all SEO abilities for custom integrations &amp; headless workflows</li>
				<li>Connect to Google Search Console – deeper integration with Webmaster Tools</li>
				<li>Search Statistics – track keyword rankings &amp; important SEO metrics with 1-click (GSC powered)</li>
				<li>Keyword Rank Tracker – ranking data right inside your WordPress dashboard</li>
				<li>SEO Revisions – track any changes you make and see their impact on SEO + Google update timeline</li>
				<li>Advanced AI crawler management – Content-Signal directives, selective blocking, add/remove AI/search/scraper/training bots beyond basic robots.txt / llms.txt</li>
				<li>Advanced structured-data validation &amp; fixing helpers (FAQ, HowTo, Product, LocalBusiness, custom types + auto-fix)</li>
				<li>Bulk / advanced Redirection Manager features</li>
				<li>Full AI crawler + advanced llms.txt options</li>
				<li>Bulk / scheduled automatic repair workflows</li>
				<li>Referral Traffic Tracking – focus on partnerships and backlinks</li>
				<li>Priority support</li>
			</ul>
			<p class="rudyq-cta">
				<strong><?php esc_html_e( 'A practical SEO repair assistant — not another settings plugin.', 'rudyq-seo-fix' ); ?></strong>
			</p>
		</div>

		<div class="rudyq-card">
			<h2><?php esc_html_e( 'Credits', 'rudyq-seo-fix' ); ?></h2>
			<p>
				<strong>RudyQ SEO Fix</strong> v<?php echo esc_html( RUDYQ_SEO_FIX_VERSION ); ?><br>
				<?php esc_html_e( 'Built to find and fix common SEO problems before you add more SEO options.', 'rudyq-seo-fix' ); ?>
			</p>
			<p class="description">
				<?php esc_html_e( 'This free version focuses on detection and safe one-click repairs. A future Pro version may add AI assistance, bulk automation, ranking data, and developer tools.', 'rudyq-seo-fix' ); ?>
			</p>
		</div>
		<?php
	}

	/* ------------------------------------------------------------------ */
	/*  AJAX & Form handlers                                              */
	/* ------------------------------------------------------------------ */
	public function ajax_run_scan() {
		check_ajax_referer( 'rudyq_seo_fix', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Unauthorized' ) );
		}

		// Allow longer runtime for a full site scan when possible.
		if ( function_exists( 'set_time_limit' ) ) {
			@set_time_limit( 120 ); // phpcs:ignore Squiz.PHP.DiscouragedFunctions.Discouraged -- intentional for scan workload
		}

		$results = RudyQ_SEO_Fix_Scanner::run_scan();
		ob_start();
		$this->render_scan_results( $results );
		$html = ob_get_clean();

		wp_send_json_success( array(
			'html'    => $html,
			'summary' => $results['summary'],
		) );
	}

	public function ajax_fix_issue() {
		check_ajax_referer( 'rudyq_seo_fix', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Unauthorized' ) );
		}

		$action  = isset( $_POST['fix_action'] ) ? sanitize_key( $_POST['fix_action'] ) : '';
		$post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
		$ids     = isset( $_POST['ids'] ) ? array_map( 'absint', explode( ',', sanitize_text_field( wp_unslash( $_POST['ids'] ) ) ) ) : array();

		$result = false;
		$message = '';

		switch ( $action ) {
			case 'fix_description':
				$result = RudyQ_SEO_Fix_Fixer::fix_missing_description( $post_id );
				$message = $result ? __( 'Description generated.', 'rudyq-seo-fix' ) : __( 'Could not generate description.', 'rudyq-seo-fix' );
				break;
			case 'fix_schema':
				$result = RudyQ_SEO_Fix_Fixer::fix_schema_type( $post_id );
				$message = $result ? __( 'Schema assigned.', 'rudyq-seo-fix' ) : __( 'Failed.', 'rudyq-seo-fix' );
				break;
			case 'bulk_descriptions':
				$done = RudyQ_SEO_Fix_Fixer::bulk_fix_descriptions( $ids );
				$result = true;
				/* translators: %d: number of descriptions fixed */
				$message = sprintf( __( 'Fixed %d descriptions.', 'rudyq-seo-fix' ), $done );
				break;
			case 'bulk_schema':
				$done = RudyQ_SEO_Fix_Fixer::bulk_fix_schema( $ids );
				$result = true;
				/* translators: %d: number of items that received schema */
				$message = sprintf( __( 'Assigned schema to %d items.', 'rudyq-seo-fix' ), $done );
				break;
		}

		if ( $result ) {
			wp_send_json_success( array( 'message' => $message ) );
		}
		wp_send_json_error( array( 'message' => $message ) );
	}

	public function handle_forms() {
		// Privileged actions require manage_options.
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		// Handle GET delete redirect (nonce + capability required).
		if ( isset( $_GET['delete_redirect'] ) && isset( $_GET['_wpnonce'] ) ) {
			if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'rudyq_delete_redirect' ) ) {
				return;
			}
			RudyQ_SEO_Fix_Redirects::delete( sanitize_text_field( wp_unslash( $_GET['delete_redirect'] ) ) );
			wp_safe_redirect( admin_url( 'admin.php?page=rudyq-seo-fix&tab=fix&deleted=1' ) );
			exit;
		}

		if ( ! isset( $_POST['rudyq_action'] ) ) {
			return;
		}

		$action = sanitize_key( wp_unslash( $_POST['rudyq_action'] ) );

		switch ( $action ) {
			case 'add_redirect':
				check_admin_referer( 'rudyq_redirect_add', 'rudyq_redirect_nonce' );
				$from = isset( $_POST['redirect_from'] ) ? esc_url_raw( wp_unslash( $_POST['redirect_from'] ) ) : '';
				$to   = isset( $_POST['redirect_to'] ) ? esc_url_raw( wp_unslash( $_POST['redirect_to'] ) ) : '';
				$code = isset( $_POST['redirect_code'] ) ? absint( $_POST['redirect_code'] ) : 301;
				if ( $from && $to ) {
					RudyQ_SEO_Fix_Fixer::add_redirect( $from, $to, $code );
				}
				wp_safe_redirect( admin_url( 'admin.php?page=rudyq-seo-fix&tab=fix&added=1' ) );
				exit;

			case 'save_indexnow_settings':
				check_admin_referer( 'rudyq_indexnow_settings', 'rudyq_indexnow_settings_nonce' );
				$settings = get_option( 'rudyq_seo_fix_settings', array() );
				$settings['indexnow_auto'] = isset( $_POST['indexnow_auto'] ) ? 1 : 0;
				update_option( 'rudyq_seo_fix_settings', $settings );
				wp_safe_redirect( admin_url( 'admin.php?page=rudyq-seo-fix&tab=crawlers&saved=1' ) );
				exit;

			case 'indexnow_submit':
				check_admin_referer( 'rudyq_indexnow_submit', 'rudyq_indexnow_nonce' );
				$raw  = isset( $_POST['indexnow_urls'] ) ? sanitize_textarea_field( wp_unslash( $_POST['indexnow_urls'] ) ) : '';
				$urls = array_filter( array_map( 'trim', explode( "\n", $raw ) ) );
				$result = RudyQ_SEO_Fix_IndexNow::submit( $urls );
				set_transient( 'rudyq_admin_notice', $result, 30 );
				wp_safe_redirect( admin_url( 'admin.php?page=rudyq-seo-fix&tab=crawlers' ) );
				exit;

			case 'save_llms':
				check_admin_referer( 'rudyq_llms_save', 'rudyq_llms_nonce' );
				$content = isset( $_POST['llms_content'] ) ? wp_kses_post( wp_unslash( $_POST['llms_content'] ) ) : '';
				RudyQ_SEO_Fix_LLMs::save_content( $content );
				$settings = get_option( 'rudyq_seo_fix_settings', array() );
				$settings['llms_enabled'] = isset( $_POST['llms_enabled'] ) ? 1 : 0;
				update_option( 'rudyq_seo_fix_settings', $settings );
				wp_safe_redirect( admin_url( 'admin.php?page=rudyq-seo-fix&tab=crawlers&saved=1' ) );
				exit;

			case 'regenerate_llms':
				check_admin_referer( 'rudyq_llms_save', 'rudyq_llms_nonce' );
				RudyQ_SEO_Fix_LLMs::save_content( RudyQ_SEO_Fix_LLMs::generate() );
				wp_safe_redirect( admin_url( 'admin.php?page=rudyq-seo-fix&tab=crawlers&regenerated=1' ) );
				exit;

			case 'save_robots':
				check_admin_referer( 'rudyq_robots_save', 'rudyq_robots_nonce' );
				$content = isset( $_POST['robots_content'] ) ? sanitize_textarea_field( wp_unslash( $_POST['robots_content'] ) ) : '';
				RudyQ_SEO_Fix_Robots::save_content( $content );
				wp_safe_redirect( admin_url( 'admin.php?page=rudyq-seo-fix&tab=crawlers&saved=1' ) );
				exit;

			case 'toggle_bot':
				check_admin_referer( 'rudyq_bot_toggle', 'rudyq_bot_nonce' );
				$bot    = isset( $_POST['bot_name'] ) ? sanitize_text_field( wp_unslash( $_POST['bot_name'] ) ) : '';
				$allow  = isset( $_POST['bot_action'] ) && 'allow' === $_POST['bot_action'];
				if ( $bot ) {
					RudyQ_SEO_Fix_Robots::toggle_bot( $bot, $allow );
				}
				wp_safe_redirect( admin_url( 'admin.php?page=rudyq-seo-fix&tab=crawlers&bot=1' ) );
				exit;

			case 'save_sitemap_settings':
				check_admin_referer( 'rudyq_sitemap_settings', 'rudyq_sitemap_nonce' );
				$settings = get_option( 'rudyq_seo_fix_settings', array() );
				$settings['sitemap_enabled'] = isset( $_POST['sitemap_enabled'] ) ? 1 : 0;
				update_option( 'rudyq_seo_fix_settings', $settings );
				flush_rewrite_rules();
				wp_safe_redirect( admin_url( 'admin.php?page=rudyq-seo-fix&tab=sitemap&saved=1' ) );
				exit;

			case 'submit_sitemap':
				check_admin_referer( 'rudyq_sitemap_submit', 'rudyq_sitemap_submit_nonce' );
				RudyQ_SEO_Fix_Sitemap::submit_to_engines();
				set_transient( 'rudyq_admin_notice', array( 'success' => true, 'message' => __( 'Sitemap pinged and submitted via IndexNow.', 'rudyq-seo-fix' ) ), 30 );
				wp_safe_redirect( admin_url( 'admin.php?page=rudyq-seo-fix&tab=sitemap' ) );
				exit;
		}
	}
}

// Admin notices
add_action( 'admin_notices', function() {
	$notice = get_transient( 'rudyq_admin_notice' );
	if ( $notice ) {
		delete_transient( 'rudyq_admin_notice' );
		$class = ! empty( $notice['success'] ) ? 'notice-success' : 'notice-error';
		echo '<div class="notice ' . esc_attr( $class ) . ' is-dismissible"><p>' . esc_html( $notice['message'] ) . '</p></div>';
	}
} );
