# piwigo-openstreetmap

OpenStreetMap integration for the [Piwigo](https://piwigo.org/) photo gallery. Displays geotagged photos on maps.

**Development repository:** [lfflr/piwigo-openstreetmap](https://github.com/lfflr/piwigo-openstreetmap)  
**Fork source / upstream:** [Piwigo/piwigo-openstreetmap](https://github.com/Piwigo/piwigo-openstreetmap)

## Install 16.g on Piwigo 16.5.0

Download **piwigo-openstreetmap-16.g.zip** from the [fork release](https://github.com/lfflr/piwigo-openstreetmap/releases/tag/16.g). Extract the included `piwigo-openstreetmap` folder into your gallery’s `plugins` directory and activate OpenStreetMap in Administration. For an update, back up the database and plugin folder, deactivate the plugin, replace its folder and reactivate it. Uninstalling deletes saved places. [German installation and update guide](docs/INSTALLATION-16.5-DE.md)

The published ZIP passed fresh installation and an update from 16.f on Piwigo 16.5.0. The update preserved the saved reverse endpoint and existing gallery data. Testing on Piwigo 17.0.0beta1 covered the earlier 16.c package. Verification of 16.g on stable Piwigo 17 is pending.

## Maps and GPS editing

The photo page displays the GPS marker and, when available, the address from the local geocoding cache. The overview loads markers for the visible map area. Choose the current selection, current album, parent album or all visible photos. The gallery-wide map requires sign-in. Below the overview, visitors can browse the photos in the current viewport, 25 per page. Photo and GPX visibility follows the viewer’s album access and privacy level.

To locate photos from a camera without GPS, save a named place with its coordinates, select the photos in the Batch Manager, choose **OSM GeoTag** and apply the place. Each eligible JPEG gets a one-time copy of the position in its original EXIF metadata and in Piwigo. The batch skips photos with coordinates already recorded in either location. To correct an existing position, open the individual photo editor and explicitly enable GPS correction.

Writing requires writable local JPEG originals and ExifTool accessible to the PHP process. The default executable is `exiftool`. An installation outside the search path can set `$conf['osm_exiftool']` to the absolute executable path in Piwigo’s local configuration.

### Address tag synchronization

Use a dedicated Nominatim-compatible reverse-geocoding service sized for your library. Set its full reverse endpoint in Piwigo's local configuration, for example:

```php
$conf['osm_geocoding_endpoint'] = 'https://geocoder.example.org/reverse';
$conf['osm_geocoding_user_agent'] = 'My Piwigo gallery (contact@example.org)';
```

The [public OpenStreetMap Nominatim service](https://operations.osmfoundation.org/policies/nominatim/) restricts bulk geocoding and is unavailable to this workflow. Selected photos' GPS coordinates are sent to the configured provider. Only use a provider permitted to receive that data.

A webmaster can also save the reverse endpoint in the **Tags** tab when local configuration does not specify it. Without a provider, administrators can run a GPS-only simulation to count geolocated photos. A write run requires the provider.

In the **Tags** tab, save your preferences or start a sync. The browser runs one batch at a time and shows progress. You can pause after the current batch, close the page, and resume from the stored progress as the same administrator. Clearing progress removes the job record. Tags already written remain on the photos. Successful address responses are cached for 30 days and reused for the same coordinates, language and endpoint.

New uploads with readable GPS EXIF appear on the photo map when EXIF import and the photo map are enabled. To include older originals, select an album in **Tags** and enable **Read missing GPS coordinates from EXIF in the original files** before starting the sync. This fills missing GPS coordinates, keeps existing coordinate pairs, and reports photos without readable GPS. Simulation leaves both GPS and tags unchanged. On the development branch after 16.g, the Tags tab also offers **Automatically add address tags to new photos with GPS after upload**. Select the prefix, language and address fields, enable the option and save the settings. It is off by default. When enabled, each new geolocated upload uses the configured reverse endpoint and the shared address cache. The album and simulation controls apply to manual runs. If the provider is unavailable or the sync is busy, the upload still succeeds and a later manual sync can fill in missing tags.

Tag Groups is optional. For example, with prefix `Geo`, an address in Dangast can produce the ordinary Piwigo tag `Geo:Dangast`. Select the fields you need, such as locality, region, country or postal code. Repeating the sync reuses existing tags. A changed address replaces obsolete assignments created and tracked by the sync. After both coordinates are cleared, the next write run removes its tracked address assignments. Manual assignments are preserved.

If the provider returns HTTP 429 or 503, the job pauses on the current photo and observes the provider’s `Retry-After` value before it can resume.

## Development and documentation

The fork maintains the rewrite on `master`. Fork PRs [#8](https://github.com/lfflr/piwigo-openstreetmap/pull/8), [#17](https://github.com/lfflr/piwigo-openstreetmap/pull/17) and [#18](https://github.com/lfflr/piwigo-openstreetmap/pull/18) are closed. The upstream submission remains open as [draft PR #303](https://github.com/Piwigo/piwigo-openstreetmap/pull/303). See the [handover](docs/HANDOVER-CURRENT.md) for test results and the [rewrite plan](docs/REWRITE-PLAN.md) for outstanding checks.

Project issues: [lfflr/piwigo-openstreetmap/issues](https://github.com/lfflr/piwigo-openstreetmap/issues).  
Original documentation: [upstream wiki](https://github.com/Piwigo/piwigo-openstreetmap/wiki).  
Original Piwigo extension page: [extension 701](https://piwigo.org/ext/extension_view.php?eid=701).

## Credits and license

The OpenStreetMap plugin was originally developed by xbgmsharp. The rewrite is maintained by [lfflr](https://github.com/lfflr/piwigo-openstreetmap).

Forked from [Piwigo/piwigo-openstreetmap](https://github.com/Piwigo/piwigo-openstreetmap). Previous project authors and license notices remain credited in the source history. Uses [OpenStreetMap](https://www.openstreetmap.org/), [Leaflet](https://leafletjs.com/) and [Leaflet.markercluster](https://github.com/Leaflet/Leaflet.markercluster).

The Piwigo OpenStreetMap plugin is free software under the GNU General Public License. See the repository's licensing files and original notices for applicable terms; no change to the project's license is intended by this documentation update.
