# Demo Importer — VIRGOL 2.0.0

The demo importer ships inside the theme and is operated from the unified dashboard (`ویروگل → پیشخوان`). It exists to make a fresh store look real in minutes — it is **never** a source of customer data.

## What it imports

| Item | Detail |
| --- | --- |
| Product categories | 5 demo categories (slug prefix `virgol-`) |
| Products | 10 simple products across the demo categories, tagged `_virgol_demo` |
| Motion Slider | «اسلایدر دموی ویروگل» — 3 scenes (digital sale / fashion / free shipping), stored through the canonical slider document writer |
| Pages | Storefront helper pages when missing (idempotent) |

## How to run

**Dashboard:** `ویروگل → پیشخوان` → the demo panel offers two buttons:

- **وارد کردن محتوای دمو** — imports the demo set. Idempotent: existing demo items are detected (by tag/term slug) and skipped, so re-running never duplicates.
- **واحد کردن محتوای دمو** — purges demo data (see safety contract below).

**HTTP equivalent** (what the buttons call — nonce + `manage_options` enforced):

```
POST /wp-admin/admin-post.php?action=virgol_demo_import   (nonce: virgol_demo_import)
POST /wp-admin/admin-post.php?action=virgol_demo_purge    (nonce: virgol_demo_purge)
```

**CLI equivalent** (for CI or scripted staging):

```bash
wp eval '(new VIRGOL\Core\Theme\DemoImporter())->run();'
wp eval '(new VIRGOL\Core\Theme\DemoImporter())->remove();'
```

## Product images

The demo products ship without binary media to keep the ZIP lean. Two supported paths:

1. **Keep placeholders** — the card engine renders clean CSS placeholders; the storefront is fully functional.
2. **Generate QA images** (staging only) — the QA bundle's `scripts/audit-fixtures.php` generates labelled PNG attachments with GD and attaches them to the demo products.

## Purge safety contract (verified — see TEST-REPORT §5)

- The purge deletes **only** posts carrying the demo tag meta `_virgol_demo` (products, slider, demo attachments) and demo terms.
- It never deletes users, orders, wallet ledger rows, loyalty points, favorites, or any post without the demo tag.
- Verified round-trip: purge removed 10 demo products + demo slider; a real product, a real customer account and real orders survived untouched; re-import then restored the full demo set.

## Recommended flow for production stores

1. Import the demo set on a staging copy to learn the builders.
2. Build your real catalog/content.
3. Run the purge **on staging** to confirm nothing real is tagged by accident.
4. Deploy to production from the clean, real dataset — or skip the demo importer entirely on production.
