<?php
/**
 * VIRGOL Core - Design System service.
 *
 * Single source of truth for the VIRGOL design language (VGL-013/014/015).
 * Reads the `design.*` settings schema, resolves the active palette and
 * typography, and emits CSS custom properties (`--vgl-*`) consumed by the
 * child theme, Visual Builder, Elementor widgets and Motion Slider.
 *
 * Contract: packages NEVER hard-code colors or font stacks - they consume
 * `--vgl-*` variables or `virgol()->get('design-system')->tokens()`.
 *
 * @package VIRGOL\Core\DesignSystem
 */

declare( strict_types = 1 );

namespace VIRGOL\Core\DesignSystem;

use VIRGOL\Core\SettingsStore;

defined( 'ABSPATH' ) || exit;

/**
 * Design system tokens service.
 */
final class DesignSystem {

        /**
         * Service id inside the kernel container.
         */
        public const SERVICE_ID = 'design-system';

        /**
         * Palette presets (VGL-014: Primary -> Semantic -> Surface chain).
         *
         * @var array<string, array<string, string>>
         */
        private const PALETTES = array(
                'virgol-default' => array(
                        'primary'   => '#0f5ef7',
                        'secondary' => '#111827',
                        'accent'    => '#f59e0b',
                        'success'   => '#16a34a',
                        'warning'   => '#d97706',
                        'danger'    => '#dc2626',
                        'info'      => '#0891b2',
                ),
                'virgol-emerald' => array(
                        'primary'   => '#059669',
                        'secondary' => '#064e3b',
                        'accent'    => '#fbbf24',
                        'success'   => '#22c55e',
                        'warning'   => '#eab308',
                        'danger'    => '#ef4444',
                        'info'      => '#0ea5e9',
                ),
                'virgol-violet'  => array(
                        'primary'   => '#7c3aed',
                        'secondary' => '#1e1b4b',
                        'accent'    => '#f472b6',
                        'success'   => '#10b981',
                        'warning'   => '#f59e0b',
                        'danger'    => '#f43f5e',
                        'info'      => '#38bdf8',
                ),
        );

        /**
         * Settings store (core namespace).
         *
         * @var SettingsStore
         */
        private SettingsStore $settings;

        /**
         * Resolved token cache (per request).
         *
         * @var array<string, string>|null
         */
        private ?array $cache = null;

        /**
         * Constructor.
         *
         * @param SettingsStore $settings Core settings store.
         */
        public function __construct( SettingsStore $settings ) {
                $this->settings = $settings;
        }

        /**
         * Full token map, resolved from settings + preset.
         *
         * @return array<string, string> Token name (without `--vgl-` prefix) => value.
         */
        public function tokens(): array {
                if ( null !== $this->cache ) {
                        return $this->cache;
                }

                $palette_id = (string) $this->settings->get( 'design.palette' );
                $palette    = self::PALETTES[ $palette_id ] ?? self::PALETTES['virgol-default'];

                // Explicit color overrides win over the preset.
                foreach ( array_keys( $palette ) as $role ) {
                        $override = (string) $this->settings->get( "design.color_{$role}" );

                        if ( '' !== $override ) {
                                $palette[ $role ] = $override;
                        }
                }

                $font        = 'vazirmatn' === $this->settings->get( 'design.font_family' ) ? 'vazirmatn' : 'estedad';
                $base_size   = (int) $this->settings->get( 'design.font_size' );
                $scale       = (float) $this->settings->get( 'design.heading_scale' );
                $radius      = (int) $this->settings->get( 'design.radius' );
                $radius_mode = (string) $this->settings->get( 'design.radius_mode' );

                $font_family = 'vazirmatn' === $font
                        ? "'Vazirmatn','Estedad',Tahoma,sans-serif"
                        : "'Estedad','Vazirmatn',Tahoma,sans-serif";

                $tokens = array(
                        // Brand colors.
                        'color-primary'        => $palette['primary'],
                        'color-primary-hover'  => self::shade( $palette['primary'], -12 ),
                        'color-primary-active' => self::shade( $palette['primary'], -22 ),
                        'color-primary-soft'   => self::alpha( $palette['primary'], 0.10 ),
                        'color-secondary'      => $palette['secondary'],
                        'color-accent'         => $palette['accent'],

                        // Semantic colors.
                        'color-success'        => $palette['success'],
                        'color-warning'        => $palette['warning'],
                        'color-danger'         => $palette['danger'],
                        'color-info'           => $palette['info'],

                        // Text + surfaces (neutral chain derived from secondary).
                        'color-text'           => $palette['secondary'],
                        'color-text-muted'     => self::alpha( $palette['secondary'], 0.62 ),
                        'color-text-faint'     => self::alpha( $palette['secondary'], 0.42 ),
                        'color-surface'        => '#ffffff',
                        'color-surface-alt'    => self::mix( $palette['primary'], '#f7f8fa', 0.05 ),
                        'color-border'         => self::mix( $palette['primary'], '#e5e7eb', 0.08 ),
                        'color-border-strong'  => self::mix( $palette['primary'], '#9ca3af', 0.25 ),

                        // Interactive states + overlays (derived, never hard-coded).
                        'color-on-primary'     => '#ffffff',
                        'color-hover'          => self::alpha( $palette['primary'], 0.08 ),
                        'color-ring'           => self::alpha( $palette['primary'], 0.45 ),
                        'overlay'              => 'rgba(15,23,42,0.55)',
                        'badge-hot'            => $palette['danger'],
                        'badge-new'            => $palette['success'],
                        'badge-sale'           => $palette['warning'],

                        // Spacing scale (4px base).
                        'space-1'              => '4px',
                        'space-2'              => '8px',
                        'space-3'              => '12px',
                        'space-4'              => '16px',
                        'space-5'              => '20px',
                        'space-6'              => '24px',
                        'space-8'              => '32px',
                        'space-10'             => '40px',
                        'space-12'             => '48px',

                        // Typography (VGL-015).
                        'font-family'          => $font_family,
                        'font-size-base'       => $base_size . 'px',
                        'font-size-sm'         => round( $base_size * 0.875 ) . 'px',
                        'font-size-lg'         => round( $base_size * 1.125 ) . 'px',
                        'font-weight-normal'   => '400',
                        'font-weight-medium'   => '500',
                        'font-weight-bold'     => '700',
                        'line-height-base'     => '1.8',
                        'heading-scale'        => (string) $scale,

                        // Shape + elevation.
                        'radius'               => 'sharp' === $radius_mode ? '0px' : ( 'pill' === $radius_mode ? '999px' : $radius . 'px' ),
                        'radius-sm'            => 'sharp' === $radius_mode ? '0px' : ( 'pill' === $radius_mode ? '999px' : max( 2, $radius - 2 ) . 'px' ),
                        'radius-lg'            => 'sharp' === $radius_mode ? '0px' : ( 'pill' === $radius_mode ? '999px' : ( $radius + 6 ) . 'px' ),
                        'shadow-sm'            => '0 1px 2px rgba(15,23,42,0.06)',
                        'shadow-md'            => '0 6px 16px rgba(15,23,42,0.10)',
                        'shadow-lg'            => '0 16px 40px rgba(15,23,42,0.16)',
                        'shadow-primary'       => self::shadow( $palette['primary'] ),

                        // Motion.
                        'transition-fast'      => '150ms cubic-bezier(0.4,0,0.2,1)',
                        'transition-base'      => '250ms cubic-bezier(0.4,0,0.2,1)',
                        'transition-slow'      => '400ms cubic-bezier(0.4,0,0.2,1)',

                        // Layout (mirrors child layout tokens; single override point).
                        'container-width'      => (int) $this->settings->get( 'design.container_width' ) . 'px',
                        'z-header'             => '120',
                        'z-overlay'            => '200',
                        'z-modal'              => '300',
                );

                // Heading sizes derived from base * scale^n.
                $steps = array( 'h6' => 0, 'h5' => 1, 'h4' => 2, 'h3' => 3, 'h2' => 4, 'h1' => 5 );

                foreach ( $steps as $tag => $n ) {
                        $size = round( $base_size * pow( $scale, $n ) );
                        $tokens[ "font-size-{$tag}" ] = $size . 'px';
                }

                $this->cache = $tokens;

                /**
                 * Filter the resolved design tokens.
                 *
                 * @param array<string, string> $tokens Token map (no prefix).
                 * @param DesignSystem          $design Service instance.
                 */
                return apply_filters( 'virgol/design/tokens', $tokens, $this );
        }

        /**
         * Emits the `--vgl-*` CSS custom property declarations (VGL-013).
         *
         * @return string CSS text without a selector (declarations only).
         */
        public function css_variables(): string {
                $out = array();

                foreach ( $this->tokens() as $name => $value ) {
                        $out[] = sprintf( '--vgl-%s:%s;', $name, $value );
                }

                /**
                 * Filter the CSS variable declarations.
                 *
                 * @param array<int, string> $out Declaration lines.
                 */
                $out = apply_filters( 'virgol/design/css_variables', $out );

                return implode( "\n", $out );
        }

        /**
         * Full root block used by wp_add_inline_style.
         *
         * @return string
         */
        public function css_root_block(): string {
                return ":root{direction:rtl}\n" . $this->css_variables();
        }

        /**
         * Token JSON export for Visual Builder / Elementor (VGL-045).
         *
         * @return string JSON.
         */
        public function tokens_json(): string {
                return (string) wp_json_encode(
                        array(
                                'version'  => VIRGOL_CORE_VERSION,
                                'prefix'   => '--vgl-',
                                'tokens'   => $this->tokens(),
                                'palettes' => array_keys( self::PALETTES ),
                        )
                );
        }

        /**
         * Registers the frontend token stylesheet (wp_enqueue_scripts, priority 1).
         * Inline CSS keeps a zero-request token layer - good for LCP/CLS.
         */
        public function register_frontend_assets(): void {
                if ( ! apply_filters( 'virgol/design/tokens_enabled', true ) ) {
                        return;
                }

                wp_register_style( 'virgol-tokens', false, array(), VIRGOL_CORE_VERSION );

                if ( ! wp_style_is( 'virgol-tokens', 'registered' ) ) {
                        return;
                }

                if ( ! wp_style_is( 'virgol-tokens', 'enqueued' ) ) {
                        wp_enqueue_style( 'virgol-tokens' );
                        wp_add_inline_style( 'virgol-tokens', $this->css_root_block() );
                }
        }

        /**
         * Admin "Design" tab schema fields (rendered by SettingsPage).
         *
         * @return array<string, array<string, mixed>>
         */
        public static function settings_fields(): array {
                return array(
                        'design.palette'         => array(
                                'type'    => 'enum',
                                'default' => 'virgol-default',
                                'options' => array( 'virgol-default', 'virgol-emerald', 'virgol-violet' ),
                                'label'   => __( 'Color palette preset', 'virgol-core' ),
                        ),
                        'design.color_primary'   => array(
                                'type'    => 'color',
                                'default' => '',
                                'label'   => __( 'Primary color (empty = preset)', 'virgol-core' ),
                        ),
                        'design.color_secondary' => array(
                                'type'    => 'color',
                                'default' => '',
                                'label'   => __( 'Secondary color (empty = preset)', 'virgol-core' ),
                        ),
                        'design.color_accent'    => array(
                                'type'    => 'color',
                                'default' => '',
                                'label'   => __( 'Accent color (empty = preset)', 'virgol-core' ),
                        ),
                        'design.color_success'   => array(
                                'type'    => 'color',
                                'default' => '',
                                'label'   => __( 'Success color (empty = preset)', 'virgol-core' ),
                        ),
                        'design.color_warning'   => array(
                                'type'    => 'color',
                                'default' => '',
                                'label'   => __( 'Warning color (empty = preset)', 'virgol-core' ),
                        ),
                        'design.color_danger'    => array(
                                'type'    => 'color',
                                'default' => '',
                                'label'   => __( 'Danger color (empty = preset)', 'virgol-core' ),
                        ),
                        'design.color_info'      => array(
                                'type'    => 'color',
                                'default' => '',
                                'label'   => __( 'Info color (empty = preset)', 'virgol-core' ),
                        ),
                        'design.font_family'     => array(
                                'type'    => 'enum',
                                'default' => 'vazirmatn',
                                'options' => array( 'vazirmatn', 'estedad' ),
                                'label'   => __( 'Base font (Vazirmatn/Estedad - local OFL fonts)', 'virgol-core' ),
                        ),
                        'design.font_size'       => array(
                                'type'    => 'int',
                                'default' => 14,
                                'min'     => 12,
                                'max'     => 20,
                                'label'   => __( 'Base font size (px)', 'virgol-core' ),
                        ),
                        'design.heading_scale'   => array(
                                'type'    => 'float',
                                'default' => 1.25,
                                'min'     => 1.1,
                                'max'     => 1.5,
                                'label'   => __( 'Heading scale factor', 'virgol-core' ),
                        ),
                        'design.radius_mode'     => array(
                                'type'    => 'enum',
                                'default' => 'soft',
                                'options' => array( 'soft', 'sharp', 'pill' ),
                                'label'   => __( 'Corner radius mode', 'virgol-core' ),
                        ),
                        'design.radius'          => array(
                                'type'    => 'int',
                                'default' => 10,
                                'min'     => 0,
                                'max'     => 24,
                                'label'   => __( 'Corner radius (px, soft mode)', 'virgol-core' ),
                        ),
                        'design.container_width' => array(
                                'type'    => 'int',
                                'default' => 1280,
                                'min'     => 1024,
                                'max'     => 1680,
                                'label'   => __( 'Container width (px)', 'virgol-core' ),
                        ),
                );
        }

        /**
         * Lightens/darkens a hex color by a percentage (-100..100).
         *
         * @param string $hex Hex color.
         * @param int    $pct Percentage.
         */
        public static function shade( string $hex, int $pct ): string {
                $rgb = self::hex_to_rgb( $hex );

                if ( null === $rgb ) {
                        return $hex;
                }

                $p = max( -100, min( 100, $pct ) ) / 100;

                $out = array();

                foreach ( $rgb as $channel ) {
                        $target = $p >= 0 ? 255 : 0;
                        $out[]  = (int) round( $channel + ( $target - $channel ) * abs( $p ) );
                }

                return sprintf( '#%02x%02x%02x', ...$out );
        }

        /**
         * Returns `rgba()` from hex + alpha.
         *
         * @param string $hex   Hex color.
         * @param float  $alpha Alpha 0..1.
         */
        public static function alpha( string $hex, float $alpha ): string {
                $rgb = self::hex_to_rgb( $hex ) ?? array( 0, 0, 0 );

                return sprintf( 'rgba(%d,%d,%d,%.2f)', $rgb[0], $rgb[1], $rgb[2], max( 0.0, min( 1.0, $alpha ) ) );
        }

        /**
         * Mixes two hex colors.
         *
         * @param string $hex1 First color.
         * @param string $hex2 Second color.
         * @param float  $w1   Weight of first color 0..1.
         */
        public static function mix( string $hex1, string $hex2, float $w1 ): string {
                $a  = self::hex_to_rgb( $hex1 ) ?? array( 0, 0, 0 );
                $b  = self::hex_to_rgb( $hex2 ) ?? array( 255, 255, 255 );
                $w1 = max( 0.0, min( 1.0, $w1 ) );

                $out = array();

                for ( $i = 0; $i < 3; $i++ ) {
                        $out[] = (int) round( $a[ $i ] * $w1 + $b[ $i ] * ( 1 - $w1 ) );
                }

                return sprintf( '#%02x%02x%02x', ...$out );
        }

        /**
         * Box-shadow from a hex color.
         *
         * @param string $hex Hex color.
         */
        private static function shadow( string $hex ): string {
                $rgb = self::hex_to_rgb( $hex ) ?? array( 0, 0, 0 );

                return sprintf( '0 8px 24px rgba(%d,%d,%d,0.28)', $rgb[0], $rgb[1], $rgb[2] );
        }

        /**
         * Hex (#rgb/#rrggbb) -> array(r,g,b) or null.
         *
         * @param string $hex Input.
         * @return array<int, int>|null
         */
        public static function hex_to_rgb( string $hex ): ?array {
                $hex = ltrim( trim( $hex ), '#' );

                if ( 3 === strlen( $hex ) ) {
                        $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
                }

                if ( 6 !== strlen( $hex ) || ! ctype_xdigit( $hex ) ) {
                        return null;
                }

                return array(
                        (int) hexdec( substr( $hex, 0, 2 ) ),
                        (int) hexdec( substr( $hex, 2, 2 ) ),
                        (int) hexdec( substr( $hex, 4, 2 ) ),
                );
        }
}
