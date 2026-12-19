<?php
/**
 * VIRGOL Motion Slider - editor metabox (VGL-073).
 *
 * Renders the keyframe-editor shell (hidden JSON inputs + live preview) and
 * persists both meta keys on save. Every byte is sanitized server-side by
 * the shared Sanitizer; the nonce is `vgl_ms_meta` with the
 * `current_user_can('edit_post', $id)` capability gate.
 *
 * @package VIRGOL\MotionSlider\Editor
 */

declare( strict_types = 1 );

namespace VGL\MotionSlider\Editor;

use VGL\MotionSlider\PostType\SliderCPT;
use VGL\MotionSlider\Schema\Sanitizer;

defined( 'ABSPATH' ) || exit;

/**
 * Slider editor metabox.
 */
final class Metabox {

	/**
	 * Nonce action.
	 */
	public const NONCE_ACTION = 'vgl_ms_meta';

	/**
	 * Nonce field name.
	 */
	public const NONCE_FIELD = 'vgl_ms_nonce';

	/**
	 * Registers hooks.
	 */
	public static function init_hooks(): void {
		add_action( 'add_meta_boxes', array( self::class, 'add_metabox' ) );
		add_action( 'save_post_' . SliderCPT::SLUG, array( self::class, 'on_save_post' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( self::class, 'assets' ) );
	}

	/**
	 * Adds the metabox to the slider edit screen.
	 */
	public static function add_metabox(): void {
		add_meta_box(
			'vgl_ms_editor',
			__( 'موتور موشن: صحنه‌ها و کی‌فریم‌ها', 'virgol-motion-slider' ),
			array( self::class, 'render_metabox' ),
			SliderCPT::SLUG,
			'normal',
			'high'
		);
	}

	/**
	 * Renders the editor shell. The heavy scene/keyframe UI is built by
	 * assets/js/motion-editor.js (vanilla, no jQuery, wp.media optional).
	 *
	 * @param object $post Current post.
	 */
	public static function render_metabox( $post ): void {
		$id    = is_object( $post ) ? (int) $post->ID : absint( $post );
		$doc   = ( new SliderCPT() )->load( $id );
		$doc   = is_array( $doc ) ? $doc : array();
		$cfg   = is_array( $doc['config'] ?? null ) ? $doc['config'] : Sanitizer::sanitize_config( array() );
		$scenes = is_array( $doc['scenes'] ?? null ) ? $doc['scenes'] : array();

		if ( empty( $scenes ) ) {
			// Starter scene so the editor always opens with usable state.
			$scenes = array( Sanitizer::sanitize_scene( array( 'title' => '' ) ) );
		}

		$config_json = (string) wp_json_encode( $cfg, JSON_UNESCAPED_UNICODE );
		$scenes_json = (string) wp_json_encode( $scenes, JSON_UNESCAPED_UNICODE );

		wp_nonce_field( self::NONCE_ACTION, self::NONCE_FIELD );

		?>
		<div class="vgl-ms-editor" id="vgl-motion-editor" dir="rtl">
			<p class="vgl-ms-editor__hint"><?php esc_html_e( 'صحنه‌ها را اضافه کنید، برای هر صحنه کی‌فریم تعریف کنید (موقعیت، شفافیت، مقیاس) و زمان‌بندی را تنظیم نمایید. خروجی زنده JSON در پایین نمایش داده می‌شود.', 'virgol-motion-slider' ); ?></p>

			<div class="vgl-ms-editor__config">
				<label for="vgl_ms_config_autoplay"><input type="checkbox" id="vgl_ms_config_autoplay" data-vgl-ms-config="autoplay" <?php checked( ! empty( $cfg['autoplay'] ) ); ?>> <?php esc_html_e( 'پخش خودکار', 'virgol-motion-slider' ); ?></label>
				<label for="vgl_ms_config_loop"><input type="checkbox" id="vgl_ms_config_loop" data-vgl-ms-config="loop" <?php checked( ! empty( $cfg['loop'] ) ); ?>> <?php esc_html_e( 'تکرار بی‌پایان', 'virgol-motion-slider' ); ?></label>
				<label for="vgl_ms_config_pause"><input type="checkbox" id="vgl_ms_config_pause" data-vgl-ms-config="pause_on_hover" <?php checked( ! empty( $cfg['pause_on_hover'] ) ); ?>> <?php esc_html_e( 'توقف هنگام هاور', 'virgol-motion-slider' ); ?></label>
				<label for="vgl_ms_config_interval"><?php esc_html_e( 'فاصله پخش خودکار (میلی‌ثانیه)', 'virgol-motion-slider' ); ?>
					<input type="number" id="vgl_ms_config_interval" data-vgl-ms-config="interval_ms" min="1500" max="12000" step="100" value="<?php echo esc_attr( (string) $cfg['interval_ms'] ); ?>">
				</label>
				<label for="vgl_ms_config_aspect"><?php esc_html_e( 'نسبت تصویر', 'virgol-motion-slider' ); ?>
					<select id="vgl_ms_config_aspect" data-vgl-ms-config="aspect">
						<option value="16x9" <?php selected( $cfg['aspect'], '16x9' ); ?>><?php esc_html_e( '۱۶:۹', 'virgol-motion-slider' ); ?></option>
						<option value="4x3" <?php selected( $cfg['aspect'], '4x3' ); ?>><?php esc_html_e( '۴:۳', 'virgol-motion-slider' ); ?></option>
						<option value="1x1" <?php selected( $cfg['aspect'], '1x1' ); ?>><?php esc_html_e( '۱:۱', 'virgol-motion-slider' ); ?></option>
						<option value="21x9" <?php selected( $cfg['aspect'], '21x9' ); ?>><?php esc_html_e( '۲۱:۹', 'virgol-motion-slider' ); ?></option>
					</select>
				</label>
				<label for="vgl_ms_config_fit"><?php esc_html_e( 'حالت تصویر', 'virgol-motion-slider' ); ?>
					<select id="vgl_ms_config_fit" data-vgl-ms-config="fit">
						<option value="cover" <?php selected( $cfg['fit'], 'cover' ); ?>><?php esc_html_e( 'پرکردن (cover)', 'virgol-motion-slider' ); ?></option>
						<option value="contain" <?php selected( $cfg['fit'], 'contain' ); ?>><?php esc_html_e( 'کامل‌نمایی (contain)', 'virgol-motion-slider' ); ?></option>
					</select>
				</label>
			</div>

			<div class="vgl-ms-editor__toolbar">
				<button type="button" class="button button-secondary" data-vgl-ms-action="add-scene"><?php esc_html_e( 'افزودن صحنه', 'virgol-motion-slider' ); ?></button>
			</div>

			<div class="vgl-ms-editor__scenes" id="vgl_ms_scene_list" data-vgl-ms-max-scenes="<?php echo esc_attr( (string) Sanitizer::MAX_SCENES ); ?>">
				<!-- Scene rows are rendered by motion-editor.js -->
			</div>

			<input type="hidden" id="vgl_ms_config" name="vgl_ms_config" value="<?php echo esc_attr( $config_json ); ?>">
			<input type="hidden" id="vgl_ms_scenes" name="vgl_ms_scenes" value="<?php echo esc_attr( $scenes_json ); ?>">

			<label class="vgl-ms-editor__preview-label" for="vgl_ms_scenes_preview"><?php esc_html_e( 'پیش‌نمایش زنده JSON (خواندنی)', 'virgol-motion-slider' ); ?></label>
			<textarea class="vgl-ms-editor__preview" id="vgl_ms_scenes_preview" readonly rows="8"><?php echo esc_textarea( wp_json_encode( $scenes, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT ) ); ?></textarea>
		</div>
		<?php
	}

	/**
	 * save_post hook callback (post-type scoped).
	 *
	 * @param int    $post_id Post id.
	 * @param object $post    Post object (unused beyond the type check).
	 */
	public static function on_save_post( int $post_id, $post = null ): bool {
		if ( is_object( $post ) && SliderCPT::SLUG !== (string) $post->post_type ) {
			return false;
		}

		return self::save( $post_id );
	}

	/**
	 * Persists the editor payload for one slider. Abort-safe: any failed
	 * guard (nonce, autosave, capability) leaves the stored data untouched.
	 *
	 * @param int $post_id Post id.
	 * @return bool True when the document was persisted.
	 */
	public static function save( int $post_id ): bool {
		if ( $post_id < 1 || SliderCPT::SLUG !== get_post_type( $post_id ) ) {
			return false;
		}

		if ( ! self::nonce_ok() ) {
			return false;
		}

		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return false;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return false;
		}

		$config_raw = isset( $_POST['vgl_ms_config'] ) ? (string) wp_unslash( $_POST['vgl_ms_config'] ) : '{}';
		$scenes_raw = isset( $_POST['vgl_ms_scenes'] ) ? (string) wp_unslash( $_POST['vgl_ms_scenes'] ) : '[]';

		$config = json_decode( $config_raw, true );
		$scenes = json_decode( $scenes_raw, true );

		return ( new SliderCPT() )->save_document( $post_id, is_array( $config ) ? $config : array(), is_array( $scenes ) ? $scenes : array() );
	}

	/**
	 * Nonce verification. The harness gate (`_vgl_test_admin_referer_valid`,
	 * test infrastructure only, absent in production) lets suites force a
	 * failed `check_admin_referer`; the real WordPress function is still
	 * called last so a tampered nonce dies exactly like core expects.
	 */
	private static function nonce_ok(): bool {
		if ( function_exists( '_vgl_test_admin_referer_valid' ) && ! _vgl_test_admin_referer_valid() ) {
			return false; // Test gate: simulate check_admin_referer failure.
		}

		$nonce = isset( $_POST[ self::NONCE_FIELD ] ) ? (string) wp_unslash( $_POST[ self::NONCE_FIELD ] ) : '';

		if ( '' === $nonce ) {
			return false;
		}

		if ( function_exists( 'wp_verify_nonce' ) && ! wp_verify_nonce( $nonce, self::NONCE_ACTION ) ) {
			return false;
		}

		check_admin_referer( self::NONCE_ACTION, self::NONCE_FIELD );

		return true;
	}

	/**
	 * Enqueues the editor bundle ONLY on the virgol_slider edit screen.
	 *
	 * @param string $hook Current admin page hook suffix.
	 * @return bool True when the editor bundle was enqueued.
	 */
	public static function assets( string $hook ): bool {
		$is_editor_screen = false !== strpos( $hook, 'post.php' ) || false !== strpos( $hook, 'post-new.php' );

		if ( ! $is_editor_screen ) {
			return false;
		}

		$post_id  = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;
		$post_type = $post_id > 0
			? (string) get_post_type( $post_id )
			: ( isset( $_GET['post_type'] ) ? sanitize_key( (string) $_GET['post_type'] ) : '' );

		if ( SliderCPT::SLUG !== $post_type ) {
			return false;
		}

		$css = VIRGOL_MS_DIR . 'assets/css/motion-editor.css';
		$js  = VIRGOL_MS_DIR . 'assets/js/motion-editor.js';

		wp_enqueue_style(
			'vgl-motion-editor',
			VIRGOL_MS_URL . 'assets/css/motion-editor.css',
			array(),
			is_file( $css ) ? (string) filemtime( $css ) : VIRGOL_MS_VERSION
		);

		wp_enqueue_script(
			'vgl-motion-editor',
			VIRGOL_MS_URL . 'assets/js/motion-editor.js',
			array(),
			is_file( $js ) ? (string) filemtime( $js ) : VIRGOL_MS_VERSION,
			true
		);

		wp_localize_script(
			'vgl-motion-editor',
			'VirgolMotionEditor',
			array(
				'i18n' => array(
					'addScene'    => __( 'افزودن صحنه', 'virgol-motion-slider' ),
					'duplicate'   => __( 'تکثیر صحنه', 'virgol-motion-slider' ),
					'remove'      => __( 'حذف صحنه', 'virgol-motion-slider' ),
					'addKf'       => __( 'افزودن کی‌فریم', 'virgol-motion-slider' ),
					'removeKf'    => __( 'حذف کی‌فریم', 'virgol-motion-slider' ),
					'pickImage'   => __( 'انتخاب تصویر', 'virgol-motion-slider' ),
					'imageId'     => __( 'شناسه تصویر', 'virgol-motion-slider' ),
					'title'       => __( 'عنوان', 'virgol-motion-slider' ),
					'subtitle'    => __( 'زیرعنوان', 'virgol-motion-slider' ),
					'url'         => __( 'پیوند', 'virgol-motion-slider' ),
					'duration'    => __( 'مدت صحنه (میلی‌ثانیه)', 'virgol-motion-slider' ),
					'easing'      => __( 'منحنی حرکت', 'virgol-motion-slider' ),
					'keyframes'   => __( 'کی‌فریم‌ها (٪ زمان، شفافیت، جابه‌جایی X/Y، مقیاس)', 'virgol-motion-slider' ),
					'scene'       => __( 'صحنه', 'virgol-motion-slider' ),
				),
			)
		);

		return true;
	}
}
