# Changelog / Registre de canvis

All notable changes to this project are documented here, in English and Catalan.
Aquí es documenten tots els canvis rellevants del projecte, en anglès i en català.

## 1.5.0

- **EN:** Admin and front-end are now fully translatable, with English as the source language and a bundled Catalan translation (`languages/`). Added an "About" section to the settings page, bilingual documentation (`README.md`, `README.ca.md`), the MIT license and an explicit AI-assistance notice. Added `tests/`, `docs/samples/` and `bin/build-zip.sh`.
- **CA:** L'administració i la web pública ja són totalment traduïbles, amb l'anglès com a idioma d'origen i una traducció al català inclosa (`languages/`). S'ha afegit una secció «Quant a» a la pàgina de paràmetres, documentació bilingüe (`README.md`, `README.ca.md`), la llicència MIT i un avís explícit sobre l'ajuda de la IA. S'han afegit `tests/`, `docs/samples/` i `bin/build-zip.sh`.

## 1.4.0

- **EN:** New setting (and `CCCC_API_SHORT_NAMES` constant) to show castells with short names: `Pilar de N` → `pdN`, `N de M` → `NdM`.
- **CA:** Nou paràmetre (i constant `CCCC_API_SHORT_NAMES`) per mostrar els castells amb noms curts: `Pilar de N` → `pdN`, `N de M` → `NdM`.

## 1.3.0

- **EN:** `picker="yes"` on `[castellers_results]` shows a year dropdown (`first_year`, default 1997).
- **CA:** `picker="yes"` a `[castellers_results]` mostra un desplegable d'anys (`first_year`, per defecte 1997).

## 1.2.0

- **EN:** Code split into `includes/`, `public/` and `admin/`, following WordPress plugin conventions.
- **CA:** Codi separat en `includes/`, `public/` i `admin/`, seguint les convencions dels connectors de WordPress.

## 1.1.0

- **EN:** Settings page (token, colla ID, own colla name), "Test connection" and "Clear cache" buttons, `wp-config.php` constants and cleanup on uninstall.
- **CA:** Pàgina de paràmetres (token, ID de la colla, nom de la colla pròpia), botons «Prova la connexió» i «Buida la memòria cau», constants de `wp-config.php` i neteja en desinstal·lar.

## 1.0.0

- **EN:** First version: `[castellers_agenda]` and `[castellers_results]` shortcodes, XML parsing, 15-minute cache with a 7-day stale fallback, Catalan date formatting.
- **CA:** Primera versió: codis curts `[castellers_agenda]` i `[castellers_results]`, anàlisi de l'XML, memòria cau de 15 minuts amb còpia de reserva de 7 dies i format de dates en català.
