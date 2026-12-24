# Admin export module and OpenAPI application

This document describes two additions:

- The admin export module at `/admin/export`.
- The public OpenAPI application at `/api`.

## Shared export helper

`Catalogue_Export` in `lib/base/Catalogue/Export.php` builds all exports and
is shared by the admin module and the API endpoints. It never exports
archived records (`archived IS NULL` only). Every export, including admin
downloads, applies the same public visibility rules as the public front and
IIIF: hidden notes and descriptions are blank, hidden building addresses and
their coordinates are blank, hidden-address buildings are omitted from
sgraffito links, and answers that would reveal hidden content are never
exported.

Supported datasets:

- `sgraffito`
- `building`
- `actor`
- `all`, for JSON-LD and GeoJSON only; GeoJSON covers sgraffito and
  building features

Supported formats:

- `csv`
- `xls` (legacy Excel BIFF8 workbook through PhpSpreadsheet)
- `jsonld`
- `geojson` for buildings and sgraffiti, not actors

The visibility flags `notes_visible`, `description_visible` and
`address_visible` are respected in CSV, XLS, JSON-LD, GeoJSON, admin
downloads and API responses. Content is included only when its flag allows
sharing it.

### Tabular data

CSV and XLS use the same deterministic headers per dataset.

- Sgraffito columns include ID, name, URL, figurative/decorative value, style,
  theme, application method, placement, condition, picture ID, linked building
  IDs and names, linked actor IDs and names, EN/NL/FR description and notes,
  visibility flags, creation and update timestamps.
- Building columns include ID, name, URL, build year, address components,
  province, country, building type and icon, latitude, longitude, picture ID,
  address and text visibility flags, EN/NL/FR description and notes, and
  timestamps.
- Actor columns include ID, first name, last name, name, URL, role,
  functionality, style, birth and death dates, picture ID, EN/NL/FR
  description and notes, visibility flags and timestamps.

### JSON-LD

JSON-LD is generated as a document with an inline context and `@graph` array.
Each resource has an `@id` pointing to its public catalogue URL and an `@type`
of `Sgraffito`, `Building` or `Actor`. The export is generated from the same
rows as CSV/XLS, with flat field names.

### GeoJSON

GeoJSON is a `FeatureCollection`. Building features use the building
coordinates. Sgraffito features use the coordinates of the first linked
building with coordinates. All exports skip buildings whose address is not
public and coordinate-less records. GeoJSON is not available for the actor
dataset.

## Admin export module

The admin page is available at `/admin/export` and has an **Export** entry in
the **Technical** dropdown. The Technical dropdown is always the last item in
the admin main menu; it also contains **API keys** for administrators. The
page shows a table of datasets with download buttons for CSV, Excel (XLS),
GeoJSON and JSON-LD. GeoJSON is shown as not available for actors. Admin
downloads apply public visibility rules and do not include hidden notes,
descriptions, addresses, coordinates or hidden-address buildings.

Downloads use the same route with `dataset` and `format` query parameters, for
example:

```text
/admin/export?dataset=sgraffito&format=csv
/admin/export?dataset=building&format=xls
/admin/export?dataset=building&format=geojson
/admin/export?dataset=actor&format=jsonld
```

The module requires the normal admin login. Responses are sent as file
attachments with appropriate Content-Type headers. Hidden content is never
included, even when the download is requested by an administrator.

## OpenAPI application

The `app/api` application uses `tigron/skeleton-application-api` and exposes
the public catalogue as an OpenAPI 3 API. It is mounted under `/api` on the
main hostname.

| URL | Purpose |
|---|---|
| `/api` | Swagger UI |
| `/api/openapi.json` | Generated OpenAPI specification |
| `/api/export/jsonld` | Public catalogue export as JSON-LD |
| `/api/export/geojson` | Public catalogue export as GeoJSON |

JSON-LD accepts datasets `all`, `sgraffito`, `building` and `actor`. GeoJSON
accepts `all`, `sgraffito` and `building`; requesting GeoJSON for `actor`
returns 400. The default is `all`.

Examples:

```sh
curl https://sgraffitobelgium.buysse.io/api/export/jsonld
curl 'https://sgraffitobelgium.buysse.io/api/export/jsonld?dataset=building'
curl https://sgraffitobelgium.buysse.io/api/export/geojson
curl 'https://sgraffitobelgium.buysse.io/api/export/geojson?dataset=building'
```

JSON-LD is served as `application/ld+json` and GeoJSON as
`application/geo+json`. Both endpoints use the same public visibility rules
as admin exports, including the notes, description and address flags.

### API keys

API keys are managed in the admin interface at `/admin/api/key`. The
**API keys** entry is in the **Technical** dropdown and is visible to
administrators only. Each key belongs to one client application and has a
name, an optional description, a short display prefix and a generated secret.

Create a key with **Add API key**. The full secret is shown once immediately
after creation or regeneration, with a selectable read-only field. Only its
SHA-256 hash and a short prefix are stored in the `api_key` table, so a lost
secret must be regenerated; the previous secret stops working immediately.
Keys can be edited, regenerated or archived from the detail page. Archived
keys are excluded from authentication.

Clients pass the key in the `X-Api-Key` header or as the `api_key` query
parameter. When no active keys exist the starter API remains open; once at
least one key exists, a matching key is required and missing or invalid
requests receive HTTP 401 with an `Unauthorized` response. The key value is
never stored in plaintext, committed in this repository or reproduced in
documentation.

The admin key pages require an administrator login and all POST requests use
the normal admin CSRF token. The migration `20261224_140000_api_keys.php`
creates the `api_key` table.

The OpenAPI specification includes the `api_key` security scheme on both
export paths and documents the optional `dataset` parameter and the 200, 400
and 401 responses.

## Dependencies

`composer.json` requires:

- `tigron/skeleton-application-api` for the OpenAPI application.
- `phpoffice/phpspreadsheet` for real `.xls` workbooks.

Run `composer install` after pulling so `lib/external/packages` contains both
packages and `composer.lock` matches.

## Verification

The export helper and live endpoints were checked with:

```sh
php -l lib/base/Catalogue/Export.php app/api/endpoint/Export.php
php util/bin/lint-templates
curl https://sgraffitobelgium.buysse.io/api/openapi.json
curl https://sgraffitobelgium.buysse.io/api/export/jsonld
curl https://sgraffitobelgium.buysse.io/api/export/geojson
curl -H 'X-Api-Key: <admin-generated-key>' https://sgraffitobelgium.buysse.io/api/export/jsonld
```

API keys were checked by creating a temporary key in the admin-managed
`api_key` table, confirming the API rejected missing and invalid keys with
401 and accepted the key through both `X-Api-Key` and `api_key`, then
archiving the temporary key. Export visibility was checked across CSV, XLS,
JSON-LD, GeoJSON, admin downloads and API responses so hidden notes,
descriptions, addresses and coordinates are omitted.
