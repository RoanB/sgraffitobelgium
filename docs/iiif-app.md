# IIIF application

The `app/iiif` application publishes the public catalogue through the IIIF
Image API and Presentation API. It is a separate Skeleton application on the
main hostname under `/iiif`, next to the public front (`/`) and the admin
(`/admin`). It has no templates, no login and no database tables of its own.

## What was implemented

The new application consists of:

| Path | Purpose |
|---|---|
| `app/iiif/config/environment.php` | Mounts the application on the main hostname at `/iiif` and disables static media detection |
| `app/iiif/config/routes.php` | Routes for manifests, collections, canvases, annotations, images and favicon |
| `app/iiif/event/Module.php` | Adds CORS headers, the favicon `Link` header and answers `OPTIONS` preflight requests |
| `app/iiif/module/Base.php` | Shared JSON and JSON-LD response helpers for IIIF modules |
| `app/iiif/module/Picture/Info.php` | Serves the Image API `info.json` document |
| `app/iiif/module/Picture/Image.php` | Serves image transformations and caches derivatives |
| `app/iiif/module/Picture/Redirect.php` | Redirects `/picture/<id>` to its `info.json` with 303 |
| `app/iiif/module/Sgraffito/Manifest.php` | Serves sgraffito manifests |
| `app/iiif/module/Building/Manifest.php` | Serves building manifests |
| `app/iiif/module/Actor/Manifest.php` | Serves actor manifests |
| `app/iiif/module/Collection/Show.php` | Serves the root and type collections |
| `app/iiif/module/Canvas/Show.php` | Serves dereferenceable Canvas documents |
| `app/iiif/module/Canvas/Page.php` | Serves dereferenceable AnnotationPage documents |
| `app/iiif/module/Canvas/Annotation.php` | Serves dereferenceable Annotation documents |
| `app/iiif/module/Favicon.php` | Serves the public site favicon under `/iiif/favicon.ico` |
| `lib/base/Iiif/Service.php` | URL builders, `info.json` builder and Image API parameter parsing |
| `lib/base/Iiif/Image.php` | GD image loading, EXIF orientation, cropping, resizing, rotation and encoding |
| `lib/base/Iiif/Presentation.php` | Manifest, collection, canvas and annotation builders |
| `tests/IiifServiceTest.php` | Unit tests for parameter parsing, URLs and language maps |

Two existing files changed:

- `lib/base/Public/View.php` gained `Public_View::is_public_picture()`. The
  public `Picture\Show` route in `app/front/module/Picture/Show.php` now uses
  the same helper as the IIIF image service, so both enforce the same rule.
- `handler.php` encodes a colon in the request path when PHP `parse_url()`
  would fail on it. This is needed for Image API size values such as
  `pct:70`.

The application uses PHP GD as its image server. It does not use Cantaloupe,
IIP Image, libvips or Imagick, and it does not require new Composer packages
or database migrations.

## Versions and API coverage

- **IIIF Image API 3.0**, advertised as `level2` with `type: ImageService3`,
  `protocol: http://iiif.io/api/image` and context
  `http://iiif.io/api/image/3/context.json`.
- **IIIF Presentation API 3.0**, with context
  `http://iiif.io/api/presentation/3/context.json`.

Omeka S exposes its resources through a JSON-LD REST API at `/api`, and its
IIIF support comes from modules: the Omeka Team's IIIF Presentation module
serves Presentation API v2 and v3 manifests, while the Daniel Berthereau
IIIF Server and Image Server modules generate presentation manifests and
collections and serve Image API v2/v3 level 2, optionally using an external
image server such as Cantaloupe. This application is the Skeleton equivalent
of those IIIF modules: one `iiif` app provides both the image service and the
presentation endpoints for the catalogue.

Version 2.x endpoints, a REST API, Content Search, Authorization Flow and
Presentation API 4.0 are not implemented.

## Endpoints

All URLs are below `https://sgraffitobelgium.buysse.io/iiif`.

| Endpoint | Purpose |
|---|---|
| `/collection/all` | Root Collection linking to the three type collections |
| `/collection/sgraffito` | Collection of all public sgraffito manifests |
| `/collection/building` | Collection of all public building manifests |
| `/collection/actor` | Collection of all public actor manifests |
| `/collection` | Same as `/collection/all` |
| `/sgraffito/<id>/manifest` | Presentation API 3 manifest for a sgraffito |
| `/building/<id>/manifest` | Presentation API 3 manifest for a building |
| `/actor/<id>/manifest` | Presentation API 3 manifest for an actor |
| `<type>/<id>/canvas/<picture>` | Dereferenceable Canvas document |
| `<type>/<id>/canvas/<picture>/page` | Dereferenceable AnnotationPage document |
| `<type>/<id>/canvas/<picture>/page/annotation` | Dereferenceable Annotation document |
| `/picture/<id>` | Redirects (303) to the `info.json` document |
| `/picture/<id>/info.json` | Image API 3 image information document |
| `/picture/<id>/<region>/<size>/<rotation>/<quality>.<format>` | Image API 3 image request |
| `/favicon.ico` | Public site favicon for the IIIF application path |

Here `<type>` is `sgraffito`, `building` or `actor`, and `<picture>` is the
picture id that appears in the manifest canvas.

Public examples:

```sh
# Manifest and collection documents
curl https://sgraffitobelgium.buysse.io/iiif/collection/all
curl https://sgraffitobelgium.buysse.io/iiif/sgraffito/4/manifest
curl https://sgraffitobelgium.buysse.io/iiif/sgraffito/35/manifest
curl https://sgraffitobelgium.buysse.io/iiif/building/25/manifest
curl https://sgraffitobelgium.buysse.io/iiif/building/5/manifest
curl https://sgraffitobelgium.buysse.io/iiif/actor/2/manifest

# Dereferenceable manifest parts
curl https://sgraffitobelgium.buysse.io/iiif/sgraffito/4/canvas/32
curl https://sgraffitobelgium.buysse.io/iiif/sgraffito/4/canvas/32/page
curl https://sgraffitobelgium.buysse.io/iiif/sgraffito/4/canvas/32/page/annotation

# Image service
curl https://sgraffitobelgium.buysse.io/iiif/picture/32/info.json
curl https://sgraffitobelgium.buysse.io/iiif/picture/32/full/max/0/default.jpg
curl 'https://sgraffitobelgium.buysse.io/iiif/picture/32/full/!320,320/0/default.jpg'
curl 'https://sgraffitobelgium.buysse.io/iiif/picture/32/full/320,/90/gray.png'
```

## Image API details

The image service implements Image API 3.0 level 2:

- Regions: `full`, `square`, `x,y,w,h` and `pct:x,y,w,h`.
- Sizes: `max`, `w,`, `,h`, `pct:n`, `w,h` and confined `!w,h`.
- Rotation: `0` to `359` degrees and mirroring with the `!` prefix.
- Quality: `default`, `color`, `gray` and `bitonal`.
- Formats: `jpg` and `png`, plus `gif` and `webp` when GD supports them.
- `info.json` advertises `sizes`, `tiles`, `extraQualities`, `extraFormats` and
  the optional `mirroring`, `rotationArbitrary` and `sizeUpscaling` features.

Image API 3.0 requires the `^` prefix to upscale. Requests that would produce
an image larger than the extracted region return 400 without `^`; with `^`
the requested upscaled size is returned. Confined `!w,h` requests without `^`
do not upscale and return the region at its full size.

JPEG files are oriented using their EXIF orientation before dimensions are
read and before cropping. This keeps the served image dimensions and pixels
consistent with the public front's thumbnails.

### Image path parsing

PHP's `parse_url()` returns false for a path segment containing a colon
followed by digits, such as `pct:70`. The Skeleton HTTP handler uses
`parse_url()` on `REQUEST_URI`, so `handler.php` percent-encodes that colon
when parsing would fail, and `Picture\Image` decodes its path parameters again
with `rawurldecode()`. Both `pct:70` and `pct%3A70` work.

### Caching and headers

Generated derivatives are cached in `tmp/iiif/` under a SHA-1 key based on the
picture id, source modification time, region, size, rotation, quality and
format. Image responses carry `Cache-Control: public, max-age=86400`. All IIIF
responses are CORS-enabled and include:

```http
Link: <https://sgraffitobelgium.buysse.io/favicon.ico>; rel="icon"; type="image/x-icon"
```

The IIIF application also serves `/iiif/favicon.ico` from the public front's
favicon file.

### Cache cleanup

There is no automatic cleanup, so the derivative cache grows as viewers request
more combinations. `util/bin/iiif-cleanup` removes cached derivatives only;
originals stay in `store/file/`.

```sh
# Remove derivatives older than seven days (default)
php util/bin/iiif-cleanup

# Change the age threshold
php util/bin/iiif-cleanup --older-than=30d

# Remove every derivative
php util/bin/iiif-cleanup --all

# Trim oldest files until the cache is smaller than 512 MB
php util/bin/iiif-cleanup --max-size=512M

# Preview without deleting
php util/bin/iiif-cleanup --all --dry-run
```

A weekly cron entry is enough for most installations:

```cron
0 3 * * 1 php /web/roanbuysse/buysse.io/sgraffitobelgium/util/bin/iiif-cleanup --older-than=7d
```

## Presentation API details

Manifests are generated for public, non-archived sgraffiti, buildings and
actors. A manifest contains:

- `id`, `type`, `label` and language-mapped metadata.
- A `homepage` link to the object's public detail page.
- A `thumbnail` reference to the first picture.
- One `Canvas` per picture, with the main picture first and gallery pictures
  after it, without duplicate pictures.
- A painting `Annotation` with an `Image` body and an `ImageService3` service
  pointing at `/iiif/picture/<id>`.

Style, theme, condition, placement, method, building type, province, role and
functionality names are read from `object_text` in all available languages
and emitted as IIIF language maps. Untranslated single values use the `none`
language key.

Every canvas, annotation page and annotation `id` can be dereferenced back to
its JSON document. These routes verify the object and picture belong together;
invalid pairs, archived objects and non-public pictures return 404.

Collections are generated for sgraffito, building and actor records, and a
root collection links the three type collections. Presentation API 3.0 has no
collection pagination mechanism, so each type collection currently returns all
public manifests in one document. Annotation collections in the Web Annotation
model support paging, and Content Search API 2.0 supports paged annotation
pages, but the IIIF app serves one painting annotation page per canvas. The
Presentation API 4.0 release candidate adds `CollectionPage` with `next`,
`prev` and `partOf` if paged collections are needed later.

## Visibility and security

The IIIF app applies the same public rules as the public front:

- Archived sgraffiti, buildings and actors are not served: manifests return
  404 and their pictures are not served by the image service.
- A building manifest only includes the address when `address_visible` is on.
- Notes only appear when `notes_visible` is on; descriptions only when
  `description_visible` is on.
- `Picture\Info`, `Picture\Image` and the public `Picture\Show` route call
  `Public_View::is_public_picture()`, so files that are not attached to a
  non-archived sgraffito, building or actor stay private.

## Validation

Two official validators exist:

- **Image API validator:** <https://iiif.io/api/image/validator/>
- **Presentation API validator:** <https://presentation-validator.iiif.io/>

The Image API validator must test its own 1000x1000 colour-grid image. It is
downloaded from <https://iiif.io/api/image/validator/download.html>, attached
temporarily as a catalogue picture, and that picture id is entered in the
validator with server `sgraffitobelgium.buysse.io`, prefix `iiif/picture`,
version `3.0` and level `2`. With that test image, all 31 level 2 checks pass.
Running the validator against a real catalogue photograph fails its colour and
square-size assertions because those assertions are tied to the test image,
not because of the service.

The optional level 3 tests still report the unsupported optional formats
`jp2`, `pdf` and `tif`, and the optional `profile` and `canonical` Link
headers are not advertised. GIF and WebP are supported; the validator's Python
3 WebP check compares bytes with a string and can report a false failure.

The Presentation API validator checks manifests and collections directly and
does not need a test image. The root collection and the example manifests
above validate for Presentation API 3.0 with `okay: 1` and no warnings or
errors. Its JSON endpoint can be called with:

```sh
curl "https://presentation-validator.iiif.io/validate?url=https%3A%2F%2Fsgraffitobelgium.buysse.io%2Fiiif%2Fsgraffito%2F4%2Fmanifest&version=3.0&format=json"
```

## Tests and checks

Unit tests for the IIIF helpers run without a database:

```sh
php lib/external/packages/bin/phpunit --filter IiifServiceTest
```

The tests cover URL construction, `info.json` fields, region/size/rotation
parsing, including upscaling rules with and without `^`, and presentation
language maps. Live endpoint checks can be done with the `curl` commands
above; no database-backed integration tests exist yet.

## Requirements and deployment

No migration or new Composer dependency is needed. Image requests require
PHP's GD extension; EXIF orientation also uses the optional `exif` extension
when available. `info.json` and Presentation documents work without GD. The
`tmp/` directory must be writable for the image cache.

Deploy the new and changed files with the rest of the application:

- `app/iiif/`
- `lib/base/Iiif/`
- `lib/base/Public/View.php`
- `app/front/module/Picture/Show.php`
- `handler.php`
- `tests/bootstrap.php`
- `tests/IiifServiceTest.php`
- `docs/iiif-app.md`

The framework discovers the application from `app/iiif/config/environment.php`.
Do not sync `tmp/` or `store/`.

To view the catalogue in a IIIF viewer, paste a manifest URL into Mirador,
Universal Viewer, Diva or OpenSeadragon, or import the collection URL into
Omeka S through a IIIF import workflow.
