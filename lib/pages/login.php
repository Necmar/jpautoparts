<?php if (!defined('JP')) exit;
if ($path === 'password') {
  $c = token_customer(); head('Choose your password | JP Auto Parts', 'Choose the password for your business account.', '/password'); ?>
<div class="wrap shop"><div class="login"><h1>Choose your password</h1>
<?php if ($c) { ?>
<form class="buy" method="post" action="/password"><input type="hidden" name="t" value="<?= e($_POST['t'] ?? $_GET['t'] ?? '') ?>">
<p>For <?= e($c['email']) ?></p><input type="hidden" autocomplete="username" value="<?= e($c['email']) ?>">
<label for="p1">New password, at least 10 characters</label><input id="p1" name="password" type="password" autocomplete="new-password" minlength="10" maxlength="72" required>
<label for="p2">The same password again</label><input id="p2" name="again" type="password" autocomplete="new-password" required>
<p class="err" role="alert"><?= e($error) ?></p><button class="btn">Save password</button></form>
<?php } else { ?><p>This link is used or too old. <a href="/login#new">Ask for a new link</a>.</p><?php } ?>
</div></div>
<?php foot(); return; }
head('Business log in | JP Auto Parts', 'Log in to see your own prices and to order online.', '/login'); ?>
<div class="wrap shop"><h1>Business log in</h1><div class="acct">
<div class="login">
<?php if (str('link')) echo '<p class="ok" role="status">If this address has an account, a link is on its way. Check your spam folder too.</p>'; ?>
<form class="buy" method="post" action="/login"><input type="hidden" name="next" value="<?= e(field('next') ?: str('next')) ?>">
<label for="l-email">Email</label><input id="l-email" name="email" type="email" autocomplete="username" value="<?= e(field('email', 120)) ?>" required>
<label for="l-pass">Password</label><input id="l-pass" name="password" type="password" autocomplete="current-password" required>
<p class="err" role="alert"><?= e($error) ?></p><button class="btn">Log in</button></form>
<form class="buy" id="new" method="post" action="/login/link"><h2>Forgot your password?</h2><p>We email you a link to choose a new one.</p>
<label for="n-email">Email</label><input id="n-email" name="email" type="email" autocomplete="username" required><button class="btn plain">Email me a link</button></form>
</div>
<aside><h2>No account yet?</h2><p>With a business account you see your own prices on the whole website, order online and find your earlier orders.</p><p style="margin-top:18px"><a class="btn plain" href="/trade">Open an account</a></p></aside>
</div></div>
<?php foot();
