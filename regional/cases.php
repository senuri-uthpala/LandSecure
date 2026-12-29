<?php
require 'common.php';
require 'query.php';
$me = require_officer();
$t = in_array(get('type'), ['complaint', 'expired'], true) ? get('type') : 'objection';
$type = $t === 'complaint' ? 'complaint' : 'objection';
$rows = find_cases($type, (int)$me['branch_id'], get('status'), get('q'), 0, $t === 'expired' ? 'expired' : 'active');
regional_top(t($t === 'complaint' ? 'r_complaints' : ($t === 'expired' ? 'r_expired' : 'r_objections')), $me);
if ($t === 'expired') echo '<p class="muted">' . e(t('r_expired_sub', OBJECTION_DAYS)) . '</p>';
?>
<form class="row"><input type="hidden" name="type" value="<?= $t ?>">
  <input type="search" name="q" value="<?= e(get('q')) ?>" placeholder="<?= e(t('r_search_case')) ?>">
  <select name="status"><option value=""><?= e(t('r_all_status')) ?></option><?php foreach (STATUSES as $s): ?><option value="<?= $s ?>"<?= get('status') === $s ? ' selected' : '' ?>><?= e(t('st_' . $s)) ?></option><?php endforeach ?></select>
  <button class="btn"><?= e(t('r_search')) ?></button></form>
<?php if (!$rows): ?><p class="empty"><?= e(t('r_no_records')) ?></p><?php else: ?>
<div class="scroll"><table><tr><th><?= e(t('th_ref')) ?></th><th><?= e(t('th_nic')) ?></th><th><?= e(t('f_ds')) ?></th><th><?= e(t('f_village')) ?></th><th><?= e(t('th_land')) ?></th><th><?= e($type === 'objection' ? t('th_subject') : t('th_type')) ?></th><th><?= e($t === 'expired' ? t('th_expired_on') : t('th_submitted')) ?></th><th><?= e(t('th_status')) ?></th></tr>
<?php foreach ($rows as $r): ?><tr><td><a href="view.php?type=<?= $type ?>&id=<?= $r['id'] ?>"><?= e($r['reference_no']) ?></a></td><td><?= e(mask(dec($r['nic_enc']))) ?></td><td><?= e($r['ds_name']) ?></td><td><?= e($r['village_name'] ?? '—') ?></td><td><?= e($r['land_name'] ?? t('r_general')) ?></td><td><?= e($type === 'complaint' ? ctype_label($r['title']) : $r['title']) ?></td><td><?= e($t === 'expired' ? date('Y-m-d H:i', obj_closes($r['submitted_at'])) : $r['submitted_at']) ?></td><td><?= badge($r['status'], $t === 'expired') ?></td></tr><?php endforeach ?></table></div>
<?php endif; page_end('../');
