<?php
/**
 * VIRGOL Motion Slider - public renderer (VGL-073).
 *
 * [virgol_motion_slider id="123"] + Renderer::render(). Layout contract:
 * the wrapper reserves the exact box with inline `aspect-ratio`, scenes
 * stack absolutely, so nothing shifts before/while images load (zero CLS).
 *
 * Asset contract: public JS/CSS are enqueued ONLY when the shortcode (or
 * the Elementor widget) actually rendered markup. render() flips the flag
 * and funnels into the same guarded enqueue used by the late
 * `wp_enqueue_scripts` / `wp_footer` listeners; the observable action
 * `virgol/ms/did_enqueue_assets` fires exactly once per request.
 *
 * Empty-state contract: a missing slider (or a slider without scenes)
 * renders an HTML comment marker only - zero markup, zero CLS, zero fatal,
 * debuggable in the page source (documented in readme.md).
 *
 * @package VIRGOL\MotionSlider\Render
 */

declare( strict_types = 1 );

namespace VGL\MotionSlider\Render;

use VGL\MotionSlider\PostType\SliderCPT;
use VGL\MotionSlider\Schema\Sanitizer;

defined( 'ABSPATH' ) || exit;

/**
 * Public renderer.
 */
final class Renderer {

	/**
	 * Whether a render happened and assets became needed.
	 *
	 * @var bool
	 */
	private static $needs_assets = false;

	/**
	 * Whether the observable enqueue action already fired this request.
	 *
	 * @var bool
	 */
	private static $fired_action = false;

	/**
	 * CPT service.
	 *
	 * @var SliderCPT
	 */
	private $cpt;

	/**
	 * Constructor.
	 *
	 * @param SliderCPT|null $cpt Optional CPT service.
	 */
	public function __construct( ?SliderCPT $cpt = null ) {
		$this->cpt = $cpt ?? new SliderCPT();
	}

	/**
	 * Registers hooks.
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'register_shortcode' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'maybe_enqueue' ), 20 );
		add_action( 'wp_footer', array( $this, 'maybe_enqueue' ), 1 );
	}

	/**
	 * Registers the shortcode on `init`.
	 */
	public function register_shortcode(): void {
		add_shortcode( 'virgol_motion_slider', array( $this, 'shortcode' ) );
	}

	/**
	 * Shortcode handler.
	 *
	 * @param mixed $atts Shortcode attributes.
	 */
	public function shortcode( $atts ): string {
		$atts = shortcode_atts(
			array(
				'id'     => 0,
				'aspect' => '',
			),
			is_array( $atts ) ? $atts : array(),
			'virgol_motion_slider'
		);

		return $this->render( absint( $atts['id'] ), array( 'aspect' => (string) $atts['aspect'] ) );
	}

	/**
	 * Renders one slider (static entry point for the Elementor widget).
	 *
	 * @param int                     $id        Slider post id.
	 * @param array<string, mixed>    $overrides Aspect override etc.
	 * @return string Markup or the safe empty-state marker.
	 */
	public static function render( int $id, array $overrides = array() ): string {
		$renderer = new self();

		return $renderer->render_slider( $id, $overrides );
	}

	/**
	 * Renders one slider instance.
	 *
	 * @param int                     $id        Slider post id.
	 * @param array<string, mixed>    $overrides Overrides (aspect).
	 * @return string Markup or empty-state marker.
	 */
	public function render_slider( int $id, array $overrides = array() ): string {
		$doc = $this->cpt->load( $id );

		if ( null === $doc || empty( $doc['scenes'] ) ) {
			// Safe empty state: comment marker only (no markup, no CLS).
			return sprintf( '<!-- VIRGOL Motion Slider: empty (%d) -->', $id );
		}

		$config = is_array( $doc['config'] ) ? $doc['config'] : Sanitizer::sanitize_config( array() );

		$override = isset( $overrides['aspect'] ) ? (string) $overrides['aspect'] : '';
		if ( '' !== $override && isset( Sanitizer::ASPECTS[ $override ] ) ) {
			$config['aspect'] = $override;
		}

		$ratio = Sanitizer::ASPECTS[ $config['aspect'] ] ?? Sanitizer::ASPECTS['16x9'];

		self::$needs_assets = true;
		$this->maybe_enqueue();

		$out   = array();
		$out[] = sprintf(
			'<div class="vgl-ms" data-vgl-ms data-config="%s" style="aspect-ratio:%s">',
			esc_attr( (string) wp_json_encode( $config, JSON_UNESCAPED_UNICODE ) ),
			esc_attr( $ratio )
		);

		$index = 0;

		foreach ( $doc['scenes'] as $scene ) {
			$out[] = $this->scene_html( (int) $index, is_array( $scene ) ? $scene : array() );
			$index++;
		}

		$out[] = '</div>';

		return implode( '', $out );
	}

	/**
	 * Builds one scene markup.
	 *
	 * @param int                  $index Scene index.
	 * @param array<string, mixed> $scene Scene (already sanitized).
	 */
	private function scene_html( int $index, array $scene ): string {
		$keyframes = is_array( $scene['keyframes'] ?? null ) ? $scene['keyframes'] : array();

		$out   = array();
		$out[] = sprintf(
			'<div class="vgl-ms__scene" data-scene="%d" data-keyframes="%s" data-duration="%d" data-easing="%s">',
			$index,
			esc_attr( (string) wp_json_encode( $keyframes, JSON_UNESCAPED_UNICODE ) ),
			(int) ( $scene['duration_ms'] ?? 5000 ),
			esc_attr( (string) ( $scene['easing'] ?? 'ease' ) )
		);

		$out[] = $this->image_html( (int) ( $scene['image_id'] ?? 0 ), (string) ( $scene['title'] ?? '' ) );

		$title    = (string) ( $scene['title'] ?? '' );
		$subtitle = (string) ( $scene['subtitle'] ?? '' );
		$url      = (string) ( $scene['url'] ?? '' );

		if ( '' !== $title || '' !== $subtitle || '' !== $url ) {
			$out[] = '<div class="vgl-ms__caption">';

			if ( '' !== $title ) {
				$out[] = '<h2 class="vgl-ms__title">' . esc_html( $title ) . '</h2>';
			}

			if ( '' !== $subtitle ) {
				$out[] = '<p class="vgl-ms__subtitle">' . esc_html( $subtitle ) . '</p>';
			}

			if ( '' !== $url ) {
				$out[] = '<a class="vgl-ms__cta" href="' . esc_url( $url ) . '">' . esc_html__( 'مشاهده', 'virgol-motion-slider' ) . '</a>';
			}

			$out[] = '</div>';
		}

		$out[] = '</div>';

		return implode( '', $out );
	}

	/**
	 * Lazy image with srcset (no CLS: the box is reserved by the wrapper).
	 *
	 * @param int    $image_id Attachment id.
	 * @param string $alt      Alt text.
	 */
	private function image_html( int $image_id, string $alt ): string {
		if ( $image_id < 1 || ! function_exists( 'wp_get_attachment_image_src' ) ) {
			return ''; // Scene without image: caption-only (box still reserved).
		}

		$large = wp_get_attachment_image_src( $image_id, 'large' );
		$full  = wp_get_attachment_image_src( $image_id, 'full' );

		if ( ! is_array( $large ) && ! is_array( $full ) ) {
			return '';
		}

		$src    = is_array( $large ) ? (string) $large[0] : (string) $full[0];
		$srcset = array();

		if ( is_array( $large ) && ! empty( $large[1] ) ) {
			$srcset[] = sprintf( '%s %dw', esc_url( (string) $large[0] ), (int) $large[1] );
		}

		if ( is_array( $full ) && ! empty( $full[1] ) ) {
			$srcset[] = sprintf( '%s %dw', esc_url( (string) $full[0] ), (int) $full[1] );
		}

		$srcset_attr = empty( $srcset ) ? '' : sprintf( ' srcset="%s"', esc_attr( implode( ', ', $srcset ) ) );

		return sprintf(
			'<img class="vgl-ms__img" src="%s"%s loading="lazy" decoding="async" alt="%s">',
			esc_url( $src ),
			$srcset_attr,
			esc_attr( $alt )
		);
	}

	/**
	 * Enqueues public assets when (and only when) something rendered.
	 * Guarded + idempotent; fires the observable action exactly once.
	 */
	public function maybe_enqueue(): void {
		if ( ! self::$needs_assets ) {
			return;
		}

		$css = VIRGOL_MS_DIR . 'assets/css/motion.css';
		$js  = VIRGOL_MS_DIR . 'assets/js/motion-engine.js';

		wp_enqueue_style(
			'vgl-motion',
			VIRGOL_MS_URL . 'assets/css/motion.css',
			array(),
			is_file( $css ) ? (string) filemtime( $css ) : VIRGOL_MS_VERSION
		);

		wp_enqueue_script(
			'vgl-motion-engine',
			VIRGOL_MS_URL . 'assets/js/motion-engine.js',
			array(),
			is_file( $js ) ? (string) filemtime( $js ) : VIRGOL_MS_VERSION,
			true
		);

		if ( ! self::$fired_action ) {
			self::$fired_action = true;

			/**
			 * Fires exactly once per request after the public slider assets
			 * got enqueued (observable contract for suites/integrations).
			 */
			do_action( 'virgol/ms/did_enqueue_assets' );
		}
	}
}
