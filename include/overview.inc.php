<?php
defined('PHPWG_ROOT_PATH') or die('Hacking attempt!');

require_once __DIR__.'/public_map.inc.php';
require_once __DIR__.'/map_preferences.inc.php';
require_once __DIR__.'/overview_gpx.inc.php';

function osm_overview_forbidden_categories(): string
{
    global $user;
    static $forbidden = null;

    // Permission changes through Piwigo's API may leave its user cache stale.
    return $forbidden ??= calculate_permissions((int) $user['id'], $user['status']);
}

function osm_refresh_overview_permissions(): void
{
    global $user;

    if (isset($_GET['osm_overview']) || isset($_GET['osm_overview_data']) || isset($_GET['osm_overview_tracks']))
    {
        if (is_a_guest() && in_array('all', array($_GET['osm_overview'] ?? null,
            $_GET['osm_overview_data'] ?? null, $_GET['osm_overview_tracks'] ?? null), true))
        {
            http_response_code(403);
            header('Cache-Control: private, no-store');
            exit;
        }
        // Piwigo builds the current selection after init using this list.
        $user['forbidden_categories'] = osm_overview_forbidden_categories();
    }
}

/**
 * The selection is provided by Piwigo after it has resolved the current index
 * context. Album scopes ignore temporary display filters and check access per link.
 */
function osm_overview_source($scope, $page)
{
    global $user;
    $forbidden = osm_overview_forbidden_categories();

    switch ($scope)
    {
        case 'selection':
            $ids = array_unique(array_map('intval', $page['items'] ?? array()));
            sort($ids, SORT_NUMERIC);
            // Bound the SQL list and use the image primary key before grouping memberships.
            $filters = array_map(static function ($batch) {
                return 'i.id IN ('.implode(',', $batch).')';
            }, array_chunk($ids, 12000));
            break;
        case 'album':
            $album = (int) ($page['category']['id'] ?? 0);
            if (!$album)
            {
                return null;
            }
            $filters = array('c.id='.$album);
            break;
        case 'parent':
            $parent = (int) ($page['category']['id_uppercat'] ?? 0);
            if (!$parent || in_array((string) $parent, explode(',', $forbidden), true))
            {
                return null;
            }
            $filters = array("FIND_IN_SET($parent, c.uppercats) > 0");
            break;
        case 'all':
            $filters = array('1=1');
            break;
        default:
            return null;
    }

    $level = (int) $user['level'];
    return array(
        'filters' => $filters,
        'sql' => ' FROM '.IMAGES_TABLE.' i
            JOIN '.IMAGE_CATEGORY_TABLE.' ic ON ic.image_id = i.id
            JOIN '.CATEGORIES_TABLE.' c ON c.id = ic.category_id
            WHERE i.level <= '.$level.' AND c.id NOT IN ('.$forbidden.')',
    );
}

function osm_overview_extent($source)
{
    $extent = null;
    foreach ($source['filters'] as $filter)
    {
        $row = pwg_db_fetch_row(pwg_query('SELECT MIN(i.latitude), MIN(i.longitude),
            MAX(i.latitude), MAX(i.longitude)'.$source['sql'].' AND '.$filter.'
              AND i.latitude BETWEEN -90 AND 90 AND i.longitude BETWEEN -180 AND 180'));
        if ($row[0] === null)
        {
            continue;
        }
        $coordinates = array_map('floatval', $row);
        $extent = $extent === null ? $coordinates : array(
            min($extent[0], $coordinates[0]), min($extent[1], $coordinates[1]),
            max($extent[2], $coordinates[2]), max($extent[3], $coordinates[3]),
        );
    }
    return $extent;
}

function osm_overview_viewport($value)
{
    if (!is_string($value)
        || !preg_match('/^-?\d{1,3}(?:\.\d{1,6})?(?:,-?\d{1,3}(?:\.\d{1,6})?){3}$/D', $value))
    {
        return null;
    }
    $bounds = array_map('floatval', explode(',', $value));
    list($south, $west, $north, $east) = $bounds;
    if ($south < -90 || $north > 90 || $south >= $north
        || abs($west) > 180 || abs($east) > 180 || $west === $east)
    {
        return null;
    }
    return $bounds;
}

function osm_overview_markers($scope, $source, $bounds, $after, $gallery = false)
{
    list($south, $west, $north, $east) = array_map(static function ($coordinate) {
        return sprintf('%.6F', $coordinate);
    }, $bounds);
    $longitude = $bounds[1] < $bounds[3]
        ? "i.longitude BETWEEN $west AND $east"
        : "(i.longitude >= $west OR i.longitude <= $east)";
    $viewport = " AND i.id > $after AND i.latitude BETWEEN $south AND $north
        AND i.longitude BETWEEN -180 AND 180 AND $longitude";
    $limit = $gallery ? 25 : 1000;
    $photos = array();
    $last = null;
    foreach ($source['filters'] as $filter)
    {
        // A photo has at most one membership within a single album.
        $category = $scope === 'album' ? 'c.id' : 'MIN(c.id)';
        $group = $scope === 'album' ? '' : ' GROUP BY i.id';
        $memberships = 'SELECT i.id AS image_id, '.$category.' AS category_id'
            .$source['sql'].' AND '.$filter.$viewport.$group
            .' ORDER BY i.id LIMIT '.($limit - count($photos) + 1);
        $result = pwg_query('SELECT i.id, i.latitude, i.longitude, i.name, i.file,
            '.($gallery ? 'i.path, i.representative_ext, i.width, i.height, i.rotation,' : '').'
            album.id AS category_id, album.name AS category_name, album.permalink
            FROM ('.$memberships.') visible
            JOIN '.IMAGES_TABLE.' i ON i.id = visible.image_id
            JOIN '.CATEGORIES_TABLE.' album ON album.id = visible.category_id
            ORDER BY i.id');
        while ($photo = pwg_db_fetch_assoc($result))
        {
            if (count($photos) === $limit)
            {
                return array('photos' => $photos, 'next' => $last);
            }
            $last = (int) $photo['id'];
            $item = array(
                (float) $photo['latitude'],
                (float) $photo['longitude'],
                $photo['name'] ?: $photo['file'],
                html_entity_decode(make_picture_url(array(
                    'image_id' => $photo['id'],
                    'image_file' => $photo['file'],
                    'category' => array(
                        'id' => $photo['category_id'],
                        'name' => $photo['category_name'],
                        'permalink' => $photo['permalink'],
                    ),
                )), ENT_QUOTES, 'UTF-8'),
            );
            if ($gallery) $item[] = DerivativeImage::thumb_url($photo);
            $photos[] = $item;
        }
    }
    return array('photos' => $photos, 'next' => null);
}

function osm_serve_overview_data()
{
    global $page;

    $tracks = array_key_exists('osm_overview_tracks', $_GET);
    if (!$tracks && !array_key_exists('osm_overview_data', $_GET))
    {
        return;
    }
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: private, no-store');
    if ($_SERVER['REQUEST_METHOD'] !== 'GET')
    {
        header('Allow: GET');
        http_response_code(405);
        echo '{}';
        exit;
    }
    $scope = $_GET[$tracks ? 'osm_overview_tracks' : 'osm_overview_data'];
    $source = is_string($scope) ? osm_overview_source($scope, $page) : null;
    $bounds = $tracks ? null : osm_overview_viewport($_GET['osm_view'] ?? null);
    $after = filter_var($_GET['osm_after'] ?? '0', FILTER_VALIDATE_INT, array('options' => array('min_range' => 0)));
    if ($source === null || (!$tracks && $bounds === null) || $after === false)
    {
        http_response_code(400);
        echo '{}';
        exit;
    }
    $data = $tracks ? osm_overview_gpx_page($source, $after) : osm_overview_markers($scope, $source, $bounds, $after, ($_GET['osm_gallery'] ?? '') === '1');
    echo json_encode($data,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
    exit;
}

function osm_render_overview()
{
    global $conf, $page, $template, $user;

    load_language('plugin.lang', OSM_PATH);
    $scopes = array(
        'selection' => l10n('OSM_OVERVIEW_SELECTION'),
        'album' => l10n('OSM_OVERVIEW_ALBUM'),
        'parent' => l10n('OSM_OVERVIEW_PARENT'),
        'all' => l10n('OSM_OVERVIEW_ALL'),
    );
    if (is_a_guest()) unset($scopes['all']);
    if (empty($page['items']))
    {
        unset($scopes['selection']);
    }
    if (empty($page['category']['id']))
    {
        unset($scopes['album']);
    }
    $parent = $page['category']['id_uppercat'] ?? null;
    if (!$parent || in_array((string) $parent, explode(',', $user['forbidden_categories'] ?? ''), true))
    {
        unset($scopes['parent']);
    }

    $index_url = html_entity_decode(duplicate_index_url(array(), array('start')), ENT_QUOTES, 'UTF-8');
    $links = array();
    foreach ($scopes as $scope => $label)
    {
        $links[$scope] = array(
            'label' => $label,
            'url' => osm_public_overview_url($index_url, $scope),
        );
    }
    $requested = $_GET['osm_overview'] ?? null;
    $active = is_string($requested) && isset($links[$requested]) ? $requested : null;
    $album_settings = $conf['osm_conf']['category_description'] ?? array();
    $banner_mode = osm_banner_mode($album_settings);
    $banner = $active === null && isset($links['album']) && !isset($page['combined_categories'])
        && ($banner_mode === 'all' || ($banner_mode === 'selected'
            && in_array((int) $page['category']['id'], osm_banner_albums($album_settings), true)));
    $entry = isset($links['selection']) ? 'selection' : (isset($links['album']) ? 'album' : 'all');
    if (!isset($links[$entry])) return;
    $title = l10n('OSM_OVERVIEW');
    $mobile = get_themeconf('mobile');
    $action = '<a href="'.htmlspecialchars($links[$entry]['url'], ENT_QUOTES, 'UTF-8')
        .'" class="pwg-state-default pwg-button osm-overview-action" title="'.htmlspecialchars($title, ENT_QUOTES, 'UTF-8')
        .'" data-ajax="false"><span class="pwg-icon pwg-icon-globe" aria-hidden="true"></span><span class="pwg-button-text">'
        .htmlspecialchars($title, ENT_QUOTES, 'UTF-8').'</span></a>';
    if (!$mobile && !is_a_guest())
    {
        $template->concat('PLUGIN_INDEX_ACTIONS', '<li>'.$action.'</li>');
    }
    if ($active === null && !$banner)
    {
        if ($mobile && !is_a_guest())
        {
            $template->concat('CONTENT', '<p>'.$action.'</p>');
        }
        return;
    }

    $scope = $active ?? 'album';
    $source = osm_overview_source($scope, $page);
    $extent = osm_overview_extent($source);
    $has_tracks = (bool) osm_overview_gpx_rows($source, 0, 1);
    if ($banner && $extent === null && !$has_tracks)
    {
        if ($mobile && !is_a_guest())
        {
            $template->concat('CONTENT', '<p>'.$action.'</p>');
        }
        return;
    }
    if ($active !== null)
    {
        $template->clear_assign('THUMBNAILS');
        $template->clear_assign('thumb_navbar');
        $template->clear_assign('SEARCH_ID');
    }
    $template->set_filename('osm_overview', dirname(__DIR__).'/template/osm-overview.tpl');
    $template->assign(array(
        'OSM_OVERVIEW_PATH' => embellish_url(get_gallery_home_url().OSM_PATH),
        'OSM_OVERVIEW_LINKS' => $links,
        'OSM_OVERVIEW_ACTIVE' => $active,
        'OSM_OVERVIEW_BANNER' => $banner,
        'OSM_OVERVIEW_HAS_PHOTOS' => $extent !== null,
        'OSM_OVERVIEW_HAS_TRACKS' => $has_tracks,
        'OSM_OVERVIEW_DATA' => osm_public_map_json(array(
            'extent' => $extent,
            'endpoint' => $extent !== null ? add_url_params($index_url, array('osm_overview_data' => $scope), '&') : null,
            'tracksEndpoint' => $has_tracks ? add_url_params($index_url, array('osm_overview_tracks' => $scope), '&') : null,
        ) + osm_public_map_options($conf['osm_conf']['map'] ?? array())),
    ));
    $template->concat($mobile ? 'CONTENT' : 'PLUGIN_INDEX_CONTENT_BEGIN', $template->parse('osm_overview', true));
}
