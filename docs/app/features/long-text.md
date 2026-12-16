---
sidebar_position: 40
title: Long Text
---

# Long Text

Long Text lets System Admins edit longer bits of page wording from **Admin > Content Management > Long Text**. Each entry is a translation key with the `editorjs` format, so pages pick it up through the normal translator.

The editor is [`@vitriltd/editor-js-govuk-frontend`](https://github.com/dvsa/vol-editor-js-govuk-frontend). It renders the GOV.UK HTML in the browser when the admin saves. The API only cleans that HTML against the library's published list of allowed markup and stores it:

- `translation_key_text.translated_text` holds the HTML the pages show
- `translation_key_text.content_json` holds the editor's source, stamped with the library version (`pluginVersion`) so the library's `migrate()` can bring old content up to date

Nothing in PHP builds GOV.UK markup for Long Text. To change how a block looks, change the library.

## Review and declarations

These declarations are Long Text:

- new application: the selfserve review and declarations page and the application snapshot
- variation: the variation snapshot (the selfserve variation page does not show the full declaration)
- continuation: the selfserve declaration page and the continuation snapshot

There is one record for each combination of goods or PSV, licence type and GB or Northern Ireland, for example `markup-application-declaration-goods-gb`, `markup-variation-declaration-goods-ni-upgrade` or `markup-continuation-full-declaration-psv-standard`. The review services (`ApplicationUndertakingsReviewService`, `VariationUndertakingsReviewService` and the continuation `DeclarationReviewService`) only choose the key.

Selfserve, internal and every snapshot read the same record. Internal snapshots add the statement to sign (`markup-application_undertakings_*-declare`) and, for variations, the signature box around it. Those stay as partials.

Each record ships as an ordinary partial in `app/api/module/Snapshot/config/language/partials/<locale>/`, and a database row replaces it once an admin saves, as with any other editable `markup-` key. A Welsh page with no Welsh wording shows the English. Northern Ireland pages use the GB record unless an `en_NI` or `cy_NI` one exists.

The short "check your answers" guidance above each declaration (`markup-review-text` and similar) is not Long Text. It uses the warning style, and the Long Text editor only offers headings, paragraphs and lists.

## Transport manager declaration

The GB declaration a transport manager signs is one record, `markup-tma-tm_declaration`. The selfserve declaration page and the GB transport manager snapshot both read it, whether the transport manager is internal or external.

Northern Ireland is not Long Text. Its wording has slots for the residency and role clauses, filled with `vsprintf`, so it stays as the `markup-tma-tm_declaration-ni` and `markup-tma-declaration-*-ni` partials. The page reads its own NI key, not the GB key in the NI language: an NI text saved on the GB record would otherwise replace the wording that has the slots. `DeclarationPartialsTest` fails if an NI partial shares a Long Text key. The GB record is never passed through `vsprintf`, so an admin can use a `%` in it.

The same partial ships in two places because selfserve and the API each render it when no database row exists: `lib/olcs-common/Common/config/language/partials/en_GB/` and the API's snapshot partials. `DeclarationPartialsTest` fails if the two differ.

The older `tma-tm-declaration-*` Editable Translations entries are no longer read.

## Heading sizes

The editor is set to the standard GOV.UK scale used on selfserve: a new heading 1 is large, heading 2 medium and heading 3 small. An admin can pick another size for one heading from its block settings. The GOV.UK guidance is to keep to the scale.

## Adding a record

1. Write the partial as the library renders it. `DeclarationPartialsTest` fails if a declaration partial holds markup the editor would not save.
2. Seed a `translation_key` row with `format = 'editorjs'` and a `translation_key_text` row per language in olcs-etl, so the record shows in the Long Text list. The declarations seeds are `patches/9.9.0/VOL-7358-long-text-seed.sql` and `VOL-7358-tm-declaration-long-text-seed.sql`. Their HTML and source come from the library's `fromHtml()` and `renderToHtml()`, so they match the partials exactly.
