# Location (`'element' => 'location'`)

Class `Nata\Form\Element\Location`, extends [`Input`](input.md). A map
picker on Google Maps: an address box, a "my location" button and a map (in a
dialog, or inline under the field) with a draggable marker. It posts the
coordinates as one string `"latitude,longitude"` (in a hidden input named like
the field) and the model gets that string; the address text is posted apart,
as `<name>_address`.

## Example

```php
$this->add([
    'name' => 'coordinates',
    'element' => 'location',
    'label' => __('Location'),
    'required' => true,
    'placeholder' => __('Search an address'),
    'markerPosition' => '38.7223,-9.1393',   // where the map opens when empty
    'zoom' => 12,
    'autocomplete' => true,                  // Google Places suggestions in the box
]);
```

```smarty
{* once in the layout: the API key, read by nata.js to load Google Maps *}
<meta name="google-maps-api-key" content="{$googleMapsKey}">

{Form->field name='coordinates'}
```

## Options

Common options are in [Elements](../elements.md#common-options); the input's
(`placeholder`, `prepend`…) in [Input](input.md). Location's own:

| Option | Type | Default | Effect |
|---|---|---|---|
| `inline` | bool | `false` | `false`: the map opens in a `<dialog>` ("Open map", "Use this location"). `true`: a "Show map"/"Hide map" button opens it under the field. `data-inline`. |
| `markerPosition` | string | none | `"lat,lon"` where the map and marker start when the field is empty (else `0,0`). `data-marker-position`. |
| `zoom` | int | `5` | Initial zoom, 0 to 21. `data-zoom`. |
| `autocomplete` | bool | `false` | Google Places suggestions on the address box; choosing one moves the marker. Without it, typing (5+ characters, 600 ms pause) geocodes the text. `data-autocomplete`. |
| `latitude`, `longitude`, `location` | number / string | none | Stored on the element (`latitude()`, `longitude()`, `location()`), **not used** by the core templates or script. |

Getters/setters: `inline()`, `markerPosition()`, `zoom()`, `autocomplete()`,
`latitude()`, `longitude()`, `location()`.

## Validation

The value must be `"latitude,longitude"`, spaces allowed around the numbers:

| Case | Error (msgid) |
|---|---|
| no comma, or more than one | `Latitude and longitude must be separated by a comma (e.g. 45.3454656, -34.435632)!` |
| both not numbers | `Latitude and longitude must be numeric!` |
| one not a number | `Latitude must be numeric!` / `Longitude must be numeric!` |
| outside -90…90 | `Latitude must be between -90 and 90!` |
| outside -180…180 | `Longitude must be between -180 and 180!` |
| empty and `required` | `This field is required!` |
| an array | `Invalid value.` |

`required` is put on the visible **address** box, not on the hidden
coordinates: the browser is satisfied by typed text, the server checks the
coordinates.

## Value

| Posted | Model gets |
|---|---|
| `f[coordinates]=38.7223,-9.1393` (hidden, written by the map) | `'38.7223,-9.1393'` as posted (not trimmed or reformatted) |
| `f[coordinates_address]=Rua Augusta, Lisboa` | nothing: no element reads it (add an element named `coordinates_address`, or read it from the request) |
| empty | `''` (nothing, on a record that had no value) |

The script writes `lat + ',' + lng` (no space, full precision). To store two
columns, split the string where you save, or use a `parse` callback that
returns what your model expects (it runs before the validation, which then
checks what it returns, so keep the `"lat,lon"` form for the element and split
later).

## Rendering

Widget `location`: a theme template, `templates/Form/<theme>/widget/location.tpl`
(`nata` and `daisyui` ship one). The field's `<label for>` points to the
address box (id = field id); the coordinates are `#<id>-hidden`. Real output,
theme `nata` (dialog mode, SVG icons and long class lists shortened):

```html
<div class="form-group f-coords w-full mb-5"><div class="nata-field-head mb-1.5"><label for="f-coords" class="block text-sm font-medium text-gray-700">Location<span class="text-red-500 ml-0.5" aria-hidden="true">*</span></label></div>
    <div class="…">
        <span class="…"><svg …/></span>
        <input type="text" id="f-coords" name="f[coords_address]" class="… form-control-location-map" placeholder="Address" value="41.1579,-8.6291" required aria-describedby="f-coords-error" data-zoom="12" data-inline="0" data-marker-position="38.7223,-9.1393" data-autocomplete="1" />
        <button type="button" class="… form-control-geolocation" data-location-geolocation="f-coords"><svg …/></button>
        <button type="button" class="…" onclick="document.getElementById('modal-f-coords').showModal()"><svg …/><span class="btn-openmap-text">Open map</span></button>
    </div>
    <input type="hidden" id="f-coords-hidden" name="f[coords]" value="41.1579,-8.6291" />
    <dialog id="modal-f-coords" class="…" onclick="if(event.target===this)this.close()">
        <div class="bg-white rounded-2xl overflow-hidden">
            <div class="…"><h3 class="text-base font-semibold text-gray-900">Select location</h3><button type="button" class="…" onclick="this.closest('dialog').close()"><svg …/></button></div>
            <div data-location-map-for="f-coords" class="location-map-container w-full" style="height:420px"></div>
            <div class="…">
                <button type="button" class="… form-control-geolocation" data-location-geolocation="f-coords"><svg …/> My Location</button>
                <div class="flex gap-2">
                    <button type="button" class="…" onclick="this.closest('dialog').close()">Cancel</button>
                    <button type="button" class="…" data-location-confirm>Use this location</button>
                </div>
            </div>
        </div>
    </dialog>
<div id="f-coords-error" class="nata-field-error"><span data-nata-form-error-message></span></div></div>
```

With `'inline' => true` the dialog is replaced by a toggle button and a hidden
map container:

```html
<button type="button" class="…" data-location-toggle="f-spot"><svg …/><span>Show map</span></button>
…
<div data-location-map-for="f-spot" class="… location-map-container …" style="height:350px" hidden></div>
```

The `nata` template uses Tailwind classes directly; `daisyui` uses `join`,
`input join-item`, `btn btn-primary join-item` and a `modal` dialog. To change
the markup, copy the template into your theme's `widget/location.tpl`; keep
the ids, the `data-location-*` attributes and the classes
`form-control-location-map` and `location-map-container`, which the script
looks for. Texts: `Open map`, `Show map`, `Hide map`, `Select location`,
`My Location`, `Cancel`, `Use this location`, `Search address…`,
`Your position was added!` (translate them in your catalogue).

## Client side

`nata.form.js` (`components/location.js`) starts every
`.form-control-location-map` not yet marked `.set`:

- **Google Maps loading**: if the page already has a
  `<script src="…maps.googleapis.com…">`, it waits for it; otherwise it calls
  `nata.script('gmaps')`, which reads `<meta name="google-maps-api-key">` and
  loads the Maps JavaScript API with the `places` library. Without either,
  the map does not start (a console warning).
- The map is created the first time it is opened (dialog `open`, or "Show
  map"), centred on the field's value, else `data-marker-position`, else
  `0,0`, with the zoom of `data-zoom` (14 if missing).
- **Dragging the marker** writes the hidden coordinates and fills the
  address box from reverse geocoding.
- **Typing an address** (no `autocomplete`): after 5 characters and 600 ms
  it geocodes the text and moves the marker. With `autocomplete`, Google
  Places suggestions; picking one moves the marker.
- **Dialog mode** adds a search box on the map (Places predictions); **"Use
  this location"** reverse-geocodes the marker into the address box and closes
  the dialog.
- **My location** (`[data-location-geolocation]`): asks the browser's
  geolocation, moves the marker, and shows `nata.notify('Your position was added!')`.
- Repeatable groups: map containers of a cloned row are emptied and hidden.
- Event: dispatch `nata:location:update` on the address input with
  `{detail: {lat, lon}}` to move the marker from your own script (after the
  map was opened once):

  ```js
  document.getElementById('f-coordinates').dispatchEvent(
      new CustomEvent('nata:location:update', { detail: { lat: 41.15, lon: -8.61 } })
  );
  ```

## Tips

- **The address box shows the coordinates when the form opens**: the template
  gives both inputs the element's value, and the address is only filled after
  the map moves. To show a stored address instead, put your own
  `widget/location.tpl` in the theme that prints
  `$element->form()->data('<name>_address')` (or another column).
- **Keep the address**: add an element (a [text](text.md) or
  [hidden](hidden.md)) named `<name>_address`, so the posted text reaches the
  model.
- **Required**: the browser's `required` is on the address box, so a typed
  address that was never placed on the map passes in the browser and fails on
  the server (`This field is required!`). Say so in the `description`.
- **No API key, no map**: the field still posts what the hidden input has;
  without the map a user cannot set it. For a back office without Maps, use a
  [text](text.md) field with the same `"lat,lon"` rule.
- Values are not rounded: `38.722252,-9.139337` and longer are kept as sent;
  use a column wide enough (`VARCHAR(50)`), or split into two `DECIMAL(10,7)`.
