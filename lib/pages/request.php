<?php if (!defined('JP')) exit;
head('My parts list | JP Auto Parts', 'Send your parts list to JP Auto Parts in Toronto by WhatsApp or email. The sales desk confirms price, availability and fit.', '/request'); ?>
<div class="wrap shop">
<h1>My list</h1>
<div class="part">
<div id="lines"><noscript><p>Your list needs JavaScript. You can also call us at <?= PHONE ?>.</p></noscript></div>
<form class="buy" id="send" novalidate>
<h2>Send it to the sales desk</h2>
<p>This is a request, not an order. Nothing is charged.</p>
<label for="r-name">Your name</label><input id="r-name" autocomplete="name" required>
<label for="r-biz">Business name</label><input id="r-biz" autocomplete="organization">
<label for="r-phone">Phone</label><input id="r-phone" type="tel" autocomplete="tel" required>
<label for="r-car">Vehicle or VIN</label><input id="r-car" placeholder="2015 Honda Civic">
<label for="r-get">How do you want to get it?</label><select id="r-get"><option>Pick up at the shop</option><option>Deliver it, within two days</option></select>
<label for="r-note">Anything else?</label><textarea id="r-note" rows="3" placeholder="Parts you could not find, engine size, left or right side"></textarea>
<p class="err" role="alert"></p>
<button class="btn" value="wa">Send by WhatsApp</button><button class="btn plain" value="mail">Send by email</button>
<p>WhatsApp or your mail app opens with the message ready. You press send there.</p>
</form>
</div>
</div>
<?php foot();
