# Hand-off notes

The state of the project for whoever picks it up next (human or AI). **Update this file whenever you finish or start something.** Rules are in [AGENTS.md](../AGENTS.md); this file is about *where things stand*.

State as of **v1.5.0**.

## What exists and works

- Shortcodes `[castellers_agenda]` and `[castellers_results]`, with all attributes in the READMEs; year picker (`picker`, `first_year`); short castell names (setting or `CCCC_API_SHORT_NAMES`).
- Settings page with test-connection and clear-cache tools, `wp-config.php` overrides, cache with stale fallback, uninstall cleanup.
- English source strings with a bundled Catalan translation (45 messages) covering admin and front-end.
- Bilingual documentation, MIT license, AI-assistance disclosure.
- Checks: syntax, `tests/test-format.php`, `tests/smoke-test.php` (stubs, English and Catalan). All pass.
- The maintainer has used earlier versions in a local WordPress; features added since then (picker, short names, i18n, settings changes) were verified only through the stub-based tests unless the maintainer says otherwise.

## Decision log (do not undo without asking)

| Decision | Reason |
|---|---|
| Plain semantic HTML with `cb-*` classes; **no bundled CSS, no table layout** | The maintainer wants to style the output by hand; a table layout was requested and then withdrawn |
| Prefix `CCCC_` / `CCCC_API_` / `cccc_api_` | Chosen by the maintainer. CSS classes keep `cb-`: they are public markup, renaming them would break sites |
| `wp-config.php` constants override the settings page, for every setting including the own-colla name | Maintainer's requirement; also lets the token stay out of the database |
| Shortcodes always loaded; only admin code is gated on `is_admin()` | `is_admin()` is true in `admin-ajax.php` and builder previews |
| Cache invalidation by version number in the key | Works with any object cache; no need to enumerate transients |
| Admin hint about missing credentials is shown only to administrators | Visitors must not see configuration details |
| English source strings + `.po`/`.mo`; admin follows user locale, front-end follows site locale | WordPress convention; lets an administrator use English on a Catalan site |
| Documentation (READMEs, changelog, readme.txt) bilingual; agent docs English only | Maintainer's requirement for user docs; agents work best in English |
| MIT license; English text only is binding | Maintainer's choice; license text is not translated |
| The AI-assistance disclosure is part of the product (docs, header, About section) | Maintainer's requirement |
| Short names only for `Pilar de N` and `N de M` | Exactly the rules the maintainer specified; others (torre, vano) are left in full |

## Open items needing the maintainer

1. `LICENSE` still says `Copyright (c) 2026 <COPYRIGHT HOLDER>`: fill in.
2. Add `Plugin URI:` (and README links) once the GitHub repository exists.
3. Check the Catalan WordPress terms used in the translation and docs (*Paràmetres*, *Connectors*, *Idioma del lloc*, *Aparença*) against the real Catalan wp-admin, and ask a native speaker to review the translation. It was prepared with AI assistance.
4. Test in a real WordPress: settings save, nonce-protected buttons, Catalan loading under locale `ca` (site and user), picker behind a page cache, uninstall.

## Backlog (ideas, **not approved**; ask before starting)

- Longer cache time for closed years (past results rarely change): offered to the maintainer, no answer yet.
- Replace the picker's inline `onchange` by an enqueued script, so it works under a strict Content-Security-Policy.
- More short-name rules (`Torre de N`, `Vano de N`, …): the maintainer must supply the abbreviations.
- A `short_names` shortcode attribute to override the global setting per page.
- GitHub Actions workflow running the checks from AGENTS.md.
- Integration tests in a real WordPress (for example with `wp-env` and PHPUnit).
- Multisite-aware uninstall.
- Consider renaming the `cb-` CSS prefix to `cccc-` in a major version, with a migration note.

## Known limitations

- Single-site only for uninstall cleanup; multisite is untested.
- The year picker needs JavaScript for auto-submit (a button appears without it) and uses an inline handler.
- Results are for the configured colla only; `own_name` matching is an exact case-insensitive comparison of the colla name.
- The API data is shown as received (including a repeated `ronda`, free-text results).
- `first_year` is clamped to 1900..current year.
- Tests use stubs, not WordPress.

## Environment notes

- No build tooling. Needed to work: PHP CLI, `gettext` (`msgfmt`, optionally `xgettext`/`msgmerge`), `zip`. If `bin/build-zip.sh` is not executable on your system, call it with `bash`.
- Never put real credentials or real API dumps in the repository.
