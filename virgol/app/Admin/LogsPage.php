<?php
/**
 * VIRGOL Core - Logs admin page.
 *
 * Real log viewer with level/channel/search filters, pagination, Persian
 * digits per settings and a nonce-guarded purge action honoring the
 * retention policy.
 *
 * @package VIRGOL\Core\Admin
 */

declare( strict_types = 1 );

namespace VIRGOL\Core\Admin;

use VIRGOL\Core\Localization\Localization;
use VIRGOL\Core\Logging\Logger;
use VIRGOL\Core\Permissions\PermissionManager;
use VIRGOL\Core\SettingsStore;

defined( 'ABSPATH' ) || exit;

/**
 * Logs page.
 */
final class LogsPage {

	/**
	 * Shared dependencies.
	 *
	 * @var array<string, mixed>
	 */
	private array $deps;

	/**
	 * Constructor.
	 *
	 * @param array<string, mixed> $deps Shared dependencies.
	 */
	public function __construct( array $deps ) {
		$this->deps = $deps;
	}

	/**
	 * Reads current filters from GET.
	 *
	 * @return array{level:string, channel:string, search:string, page:int, per_page:int}
	 */
	private function filters(): array {
		$level  = isset( $_GET['level'] ) ? sanitize_key( wp_unslash( $_GET['level'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only list filters.
		$level  = in_array( $level, array( 'debug', 'info', 'warning', 'error' ), true ) ? $level : '';
		$channel = isset( $_GET['channel'] ) ? sanitize_key( wp_unslash( $_GET['channel'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended.
		$search  = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended.
		$page    = isset( $_GET['paged'] ) ? max( 1, (int) $_GET['paged'] ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended.
		$purged  = isset( $_GET['purged'] ) ? (int) $_GET['purged'] : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended.

		return array(
			'level'   => $level,
			'channel' => $channel,
			'search'  => $search,
			'page'    => $page,
			'per_page' => 20,
			'purged'  => $purged,
		);
	}

	/**
	 * Builds a filter link.
	 *
	 * @param array<string, mixed> $filters Current filters.
	 * @param int                  $page    Page number.
	 */
	private function page_url( array $filters, int $page ): string {
		$args = array(
			'page'  => 'virgol-logs',
			'paged' => $page,
		);

		if ( $filters['level'] ) {
			$args['level'] = $filters['level'];
		}

		if ( $filters['channel'] ) {
			$args['channel'] = $filters['channel'];
		}

		if ( $filters['search'] ) {
			$args['s'] = $filters['search'];
		}

		return add_query_arg( $args, admin_url( 'admin.php' ) );
	}

	/**
	 * Renders the page.
	 */
	public function render(): void {
		/** @var Logger $logger */
		$logger = $this->deps['logger'];
		/** @var SettingsStore $settings */
		$settings = $this->deps['settings'];

		$filters = $this->filters();
		$num     = static fn ( $value ) => Localization::display_number( (string) $value, $settings );

		$args = array(
			'level'    => $filters['level'],
			'channel'  => $filters['channel'],
			'search'   => $filters['search'],
			'page'     => $filters['page'],
			'per_page' => $filters['per_page'],
		);

		$rows        = $logger->query( $args );
		$total       = $logger->count( $args );
		$total_pages = max( 1, (int) ceil( $total / $filters['per_page'] ) );

		?>
		<div class="wrap virgol-wrap">
			<h1 class="virgol-title"><?php esc_html_e( 'گزارش‌های سیستم', 'virgol-core' ); ?></h1>
			<p class="virgol-subtitle">
				<?php echo esc_html( sprintf( __( 'Retention policy: entries older than %s days are deleted by the daily cleanup job.', 'virgol-core' ), $num( (string) $settings->get( 'logging.retention_days' ) ) ) ); ?>
			</p>

			<?php if ( $filters['purged'] > 0 ) : ?>
				<div class="notice notice-success is-dismissible">
					<p><?php echo esc_html( sprintf( __( '%s old entries purged.', 'virgol-core' ), $num( (string) $filters['purged'] ) ) ); ?></p>
				</div>
			<?php endif; ?>

			<div class="virgol-card">
				<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" class="virgol-log-filters">
					<input type="hidden" name="page" value="virgol-logs" />
					<select name="level">
						<option value=""><?php esc_html_e( 'همه سطح‌ها', 'virgol-core' ); ?></option>
						<?php foreach ( array( 'debug', 'info', 'warning', 'error' ) as $level ) : ?>
							<option value="<?php echo esc_attr( $level ); ?>" <?php selected( $filters['level'], $level ); ?>><?php echo esc_html( $level ); ?></option>
						<?php endforeach; ?>
					</select>
					<select name="channel">
						<option value=""><?php esc_html_e( 'همه کانال‌ها', 'virgol-core' ); ?></option>
						<?php foreach ( array( 'core', 'audit', 'modules', 'events', 'rest' ) as $channel ) : ?>
							<option value="<?php echo esc_attr( $channel ); ?>" <?php selected( $filters['channel'], $channel ); ?>><?php echo esc_html( $channel ); ?></option>
						<?php endforeach; ?>
					</select>
					<input type="search" name="s" value="<?php echo esc_attr( $filters['search'] ); ?>" placeholder="<?php esc_attr_e( 'Search message…', 'virgol-core' ); ?>" />
					<button type="submit" class="vg-btn"><?php esc_html_e( 'اعمال فیلتر', 'virgol-core' ); ?></button>
				</form>

				<table class="virgol-table virgol-logs-table">
					<thead>
						<tr>
							<th><?php esc_html_e( 'زمان', 'virgol-core' ); ?></th>
							<th><?php esc_html_e( 'سطح', 'virgol-core' ); ?></th>
							<th><?php esc_html_e( 'کانال', 'virgol-core' ); ?></th>
							<th><?php esc_html_e( 'پیام', 'virgol-core' ); ?></th>
							<th><?php esc_html_e( 'زمینه', 'virgol-core' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php if ( empty( $rows ) ) : ?>
							<tr><td colspan="5" class="virgol-muted"><?php esc_html_e( 'گزارشی مطابق فیلترهای فعلی یافت نشد.', 'virgol-core' ); ?></td></tr>
						<?php else : ?>
							<?php foreach ( $rows as $row ) : ?>
								<tr>
									<td class="virgol-muted"><?php echo esc_html( $num( (string) $row['created_at'] ) ); ?></td>
									<td><span class="vg-badge vg-level-<?php echo esc_attr( $row['level'] ); ?>"><?php echo esc_html( $row['level'] ); ?></span></td>
									<td><?php echo esc_html( $row['channel'] ); ?></td>
									<td><?php echo esc_html( $row['message'] ); ?></td>
									<td class="virgol-context"><?php echo esc_html( $row['context'] ? (string) wp_json_encode( $row['context'] ) : '' ); ?></td>
								</tr>
							<?php endforeach; ?>
						<?php endif; ?>
					</tbody>
				</table>

				<div class="virgol-pagination">
					<span class="virgol-muted">
						<?php echo esc_html( sprintf( __( '%s entries', 'virgol-core' ), $num( (string) $total ) ) ); ?>
					</span>
					<?php if ( $filters['page'] > 1 ) : ?>
						<a class="vg-btn" href="<?php echo esc_url( $this->page_url( $filters, $filters['page'] - 1 ) ); ?>"><?php esc_html_e( 'Previous', 'virgol-core' ); ?></a>
					<?php endif; ?>
					<span><?php echo esc_html( sprintf( '%s / %s', $num( (string) $filters['page'] ), $num( (string) $total_pages ) ) ); ?></span>
					<?php if ( $filters['page'] < $total_pages ) : ?>
						<a class="vg-btn" href="<?php echo esc_url( $this->page_url( $filters, $filters['page'] + 1 ) ); ?>"><?php esc_html_e( 'Next', 'virgol-core' ); ?></a>
					<?php endif; ?>
				</div>

				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="virgol-purge-form">
					<input type="hidden" name="action" value="virgol_purge_logs" />
					<?php wp_nonce_field( 'virgol_purge_logs' ); ?>
					<button type="submit" class="vg-btn vg-danger"><?php esc_html_e( 'Purge entries older than retention', 'virgol-core' ); ?></button>
				</form>
			</div>
		</div>
		<?php
	}

	/**
	 * Purge handler (admin-post): nonce + capability + audit.
	 */
	public function handle_purge(): void {
		/** @var Logger $logger */
		$logger = $this->deps['logger'];
		/** @var SettingsStore $settings */
		$settings = $this->deps['settings'];

		if ( ! current_user_can( PermissionManager::CAPABILITY ) ) {
			wp_die( esc_html__( 'You are not allowed to manage VIRGOL.', 'virgol-core' ), 403 );
		}

		check_admin_referer( 'virgol_purge_logs' );

		$days    = max( 1, (int) $settings->get( 'logging.retention_days' ) );
		$deleted = $logger->purge_older_than( $days );

		$logger->audit(
			'logs_purged',
			'virgol-logs',
			array(
				'deleted' => $deleted,
				'days'    => $days,
			)
		);

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'   => 'virgol-logs',
					'purged' => $deleted,
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}
}
