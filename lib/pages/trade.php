<?php if (!defined('JP')) exit;
head('Trade pricing for garages, body shops and dealers | JP Auto Parts Toronto', 'Buy auto parts wholesale in Toronto. Tell JP Auto Parts about your business and what you order, and the sales desk comes back with your pricing.', '/trade');
band('Get trade pricing', 'Tell us about your shop and what you buy most. The sales desk comes back to you with pricing.'); ?>
<div class="wrap shop">
<div class="part">
<div class="pitch">
<img src="<?= img('trade') ?>" width="1400" height="1100" alt="Man scanning boxes in a stockroom">
<h2>What helps us quote you</h2>
<ul class="ticks"><li>The makes and years you see most</li><li>The product groups you order every week</li><li>Whether you pick up or want it delivered within two days</li></ul>
<p>Rather talk? Call <a href="tel:+14163985555"><?= PHONE ?></a>.</p>
</div>
<form class="buy" id="trade" novalidate>
<h2>Your business</h2>
<label for="t-biz">Business name</label><input id="t-biz" autocomplete="organization" required>
<label for="t-type">Type of business</label><select id="t-type"><option>Repair garage</option><option>Body shop</option><option>Dealer</option><option>Fleet</option><option>Parts store</option><option>Other</option></select>
<label for="t-name">Your name</label><input id="t-name" autocomplete="name" required>
<label for="t-phone">Phone</label><input id="t-phone" type="tel" autocomplete="tel" required>
<label for="t-note">What do you buy most?</label><textarea id="t-note" rows="4" placeholder="Brakes and suspension, mostly Honda and Toyota"></textarea>
<p class="err" role="alert"></p>
<button class="btn" value="wa">Send by WhatsApp</button><button class="btn plain" value="mail">Send by email</button>
<p>WhatsApp or your mail app opens with the message ready. You press send there.</p>
</form>
</div>
</div>
<?php foot();
