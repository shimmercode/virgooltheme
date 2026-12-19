<?php
/**
 * VIRGOL — Unified Persian RTL dashboard.
 *
 * The single administration home of the theme: live overview (store,
 * environment, database, HPOS, packages, modules), quick-access tiles for
 * every management area, diagnostics (recent errors, audit trail). All
 * copy is Persian (fa-IR); strings ship through the translation API.
 *
 * @package VIRGOL\Core\Admin
 */

declare( strict_types = 1 );

namespace VIRGOL\Core\Admin;

use VIRGOL\Core\Compatibility\Compatibility;
use VIRGOL\Core\Compatibility\Hpos;
use VIRGOL\Core\Database\Schema;
use VIRGOL\Core\Localization\Localization;
use VIRGOL\Core\Logging\Logger;
use VIRGOL\Core\ModuleRegistry;
use VIRGOL\Core\Migrator;
use VIRGOL\Core\Packages\PackageRegistry;
use VIRGOL\Core\SettingsStore;

defined( 'ABSPATH' ) || exit;

/**
 * Dashboard page.
 */
final class DashboardPage {

        /**
         * Shared dependencies (settings/logger/modules/packages/compat/hpos/migrator/permissions).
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
         * Quick-access tile registry: every management area of the unified
         * admin, in reading order.
         *
         * @return array<int, array{title:string, desc:string, url:string, icon:string}>
         */
        private function tiles(): array {
                $admin = static fn ( string $page ): string => admin_url( 'admin.php?page=' . $page );

                return array(
                        array( 'title' => 'پیکربندی قالب', 'desc' => 'تنظیمات عمومی، رنگ‌ها، فونت‌ها', 'url' => $admin( 'virgol-settings' ), 'icon' => '⚙️' ),
                        array( 'title' => 'سیستم طراحی', 'desc' => 'توکن‌های رنگ، تایپوگرافی، فاصله‌ها', 'url' => $admin( 'virgol-settings' ), 'icon' => '🎨' ),
                        array( 'title' => 'ویجت‌بیلور', 'desc' => 'ویرایشگر بصری قالب‌ها و صفحات', 'url' => $admin( 'virgol-builder' ), 'icon' => '🧩' ),
                        array( 'title' => 'موشن اسلایدر', 'desc' => 'اسلایدر سینمایی و انیمیشن‌ها', 'url' => admin_url( 'edit.php?post_type=virgol_slider' ), 'icon' => '🎬' ),
                        array( 'title' => 'نظارت فروشگاه', 'desc' => 'گزارش فروش، محصولات، سفارش‌ها', 'url' => admin_url( 'admin.php?page=wc-admin' ), 'icon' => '📊' ),
                        array( 'title' => 'بومی‌سازی', 'desc' => 'تاریخ شمسی، اعداد، استانی‌ها', 'url' => $admin( 'virgol-settings' ), 'icon' => '🇮🇷' ),
                        array( 'title' => 'احراز هویت پیامکی', 'desc' => 'ورود با کد یکبارمصرف (OTP)', 'url' => $admin( 'virgol-settings' ), 'icon' => '🔐' ),
                        array( 'title' => 'سرویس پیامک', 'desc' => 'درگاه‌های SMS و حالت آزمایشی', 'url' => $admin( 'virgol-settings' ), 'icon' => '✉️' ),
                        array( 'title' => 'کیف پول', 'desc' => 'دفتر تراکنش‌ها و موجودی مشتریان', 'url' => $admin( 'virgol-modules' ), 'icon' => '👛' ),
                        array( 'title' => 'باشگاه مشتریان', 'desc' => 'امتیاز، سطح‌ها، معرفی دوستان', 'url' => $admin( 'virgol-modules' ), 'icon' => '🏅' ),
                        array( 'title' => 'فاکتور و برچسب پستی', 'desc' => 'چاپ فاکتور و مرسولات', 'url' => $admin( 'virgol-modules' ), 'icon' => '🧾' ),
                        array( 'title' => 'تجربه مشتری', 'desc' => 'علاقه‌مندی‌ها، اطلاع‌رسانی قیمت', 'url' => $admin( 'virgol-modules' ), 'icon' => '❤️' ),
                        array( 'title' => 'ماژول‌ها', 'desc' => 'فعال/غیرفعال‌سازی هر قابلیت', 'url' => $admin( 'virgol-modules' ), 'icon' => '🎛️' ),
                        array( 'title' => 'گزارش‌ها', 'desc' => 'لاگ سیستم و رد ممیزی', 'url' => $admin( 'virgol-logs' ), 'icon' => '📁' ),
                        array( 'title' => 'یکپارچه‌سازی‌ها', 'desc' => 'المنتور، ووکامرس، HPOS', 'url' => $admin( 'virgol' ), 'icon' => '🔗' ),
                );
        }

        /**
         * Renders the page.
         */
        public function render(): void {
                /** @var SettingsStore $settings */
                $settings = $this->deps['settings'];
                /** @var Logger $logger */
                $logger    = $this->deps['logger'];
                /** @var ModuleRegistry $modules */
                $modules   = $this->deps['modules'];
                /** @var PackageRegistry $packages */
                $packages  = $this->deps['packages'];
                /** @var Compatibility $compat */
                $compat    = $this->deps['compat'];
                /** @var Hpos $hpos_service */
                $hpos_service = $this->deps['hpos'];
                /** @var Migrator $migrator */
                $migrator = $this->deps['migrator'];

                $env      = $compat->environment();
                $checks   = $compat->checks();
                $hpos     = $hpos_service->status();
                $tables   = Schema::verify_core_tables();
                $mstatus  = $migrator->status();
                $errors   = $logger->query( array( 'level' => 'error', 'per_page' => 5 ) );
                $audit    = $logger->query( array( 'channel' => 'audit', 'per_page' => 8 ) );

                $num = static fn ( $value ) => Localization::display_number( $value, $settings );

                // Live store snapshot (real WooCommerce data).
                $store_stats = array(
                        'products' => (array) get_posts( array( 'post_type' => 'product', 'fields' => 'ids', 'post_status' => 'publish', 'numberposts' => 9999 ) ),
                        'orders'   => (int) ( function_exists( 'wc_get_orders' ) ? count( wc_get_orders( array( 'limit' => 9999, 'type' => 'shop_order' ) ) ) : 0 ),
                );

                $list         = $modules->list_all();
                $active_count = count( array_filter( $list, static fn ( $row ) => $row['active'] ) );

                ?>
                <div class="wrap virgol-wrap" dir="rtl">

                        <div class="virgol-hero">
                                <div class="virgol-hero__mark">V</div>
                                <div>
                                        <h1 class="virgol-title">پیشخوان ویروگل</h1>
                                        <p class="virgol-subtitle">
                                                قالب مستقل و یکپارچه فروشگاه وردپرس — نسخه <?php echo esc_html( $num( VIRGOL_THEME_VERSION ) ); ?>
                                                <span class="vg-badge ok">فعال</span>
                                        </p>
                                </div>
                        </div>

                        <div class="virgol-stats">
                                <div class="virgol-stat">
                                        <b><?php echo esc_html( $num( (string) count( $store_stats['products'] ) ) ); ?></b>
                                        <span>محصول منتشرشده</span>
                                </div>
                                <div class="virgol-stat">
                                        <b><?php echo esc_html( $num( (string) $store_stats['orders'] ) ); ?></b>
                                        <span>سفارش ثبت‌شده</span>
                                </div>
                                <div class="virgol-stat">
                                        <b><?php echo esc_html( $num( (string) $active_count ) ); ?></b>
                                        <span>ماژول فعال</span>
                                </div>
                                <div class="virgol-stat">
                                        <b class="<?php echo $migrator->needs_upgrade() ? 'virgol-text-warn' : ''; ?>"><?php echo esc_html( $num( $migrator->needs_upgrade() ? (string) $mstatus['pending'] : '0' ) ); ?></b>
                                        <span>مهاجرت در انتظار</span>
                                </div>
                        </div>

                        <h2 class="virgol-section-title">دسترسی سریع به بخش‌های مدیریت</h2>
                        <div class="virgol-tiles">
                                <?php foreach ( $this->tiles() as $tile ) : ?>
                                        <a class="virgol-tile" href="<?php echo esc_url( $tile['url'] ); ?>">
                                                <span class="virgol-tile__icon" aria-hidden="true"><?php echo esc_html( $tile['icon'] ); ?></span>
                                                <b><?php echo esc_html( $tile['title'] ); ?></b>
                                                <span class="virgol-tile__desc"><?php echo esc_html( $tile['desc'] ); ?></span>
                                        </a>
                                <?php endforeach; ?>
                        </div>

                        <?php if ( isset( $_GET['virgol-demo'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only flash notice. ?>
                                <div class="notice notice-success is-dismissible"><p>
                                        <?php
                                        $flag = sanitize_key( wp_unslash( $_GET['virgol-demo'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
                                        if ( 'imported' === $flag ) {
                                                $n = isset( $_GET['n'] ) ? absint( $_GET['n'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
                                                echo esc_html( sprintf( 'محتوای دموی ویروگل آماده شد (%s محصول).', $num( (string) $n ) ) );
                                        } elseif ( 'purged' === $flag ) {
                                                echo esc_html( 'محتوای دمو حذف شد؛ داده‌های واقعی شما دست‌نخورده باقی ماند.' );
                                        }
                                        ?>
                                </p></div>
                        <?php endif; ?>

                        <section class="virgol-card virgol-card-wide virgol-demo-card">
                                <h2 class="virgol-card-title">محتوای نمایشی (دمو)</h2>
                                <p class="virgol-muted">
                                        وارد کردن دمو، دسته‌بندی‌ها، ۱۰ محصول نمونه (ساده و متغیر)، اسلایدر موشن و تصاویر نمایشی را یک‌بار می‌سازد.
                                        همه‌ی موارد با برچسب دمو ثبت می‌شوند و پس از شروع کار واقعی می‌توانید یک‌جا حذف‌شان کنید.
                                </p>
                                <p>
                                        <a class="vg-btn" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=virgol_demo_import' ), 'virgol_demo_import' ) ); ?>">وارد کردن محتوای دمو</a>
                                        <a class="vg-btn vg-btn--ghost" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=virgol_demo_purge' ), 'virgol_demo_purge' ) ); ?>">حذف محتوای دمو</a>
                                </p>
                        </section>

                        <div class="virgol-grid">
                                <section class="virgol-card">
                                        <h2 class="virgol-card-title">وضعیت سیستم</h2>
                                        <table class="virgol-table">
                                                <tr><th>نسخه قالب</th><td><?php echo esc_html( $num( VIRGOL_THEME_VERSION ) ); ?></td></tr>
                                                <tr><th>نسخه پایگاه‌داده</th><td><?php echo esc_html( $num( (string) get_option( Migrator::DB_VERSION_OPTION, '0.0.0' ) ) ); ?></td></tr>
                                                <tr>
                                                        <th>مهاجرت‌های معوق</th>
                                                        <td>
                                                                <?php if ( $migrator->needs_upgrade() ) : ?>
                                                                        <span class="vg-badge warn"><?php echo esc_html( $num( (string) $mstatus['pending'] ) ); ?></span>
                                                                <?php else : ?>
                                                                        <span class="vg-badge ok">موردی نیست</span>
                                                                <?php endif; ?>
                                                        </td>
                                                </tr>
                                                <tr><th>PHP</th><td><?php echo esc_html( $num( $env['php'] ) ); ?></td></tr>
                                                <tr><th>وردپرس</th><td><?php echo esc_html( $num( $env['wordpress'] ) ); ?></td></tr>
                                        </table>
                                </section>

                                <section class="virgol-card">
                                        <h2 class="virgol-card-title">یکپارچه‌سازی‌ها و سازگاری</h2>
                                        <table class="virgol-table">
                                                <?php foreach ( $checks as $check ) : ?>
                                                        <tr>
                                                                <th><?php echo esc_html( $check['name'] ); ?></th>
                                                                <td>
                                                                        <span class="vg-badge <?php echo esc_attr( 'ok' === $check['status'] ? 'ok' : ( 'warn' === $check['status'] ? 'warn' : 'fail' ) ); ?>">
                                                                                <?php echo esc_html( $num( $check['current'] ) ); ?>
                                                                        </span>
                                                                        <span class="virgol-muted">(حداقل <?php echo esc_html( $check['required'] ); ?>)</span>
                                                                </td>
                                                        </tr>
                                                <?php endforeach; ?>
                                                <tr>
                                                        <th>HPOS (جداول سفارش مدرن)</th>
                                                        <td>
                                                                <?php if ( $hpos['available'] ) : ?>
                                                                        <span class="vg-badge <?php echo esc_attr( $hpos['enabled'] ? 'ok' : 'warn' ); ?>">
                                                                                <?php echo esc_html( $hpos['enabled'] ? 'فعال' : 'غیرفعال' ); ?>
                                                                        </span>
                                                                <?php else : ?>
                                                                        <span class="vg-badge warn">ووکامرس غیرفعال است</span>
                                                                <?php endif; ?>
                                                        </td>
                                                </tr>
                                        </table>
                                </section>

                                <section class="virgol-card">
                                        <h2 class="virgol-card-title">ساختار داخلی قالب</h2>
                                        <p class="virgol-muted">همه‌ی قابلیت‌ها درون یک قالب یکپارچه بارگذاری می‌شوند؛ نصب افزونه یا قالب والد دیگری لازم نیست.</p>
                                        <table class="virgol-table">
                                                <?php foreach ( $packages->all() as $info ) : ?>
                                                        <tr>
                                                                <th><?php echo esc_html( $info['label'] ); ?></th>
                                                                <td>
                                                                        <?php if ( $info['active'] ) : ?>
                                                                                <span class="vg-badge ok"><?php echo esc_html( $num( (string) $info['version'] ) ); ?></span>
                                                                        <?php else : ?>
                                                                                <span class="vg-badge muted">غیرفعال</span>
                                                                        <?php endif; ?>
                                                                </td>
                                                        </tr>
                                                <?php endforeach; ?>
                                        </table>
                                </section>

                                <section class="virgol-card">
                                        <h2 class="virgol-card-title">ماژول‌های قابلیت</h2>
                                        <p>
                                                <span class="vg-badge ok"><?php echo esc_html( $num( (string) $active_count ) . ' فعال' ); ?></span>
                                                <span class="vg-badge muted"><?php echo esc_html( $num( (string) ( count( $list ) - $active_count ) ) . ' غیرفعال' ); ?></span>
                                        </p>
                                        <p><a class="vg-btn" href="<?php echo esc_url( admin_url( 'admin.php?page=virgol-modules' ) ); ?>">مدیریت ماژول‌ها</a></p>
                                </section>

                                <section class="virgol-card">
                                        <h2 class="virgol-card-title">پایگاه‌داده</h2>
                                        <table class="virgol-table">
                                                <tr><th>سرور</th><td><?php echo esc_html( $env['database']['server'] . ' ' . $num( $env['database']['version'] ) ); ?></td></tr>
                                                <tr><th>مجموعه‌نویسه‌ها</th><td><?php echo esc_html( $env['database']['charset'] . ' / ' . $env['database']['collate'] ); ?></td></tr>
                                                <tr><th>جدول‌های ویروگل</th><td>
                                                        <?php if ( empty( $tables['missing'] ) ) : ?>
                                                                <span class="vg-badge ok"><?php echo esc_html( implode( '، ', $tables['ok'] ) ); ?></span>
                                                        <?php else : ?>
                                                                <span class="vg-badge fail"><?php echo esc_html( 'مفقود: ' . implode( '، ', $tables['missing'] ) ); ?></span>
                                                        <?php endif; ?>
                                                </td></tr>
                                                <tr><th>موتور جداول</th><td>
                                                        <?php
                                                        $engine = Schema::engine( 'logs' );
                                                        echo esc_html( $engine ? $engine : '—' );
                                                        ?>
                                                </td></tr>
                                        </table>
                                </section>

                                <section class="virgol-card">
                                        <h2 class="virgol-card-title">خطاهای اخیر</h2>
                                        <?php if ( empty( $errors ) ) : ?>
                                                <p class="vg-badge ok">خطایی ثبت نشده است.</p>
                                        <?php else : ?>
                                                <table class="virgol-table">
                                                        <?php foreach ( $errors as $row ) : ?>
                                                                <tr>
                                                                        <td class="virgol-muted"><?php echo esc_html( $num( (string) $row['created_at'] ) ); ?></td>
                                                                        <td><?php echo esc_html( $row['message'] ); ?></td>
                                                                </tr>
                                                        <?php endforeach; ?>
                                                </table>
                                        <?php endif; ?>
                                </section>

                                <section class="virgol-card virgol-card-wide">
                                        <h2 class="virgol-card-title">رد ممیزی (Audit Trail)</h2>
                                        <?php if ( empty( $audit ) ) : ?>
                                                <p class="virgol-muted">هنوز عملیاتی حساسی ثبت نشده است.</p>
                                        <?php else : ?>
                                                <table class="virgol-table">
                                                        <?php foreach ( $audit as $row ) : ?>
                                                                <tr>
                                                                        <td class="virgol-muted"><?php echo esc_html( $num( (string) $row['created_at'] ) ); ?></td>
                                                                        <td><?php echo esc_html( $row['message'] ); ?></td>
                                                                        <td class="virgol-muted"><?php echo esc_html( wp_json_encode( $row['context'], JSON_UNESCAPED_UNICODE ) ); ?></td>
                                                                </tr>
                                                        <?php endforeach; ?>
                                                </table>
                                        <?php endif; ?>
                                </section>
                        </div>
                </div>
                <?php
        }
}
