<?php if (!defined('JP')) exit;
head('Contact and directions | JP Auto Parts Toronto', 'JP Auto Parts, 4471 Chesswood Drive, Toronto, ON M3J 2C3. Phone 416-398-5555, fax 416-398-5556.', '/contact');
$map = 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode('4471 Chesswood Drive, Toronto, ON M3J 2C3'); ?>
<?php band("Contact", "Call, message or come to the counter."); ?>
<div class="wrap shop contact">
<div class="part">
<div><address>4471 Chesswood Drive<br>Toronto, ON M3J 2C3</address><p>Call before you drive over. We tell you whether the part is here and when we are open.</p><p><a class="btn" href="tel:+14163985555">Call <?= PHONE ?></a> <a class="btn plain" href="<?= e($map) ?>" target="_blank" rel="noopener">Open in Google Maps</a></p></div>
<table><tr><th>Phone</th><td><a href="tel:+14163985555"><?= PHONE ?></a></td></tr><tr><th>WhatsApp</th><td><a href="https://wa.me/<?= WHATSAPP ?>" target="_blank" rel="noopener">289-637-4422</a></td></tr><tr><th>Email</th><td><a href="mailto:<?= EMAIL ?>"><?= EMAIL ?></a></td></tr><tr><th>Fax</th><td>416-398-5556</td></tr></table>
</div>
<?php if (hours()) { echo '<h2>Opening hours</h2><table class="hours">'; foreach (hours() as $d => $t) echo "<tr><th>$d</th><td>$t</td></tr>"; echo '</table>'; } ?>
<h2>Have this ready</h2>
<ul class="plainlist"><li>Your VIN, or the year, make, model and engine</li><li>Left or right, front or rear</li><li>The number on the old part, if you can read it</li></ul>
</div>
<?php foot();
