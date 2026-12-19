<?php
/**
 * VIRGOL Visual Builder - Frontend template injection (VGL-024).
 *
 * Matches the current request against template conditions and renders the
 * winning template at the right place:
 *  - `before content` templates render on `virgol/child/after_body_open`
 *    (top slot) or via the_content filter when the location is page-like,
 *  - page-like locations (front/page/shop) REPLACE the theme content
 *    through the standard `the_content` filter (WoodMart-compatible).
 *
 * @package VIRGOL\VisualBuilder\Render
 */

declare( strict_types = 1 );

namespace VIRGOL\VisualBuilder\Render;

use VIRGOL\VisualBuilder\PostType\Conditions;
use VIRGOL\VisualBuilder\PostType\TemplateCPT;

defined( 'ABSPATH' ) || exit;

/**
 * Frontend hooks.
 */
final class Hooks {

	/**
	 * Conditions resolver.
	 *
	 * @var Conditions
	 */
	private Conditions $conditions;

	/**
	 * Renderer.
	 *
	 * @var Renderer
	 */
	private Renderer $renderer;

	/**
	 * Constructor.
	 *
	 * @param Conditions $conditions Conditions.
	 * @param Renderer   $renderer   Renderer.
	 */
	public function __construct( Conditions $conditions, Renderer $renderer ) {
		$this->conditions = $conditions;
		$this->renderer   = $renderer;
	}

	/**
	 * Registers hooks.
	 */
	public function register(): void {
		add_action( 'virgol/child/after_body_open', array( $this, 'render_front_page_template' ), 10 );

		add_filter( 'the_content', array( $this, 'replace_content' ), 25 );

		add_action( 'wp', array( $this, 'flag_current_template' ), 5 );
	}

	/**
	 * Flags the winning template for this request (used by assets + markup).
	 */
	public function flag_current_template(): void {
		$doc = $this->conditions->resolve();

		if ( null !== $doc ) {
			add_filter( 'virgol/builder/rendered_template', static fn () => $doc );
		}
	}

	/**
	 * Renders the resolved template right after body open for front/shop
	 * hero-style layouts (in addition to the_content replacement).
	 */
	public function render_front_page_template(): void {
		$doc = $this->conditions->resolve();

		if ( null === $doc ) {
			return;
		}

		echo wp_kses_post( $this->renderer->render_tree( (array) $doc['tree'], array( 'request' => 'body-open' ) ) );
	}

	/**
	 * the_content replacement: page-like locations render the builder tree
	 * instead of the editor content.
	 *
	 * @param string $content Theme content.
	 */
	public function replace_content( string $content ): string {
		if ( is_admin() || wp_doing_ajax() || empty( $content ) && ! in_the_loop() ) {
			return $content;
		}

		$doc = $this->conditions->resolve();

		if ( null === $doc || empty( $doc['tree'] ) ) {
			return $content;
		}

		$rendered = $this->renderer->render_tree( (array) $doc['tree'], array( 'request' => 'the_content' ) );

		return '' !== $rendered ? $rendered : $content;
	}
}
