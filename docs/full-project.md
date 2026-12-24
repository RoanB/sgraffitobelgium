# Sgraffito Belgium full project reference

This document is the single end-to-end reference for the Sgraffito Belgium
repository: applications, routes, models, database schema, helpers, scripts,
security rules, testing, deployment and known limitations. More detailed
documents cover the public front (`docs/public-front.md`), the admin
(`docs/admin-galleries-visibility-search.md`) and IIIF (`docs/iiif-app.md`).

No credentials or secret values belong in this document. Database credentials,
the environment mode and optional Sentry DSN live in the git-ignored
`config/environment.php`; see "Configuration and secrets" below.

## 1. Project overview

Sgraffito Belgium is a public catalogue of sgraffiti on buildings in Belgium.
It records three main objects:

- **Sgraffito**: a decorative plaster wall artwork, with style, theme,
  figurative/decorative classification, application method, placement,
  condition, main picture, gallery, description, notes and linked buildings
  and actors.
- **Building**: the location of one or more sgraffiti, with a public address
  when allowed, coordinates, province, country, building type, build year,
  picture, gallery, description and notes.
- **Actor**: a person connected to sgraffiti, with role, functionality,
  style, dates, picture, gallery, description, notes and linked sgraffiti.

The repository is a PHP 8 application on the Tigron Skeleton 4 framework with
three Skeleton applications sharing one codebase, database and file store:

| Application | Directory | Base URI | Hostname | Purpose |
|---|---|---|---|---|
| Front | `app/front` | `/` | `sgraffitobelgium.buysse.io` | Public read-only catalogue |
| Admin | `app/admin` | `/admin` | `sgraffitobelgium.buysse.io` | Private editorial management |
| IIIF | `app/iiif` | `/iiif` | `sgraffitobelgium.buysse.io` | IIIF Image API 3 and Presentation API 3 |
| API | `app/api` | `/api` | `sgraffitobelgium.buysse.io` | OpenAPI 3 export API and Swagger UI |

Skeleton selects the application from hostname and longest matching base URI.
All requests enter through the webroot `handler.php`. Views use Twig; shared
helpers are plain PHP classes in `lib/base`; models are Skeleton object models
in `lib/model`; the database is MySQL/MariaDB managed by numbered migrations.

## 2. Repository layout

| Path | Contents |
|---|---|
| `app/front/` | Public application: controllers in `module/`, Twig views in `template/`, CSS/JS/font/image assets in `media/` |
| `app/admin/` | Admin application: controllers in `module/`, Twig views in `template/`, Tabler/Bootstrap assets in `media/` |
| `app/iiif/` | IIIF application: routes, CORS event and JSON controllers |
| `app/api/` | OpenAPI application: routes, component, endpoint, event, exception and security classes |
| `lib/base/` | Shared helper classes and `Bootstrap.php` |
| `lib/base/Iiif/` | `Iiif_Service`, `Iiif_Image` and `Iiif_Presentation` helpers |
| `lib/base/Catalogue/` | `Catalogue_Export` and export response component helpers |
| `lib/model/` | Skeleton models and model relation helpers |
| `migration/` | Versioned database migrations and picture seed assets |
| `po/` | Interface translations for English, Dutch and French |
| `util/bin/` | CLI scripts: Skeleton console, user management, geocoding and template checks |
| `tests/` | PHPUnit unit tests and test bootstrap |
| `docs/` | This reference plus front, admin and IIIF guides |
| `spec/` | Detailed feature specifications and remaining-work backlog |
| `config/` | Core Skeleton configuration; local `environment.php` is ignored |
| `store/` | Runtime file store (`store/file/`) and email templates; ignored |
| `tmp/` | Runtime caches, logs, Twig and picture resize caches; ignored |
| `lib/external/packages/` | Composer dependencies and frontend asset packages; ignored |
| `handler.php` | Web entrypoint that boots Skeleton and dispatches requests |
| `.htaccess` | Rewrites all requests except documentation to `handler.php` |
| `composer.json`, `composer.lock` | PHP and frontend dependencies |
| `README.md`, `DEPLOY.md` | Overview and deployment procedure |

## 3. Applications and routes

### Front application (`/`)

| URL | Module | Purpose |
|---|---|---|
| `/` | `Index` | Welcome dashboard: counts, recent sgraffiti, province and style distribution |
| `/search` | `Search` | Catalogue with sgraffito, building and actor tabs, filters and sorting |
| `/map` | `Map` | Interactive map with filters and result list |
| `/map/full` | `Map\Full` | Fullscreen edge-to-edge map variant |
| `/map/data` | `Map\Data` | JSON endpoint with map buildings |
| `/map/building` | `Map\Building` | JSON detail endpoint for one map building |
| `/sgraffito/<id>-<slug>` | `Sgraffito\Detail` | Public sgraffito page |
| `/building/<id>-<slug>` | `Building\Detail` | Public building page with small map |
| `/actor/<id>-<slug>` | `Actor\Detail` | Public actor page |
| `/picture/show?id=&size=` | `Picture\Show` | Public picture derivative |
| `/about` | `About` | About page |
| `/privacy` | `Privacy` | Privacy page |
| `/contact` | `Contact` | Contact page |
| `/sitemap.xml` | `Sitemap` | XML sitemap |
| `/login` | `Login` | Redirects to `/`; the public front has no accounts |

Old query-string detail URLs such as `/building/detail?id=5` are still routed
and permanently redirect to canonical slug URLs. `app/front/config/routes.php`
defines the slug and sitemap routes; other paths resolve through Skeleton's
module namespace mapping.

### Admin application (`/admin`)

| URL area | Controllers | Purpose |
|---|---|---|
| `/admin` | `Index` | Dashboard counters and distributions, advanced-panel session state |
| `/admin/login` | `Login` | Login, logout (`?action=logout`), forgot password and reset password |
| `/admin/sgraffito` | `Sgraffito`, `Sgraffito\Create`, `Detail`, `Delete` | Manage sgraffiti, links, pictures, visibility and translated text |
| `/admin/building` | `Building`, `Create`, `Detail`, `Delete` | Manage buildings, addresses, coordinates, links, pictures and visibility |
| `/admin/actor` | `Actor`, `Create`, `Detail`, `Delete` | Manage actors, links, pictures and visibility |
| `/admin/style`, `/admin/theme` | `Style`, `Theme` and create/detail/delete | Manage lookups stored through `object_text` |
| `/admin/application/method` | `Application_Method` CRUD | Manage application methods |
| `/admin/sgraffito/condition` | `Sgraffito_Condition` CRUD | Manage conditions |
| `/admin/sgraffito/placement` | `Sgraffito_Placement` CRUD | Manage placements |
| `/admin/actor/role`, `/admin/actor/functionality` | `Actor_Role`, `Actor_Functionality` CRUD | Manage actor lookups |
| `/admin/building/type` | `Building_Type` CRUD | Manage building types and Tabler icons |
| `/admin/province` | `Province` CRUD | Manage provinces and translations |
| `/admin/user` | `User` CRUD | Administrator-only user management |
| `/admin/api/key` | `Api\Key` CRUD | Administrator-only management of API keys for `/api` |
| `/admin/picture/upload` | `Picture\Upload` | Upload an expiring picture file and return JSON |
| `/admin/picture/attach` | `Picture\Attach` | Attach a gallery picture to sgraffito, building or actor |
| `/admin/picture/remove` | `Picture\Remove` | Remove a gallery link without deleting the file |
| `/admin/picture/show` | `Picture\Show` | Serve a picture derivative in the admin |
| `/admin/export` | `Export` | Download CSV, XLS, GeoJSON and JSON-LD exports |

The main admin menu groups catalogue sections, then **General objects**,
then **Technical** as the always-last item. **Technical** contains **Export**
for all administrators and **API keys** for administrators only.

List modules use the Skeleton pager with sticky filters, typed filters from
`List_Filter`, sorting, and free-text search. Delete modules only accept POST
and archive records instead of removing rows. All admin POSTs require CSRF.

### IIIF application (`/iiif`)

| Endpoint | Purpose |
|---|---|
| `/iiif/collection` or `/iiif/collection/all` | Root collection linking to type collections |
| `/iiif/collection/sgraffito` | All public sgraffito manifests |
| `/iiif/collection/building` | All public building manifests |
| `/iiif/collection/actor` | All public actor manifests |
| `/iiif/sgraffito/<id>/manifest` | Presentation API 3 manifest |
| `/iiif/building/<id>/manifest` | Presentation API 3 manifest |
| `/iiif/actor/<id>/manifest` | Presentation API 3 manifest |
| `/iiif/<type>/<id>/canvas/<picture>` | Dereferenceable Canvas document |
| `/iiif/<type>/<id>/canvas/<picture>/page` | Dereferenceable AnnotationPage |
| `/iiif/<type>/<id>/canvas/<picture>/page/annotation` | Dereferenceable Annotation |
| `/iiif/picture/<id>` | 303 redirect to the `info.json` document |
| `/iiif/picture/<id>/info.json` | Image API 3 image information |
| `/iiif/picture/<id>/<region>/<size>/<rotation>/<quality>.<format>` | Image API 3 image request |
| `/iiif/favicon.ico` | Public site favicon for the IIIF application path |

`app/iiif/config/environment.php` sets `detect_media` to false so image requests
with `.jpg` or `.png` are handled by IIIF routes instead of Skeleton's static
media handler. Full details, including upscaling rules, `pct:` path handling,
caching, validation and limitations, are in `docs/iiif-app.md`.

### API application (`/api`)

The OpenAPI 3 application is mounted under `/api` and uses
`tigron/skeleton-application-api`. The Swagger UI is served at `/api` and the
generated specification at `/api/openapi.json`.

| Endpoint | Purpose |
|---|---|
| `/api/export/jsonld` | Public catalogue export as JSON-LD (`dataset` query optional) |
| `/api/export/geojson` | Public buildings and sgraffiti as GeoJSON (`dataset` query optional) |

JSON-LD accepts datasets `all` (default), `sgraffito`, `building` and `actor`.
GeoJSON accepts `all` (default), `sgraffito` and `building`; actor GeoJSON
returns 400. Public visibility rules apply. API keys are managed in the admin
interface at `/admin/api/key` with a name and description per client
application. Only a SHA-256 hash and a short prefix are stored; the generated
secret is shown once. When no active keys exist the starter API stays open,
and when keys exist the `X-Api-Key` header or `api_key` query parameter is
required. Details are in `docs/export-and-api.md`.

## 4. Database schema

The database is managed by migrations. `db_version` tracks applied migration
versions; Skeleton file, i18n, picture, transaction and pager support tables
are created by their Composer packages' migrations.

### Core catalogue tables

- **`sgraffito`**: `id`, `name`, `picture_id` (file id), `style_id`,
  `theme_id`, `application_method_id`, `sgraffito_placement_id`,
  `sgraffito_condition_id`,
  `figurative_decorative enum('figurative','decorative')`, `created`,
  `updated`, `archived`, `notes_visible` (default 0), `description_visible`
  (default 1). Translated notes and description live in `object_text` with
  classname `Sgraffito`.
- **`building`**: `id`, `picture_id`, `building_type_id`, `country_id`
  (required), `province_id`, `name`, `build_year`, `street`, `house_number`,
  `zip`, `city`, `longitude`, `latitude`, `notes`, `created`, `updated`,
  `archived`, `address_visible` (default 1), `notes_visible` (default 0),
  `description_visible` (default 1). Translated notes and description use
  classname `Building`.
- **`actor`**: `id`, `picture_id`, `style_id`, `actor_functionality_id`,
  `actor_role_id`, `firstname`, `lastname`, `birth_date`, `death_date`,
  `created`, `updated`, `archived`, `notes_visible` (default 0),
  `description_visible` (default 1). Translated notes and description use
  classname `Actor`.

### Relations and pictures

- **`sgraffito_building`**: many-to-many link between sgraffito and building
  (`sgraffito_id`, `building_id`, `created`).
- **`sgraffito_actor`**: many-to-many link between sgraffito and actor
  (`sgraffito_id`, `actor_id`, `created`).
- **`object_picture`**: gallery links with `classname` (`Sgraffito`,
  `Building` or `Actor`), `object_id`, `picture_id` (file id), `created`,
  `updated`.
- **`picture`**: resize metadata keyed by `file_id` (`width`, `height`,
  `crop_width`, `crop_height`, `crop_offset_left`, `crop_offset_top`).
  A picture id is the id of its row in `file`; foreign keys on `picture_id`
  point to `file.id`.
- **`file`**: shared file store metadata (`id`, `name`, `path`, `md5sum`,
  `mime_type`, `size`, `expiration_date`, `uuid`, timestamps). Uploaded files
  expire after two hours unless attached or kept. Files are stored under
  `store/file/` in a sharded hash directory.

### Taxonomy tables

- **`style`**, **`theme`**, **`sgraffito_condition`**,
  **`sgraffito_placement`**, **`application_method`**,
  **`actor_role`**, **`actor_functionality`**: `id`, `identifier`, timestamps
  and `archived`. Names and notes are translated in `object_text`.
- **`building_type`**: `id`, `identifier`, `icon` (Tabler icon name),
  timestamps and `archived`. Allowed icons are validated by
  `Building_Type::sanitize_icon()`; unknown icons fall back to `building`.
- **`province`**: `id`, `country_id`, `identifier`, timestamps, `archived`;
  names in `object_text` (classname `Province`).
- **`country`**: `id`, `name`, `code`, `code3`, `numeric`, `european`,
  timestamps, `archived`. Seeded with the full ISO country list by the init
  migration.

### Users and support tables

- **`user`**: `id`, `uuid`, `language_id`, `country_id`, `email`,
  `password` (hashed), `firstname`, `lastname`, `zipcode`, `city`,
  `admin` boolean, timestamps, `archived`, `reset_token` (hashed),
  `reset_expires`.
- **`api_key`**: admin-managed API client keys (`id`, `name`, `description`,
  `key_hash` unique SHA-256 hash, `key_prefix`, timestamps and `archived`).
  The full secret is never stored.
- **`language`**: interface and object text languages (`en`, `nl`, `fr`).
- **`object_text`**: translated text per `classname`, `object_id`,
  `language_id`, `label`, `content`, timestamps. Unique per class, label and
  language.
- **`transaction`**, **`transaction_log`**: Skeleton transaction queue tables;
  `config/core.php` and bootstrap configure the transaction monitor.
- **`db_version`**: migration tracking.

### Translation labels and visibility

`object_text` supports labels `name` and `notes` on lookups, and `notes` and
`description` on `Sgraffito`, `Building` and `Actor`. The admin edits EN, NL
and FR values in one form section with a language switcher. Public fallback
order is current language, English, Dutch, French. Visibility flags are
stored as `tinyint(1)`:

- Building `address_visible`: default 1. When 0 the address, public name
  fallback, coordinates, map pin and map detail response are hidden.
- Notes `notes_visible`: default 0, hidden unless enabled.
- Description `description_visible`: default 1, hidden when disabled.

## 5. Models (`lib/model`)

All catalogue models use Skeleton object traits (`Model`, `Get`, `Save`,
`Delete`) and `Pager\Page` where lists are used. Models declare
`$object_text_fields` for translated labels. Key classes:

| Class | File | Notable behaviour |
|---|---|---|
| `Sgraffito` | `Sgraffito.php` | Display/public paths, public description and notes, extensive `search_ids()` across own columns, attached buildings and actors and all related object text, building and actor relation helpers |
| `Building` | `Building.php` | Display/public names, public address, type name and icon, `search_ids()`, attached sgraffiti helpers |
| `Actor` | `Actor.php` | Display name, role name, public text, `search_ids()`, linked sgraffiti helpers |
| `Object_Picture` | `Object/Picture.php` | Gallery link retrieval, `add_to_object()` cancels file expiration |
| `Building_Type` | `Building/Type.php` | Tabler icon options, sanitation and fallback |
| `Actor_Role`, `Actor_Functionality`, `Style`, `Theme`, `Sgraffito_Condition`, `Sgraffito_Placement`, `Application_Method` | matching directories | Translated lookup tables |
| `Province`, `Country`, `Language` | matching files | Location and language lookups; `Language::get_default()` reads the configured default |
| `User` | `User.php` | Password hashing and verification, API/console creation helper, password reset tokens and mail, email lookup |
| `Api_Key` | `Api/Key.php` | Admin-managed API keys: secret generation, SHA-256 hashing, active key lookup and validation |
| `Sgraffito\Building`, `Sgraffito\Actor` | helper classes | Link-table relations where applicable |

## 6. Shared helpers (`lib/base`)

| Helper | Purpose |
|---|---|
| `Bootstrap` | Loads Composer autoload, config, Skeleton database, migration, error, Twig, i18n, file and picture resize configuration, pagers |
| `Public_View` | Single gate for public visibility, translated text with fallbacks, building names and addresses, picture URLs, public taxonomy options, coordinates, slugify, id-from-slug, absolute site URLs, canonical redirects, navigation links, `is_public_picture()` |
| `Util` | Picture expiration cancellation, translated lookup name fallback, MIME detection, filename sanitizing, object sorting, lazy `Util_*` helper dispatch |
| `Util\Log` | Request, login, transaction, query, API and safe-URL logging helpers |
| `Validation` | Email, URL, date, datetime, required fields, latitude, longitude, phone, zipcode and VAT helpers |
| `Csrf` | Session CSRF token generation and `hash_equals` validation |
| `Geocoder` | Nominatim geocoding with User-Agent and timeout; applies coordinates to a building |
| `List_Filter` | Typed admin filters: select, multiselect joins, date ranges; validates POST values, backfills form values, opens filter panel when active, supports `only_used` options |
| `Iiif_Service` | IIIF URLs, info.json builder, sizes/tiles, region/size/rotation/quality/format parsing and upscaling rules |
| `Iiif_Image` | GD image open, EXIF orientation, crop, resize, mirror, rotate, grayscale/bitonal conversion and encoding |
| `Iiif_Presentation` | Manifest, collection, canvas, annotation page and annotation generation with language maps and visibility checks |
| `Catalogue_Export` | Shared CSV, XLS, JSON-LD and GeoJSON export helper for admin downloads and API exports |
| `Catalogue_Export_Response` | Shared OpenAPI response component for export documents |

## 7. Front application details

- **Visibility and privacy:** every public template and JSON endpoint uses
  `Public_View`. Archived objects are skipped in lists, detail pages, search
  and JSON output. Hidden building addresses are not exposed in names,
  coordinates, map data, map detail JSON or navigation links. Picture access
  is checked by `Public_View::is_public_picture()`.
- **Search:** `/search` supports type tabs (`sgraffito`, `building`, `actor`),
  free-text `q`, filters for style, theme, condition, placement, province,
  actor, building type, role, functionality and figurative/decorative kind,
  and sortable headers. Results use `Skeleton\Pager\Web\Pager` with sticky
  state disabled on the front, 20 per page, clean `page` parameter. AJAX
  requests with `X-Requested-With: XMLHttpRequest` return the
  `search/_results.twig` fragment as JSON; the page updates URL and scroll
  position. Search logic delegates to each model's `search_ids()`.
- **Map:** `/map` and `/map/full` load `/map/data` JSON, with buildings that
  have coordinates and public addresses only. Client filtering uses province,
  building type, style and text. `/map/building` returns one building with
  public address, picture, navigation links and its sgraffiti with actors.
  Leaflet uses MapLibre GL with a local Positron-derived style and falls back
  to OpenStreetMap raster tiles when WebGL is unavailable. Clustering is
  applied at low zoom. Building-type icons are configurable and drawn on pins
  and in the detail panel. Navigation links cover OpenStreetMap, Google Maps,
  Apple Maps and Waze.
- **SEO and metadata:** canonical URLs, unique titles and descriptions, Open
  Graph and Twitter metadata, JSON-LD (`WebSite`, `WebSite` search,
  `AboutPage`, `CollectionPage`, `VisualArtwork`, `Place`, `Person`),
  `/sitemap.xml`, language links, light/dark theme preference and deployment
  `robots.txt`.
- **Assets and theme:** Twig templates in `app/front/template`, base layout
  with self-hosted fonts and Tabler Icons, custom `base.css` and `map.css`,
  plain JavaScript in `app/front/media/javascript/base.js`, `map.js` and
  `map-style.js`, Leaflet/MapLibre assets in `app/front/media`. Bootstrap 5,
  jQuery, select2 and related packages come from Composer.
- **Language:** `po/en/front.po`, `po/nl/front.po`, `po/fr/front.po`;
  language detection via session, `?language=` query or browser
  `Accept-Language`, with configured fallback.

## 8. Admin application details

- **Authentication:** `/admin/login` accepts email and password via
  `User::authenticate()`. Only users with `admin = 1` may enter. Login rotates
  session id and CSRF token. `User` management is restricted to
  administrators. Password recovery requests generate a one-use hashed token
  valid for two hours and send a reset link by PHP `mail()`.
- **Forms and validation:** create/detail controllers validate mandatory
  fields, dates, coordinates, emails and uniqueness where needed. Failed
  fields receive inline `is-invalid` messages and the page shows one general
  warning. Forms can submit all EN/NL/FR text fields behind a language
  switcher.
- **CSRF:** `app/admin/event/Module.php` rejects POST requests without a valid
  token from `csrf_token` or `X-Csrf-Token`. `app/admin/event/Rewrite.php`
  injects a hidden field into every rendered `<form>`, so protection does not
  rely on JavaScript. `Csrf` validates with timing-safe comparison. Replay
  protection is disabled by Skeleton web defaults so repeat form submissions
  are not swallowed.
- **Pictures and galleries:** `Picture\Upload` stores an expiring file and
  returns `picture_id`; `Picture\Attach` links a file to an allowed object in
  `object_picture`; `Picture\Remove` deletes only the gallery link; main
  pictures are stored in `picture_id` on the object. Upload expiration is
  cancelled when a picture is kept (`Util::cancel_picture_expiration()`).
  Picture ids are file ids, and `Picture\Show` / public `Picture\Show` serve
  registered resize sizes only.
- **Links:** sgraffito detail pages can attach/detach buildings and actors;
  actor detail includes a "Link sgraffiti" modal with filters; modal removals
  and link updates redirect back to the detail page.
- **Taxonomy and provinces:** the lookup screens manage identifiers and
  translated names; building types also manage Tabler icons; province
  management edits NL/EN/FR names.
- **Coordinates:** building create/detail forms accept optional latitude and
  longitude, validate ranges and geocode an address through Nominatim when
  coordinates are empty. `util/bin/geocode` backfills existing buildings and
  pauses one second per request; `--overwrite` recalculates.
- **List UX:** all admin list tables use pager sorting, sticky search/filter
  state, `List_Filter` typed controls, select2 dropdowns and the archive
  delete confirmation modal. Hidden fields stay visible in the admin editing
  screens to logged-in users. Exports are downloads and always apply the
  public visibility rules, so hidden notes, descriptions, addresses,
  coordinates and hidden-address buildings are never included.
- **Assets and UI:** Tabler and Bootstrap assets in `app/admin/media`,
  `base.js` version query is bumped in `app/admin/template/_default/layout.base.twig`
  when browser cache must refresh. Theme light/dark preference is stored in
  `localStorage` and applies to admin and front.

## 9. IIIF application details

The IIIF app is covered in depth in `docs/iiif-app.md`. Summary:

- **Versions:** Image API 3.0 at level 2 and Presentation API 3.0 only. No
  version 2 endpoints, REST API, Content Search, Authorization Flow or
  Presentation 4.0.
- **Image server:** custom PHP GD service in `lib/base/Iiif/Image.php` and
  `app/iiif/module/Picture/*`, not Cantaloupe, IIP Image, libvips or Imagick.
  Supports `jpg`, `png`, `gif`, `webp`; not `tif`, `jp2` or `pdf`.
- **Image parameters:** full/square/pixel/percentage regions; max, width,
  height, percentage, exact and confined sizes; `^` upscaling rule; rotation
  and mirroring; default/color/gray/bitonal quality. `pct:` URL path colons
  are fixed in `handler.php` because PHP `parse_url()` fails on segments like
  `pct:70`.
- **Presentation:** manifests for public sgraffiti, buildings and actors,
  root and type collections, language maps for metadata, homepage and
  thumbnail links, canvases for main and gallery pictures. Canvas,
  AnnotationPage and Annotation ids are dereferenceable JSON documents.
- **Visibility:** follows `Public_View`; archived objects and non-public
  pictures return 404, hidden addresses and hidden text are omitted.
- **Headers and caching:** CORS headers, favicon `Link` header and
  `/iiif/favicon.ico`; derivative cache in `tmp/iiif/` keyed by picture id,
  mtime and request parameters.
- **Pagination:** Presentation API 3.0 has no collection paging; collections
  return all items in one document. Annotation collections and Content Search
  support paging in the spec but are not implemented; Presentation API 4.0
  release candidate adds `CollectionPage`.

## 10. Migrations

Migrations are plain classes in `migration/` with filename pattern
`YYYYMMDD_HHMMSS_description.php` and class
`Migration_YYYYMMDD_HHMMSS_Description`, managed by Skeleton migrate.

| Migration | Purpose |
|---|---|
| `20251002_171902_language` | Seed French and Dutch language rows |
| `20251017_170550_init` | Create core catalogue tables and seed countries, taxonomies and initial records |
| `20261223_150000_fix_seed_data_and_schema` | Correct enum typo, rename `lattitude` to `latitude`, remove duplicate style, fix seeded typos, seed English, missing townhouse type and Belgian provinces, add password reset columns |
| `20261223_160000_visibility_flags_and_description` | Add address/notes/description visibility columns to sgraffito, building and actor |
| `20261223_170000_picture_foreign_keys_to_file` | Retarget `picture_id` foreign keys from `picture.id` to `file.id` |
| `20261223_180000_sgraffito_name` | Add `name` column to sgraffito |
| `20261223_190000_test_data` | Seed realistic buildings, actors, sgraffiti, pictures and sample data |
| `20261224_120000_building_type_icon` | Add `building_type.icon` and default icons per type |

Picture seed assets live in `migration/assets/pictures/` with licenses and
sources in `CREDITS.md`. Applied migrations must not be edited; add a new
migration for schema or seed changes. Commands:

```sh
php util/bin/skeleton migrate:status
php util/bin/skeleton migrate:up
```

## 11. CLI and maintenance scripts

| Script | Purpose |
|---|---|
| `util/bin/skeleton` | Skeleton console commands, including migrations |
| `util/bin/user` | Create a user or reset an existing user's password from CLI, optionally promoting to admin |
| `util/bin/geocode` | Backfill building coordinates with Nominatim, one request per second, optional `--overwrite` |
| `util/bin/lint-templates` | Parse-check every admin Twig template with the app Twig configuration |
| `util/bin/iiif-cleanup` | Clean IIIF derivative cache by age, size or `--all`, with `--dry-run` support |
| `util/bin/complete-transactions` | Legacy maintenance helper that marks transaction id 1 as completed |

## 12. Translations

- Interface translations: `po/<language>/front.po` and
  `po/<language>/admin.po` for `en`, `nl` and `fr`.
- Email translations are configured in `Bootstrap.php` against
  `store/email` using the `email` translator. Keep all three languages in
  sync with new interface strings.
- Object text is stored in `object_text` as `label` values (`name`, `notes`,
  `description`) per classname, language and object id, with fallback
  `current -> en -> nl -> fr`.
- `Language` records come from the language migration and model helper
  `Language::get_default()` uses the application's `default_language`.

## 13. Configurations and secrets

- `config/core.php` defines application path, asset paths, tmp path and file
  path. It contains no credentials.
- `config/environment.php.dist` is the template for local environment config.
  It defines `environment`, `debug`, `sentry_dsn` and `database`.
- `config/environment.php` is git-ignored and contains the real database DSN
  and environment settings. Never commit it, copy its values into docs or
  expose it through the webroot. On shared hosting it is deployed out of
  band and must have `environment = production` and `debug = false`.
- Application configs in `app/{front,admin,iiif}/config/environment.php` set
  hostnames, base URI and, for IIIF, `detect_media = false`. Route files live
  next to them.
- `config/environment.php` credentials are not reproduced anywhere in this
  repository's documentation or tests. Keep any new secret (mail credentials,
  Sentry DSN) in environment config or hosting secrets, never in docs,
  templates, migration seed data or git. API client keys are managed in the
  admin interface at `/admin/api/key`; only their SHA-256 hash and display
  prefix are stored in `api_key`, and the full secret is shown once.
- `store/` and `tmp/` are runtime directories and must not be committed or
  synced from a developer machine. `app/front/media/doc/robots.txt` is
  git-ignored and deployment-specific.
- Composer packages are installed into `lib/external/packages/` via
  `vendor-dir`; that directory is ignored and regenerated by
  `composer install`.

## 14. Security and privacy

- **Session and login:** login rotates session id and token; admin requires
  `admin = 1`; logout destroys the session. Password reset tokens are stored
  as password hashes, expire after two hours and are single-use.
- **CSRF:** all admin POSTs require a valid CSRF token; forms receive a
  server-injected hidden token and AJAX/Dropzone send `X-Csrf-Token`.
- **SQL and input:** models/pagers use parameterized queries; module inputs
  are cast to ints or validated against fixed choices before joining SQL or
  paths. Picture sizes are checked against an allowlist.
- **Privacy flags:** hidden addresses never leak through building display
  names, map coordinates, JSON endpoints or structured data. Hidden notes and
  described text obey their flags. Archived records are excluded from all
  public and admin lists and from every detail route.
- **File store:** `store/` and `tmp/` are not directly reachable; `handler.php`
  routes requests through the framework. Public pictures are only served for
  attached, non-archived objects. IIIF uses the same `Public_View` check.
- **Headers and output:** Twig escapes output; JSON endpoints encode explicit
  public fields; CORS is restricted to explicit GET/HEAD/OPTIONS for IIIF;
  `.htaccess` routes web requests to the handler and keeps documentation
  outside the app if present.
- **Operational:** HTTPS is required for production reset links; verify SPF
  and DKIM for `no-reply@sgraffitobelgium.be`; keep `debug` false in
  production; do not leak the git-ignored database configuration.

## 15. Frontend assets and templates

- Front templates live in `app/front/template` with `_default` layout,
  macros, pager and modal partials, plus page templates under `sgraffito/`,
  `building/`, `actor/`, `map/`, `search/` and static pages. Admin templates
  mirror the module hierarchy under `app/admin/template`.
- Shared Twig helpers/macros cover page layout, theme switches, language
  switch, select2/pager headers, gallery and modal building. Templates use
  indirect translation (`|trans`) and public URL helpers.
- CSS and JS are static files in `app/<app>/media`; Composer asset packages
  provide Bootstrap, Tabler Core, select2, Dropzone, jQuery and confirm modal.
  Front map libraries and custom map style are local files. Bump the version
  query on `base.js` or `base.css` in the relevant layout when a browser must
  fetch a refreshed copy immediately.
- Picture resize configurations are registered in `lib/base/Bootstrap.php`:
  `1200x1200`, `800x800`, `320x320`, `160x160`, `88x88`, `50x50`, `25x25`.
  Front `Picture\Show` and admin `Picture\Show` accept only those names.

## 16. Testing and verification

- PHPUnit tests live in `tests/`:
  - `CsrfTest.php` tests token creation and validation.
  - `PublicViewTest.php` tests visibility rules, address privacy, names,
    coordinates, slug helpers and navigation links.
  - `ListFilterTest.php` tests select, choices, multiselect and date range
    filter behaviour.
  - `ValidationTest.php` tests required fields, email, dates and coordinates.
  - `IiifServiceTest.php` tests IIIF URL builders, info.json, parsing of
    regions, sizes, rotations, qualities and formats, upscaling with `^`, and
    language maps.
- Run tests:

```sh
php lib/external/packages/bin/phpunit
```

or with a standalone phar:

```sh
php /path/to/phpunit.phar
```

- `tests/bootstrap.php` loads Composer autoload, project helpers and model
  classes for tests. Database-backed integration tests are not yet present;
  migrations, model CRUD and live rendering are verified manually with
  targeted CLI/HTTP checks.
- Template/check commands:

```sh
php util/bin/lint-templates
php -l path/to/file.php
node --check app/front/media/javascript/<file>.js
```

- IIIF live checks and the two official validators (Image API and Presentation
  API) are documented in `docs/iiif-app.md`. The Image API validator must use
  its own 1000x1000 test image; all 31 level 2 checks pass with it, and the
  Presentation validator accepts the root collection and manifests.
- Admin export downloads and the OpenAPI endpoints are documented in
  `docs/export-and-api.md`. `Catalogue_Export` was checked for CSV, XLS,
  JSON-LD and GeoJSON output, including omission of hidden notes,
  descriptions, addresses and coordinates in admin and API exports;
  `/api`, `/api/openapi.json`, `/api/export/jsonld` and
  `/api/export/geojson` were checked live, including API key rejection and
  acceptance with a temporary admin-managed key.

## 17. Deployment

Production runs on shared hosting at `ssh.ethera.be` under
`/web/roanbuysse/buysse.io/sgraffitobelgium`, served at
`https://sgraffitobelgium.buysse.io`.

1. Sync application code: `app/`, `lib/base/`, `lib/model/`, `migration/`,
   `config/` (excluding the local secret `config/environment.php` unless
   updating it intentionally), `composer.json`, `composer.lock`,
   `util/bin/`, `handler.php`, `phpunit.xml`, `docs/` and `README.md`.
   Never sync `tmp/` or `store/`.
2. Run `composer install` locally or on the server if dependencies changed,
   then sync `lib/external/packages/` when deploying built assets.
3. Run pending migrations with `php util/bin/skeleton migrate:up`.
4. Clear Twig cache with `rm -rf tmp/twig/*`.
5. Ensure `config/environment.php` on production has `environment =
   production`, `debug = false` and its real database DSN set out of band.
6. Reset the initial seeded admin account password after first deployment
   with `php util/bin/user <email> <strong-password> admin`.
7. Verify mail sending for `no-reply@sgraffitobelgium.be` and HTTPS
   enforcement for reset links.

The local webroot `.htaccess` sends everything except `documentation/` to
`handler.php`; keep it intact so `store/` and `tmp/` are not web-readable.
`DEPLOY.md` contains the original step-by-step deployment notes.

## 18. Known limitations and future work

- **IIIF:** only Image API 3.0 level 2 and Presentation API 3.0 are
  implemented. There are no v2 endpoints, REST API, Content Search,
  Authorization Flow, Presentation 4.0, collection pagination, JP2/PDF/TIFF
  output, external image server (Cantaloupe/IIP/vips), optional canonical
  header or profile Link header. Optional level 3 validator checks report
  those gaps; level 2 passes fully.
- **Database tests and automation:** database-backed integration tests are
  still missing, as is automated deployment; `spec/spec-process-remaining-work.md`
  tracks remaining process items such as production password reset and
  deployment automation.
- **Migrations and seed data:** seed/test data migrations are part of the
  migration history; real production content is maintained through the admin.
  Corrections must be new migrations, never edits to applied ones.
- **Pager/UI test coverage:** front and admin interactions are mostly manually
  verified; unit tests currently cover shared helpers and validator logic.
- **Mail:** password recovery depends on the shared host's PHP `mail()` and
  sender SPF/DKIM configuration; if mail delivery is unavailable, reset links
  need an alternative transport.
- **API starter:** the OpenAPI application currently exposes only JSON-LD and
  GeoJSON exports. OAI-PMH, per-resource endpoints and further API formats are
  not implemented yet. The starter API remains open while no active API keys
  are configured in the admin interface.

## 19. Documentation index

- `README.md`: project overview, quick start, routes, layout and links.
- `docs/full-project.md`: this complete reference.
- `docs/public-front.md`: public front routes, search, map, SEO and theme.
- `docs/admin-galleries-visibility-search.md`: editorial admin workflows.
- `docs/iiif-app.md`: IIIF endpoints, implementation, validation and limits.
- `docs/export-and-api.md`: admin export module, OpenAPI application, export
  formats and API keys.
- `DEPLOY.md`: shared-hosting deployment steps and production checklist.
- `spec/spec-design-admin-galleries-visibility-search.md`: detailed visibility,
  gallery, search, validation and archive requirements.
- `spec/spec-process-remaining-work.md`: remaining-work backlog and historical
  process notes.
