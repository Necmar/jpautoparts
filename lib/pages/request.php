<?php if (!defined('JP')) exit;
head('My parts list | JP Auto Parts', 'Send your parts list to JP Auto Parts in Toronto in one go. The sales desk confirms price, availability and fit.', '/request'); ?>
<div class="wrap shop">
<h1>My list</h1>
<div class="part">
<div><div id="lines"><noscript><p>Your list needs JavaScript. You can also call us at <?= PHONE ?>.</p></noscript></div>
<section class="paste" id="paste"><h2>Add many part numbers at once</h2>
<p>One number per line, with the quantity behind it. You can copy this from Excel or an email.</p>
<label for="bulk">Part numbers and quantities</label><textarea id="bulk" rows="6" spellcheck="false" placeholder="<?= sample() ? "JP-10101  4\nJP-10201  2" : "1355076R  4\nKC90334B  2" ?>"></textarea>
<button class="btn plain" type="button" id="check">Add these to my list</button>
<div class="found" role="status"></div></section></div>
<?php if ($m = buyer()) { ?>
<form class="buy" id="send" data-send action="/send" method="post" novalidate>
<h2>Place your order</h2>
<p>For <?= e($m['business']) ?>, with your own prices. We confirm availability before you pay anything.</p>
<?php if (hidden()) echo '<p>Your own prices are hidden, so the list shows list prices. The order gets your own prices.</p>'; ?>
<input type="hidden" name="kind" value="order"><input type="hidden" name="items"><?= csrf() ?>
<label for="r-po">Your order number <small>optional</small></label><input id="r-po" name="po" maxlength="40">
<label for="r-car">Vehicle or VIN <small>optional</small></label><input id="r-car" name="car" maxlength="140" placeholder="2015 Honda Civic">
<label for="r-get">How do you want to get it?</label><select id="r-get" name="get"><option>Pick up at the shop</option><option>Deliver it, within two days</option></select>
<?php $a = (json_decode($m['ship'] ?? '', true) ?: []) + ['street' => '', 'city' => '', 'prov' => $m['prov'] ?? 'ON', 'postal' => '']; ?>
<fieldset id="ship" hidden data-fee="<?= e(json_encode(delivery_settings())) ?>"<?= hidden() ? ' data-hidden' : '' ?>><legend>Delivery address</legend>
<label for="r-st">Street and number</label><input id="r-st" name="street" autocomplete="street-address" maxlength="100" value="<?= e($a['street']) ?>">
<label for="r-ci">City</label><input id="r-ci" name="city" autocomplete="address-level2" maxlength="60" value="<?= e($a['city']) ?>">
<div class="two"><div><label for="r-pr">Province</label><select id="r-pr" name="prov"><?php foreach (PROVINCES as $k => $x) echo "<option value=\"$k\"" . ($k === $a['prov'] ? ' selected' : '') . ">$x[0]</option>"; ?></select></div><div><label for="r-pc">Postal code</label><input id="r-pc" name="postal" autocomplete="postal-code" autocapitalize="characters" maxlength="7" placeholder="M3J 2C3" value="<?= e($a['postal']) ?>"></div></div>
<p id="fee" role="status"></p></fieldset>
<label for="r-note">Anything else? <small>optional</small></label><textarea id="r-note" name="note" rows="3" maxlength="2000" placeholder="Left or right side, best time to deliver"></textarea>
<p class="err" role="alert"></p>
<button class="btn">Place order</button>
<p>You get a confirmation by email and can follow the order in <a href="/account">your account</a>.<?php if (rules_public()) echo ' Read the rules for <a href="/delivery">delivery</a> and <a href="/returns">returns</a>.'; ?></p>
</form>
<?php } elseif (is_admin()) { ?>
<div class="buy"><h2>You are logged in as admin</h2><p>Only customers can place an order here. <?= viewing() ? 'The prices on this list are those of ' . e(viewing()['business']) . '.' : 'To see the prices of a customer, open that customer and choose “View the website with these prices”.' ?></p><a class="btn plain" href="/admin/customers">Customers</a></div>
<?php } else { ?>
<form class="buy" id="send" data-send action="/send" method="post" novalidate>
<h2>Send it to the sales desk</h2>
<p>This is a request, not an order. Nothing is charged. Business customer? <a href="/login?next=/request">Log in to order with your prices</a>.</p>
<input type="hidden" name="kind" value="list"><input type="hidden" name="items">
<label for="r-name">Your name</label><input id="r-name" name="name" autocomplete="name" maxlength="80">
<label for="r-biz">Business name <small>optional</small></label><input id="r-biz" name="biz" autocomplete="organization" maxlength="80">
<label for="r-phone">Phone</label><input id="r-phone" name="phone" type="tel" autocomplete="tel" maxlength="30">
<label for="r-email">Email, for a confirmation <small>optional</small></label><input id="r-email" name="email" type="email" autocomplete="email" maxlength="120">
<label for="r-car">Vehicle or VIN <small>optional</small></label><input id="r-car" name="car" maxlength="140" placeholder="2015 Honda Civic">
<label for="r-get">How do you want to get it?</label><select id="r-get" name="get"><option>Pick up at the shop</option><option>Deliver it, within two days</option></select>
<label for="r-note">Anything else? <small>optional</small></label><textarea id="r-note" name="note" rows="3" maxlength="2000" placeholder="Parts you could not find, left or right side"></textarea>
<?php trap(); ?>
<p class="err" role="alert"></p>
<button class="btn">Send request</button>
<p>Rather use WhatsApp? <a id="wa" href="<?= wa() ?>" target="_blank" rel="noopener">Send your list there</a>. <a href="/privacy">Privacy</a></p>
</form>
<?php } ?>
</div>
</div>
<?php foot();
