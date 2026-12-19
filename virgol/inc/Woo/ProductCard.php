<?php
/**
 * Product card renderer.
 *
 * One renderer for every surface (archive overrides, Elementor widgets, shortcodes).
 * It never duplicates WooCommerce pricing or add-to-cart logic: prices come from
 * the product object, the button from WooCommerce's own loop template function.
 *
 * @package Virgol
 */

declare( strict_types = 1 );

namespace Virgol\Woo;

defined( 'ABSPATH' ) || exit;

use Virgol\Core\Compat;
use Virgol\Options\Options;

/**
 * Renders product cards.
 */
final class ProductCard {

	/**
	 * Settings.
	 *
	 * @var Options
	 */
	private Options $options;

	/**
	 * @param Options $options Settings.
	 */
	public function __construct( Options $options ) {
		$this->options = $options;
	}

	/**
	 * Render a card.
	 *
	 * @param mixed                $product Product or product id.
	 * @param array<string, mixed> $args    Rendering options: show_rating, show_excerpt, show_actions, image_size.
	 */
	public function render( $product, array $args = array() ): string {
		if ( ! Compat::has_woocommerce() ) {
			return '';
		}

		if ( is_numeric( $product ) && function_exists( 'wc_get_product' ) ) {
			$product = wc_get_product( (int) $product );
		}

		if ( ! is_object( $product ) || ! method_exists( $product, 'get_id' ) ) {
			return '';
		}

		$args = wp_parse_args(
			$args,
			array(
				'show_rating'  => true,
				'show_excerpt' => 'compact' !== $this->options->get( 'card_layout' ),
				'show_actions' => true,
				'image_size'   => 'virgol-card',
				'quick_view'   => $this->options->flag( 'quick_view' ),
			)
		);

		$id       = (int) $product->get_id();
		$link     = get_permalink( $id );
		$title    = $product->get_name();
		$excerpt  = $args['show_excerpt'] ? $product->get_short_description() : '';
		$layout   = (string) $this->options->get( 'card_layout' );
		$hover    = (string) $this->options->get( 'card_hover' );

		$classes = array(
			'vg-product-card',
			'vg-product-card--' . sanitize_html_class( $layout ),
			'vg-product-card--hover-' . sanitize_html_class( $hover ),
		);

		if ( $product->is_on_sale() ) {
			$classes[] = 'is-on-sale';
		}

		if ( ! $product->is_in_stock() ) {
			$classes[] = 'is-out-of-stock';
		}

		ob_start();
		?>
		<div class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>" data-product-id="<?php echo esc_attr( (string) $id ); ?>">
			<div class="vg-product-card__media">
				<a class="vg-product-card__image-link" href="<?php echo esc_url( $link ); ?>">
					<?php echo $product->get_image( (string) $args['image_size'], array( 'loading' => 'lazy' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WooCommerce image markup. ?>
				</a>

				<div class="vg-product-card__badges">
					<?php if ( $product->is_on_sale() ) : ?>
						<span class="vg-badge vg-badge--sale"><?php esc_html_e( 'Sale', 'virgol' ); ?></span>
					<?php endif; ?>

					<?php if ( ! $product->is_in_stock() ) : ?>
						<span class="vg-badge vg-badge--out"><?php esc_html_e( 'Sold out', 'virgol' ); ?></span>
					<?php endif; ?>
				</div>

				<?php if ( $args['show_actions'] ) : ?>
					<div class="vg-product-card__actions">
						<?php if ( $args['quick_view'] ) : ?>
							<button
								type="button"
								class="vg-icon-btn vg-quick-view"
								data-vg-quick-view="<?php echo esc_attr( (string) $id ); ?>"
								aria-label="<?php echo esc_attr( sprintf( /* translators: %s: product name. */ __( 'Quick view: %s', 'virgol' ), $title ) ); ?>"
							>
								<?php echo \Virgol\Builder\Elements::icon( 'search' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>
							</button>
						<?php endif; ?>

						<?php if ( $this->options->flag( 'wishlist' ) ) : ?>
							<button
								type="button"
								class="vg-icon-btn vg-add-wishlist"
								data-vg-wishlist="<?php echo esc_attr( (string) $id ); ?>"
								aria-label="<?php echo esc_attr( sprintf( /* translators: %s: product name. */ __( 'Add to wishlist: %s', 'virgol' ), $title ) ); ?>"
							>
								<?php echo \Virgol\Builder\Elements::icon( 'heart' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>
							</button>
						<?php endif; ?>
					</div>
				<?php endif; ?>
			</div>

			<div class="vg-product-card__body">
				<?php if ( $args['show_rating'] && function_exists( 'wc_get_rating_html' ) ) : ?>
					<div class="vg-product-card__rating">
						<?php echo wp_kses_post( wc_get_rating_html( $product->get_average_rating() ) ); ?>
					</div>
				<?php endif; ?>

				<h3 class="vg-product-card__title">
					<a href="<?php echo esc_url( $link ); ?>"><?php echo esc_html( $title ); ?></a>
				</h3>

				<?php if ( $excerpt ) : ?>
					<div class="vg-product-card__excerpt"><?php echo wp_kses_post( wpautop( $excerpt ) ); ?></div>
				<?php endif; ?>

				<div class="vg-product-card__price">
					<?php echo wp_kses_post( $product->get_price_html() ); ?>
				</div>

				<?php echo $this->swatches( $product ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in method. ?>

				<?php if ( $args['show_actions'] ) : ?>
					<div class="vg-product-card__buy">
						<?php
						/*
						 * Use WooCommerce's own loop add-to-cart template so variation
						 * forms, AJAX behaviour and stock rules stay identical to core.
						 */
						if ( $this->options->flag( 'swatches' ) && $product->is_type( 'variable' ) ) {
							printf(
								'<a href="%s" class="button vg-btn vg-btn--outline">%s</a>',
								esc_url( $link ),
								esc_html__( 'Choose options', 'virgol' )
							);
						} else {
							echo $this->add_to_cart_button( $product ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WooCommerce markup.
						}
						?>
					</div>
				<?php endif; ?>
			</div>
		</div>
		<?php

		return (string) ob_get_clean();
	}

	/**
	 * Print a card.
	 *
	 * @param mixed                $product Product.
	 * @param array<string, mixed> $args    Options.
	 */
	public function the_card( $product, array $args = array() ): void {
		echo $this->render( $product, $args ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- assembled from escaped parts.
	}

	/**
	 * WooCommerce add-to-cart button markup for a single product loop.
	 *
	 * @param object $product Product.
	 */
	private function add_to_cart_button( $product ): string {
		if ( ! function_exists( 'woocommerce_template_loop_add_to_cart' ) ) {
			return '';
		}

		$GLOBALS['product'] = $product; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- WooCommerce loop template contract.

		ob_start();
		woocommerce_template_loop_add_to_cart();

		return (string) ob_get_clean();
	}

	/**
	 * Attribute swatch dots for variable products.
	 *
	 * Colours come from term meta `virgol_color`; when absent the dot is neutral.
	 * No attribute data is duplicated — terms are read from WooCommerce.
	 *
	 * @param object $product Product.
	 */
	private function swatches( $product ): string {
		if ( ! $this->options->flag( 'swatches' ) || ! $product->is_type( 'variable' ) ) {
			return '';
		}

		$attributes = $product->get_variation_attributes();
		$shown      = 0;
		$markup     = '';

		foreach ( $attributes as $attribute_name => $options ) {
			$taxonomy = str_replace( 'attribute_', '', $attribute_name );

			if ( ! taxonomy_exists( $taxonomy ) ) {
				continue;
			}

			foreach ( (array) $options as $slug ) {
				if ( $shown >= 5 ) {
					break;
				}

				$term = get_term_by( 'slug', $slug, $taxonomy );

				if ( ! $term || is_wp_error( $term ) ) {
					continue;
				}

				$color = get_term_meta( $term->term_id, 'virgol_color', true );
				$style = $color ? 'background-color:' . sanitize_hex_color( (string) $color ) . ';' : '';

				$markup .= sprintf(
					'<span class="vg-swatch" style="%1$s" title="%2$s"><span class="screen-reader-text">%2$s</span></span>',
					esc_attr( $style ),
					esc_attr( $term->name )
				);

				++$shown;
			}
		}

		return '' === $markup ? '' : '<div class="vg-product-card__swatches">' . $markup . '</div>';
	}
}
