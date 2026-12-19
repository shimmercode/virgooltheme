# INTEGRATION MATRIX (index)

The detailed, row-per-subsystem matrix lives in **`docs/integration/SOURCE-INTEGRATION-MATRIX.md`** (~90 rows, original file paths, method, status).
This file is the summary required by the project's status-reporting rules; it is rewritten whenever the architecture changes.

## Architecture in force (ADR-0002)

VIRGOL is an **independent theme**. WoodMart and ParsKala are **source libraries / capability references**, never runtime dependencies. Elementor (+ optional Pro) is the design environment; WooCommerce is the commerce engine.

## Summary by source

| Source | Role now | Integrated rows | Notes |
|---|---|---:|---|
| **VIRGOL 2.0.0** | the theme itself | all (theme, 19 modules, builders, 4 widgets) | own GPLv2+ code; unencoded; the only source used as a foundation |
| **Elementor / Pro 4.4.3** | design environment | 3 verified rows (activation, widget API, VIRGOL widget registration) | GPLv3; Pro optional at runtime |
| **WoodMart 7.5.1** | source library only | **0** | cannot boot as delivered (SourceGuardian); official build + core plugin missing; no file copied into `virgol/` yet |
| **ParsKala 3.9.9** | capability reference only | **0** | `functions.php` ionCube-encrypted + domain licence check; only readable JSON/translations usable, not yet imported |
| **`virgol/` 0.1.0 (archived)** | preserved prior work | harvested ideas only | at `archive/virgol-0.1.0/` |

## Status vocabulary used in the detailed matrix

`VERIFIED` (exercised in real WordPress) · `PLANNED` (path located, method chosen, no code) · `BLOCKED` (licence/protection/dependency prevents it) · `REFERENCE` (source unusable; informs independent implementation).

## What "integrated" currently means in practice

| Subsystem | Status |
|---|---|
| Core kernel, container, module registry | VERIFIED (boots, 19 registrations) |
| Commerce modules (wallet, OTP, loyalty, invoices, tracking, …) | registered; **not functional** (no WooCommerce) |
| Design tokens | emitted on frontend; component coverage unmeasured |
| Header/footer builders, slider | present in source; unexercised |
| Elementor widgets | 4 registered; 1 upgraded to a real control surface; **0 browser-verified** |
| WooCommerce templates (3 overrides) | present; unexercised |
| Demo library | 0 of 15 |

## Rule

A row moves to VERIFIED only when the implementation ran in WordPress with the evidence recorded in `TEST-RESULTS.md`. A file with a familiar name is not integration.
