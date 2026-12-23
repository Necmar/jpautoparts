<?php
if (!defined('JP')) exit;
/* One layout for every email. Give blocks, get the plain text and the HTML, so both always say the same.
   ['p', text]  ['facts', [label => value]]  ['parts', lines, total in cents, extra text]  ['button', label, url]  ['quote', label, text] */
function letter($title, $blocks) {
  $t = "$title\n\n"; $h = ''; $f = 'font-family:Barlow,Arial,Helvetica,sans-serif;'; $soft = 'color:#5d5956;'; $line = 'border-bottom:1px solid #dcdfe1;';
  foreach ($blocks as $b) switch ($b[0]) {
    case 'p': $t .= "$b[1]\n\n"; $h .= "<p style=\"margin:0 0 18px;{$f}font-size:17px;line-height:27px;color:#1a1817\">" . nl2br(e($b[1])) . '</p>'; break;
    case 'button': $t .= "$b[1]:\n$b[2]\n\n"; $h .= "<table role=\"presentation\" cellpadding=\"0\" cellspacing=\"0\" style=\"margin:8px 0 26px\"><tr><td bgcolor=\"#c4161c\" style=\"border-radius:4px\"><a href=\"" . e($b[2]) . "\" style=\"display:inline-block;padding:14px 28px;{$f}font-size:17px;font-weight:bold;color:#ffffff;text-decoration:none\">" . e($b[1]) . '</a></td></tr></table>'; break;
    case 'quote': $t .= "$b[1]:\n$b[2]\n\n"; $h .= "<table role=\"presentation\" width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" style=\"margin:0 0 24px\"><tr><td bgcolor=\"#f3f5f6\" style=\"padding:16px 20px;border-radius:4px;{$f}font-size:16px;line-height:25px;color:#1a1817\"><b>" . e($b[1]) . '</b><br>' . nl2br(e($b[2])) . '</td></tr></table>'; break;
    case 'facts': $h .= '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 26px">';
      foreach ($b[1] as $k => $v) { if ((string) $v === '') continue; $t .= "$k: $v\n"; $x = e($v); if (str_starts_with($k, 'Email')) $x = "<a href=\"mailto:$x\" style=\"color:#c4161c\">$x</a>"; elseif (str_starts_with($k, 'Phone')) $x = '<a href="tel:' . preg_replace('/[^\d+]/', '', $v) . "\" style=\"color:#c4161c\">$x</a>";
        $h .= "<tr><td width=\"38%\" valign=\"top\" style=\"padding:9px 12px 9px 0;$line{$f}font-size:16px;line-height:23px;$soft\">" . e($k) . "</td><td valign=\"top\" style=\"padding:9px 0;$line{$f}font-size:16px;line-height:23px;color:#1a1817\">$x</td></tr>"; }
      $t .= "\n"; $h .= '</table>'; break;
    case 'parts': $h .= '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 26px">';
      foreach ($b[1] as $x) { $n = trim(($x['b'] === 'Sample' ? '' : $x['b']) . ' ' . $x['n']); $sum = $x['p'] === null ? 'On request' : money($x['p'] * $x['q']); $each = $x['q'] . ' x ' . ($x['p'] === null ? 'price on request' : money($x['p'])) . ($x['p'] !== null && $x['l'] && $x['p'] < $x['l'] ? ', list ' . money($x['l']) : '');
        $t .= "$x[d]\n  $n\n  $each" . ($x['p'] === null ? '' : " = $sum") . "\n" . (empty($x['s']) ? '' : "  $x[s]\n");
        $h .= "<tr><td valign=\"top\" style=\"padding:12px 12px 12px 0;$line{$f}font-size:16px;line-height:23px;color:#1a1817\"><b>" . e($x['d']) . "</b><br><span style=\"$soft\">" . e($n) . '<br>' . e($each) . (empty($x['s']) ? '' : '<br>' . e($x['s'])) . "</span></td><td valign=\"top\" align=\"right\" style=\"padding:12px 0;$line{$f}font-size:16px;line-height:23px;color:#1a1817;white-space:nowrap\">$sum</td></tr>"; }
      foreach ($b[2] as $k => $v) { $t .= "\n$k: $v"; $big = $k === array_key_last($b[2]); $s = "{$f}font-size:" . ($big ? '18px;font-weight:bold' : '16px') . ';line-height:25px;color:#1a1817'; $h .= "<tr><td style=\"padding:10px 12px 0 0;$s\">" . e($k) . "</td><td align=\"right\" style=\"padding:10px 0 0;white-space:nowrap;$s\">" . e($v) . '</td></tr>'; }
      $t .= "\n\n"; $h .= '</table>'; break;
  }
  $t .= "Questions? Call " . PHONE . ".\n\nJP Auto Parts\n4471 Chesswood Drive, Toronto, ON M3J 2C3\n" . base() . "\n";
  $pre = ''; foreach ($blocks as $b) if ($b[0] === 'p') { $pre = strtok($b[1], "\n"); break; }
  $html = '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="color-scheme" content="light"><meta name="supported-color-schemes" content="light"><title>' . e($title) . '</title></head><body style="margin:0;padding:0;background:#f3f5f6"><div style="display:none;max-height:0;overflow:hidden">' . e($pre) . '</div>'
    . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" bgcolor="#f3f5f6"><tr><td align="center" style="padding:24px 12px"><table role="presentation" width="600" cellpadding="0" cellspacing="0" style="width:100%;max-width:600px">'
    . '<tr><td bgcolor="#ffffff" style="padding:24px 32px;border-top:4px solid #c4161c;border-bottom:1px solid #dcdfe1"><a href="' . e(base()) . '"><img src="' . e(base()) . '/assets/logo-mail.png" width="200" alt="JP Auto Parts" style="display:block;border:0;width:200px;height:auto;' . $f . 'font-size:22px;font-weight:bold;color:#1a1817"></a></td></tr>'
    . "<tr><td bgcolor=\"#ffffff\" style=\"padding:34px 32px 14px\"><h1 style=\"margin:0 0 18px;font-family:'Barlow Condensed','Arial Narrow',Arial,sans-serif;font-size:32px;line-height:37px;color:#1a1817\">" . e($title) . "</h1>$h</td></tr>"
    . "<tr><td bgcolor=\"#1a1817\" style=\"padding:24px 32px;{$f}font-size:15px;line-height:24px;color:#ffffff\"><b>Questions? Call <a href=\"tel:+14163985555\" style=\"color:#ffffff\">" . PHONE . '</a></b><br>JP Auto Parts, 4471 Chesswood Drive, Toronto, ON M3J 2C3<br><a href="' . e(base()) . '" style="color:#ffffff">' . e(host()) . '</a></td></tr></table></td></tr></table></body></html>';
  return ['text' => $t, 'html' => $html];
}
/* $mail comes from letter(). $files: list of [bytes, type, name] */
function send_mail($to, $subject, $mail, $reply = '', $files = []) {
  if (str_ends_with($to, '@example.com')) return false; /* the example customer has no mailbox */
  $host = preg_replace('/^www\./', '', strtok(host(), ':')); $from = "noreply@$host"; $id = bin2hex(random_bytes(12));
  $part = fn($type, $s) => "Content-Type: $type; charset=UTF-8\r\nContent-Transfer-Encoding: quoted-printable\r\n\r\n" . quoted_printable_encode(preg_replace('/\r?\n/', "\r\n", $s)) . "\r\n";
  $a = "alt$id"; $body = "--$a\r\n" . $part('text/plain', $mail['text']) . "--$a\r\n" . $part('text/html', $mail['html']) . "--$a--\r\n"; $type = "multipart/alternative; boundary=\"$a\"";
  if ($files) {
    $m = "mix$id"; $body = "--$m\r\nContent-Type: $type\r\n\r\n$body";
    foreach ($files as $f) $body .= "--$m\r\nContent-Type: $f[1]; name=\"$f[2]\"\r\nContent-Transfer-Encoding: base64\r\nContent-Disposition: attachment; filename=\"$f[2]\"\r\n\r\n" . chunk_split(base64_encode($f[0]));
    $body .= "--$m--\r\n"; $type = "multipart/mixed; boundary=\"$m\"";
  }
  $h = ['From: JP Auto Parts <' . $from . '>', 'MIME-Version: 1.0', 'Date: ' . date('r'), "Message-ID: <$id@$host>", "Content-Type: $type"]; if ($reply) $h[] = "Reply-To: $reply";
  return @mail($to, mb_encode_mimeheader($subject, 'UTF-8', 'B', "\r\n"), $body, implode("\r\n", $h), "-f$from");
}
/* totals under a list of parts */
function totals($sum, $open) { return ['Total before tax' . ($open ? ', without the parts on request' : '') => money($sum)]; }

/* the same for an order, with the delivery costs */
function order_totals($o) {
  $r = delivered($o) ? ['Parts' => money($o['total'] - (int) $o['fee']), 'Delivery' => fee_text($o['fee'])] : [];
  return $r + ['Total before tax' . ($o['open'] || $o['fee'] === null ? ', without the open prices' : '') => money($o['total'])];
}
/* what the customer reads when the status of an order changes */
function status_mail($o, $inv = null) {
  $s = $o['status']; $pick = str_starts_with($o['delivery'], 'Pick');
  [$title, $text] = match ($s) {
    'confirmed' => ['We confirmed your order', 'We checked your order and we are getting the parts ready. You hear from us when they are.'],
    'ready' => $pick ? ['Your order is ready', 'You can pick up your parts at 4471 Chesswood Drive in Toronto. Bring your order number.'] : ['Your order is on its way soon', 'Your parts are ready and go out for delivery.'],
    'done' => ['Your order is completed', 'Thank you for your order.' . ($inv ? ' The invoice is attached to this email as a PDF. You also find it in your account.' : '')],
    'cancelled' => ['Your order is cancelled', 'This order does not go ahead. Is that not what you expected? Call us and we look at it with you.'],
    default => ['We received your order', 'We check availability and fit and then confirm your order.'],
  };
  $facts = ['Order' => $o['ref'], 'Your order number' => $o['po']]; if ($inv) $facts += ['Invoice' => $inv['no'], 'Invoice date' => date('F j, Y', $inv['at'])]; $facts += ['Delivery' => $o['delivery'], 'Deliver to' => str_replace("\n", ', ', $o['ship'])];
  $sum = $inv ? bill_rows($inv) : order_totals($o);
  $b = [['p', 'Hello' . ($o['name'] ? " $o[name]" : '') . ','], ['p', $text], ['facts', $facts]]; if ($s !== 'cancelled') $b[] = ['parts', json_decode($o['lines'], true) ?: [], $sum]; $b[] = ['button', 'View your order', base() . "/account/order?ref=$o[ref]"];
  return [$title . ($inv ? ", invoice $inv[no]" : ", $o[ref]"), letter($title, $b)];
}
