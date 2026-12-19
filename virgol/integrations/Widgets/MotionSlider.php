<?php
/**
 * VIRGOL Elementor - Motion Slider widget (VGL-073).
 *
 * Extends Widget_Base with OFFICIAL Elementor APIs only; rendering goes
 * through the Motion Slider unified renderer (no markup duplication).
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
 * Motion slider widget.
 */
final class MotionSlider extends \Elementor\Widget_Base {

	/**
	 * {@inheritDoc}
	 */
	public function get_name(): string {
		return 'vgl_motion_slider';
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_title(): string {
		return __( 'VIRGOL Motion Slider', 'virgol-elementor' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_icon(): string {
		return 'eicon-slides';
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
		return array( 'virgol', 'slider', 'motion', 'keyframe', 'اسلایدر' );
	}

	/**
	 * Registers controls (official API).
	 */
	protected function register_controls(): void {
		$this->start_controls_section(
			'section_slider',
			array( 'label' => __( 'اسلایدر موشن', 'virgol-elementor' ) )
		);

		$this->add_control(
			'slider_id',
			array(
				'label'       => __( 'اسلایدر', 'virgol-elementor' ),
				'type'        => 'select',
				'default'     => '0',
				'options'     => $this->slider_options(),
				'label_block' => true,
			)
		);

		$this->add_control(
			'aspect',
			array(
				'label'   => __( 'نسبت تصویر (override)', 'virgol-elementor' ),
				'type'    => 'select',
				'default' => '',
				'options' => array(
					''     => 'پیش‌فرض (تنظیمات اسلایدر)',
					'16x9' => '۱۶:۹',
					'4x3'  => '۴:۳',
					'1x1'  => '۱:۱',
					'21x9' => '۲۱:۹',
				),
			)
		);

		$this->end_controls_section();
		/* --------------------------- Style: frame ------------------------- */
		$this->start_controls_section(
			'section_style_frame',
			array(
				'label' => __( 'قاب اسلایدر', 'virgol-elementor' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'frame_radius',
			array(
				'label'     => __( 'گردی گوشه‌ها (px)', 'virgol-elementor' ),
				'type'      => \Elementor\Controls_Manager::SLIDER,
				'default'   => array( 'size' => 16 ),
				'range'     => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'selectors' => array(
					'{{WRAPPER}}' => 'border-radius: {{SIZE}}{{UNIT}}; overflow: hidden;',
				),
			)
		);

		$this->add_control(
			'frame_shadow',
			array(
				'label'        => __( 'سایه', 'virgol-elementor' ),
				'type'         => \Elementor\Controls_Manager::SELECT,
				'default'      => 'soft',
				'options'      => array(
					'none'   => 'بدون سایه',
					'soft'   => 'نرم',
					'strong' => 'پررنگ',
				),
				'prefix_class' => 'virgol-shadow-',
			)
		);

		$this->add_control(
			'max_width',
			array(
				'label'     => __( 'حداکثر عرض (px)', 'virgol-elementor' ),
				'type'      => \Elementor\Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 320, 'max' => 1920 ) ),
				'selectors' => array(
					'{{WRAPPER}}' => 'max-width: {{SIZE}}{{UNIT}}; margin-inline: auto;',
				),
			)
		);

		$this->end_controls_section();

	}

	/**
	 * Slider options from a dynamic \WP_Query over the virgol_slider CPT.
	 *
	 * @return array<string, string>
	 */
	private function slider_options(): array {
		$options = array( '0' => __( '— انتخاب اسلایدر —', 'virgol-elementor' ) );

		$query = new \WP_Query(
			array(
				'post_type'              => 'virgol_slider',
				'post_status'            => 'publish',
				'posts_per_page'         => 100,
				'orderby'                => 'title',
				'order'                  => 'ASC',
				'no_found_rows'          => true,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
			)
		);

		foreach ( $query->posts as $post ) {
			$id           = (int) $post->ID;
			$options[ (string) $id ] = (string) $post->post_title . ' (#' . $id . ')';
		}

		return $options;
	}

	/**
	 * Renders through the unified motion renderer.
	 */
	protected function render(): void {
		$settings = $this->get_settings_for_display();

		$renderer = null;

		if ( function_exists( 'virgol_ms' ) ) {
			$kernel   = virgol_ms();
			$renderer = $kernel ? $kernel->get( 'renderer' ) : null;
		}

		if ( ! $renderer instanceof \VGL\MotionSlider\Render\Renderer
			&& ! class_exists( '\VGL\MotionSlider\Render\Renderer' ) ) {
			echo esc_html__( 'افزونه VIRGOL Motion Slider باید فعال باشد.', 'virgol-elementor' );
			return;
		}

		$slider_id = max( 0, min( 999999, (int) ( $settings['slider_id'] ?? 0 ) ) );
		$aspect    = (string) ( $settings['aspect'] ?? '' );

		// Renderer escapes internally - no extra escaping here (same contract
		// as the unified card renderer used by ProductsGrid).
		echo \VGL\MotionSlider\Render\Renderer::render( // phpcs:ignore WordPress.Security.EscapeOutput -- renderer escapes internally.
			$slider_id,
			array( 'aspect' => $aspect )
		);
	}
}
