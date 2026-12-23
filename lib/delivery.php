<?php
if (!defined('JP')) exit;
/* Delivery address, delivery costs and the pages with the rules for delivery, returns and warranty. */
/* the first letter of a postal code gives the province, which decides the tax */
const POSTAL = ['A' => 'NL', 'B' => 'NS', 'C' => 'PE', 'E' => 'NB', 'G' => 'QC', 'H' => 'QC', 'J' => 'QC', 'K' => 'ON', 'L' => 'ON', 'M' => 'ON', 'N' => 'ON', 'P' => 'ON', 'R' => 'MB', 'S' => 'SK', 'T' => 'AB', 'V' => 'BC', 'X' => 'NT NU', 'Y' => 'YT'];
/* amounts in cents. Examples until they are saved on /admin/delivery. null: the sales desk fills in the costs for each order */
function delivery_settings() { return (json_decode(setting('delivery'), true) ?: []) + ['on' => 1500, 'free' => 25000, 'out' => null]; }
function delivery_fee($sum, $prov) { $s = delivery_settings(); return $prov === 'ON' ? ($s['free'] !== null && $sum >= $s['free'] ? 0 : $s['on']) : $s['out']; }
function fee_text($f) { return $f === null ? 'We let you know' : ($f ? money($f) : 'Free'); }
function delivered($o) { return !str_starts_with($o['delivery'], 'Pick'); }
/* the address from the order form: [address] or [null, error, field] */
function ship_address() {
  $a = ['street' => field('street', 100), 'city' => field('city', 60), 'prov' => field('prov', 2), 'postal' => strtoupper(preg_replace('/\s/', '', field('postal', 10)))];
  if ($a['street'] === '') return [null, 'Fill in the street and number for the delivery.', 'street'];
  if ($a['city'] === '') return [null, 'Fill in the city for the delivery.', 'city'];
  if (!isset(PROVINCES[$a['prov']])) return [null, 'Choose the province for the delivery.', 'prov'];
  if (!preg_match('/^[ABCEGHJ-NPRSTVXY]\d[ABCEGHJ-NPRSTV-Z]\d[ABCEGHJ-NPRSTV-Z]\d$/', $a['postal'])) return [null, 'Check the postal code. It looks like M3J 2C3.', 'postal'];
  if (!str_contains(POSTAL[$a['postal'][0]], $a['prov'])) return [null, 'This postal code is not in ' . PROVINCES[$a['prov']][0] . '. Check the postal code and the province.', 'postal'];
  $a['postal'] = substr($a['postal'], 0, 3) . ' ' . substr($a['postal'], 3); return [$a];
}
/* the fields for it, on the list of the customer and on the order form of the sales desk */
function ship_fields($a) { ?>
<fieldset id="ship" hidden data-fee="<?= e(json_encode(delivery_settings())) ?>"<?= hidden() ? ' data-hidden' : '' ?>><legend>Delivery address</legend>
<label for="r-st">Street and number</label><input id="r-st" name="street" autocomplete="street-address" maxlength="100" value="<?= e($a['street']) ?>">
<label for="r-ci">City</label><input id="r-ci" name="city" autocomplete="address-level2" maxlength="60" value="<?= e($a['city']) ?>">
<div class="two"><div><label for="r-pr">Province</label><select id="r-pr" name="prov"><?php foreach (PROVINCES as $k => $x) echo "<option value=\"$k\"" . ($k === $a['prov'] ? ' selected' : '') . ">$x[0]</option>"; ?></select></div><div><label for="r-pc">Postal code</label><input id="r-pc" name="postal" autocomplete="postal-code" autocapitalize="characters" maxlength="7" placeholder="M3J 2C3" value="<?= e($a['postal']) ?>"></div></div>
<p id="fee" role="status"></p></fieldset>
<?php }
function ship_text($a) { return "$a[street]\n$a[city], $a[prov] $a[postal]"; }

function delivery_tables($db) {
  if ($db->query('PRAGMA user_version')->fetchColumn() >= 5) return;
  $db->exec('BEGIN IMMEDIATE');
  try {
    if ($db->query('PRAGMA user_version')->fetchColumn() < 5) $db->exec("ALTER TABLE orders ADD COLUMN ship TEXT DEFAULT ''; ALTER TABLE orders ADD COLUMN prov TEXT DEFAULT ''; ALTER TABLE orders ADD COLUMN fee INT DEFAULT 0; ALTER TABLE customers ADD COLUMN ship TEXT DEFAULT '';
      ALTER TABLE invoices ADD COLUMN paid INT DEFAULT 0; ALTER TABLE invoices ADD COLUMN how TEXT DEFAULT '';
      CREATE TABLE credits(id INTEGER PRIMARY KEY, no TEXT UNIQUE, year INT, seq INT, iid INT, cid INT, at INT, sub INT, taxed INT, total INT, data TEXT, UNIQUE(year,seq)); CREATE INDEX cr ON credits(iid); PRAGMA user_version=5;");
    $db->exec('COMMIT');
  } catch (Throwable $e) { $db->exec('ROLLBACK'); throw $e; }
}

/* The rules. The texts below are drafts by the web developer, not the rules of JP Auto Parts. They get a notice until an admin approves them,
   and outside the demo site they stay hidden until then. "## " starts a heading, "- " a list item. */
const RULES = ['delivery' => 'Delivery', 'returns' => 'Returns', 'warranty' => 'Warranty'];
const DRAFT_RULES = [
'delivery' => "We bring your parts to your shop, or you pick them up at 4471 Chesswood Drive in Toronto.

## When you get your parts
- We deliver within two days after we confirm your order.
- Is a part not in stock? Then we call you before we confirm, and you decide if you want to wait.
- Outside Ontario the sales desk tells you the delivery time.

## When the parts arrive
- Check the box before you sign for it. Write visible damage on the delivery note.
- Is a part damaged or missing? Tell us within 2 business days and send a photo.

## Pick up
- You get an email when your order is ready. Bring your order number.
- We keep your parts for 7 days.",
'returns' => "Is it the wrong part, or did the job change? You can send most parts back.

## The rules
- Return the part within 30 days after the invoice date.
- The part is not used or installed and is in its original box.
- Send us the invoice number and the reason first. Then we tell you how to return it.
- For a part you ordered by mistake we keep 15% for handling.
- Did we send the wrong part? Then you get the full amount back and we pay for the return.

## What you cannot return
- Parts we ordered specially for you.
- Electrical parts of which the box was opened.
- Fluids, gaskets and parts that were installed.

## Your money back
You get a credit note by email. We take the amount off your open invoice. Did you already pay? Then we pay it back within 10 business days.

## Core deposit
On some parts, such as alternators, starters and calipers, you pay a deposit for the old part. Bring the old part back in the box of the new one within 30 days and you get the deposit back. The old part has to be complete.",
'warranty' => "The warranty comes from the manufacturer of the part. The length differs for each brand.

## How to make a claim
- Call us or send an email with the invoice number, the part number and what is wrong.
- Send a photo, and the mileage at installation and now.
- We send the claim to the manufacturer and tell you the answer.

## What is not covered
- Normal wear, such as worn brake pads.
- Damage by wrong installation, an accident or racing.
- Labour, towing and rental cars, unless the manufacturer says so in writing.

These rules do not take away any rights that you have by law.",
];
function rules() { return array_merge(DRAFT_RULES, array_filter(json_decode(setting('rules'), true) ?: [], fn($t) => trim($t) !== '')); }
function rules_ok() { return setting('rules-ok') === '1'; }
function rules_public() { return demo() || rules_ok(); }
function rules_html($t) {
  $h = ''; $list = false;
  foreach (preg_split('/\r?\n/', $t) as $l) { $l = trim($l); $li = str_starts_with($l, '- '); if ($list && !$li) { $h .= '</ul>'; $list = false; } if ($l === '') continue; if ($li && !$list) { $h .= '<ul>'; $list = true; }
    $h .= $li ? '<li>' . e(substr($l, 2)) . '</li>' : (str_starts_with($l, '## ') ? '<h2>' . e(substr($l, 3)) . '</h2>' : '<p>' . e($l) . '</p>'); }
  return $h . ($list ? '</ul>' : '');
}
function handle_delivery($path) {
  if ($path !== 'admin/delivery') return null;
  if (($_POST['do'] ?? '') === 'rules') {
    $r = []; foreach (RULES as $k => $n) { $r[$k] = field("r_$k", 6000, true); if ($r[$k] === '') return "Not saved. The page $n is empty."; }
    setting('rules', json_encode($r)); setting('rules-ok', empty($_POST['ok']) ? '0' : '1'); go('/admin/delivery?ok=saved#rules');
  }
  $s = []; foreach (['on' => 'Ontario', 'free' => 'free delivery', 'out' => 'other provinces'] as $k => $n) { $v = field($k, 12); $s[$k] = $v === '' ? null : cents($v); if ($v !== '' && $s[$k] === null) return "Not saved. Check the amount for $n."; }
  setting('delivery', json_encode($s)); go('/admin/delivery?ok=saved');
}
