# Admin export module and OpenAPI application

This document describes two additions:

- The admin export module at `/admin/export`.
- The public OpenAPI application at `/api`.

## Shared export helper

`Catalogue_Export` in `lib/base/Catalogue/Export.php` builds all exports and
is shared by the admin module and the API endpoints. It never exports
archived records (`archived IS NULL` only).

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

Admin exports include hidden fields such as hidden addresses and notes.
Public exports used by the API apply the same visibility rules as the public
front and IIIF: hidden addresses, coordinates, descriptions, notes and hidden
buildings attached to a sgraffito are omitted.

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
building with coordinates. Public exports skip buildings whose address is not
public and coordinate-less records. GeoJSON is not available for the actor
dataset.

## Admin export module

The admin page is available at `/admin/export` and has an **Export** entry in
the main admin menu. It shows a table of datasets with download buttons for
CSV, Excel (XLS), GeoJSON and JSON-LD. GeoJSON is shown as not available for
actors.

Downloads use the same route with `dataset` and `format` query parameters, for
example:

```text
/admin/export?dataset=sgraffito&format=csv
/admin/export?dataset=building&format=xls
/admin/export?dataset=building&format=geojson
/admin/export?dataset=actor&format=jsonld
```

The module requires the normal admin login. Responses are sent as file
attachments with appropriate Content-Type headers.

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
`application/geo+json`. The endpoints use the public visibility rules.

### API keys

API keys are configured per client application in the application config
(`app/api/config/environment.php`, or the root git-ignored
`config/environment.php`). Each key has a name and description:

```php
'api_keys' => [
    'the-client-secret-key' => [
        'name' => 'Example application',
        'description' => 'What this client uses the API for',
    ],
],
```

A list form with `key`, `name` and `description` fields is also accepted.
Clients pass the key in the `X-Api-Key` header or as the `api_key` query
parameter. When no keys are configured the starter API remains open; once at
least one key is configured, a matching key is required and invalid requests
receive HTTP 401 with an `Unauthorized` response. The key value and metadata
are never committed in this repository.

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
curl -H 'X-Api-Key: <configured-key>' https://sgraffitobelgium.buysse.io/api/export/jsonld
```
