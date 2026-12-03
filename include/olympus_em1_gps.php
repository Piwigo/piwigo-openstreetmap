<?php
defined('PHPWG_ROOT_PATH') or exit;

/** Update only the camera's GPS storage in the staged JPEG. All offsets are TIFF-relative. */
final class OsmEm1Gps
{
    private $tiff;
    private $used;
    private $directories = [];
    private const WIDTH = [1=>1, 2=>1, 3=>2, 4=>4, 5=>8, 6=>1, 7=>1, 8=>2, 9=>4, 10=>8, 11=>4, 12=>8];

    private static function check($ok)
    {
        if (!$ok) throw new RuntimeException('Olympus GPS layout cannot be updated losslessly', 409);
    }

    private function reserve($offset, $size)
    {
        self::check($offset >= 0 && $size >= 0 && $offset + $size <= strlen($this->tiff));
        if (!$size) return;
        self::check(strspn($this->used, "\0", $offset, $size) === $size);
        $this->used = substr_replace($this->used, str_repeat("\1", $size), $offset, $size);
    }

    private function directory($offset, $name)
    {
        self::check(!isset($this->directories[$name]) && $offset >= 8 && $offset + 2 <= strlen($this->tiff));
        $count = unpack('v', $this->tiff, $offset)[1];
        $size = 6 + 12 * $count;
        $this->reserve($offset, $size);
        $entries = [];
        for ($i = 0; $i < $count; ++$i) {
            $pos = $offset + 2 + 12 * $i;
            $e = unpack('vtag/vtype/Vcount/Vvalue', $this->tiff, $pos);
            $tag = $e['tag'];
            self::check(isset(self::WIDTH[$e['type']]) && !isset($entries[$tag]));
            $bytes = self::WIDTH[$e['type']] * $e['count'];
            $e['bytes'] = $bytes;
            $e['pos'] = $bytes > 4 ? $e['value'] : $pos + 8;
            if ($bytes > 4) $this->reserve($e['pos'], $bytes);
            $entries[$tag] = $e;
        }
        $this->directories[$name] = ['pos'=>$offset, 'size'=>$size, 'entries'=>$entries];
        $next = unpack('V', $this->tiff, $offset + $size - 4)[1];
        if ($next) {
            self::check($name === 'image');
            $this->directory($next, 'thumbnail');
        }
        if ($name === 'gps') return;
        // The native JPEG has ordinary EXIF, interoperability and thumbnail directories.
        // Decline additional subimages whose storage this reader cannot account for.
        foreach ([0x0111, 0x0144, 0x014a] as $tag) self::check(!isset($entries[$tag]));
        foreach ([0x8769=>'exif', 0x8825=>'gps', 0xa005=>'interop'] as $tag=>$child) {
            if (isset($entries[$tag])) $this->directory(self::scalar($entries[$tag]), $child);
        }
        if (isset($entries[0x0201]) || isset($entries[0x0202])) {
            $this->reserve(self::scalar($entries[0x0201] ?? []), self::scalar($entries[0x0202] ?? []));
        }
    }

    private static function scalar($entry)
    {
        self::check(($entry['type'] ?? null) === 4 && $entry['count'] === 1);
        return $entry['value'];
    }

    private static function dms($degrees)
    {
        $units = (int) round(abs($degrees) * 3600000000);
        return pack('V6', intdiv($units, 3600000000), 1, intdiv($units % 3600000000, 60000000), 1,
            $units % 60000000, 1000000);
    }

    private function updated($tiff, $coords)
    {
        self::check(substr($tiff,0,4) === "II\x2a\0");
        $this->tiff = $tiff;
        $this->used = str_repeat("\0",strlen($tiff));
        $this->reserve(0,8);
        $this->directory(unpack('V',$tiff,4)[1], 'image');
        $note = $this->directories['exif']['entries'][0x927c] ?? [];
        self::check(($note['type'] ?? null) === 7 && substr($tiff,$note['pos'],8) === "OLYMPUS\0");
        self::check(isset($this->directories['gps']));
        $gps = $this->directories['gps'];
        $start = $gps['pos'];
        $entries = $gps['entries'];
        if (!$coords) {
            foreach ($entries as $e) {
                if ($e['bytes'] > 4) $tiff = substr_replace($tiff,str_repeat("\0",$e['bytes']),$e['pos'],$e['bytes']);
            }
            return substr_replace($tiff,str_repeat("\0",$gps['size']),$start,$gps['size']);
        }
        $values = [1=>$coords->latitude()<0 ? "S\0" : "N\0", 2=>self::dms($coords->latitude()),
            3=>$coords->longitude()<0 ? "W\0" : "E\0", 4=>self::dms($coords->longitude())];
        if (isset($entries[1],$entries[2],$entries[3],$entries[4])) {
            foreach ($values as $tag=>$value) {
                $e = $entries[$tag];
                self::check($e['type'] === ($tag % 2 ? 2 : 5) && $e['bytes'] === strlen($value));
                $tiff = substr_replace($tiff,$value,$e['pos'],$e['bytes']);
            }
            return $tiff;
        }
        self::check(!$entries || (array_keys($entries) === [0] && $entries[0]['type'] === 1 && $entries[0]['count'] === 4));
        $version = $entries ? substr($tiff,$entries[0]['pos'],4) : "\2\3\0\0";
        $payload = pack('v',5).pack('vvV',0,1,4).$version;
        $rationalOffset = $start + 2 + 5*12 + 4;
        $rationals = '';
        foreach ($values as $tag=>$value) {
            if ($tag % 2) {
                $payload .= pack('vvV',$tag,2,2).$value."\0\0";
            } else {
                $payload .= pack('vvVV',$tag,5,3,$rationalOffset+strlen($rationals));
                $rationals .= $value;
            }
        }
        $payload .= "\0\0\0\0".$rationals;
        $extra = strlen($payload)-$gps['size'];
        $end = $start+$gps['size'];
        $this->reserve($end,$extra);
        self::check(substr($tiff,$end,$extra) === str_repeat("\0",$extra));
        return substr_replace($tiff,$payload,$start,strlen($payload));
    }

    public static function write($path,$coords)
    {
        $stream = fopen($path,'r+b');
        self::check($stream !== false);
        try {
            self::check(fread($stream,2) === "\xff\xd8");
            while (fread($stream,1) === "\xff") {
                do { $marker = fread($stream,1); } while ($marker === "\xff");
                self::check($marker !== '' && $marker !== "\xda" && $marker !== "\xd9");
                $length = fread($stream,2);
                self::check(strlen($length)===2);
                $size = unpack('n',$length)[1]-2;
                self::check($size >= 0);
                $pos = ftell($stream);
                $segment = $size ? fread($stream,$size) : '';
                self::check(strlen($segment)===$size);
                if ($marker !== "\xe1" || substr($segment,0,6)!=="Exif\0\0") continue;
                $bytes = (new self())->updated(substr($segment,6),$coords);
                self::check(fseek($stream,$pos+6)===0 && fwrite($stream,$bytes)===strlen($bytes) && fflush($stream));
                return;
            }
            self::check(false);
        } finally {
            fclose($stream);
        }
    }
}
