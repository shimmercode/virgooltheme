<?php
/**
 * Mega menu item fields.
 *
 * Native WordPress menus stay the source of truth; this adds the fields a mega
 * menu needs on every item: column count, icon, badge text and tone, featured
 * product, banner image with link, and a "hide label" switch for icon-only items.
 *
 * Values are validated on save (column range, badge tone whitelist, absint ids,
 * sanitised icon class) and read back through `MenuItemFields::get()`.
 *
 * @package VIRGOL_Child\Render
 */

declare( strict_types = 1 );

namespace VIRGOL_Child\Render;

defined( 'ABSPATH' ) || exit;

/**
 * Menu item meta fields.
 */
final class MenuItemFields {

	/**
	 * Meta keys and their defaults.
	 *
	 * @var array<string, mixed>
	 */
	public const META = array(
		'_virgol_cols'      => 0,
		'_virgol_icon'      => '',
		'_virgol_badge'     => '',
		'_virgol_badge_tone' => 'hot',
		'_virgol_featured'  => 0,
		'_virgol_banner'    => 0,
		'_virgol_banner_url' => '',
	);

	/**
	 * Registers hooks.
	 */
	public static function boot(): void {
		add_action( 'wp_nav_menu_item_custom_fields', array( self::class, 'render_fields' ), 10, 4 );
		add_action( 'wp_update_nav_menu_item', array( self::class, 'save_fields' ), 10, 2 );
	}

	/**
	 * Reads an item's fields with defaults.
	 *
	 * @param int $item_id Menu item id.
	 *
	 * @return array<string, mixed>
	 */
	public static function get( int $item_id ): array {
		$out = array();

		foreach ( self::META as $key => $default ) {
			$value = get_post_meta( $item_id, $key, true );
			$out[ $key ] = ( '' === $value || null === $value ) ? $default : $value;
		}

		$out['_virgol_cols']     = min( 4, max( 0, (int) $out['_virgol_cols'] ) );
		$out['_virgol_featured'] = absint( $out['_virgol_featured'] );
		$out['_virgol_banner']   = absint( $out['_virgol_banner'] );

		return $out;
	}

	/**
	 * Renders the fields inside the menu item editor.
	 *
	 * @param int    $item_id Item id.
	 * @param object $item    Item object.
	 * @param int    $depth   Depth.
	 * @param object $args    Menu args.
	 */
	public static function render_fields( $item_id, $item, $depth, $args ): void {
		if ( ! current_user_can( 'edit_theme_options' ) ) {
			return;
		}

		$fields = self::get( (int) $item_id );
		?>
		<div class="virgol-menu-fields" style="padding:8px 0 8px 12px;border-inline-start:3px solid #dcdcde;margin-top:8px;">
			<p style="margin:4px 0;">
				<label><?php esc_html_e( 'ستون‌های مگا منو', 'virgol-child' ); ?>
					<input type="number" min="0" max="4" class="small-text" name="virgol_menu_cols[<?php echo (int) $item_id; ?>]" value="<?php echo (int) $fields['_virgol_cols']; ?>" />
				</label>
				<span class="description"><?php esc_html_e( '۰ = پنل معمولی', 'virgol-child' ); ?></span>
			</p>
			<p style="margin:4px 0;">
				<label><?php esc_html_e( 'آیکن', 'virgol-child' ); ?>
					<input type="text" class="regular-text" name="virgol_menu_icon[<?php echo (int) $item_id; ?>]" value="<?php echo esc_attr( (string) $fields['_virgol_icon'] ); ?>" placeholder="dashicons-star-filled" />
				</label>
			</p>
			<p style="margin:4px 0;">
				<label><?php esc_html_e( 'برچسب', 'virgol-child' ); ?>
					<input type="text" name="virgol_menu_badge[<?php echo (int) $item_id; ?>]" value="<?php echo esc_attr( (string) $fields['_virgol_badge'] ); ?>" />
				</label>
				<select name="virgol_menu_badge_tone[<?php echo (int) $item_id; ?>]">
					<?php foreach ( array( 'hot' => 'داغ', 'new' => 'جدید', 'sale' => 'تخفیف' ) as $tone => $label ) : ?>
						<option value="<?php echo esc_attr( $tone ); ?>" <?php selected( $fields['_virgol_badge_tone'], $tone ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
			</p>
			<p style="margin:4px 0;">
				<label><?php esc_html_e( 'محصول ویژه (شناسه)', 'virgol-child' ); ?>
					<input type="number" min="0" class="small-text" name="virgol_menu_featured[<?php echo (int) $item_id; ?>]" value="<?php echo (int) $fields['_virgol_featured']; ?>" />
				</label>
				<label><?php esc_html_e( 'تصویر بنر (شناسه)', 'virgol-child' ); ?>
					<input type="number" min="0" class="small-text" name="virgol_menu_banner[<?php echo (int) $item_id; ?>]" value="<?php echo (int) $fields['_virgol_banner']; ?>" />
				</label>
				<label><?php esc_html_e( 'پیوند بنر', 'virgol-child' ); ?>
					<input type="url" class="regular-text" name="virgol_menu_banner_url[<?php echo (int) $item_id; ?>]" value="<?php echo esc_attr( (string) $fields['_virgol_banner_url'] ); ?>" />
				</label>
			</p>
		</div>
		<?php
	}

	/**
	 * Persists the fields.
	 *
	 * @param int $menu_id Menu id.
	 * @param int $item_id Item id.
	 */
	public static function save_fields( $menu_id, $item_id ): void {
		$item_id = (int) $item_id;

		if ( ! current_user_can( 'edit_theme_options' ) ) {
			return;
		}

		$map = array(
			'_virgol_cols'       => 'virgol_menu_cols',
			'_virgol_icon'       => 'virgol_menu_icon',
			'_virgol_badge'      => 'virgol_menu_badge',
			'_virgol_badge_tone' => 'virgol_menu_badge_tone',
			'_virgol_featured'   => 'virgol_menu_featured',
			'_virgol_banner'     => 'virgol_menu_banner',
			'_virgol_banner_url' => 'virgol_menu_banner_url',
		);

		foreach ( $map as $meta_key => $field ) {
			if ( ! isset( $_POST[ $field ][ $item_id ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- the menu editor verifies its own nonce.
				continue;
			}

			$raw = wp_unslash( $_POST[ $field ][ $item_id ] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

			switch ( $meta_key ) {
				case '_virgol_cols':
					$value = (string) min( 4, max( 0, (int) $raw ) );
					break;

				case '_virgol_featured':
				case '_virgol_banner':
					$value = (string) absint( $raw );
					break;

				case '_virgol_icon':
					$value = sanitize_html_class( (string) $raw );
					break;

				case '_virgol_banner_url':
					$value = esc_url_raw( (string) $raw );
					break;

				case '_virgol_badge_tone':
					$value = in_array( $raw, array( 'hot', 'new', 'sale' ), true ) ? (string) $raw : 'hot';
					break;

				default:
					$value = sanitize_text_field( (string) $raw );
			}

			update_post_meta( $item_id, $meta_key, $value );
		}
	}
}
