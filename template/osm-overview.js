(() => {
  const photo = document.getElementById('osm-photo-map');
  const container = photo || document.getElementById('osm-overview-map');
  if (!container) return;

  const config = JSON.parse(document.getElementById(photo ? 'osm-photo-data' : 'osm-overview-data').textContent);
  const {extent, endpoint, tracksEndpoint, tiles, attribution, noWrap} = config;
  const status = document.getElementById('osm-overview-status');
  const more = document.getElementById('osm-overview-more');
  let map;
  let view;
  let timer;

  function viewport() {
    const bounds = map.getBounds();
    const south = Math.max(-90, Math.floor(bounds.getSouth() * 1e6) / 1e6);
    const north = Math.min(90, Math.ceil(bounds.getNorth() * 1e6) / 1e6);
    let west = Math.floor(bounds.getWest() * 1e6) / 1e6;
    let east = Math.ceil(bounds.getEast() * 1e6) / 1e6;
    if (noWrap) {
      west = Math.max(-180, west);
      east = Math.min(180, east);
      if (west >= east) return null;
    } else if (east - west >= 360) {
      west = -180;
      east = 180;
    } else {
      west -= 360 * Math.floor((west + 180) / 360);
      east -= 360 * Math.floor((east + 180) / 360);
    }
    return south < north ? [south, west, north, east].map(value => value.toFixed(6)).join(',') : null;
  }

  async function load(markers, request, after) {
    status.textContent = status.dataset.loading;
    more.hidden = true;
    container.setAttribute('aria-busy', 'true');
    try {
      const response = await fetch(endpoint + '&osm_view=' + request.bounds + '&osm_after=' + after, {
        mode: 'same-origin',
        signal: request.controller.signal,
      });
      if (!response.ok) throw new Error('Overview request failed');
      const {photos, next} = await response.json();
      if (view !== request) return;
      const center = map.getCenter().lng;
      markers.addLayers(photos.map(([latitude, longitude, title, photoUrl]) => {
        const displayedLongitude = noWrap ? longitude : longitude + 360 * Math.round((center - longitude) / 360);
        return L.marker([latitude, displayedLongitude], {title, photoUrl});
      }));
      request.count += photos.length;
      request.next = next;
      more.hidden = next === null;
      status.textContent = next !== null ? status.dataset.more : (request.count ? '' : status.dataset.empty);
    } catch (error) {
      if (view !== request) return;
      status.textContent = status.dataset.error;
      more.hidden = request.next === null;
    } finally {
      if (view === request) container.removeAttribute('aria-busy');
    }
  }

  async function loadTracks(bounds) {
    const toggle = document.getElementById('osm-track-visibility');
    const notice = document.getElementById('osm-track-status');
    const layer = L.featureGroup().addTo(map);
    toggle.addEventListener('change', () => {
      if (toggle.checked) layer.addTo(map);
      else map.removeLayer(layer);
    });

    let moved = false;
    const trackMovement = () => { moved = true; };
    map.on('movestart', trackMovement);
    notice.textContent = notice.dataset.loading;
    let after = 0;
    let skipped = 0;
    try {
      do {
        const response = await fetch(tracksEndpoint + '&osm_after=' + after, {mode: 'same-origin'});
        if (!response.ok) throw new Error('GPX request failed');
        const {tracks, next, skipped: unavailable} = await response.json();
        for (const track of tracks) {
          const label = document.createElement('span');
          label.textContent = track.name;
          L.multiPolyline(track.segments, {color: '#087e73', weight: 4}).bindPopup(label).addTo(layer);
        }
        skipped += unavailable;
        after = next;
      } while (after !== null);
      notice.textContent = skipped ? notice.dataset.error : '';
    } catch {
      notice.textContent = notice.dataset.error;
    } finally {
      map.off('movestart', trackMovement);
      const tracksBounds = layer.getBounds();
      if (!moved && toggle.checked && tracksBounds.isValid()) {
        map.fitBounds(bounds.extend(tracksBounds), {maxZoom: 12, padding: [24, 24]});
      }
    }
  }

  const resize = new ResizeObserver(([entry]) => {
    if (!entry.contentRect.width || !entry.contentRect.height) return;
    if (map) {
      map.invalidateSize();
      return;
    }

    map = L.map(container, {worldCopyJump: !noWrap, scrollWheelZoom: !photo});
    L.tileLayer(tiles, {attribution, noWrap, maxZoom: photo ? 18 : 16, maxNativeZoom: 16}).addTo(map);
    if (photo) {
      map.setView(config.position, config.zoom);
      L.marker(config.position, {title: config.label}).addTo(map);
      return;
    }
    const bounds = L.latLngBounds(extent ? [[extent[0], extent[1]], [extent[2], extent[3]]] : []);
    if (extent) map.fitBounds(bounds, {maxZoom: 12, padding: [24, 24]});
    else map.setView([0, 0], 2);
    if (tracksEndpoint) loadTracks(bounds);
    if (!endpoint) return;

    const markers = L.markerClusterGroup({maxClusterRadius: 30});
    const popup = L.popup({autoPan: false});
    markers.on('click', ({layer}) => {
      const link = document.createElement('a');
      link.href = layer.options.photoUrl;
      link.textContent = layer.options.title;
      popup.setLatLng(layer.getLatLng()).setContent(link).openOn(map);
    });
    markers.addTo(map);

    function refresh() {
      clearTimeout(timer);
      view?.controller.abort();
      const request = {bounds: viewport(), controller: new AbortController(), count: 0, next: null};
      view = request;
      map.closePopup();
      markers.clearLayers();
      more.hidden = true;
      if (!request.bounds) {
        status.textContent = status.dataset.empty;
        container.removeAttribute('aria-busy');
        return;
      }
      status.textContent = status.dataset.loading;
      container.setAttribute('aria-busy', 'true');
      timer = setTimeout(() => load(markers, request, 0), 150);
    }

    map.on('moveend', refresh);
    more.addEventListener('click', () => {
      if (view.next !== null && !more.hidden) load(markers, view, view.next);
    });
    refresh();
  });
  resize.observe(container);
})();
