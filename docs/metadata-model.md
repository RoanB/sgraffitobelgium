# Metadata model and data delivery

This document visualises the metadata recorded for the three catalogue
objects and the routes through which that metadata is published. The schema
details are in [full-project.md](full-project.md), and the endpoints are
documented in [export-and-api.md](export-and-api.md) and
[iiif-app.md](iiif-app.md).

## Object model

```mermaid
erDiagram
	SGRAFFITO {
		int id PK
		string name
		enum figurative_decorative
		int picture_id FK
		int style_id FK
		int theme_id FK
		int application_method_id FK
		int sgraffito_placement_id FK
		int sgraffito_condition_id FK
		bool description_visible
		bool notes_visible
		datetime created
		datetime updated
		datetime archived
	}

	BUILDING {
		int id PK
		string name
		string build_year
		string street
		string house_number
		string zip
		string city
		string latitude
		string longitude
		int picture_id FK
		int building_type_id FK
		int country_id FK
		int province_id FK
		bool address_visible
		bool description_visible
		bool notes_visible
		datetime created
		datetime updated
		datetime archived
	}

	ACTOR {
		int id PK
		string firstname
		string lastname
		date birth_date
		date death_date
		int picture_id FK
		int style_id FK
		int actor_role_id FK
		int actor_functionality_id FK
		bool description_visible
		bool notes_visible
		datetime created
		datetime updated
		datetime archived
	}

	OBJECT_TEXT {
		int id PK
		string classname
		int object_id
		int language_id FK
		string label
		text content
	}

	FILE {
		int id PK
		string name
		string path
		string mime_type
		int size
		string md5sum
		string uuid
	}

	PICTURE {
		int id PK
		int file_id FK
		int width
		int height
		int crop_width
		int crop_height
		int crop_offset_left
		int crop_offset_top
	}

	OBJECT_PICTURE {
		int id PK
		string classname
		int object_id
		int picture_id FK
	}

	"STYLE" {
		int id PK
		string identifier
	}

	THEME {
		int id PK
		string identifier
	}

	APPLICATION_METHOD {
		int id PK
		string identifier
	}

	SGRAFFITO_PLACEMENT {
		int id PK
		string identifier
	}

	SGRAFFITO_CONDITION {
		int id PK
		string identifier
	}

	BUILDING_TYPE {
		int id PK
		string identifier
		string icon
	}

	ACTOR_ROLE {
		int id PK
		string identifier
	}

	ACTOR_FUNCTIONALITY {
		int id PK
		string identifier
	}

	COUNTRY {
		int id PK
		string name
		string code
		string code3
		string numeric
		bool european
	}

	PROVINCE {
		int id PK
		int country_id FK
		string identifier
	}

	LANGUAGE {
		int id PK
		string name
		string name_short
	}

	SGRAFFITO }o--o{ BUILDING : "sgraffito_building"
	SGRAFFITO }o--o{ ACTOR : "sgraffito_actor"
	SGRAFFITO }o--|| "STYLE" : "style"
	SGRAFFITO }o--|| THEME : "theme"
	SGRAFFITO }o--|| APPLICATION_METHOD : "application method"
	SGRAFFITO }o--|| SGRAFFITO_PLACEMENT : "placement"
	SGRAFFITO }o--|| SGRAFFITO_CONDITION : "condition"
	SGRAFFITO ||--o| FILE : "main picture"
	BUILDING }o--|| BUILDING_TYPE : "type"
	BUILDING }o--|| COUNTRY : "country"
	BUILDING }o--|| PROVINCE : "province"
	BUILDING ||--o| FILE : "main picture"
	ACTOR }o--|| ACTOR_ROLE : "role"
	ACTOR }o--|| ACTOR_FUNCTIONALITY : "functionality"
	ACTOR }o--|| "STYLE" : "style"
	ACTOR ||--o| FILE : "main picture"
	FILE ||--o| PICTURE : "resize metadata"
	OBJECT_PICTURE }o--|| FILE : "gallery picture"
	LANGUAGE ||--o{ OBJECT_TEXT : "translation"
	SGRAFFITO ||--o{ OBJECT_TEXT : "classname Sgraffito"
	BUILDING ||--o{ OBJECT_TEXT : "classname Building"
	ACTOR ||--o{ OBJECT_TEXT : "classname Actor"
```

`object_text` stores the translated names and notes for taxonomy records and
the translated `description` and `notes` for sgraffiti, buildings and actors.
`object_picture` stores gallery links for the three main objects. Both tables
are polymorphic through `classname` and `object_id`.

## Publication routes

```mermaid
flowchart LR
	DB[("Catalogue database")] --> Gate["Public_View<br/>visibility flags<br/>language fallback"]
	Gate --> Front["Public front<br/>/ and /search and /map"]
	Gate --> IIIF["IIIF<br/>/iiif Presentation API 3<br/>Image API 3<br/>public, no API key"]
	Gate --> Export["Catalogue_Export"]
	Export --> Admin["/admin/export<br/>admin session required"]
	Export --> API["/api/export/jsonld and /api/export/geojson"]
	API --> KeyCheck{"Active API keys?"}
	KeyCheck -- "no" --> Open["Starter API stays open"]
	KeyCheck -- "yes" --> KeyRequired["X-Api-Key or api_key required"]
```

`Public_View` is the shared gate for all public output. It applies the
visibility flags for descriptions, notes and building addresses, and applies
the language fallback before content reaches the front, IIIF, exports and the
export API. Admin downloads apply the same public rules.

## Standards and current formats

| Area | Standard or format | Status in the project |
|---|---|---|
| Public web metadata | schema.org JSON-LD | Used on public pages for `WebSite`, `VisualArtwork`, `Place` and `Person` |
| Images and manifests | IIIF Image API 3 and Presentation API 3 | Implemented under `/iiif` |
| Locations | GeoJSON | Exported under `/api/export/geojson` |
| Bulk export | CSV, XLS, JSON-LD, GeoJSON | Built by `Catalogue_Export` |
| Simple interchange | Dublin Core | No explicit export yet; fields map directly |
| Academic heritage exchange | CIDOC CRM, LIDO | No explicit export yet; useful if an aggregator requires it |
| Dataset description | DCAT | Not used yet |

The JSON-LD export in `lib/base/Catalogue/Export.php` uses the custom context
`https://sgraffitobelgium.buysse.io/ns#` with the types `Sgraffito`,
`Building` and `Actor`. It is valid JSON-LD, but it is not yet mapped to
schema.org, Dublin Core or CIDOC CRM terms. Domain fields such as condition,
placement, application method, figurative or decorative, role, functionality,
style and theme need an explicit mapping or a local extension vocabulary when
a standard exchange format is required.
