<?php
/**
 * VIRGOL Modules - Invoicing (VGL-052).
 *
 * Official invoice + proforma from a WooCommerce order (or cart request):
 * print-ready RTL HTML (browser PDF export = official print flow), amount
 * in Persian words (مبلغ به حروف), bulk print action in admin orders list.
 * Order data read through official WC CRUD APIs (HPOS safe).
 *
 * @package VIRGOL\Modules\Modules
 */

declare( strict_types = 1 );

namespace VIRGOL\Modules\Modules;

use VIRGOL\Core\Contracts\ModuleInterface;
use VIRGOL\Modules\Support\PersianWords;

defined( 'ABSPATH' ) || exit;

/**
 * Invoicing module.
 */
final class Invoicing implements ModuleInterface {

	/**
	 * {@inheritDoc}
	 */
	public function id(): string {
		return 'invoicing';
	}

	/**
	 * {@inheritDoc}
	 */
	public function title(): string {
		return __( 'فاکتور و پیش‌فاکتور', 'virgol-modules' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function description(): string {
		return __( 'فاکتور رسمی و پیش‌فاکتور با مبلغ به حروف، چاپ RTL و چاپ گروهی از فهرست سفارش‌ها.', 'virgol-modules' );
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
		add_filter( 'woocommerce_admin_order_actions', array( $this, 'order_action' ), 10, 2 );
		add_filter( 'bulk_actions-edit-shop_order', array( $this, 'bulk_action' ) );
		add_filter( 'handle_bulk_actions-edit-shop_order', array( $this, 'handle_bulk' ), 10, 3 );
	}

	/**
	 * {@inheritDoc}
	 */
	public function on_activate(): void {
		// No schema - documents render on demand.
	}

	/**
	 * {@inheritDoc}
	 */
	public function on_deactivate(): void {
		// Nothing destructive.
	}

	/**
	 * Row action link on the orders screen.
	 *
	 * @param array<string, array<string, string>> $actions Actions.
	 * @param object                               $order   Order.
	 * @return array<string, array<string, string>>
	 */
	public function order_action( array $actions, object $order ): array {
		$order_id = method_exists( $order, 'get_id' ) ? (int) $order->get_id() : 0;

		if ( $order_id < 1 ) {
			return $actions;
		}

		$actions['virgol_invoice'] = array(
			'url'    => wp_nonce_url(
				admin_url( 'admin-post.php?action=virgol_invoice_print&order_id=' . $order_id ),
				'virgol_invoice_print'
			),
			'name'   => __( 'چاپ فاکتور', 'virgol-modules' ),
			'action' => 'virgol-invoice',
		);

		return $actions;
	}

	/**
	 * Bulk action label.
	 *
	 * @param array<string, string> $actions Bulk actions.
	 * @return array<string, string>
	 */
	public function bulk_action( array $actions ): array {
		$actions['virgol_bulk_invoice'] = __( 'چاپ گروهی فاکتورها', 'virgol-modules' );

		return $actions;
	}

	/**
	 * Bulk handler: opens print view for the selected orders.
	 *
	 * @param string $redirect_to Redirect URL.
	 * @param string $doaction    Action id.
	 * @param array<int, int>      $post_ids    Order ids.
	 * @return string
	 */
	public function handle_bulk( string $redirect_to, string $doaction, array $post_ids ): string {
		if ( 'virgol_bulk_invoice' !== $doaction || empty( $post_ids ) ) {
			return $redirect_to;
		}

		$ids = array_map( 'absint', $post_ids );

		return admin_url( 'admin-post.php?action=virgol_invoice_print&bulk=' . implode( ',', $ids ) );
	}

	/**
	 * Print endpoint (admin capability + nonce).
	 */
	public function print_invoice(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) && ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'دسترسی غیرمجاز.', 'virgol-modules' ), 403 );
		}

		$bulk = isset( $_GET['bulk'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['bulk'] ) ) : '';

		if ( '' !== $bulk ) {
			check_admin_referer( 'virgol_invoice_print' );

			$ids = array_filter( array_map( 'absint', explode( ',', $bulk ) ) );

			if ( empty( $ids ) ) {
				wp_die( esc_html__( 'سفارشی انتخاب نشده است.', 'virgol-modules' ), 400 );
			}

			$html = '';

			foreach ( $ids as $order_id ) {
				$html .= $this->render_invoice_html( $order_id );
			}

			$this->print_document( $html );
			return;
		}

		check_admin_referer( 'virgol_invoice_print' );

		$order_id = isset( $_GET['order_id'] ) ? absint( $_GET['order_id'] ) : 0;

		if ( $order_id < 1 ) {
			wp_die( esc_html__( 'شناسه سفارش نامعتبر است.', 'virgol-modules' ), 400 );
		}

		$this->print_document( $this->render_invoice_html( $order_id ) );
	}

	/**
	 * Outputs the print document + exits.
	 *
	 * @param string $body Document body.
	 */
	private function print_document( string $body ): void {
		nocache_headers();
		header( 'Content-Type: text/html; charset=utf-8' );

		echo '<!DOCTYPE html><html dir="rtl" lang="fa"><head><meta charset="utf-8"><title>' . esc_html__( 'فاکتور VIRGOL', 'virgol-modules' ) . '</title>';
		echo '<style>' . $this->print_css() . '</style>';
		echo '</head><body class="virgol-invoice-doc">' . $body . '<script>window.onload=function(){window.print();}</script></body></html>';
		exit;
	}

	/**
	 * Print stylesheet (token-safe standalone).
	 *
	 * @return string
	 */
	private function print_css(): string {
		return '
			body{font-family:Vazirmatn,Tahoma,sans-serif;background:#fff;color:#111827;margin:24px}
			.virgol-invoice{border:1px solid #e5e7eb;border-radius:12px;padding:24px;max-width:820px;margin:0 auto 28px;page-break-after:always}
			.virgol-invoice__head{display:flex;justify-content:space-between;border-bottom:2px solid #0f5ef7;padding-bottom:12px;margin-bottom:16px}
			.virgol-invoice__head h1{margin:0;font-size:22px}
			.virgol-invoice table{width:100%;border-collapse:collapse;margin:16px 0}
			.virgol-invoice th,.virgol-invoice td{border:1px solid #e5e7eb;padding:8px 10px;text-align:right;font-size:13px}
			.virgol-invoice th{background:#f7f8fa}
			.virgol-invoice__words{border:1px dashed #9ca3af;border-radius:8px;padding:10px;font-size:13px}
			@media print{.no-print{display:none}}
		';
	}

	/**
	 * Renders one invoice document (official WC order APIs).
	 *
	 * @param int  $order_id Order id.
	 * @param bool $proforma Proforma (پیش‌فاکتور) variant.
	 * @return string
	 */
	public function render_invoice_html( int $order_id, bool $proforma = false ): string {
		$order = function_exists( 'wc_get_order' ) ? wc_get_order( $order_id ) : null;

		if ( ! $order || ! is_object( $order ) || ! method_exists( $order, 'get_id' ) ) {
			return '<div class="virgol-invoice"><p>' . esc_html__( 'سفارش یافت نشد.', 'virgol-modules' ) . '</p></div>';
		}

		$rows     = '';
		$subtotal = 0.0;

		foreach ( (array) $order->get_items() as $item ) {
			$name  = (string) $item->get_name();
			$qty   = (int) $item->get_quantity();
			$total = (float) $item->get_total();
			$subtotal += $total;

			$rows .= sprintf(
				'<tr><td>%1$s</td><td>%2$s</td><td>%3$s</td></tr>',
				esc_html( $name ),
				esc_html( virgol_fa_number( (string) $qty ) ),
				esc_html( \VIRGOL\Core\Localization\Jalali::money( $total, 'تومان' ) )
			);
		}

		$total   = (float) $order->get_total();
		$number  = ( $proforma ? 'PF-' : 'INV-' ) . $order->get_id();
		$created = method_exists( $order, 'get_date_created' ) ? ( $order->get_date_created() ? $order->get_date_created()->getTimestamp() : time() ) : time();
		$date    = \VIRGOL\Core\Localization\Jalali::format( $created );

		$buyer = (string) $order->get_billing_first_name() . ' ' . (string) $order->get_billing_last_name();

		$title = $proforma ? __( 'پیش‌فاکتور فروش', 'virgol-modules' ) : __( 'فاکتور فروش', 'virgol-modules' );

		return sprintf(
			'<section class="virgol-invoice" data-virgol-invoice="%1$s">
				<div class="virgol-invoice__head">
					<h1>%2$s</h1>
					<div>
						<div>%3$s: <b dir="ltr">%1$s</b></div>
						<div>%4$s: %5$s</div>
					</div>
				</div>
				<div class="virgol-invoice__meta">
					<div>%6$s: %7$s</div>
					<div>%8$s</div>
				</div>
				<table>
					<thead><tr><th>%9$s</th><th>%10$s</th><th>%11$s</th></tr></thead>
					<tbody>%12$s</tbody>
					<tfoot>
						<tr><th colspan="2">%13$s</th><td><b>%14$s</b></td></tr>
					</tfoot>
				</table>
				<div class="virgol-invoice__words">%15$s: <b>%16$s</b></div>
			</section>',
			esc_attr( $number ),
			esc_html( $title ),
			esc_html__( 'شماره سند', 'virgol-modules' ),
			esc_html__( 'تاریخ', 'virgol-modules' ),
			esc_html( $date ),
			esc_html__( 'خریدار', 'virgol-modules' ),
			esc_html( $buyer ),
			esc_html( (string) $order->get_billing_address_1() ),
			esc_html__( 'محصول', 'virgol-modules' ),
			esc_html__( 'تعداد', 'virgol-modules' ),
			esc_html__( 'مبلغ', 'virgol-modules' ),
			$rows,
			esc_html__( 'جمع کل', 'virgol-modules' ),
			esc_html( \VIRGOL\Core\Localization\Jalali::money( $total, 'تومان' ) ),
			esc_html__( 'مبلغ به حروف', 'virgol-modules' ),
			esc_html( PersianWords::amount( $total, 'تومان' ) )
		);
	}

	/**
	 * Proforma from current cart (guest-facing print).
	 *
	 * @return string
	 */
	public function render_proforma_from_cart(): string {
		if ( ! function_exists( 'WC' ) || ! isset( WC()->cart ) ) {
			return '';
		}

		$rows     = '';
		$subtotal = 0.0;

		foreach ( (array) WC()->cart->get_cart() as $item ) {
			$product = $item['data'] ?? null;
			$name    = $product && method_exists( $product, 'get_name' ) ? (string) $product->get_name() : '';
			$qty     = (int) ( $item['quantity'] ?? 1 );
			$line    = (float) ( $item['line_total'] ?? 0 );
			$subtotal += $line;

			$rows .= sprintf(
				'<tr><td>%1$s</td><td>%2$s</td><td>%3$s</td></tr>',
				esc_html( $name ),
				esc_html( virgol_fa_number( (string) $qty ) ),
				esc_html( \VIRGOL\Core\Localization\Jalali::money( $line, 'تومان' ) )
			);
		}

		$total = (float) WC()->cart->get_total( 'edit' );

		return sprintf(
			'<section class="virgol-invoice" data-virgol-proforma>
				<div class="virgol-invoice__head"><h1>%1$s</h1><div>%2$s: %3$s</div></div>
				<table><thead><tr><th>%4$s</th><th>%5$s</th><th>%6$s</th></tr></thead><tbody>%7$s</tbody>
				<tfoot><tr><th colspan="2">%8$s</th><td><b>%9$s</b></td></tr></tfoot></table>
				<div class="virgol-invoice__words">%10$s: <b>%11$s</b></div>
			</section>',
			esc_html__( 'پیش‌فاکتور فروش', 'virgol-modules' ),
			esc_html__( 'تاریخ', 'virgol-modules' ),
			esc_html( \VIRGOL\Core\Localization\Jalali::format() ),
			esc_html__( 'محصول', 'virgol-modules' ),
			esc_html__( 'تعداد', 'virgol-modules' ),
			esc_html__( 'مبلغ', 'virgol-modules' ),
			$rows,
			esc_html__( 'جمع کل', 'virgol-modules' ),
			esc_html( \VIRGOL\Core\Localization\Jalali::money( $total, 'تومان' ) ),
			esc_html__( 'مبلغ به حروف', 'virgol-modules' ),
			esc_html( PersianWords::amount( $total, 'تومان' ) )
		);
	}
}
