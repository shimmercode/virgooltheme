<?php
/**
 * VIRGOL Elementor - Category Tiles widget (VGL-043).
 *
 * @package VIRGOL\Elementor\Widgets
 */

declare( strict_types = 1 );

namespace VIRGOL\Elementor\Widgets;

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( '\Elementor\Widget_Base' ) ) {
	return;
}

/**
 * Category tiles widget.
 */
final class CategoryTiles extends \Elementor\Widget_Base {

	/**
	 * {@inheritDoc}
	 */
	public function get_name(): string {
		return 'virgol_category_tiles';
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_title(): string {
		return __( 'VIRGOL Category Tiles', 'virgol-elementor' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_icon(): string {
		return 'eicon-gallery-grid';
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
	protected function register_controls(): void {
		$this->start_controls_section(
			'section_cats',
			array( 'label' => __( 'Categories', 'virgol-elementor' ) )
		);

		$this->add_control(
			'count',
			array(
				'label'   => __( 'Count', 'virgol-elementor' ),
				'type'    => 'number',
				'default' => 6,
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
			'show_count',
			array(
				'label'        => __( 'Show product count', 'virgol-elementor' ),
				'type'         => 'switcher',
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->end_controls_section();
		/* -------------------------- Style: tiles -------------------------- */
		$this->start_controls_section(
			'section_style_tile',
			array(
				'label' => __( 'Tile style', 'virgol-elementor' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'tile_bg',
			array(
				'label'     => __( 'Tile background', 'virgol-elementor' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .virgol-cat-tile' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'name_color',
			array(
				'label'     => __( 'Category name colour', 'virgol-elementor' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .virgol-cat-tile__name' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'name_font_size',
			array(
				'label'     => __( 'Category name size (px)', 'virgol-elementor' ),
				'type'      => \Elementor\Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 10, 'max' => 32 ) ),
				'selectors' => array(
					'{{WRAPPER}} .virgol-cat-tile__name' => 'font-size: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'tile_radius',
			array(
				'label'     => __( 'Tile radius (px)', 'virgol-elementor' ),
				'type'      => \Elementor\Controls_Manager::SLIDER,
				'default'   => array( 'size' => 14 ),
				'range'     => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'selectors' => array(
					'{{WRAPPER}} .virgol-cat-tile' => 'border-radius: {{SIZE}}{{UNIT}}; overflow: hidden;',
				),
			)
		);

		$this->end_controls_section();

		/* ------------------------ Style: responsive ----------------------- */
		$this->start_controls_section(
			'section_layout',
			array(
				'label' => __( 'Responsive layout', 'virgol-elementor' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'columns_tablet',
			array(
				'label'   => __( 'Columns (tablet, max 1024px)', 'virgol-elementor' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'default' => '2',
				'options' => array( '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴' ),
			)
		);

		$this->add_control(
			'columns_mobile',
			array(
				'label'   => __( 'Columns (mobile, max 767px)', 'virgol-elementor' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'default' => '1',
				'options' => array( '1' => '۱', '2' => '۲' ),
			)
		);

		$this->add_control(
			'gap',
			array(
				'label'     => __( 'Gap (px)', 'virgol-elementor' ),
				'type'      => \Elementor\Controls_Manager::SLIDER,
				'default'   => array( 'size' => 16 ),
				'range'     => array( 'px' => array( 'min' => 0, 'max' => 48 ) ),
				'selectors' => array(
					'{{WRAPPER}} .virgol-grid' => 'gap: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();

	}

	/**
	 * Renders category tiles from real product_cat terms.
	 */
	protected function render(): void {
		$settings = $this->get_settings_for_display();

		$count   = max( 1, min( 24, (int) ( $settings['count'] ?? 6 ) ) );
		$columns = (string) ( $settings['columns'] ?? '4' );

		$terms = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'hide_empty' => true,
				'number'     => $count,
				'parent'     => 0,
			)
		);

		if ( is_wp_error( $terms ) || empty( $terms ) ) {
			echo '<div class="virgol-empty"><p>' . esc_html__( 'دسته‌بندی‌ای یافت نشد', 'virgol-elementor' ) . '</p></div>';
			return;
		}

		$desktop = in_array( $columns, array( '2', '3', '4', '5' ), true ) ? (int) $columns : 4;
		$tablet  = max( 1, min( 4, (int) ( $settings['columns_tablet'] ?? 2 ) ) );
		$mobile  = max( 1, min( 2, (int) ( $settings['columns_mobile'] ?? 1 ) ) );

		$wrapper_id = 'virgol-cats-' . sanitize_html_class( (string) $this->get_id() );

		/*
		 * Scoped responsive layout. Only clamped integers and an escaped generated id
		 * reach the stylesheet; the grid itself consumes --vgl-cols (virgol-chrome.css).
		 */
		$css = sprintf(
			'#%1$s .virgol-grid--auto{--vgl-cols:%2$d;}@media(max-width:1024px){#%1$s .virgol-grid--auto{--vgl-cols:%3$d;}}@media(max-width:767px){#%1$s .virgol-grid--auto{--vgl-cols:%4$d;}}',
			esc_attr( $wrapper_id ),
			$desktop,
			$tablet,
			$mobile
		);

		echo '<style>' . $css . '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput -- integers + escaped id.
		echo '<div id="' . esc_attr( $wrapper_id ) . '" class="virgol-grid virgol-grid--auto">';

		foreach ( (array) $terms as $term ) {
			$thumb_id  = (int) get_term_meta( (int) $term->term_id, 'thumbnail_id', true );
			$image_url = $thumb_id > 0 ? (string) wp_get_attachment_image_url( $thumb_id, 'woocommerce_thumbnail' ) : '';

			echo '<a class="virgol-cat-tile" href="' . esc_url( (string) get_term_link( $term ) ) . '">';

			if ( '' !== $image_url ) {
				echo '<img src="' . esc_url( $image_url ) . '" alt="' . esc_attr( (string) $term->name ) . '" loading="lazy" />';
			} else {
				echo '<span class="virgol-cat-tile__placeholder" aria-hidden="true"></span>';
			}

			echo '<span class="virgol-cat-tile__name">' . esc_html( (string) $term->name ) . '</span>';

			if ( 'yes' === ( $settings['show_count'] ?? '' ) ) {
				echo '<span class="virgol-badge virgol-badge--soft">' . esc_html( virgol_fa_number( (string) ( $term->count ?? 0 ) ) . ' محصول' ) . '</span>';
			}

			echo '</a>';
		}

		echo '</div>';
	}
}
