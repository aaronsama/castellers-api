# Playbooks

Step-by-step recipes for the common tasks. Always finish with the checks in [AGENTS.md](../AGENTS.md#commands).

## Add or change a shortcode attribute

1. `public/class-cccc-shortcodes.php`: add the attribute and its default to `shortcode_atts()`, validate it, use it.
2. Update the attribute table and examples in **both** `README.md` and `README.ca.md` (same place, same wording in each language), and the example table in `admin/views/settings-page.php` if it is worth showing there.
3. Add a check to `tests/smoke-test.php`.
4. New visible strings → see "Add or change a translatable string".
5. Add a `CHANGELOG.md` entry (EN and CA).

## Add a setting (optionally with a `wp-config.php` constant)

1. `includes/class-cccc-settings.php`: add the key to `CONSTANTS`, and an accessor if it needs conversion (see `short_names()`).
2. `admin/class-cccc-admin.php`: handle it in `sanitize()`. Text/number fields follow the `isset()` pattern; a checkbox follows the `is_locked()` pattern.
3. `admin/views/settings-page.php`: render it with `render_field()` or `render_checkbox()`, passing translated label and help.
4. Document the constant in the plugin header comment and in the configuration tables of both READMEs.
5. Strings → translation steps below. Test: `sanitize()` behaviour and the effect of the setting in `tests/smoke-test.php`.

## Add or change a translatable string

1. In code: English literal, domain `castellers-api`, `/* translators: */` comment for placeholders, `_n()` for plurals.
2. Regenerate the template (either command works):
   ```bash
   wp i18n make-pot . languages/castellers-api.pot --domain=castellers-api --exclude=tests,docs,dist
   # without WP-CLI:
   xgettext --language=PHP --from-code=UTF-8 --add-comments=translators --keyword=__ --keyword=_e \
     --keyword=esc_html__ --keyword=esc_attr__ --keyword=esc_html_e --keyword=_n:1,2 \
     -o languages/castellers-api.pot $(find . -name '*.php' -not -path './languages/*' | sort)
   ```
   The `xgettext` route does not extract the plugin header, so keep the header `Description:` entry in the `.pot` and `.po` (`msgid` identical to the header text).
3. `msgmerge --update languages/castellers-api-ca.po languages/castellers-api.pot`, then fill in the new Catalan strings.
4. `msgfmt --check --check-format --statistics -o languages/castellers-api-ca.mo languages/castellers-api-ca.po` (zero untranslated, no format errors).
5. If a Catalan assertion is needed in a test, remember apostrophes are `&#039;` in escaped output.

## Add a language

Copy `languages/castellers-api.pot` to `languages/castellers-api-<locale>.po` (for example `es_ES`), set the `Language:` and `Plural-Forms:` headers, translate, compile the `.mo` as above. Mention the language in both READMEs and the changelog. No code change is needed.

## Change or extend the short castell names

Rules live in `CCCC_Format::castell_short()` and the number words in `CCCC_Format::NUMBERS`. Matching is on the lower-cased name, whole words only; unmatched names must fall back to sentence case. Add cases to `tests/test-format.php` first (include a case that must **not** match). Update the rule table in both READMEs and the help text of the setting (and its translation).

## React to an API change

1. Update `docs/samples/*.sample.xml` to the new shape (strip contact data).
2. Update parsing in `public/class-cccc-shortcodes.php` and, if needed, `CCCC_Client`.
3. Update the tests and `docs/API.md`.
4. Consider whether the stale fallback should keep serving old data (it caches raw XML; bump the cache version if the parsing of old XML would now break).

## Release a version

1. Decide the version number (patch: fixes; minor: backwards-compatible features; major: anything that renames attributes, classes, constants or options).
2. Set it in three places: plugin header `Version:`, `define( 'CCCC_API_VERSION', … )` in `castellers-api.php`, and `Stable tag:` in `readme.txt`.
3. Add the entry to `CHANGELOG.md`, one EN and one CA line.
4. Regenerate the `.pot` (its `Project-Id-Version` carries the version) and recompile the `.mo`.
5. Run every check, then `bash bin/build-zip.sh` and look at the zip contents (no docs, tests, or agent files).
6. **Ask the maintainer** before tagging or publishing anything.
