# SOURCE DEPENDENCY MAP

> Phase-1 deliverable for directive §2. Complements `SOURCE-ARCHITECTURE.md`: this file is about *what each package needs in order to run at all*, and what the project must therefore carry.

## 1. Runtime dependency graph (as delivered)

```
WordPress 7.2 (verified) ── PHP 8.3 (verified) ── SQLite/dbDrop-in (verified)
│
├── WooCommerce  (NOT SUPPLIED — GPL, installable) ................ REQUIRED by
│     ├── ParsKala 3.9.9         (118 WC templates, declares WC-only purpose)
│     ├── WoodMart 7.5.1         (70 WC templates, WC product/cart hooks)
│     └── VIRGOL 2.0.0           (3 WC template overrides, optional-safe)
│
├── Elementor 4.4.3 (GPL) ........................................ REQUIRED by
│     ├── Elementor Pro 4.4.3    (header: Requires Plugins: elementor, core ≥4.2)
│     ├── WoodMart               (inc/integrations/elementor/*, 150 PHP files)
│     ├── ParsKala               (inc/elementor/*)
│     └── VIRGOL 2.0.0           (integrations/WidgetRegistrar.php + 4 widgets)
│
├── Elementor Pro 4.4.3 .......................................... OPTIONAL
│     (Theme Builder, display conditions, dynamic tags, form/popup widgets)
│
├── woodmart-core plugin ≥ 1.0.43 ................................ **MISSING**
│     WoodMart's own header/library layer; theme is crippled without it
│
├── SourceGuardian loader (ixed.8.3.*) ............................ **forbidden grey zone**
│     Only needed because `abzarwp/` (redistributor's billing module) is encoded
│
├── ionCube loader + rtl-theme.com licence server ................. **external, mandatory**
│     ParsKala's `functions.php` is encoded; licence file validates the domain
│
└── ParsKala's SMS/OTP gateway providers (kavenegar/ippanel/…) ..... external HTTP
      configured through `inc/PRKSMSApp/*` + `inc/prk-sms/*`
```

## 2. Hard blockers per package

| Package | Blocker | Consequence |
|---|---|---|
| WoodMart 7.5.1 (AbzarWP) | SourceGuardian `die()` in `abzarwp/abzarwp-v14.php` | theme serves **no page at all**; verified |
| WoodMart 7.5.1 (AbzarWP) | `abzarwp/` is a foreign, encoded module injected into `functions.php` | cannot be audited, cannot be removed without touching a third-party protection |
| WoodMart any | `woodmart-core` plugin absent | options framework, shortcodes, widgets, elementor integrations degrade or fail |
| ParsKala 3.9.9 | 15 ionCube files incl. `functions.php` | no source audit possible; cannot be modified, only used as shipped |
| ParsKala 3.9.9 | `RTL_License_*` domain validation | cannot be moved to an unlicensed domain; cannot be deactivated without violating §3 |
| ParsKala 3.9.9 | no HPOS support | WooCommerce must stay on legacy order storage while it is active |
| ParsKala 3.9.9 | 118 WC template overrides | conflicts with WoodMart's 70 overrides; only one theme's templates can be active |
| Elementor Pro | requires Elementor ≥ 4.2 | version lock-step with core 4.4.3 |

The last-but-two line is the decisive architectural constraint: **ParsKala and WoodMart are both full themes with mutually exclusive WooCommerce template sets.** They cannot both be the active theme. Only one of them can own the storefront.

## 3. Dependency-resolution options

| Option | Description | Verdict |
|---|---|---|
| A. WoodMart parent + VIRGOL child | Official WoodMart owns storefront/templates; VIRGOL adds settings, widgets, modules; WoodMart updates preserved; licence per site honoured | **chosen** (see ADR-0001) |
| B. ParsKala as the active theme + VIRGOL layer | Would need ParsKala's encoded `functions.php` to cooperate and would fight WoodMart over templates; no source access | rejected |
| C. Merge ParsKala + WoodMart templates into one theme | Requires editing encoded files; creates an unmaintainable fork | rejected (§3, §14) |
| D. Keep VIRGOL 2.0.0 standalone | Ignores the "WoodMart is the primary foundation" directive and abandons WoodMart's mature feature set | rejected |

## 4. What the project must therefore carry

1. **WoodMart (official build) + `woodmart-core`** — foundation, unmodified, updates intact.
2. **VIRGOL child theme** — the unified environment (settings, design system, builders, Elementor widgets, RTL typography).
3. **VIRGOL Core plugin** — commerce modules taken from VIRGOL 2.0.0's `modules/` (wallet, OTP, loyalty, invoicing, campaigns, tracking, …) so they survive theme changes and are not trapped inside a theme.
4. **Elementor (+ optionally Pro)** — primary design tool.
5. **ParsKala** — *not* a dependency of the unified environment. It stays a licensed, unmodified, separately-installable product; its readable surfaces (`inc/parskala-*` hooks, options JSON, demo JSON) are reference material and migration source only. Where a ParsKala capability is required, the equivalent is delivered by a VIRGOL module with the same behaviour, because the original cannot be legally read or copied.
6. **No SourceGuardian loader, no ionCube bypass, no nulled-updater patching** anywhere in the delivered stack.

## 5. Third-party libraries carried inside the packages

- WoodMart `vendor/`-equivalent code is inlined under `inc/` (no Composer manifest shipped).
- ParsKala ships `vendor/` (Composer) plus `codestar-framework` (its options framework) — both inside the encoded-dependent theme.
- Elementor/Pro each ship their own `vendor/` and `assets/lib/` bundles (Swiper, eicons, select2, …) — GPL-compatible, no action needed.
- VIRGOL 2.0.0 ships **no** third-party bundle: 136 PHP files, hand-written, which is why it audits and boots cleanly.
