# piwigo-openstreetmap

OpenStreetMap integration for the [Piwigo](https://piwigo.org/) photo gallery. Displays geotagged photos on maps.

**Development repository:** [lfflr/piwigo-openstreetmap](https://github.com/lfflr/piwigo-openstreetmap)  
**Fork source / upstream:** [Piwigo/piwigo-openstreetmap](https://github.com/Piwigo/piwigo-openstreetmap)

This repository is used for further development. The Piwigo upstream repository records the fork's source; day-to-day development proceeds independently here. No compatibility or security fixes should be assumed completed solely because this repository exists.

## Installation

Place the plugin in `<piwigo-root>/plugins/piwigo-openstreetmap/`. The folder name must be exactly `piwigo-openstreetmap`.

To clone this development repository:

```bash
cd <piwigo-root>/plugins
git clone https://github.com/lfflr/piwigo-openstreetmap.git
```

Or obtain a ZIP of a verified release from this repository and ensure the extracted top-level folder is named `piwigo-openstreetmap`. Activate the plugin in Piwigo's administration panel. **Do not install untested development branches into production.**

## Usage

Geotagged photos can be displayed on photo maps. The plugin also includes album/world maps, GPX functionality, place presets, batch geotagging and reverse geocoding that writes prefixed tags using Piwigo's built-in tag management.

### Address tag synchronization

Use a dedicated Nominatim-compatible reverse-geocoding service sized for your library. Set its full reverse endpoint in Piwigo's local configuration, for example:

```php
$conf['osm_geocoding_endpoint'] = 'https://geocoder.example.org/reverse';
$conf['osm_geocoding_user_agent'] = 'My Piwigo gallery (contact@example.org)';
```

The [public OpenStreetMap Nominatim service](https://operations.osmfoundation.org/policies/nominatim/) restricts bulk geocoding and is unavailable to this workflow. Selected photos' GPS coordinates are sent to the configured provider. Only use a provider permitted to receive that data.

In the **Tags** tab, save your preferences or start a sync. The browser runs one batch at a time and shows progress. You can pause after the current batch, close the page, and resume from the stored progress as the same administrator. Clearing progress removes the job record. Tags already written remain on the photos. Successful address responses are cached for 30 days and reused for the same coordinates, language and endpoint.

New uploads with readable GPS EXIF appear on the photo map when EXIF import and the photo map are enabled. To include older originals, select an album in **Tags** and enable **Read missing GPS coordinates from EXIF in the original files** before starting the sync. This fills missing GPS coordinates, keeps existing coordinate pairs, and reports photos without readable GPS. Simulation leaves both GPS and tags unchanged. Address tags use the saved prefix, language, and selected address fields, and are written when an administrator starts a non-simulated run.

If the provider returns HTTP 429 or 503, the job pauses on the current photo and observes the provider’s `Retry-After` value before it can resume.

## Development and documentation

See [Development handover](docs/DEVELOPMENT-HANDOVER.md) for the existing static-code-analysis findings, outstanding security and functional issues, test plan, and proposed development stages.

Development branches and pull requests should target this repository's `master` branch. Review and test the current code in this repository before making changes; an upstream comparison is optional, not a prerequisite. The handover is an assessment, **not** evidence of executed tests or corrected vulnerabilities.

Project issues: [lfflr/piwigo-openstreetmap/issues](https://github.com/lfflr/piwigo-openstreetmap/issues).  
Original documentation: [upstream wiki](https://github.com/Piwigo/piwigo-openstreetmap/wiki).  
Original Piwigo extension page: [extension 701](https://piwigo.org/ext/extension_view.php?eid=701).

## Credits and license

Forked from [Piwigo/piwigo-openstreetmap](https://github.com/Piwigo/piwigo-openstreetmap). Previous project authors and license notices remain credited in the source history. Uses [OpenStreetMap](https://www.openstreetmap.org/), [Leaflet](https://leafletjs.com/) and [Leaflet.markercluster](https://github.com/Leaflet/Leaflet.markercluster).

The Piwigo OpenStreetMap plugin is free software under the GNU General Public License. See the repository's licensing files and original notices for applicable terms; no change to the project's license is intended by this documentation update.
