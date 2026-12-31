# Hand-off notes

The state of the project for whoever picks it up next (human or AI). **Update this file whenever you finish or start something.** Rules are in [AGENTS.md](../AGENTS.md); this file is about *where things stand*.

State as of **v2.0.0**.

## What exists and works

- Shortcodes `[castellers_agenda]` and `[castellers_results]`, with all attributes in the READMEs.
- Year picker (`picker`, `first_year`): submits through `public/js/year-picker.js`, enqueued with handle `castellers-api-year-picker` only when the picker is rendered; no inline JavaScript, so it works under a strict Content-Security-Policy. The `<noscript>` **Show** button is still there. The query parameter remains `cb_year`.
- Short castell names: setting or `CCCC_API_SHORT_NAMES`, plus the `short_names` attribute on `[castellers_results]` (`yes`/`no`) to override the global setting per shortcode.
- Public CSS classes use the `cccc-` prefix (breaking rename from `cb-*` in v2.0.0, with migration notes in both READMEs, `readme.txt` and `CHANGELOG.md`).
- Caching with stale fallback: agenda, current year and previous year keep 15 minutes fresh / 7 days stale. Results (`actuacions`) whose `date_end` is older than one year before today (site timezone) are treated as closed history and cached for **30 days** fresh and **30 days** stale (`CCCC_Client::CLOSED_TTL`). Cache keys are unchanged; `CCCC_Client::is_closed()` chooses the TTL.
- Settings page with test-connection and clear-cache tools, `wp-config.php` overrides, cache with stale fallback, uninstall cleanup.
- English source strings with a bundled Catalan translation (45 messages) covering admin and front-end.
- Bilingual documentation, MIT license, AI-assistance disclosure.
- Checks: syntax, `tests/test-format.php`, `tests/smoke-test.php` (stubs, English and Catalan). All pass.
- The maintainer has used earlier versions in a local WordPress; features added since then (picker, short names, i18n, settings changes, external picker script, `short_names` attribute, closed-year cache TTL) were verified only through the stub-based tests unless the maintainer says otherwise.

## Decision log (do not undo without asking)

| Decision | Reason |
|---|---|
| Plain semantic HTML with `cccc-*` classes; **no bundled CSS, no table layout** | The maintainer wants to style the output by hand; a table layout was requested and then withdrawn. v2.0.0 renamed the public classes from `cb-*` to `cccc-*` with a migration note |
| Prefix `CCCC_` / `CCCC_API_` / `cccc_api_` / `cccc-` (CSS); the query parameter stays `cb_year` | Chosen by the maintainer. The CSS prefix changed in v2.0.0; `cb_year` is kept for backwards compatibility with existing links and page-cache configs |
| `wp-config.php` constants override the settings page, for every setting including the own-colla name | Maintainer's requirement; also lets the token stay out of the database |
| Shortcodes always loaded; only admin code is gated on `is_admin()` | `is_admin()` is true in `admin-ajax.php` and builder previews |
| Cache invalidation by version number in the key | Works with any object cache; no need to enumerate transients |
| Closed results (`date_end` older than one year ago) cached 30 days fresh and 30 days stale; agenda, current and previous year keep 15 min fresh / 7 days stale | Closed history rarely changes; the previous year may still be corrected from time to time. Keys stay unchanged so the cache version still controls invalidation |
| Year picker uses an external enqueued script, no inline JS | Works under a strict Content-Security-Policy; `<noscript>` Show button keeps no-JS users working |
| `short_names` attribute on `[castellers_results]`, empty means the global setting | Lets a page override the global short-names choice without changing it for the whole site |
| Admin hint about missing credentials is shown only to administrators | Visitors must not see configuration details |
| English source strings + `.po`/`.mo`; admin follows user locale, front-end follows site locale | WordPress convention; lets an administrator use English on a Catalan site |
| Documentation (READMEs, changelog, readme.txt) bilingual; agent docs English only | Maintainer's requirement for user docs; agents work best in English |
| MIT license; English text only is binding | Maintainer's choice; license text is not translated |
| The AI-assistance disclosure is part of the product (docs, header, About section) | Maintainer's requirement |
| Short names only for `Pilar de N` and `N de M` | Exactly the rules the maintainer specified; others (torre, vano) are left in full |

## Open items needing the maintainer

1. Add `Plugin URI:` (and README links) once the GitHub repository exists.
2. Check the Catalan WordPress terms used in the translation and docs (*Paràmetres*, *Connectors*, *Idioma del lloc*, *Aparença*) against the real Catalan wp-admin, and ask a native speaker to review the translation. It was prepared with AI assistance.
3. Test in a real WordPress: settings save, nonce-protected buttons, Catalan loading under locale `ca` (site and user), picker behind a page cache and under a strict Content-Security-Policy, uninstall.
4. Publish/tag v2.0.0 and announce the breaking CSS prefix rename (`cb-*` → `cccc-*`) to users; the code and migration notes are ready.

## Backlog (ideas, **not approved**; ask before starting)

- More short-name rules (`Torre de N`, `Vano de N`, …): the maintainer must supply the abbreviations.
- GitHub Actions workflow running the checks from AGENTS.md.
- Integration tests in a real WordPress (for example with `wp-env` and PHPUnit).
- Multisite-aware uninstall.

## Known limitations

- Single-site only for uninstall cleanup; multisite is untested.
- The year picker needs JavaScript for auto-submit (the **Show** button appears without it); the script is enqueued as an external file.
- Results are for the configured colla only; `own_name` matching is an exact case-insensitive comparison of the colla name.
- The API data is shown as received (including a repeated `ronda`, free-text results).
- `first_year` is clamped to 1900..current year.
- Tests use stubs, not WordPress.

## Environment notes

- No build tooling. Needed to work: PHP CLI, `gettext` (`msgfmt`, optionally `xgettext`/`msgmerge`), `zip`. If `bin/build-zip.sh` is not executable on your system, call it with `bash`.
- Never put real credentials or real API dumps in the repository.
