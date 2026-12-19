<?php
/**
 * Section title widget.
 *
 * A small, real widget with full content/style/responsive controls — the
 * pattern every later VIRGOL widget follows.
 *
 * @package Virgol
 */

declare( strict_types = 1 );

namespace Virgol\Elementor\Widgets;

defined( 'ABSPATH' ) || exit;

/**
 * Heading with subtitle and optional link.
 */
final class SectionTitle extends BaseWidget {

	/**
	 * Widget name.
	 */
	public function get_name(): string {
		return 'virgol-section-title';
	}

	/**
	 * Widget title.
	 */
	public function get_title(): string {
		return __( 'Section title', 'virgol' );
	}

	/**
	 * Widget icon.
	 */
	public function get_icon(): string {
		return 'eicon-heading';
	}

	/**
	 * Controls.
	 */
	protected function register_controls(): void {
		$this->start_controls_section(
			'section_content',
			array(
				'label' => __( 'Content', 'virgol' ),
			)
		);

		$this->add_control(
			'title',
			array(
				'label'       => __( 'Title', 'virgol' ),
				'type'        => \Elementor\Controls_Manager::TEXT,
				'default'     => __( 'New arrivals', 'virgol' ),
				'label_block' => true,
			)
		);

		$this->add_control(
			'subtitle',
			array(
				'label'       => __( 'Subtitle', 'virgol' ),
				'type'        => \Elementor\Controls_Manager::TEXTAREA,
				'rows'        => 3,
				'label_block' => true,
			)
		);

		$this->add_control(
			'tag',
			array(
				'label'   => __( 'HTML tag', 'virgol' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'default' => 'h2',
				'options' => array(
					'h1' => 'H1',
					'h2' => 'H2',
					'h3' => 'H3',
					'h4' => 'H4',
					'div' => 'div',
				),
			)
		);

		$this->add_control(
			'align',
			array(
				'label'     => __( 'Alignment', 'virgol' ),
				'type'      => \Elementor\Controls_Manager::CHOOSE,
				'options'   => array(
					'start'  => array(
						'title' => __( 'Start', 'virgol' ),
						'icon'  => 'eicon-text-align-left',
					),
					'center' => array(
						'title' => __( 'Center', 'virgol' ),
						'icon'  => 'eicon-text-align-center',
					),
					'end'    => array(
						'title' => __( 'End', 'virgol' ),
						'icon'  => 'eicon-text-align-right',
					),
				),
				'default'   => 'start',
				'selectors' => array(
					'{{WRAPPER}} .vg-section-title__inner' => 'text-align: {{VALUE}};',
				),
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
			'title_color',
			array(
				'label'     => __( 'Title colour', 'virgol' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .vg-section-title__title' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_typography_controls( 'title', __( 'Title typography', 'virgol' ), '{{WRAPPER}} .vg-section-title__title' );

		$this->add_control(
			'subtitle_color',
			array(
				'label'     => __( 'Subtitle colour', 'virgol' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .vg-section-title__subtitle' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_typography_controls( 'subtitle', __( 'Subtitle typography', 'virgol' ), '{{WRAPPER}} .vg-section-title__subtitle' );

		$this->add_responsive_control(
			'spacing',
			array(
				'label'      => __( 'Spacing between title and subtitle', 'virgol' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em' ),
				'range'      => array(
					'px' => array(
						'min' => 0,
						'max' => 80,
					),
				),
				'selectors'  => array(
					'{{WRAPPER}} .vg-section-title__title' => 'margin-block-end: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Front-end render.
	 */
	protected function render(): void {
		$settings = $this->get_settings_for_display();
		$tag      = (string) ( $settings['tag'] ?? 'h2' );
		$allowed  = array( 'h1', 'h2', 'h3', 'h4', 'div' );
		$tag      = in_array( $tag, $allowed, true ) ? $tag : 'h2';

		echo '<div class="vg-section-title">';
		echo '<div class="vg-section-title__inner">';

		if ( ! empty( $settings['title'] ) ) {
			printf(
				'<%1$s class="vg-section-title__title">%2$s</%1$s>',
				esc_html( $tag ),
				esc_html( (string) $settings['title'] )
			);
		}

		if ( ! empty( $settings['subtitle'] ) ) {
			echo '<p class="vg-section-title__subtitle">' . esc_html( (string) $settings['subtitle'] ) . '</p>';
		}

		echo '</div></div>';
	}
}
