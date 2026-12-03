{html_head}
<link rel="stylesheet" href="{$OSM_PATH}admin/map-settings.css">
{/html_head}

<form id="osm-map-settings" method="post" class="properties">
  <input type="hidden" name="pwg_token" value="{$PWG_TOKEN|escape:'html'}">

  <div class="osm-settings-grid">
    <fieldset class="osm-settings-card">
      <legend>{'OSM_PHOTO_LOCATION'|translate}</legend>
      <label class="osm-settings-toggle">
        <input type="checkbox" name="osm_right_panel" value="1"{if $OSM_SETTINGS_PHOTO.enabled} checked{/if}>
        {'OSM_SETTINGS_PHOTO_ENABLE'|translate}
      </label>
      <label>
        {'OSM_SETTINGS_PHOTO_HEADING'|translate}
        <input type="text" name="osm_right_link" value="{$OSM_SETTINGS_PHOTO.link|escape:'html'}">
      </label>
      <div class="osm-settings-pair">
        <label>
          {'OSM_SETTINGS_HEIGHT'|translate}
          <input type="number" name="osm_height" min="120" value="{$OSM_SETTINGS_PHOTO.height}" required>
        </label>
        <label>
          {'OSM_SETTINGS_START_ZOOM'|translate}
          <select name="osm_zoom">{html_options options=$OSM_SETTINGS_ZOOM selected=$OSM_SETTINGS_PHOTO.zoom}</select>
        </label>
      </div>
      <label class="osm-settings-toggle">
        <input type="checkbox" name="osm_showlatlon" value="1"{if $OSM_SETTINGS_PHOTO.coordinates} checked{/if}>
        {'OSM_SETTINGS_COORDINATES'|translate}
      </label>
      <label class="osm-settings-toggle">
        <input type="checkbox" name="osm_showosm" value="1"{if $OSM_SETTINGS_PHOTO.overview} checked{/if}>
        {'OSM_SETTINGS_PHOTO_LINK'|translate}
      </label>
    </fieldset>

    <fieldset class="osm-settings-card">
      <legend>{'OSM_OVERVIEW'|translate}</legend>
      <label class="osm-settings-toggle">
        <input type="checkbox" name="osm_left_menu" value="1"{if $OSM_SETTINGS_MENU.enabled} checked{/if}>
        {'OSM_SETTINGS_MENU_ENABLE'|translate}
      </label>
      <label>
        {'OSM_SETTINGS_MENU_LABEL'|translate}
        <input type="text" name="osm_left_link" value="{$OSM_SETTINGS_MENU.label|escape:'html'}">
      </label>
      <label>
        {'OSM_ALBUM_BANNER'|translate}
        <select id="osm-banner-mode" name="osm_banner_mode">{html_options options=$OSM_SETTINGS_BANNER_MODES selected=$OSM_SETTINGS_BANNER_MODE}</select>
      </label>
      <div class="osm-banner-selection">
        <label for="osm-banner-albums">{'OSM_ALBUM_BANNER_ALBUMS'|translate}</label>
        <select id="osm-banner-albums" name="osm_banner_albums[]" class="categoryList" multiple size="6" aria-describedby="osm-banner-help">
          {html_options options=$osm_banner_albums selected=$osm_banner_albums_selected}
        </select>
        <small id="osm-banner-help">{'OSM_SETTINGS_ALBUM_MULTI'|translate}</small>
      </div>
    </fieldset>

    <fieldset class="osm-settings-card osm-settings-provider">
      <legend>{'OSM_SETTINGS_TILE_SOURCE'|translate}</legend>
      <div class="osm-settings-pair">
        <label>
          {'OSM_SETTINGS_TILE_PROVIDER'|translate}
          <select id="osm_baselayer" name="osm_baselayer">{html_options options=$OSM_SETTINGS_PROVIDERS selected=$OSM_SETTINGS_MAP.baselayer}</select>
        </label>
        <label class="osm-settings-toggle">
          <input type="checkbox" name="osm_noworldwarp" value="1"{if $OSM_SETTINGS_NOWRAP} checked{/if}>
          {'OSM_SETTINGS_NOWRAP'|translate}
        </label>
      </div>
      <div class="osm-custom-tiles osm-settings-pair">
        <label>
          {'OSM_SETTINGS_TILE_URL'|translate}
          <input type="text" inputmode="url" name="osm_custombaselayerurl" value="{$OSM_SETTINGS_MAP.custombaselayerurl|default:''|escape:'html'}" aria-describedby="osm-tile-url-help">
          <small id="osm-tile-url-help">{'OSM_SETTINGS_TILE_HELP'|translate}</small>
        </label>
        <label>
          {'OSM_SETTINGS_TILE_CREDIT'|translate}
          <input type="text" name="osm_custombaselayer" value="{$OSM_SETTINGS_MAP.custombaselayer|default:''|escape:'html'}">
        </label>
      </div>
    </fieldset>
  </div>

  <details class="osm-settings-tools">
    <summary>{'OSM_SETTINGS_TOOLS'|translate}</summary>
    <div class="osm-settings-grid">
      <fieldset class="osm-settings-card">
        <legend>{'GPX_MAP'|translate}</legend>
        <div class="osm-settings-pair">
          <label>
            {'OSM_SETTINGS_HEIGHT'|translate}
            <input type="number" name="osm_gpx_height" min="1" value="{$OSM_SETTINGS_GPX.height|default:500|escape:'html'}" required>
          </label>
          <label>
            {'OSM_SETTINGS_GPX_WIDTH'|translate}
            <input type="number" name="osm_gpx_width" min="1" value="{$OSM_SETTINGS_GPX.width|default:320|escape:'html'}" required>
          </label>
        </div>
      </fieldset>
      <fieldset class="osm-settings-card">
        <legend>{'Batch Manager'|translate}</legend>
        <div class="osm-settings-pair">
          <label>
            {'OSM_SETTINGS_BATCH_GLOBAL'|translate}
            <input type="number" name="osm_batch_global_height" min="1" value="{$OSM_SETTINGS_BATCH.global_height|default:200|escape:'html'}" required>
          </label>
          <label>
            {'OSM_SETTINGS_BATCH_UNIT'|translate}
            <input type="number" name="osm_batch_unit_height" min="1" value="{$OSM_SETTINGS_BATCH.unit_height|default:200|escape:'html'}" required>
          </label>
        </div>
      </fieldset>
    </div>
  </details>

  <p class="osm-settings-actions">
    <input class="submit" type="submit" name="submit" value="{'Save Settings'|translate|escape:'html'}">
  </p>
</form>
