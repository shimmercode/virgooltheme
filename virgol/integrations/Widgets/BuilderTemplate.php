<?php
/**
 * VIRGOL Elementor - Builder Template widget (VGL-045).
 *
 * Renders a saved VIRGOL builder template (`virgol_template`) inside any
 * Elementor layout - the bridge between the two builders.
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
 * Builder template widget.
 */
final class BuilderTemplate extends \Elementor\Widget_Base {

	/**
	 * {@inheritDoc}
	 */
	public function get_name(): string {
		return 'virgol_builder_template';
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_title(): string {
		return __( 'VIRGOL Builder Template', 'virgol-elementor' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_icon(): string {
		return 'eicon-theme-builder';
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
			'section_template',
			array( 'label' => __( 'Template', 'virgol-elementor' ) )
		);

		$options = array( '0' => '— انتخاب قالب —' );

		if ( function_exists( 'virgol_vb' ) ) {
			$builder = virgol_vb();
			$cpt     = null !== $builder ? null : null;

			// Pull templates through the official package surface.
			$templates = get_posts(
				array(
					'post_type'      => 'virgol_template',
					'posts_per_page' => 100,
				)
			);

			foreach ( (array) $templates as $template ) {
				$options[ (string) $template->ID ] = (string) $template->post_title;
			}
		}

		$this->add_control(
			'template_id',
			array(
				'label'   => __( 'VIRGOL template', 'virgol-elementor' ),
				'type'    => 'select',
				'default' => '0',
				'options' => $options,
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Renders the selected template tree.
	 */
	protected function render(): void {
		$settings = $this->get_settings_for_display();
		$tid      = (int) ( $settings['template_id'] ?? 0 );

		if ( $tid < 1 ) {
			echo esc_html__( 'یک قالب VIRGOL انتخاب کنید.', 'virgol-elementor' );
			return;
		}

		$cpt = new \VIRGOL\VisualBuilder\PostType\TemplateCPT();
		$doc = $cpt->load( $tid );

		if ( null === $doc ) {
			echo esc_html__( 'قالب یافت نشد.', 'virgol-elementor' );
			return;
		}

		$builder = function_exists( 'virgol_vb' ) ? virgol_vb() : null;
		$renderer = $builder ? $builder->get( 'renderer' ) : null;

		if ( null === $renderer ) {
			echo esc_html__( 'VIRGOL Visual Builder must be active.', 'virgol-elementor' );
			return;
		}

		echo $renderer->render_tree( (array) $doc['tree'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- renderer escapes internally.
	}
}
