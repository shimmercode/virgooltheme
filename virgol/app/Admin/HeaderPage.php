<?php
/**
 * Header Builder admin screen.
 *
 * Lists stored header layouts and edits one at a time: component order per row,
 * alignment, sticky/transparent behaviour, device visibility, styling, display
 * conditions and fallback. Saving is nonce + capability protected; deletions are
 * explicit; nothing is ever removed implicitly.
 *
 * @package VIRGOL\Core
 */

declare( strict_types = 1 );

namespace VIRGOL\Core\Admin;

use VIRGOL\Core\Chrome\HeaderLayouts;
use VIRGOL\Core\Permissions\PermissionManager;

defined( 'ABSPATH' ) || exit;

/**
 * Header Builder page.
 */
final class HeaderPage {

	/**
	 * admin-post action saving a layout.
	 */
	public const ACTION_SAVE = 'virgol_header_save';

	/**
	 * admin-post action deleting a layout.
	 */
	public const ACTION_DELETE = 'virgol_header_delete';

	/**
	 * admin-post action duplicating a layout.
	 */
	public const ACTION_DUPLICATE = 'virgol_header_duplicate';

	/**
	 * Nonce action.
	 */
	public const NONCE = 'virgol_header_nonce';

	/**
	 * Shared page dependencies (kept for parity with the other admin pages).
	 *
	 * @var array<string, mixed>
	 */
	private array $deps;

	/**
	 * Constructor.
	 *
	 * @param array<string, mixed> $deps Page dependencies.
	 */
	public function __construct( array $deps = array() ) {
		$this->deps = $deps;
	}

	/**
	 * Registers admin-post handlers.
	 */
	public static function register_handlers(): void {
		add_action( 'admin_post_' . self::ACTION_SAVE, array( self::class, 'handle_save' ) );
		add_action( 'admin_post_' . self::ACTION_DELETE, array( self::class, 'handle_delete' ) );
		add_action( 'admin_post_' . self::ACTION_DUPLICATE, array( self::class, 'handle_duplicate' ) );
	}

	/**
	 * Renders the screen.
	 */
	public function render(): void {
		if ( ! PermissionManager::can_manage() ) {
			wp_die( esc_html__( 'You are not allowed to manage headers.', 'virgol-core' ), 403 );
		}

		HeaderLayouts::ensure_default();

		$editing = isset( $_GET['layout'] ) ? sanitize_key( (string) $_GET['layout'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only navigation.
		$layouts = HeaderLayouts::all();
		$layout  = '' !== $editing && isset( $layouts[ $editing ] ) ? $layouts[ $editing ] : null;

		if ( isset( $_GET['layout'] ) && null === $layout && 'new' !== $editing ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			echo '<div class="notice notice-error"><p>' . esc_html__( 'That header layout no longer exists.', 'virgol-core' ) . '</p></div>';
		}

		echo '<div class="wrap">';
		printf( '<h1 class="wp-heading-inline">%s</h1>', esc_html__( 'سازنده هدر', 'virgol-core' ) );
		printf(
			' <a class="page-title-action" href="%s">%s</a>',
			esc_url( admin_url( 'admin.php?page=virgol-header&layout=new' ) ),
			esc_html__( 'هدر جدید', 'virgol-core' )
		);
		echo '<hr class="wp-header-end" />';

		if ( isset( $_GET['saved'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Header saved.', 'virgol-core' ) . '</p></div>';
		}

		if ( isset( $_GET['deleted'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Header deleted.', 'virgol-core' ) . '</p></div>';
		}

		if ( isset( $_GET['layout'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$this->render_form( $layout );
		} else {
			$this->render_list( $layouts );
		}

		echo '</div>';
	}

	/**
	 * Lists the layouts.
	 *
	 * @param array<string, array<string, mixed>> $layouts Layouts.
	 */
	private function render_list( array $layouts ): void {
		echo '<table class="widefat striped" style="max-width:1100px;margin-top:1em;">';
		echo '<thead><tr>';
		foreach ( array( 'نام', 'اجزا', 'شرایط', 'اولویت', 'پیش‌فرض', 'عملیات' ) as $heading ) {
			printf( '<th>%s</th>', esc_html( $heading ) );
		}
		echo '</tr></thead><tbody>';

		if ( ! $layouts ) {
			printf( '<tr><td colspan="6">%s</td></tr>', esc_html__( 'هنوز هدری ساخته نشده است.', 'virgol-core' ) );
		}

		foreach ( $layouts as $id => $layout ) {
			$components = array();
			foreach ( (array) $layout['rows'] as $row ) {
				$components = array_merge( $components, (array) $row['components'] );
			}

			$conditions = array();
			foreach ( (array) $layout['conditions'] as $condition ) {
				$conditions[] = HeaderLayouts::CONDITIONS[ $condition ] ?? $condition;
			}

			echo '<tr>';
			printf(
				'<td><strong><a href="%s">%s</a></strong><br /><code>%s</code></td>',
				esc_url( admin_url( 'admin.php?page=virgol-header&layout=' . $id ) ),
				esc_html( (string) $layout['name'] ),
				esc_html( $id )
			);
			printf( '<td>%s</td>', esc_html( implode( ', ', array_unique( $components ) ) ) );
			printf( '<td>%s</td>', esc_html( implode( ', ', $conditions ) ) );
			printf( '<td>%d</td>', (int) $layout['priority'] );
			printf( '<td>%s</td>', ! empty( $layout['fallback'] ) ? esc_html__( 'بله', 'virgol-core' ) : '—' );

			$edit      = admin_url( 'admin.php?page=virgol-header&layout=' . $id );
			$duplicate = wp_nonce_url( admin_url( 'admin-post.php?action=' . self::ACTION_DUPLICATE . '&layout=' . $id ), self::NONCE );
			$delete    = wp_nonce_url( admin_url( 'admin-post.php?action=' . self::ACTION_DELETE . '&layout=' . $id ), self::NONCE );

			printf(
				'<td><a href="%s">%s</a> | <a href="%s">%s</a> | <a href="%s" onclick="return confirm(\'%s\');">%s</a></td>',
				esc_url( $edit ),
				esc_html__( 'ویرایش', 'virgol-core' ),
				esc_url( $duplicate ),
				esc_html__( 'کپی', 'virgol-core' ),
				esc_url( $delete ),
				esc_attr__( 'این هدر حذف شود؟', 'virgol-core' ),
				esc_html__( 'حذف', 'virgol-core' )
			);
			echo '</tr>';
		}

		echo '</tbody></table>';
	}

	/**
	 * Renders the edit form.
	 *
	 * @param array<string, mixed>|null $layout Layout being edited.
	 */
	private function render_form( ?array $layout ): void {
		$is_new = null === $layout;
		$config = $layout ?? HeaderLayouts::default_config();
		$config['name'] = $is_new ? __( 'هدر جدید', 'virgol-core' ) : $config['name'];
		$id     = $is_new ? '' : (string) $config['id'];

		printf( '<h2 style="margin-top:1.2em;">%s</h2>', esc_html( $is_new ? __( 'ساخت هدر', 'virgol-core' ) : sprintf( __( 'ویرایش: %s', 'virgol-core' ), $config['name'] ) ) );

		printf( '<form method="post" action="%s">', esc_url( admin_url( 'admin-post.php' ) ) );
		wp_nonce_field( self::NONCE );
		printf( '<input type="hidden" name="action" value="%s" />', esc_attr( self::ACTION_SAVE ) );
		printf( '<input type="hidden" name="layout_id" value="%s" />', esc_attr( $id ) );

		echo '<table class="form-table" role="presentation"><tbody>';

		// Name.
		echo '<tr><th scope="row"><label for="vgl-hb-name">' . esc_html__( 'نام', 'virgol-core' ) . '</label></th><td>';
		printf( '<input id="vgl-hb-name" class="regular-text" type="text" name="name" value="%s" required />', esc_attr( (string) $config['name'] ) );
		echo '</td></tr>';

		// Conditions.
		echo '<tr><th scope="row">' . esc_html__( 'نمایش در', 'virgol-core' ) . '</th><td>';
		foreach ( HeaderLayouts::CONDITIONS as $condition => $label ) {
			printf(
				'<label style="display:inline-block;min-width:160px;"><input type="checkbox" name="conditions[]" value="%s" %s /> %s</label>',
				esc_attr( $condition ),
				checked( in_array( $condition, (array) $config['conditions'], true ), true, false ),
				esc_html( $label )
			);
		}
		echo '</td></tr>';

		// Rows.
		foreach ( HeaderLayouts::ROWS as $row_key => $row_label ) {
			$row = (array) ( $config['rows'][ $row_key ] ?? array() );

			printf( '<tr><th scope="row">%s</th><td>', esc_html( $row_label ) );

			foreach ( HeaderLayouts::COMPONENTS as $component => $component_label ) {
				printf(
					'<label style="display:inline-block;min-width:150px;"><input type="checkbox" name="rows[%s][components][]" value="%s" %s /> %s</label>',
					esc_attr( $row_key ),
					esc_attr( $component ),
					checked( in_array( $component, (array) ( $row['components'] ?? array() ), true ), true, false ),
					esc_html( $component_label )
				);
			}

			printf( '<p><label>%s <select name="rows[%s][align]">', esc_html__( 'چیدمان', 'virgol-core' ), esc_attr( $row_key ) );
			foreach ( array(
				'start'   => __( 'چپ', 'virgol-core' ),
				'center'  => __( 'وسط', 'virgol-core' ),
				'end'     => __( 'راست', 'virgol-core' ),
				'between' => __( 'دوطرفه', 'virgol-core' ),
			) as $value => $label ) {
				printf(
					'<option value="%s" %s>%s</option>',
					esc_attr( $value ),
					selected( ( $row['align'] ?? 'between' ) === $value, true, false ),
					esc_html( $label )
				);
			}
			echo '</select></label></p></td></tr>';
		}

		// Behaviour.
		echo '<tr><th scope="row">' . esc_html__( 'رفتار', 'virgol-core' ) . '</th><td>';
		printf(
			'<label><input type="checkbox" name="sticky" value="1" %s /> %s</label><br />',
			checked( ! empty( $config['sticky'] ), true, false ),
			esc_html__( 'هدر چسبان (sticky)', 'virgol-core' )
		);
		printf(
			'<label><input type="checkbox" name="transparent" value="1" %s /> %s</label><br />',
			checked( ! empty( $config['transparent'] ), true, false ),
			esc_html__( 'هدر شفاف (روی محتوا)', 'virgol-core' )
		);
		printf(
			'<label><input type="checkbox" name="fallback" value="1" %s /> %s</label><br />',
			checked( ! empty( $config['fallback'] ), true, false ),
			esc_html__( 'هدر پیش‌فرض (وقتی هیچ شرطی مطابقت ندارد)', 'virgol-core' )
		);

		printf( '<p><label>%s <select name="mobile">', esc_html__( 'منوی موبایل', 'virgol-core' ) );
		foreach ( array(
			'drawer' => __( 'کشویی', 'virgol-core' ),
			'inline' => __( 'درجا', 'virgol-core' ),
		) as $value => $label ) {
			printf(
				'<option value="%s" %s>%s</option>',
				esc_attr( $value ),
				selected( ( $config['mobile'] ?? 'drawer' ) === $value, true, false ),
				esc_html( $label )
			);
		}
		echo '</select></label></p>';

		echo '<p>';
		foreach ( array(
			'desktop' => __( 'دسکتاپ', 'virgol-core' ),
			'tablet'  => __( 'تبلت', 'virgol-core' ),
			'mobile'  => __( 'موبایل', 'virgol-core' ),
		) as $device => $label ) {
			printf(
				'<label style="margin-inline-end:1em;"><input type="checkbox" name="visibility[]" value="%s" %s /> %s</label>',
				esc_attr( $device ),
				checked( ! empty( $config['visibility'][ $device ] ), true, false ),
				esc_html( $label )
			);
		}
		echo '</p>';

		printf( '<p><label>%s <input type="number" min="0" max="100" name="priority" value="%d" class="small-text" /></label></p>', esc_html__( 'اولویت (عدد کمتر = بالاتر)', 'virgol-core' ), (int) $config['priority'] );
		echo '</td></tr>';

		// Style.
		$style = (array) $config['style'];
		echo '<tr><th scope="row">' . esc_html__( 'ظاهر', 'virgol-core' ) . '</th><td>';
		printf(
			'<p><label>%s <input type="text" name="style[bg]" value="%s" placeholder="#ffffff" class="regular-text" /></label></p>',
			esc_html__( 'پس‌زمینه', 'virgol-core' ),
			esc_attr( (string) $style['bg'] )
		);
		printf(
			'<p><label>%s <input type="text" name="style[text]" value="%s" placeholder="#111827" class="regular-text" /></label></p>',
			esc_html__( 'رنگ متن', 'virgol-core' ),
			esc_attr( (string) $style['text'] )
		);
		printf(
			'<p><label>%s <input type="number" min="40" max="200" name="style[height]" value="%d" class="small-text" /> px</label></p>',
			esc_html__( 'ارتفاع', 'virgol-core' ),
			(int) $style['height']
		);
		printf(
			'<p><label>%s <input type="number" min="0" max="10" name="style[border_width]" value="%d" class="small-text" /> px</label></p>',
			esc_html__( 'ضخامت حاشیه', 'virgol-core' ),
			(int) $style['border_width']
		);
		printf(
			'<p><label>%s <input type="text" name="style[border_color]" value="%s" placeholder="#e5e7eb" class="regular-text" /></label></p>',
			esc_html__( 'رنگ حاشیه', 'virgol-core' ),
			esc_attr( (string) $style['border_color'] )
		);
		printf(
			'<p><label>%s <input type="number" min="0" max="40" name="style[radius]" value="%d" class="small-text" /> px</label></p>',
			esc_html__( 'گردی گوشه', 'virgol-core' ),
			(int) $style['radius']
		);

		printf( '<p><label>%s <select name="style[shadow]">', esc_html__( 'سایه', 'virgol-core' ) );
		foreach ( array(
			'none' => __( 'بدون سایه', 'virgol-core' ),
			'sm'   => __( 'کم', 'virgol-core' ),
			'md'   => __( 'متوسط', 'virgol-core' ),
		) as $value => $label ) {
			printf(
				'<option value="%s" %s>%s</option>',
				esc_attr( $value ),
				selected( ( $style['shadow'] ?? 'none' ) === $value, true, false ),
				esc_html( $label )
			);
		}
		echo '</select></label></p></td></tr>';

		echo '</tbody></table>';

		submit_button( $is_new ? __( 'ساخت هدر', 'virgol-core' ) : __( 'ذخیره هدر', 'virgol-core' ) );
		echo '</form>';
	}

	/**
	 * Saves a layout.
	 */
	public static function handle_save(): void {
		if ( ! PermissionManager::can_manage() ) {
			wp_die( esc_html__( 'You are not allowed to manage headers.', 'virgol-core' ), 403 );
		}

		check_admin_referer( self::NONCE );

		$id   = isset( $_POST['layout_id'] ) ? sanitize_key( (string) $_POST['layout_id'] ) : '';
		$post = wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitised field by field below.

		$id = HeaderLayouts::save(
			$id,
			array(
				'name'        => (string) ( $post['name'] ?? '' ),
				'conditions'  => (array) ( $post['conditions'] ?? array() ),
				'rows'        => (array) ( $post['rows'] ?? array() ),
				'sticky'      => ! empty( $post['sticky'] ),
				'transparent' => ! empty( $post['transparent'] ),
				'fallback'    => ! empty( $post['fallback'] ),
				'mobile'      => (string) ( $post['mobile'] ?? 'drawer' ),
				'visibility'  => array(
					'desktop' => in_array( 'desktop', (array) ( $post['visibility'] ?? array() ), true ),
					'tablet'  => in_array( 'tablet', (array) ( $post['visibility'] ?? array() ), true ),
					'mobile'  => in_array( 'mobile', (array) ( $post['visibility'] ?? array() ), true ),
				),
				'style'       => (array) ( $post['style'] ?? array() ),
				'priority'    => (int) ( $post['priority'] ?? 50 ),
			)
		);

		if ( is_wp_error( $id ) ) {
			wp_die( esc_html( $id->get_error_message() ) );
		}

		wp_safe_redirect( admin_url( 'admin.php?page=virgol-header&saved=1&layout=' . $id ) );
		exit;
	}

	/**
	 * Deletes a layout.
	 */
	public static function handle_delete(): void {
		if ( ! PermissionManager::can_manage() ) {
			wp_die( esc_html__( 'You are not allowed to manage headers.', 'virgol-core' ), 403 );
		}

		check_admin_referer( self::NONCE );

		$id = isset( $_GET['layout'] ) ? sanitize_key( (string) $_GET['layout'] ) : '';
		HeaderLayouts::delete( $id );

		wp_safe_redirect( admin_url( 'admin.php?page=virgol-header&deleted=1' ) );
		exit;
	}

	/**
	 * Duplicates a layout.
	 */
	public static function handle_duplicate(): void {
		if ( ! PermissionManager::can_manage() ) {
			wp_die( esc_html__( 'You are not allowed to manage headers.', 'virgol-core' ), 403 );
		}

		check_admin_referer( self::NONCE );

		$id      = isset( $_GET['layout'] ) ? sanitize_key( (string) $_GET['layout'] ) : '';
		$new_id  = HeaderLayouts::duplicate( $id );
		$target  = null !== $new_id ? '&layout=' . $new_id . '&saved=1' : '';

		wp_safe_redirect( admin_url( 'admin.php?page=virgol-header' . $target ) );
		exit;
	}
}
