---
title: Admin picture galleries, visibility flags and extensive sgraffito search
version: 1.0
date_created: 2026-12-23
last_updated: 2026-12-23
owner: Roan Buysse
tags: [design, admin, gallery, search, visibility, soft-delete]
---

# Introduction

This specification describes the admin features added to the Sgraffito Belgium
application in December 2026: picture galleries linked through `object_picture`
for sgraffiti, buildings and actors, per-field visibility flags that decide what
the public front may show, notes and description text fields for the three main
objects, an extensive free-text search for sgraffiti, inline form validation
feedback, and the "delete means archive" behaviour of the admin lists.

## 1. Purpose & Scope

- **Purpose**: Record the behaviour, data contracts and acceptance criteria of
  the admin gallery, visibility, search, validation and soft-delete features so
  a maintainer or an AI agent can extend them without re-reading the code.
- **In scope**: the admin application (`app/admin`), the data model
  (`lib/model`), the shared helpers (`lib/base`) and the database migrations
  (`migration/`).
- **Out of scope**: the public front application (`app/front`), which is
  deferred. The visibility flags are the contract the front will consume later.
- **Assumptions**: the database is MySQL and migrations are applied with the
  Skeleton migrate console command. `picture` and `object_text` come from the
  `skeleton-file-picture` and `skeleton-i18n` packages.

## 2. Definitions

| Term | Definition |
|---|---|
| Object picture | A row in `object_picture`, linking a picture to any object by `classname` and `object_id`. Used for galleries. |
| Primary picture | The single `picture_id` column on `sgraffito`, `building` and `actor`, used as the main image. |
| Object text | A translated text value stored in `object_text` by classname, object id, label and language (skeleton-i18n). |
| Visibility flag | A boolean column on an object that decides whether a field may be shown in the public front. |
| Archive / delete | Archiving sets the `archived` timestamp. The admin interface calls this action "delete"; records are never hard-deleted. |
| Taxonomy object | Style, Theme, Province, Condition, Placement, Application Method, Actor Role, Actor Functionality, Building Type, Country. |

## 3. Requirements, Constraints & Guidelines

### Galleries

- **REQ-101**: Sgraffito, Building and Actor detail pages show a gallery of
  `object_picture` rows, with upload, preview and remove actions.
- **REQ-102**: A gallery upload first stores the file (`POST /picture/upload`),
  then links it to the object (`POST /picture/attach`). Both steps carry the
  CSRF token.
- **REQ-103**: Attaching a picture cancels the two-hour upload expiration of the
  underlying file (`Util::cancel_picture_expiration()`).
- **REQ-104**: Removing a gallery entry deletes the `object_picture` row only;
  the file itself is kept.
- **REQ-105**: A picture id is the id of its file. The `picture` table is resize
  metadata keyed by `file_id`, so `picture_id` columns reference `file.id`
  (migration `20261223_170000_picture_foreign_keys_to_file`).
- **CON-101**: Only `Sgraffito`, `Building` and `Actor` may receive gallery
  pictures. Any other classname is rejected with HTTP 400.

### Actor to sgraffito linking

- **REQ-106**: The actor detail page has a "Link sgraffiti" modal with a
  multiselect of unlinked sgraffiti and filter dropdowns for province, style,
  theme and condition.
- **REQ-107**: Filters narrow the multiselect client-side; the filters and the
  multiselect are select2 dropdowns.
- **REQ-108**: Linked sgraffiti are listed on the actor page with a remove
  action, and already linked sgraffiti are excluded from the modal.

### Visibility flags

- **REQ-110**: `sgraffito`, `building` and `actor` carry `notes_visible`
  (default 0, hidden) and `description_visible` (default 1, visible).
- **REQ-111**: `building` additionally carries `address_visible` (default 1).
- **REQ-112**: The flags are edited in the object forms as checkboxes and are
  saved with the object.
- **REQ-113**: The public front must check the flag before rendering the field;
  the admin itself always shows all fields to logged-in users.

### Notes and description

- **REQ-120**: `Sgraffito`, `Building` and `Actor` declare the object text labels
  `notes` and `description`, each in EN/NL/FR.
- **REQ-121**: The admin forms contain textareas for every label and language.
- **REQ-122**: Existing notes stay where they are (`object_text`); no content
  migration is needed.
- **REQ-123**: The multilingual text fields of an object are grouped behind one
  language switcher (EN/NL/FR). Only the selected language is visible but every
  textarea stays in the form and is submitted, so all languages save together.
  The switch defaults to the admin's current language.

### Extensive sgraffito search

- **REQ-130**: Searching on the sgraffito list matches, for every word, at least
  one of: the sgraffito id, its figurative/decorative value, all its own object
  text, the object text of its style, theme, application method, placement and
  condition, the name, build year, street, house number, zip, city and country
  of every attached building, the object text of those buildings, their province
  and building type, and the first name, last name and object text of every
  attached actor, including their role, functionality and style.
- **REQ-131**: Multiple words are combined with AND; each word may match a
  different source (for example a city and an actor name).
- **REQ-132**: The search term is kept in the session so the sticky pager and a
  page reload keep showing the same results and the same value in the search
  box.

### Form validation feedback

- **REQ-140**: Forms never render a list of invalid field names. They render a
  single warning ("Please correct the fields marked in red.").
- **REQ-141**: Every field that failed validation gets the Tabler
  `is-invalid` class and an inline `invalid-feedback` message.
- **REQ-142**: This applies to all admin create and detail forms, including
  login, forgot password and reset password.

### Delete means archive

- **REQ-150**: Admin lists hide records with a non-null `archived` value
  (`archived IS NULL` condition on every list pager).
- **REQ-151**: Dropdowns already exclude archived records through
  `Skeleton\Object\Get::get_all()`.
- **REQ-152**: The interface labels the action "Delete" (modal title, body,
  button and the success message) while the data layer keeps archiving.
- **REQ-153**: Delete endpoints only accept POST requests, so the confirmed
  modal form (which carries the CSRF token) is required.

### Dropdowns

- **REQ-160**: Every `<select>` in the admin is enhanced with select2:
  searchable, full width, clearable only when it has an empty option (unless
  the template opts out with `data-no-clear`), rendered inside its modal when
  it lives in one, and never initialised twice.
- **REQ-161**: Select2 uses the Bootstrap 5 theme
  (`select2-bootstrap-5-theme`), so it matches the other form controls. A
  dropdown that failed validation keeps its red state through the theme's
  `.is-invalid + .select2-container` styling.

### List pages

- **REQ-170**: The advanced filter panel stays open while any filter is active,
  also after a reload. The open/closed toggle is stored in the session.
- **REQ-171**: The "Created" date filter is not offered; free-text search and
  the meaningful relation filters cover the list pages.
- **REQ-172**: Pages without any typed filter hide the advanced-search toggle
  and the filter panel, and the result list uses the full width.
- **REQ-173**: Many-to-many relations are filterable with a multiselect:
  sgraffiti can be filtered by actor and building, buildings by sgraffito, and
  actors by sgraffito. A multiselect joins the link table and matches any of the
  selected ids; the selection is restored after a reload.
- **REQ-174**: A country filter only lists countries that are actually linked to
  a non-archived record of the list (buildings on the building list, provinces
  on the province list). Object create and detail forms keep the full country
  list.

### Pictures

- **REQ-180**: A picture id is the id of its file. `Picture/Show` resolves the id
  in the file table, and previews request a resized variant instead of the
  original file.

### Coordinates

- **REQ-190**: Building coordinates are optional and collapsed in the form.
- **REQ-191**: When a building is saved without coordinates, the address is
  geocoded through Nominatim (OpenStreetMap) and the result is stored.
- **REQ-192**: `util/bin/geocode` backfills coordinates for buildings that have
  none, pausing one second between requests as the Nominatim policy requires.

### Sgraffito overview

- **REQ-195**: The sgraffito list shows a picture thumbnail, its name, figurative value,
  style, condition, location and created date.
- **REQ-196**: The name, figurative value, style and condition columns are sortable.
- **REQ-197**: Everywhere an actor is shown, its role is shown with it; everywhere a
  building is shown, its type is shown with it. HTML contexts use a subtle badge, dropdown
  labels append the role or type after the name.

## 4. Interfaces & Data Contracts

### Database columns (migration `20261223_160000_visibility_flags_and_description`)

| Table | Column | Type | Default |
|---|---|---|---|
| `sgraffito` | `notes_visible` | tinyint(1) NOT NULL | 0 |
| `sgraffito` | `description_visible` | tinyint(1) NOT NULL | 1 |
| `building` | `address_visible` | tinyint(1) NOT NULL | 1 |
| `building` | `notes_visible` | tinyint(1) NOT NULL | 0 |
| `building` | `description_visible` | tinyint(1) NOT NULL | 1 |
| `actor` | `notes_visible` | tinyint(1) NOT NULL | 0 |
| `actor` | `description_visible` | tinyint(1) NOT NULL | 1 |

### Object text labels

| Classname | Labels |
|---|---|
| `Sgraffito` | `notes`, `description` |
| `Building` | `notes`, `description` |
| `Actor` | `notes`, `description` |

### HTTP endpoints used by the gallery

| Method | Path | Parameters | Response |
|---|---|---|---|
| POST | `/picture/upload` | multipart `file` | `{ "picture_id": int }` |
| POST | `/picture/attach` | `classname`, `object_id`, `picture_id` | `{ "status": "ok" }` |
| POST | `/picture/remove` | `object_picture_id`, `classname`, `object_id` | redirect to the detail page |
| GET | `/picture/show` | `id`, optional `size` in `160x160`, `88x88`, `50x50`, `25x25` | image |

### Search contract

`Sgraffito::search_ids(string $search): array` returns the matching sgraffito
ids. The list module adds them as an `IN` condition on the pager. An empty
result set renders an empty list, never an unfiltered list.

## 5. Acceptance Criteria

- **AC-101**: Given a sgraffito detail page, when a picture is dropped in the
  gallery dropzone, then the picture is uploaded, linked in `object_picture`,
  and shown after the page reloads.
- **AC-102**: Given a gallery entry, when its remove button is used, then the
  `object_picture` row is gone and the file still exists.
- **AC-103**: Given an actor detail page, when the link modal is opened, filters
  are changed and sgraffiti are selected, then exactly those sgraffiti appear in
  the actor's linked list and disappear from the modal.
- **AC-104**: Given a building or sgraffito form with notes in EN/NL/FR, when
  the language switcher is used, then only that language's textareas are shown
  and saving stores every language.
- **AC-110**: Given a new building form, then the address and description
  checkboxes are checked and the notes checkbox is not.
- **AC-111**: Given a saved object with `notes_visible = 0`, when it is edited,
  then the notes checkbox is unchecked.
- **AC-120**: Given a sgraffito with notes and a description in three
  languages, when each textarea is saved, then the values are stored as
  object text and shown again on reload.
- **AC-130**: Given a sgraffito attached to a building in Ghent and an actor
  named Jan Peeters, when "Gent Jan" is searched, then that sgraffito is in the
  results.
- **AC-131**: Given a search that matches nothing, then the list is empty.
- **AC-140**: Given a form submitted with required fields empty, then one
  generic warning is shown, every missing field is red with an inline message,
  and no list of field names is rendered.
- **AC-150**: Given an archived record, then it does not appear on its list
  page, while it remains resolvable by id for historical links.
- **AC-151**: Given a GET request to a delete endpoint, then it is rejected
  with HTTP 405 and nothing is archived.
- **AC-160**: Given any admin page with a dropdown, then it is rendered by
  select2 with search enabled.
- **AC-161**: Given a form submitted with an empty required dropdown, then the
  select2 dropdown is outlined in red and shows its inline error message.

## 6. Test Automation Strategy

- **Test Levels**: unit tests for the shared helpers, integration tests against
  a scratch MySQL database for the search query and the migration.
- **Frameworks**: PHPUnit (already configured in `phpunit.xml`).
- **Test Data Management**: a scratch database rebuilt from the migrations,
  with one sgraffito, one building with a province and one actor as fixtures.
- **CI/CD Integration**: none exists; run `phpunit` locally before deploying.
- **Coverage Requirements**: `Sgraffito::search_ids()` and
  `List_Filter::get_options()` must have at least one test each.
- **Performance Testing**: not required; the search is a single SQL statement.

## 7. Rationale & Context

- Galleries reuse `object_picture` because it already links any classname to
  any object and keeps the primary picture separate.
- Visibility flags live on the object instead of a generic settings table
  because there is exactly one flag per field and object; a column is simpler
  and queryable.
- Notes default to hidden because they are internal working notes; descriptions
  default to visible because they are written for the public.
- The extensive search is a single SQL statement with `EXISTS` subqueries
  instead of many joins: it avoids duplicate rows and keeps every word
  independently matchable across unrelated relations.
- Soft delete keeps referential integrity for historical records; the UI says
  delete because that is what a user expects, and archived rows are hidden
  everywhere in the admin.

## 8. Dependencies & External Integrations

### External Systems
- **EXT-001**: MySQL database - stores the schema, object text and pictures.

### Third-Party Services
- **SVC-001**: None.

### Infrastructure Dependencies
- **INF-001**: Skeleton migrate console command - applies the migration.
- **INF-002**: Writable `store/file/` - stores uploaded pictures.

### Data Dependencies
- **DAT-001**: `picture` and `file` tables from `skeleton-file-picture` / `skeleton-file`.
- **DAT-002**: `object_text` from `skeleton-i18n`.

### Technology Platform Dependencies
- **PLT-001**: PHP 8.4+ with Tigron Skeleton 4.
- **PLT-002**: Twig with the Tigron i18n extension, Tabler UI, Dropzone and select2.

## 9. Examples & Edge Cases

- A search word only present in an actor's role text still matches the
  sgraffito through `object_text`.
- An actor with only a first name is matched by that first name.
- A gallery picture uploaded but never attached still expires after two hours.
- A building without a country is still searchable by its street and city.
- An archived sgraffito is excluded from the list even when the search matches
  it, because the archived condition is combined with the search.
- A checkbox that is not posted (unchecked) is stored as 0, never as NULL.

## 10. Validation Criteria

- `php util/bin/lint-templates` reports zero failures.
- `php -l` passes on every changed PHP file.
- The acceptance criteria above are verified by hand on the deployed admin
  until automated tests cover them.
- The migration runs up and down on a scratch database without data loss.

## 11. Related Specifications / Further Reading

- `spec/spec-process-remaining-work.md` - the overall project backlog.
- `docs/admin-galleries-visibility-search.md` - the admin user guide.
- `DEPLOY.md` - deployment and migration procedure.
