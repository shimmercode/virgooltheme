# ARCHITECTURE DECISIONS

Short index of accepted architecture decisions. Detail lives in the ADR files under `docs/architecture/` and `docs/integration/`.

| ID | Decision | Status | Supersedes | Date |
|---|---|---|---|---|
| ADR-0001 | WoodMart parent theme + VIRGOL child theme + VIRGOL Core plugin; ParsKala as licensed companion | **superseded** | – | 2026-12-19 |
| ADR-0002 | **VIRGOL is an independent theme** built on VIRGOL 2.0.0's codebase; WoodMart and ParsKala are engineering sources only; no parent theme, no required companion product | **accepted** | ADR-0001 | 2026-12-19 |

## Why ADR-0001 was superseded

ADR-0001 was written against the "one coherent environment without a new independent theme" directive. The 40-phase blueprint (Part 0.2) reverses that requirement explicitly: VIRGOL must have its own identity, bootstrap, settings, design system, admin, commerce integration, Elementor ecosystem, builders, demos and update process, and **must not require WoodMart as its parent theme** or ParsKala as a separate installed product.

The source evidence that made ADR-0002 viable on the same day:

- VIRGOL 2.0.0 is 136 PHP files of readable GPLv2+ code with a real core kernel, service container, module registry, design tokens, admin, builders, sliders and 4 Elementor widgets — an independent theme that **boots and renders** (verified).
- The WoodMart build supplied cannot boot at all (SourceGuardian), and the official build plus `woodmart-core` are still missing, so a child-theme plan had no runnable parent.
- ParsKala's bootstrap is ionCube-encrypted and licence-checked, so it can never be a build dependency.

## Consequences that follow from ADR-0002

1. `virgol/` is the theme. It is the single canonical implementation; `virgol-core/` remains only as the relocatable module layer for non-VIRGOL themes and stays inert when the theme owns Core.
2. WoodMart's readable implementations (product cards, header builder, mega menu, quick view, AJAX filters, swatches, demo importer, 150 Elementor files) become **source material to port under GPL**, not a runtime dependency. Each port is recorded row-by-row in `docs/integration/SOURCE-INTEGRATION-MATRIX.md` with its original path.
3. Anything copied from WoodMart must carry GPL attribution and must not be presented as XTemos code; the AbzarWP/`abzarwp` parts are excluded entirely.
4. ParsKala capability parity is implemented natively where its source is encrypted; readable surfaces (options JSON, demo JSON, hook names, translations) are reference only.
5. The earlier experimental foundation is preserved at `archive/virgol-0.1.0/` — kept for its options/admin/i18n ideas, not loaded by the theme.
