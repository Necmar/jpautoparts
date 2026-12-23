<?php if (!defined('JP')) exit;
$set = $path === 'password'; $c = $set ? token_customer() : null; $ask = str('new') || str('link');
$set ? head('Choose your password | JP Auto Parts', 'Choose the password for your business account.', '/password') : head('Business log in | JP Auto Parts', 'Log in to see your own prices and to order online.', '/login'); ?>
<div class="signin"><div class="wrap"><div class="card">
<div class="side">
<?php if ($set) { ?>
<h1>Choose your password</h1>
<?php if ($c) { ?>
<p>For <?= e($c['email']) ?></p>
<form method="post" action="/password"><input type="hidden" name="t" value="<?= e($_POST['t'] ?? $_GET['t'] ?? '') ?>"><input type="text" name="username" autocomplete="username" value="<?= e($c['email']) ?>" hidden>
<label for="p1">New password <small>at least 10 characters</small></label><input id="p1" name="password" type="password" autocomplete="new-password" minlength="10" maxlength="72" required>
<label for="p2">The same password again</label><input id="p2" name="again" type="password" autocomplete="new-password" required>
<p class="err" role="alert"><?= e($error) ?></p><button class="btn">Save password</button></form>
<?php } else { ?><p>This link is used or too old.</p><p><a class="btn" href="/login?new=1">Ask for a new link</a></p><?php } ?>
<?php } else { ?>
<h1>Log in</h1><p>For business customers of JP Auto Parts.</p>
<?php if (str('link')) echo '<p class="ok" role="status">If this address has an account, a link is on its way. Check your spam folder too.</p>'; ?>
<form method="post" action="/login"><input type="hidden" name="next" value="<?= e(field('next') ?: str('next')) ?>">
<label for="l-email">Email</label><input id="l-email" name="email" type="email" autocomplete="username" value="<?= e(field('email', 120)) ?>" required>
<label for="l-pass">Password</label><input id="l-pass" name="password" type="password" autocomplete="current-password" required>
<p class="err" role="alert"><?= e($error) ?></p><button class="btn">Log in</button></form>
<details id="new"<?= $ask ? ' open' : '' ?>><summary>Forgot your password?</summary>
<form method="post" action="/login/link"><p>Fill in your email address. We send you a link to choose a new password.</p>
<label for="n-email">Email</label><input id="n-email" name="email" type="email" autocomplete="username" required><button class="btn plain">Email me a link</button></form></details>
<?php } ?>
</div>
<div class="view"><img src="<?= img('trade') ?>" width="1400" height="1100" alt="">
<div><h2>See your own prices</h2><ul class="ticks"><li>Your discount is already in every price</li><li>Order online, also by part number</li><li>Find earlier orders and order again</li></ul>
<?php if (!$set) echo '<p>No account yet? <a href="/trade">Open a business account</a></p>'; ?></div></div>
</div></div></div>
<?php foot();
