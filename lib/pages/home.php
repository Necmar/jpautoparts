<?php if (!defined('JP')) exit;
$n = cat_counts();
head('Wholesale Auto Parts Toronto | JP Auto Parts', 'Wholesale auto parts for garages, body shops, dealers and fleets in Toronto. More than 91,000 part numbers. Look up by vehicle, VIN or part number, or call 416-398-5555.', '/', [
  '@type' => 'AutoPartsStore', 'name' => 'JP Auto Parts', 'description' => 'Wholesale auto parts supplier in Toronto', 'url' => base() . '/', 'image' => base() . img('suspension'), 'telephone' => '+1-416-398-5555', 'faxNumber' => '+1-416-398-5556', 'email' => EMAIL,
  'address' => ['@type' => 'PostalAddress', 'streetAddress' => '4471 Chesswood Drive', 'addressLocality' => 'Toronto', 'addressRegion' => 'ON', 'postalCode' => 'M3J 2C3', 'addressCountry' => 'CA']]); ?>
<section class="hero">
<div class="lead">
<h1>Wholesale auto parts for shops that can’t wait around</h1>
<p>We supply garages, body shops, dealers and fleets from Chesswood Drive in Toronto. More than 91,000 part numbers, one sales desk.</p>
<div class="acts"><a class="btn big" href="/trade">Get trade pricing</a><a class="btn big ghost" href="tel:+14163985555">Call <?= PHONE ?></a></div>
</div>
<div class="blades">
<?php foreach (['brakes' => 'Brakes', 'suspension' => 'Suspension', 'engine-cooling' => 'Engine', 'drivetrain' => 'Drivetrain', 'lighting' => 'Lighting'] as $k => $t) echo '<a href="/parts/' . $k . '"><img src="' . img($k) . '" width="1000" height="1000" alt="" fetchpriority="high"><span>' . $t . '</span></a>'; ?>
</div>
</section>

<section class="lookup"><div class="wrap">
<div class="tabs" role="tablist" aria-label="Look up a part">
<button role="tab" id="tab-car" aria-controls="p-car" aria-selected="true">By vehicle</button><button role="tab" id="tab-vin" aria-controls="p-vin" aria-selected="false" tabindex="-1">By VIN</button><button role="tab" id="tab-num" aria-controls="p-num" aria-selected="false" tabindex="-1">By part number</button>
</div>
<div class="panels">
<div role="tabpanel" id="p-car" aria-labelledby="tab-car"><?php finder(); ?></div>
<div role="tabpanel" id="p-vin" aria-labelledby="tab-vin" hidden><?php vin_form(); ?></div>
<div role="tabpanel" id="p-num" aria-labelledby="tab-num" hidden><form class="num" action="/parts" role="search"><label for="hq">Part number or name</label><div><input id="hq" name="q" type="search" placeholder="1355076R or alternator" required><button class="btn">Find it</button></div></form></div>
</div>
</div></section>

<section class="wrap block" id="categories">
<div class="title"><h2>Everything for the job on the lift</h2><a href="/parts">See all parts</a></div>
<div class="bento">
<?php foreach (['brakes', 'engine-cooling', 'suspension', 'sensors-ignition', 'alternators-starters', 'ac-heating', 'body-windows', 'steering', 'drivetrain', 'fuel-system', 'wheel-bearings', 'filters', 'exhaust', 'lighting'] as $k) echo '<a href="/parts/' . $k . '"><img src="' . img($k) . '" width="900" height="800" alt="" loading="lazy"><span><b>' . e(CATS[$k][0]) . '</b>' . (isset($n[$k]) ? number_format($n[$k]) . ' part numbers' : '') . '</span></a>'; ?>
</div>
</section>

<section class="supply" id="supply"><div class="wrap">
<h2>Who we supply</h2>
<div class="who">
<article><img src="<?= img('garage') ?>" width="1000" height="1100" alt="Car with its hood open in a repair garage" loading="lazy"><h3>Repair garages</h3><p>Brakes, steering, cooling and electrical for the cars you see every week. Send the VIN and we match the part.</p></article>
<article><img src="<?= img('bodyshop') ?>" width="1000" height="1100" alt="Man sanding the rear panel of a car" loading="lazy"><h3>Body shops</h3><p>Lights, window regulators, lift supports, condensers and radiators, so the car leaves complete.</p></article>
<article><img src="<?= img('dealer') ?>" width="1000" height="1100" alt="Rows of parked cars" loading="lazy"><h3>Dealers and fleets</h3><p>Get a line of cars road-ready. Put every vehicle on one list and get one answer.</p></article>
</div>
</div></section>

<section class="account">
<img src="<?= img('trade') ?>" width="1400" height="1100" alt="Man scanning boxes in a stockroom" loading="lazy">
<div><h2>Order every week? Get priced for it</h2>
<p>Tell us what you order most. The sales desk comes back with pricing for your shop, and the next order is a phone call or a WhatsApp message.</p>
<ul class="ticks"><li>Pricing based on what you buy</li><li>Order by phone, WhatsApp, email or at the counter</li><li>We check the fit against the VIN before you commit</li></ul>
<a class="btn big" href="/trade">Get trade pricing</a></div>
</section>

<section class="wrap block" id="makes">
<div class="title"><h2>Parts for the makes on your lot</h2><a href="/parts">See all parts</a></div>
<ul class="makes">
<?php foreach (['Acura','Audi','BMW','Buick','Cadillac','Chevrolet','Chrysler','Dodge','Ford','GMC','Honda','Hyundai','Infiniti','Jeep','Kia','Lexus','Lincoln','Mazda','Mercedes-Benz','MINI','Mitsubishi','Nissan','Porsche','Ram','Subaru','Suzuki','Tesla','Toyota','Volkswagen','Volvo'] as $m) { $f = '/assets/makes/' . strtolower($m) . '.svg'; echo '<li><a href="' . e(url('/parts', ['make' => $m])) . '">' . (is_file(dirname(__DIR__, 2) . $f) ? '<img src="' . $f . '" width="44" height="44" alt="" loading="lazy">' : '') . '<span>' . e($m) . '</span></a></li>'; } ?>
</ul>
</section>

<section class="flow" id="ordering"><div class="wrap">
<h2>How ordering works</h2>
<ol>
<li><h3>Build a list</h3><p>Look parts up by vehicle or number and add them. No match? Describe it in your own words.</p></li>
<li><h3>Send it</h3><p>Your list goes to the sales desk by WhatsApp or email, with the VIN if you have it.</p></li>
<li><h3>Get an answer</h3><p>We confirm price, availability and fit. Pick it up at the counter or ask about delivery.</p></li>
</ol>
</div></section>

<section class="call"><img src="<?= img('lift') ?>" width="1700" height="900" alt="" loading="lazy"><div class="wrap">
<h2>Car on the lift? Call the desk.</h2>
<a class="phone" href="tel:+14163985555"><?= PHONE ?></a>
<div class="acts"><a class="btn big wa" href="<?= e(wa('Hi JP Auto Parts, I need a price on: ')) ?>" target="_blank" rel="noopener">Send a WhatsApp</a><a class="btn big ghost" href="/contact">Directions to the counter</a></div>
</div></section>
<?php foot();
