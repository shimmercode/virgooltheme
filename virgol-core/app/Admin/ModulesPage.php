<?php
/**
 * VIRGOL Core - Modules admin page.
 *
 * Real activate/deactivate through the virgol/v1 REST API (wp.apiFetch,
 * REST nonce, capability enforced server-side). Orphaned modules (owning
 * package disabled) are shown honestly as "not available".
 *
 * @package VIRGOL\Core\Admin
 */

declare( strict_types = 1 );

namespace VIRGOL\Core\Admin;

use VIRGOL\Core\ModuleRegistry;
use VIRGOL\Core\SettingsStore;
use VIRGOL\Core\Localization\Localization;
use VIRGOL\Core\Permissions\PermissionManager;

defined( 'ABSPATH' ) || exit;

/**
 * Modules page.
 */
final class ModulesPage {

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
	 * Renders the page.
	 */
	public function render(): void {
		/** @var ModuleRegistry $modules */
		$modules = $this->deps['modules'];
		/** @var SettingsStore $settings */
		$settings = $this->deps['settings'];

		$list = $modules->list_all();
		$num  = static fn ( $value ) => Localization::display_number( $value, $settings );

		?>
		<div class="wrap virgol-wrap">
			<h1 class="virgol-title"><?php esc_html_e( 'ماژول‌های ویروگل', 'virgol-core' ); ?></h1>
			<p class="virgol-subtitle"><?php esc_html_e( 'هر ماژول به‌صورت مستقل فعال/غیرفعال می‌شود؛ تغییر وضعیت هوک‌های واقعی فعال‌سازی را اجرا می‌کند.', 'virgol-core' ); ?></p>

			<?php if ( empty( $list ) ) : ?>
				<div class="virgol-card">
					<p class="virgol-muted"><?php esc_html_e( 'هنوز ماژولی ثبت نشده است.', 'virgol-core' ); ?></p>
				</div>
			<?php else : ?>
				<div class="virgol-card">
					<table class="virgol-table virgol-modules-table">
						<thead>
							<tr>
								<th><?php esc_html_e( 'ماژول', 'virgol-core' ); ?></th>
								<th><?php esc_html_e( 'بسته', 'virgol-core' ); ?></th>
								<th><?php esc_html_e( 'نسخه', 'virgol-core' ); ?></th>
								<th><?php esc_html_e( 'وضعیت', 'virgol-core' ); ?></th>
								<th><?php esc_html_e( 'عملیات', 'virgol-core' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $list as $row ) : ?>
								<tr data-module="<?php echo esc_attr( $row['id'] ); ?>">
									<td>
										<strong><?php echo esc_html( $row['title'] ); ?></strong>
										<span class="virgol-module-id"><?php echo esc_html( $row['id'] ); ?></span>
										<p class="virgol-muted"><?php echo esc_html( $row['description'] ); ?></p>
									</td>
									<td><?php echo esc_html( $row['package'] ); ?></td>
									<td><?php echo esc_html( $num( (string) $row['version'] ) ); ?></td>
									<td>
										<?php if ( ! $row['available'] ) : ?>
											<span class="vg-badge fail"><?php esc_html_e( 'در دسترس نیست', 'virgol-core' ); ?></span>
										<?php elseif ( $row['active'] ) : ?>
											<span class="vg-badge ok"><?php esc_html_e( 'فعال', 'virgol-core' ); ?></span>
										<?php else : ?>
											<span class="vg-badge muted"><?php esc_html_e( 'غیرفعال', 'virgol-core' ); ?></span>
										<?php endif; ?>
									</td>
									<td>
										<?php if ( $row['available'] ) : ?>
											<button
												type="button"
												class="vg-btn vg-module-toggle"
												data-module="<?php echo esc_attr( $row['id'] ); ?>"
												data-next-state="<?php echo esc_attr( $row['active'] ? 'deactivate' : 'activate' ); ?>">
												<?php echo esc_html( $row['active'] ? __( 'Deactivate', 'virgol-core' ) : __( 'Activate', 'virgol-core' ) ); ?>
											</button>
										<?php else : ?>
											<span class="virgol-muted"><?php esc_html_e( 'بسته مالک غیرفعال است', 'virgol-core' ); ?></span>
										<?php endif; ?>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
					<p class="virgol-muted virgol-feedback" aria-live="polite"></p>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}
}
