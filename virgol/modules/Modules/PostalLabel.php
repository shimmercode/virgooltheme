<?php
/**
 * VIRGOL Modules - Postal label (VGL-053).
 *
 * Printable shipping label with Code128-B barcode (pure PHP SVG), parcel
 * info and bulk printing through the official orders bulk-actions API.
 *
 * @package VIRGOL\Modules\Modules
 */

declare( strict_types = 1 );

namespace VIRGOL\Modules\Modules;

use VIRGOL\Core\Contracts\ModuleInterface;
use VIRGOL\Modules\Support\Barcode128;

defined( 'ABSPATH' ) || exit;

/**
 * Postal label module.
 */
final class PostalLabel implements ModuleInterface {

	/**
	 * {@inheritDoc}
	 */
	public function id(): string {
		return 'postal-label';
	}

	/**
	 * {@inheritDoc}
	 */
	public function title(): string {
		return __( 'برچسب پستی', 'virgol-modules' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function description(): string {
		return __( 'برچسب چاپی مرسوله با بارکد Code128، گیرنده و اطلاعات بسته — با چاپ گروهی.', 'virgol-modules' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function package(): string {
		return 'modules';
	}

	/**
	 * {@inheritDoc}
	 */
	public function version(): string {
		return VIRGOL_MODULES_VERSION;
	}

	/**
	 * {@inheritDoc}
	 */
	public function dependencies(): array {
		return array();
	}

	/**
	 * {@inheritDoc}
	 */
	public function is_active(): bool {
		if ( ! function_exists( 'virgol' ) ) {
			return true;
		}

		try {
			return virgol()->modules()->is_active( $this->id() );
		} catch ( \Throwable $e ) {
			return true;
		}
	}

	/**
	 * {@inheritDoc}
	 */
	public function register(): void {
		add_filter( 'bulk_actions-edit-shop_order', array( $this, 'bulk_action' ) );
		add_filter( 'handle_bulk_actions-edit-shop_order', array( $this, 'handle_bulk' ), 10, 3 );
	}

	/**
	 * {@inheritDoc}
	 */
	public function on_activate(): void {
		// Render-on-demand - nothing to migrate.
	}

	/**
	 * {@inheritDoc}
	 */
	public function on_deactivate(): void {
		// Nothing destructive.
	}

	/**
	 * Bulk action.
	 *
	 * @param array<string, string> $actions Actions.
	 * @return array<string, string>
	 */
	public function bulk_action( array $actions ): array {
		$actions['virgol_bulk_label'] = __( 'چاپ گروهی برچسب پستی', 'virgol-modules' );

		return $actions;
	}

	/**
	 * Bulk handler.
	 *
	 * @param string          $redirect_to Redirect.
	 * @param string          $doaction    Action.
	 * @param array<int, int> $post_ids    Order ids.
	 * @return string
	 */
	public function handle_bulk( string $redirect_to, string $doaction, array $post_ids ): string {
		if ( 'virgol_bulk_label' !== $doaction || empty( $post_ids ) ) {
			return $redirect_to;
		}

		$ids = array_map( 'absint', $post_ids );

		return admin_url( 'admin-post.php?action=virgol_postal_label&bulk=' . implode( ',', $ids ) );
	}

	/**
	 * Print endpoint.
	 */
	public function print_label(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) && ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'دسترسی غیرمجاز.', 'virgol-modules' ), 403 );
		}

		check_admin_referer( 'virgol_postal_label' );

		$bulk = isset( $_GET['bulk'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['bulk'] ) ) : '';
		$ids  = '' !== $bulk
			? array_filter( array_map( 'absint', explode( ',', $bulk ) ) )
			: array( isset( $_GET['order_id'] ) ? absint( $_GET['order_id'] ) : 0 );

		$ids = array_filter( $ids );

		if ( empty( $ids ) ) {
			wp_die( esc_html__( 'سفارشی انتخاب نشده است.', 'virgol-modules' ), 400 );
		}

		$html = '';

		foreach ( $ids as $order_id ) {
			$html .= $this->render_label( $order_id );
		}

		nocache_headers();
		header( 'Content-Type: text/html; charset=utf-8' );

		echo '<!DOCTYPE html><html dir="rtl" lang="fa"><head><meta charset="utf-8"><title>' . esc_html__( 'برچسب پستی', 'virgol-modules' ) . '</title>';
		echo '<style>body{font-family:Vazirmatn,Tahoma,sans-serif;background:#fff}.virgol-label{border:1px solid #111;border-radius:6px;padding:16px;width:320px;height:190px;margin:12px auto;page-break-after:always;direction:rtl}.virgol-label__head{display:flex;justify-content:space-between;font-size:12px;border-bottom:1px dashed #111;padding-bottom:8px;margin-bottom:8px}.virgol-label__to{font-size:12px;line-height:1.8}.virgol-label__barcode{margin-top:8px;text-align:center}.no-print{display:none}@media print{.no-print{display:none}}</style>';
		echo '</head><body>' . $html . '<script>window.onload=function(){window.print();}</script></body></html>';
		exit;
	}

	/**
	 * Renders one label (official WC order APIs).
	 *
	 * @param int $order_id Order id.
	 * @return string
	 */
	public function render_label( int $order_id ): string {
		$order = function_exists( 'wc_get_order' ) ? wc_get_order( $order_id ) : null;

		if ( ! $order || ! is_object( $order ) || ! method_exists( $order, 'get_id' ) ) {
			return '';
		}

		$name    = (string) $order->get_billing_first_name() . ' ' . (string) $order->get_billing_last_name();
		$phone   = (string) $order->get_billing_phone();
		$address = (string) $order->get_billing_state() . '، ' . (string) $order->get_billing_city() . '، ' . (string) $order->get_billing_address_1();
		$postcode = (string) $order->get_billing_postcode();

		$tracking = (string) get_post_meta( $order_id, '_virgol_tracking_code', true );

		if ( '' === $tracking ) {
			$tracking = 'VGL' . str_pad( (string) $order_id, 8, '0', STR_PAD_LEFT );
		}

		$barcode = Barcode128::svg( $tracking, 46, 1.6 );

		$weight = '';

		if ( method_exists( $order, 'get_meta' ) ) {
			$parcel_weight = (string) $order->get_meta( '_virgol_parcel_weight' );

			if ( '' !== $parcel_weight ) {
				$weight = virgol_fa_number( $parcel_weight ) . ' گرم';
			}
		}

		return sprintf(
			'<section class="virgol-label" data-virgol-label="%1$s">
				<div class="virgol-label__head">
					<b>%2$s</b>
					<span dir="ltr">%3$s</span>
				</div>
				<div class="virgol-label__to">
					<b>%4$s</b> — <span dir="ltr">%5$s</span><br />
					%6$s<br />
					کد پستی: <span dir="ltr">%7$s</span>%8$s
				</div>
				<div class="virgol-label__barcode">%9$s<div dir="ltr" style="font-size:10px">%3$s</div></div>
			</section>',
			esc_attr( (string) $order_id ),
			esc_html__( 'VIRGOL — مرسوله', 'virgol-modules' ),
			esc_attr( $tracking ),
			esc_html( $name ),
			esc_html( $phone ),
			esc_html( $address ),
			esc_html( $postcode ),
			'' !== $weight ? '<br />وزن: ' . esc_html( $weight ) : '',
			$barcode // SVG markup, internally generated.
		);
	}
}
