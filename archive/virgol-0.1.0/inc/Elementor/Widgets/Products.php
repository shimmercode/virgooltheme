<?php
/**
 * Products widget.
 *
 * Renders real WooCommerce products through the theme's canonical product-card
 * renderer, so widget output and archive output can never drift apart.
 *
 * @package Virgol
 */

declare( strict_types = 1 );

namespace Virgol\Elementor\Widgets;

defined( 'ABSPATH' ) || exit;

/**
 * Product grid widget.
 */
final class Products extends BaseWidget {

	/**
	 * Widget name.
	 */
	public function get_name(): string {
		return 'virgol-products';
	}

	/**
	 * Widget title.
	 */
	public function get_title(): string {
		return __( 'Products grid', 'virgol' );
	}

	/**
	 * Widget icon.
	 */
	public function get_icon(): string {
		return 'eicon-products';
	}

	/**
	 * Search keywords.
	 *
	 * @return array<int, string>
	 */
	public function get_keywords(): array {
		return array( 'woocommerce', 'products', 'shop', 'grid', 'virgol' );
	}

	/**
	 * Controls.
	 */
	protected function register_controls(): void {
		$this->start_controls_section(
			'section_query',
			array(
				'label' => __( 'Products', 'virgol' ),
			)
		);

		$this->add_control(
			'title',
			array(
				'label'       => __( 'Heading', 'virgol' ),
				'type'        => \Elementor\Controls_Manager::TEXT,
				'default'     => __( 'Featured products', 'virgol' ),
				'label_block' => true,
			)
		);

		$this->add_control(
			'source',
			array(
				'label'   => __( 'Source', 'virgol' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'default' => 'recent',
				'options' => array(
					'recent'    => __( 'Latest products', 'virgol' ),
					'featured'  => __( 'Featured products', 'virgol' ),
					'on_sale'   => __( 'On sale', 'virgol' ),
					'best'      => __( 'Best selling', 'virgol' ),
					'top_rated' => __( 'Top rated', 'virgol' ),
				),
			)
		);

		$this->add_control(
			'category',
			array(
				'label'       => __( 'Product category slug', 'virgol' ),
				'type'        => \Elementor\Controls_Manager::TEXT,
				'description' => __( 'Optional. Leave empty for all categories.', 'virgol' ),
				'label_block' => true,
			)
		);

		$this->add_responsive_control(
			'columns',
			array(
				'label'   => __( 'Columns', 'virgol' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'default' => '4',
				'tablet_default' => '2',
				'mobile_default' => '1',
				'options' => array(
					'1' => '1',
					'2' => '2',
					'3' => '3',
					'4' => '4',
					'5' => '5',
					'6' => '6',
				),
				'selectors' => array(
					'{{WRAPPER}} .vg-product-grid' => 'grid-template-columns: repeat({{VALUE}}, minmax(0, 1fr));',
				),
			)
		);

		$this->add_control(
			'limit',
			array(
				'label'   => __( 'Number of products', 'virgol' ),
				'type'    => \Elementor\Controls_Manager::NUMBER,
				'default' => 8,
				'min'     => 1,
				'max'     => 24,
			)
		);

		$this->add_control(
			'show_rating',
			array(
				'label'        => __( 'Show rating', 'virgol' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);

		$this->add_control(
			'show_actions',
			array(
				'label'        => __( 'Show quick actions', 'virgol' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_style',
			array(
				'label' => __( 'Style', 'virgol' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'card_background',
			array(
				'label'     => __( 'Card background', 'virgol' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .vg-product-card' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'title_color',
			array(
				'label'     => __( 'Product title colour', 'virgol' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .vg-product-card__title a' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'price_color',
			array(
				'label'     => __( 'Price colour', 'virgol' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .vg-product-card__price' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'gap',
			array(
				'label'      => __( 'Grid gap', 'virgol' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 0,
						'max' => 64,
					),
				),
				'default'    => array(
					'unit' => 'px',
					'size' => 24,
				),
				'selectors'  => array(
					'{{WRAPPER}} .vg-product-grid' => 'gap: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Border::get_type(),
			array(
				'name'     => 'card_border',
				'selector' => '{{WRAPPER}} .vg-product-card',
			)
		);

		$this->add_responsive_control(
			'card_radius',
			array(
				'label'      => __( 'Card radius', 'virgol' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .vg-product-card' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'card_shadow',
				'selector' => '{{WRAPPER}} .vg-product-card',
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Front-end render.
	 */
	protected function render(): void {
		$settings = $this->get_settings_for_display();

		if ( ! $this->has_commerce() ) {
			$this->render_dependency_notice( __( 'Activate WooCommerce to display products.', 'virgol' ) );

			return;
		}

		$cards  = $this->container->get( 'woo.cards' );
		$limit  = max( 1, (int) ( $settings['limit'] ?? 8 ) );
		$source = (string) ( $settings['source'] ?? 'recent' );

		$args = array(
			'post_type'           => 'product',
			'post_status'         => 'publish',
			'posts_per_page'      => $limit,
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
			'tax_query'           => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- required for visibility rules.
				array(
					'taxonomy' => 'product_visibility',
					'field'    => 'name',
					'terms'    => array( 'exclude-from-catalog' ),
					'operator' => 'NOT IN',
				),
			),
		);

		if ( 'featured' === $source ) {
			$args['tax_query'][] = array(
				'taxonomy' => 'product_visibility',
				'field'    => 'name',
				'terms'    => array( 'featured' ),
			);
		}

		if ( 'on_sale' === $source ) {
			$args['post__in'] = array_merge( array( 0 ), array_map( 'intval', wc_get_product_ids_on_sale() ) );
		}

		if ( 'best' === $source ) {
			$args['meta_key'] = 'total_sales'; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			$args['orderby']  = 'meta_value_num';
			$args['order']    = 'DESC';
		}

		if ( 'top_rated' === $source ) {
			$args['meta_key'] = '_wc_average_rating'; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			$args['orderby']  = 'meta_value_num';
			$args['order']    = 'DESC';
		}

		$category = sanitize_title( (string) ( $settings['category'] ?? '' ) );

		if ( '' !== $category ) {
			$args['tax_query'][] = array(
				'taxonomy' => 'product_cat',
				'field'    => 'slug',
				'terms'    => array( $category ),
			);
		}

		/** This filter is documented in the theme's README. */
		$query = new \WP_Query( (array) apply_filters( 'virgol/elementor/products/query', $args, $settings ) );

		echo '<div class="vg-product-grid-widget">';

		if ( ! empty( $settings['title'] ) ) {
			echo '<h2 class="vg-widget-title">' . esc_html( (string) $settings['title'] ) . '</h2>';
		}

		if ( ! $query->have_posts() ) {
			echo '<p class="vg-empty__text">' . esc_html__( 'No products found for this selection.', 'virgol' ) . '</p>';
			echo '</div>';
			wp_reset_postdata();

			return;
		}

		echo '<div class="vg-product-grid">';

		while ( $query->have_posts() ) {
			$query->the_post();

			if ( $cards instanceof \Virgol\Woo\ProductCard ) {
				$cards->the_card(
					get_the_ID(),
					array(
						'show_rating'  => 'yes' === ( $settings['show_rating'] ?? 'yes' ),
						'show_actions' => 'yes' === ( $settings['show_actions'] ?? 'yes' ),
					)
				);
			}
		}

		echo '</div></div>';

		wp_reset_postdata();
	}
}
