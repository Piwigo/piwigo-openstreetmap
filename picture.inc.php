<?php
defined('PHPWG_ROOT_PATH') or die('Hacking attempt!');

if (filter_var($conf['osm_conf']['right_panel']['enabled'] ?? false, FILTER_VALIDATE_BOOLEAN))
{
    add_event_handler('loc_end_picture', 'osm_render_photo_location');
}

function osm_render_photo_location()
{
    global $template, $page, $conf;

    $image_id = (int) ($page['image_id'] ?? 0);
    if (!$image_id)
    {
        return;
    }

    // The picture controller has already checked access to this photo.
    $photo = pwg_db_fetch_assoc(pwg_query('SELECT latitude, longitude FROM '.IMAGES_TABLE.'
        WHERE id='.$image_id.' AND latitude BETWEEN -90 AND 90 AND longitude BETWEEN -180 AND 180'));
    if (!$photo)
    {
        return;
    }

    require_once __DIR__.'/include/public_map.inc.php';
    require_once __DIR__.'/include/tag_sync.php';
    load_language('plugin.lang', OSM_PATH);
    $settings = $conf['osm_conf']['right_panel'];
    $heading = trim($settings['link'] ?? '');
    if ($heading === '' || strcasecmp($heading, 'Location') === 0)
    {
        $heading = l10n('OSM_PHOTO_LOCATION');
    }
    $album = $page['category'] ?? null;
    $overview = $album
        ? osm_public_overview_url(make_index_url(array('section' => 'categories', 'category' => $album)), 'album')
        : (is_a_guest() ? null : osm_public_overview_url(make_index_url(array('section' => 'categories')), 'all'));

    $template->set_filename('osm_photo_location', __DIR__.'/template/osm-picture.tpl');
    $template->assign(array(
        'OSM_MAP_ASSETS' => embellish_url(get_gallery_home_url().OSM_PATH),
        'OSM_PHOTO_HEADING' => $heading,
        'OSM_PHOTO_ADDRESS' => osm_photo_address_text($photo),
        'OSM_PHOTO_HEIGHT' => max(120, (int) ($settings['height'] ?? 240)),
        'OSM_PHOTO_COORDINATES' => filter_var($settings['showlatlon'] ?? true, FILTER_VALIDATE_BOOLEAN)
            ? $photo['latitude'].', '.$photo['longitude'] : null,
        'OSM_PHOTO_OVERVIEW' => filter_var($settings['showosm'] ?? true, FILTER_VALIDATE_BOOLEAN) ? $overview : null,
        'OSM_PHOTO_DATA' => osm_public_map_json(array(
            'position' => array((float) $photo['latitude'], (float) $photo['longitude']),
            'zoom' => min(18, max(1, (int) ($settings['zoom'] ?? 12))),
            'label' => $heading,
        ) + osm_public_map_options($conf['osm_conf']['map'] ?? array())),
    ));

    // Smart Pocket renders ELEMENT_CONTENT and has no PLUGIN_PICTURE_AFTER slot.
    $slot = get_themeconf('mobile') ? 'ELEMENT_CONTENT' : 'PLUGIN_PICTURE_AFTER';
    $template->concat($slot, $template->parse('osm_photo_location', true));
}
