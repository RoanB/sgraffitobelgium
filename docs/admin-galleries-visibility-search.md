# Admin guide: galleries, search and visibility

This guide explains the admin features that manage pictures, text and search for
sgraffiti, buildings and actors. It is written for the people maintaining the
catalogue, not for the public front.

## Pictures

Every sgraffito, building and actor has two kinds of pictures:

- **The main picture**: the single picture at the top of the form. It is shown
  as the object's primary image in the catalogue.
- **The gallery**: any number of extra pictures, stored in `object_picture`.

To add a gallery picture, open the object's detail page, scroll to the Gallery
card and drop an image on the dropzone (or click it to pick a file). The file is
uploaded first and then linked to the object. Use the trash button on a
thumbnail to remove it from the gallery. Removing a gallery entry does not
delete the file itself.

Uploaded files expire after two hours unless they are attached to an object or
kept by a form save. A picture that was uploaded but never attached disappears
on its own.

## Searching sgraffiti

The search box on the Sgraffito list looks in everything a sgraffito is
connected to:

- the sgraffito itself: id, figurative/decorative value, notes and description
  in every language;
- its style, theme, application method, placement and condition names;
- every attached building: name, build year, street, house number, zip, city,
  country, province and building type, including their notes and description;
- every attached actor: first name, last name, role, functionality and style,
  including their notes and description.

Every word must match somewhere. Words may match different things: searching
`Gent Jan` finds a sgraffito whose building is in Ghent and that is linked to an
actor named Jan. The search term stays active while you page through results
and is kept after a reload. Use the reset button to clear it.

## Visibility flags

The public front is built later, but the admin already decides what it may
show. Each flag is a checkbox on the object form:

| Object | Flag | Default | Meaning |
|---|---|---|---|
| Building | Address | visible | Show the street, number, zip and city publicly |
| Sgraffito, Building, Actor | Notes | hidden | Show the notes publicly |
| Sgraffito, Building, Actor | Description | visible | Show the description publicly |

Notes are internal working notes, so they are hidden unless someone opts in.
Descriptions are written for the public, so they are visible unless someone
opts out. Unchecked checkboxes are stored as 0.

## Notes and description

Sgraffito, building and actor forms each have a notes and a description field
in English, Dutch and French. They are stored as translated object text, so
each language is kept separately. The visibility flags above decide whether the
public front may render them.

A language switcher sits above these fields: only the chosen language is shown,
but all languages are submitted and saved together. This keeps the form short
when an object has a lot of text. The switcher starts on the language of the
admin interface.

## Linking sgraffiti from an actor

The actor detail page has a **Link sgraffiti** button on the Sgraffiti card. The
modal shows a multiselect of all sgraffiti that are not linked to this actor
yet, with filter dropdowns for province, style, theme and condition. The filters
narrow the multiselect immediately. Select one or more sgraffiti and confirm to
link them. Linked sgraffiti appear in the card with a trash button that removes
the link again.

## Deleting records

The trash icon on a list page opens a confirmation dialog titled **Delete**.
Behind the scenes the record is archived (a timestamp is set), never removed
from the database, so historical links keep working. Archived records are
hidden from every admin list and from every dropdown. The delete endpoint only
accepts the confirmed POST form, so opening its URL directly does nothing.

## Red form fields

When a form cannot be saved, a single warning appears at the top: "Please
correct the fields marked in red." The offending fields themselves are shown in
red with a short message below them (for example "mandatory" or "invalid"). Fix
those fields and submit again. There is no separate list of field names to
compare against the form.

## Dropdowns

Every dropdown in the admin is enhanced with select2 and styled like the other
form controls: type to search inside long lists (countries, buildings, actors,
styles) and clear a choice with the x when the dropdown has an empty option. A
dropdown that failed validation is outlined in red, like any other invalid
field. "Add" dropdowns (adding a building or actor to a sgraffito) have no clear
button, since there is nothing to clear.

## Filters

The advanced filter panel opens with the sliders button and stays open for as
long as a filter is active, also after a reload. Pages that only have a
free-text search do not show the panel at all. There is no "Created" date
filter; use the search box and the relation filters instead.

## Coordinates

Latitude and longitude on a building are optional and collapsed in the form.
When a building is saved with an address and no coordinates, they are looked up
through Nominatim (OpenStreetMap) automatically. To fill in coordinates for
existing buildings, run `php util/bin/geocode` (add `--overwrite` to recalculate
buildings that already have them). The script pauses between requests, as the
Nominatim usage policy requires.

## The sgraffito overview

The sgraffito list shows a picture thumbnail, the sgraffito name, the
figurative/decorative value, style, condition, location and the created date.
The name, type, style and condition headers can be clicked to sort.

## Actors and buildings

An actor is always shown together with its role, and a building together with
its type: as a small badge in lists, titles and the sgraffito detail page, and
as a suffix in dropdown labels.
