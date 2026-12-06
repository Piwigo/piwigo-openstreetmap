<?php
/*
Plugin Name: OpenStreetMap
Version: auto
Description: OpenStreetMap integration for piwigo
Plugin URI: http://piwigo.org/ext/extension_view.php?eid=701
Author: xbmgsharp · Rewrite: lfflr
Author URI: https://github.com/lfflr/piwigo-openstreetmap
Has Settings: true
*/

// Chech whether we are indeed included by Piwigo.
if (!defined('PHPWG_ROOT_PATH')) die('Hacking attempt!');

// Define the path to our plugin.
global $conf, $prefixeTable;

define('OSM_PATH', PHPWG_PLUGINS_PATH . basename(dirname(__FILE__)).'/');

define('osm_place_table', $prefixeTable.'osm_places');

// Prepare configuration
$conf['osm_conf'] = safe_unserialize($conf['osm_conf']);
require_once __DIR__.'/include/map_preferences.inc.php';

// GPX support
include_once(dirname(__FILE__).'/gpx.inc.php');

// Plugin on picture page
if (script_basename() == 'picture')
{
	include_once(dirname(__FILE__).'/picture.inc.php');
}
elseif (script_basename() == 'index')
{
    add_event_handler('init', 'osm_refresh_overview_permissions', EVENT_HANDLER_PRIORITY_NEUTRAL, OSM_PATH.'include/overview.inc.php');
    add_event_handler('loc_begin_index', 'osm_serve_overview_data', 0, OSM_PATH.'include/overview.inc.php');
    add_event_handler('loc_end_index', 'osm_render_overview', EVENT_HANDLER_PRIORITY_NEUTRAL, OSM_PATH.'include/overview.inc.php');
}

// Do we have to show a link on the left menu
if (osm_overview_menu_enabled($conf['osm_conf']))
{
    add_event_handler('blockmanager_apply', 'osm_public_menu_link', EVENT_HANDLER_PRIORITY_NEUTRAL,
        OSM_PATH.'include/public_map.inc.php');
}

// Hook to watch if GPX file selected to be displayed on map is deleted
add_event_handler('begin_delete_elements', 'osm_begin_delete_elements' );
add_event_handler('begin_delete_elements', 'osm_sync_forget_deleted_images',
    EVENT_HANDLER_PRIORITY_NEUTRAL, OSM_PATH.'include/tag_sync_storage.php');
add_event_handler('delete_tags', 'osm_sync_forget_deleted_tags',
    EVENT_HANDLER_PRIORITY_NEUTRAL, OSM_PATH.'include/tag_sync_storage.php');

// If admin do the init
if (defined('IN_ADMIN')) {
	include_once(OSM_PATH.'/admin/admin_boot.php');
}

add_event_handler('ws_add_methods', 'osm_register_geo_write_method',
    EVENT_HANDLER_PRIORITY_NEUTRAL, OSM_PATH.'include/ws_geo_write.inc.php');
add_event_handler('ws_add_methods', 'osm_register_tag_sync_method',
    EVENT_HANDLER_PRIORITY_NEUTRAL, OSM_PATH.'include/ws_tag_sync.inc.php');
if (conf_get_param('osm_upload_address_tags', '0'))
{
    add_event_handler('upload_file', 'osm_mark_upload_boundary', EVENT_HANDLER_PRIORITY_NEUTRAL, OSM_PATH.'include/tag_upload.php');
    add_event_handler('loc_end_add_uploaded_file', 'osm_schedule_upload_tags', EVENT_HANDLER_PRIORITY_NEUTRAL + 1, OSM_PATH.'include/tag_upload.php');
}
add_event_handler('loc_end_add_uploaded_file', 'osm_import_uploaded_gps',
    EVENT_HANDLER_PRIORITY_NEUTRAL, OSM_PATH.'include/exif_gps.php');


function osm_strbool($value)
{
	return $value ? 'true' : 'false';
}

function osm_begin_delete_elements($ids)
{
  global $conf;

  $osm_gpx_file_to_display = $conf['osm_conf']['category_description']['display_gpx'];

  if(in_array($osm_gpx_file_to_display, $ids))
  {
    $conf['osm_conf']['category_description']['display_gpx'] = null;
    conf_update_param('osm_conf', serialize($conf['osm_conf']));
  }

}

?>
