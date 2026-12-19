# DECISIONS

Chronological decision log. ADR detail: `docs/architecture/ARCHITECTURE-DECISIONS.md`, `docs/integration/ARCHITECTURE-DECISION.md`.

| # | Date | Decision | Rationale | Status |
|---|---|---|---|---|
| D-01 | 2026-12-19 | Never bypass ionCube, SourceGuardian or licence checks | Owner directive, repeated | **standing** |
| D-02 | 2026-12-19 | Internal use only; no resale or third-party redistribution | Owner directive | **standing** |
| D-03 | 2026-12-19 | Do not patch or load `abzarwp/*` to make the WoodMart build run | Third-party protection; §3 | **standing** |
| D-04 | 2026-12-19 | ParsKala source is not reusable (encrypted `functions.php`, domain licence) — behaviour parity only | §3, source evidence | **standing** |
| D-05 | 2026-12-19 | VIRGOL Core lives in a plugin so the commerce layer survives theme changes | Architecture quality | **standing** |
| D-06 | 2026-12-19 | Plugin ownership of Core is decided by inspecting the active theme, not by a constant | Plugins load before themes; constant guarding caused per-request warnings | **standing** |
| D-07 | 2026-12-19 | Theme code boots on `init`, not `plugins_loaded` | WP 6.7+ early-translation notices; the notice was fixed, not muted | **standing** |
| D-08 | 2026-12-19 | ADR-0001 (WoodMart parent + VIRGOL child) **superseded** by ADR-0002 (independent theme) | Blueprint Part 0.2 forbids a WoodMart parent dependency | superseded ADR-0001 |
| D-09 | 2026-12-19 | VIRGOL 2.0.0's codebase is the canonical foundation of the independent theme | Own GPLv2+ code, 136 readable PHP, boots clean, has core/modules/builders/widgets already | **accepted** |
| D-10 | 2026-12-19 | The 0.1.0 foundation moves to `archive/virgol-0.1.0/` rather than being deleted | Preserve previous work (Rule 3) | **done** |
| D-11 | 2026-12-19 | WooCommerce functions get `function_exists`-guarded shims instead of edits at ~100 call sites | A theme must not fatal without WooCommerce; shims never shadow the real API | **accepted** |
| D-12 | 2026-12-19 | WoodMart code may be ported only under GPL with attribution, never as a runtime dependency, never from `abzarwp/` | ADR-0002 consequence + §3 | **accepted** |
