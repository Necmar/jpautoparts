<?php if (!defined('JP') || !is_admin()) exit;
function invoices_page($error) { $is = q('SELECT i.*, c.business, o.ref FROM invoices i LEFT JOIN customers c ON c.id=i.cid LEFT JOIN orders o ON o.id=i.oid ORDER BY i.year DESC, i.seq DESC LIMIT 500')->fetchAll(); $s = invoice_settings(); $v = fn($k) => e($_SERVER['REQUEST_METHOD'] === 'POST' ? field($k, 400, true) : $s[$k]); ?>
<?php if ($error) echo '<p class="ok bad" role="alert">' . e($error) . '</p>'; ?>
<h1>Invoices</h1><p class="intro">An order with the status Completed gets an invoice by itself. The customer receives it by email as a PDF.</p>
<?php if ($s['hst'] === '') echo '<p class="ok note">Fill in your HST number <a href="#details">below</a>. Until then the invoices show an example number and say that they are not valid.</p>';
if (!$is) echo '<p>There are no invoices yet.</p>'; else { ?><table class="tab"><thead><tr><th>Invoice</th><th>Customer</th><th>Order</th><th>Date</th><th class="r">Before tax</th><th class="r">Total</th></tr></thead><tbody>
<?php foreach ($is as $i) echo '<tr><td class="lead"><a href="/admin/invoice?no=' . e($i['no']) . '" target="_blank">' . e($i['no']) . '</a></td><td data-l="Customer">' . e($i['business'] ?? '') . '</td><td data-l="Order"><a href="/admin/order?ref=' . e($i['ref']) . '">' . e($i['ref']) . '</a></td><td data-l="Date">' . date('M j, Y', $i['at']) . '</td><td class="r" data-l="Before tax">' . money($i['sub']) . '</td><td class="r" data-l="Total">' . money($i['total']) . '</td></tr>'; ?></tbody></table><?php } ?>
<form class="edit" id="details" method="post" action="/admin/invoices"><?= csrf() ?><h2>Your details on the invoice</h2><p>For new invoices. Existing invoices keep their amounts.</p>
<div class="grid" style="margin-top:18px"><div><label for="i-n">Business name</label><input id="i-n" name="name" maxlength="80" value="<?= $v('name') ?>"></div><div><label for="i-h">HST number</label><input id="i-h" name="hst" maxlength="30" value="<?= $v('hst') ?>" placeholder="9 digits, RT and 4 digits"></div>
<div><label for="i-a">Address</label><textarea id="i-a" name="address" rows="3" maxlength="200"><?= $v('address') ?></textarea></div><div><label for="i-p">How to pay <small>optional</small></label><textarea id="i-p" name="pay" rows="3" maxlength="400" placeholder="For example your bank details or e-Transfer address"><?= $v('pay') ?></textarea></div>
<div><div><label for="i-d">Days to pay</label><input id="i-d" name="days" inputmode="numeric" maxlength="3" value="<?= $v('days') ?>"></div></div></div>
<h2>Tax by province</h2><p>The tax follows the place of delivery. Pick up at the shop is always Ontario. For other orders the province of the customer counts.</p>
<ul class="prov"><?php foreach (PROVINCES as [$n, $t, $r]) echo '<li>' . e($n) . "<span>$t $r%</span></li>"; ?></ul>
<p class="soft">Provincial taxes such as PST and QST are not added. Ask your accountant if you have to register for them.</p>
<div class="acts"><button class="btn">Save details</button></div></form>
<?php }
/* on the page of one order */
function invoice_box($o) { $i = invoice('oid', $o['id']); if (!$i && $o['status'] !== 'done') return; ?>
<div class="inv"><h3>Invoice</h3><?php if ($i) { ?><p><a href="/admin/invoice?no=<?= e($i['no']) ?>" target="_blank"><?= e($i['no']) ?></a>, <?= date('M j, Y', $i['at']) ?>, <?= money($i['total']) ?> with tax. <a href="/admin/invoice?no=<?= e($i['no']) ?>&amp;save=1">Download</a></p><?php if ($o['status'] !== 'done') echo '<p>This order had the status Completed before. The invoice stays as it is.</p>'; }
else echo '<p>This order has no invoice yet.</p>'; if ($o['status'] === 'done') { ?><form method="post" action="/admin/invoice"><?= csrf() ?><input type="hidden" name="ref" value="<?= e($o['ref']) ?>"><button class="btn plain"><?= $i ? 'Email the invoice again' : 'Make and email the invoice' ?></button></form><?php } ?></div>
<?php }
