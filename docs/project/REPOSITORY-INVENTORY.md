# REPOSITORY INVENTORY

> Phase 01 deliverable. Measured 2026-12-19 on branch `arena/72f399f0-virgooltheme`.

## 1. Repository

- Remote: `https://github.com/shimmercode/virgooltheme.git` (visible; push via `gh` token works, visibility change returns **403**).
- Working branch: `arena/72f399f0-virgooltheme`, branched from `ddc5438`.
- Base `main` received four web-upload commits: `c6b267d`, `e4ee6f7`, `4dbc09e`, `e2625cf` (the five source archives + README at repo root).
- Merge into the working branch: `9bfce01` (`--no-ff`), preserving `cf09832` and `fe1d47a`.
- Milestones since: `c429365` (source intake + ADR-0001), `6fc73b3` (VIRGOL Core plugin), `6de1ded` (independent theme pivot).
- No reset, no history rewrite, no deleted commits.

## 2. Top-level layout

| Path | Contents | Notes |
|---|---|---|
| `virgol/` | **the product theme** — VIRGOL 2.0.0 codebase, 198 files / 136 PHP | independent, no parent |
| `virgol-core/` | 71 PHP plugin: module layer for non-VIRGOL themes | inert while `virgol/` owns Core |
| `archive/virgol-0.1.0/` | the earlier experimental foundation, 57 files | preserved by `git mv`, not loaded |
| `dist/` | `virgol-theme.zip` + `.sha256` (0.1.0 build) | stale; must be rebuilt for the new theme |
| `tools/` | `build-zip.sh`, `sources-verify.sh` | build/verify helpers |
| `tests/harness/` | `php.mjs`, `render.mjs` | PHP-wasm runner + route renderer |
| `docs/project/`, `docs/source/`, `docs/architecture/`, `docs/integration/`, `docs/qa/` | audits, matrices, ADRs, QA | see index in §4 |
| root `*.zip` (5) | WoodMart, ParsKala, Elementor, Elementor Pro, VIRGOL 2.0.0 | 68 MB total; **must move to private storage** |

## 3. Source archives at root (identity verified in `docs/source/SOURCE-ARCHIVE-REPORT.md`)

| File | Bytes | Extracts to |
|---|---:|---|
| `woodmart.zip` | 18,796,479 | `woodmart/` (AbzarWP build, 8 SourceGuardian files) |
| `parskala-main-3.9.9.zip` | 19,527,265 | `theme_package/` → nested `Theme/parskala3.9.9.zip` + child |
| `elementor.4.4.3.zip` | 24,823,714 | `elementor/` |
| `elementor-pro-4.4.3-fa.zip` | 3,738,039 | `elementor-pro/` |
| `virgol-theme-2.0.0.zip` | 1,584,302 | `virgol-theme/` (now adopted as `virgol/`) |

## 4. Documentation index

| Document | Purpose |
|---|---|
| `CHECKPOINT.md` (root) | milestone log for recovery |
| `CURRENT-STATUS.md` (root) | phase scoreboard with strict statuses |
| `DECISIONS.md` (root) | decision log |
| `docs/project/BLOCKERS.md` | owner-action blockers (G-1…G-5) |
| `docs/project/SOURCE-INTAKE-REPORT.md` | intake evidence, runtime probes |
| `docs/project/SOURCE-{CHECKSUMS.txt,VERSION-MATRIX,DEPENDENCY-MAP}.md` | source facts |
| `docs/project/ENVIRONMENT-INVENTORY.md` | what the sandbox can prove |
| `docs/source/SOURCE-ARCHIVE-REPORT.md` | Phase 02 archive validation |
| `docs/source/SOURCE-USAGE-AND-LICENSE-MATRIX.md` | Phase 03 licensing |
| `docs/architecture/ARCHITECTURE-DECISIONS.md` | ADR-0001 (superseded) / ADR-0002 (accepted) |
| `docs/integration/SOURCE-INTEGRATION-MATRIX.md` | per-subsystem integration status |

## 5. Hygiene issues to resolve

1. **68 MB of third-party archives in a public repo** — needs the repository made private (owner) and the archives relocated to release assets or external storage.
2. `dist/virgol-theme.zip` predates the pivot and packages the 0.1.0 theme; it must be rebuilt from `virgol/` before any delivery claim.
3. `docs/project/SOURCE-ACCESS-AUDIT.md` and `SOURCE-INTAKE.md` are historical; both are marked superseded by `SOURCE-INTAKE-REPORT.md`.
4. Harness route markers were written for 0.1.0 and need re-baselining against the 2.0.0 markup.
