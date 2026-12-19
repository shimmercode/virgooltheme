# Test taxonomy

Every check in this repository belongs to exactly one level. The level determines
what a passing result may be claimed to prove. Claims in reports must match the
level.

## 1. Unit tests (`tests/probes/*` invoked directly, no request context)

Contract tests over a class or a function with controlled inputs.

| Probe | Covers |
|-------|--------|
| `card_unit.php` | card renderer contract with a stub product; element flags; discount maths; layouts; compare gate; null/empty stability; Quick View 501 without WooCommerce |
| `settings_modules.php` | settings round-trip, clamping, invalid-input rejection, module toggle persistence, capability allow/deny |
| `menu_render.php` | menu item field sanitisation, panel markup, ARIA attributes, nesting |
| `token_audit.php` | design-token ratchet and fallback coverage |

**May claim:** the code behaves as specified for the given inputs.
**May not claim:** WordPress runtime behaviour, WooCommerce integration, browser behaviour.

## 2. Integration tests (PHP with WordPress loaded)

Multiple real components wired together inside a booted WordPress.

| Probe | Covers |
|-------|--------|
| `design_effect.php` | settings → design tokens → emitted CSS → rendered document |
| `hb_*.php` | header layout save pipeline, admin screen, layout selection, fallback |
| `ft_*.php` | footer layout save, admin screen, real content sources, newsletter hook, data-driven columns |
| `guard_*.php` | Core ownership: theme-only, coexistence, resolution action, theme update, clean install |
| `mg_*.php` | module activation gating across staged requests |

**May claim:** the components work together under a real WordPress runtime.
**May not claim:** theme output in a browser, WooCommerce behaviour.

## 3. WordPress runtime tests (`tests/harness/render.mjs`)

Full front-end requests through `wp-blog-header.php`, captured as HTML.

| Step | Covers |
|------|--------|
| gate 3 | home renders, no notices/warnings, no fatal or parse errors |
| gate 8 | header settings change the rendered chrome |
| gate 10/11 | builder layouts render on a real request; fallback restores built-in chrome |

**May claim:** the front end renders the expected markup for the tested requests.
**May not claim:** visual fidelity, layout correctness, responsive behaviour.

## 4. Browser tests — **not available in this environment**

No browser binaries can be installed here (BLOCKERS G-6). Therefore *no*
accessibility-interaction, keyboard, hover, responsive-breakpoint or visual claim
is made anywhere in this project. The mega menu, Quick View dialog and builder
previews ship as source + markup contract, explicitly not as browser-verified
features.

## 5. Manual verification — required before release

Checklist for a machine with a browser and WooCommerce:

1. Activate the theme on a clean site; confirm one Core owner, settings row seeded.
2. Create two header layouts with different conditions; verify switching and that
   styling/visibility apply at 1440 / 1024 / 390 px widths.
3. Same for two footer layouts, including a column with no data (must disappear).
4. Mega menu: hover, click toggle, Escape, arrow keys, mobile accordion.
5. Product card with a real variable product: hover image, discount chip, swatches,
   Quick View dialog, wishlist state, compare (with an integration registered).
6. RTL and LTR side by side; check focus rings and logical spacing.
7. Activation of a module in the admin and confirmation that its REST endpoints
   disappear/appear across requests.

## Honesty rules

- Simulated WooCommerce is never reported as WooCommerce verification.
- Static analysis is never reported as browser verification.
- A registered widget/route is not a complete feature.
- Blocked dependencies are recorded in `docs/project/BLOCKERS.md`, not worked around.
