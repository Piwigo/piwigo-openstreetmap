{if isset($OSM_GPS_EDITABLE[$element.ID]) && !isset($element.latitude) && !isset($element.longitude)}
{combine_script id='qleaflet' load='footer' require='jquery' path="{$OSM_PATH}leaflet/qleaflet.jquery.js"}
{combine_script id='osm-batch-gps' load='footer' require='qleaflet,batchManagerUnit' path="{$OSM_PATH}admin/batch-gps.js"}

<div class="full-line-box">
  <strong>{'OSM Geotag'|@translate}</strong>
  <span class="osm-gps-status" role="status"
        data-saving="{'Saving GPS coordinates'|translate|escape:'html'}"
        data-saved="{'GPS coordinates saved'|translate|escape:'html'}"
        data-preserved="{'Existing GPS preserved'|translate|escape:'html'}"
        data-invalid="{'Invalid coordinate request'|translate|escape:'html'}"
        data-denied="{'GPS write access denied'|translate|escape:'html'}"
        data-failed="{'Could not save image coordinates'|translate|escape:'html'}"></span>
</div>

<div class="half-line-info-box">
  <label>{'Latitude'|@translate}</label>
  <input type="text" size="8" id="osmlat-{$element.ID}" class="osm-gps-latitude" name="osmlat-{$element.ID}" value="{$element.latitude}">
</div>
<div class="half-line-info-box">
  <label>{'Longitude'|@translate}</label>
  <input type="text" size="9" id="osmlon-{$element.ID}" class="osm-gps-longitude" name="osmlon-{$element.ID}" value="{$element.longitude}">
</div>

<div class="full-line-box">
  <div class="osm-map-{$element.ID} map1" data-markerpos="{$element.latitude},{$element.longitude}" data-markertext="{$element.name|escape:'html'}" data-formid="{$element.ID}"></div>
</div>


{html_style}
.map1 { 
  height: {$batch_unit_height}px !important;
  width:100% !important; margin: 5px; 
} 
{/html_style}
{/if}
