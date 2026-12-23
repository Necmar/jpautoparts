<?php
define('JP', 1);
date_default_timezone_set('America/Toronto');
require __DIR__ . '/lib/data.php';
require __DIR__ . '/lib/names.php';
require __DIR__ . '/lib/sample.php';
require __DIR__ . '/lib/layout.php';

$path = trim(rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: ''), '/');
if (demo()) header('X-Robots-Tag: noindex, nofollow');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('X-Frame-Options: SAMEORIGIN');

if (in_array($path, ['api/makes', 'api/models', 'api/engines'], true)) {
  header('Content-Type: application/json');
  $y = (int) ($_GET['year'] ?? 0);
  header('Cache-Control: public, max-age=86400');
  echo json_encode(match ($path) { 'api/makes' => makes_for($y), 'api/models' => models_for($y, str('make')), default => (object) engines_for($y, str('make'), str('model')) });
  exit;
}
if ($path === 'send' || $path === 'api/match') {
  require __DIR__ . '/lib/send.php';
  [$code, $out] = $path === 'send' ? handle_request() : [200, match_numbers()];
  http_response_code($code); header('Content-Type: application/json'); header('Cache-Control: no-store');
  exit(json_encode($out));
}
if ($path === 'sitemap.xml') {
  header('Content-Type: application/xml');
  echo '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
  foreach (['', 'parts', 'trade', 'contact', 'privacy'] as $p) echo '<url><loc>' . e(base() . '/' . $p) . '</loc></url>';
  foreach (cat_counts() as $c => $n) if ($c !== 'other') echo '<url><loc>' . e(base() . "/parts/$c") . '</loc></url>';
  exit('</urlset>');
}
if ($path === 'robots.txt') { header('Content-Type: text/plain'); exit("User-agent: *\nDisallow: /api/\nDisallow: /request\nSitemap: " . base() . "/sitemap.xml\n"); }

$pages = ['' => 'home', 'parts' => 'parts', 'part' => 'part', 'request' => 'request', 'trade' => 'trade', 'contact' => 'contact', 'privacy' => 'privacy'];
$cat = '';
if (preg_match('#^parts/([a-z-]+)$#', $path, $m) && isset(CATS[$m[1]])) { $cat = $m[1]; $path = 'parts'; }
$page = $pages[$path] ?? '404';
if ($page === '404') http_response_code(404);
require __DIR__ . "/lib/pages/$page.php";
