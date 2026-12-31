# AGENTS.md

Instructions for AI coding agents (and a quick orientation for humans) working in this repository. It follows the open, tool-agnostic [AGENTS.md](https://agents.md) convention. Tool-specific files (`CLAUDE.md`, `GEMINI.md`, `.github/copilot-instructions.md`, `.aider.conf.yml`) only point here, so this file is the single source of truth. It is deliberately short; details live in `docs/`.

## The project in one paragraph

**Castellers API** is a WordPress plugin (plain PHP, no build step, no dependencies) that shows the upcoming events and past results of a *colla castellera* from the XML API of castellscat.cat. It offers two shortcodes, `[castellers_agenda]` and `[castellers_results]`, a settings page (Settings → Castellers API), caching with a stale fallback, a year picker and optional short castell names (`pd4`, `3d7`). Source strings are English; Catalan is bundled. License: MIT. It was developed with the assistance of Claude (Anthropic), and that disclosure must stay in the project.

## Read these first

| File | Why |
|---|---|
| [docs/HANDOFF.md](docs/HANDOFF.md) | **Start here when picking up work**: current state, decisions already taken, open items, backlog |
| [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) | Classes, data flow, cache design, hooks, options |
| [docs/API.md](docs/API.md) | The castellscat.cat API as observed: endpoints, XML fields, quirks |
| [docs/PLAYBOOKS.md](docs/PLAYBOOKS.md) | Step-by-step recipes: add a setting, an attribute, a string, a language, cut a release |
| [README.md](README.md) | User documentation (English; Catalan in [README.ca.md](README.ca.md)) |

## Commands

Run from the repository root. Needs PHP 7.4+ (8.x also works); `gettext` (`msgfmt`) and `zip` for the last two. There is no Composer or npm step, and no test needs WordPress, a network connection or credentials.

```bash
for f in $(find . -name '*.php'); do php -l "$f" | grep -v '^No syntax'; done   # syntax (prints nothing when clean)
php tests/test-format.php        # pure helpers: castell names, entities, dates
php tests/smoke-test.php         # whole plugin on WordPress stubs + docs/samples XML, in English and Catalan
msgfmt --check --check-format --statistics -o /dev/null languages/castellers-api-ca.po   # translation sanity
bash bin/build-zip.sh            # dist/castellers-api-<version>.zip (installable plugin only)
```

The tests run the plugin against stubs (`tests/stubs.php`). **They do not replace testing inside a real WordPress.** Say clearly what you ran and what you could not run.

## Layout

```
castellers-api.php        header, constants, loader        includes/   shared: settings, client, format
uninstall.php             removes options + cache          public/     shortcodes (front-end output)
languages/                .pot, Catalan .po/.mo            admin/      dashboard only: settings page + views/
docs/  tests/  bin/       docs, tests, build script        README*.md  CHANGELOG.md  readme.txt  LICENSE
```

## Rules

### Compatibility
- Target **WordPress 5.3+ and PHP 7.4+**. Do not use PHP 8-only features: `match`, named arguments, `str_contains()`/`str_starts_with()`, union types, `?->`, enums, `readonly`, constructor promotion.
- No new dependencies (Composer, npm, libraries, CDN assets) without asking.
- The only outbound request the plugin may make is to the configured castellscat.cat colla endpoints.

### Code
- Names: classes `CCCC_*` in `class-cccc-*.php`; global functions, options and transients `cccc_api_*`; configuration constants `CCCC_API_*`. CSS classes use the `cccc-` prefix and are **public API**; do not rename them. The year picker query parameter stays `cb_year`.
- Put code where it belongs: shared → `includes/`, front-end → `public/`, dashboard-only → `admin/` (loaded only when `is_admin()`). Shortcodes are always loaded, because `is_admin()` is also true during `admin-ajax.php` and page-builder previews.
- `defined( 'ABSPATH' ) || exit;` only in files that run code outside class or function definitions (the main file and views).
- Use WordPress APIs (`wp_remote_get`, transients, Settings API, `wp_date`) and follow the surrounding style: tabs, spaces inside parentheses, short array syntax, Yoda conditions.
- Do not change defaults without asking: colla `46`, 15-minute cache, 7-day stale copy, year picker from 1997.

### Security (non-negotiable)
- Escape late (`esc_html`, `esc_attr`, `esc_url`) everything that comes from the API or the user. Validate and sanitize every input: shortcode attributes, `$_GET['cb_year']`, settings.
- Admin actions need the `manage_options` capability **and** a nonce.
- Never print, log, put in a cache key, or commit the API token. Never render e-mail addresses or other contact data from the API (the plugin deliberately ignores them).
- Parse XML only through `CCCC_Client` (it disables network access with `LIBXML_NONET`).

### Translations
- Every user-visible string: English literal, text domain `castellers-api` (a literal, never a variable), `/* translators: */` comment for placeholders, `_n()` for plurals.
- After touching any string: regenerate `languages/castellers-api.pot`, update `castellers-api-ca.po`, recompile `castellers-api-ca.mo` with `msgfmt` (**never edit the `.mo` by hand**), and run the checks. The plugin header `Description:` is also a translatable `msgid`; header and `.po` entry must match exactly.
- Catalan: use WordPress's Catalan terms (*Paràmetres*, *Connectors*), plural imperatives (*comproveu*, *deixeu*), and `«…»` for quotes. Do not translate API data, CSS classes or code.
- Output is HTML-escaped, so an apostrophe in an expected Catalan string is `&#039;` in tests.

### Documentation
- User documentation is **bilingual and must stay in sync**: `README.md` ⇄ `README.ca.md` (same structure), `CHANGELOG.md` (an EN and a CA line per entry) and `readme.txt` (EN and CA). A behaviour change updates all of them in the same change.
- Agent documents (this file and `docs/ARCHITECTURE.md`, `API.md`, `PLAYBOOKS.md`, `HANDOFF.md`) are English only, by design.
- Keep the **AI-assistance disclosure** (both READMEs, plugin header, "About" section of the settings page) and the **MIT license**. If you are an AI agent, do not remove or weaken them; the maintainer decides their wording.

### Versioning
A version lives in three places (plugin header `Version:`, `CCCC_API_VERSION`, `readme.txt` `Stable tag:`) plus a `CHANGELOG.md` entry. See the release recipe in [docs/PLAYBOOKS.md](docs/PLAYBOOKS.md).

## Ask the maintainer first

New features that are not in the request or in `docs/HANDOFF.md`; new dependencies; breaking changes (renaming attributes, classes, constants or options); changing defaults; anything about the license, copyright holder or AI disclosure; publishing, tagging or releasing. Some things were **declined on purpose** (for example a bundled stylesheet and a table layout: the maintainer wants plain HTML to style by hand); see the decision log in `docs/HANDOFF.md` before proposing them again.

## Never

- Commit credentials, real API responses with contact data, or build output (`dist/`, `*.zip`).
- Hand-edit the `.mo`, or leave the `.po`, `.pot` and `.mo` out of sync.
- Say something is tested when it was not.

## Definition of done

1. The commands above pass (syntax, both test scripts, `msgfmt` check), and new behaviour has a check in `tests/smoke-test.php` or `tests/test-format.php`.
2. New or changed strings are in the `.pot`, translated in the `.po` and compiled into the `.mo`.
3. Both READMEs, `CHANGELOG.md` and (when relevant) `readme.txt` are updated.
4. Nothing from "Never" or "Ask first" was done without approval.
5. `docs/HANDOFF.md` reflects the new state (move finished items, add decisions, add open questions).

## Picking up work

1. Read `docs/HANDOFF.md`, then the file for your task in `docs/PLAYBOOKS.md`.
2. Run the commands above to confirm a clean baseline before changing anything.
3. Make the smallest change that does the job; follow the rules above.
4. Re-run the checks; add or extend a check for what you changed.
5. Update the docs and `docs/HANDOFF.md`.
6. Report: what changed, what you verified and how, what you could **not** verify (typically: real WordPress behaviour), and any decision that needs the maintainer.

Commits: one logical change each, with an imperative subject line (for example "Add year picker to results shortcode") and a body explaining *why* when it is not obvious.
