# SOURCE VERSION MATRIX

> Phase-1 deliverable for directive §2 ("exact versions — filename proves nothing"). Every value below was read from the package's own header/constants, not from its filename.

## 1. Identity

| | WoodMart | ParsKala | Elementor | Elementor Pro | VIRGOL |
|---|---|---|---|---|---|
| Package | `woodmart.zip` | `parskala-main-3.9.9.zip` (nested) | `elementor.4.4.3.zip` | `elementor-pro-4.4.3-fa.zip` | `virgol-theme-2.0.0.zip` |
| Declared version | 7.5.1 | 3.9.9 | 4.4.3 | 4.4.3 | 2.0.0 |
| Detected version | 7.5.1 (`style.css`) | 3.9.9 (`style.css`) | 4.4.3 (`ELEMENTOR_VERSION`) | 4.4.3 (`ELEMENTOR_PRO_VERSION`) | 2.0.0 (`style.css`) |
| Type | theme | theme (+ child theme) | plugin | plugin | theme |
| Author | **AbzarWP.Com** | مسیر وردپرس / حسین اسماعیلیان | Elementor Ltd. | Elementor Ltd. | VIRGOL Team |
| Text domain | `woodmart` | `parskala` | `elementor` | `elementor-pro` | `virgol` |
| Declared licence | GNU GPL v3.0 | none in header | GPLv3 | GPLv3 (header) | GNU GPL v2 or later |
| Licence file in package | **none** | **none** | **none** | **none** | **none** |
| Origin | ThemeForest item, **repackaged by AbzarWP** | rtl-theme.com paid item | wordpress.org | Elementor account | in-house |

## 2. Platform requirements

| | WoodMart | ParsKala | Elementor | Elementor Pro | VIRGOL |
|---|---|---|---|---|---|
| Requires PHP | 7.4 | not declared | 7.4 | 7.4 | 7.4 |
| Requires WP | not declared | not declared | 6.8 | 6.8 | 6.5 |
| Tested up to | 6.5.2 | not declared | – | – | 6.8 |
| Plugin dependency | `woodmart-core` ≥ 1.0.43 (**absent**) | WooCommerce, ionCube loader, licence server | – | `elementor` ≥ 4.2 (recommended 4.4) | none (self-contained) |
| Parent theme | – | – | – | – | none (standalone by design) |
| WooCommerce templates | 70 | 118 | – | – | 3 |

## 3. Code volume

| | WoodMart | ParsKala | Elementor | Elementor Pro | VIRGOL |
|---|---:|---:|---:|---:|---:|
| Files | 3,680 | 2,352 | 3,710 | 1,429 | 198 |
| PHP | 830 | 1,617 | 2,267 | 937 | 136 |
| JS | 379 | 115 | 681 | 176 | 15 |
| CSS | 487 | 95 | 401 | 247 | 18 |
| JSON | 927 | 13 | 76 | 7 | 0 |
| Translations (po/mo/pot) | 3 | 52 | 0 | 2 | 2 |
| Font families | 12 | 11 | – | – | uses system stack |
| Elementor-related PHP | 150 | present (`inc/elementor`) | – | – | 1 registrar + 4 widgets |
| Admin PHP | 1,961 (`inc/admin`) | `inc/codestar-framework` + modules | – | – | `app/Admin` |

## 4. Protection / encoding status

| | WoodMart | ParsKala | Elementor | Elementor Pro | VIRGOL |
|---|---|---|---|---|---|
| Encoded PHP | **8 SourceGuardian** (`abzarwp/`) | **15 ionCube**, incl. `functions.php` | 0 | 0 | **0** |
| External licence check | injected `abzarwp` updater → sourceguardian.com | `RTL_License_634adbbc671cf2c4.php` → rtl-theme.com | no | licence service (optional) | no |
| Readable business logic | yes, except `abzarwp/` | **no** for auth/OTP/firewall/order-email/story/prkwoocfem | yes | yes | **yes, all of it** |

## 5. Runtime status (verified in a real WP 7.2 / PHP 8.3 install)

| | Result |
|---|---|
| WoodMart 7.5.1 | **FAILS to boot.** Every request dies in `abzarwp/abzarwp-v14.php`: "requires a SourceGuardian loader `ixed.8.3.ems`". Site is unusable, admin included. |
| ParsKala 3.9.9 | Not yet activated (needs WooCommerce + ionCube + licence). Activation is a Phase-I item. |
| Elementor 4.4.3 | Not yet activated (Phase-I item). |
| Elementor Pro 4.4.3 | Not yet activated (Phase-I item). |
| VIRGOL 2.0.0 | **Boots clean**: 39,029 bytes, RTL `fa-IR`, design tokens emitted, 0 PHP notices. |

## 6. Version-drift notes

- WoodMart 7.5.1 is an **old** build (current official release is in the 8.x line). Any foundation work on 7.5.1 will need a re-verification pass when the official current package arrives.
- Elementor Pro 4.4.3 requires Elementor core **≥ 4.2** (recommended 4.4) — the supplied 4.4.3 core satisfies this exactly; do not downgrade core independently of Pro.
- ParsKala 3.9.9 is **not HPOS-compatible** (vendor statement). Orders must stay on legacy post-meta storage while ParsKala is in play; this is recorded as a hard constraint, never silently toggled.
- VIRGOL 2.0.0 declares "no mandatory plugin, no parent theme". Adopting it as the unified layer therefore does not itself introduce a dependency — but it also means it currently duplicates storefront features that WoodMart already owns, which is the central Phase-C/D question.
