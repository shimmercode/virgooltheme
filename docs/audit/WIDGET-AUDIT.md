# ELEMENTOR WIDGET AUDIT

> Directive §4: a widget is not complete because it appears in the panel. Measured in WordPress 7.2 / PHP 8.3 / Elementor 4.4.3 + Pro 4.4.3.

## 1. Registration

All four VIRGOL widgets register through `elementor/widgets/register` (via `VIRGOL\Elementor\WidgetRegistrar`) and appear in the editor's **VIRGOL** category:

| Widget name | Class | Category | Registration |
|---|---|---|---|
| `virgol_products_grid` | `Widgets\ProductsGrid` | `virgol` | verified in a live Elementor instance (156 widget types total) |
| `virgol_category_tiles` | `Widgets\CategoryTiles` | `virgol` | verified |
| `virgol_builder_template` | `Widgets\BuilderTemplate` | `virgol` | verified |
| `vgl_motion_slider` | `Widgets\MotionSlider` | `virgol` | verified |

## 2. Control surface — measured, before and after this session

Control counts come from `get_controls()` plus `Controls_Manager::get_control_from_stack()` (selector-bearing and responsive controls are absent from `get_controls()` even for Elementor's own Heading widget, so both sources were used).

| Widget | Sections | Controls (before) | Style controls | Per-device layout | Status |
|---|---:|---:|---:|---|---|
| ProductsGrid | 2 → **5** | 7 → **21** | 0 → **10** | 0 → **3** (desktop/tablet/mobile) | **Implemented, registration verified**; render path unproven |
| CategoryTiles | 1 → **3** | 3 → **10** | 0 → **6** | 0 → **2** | **Implemented** — tile bg/name size+colour/radius, tablet+mobile columns wired into render |
| MotionSlider | 1 → **2** | 2 → **5** | 0 → **3** | 0 | **Implemented** — frame radius, shadow preset, max-width |
| BuilderTemplate | 1 → **2** | 1 → **4** | 0 → **3** | 0 | **Implemented** — wrapper background, padding, radius |

### ProductsGrid: what was added

- Content: `count`, `category`, `sale_only`, `in_stock_only`, `orderby`, `preset`, `hover_effect`.
- Layout: `columns` (1–6), `columns_tablet` (≤1024px, 1–4), `columns_mobile` (≤767px, 1–2), `gap` (slider with selector).
- Style: `title_font_size`, `title_font_weight`, `title_color`, `price_font_size`, `price_color`, `card_bg`, `card_border_width`, `card_border_color`, `card_radius`, `card_shadow` (preset via `prefix_class`).
- Render: emits a scoped stylesheet with three breakpoints; every interpolated value is an integer clamped in `columns_value()`, and the selector is an escaped generated id.
- Escaping: settings are cast/sanitised (`sanitize_title`, `(int)`, whitelist on `orderby`); the card markup is produced by `CardRenderer`, which escapes its own output; the empty-state strings use `esc_html__`.

**Verification:** 21/21 controls confirmed registered (7 listed in `get_controls()`, the rest confirmed in the controls stack). **Not** verified: editor preview and frontend visual output — the render path requires a WooCommerce product query and a document context, neither of which exists in this sandbox.

## 3. Two Elementor 4.4.3 behaviours that shaped the implementation

1. **`add_responsive_control()` is unusable inside a widget section in this build.** Empirically: a control declared immediately before it registered, the responsive control did not, and every control declared after it was also dropped. Replaced with explicit per-device controls + media queries.
2. **`add_group_control()` (typography/border/shadow) does not register.** The group control is absent from the controls stack entirely, while plain controls with identical selectors are present. Replaced with explicit size/weight/colour/preset controls.

Both were found by measurement, not assumption, and both are recorded here so a future Elementor upgrade is re-tested rather than silently regressing.

## 4. Honest status of the widget ecosystem

- 4 of 4 widgets now expose Content + Style controls (10/10, 21/21, 5/5 and 4/4 verified in the controls stack or `get_controls()`).
- 2 of 4 (ProductsGrid, CategoryTiles) have per-device column controls that are consumed by the renderer through scoped media queries, not just declared.
- Shadow presets use `prefix_class` and now have CSS at element level (`virgol-chrome.css`), so widgets without card markup still honour them.
- The shared grid contract lives in one place (`virgol-chrome.css`); a duplicate copy in `virgol-woo.css` was removed.
- 0 of 4 have been verified in the Elementor editor.
- 0 of 4 have browser-verified frontend output (no browser binaries in this environment).
- RTL/LTR: the widgets output through shared theme markup that is RTL-aware, but no widget-specific RTL test exists yet.
