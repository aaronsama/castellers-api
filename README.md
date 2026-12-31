# Castellers API

**English** · [Català](README.ca.md)

A WordPress plugin that shows the **upcoming events** (diades) and the **past results** (actuacions) of a *colla castellera* using the XML API of [castellscat.cat](https://castellscat.cat). It provides two shortcodes and prints plain, semantic HTML with CSS classes, so you can style it yourself. No stylesheet is bundled.

> ### Developed with AI assistance
> This plugin was developed with the assistance of **Claude**, an AI assistant made by [Anthropic](https://www.anthropic.com). The code, the Catalan translation and this documentation were written and refined in conversation with Claude, guided by the maintainer. AI-generated code can contain mistakes: please review it and test it on a staging site before using it in production. See [AI assistance](#ai-assistance) for details.

## Contents

- [Features](#features)
- [Requirements](#requirements)
- [Installation](#installation)
- [Configuration](#configuration)
- [Usage](#usage)
- [HTML output and styling](#html-output-and-styling)
- [Caching](#caching)
- [Languages and translations](#languages-and-translations)
- [Security and privacy](#security-and-privacy)
- [Troubleshooting](#troubleshooting)
- [Development](#development)
- [AI assistance](#ai-assistance)
- [License](#license)

## Features

- `[castellers_agenda]`: upcoming events with date, time, place, comments and the other participating colles.
- `[castellers_results]`: past results grouped by event, with the castells of each round.
- **Year picker**: a dropdown with every year from 1997 (configurable) to the current year.
- **Short castell names** (optional): `Pilar de quatre` becomes `pd4`, `Tres de set` becomes `3d7`.
- Dates formatted in the site language (for example "8 de novembre de 2026"), or with your own PHP date format.
- Settings page with a **Test connection** button and a **Clear cache** button.
- Server-side requests with caching and a stale-copy fallback, so your page still works if the API is down.
- Admin and front-end available in **English and Catalan**.

## Requirements

| | |
|---|---|
| WordPress | 5.3 or later |
| PHP | 7.4 or later, with the `SimpleXML`, `libxml` and `mbstring` extensions |
| Server | Outbound HTTPS requests to `castellscat.cat` must be allowed |
| API access | Your own API token ID and token key, and the numeric ID of your colla |

## Installation

### Option A: upload the zip (recommended)

1. Build or download `castellers-api-<version>.zip` (see [Building the zip](#building-the-zip)).
2. In WordPress go to **Plugins → Add New → Upload Plugin**, choose the zip and click **Install Now**.
3. Click **Activate**.

### Option B: copy the files

Copy the plugin folder to `wp-content/plugins/castellers-api/` (it must contain `castellers-api.php` at its top level) and activate it under **Plugins**. With Docker, this folder is usually a bind mount such as `./html/wp-content/plugins/castellers-api`.

### Option C: WP-CLI

```bash
wp plugin install ./castellers-api-<version>.zip --activate
```

### Updating

Install the new zip over the old one (WordPress offers to replace the current version) or overwrite the folder. Your settings are kept.

**Upgrading from 1.x to 2.0.0 (breaking change):** all public CSS classes were renamed from `cb-*` to `cccc-*` (for example `.cb-agenda` becomes `.cccc-agenda`). If you added custom CSS for the plugin, update those selectors. The `cb_year` query parameter of the year picker keeps its name.

### Uninstalling

Deactivating keeps your settings. **Deleting** the plugin from the Plugins screen removes its settings and cached data (single-site installs).

## Configuration

Go to **Settings → Castellers API**.

| Field | Meaning | Default |
|---|---|---|
| API token ID | The `api_token_id` provided by castellscat.cat | none |
| API token key | The `api_token_key`. Leave blank when saving to keep the saved key | none |
| Colla ID | Numeric colla ID used in the API URL | `46` |
| Own colla name | Hidden from the "With:" list of participating colles on the agenda | `Castellers de Badalona` |
| Short castell names | Abbreviate castells in the results (see [Short castell names](#short-castell-names)) | off |

Saving the settings clears the cache. Use **Test connection** to check your credentials: it makes a fresh request to the agenda endpoint and reports how many upcoming events were returned. **Clear cache** discards every cached response.

### Configuring through `wp-config.php`

Every setting can also be defined as a constant. A constant always takes priority over the saved field, and its field is shown disabled in the admin.

```php
define( 'CCCC_API_TOKEN_ID',    'your-token-id' );
define( 'CCCC_API_TOKEN_KEY',   'your-token-key' );
define( 'CCCC_API_COLLA_ID',    46 );
define( 'CCCC_API_OWN_NAME',    'Castellers de Badalona' );
define( 'CCCC_API_SHORT_NAMES', true );
```

Defining the token in `wp-config.php` keeps it out of the database. `CCCC_API_VERSION`, `CCCC_API_FILE` and `CCCC_API_DIR` are reserved for the plugin itself.

## Usage

Add a shortcode to any page, post or widget that supports shortcodes. In the block editor, use a *Shortcode* block.

### `[castellers_agenda]`: upcoming events

| Attribute | Default | Description |
|---|---|---|
| `limit` | `0` (all) | Maximum number of events |
| `show_colles` | `yes` | `yes` lists the other participating colles (linked to their website when the API provides one); any other value hides them |
| `date_format` | automatic | A [PHP date format](https://www.php.net/manual/en/datetime.format.php), for example `d/m/Y` |

```
[castellers_agenda]
[castellers_agenda limit="5" show_colles="no"]
[castellers_agenda date_format="d/m/Y"]
```

Events are sorted by date, soonest first.

### `[castellers_results]`: past results

| Attribute | Default | Description |
|---|---|---|
| `year` | none | A four-digit year: the whole calendar year (1 January to 31 December) |
| `date_start` | none | Start of a custom range, `YYYY-MM-DD` |
| `date_end` | none | End of a custom range, `YYYY-MM-DD` |
| `order` | `desc` | `desc` (newest first) or `asc` |
| `limit` | `0` (all) | Maximum number of events |
| `date_format` | automatic | A PHP date format |
| `picker` | `no` | `yes` shows a year dropdown (see below) |
| `first_year` | `1997` | Oldest year offered by the dropdown |
| `short_names` | empty (uses the setting) | Override the [short castell names](#short-castell-names) setting for this shortcode: `yes` or `no` |

With no `year`, `date_start` or `date_end`, the shortcode shows from 1 January of the current year up to today. An invalid date is ignored and the default for that end is used.

```
[castellers_results]
[castellers_results year="2025"]
[castellers_results year="2026" order="asc" limit="10"]
[castellers_results date_start="2025-09-01" date_end="2026-06-30"]
[castellers_results year="2026" short_names="yes"]
```

Within each event, castells are listed by round. Placeholder details such as `-` or `--` sent by the API are not shown.

### Year picker

```
[castellers_results picker="yes"]
[castellers_results picker="yes" first_year="2005" order="asc"]
```

The dropdown lists every year from the current year down to `first_year`, newest first. Choosing a year reloads the page with `?cb_year=YYYY` in the URL, so every year has its own shareable link. Details:

- The current year is shown first, or the `year` attribute if you set one.
- `date_start` and `date_end` are ignored when `picker="yes"`.
- A missing or invalid `cb_year` falls back to the default year; other query parameters of the page are preserved.
- The dropdown submits automatically through a small script file (`public/js/year-picker.js`) loaded only when the picker is shown; without JavaScript a **Show** button appears. It works under a strict Content-Security-Policy because there is no inline JavaScript.

### Short castell names

Enable it under **Settings → Castellers API → Short castell names** (or `CCCC_API_SHORT_NAMES`). It only affects the results. You can override it for one shortcode with `short_names="yes"` or `short_names="no"`:

```
[castellers_results year="2026" short_names="yes"]
[castellers_results year="2026" short_names="no"]
```

| Rule | Example |
|---|---|
| `Pilar de N` → `pdN` | `Pilar de quatre` → `pd4` |
| `N de M` → `NdM` | `Tres de set` → `3d7` |

Any text after the name is kept as it is (in lowercase), so `Pilar de quatre per sota` becomes `pd4 per sota` and `Tres de set amb pilar / agulla` becomes `3d7 amb pilar / agulla`. Numbers are recognised from *un* (1) to *deu* (10). Names that match neither rule, such as `Torre de set` or `Vano de cinc`, are shown in full. If you page-cache the site, purge the cache after changing this setting.

### Dates

On a site whose locale is Catalan (`ca`), dates read like "8 de novembre de 2026" or "15 d’octubre de 2026". On other locales the format is `j F Y`. The `date_format` attribute overrides this in both shortcodes.

## HTML output and styling

The plugin outputs no CSS. Add your own under **Appearance → Customize → Additional CSS**, in the Site Editor's *Additional CSS*, or in a child theme. It enqueues a small script only when the year picker is shown.

In version 2.0.0 all CSS classes were renamed from `cb-*` to `cccc-*`; see [Updating](#updating).

### Agenda

```html
<div class="cccc-agenda">
  <article class="cccc-diada">
    <h3 class="cccc-diada-title">Diada dels Castellers de Caldes de Montbui</h3>
    <p class="cccc-diada-when"><time datetime="2026-11-08">8 de novembre de 2026</time> · 11:30 h</p>
    <p class="cccc-diada-where">Plaça de l'Església, Caldes de Montbui</p>
    <p class="cccc-diada-note">…</p>                       <!-- only if the API has a comment -->
    <p class="cccc-diada-colles">With: <a href="…">…</a></p> <!-- only if there are other colles -->
  </article>
</div>
```

### Results

```html
<form class="cccc-year-picker" method="get" action="">…</form>   <!-- only with picker="yes" -->
<div class="cccc-results">
  <article class="cccc-diada">
    <h3 class="cccc-diada-title">Concurs de Castells de Torredembarra</h3>
    <p class="cccc-diada-when"><time datetime="2026-09-27">27 de setembre de 2026</time></p>
    <p class="cccc-diada-where">Plaça del Castell, Torredembarra</p>
    <p class="cccc-diada-note">…</p>                          <!-- hidden when the API sends "-" or "--" -->
    <ol class="cccc-actuacions">
      <li class="cccc-actuacio cccc-result-descarregat">
        <span class="cccc-castell">Cinc de set</span> <span class="cccc-resultat">Descarregat</span>
      </li>
    </ol>
  </article>
</div>
```

Other classes: `cccc-agenda-empty`, `cccc-results-empty` (empty lists) and `cccc-api-error` (API unavailable). The `cccc-result-…` class on each castell is built from the result text sent by the API (for example `cccc-result-descarregat` or `cccc-result-intent-desmuntat`); check your page source to see which ones your data produces.

### Example CSS

```css
.cccc-agenda, .cccc-results { display: grid; gap: 1rem; }
.cccc-diada { padding: 1rem 1.25rem; border: 1px solid #ddd; border-radius: 8px; }
.cccc-diada-title { margin: 0 0 .25rem; font-size: 1.1rem; }
.cccc-diada-when { font-weight: 600; margin: 0; }
.cccc-diada-where, .cccc-diada-colles { margin: .25rem 0 0; color: #555; }
.cccc-actuacions { margin: .75rem 0 0; padding-left: 1.25rem; }
.cccc-castell { font-weight: 600; }
.cccc-result-descarregat .cccc-resultat { color: #1a7f37; }
.cccc-result-intent-desmuntat .cccc-resultat { color: #b42318; }
```

## Caching

- Each distinct request (endpoint, colla and parameters) is cached as a WordPress transient for **15 minutes**.
- Results whose date range ended **more than one year ago** are treated as closed history and cached for **30 days** instead. The current year, the previous year (which may still be corrected) and the agenda keep the 15-minute cache.
- The last good response is also kept for **7 days** (30 days for closed history). If the API is unreachable or returns invalid XML, this stale copy is shown instead of an error.
- Cache keys do not change for closed years; the TTL is chosen per request.
- **Save settings** and **Clear cache** invalidate everything at once by changing a cache version number that is part of every cache key.
- The API token is never part of a cache key.
- Only the API's XML is cached, not the HTML. If you also use a page-caching plugin or CDN, purge that cache after changing settings, and make sure URLs with `?cb_year=…` are cached as separate pages (most plugins do this by default).

## Languages and translations

English is the source language and **Catalan** (`ca`) is bundled. This covers the settings page, the front-end messages and the plugin's name and description in the Plugins list.

- The **front-end** follows the *site language* (Settings → General → Site Language).
- The **admin** follows each user's own language (Users → Profile → Language), so an administrator can use English while the site is in Catalan.
- Text that comes from the API (event titles, places, results, castell names) is shown as received.

### Adding or improving a translation

```bash
# 1. Update the template after changing strings in the code (WP-CLI i18n command)
wp i18n make-pot . languages/castellers-api.pot --domain=castellers-api --exclude=tests,docs,dist

# 2. Update an existing translation, or copy the .pot to languages/castellers-api-<locale>.po for a new one
msgmerge --update languages/castellers-api-ca.po languages/castellers-api.pot

# 3. Translate the .po (for example with Poedit), then compile it
msgfmt --check --check-format --statistics -o languages/castellers-api-ca.mo languages/castellers-api-ca.po
```

Commit both the `.po` and the compiled `.mo`. The Catalan translation was prepared with AI assistance; corrections from native speakers are very welcome.

## Security and privacy

- API calls are made **server-side**; the token is never sent to visitors' browsers.
- The token key is stored in the `wp_options` table in plain text unless you define `CCCC_API_TOKEN_KEY` in `wp-config.php`. The settings page never shows the saved key.
- The settings page and its actions (test connection, clear cache) require the `manage_options` capability, and the actions are protected with nonces.
- All output is escaped. XML is parsed with network access disabled (`LIBXML_NONET`), and shortcode attributes and the `cb_year` parameter are validated.
- Only logged-in administrators see the "configure the API credentials" hint on pages; visitors see a generic message.
- **Never commit credentials.** This repository contains none; the files in `docs/samples/` are trimmed examples without contact data. Check the terms of use of the API before publishing a site that uses it.

## Troubleshooting

| Symptom | Likely cause and fix |
|---|---|
| "Data is not available right now." | Wrong credentials or colla ID, API unreachable, or outbound HTTPS blocked. Use **Test connection**; check the host's firewall. |
| "configure the API credentials" (administrators only) | Token ID or key is empty. Fill both fields or define the constants. |
| Dates appear in English | The site language is not Catalan. Change it under Settings → General, or use `date_format`. |
| The year dropdown does not reload the page | JavaScript is disabled: use the **Show** button. If a strict Content-Security-Policy is active, allow the plugin's script (`public/js/year-picker.js`). |
| Everyone sees the same year | A page cache ignores the query string. Configure it to vary on `cb_year`. |
| New settings or short names don't show | A page cache or CDN is serving old HTML. Purge it. |
| A year shows "No results for this period." | The API has no results for that year, or the colla ID is wrong. |
| Strings are not translated | Check the locale, that `languages/*.mo` exists, and that the `.mo` was recompiled after editing the `.po`. |

## Development

For AI coding agents, see [@AGENTS.md](AGENTS.md) for instructions, rules and workflows. Tool-specific files (`CLAUDE.md`, `GEMINI.md`, `.github/copilot-instructions.md`, `.aider.conf.yml`) point only to AGENTS.md.

### Structure

```
castellers-api/
├── castellers-api.php          plugin header, constants, loader
├── uninstall.php               removes settings and cached data on delete
├── readme.txt                  WordPress-style readme (English and Catalan)
├── README.md / README.ca.md    documentation (English / Català)
├── CHANGELOG.md                changelog (English and Catalan)
├── LICENSE                     MIT
├── includes/                   code shared by public and admin
│   ├── class-cccc-settings.php   configuration (wp-config constants and saved option)
│   ├── class-cccc-client.php     HTTP request, caching and XML parsing
│   └── class-cccc-format.php     text, date and castell-name helpers
├── public/
│   ├── class-cccc-shortcodes.php the two shortcodes (front-end output)
│   └── js/year-picker.js       auto-submit for the year picker (enqueued on demand)
├── admin/                      loaded only in the dashboard
│   ├── class-cccc-admin.php      settings page logic and form handlers
│   └── views/settings-page.php   settings page template
├── languages/                  .pot template and the Catalan .po/.mo
├── docs/samples/               trimmed example API responses
├── tests/
│   ├── test-format.php         checks for the pure helpers
│   ├── smoke-test.php          whole plugin on WordPress stubs, English and Catalan
│   └── stubs.php               minimal WordPress stand-ins for the smoke test
└── bin/build-zip.sh            builds the installable zip
```

Conventions: classes are prefixed `CCCC_` and live in `class-*.php` files; global functions and options use the `cccc_api_` prefix; CSS classes use the `cccc-` prefix; every user-visible string uses the `castellers-api` text domain with English source text.

### Checks

Run from the repository root. Needs PHP 7.4+ (8.x also works); `gettext` (`msgfmt`) and `zip` for the last two.

```bash
for f in $(find . -name '*.php'); do php -l "$f" | grep -v '^No syntax'; done   # syntax check (prints nothing when clean)
php tests/test-format.php                                                      # helper checks: castell names, entities, dates (no WordPress needed)
php tests/smoke-test.php                                                       # whole plugin on WordPress stubs + docs/samples XML, English and Catalan
msgfmt --check --check-format --statistics -o /dev/null languages/castellers-api-ca.po   # translation sanity
```

There is no automated test suite for the WordPress integration yet. Before a release, test manually on a staging site: save the settings, press **Test connection**, render both shortcodes (with `picker="yes"` and with short names on and off), and switch the site and user languages between English and Catalan.

### Building the zip

```bash
bash bin/build-zip.sh      # creates dist/castellers-api-<version>.zip (requires zip)
```

The zip contains only what WordPress needs (no docs, tests or dev files).

### Contributing

Issues and pull requests are welcome, including translations. Please keep user-visible strings translatable, run the checks above and describe how you tested your change.

## AI assistance

This project was developed with the assistance of **Claude**, an AI assistant made by Anthropic. In practice:

- The plugin code, the Catalan translation, the documentation and the build and test scripts were drafted and iterated in conversation with Claude, following requirements and feedback from the maintainer.
- Automated verification is limited to PHP syntax checks, the helper checks in `tests/` and stub-based runs of the shortcodes. Behaviour inside a full WordPress installation is not covered by an automated suite, so test it manually (see [Checks](#checks)).
- AI-generated code and translations can contain errors or miss edge cases. Review the code, test on a staging site first, and report any problem you find.
- The maintainer remains responsible for what is published in this repository.

## License

Released under the [MIT License](LICENSE). The English text of the license is the only legally binding version.
