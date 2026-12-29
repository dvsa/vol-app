---
sidebar_position: 70
title: Companies House People
---

# Companies House People

Operators applying as a limited company or LLP can add their directors or members from Companies House
instead of typing them, and caseworkers can check the people on an application, and a person's
disqualification, against Companies House.

Everything here is behind the `companies_house_people_import` feature toggle. With the toggle off, every
page behaves as it did before.

## Overview

**Operators (self-serve) and caseworkers (internal), on the People page of a new application**

- _Import from Companies House_ lists the company's current directors or members. _Add_ opens the add-person
  form filled in from Companies House. On self-serve a _Back_ button under the list returns to the People page.
- The names, the title when Companies House gives one, and the month and year of birth are locked. Only the
  day of birth is typed: Companies House does not release it.
- The person keeps the Companies House officer id (`person.companies_house_officer_id`). From then on only
  the day of birth can be changed, on any screen. To use different details the person is removed and added
  by hand.
- A _Differences from Companies House_ box holds the operator's explanation
  (`application.people_companies_house_details`).

**Caseworkers only**

- A _Source_ column on the People table shows _Companies House_ for imported people.
- _Compare with Companies House_ shows each person and officer as a match, not at Companies House, not on
  the application, date of birth differs, or not a person, with the operator's explanation above the table.
  It changes nothing.
- _Check Companies House_ on the Disqualification form looks the person up on the disqualified officers register
  and fills in the form for the caseworker to confirm. Nothing is saved until the caseworker saves.
- The operator's explanation is added to a submission's People section as its first comment.

## Rules

| Rule                                 | Detail                                                                                                                                                                                                                                                        |
| ------------------------------------ | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Who can import                       | A new application (not a variation) whose organisation is a limited company or LLP with an eight-character company number. The API decides (`canImportFromCompaniesHouse` on the `Application\People` query) and the front end follows.                       |
| The API is the authority             | `Application\CreatePeople` with a `companiesHouseOfficer` reads the officer from Companies House itself and ignores posted names. It refuses an officer who is not at the company or is already on the application.                                           |
| The lock                             | `Person::updatePerson()` and `Person::setOtherName()` leave an imported person's names and title alone and only accept a new day of birth in the same month and year. The forms show the locked fields with a padlock.                                        |
| Explanation required                 | Until it is submitted, an application that could import its people must explain anyone who was not imported: the People page will not continue and the section stays incomplete (`UpdatePeopleStatus`). Applications already submitted are left as they were. |
| When a person stops being "imported" | If the organisation's company number or business type changes, its people are unlinked (`Organisation::setType()`, `setCompanyOrLlpNo()`): they were only known to match the old company.                                                                     |
| Matching for the comparison          | By officer id for imported people; otherwise by surname and first forename, preferring the same month and year of birth. Either way, a different month or year of birth is shown as date of birth differs.                                                    |

:::warning People already on the organisation
A new application from an existing operator starts with the people already on the organisation. They have
no officer id, so the operator is asked to explain them or to remove and import them.
:::

## What Companies House does and does not give us

- **No day of birth.** The officers, appointments and persons with significant control endpoints return the
  month and year only (Companies Act 2006 s.1087A).
- **Title** is only on `/officers/{id}/appointments`, so opening the add form costs one extra call.
- **A company that does not exist** returns an empty officer list, not an error, so the import list says
  there are no current directors and suggests checking the company number.
- **Disqualifications cannot be reached from a company's officers.** The lookup searches the register by
  name, reads every page of the results, keeps those whose first forename, surname and month and year of
  birth match, and reads up to five records. A match is a prompt for the caseworker, not proof.
- **Some disqualification records return HTTP 500 every time** (about one in five when sampled in December
  2026). Those are still reported as possible matches, without dates, so that a disqualified person is
  never reported as not found.
- **Some register entries have no date of birth.** Those are matched on name alone.

## Configuration

| Config key                                  | Value                                                                                                                            |
| ------------------------------------------- | -------------------------------------------------------------------------------------------------------------------------------- |
| `companies_house.interactive.auth.username` | API key for the lookups a person waits for. Empty, `" "` or `"null"` means share the main key (`companies_house.auth.username`). |
| `companies_house.interactive.rate_limit`    | Seconds to wait between calls. `0`: a person is waiting.                                                                         |
| `companies_house.interactive.timeout`       | HTTP timeout in seconds. `5`.                                                                                                    |

:::warning Before switching the toggle on in production
The main key is the one the batch compare job uses, and that job paces itself to the whole allowance (600
requests in five minutes). While it runs, interactive lookups on the same key will be refused and will slow
the job down. Get a second key from Companies House, add it to each environment's API secret (`" "` until
the key exists, as a missing entry stops the API starting), then add the `interactive.auth.username`
placeholder to `config.global.php`. Adding one person costs about eight Companies House requests.
:::

## Releasing

1. **olcs-etl first.** The API maps the two new columns, so they must exist before the new code runs. On
   its own the database change does nothing to the code already running: the columns are nullable and the
   last in their tables, and the toggle is seeded inactive.
2. **vol-app with the toggle off.** Nothing changes for users, with one exception: someone without
   permission who reaches the People add or delete address is now sent back to the People page, where
   before they got an error.
3. **Switch the toggle on** in the internal admin's feature toggle screen. The API reads the toggle on
   every request, so the People pages change at once. The sites cache a toggle's state for ten minutes
   (`cqrs_cache_medium_ttl`). Only _Check Companies House_ on the Disqualification form uses that cache, so the
   button can take up to ten minutes to appear.

Switching the toggle off again hides the import, the explanation box, the _Source_ column and the
comparison. People already imported stay linked and locked: to change their details they are removed and
added by hand.

## Data model (olcs-etl, `9.9.0`)

- `application.people_companies_house_details` and `person.companies_house_officer_id`, with their `_hist`
  columns and history triggers.
- Both columns are the last in their table. `patches/dataset/testdata/post-testdata.sql` inserts into
  `application` by position, and the anonymisation reloads `person` by position, so a column anywhere else
  breaks them.
- The `companies_house_people_import` toggle, seeded inactive, and the translation keys in English and Welsh.
- Rolling the schema changesets back drops the columns but leaves the history triggers referring to them.
  Redeploy the previous trigger files as part of any rollback.

## Anonymisation

`infra/docker/cli/scripts/niextract/anonymisation_scripts` replaces the explanation with sample text and
never carries the officer id over: with the real id an anonymised person could be looked up on the public
register.

## Known follow-ups

- **Full date of birth** — ask Companies House whether DVSA can receive it under Companies Act 2006 s.1110F.
- **Second API key** — see the warning above.
- **Wording** — the English text has not been reviewed by content designers, and the Welsh was drafted with it
  and has not been checked by a Welsh translator.

## Technical reference

**API — `app/api`**

- `module/CompaniesHouse/src/Service/` — `Client` (officers, appointments, disqualified officers),
  `InteractiveClient` and `ClientFactory`, `PeopleLookup`, `DisqualificationLookup`
- `module/Api/src/Service/CompaniesHouse/CompaniesHousePeople.php` — who can import, who needs explaining, matching
- `module/Api/src/Domain/QueryHandler/Application/{People,CompaniesHouseOfficers,CompaniesHousePeopleComparison}.php`,
  `module/Api/src/Domain/QueryHandler/Person/CompaniesHouseDisqualifications.php`
- `module/Api/src/Domain/CommandHandler/Application/{CreatePeople,UpdatePeople,UpdatePeopleCompaniesHouseDetails}.php`,
  `ApplicationCompletion/UpdatePeopleStatus.php`, `Licence/SaveBusinessDetails.php`,
  `Organisation/{ChangeBusinessType,UpdateBusinessType}.php`, `Operator/SaveOperator.php`
- `module/Api/src/Entity/Person/Person.php`, `Entity/Organisation/Organisation.php`
- `module/Api/src/Service/Submission/Sections/People.php`

**Front ends**

- `lib/olcs-common` — `Controller/Lva/AbstractPeopleController.php` (import, compare, locked add and edit),
  `Service/Helper/FormHelperService::lockPersonFromCompaniesHouse()`,
  `Table/Tables/lva-people-{import,compare}.table.php`, `Form/Model/Form/Lva/Fieldset/PeopleCompaniesHouse.php`
- `app/internal` — `Controller/DisqualifyController.php`, `Data/Mapper/CompaniesHouseDisqualification.php`,
  `Controller/Operator/OperatorPeopleController.php` (lock), `view/sections/lva/lva-details.phtml`

**Cross-repo**

- `lib/olcs-transfer` — `Query/Application/{CompaniesHouseOfficers,CompaniesHousePeopleComparison}`,
  `Query/Person/CompaniesHouseDisqualifications`, `Command/Application/{CreatePeople,UpdatePeopleCompaniesHouseDetails}`
  (+ routes)
- `olcs-etl` — `changesets/9.9.0-{schema,data}.xml`, `patches/9.9.0/VOL-7127-*.sql`,
  `triggers/tr_{application,person}_a{i,u}_hist.sql`
