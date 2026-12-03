<?php
defined('PHPWG_ROOT_PATH') or die('Hacking attempt!');

function osm_sync_migrate()
{
  global $prefixeTable;

  $version = (int) conf_get_param('osm_tag_sync_schema', 0);
  if ($version >= 2)
  {
    return;
  }
  if ($version < 1)
  {
    pwg_query('CREATE TABLE IF NOT EXISTS '. $prefixeTable .'osm_sync_jobs (
      user_id INT UNSIGNED NOT NULL PRIMARY KEY, state MEDIUMTEXT NOT NULL
    ) ENGINE=InnoDB');
    pwg_query('CREATE TABLE IF NOT EXISTS '. $prefixeTable .'osm_geocode_cache (
      cache_key CHAR(64) NOT NULL PRIMARY KEY, address MEDIUMTEXT NOT NULL,
      expires_at DATETIME NOT NULL, INDEX (expires_at)
    ) ENGINE=InnoDB');
  }
  pwg_query('CREATE TABLE IF NOT EXISTS '.$prefixeTable.'osm_sync_owned_tags (
    image_id INT UNSIGNED NOT NULL, tag_id INT UNSIGNED NOT NULL,
    prefix_key CHAR(64) NOT NULL,
    PRIMARY KEY (image_id, tag_id), INDEX (tag_id)
  ) ENGINE=InnoDB');
  conf_update_param('osm_tag_sync_schema', '2', true);
}

function osm_sync_replace_address_tags(int $image_id, string $prefix, array $names): void
{
  global $prefixeTable;

  $table = $prefixeTable.'osm_sync_owned_tags';
  $prefix_key = hash('sha256', $prefix);
  $desired = array();
  foreach ($names as $name)
  {
    $tag_id = (int) tag_id_from_tag_name(pwg_db_real_escape_string($prefix.':'.$name));
    if ($tag_id <= 0)
    {
      throw new RuntimeException('Could not resolve an address tag');
    }
    $desired[$tag_id] = $tag_id;
  }

  $present = get_image_tag_ids(array($image_id))[$image_id];
  $changed = false;
  foreach (array_diff($desired, $present) as $tag_id)
  {
    // Claim only links created by this insert, including when a manual edit races it.
    pwg_query('INSERT IGNORE INTO '.IMAGE_TAG_TABLE." (image_id, tag_id) VALUES ($image_id, $tag_id)");
    if (pwg_db_changes() === 1)
    {
      pwg_query("INSERT INTO $table (image_id, tag_id, prefix_key) VALUES ($image_id, $tag_id, '$prefix_key')
        ON DUPLICATE KEY UPDATE prefix_key=VALUES(prefix_key)");
      $changed = true;
    }
  }

  $removed = osm_sync_remove_owned_tags($image_id,
    "AND owned.prefix_key='$prefix_key' AND owned.tag_id NOT IN (".implode(',', $desired).')');
  if ($changed || $removed)
  {
    update_images_lastmodified(array($image_id));
    invalidate_user_cache_nb_tags();
  }
}

function osm_sync_clear_address_tags(int $image_id): bool
{
  // Recheck GPS at deletion time in case an administrator has restored it during the job.
  if (!osm_sync_remove_owned_tags($image_id, 'AND EXISTS (SELECT 1 FROM '.IMAGES_TABLE.' photo
    WHERE photo.id=owned.image_id AND photo.latitude IS NULL AND photo.longitude IS NULL)'))
  {
    return false;
  }
  update_images_lastmodified(array($image_id));
  invalidate_user_cache_nb_tags();
  return true;
}

function osm_sync_remove_owned_tags(int $image_id, string $condition): bool
{
  global $prefixeTable;

  // Keep the tag definitions and any assignments outside the ownership table.
  pwg_query('DELETE links, owned FROM '.$prefixeTable.'osm_sync_owned_tags owned LEFT JOIN '.IMAGE_TAG_TABLE.' links
    ON links.image_id=owned.image_id AND links.tag_id=owned.tag_id
    WHERE owned.image_id='.$image_id.' '.$condition);
  return pwg_db_changes() > 0;
}

function osm_sync_forget_deleted_images($ids): void
{
  osm_sync_forget_deleted_links('image_id', $ids);
}

function osm_sync_forget_deleted_tags($ids): void
{
  osm_sync_forget_deleted_links('tag_id', $ids);
}

function osm_sync_forget_deleted_links(string $column, array $ids): void
{
  global $prefixeTable;

  if ($ids && (int) conf_get_param('osm_tag_sync_schema', 0) >= 2)
  {
    pwg_query('DELETE FROM '.$prefixeTable.'osm_sync_owned_tags WHERE '.$column.' IN ('.implode(',', array_map('intval', $ids)).')');
  }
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
