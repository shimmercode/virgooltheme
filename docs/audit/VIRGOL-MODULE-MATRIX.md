# VIRGOL MODULE MATRIX

> Directive §3 deliverable. Generated from the actual files in `virgol/modules/` (18 classes), then verified at runtime (19 registrations observed, including the Core-registered ones).

**Status vocabulary:** *Registered* = appears in the module registry · *Implemented* = code exists beyond registration · *Functional* = exercised with real data · *Tested* = covered by an automated check.

| # | File | Module id | Lines | Own table | REST routes | Admin hooks | Registered | Implemented | Functional | Tested |
|---|---|---|---:|---|---:|---:|---|---|---|---|
| 1 | `Wallet.php` | `wallet` | 518 | 1 (`wallet_transactions`) | 1 | 5 | yes | yes | **no** | no |
| 2 | `OtpAuth.php` | `otp-auth` | 496 | – | 2 | 0 | yes | yes | **no** | no |
| 3 | `Loyalty.php` | `loyalty` | 470 | – | 1 | 0 | yes | yes | **no** | no |
| 4 | `Invoicing.php` | `invoicing` | 368 | – | 0 | 5 | yes | yes | **no** | no |
| 5 | `PostalLabel.php` | `postal-label` | 230 | – | 0 | 2 | yes | yes | **no** | no |
| 6 | `OrderTracking.php` | `order-tracking` | 587 | – | 1 | 5 | yes | yes | **no** | no |
| 7 | `CustomerDashboard.php` | `customer-dashboard` | 444 | – | 0 | 0 | yes | yes | **no** | no |
| 8 | `AccountSecurity.php` | `account-security` | 455 | – | 3 | 0 | yes | yes | **no** | no |
| 9 | `AddressBook.php` | `address-book` | 344 | – | 1 | 0 | yes | yes | **no** | no |
| 10 | `Campaign.php` | `campaign` | 696 | – | 2 | 0 | yes | yes | **no** | no |
| 11 | `AbandonedCart.php` | `abandoned-cart` | 685 | 1 | 1 | 0 | yes | yes | **no** | no |
| 12 | `Favorites.php` | `favorites` | 742 | 1 | 2 | 0 | yes | yes | **no** | no |
| 13 | `PriceAlert.php` | `price-alert` | 722 | 1 | 1 | 0 | yes | yes | **no** | no |
| 14 | `Warranty.php` | `warranty` | 903 | 1 | 3 | 0 | yes | yes | **no** | no |
| 15 | `Bundle.php` | `bundle` | 576 | – | 0 | 1 | yes | yes | **no** | no |
| 16 | `GeoIran.php` | `geo-iran` | 257 | – | 2 | 0 | yes | yes | **no** | no |
| 17 | `SearchEngine.php` | `search-engine` | 335 | – | 1 | 0 | yes | yes | **no** | no |
| 18 | `SmsAdapters.php` | – (not a module) | 68 | – | 0 | 0 | gateway registry, not `ModuleInterface` | yes | **no** | no |

Totals: 9,494 lines of module code · 5 modules own database tables · 22 REST route registrations · 19 admin hooks · **0 modules with an automated functional test**.

## Registration mechanism

`VIRGOL\Modules\Kernel` (singleton) instantiates the 17 `ModuleInterface` implementations and registers them with `virgol()->modules()` (`VIRGOL\Core\ModuleRegistry`) during `init` (priority 1, per the boot-order fix). `SmsAdapters` is registered into the SMS gateway registry instead (`virgol()->sms()`), because it is a provider registry, not a capability module.

- `id()`, `title()`, `description()`, `package()`, `version()`, `dependencies()`, `is_active()` are all declared; **`dependencies()` returns an empty set for every module** — the dependency machinery exists but is not exercised, so activation order is currently irrelevant by construction.
- `is_active()` reads the `virgol_active_modules` option; in the test install that option is absent, so every module reports inactive while still registering. **Toggling has not been tested.**

## Dependencies (external)

| Dependency | Modules affected | Verified |
|---|---|---|
| WooCommerce (`wc_get_product`, `WC()`, order APIs) | Wallet, Loyalty, Invoicing, Tracking, Campaign, Bundle, AbandonedCart, PriceAlert, Warranty, Favorites, CustomerDashboard | **no** — WooCommerce cannot be installed in this sandbox |
| SMTP/SMS provider credentials | OtpAuth, SmsAdapters | no |
| Cron / scheduled actions | AbandonedCart, PriceAlert | no |

## Known gaps

1. **No functional tests.** Nothing here has been exercised against real orders, users, or money. The wallet ledger in particular is unproven: `Wallet` claims an append-only ledger with `balance_after`, but no test asserts that a refund produces exactly one ledger row.
2. **Table creation untested.** Five modules declare tables; `dbDelta` execution and upgrade paths were not run.
3. **`dependencies()` is decorative** until at least one module declares a real dependency and the registry enforces order.
4. **Settings persistence untested** per module.
5. **HPOS**: `app/Compatibility/Hpos.php` exists, but no test asserts behaviour with HPOS enabled or disabled. ParsKala requires HPOS off; the unified theme must not silently enable either mode.

## What would move a module from *Implemented* to *Functional*

A WooCommerce-backed test install, a seeded product/user/order fixture, and assertions on: table creation, one wallet debit/credit pair, OTP issue+verify+expire, coupon eligibility, tracking status transitions. That is Phase 39 work and is blocked only on WooCommerce availability (G-7), not on code.
