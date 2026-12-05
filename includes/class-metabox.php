<?php
/**
 * SEO Meta Box for posts & pages (free)
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class RudyQ_SEO_Fix_MetaBox {

	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'add_meta_boxes', array( $this, 'add_box' ) );
		add_action( 'save_post', array( $this, 'save' ), 10, 2 );
	}

	public function add_box() {
		$screens = array( 'post', 'page' );
		foreach ( $screens as $screen ) {
			add_meta_box(
				'rudyq_seo_fix_metabox',
				__( 'RudyQ SEO Fix', 'rudyq-seo-fix' ),
				array( $this, 'render' ),
				$screen,
				'normal',
				'high'
			);
		}
	}

	public function render( $post ) {
		wp_nonce_field( 'rudyq_seo_fix_meta', 'rudyq_seo_fix_nonce' );

		$title       = get_post_meta( $post->ID, '_rudyq_seo_title', true );
		$description = get_post_meta( $post->ID, '_rudyq_meta_description', true );
		$keyphrase   = get_post_meta( $post->ID, '_rudyq_keyphrase', true );
		$schema      = get_post_meta( $post->ID, '_rudyq_schema_type', true );

		if ( empty( $title ) ) {
			$title = get_the_title( $post );
		}
		?>
		<div class="rudyq-metabox">
			<p>
				<label for="rudyq_seo_title"><strong><?php esc_html_e( 'SEO Title', 'rudyq-seo-fix' ); ?></strong></label><br>
				<input type="text" id="rudyq_seo_title" name="rudyq_seo_title" value="<?php echo esc_attr( $title ); ?>" class="widefat" maxlength="70">
				<span class="description"><?php esc_html_e( 'Recommended: 50–60 characters.', 'rudyq-seo-fix' ); ?></span>
			</p>
			<p>
				<label for="rudyq_meta_description"><strong><?php esc_html_e( 'Meta Description', 'rudyq-seo-fix' ); ?></strong></label><br>
				<textarea id="rudyq_meta_description" name="rudyq_meta_description" rows="3" class="widefat" maxlength="160"><?php echo esc_textarea( $description ); ?></textarea>
				<span class="description"><?php esc_html_e( 'Recommended: 120–160 characters.', 'rudyq-seo-fix' ); ?></span>
			</p>
			<p>
				<label for="rudyq_keyphrase"><strong><?php esc_html_e( 'Focus Keyphrase', 'rudyq-seo-fix' ); ?></strong></label><br>
				<input type="text" id="rudyq_keyphrase" name="rudyq_keyphrase" value="<?php echo esc_attr( $keyphrase ); ?>" class="widefat">
			</p>
			<p>
				<label for="rudyq_schema_type"><strong><?php esc_html_e( 'Schema Type', 'rudyq-seo-fix' ); ?></strong></label><br>
				<select id="rudyq_schema_type" name="rudyq_schema_type">
					<option value=""><?php esc_html_e( '— Select —', 'rudyq-seo-fix' ); ?></option>
					<option value="Article" <?php selected( $schema, 'Article' ); ?>>Article</option>
					<option value="BlogPosting" <?php selected( $schema, 'BlogPosting' ); ?>>BlogPosting</option>
					<option value="WebPage" <?php selected( $schema, 'WebPage' ); ?>>WebPage</option>
					<option value="Organization" <?php selected( $schema, 'Organization' ); ?>>Organization</option>
				</select>
			</p>
			<?php
			// Simple analysis
			$issues = array();
			if ( strlen( $title ) < 30 ) {
				$issues[] = __( 'Title is quite short.', 'rudyq-seo-fix' );
			}
			if ( strlen( $title ) > 65 ) {
				$issues[] = __( 'Title may be truncated in SERPs.', 'rudyq-seo-fix' );
			}
			if ( empty( $description ) ) {
				$issues[] = __( 'Missing meta description.', 'rudyq-seo-fix' );
			} elseif ( strlen( $description ) < 70 ) {
				$issues[] = __( 'Description is short.', 'rudyq-seo-fix' );
			}
			if ( empty( $keyphrase ) ) {
				$issues[] = __( 'No focus keyphrase set.', 'rudyq-seo-fix' );
			}

			if ( $issues ) {
				echo '<div class="rudyq-analysis notice notice-warning inline"><p><strong>' . esc_html__( 'Quick analysis:', 'rudyq-seo-fix' ) . '</strong></p><ul>';
				foreach ( $issues as $issue ) {
					echo '<li>' . esc_html( $issue ) . '</li>';
				}
				echo '</ul></div>';
			} else {
				echo '<div class="rudyq-analysis notice notice-success inline"><p>' . esc_html__( 'Basic SEO looks good for this content.', 'rudyq-seo-fix' ) . '</p></div>';
			}
			?>
		</div>
		<?php
	}

	public function save( $post_id, $post ) {
		if ( ! isset( $_POST['rudyq_seo_fix_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['rudyq_seo_fix_nonce'] ) ), 'rudyq_seo_fix_meta' ) ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$fields = array(
			'_rudyq_seo_title'         => 'rudyq_seo_title',
			'_rudyq_meta_description'  => 'rudyq_meta_description',
			'_rudyq_keyphrase'         => 'rudyq_keyphrase',
			'_rudyq_schema_type'       => 'rudyq_schema_type',
		);

		foreach ( $fields as $meta_key => $post_key ) {
			if ( isset( $_POST[ $post_key ] ) ) {
				$value = sanitize_text_field( wp_unslash( $_POST[ $post_key ] ) );
				if ( '_rudyq_meta_description' === $meta_key ) {
					$value = sanitize_textarea_field( wp_unslash( $_POST[ $post_key ] ) );
				}
				update_post_meta( $post_id, $meta_key, $value );
			}
		}
	}
}
