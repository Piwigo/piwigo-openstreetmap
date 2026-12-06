{html_head}
<link rel="stylesheet" href="{$OSM_PATH}fontello/css/osm.css" />
<style>
  {literal}
    .osm_layout {
      text-align: left;
      border: 2px solid rgb(221, 221, 221);
      padding: 1em;
      margin: 1em;
    }
  {/literal}
</style>
{/html_head}

{'OSM_SYNC_INTRO'|translate}
<p><a href="https://github.com/lfflr/piwigo-openstreetmap#readme">{'OSM_GUIDE'|translate}</a> · <a href="https://github.com/lfflr/piwigo-openstreetmap/issues">{'OSM_SUPPORT'|translate}</a></p>

<div class="osm_layout">
  <legend>{'Statistics'|@translate}</legend>
  <ul>
    <li class="update_summary_new">{'%d geotagged items in your gallery'|translate:$NB_GEOTAGGED}</li>
  </ul>
</div>

{if $OSM_CAN_CONFIGURE_ENDPOINT}
<form method="post">
  <input type="hidden" name="pwg_token" value="{$PWG_TOKEN}">
  <label>{'OSM_SYNC_PROVIDER_URL'|translate}
    <input type="url" name="osm_reverse_url" value="{$OSM_REVERSE_URL|escape:'html'}" aria-describedby="osm-provider-example" size="48">
  </label>
  <button name="osm_save_endpoint" value="1">{'Save Settings'|translate}</button>
</form>
{/if}
<p id="osm-provider-example">
  <code>https://api.overpass.ch/v1/YOUR_API_KEY/nominatim/reverse</code><br>
  {'OSM_SYNC_OVERPASS_EXAMPLE'|translate}
</p>
{if !$OSM_SYNC_AVAILABLE}
  <p>{'OSM_SYNC_OFFLINE_HINT'|translate}</p>
{/if}
<p>{'OSM_SYNC_ATTRIBUTION'|translate} <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a></p>

<form action="" method="post" id="osm-tag-sync-form" data-sync-url="{$OSM_SYNC_URL|escape:'html'}">
  <input type="hidden" name="pwg_token" value="{$PWG_TOKEN}">

  <input type="hidden" name="osm_sync_job" value="{$OSM_JOB.id|default:''|escape:'html'}">
  <fieldset id="tags">
	<legend>{'Manage tags'|@translate}</legend>
    <p><label><input type="checkbox" name="osm_upload_address_tags" value="1"{if $OSM_UPLOAD_ADDRESS_TAGS} checked{/if}> {'OSM_UPLOAD_ADDRESS_TAGS'|translate}</label></p>
	<ul>
		<li>
			<label>
				{'OSM_SYNC_TAG_PREFIX'|translate}
				<input type="text" name="osm_taggroup" value="{$sync_options.osm_tag_group|escape:'html'}" placeholder="location" required="" maxlength="100" size="30"/>
			</label>
			<small>{'OSM_SYNC_TAG_PREFIX_HELP'|translate}</small>
		</li>
		<li>
			<label>{'USE_AS_TAG'|@translate} : </label><br/>
			<div style="padding-left: 25px">
				<input type="checkbox" name="osm_tag_address_suburb" value="true" {if $sync_options.osm_tag_address_suburb}checked="checked"{/if}/> {'SUBURB'|@translate}<br />
				<input type="checkbox" name="osm_tag_address_city_district" value="true" {if $sync_options.osm_tag_address_city_district}checked="checked"{/if}/> {'CITY_DISTRICT'|@translate}<br />
				<input type="checkbox" name="osm_tag_address_city" value="true" {if $sync_options.osm_tag_address_city}checked="checked"{/if}/> {'CITY'|@translate}<br />
				<input type="checkbox" name="osm_tag_address_county" value="true" {if $sync_options.osm_tag_address_county}checked="checked"{/if}/> {'COUNTY'|@translate}<br />
				<input type="checkbox" name="osm_tag_address_state" value="true" {if $sync_options.osm_tag_address_state}checked="checked"{/if}/> {'STATE'|@translate}<br />
				<input type="checkbox" name="osm_tag_address_country" value="true" {if $sync_options.osm_tag_address_country}checked="checked"{/if}/> {'COUNTRY'|@translate}<br />
				<input type="checkbox" name="osm_tag_address_postcode" value="true" {if $sync_options.osm_tag_address_postcode}checked="checked"{/if}/> {'POSTCODE'|@translate}<br />
				<input type="checkbox" name="osm_tag_address_country_code" value="true" {if $sync_options.osm_tag_address_country_code}checked="checked"{/if}/> {'COUNTRY_CODE'|@translate}<br />
			</div>
			<small>{'USE_AS_TAG_HELP'|@translate}</small>
		</li>

		<li>
			<label>{'Language'|@translate} :</label><br/>
			<div id="action_language" class="bulkAction">
			      <select name="language" size="1">
			        {html_options options=$language_options selected=$language_selected}
			      </select>
			</div>
			<small>{'LANGUAGE_HELP'|@translate}</small>
		</li>
	</ul>

   </fieldset>

  <fieldset id="syncSimulation">
    <legend>{'Simulation'|@translate}</legend>
    <ul>
      <li><label><input type="checkbox" name="osm_sync_read_exif" value="1" {if $sync_options.osm_sync_read_exif}checked="checked"{/if} /> {'OSM_SYNC_READ_EXIF'|translate}</label></li>
      <li><label><input type="checkbox" name="osm_sync_refresh_addresses" value="1" /> {'OSM_SYNC_REFRESH_ADDRESSES'|translate}</label></li>
      <li><label><input type="checkbox" name="simulate" value="1" {if $sync_options.simulate}checked="checked"{/if} /> {'OSM_SYNC_SIMULATE_HINT'|translate}</label></li>
    </ul>
  </fieldset>

  <fieldset id="catSubset">
    <legend>{'reduce to single existing albums'|@translate}</legend>
    <ul>
    <li>
    <select class="categoryList" name="cat_id" size="10">
      <option value="0"{if $sync_options.cat_id == 0} selected="selected"{/if}>{'All'|@translate}</option>
    	{html_options options=$categories selected=$categories_selected}
    </select>
    </li>

    <li><label><input type="checkbox" name="subcats_included" value="1" {$SUBCATS_INCLUDED_CHECKED} /> {'Search in sub-albums'|@translate}</label></li>
    </ul>
  </fieldset>

  <p>
    <input type="submit" value="{'Save Settings'|@translate}" name="osm_tag_save">
    <button type="submit" name="osm_sync_action" value="start" id="osm-sync-start" data-available="{if $OSM_SYNC_AVAILABLE}1{else}0{/if}" {if $OSM_JOB && !$OSM_JOB.done}disabled{/if}>{'OSM_SYNC_START'|translate}</button>
    <button type="submit" name="osm_sync_action" value="step" id="osm-sync-resume" formnovalidate {if !$OSM_JOB || $OSM_JOB.done}disabled{/if}>{'OSM_SYNC_RESUME'|translate}</button>
    <button type="button" id="osm-sync-pause" disabled>{'OSM_SYNC_PAUSE'|translate}</button>
    <button type="submit" name="osm_sync_action" value="discard" id="osm-sync-discard" formnovalidate {if !$OSM_JOB}disabled{/if}>{'OSM_SYNC_RESET'|translate}</button>
  </p>
</form>

<div id="osm-sync-native" role="status">{if $OSM_JOB}
  {'OSM_SYNC_PROGRESS'|translate}: {$OSM_JOB.processed} / {$OSM_JOB.total}
  · {if $OSM_JOB.done}{'OSM_SYNC_DONE'|translate}{else}{'OSM_SYNC_PAUSED'|translate}{/if}
  {if $OSM_JOB.simulate} · {'Simulation'|translate}{/if}
  {if !empty($OSM_JOB.offline)} · {'OSM_SYNC_GPS_ONLY'|translate}: {$OSM_JOB.gps_only}{else} · {'OSM_SYNC_MATCHED'|translate}: {$OSM_JOB.matched}{/if}
  {if !empty($OSM_JOB.message)}<p>{$OSM_JOB.message|escape:'html'}</p>{/if}
{/if}</div>
<section id="osm-sync-result" class="osm_layout" hidden>
  <label for="osm-sync-progress">{'OSM_SYNC_PROGRESS'|translate}</label>
  <progress id="osm-sync-progress" value="0" max="1"></progress>
  <span id="osm-sync-counts"></span>
  <p id="osm-sync-status" role="status"
     data-running="{'OSM_SYNC_RUNNING'|translate|escape:'html'}"
     data-paused="{'OSM_SYNC_PAUSED'|translate|escape:'html'}"
     data-done="{'OSM_SYNC_DONE'|translate|escape:'html'}"
     data-simulate="{'Simulation'|translate|escape:'html'}"
     data-request-error="{'OSM_SYNC_REQUEST_ERROR'|translate|escape:'html'}"
     data-busy="{'OSM_SYNC_BUSY'|translate|escape:'html'}"></p>
  <p id="osm-sync-message" role="status"></p>
  <ul>
    <li>{'OSM_SYNC_MATCHED'|translate} <span data-count="matched"></span></li>
    <li>{'OSM_SYNC_CACHE_HITS'|translate} <span data-count="cache_hits"></span></li>
    <li>{'OSM_SYNC_EXIF_FOUND'|translate} <span data-count="exif_found"></span></li>
    <li>{'OSM_SYNC_CLEANED'|translate} <span data-count="cleaned"></span></li>
    <li data-offline hidden>{'OSM_SYNC_GPS_ONLY'|translate} <span data-count="gps_only"></span></li>
    <li>{'Warnings'|translate} <span data-count="warnings"></span></li>
    <li>{'Errors'|translate} <span data-count="errors"></span></li>
  </ul>
</section>
{combine_script id='osm-tag-sync' version='16.e' load='footer' path="{$OSM_PATH}admin/tag_sync.js"}
