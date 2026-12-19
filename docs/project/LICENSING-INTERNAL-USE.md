# LICENSING REASSESSMENT — INTERNAL USE

Date: 2026-12-19
Basis: the project is now stated to be for the owner's **own websites and projects only** — not sold, licensed, redistributed, resold or published.

This supersedes the *distribution* conclusions in `LICENSE-AND-DISTRIBUTION-AUDIT.md`. Those conclusions were correct for a redistributed commercial theme; most of them stop applying the moment nothing is published. **Some restrictions survive internal use, and they change the architecture.**

> Engineering/compliance assessment, not legal advice.

---

## 1. Short answer per source

| Source | Internal use | Modify | Integrate into a personal theme | Site/domain limit | Extra licence needed? |
|---|---|---|---|---|---|
| WoodMart 7.5.1 | Yes | Yes (cl. 6) | Yes, **as the licensed End Product itself** | **1 production site per purchase** (+1 staging domain of that site) | Yes — one licence per additional site |
| WoodMart Core plugin | Yes | Yes | Yes | tied to the same per-site licence | as above |
| ParsKala 3.9.9 | Yes, on the licensed domain | Yes (open files; ionCube parts must stay untouched) | Yes, internally | **1 domain at a time** | Yes — one purchase per extra domain |
| Elementor | Yes | Yes | Yes | none | no |
| Elementor Pro | Yes | Yes (GPLv3) | Yes | subscription covers the sites it is registered for | subscription (you have one) |
| WordPress / WooCommerce | Yes | Yes | Yes | none | no |
| Prior VIRGOL code (this repo) | Yes | Yes | n/a | none | no |

## 2. WoodMart — what still binds you

Source of the terms: Envato Regular/Extended licence text and the item page (Regular $69, Extended $3,999, one End Product per licence).

**Now permitted (was not, before internal use):**
- cl. 6 — *"You can modify or manipulate the Item. You can combine the Item with other works and make a derivative work from it."* Merging WoodMart's storefront into VIRGOL for your own site is a modification/derivative, and that is expressly allowed.
- cl. 3(a) — the End Product for a theme item is *"a customised implementation of the Item"*, i.e. **your website**, not the theme archive.

**Still binding:**
1. **One End Product per licence** (Regular cl. 2; Extended cl. 7). One VIRGOL build may serve **one production site** (plus one staging/dev domain for that same site). A second and third website each need their own WoodMart licence. This is a *purchase-count* obligation, not something code can satisfy.
2. **No publication, in any form.** cl. 7/8 forbid selling, and cl. 8 forbids redistributing the item "as stock, in a tool or template, or with source files" — that includes pushing WoodMart code to a **public GitHub repository**. `shimmercode/virgooltheme` is public today.
3. **cl. 10 caveat (component extraction).** Copying *single components* out of WoodMart to use stand-alone is restricted. The safe reading for internal use is architectural:
   - **Recommended:** VIRGOL is a **derivative of WoodMart** — WoodMart stays the intact base (its `inc/`, `woocommerce/` overrides, builders, licence files, update channel), and VIRGOL adds the integration layer, ParsKala-derived modules and your design system on top.
   - **Avoid:** building a new theme by pasting selected WoodMart subsystems into a from-scratch codebase. That is the "component extraction" pattern the licence targets, and it also throws away WoodMart's update path.
4. **Licence-gated services** (auto-updates, translation packs, image optimisation/WebP, support) require an **activated purchase code**. With internal use you can and should activate it on your domain — a nulled/pre-activated build loses updates and support, and is out of scope by your own §2 rule.

**Consequence for the plan you approved:** the "one unified theme, no WoodMart parent dependency" goal now conflicts with point 3 above. The legally clean way to have both is a *single theme directory* that **contains** a licensed WoodMart base plus VIRGOL's integration layer — one installable theme, WoodMart-derived, not a WoodMart child theme and not a WoodMart-free rewrite. That is effectively what "derivative work" means here.

## 3. ParsKala — what still binds you

- Licence: RTL-Theme, ~995,000 Toman, **one domain at a time**; each additional domain requires a new purchase.
- Modification for your own site: allowed; the theme ships open except the licence-handling portions, which are **ionCube-encoded** and must remain untouched (your §2 restates the prohibition on bypassing protections).
- Internal integration (folding its commerce modules into VIRGOL for your own store) is a personal derivative; it must not be published or handed to third parties.
- **Operational constraint:** the vendor states ParsKala is **not compatible with WooCommerce HPOS**. If you integrate its order/invoice logic, HPOS must stay disabled on those sites, or the functionality must be rewritten against HPOS. This is a real product decision, not a licence one.
- Not currently available in this environment (see `SOURCE-ACCESS-AUDIT.md`).

## 4. Elementor / Elementor Pro

- Both are **GPLv3** software. Internal use, modification and incorporation into your own theme are permitted; where you copy actual code (not just call APIs) keep the notices and mark changes (GPLv3 §5).
- Pro is obtained through the subscription; **the Template Library / Kits are a service, not GPL code** — don't bundle them into the theme, don't ship them.
- Because Pro is GPL, an internal VIRGOL may legitimately contain Pro-derived code if you choose to vendor it — but the cleaner path remains API-level integration, which keeps updates working.

## 5. Cross-cutting obligations that internal use does **not** remove

1. **Keep proprietary code out of public Git.** Repo is public. `sources/` is now git-ignored; nothing proprietary may be committed there.
2. **Don't publish the product.** No public repo, no marketplace listing, no public demo containing the sources.
3. **Track per-site licence counts** (WoodMart: sites × 1 licence; ParsKala: domains × 1 purchase). Record them in `docs/project/RELEASE-CHECKLIST.md` before each deployment.
4. **Preserve protection mechanisms.** ionCube files and WoodMart licence/update files stay intact; no "nulling", no patched licence checks.
5. **Attribute GPL components** you copy (Elementor/WooCommerce), in `THIRD-PARTY-NOTICES.md`.
6. **Asset licensing is unchanged**: fonts (Vazirmatn OFL — already bundled), GSAP (commercial licence needed for paid products; for internal-only sites the free licence's "no charge" condition is met — but it still must not be redistributed, so keep it out of any shared package), demo images (own or openly licensed).

## 6. What this means for VIRGOL's architecture (decision)

| Question | Answer under internal use |
|---|---|
| Can VIRGOL contain WoodMart code? | **Yes** — as a derivative of your licensed copy, for the licensed site |
| Can VIRGOL be a from-scratch theme that lifts WoodMart components? | Legally grey (cl. 10) and technically worse (no updates). **Not recommended** |
| Can VIRGOL be distributed to anyone? | **No** |
| Can VIRGOL be committed to this public repo? | **No** — move the repo to private first, or keep sources in the workspace only |
| Can ParsKala modules be merged in? | **Yes**, internally, ionCube intact, HPOS off |
| Can Elementor/Pro be integrated deeply? | **Yes** (GPLv3) |

**Practical requirement before integration resumes:** the repository must become **private** (or the integrated build must live outside Git). This is the single change that unlocks the whole programme — with a public repo, deep integration cannot legally be stored here at all.

## 7. Status

| Item | Status |
|---|---|
| Internal-use permission analysis | **Audited** (this document) |
| Per-site licence obligations | **Documented** — owner must confirm how many sites the build will serve |
| Sources available for integration | **Blocked** — see `SOURCE-ACCESS-AUDIT.md` |
| Public-repo publication risk | **Open** — needs repo to be made private |
