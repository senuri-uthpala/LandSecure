<?php
require 'common.php';
require 'query.php';
$me = require_officer();
$type = get('type') === 'complaint' ? 'complaint' : 'objection';
$id = (int)get('id');
$c = $id ? (find_cases($type, (int)$me['branch_id'], '', '', $id, 'any')[0] ?? null) : null;
if (!$c) { http_response_code(404); exit(t('v_notfound')); }
$expired = $type === 'objection' && $c['submitted_at'] <= obj_cutoff();   // archived objections are read only
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $new = post('status');
    if (!$expired && in_array($new, STATUSES, true) && $new !== $c['status']) {
        $table = $type === 'objection' ? 'objections' : 'complaints';
        q("UPDATE $table SET status = ? WHERE id = ? AND branch_id = ?", [$new, $id, $me['branch_id']]);
        q('INSERT INTO status_history (case_type, case_id, regional_user_id, old_status, new_status, note, changed_at) VALUES (?,?,?,?,?,?,?)', [$type, $id, $me['id'], $c['status'], $new, clip(post('note'), 500), date('Y-m-d H:i:s')]);
        log_activity($me['id'], 'status_change', "{$c['reference_no']}: {$c['status']} -> $new");
        flash(t('v_updated'));
    }
    redirect("view.php?type=$type&id=$id");
}
$files = all("SELECT * FROM attachments WHERE {$type}_id = ?", [$id]);
$history = all('SELECT h.*, u.username FROM status_history h JOIN regional_users u ON u.id = h.regional_user_id WHERE case_type = ? AND case_id = ? ORDER BY h.id DESC', [$type, $id]);
regional_top($c['reference_no'], $me);
if ($expired) echo '<div class="flash warn">' . e(t('r_readonly', OBJECTION_DAYS)) . '</div>';
?>
<div class="card">
  <p><?= badge($c['status'], $expired) ?></p>
  <dl>
    <?php if ($type === 'objection'): ?><dt><?= e(t('f_name')) ?></dt><dd><?= e($c['objector_name'] ?: '—') ?></dd><?php endif ?>
    <dt><?= e(t('th_nic')) ?></dt><dd><?= e(dec($c['nic_enc'])) ?></dd><dt><?= e(t('v_phone')) ?></dt><dd><?= e(dec($c['phone_enc'])) ?></dd>
    <dt><?= e(t('f_ds')) ?></dt><dd><?= e($c['ds_name']) ?></dd><dt><?= e(t('v_land')) ?></dt><dd><?= e($c['land_name'] ? "{$c['land_name']} · {$c['village_name']} · {$c['address']}" : t('v_general')) ?></dd>
    <?php if ($c['land_name']): foreach (['f_file' => 'file_no', 'f_gn' => 'gn_name', 'f_lng' => 'longitude', 'f_lat' => 'latitude'] as $label => $k): ?><dt><?= e(t($label)) ?></dt><dd><?= e($c[$k] ?: '—') ?></dd><?php endforeach; endif ?>
    <dt><?= e(t('v_title')) ?></dt><dd><?= e($type === 'complaint' ? ctype_label($c['title']) : $c['title']) ?></dd><dt><?= e(t('v_desc')) ?></dt><dd><?= nl2br(e($c['description'])) ?></dd>
    <dt><?= e(t('v_submitted')) ?></dt><dd><?= e($c['submitted_at']) ?></dd>
    <?php if ($type === 'objection'): ?><dt><?= e(t('v_closes')) ?></dt><dd><?= e(date('Y-m-d H:i', obj_closes($c['submitted_at']))) ?></dd><?php endif ?>
    <dt><?= e(t('v_files')) ?></dt><dd><?php foreach ($files as $f): ?><a href="file.php?id=<?= $f['id'] ?>"><?= e($f['original_name']) ?></a><br><?php endforeach; if (!$files) echo '—' ?></dd>
  </dl>
</div>
<?php if (!$expired): ?>
<form method="post" class="form card"><?= csrf() ?><h3><?= e(t('v_update')) ?></h3>
  <label><?= e(t('th_status')) ?><select name="status"><?php foreach (STATUSES as $s): ?><option value="<?= $s ?>"<?= $c['status'] === $s ? ' selected' : '' ?>><?= e(t('st_' . $s)) ?></option><?php endforeach ?></select></label>
  <label><?= e(t('v_note')) ?><input name="note" maxlength="500"></label><button class="btn"><?= e(t('r_save')) ?></button></form>
<?php endif ?>
<?php if ($history): ?><h3><?= e(t('v_history')) ?></h3><table><tr><th><?= e(t('v_when')) ?></th><th><?= e(t('v_officer')) ?></th><th><?= e(t('v_change')) ?></th><th><?= e(t('v_note')) ?></th></tr>
<?php foreach ($history as $h): ?><tr><td><?= e($h['changed_at']) ?></td><td><?= e($h['username']) ?></td><td><?= e(t('st_' . $h['old_status']) . ' → ' . t('st_' . $h['new_status'])) ?></td><td><?= e($h['note']) ?></td></tr><?php endforeach ?></table>
<?php endif; page_end('../');
