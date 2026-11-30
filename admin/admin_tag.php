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
global $template, $conf, $lang;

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

$run_sync = false;
if (isset($_POST['osm_tag_save']) or isset($_POST['osm_tag_submit']))
{
  check_pwg_token();
  $language = $_POST['language'] ?? null;
  $prefix = is_string($_POST['osm_taggroup'] ?? null) ? trim(stripslashes($_POST['osm_taggroup'])) : '';
  $album = filter_var($_POST['cat_id'] ?? '0', FILTER_VALIDATE_INT);
  if (!is_string($language) or !array_key_exists($language, $languages)
      or !preg_match('/^[^:\p{C}]{1,100}$/uD', $prefix)
      or !in_array($album, $album_ids, true))
  {
    $page['errors'][] = l10n('Invalid data');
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
    conf_update_param('osm_tag_sync_options', $sync_options);
    $page['infos'][] = l10n('Your configuration settings are saved');
    $run_sync = ($tag_groups == 1 and isset($_POST['osm_tag_submit']) and !isset($_POST['osm_tag_save']));
  }
}

if ($run_sync)
{
	$geocoding_language = str_replace('_', '-', $sync_options['language']);

	// TODO allow to filter on overwrite
	// Define files with lat and lon available
	define('SQL_EXIF', "`latitude` IS NOT NULL AND `longitude` is NOT NULL");
	if ( $sync_options['cat_id']!=0 )
	{
		$query=' SELECT id FROM '.CATEGORIES_TABLE.' WHERE ';

		if ( $sync_options['subcats_included'])
			$query .= 'uppercats REGEXP \'(^|,)'.$sync_options['cat_id'].'(,|$)\'';
		else
			$query .= 'id='.$sync_options['cat_id'];
			$cat_ids = array_from_query($query, 'id');

		$query='SELECT `id`, `name`, `latitude`, `longitude` FROM '.IMAGES_TABLE.' INNER JOIN '.IMAGE_CATEGORY_TABLE.' ON id=image_id
			WHERE '. SQL_EXIF .' AND category_id IN ('.implode(',', $cat_ids).')
			GROUP BY id';
	}
	else
	{
		$query='SELECT `id`, `name`, `latitude`, `longitude` FROM '.IMAGES_TABLE.' WHERE '. SQL_EXIF;
	}

	$images = hash_from_query( $query, 'id');
	$datas = array();
	$errors = array();
	$warnings = array();
	$infos = array();
	foreach ($images as $image)
	{
		// Fetch reverse location from API
		// http://wiki.openstreetmap.org/wiki/Nominatim
		// https://nominatim.openstreetmap.org/reverse?format=xml&lat=51.082333&lon=10.366229&zoom=12
		// https://open.mapquestapi.com/nominatim/v1/reverse.php?format=xml&lat=48.858366666667&lon=2.2942166666667&zoom=12
		$osm_url = "https://nominatim.openstreetmap.org/reverse?format=json&addressdetails=1&zoom=12&lat=". $image['latitude'] ."&lon=". $image['longitude'] ."&accept-language=". rawurlencode($geocoding_language);
		//  As of Sept 2015 require a API KEY
		//$osm_url = "https://open.mapquestapi.com/nominatim/v1/reverse.php?format=json&addressdetails=1&zoom=12&lat=". $image['latitude'] ."&lon=". $image['longitude'];
		//$osm_url = "http://localhost:8443/api/". $image['latitude'] ."/". $image['longitude'];
		//$osm_url = "https://nominatim-xbgmsharp.rhcloud.com/api/". $image['latitude'] ."/". $image['longitude'] ."/". $sync_options['language'];
		//print $osm_url ."<br/>";

		// Ensure we do have PHP curl install
		// Or should fallback to fopen
		if (function_exists('curl_init'))
		{
			// Get Curl resource
			$curl = curl_init();
			// Set some options http://wiki.openstreetmap.org/wiki/Nominatim_usage_policy
			curl_setopt_array($curl, array(
				CURLOPT_RETURNTRANSFER => 1,
				CURLOPT_URL => $osm_url,
				CURLOPT_USERAGENT => 'Piwigo OSM xbgmsharp@gmail.com',
				CURLOPT_REFERER => 'http://piwigo.org/'
			));
			// Send the request & save response to $json
			$json = curl_exec($curl);
			// Close request to clear up some resources
			curl_close($curl);

		} else {
			// Curl module unavailable, use fopen
			$opts = array(
				'http'=>array(
					'method'=>"GET",
					'header'=>"User-Agent: Piwigo OSM xbgmsharp@gmail.com\r\n"
					)
			);
			$context = stream_context_create($opts);
			if (false !== ($json = @file_get_contents($osm_url, false, $context))) {
				// all good
				//return $json;
			} else {
				// error happened
				//return false;
				$errors[] = "Error fetching reverse data";
			}
		}

		if (empty($json))
		{
			$errors[] = "Error fetching geo reverse address data for ". $image['id'];
			continue;
		}

		$response = json_decode($json, true);

		// If reponse include [address]
		if (isset($response) and isset($response['address']) and is_array($response['address']))
		{
			//print_r($response['address']);
			//print_r($sync_options);
			$tag_names = array();
			if (isset($response['address']['suburb']) and $sync_options['osm_tag_address_suburb']) {
				array_push( $tag_names, $response['address']['suburb'] );
			}
			if (isset($response['address']['city_district']) and $sync_options['osm_tag_address_city_district']) {
				array_push( $tag_names, $response['address']['city_district'] );
			}
			if ($sync_options['osm_tag_address_city'])
			{
				foreach (array('city', 'town', 'village', 'hamlet', 'municipality') as $locality_type)
				{
					$locality = $response['address'][$locality_type] ?? null;
					if (is_string($locality) and trim($locality) !== '')
					{
						$tag_names[] = trim($locality);
						break;
					}
				}
			}
			if (isset($response['address']['county']) and $sync_options['osm_tag_address_county']) {
				array_push( $tag_names, $response['address']['county'] );
			}
			if (isset($response['address']['state']) and $sync_options['osm_tag_address_state']) {
				array_push( $tag_names, $response['address']['state'] );
			}
			if (isset($response['address']['country']) and $sync_options['osm_tag_address_country']) {
				array_push( $tag_names, $response['address']['country'] );
			}
			if (isset($response['address']['postcode']) and $sync_options['osm_tag_address_postcode']) {
				array_push( $tag_names, $response['address']['postcode'] );
			}
			if (isset($response['address']['country_code']) and $sync_options['osm_tag_address_country_code']) {
				array_push( $tag_names, $response['address']['country_code'] );
			}
			//print_r($tag_names);
			if (!empty($tag_names))
			{
				if (!$sync_options['simulate'])
				{
					/* Create tag */
					$tag_ids = array();
					foreach ($tag_names as $tag_name)
					{
						array_push( $tag_ids, tag_id_from_tag_name(pwg_db_real_escape_string($sync_options['osm_tag_group'].":".$tag_name)) );
					}
					/* Assign tags to image */
					//print_r($tag_ids);
					if (!empty($tag_ids))
					{
						add_tags($tag_ids, array($image['id']));
					}
				}
				$datas[] = $image['id'];
				$infos[] = "Set tags '". osm_pprint_r($tag_names) ."' for ". $image['name'];
			}
			else
			{
				$warnings[] = "No valid tags for ". $image['name'] . " available tag: ". osm_pprint_r(array_keys($response['address']));
			}
		}
		//die("Done one image");
	} // Images loop

	// Send sync result to template
	$template->assign('sync_errors', $errors );
	$template->assign('sync_warnings', $warnings );
	$template->assign('sync_infos', $infos );

	// Send result to templates
	$template->assign(
		'metadata_result',
		array(
			'NB_ELEMENTS_DONE'		=> count($datas),
			'NB_ELEMENTS_CANDIDATES'	=> count($images),
			'NB_ERRORS'			=> count($errors),
			'NB_WARNINGS'			=> count($warnings),
		)
	);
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
	)
);

?>
