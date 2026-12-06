<?php
defined('PHPWG_ROOT_PATH') or die('Hacking attempt!');

function osm_sync_http_request($url, $agent)
{
  $timeout = 10;
  $status = 0;
  $json = false;
  $retry_after = null;
  if (function_exists('curl_init'))
  {
    $curl = curl_init($url);
    curl_setopt_array($curl, array(
      CURLOPT_RETURNTRANSFER => true, CURLOPT_USERAGENT => $agent,
      CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_TIMEOUT => $timeout,
      CURLOPT_HEADERFUNCTION => static function ($handle, $line) use (&$retry_after) {
        if (stripos($line, 'Retry-After:') === 0)
        {
          $retry_after = trim(substr($line, 12));
        }
        return strlen($line);
      },
    ));
    $json = curl_exec($curl);
    $status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
  }
  else
  {
    $context = stream_context_create(array('http' => array(
      'timeout' => $timeout, 'user_agent' => $agent, 'header' => 'Connection: close',
      'ignore_errors' => true, 'follow_location' => 0,
    )));
    $stream = @fopen($url, 'rb', false, $context);
    if ($stream !== false)
    {
      $metadata = stream_get_meta_data($stream);
      if (preg_match('/^HTTP\/\S+\s+(\d{3})\b/', $metadata['wrapper_data'][0] ?? '', $matches))
      {
        $status = (int) $matches[1];
      }
      foreach ($metadata['wrapper_data'] ?? array() as $line)
      {
        if (stripos($line, 'Retry-After:') === 0)
        {
          $retry_after = trim(substr($line, 12));
        }
      }
      if ($status >= 200 and $status < 300)
      {
        $json = @stream_get_contents($stream, 1048577);
        if (stream_get_meta_data($stream)['timed_out'])
        {
          $json = false;
        }
      }
      fclose($stream);
    }
  }

  return array($status, $json, $retry_after);
}
