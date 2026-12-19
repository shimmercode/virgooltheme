# MASTER SOURCE INVENTORY

Audited: 2026-12-19
Method: direct inspection of the repository, its git object store and history, the GitHub API for the owner's account, plus licensing research on the named third-party products.

Status vocabulary (Directive §17): `Audited` · `Planned` · `Implemented` · `Integrated` · `Runtime tested` · `Browser verified` · `Release accepted` · `Blocked (<reason>)`

---

## 1. Sources the Directive names, and whether they actually exist here

| # | Source named in Directive | Version expected | Present in repo? | Evidence | Status |
|---|---|---|---|---|---|
| 1 | WoodMart theme | 7.5.1 | **No** | repo has 1 file (`README.md`, 14 B); 1 commit | Blocked (source absent) |
| 2 | WoodMart Core plugin (bundled with WoodMart) | 7.5.x | **No** | same | Blocked (source absent) |
| 3 | ParsKala theme/plugin | 3.9.9 | **No** | same | Blocked (source absent) |
| 4 | Elementor | any | **No** | same | Blocked (source absent) |
| 5 | Elementor Pro | any | **No** | same | Blocked (source absent) |
| 6 | Existing VIRGOL theme + dev history | any | **No** | single commit `ddc5438` "Initial commit"; 3 git objects total; no branches/tags/stashes | Blocked (source absent) |
| 7 | Documentation / assets / templates / tests / libraries | any | **No** | same | Blocked (source absent) |

Full baseline evidence: `docs/project/INITIAL-BASELINE.md`.

**Consequence:** Phase 0's required activity ("inspect all repositories, identify commit histories, directory structures, PHP/JS/CSS architecture, template override systems, database schemas, AJAX actions, hooks, build systems, tests") cannot be performed on sources that are not present. There are no file paths to cite because there are no files. Any document claiming otherwise would be fabricated, which Directive §1.4 forbids.

## 2. What each source actually is (verified externally)

Because the sources are absent, their identity, content and licensing were verified from primary/external references so the project can make correct architectural and legal decisions.

### 2.1 WoodMart (XTemos Studio)

- Product: premium multipurpose WooCommerce theme, sold **only** on ThemeForest (item 20264492).
- Price/current state (item page, checked 2026-12): Regular License **$69**, Extended License **$3,999**, 6-month support, updates with licence.
- Documented feature set that the Directive wants to reuse: theme settings panel (500+ options), header/footer/single-product builders, AJAX shop filters + AJAX search, product layouts, variation swatches, quick view, wishlist, compare, side cart, ~40 WooCommerce template overrides, one-click demo import, bundled "WoodMart Core" plugin, Elementor widgets.
- Distribution model: encrypted/licence-gated update channel; copies from "GPL clubs"/pre-activated builds are explicitly unsupported by the vendor and cannot receive updates.
- **Reuse verdict: NOT reusable in a redistributed product.** See `LICENSE-AND-DISTRIBUTION-AUDIT.md` §2.

### 2.2 ParsKala (پارس کالا)

- Product: Persian WooCommerce theme, sold on **RTL-Theme (راست چین)**, ~995,000 Toman, licence limited to **one domain at a time**.
- Documented feature set the Directive wants: 40+ Elementor widgets, 8 demos, SMS OTP login/registration modal (9 Iranian SMS providers), wishlist, compare, product Q&A, price-history chart, invoice / proforma / shipping-label generation (PDF), multi-vendor support (Dokan), grid/list archive modes, advanced attribute filters, Persian localisation, RTL.
- Known technical facts from the vendor FAQ: the licence-related portions are **ionCube-encoded**; the rest of the source is open; HPOS (WooCommerce High-Performance Order Storage) is **not** supported as of that version.
- Nulled/"بدون لایسنس" redistributions exist on third-party sites. They are unlicensed, frequently modified, and out of scope by Directive §1.3.
- **Reuse verdict: NOT reusable in a redistributed product.** See `LICENSE-AND-DISTRIBUTION-AUDIT.md` §3.

### 2.3 Elementor / Elementor Pro

- Elementor core: free, **GPLv3**.
- Elementor Pro: **GPLv3** software, obtained via paid subscription; the *services* around it (template library, support, updates, hosted assets) are proprietary and subscription-bound. Elementor's Terms state both the plugin and Pro are GPLv3, while the Services and Template Library are Elementor Ltd property.
- Practical consequence for VIRGOL: VIRGOL may extend Elementor freely (widgets, controls, dynamic tags, template display conditions) and must never *require* Elementor Pro or redistribute Pro's proprietary library content.
- **Reuse verdict: reusable as an integration target (API/extension level); not to be shipped inside VIRGOL.**

### 2.4 WordPress / WooCommerce

- WordPress: GPLv2+. WooCommerce: GPLv3+. Both are legitimate integration targets and may be extended, and GPL-compatible code may be reused with attribution.
- These are the only two of the six "sources" that VIRGOL can build on unconditionally.

## 3. Inventory of the repository itself (the only on-disk source)

| Path | Type | Bytes | Notes |
|---|---|---|---|
| `README.md` | file | 14 | content: `# virgooltheme` |
| `docs/project/*` | this audit set | — | created in this phase |

No PHP, JS, CSS, JSON, image, font, SQL, or test files exist. There is no `style.css`, no `functions.php`, no `inc/`, no `assets/`, no `.gitignore`, no `LICENSE`, no `composer.json`, no `package.json`.

## 4. Inventory of the owner's account (search for misplaced sources)

`gh repo list shimmercode` → 7 public repositories: `virgooltheme`, `nimkat`, `maryam-roshan`, `VIRACRM`, `roshan`, `SAasmenu`, `menusaas`.
Top-level inspection of `nimkat` (agent skills, `.claude/skills/**`) and `maryam-roshan` (two archives). None is WoodMart, ParsKala, Elementor, or a prior VIRGOL theme. No fork relationship to any of the named products exists on the account.

## 5. Phase 0 conclusion

| Directive item | Result |
|---|---|
| "Inspect all repositories" | Done — only `virgooltheme` (empty) and the owner's unrelated repos exist |
| "Identify versions, tags, histories, structures" | Nothing to identify: 1 commit, 0 tags, 1 file |
| "Inspect the entire existing VIRGOL history" | Done — there is no history and no VIRGOL code |
| "Inspect actual implementation, not READMEs" | Done — the implementation does not exist |
| Licensing risks documented | Done — `LICENSE-AND-DISTRIBUTION-AUDIT.md` |
| "No implementation work falsely reported as completed" | Honoured — no implementation claimed |

**Overall Phase 0 status: Audited (with two blocking findings recorded).**
