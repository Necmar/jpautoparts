<?php if (!defined('JP')) exit;
if (!rules_public()) { http_response_code(404); require __DIR__ . '/404.php'; return; }
$n = RULES[$path]; $s = delivery_settings();
head("$n | JP Auto Parts Toronto", ['delivery' => 'How JP Auto Parts in Toronto delivers auto parts to garages, what it costs and how to pick up your order.', 'returns' => 'How to return auto parts to JP Auto Parts in Toronto, how you get your money back and how the core deposit works.', 'warranty' => 'Warranty on auto parts from JP Auto Parts in Toronto and how to make a claim.'][$path], "/$path"); ?>
<div class="wrap shop info">
<nav class="bar" aria-label="Rules"><?php foreach (RULES as $k => $x) echo "<a href=\"/$k\"" . ($k === $path ? ' aria-current="page"' : '') . ">$x</a>"; ?></nav>
<?php if (!rules_ok()) echo '<p class="ok note">This is a draft. JP Auto Parts has not approved these rules yet.</p>'; ?>
<h1><?= $n ?></h1>
<div class="text"><?php if ($path === 'delivery') { ?>
<table class="tab costs"><tbody><tr><td class="lead">Pick up in Toronto</td><td class="r">Free</td></tr>
<tr><td class="lead">Delivery in Ontario<?= $s['free'] !== null ? '<small>Free from ' . money($s['free']) . ' before tax</small>' : '' ?></td><td class="r"><?= $s['on'] === null ? 'We tell you the price first' : fee_text($s['on']) ?></td></tr>
<tr><td class="lead">Delivery in other provinces</td><td class="r"><?= $s['out'] === null ? 'We tell you the price first' : fee_text($s['out']) ?></td></tr></tbody></table>
<?php } echo rules_html(rules()[$path]); ?>
<p>Questions? Call <a href="tel:+14163985555"><?= PHONE ?></a> or email <a href="mailto:<?= EMAIL ?>"><?= EMAIL ?></a>.</p></div>
</div>
<?php foot();
