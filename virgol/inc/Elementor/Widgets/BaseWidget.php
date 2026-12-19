<?php
/**
 * Shared base for VIRGOL Elementor widgets.
 *
 * @package Virgol
 */

declare( strict_types = 1 );

namespace Virgol\Elementor\Widgets;

defined( 'ABSPATH' ) || exit;

use Virgol\Core\Container;
use Virgol\Core\Compat;

/**
 * Common widget behaviour: category, style deps and shared controls.
 */
abstract class BaseWidget extends \Elementor\Widget_Base {

	/**
	 * Shared services.
	 *
	 * @var Container
	 */
	protected Container $container;

	/**
	 * @param array<string, mixed> $data      Widget data.
	 * @param mixed                $args      Widget args.
	 * @param Container|null       $container Services.
	 */
	public function __construct( $data = array(), $args = null, ?Container $container = null ) {
		parent::__construct( $data, $args );

		$this->container = $container ?? \Virgol\Core\Bootstrap::instance()->container();
	}

	/**
	 * Elementor panel category.
	 *
	 * @return array<int, string>
	 */
	public function get_categories(): array {
		return array( 'virgol' );
	}

	/**
	 * Styles the widget needs on the front end.
	 *
	 * @return array<int, string>
	 */
	public function get_style_depends(): array {
		return array( 'virgol-base' );
	}

	/**
	 * Whether the widget's runtime data source is available.
	 */
	protected function has_commerce(): bool {
		return Compat::has_woocommerce();
	}

	/**
	 * Notice rendered in the editor when a dependency is missing.
	 *
	 * @param string $message Message.
	 */
	protected function render_dependency_notice( string $message ): void {
		if ( ! \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
			return;
		}

		printf(
			'<div class="vg-editor-notice">%s</div>',
			esc_html( $message )
		);
	}

	/**
	 * Shared typography control group.
	 *
	 * @param string $prefix Control prefix.
	 * @param string $label  Group label.
	 * @param string $selector CSS selector.
	 */
	protected function add_typography_controls( string $prefix, string $label, string $selector ): void {
		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			array(
				'name'     => $prefix . '_typography',
				'label'    => $label,
				'selector' => $selector,
			)
		);
	}
}
