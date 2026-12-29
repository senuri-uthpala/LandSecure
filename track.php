<?php
require 'includes/bootstrap.php';
// Shows status only: no names, NIC, phone or land details.
$ref = strtoupper(clip(get('ref'), 40));
$hit = null;
if ($ref !== '') {
    $hit = one('SELECT "o" kind, status, submitted_at FROM objections WHERE reference_no = ? UNION ALL SELECT "c", status, submitted_at FROM complaints WHERE reference_no = ?', [$ref, $ref]);
}
$expired = $hit && $hit['kind'] === 'o' && $hit['submitted_at'] <= obj_cutoff();
page_top(t('trk_title'), '', '<a href="index.php">' . e(t('nav_home')) . '</a>');
?>
<div class="card login"><h2><?= e(t('trk_title')) ?></h2>
  <form class="form"><label><?= e(t('trk_ref')) ?><input name="ref" value="<?= e($ref) ?>" required placeholder="OBJ-000000-XXXXXX"></label><button class="btn"><?= e(t('trk_search')) ?></button></form>
  <?php if ($expired): ?><div class="flash warn"><?= e(t('trk_expired', OBJECTION_DAYS)) ?></div>
  <?php elseif ($hit): ?><p><?= badge($hit['status']) ?></p><p class="muted"><?= e(t('trk_date')) ?>: <?= e($hit['submitted_at']) ?></p>
  <?php elseif ($ref !== ''): ?><div class="flash err"><?= e(t('trk_none')) ?></div><?php endif ?>
</div>
<?php page_end();
