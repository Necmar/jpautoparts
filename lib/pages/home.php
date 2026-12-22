<?php if (!defined('JP')) exit;
$n = cat_counts();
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
<ul class="facts"><li><b>Delivery within two days</b>or pick up at the counter</li><li><b>Trade pricing</b>for regular buyers</li><li><b>Fit check by VIN</b>before you order</li></ul>
</div>

<section class="wrap block">
<h2>Product groups</h2>
<?php groups(['brakes', 'suspension', 'engine-cooling', 'alternators-starters', 'sensors-ignition', 'steering', 'ac-heating', 'body-windows'], $n); ?>
<p class="more"><a class="btn plain" href="/parts">See all product groups</a></p>
</section>

<?php $top = sample() ? rows('SELECT * FROM parts WHERE pn IN (' . implode(',', array_fill(0, count(POPULAR), '?')) . ') ORDER BY id', POPULAR) : []; if ($top) { ?>
<section class="wrap block first">
<h2>Popular parts</h2>
<?php cards($top); ?>
</section>
<?php } ?>

<section class="account"><div class="wrap">
<img src="<?= img('trade') ?>" width="1400" height="1100" alt="Man scanning boxes in a stockroom" loading="lazy">
<div><h2>Order regularly? Get trade pricing.</h2>
<p>Tell us what your shop buys most. The sales desk comes back to you with pricing.</p>
<a class="btn" href="/trade">Get trade pricing</a></div>
</div></section>

<section class="wrap block desk">
<h2>Talk to the sales desk</h2>
<ul>
<li><h3>Call</h3><a href="tel:+14163985555"><?= PHONE ?></a></li>
<li><h3>WhatsApp</h3><a href="<?= wa() ?>" target="_blank" rel="noopener">289-637-4422</a></li>
<li><h3>Visit</h3><a href="/contact">4471 Chesswood Drive</a></li>
</ul>
</section>
<?php foot();
