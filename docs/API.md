# castellscat.cat API as used by this plugin

This describes what the plugin relies on, **as observed from sample responses**. It is not official documentation of the API. Credentials are issued by castellscat.cat; check its terms of use.

## Endpoints

Both are `GET` requests returning XML (`utf-8`). `{colla}` is the numeric colla ID (the plugin default is `46`).

| Purpose | URL |
|---|---|
| Upcoming events | `https://castellscat.cat/api/colla/{colla}/agenda?api_token_id=…&api_token_key=…` |
| Past results | `https://castellscat.cat/api/colla/{colla}/actuacions?api_token_id=…&api_token_key=…&date_start=YYYY-MM-DD&date_end=YYYY-MM-DD` |

Credentials travel in the query string, so the plugin only makes these requests **server-side** and never exposes them to browsers or cache keys.

## Agenda response (`<agenda>`)

Tag names are Catalan.

```
agenda
└── diada*
    ├── titol        title            (CDATA)
    ├── data         YYYY-MM-DD
    ├── comentaris   free text, often empty (CDATA)
    ├── hora         HH:MM
    ├── lloc         place            (CDATA)
    ├── poblacio     town             (CDATA)
    └── colles
        └── colla*   nom, poblacio, web, email, instagram, twitter, youtube
```

The plugin uses `titol`, `data`, `hora`, `lloc`, `poblacio`, `comentaris` and, for each `colla`, only `nom` and `web`. **It deliberately ignores `email`, `instagram`, `twitter` and `youtube`; do not render contact data.**

## Results response (`<ranking>`)

Tag names are Spanish (different from the agenda).

```
ranking
└── diada*
    ├── titulo, fecha (YYYY-MM-DD), detalle, hora, lugar, poblacion
    └── resultados
        ├── colla, colla_codigo
        └── actuaciones
            └── actuacion*   id, ronda, intento, castillo, castillo_codigo, resultado
```

## Quirks the code already handles (keep handling them)

| Quirk | Handling |
|---|---|
| Entities are double-encoded inside CDATA (`Plaça de l&#039;Església`) | `CCCC_Format::text()` decodes once, then output is escaped |
| `detalle` uses `-` or `--` as "empty" | Shown only if it contains a letter or digit |
| `actuacion` elements are not in order | Sorted by `ronda`, then `id` |
| The same `ronda` can appear twice in one diada (real data) | Shown as received; not de-duplicated |
| `intento` greater than 1 | Appended as "(attempt N)" |
| Castell names are UPPERCASE | Sentence case, or the short form (`CCCC_Format::castell()`) |
| `web` has no scheme (`www.example.cat`) | `CCCC_Format::url()` prepends `https://` |
| Result text is free (`Descarregat`, `Carregat`, `Intent desmuntat`, …) | Becomes the CSS class `cccc-result-<slug>`; displayed as received |
| An empty root (`<agenda></agenda>`) is falsy in PHP | `CCCC_Client::parse()` compares against `false`, never relies on truthiness |
| The API may be down, slow or return invalid XML | 8 s timeout, stale-copy fallback, then a generic message |

## Samples

`docs/samples/agenda.sample.xml` and `docs/samples/results.sample.xml` are trimmed examples (contact fields removed) that the tests use. If the API changes shape, update the samples, the parsing in `public/class-cccc-shortcodes.php`, the tests, and this file together.
