{html_head}
<link href="{$OSM_PATH}leaflet/leaflet.css" rel="stylesheet">
<script src="{$OSM_PATH}leaflet/leaflet.js"></script>
{/html_head}

{html_style}
{literal}
#map { height: {/literal}{$OSM_HEIGHT}{literal}px;}
{/literal}
{/html_style}

<div id="map-info" class="imageInfo" data-osm-before="{$OSM_BEFORE|escape:'html'}">
  <div{if $OSMNAMECSS} style="{$OSMNAMECSS|escape:'html'}"{/if}>{$OSMNAME|escape:'html'}</div>
  <div id="map"></div>
  {if $SHOWOSM}
    <a href="{$OSMLINK}" target="_blank" rel="noopener">{"VIEW_OSM"|translate}</a>
  {/if}
  {if $SHOWLATLON}
    <p>{$LAT|escape:'html'}, {$LON|escape:'html'}</p>
  {/if}
</div>

{footer_script}
const osmPhotoPanel = document.getElementById('map-info');
const osmPhotoAnchor = document.getElementById(osmPhotoPanel.dataset.osmBefore);
if (osmPhotoAnchor && osmPhotoAnchor.getClientRects().length)
{
  osmPhotoAnchor.before(osmPhotoPanel);
}
{$OSMJS}
{/footer_script}
