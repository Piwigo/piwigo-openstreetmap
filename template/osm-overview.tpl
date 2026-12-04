{if $OSM_OVERVIEW_HAS_PHOTOS || $OSM_OVERVIEW_HAS_TRACKS}
  {include file='./osm-map-assets.tpl' path=$OSM_OVERVIEW_PATH cluster=true}
{else}
  {html_head}<link rel="stylesheet" href="{$OSM_OVERVIEW_PATH}template/osm-public-map.css">{/html_head}
{/if}

<section id="osm-overview" class="osm-map-panel{if $OSM_OVERVIEW_BANNER} osm-overview-banner{/if}" aria-labelledby="osm-overview-title">
  <header class="osm-map-heading">
    {if $OSM_OVERVIEW_BANNER}
      <a id="osm-overview-title" class="osm-map-link" href="{$OSM_OVERVIEW_LINKS.album.url|escape:'html'}" data-ajax="false">{'OSM_OVERVIEW'|translate}</a>
    {else}
      <h2 id="osm-overview-title">{'OSM_OVERVIEW'|translate}</h2>
    {/if}
  </header>
  {if !$OSM_OVERVIEW_BANNER}
    <nav aria-label="{'OSM_OVERVIEW_SCOPE'|translate|escape:'html'}">
      {foreach from=$OSM_OVERVIEW_LINKS key=scope item=link}
        <a href="{$link.url|escape:'html'}" data-ajax="false" data-osm-scope="{$scope}"{if $scope === $OSM_OVERVIEW_ACTIVE} aria-current="true"{/if}>{$link.label|escape:'html'}</a>
      {/foreach}
    </nav>
  {/if}
  {if $OSM_OVERVIEW_HAS_PHOTOS || $OSM_OVERVIEW_HAS_TRACKS}
    {if $OSM_OVERVIEW_HAS_TRACKS}
      <label class="osm-track-toggle">
        <input type="checkbox" id="osm-track-visibility" aria-controls="osm-overview-map" checked>
        {'OSM_OVERVIEW_TRACKS'|translate}
      </label>
    {/if}
    <div id="osm-overview-map" class="osm-map-view" role="region" aria-labelledby="osm-overview-title"{if $OSM_OVERVIEW_HAS_PHOTOS} aria-busy="true"{/if}></div>
    {if $OSM_OVERVIEW_HAS_PHOTOS}
      <p id="osm-overview-status" role="status"
         data-loading="{'OSM_OVERVIEW_LOADING'|translate|escape:'html'}"
         data-more="{'OSM_OVERVIEW_MORE_HINT'|translate|escape:'html'}"
         data-empty="{'OSM_OVERVIEW_VIEW_EMPTY'|translate|escape:'html'}"
         data-error="{'OSM_OVERVIEW_LOAD_ERROR'|translate|escape:'html'}"></p>
      {if !$OSM_OVERVIEW_BANNER}
        <section id="osm-view-photos" aria-label="{'Photos'|translate|escape:'html'}">
          <div class="osm-photo-grid"></div>
          <p role="status"></p>
          <button type="button" data-prev disabled>{'Previous'|translate}</button>
          <button type="button" data-next disabled>{'Next'|translate}</button>
        </section>
      {/if}
      <button type="button" id="osm-overview-more" hidden>{'OSM_OVERVIEW_MORE'|translate}</button>
    {/if}
    {if $OSM_OVERVIEW_HAS_TRACKS}
      <p id="osm-track-status" role="status"
         data-loading="{'OSM_OVERVIEW_TRACKS_LOADING'|translate|escape:'html'}"
         data-error="{'OSM_OVERVIEW_TRACKS_ERROR'|translate|escape:'html'}"></p>
    {/if}
    <script type="application/json" id="osm-overview-data">{$OSM_OVERVIEW_DATA}</script>
  {else}
    <p>{'OSM_OVERVIEW_MAP_EMPTY'|translate}</p>
  {/if}
</section>
