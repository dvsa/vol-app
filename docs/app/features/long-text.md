---
sidebar_position: 40
title: Long Text
---

# Long Text

Long Text lets System Admins edit longer bits of page wording from **Admin > Content Management > Long Text**. Each entry is a translation key with the `editorjs` format, so pages pick it up through the normal translator. The screens are the Editable Translations ones: `LongTextController` extends `EditableTranslationsController` and only changes the list filter, the table and the labels.

The editor is [`@vitriltd/editor-js-govuk-frontend`](https://github.com/dvsa/vol-editor-js-govuk-frontend). It is not the plain EditorJS setup used for letters and submissions, which is covered in [EditorJS Rich Text Editor](./editorjs.md).

## How a save works

The library renders the GOV.UK HTML in the browser when the admin saves (`saveWithHtml()` in `app/cdn/assets/_js/components/editorjs.js`). The form posts the editor's document with that HTML and the library version in it. The API (`TranslationKey\Update`) then:

1. rejects anything that is not the editor's document, or has no rendered HTML or library version
2. cleans the HTML against the library's published list of allowed markup and stores it in `translation_key_text.translated_text`, which is what the pages show
3. cleans the text of every block the same way and stores the document in `translation_key_text.content_json`, stamped with the library version (`pluginVersion`) so the library's `migrate()` can bring old content up to date
4. rebuilds the translation cache once the save has committed, so the new wording is live as soon as the save returns

Nothing in PHP builds GOV.UK markup for Long Text. To change how a block looks, change the library.

A language tab left empty is skipped, so the unused tabs do not create rows. Emptying a language that already has wording is rejected: use **Delete Text** on the details page to remove a language.

`translated_text` is a `text` column, so one language of one record can hold about 64 KB of HTML.

## Where a page gets the wording

A page asks the translator for the key, for example `$this->translate('markup-some-key')`. The database row wins. If the key has no row for the language, the `markup-` partial of the same name is used, as with any other editable `markup-` key. Deleting a language's text puts the partial back.

A Welsh page with no Welsh wording shows the English. Northern Ireland pages use the GB wording unless an `en_NI` or `cy_NI` one exists.

Do not pass Long Text through `vsprintf` or `translateReplace`. An admin can type a `%`, and the page would break.

## Review and declarations

These declarations are Long Text:

- new application: the selfserve review and declarations page and the application snapshot
- variation: the variation snapshot (the selfserve variation page does not show the full declaration)
- continuation: the selfserve declaration page and the continuation snapshot

There is one record for each combination of goods or PSV, licence type and GB or Northern Ireland, for example `markup-application-declaration-goods-gb`, `markup-variation-declaration-goods-ni-upgrade` or `markup-continuation-full-declaration-psv-standard`. The review services (`ApplicationUndertakingsReviewService`, `VariationUndertakingsReviewService` and the continuation `DeclarationReviewService`) only choose the key.

Selfserve, internal and every snapshot read the same record. Internal snapshots add the statement to sign (`markup-application_undertakings_*-declare`) and, for variations, the signature box around it. Those stay as partials.

Each record ships as an ordinary partial in `app/api/module/Snapshot/config/language/partials/<locale>/`, and a database row replaces it once an admin saves.

The short "check your answers" guidance above each declaration (`markup-review-text` and similar) is not Long Text. It has slots filled when the page is built: who must sign, and the link to that application's answers.

## Transport manager declaration

The declaration a transport manager signs is one record for GB, `markup-tma-tm_declaration`, and one for Northern Ireland, `markup-tma-tm_declaration-ni`. The selfserve declaration page and the transport manager snapshot both read it, whether the transport manager is internal or external.

Northern Ireland has its own key because its wording is different. Like the other Northern Ireland declarations, the wording is on the record's English tab, not in the NI language of the GB record. A Northern Ireland application is always goods, so one record covers it.

Neither record is passed through `translateReplace`, so an admin can use a `%` in it.

The same partial ships in two places because selfserve and the API each render it when no database row exists: `lib/olcs-common/Common/config/language/partials/en_GB/` and the API's snapshot partials. `DeclarationPartialsTest` fails if the two differ. It also fails if an `en_NI` or `cy_NI` partial shares a Long Text key: a Northern Ireland page finds that partial before the record's English text, so an admin's edit would never show there.

Both records ship in English only. The Welsh snapshot partials they replace held the old, shorter snapshot wording, so a Welsh snapshot shows the English until someone adds Welsh on the record's Welsh tab.

These Editable Translations entries are no longer read: `tma-tm-declaration-*`, `tma-tm_declaration.residency-clause.*`, `tma-declaration.residency-clause.*` and `tma-declaration.role-clause.*`.

## Heading sizes

The editor is set to the standard GOV.UK scale used on selfserve: a new heading 1 is large, heading 2 medium and heading 3 small. An admin can pick another size for one heading from its block settings. The GOV.UK guidance is to keep to the scale.

## Moving existing wording into Long Text

**Add** on the Long Text list can create a new key, or find an existing plain `markup-` key to move across. Opening a plain key from Long Text offers **Review and convert existing HTML to rich text**: the library's `fromHtml()` reads the stored HTML into the editor and lists anything it could not carry over.

- Every language the key already has must be converted in the same save.
- A Long Text key cannot be changed back to plain text.
- The Long Text list only shows keys that have a `translation_key` row with `format = 'editorjs'`. Wording that exists only as a partial needs a row seeding in olcs-etl before an admin can see it.

## Adding a record

1. Write the partial as the library renders it. `DeclarationPartialsTest` fails if a declaration partial holds markup the editor would not save.
2. Seed a `translation_key` row with `format = 'editorjs'` and a `translation_key_text` row per language in olcs-etl, so the record shows in the Long Text list. The declarations seeds are `patches/9.9.0/VOL-7358-long-text-seed.sql` and `VOL-7358-tm-declaration-long-text-seed.sql`. Their HTML and source come from the library's `fromHtml()` and `renderToHtml()`, so they match the partials exactly.

## Upgrading the editor library

The package version is pinned in `app/cdn/package.json`, and Grunt builds its bundle into the internal app's JavaScript.

The API keeps two files copied from the package:

- `app/api/module/Api/config/editorjs/govuk-sanitize-schema.json`, the list of tags, attributes and classes the API allows
- `app/api/test/module/Api/src/Service/EditorJs/fixtures/govuk-sanitize-fixture.html`, a sample of everything the library renders, which the API tests purify and expect back unchanged

After changing the version, copy `sanitize-schema.json` and `sanitize-fixture.html` from `app/cdn/node_modules/@vitriltd/editor-js-govuk-frontend/dist/` over those two files. `app/cdn/test/govuk-sanitize-schema.spec.js` fails while they differ. If they are left stale the API strips markup the new version renders.

## Where the code is

| Part               | Place                                                                                                 |
| ------------------ | ----------------------------------------------------------------------------------------------------- |
| Admin screens      | `app/internal/module/Admin/src/Controller/LongTextController.php` and the Editable Translations views |
| Add and edit modal | `app/internal/module/Admin/assets/js/inline/forms/translation-key-modal.js`                           |
| Editor set-up      | `app/cdn/assets/_js/components/editorjs.js` (`data-tools="govuk"`)                                    |
| Save               | `app/api/module/Api/src/Domain/CommandHandler/TranslationKey/Update.php`                              |
| Cleaning the HTML  | `app/api/module/Api/src/Service/EditorJs/GovukHtmlPurifier.php`                                       |
| Partial fallback   | `lib/olcs-utils/src/Translation/MissingTranslationProcessor.php`                                      |
| Schema             | `translation_key.format` and `translation_key_text.content_json`, added in olcs-etl                   |
