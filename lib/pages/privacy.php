<?php if (!defined('JP')) exit;
head('Privacy | JP Auto Parts', 'What this website stores and shares when you look up parts at JP Auto Parts.', '/privacy'); ?>
<div class="wrap shop text">
<h1>Privacy</h1>
<h2>Your list</h2><p>The parts you add stay in your own browser. We only see them when you send them to us by WhatsApp or email.</p>
<h2>Your VIN</h2><p>When you look up a VIN, your browser sends it to the public VIN service of the US National Highway Traffic Safety Administration, which returns the year, make and model. We do not store it on this website.</p>
<h2>Messages</h2><p>What you send us by WhatsApp or email is handled by those services, and we use it to answer your request.</p>
<h2>Cookies and tracking</h2><p>This website sets no tracking cookies and has no advertising or analytics. Our hosting provider keeps ordinary server logs for security.</p>
<h2>Questions</h2><p>Email <a href="mailto:<?= EMAIL ?>"><?= EMAIL ?></a> or call <?= PHONE ?>.</p>
</div>
<?php foot();
