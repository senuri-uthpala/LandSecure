<?php
require 'common.php';
$me = require_officer();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $new = (string)($_POST['new'] ?? '');
    if (!password_verify((string)($_POST['current'] ?? ''), $me['password_hash'])) flash(t('p_wrong'), 'err');
    elseif (strlen($new) < 8 || $new !== ($_POST['again'] ?? '')) flash(t('p_rule'), 'err');
    else { q('UPDATE regional_users SET password_hash = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $me['id']]); log_activity($me['id'], 'password_change'); flash(t('p_changed')); }
    redirect('profile.php');
}
regional_top(t('r_profile'), $me);
?>
<form method="post" class="form card"><?= csrf() ?><h3><?= e(t('p_change')) ?></h3>
  <label><?= e(t('p_current')) ?><input type="password" name="current" required></label>
  <label><?= e(t('p_new')) ?><input type="password" name="new" minlength="8" required></label>
  <label><?= e(t('p_confirm')) ?><input type="password" name="again" minlength="8" required></label>
  <button class="btn"><?= e(t('r_save')) ?></button></form>
<?php page_end('../');
