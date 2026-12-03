<?php
/***********************************************
* File      :   admin_config.php
* Project   :   piwigo-openstreetmap
* Descr     :   Install / Uninstall method
*
* Created   :   28.05.2013
*
* Copyright 2013-2016 <xbgmsharp@gmail.com>
*
* This program is free software: you can redistribute it and/or modify
* it under the terms of the GNU General Public License as published by
* the Free Software Foundation, either version 3 of the License, or
* (at your option) any later version.
*
* This program is distributed in the hope that it will be useful,
* but WITHOUT ANY WARRANTY; without even the implied warranty of
* MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
* GNU General Public License for more details.
*
* You should have received a copy of the GNU General Public License
* along with this program.  If not, see <http://www.gnu.org/licenses/>.
*
************************************************/

defined('PHPWG_ROOT_PATH') or die('Hacking attempt!');
check_status(ACCESS_ADMINISTRATOR);
require_once dirname(__DIR__).'/include/functions_map.php';
require_once dirname(__DIR__).'/include/map_preferences.inc.php';

load_language('plugin.lang', OSM_PATH);
$settings = $conf['osm_conf'];
$providers = array_map(static function ($source) {
    return l10n($source[0]);
}, osm_tile_providers());
$banner_modes = array(
    'off' => l10n('OSM_BANNER_OFF'),
    'all' => l10n('OSM_BANNER_ALL'),
    'selected' => l10n('OSM_BANNER_SELECTED'),
);

if (isset($_POST['submit']))
{
    check_pwg_token();
    try
    {
        $provider = $_POST['osm_baselayer'] ?? null;
        $banner_mode = $_POST['osm_banner_mode'] ?? null;
        if (!is_string($provider) || !isset($providers[$provider])
            || !is_string($banner_mode) || !isset($banner_modes[$banner_mode]))
        {
            throw new InvalidArgumentException(l10n('OSM_SETTINGS_INVALID'));
        }

        $text = array();
        foreach (array('osm_right_link', 'osm_left_link', 'osm_custombaselayer', 'osm_custombaselayerurl') as $field)
        {
            $value = $_POST[$field] ?? '';
            if (!is_string($value) || preg_match('/[\x00-\x1F\x7F]/', $value))
            {
                throw new InvalidArgumentException(l10n('OSM_SETTINGS_INVALID'));
            }
            $text[$field] = trim(stripslashes($value));
        }

        if ($provider === 'custom')
        {
            $url = $text['osm_custombaselayerurl'];
            $example = strtr($url, array('{x}' => '1', '{y}' => '1', '{z}' => '1', '{s}' => 'a'));
            $parts = parse_url($example);
            if (!preg_match('~^https?://~i', $url)
                || !str_contains($url, '{z}') || !str_contains($url, '{x}') || !str_contains($url, '{y}')
                || strpbrk($example, "{}<>\"'\\") !== false || !filter_var($example, FILTER_VALIDATE_URL)
                || isset($parts['user']) || isset($parts['pass']))
            {
                throw new InvalidArgumentException(l10n('OSM_SETTINGS_TILE_URL_INVALID'));
            }
            if ($text['osm_custombaselayer'] === '')
            {
                throw new InvalidArgumentException(l10n('OSM_SETTINGS_TILE_CREDIT_REQUIRED'));
            }
        }

        $numbers = array();
        foreach (array(
            'osm_height' => array('min_range' => 120),
            'osm_zoom' => array('min_range' => 1, 'max_range' => 18),
            'osm_gpx_height' => array('min_range' => 1),
            'osm_gpx_width' => array('min_range' => 1),
            'osm_batch_global_height' => array('min_range' => 1),
            'osm_batch_unit_height' => array('min_range' => 1),
        ) as $field => $limits)
        {
            $number = filter_var($_POST[$field] ?? null, FILTER_VALIDATE_INT, array('options' => $limits));
            if ($number === false)
            {
                throw new InvalidArgumentException(l10n('OSM_SETTINGS_SIZE_INVALID'));
            }
            $numbers[$field] = $number;
        }

        $flags = array();
        foreach (array('osm_right_panel', 'osm_showosm', 'osm_showlatlon', 'osm_left_menu', 'osm_noworldwarp') as $field)
        {
            $flag = filter_var($_POST[$field] ?? false, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($flag === null)
            {
                throw new InvalidArgumentException(l10n('OSM_SETTINGS_INVALID'));
            }
            $flags[$field] = $flag;
        }

        $albums = osm_banner_albums($settings['category_description'] ?? array());
        if ($banner_mode === 'selected')
        {
            $selection = $_POST['osm_banner_albums'] ?? array();
            if (!is_array($selection) || !$selection)
            {
                throw new InvalidArgumentException(l10n('OSM_SETTINGS_ALBUM_REQUIRED'));
            }
            $ids = array();
            foreach ($selection as $value)
            {
                $id = filter_var($value, FILTER_VALIDATE_INT, array('options' => array('min_range' => 1)));
                if ($id === false)
                {
                    throw new InvalidArgumentException(l10n('OSM_SETTINGS_INVALID'));
                }
                $ids[$id] = $id;
            }
            $albums = array_map('intval', query2array('SELECT id FROM '.CATEGORIES_TABLE
                .' WHERE id IN ('.implode(',', $ids).') ORDER BY id', null, 'id'));
            if (count($albums) !== count($ids))
            {
                throw new InvalidArgumentException(l10n('OSM_SETTINGS_INVALID'));
            }
        }

        $changes = array(
            'right_panel' => array(
                'enabled' => $flags['osm_right_panel'],
                'height' => $numbers['osm_height'],
                'zoom' => $numbers['osm_zoom'],
                'link' => $text['osm_right_link'],
                'showosm' => $flags['osm_showosm'],
                'showlatlon' => $flags['osm_showlatlon'],
            ),
            'left_menu' => array('overview_enabled' => $flags['osm_left_menu'], 'link' => $text['osm_left_link']),
            'category_description' => array('banner_mode' => $banner_mode, 'banner_albums' => $albums),
            'map' => array('baselayer' => $provider, 'noworldwarp' => $flags['osm_noworldwarp']),
            'gpx' => array('height' => $numbers['osm_gpx_height'], 'width' => $numbers['osm_gpx_width']),
            'batch' => array('global_height' => $numbers['osm_batch_global_height'], 'unit_height' => $numbers['osm_batch_unit_height']),
        );
        if ($provider === 'custom')
        {
            $changes['map']['custombaselayer'] = $text['osm_custombaselayer'];
            $changes['map']['custombaselayerurl'] = $text['osm_custombaselayerurl'];
        }
        foreach ($changes as $group => $values)
        {
            $settings[$group] = array_replace($settings[$group] ?? array(), $values);
        }
        conf_update_param('osm_conf', $settings, true);
        $page['infos'][] = l10n('Your configuration settings are saved');
    }
    catch (InvalidArgumentException $exception)
    {
        $page['errors'][] = $exception->getMessage();
    }
}

$photo = $settings['right_panel'] ?? array();
$menu = $settings['left_menu'] ?? array();
$album = $settings['category_description'] ?? array();
$map = $settings['map'] ?? array();
display_select_cat_wrapper(
    'SELECT id, name, uppercats, global_rank FROM '.CATEGORIES_TABLE,
    osm_banner_albums($album),
    'osm_banner_albums'
);
$template->assign(array(
    'OSM_SETTINGS_PHOTO' => array(
        'enabled' => filter_var($photo['enabled'] ?? false, FILTER_VALIDATE_BOOLEAN),
        'height' => max(120, (int) ($photo['height'] ?? 240)),
        'zoom' => min(18, max(1, (int) ($photo['zoom'] ?? 12))),
        'link' => $photo['link'] ?? '',
        'coordinates' => filter_var($photo['showlatlon'] ?? true, FILTER_VALIDATE_BOOLEAN),
        'overview' => filter_var($photo['showosm'] ?? true, FILTER_VALIDATE_BOOLEAN),
    ),
    'OSM_SETTINGS_MENU' => array('enabled' => osm_overview_menu_enabled($settings), 'label' => $menu['link'] ?? ''),
    'OSM_SETTINGS_MAP' => $map + array('baselayer' => 'mapnik', 'custombaselayer' => '', 'custombaselayerurl' => ''),
    'OSM_SETTINGS_NOWRAP' => filter_var($map['noworldwarp'] ?? false, FILTER_VALIDATE_BOOLEAN),
    'OSM_SETTINGS_BANNER_MODE' => osm_banner_mode($album),
    'OSM_SETTINGS_BANNER_MODES' => $banner_modes,
    'OSM_SETTINGS_PROVIDERS' => $providers,
    'OSM_SETTINGS_ZOOM' => array_combine(range(1, 18), range(1, 18)),
    'OSM_SETTINGS_GPX' => $settings['gpx'] ?? array(),
    'OSM_SETTINGS_BATCH' => $settings['batch'] ?? array(),
    'OSM_PATH' => OSM_PATH,
    'PWG_TOKEN' => get_pwg_token(),
));
