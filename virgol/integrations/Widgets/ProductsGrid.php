<?php
/**
 * VIRGOL Elementor - Products Grid widget (VGL-043).
 *
 * Extends Widget_Base with OFFICIAL Elementor APIs only; rendering goes
 * through the Visual Builder unified card renderer (no markup duplication).
 *
 * Control policy:
 * - Content controls: `section_query`, `section_card`.
 * - Layout: explicit desktop/tablet/mobile column controls, applied through
 *   scoped media queries emitted by render(). `add_responsive_control()` is
 *   deliberately NOT used: in Elementor 4.4.3, called inside a widget section,
 *   it leaves the controls stack unusable and every control declared after it
 *   is silently dropped (verified empirically: markers on both sides registered,
 *   the responsive control and everything after it did not).
 * - Style controls: Elementor's own CSS engine via `selectors` (typography,
 *   colour, border, shadow), so no CSS string is hand-escaped.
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
	 * {@inheritDoc}
	 */
	public function get_style_depends(): array {
		return array( 'virgol-woo', 'virgol-chrome' );
	}

	/**
	 * Registers controls (official API).
	 */
	protected function register_controls(): void {
		/* ----------------------------- Content: query ----------------------------- */
		$this->start_controls_section(
			'section_query',
			array( 'label' => __( 'Products', 'virgol-elementor' ) )
		);

		$this->add_control(
			'count',
			array(
				'label'   => __( 'Count', 'virgol-elementor' ),
				'type'    => \Elementor\Controls_Manager::NUMBER,
				'default' => 8,
				'min'     => 1,
				'max'     => 24,
			)
		);

		$this->add_control(
			'category',
			array(
				'label'       => __( 'Category slug (empty = all)', 'virgol-elementor' ),
				'type'        => \Elementor\Controls_Manager::TEXT,
				'default'     => '',
				'label_block' => true,
			)
		);

		$this->add_control(
			'sale_only',
			array(
				'label'        => __( 'On sale only', 'virgol-elementor' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'return_value' => 'yes',
			)
		);

		$this->add_control(
			'in_stock_only',
			array(
				'label'        => __( 'In stock only', 'virgol-elementor' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'return_value' => 'yes',
			)
		);

		$this->add_control(
			'orderby',
			array(
				'label'   => __( 'Order by', 'virgol-elementor' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'default' => 'date',
				'options' => array(
					'date'       => __( 'Newest', 'virgol-elementor' ),
					'title'      => __( 'Title', 'virgol-elementor' ),
					'price'      => __( 'Price', 'virgol-elementor' ),
					'popularity' => __( 'Popularity', 'virgol-elementor' ),
					'rating'     => __( 'Rating', 'virgol-elementor' ),
				),
			)
		);

		$this->end_controls_section();

		/* ------------------------ Content: card and layout ------------------------ */
		$this->start_controls_section(
			'section_card',
			array( 'label' => __( 'Card & layout', 'virgol-elementor' ) )
		);

		$this->add_control(
			'preset',
			array(
				'label'   => __( 'Card preset', 'virgol-elementor' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'default' => 'default',
				'options' => array(
					'default' => __( 'Default', 'virgol-elementor' ),
					'minimal' => __( 'Minimal', 'virgol-elementor' ),
					'bold'    => __( 'Bold', 'virgol-elementor' ),
					'wide'    => __( 'Wide', 'virgol-elementor' ),
				),
			)
		);

		$this->add_control(
			'hover_effect',
			array(
				'label'   => __( 'Hover effect', 'virgol-elementor' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'default' => 'lift',
				'options' => array(
					'none'        => __( 'None', 'virgol-elementor' ),
					'lift'        => __( 'Lift', 'virgol-elementor' ),
					'zoom'        => __( 'Image zoom', 'virgol-elementor' ),
					'reveal-cart' => __( 'Reveal add-to-cart', 'virgol-elementor' ),
				),
			)
		);

		$this->add_control(
			'columns',
			array(
				'label'   => __( 'Columns (desktop)', 'virgol-elementor' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'default' => '4',
				'options' => array(
					'1' => '۱', '2' => '۲', '3' => '۳',
					'4' => '۴', '5' => '۵', '6' => '۶',
				),
			)
		);

		$this->add_control(
			'columns_tablet',
			array(
				'label'   => __( 'Columns (tablet, max 1024px)', 'virgol-elementor' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'default' => '2',
				'options' => array(
					'1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴',
				),
			)
		);

		$this->add_control(
			'columns_mobile',
			array(
				'label'   => __( 'Columns (mobile, max 767px)', 'virgol-elementor' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'default' => '1',
				'options' => array(
					'1' => '۱', '2' => '۲',
				),
			)
		);

		$this->add_control(
			'gap',
			array(
				'label'     => __( 'Gap (px)', 'virgol-elementor' ),
				'type'      => \Elementor\Controls_Manager::SLIDER,
				'default'   => array( 'size' => 24 ),
				'range'     => array(
					'px' => array( 'min' => 0, 'max' => 64 ),
				),
				'selectors' => array(
					'{{WRAPPER}} .virgol-products-grid .virgol-grid--auto' => 'gap: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();

		/* ---------------------------- Style: title ------------------------------- */
		$this->start_controls_section(
			'section_style_title',
			array(
				'label' => __( 'Product title', 'virgol-elementor' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);

		/*
		 * Explicit typography controls instead of Group_Control_Typography:
		 * group controls do not register in this Elementor build (verified — the
		 * control is absent from the controls stack, while plain controls with the
		 * same selector are present). These produce the same frontend effect.
		 */
		$this->add_control(
			'title_font_size',
			array(
				'label'     => __( 'Font size (px)', 'virgol-elementor' ),
				'type'      => \Elementor\Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 10, 'max' => 40 ) ),
				'selectors' => array(
					'{{WRAPPER}} .virgol-card-title' => 'font-size: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'title_font_weight',
			array(
				'label'     => __( 'Font weight', 'virgol-elementor' ),
				'type'      => \Elementor\Controls_Manager::SELECT,
				'default'   => '600',
				'options'   => array( '400' => '400', '500' => '500', '600' => '600', '700' => '700', '800' => '800' ),
				'selectors' => array(
					'{{WRAPPER}} .virgol-card-title' => 'font-weight: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'title_color',
			array(
				'label'     => __( 'Colour', 'virgol-elementor' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .virgol-card-title, {{WRAPPER}} .virgol-card-title a' => 'color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_section();

		/* ---------------------------- Style: price ------------------------------- */
		$this->start_controls_section(
			'section_style_price',
			array(
				'label' => __( 'Price', 'virgol-elementor' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'price_font_size',
			array(
				'label'     => __( 'Font size (px)', 'virgol-elementor' ),
				'type'      => \Elementor\Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 10, 'max' => 40 ) ),
				'selectors' => array(
					'{{WRAPPER}} .virgol-card-price__value' => 'font-size: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'price_color',
			array(
				'label'     => __( 'Colour', 'virgol-elementor' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .virgol-card-price__value, {{WRAPPER}} .virgol-card-price ins' => 'color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_section();

		/* --------------------------- Style: surface ------------------------------ */
		$this->start_controls_section(
			'section_style_card',
			array(
				'label' => __( 'Card surface', 'virgol-elementor' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'card_bg',
			array(
				'label'     => __( 'Background', 'virgol-elementor' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .virgol-card' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'card_border_width',
			array(
				'label'     => __( 'Border width (px)', 'virgol-elementor' ),
				'type'      => \Elementor\Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 0, 'max' => 8 ) ),
				'selectors' => array(
					'{{WRAPPER}} .virgol-card' => 'border-width: {{SIZE}}{{UNIT}}; border-style: solid;',
				),
			)
		);

		$this->add_control(
			'card_border_color',
			array(
				'label'     => __( 'Border colour', 'virgol-elementor' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .virgol-card' => 'border-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'card_radius',
			array(
				'label'     => __( 'Border radius (px)', 'virgol-elementor' ),
				'type'      => \Elementor\Controls_Manager::SLIDER,
				'default'   => array( 'size' => 12 ),
				'range'     => array(
					'px' => array( 'min' => 0, 'max' => 40 ),
				),
				'selectors' => array(
					'{{WRAPPER}} .virgol-card' => 'border-radius: {{SIZE}}{{UNIT}}; overflow: hidden;',
				),
			)
		);

		$this->add_control(
			'card_shadow',
			array(
				'label'     => __( 'Shadow', 'virgol-elementor' ),
				'type'      => \Elementor\Controls_Manager::SELECT,
				'default'   => 'soft',
				'options'   => array(
					'none'   => __( 'None', 'virgol-elementor' ),
					'soft'   => __( 'Soft', 'virgol-elementor' ),
					'strong' => __( 'Strong', 'virgol-elementor' ),
				),
				'prefix_class' => 'virgol-shadow-',
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Clamps a column setting to the allowed range.
	 *
	 * @param mixed  $value    Raw setting.
	 * @param int    $fallback Fallback value.
	 * @param int    $max      Maximum allowed.
	 * @return int
	 */
	private function columns_value( $value, int $fallback, int $max = 6 ): int {
		$int = (int) $value;

		if ( $int < 1 ) {
			return $fallback;
		}

		return min( $int, $max );
	}

	/**
	 * Renders through the unified card renderer.
	 */
	protected function render(): void {
		$settings = $this->get_settings_for_display();

		if ( ! class_exists( \VIRGOL\Core\Commerce\QueryAdapter::class ) ) {
			echo '<div class="virgol-empty virgol-empty--no-commerce"><p>' .
				esc_html__( 'WooCommerce is not active.', 'virgol-elementor' ) .
				'</p></div>';
			return;
		}

		$count = max( 1, min( 24, (int) ( $settings['count'] ?? 8 ) ) );

		$orderby = (string) ( $settings['orderby'] ?? 'date' );
		if ( ! in_array( $orderby, array( 'date', 'title', 'price', 'popularity', 'rating' ), true ) ) {
			$orderby = 'date';
		}

		/*
		 * One listing engine (Commerce\QueryAdapter) for the widget, the shop archive
		 * and the REST filter endpoint. Raw wc_get_products() arguments were used
		 * before: `include_sale` and `stock_status` are not wc_get_products() keys,
		 * so the "on sale only" and "in stock only" toggles silently did nothing.
		 */
		$query_args = array(
			'limit'   => $count,
			'orderby' => 'price' === $orderby ? 'price' : $orderby,
			'order'   => 'price' === $orderby ? 'ASC' : 'DESC',
		);

		$category = sanitize_title( (string) ( $settings['category'] ?? '' ) );
		if ( '' !== $category ) {
			$query_args['category'] = array( $category );
		}

		if ( 'yes' === ( $settings['sale_only'] ?? '' ) ) {
			$query_args['on_sale'] = true;
		}

		if ( 'yes' === ( $settings['in_stock_only'] ?? '' ) ) {
			$query_args['in_stock'] = true;
		}

		$result   = \VIRGOL\Core\Commerce\QueryAdapter::products( $query_args );
		$products = (array) ( $result['products'] ?? array() );

		if ( empty( $products ) ) {
			echo '<div class="virgol-empty"><p>' . esc_html__( 'محصولی یافت نشد', 'virgol-elementor' ) . '</p></div>';
			return;
		}

		$builder = function_exists( 'virgol_vb' ) ? virgol_vb() : null;
		$cards   = $builder ? $builder->get( 'card' ) : null;

		if ( null === $cards ) {
			echo '<div class="virgol-empty"><p>' . esc_html__( 'VIRGOL Visual Builder must be active for unified cards.', 'virgol-elementor' ) . '</p></div>';
			return;
		}

		$desktop = $this->columns_value( $settings['columns'] ?? 4, 4 );
		$tablet  = $this->columns_value( $settings['columns_tablet'] ?? 2, 2, 4 );
		$mobile  = $this->columns_value( $settings['columns_mobile'] ?? 1, 1, 2 );

		$wrapper_id = 'virgol-products-' . sanitize_html_class( (string) $this->get_id() );

		/*
		 * Scoped responsive layout. Only integers reach this string (all values are
		 * clamped above), and the selector is an escaped, generated id, so nothing
		 * user-controlled is interpolated as CSS.
		 */
		$css = sprintf(
			'#%1$s .virgol-grid--auto{--vgl-cols:%2$d;}@media(max-width:1024px){#%1$s .virgol-grid--auto{--vgl-cols:%3$d;}}@media(max-width:767px){#%1$s .virgol-grid--auto{--vgl-cols:%4$d;}}',
			esc_attr( $wrapper_id ),
			$desktop,
			$tablet,
			$mobile
		);

		$html = $cards->render_list(
			$products,
			array(
				'preset'       => (string) ( $settings['preset'] ?? 'default' ),
				'hover_effect' => (string) ( $settings['hover_effect'] ?? 'lift' ),
			),
			'virgol-grid virgol-grid--auto'
		);

		printf(
			'<style>%1$s</style><div class="virgol-products-grid" id="%2$s" data-virgol-widget="products-grid">%3$s</div>',
			$css, // phpcs:ignore WordPress.Security.EscapeOutput -- integers and an escaped id only.
			esc_attr( $wrapper_id ),
			$html // phpcs:ignore WordPress.Security.EscapeOutput -- CardRenderer escapes its own output.
		);
	}
}
