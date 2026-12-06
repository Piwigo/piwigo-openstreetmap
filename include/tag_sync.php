<?php
defined('PHPWG_ROOT_PATH') or die('Hacking attempt!');

require_once dirname(__DIR__).'/src/Geo/Coordinates.php';
require_once dirname(__DIR__).'/src/Geo/AddressParser.php';
require_once __DIR__.'/tag_sync_storage.php';
require_once __DIR__.'/tag_sync_http.php';
require_once __DIR__.'/exif_gps.php';

use Lfflr\PiwigoOpenStreetMap\Geo\AddressParser;
use Lfflr\PiwigoOpenStreetMap\Geo\Coordinates;

function osm_sync_boolean_options()
{
  return array(
    'simulate', 'subcats_included', 'osm_sync_read_exif', 'osm_sync_refresh_addresses', 'osm_tag_address_suburb', 'osm_tag_address_city_district',
    'osm_tag_address_city', 'osm_tag_address_county', 'osm_tag_address_state', 'osm_tag_address_country',
    'osm_tag_address_postcode', 'osm_tag_address_country_code',
  );
}

function osm_sync_validate_options($input)
{
  $language = $input['language'] ?? null;
  $prefix = is_string($input['osm_taggroup'] ?? null) ? trim(stripslashes($input['osm_taggroup'])) : '';
  $album = filter_var($input['cat_id'] ?? '0', FILTER_VALIDATE_INT, array('options' => array('min_range' => 0)));
  if (!is_string($language) or !array_key_exists($language, get_languages())
      or !preg_match('/^[^:\p{C}]{1,100}$/uD', $prefix)
      or $album === false
      or ($album !== 0 and !pwg_db_fetch_assoc(pwg_query('SELECT id FROM '.CATEGORIES_TABLE.' WHERE id='.$album))))
  {
    return null;
  }
  $options = array('language' => $language, 'osm_tag_group' => $prefix, 'cat_id' => $album);
  foreach (osm_sync_boolean_options() as $field)
  {
    $options[$field] = filter_var($input[$field] ?? false, FILTER_VALIDATE_BOOLEAN);
  }
  return $options;
}

function osm_sync_has_tags_without_gps(): string
{
  global $prefixeTable;

  return 'i.latitude IS NULL AND i.longitude IS NULL AND EXISTS (SELECT 1 FROM '
    .$prefixeTable.'osm_sync_owned_tags owned WHERE owned.image_id=i.id)';
}

function osm_sync_candidates($options)
{
  $where = !empty($options['osm_sync_read_exif']) ? '1=1'
    : '((i.latitude IS NOT NULL AND i.longitude IS NOT NULL) OR ('.osm_sync_has_tags_without_gps().'))';
  if ($options['cat_id'] > 0)
  {
    $album = (int) $options['cat_id'];
    $album_match = $options['subcats_included'] ? "FIND_IN_SET($album,c.uppercats) > 0" : "c.id=$album";
    $where .= ' AND EXISTS (SELECT 1 FROM '.IMAGE_CATEGORY_TABLE.' ic JOIN '.CATEGORIES_TABLE
      .' c ON c.id=ic.category_id WHERE ic.image_id=i.id AND '.$album_match.')';
  }
  return ' FROM '.IMAGES_TABLE.' i WHERE '.$where;
}

function osm_sync_endpoint()
{
  global $conf;

  return osm_sync_valid_endpoint($conf['osm_geocoding_endpoint'] ?? conf_get_param('osm_reverse_url', ''));
}

function osm_sync_valid_endpoint($url)
{
  $parts = is_string($url) ? parse_url($url) : false;
  $host = strtolower($parts['host'] ?? '');
  if ($host !== '' and filter_var($url, FILTER_VALIDATE_URL) and strpos($url, '\\') === false
      and !isset($parts['query']) and !isset($parts['user']) and !isset($parts['fragment'])
      and in_array($parts['scheme'] ?? '', array('http', 'https'), true)
      and rtrim($host, '.') !== 'nominatim.openstreetmap.org')
  {
    return $url;
  }
  return null;
}

function osm_sync_address_key($endpoint, Coordinates $coordinates, $language)
{
  return hash('sha256', 'r4:1|'.$endpoint.'|'.$coordinates->cacheKey($language, 6));
}

function osm_photo_address_text($photo)
{
  global $prefixeTable, $user;
  $endpoint = osm_sync_endpoint();
  if (!$endpoint || !conf_get_param('osm_tag_sync_schema',0)) return '';
  $options = safe_unserialize(conf_get_param('osm_tag_sync_options', []));
  $coordinates = Coordinates::fromInput($photo['latitude'],$photo['longitude']);
  foreach (array_unique([$user['language'] ?? 'en_UK', $options['language'] ?? get_default_language()]) as $language) {
    try { $key = osm_sync_address_key($endpoint,$coordinates,$language); }
    catch (InvalidArgumentException $e) { continue; }
    $row = pwg_db_fetch_assoc(pwg_query("SELECT address FROM ".$prefixeTable."osm_geocode_cache WHERE cache_key='$key'"));
    if (!$row) continue;
    $address = json_decode($row['address'],true);
    $parts = [];
    foreach (['suburb','city_district','locality','state','country'] as $field) {
      if (!empty($address[$field])) $parts[] = $address[$field];
    }
    if ($parts) return implode(', ',array_unique($parts));
  }
  return '';
}

function osm_sync_retry_until(string $retry): int
{
  $now = time();
  if (ctype_digit($retry))
  {
    return $now + max(1, min(PHP_INT_MAX - $now, (int) $retry));
  }
  $deadline = strtotime($retry);
  return $deadline === false ? $now + 30 : max($now + 1, $deadline);
}

function osm_sync_lookup($endpoint, $image, $language, ?callable $request = null, bool $refresh = false)
{
  global $conf, $prefixeTable;

  try
  {
    $coordinates = Coordinates::fromInput($image['latitude'], $image['longitude']);
    $key = osm_sync_address_key($endpoint,$coordinates,$language);
  }
  catch (InvalidArgumentException $exception)
  {
    return array('address' => null, 'cached' => false, 'invalid_coordinates' => true);
  }
  $parameters = array(
    'format' => 'json',
    'addressdetails' => 1,
    'zoom' => 12,
    'lat' => sprintf('%.6F', $coordinates->latitude()),
    'lon' => sprintf('%.6F', $coordinates->longitude()),
    'accept-language' => str_replace('_', '-', $language),
  );
  $url = $endpoint.'?'.http_build_query($parameters, '', '&', PHP_QUERY_RFC3986);
  $cache = $prefixeTable.'osm_geocode_cache';
  $row = $refresh ? null : pwg_db_fetch_assoc(pwg_query("SELECT address FROM $cache WHERE cache_key='$key' AND expires_at > NOW()"));
  if ($row)
  {
    return array('address' => json_decode($row['address'], true), 'cached' => true);
  }

  // The shared lock serializes batch and upload lookups. Refresh the cooldown
  // from the database because the request may have waited for that lock.
  $row = pwg_db_fetch_assoc(pwg_query("SELECT value FROM ".CONFIG_TABLE." WHERE param='osm_provider_retry'"));
  $retry = $row ? json_decode($row['value'], true) : null;
  $provider = hash('sha256', $endpoint);
  if (($retry['provider'] ?? null) === $provider && $retry['until'] > time())
  {
    return array('address' => null, 'cached' => false, 'status' => $retry['status'],
      'retry_after' => (string) ($retry['until'] - time()));
  }
  $agent = $conf['osm_geocoding_user_agent'] ?? 'Piwigo OpenStreetMap Tag Sync';
  list($status, $json, $retry_after) = ($request ?? 'osm_sync_http_request')($url, $agent);

  if (in_array($status, array(429, 503), true))
  {
    $cooldown = array('provider' => $provider, 'status' => $status, 'until' => osm_sync_retry_until($retry_after ?? ''));
    conf_update_param('osm_provider_retry', json_encode($cooldown));
  }
  // The caller holds a site-wide lock, including this delay between outbound requests.
  usleep(1100000);
  $result = array('cached' => false, 'address' => null, 'status' => $status, 'retry_after' => $retry_after);
  if ($status < 200 or $status >= 300 or $json === false or $json === '')
  {
    return $result;
  }

  $address = AddressParser::parseResponse($json);
  if ($address === null)
  {
    return $result;
  }

  $encoded = pwg_db_real_escape_string(json_encode($address, JSON_THROW_ON_ERROR));
  pwg_query("INSERT INTO $cache (cache_key,address,expires_at) VALUES ('$key','$encoded',DATE_ADD(NOW(), INTERVAL 30 DAY))
    ON DUPLICATE KEY UPDATE address=VALUES(address), expires_at=VALUES(expires_at)");
  $result['address'] = $address;
  return $result;
}

function osm_sync_tag_names($address, $options)
{
  $names = array();
  foreach ($address as $field => $name)
  {
    $option = $field === 'locality' ? 'city' : $field;
    if (!empty($options['osm_tag_address_'.$option]))
    {
      $names[] = $name;
    }
  }
  return array_unique($names);
}

function osm_sync_public_state($job)
{
  if ($job === null)
  {
    return null;
  }
  return array_intersect_key($job, array_flip(array(
    'id', 'total', 'processed', 'matched', 'errors', 'warnings', 'cache_hits', 'exif_found', 'cleaned',
    'done', 'simulate', 'message', 'retry_at', 'offline', 'gps_only',
  )));
}

function osm_sync_lock_name()
{
  global $prefixeTable;
  list($database) = pwg_db_fetch_row(pwg_query('SELECT DATABASE()'));
  return 'osm-sync-'.substr(hash('sha256', $database.':'.$prefixeTable), 0, 48);
}

function osm_sync_control($action, $user_id, $job_id, $options)
{
  global $prefixeTable;

  if ($action === 'status')
  {
    $job = conf_get_param('osm_tag_sync_schema') ? osm_sync_job($user_id) : null;
    return array('job' => osm_sync_public_state($job));
  }
  $lock = osm_sync_lock_name();
  list($locked) = pwg_db_fetch_row(pwg_query("SELECT GET_LOCK('$lock',0)"));
  if ((int) $locked !== 1)
  {
    return array('busy' => true);
  }
  try
  {
    osm_sync_migrate();
    $job = osm_sync_job($user_id);
    if ($action === 'discard')
    {
      if ($job !== null and $job['id'] === $job_id)
      {
        pwg_query('DELETE FROM '. $prefixeTable .'osm_sync_jobs WHERE user_id='.$user_id);
        $job = null;
      }
      return array('job' => osm_sync_public_state($job));
    }

    $endpoint = osm_sync_endpoint();
    $offline = $action === 'start' ? !empty($options['simulate']) : !empty($job['offline']);
    if ($endpoint === null && !$offline)
    {
      return array('error' => l10n('OSM_SYNC_ENDPOINT_REQUIRED'));
    }
    if ($action === 'start')
    {
      if ($job !== null and !$job['done'])
      {
        return array('job' => osm_sync_public_state($job));
      }
      if (!empty($options['osm_sync_read_exif']) and !function_exists('exif_read_data'))
      {
        return array('error' => l10n('OSM_SYNC_EXIF_REQUIRED'));
      }
      $from = osm_sync_candidates($options);
      list($total, $last_id) = pwg_db_fetch_row(pwg_query('SELECT COUNT(*), COALESCE(MAX(i.id),0)'.$from));
      $job = array(
        'id' => bin2hex(random_bytes(16)), 'options' => $options, 'total' => (int) $total, 'last_id' => (int) $last_id,
        'cursor' => 0, 'processed' => 0, 'matched' => 0, 'errors' => 0, 'warnings' => 0, 'cache_hits' => 0, 'exif_found' => 0, 'cleaned' => 0,
        'offline' => $endpoint === null, 'gps_only' => 0, 'simulate' => $options['simulate'], 'done' => (int) $total === 0, 'message' => '',
      );
      pwg_query('DELETE FROM '. $prefixeTable .'osm_geocode_cache WHERE expires_at <= NOW()');
      osm_sync_save_job($user_id, $job);
      return array('job' => osm_sync_public_state($job), 'started' => true);
    }
    if ($job === null or $job['id'] !== $job_id or $job['done'])
    {
      return array('job' => osm_sync_public_state($job));
    }
    if (($job['retry_at'] ?? 0) > time())
    {
      return array('job' => osm_sync_public_state($job), 'paused' => true);
    }
    unset($job['retry_at']);

    $options = $job['options'];
    $read_exif = !empty($options['osm_sync_read_exif']);
    if ($read_exif and !function_exists('exif_read_data'))
    {
      return array('error' => l10n('OSM_SYNC_EXIF_REQUIRED'));
    }
    $images = query2array('SELECT i.id,i.path,i.latitude,i.longitude,('.osm_sync_has_tags_without_gps().') AS clear_address_tags'
      .osm_sync_candidates($options)
      .' AND i.id > '.(int) $job['cursor'].' AND i.id <= '.(int) $job['last_id'].' ORDER BY i.id LIMIT 10');
    $paused = false;
    foreach ($images as $image)
    {
      $id = (int) $image['id'];
      $missing_gps = $image['latitude'] === null || $image['longitude'] === null;
      $clear_address_tags = (bool) $image['clear_address_tags'];
      $exif_gps = $read_exif && $missing_gps && !$clear_address_tags ? osm_read_exif_gps($image['path']) : null;
      if ($exif_gps !== null)
      {
        $image['latitude'] = $exif_gps->latitude();
        $image['longitude'] = $exif_gps->longitude();
      }
      $lookup = !empty($job['offline']) || ($missing_gps && $exif_gps === null)
        ? array('address' => null, 'cached' => true)
        : osm_sync_lookup($endpoint, $image, $options['language'], null, !empty($options['osm_sync_refresh_addresses']));
      $status = $lookup['status'] ?? 200;
      if ($status === 429 or $status === 503)
      {
        $job['message'] = l10n('OSM_GEOCODING_HTTP_ERROR', $id, $status);
        $job['retry_at'] = osm_sync_retry_until($lookup['retry_after'] ?? '');
        $paused = true;
        break;
      }
      $job['message'] = '';
      if ($exif_gps !== null)
      {
        $job['exif_found'] = ($job['exif_found'] ?? 0) + 1;
        if (!$job['simulate'])
        {
          osm_store_missing_gps($image, $exif_gps);
        }
      }
      if ($clear_address_tags)
      {
        if ($job['simulate'] || osm_sync_clear_address_tags($id))
        {
          $job['cleaned'] = ($job['cleaned'] ?? 0) + 1;
        }
      }
      elseif ($missing_gps && $exif_gps === null)
      {
        $job['warnings']++;
        $job['message'] = l10n('OSM_SYNC_NO_EXIF_GPS', $id);
      }
      elseif (!empty($job['offline']))
      {
        $job['gps_only']++;
      }
      elseif ($lookup['address'] === null)
      {
        $job['errors']++;
        $job['message'] = !empty($lookup['invalid_coordinates'])
          ? l10n('OSM_SYNC_INVALID_COORDINATES', $id)
          : (($status === 0)
          ? l10n('OSM_GEOCODING_REQUEST_FAILED', $id)
          : (($status < 200 or $status >= 300)
              ? l10n('OSM_GEOCODING_HTTP_ERROR', $id, $status)
              : l10n('OSM_GEOCODING_INVALID_RESPONSE', $id)));
      }
      else
      {
        $job['cache_hits'] += (int) $lookup['cached'];
        $names = osm_sync_tag_names($lookup['address'], $options);
        if (empty($names))
        {
          $job['warnings']++;
        }
        else
        {
          if (!$job['simulate'])
          {
            osm_sync_replace_address_tags($id, $options['osm_tag_group'], $names);
          }
          $job['matched']++;
        }
      }
      $job['cursor'] = $id;
      $job['processed']++;
      $job['total'] = max($job['total'], $job['processed']);
      osm_sync_save_job($user_id, $job);
      if (!$lookup['cached'])
      {
        break;
      }
    }
    $job['done'] = !$paused && (empty($images) || $job['cursor'] >= $job['last_id']);
    if ($job['done'])
    {
      $job['total'] = $job['processed'];
    }
    osm_sync_save_job($user_id, $job);
    return array('job' => osm_sync_public_state($job), 'paused' => $paused);
  }
  finally
  {
    pwg_query("SELECT RELEASE_LOCK('$lock')");
  }
}
