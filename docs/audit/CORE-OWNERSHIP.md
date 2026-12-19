# Core ownership — single authoritative Core

VIRGOL Core (settings, design tokens, module registry, the 18 commerce modules)
ships **inside the theme** at `virgol/app/` and `virgol/modules/`. The standalone
`virgol-core` plugin is the legacy delivery of the same code.

## Owner decision

`VIRGOL\Core\CoreGuard` resolves ownership once per request:

| Owner | Meaning |
|-------|---------|
| `theme` | `VIRGOL_CORE_FILE` lives under the theme — the supported configuration |
| `plugin` | `VIRGOL_CORE_FILE` lives under `WP_PLUGIN_DIR` (a legacy site whose theme has no `app/`) |
| `none` | Core is not loaded; every consumer degrades gracefully |

`kernel_in_theme` additionally reflects where the `Kernel` class was actually
loaded from, so a half-broken deployment cannot masquerade as healthy.

## Scenario matrix (all executed by the regression gate, step 9)

| Scenario | Expected | Verified |
|----------|----------|----------|
| Theme only | owner `theme`, `duplicate=false`, `single_owner=true` | yes |
| Theme + legacy plugin active | owner `theme`, `duplicate=true`, plugin inert, identical route and cron sets, settings untouched | yes |
| Resolution action | plugin deactivated, files kept, settings/module state preserved, route count unchanged | yes |
| Theme update with plugin present | files refreshed, settings/module state preserved, duplicate still correctly reported | yes |
| Clean install (options + capability removed) | activation recreates settings row, defaults readable, 19 modules registered, single owner, capability granted | yes |
| Legacy plugin only | **not a supported VIRGOL configuration** — this theme always carries Core. The plugin's own guard makes it inert when the theme is present, and both packages read the same options and tables, so no data migration is required in either direction. |

## Supported migration path

1. Install the VIRGOL theme and activate it. Core, settings, modules and the
   commerce tables come from the theme.
2. WordPress shows the VIRGOL admin notice: *"VIRGOL Core is loaded twice"*.
3. Click **Deactivate the legacy VIRGOL Core plugin** (nonce + `activate_plugins`
   capability). Only `virgol-core/virgol-core.php` is deactivated.
4. The plugin files stay on disk. Nothing is deleted: settings
   (`virgol_settings_core`), module activation (`virgol_active_modules`), module
   tables (wallet, OTP, loyalty, invoicing, …) and every post/user record are
   untouched because they never lived in plugin files.
5. Optional: delete the plugin from the Plugins screen afterwards. Purely a
   housekeeping step; no data is involved.

## What the guard does *not* do

- It never deactivates a plugin without an authenticated click on the notice.
- It never deletes options, tables or files.
- It never touches plugins other than `virgol-core/virgol-core.php`.
- It does not hide the conflict: a site with two Core packages always reports
  `duplicate=true`, and `single_owner=false`, in diagnostics.
