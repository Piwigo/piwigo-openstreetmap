{html_head}
  <link rel="stylesheet" href="{$path}leaflet/leaflet.css">
  <link rel="stylesheet" href="{$path}template/osm-public-map.css">
  <script src="{$path}leaflet/leaflet.js"></script>
  {if $cluster}
    <link rel="stylesheet" href="{$path}leaflet/MarkerCluster.css">
    <link rel="stylesheet" href="{$path}leaflet/MarkerCluster.Default.css">
    <script src="{$path}leaflet/leaflet.markercluster.js"></script>
  {/if}
{/html_head}
{combine_script id='osm-public-map' version='16.e' load='footer' path="{$path}template/osm-overview.js"}
