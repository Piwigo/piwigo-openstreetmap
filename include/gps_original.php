<?php
if (!defined('PHPWG_ROOT_PATH')) return;

function osm_exiftool(array $args)
{
    global $conf;
    $command = (array) ($conf['osm_exiftool'] ?? 'exiftool');
    if (!function_exists('proc_open')) throw new RuntimeException('GPS EXIF write failed',500);
    $process = proc_open(array_merge($command, $args), [0=>['pipe','r'],1=>['pipe','w'],2=>['redirect',1]], $pipes, null, null, ['bypass_shell'=>true]);
    if (!is_resource($process)) throw new RuntimeException('GPS EXIF write failed',500);
    fclose($pipes[0]);
    $output = stream_get_contents($pipes[1]);
    fclose($pipes[1]);
    if (proc_close($process) !== 0) throw new RuntimeException('GPS EXIF write failed',500);
    return $output;
}

function osm_stage_photo_gps($photo, $coords, $correct)
{
    $root = realpath(PHPWG_ROOT_PATH);
    $file = realpath($root.DIRECTORY_SEPARATOR.$photo['path']);
    if (!$correct && ($photo['latitude']!==null || $photo['longitude']!==null)) return null;
    if (!$file || strpos($file,$root.DIRECTORY_SEPARATOR)!==0 || !is_file($file)
        || !in_array(strtolower(pathinfo($file,PATHINFO_EXTENSION)), ['jpg','jpeg'], true)
        || (@getimagesize($file)[2] ?? null)!==IMAGETYPE_JPEG) throw new RuntimeException('Writable JPEG original required',400);
    if (!$correct) {
        $gps = osm_exiftool(['-s3','-GPS:GPSLatitude','-GPS:GPSLongitude',$file]);
        if (trim($gps)!=='') return null;
    }
    $tmp = tempnam(dirname($file),'.osm-');
    try {
        if (!$tmp || dirname($tmp)!==dirname($file) || !copy($file,$tmp)) throw new RuntimeException('GPS EXIF write failed',500);
        $camera = json_decode(osm_exiftool(['-j','-IFD0:Make','-IFD0:Model',$tmp]),true)[0] ?? null;
        if (!is_array($camera)) throw new RuntimeException('GPS EXIF write failed',500);
        $em1 = trim($camera['Model'] ?? '') === 'E-M1' && stripos($camera['Make'] ?? '', 'Olympus') === 0;
        if ($em1) {
            require_once __DIR__.'/olympus_em1_gps.php';
            OsmEm1Gps::write($tmp,$coords);
        }
        if ($coords) {
            $lat = $coords->latitude();
            $lon = $coords->longitude();
            if (!$em1) osm_exiftool(['-overwrite_original','-EXIF:GPSLatitude='.abs($lat),'-EXIF:GPSLatitudeRef='.($lat<0?'S':'N'),
                '-EXIF:GPSLongitude='.abs($lon),'-EXIF:GPSLongitudeRef='.($lon<0?'W':'E'),$tmp]);
            $read = json_decode(osm_exiftool(['-j','-n','-Composite:GPSLatitude','-Composite:GPSLongitude',$tmp]),true)[0] ?? [];
            if (!isset($read['GPSLatitude'],$read['GPSLongitude']) || abs($lat-$read['GPSLatitude'])>0.000001
                || abs($lon-$read['GPSLongitude'])>0.000001) throw new RuntimeException('GPS EXIF write failed',500);
        } else {
            if (!$em1) osm_exiftool(['-overwrite_original','-GPS:all=',$tmp]);
            if (trim(osm_exiftool(['-s3','-GPS:all',$tmp]))!=='') throw new RuntimeException('GPS EXIF write failed',500);
        }
        if (!chmod($tmp,fileperms($file)&0777)) throw new RuntimeException('GPS EXIF write failed',500);
        return ['file'=>$file,'tmp'=>$tmp,'md5'=>md5_file($tmp),'size'=>round(filesize($tmp)/1024)];
    } catch (Throwable $e) {
        if ($tmp && is_file($tmp)) unlink($tmp);
        throw $e;
    }
}

function osm_write_gps_originals($coords, array $ids, bool $correct): int
{
    global $conf;
    $key = 'osm_gps_'.md5($conf['db_base'].IMAGES_TABLE);
    if (pwg_db_fetch_row(pwg_query("SELECT GET_LOCK('$key',10)"))[0] != 1) throw new RuntimeException('GPS update in progress',409);
    try {
        $list = implode(',',array_map('intval',$ids));
        $photos = query2array('SELECT i.id,i.path,i.latitude,i.longitude FROM '.IMAGES_TABLE.' i
            WHERE i.id IN ('.$list.') AND '.osm_geo_photo_access_condition());
        if (count($photos)!==count($ids)) throw new RuntimeException('Image not found',404);
        $stages = $backups = [];
        try {
            foreach ($photos as $photo) {
                $stage = osm_stage_photo_gps($photo,$coords,$correct);
                if ($stage) $stages[$photo['id']] = $stage;
            }
            if (!$stages) return 0;
            $list = implode(',',array_keys($stages));
            foreach ($stages as $id=>$s) {
                $backup = $s['tmp'].'.bak';
                if (!rename($s['file'],$backup)) throw new RuntimeException('GPS EXIF write failed',500);
                $backups[$id] = $backup;
                if (!rename($s['tmp'],$s['file'])) throw new RuntimeException('GPS EXIF write failed',500);
            }
            $hashes = $sizes = [];
            foreach ($stages as $id=>$s) {
                $hashes[] = "WHEN $id THEN '".$s['md5']."'";
                $sizes[] = "WHEN $id THEN ".$s['size'];
            }
            $updated = pwg_query('UPDATE '.IMAGES_TABLE.' SET latitude='.($coords ? $coords->latitude() : 'NULL').',longitude='.($coords ? $coords->longitude() : 'NULL').
                ',md5sum=CASE id '.implode(' ',$hashes).' END, filesize=CASE id '.implode(' ',$sizes).' END,lastmodified=NOW() WHERE id IN ('.$list.')');
            if (!$updated) throw new RuntimeException('Could not save image coordinates',500);
        } catch (Throwable $e) {
            foreach ($backups as $id=>$backup) {
                if (!rename($backup,$stages[$id]['file'])) throw new RuntimeException('Could not restore JPEG original',500,$e);
            }
            throw $e;
        } finally {
            foreach ($stages as $s) if (is_file($s['tmp'])) unlink($s['tmp']);
        }
        foreach ($backups as $backup) unlink($backup);
        return count($stages);
    } finally {
        pwg_query("SELECT RELEASE_LOCK('$key')");
    }
}
