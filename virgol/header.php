<?php
/**
 * VIRGOL — Header template.
 *
 * The storefront chrome (announcement bar, logo, live search, account /
 * wishlist / cart, mega menu, mobile drawer) is rendered by the unified
 * chrome engine: VIRGOL_Child\Render\Chrome::header().
 *
 * @package VIRGOL
 */

declare( strict_types = 1 );

defined( 'ABSPATH' ) || exit;
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>" />
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover" />
<meta name="theme-color" content="#0f5ef7" />
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="vgl-skip-link" href="#vgl-content"><?php esc_html_e( 'پرش به محتوا', 'virgol' ); ?></a>
<?php

if ( class_exists( 'VIRGOL_Child\Render\Chrome' ) ) {
	VIRGOL_Child\Render\Chrome::header();
} else {
	echo '<header class="vgl-chrome vgl-chrome--fallback"><div class="vgl-container"><a href="' . esc_url( home_url( '/' ) ) . '">' . esc_html( get_bloginfo( 'name' ) ) . '</a></div></header>';
}

/**
 * Fires after the VIRGOL header renders (before main content).
 */
do_action( 'virgol/after_header' );
