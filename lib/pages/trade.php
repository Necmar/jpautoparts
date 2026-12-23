<?php if (!defined('JP')) exit;
head('Trade pricing for garages, body shops and dealers | JP Auto Parts Toronto', 'Buy auto parts wholesale in Toronto. Tell JP Auto Parts about your business and what you order, and the sales desk comes back with your pricing.', '/trade');
band('Open a business account', 'Tell us about your shop and what you buy most. We set your own prices, and you order online.'); ?>
<div class="wrap shop">
<div class="part">
<div class="pitch">
<img src="<?= img('trade') ?>" width="1400" height="1100" alt="Man scanning boxes in a stockroom">
<h2>What helps us quote you</h2>
<ul class="ticks"><li>The makes and years you see most</li><li>The product groups you order every week</li><li>Whether you pick up or want it delivered within two days</li></ul>
<p>Already have an account? <a href="/login">Log in</a>.</p>
<p>Rather talk? Call <a href="tel:+14163985555"><?= PHONE ?></a>.</p>
</div>
<form class="buy" id="trade" data-send action="/send" method="post" novalidate>
<h2>Your business</h2>
<input type="hidden" name="kind" value="trade">
<label for="t-biz">Business name</label><input id="t-biz" name="biz" autocomplete="organization" maxlength="80">
<label for="t-type">Type of business</label><select id="t-type" name="type"><option>Repair garage</option><option>Body shop</option><option>Dealer</option><option>Fleet</option><option>Parts store</option><option>Other</option></select>
<label for="t-name">Your name</label><input id="t-name" name="name" autocomplete="name" maxlength="80">
<label for="t-phone">Phone</label><input id="t-phone" name="phone" type="tel" autocomplete="tel" maxlength="30">
<label for="t-email">Email</label><input id="t-email" name="email" type="email" autocomplete="email" maxlength="120">
<label for="t-note">What do you buy most? <small>optional</small></label><textarea id="t-note" name="note" rows="4" maxlength="2000" placeholder="Brakes and suspension, mostly Honda and Toyota"></textarea>
<?php trap(); ?>
<p class="err" role="alert"></p>
<button class="btn">Send request</button>
<p>The sales desk sets your prices and emails you a link to log in. <a href="/privacy">Privacy</a></p>
</form>
</div>
</div>
<?php foot();
