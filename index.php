<?php
define('JP', 1);
date_default_timezone_set('America/Toronto');
require __DIR__ . '/lib/data.php';
require __DIR__ . '/lib/names.php';
require __DIR__ . '/lib/sample.php';
require __DIR__ . '/lib/layout.php';
require __DIR__ . '/lib/send.php';
require __DIR__ . '/lib/auth.php';
require __DIR__ . '/lib/pricing.php';
require __DIR__ . '/lib/mail.php';
require __DIR__ . '/lib/invoices.php';
require __DIR__ . '/lib/credits.php';
require __DIR__ . '/lib/delivery.php';
require __DIR__ . '/lib/orders.php';
require __DIR__ . '/lib/admin.php';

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
if (isset($_COOKIE[cookie_name()]) || preg_match('~^(login|password|account|admin)~', $path)) header('Cache-Control: private, no-store');
header('Vary: Cookie');
if (in_array($path, ['send', 'api/match', 'api/prices', 'admin/upload'], true)) {
  [$code, $out] = match ($path) { 'send' => ($_POST['kind'] ?? '') === 'order' ? handle_order() : handle_request(), 'api/match' => [200, match_numbers()], 'api/prices' => [200, my_prices()], default => handle_upload() };
  http_response_code($code); header('Content-Type: application/json'); header('Cache-Control: no-store');
  exit(json_encode($out));
}
if ($path === 'sitemap.xml') {
  header('Content-Type: application/xml');
  echo '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
  foreach (array_merge(['', 'parts', 'trade', 'contact', 'privacy'], rules_ok() ? array_keys(RULES) : []) as $p) echo '<url><loc>' . e(base() . '/' . $p) . '</loc></url>';
  foreach (cat_counts() as $c => $n) if ($c !== 'other') echo '<url><loc>' . e(base() . "/parts/$c") . '</loc></url>';
  exit('</urlset>');
}
if ($path === 'robots.txt') { header('Content-Type: text/plain'); exit("User-agent: *\nDisallow: /api/\nDisallow: /request\nDisallow: /account\nDisallow: /admin\nSitemap: " . base() . "/sitemap.xml\n"); }

$error = '';
if (preg_match('~^(login|password|account|admin)(/|$)~', $path)) {
  header('X-Robots-Tag: noindex, nofollow'); header('Referrer-Policy: same-origin');
  if (!acc()) { http_response_code(503); exit('Accounts are not available right now. Call ' . PHONE . '.'); }
  if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($path === 'login') $error = handle_login();
    elseif ($path === 'login/link') { handle_link(); go('/login?link=1'); }
    elseif ($path === 'password') $error = handle_password();
    elseif ($path === 'account/logout') { if (csrf_ok()) { q('DELETE FROM sessions WHERE hash=?', [hash('sha256', $_COOKIE[cookie_name()])]); set_session('', 1); } go('/'); }
    elseif ($path === 'account/prices') {
      if (buyer() && csrf_ok()) setcookie('jp-hide', hidden() ? '' : '1', ['expires' => hidden() ? 1 : 0, 'path' => '/', 'secure' => str_starts_with(base(), 'https'), 'httponly' => true, 'samesite' => 'Lax']);
      $b = field('back', 300); go(preg_match('~^/(?![/\\\\])[^\\\\\s]*$~', $b) ? $b : '/parts');
    }
    else $error = handle_admin($path);
  }
  if (preg_match('~^admin~', $path) && !is_admin()) go('/login');
  if (preg_match('~^admin~', $path) && !may($path)) go('/admin');
  if ($path === 'admin/costs.csv') cost_sheet();
  if ($path === 'admin/invoice') { if ($error) $path = 'admin/order'; else show_invoice(); }
  if ($path === 'admin/costs') $path = 'admin/prices';
  if (preg_match('~^account~', $path) && !buyer()) go(is_admin() ? '/admin' : '/login');
  if ($path === 'account/invoice') show_invoice(buyer()['id']);
  if ($path === 'login' && me()) go(is_admin() ? '/admin' : '/account');
}
$pages = ['login' => 'login', 'password' => 'login', 'account' => 'account', 'account/order' => 'account', 'admin' => 'admin', 'admin/order' => 'admin', 'admin/customers' => 'admin', 'admin/customer' => 'admin', 'admin/requests' => 'admin', 'admin/prices' => 'admin', 'admin/levels' => 'admin', 'admin/invoices' => 'admin', 'admin/check' => 'admin', 'admin/delivery' => 'admin', 'admin/new' => 'admin', 'admin/team' => 'admin', 'delivery' => 'info', 'returns' => 'info', 'warranty' => 'info', '' => 'home', 'parts' => 'parts', 'part' => 'part', 'request' => 'request', 'trade' => 'trade', 'contact' => 'contact', 'privacy' => 'privacy'];
$cat = '';
if (preg_match('#^parts/([a-z-]+)$#', $path, $m) && isset(CATS[$m[1]])) { $cat = $m[1]; $path = 'parts'; }
$page = $pages[$path] ?? '404';
if ($page === '404') http_response_code(404);
require __DIR__ . "/lib/pages/$page.php";
