# SOURCE ACCESS AUDIT

Date: 2026-12-19 (re-run after the internal-use directive)
Purpose: resolve the "GitHub source access discrepancy" before any further integration work, and state exactly what is missing and what access is required.

**Result: none of the named sources are reachable from this environment. Nothing was invented this round; no theme feature code was written.**

---

## 1. What was checked, and how

| Check | Command | Result |
|---|---|---|
| Authenticated identity | `gh api /user` | `shimmercode` (token `GH_TOKEN`) |
| Organisations | `gh api /user/orgs` | **none** |
| All repos visible to the token, any visibility | `gh api "/user/repos?per_page=100&affiliation=owner,collaborator,organization_member"` | 7 repos, **all public**, none related to this project's sources |
| Every ref on the project remote | `git ls-remote origin` | exactly 2 branches, 0 tags |
| Repos named after the sources | `gh api "/repos/shimmercode/<name>"` for woodmart, WoodMart, woodmart-7.5.1, woodmart-core, parskala, ParsKala, parskala-3.9.9, virgol, VIRGOL, elementor, elementor-pro | **404 for all 11** |
| GitHub search | `/search/repositories?q=woodmart+in:name+user:shimmercode` and parskala equivalent | **0 results** |
| Gists | `gh api /gists` | 0 |
| Recursive tree scan of every other repo, all branches | `git/trees/HEAD?recursive=1` + path grep for `woodmart`, `parskala`, `style.css`, `functions.php`, `woocommerce/`, `elementor` | **0 matches in all 6 repos** |
| Nested archives opened | `roshan` → `salon.izadishop.ir_2.zip`; `maryam-roshan` → `MARYAM ROSHAN.zip` | Laravel/PHP salon applications. **No WordPress themes, no WoodMart, no ParsKala** |
| Release assets | `gh api /repos/shimmercode/<repo>/releases` | nimkat has 19 releases, **all without assets**; others have none or empty |
| Workspace outside the repo | `find /home/user -maxdepth 4 -name '*.zip\|*.rar\|*.7z\|*.tar.gz'`; directory scan for `*woodmart*`, `*parskala*`, `*elementor*` | **nothing** |
| Upload staging area | `/tmp/arena-workspace`, `/tmp` | nothing source-related |

## 2. The project repository itself

```
origin  https://github.com/shimmercode/virgooltheme.git
refs/heads/main                          ddc5438  (single commit, README.md only)
refs/heads/arena/72f399f0-virgooltheme   cf09832  (this session's work)
tags                                     none
```
Visibility: **public**. Size: 0 KB at creation.

## 3. Repos that do exist on the account (complete list)

| Repo | Content actually inside | Relevant to VIRGOL? |
|---|---|---|
| `virgooltheme` | 1 commit, `README.md` (14 B) at baseline; this session's work on the arena branch | Only this project |
| `nimkat` | agent-skill/config tree (`.claude/skills/**`), 1,192 entries, 0 PHP files | No |
| `maryam-roshan` | `MARYAM ROSHAN.rar` + `.zip` → Laravel salon app (controllers, routes, .env) | No |
| `roshan` | `salon.izadishop.ir_2.zip` → Laravel salon app (routes, modules) | No |
| `VIRACRM` | `README.md` (9 B) only — the 193 MB is repository bloat, not content | No |
| `SAasmenu` | `README.md` (10 B) only — 88 MB is repository bloat | No |
| `menusaas` | empty | No |

## 4. Exact missing items

### 4.1 Repositories / URLs that do not exist (HTTP 404)

```
https://github.com/shimmercode/woodmart         404
https://github.com/shimmercode/WoodMart         404
https://github.com/shimmercode/woodmart-7.5.1   404
https://github.com/shimmercode/woodmart-core    404
https://github.com/shimmercode/parskala         404
https://github.com/shimmercode/ParsKala         404
https://github.com/shimmercode/parskala-3.9.9   404
https://github.com/shimmercode/virgol           404
https://github.com/shimmercode/VIRGOL           404
https://github.com/shimmercode/elementor        404
https://github.com/shimmercode/elementor-pro    404
```

### 4.2 What is needed, precisely

| # | Needed | Why it is needed | Acceptable delivery |
|---|---|---|---|
| 1 | **WoodMart 7.5.1 theme package** (the `woodmart/` theme folder, including `woocommerce/` overrides, `inc/`, `js/`, `css/`, language files) | Every Phase 4 subsystem (header/footer builder, product cards, archive, single product, quick view, swatches, wishlist stub, mega menu) lives here | Attach the ZIP from the ThemeForest download to this workspace, **or** push it to a **private** repo and grant access |
| 2 | **WoodMart Core plugin** (`woodmart-core`, the bundled companion plugin, 7.5.x) | Post types, shortcodes, Elementor widget set and many theme features are implemented in it, not in the theme | same |
| 3 | **ParsKala 3.9.9** (theme; and its bundled plugin/module folder if the package contains one) | Phase 5: wallet, mixed payment, OTP/SMS, invoices, shipping labels, filters | same |
| 4 | **Elementor** current version | Reference source for the extension APIs the widgets must use | optional — obtainable, but blocked here (see §5) |
| 5 | **Elementor Pro** current version (you own a subscription) | Pro compatibility layer + display conditions; GPLv3 so it may be reused internally | same |
| 6 | **Prior VIRGOL history**, if any exists outside this repo | You mentioned "existing VIRGOL source and development history"; this repository has none | its repository URL, or the archive |
| 7 | Access to any **private** repo holding the above | The token currently sees owner repos only, no orgs, no private repos | add the repo to this account / grant collaborator access, or attach the files |

### 4.3 The one hard constraint on delivery

`shimmercode/virgooltheme` is **public**. Committing WoodMart or ParsKala code into it would *publish* proprietary source — the exact act both licences prohibit, regardless of internal use. So:

- **Preferred:** attach the ZIPs to this workspace conversation. They stay out of Git (a `.gitignore` rule for `sources/` is already prepared).
- **Alternative:** a **private** repository, then either grant this token access or upload the ZIPs there and tell me the URL.
- **Not acceptable:** public repos, "GPL club" / nulled copies, or mirrored copies of the themes found on GitHub — these are unlicensed copies and, for ParsKala, would also mean shipping a build with broken ionCube licensing.

## 5. Environment access gaps (separate from the sources)

| Gap | Consequence | Fix |
|---|---|---|
| `wordpress.org` and `downloads.wordpress.org` not allowlisted; GitHub release assets redirect to a blocked host | WooCommerce and Elementor **cannot be installed**, so no runtime test of commerce/widget code. WordPress itself was installed from the GitHub mirror and does run | allowlist `wordpress.org`, `downloads.wordpress.org` (and `release-assets.githubusercontent.com`), or drop the plugin ZIPs into the workspace |
| No browser in the sandbox | No screenshots, no responsive checks (320→1920), no JS execution, no Core Web Vitals | provide a browser-capable preview environment |
| No MySQL/MariaDB | SQLite drop-in is used in its place (fine for functional tests, not identical for query-level work) | optional: provide a MySQL service |

## 6. What I did **not** do

- I did not substitute another theme, another person's mirror, or a "similar" codebase for the named sources.
- I did not write further replacement implementation of WoodMart/ParsKala features while the sources are unverified.
- I did not alter or discard the existing foundation — commit `cf09832` is intact on this branch.

## 7. Immediate next action once sources land

`tools/sources-verify.sh` inventories and hashes whatever is supplied (version headers, file counts, ionCube detection, archive integrity) so integration starts from verified inputs. See `docs/project/SOURCE-INTAKE.md`.
