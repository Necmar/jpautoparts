<?php if (!defined('JP')) exit;
$m = buyer(); $d = top_discounts(); missing_invoices($m['id']);
$o = $path === 'account/order' ? one('SELECT * FROM orders WHERE ref=? AND cid=?', [str('ref'), $m['id']]) : null;
if ($path === 'account/order' && !$o) go('/account');
head(($o ? "Order $o[ref]" : 'My account') . ' | JP Auto Parts', 'Your orders and prices at JP Auto Parts.', '/account'); ?>
<div class="wrap shop">
<h1><?= $o ? 'Order ' . e($o['ref']) : e($m['business']) ?></h1>
<nav class="bar" aria-label="Account"><a href="/account"<?= $o ? '' : ' aria-current="page"' ?>>Orders and prices</a><a href="/parts">Find parts</a><a href="/request#paste">Order by part number</a><form method="post" action="/account/logout"><?= csrf() ?><button class="link">Log out</button></form></nav>
<?php if (flash()) echo '<p class="ok" role="status">' . e(flash()) . '</p>'; ?>
<?php if ($o) { $lines = json_decode($o['lines'], true); ?>
<div class="acct"><div><?php order_table($lines, $o); ?></div>
<aside><div class="box"><h2>Details</h2><ul><li><span>Status</span><?= status_tag($o['status']) ?></li><li><span>Date</span><span><?= date('M j, Y', $o['at']) ?></span></li><?php if ($o['po']) echo '<li><span>Your order number</span><span>' . e($o['po']) . '</span></li>'; ?><li><span>Delivery</span><span><?= e($o['delivery']) ?><?= $o['ship'] !== '' ? '<br>' . nl2br(e($o['ship'])) : '' ?></span></li><?php $i = invoice('oid', $o['id']); if ($i) echo '<li><span>Payment</span><span>' . e(pay_text($i)) . '</span></li>'; ?></ul><?php if ($o['note']) echo '<p>' . nl2br(e($o['note'])) . '</p>'; ?></div>
<?php if ($k = invoice_link($o, '/account')) echo '<p class="dl"><a class="btn plain" href="' . e($k[1]) . '">' . e($k[0]) . '</a></p>'; elseif (($o['open'] || $o['fee'] === null) && $o['status'] !== 'cancelled') echo '<p class="soft" style="margin-top:16px">You can download the invoice as soon as the sales desk filled in all prices.</p>';
if ($i) foreach (credits_of($i) as $c) echo '<p class="dl" style="margin-top:12px"><a class="btn plain" href="/account/invoice?no=' . e($c['no']) . '&amp;save=1">Download credit note ' . e($c['no']) . '</a></p>'; ?>
<p style="margin-top:12px"><button class="btn" data-again="<?= e(json_encode(array_map(fn($x) => ['b' => $x['b'], 'n' => $x['n'], 'd' => $x['d'], 'p' => $x['p'], 'q' => $x['q']], $lines))) ?>">Order again</button></p></aside></div>
<?php } else { $os = q('SELECT o.*, i.no FROM orders o LEFT JOIN invoices i ON i.oid=o.id WHERE o.cid=? ORDER BY o.at DESC LIMIT 200', [$m['id']])->fetchAll(); ?>
<div class="acct"><div><h2>Your orders</h2>
<?php if (!$os) echo '<p>You have no orders yet. <a href="/parts">Find parts</a> or <a href="/request#paste">paste a list of part numbers</a>.</p>'; else { ?>
<table class="tab"><thead><tr><th>Order</th><th>Date</th><th>Status</th><th>Invoice</th><th class="r">Total before tax</th></tr></thead><tbody>
<?php foreach ($os as $x) echo '<tr><td class="lead"><a href="/account/order?ref=' . e($x['ref']) . '">' . e($x['ref']) . '</a>' . ($x['po'] ? '<small>' . e($x['po']) . '</small>' : '') . '</td><td data-l="Date">' . date('M j, Y', $x['at']) . '</td><td data-l="Status">' . status_tag($x['status']) . '</td><td data-l="Invoice"><span>' . (($k = invoice_link($x, '/account')) ? '<a href="' . e($k[1]) . '" aria-label="' . e($k[0]) . '">' . ($x['no'] ? e($x['no']) : 'Pro forma') . '</a>' . ($x['no'] ? '<small>' . e(pay_text(invoice('no', $x['no']))) . '</small>' : '') : (($x['open'] || $x['fee'] === null) && $x['status'] !== 'cancelled' ? '<span class="soft">After price check</span>' : '')) . '</span></td><td class="r" data-l="Total before tax">' . money($x['total']) . '</td></tr>'; ?>
</tbody></table><?php } ?></div>
<aside><div class="box"><h2>Your discounts</h2><?php if ($d) { echo '<ul>'; foreach (group_links() as $k => $n) if (isset($d[$k])) echo '<li><a href="/parts/' . $k . '">' . e($n) . '</a><span>up to ' . pct($d[$k]) . '</span></li>'; echo '</ul><p>These are already taken off the prices on the website. On some parts the discount is lower.</p>'; } else echo '<p>No discounts are set yet. Call us at ' . PHONE . '.</p>'; ?></div>
<div class="box"><h2>Your details</h2><p><?= e($m['name']) ?><br><?= e($m['phone']) ?><br><?= e($m['email']) ?></p><p>Something changed? Call <a href="tel:+14163985555"><?= PHONE ?></a>.</p></div></aside></div>
<?php } ?>
</div>
<?php foot();
