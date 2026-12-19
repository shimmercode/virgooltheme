<?php
/**
 * Document head and site header.
 *
 * @package Virgol
 */

defined( 'ABSPATH' ) || exit;

$virgol_container = \Virgol\Core\Bootstrap::instance()->container();
$virgol_builder   = $virgol_container->get( 'builder' );
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<link rel="profile" href="https://gmpg.org/xfn/11">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php
if ( function_exists( 'wp_body_open' ) ) {
	wp_body_open();
}
?>
<a class="vg-skip-link screen-reader-text" href="#vg-main"><?php esc_html_e( 'Skip to content', 'virgol' ); ?></a>

<?php
if ( $virgol_builder instanceof \Virgol\Builder\Builder ) {
	$virgol_builder->header();
}
?>

<main id="vg-main" class="vg-main">
