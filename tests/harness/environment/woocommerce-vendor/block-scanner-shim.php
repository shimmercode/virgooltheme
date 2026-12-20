<?php
/**
 * Stand-in for the `automattic/block-scanner` Composer package.
 *
 * WooCommerce's release build bundles the package; the GitHub source tag does not, yet
 * three storefront code paths (classic-shortcode cart/checkout detection, local pickup
 * text, express-payment attributes) instantiate it while rendering. This implementation
 * walks the block delimiters in post content for real — it is a parser, not a no-op —
 * and exposes exactly the four public methods WooCommerce calls.
 */

namespace Automattic;

defined( 'ABSPATH' ) || exit;

if ( class_exists( 'Automattic\\Block_Scanner', false ) ) {
	return;
}

/**
 * Scans block-comment delimiters in post content.
 */
final class Block_Scanner {

	/** @var string */
	private $content;

	/** @var array<int, array{offset:int, name:string, is_closer:bool, attributes:?string}> */
	private $delimiters = array();

	/** @var int */
	private $index = -1;

	/**
	 * Builds a scanner for the given content.
	 *
	 * @param string $content Post content.
	 * @return Block_Scanner|null
	 */
	public static function create( $content ) {
		if ( ! is_string( $content ) || '' === $content ) {
			return null;
		}

		$scanner = new self();
		$scanner->content = $content;

		if ( preg_match_all( '/<!--\s*(\/)?wp:([a-z0-9-]+(?:\/[a-z0-9-]+)?)\s*(\{.*?\})?\s*(\/)?-->/s', $content, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE ) ) {
			foreach ( $matches as $match ) {
				$scanner->delimiters[] = array(
					'offset'     => (int) $match[0][1],
					'name'       => (string) $match[2][0],
					'is_closer'  => '' !== (string) $match[1][0],
					'attributes' => isset( $match[3] ) && '' !== (string) $match[3][0] ? (string) $match[3][0] : null,
				);
			}
		}

		return $scanner;
	}

	/**
	 * Advances to the next delimiter.
	 *
	 * @return bool Whether another delimiter exists.
	 */
	public function next_delimiter() {
		++$this->index;

		return isset( $this->delimiters[ $this->index ] );
	}

	/**
	 * Whether the current delimiter opens the given block.
	 *
	 * @param string $block_name Block name, e.g. "woocommerce/cart".
	 * @return bool
	 */
	public function opens_block( $block_name ) {
		if ( ! isset( $this->delimiters[ $this->index ] ) ) {
			return false;
		}

		$current = $this->delimiters[ $this->index ];

		return ! $current['is_closer'] && $current['name'] === (string) $block_name;
	}

	/**
	 * Parses the current delimiter's attributes.
	 *
	 * @return array<string, mixed>
	 */
	public function allocate_and_return_parsed_attributes() {
		if ( ! isset( $this->delimiters[ $this->index ] ) ) {
			return array();
		}

		$raw = $this->delimiters[ $this->index ]['attributes'];

		if ( null === $raw ) {
			return array();
		}

		$parsed = json_decode( $raw, true );

		return is_array( $parsed ) ? $parsed : array();
	}
}
