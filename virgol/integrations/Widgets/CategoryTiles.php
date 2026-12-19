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

		$grid = sprintf( 'virgol-grid virgol-grid--%s', in_array( $columns, array( '2', '3', '4', '5' ), true ) ? $columns : '4' );

		echo '<div class="' . esc_attr( $grid ) . '">';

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
