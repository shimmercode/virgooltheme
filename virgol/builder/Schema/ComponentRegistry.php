<?php
/**
 * VIRGOL Visual Builder - Component registry.
 *
 * The single source of truth for every builder component: schema (settings
 * controls), defaults, allowed children and the server-side render callback.
 * Product/shop/header components from later phases register here too.
 *
 * @package VIRGOL\VisualBuilder\Schema
 */

declare( strict_types = 1 );

namespace VIRGOL\VisualBuilder\Schema;

defined( 'ABSPATH' ) || exit;

/**
 * Registry of builder components.
 */
final class ComponentRegistry {

        /**
         * Container components (accept children).
         */
        public const KIND_CONTAINER = 'container';

        /**
         * Leaf components (no children).
         */
        public const KIND_LEAF = 'leaf';

        /**
         * Components keyed by type.
         *
         * @var array<string, array<string, mixed>>
         */
        private array $components = array();

        /**
         * Constructor.
         */
        public function __construct() {
                // Base components register explicitly through boot_base() so
                // downstream listeners (product card, shop, header) attach first.
        }

        /**
         * Registers a component definition.
         *
         * $def keys: type, label, icon, kind, category, allowed_children,
         *            controls (schema), defaults, render (callable), render_css.
         *
         * @param array<string, mixed> $def Component definition.
         */
        public function register( array $def ): void {
                $type = (string) ( $def['type'] ?? '' );

                if ( '' === $type ) {
                        throw new \InvalidArgumentException( 'VIRGOL builder: component requires a "type".' );
                }

                $def['kind']    = self::KIND_CONTAINER === ( $def['kind'] ?? '' ) ? self::KIND_CONTAINER : self::KIND_LEAF;
                $def['controls'] = is_array( $def['controls'] ?? null ) ? $def['controls'] : array();
                $def['defaults'] = is_array( $def['defaults'] ?? null ) ? $def['defaults'] : array();

                $this->components[ $type ] = $def;

                /**
                 * Fires after a component registers.
                 *
                 * @param array<string, mixed> $def Component definition.
                 */
                do_action( 'virgol/builder/component_registered', $def );
        }

        /**
         * One component.
         *
         * @param string $type Component type.
         */
        public function get( string $type ): ?array {
                return $this->components[ $type ] ?? null;
        }

        /**
         * Whether a type exists.
         *
         * @param string $type Component type.
         */
        public function has( string $type ): bool {
                return isset( $this->components[ $type ] );
        }

        /**
         * All components.
         *
         * @return array<string, array<string, mixed>>
         */
        public function all(): array {
                return $this->components;
        }

        /**
         * REST-serializable component catalog (render callbacks stripped).
         *
         * @return array<int, array<string, mixed>>
         */
        public function catalog(): array {
                $out = array();

                foreach ( $this->components as $type => $def ) {
                        $out[] = array(
                                'type'             => $type,
                                'label'            => (string) ( $def['label'] ?? $type ),
                                'icon'             => (string) ( $def['icon'] ?? 'block' ),
                                'kind'             => (string) $def['kind'],
                                'category'         => (string) ( $def['category'] ?? 'general' ),
                                'allowed_children' => array_values( (array) ( $def['allowed_children'] ?? array() ) ),
                                // Contract fix (Release 1.2.1): controls are stored
                                // keyed by control id (associative). REST must emit a
                                // sequential LIST with `key` embedded, otherwise the
                                // editor receives a JSON object and .forEach() fatals
                                // on insert (documented editor regression).
                                'controls'         => $this->serialize_controls( (array) ( $def['controls'] ?? array() ) ),
                                'defaults'         => (array) $def['defaults'],
                        );
                }

                return $out;
        }

        /**
         * Normalizes a control map into the editor contract:
         * sequential list of control definitions with their `key` embedded.
         *
         * @param array<string, array<string, mixed>> $controls Keyed controls.
         * @return array<int, array<string, mixed>>
         */
        private function serialize_controls( array $controls ): array {
                $out = array();

                foreach ( $controls as $key => $control ) {
                        if ( ! is_array( $control ) ) {
                                continue;
                        }

                        $control['key'] = (string) $key;
                        $out[]          = $control;
                }

                return $out;
        }

        /**
         * Public boot: registers the base component set, then lets every
         * downstream package extend the library through the register action.
         */
        public function boot(): void {
                $this->register_base();

                /**
                 * Fires after the base components registered - later phases (product
                 * card, shop, single product, header/footer) hook here.
                 */
                do_action( 'virgol/builder/register_components', $this );
        }

        /**
         * Registers the base component set (layout + content).
         */
        private function register_base(): void {
                $container_controls = array(
                        'background_color' => array( 'label' => 'رنگ پس‌زمینه', 'type' => 'color', 'default' => '' ),
                        'padding'          => array( 'label' => 'فاصله داخلی (px)', 'type' => 'number', 'default' => 24, 'min' => 0, 'max' => 120 ),
                        'margin_bottom'    => array( 'label' => 'فاصله از پایین (px)', 'type' => 'number', 'default' => 0, 'min' => 0, 'max' => 120 ),
                        'radius'           => array( 'label' => 'گردی گوشه‌ها (px)', 'type' => 'number', 'default' => 12, 'min' => 0, 'max' => 40 ),
                        'container_width'  => array( 'label' => 'عرض محتوا', 'type' => 'select', 'default' => 'boxed', 'options' => array( 'boxed' => 'در باکس', 'full' => 'تمام‌عرض' ) ),
                        'hide_mobile'      => array( 'label' => 'مخفی در موبایل', 'type' => 'toggle', 'default' => false ),
                        'hide_desktop'     => array( 'label' => 'مخفی در دسکتاپ', 'type' => 'toggle', 'default' => false ),
                );

                // Section (top-level container).
                $this->register(
                        array(
                                'type'             => 'section',
                                'label'            => 'سکشن',
                                'icon'             => 'section',
                                'kind'             => self::KIND_CONTAINER,
                                'category'         => 'layout',
                                'allowed_children' => array( 'columns', 'heading', 'text', 'button', 'image', 'spacer', 'divider', 'shortcode', 'product-grid', 'product-card', 'shop-grid', 'category-banner', 'shop-filters', 'countdown' ),
                                'controls'         => $container_controls,
                                'defaults'         => array( 'padding' => 24, 'radius' => 12 ),
                                'render'           => static function ( array $node, string $children_html ): string {
                                        // FQN required: this class lives in the Schema
                                        // namespace; an unqualified Renderer:: here
                                        // would resolve to Schema\Renderer (missing)
                                        // and every container render would throw.
                                        return \VIRGOL\VisualBuilder\Render\Renderer::render_container( 'section', $node['settings'] ?? array(), $children_html );
                                },
                        )
                );

                // Columns row (1-4 columns).
                $this->register(
                        array(
                                'type'             => 'columns',
                                'label'            => 'ستون‌ها',
                                'icon'             => 'columns',
                                'kind'             => self::KIND_CONTAINER,
                                'category'         => 'layout',
                                'allowed_children' => array( 'column' ),
                                'controls'         => array(
                                        'count'    => array( 'label' => 'تعداد ستون', 'type' => 'select', 'default' => '2', 'options' => array( '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴' ) ),
                                        'gap'      => array( 'label' => 'فاصله ستون‌ها (px)', 'type' => 'number', 'default' => 20, 'min' => 0, 'max' => 80 ),
                                        'stack_mobile' => array( 'label' => 'چیدمان عمودی در موبایل', 'type' => 'toggle', 'default' => true ),
                                ),
                                'defaults'         => array( 'count' => '2', 'gap' => 20 ),
                                'render'           => static function ( array $node, string $children_html ): string {
                                        $s         = $node['settings'] ?? array();
                                        $count     = max( 1, min( 4, (int) ( $s['count'] ?? 2 ) ) );
                                        $gap       = max( 0, min( 80, (int) ( $s['gap'] ?? 20 ) ) );
                                        $stack     = ! empty( $s['stack_mobile'] ) ? ' virgol-columns--stack' : '';
                                        $classes   = sprintf( 'virgol-columns virgol-columns--%d%s', $count, $stack );
                                        $style     = sprintf( 'gap:%dpx;', $gap );

                                        return sprintf(
                                                '<div class="%1$s" style="%2$s">%3$s</div>',
                                                esc_attr( $classes ),
                                                esc_attr( $style ),
                                                $children_html
                                        );
                                },
                        )
                );

                // Single column inside a row.
                $this->register(
                        array(
                                'type'             => 'column',
                                'label'            => 'ستون',
                                'icon'             => 'column',
                                'kind'             => self::KIND_CONTAINER,
                                'category'         => 'layout',
                                'allowed_children' => array( 'heading', 'text', 'button', 'image', 'spacer', 'divider', 'shortcode', 'product-grid', 'product-card', 'shop-grid', 'category-banner', 'shop-filters', 'countdown' ),
                                'controls'         => array(
                                        'span'       => array( 'label' => 'عرض نسبی', 'type' => 'select', 'default' => 'equal', 'options' => array( 'equal' => 'هم‌عرض', '1' => '۱ واحد', '2' => '۲ واحد', '3' => '۳ واحد' ) ),
                                        'align'      => array( 'label' => 'تراز عمودی', 'type' => 'select', 'default' => 'stretch', 'options' => array( 'stretch' => 'کشیده', 'start' => 'بالا', 'center' => 'وسط' ) ),
                                ),
                                'defaults'         => array(),
                                'render'           => static function ( array $node, string $children_html ): string {
                                        $s   = $node['settings'] ?? array();
                                        $cls = 'virgol-column';

                                        if ( isset( $s['span'] ) && is_numeric( (string) $s['span'] ) ) {
                                                $cls .= ' virgol-column--span-' . (int) $s['span'];
                                        }

                                        if ( 'center' === ( $s['align'] ?? '' ) ) {
                                                $cls .= ' virgol-column--center';
                                        }

                                        return sprintf( '<div class="%s">%s</div>', esc_attr( $cls ), $children_html );
                                },
                        )
                );

                // Heading.
                $this->register(
                        array(
                                'type'     => 'heading',
                                'label'    => 'عنوان',
                                'icon'     => 'heading',
                                'category' => 'content',
                                'controls' => array(
                                        'text'  => array( 'label' => 'متن عنوان', 'type' => 'text', 'default' => 'عنوان بخش' ),
                                        'tag'   => array( 'label' => 'سطح', 'type' => 'select', 'default' => 'h2', 'options' => array( 'h1' => 'H1', 'h2' => 'H2', 'h3' => 'H3', 'h4' => 'H4' ) ),
                                        'align' => array( 'label' => 'تراز افقی', 'type' => 'select', 'default' => 'start', 'options' => array( 'start' => 'راست', 'center' => 'وسط', 'end' => 'چپ' ) ),
                                        'color' => array( 'label' => 'رنگ', 'type' => 'color', 'default' => '' ),
                                        'size'  => array( 'label' => 'اندازه (px)', 'type' => 'number', 'default' => 0, 'min' => 0, 'max' => 80 ),
                                        'link'  => array( 'label' => 'لینک (اختیاری)', 'type' => 'text', 'default' => '' ),
                                ),
                                'defaults' => array(),
                                'render'   => static function ( array $node ): string {
                                        $s = $node['settings'] ?? array();
                                        $tag = isset( $s['tag'] ) && in_array( $s['tag'], array( 'h1', 'h2', 'h3', 'h4' ), true ) ? (string) $s['tag'] : 'h2';
                                        $align = isset( $s['align'] ) && in_array( $s['align'], array( 'start', 'center', 'end' ), true ) ? (string) $s['align'] : 'start';
                                        $cls = 'virgol-heading virgol-align-' . esc_attr( $align );
                                        $style = '';

                                        if ( ! empty( $s['color'] ) ) {
                                                $style .= 'color:' . esc_attr( $s['color'] ) . ';';
                                        }

                                        if ( ! empty( $s['size'] ) ) {
                                                $style .= 'font-size:' . (int) $s['size'] . 'px;';
                                        }

                                        $text = (string) ( $s['text'] ?? '' );
                                        $link = (string) ( $s['link'] ?? '' );

                                        if ( '' !== $link ) {
                                                $text = sprintf( '<a href="%s">%s</a>', esc_url( $link ), esc_html( $text ) );
                                        } else {
                                                $text = esc_html( $text );
                                        }

                                        return sprintf(
                                                '<%1$s class="%2$s" style="%3$s">%4$s</%1$s>',
                                                $tag,
                                                esc_attr( $cls ),
                                                esc_attr( $style ),
                                                $text // Safe: esc_html/esc_url applied above.
                                        );
                                },
                        )
                );

                // Rich text paragraph.
                $this->register(
                        array(
                                'type'     => 'text',
                                'label'    => 'متن',
                                'icon'     => 'text',
                                'category' => 'content',
                                'controls' => array(
                                        'content' => array( 'label' => 'محتوا', 'type' => 'textarea', 'default' => '' ),
                                        'align'   => array( 'label' => 'تراز افقی', 'type' => 'select', 'default' => 'start', 'options' => array( 'start' => 'راست', 'center' => 'وسط', 'end' => 'چپ' ) ),
                                        'color'   => array( 'label' => 'رنگ', 'type' => 'color', 'default' => '' ),
                                ),
                                'defaults' => array(),
                                'render'   => static function ( array $node ): string {
                                        $s = $node['settings'] ?? array();
                                        $cls = 'virgol-text virgol-align-' . esc_attr( $s['align'] ?? 'start' );
                                        $style = ! empty( $s['color'] ) ? 'color:' . esc_attr( $s['color'] ) . ';' : '';
                                        $content = wp_kses_post( (string) ( $s['content'] ?? '' ) );

                                        return sprintf(
                                                '<div class="%1$s" style="%2$s"><p>%3$s</p></div>',
                                                esc_attr( $cls ),
                                                esc_attr( $style ),
                                                wpautop( $content )
                                        );
                                },
                        )
                );

                // Button.
                $this->register(
                        array(
                                'type'     => 'button',
                                'label'    => 'دکمه',
                                'icon'     => 'button',
                                'category' => 'content',
                                'controls' => array(
                                        'label'  => array( 'label' => 'متن دکمه', 'type' => 'text', 'default' => 'مشاهده بیشتر' ),
                                        'link'   => array( 'label' => 'لینک', 'type' => 'text', 'default' => '' ),
                                        'style'  => array( 'label' => 'استایل', 'type' => 'select', 'default' => 'primary', 'options' => array( 'primary' => 'اصلی', 'outline' => 'خط‌دار', 'ghost' => 'ملایم' ) ),
                                        'align'  => array( 'label' => 'تراز افقی', 'type' => 'select', 'default' => 'start', 'options' => array( 'start' => 'راست', 'center' => 'وسط', 'end' => 'چپ' ) ),
                                ),
                                'defaults' => array(),
                                'render'   => static function ( array $node ): string {
                                        $s = $node['settings'] ?? array();
                                        $style = in_array( $s['style'] ?? 'primary', array( 'primary', 'outline', 'ghost' ), true ) ? $s['style'] : 'primary';
                                        $cls = sprintf( 'virgol-btn virgol-btn--%s virgol-align-%s', $style, esc_attr( $s['align'] ?? 'start' ) );

                                        return sprintf(
                                                '<div class="virgol-btn-wrap" data-align="%1$s"><a class="%2$s" href="%3$s">%4$s</a></div>',
                                                esc_attr( $s['align'] ?? 'start' ),
                                                esc_attr( $cls ),
                                                esc_url( (string) ( $s['link'] ?? '#' ) ),
                                                esc_html( (string) ( $s['label'] ?? '' ) )
                                        );
                                },
                        )
                );

                // Image.
                $this->register(
                        array(
                                'type'     => 'image',
                                'label'    => 'تصویر',
                                'icon'     => 'image',
                                'category' => 'content',
                                'controls' => array(
                                        'attachment_id' => array( 'label' => 'شناسه تصویر', 'type' => 'number', 'default' => 0, 'min' => 0, 'max' => 999999 ),
                                        'alt'           => array( 'label' => 'متن جایگزین', 'type' => 'text', 'default' => '' ),
                                        'link'          => array( 'label' => 'لینک تصویر', 'type' => 'text', 'default' => '' ),
                                        'radius'        => array( 'label' => 'گردی گوشه‌ها (px)', 'type' => 'number', 'default' => 12, 'min' => 0, 'max' => 40 ),
                                ),
                                'defaults' => array(),
                                'render'   => static function ( array $node ): string {
                                        $s   = $node['settings'] ?? array();
                                        $att = (int) ( $s['attachment_id'] ?? 0 );

                                        if ( $att < 1 ) {
                                                return '';
                                        }

                                        $src = wp_get_attachment_image_url( $att, 'large' );

                                        if ( ! $src ) {
                                                return '';
                                        }

                                        $img = sprintf(
                                                '<img src="%s" alt="%s" loading="lazy" style="border-radius:%dpx;max-width:100%%;height:auto;" />',
                                                esc_url( (string) $src ),
                                                esc_attr( (string) ( $s['alt'] ?? '' ) ),
                                                max( 0, min( 40, (int) ( $s['radius'] ?? 12 ) ) )
                                        );

                                        $link = (string) ( $s['link'] ?? '' );

                                        if ( '' !== $link ) {
                                                $img = sprintf( '<a href="%s">%s</a>', esc_url( $link ), $img );
                                        }

                                        return '<figure class="virgol-image">' . $img . '</figure>';
                                },
                        )
                );

                // Spacer.
                $this->register(
                        array(
                                'type'     => 'spacer',
                                'label'    => 'فاصله‌دهنده',
                                'icon'     => 'spacer',
                                'category' => 'layout',
                                'controls' => array(
                                        'height' => array( 'label' => 'ارتفاع (px)', 'type' => 'number', 'default' => 32, 'min' => 4, 'max' => 240 ),
                                ),
                                'defaults' => array( 'height' => 32 ),
                                'render'   => static function ( array $node ): string {
                                        $h = max( 4, min( 240, (int) ( ( $node['settings'] ?? array() )['height'] ?? 32 ) ) );

                                        return sprintf( '<div class="virgol-spacer" style="height:%dpx" aria-hidden="true"></div>', $h );
                                },
                        )
                );

                // Divider.
                $this->register(
                        array(
                                'type'     => 'divider',
                                'label'    => 'خط جداکننده',
                                'icon'     => 'divider',
                                'category' => 'layout',
                                'controls' => array(
                                        'color' => array( 'label' => 'رنگ', 'type' => 'color', 'default' => '' ),
                                        'style' => array( 'label' => 'استایل', 'type' => 'select', 'default' => 'solid', 'options' => array( 'solid' => 'تک‌خط', 'dashed' => 'خط‌چین' ) ),
                                ),
                                'defaults' => array(),
                                'render'   => static function ( array $node ): string {
                                        $s = $node['settings'] ?? array();
                                        $style = sprintf(
                                                'border-top:1px %2$s %1$s;',
                                                ! empty( $s['color'] ) ? esc_attr( $s['color'] ) : 'var(--vgl-color-border, #e5e7eb)',
                                                'dashed' === ( $s['style'] ?? '' ) ? 'dashed' : 'solid'
                                        );

                                        return sprintf( '<hr class="virgol-divider" style="%s" />', esc_attr( $style ) );
                                },
                        )
                );

                // Shortcode widget.
                $this->register(
                        array(
                                'type'     => 'shortcode',
                                'label'    => 'شورت‌کد',
                                'icon'     => 'code',
                                'category' => 'general',
                                'controls' => array(
                                        'code' => array( 'label' => 'شورت‌کد', 'type' => 'textarea', 'default' => '' ),
                                ),
                                'defaults' => array(),
                                'render'   => static function ( array $node ): string {
                                        $code = (string) ( ( $node['settings'] ?? array() )['code'] ?? '' );

                                        if ( '' === $code ) {
                                                return '';
                                        }

                                        // Shortcodes are filtered to registered tags only via do_shortcode.
                                        return '<div class="virgol-shortcode-widget">' . do_shortcode( $code ) . '</div>';
                                },
                        )
                );
        }
}