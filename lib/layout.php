<?php
if (!defined('JP')) exit;

const PHONE = '416-398-5555';
const WHATSAPP = '12896374422';
const EMAIL = 'info@jpparts.ca';

function e($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }
function str($k) { $v = $_GET[$k] ?? ''; return is_string($v) ? trim(mb_substr($v, 0, 80)) : ''; }
function host() { return preg_match('/^[a-z0-9.-]+(:\d+)?$/i', $_SERVER['HTTP_HOST'] ?? '') ? $_SERVER['HTTP_HOST'] : 'jpautoparts.necmardemo.nl'; }
function base() { return (str_starts_with(host(), 'localhost') ? 'http://' : 'https://') . host(); }
function money($c) { return '$' . number_format($c / 100, 2); }
function url($p, $q = []) { $q = array_filter($q, fn($v) => $v !== '' && $v !== null && $v !== 0); return $p . ($q ? '?' . http_build_query($q) : ''); }
function asset($f) { return "/assets/$f?v=" . substr(md5_file(dirname(__DIR__) . "/assets/$f"), 0, 8); }
function part_url($r) { return url('/part', ['brand' => $r['brand'], 'number' => $r['pn']]); }

function img($n) { static $u = []; return $u[$n] ??= asset("img/$n.webp"); }
/* example hours: only shown on the demo site. Fill in the real ones and drop the demo() check. */
function hours() { return demo() ? ['Mon to Fri' => '8:00 to 18:00', 'Saturday' => '9:00 to 14:00', 'Sunday' => 'closed'] : []; }
function pic($r) { return img($r['img'] ?? ($r['cat'] === 'other' ? 'engine-cooling' : $r['cat'])); }
function add_data($r) { return e(json_encode(['b' => $r['brand'], 'n' => $r['pn'], 'd' => $r['descr'], 'p' => (int) $r['price']])); }
function wa($t = '') { return 'https://wa.me/' . WHATSAPP . ($t ? '?text=' . rawurlencode($t) : ''); }

function group_links() { $o = []; foreach (DEPTS as $d) foreach ($d[2] as $k => $_) $o[$k] = CATS[$k][0]; return $o; }
function icon($n) {
  $d = ['search' => '<circle cx="10.5" cy="10.5" r="6.5"/><path d="m15.5 15.5 5 5"/>', 'phone' => '<path d="M5 3h4l2 5-2.5 1.8a12 12 0 0 0 5.700 5.700L16 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 5a2 2 0 0 1 2-2z"/>', 'next' => '<path d="m9 5 7 7-7 7"/>', 'list' => '<path d="M9 6h11M9 12h11M9 18h11M4 6h.01M4 12h.01M4 18h.01"/>'][$n];
  return '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $d . '</svg>';
}

function head($title, $desc, $canonical, $schema = null, $image = 'hero-parts') { ?>
<!DOCTYPE html>
<html lang="en-CA">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?></title>
<meta name="description" content="<?= e($desc) ?>">
<link rel="canonical" href="<?= e(base() . $canonical) ?>">
<meta property="og:title" content="<?= e($title) ?>">
<meta property="og:description" content="<?= e($desc) ?>">
<meta property="og:type" content="website">
<meta property="og:url" content="<?= e(base() . $canonical) ?>">
<meta property="og:image" content="<?= e(base() . img($image)) ?>">
<meta name="theme-color" content="#ffffff">
<link rel="icon" href="/assets/favicon.svg" type="image/svg+xml">
<link rel="preload" href="/assets/fonts/barlow-condensed-latin-600-normal.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= asset('site.css') ?>">
<script src="<?= asset('site.js') ?>" defer></script>
<?php if ($schema) echo '<script type="application/ld+json">' . json_encode(['@context' => 'https://schema.org'] + $schema, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) . "</script>\n"; ?>
</head>
<body>
<a class="skip" href="#main">Skip to content</a>
<?php if (demo()) echo '<p class="demo">Preview. ' . (sample() ? 'Products, prices and opening hours' : 'Opening hours') . ' are examples.</p>'; ?>
<?php $at = '/' . explode('/', trim(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '', '/'))[0]; $on = fn($p) => $at === $p || ($p === '/parts' && $at === '/part') ? ' aria-current="page"' : ''; ?>
<header class="top"><div class="wrap">
<a class="logo" href="/"><img src="/assets/logo.svg" width="219" height="62" alt="JP Auto Parts, home"></a>
<nav id="nav" aria-label="Main">
<details class="mega"><summary<?= $on('/parts') ?>>Parts</summary><div class="panel"><div class="wrap">
<?php foreach (DEPTS as [$name, , $list]) { echo '<div><b>' . e($name) . '</b><ul>'; foreach ($list as $k => $_) echo '<li><a href="/parts/' . $k . '">' . e(CATS[$k][0]) . '</a></li>'; echo '</ul></div>'; } ?>
<p><a href="/parts">Search all parts and makes</a></p>
</div></div></details>
<a href="/trade"<?= $on('/trade') ?>>Trade pricing</a><a href="/contact"<?= $on('/contact') ?>>Contact</a>
<form class="find" action="/parts" role="search"><label for="hs">Search by part number or name</label><input id="hs" name="q" type="search" value="<?= e(str('q')) ?>" placeholder="Part number or name" required><button aria-label="Search"><?= icon('search') ?></button></form>
</nav>
<a class="tel" href="tel:+14163985555"><?= icon('phone') ?><?= PHONE ?></a>
<a class="mylist" href="/request"<?= $on('/request') ?>><?= icon('list') ?><span>My list</span> <b data-count>0</b></a>
<button class="menu" aria-expanded="false" aria-controls="nav">Menu</button>
</div></header>
<main id="main">
<?php }

function foot() { ?>
</main>
<footer><div class="wrap">
<div class="who"><img src="/assets/emblem.svg" width="110" height="130" alt="" loading="lazy"><div><h2>JP Auto Parts</h2><p>Wholesale auto parts for garages, body shops, dealers and fleets in Toronto.</p></div></div>
<div class="wide"><h2>Parts</h2><ul class="two"><?php foreach (group_links() as $k => $n) echo '<li><a href="/parts/' . $k . '">' . e($n) . '</a></li>'; ?></ul></div>
<div><h2>Buying from us</h2><ul><li><a href="/parts">Find a part</a></li><li><a href="/trade">Trade pricing</a></li><li><a href="/request">My list</a></li><li><a href="/contact">Contact</a></li></ul></div>
<div><h2>Sales desk</h2><ul><li><a href="tel:+14163985555"><?= PHONE ?></a></li><li><a href="<?= wa() ?>" target="_blank" rel="noopener">WhatsApp <span class="nb">289-637-4422</span></a></li><li><a href="mailto:<?= EMAIL ?>"><?= EMAIL ?></a></li><li>Fax 416-398-5556</li></ul></div>
<div><h2>Visit us</h2><address>4471 Chesswood Drive<br>Toronto, ON M3J 2C3</address><p><a href="https://www.google.com/maps/search/?api=1&amp;query=4471+Chesswood+Drive+Toronto+ON+M3J+2C3" target="_blank" rel="noopener">Get directions</a></p>
<?php if (hours()) { echo '<dl>'; foreach (hours() as $d => $t) echo "<div><dt>$d</dt><dd>$t</dd></div>"; echo '</dl>'; } ?></div>
<div class="fine"><p>&copy; <?= date('Y') ?> JP Auto Parts</p><p>Prices are in Canadian dollars, plus tax. Vehicle brand names belong to their owners.</p><p><a href="/privacy">Privacy</a></p></div>
</div></footer>
<div class="dock"><a href="tel:+14163985555">Call</a><a href="<?= wa('Hi JP Auto Parts, I need a price on: ') ?>">WhatsApp</a><a href="/request">My list <b data-count>0</b></a></div>
<div class="toast" role="status"></div>
</body>
</html>
<?php }

function finder($year = 0, $make = '', $model = '', $cat = '', $engine = '') {
  $years = range(2027, 1984);
  $makes = $year ? makes_for($year) : [];
  $models = $year && $make ? models_for($year, $make) : [];
  if ($model && !in_array($model, $models, true)) array_unshift($models, $model);
  if ($make && !in_array($make, $makes, true)) array_unshift($makes, $make);
  $engines = $year && $model ? engines_for($year, $make, $model) : [];
  $sel = function ($n, $label, $list, $cur, $ph) { ?>
<div><label for="f-<?= $n ?>"><?= $label ?></label><select id="f-<?= $n ?>" name="<?= $n ?>" required<?= $list ? '' : ' disabled' ?>><option value=""><?= $ph ?></option><?php foreach ($list as $v) echo '<option' . ((string) $v === (string) $cur ? ' selected' : '') . '>' . e($v) . '</option>'; ?></select></div>
<?php }; ?>
<form class="finder" action="<?= $cat ? "/parts/$cat" : '/parts' ?>">
<?php $sel('year', 'Year', $years, $year, 'Year'); $sel('make', 'Make', $makes, $make, 'Make'); $sel('model', 'Model', $models, $model, 'Model'); ?>
<div><label for="f-engine">Engine <small>optional</small></label><select id="f-engine" name="engine"<?= $engines ? '' : ' disabled' ?>><option value=""><?= $engines ? 'Any engine' : 'Engine' ?></option><?php foreach ($engines as $g => $l) { echo '<optgroup label="' . $g . '">'; foreach ($l as [$t, $r]) echo '<option value="' . e($t) . '"' . ($t === $engine ? ' selected' : '') . '>' . e("$t, $r") . '</option>'; echo '</optgroup>'; } ?></select></div>
<button class="btn">Show parts</button>
</form>
<?php }

function vin_form() { ?>
<form class="vin"><label for="vin">Vehicle identification number</label><div><input id="vin" maxlength="17" placeholder="17 characters" autocomplete="off" autocapitalize="characters" spellcheck="false" required><button class="btn plain">Look up</button></div><p class="hint" role="status">It is on your ownership and on the driver’s door jamb.</p></form>
<?php }

function part_rows($list) { ?>
<ul class="rows">
<?php foreach ($list as $r) { ?>
<li><img src="<?= pic($r) ?>" width="88" height="66" alt="" loading="lazy"><a href="<?= e(part_url($r)) ?>"><strong><?= e($r['descr']) ?></strong><span><?= e($r['brand'] . ' ' . $r['pn']) ?></span></a><span class="price"><?= money($r['price']) ?></span><button class="btn small" data-add="<?= e(json_encode(['b' => $r['brand'], 'n' => $r['pn'], 'd' => $r['descr'], 'p' => (int) $r['price']])) ?>" aria-label="Add <?= e($r['brand'] . ' ' . $r['pn']) ?> to my list">Add</button></li>
<?php } ?>
</ul>
<?php }

function band($title, $text = '', $crumb = '') { ?>
<div class="band"><div class="wrap"><?= $crumb ?><h1><?= e($title) ?></h1><?php if ($text) echo '<p>' . e($text) . '</p>'; ?></div></div>
<?php }

function departments() { $c = sample() ? [] : cat_counts(); ?>
<div class="depts">
<?php foreach (DEPTS as [$name, $photo, $list]) { ?>
<section class="dept"><div class="shot"><img src="<?= img($photo) ?>" width="900" height="800" alt="" loading="lazy"><h3><?= e($name) ?></h3></div>
<ul><?php foreach ($list as $k => $ex) echo '<li><a href="/parts/' . $k . '" data-shot="' . img($k === 'other' ? 'battery' : $k) . '"><span><b>' . e(CATS[$k][0]) . '</b>' . e($ex) . '</span>' . (isset($c[$k]) ? '<em>' . number_format($c[$k]) . '</em>' : '') . icon('next') . '</a></li>'; ?></ul></section>
<?php } ?>
</div>
<?php }

function lookup() { ?>
<div class="lookup">
<div class="tabs" role="tablist" aria-label="Find a part">
<button role="tab" id="tab-car" aria-controls="p-car" aria-selected="true">Vehicle</button><button role="tab" id="tab-vin" aria-controls="p-vin" aria-selected="false" tabindex="-1">VIN</button><button role="tab" id="tab-num" aria-controls="p-num" aria-selected="false" tabindex="-1">Part number</button>
</div>
<div role="tabpanel" id="p-car" aria-labelledby="tab-car"><?php finder(); ?></div>
<div role="tabpanel" id="p-vin" aria-labelledby="tab-vin" hidden><?php vin_form(); ?></div>
<div role="tabpanel" id="p-num" aria-labelledby="tab-num" hidden><form class="num" action="/parts" role="search"><label for="hq">Part number or name</label><div><input id="hq" name="q" type="search" placeholder="1355076R or alternator" required><button class="btn">Show parts</button></div></form></div>
</div>
<?php }

function cards($list) { ?>
<ul class="cards">
<?php foreach ($list as $r) { ?>
<li><a href="<?= e(part_url($r)) ?>"><img src="<?= pic($r) ?>" width="800" height="600" alt="" loading="lazy"><b><?= e($r['descr']) ?></b><span><?= e($r['pn']) ?></span></a><div><span class="price"><?= money($r['price']) ?></span><button class="btn plain small" data-add="<?= add_data($r) ?>" aria-label="Add <?= e($r['descr']) ?> to my list">Add</button></div></li>
<?php } ?>
</ul>
<?php }
