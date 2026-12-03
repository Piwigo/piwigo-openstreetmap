<?php
defined('PHPWG_ROOT_PATH') or die('Hacking attempt!');

function osm_overview_gpx_rows($source, $after, $limit)
{
    $rows = array();
    foreach ($source['filters'] as $filter)
    {
        $rows = array_merge($rows, query2array('SELECT DISTINCT i.id, i.path, i.name, i.file'
            .$source['sql'].' AND '.$filter." AND i.id > $after AND LOWER(RIGHT(i.path, 4)) = '.gpx'"
            .' ORDER BY i.id LIMIT '.($limit - count($rows))));
        if (count($rows) === $limit)
        {
            break;
        }
    }
    return $rows;
}

function osm_overview_gpx_segments($relative_path)
{
    global $conf;

    $path = realpath(PHPWG_ROOT_PATH.$relative_path);
    if ($path === false || !is_file($path) || !is_readable($path))
    {
        return array();
    }

    // Load only local originals in Piwigo's media directories.
    $media_roots = array(PHPWG_ROOT_PATH.($conf['upload_dir'] ?? './upload'), PHPWG_ROOT_PATH.'galleries');
    $allowed = false;
    foreach ($media_roots as $media_root)
    {
        $root = realpath($media_root);
        if ($root !== false && strpos($path, rtrim($root, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR) === 0)
        {
            $allowed = true;
            break;
        }
    }
    if (!$allowed)
    {
        return array();
    }

    // Bound the file size and number of vertices before returning geometry.
    $max_bytes = 2 * 1024 * 1024;
    $xml = @file_get_contents($path, false, null, 0, $max_bytes + 1);
    if ($xml === false || $xml === '' || strlen($xml) > $max_bytes)
    {
        return array();
    }
    $document = new DOMDocument();
    $document->resolveExternals = false;
    $document->substituteEntities = false;
    if (!$document->loadXML($xml, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING)
        || $document->doctype !== null || $document->documentElement->localName !== 'gpx')
    {
        return array();
    }

    $xpath = new DOMXPath($document);
    $segments = array();
    $count = 0;
    foreach ($xpath->query('/*/*[local-name()="trk"]/*[local-name()="trkseg"] | /*/*[local-name()="rte"]') as $segment)
    {
        $point_name = $segment->localName === 'rte' ? 'rtept' : 'trkpt';
        $line = array();
        foreach ($xpath->query('./*[local-name()="'.$point_name.'"]', $segment) as $point)
        {
            if (++$count > 20000)
            {
                return array();
            }
            $latitude = filter_var($point->getAttribute('lat'), FILTER_VALIDATE_FLOAT);
            $longitude = filter_var($point->getAttribute('lon'), FILTER_VALIDATE_FLOAT);
            if ($latitude === false || $longitude === false || abs($latitude) > 90 || abs($longitude) > 180)
            {
                // Never join the points on either side of an invalid point.
                if (count($line) > 1)
                {
                    $segments[] = $line;
                }
                $line = array();
                continue;
            }
            $line[] = array($latitude, $longitude);
        }
        if (count($line) > 1)
        {
            $segments[] = $line;
        }
    }
    return $segments;
}

function osm_overview_gpx_page($source, $after)
{
    $limit = 4;
    $rows = osm_overview_gpx_rows($source, $after, $limit + 1);
    $has_more = count($rows) > $limit;
    $tracks = array();
    $skipped = 0;
    foreach (array_slice($rows, 0, $limit) as $row)
    {
        $after = (int) $row['id'];
        $segments = osm_overview_gpx_segments($row['path']);
        if ($segments)
        {
            $tracks[] = array('name' => $row['name'] ?: $row['file'], 'segments' => $segments);
        }
        else
        {
            $skipped++;
        }
    }
    return array('tracks' => $tracks, 'next' => $has_more ? $after : null, 'skipped' => $skipped);
}
