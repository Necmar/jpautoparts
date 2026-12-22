<?php if (!defined('JP')) exit;
$n = cat_counts(); $c = fn($k) => isset($n[$k]) ? number_format($n[$k]) . ' parts' : '';
head('Auto Parts in Toronto | JP Auto Parts', 'Look up auto parts by vehicle, VIN or part number at JP Auto Parts, 4471 Chesswood Drive, Toronto. Send your list and we confirm price and fit. Call 416-398-5555.', '/', [
  '@type' => 'AutoPartsStore', 'name' => 'JP Auto Parts', 'url' => base() . '/', 'image' => base() . '/assets/img/hero.webp', 'telephone' => '+1-416-398-5555', 'faxNumber' => '+1-416-398-5556', 'email' => EMAIL,
  'address' => ['@type' => 'PostalAddress', 'streetAddress' => '4471 Chesswood Drive', 'addressLocality' => 'Toronto', 'addressRegion' => 'ON', 'postalCode' => 'M3J 2C3', 'addressCountry' => 'CA']]); ?>
<section class="hero">
<div class="counter">
<h1>Auto parts for your car, in Toronto</h1>
<p>Tell us the year, make and model. You see what we list for it, with prices.</p>
<?php finder(); vin_form(); ?>
</div>
<div class="shot"><img src="/assets/img/hero.webp" width="1350" height="990" alt="Four struts with red coil springs on a workbench" fetchpriority="high"><img class="badge" src="/assets/emblem.svg" width="190" height="225" alt=""></div>
</section>

<section class="wrap block" id="categories">
<h2>What are you replacing?</h2>
<div class="tiles">
<a class="t1" href="/parts/brakes"><img src="/assets/img/brakes.webp" width="1000" height="700" alt="Brake disc and caliper" loading="lazy"><span><b>Brakes</b><?= $c('brakes') ?></span></a>
<a class="t2" href="/parts/suspension"><img src="/assets/img/suspension.webp" width="1100" height="1275" alt="Struts with red coil springs" loading="lazy"><span><b>Suspension</b><?= $c('suspension') ?></span></a>
<a class="t3" href="/parts/engine-cooling"><img src="/assets/img/engine.webp" width="900" height="700" alt="Belts and pulleys on an engine" loading="lazy"><span><b>Engine &amp; cooling</b><?= $c('engine-cooling') ?></span></a>
<a class="t4" href="/parts/alternators-starters"><img src="/assets/img/alternator.webp" width="850" height="1471" alt="Alternator in an engine bay" loading="lazy"><span><b>Alternators &amp; starters</b><?= $c('alternators-starters') ?></span></a>
</div>
<ul class="also">
<?php $cats = CATS; uksort($cats, fn($x, $y) => ($n[$y] ?? 0) <=> ($n[$x] ?? 0)); foreach ($cats as $k => [$name]) if (!in_array($k, ['brakes', 'suspension', 'engine-cooling', 'alternators-starters', 'other'], true)) echo '<li><a href="/parts/' . $k . '">' . e($name) . '</a><span>' . (isset($n[$k]) ? number_format($n[$k]) : '') . '</span></li>'; ?>
</ul>
</section>

<section class="order" id="ordering">
<img src="/assets/img/counter.webp" width="1200" height="1800" alt="A mechanic working under the hood with a light" loading="lazy">
<div>
<h2>A person checks every order</h2>
<p>A catalogue can say a part fits when it does not. So nothing is charged online. You send us your list and we go through it first.</p>
<ol>
<li><b>Make your list.</b> Add the parts you need, or just describe them.</li>
<li><b>Send it by WhatsApp or email.</b> Include your VIN if you have it. It helps us get the fit right.</li>
<li><b>We confirm.</b> You hear the price, the tax and whether it fits. Then you decide.</li>
<li><b>Pick it up</b> at 4471 Chesswood Drive, or ask us about delivery.</li>
</ol>
</div>
</section>

<section class="wrap block" id="makes">
<h2>Parts by make</h2>
<ul class="makes">
<?php foreach (['Acura','Audi','BMW','Buick','Cadillac','Chevrolet','Chrysler','Dodge','Ford','GMC','Honda','Hyundai','Infiniti','Jeep','Kia','Lexus','Lincoln','Mazda','Mercedes-Benz','Mitsubishi','Nissan','Pontiac','Ram','Subaru','Suzuki','Toyota','Volkswagen','Volvo'] as $m) echo '<li><a href="' . e(url('/parts', ['make' => $m])) . '">' . e($m) . '</a></li>'; ?>
</ul>
</section>

<section class="visit"><div class="wrap">
<div><h2>Not sure what it’s called?</h2><p>Bring the old part to the counter, or call and describe the noise. We’ll work it out with you.</p></div>
<div class="acts"><a class="btn gold" href="tel:+14163985555">Call <?= PHONE ?></a><a class="btn ghost" href="/contact">Find the shop</a></div>
</div></section>
<?php foot();
