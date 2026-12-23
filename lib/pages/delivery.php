<?php if (!defined('JP') || !is_admin()) exit;
function delivery_page($error) { $s = delivery_settings(); $post = $_SERVER['REQUEST_METHOD'] === 'POST'; $a = fn($k) => e($post && isset($_POST[$k]) ? field($k, 12) : ($s[$k] === null ? '' : number_format($s[$k] / 100, 2, '.', ''))); $r = rules(); ?>
<?php if ($error) echo '<p class="ok bad" role="alert">' . e($error) . '</p>'; ?>
<h1>Delivery and rules</h1>
<form class="edit" method="post" action="/admin/delivery"><?= csrf() ?><h2 style="margin-top:0">Delivery costs</h2><p>Before tax. The customer sees them while ordering. Pick up is always free.<?= setting('delivery') === '' ? ' These amounts are made-up examples.' : '' ?></p>
<div class="lvl"><div><label for="d-on">In Ontario</label><input id="d-on" name="on" inputmode="decimal" value="<?= $a('on') ?>"></div><div><label for="d-fr">Free in Ontario from</label><input id="d-fr" name="free" inputmode="decimal" value="<?= $a('free') ?>"></div><div><label for="d-ou">Other provinces</label><input id="d-ou" name="out" inputmode="decimal" value="<?= $a('out') ?>"></div></div>
<p class="soft">Leave the costs empty if you want to fill them in for each order. The customer then reads that you let them know. Leave “Free in Ontario from” empty if delivery is never free.</p>
<div class="acts"><button class="btn" name="do" value="costs">Save costs</button></div></form>
<form class="edit" id="rules" method="post" action="/admin/delivery"><?= csrf() ?><h2>Rules on the website</h2>
<?php if (!rules_ok()) echo '<p class="ok note" style="margin:14px 0">These texts are drafts. Read them, change them to your own rules and approve them. Until then every page says that it is a draft.</p>'; ?>
<p>Start a line with ## for a heading and with - for a list.</p>
<?php foreach (RULES as $k => $n) echo "<label for=\"r-$k\" style=\"margin-top:22px\">$n, <a href=\"/$k\" target=\"_blank\">view the page</a></label><textarea id=\"r-$k\" name=\"r_$k\" rows=\"14\" maxlength=\"6000\">" . e($post && isset($_POST["r_$k"]) ? field("r_$k", 6000, true) : $r[$k]) . '</textarea>'; ?>
<label style="margin-top:20px"><input type="checkbox" name="ok" value="1"<?= rules_ok() ? ' checked' : '' ?> style="width:auto;min-height:0;margin-right:8px">These are our rules. Remove the draft notice.</label>
<div class="acts"><button class="btn" name="do" value="rules">Save rules</button></div></form>
<?php }
