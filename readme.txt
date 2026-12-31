=== Castellers API ===
Tags: castellers, events, results, api, shortcode, catalan
Requires at least: 5.3
Requires PHP: 7.4
Stable tag: 2.0.0
License: MIT
License URI: https://opensource.org/licenses/MIT

Shows the upcoming events and the past results of a colla castellera from the castellscat.cat API, using shortcodes.

== Description ==

Two shortcodes, [castellers_agenda] and [castellers_results], fetch the XML API of castellscat.cat on the server, cache the responses and print plain HTML with CSS classes that you can style yourself. Includes a year picker, optional short castell names (pd4, 3d7) and a settings page under Settings > Castellers API. The admin and the front-end are available in English and Catalan.

**Català:** Dos codis curts (shortcodes), [castellers_agenda] i [castellers_results], consulten l'API XML de castellscat.cat des del servidor, en desen les respostes a la memòria cau i mostren HTML senzill amb classes CSS que podeu estilar vosaltres. Inclou un selector d'any, noms curts dels castells opcionals (pd4, 3d7) i una pàgina de paràmetres a Paràmetres > Castellers API. L'administració i la web pública estan disponibles en anglès i en català.

This plugin was developed with the assistance of Claude, an AI assistant made by Anthropic. / Aquest connector s'ha desenvolupat amb l'ajuda de Claude, un assistent d'intel·ligència artificial creat per Anthropic.

== Installation ==

1. Upload the plugin zip under Plugins > Add New > Upload Plugin, then activate it. / Pugeu el zip a Connectors > Afegeix > Puja un connector i activeu-lo.
2. Open Settings > Castellers API and enter your API token ID, token key and colla ID. / Obriu Paràmetres > Castellers API i introduïu l'ID i la clau del token i l'ID de la colla.
3. Press "Test connection", then add [castellers_agenda] or [castellers_results] to a page. / Premeu «Prova la connexió» i afegiu [castellers_agenda] o [castellers_results] a una pàgina.

Full documentation / Documentació completa: README.md (English), README.ca.md (Català).

== Upgrade Notice ==

= 2.0.0 =
Breaking change: all public CSS classes were renamed from cb-* to cccc-* (for example .cb-agenda becomes .cccc-agenda). If you have custom CSS for the plugin, update your selectors. The cb_year query parameter keeps its name.
Canvi incompatible: totes les classes CSS públiques s'han reanomenat de cb-* a cccc-* (per exemple, .cb-agenda passa a ser .cccc-agenda). Si teniu CSS personalitzat per al connector, actualitzeu els selectors. El paràmetre d'URL cb_year conserva el nom.

== Changelog ==

See CHANGELOG.md (English and Catalan). / Vegeu CHANGELOG.md (anglès i català).
