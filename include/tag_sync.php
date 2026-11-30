<?php
defined('PHPWG_ROOT_PATH') or die('Hacking attempt!');

function osm_sync_tables()
{
  global $prefixeTable;

  pwg_query('CREATE TABLE IF NOT EXISTS '. $prefixeTable .'osm_sync_jobs (
    user_id INT UNSIGNED NOT NULL PRIMARY KEY, state MEDIUMTEXT NOT NULL
  ) ENGINE=InnoDB');
  pwg_query('CREATE TABLE IF NOT EXISTS '. $prefixeTable .'osm_geocode_cache (
    cache_key CHAR(64) NOT NULL PRIMARY KEY, address MEDIUMTEXT NOT NULL,
    expires_at DATETIME NOT NULL, INDEX (expires_at)
  ) ENGINE=InnoDB');
}

function osm_sync_job($user_id)
{
  global $prefixeTable;

  $row = pwg_db_fetch_assoc(pwg_query('SELECT state FROM '. $prefixeTable .'osm_sync_jobs WHERE user_id='.$user_id));
  return $row ? json_decode($row['state'], true, 512, JSON_THROW_ON_ERROR) : null;
}

function osm_sync_save_job($user_id, $job)
{
  global $prefixeTable;

  $state = pwg_db_real_escape_string(json_encode($job, JSON_THROW_ON_ERROR));
  pwg_query("INSERT INTO ". $prefixeTable ."osm_sync_jobs (user_id,state) VALUES ($user_id,'$state')
    ON DUPLICATE KEY UPDATE state=VALUES(state)");
}

function osm_sync_candidates($options)
{
  $where = 'i.latitude IS NOT NULL AND i.longitude IS NOT NULL';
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

  $url = $conf['osm_geocoding_endpoint'] ?? '';
  $parts = is_string($url) ? parse_url($url) : false;
  $host = strtolower($parts['host'] ?? '');
  if ($host !== '' and !isset($parts['query']) and !isset($parts['user']) and !isset($parts['fragment'])
      and in_array($parts['scheme'] ?? '', array('http', 'https'), true)
      and rtrim($host, '.') !== 'nominatim.openstreetmap.org')
  {
    return $url;
  }
  return null;
}

function osm_sync_lookup($endpoint, $image, $language)
{
  global $prefixeTable;

  $parameters = array(
    'format' => 'json',
    'addressdetails' => 1,
    'zoom' => 12,
    'lat' => $image['latitude'],
    'lon' => $image['longitude'],
    'accept-language' => str_replace('_', '-', $language),
  );
  $url = $endpoint.'?'.http_build_query($parameters, '', '&', PHP_QUERY_RFC3986);
  $key = hash('sha256', $url);
  $cache = $prefixeTable.'osm_geocode_cache';
  $row = pwg_db_fetch_assoc(pwg_query("SELECT address FROM $cache WHERE cache_key='$key' AND expires_at > NOW()"));
  if ($row)
  {
    return array('address' => json_decode($row['address'], true), 'cached' => true);
  }

  $timeout = 10;
  $agent = 'Piwigo OpenStreetMap Tag Sync';
  $status = 0;
  $json = false;
  if (function_exists('curl_init'))
  {
    $curl = curl_init($url);
    curl_setopt_array($curl, array(
      CURLOPT_RETURNTRANSFER => true, CURLOPT_USERAGENT => $agent,
      CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_TIMEOUT => $timeout,
    ));
    $json = curl_exec($curl);
    $status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
  }
  else
  {
    $context = stream_context_create(array('http' => array(
      'timeout' => $timeout, 'user_agent' => $agent, 'header' => 'Connection: close',
      'ignore_errors' => true, 'follow_location' => 0,
    )));
    $stream = @fopen($url, 'rb', false, $context);
    if ($stream !== false)
    {
      $metadata = stream_get_meta_data($stream);
      if (preg_match('/^HTTP\/\S+\s+(\d{3})\b/', $metadata['wrapper_data'][0] ?? '', $matches))
      {
        $status = (int) $matches[1];
      }
      if ($status >= 200 and $status < 300)
      {
        $json = @stream_get_contents($stream, 1048577);
        if (stream_get_meta_data($stream)['timed_out'])
        {
          $json = false;
        }
      }
      fclose($stream);
    }
  }

  // The caller holds a site-wide lock, including this delay between outbound requests.
  usleep(1100000);
  $result = array('cached' => false, 'address' => null);
  if ($status < 200 or $status >= 300 or $json === false or $json === '')
  {
    return $result + array('status' => $status);
  }

  $response = json_decode($json, true);
  if (!is_array($response) or isset($response['error']) or !is_array($response['address'] ?? null))
  {
    return $result + array('status' => $status);
  }

  $address = array_filter($response['address'], 'is_string');
  $encoded = pwg_db_real_escape_string(json_encode($address, JSON_THROW_ON_ERROR));
  pwg_query("INSERT INTO $cache (cache_key,address,expires_at) VALUES ('$key','$encoded',DATE_ADD(NOW(), INTERVAL 30 DAY))
    ON DUPLICATE KEY UPDATE address=VALUES(address), expires_at=VALUES(expires_at)");
  $result['address'] = $address;
  return $result + array('status' => $status);
}

function osm_sync_tag_names($address, $options)
{
  $fields = array(
    'suburb' => array('suburb'), 'city_district' => array('city_district'),
    'city' => array('city', 'town', 'village', 'hamlet', 'municipality'), 'county' => array('county'),
    'state' => array('state'), 'country' => array('country'), 'postcode' => array('postcode'),
    'country_code' => array('country_code'),
  );
  $names = array();
  foreach ($fields as $field => $keys)
  {
    if (empty($options['osm_tag_address_'.$field]))
    {
      continue;
    }
    foreach ($keys as $key)
    {
      $name = trim($address[$key] ?? '');
      if ($name !== '')
      {
        $names[] = $name;
        break;
      }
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
    'id', 'total', 'processed', 'matched', 'errors', 'warnings', 'cache_hits', 'done', 'simulate', 'message',
  )));
}

function osm_sync_control($action, $user_id, $job_id, $options)
{
  global $prefixeTable;

  osm_sync_tables();
  if ($action === 'status')
  {
    return array('job' => osm_sync_public_state(osm_sync_job($user_id)));
  }
  list($database) = pwg_db_fetch_row(pwg_query('SELECT DATABASE()'));
  $lock = 'osm-sync-'.substr(hash('sha256', $database.':'.$prefixeTable), 0, 48);
  list($locked) = pwg_db_fetch_row(pwg_query("SELECT GET_LOCK('$lock',0)"));
  if ((int) $locked !== 1)
  {
    return array('busy' => true);
  }
  try
  {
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
    if ($endpoint === null)
    {
      return array('error' => l10n('OSM_SYNC_ENDPOINT_REQUIRED'));
    }
    if ($action === 'start')
    {
      if ($job !== null and !$job['done'])
      {
        return array('job' => osm_sync_public_state($job));
      }
      $from = osm_sync_candidates($options);
      list($total, $last_id) = pwg_db_fetch_row(pwg_query('SELECT COUNT(*), COALESCE(MAX(i.id),0)'.$from));
      $job = array(
        'id' => bin2hex(random_bytes(16)), 'options' => $options, 'total' => (int) $total, 'last_id' => (int) $last_id,
        'cursor' => 0, 'processed' => 0, 'matched' => 0, 'errors' => 0, 'warnings' => 0, 'cache_hits' => 0,
        'simulate' => $options['simulate'], 'done' => (int) $total === 0, 'message' => '',
      );
      pwg_query('DELETE FROM '. $prefixeTable .'osm_geocode_cache WHERE expires_at <= NOW()');
      osm_sync_save_job($user_id, $job);
      return array('job' => osm_sync_public_state($job), 'started' => true);
    }
    if ($job === null or $job['id'] !== $job_id or $job['done'])
    {
      return array('job' => osm_sync_public_state($job));
    }

    $options = $job['options'];
    $images = query2array('SELECT i.id,i.latitude,i.longitude'.osm_sync_candidates($options)
      .' AND i.id > '.(int) $job['cursor'].' AND i.id <= '.(int) $job['last_id'].' ORDER BY i.id LIMIT 10');
    $paused = false;
    foreach ($images as $image)
    {
      $id = (int) $image['id'];
      $lookup = osm_sync_lookup($endpoint, $image, $options['language']);
      $status = $lookup['status'] ?? 200;
      if ($status === 429 or $status === 503)
      {
        $job['message'] = l10n('OSM_GEOCODING_HTTP_ERROR', $id, $status);
        $paused = true;
        break;
      }
      $job['message'] = '';
      if ($lookup['address'] === null)
      {
        $job['errors']++;
        $job['message'] = ($status === 0)
          ? l10n('OSM_GEOCODING_REQUEST_FAILED', $id)
          : (($status < 200 or $status >= 300)
              ? l10n('OSM_GEOCODING_HTTP_ERROR', $id, $status)
              : l10n('OSM_GEOCODING_INVALID_RESPONSE', $id));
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
            $tags = array();
            foreach ($names as $name)
            {
              $tags[] = tag_id_from_tag_name(pwg_db_real_escape_string($options['osm_tag_group'].':'.$name));
            }
            add_tags($tags, array($id));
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
