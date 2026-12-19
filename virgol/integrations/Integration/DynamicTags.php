<?php
/**
 * VIRGOL Elementor - Dynamic tags (VGL-044).
 *
 * Single tag class exposing product data for dynamic fields: current price,
 * sale percent, stock status. Registered through the official
 * `elementor/dynamic_tags/register_tags` hook.
 *
 * @package VIRGOL\Elementor\Integration
 */

declare( strict_types = 1 );

namespace VIRGOL\Elementor\Integration;

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( '\Elementor\Core\DynamicTags\Tag' ) ) {
	return; // Elementor absent.
}

/**
 * Product dynamic tag.
 */
final class DynamicTags extends \Elementor\Core\DynamicTags\Tag {

	/**
	 * {@inheritDoc}
	 */
	public function get_name(): string {
		return 'virgol-product-data';
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_title(): string {
		return __( 'VIRGOL product data', 'virgol-elementor' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_group(): string {
		return 'post';
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_categories(): array {
		return array( \Elementor\Modules\DynamicTags\Module::TEXT_CATEGORY );
	}

	/**
	 * {@inheritDoc}
	 */
	protected function register_controls(): void {
		$this->add_control(
			'field',
			array(
				'label'   => __( 'Field', 'virgol-elementor' ),
				'type'    => 'select',
				'options' => array(
					'price'        => __( 'Price', 'virgol-elementor' ),
					'sale_percent' => __( 'Sale percent', 'virgol-elementor' ),
					'stock'        => __( 'Stock status', 'virgol-elementor' ),
					'sku'          => __( 'SKU', 'virgol-elementor' ),
				),
			)
		);
	}

	/**
	 * {@inheritDoc}
	 */
	public function render(): void {
		$field   = (string) ( $this->get_settings_for_display()['field'] ?? 'price' );
		$product = function_exists( 'wc_get_product' ) && get_the_ID() ? wc_get_product( (int) get_the_ID() ) : null;

		if ( null === $product ) {
			return;
		}

		switch ( $field ) {
			case 'sale_percent':
				if ( method_exists( $product, 'is_on_sale' ) && $product->is_on_sale() ) {
					$regular = (float) $product->get_regular_price();
					$sale    = (float) $product->get_sale_price();

					if ( $regular > 0 && $sale > 0 && $sale < $regular ) {
						echo esc_html( virgol_fa_number( (string) round( ( $regular - $sale ) / $regular * 100 ) ) . '٪' );
					}
				}
				break;

			case 'stock':
				$in_stock = method_exists( $product, 'is_in_stock' ) ? (bool) $product->is_in_stock() : true;
				echo $in_stock ? esc_html__( 'موجود', 'virgol-elementor' ) : esc_html__( 'ناموجود', 'virgol-elementor' );
				break;

			case 'sku':
				echo esc_html( (string) ( method_exists( $product, 'get_sku' ) ? $product->get_sku() : '' ) );
				break;

			default:
				echo wp_kses_post( (string) $product->get_price_html() );
		}
	}

	/**
	 * Exposes conditional rendering data for Elementor conditions (VGL-044):
	 * a simple map other widgets can query.
	 *
	 * @return array<string, bool>
	 */
	public static function conditional_flags(): array {
		return array(
			'is_woocommerce' => function_exists( 'WC' ),
			'is_product'     => function_exists( 'is_product' ) ? is_product() : false,
			'is_shop'        => function_exists( 'is_shop' ) ? is_shop() : false,
		);
	}
}
