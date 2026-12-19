<?php
/**
 * VIRGOL — Footer template.
 *
 * The storefront footer (services strip, link columns, payment marks,
 * Jalali copyright) is rendered by VIRGOL_Child\Render\Chrome::footer().
 *
 * @package VIRGOL
 */

declare( strict_types = 1 );

defined( 'ABSPATH' ) || exit;

/**
 * Fires before the VIRGOL footer renders (after main content).
 */
do_action( 'virgol/before_footer' );

if ( class_exists( 'VIRGOL_Child\Render\Chrome' ) ) {
	VIRGOL_Child\Render\Chrome::footer();
}
?>
</div><!-- /#vgl-content -->
<?php wp_footer(); ?>
</body>
</html>
