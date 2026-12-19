<?php
/**
 * VIRGOL Core - Product card template contract.
 *
 * @package VIRGOL\Core\Contracts
 */

declare( strict_types = 1 );

namespace VIRGOL\Core\Contracts;

defined( 'ABSPATH' ) || exit;

/**
 * Contract shared between the Visual Builder (authoring side) and every
 * renderer (Child theme loop, Elementor widget, AJAX grid). The builder
 * persists a control schema; renderers consume it - no hard-coded cards.
 */
interface ProductCardTemplateInterface {

	/**
	 * Template post id (CPT `virgol_template`).
	 */
	public function id(): int;

	/**
	 * Builder type: product-card|single-product|shop|category|header|mega-menu.
	 */
	public function type(): string;

	/**
	 * Flattened control values from the Visual Builder.
	 *
	 * @return array<string,mixed>
	 */
	public function schema(): array;

	/**
	 * Display conditions (products, categories, users, devices...).
	 *
	 * @return array<string,mixed>
	 */
	public function conditions(): array;

	/**
	 * Renders the final markup for a render context.
	 *
	 * @param array<string,mixed> $context Current product/post/request context.
	 */
	public function render( array $context = [] ): string;
}
