<?php if (!defined('JP')) exit;
head('Wholesale Auto Parts Toronto | JP Auto Parts', 'Wholesale auto parts for garages, body shops, dealers and fleets in Toronto. More than 91,000 part numbers. Look up by vehicle, VIN or part number, or call 416-398-5555.', '/', [
  '@type' => 'AutoPartsStore', 'name' => 'JP Auto Parts', 'description' => 'Wholesale auto parts supplier in Toronto', 'url' => base() . '/', 'image' => base() . img('hero-parts'), 'telephone' => '+1-416-398-5555', 'faxNumber' => '+1-416-398-5556', 'email' => EMAIL,
  'address' => ['@type' => 'PostalAddress', 'streetAddress' => '4471 Chesswood Drive', 'addressLocality' => 'Toronto', 'addressRegion' => 'ON', 'postalCode' => 'M3J 2C3', 'addressCountry' => 'CA']]); ?>
<section class="hero" aria-label="JP Auto Parts">
<div class="slides">
<div class="slide on"><img src="<?= img('hero-parts') ?>" width="1900" height="950" alt="" fetchpriority="high"><div class="wrap"><h1>Wholesale auto parts in Toronto</h1><p>For garages, body shops, dealers and fleets.</p></div></div>
<div class="slide"><img src="<?= img('hero-stock') ?>" width="1900" height="950" alt="" loading="lazy"><div class="wrap"><p class="big">Delivered within two days</p><p>Or pick it up at 4471 Chesswood Drive.</p></div></div>
<div class="slide"><img src="<?= img('hero-struts') ?>" width="1900" height="950" alt="" loading="lazy"><div class="wrap"><p class="big">Trade pricing for your shop</p><p>Tell us what you buy most and we price it for you.</p></div></div>
</div>
<div class="wrap dots"><button data-go="0" aria-label="Show slide 1" aria-current="true"></button><button data-go="1" aria-label="Show slide 2"></button><button data-go="2" aria-label="Show slide 3"></button><button class="hold">Pause</button></div>
</section>
<div class="wrap"><?php lookup(); ?>
<ul class="facts">
<li><svg viewBox="0 0 48 48" aria-hidden="true"><path d="M3 11h26v23H3zM29 19h9l7 8v7H29z"/><circle cx="13" cy="36" r="4.5"/><circle cx="36" cy="36" r="4.5"/></svg><div><b>Delivery within two days</b><span>Or pick it up at the counter</span></div></li>
<li><svg viewBox="0 0 48 48" aria-hidden="true"><path d="M5 7h18l20 20-17 17L5 25z"/><circle cx="14" cy="16" r="3"/><path d="M21 28l7-7"/></svg><div><b>Trade pricing</b><span>Your own prices as a regular buyer</span></div></li>
<li><svg viewBox="0 0 48 48" aria-hidden="true"><path d="M42 23V9H4v26h20"/><path d="M10 16v12M15 16v12M20 16v12M26 16v7M31 16v5M36 16v5"/><path d="M28 34l6 6 11-12"/></svg><div><b>Fit check by VIN</b><span>We check it before you order</span></div></li>
</ul>
</div>

<section class="wrap block">
<h2>Product groups</h2>
<?php group_tiles(); ?>
</section>

<section class="need"><div class="wrap">
<div><h2>Tell us what you need</h2><p>Not sure which part it is? Send us your vehicle and a photo of the old part. The sales desk looks it up and calls you back.</p>
<p class="tel2">Rather talk? <a href="tel:+14163985555"><?= PHONE ?></a></p></div>
<?php quick_form('q'); ?>
</div></section>

<?php $top = sample() ? rows('SELECT * FROM parts WHERE pn IN (' . implode(',', array_fill(0, count(POPULAR), '?')) . ') ORDER BY id', POPULAR) : []; if ($top) { ?>
<section class="wrap block">
<h2>Popular parts</h2>
<?php cards($top); ?>
</section>
<?php } ?>

<section class="wrap"><div class="account">
<div><h2>Order regularly? Get trade pricing.</h2>
<p>Tell us what your shop buys most. The sales desk comes back to you with pricing.</p>
<ul class="ticks"><li>Prices based on what you buy</li><li>Order by phone, WhatsApp or email</li><li>Delivered within two days</li></ul>
<a class="btn" href="/trade">Get trade pricing</a></div>
<img src="<?= img('trade') ?>" width="1400" height="1100" alt="Man scanning boxes in a stockroom" loading="lazy">
</div></section>

<section class="wrap block desk">
<h2>Talk to the sales desk</h2>
<p>Have your VIN or part number ready and we help you faster.</p>
<ul>
<li><a href="tel:+14163985555"><svg viewBox="0 0 48 48" aria-hidden="true"><path d="M12 5h8l4 11-6 4c2 5 5 8 10 10l4-6 11 4v8c0 4-3 7-7 7C19 43 5 28 5 12c0-4 3-7 7-7z"/></svg><span>Call</span><b><?= PHONE ?></b><em><?= hours() ? 'Mon to Fri, ' . hours()['Mon to Fri'] : 'Talk to someone right away' ?></em></a></li>
<li><a href="<?= wa('Hi JP Auto Parts, I need a price on: ') ?>" target="_blank" rel="noopener"><svg viewBox="0 0 48 48" aria-hidden="true"><path d="M24 5c11 0 19 8 19 18s-8 18-19 18c-3 0-6-1-9-2L5 43l4-9c-3-3-4-7-4-11C5 13 13 5 24 5z"/><path d="M15 20h18M15 27h11"/></svg><span>WhatsApp</span><b>289-637-4422</b><em>Send a photo of the old part</em></a></li>
<li><a href="/contact"><svg viewBox="0 0 48 48" aria-hidden="true"><path d="M24 44S9 30 9 19a15 15 0 0 1 30 0c0 11-15 25-15 25z"/><circle cx="24" cy="19" r="5.5"/></svg><span>Visit</span><b>4471 Chesswood Drive</b><em>Toronto, ON M3J 2C3</em></a></li>
</ul>
</section>
<?php foot();
