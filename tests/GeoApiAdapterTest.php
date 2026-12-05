<?php
declare(strict_types=1);

define('PHPWG_ROOT_PATH', __DIR__ . '/../');
define('IMAGES_TABLE', 'pwg_images');
define('IMAGE_CATEGORY_TABLE', 'pwg_image_category');
$_SERVER['REQUEST_METHOD'] = 'POST';
$GLOBALS['user'] = ['id' => 1, 'status' => 'admin', 'level' => 8];
define('WS_TYPE_ID', 50); // Core constant stub for isolated registration test.

class PwgError
{
    public int $code;
    public function __construct(int $code, string $message)
    {
        $this->code = $code;
    }
}
class FakePiwigoServer
{
    public array $methods = [];
    public function addMethod($name, $callback, $params, $description, $include, $options): void
    {
        $this->methods[$name] = ['callback' => $callback, 'params' => $params, 'options' => $options];
    }
}
$GLOBALS['is_admin'] = false;
$GLOBALS['queries'] = [];
$GLOBALS['image_exists'] = true;
$GLOBALS['conf'] = ['db_base'=>'local_test'];
$GLOBALS['lock_available'] = true;
function pwg_db_fetch_row($result): array { return [$GLOBALS['lock_available'] ? 1 : 0]; }
function query2array(string $query): array {
    return [['id'=>5,'path'=>'./camera.jpg','latitude'=>'0','longitude'=>'0']];
}
function is_admin(): bool { return $GLOBALS['is_admin']; }
function calculate_permissions($id, $status): string { return '7'; }
function get_pwg_token(): string { return 'test-token-only'; }
function pwg_query(string $query)
{
    $GLOBALS['queries'][] = $query;
    return true;
}
function pwg_db_num_rows($result): int { return $GLOBALS['image_exists'] ? 1 : 0; }

require_once __DIR__ . '/../include/ws_geo_write.inc.php';

$server = new FakePiwigoServer();
osm_register_geo_write_method([$server]);
$registration = $server->methods['osm.geo.setCoordinates'] ?? null;
if ($registration === null || $registration['options'] !== ['admin_only' => true, 'post_only' => true]) {
    throw new RuntimeException('Method registration is not admin/post only.');
}

function checkStatus($response, int $code, string $context): void
{
    if (!$response instanceof PwgError || $response->code !== $code) {
        throw new RuntimeException($context);
    }
}
function resetRequests(): void { $GLOBALS['queries'] = []; }

$params = ['image_id' => '5', 'operation' => 'set', 'latitude' => '0', 'longitude' => '0', 'pwg_token' => 'test-token-only'];
checkStatus(osm_ws_geo_write($params, $server), 403, 'Guest must be forbidden');
if ($GLOBALS['queries'] !== []) { throw new RuntimeException('Guest reached database'); }

$GLOBALS['is_admin'] = true;
resetRequests();
foreach (['api_key', 'ws_session_login_api_key'] as $loginMethod) {
    $_SESSION['connected_with'] = $loginMethod;
    checkStatus(osm_ws_geo_write($params, $server), 403, 'API-key session rejected');
}
if ($GLOBALS['queries'] !== []) { throw new RuntimeException('API-key session reached database'); }
unset($_SESSION['connected_with']);
resetRequests();
checkStatus(osm_ws_geo_write(array_merge($params, ['pwg_token' => 'bad']), $server), 403, 'Invalid CSRF');
checkStatus(osm_ws_geo_write(array_merge($params, ['pwg_token' => null]), $server), 403, 'Missing CSRF');
if ($GLOBALS['queries'] !== []) { throw new RuntimeException('CSRF failure reached database'); }

resetRequests();
checkStatus(osm_ws_geo_write(array_merge($params, ['latitude' => '91']), $server), 400, 'Latitude out of range');
checkStatus(osm_ws_geo_write(array_merge($params, ['image_id' => '5 OR 1=1']), $server), 400, 'SQL-like ID rejected');
if ($GLOBALS['queries'] !== []) { throw new RuntimeException('Invalid input reached database'); }

$GLOBALS['image_exists'] = false;
resetRequests();
checkStatus(osm_ws_geo_write($params, $server), 404, 'Missing image');
if (count($GLOBALS['queries']) !== 1) { throw new RuntimeException('Missing image was updated'); }

resetRequests();
try {
    osm_save_photo_coordinates([5, 6], ['operation' => 'delete'], 'test-token-only');
    throw new LogicException('A batch with an inaccessible photo must not write');
} catch (RuntimeException $exception) {
    if ($exception->getCode() !== 404 || count($GLOBALS['queries']) !== 1) {
        throw new LogicException('A batch must authorize every photo before writing');
    }
}

$GLOBALS['image_exists'] = true;
resetRequests();
$success = osm_ws_geo_write($params, $server);
if (!is_array($success) || $success['updated'] !== 0) {
    throw new RuntimeException('An existing equator position must be preserved');
}
foreach ($GLOBALS['queries'] as $query) {
    if (str_starts_with($query, 'UPDATE')) throw new RuntimeException('Camera coordinates overwritten');
}
checkStatus(osm_ws_geo_write(['image_id'=>5,'operation'=>'delete','pwg_token'=>'test-token-only'], $server),
    409, 'Batch API cannot erase a camera position');
$GLOBALS['lock_available'] = false;
checkStatus(osm_ws_geo_write($params, $server), 409, 'Concurrent writer failure surfaced');
echo 'OK: GeoApiAdapterTest' . PHP_EOL;
