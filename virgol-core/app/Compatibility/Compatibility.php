<?php
/**
 * VIRGOL Core - Environment dependency checker.
 *
 * @package VIRGOL\Core
 */

declare( strict_types = 1 );

namespace VIRGOL\Core\Compatibility;

defined( 'ABSPATH' ) || exit;

/**
 * Gathers real environment facts (no assumptions) for the dashboard,
 * REST status endpoint and admin notices.
 */
final class Compatibility {

	/**
	 * Supported minimums (v1.2 architecture decisions).
	 *
	 * @var array<string, string>
	 */
	public const MINIMUMS = array(
		'php'          => '7.4',
		'wordpress'    => '6.8',
		'woocommerce'  => '7.0',
		'mysql'        => '8.0',
		'mariadb'      => '10.6',
	);

	/**
	 * Full environment snapshot.
	 *
	 * @return array<string, mixed>
	 */
	public function environment(): array {
		global $wpdb;

		$server_info = (string) $wpdb->db_server_info();
		$is_maria    = false !== stripos( $server_info, 'mariadb' );

		$active_theme = wp_get_theme();
		$parent       = $active_theme->parent() ? $active_theme->parent() : $active_theme;

		return array(
			'php'        => PHP_VERSION,
			'wordpress'  => get_bloginfo( 'version' ),
			'woocommerce' => array(
				'active'  => class_exists( 'WooCommerce' ),
				'version' => defined( 'WC_VERSION' ) ? (string) constant( 'WC_VERSION' ) : null,
			),
			'elementor'  => array(
				'active'  => defined( 'ELEMENTOR_VERSION' ),
				'version' => defined( 'ELEMENTOR_VERSION' ) ? (string) constant( 'ELEMENTOR_VERSION' ) : null,
			),
			'woodmart'   => array(
				'active'  => 'woodmart' === strtolower( (string) $parent->get_template() ),
				'version' => 'woodmart' === strtolower( (string) $parent->get_template() ) ? (string) $parent->get( 'Version' ) : null,
			),
			'database'   => array(
				'server'     => $is_maria ? 'MariaDB' : 'MySQL',
				'version'    => (string) $wpdb->db_version(),
				'server_info' => $server_info,
				'charset'    => (string) $wpdb->charset,
				'collate'    => (string) $wpdb->collate,
			),
			'locale'     => get_locale(),
			'rtl'        => is_rtl(),
			'multisite'  => is_multisite(),
			'memory'     => (string) ini_get( 'memory_limit' ),
			'site_url'   => home_url(),
		);
	}

	/**
	 * Compliance checks with real versions.
	 *
	 * @return array<int, array{name:string, required:string, current:string, status:string}>
	 */
	public function checks(): array {
		$env = $this->environment();

		$checks = array(
			$this->check_row( 'PHP', self::MINIMUMS['php'], $env['php'], version_compare( $env['php'], self::MINIMUMS['php'], '>=' ) ),
			$this->check_row( 'WordPress', self::MINIMUMS['wordpress'], $env['wordpress'], version_compare( $env['wordpress'], self::MINIMUMS['wordpress'], '>=' ) ),
		);

		$wc_ok  = $env['woocommerce']['active'] && version_compare( (string) $env['woocommerce']['version'], self::MINIMUMS['woocommerce'], '>=' );
		$checks[] = array(
			'name'     => 'WooCommerce',
			'required' => '>=' . self::MINIMUMS['woocommerce'],
			'current'  => $env['woocommerce']['active'] ? (string) $env['woocommerce']['version'] : __( 'not active', 'virgol-core' ),
			'status'   => $env['woocommerce']['active'] ? ( $wc_ok ? 'ok' : 'fail' ) : 'warn',
		);

		$db      = $env['database'];
		$is_maria = 'MariaDB' === $db['server'];
		$min_db  = $is_maria ? self::MINIMUMS['mariadb'] : self::MINIMUMS['mysql'];
		$checks[] = $this->check_row(
			$db['server'],
			'>=' . $min_db,
			(string) $db['version'],
			version_compare( (string) $db['version'], $min_db, '>=' )
		);

		return $checks;
	}

	/**
	 * Builds one check row.
	 *
	 * @param string $name     Check name.
	 * @param string $required Required version.
	 * @param string $current  Current version.
	 * @param bool   $ok       Pass verdict.
	 * @return array{name:string, required:string, current:string, status:string}
	 */
	private function check_row( string $name, string $required, string $current, bool $ok ): array {
		return array(
			'name'     => $name,
			'required' => '>=' . $required,
			'current'  => $current,
			'status'   => $ok ? 'ok' : 'fail',
		);
	}
}
