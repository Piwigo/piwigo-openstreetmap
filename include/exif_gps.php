<?php
defined('PHPWG_ROOT_PATH') or die('Hacking attempt!');

require_once dirname(__DIR__).'/src/Geo/Coordinates.php';

use Lfflr\PiwigoOpenStreetMap\Geo\Coordinates;

/** Read only GPS from the original file already registered in Piwigo. */
function osm_read_exif_gps($path): ?Coordinates
{
  if (!function_exists('exif_read_data'))
  {
    return null;
  }
  $file = realpath(PHPWG_ROOT_PATH.$path);
  if ($file === false or !is_file($file) or !is_readable($file))
  {
    return null;
  }

  require_once PHPWG_ROOT_PATH.'include/functions_metadata.inc.php';
  try
  {
    $gps = @get_exif_data($file, array());
    return Coordinates::fromInput($gps['latitude'] ?? null, $gps['longitude'] ?? null);
  }
  catch (InvalidArgumentException | ArithmeticError | TypeError $exception)
  {
    return null;
  }
}

function osm_store_missing_gps($image, Coordinates $coordinates)
{
  $id = (int) $image['id'];
  $lat = sprintf('%.6F', $coordinates->latitude());
  $lon = sprintf('%.6F', $coordinates->longitude());
  $path = pwg_db_real_escape_string($image['path']);
  pwg_query('UPDATE '.IMAGES_TABLE." SET latitude=$lat, longitude=$lon
    WHERE id=$id AND path='$path' AND (latitude IS NULL OR longitude IS NULL)");
}

function osm_import_uploaded_gps($image)
{
  global $conf;

  if (empty($conf['use_exif']))
  {
    return;
  }
  $id = (int) $image['id'];
  $missing = pwg_db_fetch_assoc(pwg_query('SELECT id,path FROM '.IMAGES_TABLE
    ." WHERE id=$id AND (latitude IS NULL OR longitude IS NULL)"));
  if ($missing)
  {
    $coordinates = osm_read_exif_gps($missing['path']);
    if ($coordinates !== null)
    {
      osm_store_missing_gps($missing, $coordinates);
    }
  }
}
