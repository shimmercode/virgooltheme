# REPOSITORY ARCHITECTURE

Audited: 2026-12-19
Two parts: **(A) what the repository actually is today**, and **(B) the architecture the unified theme must have** given the audit findings.

---

## Part A — Current repository architecture (factual)

```
/home/user/virgooltheme
├── .git/                 # shallow clone, 1 commit, 3 objects, 2 KiB pack
│   ├── shallow           # single-commit shallow boundary
│   └── packed-refs       # origin/main -> ddc5438
├── README.md             # 14 bytes: "# virgooltheme"
└── docs/project/         # created during Phase 0 (this audit)
```

- **Build system:** none.
- **Dependency manifest:** none (`composer.json`, `package.json` absent).
- **Coding standards / lint config:** none (`.editorconfig`, `.phpcs.xml`, `.eslintrc` absent).
- **CI:** none (`.github/` absent).
- **Ignore rules:** none (`.gitignore` absent — must be added before any build/runtime artefacts are generated).
- **Licence:** none (must be added; GPL-required for a WordPress theme).
- **Branch model:** `main` = baseline; `arena/72f399f0-virgooltheme` = working branch.

## Part B — Target architecture for the unified theme (design, not yet implemented)

Constrained by: GPL compliance, "one installable zip", WooCommerce as commerce engine, Elementor as design environment, no parent theme, no WoodMart/ParsKala code, Persian/RTL first-class.

```
virgol/                               (theme root == zip root == "virgol-theme")
├── style.css                         theme header + base layer import
├── functions.php                     thin bootstrap only
├── index.php / front-page.php / ...
├── inc/
│   ├── Core/                         bootstrap, container, module registry, lifecycle
│   │   ├── Bootstrap.php  Module.php  Modules.php  Container.php
│   │   └── Compat.php                WP/Woo/Elementor version gates, HPOS, PHP version
│   ├── Support/                      helpers: assets, cache, logger, sanitizer, i18n, dates(Jalali)
│   ├── Options/                      option schema, defaults, sanitisation, import/export
│   ├── Admin/                        control centre screens + REST endpoints
│   ├── Builder/                      header/footer/before-after-content builders
│   │   ├── Header/  Footer/  Rows/  Elements/   (logo, nav, search, cart, account, wishlist…)
│   ├── Woo/                          commerce layer
│   │   ├── Templates.php             template loader + override resolution
│   │   ├── ProductCard.php           canonical card renderer (layouts, badges, swatches)
│   │   ├── Loop.php  Archive.php  Single.php  Gallery.php
│   │   ├── Ajax/                     add-to-cart, filters, quick view, mini-cart fragments
│   │   ├── Modules/                  Wishlist, Compare, RecentlyViewed, Swatches, Labels, Brands
│   │   └── templates/                overrides of woocommerce/* (GPL-noted)
│   ├── Elementor/                    widgets, controls, dynamic tags, template hooks
│   │   ├── Widgets/  Controls/  DynamicTags/  Documents/  DisplayConditions/
│   ├── Modules/                      opt-in commerce modules (wallet, otp, shipping, marketing)
│   ├── Demo/                         importer, manifests, presets
│   └── Integrations/                 Elementor Pro (optional), WPML/Polylang, cache plugins
├── templates/                        non-Woo page templates, partials
├── assets/
│   ├── css/  js/  fonts/  icons/  img/
│   └── src/                          unbuilt sources + build config
├── languages/                        virgol.pot, fa_IR.po/.mo
├── tests/                            lint + integration harness (see DEPENDENCY-MAP §5)
├── docs/                             project docs (this set), user docs, notices
├── LICENSE  readme.txt  THIRD-PARTY-NOTICES.md  CHANGELOG.md
└── .gitignore  .editorconfig  .phpcs.xml.dist
```

### Architectural rules (enforced from the first commit)

1. **One canonical implementation per subsystem.** No second product-card renderer, no second cart logic, no parallel option store.
2. **Business logic outside templates.** Templates render; services compute.
3. **Conditional loading.** Each module declares its assets and only enqueues where it renders.
4. **Everything optional degrades.** No Elementor → PHP-rendered homepage sections still work. No WooCommerce → theme still boots, shop UI dormant. No Elementor Pro → Pro-only features off, no fatals.
5. **Security by construction.** Every AJAX/REST handler: nonce + capability + sanitised input + escaped output. Uninstall/upgrade paths idempotent.
6. **RTL-first.** Logical CSS properties (`margin-inline-start`, `inset-inline`), `dir`-aware utilities, no hard-coded `left/right` in components.
7. **i18n ready.** All strings via `__()/_e()` with `virgol` text domain; no concatenated sentences.
8. **Testable.** Pure services behind interfaces so they can be exercised without a full browser.

### Canonical-implementation decisions (Phase 2 input)

Because neither WoodMart nor ParsKala code may be shipped, the "canonical base" for each subsystem is VIRGOL's own implementation, informed by the *documented behaviour* of both products:

| Subsystem | Canonical choice | Rationale |
|---|---|---|
| Header/footer composition | VIRGOL row/element builder with JSON-stored layouts | Equivalent capability to WoodMart's builder, GPL-clean |
| Product cards | Single renderer with layout variants + hooks | Avoids the duplication both sources suffer from |
| Archive filtering | WooCommerce native queries + REST endpoint + URL state | Native, cache-friendly, no third-party filter plugin |
| Quick view / cart drawer | WooCommerce AJAX + fragments | Uses WC's own cart pipeline (single source of truth) |
| Swatches | Attribute-term meta + WC variation form integration | Term-meta storage, no duplicate attribute model |
| Wallet/OTP/shipping (ParsKala domain) | VIRGOL modules with explicit DB tables + ledger | Financial accuracy requirement of §8 |
| Elementor widgets | Extend `\Elementor\Widget_Base`, one `Controls` trait | Reuse Elementor APIs, no parallel control system |

**Status: Part A Audited · Part B Planned.**
