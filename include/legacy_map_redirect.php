<?php
// Compatibility for bookmarks to a previous map layout.
if (!defined('PHPWG_ROOT_PATH'))
{
    define('PHPWG_ROOT_PATH', '../../');
}
require_once PHPWG_ROOT_PATH.'include/common.inc.php';
require_once __DIR__.'/functions.php';
require_once __DIR__.'/public_map.inc.php';

if (osm_check_activated() !== 'active')
{
    page_not_found('');
}
check_status(ACCESS_GUEST);

$section = '';
if (!$conf['question_mark_in_urls'] && !empty($_SERVER['PATH_INFO']))
{
    $section = preg_replace('#/+#', '/', $_SERVER['PATH_INFO']);
    $page['root_path'] = PHPWG_ROOT_PATH.str_repeat('../', substr_count($section, '/'));
}
elseif ($_GET && reset($_GET) === '')
{
    $section = key($_GET);
}
$tokens = explode('/', ltrim($section, '/'));
$offset = 0;
$context = parse_section_url($tokens, $offset);
$context += parse_well_known_params_url($tokens, $offset);
$context['section'] = $context['section'] ?? 'categories';
unset($context['start']);

if (isset($context['category']))
{
    check_restrictions($context['category']['id']);
    $scope = isset($context['flat']) || isset($context['combined_categories']) ? 'selection' : 'album';
}
else
{
    $scope = $context['section'] === 'categories' && !isset($context['flat']) ? 'all' : 'selection';
}
redirect_http(osm_public_overview_url(make_index_url($context), $scope));
