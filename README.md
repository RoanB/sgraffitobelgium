# Sgraffito Belgium

Sgraffito Belgium is a public catalogue of sgraffiti in Belgium. It records
individual sgraffiti, the buildings where they are located and the actors
connected to them, such as makers, architects, clients, contractors and
decorators. The catalogue is maintained in a private admin application and has
a public read-only front application with search, detail pages and a map.

## Features

- Public catalogue with separate views for sgraffiti, buildings and actors.
- Free-text search and filters by province, building type, style, theme,
  condition, placement and actor. Filters and pagination work with AJAX and
  still fall back to normal GET requests without JavaScript.
- Detail pages with galleries, descriptions, structured metadata and
  navigation links for public addresses (OpenStreetMap, Google Maps, Apple
  Maps and Waze).
- Interactive map with a customised OpenFreeMap Positron vector style rendered
  by MapLibre GL through Leaflet. Nearby pins cluster at low zoom and the detail
  panel shows one sgraffito at a time with previous/next controls.
- Visibility flags per record: addresses, notes and descriptions can be hidden
  from the public front. A hidden building address is also excluded from the
  map and its coordinates are not exposed. The admin building list has an
  address-visibility filter and marks records whose address is hidden.
- Automatic light and dark themes in both front and admin, with an explicit
  automatic, light or dark choice stored in the browser. The map has a matching
  dark vector style.
- English, Dutch and French interface translations in `po/`.
- Admin application for managing records, taxonomies, galleries, pictures,
  translations and visibility.
- Clean public routes with slugs, canonical URLs, Open Graph/Twitter metadata,
  JSON-LD structured data and an XML sitemap.
- IIIF Image API 3 (level 2) and Presentation API 3 manifests, collections
  and dereferenceable canvases and annotations under `/iiif`, with
  language-mapped metadata, a PHP GD image server, CORS, a favicon endpoint
  and the same visibility rules as the public front. See
  [docs/iiif-app.md](docs/iiif-app.md).
- Admin export module under `/admin/export` for CSV, Excel (XLS), GeoJSON and
  JSON-LD downloads. See [docs/export-and-api.md](docs/export-and-api.md).
- Public OpenAPI 3 application under `/api` with Swagger UI, admin-managed
  API keys and starter JSON-LD and GeoJSON export endpoints. See
  [docs/export-and-api.md](docs/export-and-api.md).

## Requirements

- PHP 8 with the `mysqli` extension and normal Skeleton requirements.
- PHP GD extension for IIIF image requests; the optional `exif` extension
  applies JPEG orientation.
- MySQL or MariaDB.
- Composer for installing framework and frontend packages.
- Optional: Node.js only for checking or testing the small plain-JavaScript
  files during development.

## Installation

```sh
composer install
cp config/environment.php.dist config/environment.php
```

Edit `config/environment.php` with the database DSN and environment settings.
The file contains credentials and is git-ignored.

Create or update an admin user:

```sh
php util/bin/user <email> <password> admin
```

Run migrations and check their status:

```sh
php util/bin/skeleton migrate:status
php util/bin/skeleton migrate:up
```

Clear the Twig cache after template changes:

```sh
rm -rf tmp/twig/*
```

## Applications and routes

| Application | URL | Purpose |
|---|---|---|
| Front | `/` | Public catalogue |
| Front | `/search` | Catalogue with type tabs and filters |
| Front | `/building/<id>-<slug>` | Public building page |
| Front | `/sgraffito/<id>-<slug>` | Public sgraffito page |
| Front | `/actor/<id>-<slug>` | Public actor page |
| Front | `/map` | Map with page layout and filters |
| Front | `/map/full` | Fullscreen map |
| Front | `/about`, `/privacy`, `/contact` | Static information pages |
| Front | `/sitemap.xml` | XML sitemap |
| IIIF | `/iiif/` | IIIF Image API 3 (level 2) and Presentation API 3 endpoints |
| IIIF | `/iiif/collection/all` | Root IIIF collection |
| IIIF | `/iiif/picture/<id>/info.json` | IIIF image information |
| API | `/api` | Swagger UI for the OpenAPI 3 export API |
| API | `/api/openapi.json` | Generated OpenAPI specification |
| API | `/api/export/jsonld` | Public JSON-LD export |
| API | `/api/export/geojson` | Public GeoJSON export |
| Admin | `/admin` | Editorial management (login required) |
| Admin | `/admin/export` | CSV, XLS, GeoJSON and JSON-LD exports |

Old detail routes such as `/building/detail?id=5` remain accepted and redirect
permanently to the canonical `id-slug` route.

The public site also serves a deployment-specific `robots.txt` from
`app/front/media/doc/robots.txt`. That file is intentionally git-ignored so
each environment can decide whether it should be indexed.

## IIIF server

The IIIF application in `app/iiif` exposes the public catalogue to IIIF
viewers and harvesting clients. It implements IIIF Image API 3.0 at level 2
with a PHP GD image server, and IIIF Presentation API 3.0 with manifests for
sgraffiti, buildings and actors, type collections, a root collection and
dereferenceable canvas and annotation documents. Image responses support
regions, sizes, the `^` upscaling rule, rotation, mirroring, grayscale and
bitonal quality, and JPEG, PNG, GIF and WebP formats.

The application uses the same visibility rules as the public front: archived
records and non-public pictures return 404, hidden addresses are omitted from
building manifests, and hidden notes or descriptions are not exposed. All IIIF
responses carry CORS and favicon `Link` headers. Image derivatives are cached
under `tmp/iiif/`.

Because that cache is generated on demand, it can be cleaned safely with
`php util/bin/iiif-cleanup`; see `docs/iiif-app.md` for the supported options.

The Image API validator passes all 31 level 2 checks when its official test
image is used; the Presentation API validator accepts the collection and
manifests for version 3.0. Pagination, version 2 endpoints, Content Search
and optional formats such as JP2, PDF and TIFF are not implemented. Full
endpoint and implementation details are in [docs/iiif-app.md](docs/iiif-app.md).

## Project layout

| Path | Contents |
|---|---|
| `app/front/module/` | Public controllers |
| `app/front/template/` | Public Twig templates |
| `app/front/media/` | Public CSS, JavaScript, fonts and images |
| `app/admin/module/` | Admin controllers |
| `app/admin/template/` | Admin Twig templates |
| `app/iiif/module/` | IIIF controllers for manifests, collections, canvases, annotations and images |
| `app/api/` | OpenAPI 3 export application with Swagger UI and export endpoints |
| `lib/model/` | Skeleton models for sgraffiti, buildings, actors and taxonomy |
| `lib/base/` | Shared helpers such as `Public_View`, validation, utilities and the IIIF service, image and presentation classes |
| `lib/base/Iiif/` | IIIF URL, parameter parsing, GD image processing and presentation helpers |
| `lib/base/Catalogue/` | Shared catalogue export and export response components |
| `migration/` | Versioned database migrations and migration assets |
| `po/` | Dutch, English and French translations for front and admin |
| `tests/` | PHPUnit unit tests |
| `docs/` | More detailed front, admin, IIIF and full-project documentation |
| `store/` | Runtime file store (git-ignored) |
| `tmp/` | Runtime caches and logs (git-ignored) |

## Frontend assets

Composer installs Bootstrap, select2, Dropzone, jQuery and Tabler Core through
asset-packagist into `lib/external/packages`. Other assets are served directly
from `app/front/media`:

- Leaflet (`leaflet.js`, `leaflet.css`)
- MapLibre GL (`maplibre-gl.js`, `maplibre-gl.css`) and the Leaflet plugin
  (`leaflet-maplibre-gl.js`)
- Tabler Icons font and stylesheet
- The custom heritage theme (`base.css`, `map.css`)
- The local OpenFreeMap-related map style (`map-style.js`)

When changing `base.js`, bump the asset version query string in the layout
templates so browsers pick up the change.

## Testing and checks

Run the PHPUnit suite:

```sh
php lib/external/packages/bin/phpunit
```

`tests/IiifServiceTest.php` covers IIIF URL building, `info.json` data,
region and size parsing, upscaling rules and language maps without a
database. The live IIIF endpoints can be checked with the
commands in [docs/iiif-app.md](docs/iiif-app.md), including the official
Image API and Presentation API validators.

Check template and PHP syntax when changing templates or models:

```sh
php util/bin/lint-templates
php -l path/to/file.php
node --check app/front/media/javascript/map.js
```

## Deployment

Production runs on shared hosting over SFTP. Sync the application, library,
migration and documentation files, never `tmp/` or `store/`, run pending
migrations and clear `tmp/twig/*` after template changes. See
[DEPLOY.md](DEPLOY.md) and the detailed docs in `docs/`.

## Documentation

- [docs/full-project.md](docs/full-project.md): complete project reference.
- [docs/public-front.md](docs/public-front.md): public front behaviour.
- [docs/admin-galleries-visibility-search.md](docs/admin-galleries-visibility-search.md):
  admin workflows.
- [docs/iiif-app.md](docs/iiif-app.md): IIIF endpoints, implementation and
  validators.
- [docs/export-and-api.md](docs/export-and-api.md): admin export module,
  OpenAPI application and API keys.
- [docs/metadata-model.md](docs/metadata-model.md): visual object model,
  publication routes and standards mapping.
- [DEPLOY.md](DEPLOY.md): deployment guide.

No credentials or secret values are stored in documentation. Local database
and environment configuration belongs in the git-ignored
`config/environment.php`, based on `config/environment.php.dist`.

## Contacts and credits

- **Collection and editorial records:** `fe.buysse@outlook.be`
- **Technical side of the website:** `roan@buysse.io`
- **Source code:** <https://github.com/RoanB/sgraffitobelgium>

The project uses open source software including Skeleton, Bootstrap, Leaflet,
MapLibre GL, Tabler Icons and OpenFreeMap. Map data comes from OpenMapTiles and
OpenStreetMap contributors.

## License

MIT. See `LICENSE`.
