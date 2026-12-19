<?php
/**
 * Footer Builder admin screen.
 *
 * Lists footer layouts and edits one: up to six columns (each with a real content
 * source), optional trust badges and copyright, styling, display conditions and
 * fallback. Nonce + capability protected; deletions are explicit.
 *
 * @package VIRGOL\Core
 */

declare( strict_types = 1 );

namespace VIRGOL\Core\Admin;

use VIRGOL\Core\Chrome\FooterLayouts;
use VIRGOL\Core\Chrome\HeaderLayouts;
use VIRGOL\Core\Permissions\PermissionManager;

defined( 'ABSPATH' ) || exit;

/**
 * Footer Builder page.
 */
final class FooterPage {

	public const ACTION_SAVE      = 'virgol_footer_save';
	public const ACTION_DELETE    = 'virgol_footer_delete';
	public const ACTION_DUPLICATE = 'virgol_footer_duplicate';
	public const NONCE            = 'virgol_footer_nonce';

	/**
	 * Page dependencies.
	 *
	 * @var array<string, mixed>
	 */
	private array $deps;

	/**
	 * Constructor.
	 *
	 * @param array<string, mixed> $deps Dependencies.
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
			wp_die( esc_html__( 'You are not allowed to manage footers.', 'virgol-core' ), 403 );
		}

		FooterLayouts::ensure_default();

		$layouts = FooterLayouts::all();
		$editing = isset( $_GET['layout'] ) ? sanitize_key( (string) $_GET['layout'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$layout  = '' !== $editing && isset( $layouts[ $editing ] ) ? $layouts[ $editing ] : null;

		echo '<div class="wrap">';
		printf( '<h1 class="wp-heading-inline">%s</h1>', esc_html__( 'سازنده فوتر', 'virgol-core' ) );
		printf(
			' <a class="page-title-action" href="%s">%s</a>',
			esc_url( admin_url( 'admin.php?page=virgol-footer&layout=new' ) ),
			esc_html__( 'فوتر جدید', 'virgol-core' )
		);
		echo '<hr class="wp-header-end" />';

		if ( isset( $_GET['saved'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Footer saved.', 'virgol-core' ) . '</p></div>';
		}

		if ( isset( $_GET['layout'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$this->render_form( $layout );
		} else {
			$this->render_list( $layouts );
		}

		echo '</div>';
	}

	/**
	 * Lists layouts.
	 *
	 * @param array<string, array<string, mixed>> $layouts Layouts.
	 */
	private function render_list( array $layouts ): void {
		echo '<table class="widefat striped" style="max-width:1000px;margin-top:1em;">';
		echo '<thead><tr><th>' . esc_html__( 'نام', 'virgol-core' ) . '</th><th>' . esc_html__( 'ستون‌ها', 'virgol-core' ) . '</th><th>' . esc_html__( 'شرایط', 'virgol-core' ) . '</th><th>' . esc_html__( 'عملیات', 'virgol-core' ) . '</th></tr></thead><tbody>';

		foreach ( $layouts as $id => $layout ) {
			$types = array();
			foreach ( (array) $layout['columns'] as $column ) {
				$types[] = FooterLayouts::COLUMN_TYPES[ $column['type'] ] ?? $column['type'];
			}

			printf(
				'<tr><td><strong><a href="%s">%s</a></strong><br /><code>%s</code></td><td>%s</td><td>%s</td>',
				esc_url( admin_url( 'admin.php?page=virgol-footer&layout=' . $id ) ),
				esc_html( (string) $layout['name'] ),
				esc_html( $id ),
				esc_html( implode( ' | ', $types ) ),
				esc_html( implode( ', ', (array) $layout['conditions'] ) )
			);

			printf(
				'<td><a href="%s">%s</a> | <a href="%s">%s</a></td></tr>',
				esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=' . self::ACTION_DUPLICATE . '&layout=' . $id ), self::NONCE ) ),
				esc_html__( 'کپی', 'virgol-core' ),
				esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=' . self::ACTION_DELETE . '&layout=' . $id ), self::NONCE ) ),
				esc_html__( 'حذف', 'virgol-core' )
			);
		}

		echo '</tbody></table>';
	}

	/**
	 * Renders the edit form.
	 *
	 * @param array<string, mixed>|null $layout Layout.
	 */
	private function render_form( ?array $layout ): void {
		$is_new = null === $layout;
		$config = $layout ?? FooterLayouts::default_config();
		$id     = $is_new ? '' : (string) $config['id'];

		if ( $is_new ) {
			$config['name'] = __( 'فوتر جدید', 'virgol-core' );
		}

		printf( '<h2 style="margin-top:1.2em;">%s</h2>', esc_html( $is_new ? __( 'ساخت فوتر', 'virgol-core' ) : sprintf( __( 'ویرایش: %s', 'virgol-core' ), $config['name'] ) ) );

		printf( '<form method="post" action="%s">', esc_url( admin_url( 'admin-post.php' ) ) );
		wp_nonce_field( self::NONCE );
		printf( '<input type="hidden" name="action" value="%s" />', esc_attr( self::ACTION_SAVE ) );
		printf( '<input type="hidden" name="layout_id" value="%s" />', esc_attr( $id ) );

		echo '<table class="form-table" role="presentation"><tbody>';

		echo '<tr><th scope="row"><label for="vgl-ft-name">' . esc_html__( 'نام', 'virgol-core' ) . '</label></th><td>';
		printf( '<input id="vgl-ft-name" class="regular-text" type="text" name="name" value="%s" required />', esc_attr( (string) $config['name'] ) );
		echo '</td></tr>';

		$menus = array( '' => __( '— منوی پیش‌فرض —', 'virgol-core' ) );
		foreach ( (array) wp_get_nav_menus() as $menu ) {
			$menus[ $menu->slug ] = $menu->name;
		}

		for ( $i = 0; $i < 6; $i++ ) {
			$column = (array) ( $config['columns'][ $i ] ?? array( 'type' => '', 'title' => '', 'text' => '', 'menu' => '' ) );

			printf( '<tr><th scope="row">%s</th><td>', esc_html( sprintf( __( 'ستون %d', 'virgol-core' ), $i + 1 ) ) );

			printf( '<select name="columns[%d][type]"><option value="">%s</option>', (int) $i, esc_html__( '— بدون ستون —', 'virgol-core' ) );
			foreach ( FooterLayouts::COLUMN_TYPES as $type => $label ) {
				printf(
					'<option value="%s" %s>%s</option>',
					esc_attr( $type ),
					selected( ( $column['type'] ?? '' ) === $type, true, false ),
					esc_html( $label )
				);
			}
			echo '</select> ';

			printf(
				'<input type="text" name="columns[%d][title]" value="%s" placeholder="%s" /> ',
				(int) $i,
				esc_attr( (string) ( $column['title'] ?? '' ) ),
				esc_attr__( 'عنوان ستون', 'virgol-core' )
			);

			printf( '<select name="columns[%d][menu]">', (int) $i );
			foreach ( $menus as $slug => $label ) {
				printf(
					'<option value="%s" %s>%s</option>',
					esc_attr( $slug ),
					selected( ( $column['menu'] ?? '' ) === $slug, true, false ),
					esc_html( $label )
				);
			}
			echo '</select> ';

			printf(
				'<textarea name="columns[%d][text]" rows="2" cols="40" placeholder="%s">%s</textarea>',
				(int) $i,
				esc_attr__( 'متن ستون (نوع متن آزاد)', 'virgol-core' ),
				esc_textarea( (string) ( $column['text'] ?? '' ) )
			);

			echo '</td></tr>';
		}

		echo '<tr><th scope="row">' . esc_html__( 'بخش‌ها', 'virgol-core' ) . '</th><td>';
		foreach ( array(
			'services'  => __( 'نوار خدمات', 'virgol-core' ),
			'payments'  => __( 'نشان‌های پرداخت و اعتماد', 'virgol-core' ),
			'copyright' => __( 'کپی‌رایت', 'virgol-core' ),
			'fallback'  => __( 'فوتر پیش‌فرض', 'virgol-core' ),
		) as $key => $label ) {
			printf(
				'<label style="display:inline-block;min-width:180px;"><input type="checkbox" name="%s" value="1" %s /> %s</label>',
				esc_attr( $key ),
				checked( ! empty( $config[ $key ] ), true, false ),
				esc_html( $label )
			);
		}
		echo '</td></tr>';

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

		$style = (array) $config['style'];
		echo '<tr><th scope="row">' . esc_html__( 'ظاهر', 'virgol-core' ) . '</th><td>';
		foreach ( array(
			'bg'           => array( __( 'پس‌زمینه', 'virgol-core' ), '#f7f8fa' ),
			'text'         => array( __( 'رنگ متن', 'virgol-core' ), '#111827' ),
			'border_color' => array( __( 'رنگ حاشیه', 'virgol-core' ), '#e5e7eb' ),
		) as $key => $meta ) {
			printf(
				'<p><label>%s <input type="text" name="style[%s]" value="%s" placeholder="%s" class="regular-text" /></label></p>',
				esc_html( $meta[0] ),
				esc_attr( $key ),
				esc_attr( (string) ( $style[ $key ] ?? '' ) ),
				esc_attr( $meta[1] )
			);
		}
		printf(
			'<p><label>%s <input type="number" min="0" max="120" name="style[padding]" value="%d" class="small-text" /> px</label></p>',
			esc_html__( 'فاصله عمودی', 'virgol-core' ),
			(int) ( $style['padding'] ?? 48 )
		);
		printf(
			'<p><label>%s <input type="number" min="0" max="100" name="priority" value="%d" class="small-text" /></label></p>',
			esc_html__( 'اولویت (کمتر = بالاتر)', 'virgol-core' ),
			(int) $config['priority']
		);
		echo '</td></tr>';

		echo '</tbody></table>';
		submit_button( $is_new ? __( 'ساخت فوتر', 'virgol-core' ) : __( 'ذخیره فوتر', 'virgol-core' ) );
		echo '</form>';
	}

	/**
	 * Saves a layout.
	 */
	public static function handle_save(): void {
		if ( ! PermissionManager::can_manage() ) {
			wp_die( esc_html__( 'You are not allowed to manage footers.', 'virgol-core' ), 403 );
		}

		check_admin_referer( self::NONCE );

		$post = wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitised per field.

		$columns = array();
		foreach ( (array) ( $post['columns'] ?? array() ) as $column ) {
			if ( ! is_array( $column ) || empty( $column['type'] ) ) {
				continue;
			}

			$columns[] = $column;
		}

		$id = FooterLayouts::save(
			isset( $post['layout_id'] ) ? sanitize_key( (string) $post['layout_id'] ) : '',
			array(
				'name'       => (string) ( $post['name'] ?? '' ),
				'columns'    => $columns,
				'services'   => ! empty( $post['services'] ),
				'payments'   => ! empty( $post['payments'] ),
				'copyright'  => ! empty( $post['copyright'] ),
				'fallback'   => ! empty( $post['fallback'] ),
				'conditions' => (array) ( $post['conditions'] ?? array() ),
				'style'      => (array) ( $post['style'] ?? array() ),
				'priority'   => (int) ( $post['priority'] ?? 50 ),
			)
		);

		if ( is_wp_error( $id ) ) {
			wp_die( esc_html( $id->get_error_message() ) );
		}

		wp_safe_redirect( admin_url( 'admin.php?page=virgol-footer&saved=1&layout=' . $id ) );
		exit;
	}

	/**
	 * Deletes a layout.
	 */
	public static function handle_delete(): void {
		if ( ! PermissionManager::can_manage() ) {
			wp_die( esc_html__( 'You are not allowed to manage footers.', 'virgol-core' ), 403 );
		}

		check_admin_referer( self::NONCE );
		FooterLayouts::delete( isset( $_GET['layout'] ) ? sanitize_key( (string) $_GET['layout'] ) : '' );

		wp_safe_redirect( admin_url( 'admin.php?page=virgol-footer' ) );
		exit;
	}

	/**
	 * Duplicates a layout.
	 */
	public static function handle_duplicate(): void {
		if ( ! PermissionManager::can_manage() ) {
			wp_die( esc_html__( 'You are not allowed to manage footers.', 'virgol-core' ), 403 );
		}

		check_admin_referer( self::NONCE );
		$new = FooterLayouts::duplicate( isset( $_GET['layout'] ) ? sanitize_key( (string) $_GET['layout'] ) : '' );

		wp_safe_redirect( admin_url( 'admin.php?page=virgol-footer' . ( null !== $new ? '&saved=1&layout=' . $new : '' ) ) );
		exit;
	}
}
