<?php
/**
 * VIRGOL Elementor - Products Grid widget (VGL-043).
 *
 * Extends Widget_Base with OFFICIAL Elementor APIs only; rendering goes
 * through the Visual Builder unified card renderer (no markup duplication).
 *
 * @package VIRGOL\Elementor\Widgets
 */

declare( strict_types = 1 );

namespace VIRGOL\Elementor\Widgets;

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( '\Elementor\Widget_Base' ) ) {
	return; // Elementor absent - widget never defined (soft integration).
}

/**
 * Products grid widget.
 */
final class ProductsGrid extends \Elementor\Widget_Base {

	/**
	 * {@inheritDoc}
	 */
	public function get_name(): string {
		return 'virgol_products_grid';
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_title(): string {
		return __( 'VIRGOL Products Grid', 'virgol-elementor' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_icon(): string {
		return 'eicon-products';
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_categories(): array {
		return array( 'virgol' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_keywords(): array {
		return array( 'virgol', 'products', 'shop', 'woocommerce' );
	}

	/**
	 * Registers controls (official API).
	 */
	protected function register_controls(): void {
		$this->start_controls_section(
			'section_query',
			array( 'label' => __( 'Products', 'virgol-elementor' ) )
		);

		$this->add_control(
			'count',
			array(
				'label'   => __( 'Count', 'virgol-elementor' ),
				'type'    => 'number',
				'default' => 8,
				'min'     => 1,
				'max'     => 24,
			)
		);

		$this->add_control(
			'columns',
			array(
				'label'   => __( 'Columns', 'virgol-elementor' ),
				'type'    => 'select',
				'default' => '4',
				'options' => array( '2' => '۲', '3' => '۳', '4' => '۴', '5' => '۵' ),
			)
		);

		$this->add_control(
			'category',
			array(
				'label'       => __( 'Category slug (empty = all)', 'virgol-elementor' ),
				'type'        => 'text',
				'default'     => '',
				'label_block' => true,
			)
		);

		$this->add_control(
			'sale_only',
			array(
				'label'        => __( 'On sale only', 'virgol-elementor' ),
				'type'         => 'switcher',
				'return_value' => 'yes',
			)
		);

		$this->add_control(
			'in_stock_only',
			array(
				'label'        => __( 'In stock only', 'virgol-elementor' ),
				'type'         => 'switcher',
				'return_value' => 'yes',
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_card',
			array( 'label' => __( 'Card', 'virgol-elementor' ) )
		);

		$this->add_control(
			'preset',
			array(
				'label'   => __( 'Card preset', 'virgol-elementor' ),
				'type'    => 'select',
				'default' => 'default',
				'options' => array( 'default' => 'پیش‌فرض', 'minimal' => 'مینیمال', 'bold' => 'پررنگ', 'wide' => 'عریض' ),
			)
		);

		$this->add_control(
			'hover_effect',
			array(
				'label'   => __( 'Hover effect', 'virgol-elementor' ),
				'type'    => 'select',
				'default' => 'lift',
				'options' => array( 'none' => 'بدون افکت', 'lift' => 'بالا آمدن', 'zoom' => 'زوم تصویر', 'reveal-cart' => 'نمایش دکمه خرید' ),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Renders through the unified card renderer.
	 */
	protected function render(): void {
		$settings = $this->get_settings_for_display();

		if ( ! function_exists( 'wc_get_products' ) ) {
			echo esc_html__( 'WooCommerce is not active.', 'virgol-elementor' );
			return;
		}

		$count = max( 1, min( 24, (int) ( $settings['count'] ?? 8 ) ) );

		$query_args = array(
			'limit'   => $count,
			'status'  => 'publish',
			'orderby' => 'date',
		);

		$category = trim( (string) ( $settings['category'] ?? '' ) );

		if ( '' !== $category ) {
			$query_args['category'] = array( $category );
		}

		if ( 'yes' === ( $settings['sale_only'] ?? '' ) ) {
			$query_args['on_sale'] = true;
		}

		if ( 'yes' === ( $settings['in_stock_only'] ?? '' ) ) {
			$query_args['stock_status'] = 'instock';
		}

		$products = wc_get_products( $query_args );
		$products = is_array( $products ) ? $products : array();

		if ( empty( $products ) ) {
			echo '<div class="virgol-empty"><p>' . esc_html__( 'محصولی یافت نشد', 'virgol-elementor' ) . '</p></div>';
			return;
		}

		$columns = (string) ( $settings['columns'] ?? '4' );
		$grid    = sprintf( 'virgol-grid virgol-grid--%s', in_array( $columns, array( '2', '3', '4', '5' ), true ) ? $columns : '4' );

		$builder = function_exists( 'virgol_vb' ) ? virgol_vb() : null;
		$cards   = $builder ? $builder->get( 'card' ) : null;

		if ( null === $cards ) {
			echo esc_html__( 'VIRGOL Visual Builder must be active for unified cards.', 'virgol-elementor' );
			return;
		}

		echo $cards->render_list( // phpcs:ignore WordPress.Security.EscapeOutput -- renderer escapes internally.
			$products,
			array(
				'preset'       => (string) ( $settings['preset'] ?? 'default' ),
				'hover_effect' => (string) ( $settings['hover_effect'] ?? 'lift' ),
			),
			$grid
		);
	}
}
