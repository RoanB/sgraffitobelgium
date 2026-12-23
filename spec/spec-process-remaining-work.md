---
title: Remaining Work for Sgraffito Belgium
version: 1.1
date_created: 2026-12-23
last_updated: 2026-12-23
owner: Roan Buysse
tags: [process, backlog, roadmap]
---

# Introduction

This specification lists all work that still needs to be done on the Sgraffito Belgium
project, a Tigron Skeleton 4 PHP application used to catalogue, document and map sgraffito
artworks on buildings in Belgium. It is written for the project maintainer and for any
Generative AI agent that will implement the remaining work, so that each item can be picked
up independently without additional context.

> **Status update (2026-12-23)**: on instruction of the owner, the front application
> (Priority 4) is deferred. All other priorities have been implemented and are tracked in
> git history. Section 3 now carries a Status marker per requirement. REQ-023 was written
> in error: actor and building detail modules already cancelled picture expiration; the
> duplicated code was centralised in `Util::cancel_picture_expiration()` instead. The
> remaining open items are REQ-012 (production password reset, one command),
> REQ-040/REQ-041 follow-ups noted inline, REQ-050 (database-backed tests) and REQ-051
> (automated deployment).
>
> **Follow-up round (2026-12-23)**: three bugs reported in testing were fixed. (1)
> SEC-001 hardened further: the CSRF token is now injected server-side into every
> rendered form via the rewrite output event (`app/admin/event/Rewrite.php`), so
> submission no longer depends on browser JavaScript or cached base.js copies; an
> expired session now redirects to login instead of showing the CSRF error, and the
> session id and token rotate on login. (2) The archive action was affected by the same
> missing token; with server-side injection it works, and the framework's replay guard
> (disabled by default in Skeleton web apps) was verified to be off so resubmits are
> never silently swallowed. (3) REQ-052 (new): every list page now has typed filters
> (date inputs for dates, select2 dropdowns for relation fields) driven by a shared
> `List_Filter` helper; see REQ-052 in section 3.
>
> **Gallery, visibility and search round (2026-12-23)**: picture galleries for
> sgraffito, building and actor (`object_picture`), visibility flags for the public
> front (address, notes hidden by default, description visible by default), notes and
> description fields for the three main objects, an extensive sgraffito search, inline
> field validation, and archived records hidden from the admin lists (the interface
> calls this delete). See `spec/spec-design-admin-galleries-visibility-search.md`.

## 1. Purpose & Scope

- **Purpose**: Provide a complete, unambiguous backlog of unfinished work, ordered by
  priority, with requirements and acceptance criteria per item.
- **In scope**: the repository `sgraffitobelgium` at
  `ssh.ethera.be:/web/roanbuysse/buysse.io/sgraffitobelgium`, covering the admin
  application (`app/admin`), the public front application (`app/front`), the data model
  (`lib/model`, `migration/`), configuration, deployment and testing.
- **Out of scope**: the Tigron Skeleton framework packages in `lib/external/packages`
  (managed by Composer, never edited directly).
- **Assumptions**: MySQL database access is available locally for migrations; the site is
  deployed to the same shared hosting over SFTP.

## 2. Definitions

| Term | Definition |
|---|---|
| Sgraffito | Decorative wall art made by applying layers of coloured plaster and scratching a design into the top layer. |
| Actor | A person involved with a sgraffito or building (architect, contractor, client, decorator, artist). |
| Building | A physical location that can hold one or more sgraffiti. Stores street, city, province, longitude and latitude. |
| Taxonomy object | A small lookup-table entity: Style, Theme, Actor Role, Actor Functionality, Application Method, Sgraffito Condition, Sgraffito Placement, Building Type, Province, Country. |
| Admin application | The back-office under `app/admin`, behind login. |
| Front application | The public site under `app/front`. |
| Migration | A versioned PHP class in `migration/` that alters the database schema or seeds data. |
| Skeleton | The Tigron Skeleton 4 PHP framework this application is built on (`tigron/skeleton` and its sub-packages). |
| Pager | Skeleton's list/search/pagination component (`Skeleton\Pager\Page`), used by all list modules. |

## 3. Requirements, Constraints & Guidelines

### Priority 1: Repository hygiene (do first)

- **REQ-001**: Commit the large amount of untracked work (all `app/admin/module/*/Create.php`,
  `Detail.php` modules, templates for actor, building, province, sgraffito, picture,
  placement, condition, application method) that currently exists only in the working tree.
- **REQ-002**: Add a `.gitignore` excluding `tmp/`, `store/file/`, `.ftpquota`,
  `lib/external/packages/` (Composer output) and editor files, then remove those paths from
  git tracking (`git rm -r --cached tmp store .ftpquota`).
- **CON-001**: `lib/external/packages` must never be committed; it is reproducible via
  `composer install` from `composer.json`/`composer.lock`.
- **REQ-003**: The composer platform requirement must be recorded so production and local
  PHP versions stay aligned.

### Priority 2: Fix seed data and schema defects

- **REQ-010**: The init migration `migration/20251017_170550_init.php` contains seed data
  and schema defects that must be corrected. Because the migration may already have run on
  some databases, fix forward with a **new corrective migration**, never by editing the
  executed one. Local databases may be rebuilt; document which approach was chosen.
  Defects to correct:
  - `style` seed creates `neo_renaissance` twice with different names (duplicated row).
  - `actor_functionality` identifier `arhitect` is a typo for `architect`.
  - `decorator` has the wrong Dutch name (`Aannemer` instead of `Decorateur`).
  - `actor_role` identifier `followers` has English name "Followes" (typo).
  - `building_type` seed for `townhouse` is created as an object but never `.save()`-ed,
    so it is missing from the database.
  - `sgraffito.figurative_decorative` enum value is spelled `decoractive` instead of
    `decorative`.
  - `building.lattitude` is misspelled (should be `latitude`).
- **REQ-011**: Only one province (`East Flanders`) is seeded. Seed all Belgian provinces
  (10 provinces plus the Brussels-Capital Region) with correct NL/EN/FR names.
- **REQ-012**: A test user with email `fe.buysse@outlook.be` and password `test123` is
  created by the init migration. No real password may ship in a migration; replace this
  with a documented local bootstrap command or remove it from any production run.

### Priority 3: Admin application gaps

- **REQ-020**: Implement CRUD UI for the two link tables that currently have models but no
  interface: `sgraffito_actor` (`lib/model/Sgraffito/Actor.php`) and `sgraffito_building`
  (`lib/model/Sgraffito/Building.php`). The sgraffito detail page must allow attaching and
  detaching actors and buildings.
- **REQ-021**: The `object_picture` table (extra gallery pictures per object) has a model
  (`lib/model/Object/Picture.php`) but no UI. Implement picture gallery management on the
  sgraffito, building and actor detail pages.
- **REQ-022**: Every POST handler currently trusts `$_POST` without validation. The
  `lib/base/Validation.php` helper exists but is referenced nowhere. Wire validation into
  all Create/Detail modules: required fields, date formats for `birth_date`/`death_date`,
  numeric ranges for coordinates, and foreign-key existence checks.
- **SEC-001**: Add CSRF protection to every state-changing request (all POST handlers in
  both applications). Currently no CSRF token is generated or checked anywhere.
- **SEC-002**: Use POST-with-redirect (already done) plus archive/delete actions with
  confirmation modal for every taxonomy object and for sgraffito/building/actor records;
  currently there is no delete or archive UI at all.
- **REQ-023**: Picture upload (`app/admin/module/Picture/Upload.php`) sets an expiry and
  only the sgraffito detail module cancels it after save. The actor and building detail
  modules must do the same for their `picture_id`, or pictures silently expire.
- **REQ-024**: The user account module is missing from the admin menu: there is no UI to
  list, create, edit or archive users (`lib/model/User.php` exists with `admin` flag and
  `password_hash` support).
- **REQ-025**: Both login modules contain `// TODO: implement password recovery strategy
  chosen here` (`app/admin/module/Login.php:146`, `app/front/module/Login.php:146`).
  Implement password recovery: request-by-email flow, expiring token, reset form. Decide
  whether the front application exposes it or only admin.

### Priority 4: Public front application

- **REQ-030**: The front application is a copy of the admin scaffold with a stub `Index`
  module that still has `login_required = true`. Build the actual public site:
  - Public catalogue of sgraffiti with picture, style, theme, condition, placement,
    application method, figurative/decorative flag and notes (language-aware).
  - Public detail pages for sgraffito, building and actor, showing the same data as admin
    detail pages but read-only.
  - Filtering by province, city, style, theme, actor, condition and placement.
  - Free-text search across building name, street, city and actor names.
- **REQ-031**: Implement the map feature promised by the README ("organise and map
  sgraffito in Belgium"). Buildings already store `longitude`/`lattitude`. Requirements:
  - Interactive map of Belgium showing building markers.
  - Clicking a marker opens building info (name, address, count of sgraffiti, picture)
    with links to building and sgraffito detail pages.
  - Markers filterable by the same facets as the catalogue.
  - Coordinate capture in admin: picking a location on a map on the building detail page,
    plus geocoding from street/house number/zip/city as a convenience.
- **PAT-001**: Prefer open source for the map stack: **Leaflet** with **OpenStreetMap
  raster tiles**. This fits the MIT-licensed project, avoids API keys and per-use costs.
  Record the tile-server choice and attribution requirements in the front template footer.
- **REQ-032**: The front application currently reuses the admin menu (`menu.admin.twig` is
  copied into `_default`). Replace with a proper public navigation (`menu.user.twig`
  already exists but is unused) and decide the language-switching UI (NL/EN/FR).

### Priority 5: i18n completeness

- **REQ-040**: Verify every taxonomy object has NL/EN/FR text rows seeded; several seeds
  set fewer than the three languages.
- **REQ-041**: All templates use `{% trans %}` for labels. Audit remaining hardcoded
  strings (dropdown headers, buttons, flash messages) and move them through `skeleton-i18n`.

### Priority 6: Testing and deployment

- **REQ-050**: There are no tests of any kind. Set up at minimum:
  - Unit tests for model behaviour (User password hashing, Validation helper).
  - Integration tests for migrations up/down on a scratch database.
  - Smoke tests for the admin flow: login, create sgraffito, attach building and actor,
    upload picture, save without picture expiry.
- **REQ-051**: Deployment currently relies on manual SFTP (`.ftpquota` present). Document
  the deploy procedure: `composer install --no-dev`, running pending migrations, clearing
  `tmp/` caches, and permissions on `store/file/`.
- **REQ-052**: Every list page needs typed search filters instead of one free-text box:
  date fields use `<input type="date">` ranges, relation fields (style, theme, province,
  condition, ...) use dropdowns enhanced with select2. Implemented through a shared
  `lib/base/List/Filter.php` helper and the `_default/filters.twig` partial.

## 4. Interfaces & Data Contracts

### Sgraffito ↔ Building link (to build, REQ-020)

```sql
sgraffito_building(id, sgraffito_id → sgraffito.id, building_id → building.id, created)
```

- One sgraffito may belong to one or more buildings; a building holds many sgraffiti.
- Admin UI contract: on the sgraffito detail page, a searchable dropdown over buildings
  (pager already exists) and an "add"/"remove" action; on the building detail page, a list
  of attached sgraffiti with links.

### Sgraffito ↔ Actor link (to build, REQ-020)

```sql
sgraffito_actor(id, sgraffito_id → sgraffito.id, actor_id → actor.id, created)
```

- Same UI contract as above, searchable over actor firstname/lastname, showing role.

### Picture expiry contract (existing, must be respected)

1. `Picture/Upload` stores the file and sets `expire('+2 hours')`.
2. When a form save keeps the picture (`picture_id` non-empty), the module must call
   `File::get_by_id($file_id)->cancel_expiration()`.
3. Applies to sgraffito (done), actor and building (missing, REQ-023), and every
   `object_picture` gallery entry (missing, REQ-021).

### Map data contract (to build, REQ-031)

- Source: `building.longitude`, `building.lattitude` (correct the column spelling per
  REQ-010 before building on it).
- JSON endpoint returning `[{ id, name, street, city, lat, lng, sgraffito_count }]` for
  non-archived buildings with coordinates. No coordinates in HTML; fetch asynchronously.

## 5. Acceptance Criteria

- **AC-001**: Given a clean clone, when `composer install` runs, then the application boots
  without any file from `tmp/`, `store/` or `.ftpquota` present in git history after the
  cleanup commit.
- **AC-002**: Given the corrective migration has run, then `style` has exactly one
  `neo_renaissance` row, `actor_functionality` contains `architect`, `building_type`
  contains `townhouse`, and the `sgraffito` table enum accepts `decorative`.
- **AC-003**: Given a sgraffito detail page, when an actor and a building are attached,
  then both appear on the respective building and actor detail pages after reload.
- **AC-004**: Given a POST request without a valid CSRF token to any Create/Detail module,
  then the request is rejected with a 403 and no data changes.
- **AC-005**: Given an uploaded picture on the actor detail page, when the form is saved,
  then the file is not expired and is still accessible after 2 hours.
- **AC-006**: Given the front application, then the sgraffito catalogue, sgraffito detail,
  building detail, actor detail and the Belgium map are reachable without login.
- **AC-007**: Given the map page, then buildings with coordinates appear as markers, and
  filtering by province or style removes non-matching markers without a full page reload.
- **AC-008**: Given a user who forgot their password, when they request recovery, then they
  receive an email with a single-use, expiring reset link and the old password is invalid
  after reset.
- **AC-009**: Given the test suite, then `composer test` (or the documented equivalent)
  runs model unit tests and migration integration tests and passes.

## 6. Test Automation Strategy

- **Test Levels**: unit (models, validation), integration (migrations, link-table
  operations), smoke/E2E (login → create → attach → save flow, front catalogue and map).
- **Frameworks**: PHPUnit (add as dev dependency); lightweight HTTP smoke tests using
  Symfony HttpClient or curl-based scripts is acceptable given the shared-hosting target.
- **Test Data Management**: scratch MySQL database recreated from migrations per test run;
  seeded fixtures limited to the taxonomy data needed by tests.
- **CI/CD Integration**: none exists; optional first step is a local pre-commit hook or a
  simple script in `util/bin` that runs the suite.
- **Coverage Requirements**: no hard threshold for the first iteration; all new modules in
  REQ-020 to REQ-032 must have at least one test.
- **Performance Testing**: not required at this stage; revisit when the public catalogue
  grows beyond pager sizes.

## 7. Rationale & Context

- Repository hygiene comes first because four commits exist while most admin functionality
  is untracked; any incident (SFTP sync, disk issue) would lose days of work.
- Seed defects are fixed forward via a new migration because migrations are immutable
  once they have run on any database; editing an old one silently diverges environments.
- CSRF and validation precede the public site because the front application will expose
  data publicly, and admin write paths must already be hardened by then.
- The map is the differentiating feature of the project (per the README) and the data
  model already carries coordinates, so it is the highest-value remaining feature.
- Leaflet + OpenStreetMap is chosen over commercial map SDKs because it is open source,
  key-free and sufficient for a country-wide marker map; a commercial SDK only loses on
  cost and vendor lock-in.

## 8. Dependencies & External Integrations

### External Systems

- **EXT-001**: MySQL database — schema and seed data via `migration/` classes.
- **EXT-002**: SMTP (or shared-hosting `mail()`) — required for password recovery (REQ-025).

### Third-Party Services

- **SVC-001**: OpenStreetMap tile server (or a self-hosted tile source) — raster tiles for
  the public map; must comply with the tile usage policy and show attribution.

### Infrastructure Dependencies

- **INF-001**: Shared hosting at `ssh.ethera.be` (buysse.io) — PHP + MySQL, writable
  `store/file/` and `tmp/` directories.
- **INF-002**: Composer — pinned by `composer.lock`; packages land in
  `lib/external/packages` (`vendor-dir`).

### Data Dependencies

- **DAT-001**: Belgian province list — needed to complete REQ-011 seeding.
- **DAT-002**: Optional geocoding source for building coordinates (Nominatim is the open
  source match for Leaflet/OSM; respect its usage policy).

### Technology Platform Dependencies

- **PLT-001**: PHP with `tigron/skeleton` ^4 and the current `composer.lock` set.
- **PLT-002**: Leaflet (npm-asset via asset-packagist, consistent with existing
  `npm-asset/tabler--core` and `npm-asset/dropzone` usage) for the map (REQ-031).

## 9. Examples & Edge Cases

```php
// Corrective migration sketch (REQ-010) — fix forward, never edit the old migration
class Migration_20261223_120000_Seed_Fixes extends \Skeleton\Database\Migration {
	public function up(): void {
		$db = \Skeleton\Database\Database::get();

		// Fix enum typo while preserving stored values
		$db->query("ALTER TABLE `sgraffito` MODIFY `figurative_decorative`
			enum('figurative','decorative') NOT NULL");
		$db->query("UPDATE `sgraffito` SET `figurative_decorative` = 'decorative'
			WHERE `figurative_decorative` = 'decoractive'");

		// Remove duplicated style, keeping the row referenced by data
		// (re-point children first, then archive/delete the duplicate)
	}
}
```

Edge cases to cover:

- A sgraffito with no picture uploaded within 2 hours: the file expires and the record
  must not point at a dead file (check expiry before rendering).
- A building without coordinates: excluded from the map, still shown in the catalogue.
- A sgraffito linked to multiple buildings (same design reused): both markers must show it.
- An actor with only a first name or only a last name: search must still match.
- Archived taxonomy objects: must disappear from dropdowns but remain resolvable on
  historical records (never hard-delete referenced rows).

## 10. Validation Criteria

- The backlog in section 3 is the source of truth; an item is done only when its
  acceptance criterion in section 5 passes on a clean environment.
- Each completed item is committed with a conventional commit message referencing the REQ
  identifier, e.g. `feat(admin): link sgraffito to buildings and actors (REQ-020)`.
- After REQ-001/REQ-002, `git status` must show a clean tree (no `tmp/`, `store/`,
  `.ftpquota` churn on every commit).

## 11. Related Specifications / Further Reading

- `README.md` — project purpose ("organise and map sgraffito in Belgium").
- `migration/20251017_170550_init.php` — full schema, the baseline for REQ-010/REQ-011.
- Tigron Skeleton documentation (skeleton-i18n, skeleton-file, skeleton-pager usage as
  already applied in `app/admin`).
- Leaflet documentation: https://leafletjs.com/
- OpenStreetMap tile usage policy: https://operations.osmfoundation.org/policies/tiles/
