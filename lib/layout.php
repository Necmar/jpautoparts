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
function wa($t = '') { return 'https://wa.me/' . WHATSAPP . ($t ? '?text=' . rawurlencode($t) : ''); }

function head($title, $desc, $canonical, $schema = null, $image = 'suspension') { ?>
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
<meta name="theme-color" content="#141212">
<link rel="icon" href="/assets/favicon.svg" type="image/svg+xml">
<link rel="preload" href="/assets/fonts/barlow-condensed-latin-700-italic.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= asset('site.css') ?>">
<script src="<?= asset('site.js') ?>" defer></script>
<?php if ($schema) echo '<script type="application/ld+json">' . json_encode(['@context' => 'https://schema.org'] + $schema, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) . "</script>\n"; ?>
</head>
<body>
<a class="skip" href="#main">Skip to content</a>
<header class="top"><div class="wrap">
<a class="logo" href="/"><img src="/assets/logo-gold.svg" width="219" height="62" alt="JP Auto Parts, home"></a>
<button class="menu" aria-expanded="false" aria-controls="nav">Menu</button>
<nav id="nav" aria-label="Main">
<div class="mega"><button aria-expanded="false" aria-controls="mega">Parts</button><div id="mega"><div class="wrap">
<?php foreach (CATS as $k => [$t]) if ($k !== 'other') echo '<a href="/parts/' . $k . '"><img src="' . img($k) . '" width="64" height="48" alt="" loading="lazy">' . e($t) . '</a>'; ?>
<a class="allparts" href="/parts">See all parts</a></div></div></div>
<a href="/#makes">Makes</a><a href="/#supply">Who we supply</a><a href="/#ordering">How it works</a><a href="/contact">Contact</a>
</nav>
<a class="list" href="/request">My list <b data-count>0</b></a>
<a class="btn" href="/trade">Get trade pricing</a>
</div></header>
<main id="main">
<?php }

function foot() { ?>
</main>
<footer><div class="wrap">
<img src="/assets/emblem.svg" width="170" height="201" alt="JP Auto Parts: performance, parts, accessories" loading="lazy">
<div><h2>JP Auto Parts</h2><p>Wholesale auto parts<br>4471 Chesswood Drive<br>Toronto, ON M3J 2C3, Canada</p></div>
<div><h2>Sales desk</h2><p>Phone <a href="tel:+14163985555"><?= PHONE ?></a><br>WhatsApp <a href="<?= wa() ?>">289-637-4422</a><br>Fax 416-398-5556<br><a href="mailto:<?= EMAIL ?>"><?= EMAIL ?></a></p></div>
<div><h2>Go to</h2><p><a href="/parts">All parts</a><br><a href="/trade">Trade pricing</a><br><a href="/request">My list</a><br><a href="/contact">Directions</a></p></div>
<p class="fine">&copy; <?= date('Y') ?> JP Auto Parts. Prices are in Canadian dollars, plus tax. Vehicle brand names and logos belong to their owners and show which cars our parts fit. <a href="/privacy">Privacy</a></p>
</div></footer>
<div class="dock"><a href="tel:+14163985555">Call</a><a href="<?= wa('Hi JP Auto Parts, I need a price on: ') ?>">WhatsApp</a><a href="/request">My list <b data-count>0</b></a></div>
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
<form class="vin"><label for="vin">Vehicle identification number</label><div><input id="vin" maxlength="17" placeholder="17 characters" autocomplete="off" autocapitalize="characters" spellcheck="false" required><button class="btn plain">Look up</button></div><p class="hint" role="status">It is on your ownership and on the driver’s door jamb.</p></form>
<?php }

function part_rows($list) { ?>
<ul class="rows">
<?php foreach ($list as $r) { ?>
<li><img src="<?= img($r['cat'] === 'other' ? 'fuel-system' : $r['cat']) ?>" width="76" height="60" alt="" loading="lazy"><a href="<?= e(part_url($r)) ?>"><strong><?= e($r['descr']) ?></strong><span><?= e($r['brand'] . ' ' . $r['pn']) ?></span></a><span class="price"><?= money($r['price']) ?></span><button class="btn small" data-add="<?= e(json_encode(['b' => $r['brand'], 'n' => $r['pn'], 'd' => $r['descr'], 'p' => (int) $r['price']])) ?>" aria-label="Add <?= e($r['brand'] . ' ' . $r['pn']) ?> to my list">Add</button></li>
<?php } ?>
</ul>
<?php }

function band($title, $text, $image, $crumb = '') { ?>
<div class="band"><img src="<?= img($image) ?>" width="1100" height="700" alt="" fetchpriority="high"><div class="wrap"><?= $crumb ?><h1><?= e($title) ?></h1><?php if ($text) echo '<p>' . e($text) . '</p>'; ?></div></div>
<?php }
