<?php
/**
 * VIRGOL Elementor - Product Benefits widget.
 *
 * A product page built with Elementor Pro's product template cannot receive the
 * WooCommerce summary hooks the native layout uses, so the theme's benefits row
 * (shipping, authenticity, returns) had no way into a designed template. This widget
 * renders the same markup through the same filter, so both layouts stay identical.
 *
 * @package VIRGOL\Elementor\Widgets
 */

declare( strict_types = 1 );

namespace VIRGOL\Elementor\Widgets;

use VIRGOL_Child\Shop\ProductPage;

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( '\Elementor\Widget_Base' ) ) {
	return;
}

/**
 * Benefits row widget.
 */
final class ProductBenefits extends \Elementor\Widget_Base {

	/**
	 * {@inheritDoc}
	 */
	public function get_name(): string {
		return 'virgol_product_benefits';
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_title(): string {
		return __( 'VIRGOL Product Benefits', 'virgol-elementor' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_icon(): string {
		return 'eicon-product-info';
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
		return array( 'virgol', 'product', 'benefits', 'shipping', 'trust' );
	}

	/**
	 * {@inheritDoc}
	 */
	protected function register_controls(): void {
		$this->start_controls_section(
			'section_content',
			array( 'label' => __( 'Benefits', 'virgol-elementor' ) )
		);

		$this->add_control(
			'note',
			array(
				'type'            => \Elementor\Controls_Manager::RAW_HTML,
				'raw'             => esc_html__( 'The list comes from the theme, so shipping and return copy stays in one place. Filter: virgol/product/benefits.', 'virgol-elementor' ),
				'content_classes' => 'elementor-panel-alert elementor-panel-alert-info',
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_style',
			array(
				'label' => __( 'Style', 'virgol-elementor' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'item_gap',
			array(
				'label'     => __( 'Item spacing (px)', 'virgol-elementor' ),
				'type'      => \Elementor\Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'selectors' => array(
					'{{WRAPPER}} .vgl-product-benefits' => 'gap: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'item_color',
			array(
				'label'     => __( 'Text colour', 'virgol-elementor' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .vgl-product-benefits__item' => 'color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Renders the theme's benefits row for the current product.
	 */
	protected function render(): void {
		$product_id = (int) get_the_ID();

		if ( $product_id < 1 || 'product' !== get_post_type( $product_id ) ) {
			$product_id = (int) get_queried_object_id();
		}

		if ( $product_id < 1 || 'product' !== get_post_type( $product_id ) ) {
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<p class="virgol-elementor-placeholder">' . esc_html__( 'VIRGOL benefits appear on a product page.', 'virgol-elementor' ) . '</p>';
			}

			return;
		}

		echo ProductPage::benefits_markup(); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in the builder.
	}
}
