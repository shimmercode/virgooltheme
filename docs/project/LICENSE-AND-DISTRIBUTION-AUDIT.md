# LICENSE AND DISTRIBUTION AUDIT

Audited: 2026-12-19
Scope: every source the Directive names, plus anything VIRGOL itself would ship.
Purpose: determine what may legally be integrated, and what must be implemented independently (Directive §1.3).

> This is an engineering/compliance assessment, not legal advice. Items marked **DECISION REQUIRED** need the product owner's documented rights, not an engineering workaround.

---

## 1. Summary verdict

| Source | Licence reality | May VIRGOL copy its source and redistribute it? | May VIRGOL extend it at runtime? |
|---|---|---|---|
| WoodMart (xtemos) | Envato Regular $69 / Extended $3,999, one End Product | **NO** (both licences) | Only if the customer buys their own licence — cannot be bundled |
| ParsKala | RTL-Theme, one-domain licence, ionCube on licence code | **NO** | Only if the customer buys their own licence — cannot be bundled |
| Elementor | GPLv3 | Yes (GPL-compatible code, with attribution) | Yes |
| Elementor Pro | GPLv3 software via paid subscription; Template Library/services proprietary | Code: GPL-compatible; **library content: no** | Yes, optionally, never required |
| WordPress | GPLv2+ | Yes | Yes |
| WooCommerce | GPLv3+ | Yes | Yes |

**Direct consequence:** the Directive's central instruction — "consolidate the actual existing implementations of WoodMart 7.5.1 and ParsKala 3.9.9 into one unified commercial product called VIRGOL, shipped as `virgol-theme.zip`" — is **not legally permitted**, independently of whether the sources are ever supplied. This is not an implementation inconvenience; it is the single largest constraint on the project.

The Directive is internally contradictory on this point: §1.3 forbids redistributing proprietary code without authorisation and forbids bypassing technical protections, while §0/§4/§5 instruct exactly that reuse. Where the two conflict, §1.3 governs, because shipping a non-distributable product would fail the Directive's own definition of done ("legally distributable", "customer-installable", §1.3, §16).

---

## 2. WoodMart — detailed

Vendor: XTemos Studio. Channel: ThemeForest item 20264492 only.

### 2.1 Envato Regular License ($69) — not sufficient
- cl. 2–3: licensed for **one single End Product** for yourself or one client.
- cl. 7: *"You can't Sell the End Product, except to one client."*
- cl. 8: *"You can't re-distribute the Item as stock, in a tool or template, or with source files… even if you modify the Item. You can't re-distribute or make available the Item as-is or with superficial modifications."*
- cl. 10: *"you can't extract and use a single component of an Item on a stand-alone basis."*

VIRGOL as described is a **theme sold to many customers** → re-distribution as a template with source files → prohibited by cl. 8. Lifting the Header Builder, product card system, or WooCommerce overrides into VIRGOL is component extraction → prohibited by cl. 10.

### 2.2 Envato Extended License ($3,999) — still not sufficient
- cl. 7: *"This license is a 'single application' license and not a 'multi-use' license, which means that you can't use the Item to create more than one unique End Product."*
- cl. 8 repeats the no-re-distribution-as-template/no-source-files prohibition.
- cl. 10 repeats the no-component-extraction prohibition.

The Extended License lets you **sell one End Product** (e.g. one client's store). It does not let you sell the same theme, or a theme derived from the item, to unlimited buyers. VIRGOL's business model is the latter.

### 2.3 Additional technical limits
- Vendor updates, the Patcher, image optimisation (WebP/compression) and ready-made translations are **licence-gated** (activated purchase code, XTemos servers). A rebranded derivative would have no update channel and no translation channel — i.e. it would be strictly worse than WoodMart for the customer, while still being unlawful.
- Copies from "GPL clubs"/pre-activated builds are vendor-disclaimed and may contain modified files. Directive §1.3 forbids using them.

**Status: Blocked (licence prohibits redistribution).**

---

## 3. ParsKala — detailed

Vendor channel: RTL-Theme (راست چین). Price ~995,000 Toman. Licence: activation limited to **one domain at a time**; each additional site requires a separate purchase.

Vendor-stated technical facts relevant here:
- The licence-relevant portions of the code are **ionCube-encoded**.
- The remaining theme source is open; HPOS is unsupported in the reviewed version.

Implications:
- **Redistribution is prohibited** by the marketplace licence — VIRGOL cannot ship ParsKala code or a derivative of it to customers.
- **Anti-circumvention:** Directive §1.3 forbids bypassing ionCube/licensing checks. Nulled builds ("بدون لایسنس", widespread on Iranian file sites) are both unlicensed and trivially tamperable — using them would introduce unbounded security and legal risk into a commercial product, and would also violate the marketplace's terms.
- The **behaviour** ParsKala implements (wallet, mixed payment, OTP/SMS, invoices, shipping labels, filters) is standard commerce functionality. Functionality and business rules are not protected by copyright — only the specific expression of them. VIRGOL may implement the same functionality independently.

**Status: Blocked (licence + ionCube).**

---

## 4. Elementor / Elementor Pro — detailed

- Elementor's Terms of Service: *"Elementor is a free software released under the GPLv3 license… The Elementor and Elementor Pro software are licensed under GPLv3."* Services, support, updates, and the **Elementor Library** (template library) are Elementor Ltd property and subscription-bound.
- Therefore: VIRGOL may register widgets, controls, dynamic tags, template types and display conditions against Elementor's public APIs; it may read/copy Elementor source to understand those APIs (GPLv3-compatible), with attribution where code is copied.
- VIRGOL **must not** ship Elementor Pro itself, must not bundle Pro's template library, and must not require Pro.
- Attribution requirement when copying GPL code: preserve notices, licence text, and mark modifications (GPLv3 §5, and additional terms precedent seen in derivative distributions).

**Status: Permitted (integration target).**

---

## 5. WordPress / WooCommerce

- WordPress: GPLv2 or later. WooCommerce: GPLv3 or later.
- VIRGOL must itself be **GPL-compatible** (a WordPress theme shipping to customers is expected to be GPLv2+/GPLv3).
- Template overrides of WooCommerce templates: permitted under GPL, with the WooCommerce templates remaining GPL; VIRGOL's overrides must carry the same licence and keep the original notices.
- Bundled third-party assets (fonts, icon sets, libraries) must be individually licensed — see §7.

**Status: Permitted.**

---

## 6. Decision matrix — how VIRGOL can legally exist

| Path | Legal status | Meets "one installable package, no parent dependency"? | Recommended |
|---|---|---|---|
| **A.** Ship WoodMart/ParsKala source inside `virgol-theme.zip` | **Prohibited** (Envato cl. 8/10; RTL-Theme one-domain) | Yes, but unlawfully | **No — must not be done** |
| **B.** Make customers install WoodMart as parent + VIRGOL child | Permitted *for that customer* (they own their licence) | **No** — violates the explicit "no WoodMart parent dependency" requirement | No |
| **C.** Independent, original, GPL implementation of the equivalent functionality, using only GPL sources and public documentation of behaviour | **Permitted** | **Yes** | **Yes — the only path that satisfies both the law and the product requirements** |
| **D.** OEM/reseller agreement with XTemos and with ParsKala's author, granting redistribution rights + ionCube-free source | Permitted *only with signed written agreement* | Yes | Possible, but requires the owner to negotiate; no agreement exists today |

Path C is exactly what Directive §1.3 prescribes as the fallback: *"Document the exact restriction. Preserve the permitted behavioural and functional requirements. Implement an independently written compatible solution. Do not claim that the original source was integrated."* This audit is that documentation.

**DECISION REQUIRED (owner):** if Path D rights exist, provide the signed agreement and the ionCube-free sources; until then the project proceeds on Path C and will not claim WoodMart/ParsKala source integration.

---

## 7. Rules VIRGOL itself must obey (to be legally distributable)

1. Theme code: GPLv2+ or GPLv3, with `LICENSE` and `readme.txt` licence statement.
2. No WoodMart, ParsKala, Elementor Pro, or other proprietary code/assets inside the package.
3. Bundled libraries must be licence-compatible and attributed: e.g. GSAP (standard "no charge" licence — permitted for free end products, **not** for a paid theme without the commercial licence; therefore **do not bundle GSAP** unless a commercial licence is purchased), Swiper (MIT), images from open libraries (Unsplash/Pexels licences), Persian fonts (Vazirmatn = OFL; IRANSans is proprietary — do not bundle it).
4. Demo images must be original or openly licensed; no hotlinking to vendors' demo servers.
5. No ionCube/SourceGuardian/licence-check bypass anywhere.
6. Font licensing: ship OFL/commercial-licensed fonts; document each in `THIRD-PARTY-NOTICES.md`.

## 8. Audit status

**Status: Audited.** Two sources blocked by licence (WoodMart, ParsKala); two permitted as integration targets (Elementor/Pro, WordPress/WooCommerce); the product path is constrained to independent implementation (Path C) unless written OEM rights are produced (Path D).
