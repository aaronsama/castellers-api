# Architecture

How the plugin is put together. Read [AGENTS.md](../AGENTS.md) for the rules; this file explains the design behind them.

## Boot sequence

1. WordPress loads `castellers-api.php`. It defines `CCCC_API_VERSION`, `CCCC_API_FILE` and `CCCC_API_DIR`, then `require_once`s the shared classes (`includes/`) and the shortcode class (`public/`). Loading only defines classes; nothing runs yet.
2. `init` → `cccc_api_load_textdomain()` loads `languages/castellers-api-<locale>.mo`.
3. `plugins_loaded` → `cccc_api_boot()`:
   - `CCCC_Shortcodes::register()` always runs;
   - **only if `is_admin()`**: `admin/class-cccc-admin.php` is required and `CCCC_Admin::register()` runs.

Shortcodes are not gated on `is_admin()` because that function is also true for `admin-ajax.php` and for many page-builder previews.

## Classes

| Class (file) | Responsibility | Public surface |
|---|---|---|
| `CCCC_Settings` (`includes/class-cccc-settings.php`) | Reads configuration. A `wp-config.php` constant wins over the saved option, which wins over the default. Owns the cache version. | `get()`, `saved()`, `is_locked()`, `constant_name()`, `colla_id()`, `own_name()`, `short_names()`, `has_credentials()`, `settings_url()`, `cache_version()`, `bump_cache()`; constants `OPTION`, `VER_OPTION`, `PAGE_SLUG`, `CONSTANTS` |
| `CCCC_Client` (`includes/class-cccc-client.php`) | The only code that talks to the API: builds the URL, caches, falls back to the stale copy, parses XML. | `fetch( $endpoint, $query = [], $force = false )` returns a `SimpleXMLElement` or `null`; `is_closed( $endpoint, $query = [] )`; constants `BASE`, `FRESH_TTL`, `STALE_TTL`, `CLOSED_TTL` |
| `CCCC_Format` (`includes/class-cccc-format.php`) | Stateless helpers: decode the API's double-encoded entities, validate dates, Catalan/locale date format, castell names (sentence case or short), URL normalisation. | `text()`, `valid_date()`, `date()`, `sentence_case()`, `castell_short()`, `castell()`, `url()`; constant `NUMBERS` |
| `CCCC_Shortcodes` (`public/class-cccc-shortcodes.php`) | Turns shortcode attributes into API requests and the XML into escaped HTML; enqueues `public/js/year-picker.js` when the picker is rendered. | `register()`, `agenda()`, `results()` (private: `unavailable()`, `year_picker()`) |
| `CCCC_Admin` (`admin/class-cccc-admin.php`) | Settings page, Settings API registration, sanitising, form handlers. | `register()`, `sanitize()`, `render_page()`, `render_field()`, `render_checkbox()`, `handle_test()`, `handle_clear_cache()` |
| `admin/views/settings-page.php` | The settings page template. Receives `$msg` and `$notices` from `render_page()`. | none |

## Data flow of a shortcode

```
[castellers_results year="2026"]
  → CCCC_Shortcodes::results()        shortcode_atts, validate year/dates, resolve picker (?cb_year)
  → CCCC_Client::fetch('actuacions', ['date_start'=>…, 'date_end'=>…])
        no credentials?  → null (nothing is requested)
        fresh transient? → parse and return
        else wp_remote_get (8 s timeout) → HTTP 200 + valid XML → store fresh (15 min, or 30 days when closed) and stale (7 days, or 30 days when closed) → return
        else stale transient? → parse and return it;  else null
  → null?  CCCC_Shortcodes::unavailable()   (admins also get a "configure the API credentials" link when unconfigured)
  → sort diades by date, castells by [ronda, id], limit
  → build HTML (escape everything), castell names via CCCC_Format::castell( $name, $short )
```

## Configuration, storage and cache

- Option `cccc_api_settings` (array): `token_id`, `token_key`, `colla_id`, `own_name`, `short_names` (`'1'` or `''`). Option `cccc_api_cache_ver` (int, not autoloaded).
- Constants (all optional, each overrides its field): `CCCC_API_TOKEN_ID`, `CCCC_API_TOKEN_KEY`, `CCCC_API_COLLA_ID`, `CCCC_API_OWN_NAME`, `CCCC_API_SHORT_NAMES`. The map is `CCCC_Settings::CONSTANTS`.
- Transients: `cccc_api_<md5( colla | endpoint | json(query) | cache version )>` (fresh, 15 min) and the same key plus `_stale` (7 days). For `actuacions` whose `date_end` ended more than one year ago (site timezone), `CCCC_Client::is_closed()` makes both fresh and stale TTL 30 days; keys are unchanged. **The token is never part of a key.**
- Invalidation is by changing the cache version: saving the settings and the "Clear cache" button call `bump_cache()`. Old entries are orphaned and expire on their own.
- `uninstall.php` deletes both options and every `_transient_cccc_api_*` / `_transient_timeout_cccc_api_*` row (single-site only).

## Admin side

- Registered with the Settings API: group `cccc_api`, option `cccc_api_settings`, `sanitize_callback` = `CCCC_Admin::sanitize()`.
- Fields locked by a constant are rendered `disabled`, so they are not submitted; `sanitize()` therefore keeps the saved value for any field that is absent. A blank token key also keeps the saved key. The checkbox is the exception: absent means unchecked, unless it is locked.
- "Test connection" and "Clear cache" are `admin-post.php` actions (`cccc_api_test`, `cccc_api_clear_cache`), each checking `manage_options` and a nonce, then redirecting back with `cccc_msg` (and `cccc_n`) which the page maps to a fixed list of notices.

## Internationalisation

English literals in code, text domain `castellers-api`, `Domain Path: /languages`. `load_plugin_textdomain()` runs on `init`. The front-end follows the site locale; the dashboard follows the user's locale. The Plugins-list name and description are translated from the header `Description:` string, which must equal a `msgid` in the `.po`. Dates: for locale `ca`, `CCCC_Format::date()` builds "8 de novembre de 2026" / "15 d’octubre de 2026" itself (with the typographic apostrophe); other locales use `j F Y`; a `date_format` attribute bypasses both.

## HTML contract

The markup and the `cccc-*` classes (renamed from `cb-*` in v2.0.0) are documented in the READMEs and are treated as public API because sites style them. The plugin ships no CSS; it enqueues one small external script (`public/js/year-picker.js`) only when the year picker is shown. There is no inline JavaScript, so the output works under a strict Content-Security-Policy.

## Testing setup

`tests/stubs.php` re-implements, minimally, the WordPress functions the plugin calls, a tiny `.mo` reader (so Catalan can be tested), and an HTTP stub that serves `docs/samples/*.sample.xml`. `tests/smoke-test.php` drives the real plugin classes through it. Behaviour that depends on real WordPress (Settings API rendering, nonce validation, translation loading by WordPress, uninstall, multisite) is **not** covered.

## Extension points

There are currently **no** custom hooks (`apply_filters` / `do_action`) in the plugin. Adding public hooks creates API surface to maintain, so ask the maintainer first.
