# ROADMAP

Updated: 2026-12-19 (re-planned for internal use only)

**Strategy change:** the product is for the owner's own sites, so WoodMart's derivative-work right (cl. 6) applies. VIRGOL is planned as a **single theme that contains a licensed WoodMart base plus VIRGOL's integration layer**, with ParsKala's permitted modules folded in and Elementor/Pro integrated through their APIs. Not a WoodMart-free rewrite. See `LICENSING-INTERNAL-USE.md` §6.

**Hard gate:** integration cannot begin until the sources are supplied (`SOURCE-ACCESS-AUDIT.md`) and the repository is private (`BLOCKERS.md` B-006).

## Phase status board

| Phase | Scope | Status | Notes |
|---|---|---|---|
| 0 | Repository discovery | **Audited** | Sources absent (B-001); baseline + inventory recorded |
| 1 | Deep source audit / feature matrix | **Blocked (source absent)** | WoodMart/ParsKala described from public documentation only; there is no source to audit (B-001, `SOURCE-ACCESS-AUDIT.md`). The source integration matrix will be filled from real file paths once packages arrive — it is deliberately not fabricated in advance |
| 2 | Unified architecture | **Planned** (design written) | `REPOSITORY-ARCHITECTURE.md` Part B + this roadmap; no formal review gate yet |
| 3 | Core integration | **Implemented + Runtime tested** | Bootstrap, container, modules, options, i18n, RTL, assets, security helpers |
| 4 | Commerce ecosystem (WoodMart domain) | **Blocked (source absent)** | The 0.1.0 foundation contains an independent header/footer builder, product-card renderer, toolbar, quick view, wishlist and swatches. Under the internal-use directive these are **superseded by WoodMart's original implementations** once the source is supplied — they will be replaced by reuse, not extended. Runtime testing of the current code is blocked anyway (B-004) |
| 5 | ParsKala commerce domain | **Blocked (source absent)** | Wallet, mixed payment, OTP/SMS, shipping/labels, invoices, campaigns, loyalty — to be integrated from the supplied package, ionCube intact, HPOS off (B-002) |
| 6 | Elementor ecosystem | **Partially implemented** | Category + base widget + 2 widgets (Products, Section title) with content/style/responsive controls. Remaining widget library: **planned** |
| 7 | Design system + admin | **Implemented (first pass)** | Tokens, presets, Persian font system, admin control centre with live status. `theme.json`, dark preset, multi-preset library: **planned** |
| 8 | Demos + importer | **Not implemented** | 15 demos + importer with idempotency and media handling |
| 9 | Customer experience | **Not implemented** | Lists, loyalty, alerts, abandoned cart, bundles, FBT |
| 10 | Motion + front-end quality | **Partially implemented** | Transitions, reduced-motion support, hover/focus states; browser verification **blocked** (B-003) |
| 11 | Performance/security/compat | **Partially implemented** | Conditional asset loading, deferred JS, emoji cleanup, HPOS-aware, nonce+capability+escaping discipline. Full audits and measurements: **blocked** (no browser) |
| 12 | QA matrix | **Partially executed** | See `docs/qa/QA-REPORT-2026-12-19.md`. Browser/responsive and WooCommerce/Elementor journeys **blocked** (B-003, B-004) |
| 13 | Release engineering | **First package built** | `dist/virgol-theme.zip` + SHA256, changelog, readme, licence, third-party notices. Release acceptance **not claimed** |

## Next engineering steps (ordered, dependency-aware)

0. **Unblock input**: supply WoodMart 7.5.1 + WoodMart Core, ParsKala 3.9.9 (and Elementor/Pro for reference); make the repository private. Run `tools/sources-verify.sh`, then fill `docs/integration/SOURCE-INTEGRATION-MATRIX.md` from real paths.
1. **Close B-004** (allowlist WooCommerce/Elementor builds) → run commerce journey tests A–F and widget rendering.
2. **Shop archive depth**: AJAX price/attribute filters with URL state, active filter chips, load-more/infinite scroll, mobile filter drawer.
3. **Single-product builder**: gallery layout options, sticky ATC bar, tabs/accordion, related/upsell blocks, trust + shipping panels.
4. **Wishlist/compare/recently-viewed as first-class modules** with a shared storage service (current wishlist is endpoint-level only, no page/shortcode).
5. **Elementor widget library** grown from real needs (product carousel, categories, brands, countdown, newsletter, testimonials, account links), each with full control groups and dynamic tags.
6. **Mega menu** (multi-column, image/banner slots) on top of the existing nav renderer.
7. **`theme.json`** adoption + multi-preset design system.
8. **Demo importer** with manifests, media sideloading, idempotent re-import and clean-up, then the 15 demo stores (original imagery).
9. **Commerce modules** (wallet ledger, OTP/SMS providers, shipping/slots, invoices) with real DB tables, migrations, idempotency and financial invariants — Phase 5's accuracy rules apply.
10. **Browser QA**: Playwright (or the platform's browser tooling) once available, capturing the responsive matrix and Core Web Vitals.

## Rules that must not be relaxed

- No WoodMart/ParsKala code or assets in the package (B-002).
- A setting without an observable effect is a defect.
- No feature marked complete without runtime evidence; "blocked" is a legitimate status.
- Financial features must move real transaction records, never display-only totals.
