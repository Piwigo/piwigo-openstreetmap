<?php
defined('PHPWG_ROOT_PATH') or die('Hacking attempt!');

function osm_sync_migrate()
{
  global $prefixeTable;

  if ((int) conf_get_param('osm_tag_sync_schema', 0) >= 1)
  {
    return;
  }
  pwg_query('CREATE TABLE IF NOT EXISTS '. $prefixeTable .'osm_sync_jobs (
    user_id INT UNSIGNED NOT NULL PRIMARY KEY, state MEDIUMTEXT NOT NULL
  ) ENGINE=InnoDB');
  pwg_query('CREATE TABLE IF NOT EXISTS '. $prefixeTable .'osm_geocode_cache (
    cache_key CHAR(64) NOT NULL PRIMARY KEY, address MEDIUMTEXT NOT NULL,
    expires_at DATETIME NOT NULL, INDEX (expires_at)
  ) ENGINE=InnoDB');
  conf_update_param('osm_tag_sync_schema', '1', true);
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
