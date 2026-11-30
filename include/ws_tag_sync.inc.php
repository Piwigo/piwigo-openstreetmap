<?php
defined('PHPWG_ROOT_PATH') or die('Hacking attempt!');

require_once __DIR__.'/tag_sync.php';

function osm_register_tag_sync_method($event)
{
  list($service) = $event;
  $params = array(
    'pwg_token' => array(),
    'osm_sync_action' => array(),
    'osm_sync_job' => array('default' => ''),
    'language' => array('default' => ''),
    'osm_taggroup' => array('default' => ''),
    'cat_id' => array('default' => 0, 'type' => WS_TYPE_INT),
  );
  foreach (osm_sync_boolean_options() as $field)
  {
    $params[$field] = array('default' => false, 'type' => WS_TYPE_BOOL);
  }
  $service->addMethod('osm.tags.syncChunk', 'osm_ws_tag_sync', $params,
    'Start, inspect, advance, or clear an administrator’s reverse-geocoding job.',
    '', array('admin_only' => true, 'post_only' => true));
}

function osm_ws_tag_sync($params, $service)
{
  global $user;

  $token = $params['pwg_token'] ?? null;
  if (defined('PWG_API_KEY_REQUEST') or ($_SESSION['connected_with'] ?? '') === 'ws_session_login_api_key'
      or !is_admin() or !is_string($token) or $token === '' or !hash_equals(get_pwg_token(), $token))
  {
    return new PwgError(403, 'An administrator session and valid token are required');
  }

  $action = $params['osm_sync_action'];
  if (!in_array($action, array('start', 'status', 'step', 'discard'), true))
  {
    return new PwgError(400, 'Invalid tag-sync action');
  }
  $job_id = $params['osm_sync_job'];
  if (in_array($action, array('step', 'discard'), true)
      and (!is_string($job_id) or !preg_match('/^[a-f0-9]{32}$/D', $job_id)))
  {
    return new PwgError(400, 'Invalid tag-sync job');
  }

  load_language('plugin.lang', OSM_PATH);
  if (in_array($action, array('start', 'step'), true) and !osm_sync_has_tag_groups())
  {
    return new PwgError(400, l10n('OSM_SYNC_TAG_GROUPS_REQUIRED'));
  }
  $options = $action === 'start' ? osm_sync_validate_options($params) : array();
  if ($options === null)
  {
    return new PwgError(400, l10n('Invalid data'));
  }

  if (!defined('IN_ADMIN'))
  {
    define('IN_ADMIN', true);
  }
  require_once PHPWG_ROOT_PATH.'admin/include/functions.php';
  ignore_user_abort(true);
  $result = osm_sync_control($action, (int) $user['id'], $job_id, $options);
  if ($action === 'start' and !empty($result['started']))
  {
    conf_update_param('osm_tag_sync_options', $options);
  }
  return $result;
}
