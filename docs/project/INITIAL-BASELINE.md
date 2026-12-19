# INITIAL BASELINE — VIRGOL

Recorded: 2026-12-19 (UTC)
Recorded by: engineering agent, before any implementation work.
Purpose: immutable record of the repository state at project start (Directive §1.5).

## 1. Repository identity

| Field | Value |
|---|---|
| Remote | `https://github.com/shimmercode/virgooltheme.git` |
| Owner | `shimmercode` |
| Visibility | public |
| Created (GitHub API) | `2026-12-19T19:05:30Z` |
| `pushed_at` | `2026-12-19T19:05:33Z` |
| GitHub-reported size | `0` KB |
| Default branch | `main` |
| License metadata | `null` (no LICENSE file) |
| Description | `null` |

Evidence: `gh api /repos/shimmercode/virgooltheme`

## 2. Commit and refs

```
HEAD                          ddc5438e90181e8c7c3154ef3afdd1319192c73f
main                          ddc5438e90181e8c7c3154ef3afdd1319192c73f
origin/main                   ddc5438e90181e8c7c3154ef3afdd1319192c73f
HEAD^{tree}                   2da5ab83d6fab0cb356e165a35dec1a1da706304
```

- Total commits reachable: **1** (`Initial commit`, author kamyar alijani, 2026-12-19T22:35:32+03:30)
- Clone type: **shallow** (`.git/shallow` contains the single commit)
- Branches: `main`, `arena/72f399f0-virgooltheme` (both at the same commit)
- Tags: none. Stashes: none. Submodules: none.
- Object store: `in-pack: 3`, `size-pack: 2.00 KiB`

Evidence: `git log --oneline`, `git rev-parse`, `git count-objects -vH`, `git for-each-ref`, `git reflog`, `.git/packed-refs`

## 3. Complete working-tree inventory

The entire repository content at baseline:

```
README.md     14 bytes    sha256 3248158ccf09fdec829a9598a279532393f73c4e2fb6f23f6ff2c81cef623e96
```

Content of `README.md`:

```
# virgooltheme
```

Total tracked files: **1**. Total non-`.git` files: **1**.

Evidence: `cat README.md`, `sha256sum README.md`, `find . -type f -not -path './.git/*' | wc -l`

## 4. What the baseline does NOT contain

The following were requested by the Directive as available source material and are **absent** from this repository and its entire history (the repository has exactly one commit, so no history can contain them):

| Expected source | Present? | Note |
|---|---|---|
| WoodMart 7.5.1 (theme + WoodMart Core plugin) | **NO** | no PHP/JS/CSS assets of any kind in repo |
| ParsKala 3.9.9 | **NO** | — |
| Elementor (plugin source) | **NO** | — |
| Elementor Pro (plugin source) | **NO** | — |
| Prior VIRGOL theme code / development history | **NO** | history is a single empty commit; nothing to preserve or audit |
| Documentation, demo assets, templates, tests | **NO** | — |
| `composer.json`, `package.json`, build system | **NO** | — |

There is therefore **no prior VIRGOL implementation to preserve, no regression suite to protect, and no baseline behaviour to compare against**. The project starts from an empty repository, not from "an existing incomplete VIRGOL theme".

## 5. Owner's other public repositories (checked for the missing sources)

| Repository | Language | Size (KB) | Verdict |
|---|---|---|---|
| `shimmercode/nimkat` | JavaScript | 67,512 | Agent-skill/config repository (`.claude/skills/...`); not a WordPress theme |
| `shimmercode/maryam-roshan` | — | 9,968 | Archive-only (`MARYAM ROSHAN.rar`, `.zip`); not the VIRGOL sources |
| `shimmercode/VIRACRM` | — | 193,407 | Not VIRGOL / not WoodMart / not ParsKala |
| `shimmercode/roshan` | — | 6,065 | Not VIRGOL |
| `shimmercode/SAasmenu`, `shimmercode/menusaas` | — | 88,604 / 0 | Not VIRGOL |

Evidence: `gh repo list shimmercode`, `gh api /repos/shimmercode/<repo>/git/trees/HEAD`, `gh api /repos/shimmercode/<repo>`.

No WoodMart or ParsKala source exists in any accessible location. No repository on the account is a fork of either product.

## 6. Verification environment baseline

Recorded so that later "verified" claims are auditable.

| Capability | Status at baseline |
|---|---|
| PHP CLI | **absent** (`php: command not found`) |
| MySQL/MariaDB | **absent** |
| WP-CLI | **absent** |
| Composer | **absent** |
| Node.js | `v22.22.3`, npm `10.9.8` |
| Python | `3.11.2` (with `sqlite3` module) |
| gcc / make / patch | present |
| autoconf / bison / re2c / pkg-config | **absent** |
| Package install (`apt`) | **blocked** (no root, no dpkg lock) |
| HTTP allowlist | only `github.com`, `codeload.github.com`, `api.github.com`, `registry.npmjs.org`, `pypi.org`, `files.pythonhosted.org` |
| `wordpress.org` / `downloads.wordpress.org` | **unreachable** (not allowlisted) |
| GitHub *release asset* downloads | **unreachable** (redirect to `release-assets.githubusercontent.com`, not allowlisted) |
| GitHub *source tarballs* (`codeload`) and REST API | reachable |

Consequences that must be reflected honestly in every status report:

1. A conventional LAMP WordPress install (Phase 12 requirement) is **not available in this sandbox** unless a PHP runtime is provided through an alternative path (PHP-WASM under Node, see `docs/project/DEPENDENCY-MAP.md` §5).
2. WooCommerce and Elementor as *installable builds* are not obtainable from the allowlisted hosts (wordpress.org is blocked; GitHub source tags contain no built `vendor/` or compiled JS/CSS). Source-level integration review is possible; activation-level runtime testing of those plugins is **blocked by the environment**, not by the code.
3. Any status claim in later documentation must state which of these were actually executed. Statuses used in this project: `Audited`, `Planned`, `Implemented`, `Integrated`, `Runtime tested`, `Browser verified`, `Release accepted`, plus `Blocked (<reason>)` when evidence cannot be produced.

## 7. Preservation actions taken

- The baseline commit `ddc5438` remains reachable on `main` and `origin/main`; this work happens on `arena/72f399f0-virgooltheme` only.
- No history was rewritten, no refs deleted, no test was weakened (no tests existed).
- Baseline hashes above are the reference for detecting any later accidental overwrite of project state.

## 8. Baseline verdict

**Status: Audited.**

The Directive's central premise — that WoodMart 7.5.1, ParsKala 3.9.9, Elementor, Elementor Pro and an existing partial VIRGOL theme are "provided intentionally" in these repositories — **does not hold**. This is recorded here as a blocking fact, not worked around. See `docs/project/BLOCKERS.md`.
