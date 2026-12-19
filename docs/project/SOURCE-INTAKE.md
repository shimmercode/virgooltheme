# SOURCE INTAKE

How to hand over the WoodMart / ParsKala / Elementor sources so integration can start, and what happens to them afterwards.

---

## 1. Preferred delivery: attach to this workspace

Upload the packages from your own licensed downloads into the session (drag-and-drop into the chat / workspace). They land outside Git and are not published.

Place them under (or let me place them under):

```
sources/
├── woodmart-theme-7.5.1.zip        # from ThemeForest download: the "All files & documentation" or the installable theme zip
├── woodmart-core-7.5.x.zip         # woodmart-core plugin bundled with the theme
├── parskala-3.9.9.zip              # the purchased package from RTL-Theme
├── elementor.zip                   # optional
└── elementor-pro.zip               # optional (your subscription)
```

Naming only needs to contain the keywords — `tools/sources-verify.sh` matches on `woodmart`, `woodmart-core`, `parskala`, `elementor`, `elementor-pro`.

`sources/` is git-ignored. Do not commit those files.

## 2. Alternative delivery: private repository

If the packages are already in a private repo or on a private host:

1. Make the repo private, then either grant this account access, or
2. Upload the ZIPs there and give me the exact URL and any subdirectory.

**Do not** use a public repo, a "GPL club" bundle, a nulled/pre-activated build, or a mirrored copy of the themes found on GitHub. Those would break both the licences and the update path.

## 3. Also required: make this repository private

`shimmercode/virgooltheme` is public. Once the sources are integrated, the build will contain licensed proprietary code (WoodMart derivative + ParsKala modules). Storing that in a public repo is publication — the exact thing both licences forbid, even for internal use.

Before integration is committed:

- GitHub → repository → Settings → General → Danger zone → **Change visibility → Private**.

Until that happens I can stage integration work locally but must not commit it here.

## 4. What happens after the files arrive

1. **Inventory** — `tools/sources-verify.sh` records, for each package: archive SHA256, theme/plugin version headers, file and PHP file counts, presence of `woocommerce/` overrides, `inc/`, Elementor code and ionCube-protected files.
2. **Source reading** — for each subsystem in `docs/integration/SOURCE-INTEGRATION-MATRIX.md`, locate the real implementation, its hooks, options, DB tables and template overrides, and record actual file paths.
3. **Canonical selection** — per subsystem, decide reuse / adapt / merge / rebuild with a written reason (Directive §2 and §5).
4. **Integration order** (dependency-aware):
   1. WoodMart base + bootstrap + theme options + asset pipeline (the foundation everything else touches)
   2. Header/Footer builders, mega menu, navigation
   3. WooCommerce templates, product card, archive, single product
   4. Commerce interactions: quick view, cart drawer, swatches, wishlist, compare
   5. ParsKala commerce modules (wallet, OTP/SMS, invoices, shipping) with HPOS disabled or adapted
   6. Elementor + Pro widgets on top of the integrated base
   7. VIRGOL-specific design system/admin layered over the above
5. **Runtime testing** — real WordPress + WooCommerce + Elementor (needs the network allowlist change; see `SOURCE-ACCESS-AUDIT.md` §5).

## 5. Licence bookkeeping you must supply

The per-site limits are purchase obligations, not code:

| Source | Sites covered by your current purchase | Sites this build will serve |
|---|---|---|
| WoodMart | 1 production site + 1 staging domain | ? |
| ParsKala | 1 domain | ? |

If VIRGOL will run on more than one site, one licence per additional site is required before deployment. Record the answer in `docs/project/RELEASE-CHECKLIST.md`.

## 6. Files I will not accept

| Item | Reason |
|---|---|
| Nulled / "GPL club" WoodMart or ParsKala builds | Licence breach; also breaks updates/support and may contain modified code |
| ParsKala with decrypted ionCube sections | Explicitly prohibited by your directive §2 |
| Public-repo copies of either theme | Redistribution |
| A different theme offered as a substitute | Integration would be fiction |
