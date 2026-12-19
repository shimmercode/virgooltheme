# ADR-0001 — Unified environment architecture

- **Status:** accepted (supersedes the "foundation-first" assumption of the experimental `virgol/` 0.1.0 theme)
- **Date:** 2026-12-19
- **Context:** directive §4 (fixed architecture), §5–§10 (phases), §3 (no protection bypass)
- **Evidence:** `../project/SOURCE-INTAKE-REPORT.md`, `SOURCE-VERSION-MATRIX.md`, `SOURCE-DEPENDENCY-MAP.md`

## Decision

The unified VIRGOL environment is built as:

1. **WoodMart (official XTemos build) — parent theme, unmodified.** It owns the storefront: WooCommerce templates, header/footer builder, product cards, shop archive, quick view, swatches, brands, mega menu, Elementor widget library, demo importer, admin panel. It is never forked and never has its updater touched, so WoodMart updates and its per-site licence remain valid.
2. **VIRGOL child theme — the unified environment.** Settings surface, design system/typography, RTL layer, builder presets, Elementor widget extensions, demo presets. It adds and overrides; it does not re-implement storefront primitives.
3. **VIRGOL Core plugin — commerce modules.** Wallet, OTP auth, loyalty, invoicing, campaigns, order tracking, address book, favourites, price alerts, warranty, bundles, abandoned cart, postal labels. Living in a plugin (not the theme) so they survive theme switches, are testable independently, and follow the WooCommerce extension convention.
4. **Elementor (+ Pro when licensed) — the primary design tool.** No new builder.
5. **ParsKala — reference and optional companion, never a dependency of the unified stack.** It stays installed as the licensed, unmodified product wherever its licence covers the domain. Its readable parts (options/demo JSON, hook names, templates) inform behaviour parity; its 15 ionCube files are never edited, decoded or bypassed.

## Why

| Evidence | Consequence |
|---|---|
| WoodMart 7.5.1 as delivered **dies on every request** (`abzarwp/abzarwp-v14.php` needs SourceGuardian `ixed.8.3.*`) | it cannot be the base *as delivered*; the official package is required (blocker G-2) |
| WoodMart is the mature 830-PHP storefront with 70 WC templates, 23 header elements, 34-file header builder, 150 Elementor files | it must own the storefront — rewriting it is exactly what §4 forbids |
| ParsKala's `functions.php` is ionCube-encrypted; its licence file validates the domain | `parskala` cannot be read, merged, forked or flattened; it can only be *used* as shipped |
| WoodMart (70) and ParsKala (118) both ship mutually exclusive WooCommerce template trees | two themes cannot both own the storefront; one must be the active theme |
| VIRGOL 2.0.0 is 136 PHP, all readable, GPLv2+, and **boots clean** (39,029 B, RTL, 0 notices); its 4 Elementor widgets register successfully against Elementor 4.4.3 (156 types) | it is the only source whose business logic can be legally extended — so it supplies the unified layer, not a competing theme |

## Rejected alternatives

- **ParsKala as the base** — needs decryption to extend; fights WoodMart for templates; licence-bound to one domain.
- **Merging ParsKala + WoodMart templates into one theme** — requires editing protected files, creates an unmaintainable fork, violates §3 and §4.
- **Continuing the `virgol/` 0.1.0 experimental theme** — it duplicates primitives WoodMart already ships (cards, archive, header builder) and was written before the real sources were visible. Its non-duplicating parts (options/admin UX, i18n scaffolding, test harness) are harvested into the child theme; the rest is retired to `archive/` rather than deleted.
- **Adding the SourceGuardian loader so the AbzarWP build runs** — would execute an unverifiable third-party billing module on the user's sites and still leaves no licence for the WoodMart item.

## Consequences

- One coherent UX: WoodMart admin + VIRGOL settings page (single nav entry), one design-token layer, one typography/RTL configuration, one demo importer surface.
- Duplicate systems are resolved by ownership: **WoodMart owns storefront rendering; VIRGOL owns settings, design tokens and commerce modules.** Where WoodMart already implements a feature (wishlist, compare, quick view, swatches), VIRGOL does not re-implement it — it configures and styles it. VIRGOL modules must therefore detect a WoodMart-provided feature and defer.
- Blocked until the official WoodMart package + `woodmart-core` arrive: everything that must be *verified* against a booting WoodMart (Phases C, E, F, G). Work that can proceed now: VIRGOL Core module extraction, child-theme skeleton, Elementor integration verification (already started — 4 widgets verified), ParsKala behaviour parity mapping from readable surfaces, docs and tests.
- ParsKala's HPOS limitation propagates to the unified environment: while ParsKala is installed, WooCommerce stays on legacy order storage. No silent HPOS toggle. Documented as a known limitation.

## Open items

1. Official WoodMart 7.5.1+ package and `woodmart-core` ≥ 1.0.43 (blocker G-1/G-2).
2. Repository visibility must be made private by the owner (agent token returns `403`).
3. Decide whether ParsKala is installed per site at all; if yes, its licence domains must be enumerated so the unified stack never assumes it is present.
