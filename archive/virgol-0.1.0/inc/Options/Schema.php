<?php
/**
 * Settings schema.
 *
 * Single source of truth for every theme setting: type, default, sanitisation
 * and the admin control metadata. Options, the admin panel, the customizer and
 * the design tokens all read from here, so a control can never exist without
 * a real effect, and an option can never be saved without validation.
 *
 * @package Virgol
 */

declare( strict_types = 1 );

namespace Virgol\Options;

defined( 'ABSPATH' ) || exit;

/**
 * Declarative schema of theme settings.
 */
final class Schema {

	/**
	 * All setting definitions keyed by option key.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function all(): array {
		$schema = array(

			/* ---------------------------------------------------------- Brand */
			'color_primary'    => array(
				'type'    => 'color',
				'default' => '#4f46e5',
				'label'   => __( 'Primary colour', 'virgol' ),
				'tab'     => 'design',
			),
			'color_accent'     => array(
				'type'    => 'color',
				'default' => '#f59e0b',
				'label'   => __( 'Accent colour', 'virgol' ),
				'tab'     => 'design',
			),
			'color_text'       => array(
				'type'    => 'color',
				'default' => '#111827',
				'label'   => __( 'Body text', 'virgol' ),
				'tab'     => 'design',
			),
			'color_muted'      => array(
				'type'    => 'color',
				'default' => '#6b7280',
				'label'   => __( 'Muted text', 'virgol' ),
				'tab'     => 'design',
			),
			'color_bg'         => array(
				'type'    => 'color',
				'default' => '#ffffff',
				'label'   => __( 'Page background', 'virgol' ),
				'tab'     => 'design',
			),
			'color_surface'    => array(
				'type'    => 'color',
				'default' => '#f9fafb',
				'label'   => __( 'Surface / cards', 'virgol' ),
				'tab'     => 'design',
			),
			'color_border'     => array(
				'type'    => 'color',
				'default' => '#e5e7eb',
				'label'   => __( 'Borders', 'virgol' ),
				'tab'     => 'design',
			),
			'color_success'    => array(
				'type'    => 'color',
				'default' => '#16a34a',
				'label'   => __( 'Success', 'virgol' ),
				'tab'     => 'design',
			),
			'color_danger'     => array(
				'type'    => 'color',
				'default' => '#dc2626',
				'label'   => __( 'Danger / sale', 'virgol' ),
				'tab'     => 'design',
			),

			/* ----------------------------------------------------- Typography */
			'font_preset'      => array(
				'type'    => 'select',
				'default' => 'persian',
				'label'   => __( 'Font system', 'virgol' ),
				'tab'     => 'typography',
				'choices' => array(
					'persian' => __( 'Persian (Vazirmatn)', 'virgol' ),
					'system'  => __( 'System UI', 'virgol' ),
					'serif'   => __( 'Editorial serif', 'virgol' ),
				),
			),
			'base_size'        => array(
				'type'    => 'number',
				'default' => 16,
				'label'   => __( 'Base font size (px)', 'virgol' ),
				'tab'     => 'typography',
				'min'     => 12,
				'max'     => 22,
			),
			'type_scale'       => array(
				'type'    => 'number',
				'default' => 1.25,
				'label'   => __( 'Type scale ratio', 'virgol' ),
				'tab'     => 'typography',
				'min'     => 1.1,
				'max'     => 1.5,
				'step'    => 0.05,
			),
			'heading_weight'   => array(
				'type'    => 'number',
				'default' => 700,
				'label'   => __( 'Heading weight', 'virgol' ),
				'tab'     => 'typography',
				'min'     => 400,
				'max'     => 900,
				'step'    => 100,
			),
			'line_height'      => array(
				'type'    => 'number',
				'default' => 1.7,
				'label'   => __( 'Body line height', 'virgol' ),
				'tab'     => 'typography',
				'min'     => 1.2,
				'max'     => 2.2,
				'step'    => 0.05,
			),

			/* --------------------------------------------------------- Layout */
			'container_width'  => array(
				'type'    => 'number',
				'default' => 1280,
				'label'   => __( 'Container width (px)', 'virgol' ),
				'tab'     => 'layout',
				'min'     => 960,
				'max'     => 1920,
				'step'    => 10,
			),
			'spacing_unit'     => array(
				'type'    => 'number',
				'default' => 4,
				'label'   => __( 'Spacing unit (px)', 'virgol' ),
				'tab'     => 'layout',
				'min'     => 3,
				'max'     => 8,
			),
			'radius_base'      => array(
				'type'    => 'number',
				'default' => 12,
				'label'   => __( 'Corner radius (px)', 'virgol' ),
				'tab'     => 'layout',
				'min'     => 0,
				'max'     => 40,
			),
			'shadow_style'     => array(
				'type'    => 'select',
				'default' => 'soft',
				'label'   => __( 'Shadow style', 'virgol' ),
				'tab'     => 'layout',
				'choices' => array(
					'flat' => __( 'Flat (no shadow)', 'virgol' ),
					'soft' => __( 'Soft', 'virgol' ),
					'deep' => __( 'Deep', 'virgol' ),
				),
			),

			/* --------------------------------------------------------- Header */
			'header_layout'    => array(
				'type'    => 'select',
				'default' => 'default',
				'label'   => __( 'Header layout', 'virgol' ),
				'tab'     => 'header',
				'choices' => array(
					'default'  => __( 'Classic: logo left, nav centre, actions right', 'virgol' ),
					'centered' => __( 'Centered logo, nav below', 'virgol' ),
					'minimal'  => __( 'Minimal: logo and actions only', 'virgol' ),
				),
			),
			'header_sticky'    => array(
				'type'    => 'checkbox',
				'default' => true,
				'label'   => __( 'Sticky header', 'virgol' ),
				'tab'     => 'header',
			),
			'header_transparent' => array(
				'type'    => 'checkbox',
				'default' => false,
				'label'   => __( 'Transparent header on the front page', 'virgol' ),
				'tab'     => 'header',
			),
			'header_search'    => array(
				'type'    => 'checkbox',
				'default' => true,
				'label'   => __( 'Show product search', 'virgol' ),
				'tab'     => 'header',
			),

			/* --------------------------------------------------------- Footer */
			'footer_layout'    => array(
				'type'    => 'select',
				'default' => 'columns-3',
				'label'   => __( 'Footer layout', 'virgol' ),
				'tab'     => 'footer',
				'choices' => array(
					'columns-4' => __( 'Four widget columns', 'virgol' ),
					'columns-3' => __( 'Three widget columns', 'virgol' ),
					'minimal'   => __( 'Minimal (menu + copyright)', 'virgol' ),
				),
			),
			'footer_text'      => array(
				'type'    => 'text',
				'default' => '',
				'label'   => __( 'Footer copyright text', 'virgol' ),
				'tab'     => 'footer',
			),

			/* ------------------------------------------------------ Shop / Woo */
			'products_per_row' => array(
				'type'    => 'number',
				'default' => 4,
				'label'   => __( 'Products per row', 'virgol' ),
				'tab'     => 'shop',
				'min'     => 2,
				'max'     => 6,
				'requirement' => 'woocommerce',
			),
			'products_per_page' => array(
				'type'    => 'number',
				'default' => 12,
				'label'   => __( 'Products per page', 'virgol' ),
				'tab'     => 'shop',
				'min'     => 4,
				'max'     => 48,
				'requirement' => 'woocommerce',
			),
			'card_layout'      => array(
				'type'    => 'select',
				'default' => 'default',
				'label'   => __( 'Product card layout', 'virgol' ),
				'tab'     => 'shop',
				'choices' => array(
					'default'  => __( 'Standard', 'virgol' ),
					'centered' => __( 'Centered content', 'virgol' ),
					'compact'  => __( 'Compact (no excerpt)', 'virgol' ),
				),
				'requirement' => 'woocommerce',
			),
			'card_hover'       => array(
				'type'    => 'select',
				'default' => 'zoom',
				'label'   => __( 'Card hover effect', 'virgol' ),
				'tab'     => 'shop',
				'choices' => array(
					'none'     => __( 'None', 'virgol' ),
					'zoom'     => __( 'Image zoom', 'virgol' ),
					'lift'     => __( 'Card lift', 'virgol' ),
					'zoom-lift' => __( 'Zoom and lift', 'virgol' ),
				),
				'requirement' => 'woocommerce',
			),
			'quick_view'       => array(
				'type'    => 'checkbox',
				'default' => true,
				'label'   => __( 'Quick view button', 'virgol' ),
				'tab'     => 'shop',
				'requirement' => 'woocommerce',
			),
			'cart_drawer'      => array(
				'type'    => 'checkbox',
				'default' => true,
				'label'   => __( 'AJAX cart drawer', 'virgol' ),
				'tab'     => 'shop',
				'requirement' => 'woocommerce',
			),
			'sticky_add_to_cart' => array(
				'type'    => 'checkbox',
				'default' => false,
				'label'   => __( 'Sticky add-to-cart bar on product pages', 'virgol' ),
				'tab'     => 'shop',
				'requirement' => 'woocommerce',
			),
			'swatches'         => array(
				'type'    => 'checkbox',
				'default' => true,
				'label'   => __( 'Variation swatches', 'virgol' ),
				'tab'     => 'shop',
				'requirement' => 'woocommerce',
			),
			'wishlist'         => array(
				'type'    => 'checkbox',
				'default' => true,
				'label'   => __( 'Wishlist', 'virgol' ),
				'tab'     => 'shop',
				'requirement' => 'woocommerce',
			),

			/* ----------------------------------------------------- Advanced */
			'preload_fonts'    => array(
				'type'    => 'checkbox',
				'default' => true,
				'label'   => __( 'Preload the primary font', 'virgol' ),
				'tab'     => 'advanced',
			),
			'disable_emoji'    => array(
				'type'    => 'checkbox',
				'default' => true,
				'label'   => __( 'Remove WordPress emoji script', 'virgol' ),
				'tab'     => 'advanced',
			),
			'custom_css'       => array(
				'type'    => 'css',
				'default' => '',
				'label'   => __( 'Additional CSS', 'virgol' ),
				'tab'     => 'advanced',
			),
		);

		/**
		 * Filter the settings schema so child themes and modules can extend it.
		 *
		 * @param array<string, array<string, mixed>> $schema Settings schema.
		 */
		return (array) apply_filters( 'virgol/options/schema', $schema );
	}

	/**
	 * Default values for every setting.
	 *
	 * @return array<string, mixed>
	 */
	public static function defaults(): array {
		$defaults = array();

		foreach ( self::all() as $key => $field ) {
			$defaults[ $key ] = $field['default'] ?? null;
		}

		return $defaults;
	}

	/**
	 * Settings grouped by admin tab, preserving schema order.
	 *
	 * @return array<string, array<string, array<string, mixed>>>
	 */
	public static function by_tab(): array {
		$tabs = array();

		foreach ( self::all() as $key => $field ) {
			$tabs[ $field['tab'] ?? 'general' ][ $key ] = $field;
		}

		return $tabs;
	}

	/**
	 * Human labels for the admin tabs.
	 *
	 * @return array<string, string>
	 */
	public static function tab_labels(): array {
		return array(
			'design'     => __( 'Brand & colours', 'virgol' ),
			'typography' => __( 'Typography', 'virgol' ),
			'layout'     => __( 'Layout', 'virgol' ),
			'header'     => __( 'Header', 'virgol' ),
			'footer'     => __( 'Footer', 'virgol' ),
			'shop'       => __( 'Shop', 'virgol' ),
			'advanced'   => __( 'Advanced', 'virgol' ),
		);
	}
}
