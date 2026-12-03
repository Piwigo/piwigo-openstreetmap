<?php
defined('PHPWG_ROOT_PATH') or die('Hacking attempt!');

function osm_overview_menu_enabled($settings)
{
    $legacy = filter_var($settings['left_menu']['enabled'] ?? false, FILTER_VALIDATE_BOOLEAN)
        || filter_var($settings['main_menu']['enabled'] ?? false, FILTER_VALIDATE_BOOLEAN);
    return filter_var($settings['left_menu']['overview_enabled'] ?? $legacy, FILTER_VALIDATE_BOOLEAN);
}

function osm_banner_mode($settings)
{
    $mode = $settings['banner_mode'] ?? null;
    if (in_array($mode, array('off', 'all', 'selected'), true))
    {
        return $mode;
    }
    if (isset($settings['banner_albums']))
    {
        return empty($settings['banner_albums']) ? 'off' : 'selected';
    }
    return filter_var($settings['enabled'] ?? false, FILTER_VALIDATE_BOOLEAN) ? 'all' : 'off';
}

function osm_banner_albums($settings)
{
    return is_array($settings['banner_albums'] ?? null) ? array_map('intval', $settings['banner_albums']) : array();
}
