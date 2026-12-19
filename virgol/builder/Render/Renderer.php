<?php
/**
 * VIRGOL Visual Builder - Renderer.
 *
 * Converts a template JSON tree into HTML (VGL-024). Server-side, schema
 * driven, escaping inside every component callback. Used by the frontend
 * hooks, the editor preview iframe and AJAX re-renders.
 *
 * @package VIRGOL\VisualBuilder\Render
 */

declare( strict_types = 1 );

namespace VIRGOL\VisualBuilder\Render;

use VIRGOL\VisualBuilder\Schema\ComponentRegistry;

defined( 'ABSPATH' ) || exit;

/**
 * Tree renderer.
 */
final class Renderer {

	/**
	 * Component registry.
	 *
	 * @var ComponentRegistry
	 */
	private ComponentRegistry $registry;

	/**
	 * Constructor.
	 *
	 * @param ComponentRegistry $registry Registry.
	 */
	public function __construct( ComponentRegistry $registry ) {
		$this->registry = $registry;
	}

	/**
	 * Registers frontend behaviors.
	 */
	public function register(): void {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend' ), 30 );
	}

	/**
	 * Frontend stylesheet for rendered templates (conditional: only when a
	 * template matched - the Hooks layer passes the flag).
	 */
	public function enqueue_frontend(): void {
		$file = VIRGOL_VB_DIR . 'assets/css/builder-front.css';

		if ( ! is_file( $file ) ) {
			return;
		}

		wp_enqueue_style(
			'virgol-builder-front',
			VIRGOL_VB_URL . 'assets/css/builder-front.css',
			array( 'virgol-layout' ),
			(string) filemtime( $file )
		);
	}

	/**
	 * Renders a node tree (recursive).
	 *
	 * @param array<string, mixed>|null $node Node (type/settings/children).
	 * @param array<string, mixed>      $context Render context (post, query...).
	 * @return string HTML.
	 */
	public function render_node( ?array $node, array $context = array() ): string {
		if ( ! is_array( $node ) ) {
			return '';
		}

		$type = (string) ( $node['type'] ?? '' );

		if ( '' === $type || ! $this->registry->has( $type ) ) {
			return '';
		}

		// Device visibility (responsive preview parity, VGL-022).
		$settings = is_array( $node['settings'] ?? null ) ? $node['settings'] : array();

		if ( ! empty( $settings['hide_mobile'] ) && $this->is_mobile_request() ) {
			return '';
		}

		if ( ! empty( $settings['hide_desktop'] ) && ! $this->is_mobile_request() ) {
			return '';
		}

		// Children first (containers).
		$children_html = '';

		if ( ComponentRegistry::KIND_CONTAINER === $this->registry->get( $type )['kind'] ) {
			foreach ( (array) ( $node['children'] ?? array() ) as $child ) {
				$children_html .= $this->render_node( is_array( $child ) ? $child : null, $context );
			}
		}

		$def      = $this->registry->get( $type );
		$callback = $def['render'] ?? null;

		if ( ! is_callable( $callback ) ) {
			return $children_html;
		}

		$node['settings'] = $this->merge_defaults( $type, $settings );

		/**
		 * Filter a node before render.
		 *
		 * @param array<string, mixed> $node Node.
		 * @param array<string, mixed> $context Context.
		 */
		$node = apply_filters( 'virgol/builder/render_node', $node, $context );

		try {
			$html = (string) call_user_func( $callback, $node, $children_html, $context );
		} catch ( \Throwable $e ) {
			// A broken component never breaks the page (isolation law).
			return '';
		}

		return $html;
	}

	/**
	 * Renders a full template (array of root nodes) with wrapper.
	 *
	 * @param array<int, array<string, mixed>> $tree    Root nodes.
	 * @param array<string, mixed>             $context Context.
	 */
	public function render_tree( array $tree, array $context = array() ): string {
		$out = '';

		foreach ( $tree as $node ) {
			$out .= $this->render_node( is_array( $node ) ? $node : null, $context );
		}

		return $out;
	}

	/**
	 * Container renderer shared by section-like components.
	 *
	 * @param string               $tag       HTML tag (section/div).
	 * @param array<string, mixed> $settings  Settings.
	 * @param string               $children  Children HTML.
	 */
	public static function render_container( string $tag, array $settings, string $children ): string {
		$tag = in_array( $tag, array( 'section', 'div' ), true ) ? $tag : 'div';

		$style  = '';
		$style .= ! empty( $settings['background_color'] ) ? 'background-color:' . esc_attr( $settings['background_color'] ) . ';' : '';
		$style .= 'padding:' . max( 0, min( 120, (int) ( $settings['padding'] ?? 24 ) ) ) . 'px 0;';
		$style .= 'margin-bottom:' . max( 0, min( 120, (int) ( $settings['margin_bottom'] ?? 0 ) ) ) . 'px;';
		$style .= 'border-radius:' . max( 0, min( 40, (int) ( $settings['radius'] ?? 12 ) ) ) . 'px;';

		$width  = ( 'full' === ( $settings['container_width'] ?? 'boxed' ) ) ? 'full' : 'boxed';
		$classes = array( 'virgol-section', 'virgol-section--' . $width );

		if ( ! empty( $settings['hide_mobile'] ) ) {
			$classes[] = 'virgol-hide-mobile';
		}

		if ( ! empty( $settings['hide_desktop'] ) ) {
			$classes[] = 'virgol-hide-desktop';
		}

		return sprintf(
			'<%1$s class="%2$s" style="%3$s"><div class="virgol-container">%4$s</div></%1$s>',
			$tag,
			esc_attr( implode( ' ', $classes ) ),
			esc_attr( $style ),
			$children
		);
	}

	/**
	 * Merges stored settings with component defaults (defaults fill gaps).
	 *
	 * @param string               $type     Component type.
	 * @param array<string, mixed> $settings Stored settings.
	 * @return array<string, mixed>
	 */
	private function merge_defaults( string $type, array $settings ): array {
		$defaults = $this->registry->get( $type )['defaults'] ?? array();

		foreach ( $defaults as $key => $value ) {
			if ( ! isset( $settings[ $key ] ) || '' === $settings[ $key ] ) {
				$settings[ $key ] = $value;
			}
		}

		return $settings;
	}

	/**
	 * Mobile request detection (theme clamp: wp_is_mobile or UA probe).
	 */
	private function is_mobile_request(): bool {
		return function_exists( 'wp_is_mobile' ) ? wp_is_mobile() : false;
	}
}
