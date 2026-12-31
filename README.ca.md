# Castellers API

[English](README.md) · **Català**

Un connector (plugin) de WordPress que mostra les **properes diades** i els **resultats passats** (actuacions) d'una colla castellera a partir de l'API XML de [castellscat.cat](https://castellscat.cat). Ofereix dos codis curts (*shortcodes*) i genera HTML senzill i semàntic amb classes CSS, de manera que podeu estilar-lo a la vostra manera. No inclou cap full d'estils.

> ### Desenvolupat amb l'ajuda d'IA
> Aquest connector s'ha desenvolupat amb l'ajuda de **Claude**, un assistent d'intel·ligència artificial creat per [Anthropic](https://www.anthropic.com). El codi, la traducció al català i aquesta documentació s'han escrit i perfeccionat en conversa amb Claude, seguint les indicacions de qui el manté. El codi generat amb IA pot contenir errors: reviseu-lo i proveu-lo en un entorn de proves abans d'usar-lo en producció. Vegeu [Ajuda de la IA](#ajuda-de-la-ia) per a més detalls.

## Continguts

- [Funcionalitats](#funcionalitats)
- [Requisits](#requisits)
- [Instal·lació](#installacio)
- [Configuració](#configuració)
- [Ús](#ús)
- [HTML generat i estils](#html-generat-i-estils)
- [Memòria cau](#memòria-cau)
- [Idiomes i traduccions](#idiomes-i-traduccions)
- [Seguretat i privadesa](#seguretat-i-privadesa)
- [Resolució de problemes](#resolució-de-problemes)
- [Desenvolupament](#desenvolupament)
- [Ajuda de la IA](#ajuda-de-la-ia)
- [Llicència](#llicència)

## Funcionalitats

- `[castellers_agenda]`: properes diades amb data, hora, lloc, comentaris i les altres colles participants.
- `[castellers_results]`: resultats passats agrupats per diada, amb els castells de cada ronda.
- **Selector d'any**: un desplegable amb tots els anys des del 1997 (configurable) fins a l'any actual.
- **Noms curts dels castells** (opcional): `Pilar de quatre` passa a ser `pd4` i `Tres de set` passa a ser `3d7`.
- Dates formatades segons l'idioma del web (per exemple, «8 de novembre de 2026»), o amb el vostre propi format de data de PHP.
- Pàgina de paràmetres amb un botó **Prova la connexió** i un botó **Buida la memòria cau**.
- Peticions des del servidor, amb memòria cau i còpia de reserva, de manera que la pàgina continua funcionant encara que l'API no estigui disponible.
- Administració i web pública disponibles en **anglès i català**.

## Requisits

| | |
|---|---|
| WordPress | 5.3 o posterior |
| PHP | 7.4 o posterior, amb les extensions `SimpleXML`, `libxml` i `mbstring` |
| Servidor | Cal permetre peticions HTTPS sortints cap a `castellscat.cat` |
| Accés a l'API | El vostre propi ID i clau del token de l'API, i l'ID numèric de la vostra colla |

<a id="installacio"></a>
## Instal·lació

### Opció A: pujar el zip (recomanada)

1. Genereu o descarregueu `castellers-api-<versió>.zip` (vegeu [Generar el zip](#generar-el-zip)).
2. A WordPress aneu a **Connectors → Afegeix → Puja un connector**, trieu el zip i premeu **Instal·la ara**.
3. Premeu **Activa**.

### Opció B: copiar els fitxers

Copieu la carpeta del connector a `wp-content/plugins/castellers-api/` (ha de contenir `castellers-api.php` al primer nivell) i activeu-lo a **Connectors**. Amb Docker, aquesta carpeta sol ser un volum muntat, per exemple `./html/wp-content/plugins/castellers-api`.

### Opció C: WP-CLI

```bash
wp plugin install ./castellers-api-<versió>.zip --activate
```

### Actualització

Instal·leu el zip nou damunt de l'anterior (WordPress us proposarà substituir la versió actual) o sobreescriviu la carpeta. Els paràmetres es conserven.

**Actualització de l'1.x a la 2.0.0 (canvi incompatible):** totes les classes CSS públiques s'han reanomenat de `cb-*` a `cccc-*` (per exemple, `.cb-agenda` passa a ser `.cccc-agenda`). Si heu afegit CSS personalitzat per al connector, actualitzeu aquests selectors. El paràmetre d'URL `cb_year` del selector d'any conserva el nom.

### Desinstal·lació

Desactivar el connector en conserva els paràmetres. **Eliminar-lo** des de la pantalla de Connectors n'esborra els paràmetres i les dades de la memòria cau (instal·lacions d'un sol lloc).

## Configuració

Aneu a **Paràmetres → Castellers API**.

| Camp | Significat | Per defecte |
|---|---|---|
| ID del token de l'API | El valor `api_token_id` que proporciona castellscat.cat | cap |
| Clau del token de l'API | El valor `api_token_key`. Deixeu-lo en blanc en desar per mantenir la clau desada | cap |
| ID de la colla | ID numèric de la colla que s'utilitza a l'URL de l'API | `46` |
| Nom de la colla pròpia | S'amaga de la llista «Amb:» de colles participants a l'agenda | `Castellers de Badalona` |
| Noms curts dels castells | Abreuja els castells als resultats (vegeu [Noms curts dels castells](#noms-curts-dels-castells)) | desactivat |

En desar els paràmetres es buida la memòria cau. Feu servir **Prova la connexió** per comprovar les credencials: fa una petició nova al punt d'accés de l'agenda i indica quantes diades properes ha rebut. **Buida la memòria cau** descarta totes les respostes desades.

### Configuració mitjançant `wp-config.php`

Tots els paràmetres també es poden definir com a constants. Una constant sempre té prioritat sobre el camp desat, i el camp corresponent es mostra desactivat a l'administració.

```php
define( 'CCCC_API_TOKEN_ID',    'el-vostre-id-de-token' );
define( 'CCCC_API_TOKEN_KEY',   'la-vostra-clau-de-token' );
define( 'CCCC_API_COLLA_ID',    46 );
define( 'CCCC_API_OWN_NAME',    'Castellers de Badalona' );
define( 'CCCC_API_SHORT_NAMES', true );
```

Definir el token a `wp-config.php` el manté fora de la base de dades. `CCCC_API_VERSION`, `CCCC_API_FILE` i `CCCC_API_DIR` estan reservades per al propi connector.

## Ús

Afegiu un codi curt a qualsevol pàgina, entrada o giny que admeti codis curts. A l'editor de blocs, feu servir un bloc *Codi curt* (*Shortcode*).

### `[castellers_agenda]`: properes diades

| Atribut | Per defecte | Descripció |
|---|---|---|
| `limit` | `0` (totes) | Nombre màxim de diades |
| `show_colles` | `yes` | `yes` mostra les altres colles participants (amb enllaç al seu web si l'API en proporciona un); qualsevol altre valor les amaga |
| `date_format` | automàtic | Un [format de data de PHP](https://www.php.net/manual/ca/datetime.format.php), per exemple `d/m/Y` |

```
[castellers_agenda]
[castellers_agenda limit="5" show_colles="no"]
[castellers_agenda date_format="d/m/Y"]
```

Les diades s'ordenen per data, de més propera a més llunyana.

### `[castellers_results]`: resultats passats

| Atribut | Per defecte | Descripció |
|---|---|---|
| `year` | cap | Un any de quatre xifres: tot l'any natural (de l'1 de gener al 31 de desembre) |
| `date_start` | cap | Inici d'un interval personalitzat, `AAAA-MM-DD` |
| `date_end` | cap | Final d'un interval personalitzat, `AAAA-MM-DD` |
| `order` | `desc` | `desc` (més recents primer) o `asc` |
| `limit` | `0` (totes) | Nombre màxim de diades |
| `date_format` | automàtic | Un format de data de PHP |
| `picker` | `no` | `yes` mostra un desplegable d'anys (vegeu més avall) |
| `first_year` | `1997` | Any més antic que ofereix el desplegable |
| `short_names` | buit (usa el paràmetre global) | Substitueix el paràmetre [Noms curts dels castells](#noms-curts-dels-castells) per a aquest codi curt: `yes` o `no` |

Sense `year`, `date_start` ni `date_end`, es mostra des de l'1 de gener de l'any actual fins avui. Una data no vàlida s'ignora i s'utilitza el valor per defecte d'aquell extrem.

```
[castellers_results]
[castellers_results year="2025"]
[castellers_results year="2026" order="asc" limit="10"]
[castellers_results date_start="2025-09-01" date_end="2026-06-30"]
[castellers_results year="2026" short_names="yes"]
```

Dins de cada diada, els castells es llisten per ronda. Els detalls de farciment com `-` o `--` que envia l'API no es mostren.

### Selector d'any

```
[castellers_results picker="yes"]
[castellers_results picker="yes" first_year="2005" order="asc"]
```

El desplegable llista tots els anys des de l'actual fins a `first_year`, de més recent a més antic. En triar un any, la pàgina es recarrega amb `?cb_year=AAAA` a l'URL, de manera que cada any té el seu propi enllaç compartible. Detalls:

- Es mostra primer l'any actual, o l'atribut `year` si l'heu definit.
- `date_start` i `date_end` s'ignoren quan `picker="yes"`.
- Un `cb_year` absent o no vàlid torna a l'any per defecte; la resta de paràmetres de l'URL de la pàgina es conserven.
- El desplegable s'envia automàticament mitjançant un petit fitxer de script (`public/js/year-picker.js`) que es carrega només quan es mostra el selector; sense JavaScript apareix un botó **Mostra**. Funciona amb una Content-Security-Policy estricta perquè no hi ha JavaScript en línia.

### Noms curts dels castells

Activeu-ho a **Paràmetres → Castellers API → Noms curts dels castells** (o amb `CCCC_API_SHORT_NAMES`). Només afecta els resultats. Podeu substituir-ho per a un codi curt amb `short_names="yes"` o `short_names="no"`:

```
[castellers_results year="2026" short_names="yes"]
[castellers_results year="2026" short_names="no"]
```

| Regla | Exemple |
|---|---|
| `Pilar de N` → `pdN` | `Pilar de quatre` → `pd4` |
| `N de M` → `NdM` | `Tres de set` → `3d7` |

Qualsevol text després del nom es conserva tal com és (en minúscules): `Pilar de quatre per sota` passa a ser `pd4 per sota` i `Tres de set amb pilar / agulla` passa a ser `3d7 amb pilar / agulla`. Es reconeixen els números des d'*un* (1) fins a *deu* (10). Els noms que no compleixen cap de les dues regles, com `Torre de set` o `Vano de cinc`, es mostren sencers. Si feu servir una memòria cau de pàgines, buideu-la després de canviar aquest paràmetre.

### Dates

En un web amb l'idioma en català (`ca`), les dates es mostren com «8 de novembre de 2026» o «15 d’octubre de 2026». En altres idiomes el format és `j F Y`. L'atribut `date_format` ho substitueix en tots dos codis curts.

## HTML generat i estils

El connector no genera cap CSS. Afegiu el vostre a **Aparença → Personalitza → CSS addicional**, a *CSS addicional* de l'editor del lloc, o en un tema fill. Carrega un petit script només quan es mostra el selector d'any.

A la versió 2.0.0 totes les classes CSS s'han reanomenat de `cb-*` a `cccc-*`; vegeu [Actualització](#actualització).

### Agenda

```html
<div class="cccc-agenda">
  <article class="cccc-diada">
    <h3 class="cccc-diada-title">Diada dels Castellers de Caldes de Montbui</h3>
    <p class="cccc-diada-when"><time datetime="2026-11-08">8 de novembre de 2026</time> · 11:30 h</p>
    <p class="cccc-diada-where">Plaça de l'Església, Caldes de Montbui</p>
    <p class="cccc-diada-note">…</p>                       <!-- només si l'API té comentari -->
    <p class="cccc-diada-colles">Amb: <a href="…">…</a></p> <!-- només si hi ha altres colles -->
  </article>
</div>
```

### Resultats

```html
<form class="cccc-year-picker" method="get" action="">…</form>   <!-- només amb picker="yes" -->
<div class="cccc-results">
  <article class="cccc-diada">
    <h3 class="cccc-diada-title">Concurs de Castells de Torredembarra</h3>
    <p class="cccc-diada-when"><time datetime="2026-09-27">27 de setembre de 2026</time></p>
    <p class="cccc-diada-where">Plaça del Castell, Torredembarra</p>
    <p class="cccc-diada-note">…</p>                          <!-- amagat quan l'API envia «-» o «--» -->
    <ol class="cccc-actuacions">
      <li class="cccc-actuacio cccc-result-descarregat">
        <span class="cccc-castell">Cinc de set</span> <span class="cccc-resultat">Descarregat</span>
      </li>
    </ol>
  </article>
</div>
```

Altres classes: `cccc-agenda-empty`, `cccc-results-empty` (llistes buides) i `cccc-api-error` (API no disponible). La classe `cccc-result-…` de cada castell es construeix a partir del text del resultat que envia l'API (per exemple, `cccc-result-descarregat` o `cccc-result-intent-desmuntat`); mireu el codi font de la pàgina per veure quines genera la vostra informació.

### Exemple de CSS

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

## Memòria cau

- Cada petició diferent (punt d'accés, colla i paràmetres) es desa com a *transient* de WordPress durant **15 minuts**.
- Els resultats l'interval dels quals va acabar **fa més d'un any** es tracten com a història tancada i es desen durant **30 dies**. L'any actual, l'any anterior (que encara es pot corregir) i l'agenda mantenen la memòria cau de 15 minuts.
- L'última resposta correcta es conserva també durant **7 dies** (30 dies per a la història tancada). Si l'API no és accessible o retorna un XML no vàlid, es mostra aquesta còpia antiga en lloc d'un error.
- Les claus de la memòria cau no canvien per als anys tancats; la durada es tria per a cada petició.
- **Desa els paràmetres** i **Buida la memòria cau** invaliden tot alhora canviant un número de versió que forma part de totes les claus de la memòria cau.
- El token de l'API no forma mai part d'una clau de la memòria cau.
- Només es desa l'XML de l'API, no l'HTML. Si també feu servir un connector de memòria cau de pàgines o un CDN, buideu-lo després de canviar els paràmetres, i assegureu-vos que les URL amb `?cb_year=…` es desen com a pàgines separades (la majoria de connectors ho fan per defecte).

## Idiomes i traduccions

L'anglès és l'idioma d'origen i el **català** (`ca`) hi va inclòs. Això cobreix la pàgina de paràmetres, els missatges de la web pública i el nom i la descripció del connector a la llista de Connectors.

- La **web pública** segueix l'*idioma del lloc* (Paràmetres → Generals → Idioma del lloc).
- L'**administració** segueix l'idioma de cada usuari (Usuaris → Perfil → Idioma), de manera que un administrador pot treballar en anglès encara que el web sigui en català.
- El text que ve de l'API (títols de les diades, llocs, resultats, noms dels castells) es mostra tal com es rep.

### Afegir o millorar una traducció

```bash
# 1. Actualitzeu la plantilla després de canviar cadenes al codi (ordre i18n de WP-CLI)
wp i18n make-pot . languages/castellers-api.pot --domain=castellers-api --exclude=tests,docs,dist

# 2. Actualitzeu una traducció existent, o copieu el .pot a languages/castellers-api-<locale>.po per crear-ne una de nova
msgmerge --update languages/castellers-api-ca.po languages/castellers-api.pot

# 3. Traduïu el .po (per exemple, amb Poedit) i compileu-lo
msgfmt --check --check-format --statistics -o languages/castellers-api-ca.mo languages/castellers-api-ca.po
```

Pugeu tant el `.po` com el `.mo` compilat. La traducció al català s'ha preparat amb l'ajuda d'IA; les correccions de parlants natius són molt benvingudes.

## Seguretat i privadesa

- Les crides a l'API es fan **des del servidor**; el token no s'envia mai als navegadors dels visitants.
- La clau del token es desa a la taula `wp_options` en text pla, tret que definiu `CCCC_API_TOKEN_KEY` a `wp-config.php`. La pàgina de paràmetres no mostra mai la clau desada.
- La pàgina de paràmetres i les seves accions (prova de connexió, buidar la memòria cau) requereixen la capacitat `manage_options`, i les accions estan protegides amb nonces.
- Tota la sortida s'escapa. L'XML s'analitza amb l'accés a la xarxa desactivat (`LIBXML_NONET`), i els atributs dels codis curts i el paràmetre `cb_year` es validen.
- Només els administradors connectats veuen l'avís «configureu les credencials de l'API» a les pàgines; els visitants veuen un missatge genèric.
- **No pugeu mai les credencials al repositori.** Aquest repositori no en conté; els fitxers de `docs/samples/` són exemples reduïts sense dades de contacte. Consulteu les condicions d'ús de l'API abans de publicar un web que l'utilitzi.

## Resolució de problemes

| Símptoma | Causa probable i solució |
|---|---|
| «Dades no disponibles en aquest moment.» | Credencials o ID de colla incorrectes, API no accessible o HTTPS sortint bloquejat. Feu servir **Prova la connexió**; reviseu el tallafoc de l'allotjament. |
| «configureu les credencials de l'API» (només administradors) | L'ID o la clau del token són buits. Ompliu els dos camps o definiu les constants. |
| Les dates surten en anglès | L'idioma del lloc no és el català. Canvieu-lo a Paràmetres → Generals, o feu servir `date_format`. |
| El desplegable d'anys no recarrega la pàgina | JavaScript està desactivat: feu servir el botó **Mostra**. Si hi ha una Content-Security-Policy estricta, permeteu el script del connector (`public/js/year-picker.js`). |
| Tothom veu el mateix any | Una memòria cau de pàgines ignora els paràmetres de l'URL. Configureu-la perquè variï segons `cb_year`. |
| Els paràmetres nous o els noms curts no es veuen | Una memòria cau de pàgines o un CDN serveix HTML antic. Buideu-la. |
| Un any mostra «Cap resultat en aquest període.» | L'API no té resultats d'aquell any, o l'ID de colla és incorrecte. |
| Les cadenes no estan traduïdes | Comproveu l'idioma, que existeixi `languages/*.mo` i que el `.mo` s'hagi tornat a compilar després d'editar el `.po`. |

## Desenvolupament

### Estructura

```
castellers-api/
├── castellers-api.php          capçalera del connector, constants, carregador
├── uninstall.php               esborra paràmetres i memòria cau en eliminar-lo
├── readme.txt                  readme a l'estil de WordPress (anglès i català)
├── README.md / README.ca.md    documentació (anglès / català)
├── CHANGELOG.md                registre de canvis (anglès i català)
├── LICENSE                     MIT
├── includes/                   codi compartit entre la part pública i l'administració
│   ├── class-cccc-settings.php   configuració (constants de wp-config i opció desada)
│   ├── class-cccc-client.php     petició HTTP, memòria cau i anàlisi de l'XML
│   └── class-cccc-format.php     ajudes de text, dates i noms de castells
├── public/
│   ├── class-cccc-shortcodes.php els dos codis curts (sortida a la web pública)
│   └── js/year-picker.js       enviament automàtic del selector d'any (carregat quan cal)
├── admin/                      només es carrega al tauler
│   ├── class-cccc-admin.php      lògica de la pàgina de paràmetres i dels formularis
│   └── views/settings-page.php   plantilla de la pàgina de paràmetres
├── languages/                  plantilla .pot i el .po/.mo en català
├── docs/samples/               exemples reduïts de respostes de l'API
├── tests/
│   ├── test-format.php         comprovacions de les funcions pures
│   ├── smoke-test.php          tot el connector amb funcions simulades, en anglès i català
│   └── stubs.php               funcions mínimes de WordPress per a la prova de fum
└── bin/build-zip.sh            genera el zip instal·lable
```

Convencions: les classes tenen el prefix `CCCC_` i són a fitxers `class-*.php`; les funcions globals i les opcions fan servir el prefix `cccc_api_`; les classes CSS fan servir el prefix `cccc-`; totes les cadenes visibles per a l'usuari fan servir el domini de text `castellers-api` amb text d'origen en anglès.

### Comprovacions

Executeu les ordres des de l'arrel del repositori. Cal PHP 7.4+ (8.x també funciona); `gettext` (`msgfmt`) i `zip` per a les dues últimes.

```bash
for f in $(find . -name '*.php'); do php -l "$f"; done   # comprovació de sintaxi
php tests/test-format.php                                # comprovacions de les funcions (no cal WordPress)
php tests/smoke-test.php                                 # tot el connector amb funcions simulades i XML d'exemple, en anglès i català
msgfmt --check --check-format --statistics -o /dev/null languages/castellers-api-ca.po
```

Encara no hi ha cap suite de proves automàtiques per a la integració amb WordPress. Abans de publicar una versió, proveu-la manualment en un entorn de proves: deseu els paràmetres, premeu **Prova la connexió**, renderitzeu els dos codis curts (amb `picker="yes"` i amb els noms curts activats i desactivats) i canvieu l'idioma del lloc i de l'usuari entre anglès i català.

### Generar el zip

```bash
bash bin/build-zip.sh      # crea dist/castellers-api-<versió>.zip (cal zip)
```

El zip només conté el que necessita WordPress (sense documentació, proves ni fitxers de desenvolupament).

### Contribucions

Les incidències i les *pull requests* són benvingudes, també les traduccions. Mantingueu traduïbles les cadenes visibles per a l'usuari, executeu les comprovacions anteriors i descriviu com heu provat el canvi.

## Ajuda de la IA

Aquest projecte s'ha desenvolupat amb l'ajuda de **Claude**, un assistent d'intel·ligència artificial creat per Anthropic. En la pràctica:

- El codi del connector, la traducció al català, la documentació i els scripts de generació i de proves s'han redactat i iterat en conversa amb Claude, seguint els requisits i els comentaris de qui el manté.
- La verificació automàtica es limita a les comprovacions de sintaxi de PHP, les comprovacions de funcions de `tests/` i execucions dels codis curts amb funcions de WordPress simulades. El comportament dins d'una instal·lació completa de WordPress no el cobreix cap suite automàtica, així que cal provar-lo manualment (vegeu [Comprovacions](#comprovacions)).
- El codi i les traduccions generats amb IA poden contenir errors o deixar casos límit sense cobrir. Reviseu el codi, proveu-lo primer en un entorn de proves i informeu de qualsevol problema que trobeu.
- Qui manté el projecte continua sent responsable del que es publica en aquest repositori.

## Llicència

Publicat amb la [llicència MIT](LICENSE). El text en anglès de la llicència és l'única versió legalment vinculant.
