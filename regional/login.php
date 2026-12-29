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
<form method="post" class="form card login">
  <?= csrf() ?><h2><?= e(t('r_login_title')) ?></h2>
  <?php if ($error): ?><div class="flash err"><?= e($error) ?></div><?php endif ?>
  <label><?= e(t('r_user')) ?><input name="username" required autocomplete="username"></label>
  <label><?= e(t('r_pass')) ?><input type="password" name="password" required autocomplete="current-password"></label>
  <label><?= e(t('r_branch')) ?><select name="branch_id" required><option value=""><?= e(t('r_branch_sel')) ?></option>
    <?php foreach (all('SELECT * FROM regional_branches ORDER BY branch_name') as $b): ?><option value="<?= $b['id'] ?>"><?= e($b['branch_name']) ?></option><?php endforeach ?></select></label>
  <button class="btn"><?= e(t('r_login_btn')) ?></button>
</form>
<?php page_end('../');
