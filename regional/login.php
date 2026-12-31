<?php
require 'common.php';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $name = clip(post('username'), 60);
    $since = date('Y-m-d H:i:s', time() - 900);
    if (val('SELECT COUNT(*) FROM activity_logs WHERE action = "login_failed" AND description = ? AND created_at > ?', [$name, $since]) >= 5) {
        $error = t('r_locked');
    } else {
        $u = one('SELECT * FROM regional_users WHERE username = ? AND branch_id = ? AND status = "active"', [$name, (int)post('branch_id')]);
        if ($u && password_verify((string)($_POST['password'] ?? ''), $u['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['officer_id'] = $u['id'];
            log_activity($u['id'], 'login');
            redirect('index.php');
        }
        log_activity(null, 'login_failed', $name);
        $error = t('r_login_err');
    }
}
page_top(t('r_login_title'), '../', '<a href="../index.php">' . e(t('nav_public')) . '</a>');
?>
<div class="rl">
  <aside class="rl-side">
    <div class="rl-brand"><?= LOGO ?><span>Land<b>Secure</b></span></div>
    <h1><?= e(t('rl_welcome')) ?></h1>
    <p><?= e(t('rl_sub')) ?></p>
    <ul>
      <li><?= ico('building', 20) ?><span><?= e(t('rl_f1')) ?></span></li>
      <li><?= ico('bell', 20) ?><span><?= e(t('rl_f2')) ?></span></li>
      <li><?= ico('sheet', 20) ?><span><?= e(t('rl_f3')) ?></span></li>
    </ul>
  </aside>
  <form method="post" class="rl-form">
    <?= csrf() ?>
    <span class="rl-ico"><?= ico('user', 26) ?></span>
    <h2><?= e(t('r_login_title')) ?></h2>
    <?php if ($error): ?><div class="flash err"><?= e($error) ?></div><?php endif ?>
    <label><?= e(t('r_branch')) ?>
      <span class="fld"><?= ico('pin', 18) ?><select name="branch_id" required><option value=""><?= e(t('r_branch_sel')) ?></option>
        <?php foreach (all('SELECT * FROM regional_branches ORDER BY branch_name') as $b): ?><option value="<?= $b['id'] ?>"><?= e($b['branch_name']) ?></option><?php endforeach ?></select></span></label>
    <label><?= e(t('r_user')) ?>
      <span class="fld"><?= ico('user', 18) ?><input name="username" required autocomplete="username" autofocus></span></label>
    <label><?= e(t('r_pass')) ?>
      <span class="fld"><?= ico('lock', 18) ?><input type="password" name="password" required autocomplete="current-password"><button type="button" class="eye" data-eye aria-label="<?= e(t('rl_show')) ?>"><?= ico('eye', 18) ?></button></span></label>
    <button class="btn big"><?= ico('logout', 18) ?> <?= e(t('r_login_btn')) ?></button>
    <a class="rl-back" href="../index.php">← <?= e(t('nav_public')) ?></a>
  </form>
</div>
<?php page_end('../');
