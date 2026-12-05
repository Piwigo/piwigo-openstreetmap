{include file='./osm-map-assets.tpl' path=$OSM_MAP_ASSETS cluster=false}

<section id="osm-photo-location" class="osm-map-panel osm-photo-location" aria-labelledby="osm-photo-title">
  <header class="osm-map-heading">
    <div>
      <h2 id="osm-photo-title">{$OSM_PHOTO_HEADING|escape:'html'}</h2>
      {if $OSM_PHOTO_ADDRESS}<p>{$OSM_PHOTO_ADDRESS|escape:'html'}</p>{/if}
      {if $OSM_PHOTO_COORDINATES}<p class="osm-map-coordinates">{$OSM_PHOTO_COORDINATES|escape:'html'}</p>{/if}
    </div>
    {if $OSM_PHOTO_OVERVIEW}
      <a class="osm-map-link" href="{$OSM_PHOTO_OVERVIEW|escape:'html'}" data-ajax="false">{'OSM_PHOTO_OPEN_OVERVIEW'|translate}</a>
    {/if}
  </header>
  <div id="osm-photo-map" class="osm-map-view" role="region" aria-labelledby="osm-photo-title"
       style="--osm-photo-height: {$OSM_PHOTO_HEIGHT}px"></div>
  <script type="application/json" id="osm-photo-data">{$OSM_PHOTO_DATA}</script>
</section>
