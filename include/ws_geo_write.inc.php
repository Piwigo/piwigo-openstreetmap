<?php
declare(strict_types=1);

if (!defined('PHPWG_ROOT_PATH')) {
    return;
}

require_once dirname(__DIR__) . '/src/Geo/Coordinates.php';
require_once dirname(__DIR__) . '/src/Geo/GeoWriteInput.php';

use Lfflr\PiwigoOpenStreetMap\Geo\GeoWriteInput;

function osm_register_geo_write_method($event): void
{
    [$service] = $event;
    $service->addMethod(
        'osm.geo.setCoordinates',
        'osm_ws_geo_write',
        [
            'image_id' => ['type' => WS_TYPE_ID],
            'operation' => [],
            'latitude' => ['default' => null],
            'longitude' => ['default' => null],
            'pwg_token' => ['default' => ''],
        ],
        'Update or remove photo GPS coordinates from an administrator browser session.',
        '',
        ['admin_only' => true, 'post_only' => true]
    );
}

function osm_ws_geo_write($params, $service)
{
    $payload = array_filter([
        'operation' => $params['operation'] ?? null,
        'latitude' => $params['latitude'] ?? null,
        'longitude' => $params['longitude'] ?? null,
    ], static function ($value) { return $value !== null; });

    try {
        $count = osm_save_photo_coordinates([$params['image_id'] ?? null], $payload, $params['pwg_token'] ?? null);
    } catch (RuntimeException $error) {
        return new PwgError($error->getCode(), $error->getMessage());
    }

    return ['image_id' => (int) $params['image_id'], 'operation' => $payload['operation'], 'updated' => $count];
}

function osm_geo_form_payload($latitude, $longitude, bool $erase = false): array
{
    if ($erase || (is_string($latitude) && is_string($longitude) && trim($latitude) === '' && trim($longitude) === '')) {
        return ['operation' => 'delete'];
    }

    return ['operation' => 'set', 'latitude' => $latitude, 'longitude' => $longitude];
}

function osm_geo_photo_access_condition(): string
{
    global $user;

    // Admin pages may skip loading the public-gallery permission cache.
    $forbiddenAlbums = calculate_permissions((int) $user['id'], $user['status']);
    // Administrators can edit unassigned photos and photos in at least one album they can access.
    return 'i.level <= '.(int) $user['level'].' AND (
        NOT EXISTS (SELECT 1 FROM '.IMAGE_CATEGORY_TABLE.' AS ic WHERE ic.image_id = i.id)
        OR EXISTS (SELECT 1 FROM '.IMAGE_CATEGORY_TABLE.' AS ic WHERE ic.image_id = i.id AND ic.category_id NOT IN ('.$forbiddenAlbums.'))
    )';
}

/** Save one coordinate pair for a complete selection, after authorizing every photo. */
function osm_save_photo_coordinates(array $photoIds, array $payload, $token, bool $correct = false): int
{
    if (
        ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST'
        || defined('PWG_API_KEY_REQUEST')
        || in_array($_SESSION['connected_with'] ?? '', ['api_key', 'ws_session_login_api_key'], true)
        || !is_admin()
    ) {
        throw new RuntimeException('This operation requires an administrator browser session', 403);
    }
    if (!is_string($token) || $token === '' || !hash_equals(get_pwg_token(), $token)) {
        throw new RuntimeException('Invalid or missing security token', 403);
    }
    if (!$photoIds) {
        throw new RuntimeException('Invalid coordinate request', 400);
    }

    $ids = [];
    try {
        $request = GeoWriteInput::fromPayload(['image_id' => reset($photoIds)] + $payload);
        foreach ($photoIds as $photoId) {
            $id = GeoWriteInput::parseImageId($photoId);
            $ids[$id] = $id;
        }
    } catch (InvalidArgumentException $exception) {
        throw new RuntimeException('Invalid coordinate request', 400, $exception);
    }

    $selection = 'i.id IN ('.implode(',', $ids).') AND '.osm_geo_photo_access_condition();
    $result = pwg_query('SELECT i.id FROM '.IMAGES_TABLE.' AS i WHERE '.$selection);
    if (!$result) {
        throw new RuntimeException('Could not save image coordinates', 500);
    }
    if (pwg_db_num_rows($result) !== count($ids)) {
        throw new RuntimeException('Image not found', 404);
    }

    if (!$request->coordinates() && !$correct) throw new RuntimeException('Correct existing GPS in the photo editor',409);
    require_once __DIR__.'/gps_original.php';
    return osm_write_gps_originals($request->coordinates(),$ids,$correct && count($ids)===1);
}
