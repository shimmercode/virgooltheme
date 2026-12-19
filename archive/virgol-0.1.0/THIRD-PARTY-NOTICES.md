# Third-party notices — VIRGOL

VIRGOL contains no code or assets from WoodMart, ParsKala, Elementor Pro or any
other proprietary theme/plugin. The items below are the only third-party
components in the package.

## Fonts

**Vazirmatn** — Copyright (c) 2015-2026 Vazirmatn Project Authors.
Licence: SIL Open Font License 1.1.
Files: `assets/fonts/Vazirmatn-{Regular,Medium,SemiBold,Bold}.woff2`, licence text
in `assets/fonts/OFL.txt`.
Source: https://github.com/rastikerdar/vazirmatn (obtained as the published npm
package `vazirmatn@33.0.3`).

## Icons

All icons in the theme are inline SVG authored for VIRGOL (header actions,
archive view switch, close buttons). No icon font and no third-party icon set
is bundled.

## Images

No demo imagery is bundled with the theme itself. Demo content shipped by the
demo importer must use original or openly licensed media; see
`docs/project/LICENSE-AND-DISTRIBUTION-AUDIT.md` §7.

## Deliberately not bundled

| Component | Reason |
|---|---|
| GSAP or similar animation library | Its free licence does not cover paid end products without the commercial licence; VIRGOL uses CSS transitions and native APIs instead. |
| Swiper / Slick sliders | Not needed by the current widget set; WooCommerce's own gallery script is used where a slider is required. |
| IRANSans / other proprietary Persian fonts | Proprietary distribution terms; Vazirmatn (OFL) is used instead. |
| Elementor Pro | Proprietary service product; supported but never shipped or required. |
| WoodMart / ParsKala code or assets | Redistribution prohibited by their licences (see the licence audit). |
