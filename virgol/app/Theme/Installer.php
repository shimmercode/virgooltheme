<?php
/**
 * VIRGOL — Theme installer.
 *
 * Runs on theme activation (`after_switch_theme`). Executes pending
 * database migrations, seeds default settings, creates the storefront
 * pages that VIRGOL needs and records an installation marker. Fully
 * idempotent: activating twice never duplicates data and never touches
 * existing customer content.
 *
 * @package VIRGOL\Core\Theme
 */

declare( strict_types = 1 );

namespace VIRGOL\Core\Theme;

use VIRGOL\Core\Permissions\PermissionManager;

defined( 'ABSPATH' ) || exit;

/**
 * Theme installer.
 */
final class Installer {

	/**
	 * Installation marker option.
	 */
	public const MARKER = 'virgol_theme_installed';

	/**
	 * Page registry: option-name → page data (idempotent create).
	 *
	 * @var array<string, array{title:string, slug:string, content:string}>
	 */
	private const PAGES = array(
		'virgol_page_home'    => array(
			'title'    => 'خانه',
			'slug'     => 'home',
			'content'  => '<!-- virgol:front-page -->',
		),
		'virgol_page_about'   => array(
			'title'    => 'درباره ما',
			'slug'     => 'about',
			'content'  => '<h2>درباره فروشگاه</h2><p>این صفحه به‌وسیله قالب ویروگل ایجاد شده است و می‌توانید متن آن را ویرایش کنید.</p>',
		),
		'virgol_page_contact' => array(
			'title'    => 'تماس با ما',
			'slug'     => 'contact',
			'content'  => '<h2>تماس با ما</h2><p>راه‌های ارتباط با پشتیبانی فروشگاه را اینجا قرار دهید.</p>',
		),
		'virgol_page_track'   => array(
			'title'    => 'پیگیری سفارش',
			'slug'     => 'order-tracking',
			'content'  => '[virgol_order_tracking]',
		),
	);

	/**
	 * Runs the installer.
	 */
	public static function install(): void {
		if ( ! current_user_can( 'switch_themes' ) && ! wp_doing_ajax() ) {
			return;
		}

		try {
			PermissionManager::register_capability();
		} catch ( \Throwable $e ) { // Core capability registration must never block activation.
			error_log( '[VIRGOL] capability registration failed: ' . $e->getMessage() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
		}

		// 1) Database migrations (idempotent — versioned via virgol_db_version).
		try {
			virgol()->migrator()->migrate();
		} catch ( \Throwable $e ) {
			error_log( '[VIRGOL] migration on activation failed: ' . $e->getMessage() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
		}

		// 1b) Persist schema defaults so the install has a real settings row.
		try {
			$seeded = virgol()->settings()->seed_defaults();

			if ( $seeded > 0 ) {
				virgol()->logger()->audit( 'settings_seeded', 'virgol-core', array( 'fields' => $seeded ) );
			}
		} catch ( \Throwable $e ) {
			error_log( '[VIRGOL] settings seeding failed: ' . $e->getMessage() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
		}

		// 2) Storefront pages.
		self::create_pages();

		// 3) Sensible storefront defaults (never overwrite existing values).
		self::seed_defaults();

		// 4) Installation marker + audit trail.
		update_option( self::MARKER, array( 'version' => VIRGOL_THEME_VERSION, 'time' => time() ), false );

		try {
			virgol()->logger()->audit(
				'theme_activated',
				'virgol-theme',
				array( 'version' => VIRGOL_THEME_VERSION )
			);
		} catch ( \Throwable $e ) { // Logging is best-effort.
			return;
		}
	}

	/**
	 * Creates the storefront pages once (existing slugs are reused).
	 */
	private static function create_pages(): void {
		foreach ( self::PAGES as $option => $data ) {
			$existing = (int) get_option( $option, 0 );

			if ( $existing > 0 && get_post( $existing ) !== null ) {
				continue;
			}

			$found = get_page_by_path( $data['slug'], OBJECT, 'page' );

			if ( $found instanceof \WP_Post ) {
				update_option( $option, (int) $found->ID, false );
				continue;
			}

			$page_id = wp_insert_post(
				array(
					'post_title'     => $data['title'],
					'post_name'      => $data['slug'],
					'post_content'   => $data['content'],
					'post_status'    => 'publish',
					'post_type'      => 'page',
					'comment_status' => 'closed',
				)
			);

			if ( is_wp_error( $page_id ) ) {
				continue;
			}

			update_option( $option, (int) $page_id, false );
		}

		// Point the front page at the VIRGOL home page when unset.
		if ( 'page' !== get_option( 'show_on_front' ) ) {
			$home = (int) get_option( 'virgol_page_home', 0 );

			if ( $home > 0 && get_post( $home ) !== null ) {
				update_option( 'show_on_front', 'page' );
				update_option( 'page_on_front', $home );
			}
		}
	}

	/**
	 * Seeds safe defaults for storefront behaviour.
	 */
	private static function seed_defaults(): void {
		// WooCommerce: enable HPOS-safe defaults only when Woo exists.
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}

		if ( '' === get_option( 'woocommerce_currency', '' ) ) {
			update_option( 'woocommerce_currency', 'IRR' );
		}
	}
}
