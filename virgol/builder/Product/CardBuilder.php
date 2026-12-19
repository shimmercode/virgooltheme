<?php
/**
 * VIRGOL Visual Builder - Product Card Builder (VGL-025/026/027).
 *
 * Registers the `product-card` and `product-grid` builder components and
 * exposes the unified card renderer through the Core
 * `ProductCardTemplateInterface` contract.
 *
 * @package VIRGOL\VisualBuilder\Product
 */

declare( strict_types = 1 );

namespace VIRGOL\VisualBuilder\Product;

use VIRGOL\Core\Contracts\ProductCardTemplateInterface;
use VIRGOL\VisualBuilder\Schema\ComponentRegistry;

defined( 'ABSPATH' ) || exit;

/**
 * Product card builder component.
 */
final class CardBuilder implements ProductCardTemplateInterface {

	/**
	 * Unified renderer.
	 *
	 * @var CardRenderer
	 */
	private CardRenderer $renderer;

	/**
	 * Constructor.
	 *
	 * @param CardRenderer $renderer Renderer.
	 */
	public function __construct( CardRenderer $renderer ) {
		$this->renderer = $renderer;
	}

	/**
	 * Registers the card + grid components into the builder registry.
	 *
	 * @param ComponentRegistry $registry Registry.
	 */
	public function register_components( ComponentRegistry $registry ): void {
		$registry->register(
			array(
				'type'     => 'product-card',
				'label'    => 'کارت محصول',
				'icon'     => 'product',
				'category' => 'product',
				'controls' => $this->controls(),
				'defaults' => $this->defaults(),
				'render'   => function ( array $node, string $children_html, array $context ): string {
					$s       = $node['settings'] ?? array();
					$product = $context['product'] ?? null;

					if ( null === $product ) {
						// Standalone card without product context renders empty.
						return '';
					}

					return $this->renderer->render( $product, $s );
				},
			)
		);

		$registry->register(
			array(
				'type'     => 'product-grid',
				'label'    => 'شبکه محصولات',
				'icon'     => 'grid',
				'category' => 'product',
				'controls' => array(
					'count'         => array( 'label' => 'تعداد محصول', 'type' => 'number', 'default' => 8, 'min' => 1, 'max' => 24 ),
					'columns'       => array( 'label' => 'تعداد ستون', 'type' => 'select', 'default' => '4', 'options' => array( '2' => '۲', '3' => '۳', '4' => '۴', '5' => '۵' ) ),
					'category'      => array( 'label' => 'دسته‌بندی (slug، خالی = همه)', 'type' => 'text', 'default' => '' ),
					'orderby'       => array( 'label' => 'ترتیب', 'type' => 'select', 'default' => 'date', 'options' => array( 'date' => 'جدیدترین', 'price' => 'ارزان‌ترین', 'price-desc' => 'گران‌ترین', 'popularity' => 'محبوب‌ترین', 'rating' => 'بیشترین امتیاز', 'rand' => 'تصادفی' ) ),
					'sale_only'     => array( 'label' => 'فقط محصولات تخفیف‌دار', 'type' => 'toggle', 'default' => false ),
					'in_stock_only' => array( 'label' => 'فقط موجود در انبار', 'type' => 'toggle', 'default' => false ),
					'preset'        => array( 'label' => 'پریست کارت', 'type' => 'select', 'default' => 'default', 'options' => array( 'default' => 'پیش‌فرض', 'minimal' => 'مینیمال', 'bold' => 'پررنگ', 'wide' => 'عریض' ) ),
					'hover_effect'  => array( 'label' => 'افکت هاور', 'type' => 'select', 'default' => 'lift', 'options' => array( 'none' => 'بدون افکت', 'lift' => 'بالا آمدن', 'zoom' => 'زوم تصویر', 'reveal-cart' => 'نمایش دکمه خرید' ) ),
					'empty_text'    => array( 'label' => 'متن حالت خالی', 'type' => 'text', 'default' => 'محصولی یافت نشد' ),
				),
				'defaults' => array(
					'count'   => 8,
					'columns' => '4',
					'orderby' => 'date',
				),
				'render'   => function ( array $node, string $children_html, array $context ): string {
					return $this->render_grid_component( $node, $context );
				},
			)
		);
	}

	/**
	 * Renders the product-grid component (real WooCommerce query).
	 *
	 * @param array<string, mixed> $node    Component node.
	 * @param array<string, mixed> $context Render context.
	 */
	private function render_grid_component( array $node, array $context ): string {
		if ( ! function_exists( 'wc_get_products' ) ) {
			return '';
		}

		$s       = $node['settings'] ?? array();
		$count   = max( 1, min( 24, (int) ( $s['count'] ?? 8 ) ) );
		$orderby = (string) ( $s['orderby'] ?? 'date' );
		$columns = (string) ( $s['columns'] ?? '4' );

		$query_args = array(
			'limit'   => $count,
			'status'  => 'publish',
			'orderby' => 'rand' === $orderby ? 'rand' : $orderby,
		);

		$category = trim( (string) ( $s['category'] ?? '' ) );

		if ( '' !== $category ) {
			$query_args['category'] = array( $category );
		}

		if ( ! empty( $s['sale_only'] ) ) {
			$query_args['on_sale'] = true;
		}

		if ( ! empty( $s['in_stock_only'] ) ) {
			$query_args['stock_status'] = 'instock';
		}

		$products = wc_get_products( $query_args );
		$products = is_array( $products ) ? $products : array();

		if ( empty( $products ) ) {
			$text = (string) ( $s['empty_text'] ?? 'محصولی یافت نشد' );

			return sprintf(
				'<div class="virgol-empty"><div class="virgol-empty__icon" aria-hidden="true">🛒</div><p>%s</p></div>',
				esc_html( $text )
			);
		}

		$grid_class = sprintf( 'virgol-grid virgol-grid--%s', in_array( $columns, array( '2', '3', '4', '5' ), true ) ? $columns : '4' );

		/**
		 * Filter the grid render context (loop start).
		 */
		do_action( 'virgol/builder/product_grid_before', $s, $products );

		$html = $this->renderer->render_list(
			$products,
			array(
				'preset'       => (string) ( $s['preset'] ?? 'default' ),
				'hover_effect' => (string) ( $s['hover_effect'] ?? 'lift' ),
			),
			$grid_class
		);

		do_action( 'virgol/builder/product_grid_after', $s, $products );

		return $html;
	}

	/**
	 * Card component controls (shared with product-card node).
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public function controls(): array {
		return array(
			'preset'           => array( 'label' => 'پریست', 'type' => 'select', 'default' => 'default', 'options' => array( 'default' => 'پیش‌فرض', 'minimal' => 'مینیمال', 'bold' => 'پررنگ', 'wide' => 'عریض' ) ),
			'hover_effect'     => array( 'label' => 'افکت هاور', 'type' => 'select', 'default' => 'lift', 'options' => array( 'none' => 'بدون افکت', 'lift' => 'بالا آمدن', 'zoom' => 'زوم تصویر', 'reveal-cart' => 'نمایش دکمه خرید' ) ),
			'show_image'       => array( 'label' => 'تصویر', 'type' => 'toggle', 'default' => true ),
			'show_title'       => array( 'label' => 'عنوان', 'type' => 'toggle', 'default' => true ),
			'show_price'       => array( 'label' => 'قیمت', 'type' => 'toggle', 'default' => true ),
			'show_badge'       => array( 'label' => 'بج تخفیف', 'type' => 'toggle', 'default' => true ),
			'show_rating'      => array( 'label' => 'امتیاز', 'type' => 'toggle', 'default' => true ),
			'show_stock'       => array( 'label' => 'وضعیت موجودی', 'type' => 'toggle', 'default' => false ),
			'show_add_to_cart' => array( 'label' => 'دکمه خرید', 'type' => 'toggle', 'default' => true ),
		);
	}

	/**
	 * Card defaults.
	 *
	 * @return array<string, mixed>
	 */
	public function defaults(): array {
		return CardRenderer::PRESETS['default'];
	}

	/**
	 * {@inheritDoc} ProductCardTemplateInterface.
	 */
	public function id(): int {
		return 0; // Virtual component - no backing post.
	}

	/**
	 * {@inheritDoc}
	 */
	public function type(): string {
		return 'product-card';
	}

	/**
	 * {@inheritDoc}
	 */
	public function schema(): array {
		return array(
			'type'     => 'product-card',
			'controls' => $this->controls(),
			'defaults' => $this->defaults(),
			'presets'  => array_keys( CardRenderer::PRESETS ),
			'hover'    => CardRenderer::HOVER_EFFECTS,
		);
	}

	/**
	 * {@inheritDoc}
	 */
	public function conditions(): array {
		return array(); // Card is embedded, not condition-resolved.
	}

	/**
	 * {@inheritDoc}
	 */
	public function render( array $context = array() ): string {
		$product = $context['product'] ?? null;

		return $this->renderer->render( $product, $context['args'] ?? null );
	}

	/**
	 * Unified renderer accessor (used by AJAX, Elementor, loops).
	 */
	public function renderer(): CardRenderer {
		return $this->renderer;
	}
}
