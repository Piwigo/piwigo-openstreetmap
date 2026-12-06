<?php
/***********************************************
* File      :   admin_tag.php
* Project   :   piwigo-openstreetmap
* Descr     :   Create tags from reverse address
*
* Created   :   06.07.2015
*
* Copyright 2013-2016 <xbgmsharp@gmail.com>
*
* This program is free software: you can redistribute it and/or modify
* it under the terms of the GNU General Public License as published by
* the Free Software Foundation, either version 3 of the License, or
* (at your option) any later version.
*
* This program is distributed in the hope that it will be useful,
* but WITHOUT ANY WARRANTY; without even the implied warranty of
* MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
* GNU General Public License for more details.
*
* You should have received a copy of the GNU General Public License
* along with this program.  If not, see <http://www.gnu.org/licenses/>.
*
************************************************/

// Check whether we are indeed included by Piwigo.
if (!defined('PHPWG_ROOT_PATH')) die('Hacking attempt!');

// Check access and exit when user status is not ok
check_status(ACCESS_ADMINISTRATOR);

// Setup plugin Language
load_language('plugin.lang', OSM_PATH);

// Fetch the template.
global $template;

require_once OSM_PATH.'include/tag_sync.php';

$sync_user_id = (int) $user['id'];
if (isset($_POST['osm_sync_action']))
{
  check_pwg_token();
  require_once PHPWG_ROOT_PATH.'include/ws_core.inc.php';
  require_once OSM_PATH.'include/ws_tag_sync.inc.php';
  $response = osm_ws_tag_sync($_POST + array('osm_sync_job' => ''), null);
  if (is_array($response) && !empty($response['started']))
  {
    $response = osm_sync_control('step', $sync_user_id, $response['job']['id'], array());
  }
  if ($response instanceof PwgError)
  {
    $page['errors'][] = htmlspecialchars($response->message(), ENT_QUOTES, 'UTF-8');
  }
  elseif (isset($response['error']) || !empty($response['busy']))
  {
    $page['errors'][] = htmlspecialchars($response['error'] ?? l10n('OSM_SYNC_BUSY'), ENT_QUOTES, 'UTF-8');
  }
  else
  {
    redirect(get_root_url().'admin.php?page=plugin-piwigo_openstreetmap-tag');
  }
}
$sync_state = osm_sync_control('status', $sync_user_id, '', array());
$template->assign('OSM_JOB', $sync_state['job']);

// Keep tag preferences independent of the map settings form.
$languages = get_languages();
$default_language = get_default_language();
if (!array_key_exists($default_language, $languages))
{
  $default_language = array_key_first($languages);
}
$defaults = array(
	'overwrite'		=> true,
	'simulate'		=> true,
	'cat_id'		=> 0,
	'subcats_included'	=> true,
	'osm_tag_group'		=> 'location',
	'osm_tag_address_suburb' => false,
	'osm_tag_address_city_district' => false,
	'osm_tag_address_city' => true,
	'osm_tag_address_county' => false,
	'osm_tag_address_state' => false,
	'osm_tag_address_country' => false,
	'osm_tag_address_postcode' => false,
	'osm_tag_address_country_code' => false,
	'osm_sync_read_exif' => false,
	'language' => $default_language,
);
$saved_options = safe_unserialize(conf_get_param('osm_tag_sync_options', array()));
$sync_options = is_array($saved_options)
  ? array_replace($defaults, array_intersect_key($saved_options, $defaults))
  : $defaults;
if (!array_key_exists($sync_options['language'], $languages))
{
  $sync_options['language'] = $default_language;
}

$album_ids = array_map('intval', array_from_query('SELECT id FROM '.CATEGORIES_TABLE, 'id'));
$album_ids[] = 0;
if (!in_array($sync_options['cat_id'], $album_ids, true))
{
  $sync_options['cat_id'] = 0;
}

if (isset($_POST['osm_tag_save']))
{
  check_pwg_token();
  $settings = osm_sync_validate_options($_POST);
  if ($settings === null)
  {
    $page['errors'][] = l10n('Invalid data');
  }
  else
  {
    unset($settings['osm_sync_refresh_addresses']);
    $sync_options = $settings;
    conf_update_param('osm_upload_address_tags', isset($_POST['osm_upload_address_tags']) ? '1' : '0', true);
    conf_update_param('osm_tag_sync_options', $sync_options);
    $page['infos'][] = l10n('Your configuration settings are saved');
  }
}

$query = 'SELECT COUNT(*) FROM '.IMAGES_TABLE.' WHERE `latitude` IS NOT NULL and `longitude` IS NOT NULL ';
list($nb_geotagged) = pwg_db_fetch_array( pwg_query($query) );

$query = 'SELECT id, CONCAT(name, IF(dir IS NULL, " (V)", "") ) AS name, uppercats, global_rank  FROM '.CATEGORIES_TABLE;
display_select_cat_wrapper($query,
                           array( $sync_options['cat_id'] ),
                           'categories',
                           false);

$can_configure_endpoint = is_webmaster() && !isset($conf['osm_geocoding_endpoint']);
if ($can_configure_endpoint && isset($_POST['osm_save_endpoint']))
{
  check_pwg_token();
  $url = is_string($_POST['osm_reverse_url'] ?? null) ? trim(stripslashes($_POST['osm_reverse_url'])) : null;
  if ($url === '' || osm_sync_valid_endpoint($url) !== null)
  {
    conf_update_param('osm_reverse_url', $url, true, 'pwg_db_real_escape_string');
    $page['infos'][] = l10n('Your configuration settings are saved');
  }
  else
  {
    $page['errors'][] = l10n('Invalid data');
  }
}

// Send value to templates
$template->assign(
	array(
		'SUBCATS_INCLUDED_CHECKED' 	=> $sync_options['subcats_included'] ? 'checked="checked"' : '',
		'NB_GEOTAGGED' 			=> $nb_geotagged,
		'OSM_PATH'			=> OSM_PATH,
		'sync_options'			=> $sync_options,
		'language_options' 		=> $languages,
		'language_selected'		=> $sync_options['language'],
		'PWG_TOKEN'			=> get_pwg_token(),
		'OSM_UPLOAD_ADDRESS_TAGS' => conf_get_param('osm_upload_address_tags', '0'),
        'OSM_CAN_CONFIGURE_ENDPOINT' => $can_configure_endpoint,
        'OSM_REVERSE_URL' => $can_configure_endpoint ? conf_get_param('osm_reverse_url', '') : '',
        'OSM_SYNC_AVAILABLE'		=> osm_sync_endpoint() !== null,
		'OSM_SYNC_URL' => get_root_url().'ws.php?format=json',
	)
);

?>
