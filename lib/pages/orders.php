<?php if (!defined('JP') || !is_admin()) exit;
/* fields for the delivery address, for the customer and for the sales desk */
function phone_page($error) {
  $cs = q("SELECT * FROM customers WHERE role='customer' AND status<>'blocked' ORDER BY business COLLATE NOCASE")->fetchAll(); $o = $GLOBALS['draft'] ?? null; $post = $_SERVER['REQUEST_METHOD'] === 'POST'; $cid = (int) ($_POST['cid'] ?? $_GET['c'] ?? 0); $v = fn($k, $n = 140) => $post ? e(field($k, $n, true)) : ''; $go = str_starts_with(field('get', 60), 'Deliver'); ?>
<?php if ($error) echo '<p class="ok bad" role="alert">' . e($error) . '</p>'; ?>
<h1>New order</h1><p class="intro">For a customer who calls or walks in. The prices of the customer are filled in for you.</p>
<?php if (!$cs) { echo '<p>There are no customers yet. <a href="/admin/customer">Add the customer first</a>.</p>'; return; } ?>
<form class="edit phone" method="post" action="/admin/new"><?= csrf() ?>
<div class="grid"><div><label for="n-c">Customer</label><select id="n-c" name="cid"><option value="">Choose a customer</option><?php foreach ($cs as $c) echo '<option value="' . $c['id'] . '"' . ((int) $c['id'] === $cid ? ' selected' : '') . ' data-ship="' . e($c['ship'] ?: json_encode(['prov' => $c['prov']])) . '">' . e($c['business'] . ($c['name'] ? ", $c[name]" : '')) . '</option>'; ?></select><p class="soft" style="margin-top:6px">Not in the list? <a href="/admin/customer">Add the customer</a>.</p>
<label for="n-p" style="margin-top:14px">Part numbers and quantities</label><textarea id="n-p" name="parts" rows="7" spellcheck="false" placeholder="CFC465AK2  2&#10;BAW BES2943R  4"><?= $v('parts', 8000) ?></textarea><p class="soft" style="margin-top:6px">One part on each line, with the quantity behind it.</p></div>
<div><label for="r-get">How do they want to get it?</label><select id="r-get" name="get"><option>Pick up at the shop</option><option<?= $go ? ' selected' : '' ?>>Deliver it, within two days</option></select>
<?php ship_fields(['street' => field('street', 100), 'city' => field('city', 60), 'prov' => field('prov', 2) ?: 'ON', 'postal' => field('postal', 10)]); ?>
<label for="n-po" style="margin-top:14px">Their order number <small>optional</small></label><input id="n-po" name="po" maxlength="40" value="<?= $v('po', 40) ?>"><label for="n-ca" style="margin-top:14px">Vehicle or VIN <small>optional</small></label><input id="n-ca" name="car" maxlength="140" value="<?= $v('car') ?>"><label for="n-no" style="margin-top:14px">Message <small>optional, the customer can read this</small></label><textarea id="n-no" name="note" rows="2" maxlength="2000"><?= $v('note', 2000) ?></textarea></div></div>
<?php if ($o) { echo '<h2>Check the order</h2>'; if ($o['open']) echo '<p class="ok note">Part numbers without a price are not in the price list. You can fill in the price after you place the order.</p>'; can('cost') ? profit_table($o) : order_table(json_decode($o['lines'], true), $o); } ?>
<div class="acts"><button class="btn<?= $o ? ' plain' : '' ?>" name="do" value="show"><?= $o ? 'Show prices again' : 'Show prices' ?></button><?php if ($o) { ?><button class="btn" name="do" value="place">Place order</button><label class="tick"><input type="checkbox" name="tell" value="1" checked> Email the customer</label><?php } ?></div></form>
<?php }

/* on the page of one order: change the parts, as long as there is no invoice */
function change_box($o, $error) {
  if (!changeable($o)) return; $bad = $error && ($_POST['do'] ?? '') === 'lines'; $p = fn($a, $k, $d) => e($bad && is_string($_POST[$a][$k] ?? null) ? $_POST[$a][$k] : $d); ?>
<details class="inv change"<?= $bad ? ' open' : '' ?>><summary>Change the parts</summary><p>Fill in 0 to take a part out. The parts you add get the price of this customer.</p>
<form method="post" action="/admin/order"><?= csrf() ?><input type="hidden" name="do" value="lines"><input type="hidden" name="ref" value="<?= e($o['ref']) ?>"><input type="hidden" name="key" value="<?= lines_key($o) ?>">
<table class="tab nums"><thead><tr><th>Part</th><th class="r">Quantity</th><th class="r">Price each</th></tr></thead><tbody>
<?php foreach (json_decode($o['lines'], true) ?: [] as $k => $x) echo '<tr><td class="lead">' . e($x['d']) . '<small>' . e(trim("$x[b] $x[n]")) . '</small></td><td class="r" data-l="Quantity"><input name="q[' . $k . ']" inputmode="numeric" maxlength="3" aria-label="' . e("Quantity of $x[n]") . '" value="' . $p('q', $k, $x['q']) . '"></td><td class="r" data-l="Price each">' . ($x['p'] === null ? 'On request' : (can('cost') ? '<input name="pr[' . $k . ']" inputmode="decimal" aria-label="' . e("Price of $x[n]") . '" value="' . $p('pr', $k, number_format($x['p'] / 100, 2, '.', '')) . '">' : money($x['p']))) . '</td></tr>'; ?></tbody></table>
<label for="l-add" style="margin-top:18px">Add parts</label><textarea class="wide" id="l-add" name="add" rows="3" spellcheck="false" placeholder="CFC465AK2  2"><?= $bad ? e(field('add', 4000, true)) : '' ?></textarea>
<?php if ($o['email'] !== EXAMPLE_MAIL) echo '<label class="tick"><input type="checkbox" name="tell" value="1" checked> Email the new order to the customer</label>'; ?>
<button class="btn">Save the changes</button></form></details>
<?php }
function history_box($o) { $es = q('SELECT * FROM events WHERE oid=? ORDER BY id DESC LIMIT 50', [$o['id']])->fetchAll(); if (!$es) return; ?>
<div class="hist"><h3>History</h3><ul><?php foreach ($es as $x) echo '<li><span>' . date('M j, H:i', $x['at']) . ', ' . e($x['who']) . '</span>' . e($x['what']) . '</li>'; ?></ul></div>
<?php }
/* an order for someone who may not see cost prices */
function plain_table($o) { order_table(json_decode($o['lines'], true) ?: [], $o); }

function team_page($error) {
  $t = q("SELECT * FROM customers WHERE role='staff' ORDER BY status, name COLLATE NOCASE")->fetchAll(); $post = $error !== ''; $pid = (int) ($_POST['id'] ?? 0);
  $opt = function ($cur) { $h = ''; foreach (RIGHTS as $k => [$n]) $h .= "<option value=\"$k\"" . ($k === $cur ? ' selected' : '') . ">$n</option>"; return $h; }; ?>
<?php if ($error) echo '<p class="ok bad" role="alert">' . e($error) . '</p>'; ?>
<h1>Employees</h1><p class="intro">Give everyone their own login. Then you see in the history of an order who did what, and not everyone sees the cost prices.</p>
<dl class="rights"><?php foreach (RIGHTS as [$n, $x]) echo "<div><dt>$n</dt><dd>$x</dd></div>"; ?><div><dt>Owner</dt><dd>Everything, and manages these logins. That is you, <?= e(me()['email']) ?>.</dd></div></dl>
<?php foreach ($t as $x) { $h = fn($do) => csrf() . '<input type="hidden" name="id" value="' . $x['id'] . '"><input type="hidden" name="do" value="' . $do . '">'; ?>
<div class="inv person"><p><b><?= e($x['name']) ?></b> <?= $x['status'] === 'blocked' ? '<span class="st late">Blocked</span>' : '' ?><br><span class="soft"><?= e($x['email']) ?>, <?= $x['seen'] ? 'last here ' . date('M j, Y H:i', $x['seen']) : 'has not logged in yet' ?></span></p>
<form class="payline" method="post" action="/admin/team"><?= $h('save') ?><div><label for="m-n<?= $x['id'] ?>">Name</label><input id="m-n<?= $x['id'] ?>" name="name" maxlength="80" value="<?= e($post && $pid === (int) $x['id'] ? field('name', 80) : $x['name']) ?>"></div><div><label for="m-r<?= $x['id'] ?>">Rights</label><select id="m-r<?= $x['id'] ?>" name="rights"><?= $opt($x['rights']) ?></select></div><label class="tick"><input type="checkbox" name="blocked" value="1"<?= $x['status'] === 'blocked' ? ' checked' : '' ?>> Blocked</label><button class="btn plain">Save</button></form>
<?php if ($x['status'] === 'active') echo '<form method="post" action="/admin/team">' . $h('link') . '<button class="link">Email a new login link</button></form>'; ?></div>
<?php } ?>
<form class="edit" method="post" action="/admin/team" style="margin-top:44px"><?= csrf() ?><input type="hidden" name="do" value="add"><h2>Add an employee</h2><div class="grid" style="margin-top:14px"><div><label for="m-n">Name</label><input id="m-n" name="name" maxlength="80" value="<?= $post && !$pid ? e(field('name', 80)) : '' ?>"></div><div><label for="m-e">Email, used to log in</label><input id="m-e" name="email" type="email" maxlength="120" value="<?= $post && !$pid ? e(field('email', 120)) : '' ?>"></div><div><label for="m-r">Rights</label><select id="m-r" name="rights"><?= $opt($post && !$pid ? field('rights', 10) : 'sales') ?></select></div></div>
<div class="acts"><button class="btn">Add and email the login link</button></div></form>
<form class="edit" method="post" action="/admin/team" style="margin-top:44px"><?= csrf() ?><input type="hidden" name="do" value="me"><h2>Your own name</h2><p>This is the name in the history of an order.</p><div class="payline"><div><label for="m-me">Name</label><input id="m-me" name="name" maxlength="80" value="<?= e(me()['name']) ?>"></div><button class="btn plain">Save</button></div></form>
<?php }
