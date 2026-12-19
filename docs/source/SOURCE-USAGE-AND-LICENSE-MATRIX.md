# SOURCE USAGE AND LICENSE MATRIX

> Phase 03 deliverable. Establishes, per source, what may be reused, modified and shipped — and what may not, regardless of technical feasibility.
>
> Standing owner constraint: **internal use only**, on the owner's own sites; no resale or third-party redistribution. That removes most distribution questions but **does not remove vendor licence obligations** (domain limits, activation, support terms).

## 1. What each package actually states

**No package ships a licence file.** Not WoodMart, not ParsKala, not Elementor, not Elementor Pro, not VIRGOL 2.0.0. The only licence statements are in-code headers, and headers are not a licence grant. Licensing therefore rests on vendor terms plus the owner's purchase — recorded below.

| Source | In-code licence claim | Vendor terms that govern | Evidence in package |
|---|---|---|---|
| WoodMart 7.5.1 | `GNU GPL v3.0` in `style.css` | ThemeForest Regular/Extended item licence; per-domain activation; updates tied to support | repackaged header (`Author: AbzarWP.Com`, broken Theme URI), injected `abzarwp/` |
| WoodMart Core | n/a | same item licence | **not supplied** |
| ParsKala 3.9.9 | none in header | rtl-theme.com paid item, single-domain licence | `RTL_License_634adbbc671cf2c4.php`, 15 ionCube files |
| Elementor 4.4.3 | `GPLv3` (plugin header + `License URI`) | GPLv3; the Template Library *service* is proprietary | none |
| Elementor Pro 4.4.3 | `GPLv3` | Elementor subscription licence, per-site activation | none |
| VIRGOL 2.0.0 | `GNU GPL v2 or later` | owner's own code | none |
| Fonts (12 WoodMart + 11 ParsKala) | none | **unknown per family** | no font licence files |
| Bundled JS libs (Swiper, select2, sticky-kit …) | MIT/GPL notices inside files | must keep notices on redistribution | present in package |

## 2. Usage matrix

| Source | Internal use | Modify | Integrate into VIRGOL (port code) | Redistribute | Domain/activation limits | Protected parts | Decision |
|---|---|---|---|---|---|---|---|
| **WoodMart (readable PHP)** | yes, if the owner holds a licence | GPL allows it | **yes, under GPL, with attribution**, as *ported source* — never as a runtime dependency | no | per-site licence + activation | `abzarwp/` (8 files) | **Port selectively; never run the supplied build** |
| **WoodMart `abzarwp/`** | **no** | **no** | **no** | no | – | SourceGuardian | **Excluded entirely** (D-03) |
| **WoodMart Core** | n/a — absent | – | – | no | – | – | Blocked (G-1) |
| **ParsKala** | yes, on a licensed domain, unmodified | **no** | **no** — encrypted bootstrap; readable fragments are not separable from the licence | no | one domain, licence server | 15 ionCube files + licence check | **Behaviour parity only; no code copied** (D-04) |
| ParsKala options/demo JSON | yes | yes (data) | yes as **design reference** | no | – | – | Reusable as data |
| ParsKala translations (.po/.mo) | yes | yes | yes | no | – | – | Reusable as data |
| **Elementor (free)** | yes | yes | yes, GPL-compliant | yes (GPL) | none | – | **Primary design tool** |
| **Elementor Pro** | yes, licensed sites | yes (own use) | yes for own sites | **no** — subscription forbids redistribution | per-site activation | licence service | **Optional at runtime** |
| **VIRGOL 2.0.0** | yes | yes | **it is the base** | owner's call | none | none | **Adopted as the theme** (ADR-0002) |

## 3. Consequences applied in the codebase

1. `virgol/` contains only VIRGOL 2.0.0 code plus new VIRGOL code; no WoodMart or ParsKala file has been copied into it yet. When the first WoodMart port lands, the file must carry a GPL attribution header naming XTemos WoodMart and the original path — recorded in the integration matrix.
2. `abzarwp/` is never loaded, patched or redistributed; the supplied WoodMart build is kept only as source material and reference.
3. ParsKala is never parsed for logic; only its readable data files (options/demo JSON, translations) and its observable behaviour inform parity work.
4. Elementor Pro stays optional: no VIRGOL feature may require a Pro class to exist.
5. Fonts: none of the bundled WoodMart/ParsKala families may be shipped in a VIRGOL package until each family's licence is confirmed. Until then VIRGOL uses a system font stack plus locally generated assets.
6. The repository must be private before any further third-party payload is committed (G-5).

## 4. Open licence questions (owner answers required)

| # | Question | Why it matters |
|---|---|---|
| L-1 | Is there an active WoodMart purchase for the sites VIRGOL will run on? | determines whether WoodMart code may be ported at all |
| L-2 | Which domain(s) is ParsKala licensed for? | its `RTL_License_*` check is domain-bound |
| L-3 | Is Elementor Pro licensed per site, and which sites? | Pro activation and update rights |
| L-4 | Which font families may be redistributed? | currently blocks shipping any non-system font |
