# SOURCE ARCHIVE REPORT

> Phase 02 deliverable. Supersedes the delivery-location parts of `docs/project/SOURCE-INTAKE-REPORT.md`; the measurements are identical and were re-checked.

## 1. Integrity

| Archive | Bytes | Entries | `unzip -t` | SHA256 |
|---|---:|---:|---|---|
| `woodmart.zip` | 18,796,479 | 4215 | OK | `9973f2cd9456b8a5d10cfaa31c285a912304fe4cb7536ff46f317452efb47f1b` |
| `parskala-main-3.9.9.zip` | 19,527,265 | 40 | OK | `208112cd4e4e90ea9da3be96025be5099153d9a0e0df1ea4830ac54fb988a73e` |
| `elementor.4.4.3.zip` | 24,823,714 | 4455 | OK | `f4132615ab68a50dcda3f00cbb0bde8b14e4fa70928710765b98bc1a5b0443fb` |
| `elementor-pro-4.4.3-fa.zip` | 3,738,039 | 1860 | OK | `bdc5a0435690fc5913cd8b17ee30b72d2facda99eb274aa2515c6c3aeaeb9198` |
| `virgol-theme-2.0.0.zip` | 1,584,302 | 269 | OK | `744af602c1567f0370880170a7683b03f67068525a8f8f46e18e7520e39c3cc9` |

No corrupted archive, no duplicate package, no truncated member. Machine-readable list: `SOURCE-CHECKSUMS.txt`.

## 2. Nested archives (a single unpack is not enough)

`parskala-main-3.9.9.zip` contains **no theme files**. It holds:

```
theme_package/
  Theme/parskala3.9.9.zip     <-- the actual theme (2,352 files)
  Theme/parskala-child.zip
  changelog.txt, help.pdf
  home-elementor/*.json  (9)  options/*.json  (9)  other-page/*.json
  images/, and a Persian-named demo folder
```

Extracting only the outer ZIP yields an empty theme; the second `unzip` is mandatory. This is recorded as a trap for any future automation.

## 3. Content profile

| Archive | Files | PHP | JS | CSS | JSON | Translations | WC templates | Encoded PHP | Fonts |
|---|---:|---:|---:|---:|---:|---:|---:|---:|---:|
| WoodMart | 3,680 | 830 | 379 | 487 | 927 | 3 | 70 | **8 SourceGuardian** | 12 |
| ParsKala | 2,352 | 1,617 | 115 | 95 | 13 | 52 | 118 | **15 ionCube** | 11 |
| Elementor | 3,710 | 2,267 | 681 | 401 | 76 | 0 | – | 0 | – |
| Elementor Pro | 1,429 | 937 | 176 | 247 | 7 | 2 | – | 0 | – |
| VIRGOL 2.0.0 | 198 | 136 | 15 | 18 | 0 | 2 | 3 | **0** | – |

Dependencies and structure detail: `docs/project/SOURCE-DEPENDENCY-MAP.md`; versions: `SOURCE-VERSION-MATRIX.md`.

## 4. Incompleteness findings

| Archive | Finding | Severity |
|---|---|---|
| WoodMart | `abzarwp/` module injected into `functions.php`; 8 encoded files; header rewritten to `AbzarWP.Com`; `Theme URI` points at a broken domain | **blocking** — theme dies on every request without the SourceGuardian loader (verified) |
| WoodMart | `woodmart-core` plugin **not supplied** although the theme requires ≥ 1.0.43 | blocking for full functionality |
| ParsKala | `functions.php`, auth, OTP firewall, order-mail, national-guard, SMS app, story, prkwoocfem are ionCube-encrypted | blocking for source reuse |
| ParsKala | `RTL_License_634adbbc671cf2c4.php` performs domain licence validation | blocking for relocation |
| All five | **no licence file** ships in any package | licensing must be established from vendor terms + purchase |
| Elementor/Pro | complete GPLv3 distributions | none |
| VIRGOL 2.0.0 | complete and unencoded | none |

## 5. Duplicate-package check

The five archives share no file hashes; `virgol-theme-2.0.0.zip` is the only VIRGOL package and matches the working tree now installed at `virgol/` (136 PHP both sides). No two archives are the same product at different versions.
