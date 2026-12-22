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

function head($title, $desc, $canonical, $schema = null) {
  $nav = ['/parts' => 'Parts', '/#makes' => 'Makes', '/#ordering' => 'How to order', '/contact' => 'Contact']; ?>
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
<meta property="og:image" content="<?= e(base()) ?>/assets/img/hero.webp">
<meta name="theme-color" content="#ffffff">
<link rel="icon" href="/assets/favicon.svg" type="image/svg+xml">
<link rel="preload" href="/assets/fonts/barlow-condensed-latin-700-normal.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= asset('site.css') ?>">
<script src="<?= asset('site.js') ?>" defer></script>
<?php if ($schema) echo '<script type="application/ld+json">' . json_encode(['@context' => 'https://schema.org'] + $schema, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) . "</script>\n"; ?>
</head>
<body>
<a class="skip" href="#main">Skip to content</a>
<div class="bar"><div class="wrap"><span>4471 Chesswood Drive, Toronto</span><a href="tel:+14163985555">Call <?= PHONE ?></a></div></div>
<header class="top"><div class="wrap">
<a class="logo" href="/"><img src="/assets/logo.svg" width="212" height="60" alt="JP Auto Parts, home"></a>
<button class="menu" aria-expanded="false" aria-controls="nav">Menu</button>
<nav id="nav" aria-label="Main"><?php foreach ($nav as $h => $t) echo '<a href="' . $h . '">' . $t . '</a>'; ?></nav>
<form class="quick" action="/parts" role="search"><label class="sr" for="q">Search by part number or name</label><input id="q" name="q" type="search" value="<?= e(str('q')) ?>" placeholder="Part number or name"><button>Search</button></form>
<a class="list" href="/request">My list <b data-count>0</b></a>
</div></header>
<main id="main">
<?php }

function foot() { ?>
</main>
<footer><div class="wrap">
<img src="/assets/emblem.svg" width="150" height="178" alt="JP Auto Parts: performance, parts, accessories" loading="lazy">
<div><h2>JP Auto Parts</h2><p>4471 Chesswood Drive<br>Toronto, ON M3J 2C3<br>Canada</p></div>
<div><h2>Reach us</h2><p>Phone <a href="tel:+14163985555"><?= PHONE ?></a><br>WhatsApp <a href="https://wa.me/<?= WHATSAPP ?>">289-637-4422</a><br>Fax 416-398-5556<br><a href="mailto:<?= EMAIL ?>"><?= EMAIL ?></a></p></div>
<div><h2>Find parts</h2><p><a href="/parts">All parts</a><br><a href="/parts/brakes">Brakes</a><br><a href="/parts/suspension">Suspension</a><br><a href="/parts/engine-cooling">Engine &amp; cooling</a></p></div>
<p class="fine">&copy; <?= date('Y') ?> JP Auto Parts. Prices are in Canadian dollars, plus tax. Vehicle brand names belong to their owners. <a href="/privacy">Privacy</a></p>
</div></footer>
<div class="toast" role="status"></div>
</body>
</html>
<?php }

function finder($year = 0, $make = '', $model = '', $cat = '') {
  $years = range(2027, 1984);
  $makes = $year ? makes_for($year) : [];
  $models = $year && $make ? models_for($year, $make) : [];
  if ($model && !in_array($model, $models, true)) array_unshift($models, $model);
  if ($make && !in_array($make, $makes, true)) array_unshift($makes, $make);
  $sel = function ($n, $label, $list, $cur, $ph) { ?>
<div><label for="f-<?= $n ?>"><?= $label ?></label><select id="f-<?= $n ?>" name="<?= $n ?>" required<?= $list ? '' : ' disabled' ?>><option value=""><?= $ph ?></option><?php foreach ($list as $v) echo '<option' . ((string) $v === (string) $cur ? ' selected' : '') . '>' . e($v) . '</option>'; ?></select></div>
<?php }; ?>
<form class="finder" action="<?= $cat ? "/parts/$cat" : '/parts' ?>">
<?php $sel('year', 'Year', $years, $year, 'Year'); $sel('make', 'Make', $makes, $make, 'Make'); $sel('model', 'Model', $models, $model, 'Model'); ?>
<button class="btn">Show parts</button>
</form>
<?php }

function vin_form() { ?>
<form class="vin"><label for="vin">Or enter your VIN</label><div><input id="vin" maxlength="17" placeholder="17 characters" autocomplete="off" autocapitalize="characters" spellcheck="false" required><button class="btn plain">Look up</button></div><p class="hint" role="status">It is on your ownership and on the driver’s door jamb.</p></form>
<?php }

function part_rows($list) { ?>
<ul class="rows">
<?php foreach ($list as $r) { ?>
<li><a href="<?= e(part_url($r)) ?>"><strong><?= e($r['descr']) ?></strong><span><?= e($r['brand'] . ' ' . $r['pn']) ?></span></a><span class="price"><?= money($r['price']) ?></span><button class="btn small" data-add="<?= e(json_encode(['b' => $r['brand'], 'n' => $r['pn'], 'd' => $r['descr'], 'p' => (int) $r['price']])) ?>" aria-label="Add <?= e($r['brand'] . ' ' . $r['pn']) ?> to my list">Add</button></li>
<?php } ?>
</ul>
<?php }
