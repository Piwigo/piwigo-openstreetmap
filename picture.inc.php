<?php
/***********************************************
* File      :   picture.inc.php
* Project   :   piwigo-openstreetmap
* Descr     :   Display map on right panel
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

include_once( dirname(__FILE__) .'/include/functions_map.php');
if (!empty($conf['osm_conf']['right_panel']['enabled']))
{
    add_event_handler('loc_end_picture', 'osm_render_element_content');
}

function osm_render_element_content()
{
    global $template, $page, $conf;
    load_language('plugin.lang', OSM_PATH);

    if (empty($page['image_id']))
    {
        return;
    }

    // Load coordinates from picture
    $query = 'SELECT latitude,longitude FROM '.IMAGES_TABLE.' WHERE id = \''.$page['image_id'].'\' ;';
    //FIXME LIMIT 1 ?
    $result = pwg_query($query);
    $row = pwg_db_fetch_assoc($result);
    if (!$row or $row['latitude'] === null or $row['longitude'] === null
        or abs((float) $row['latitude']) > 90 or abs((float) $row['longitude']) > 180)
    {
        return;
    }
    $lat = $row['latitude'];
    $lon = $row['longitude'];

    // Load parameter, fallback to default if unset
    $height = isset($conf['osm_conf']['right_panel']['height']) ? $conf['osm_conf']['right_panel']['height'] : '200';
    $zoom = isset($conf['osm_conf']['right_panel']['zoom']) ? $conf['osm_conf']['right_panel']['zoom'] : '12';
    $osmname = isset($conf['osm_conf']['right_panel']['link']) ? $conf['osm_conf']['right_panel']['link'] : 'Location';
    $osmnamecss = isset($conf['osm_conf']['right_panel']['linkcss']) ? $conf['osm_conf']['right_panel']['linkcss'] : '';
    $showosm = isset($conf['osm_conf']['right_panel']['showosm']) ? $conf['osm_conf']['right_panel']['showosm'] : 'true';
    $showlatlon = isset($conf['osm_conf']['right_panel']['showlatlon']) ? $conf['osm_conf']['right_panel']['showlatlon'] : 'true';
    $osmlink="https://openstreetmap.org/?mlat=".$lat."&amp;mlon=".$lon."&zoom=12&layers=M";

    $local_conf = array();
    $local_conf['contextmenu'] = 'false';
    $local_conf['control'] = false;
    $local_conf['img_popup'] = false;
    $local_conf['popup'] = 2;
    $local_conf['center_lat'] = $lat;
    $local_conf['center_lng'] = $lon;
    $local_conf['zoom'] = $zoom;

    $js_data = osm_get_items($page);

    $js = osm_get_js($conf, $local_conf, $js_data);

    // Select the template
    $template->set_filenames(
            array('osm_content' => dirname(__FILE__)."/template/osm-picture.tpl")
    );

    // Assign the template variables
    $template->assign(
        array(
            'OSM_HEIGHT'		=> $height,
            'OSMJS' 		=> $js,
            'OSM_PATH'		=> embellish_url(get_gallery_home_url().OSM_PATH),
            'OSMNAME'		=> $osmname,
            'OSMNAMECSS'	=> $osmnamecss,
            'OSM_BEFORE' => $conf['osm_conf']['right_panel']['add_before'] ?? '',
            'SHOWOSM'		=> $showosm,
            'OSMLINK'		=> $osmlink,
            'SHOWLATLON'	=> $showlatlon,
            'LAT'			=> $lat,
            'LON'			=> $lon,
        )
    );

    $template->concat('PLUGIN_PICTURE_AFTER', $template->parse('osm_content', true));
}
