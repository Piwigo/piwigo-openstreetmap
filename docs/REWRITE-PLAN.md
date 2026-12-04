# Next-generation rewrite – work in progress

**Repository:** https://github.com/lfflr/piwigo-openstreetmap  
**Active checkout:** `rewrite/gps-photo-workflow` · [released fork package 16.f](https://github.com/lfflr/piwigo-openstreetmap/releases/tag/16.f) · [upstream draft #303](https://github.com/Piwigo/piwigo-openstreetmap/pull/303).

**Status:** [Draft PR #18](https://github.com/lfflr/piwigo-openstreetmap/pull/18) builds on [#17](https://github.com/lfflr/piwigo-openstreetmap/pull/17) and [#8](https://github.com/lfflr/piwigo-openstreetmap/pull/8). The branch includes the overview, compact album map, GPS writing to original JPEGs and native Piwigo address tags. Piwigo 16.5.0 acceptance evidence is recorded in [HANDOVER-CURRENT.md](HANDOVER-CURRENT.md).

## Scope and invariants

- Retain Piwigo plugin ID and install folder `piwigo-openstreetmap`.
- Retain existing `osm_conf` and `osm_places` through explicitly versioned, reversible migrations.
- Preserve photo, album, world maps, GPX, batch GPS, saved places, and reverse-geocoding tags.
- Keep write APIs admin-only and CSRF-protected, with full input validation.
- No public map visit may create or delete albums or modify photos.
- Do not send photo titles, descriptions, account data, or GPS to third parties except where specifically needed and configured. Nominatim reverse requests necessarily share GPS.
- Respect Nominatim service usage limits, cache identical requests, configure identifying User-Agent/contact, backoff for 429/503 and give users a way to disable outbound geocoding.
- Use responsive Leaflet map views, progressive loading/clustered display, and batch geocoding with cancellation/resumption.
- Avoid a dependency on a JS framework and preserve gettext/Piwigo translation integration.

## Evidence

The checked `master` files (before this branch) include `main.inc.php`, `maintain.class.php`, `admin/admin_place.php`, `admin/admin_tag.php`, and `include/ws_functions.inc.php`. The existing API hook writes coordinates while Piwigo is authorizing a different method; `admin_place.php` interpolates raw POST values into SQL; `admin_tag.php` uses a synchronous Nominatim loop with fragile error handling. These observations do not constitute runtime exploit tests.

## Module boundaries

1. **Geo domain**: validated coordinates, JSON response parsing, tag mapping, geometry and cache keys. No I/O; unit-testable.
2. **Persistence**: prepared/escaped Piwigo queries, DB prefix support, cache records, versioned migrations, transaction safeguards.
3. **Services**: reverse geocoding and rate limiting with injectable HTTP provider; bounded batches, stable cursor, resumable state.
4. **Piwigo integration**: registered `ws_add_methods` APIs with auth/CSRF, lifecycle handlers and configuration migrations.
5. **UI**: map components for photo/album/world/GPX, settings, batch progress, keyboard accessibility and mobile layouts.

## Delivery checkpoints

| Phase | State | Next acceptance step |
| --- | --- | --- |
| R0 | Geo foundation implemented in isolation | Rerun the domain tests from a Git checkout. |
| R1 | GPS write adapter integrated in the photo editor and both batch modes. Verified on Piwigo 16.5.0 and 17.0.0beta1 with MariaDB 11.4.10. | Repeat the browser and access checks on the stable Piwigo 17 release. |
| R2 | Photo map, scoped overview and per-album compact map verified locally. Viewport loading with at most 1,000 markers per response was verified against 37,104 synthetic photo records, including guest and authenticated visibility checks. All four scopes and GPX authorization were verified in a gallery upgraded to Piwigo 17.0.0beta1. | 16.e requires login for the world scope and adds viewport thumbnails in pages of 25. Measure viewport response times across larger album hierarchies. Verify additional themes and provider compatibility. |
| R3 | Saved-place assignment and permission-aware GPX overlays verified locally. Existing GPS values and saved places survived an upgrade from Piwigo 16.5.0 to 17.0.0beta1. | Repeat the upgrade and data comparison with stable Piwigo 17. |
| R4 | EXIF import, simulation, and tag writes verified in the local browser. Prefix and language persistence, simulation, and tag writes were confirmed on an upgrade to Piwigo 17.0.0beta1 using a local mock address provider. The sync uses Piwigo’s built-in tags, with prefix preservation and reuse of existing tags verified without Tag Groups. Address changes replace only assignments created and tracked by the sync. | 30,016-photo cold and warm writes passed on 16.5.0 with 32 repeated positions. A second local test used 512 distinct positions (512 cold lookups, 512 warm hits). Check the configured provider and stable Piwigo 17. |
| R5 | Fork release 16.f passed fresh installation and update from 16.e on Piwigo 16.5.0. The separate Piwigo 16.5.0 copy passed the four browser map scopes, batch GPS, explicit photo-editor correction, tag simulation and tag writes without Tag Groups. | Local package update from the 16.b source and rollback passed the data comparison. Exact rollback required replacing the plugin directory. Piwigo 16.5.0 detected the local 16.b to 16.c test update and cleared the offer after installation. The same local 16.c release ZIP passed fresh installation and update from 16.b on separate copies of both 16.5.0 and 17.0.0beta1. Check translations, stable Piwigo 17 and provider-scale geocoding. |

## Test commands

Run from the active development checkout and record the commit and PHP version.

```bash
git rev-parse HEAD
php --version
git ls-files -z -- '*.php' | xargs -0 -r -n 1 php -l
php tests/GeoSmokeTest.php
php tests/GeoExtendedTest.php
php tests/GeoWriteInputTest.php
php tests/GeoApiAdapterTest.php
```

Current evidence and outstanding integration checks are recorded in [HANDOVER-CURRENT.md](HANDOVER-CURRENT.md). The R1 design and test boundaries are described in [R1-API-ADAPTER.md](R1-API-ADAPTER.md) and [R1-SECURITY-CONTRACT.md](R1-SECURITY-CONTRACT.md).

## Old-code compatibility

The R4 integration registers `osm.tags.syncChunk` on `ws_add_methods` and replaces the Tags tab’s synchronous loop. R1 registers `osm.geo.setCoordinates` and removes the GPS write hook from `pwg.images.setInfo`. The existing plugin ID, `osm_conf` and `osm_places` are retained. Functional and security parity remain release requirements.

## Documentation and handover workflow (mandatory)

- **Current state:** [HANDOVER-CURRENT.md](HANDOVER-CURRENT.md) – must include stable/development versions, branch and SHA, changed files, database migrations, executed test results with evidence, open defects, PR/release links, installable ZIPs, and exact next step.
- **Next-chat instructions:** [CHAT-START.md](CHAT-START.md) – update when the phase/working branch changes.
- **Documentation index:** [README.md](README.md) in this directory.
- **Legacy findings:** [DEVELOPMENT-HANDOVER.md](DEVELOPMENT-HANDOVER.md) – reference only; validate against current source before treating a finding as open or fixed.
- At the end of each phase, update the handover and phase statuses **in GitHub on the active development branch**, link actual test logs/commits, and identify the next phase. Never assert that tests passed without execution.
