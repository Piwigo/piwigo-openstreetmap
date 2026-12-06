<?php
defined('PHPWG_ROOT_PATH') or die('Hacking attempt!');

// Piwigo calls upload_file before inserting a new image and also when replacing an original.
function osm_mark_upload_boundary($representative)
{
    global $osm_upload_last_id;
    list($osm_upload_last_id) = pwg_db_fetch_row(pwg_query('SELECT COALESCE(MAX(id),0) FROM '.IMAGES_TABLE));
    return $representative;
}

function osm_schedule_upload_tags($image)
{
    global $osm_upload_last_id;
    $id = (int) $image['id'];
    if (isset($osm_upload_last_id) && $id > (int) $osm_upload_last_id)
    {
        // Several upload APIs finish writing the caller's own tags after the upload event.
        register_shutdown_function('osm_tag_uploaded_photo', $id);
    }
    unset($osm_upload_last_id);
}

function osm_tag_uploaded_photo(int $id): void
{
    require_once __DIR__.'/tag_sync.php';
    $options = safe_unserialize(conf_get_param('osm_tag_sync_options', array()));
    $endpoint = osm_sync_endpoint();
    if (!$endpoint || !isset($options['osm_tag_group'])
        || empty($options['language']))
    {
        return;
    }
    $photo = pwg_db_fetch_assoc(pwg_query('SELECT latitude,longitude FROM '.IMAGES_TABLE
        ." WHERE id=$id AND latitude IS NOT NULL AND longitude IS NOT NULL"));
    if (!$photo || !array_filter($options, static function ($value, $key) {
        return strpos($key, 'osm_tag_address_') === 0 && $value;
    }, ARRAY_FILTER_USE_BOTH))
    {
        return;
    }

    $lock = osm_sync_lock_name();
    list($locked) = pwg_db_fetch_row(pwg_query("SELECT GET_LOCK('$lock',10)"));
    if ((int) $locked !== 1)
    {
        return;
    }
    try
    {
        osm_sync_migrate();
        $result = osm_sync_lookup($endpoint, $photo, $options['language']);
        $names = osm_sync_tag_names($result['address'] ?? array(), $options);
        if ($names)
        {
            require_once PHPWG_ROOT_PATH.'admin/include/functions.php';
            osm_sync_replace_address_tags($id, $options['osm_tag_group'], $names);
        }
    }
    catch (Throwable $exception)
    {
        error_log('OpenStreetMap: upload address tagging failed for photo '.$id);
    }
    finally
    {
        pwg_query("SELECT RELEASE_LOCK('$lock')");
    }
}
