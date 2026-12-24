# The public front application

The public catalogue lives in `app/front`, next to the admin application in
`app/admin`. Both applications share the same codebase, database and file
store; the framework picks the application by hostname and base URI.

## Where it runs

| Application | Hostname | Base URI | URL |
|---|---|---|---|
| Front (public) | `sgraffitobelgium.buysse.io` | `/` | https://sgraffitobelgium.buysse.io/ |
| Admin | `sgraffitobelgium.buysse.io` | `/admin` | https://sgraffitobelgium.buysse.io/admin |

The hostnames and base URIs are set in `app/front/config/environment.php` and
`app/admin/config/environment.php`. The framework gives the application with
the longest matching base URI priority, so `/admin` always reaches the admin
and everything else reaches the public front. Moving the front to its own
subdomain (for example `public.sgraffitobelgium.buysse.io`) only requires
changing the hostname in that config file: the front has no base URI of its own.

## Pages

| URL | Module | Purpose |
|---|---|---|
| `/` | `Index` | Welcome dashboard: counters, recent sgraffiti, distribution per province and style |
| `/search` | `Search` | Catalogue with three object types and per-type filters |
| `/map` | `Map` | Interactive map with client-side filtering |
| `/map/data` | `Map\Data` | JSON endpoint with the map buildings |
| `/sgraffito/<id>-<slug>` | `Sgraffito\Detail` | Read-only sgraffito page |
| `/building/<id>-<slug>` | `Building\Detail` | Read-only building page, including a small map |
| `/actor/<id>-<slug>` | `Actor\Detail` | Read-only actor page |
| `/picture/show?id=&size=` | `Picture\Show` | Serves a picture in a registered size |
| `/about` | `About` | About the project and the sgraffito technique |
| `/privacy` | `Privacy` | Privacy policy |
| `/contact` | `Contact` | Contact details |
| `/sitemap.xml` | `Sitemap` | XML sitemap with static pages and active records |

Old detail URLs such as `/building/detail?id=5` still resolve and redirect
permanently to the canonical `id-slug` route.

`/login` redirects to the home page: the public front has no accounts. The
admin login is at `/admin/login`.

## What may be shown publicly

The admin decides per object what the public front may show. Every public
template goes through `Public_View` (`lib/base/Public/View.php`), which applies:

- **Building address**: only when `address_visible` is set. The public
  building name never falls back to the address when the flag is off.
  A building with a hidden address is also left out of `/map/data`, the map
  detail endpoint and the building detail location map, because showing its
  pin or coordinates would reveal the address.
- **Notes**: only when `notes_visible` is set. Hidden by default.
- **Description**: only when `description_visible` is set. Visible by default.
- **Archived records**: never shown, and they are skipped by every list,
  detail page and search.
- **Pictures**: `Picture\Show` only serves a file that is attached to a
  non-archived sgraffito, building or actor (as main picture or gallery
  picture). Any other file in the shared store returns 404.

Object text is shown in the visitor's language, with English, Dutch and French
as fallbacks, in that order after the current language.

## Search

`/search` handles three types (`type=sgraffito`, `building` or `actor`), a
free-text term (`q`) and per-type filters. Results are paginated (20 per page)
with plain GET parameters, so every result page can be bookmarked and shared.
With JavaScript the catalogue form, pagination and sortable headers load the
`search/_results.twig` fragment through AJAX from the same URL using an
`X-Requested-With: XMLHttpRequest` header, update the URL with
`history.replaceState` and keep the current scroll position; without
JavaScript the normal GET form still works. Filter submissions remember the
scroll position in `sessionStorage` and restore it on a full reload. Style and
condition labels are shown as colour-coded badges in the catalogue and on
detail pages.

Free-text search on sgraffiti reuses `Sgraffito::search_ids()`, which looks
through the sgraffito, its buildings, its actors and all their translated
text. `Building::search_ids()` and `Actor::search_ids()` follow the same idea
for the other two types.

## Map

The map uses Leaflet with a MapLibre GL vector basemap. The style is a local
customised derivative of OpenFreeMap's Positron style in
`app/front/media/javascript/map-style.js`: warm parchment land, soft olive
parks, clear muted-blue water and warm gold main roads, while minor roads stay
near-white and there are no bus stops or points of interest. MapLibre GL is
served from `app/front/media/javascript/maplibre-gl.js` with
`leaflet-maplibre-gl.js` and styles in `maplibre-gl.css`. If WebGL is
unavailable, the code falls back to standard OpenStreetMap raster tiles. The
data endpoint returns:

```json
{
  "buildings": [
    {
      "id": 5,
      "name": "Herenhuis Korenmarkt",
      "url": "/building/5-herenhuis-korenmarkt",
      "address": "Korenmarkt 1, 9000 Gent",
      "lat": 51.055388,
      "lng": 3.7222201,
      "province_id": 1,
      "province": "Oost-Vlaanderen",
      "type_id": 5,
      "type": "Burgerhuis",
      "type_icon": "home",
      "picture": "/picture/show?id=32&size=160x160",
      "navigation": {
        "OpenStreetMap": "https://www.openstreetmap.org/directions?to=51.055388%2C3.7222201",
        "Google Maps": "https://www.google.com/maps/dir/?api=1&destination=51.055388%2C3.7222201",
        "Apple Maps": "https://maps.apple.com/?daddr=51.055388%2C3.7222201&dirflg=d",
        "Waze": "https://www.waze.com/ul?ll=51.055388%2C3.7222201&navigate=yes"
      },
      "sgraffiti": [
        { "id": 4, "name": "Ranken boven de deur", "url": "/sgraffito/4-ranken-boven-de-deur", "style_id": 1 }
      ]
    }
  ]
}
```

Only buildings with coordinates and a public address (`address_visible`) are
included. The address field is empty when the building does not allow its
address to be shown. Every building type has a configurable Tabler icon
(editable in the admin building type screen); the map pin and the map detail
panel draw that icon with the sgraffito count as a small badge. All maps,
including the small map on the building detail page, share the same vector
basemap style. The browser filters the pins on province, building type, style
and free text without reloading, and keeps the result list in sync. The map
detail panel shows one sgraffito at a time with previous/next arrows and dots
when a building holds more than one. Nearby pins are grouped into zoomable
clusters below zoom 16 so dense areas stay readable. OSM attribution is shown
on the page and in the footer.

Whenever a public address is shown, a native `details` navigation menu offers
directions through OpenStreetMap, Google Maps, Apple Maps and Waze. It appears
on building detail pages, building catalogue rows, related buildings on
sgraffito pages, and in map popups and the map detail panel.

## Search and SEO

Each page has a unique title and description, canonical URL, Open Graph and
Twitter metadata, and JSON-LD structured data. Detail pages redirect old
query-string URLs to their canonical slug route and expose `Person`,
`VisualArtwork` or `Place` structured data. A `WebSite` record is included on
every page and a sitemap is available at `/sitemap.xml`. The deployment's
`robots.txt` in `app/front/media/doc/robots.txt` is git-ignored and controls
whether crawlers may index the site.

## Front-end stack

- **Bootstrap 5** for layout and components, installed through
  asset-packagist (`npm-asset/bootstrap`) and loaded from `lib/external/packages`.
- **Leaflet** for the map, stored in `app/front/media/javascript/leaflet.js`
  with its stylesheet in `app/front/media/css/leaflet.css`.
- **Own heritage theme** in `app/front/media/css/base.css`: parchment, ink,
  gold, terracotta, olive and river blue, with Cinzel for labels, Cormorant
  Garamond for display and EB Garamond for body text. The art nouveau brand
  mark and emblem come from the admin's image set, optimised to WebP. Tabler
  Icons is loaded from the self-hosted `tabler-icons.min.css` and font files
  in `app/front/media`, so building type icons and map controls use the same
  icon set as the admin.
- No jQuery: the small behaviours (auto-submitting filters, the gallery
  lightbox, the map) are plain JavaScript in
  `app/front/media/javascript/base.js` and `map.js`.

## Picture sizes

The registered resize configurations are defined in
`lib/base/Bootstrap.php`: `800x800`, `320x320`, `160x160`, `88x88`, `50x50`
and `25x25`. `Picture\Show` accepts only these names, so the size cannot be
used for path traversal.

## Translations

Interface strings use `{% trans %}` and are stored per language in
`po/<language>/front.po`. The public pages are available in Dutch, English
and French; the language is negotiated from the browser or chosen with the
language links in the header (`?language=nl`).

## Tests

`tests/PublicViewTest.php` covers the visibility rules, the address privacy
and the small helpers. Run the suite with PHPUnit:

```
php lib/external/packages/bin/phpunit
```
