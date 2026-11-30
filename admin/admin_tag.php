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
global $template, $user;

require_once OSM_PATH.'include/tag_sync.php';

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

// Check if tag_groups is present and active
$query="SELECT COUNT(*) FROM ".PLUGINS_TABLE." WHERE `id`='tag_groups' AND `state`='active';";
list($tag_groups) = pwg_db_fetch_array( pwg_query($query) );
if ($tag_groups != 1) {
        $page['warnings'][] = "To use this feature you need the <a href='http://piwigo.org/ext/extension_view.php?eid=781' target='_blank'>tag_groups plugin</a> to be activate";
}

$action = $_POST['osm_sync_action'] ?? null;
$request_error = null;
if ($action !== null or isset($_POST['osm_tag_save']))
{
  check_pwg_token();
}
if ($action === 'start' or isset($_POST['osm_tag_save']))
{
  $language = $_POST['language'] ?? null;
  $prefix = is_string($_POST['osm_taggroup'] ?? null) ? trim(stripslashes($_POST['osm_taggroup'])) : '';
  $album = filter_var($_POST['cat_id'] ?? '0', FILTER_VALIDATE_INT);
  if (!is_string($language) or !array_key_exists($language, $languages)
      or !preg_match('/^[^:\p{C}]{1,100}$/uD', $prefix)
      or !in_array($album, $album_ids, true))
  {
    $request_error = l10n('Invalid data');
    $page['errors'][] = $request_error;
  }
  else
  {
    $sync_options['language'] = $language;
    $sync_options['osm_tag_group'] = $prefix;
    $sync_options['cat_id'] = $album;
    foreach ($defaults as $field => $default)
    {
      if (is_bool($default))
      {
        $sync_options[$field] = isset($_POST[$field]);
      }
    }
    if ($action === null)
    {
      conf_update_param('osm_tag_sync_options', $sync_options);
      $page['infos'][] = l10n('Your configuration settings are saved');
    }
  }
}

if ($action !== null)
{
  ignore_user_abort(true);
  if (!in_array($action, array('start', 'status', 'step', 'discard'), true))
  {
    $request_error = l10n('Invalid data');
  }
  if ($tag_groups != 1 and in_array($action, array('start', 'step'), true))
  {
    $request_error = l10n('OSM_SYNC_TAG_GROUPS_REQUIRED');
  }
  $result = $request_error === null
    ? osm_sync_control($action, (int) $user['id'], $_POST['osm_sync_job'] ?? '', $sync_options)
    : array('error' => $request_error);
  if ($action === 'start' and !empty($result['started']))
  {
    conf_update_param('osm_tag_sync_options', $sync_options);
  }
  header('Content-Type: application/json; charset=UTF-8');
  header('Cache-Control: no-store');
  echo json_encode($result, JSON_INVALID_UTF8_SUBSTITUTE);
  exit;
}

$query = 'SELECT COUNT(*) FROM '.IMAGES_TABLE.' WHERE `latitude` IS NOT NULL and `longitude` IS NOT NULL ';
list($nb_geotagged) = pwg_db_fetch_array( pwg_query($query) );

$query = 'SELECT id, CONCAT(name, IF(dir IS NULL, " (V)", "") ) AS name, uppercats, global_rank  FROM '.CATEGORIES_TABLE;
display_select_cat_wrapper($query,
                           array( $sync_options['cat_id'] ),
                           'categories',
                           false);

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
		'OSM_SYNC_AVAILABLE'		=> $tag_groups == 1 && osm_sync_endpoint() !== null,
		'OSM_SYNC_HAS_ENDPOINT'		=> osm_sync_endpoint() !== null,
	)
);

?>
