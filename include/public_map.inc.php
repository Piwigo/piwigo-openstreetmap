<?php
defined('PHPWG_ROOT_PATH') or die('Hacking attempt!');

require_once __DIR__.'/functions_map.php';

function osm_public_map_options($config)
{
    $provider = $config['baselayer'] ?? 'mapnik';
    $attribution = osmcopyright(false, false, false, $provider, '');
    if ($provider === 'custom' && !empty($config['custombaselayer']))
    {
        $attribution = htmlspecialchars($config['custombaselayer'], ENT_QUOTES, 'UTF-8');
    }

    return array(
        'tiles' => osm_tile_url($provider, $config['custombaselayerurl'] ?? ''),
        'attribution' => $attribution,
        'noWrap' => filter_var($config['noworldwarp'] ?? false, FILTER_VALIDATE_BOOLEAN),
    );
}

function osm_public_map_json($data)
{
    return json_encode($data, JSON_HEX_TAG | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
}

function osm_public_overview_url($index_url, $scope)
{
    return add_url_params(html_entity_decode($index_url, ENT_QUOTES, 'UTF-8'),
        array('osm_overview' => $scope), '&').'#osm-overview';
}

function osm_public_menu_link($menu)
{
    global $conf;

    if (is_a_guest() || $menu[0]->get_id() !== 'menubar' || !($block = $menu[0]->get_block('mbMenu')))
    {
        return;
    }
    load_language('plugin.lang', OSM_PATH);
    $title = l10n('OSM_OVERVIEW');
    $label = trim($conf['osm_conf']['left_menu']['link'] ?? '');
    if ($label === '' || strcasecmp($label, 'OSWorldMap') === 0)
    {
        $label = $title;
    }
    $block->data['osm'] = array(
        'URL' => htmlspecialchars(osm_public_overview_url(make_index_url(array('section' => 'categories')), 'all'), ENT_QUOTES, 'UTF-8'),
        'TITLE' => htmlspecialchars($title, ENT_QUOTES, 'UTF-8'),
        'NAME' => htmlspecialchars($label, ENT_QUOTES, 'UTF-8'),
        'REL' => 'data-ajax="false"',
    );
}
