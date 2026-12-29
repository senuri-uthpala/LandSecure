<?php
require 'common.php';
$me = require_officer(); $b = $me['branch_id'];
$cut = obj_cutoff();
$cnt = fn(string $sql, array $p) => (int)val($sql, $p);
$cards = [
    'r_c_lands' => $cnt('SELECT COUNT(*) FROM land_records WHERE is_public = 0 AND branch_id = ?', [$b]),
    'r_c_obj' => $cnt('SELECT COUNT(*) FROM objections WHERE branch_id = ? AND submitted_at > ?', [$b, $cut]),
    'r_c_cmp' => $cnt('SELECT COUNT(*) FROM complaints WHERE branch_id = ?', [$b]),
    'r_c_pending' => $cnt('SELECT COUNT(*) FROM objections WHERE branch_id = ? AND status = "Pending" AND submitted_at > ?', [$b, $cut]) + $cnt('SELECT COUNT(*) FROM complaints WHERE branch_id = ? AND status = "Pending"', [$b]),
    'r_c_expired' => $cnt('SELECT COUNT(*) FROM objections WHERE branch_id = ? AND submitted_at <= ?', [$b, $cut]),
];
$recent = all('SELECT o.id, o.reference_no, o.subject, o.status, o.submitted_at, l.land_name FROM objections o JOIN land_records l ON l.id = o.land_record_id WHERE o.branch_id = ? AND o.submitted_at > ? ORDER BY o.submitted_at DESC, o.id DESC LIMIT 10', [$b, $cut]);
$byStatus = array_fill_keys(STATUSES, 0);
foreach (all('SELECT status, COUNT(*) n FROM (SELECT status FROM objections WHERE branch_id = ? AND submitted_at > ? UNION ALL SELECT status FROM complaints WHERE branch_id = ?) t GROUP BY status', [$b, $cut, $b]) as $r) $byStatus[$r['status']] = (int)$r['n'];
$total = max(1, array_sum($byStatus));
// Objections whose 14 days end within the next 3 days
$closing = $cnt('SELECT COUNT(*) FROM objections WHERE branch_id = ? AND submitted_at > ? AND submitted_at <= ?', [$b, $cut, date('Y-m-d H:i:s', time() - (OBJECTION_DAYS - 3) * 86400)]);
regional_top(t('r_dashboard'), $me);
if ($closing) echo '<div class="flash warn">' . e(t('r_closing', $closing)) . '</div>';
$links = ['r_c_lands' => 'lands.php', 'r_c_obj' => 'cases.php?type=objection', 'r_c_cmp' => 'cases.php?type=complaint', 'r_c_pending' => 'cases.php?type=objection&status=Pending', 'r_c_expired' => 'cases.php?type=expired'];
?>
<div class="cards"><?php foreach ($cards as $k => $n): ?><a class="card stat" href="<?= $links[$k] ?>"><b><?= $n ?></b><?= e(t($k)) ?></a><?php endforeach ?></div>
<div class="card"><h3><?= e(t('r_by_status')) ?></h3><?php foreach ($byStatus as $s => $n): ?><div class="meter"><span><?= e(t('st_' . $s)) ?></span><progress max="<?= $total ?>" value="<?= $n ?>"></progress><b><?= $n ?></b></div><?php endforeach ?></div>
<h2><?= e(t('r_recent')) ?></h2>
<?php if (!$recent): ?><p class="empty"><?= e(t('r_none_obj')) ?></p><?php else: ?>
<div class="scroll"><table><tr><th><?= e(t('th_ref')) ?></th><th><?= e(t('th_land')) ?></th><th><?= e(t('th_subject')) ?></th><th><?= e(t('th_submitted')) ?></th><th><?= e(t('th_left')) ?></th><th><?= e(t('th_status')) ?></th></tr>
<?php foreach ($recent as $r): $d = (int)ceil((obj_closes($r['submitted_at']) - time()) / 86400); ?>
<tr><td><a href="view.php?type=objection&id=<?= $r['id'] ?>"><?= e($r['reference_no']) ?></a></td><td><?= e($r['land_name']) ?></td><td><?= e($r['subject']) ?></td><td><?= e($r['submitted_at']) ?></td><td><?= e($d > 0 ? t('days_left', $d) : t('ended')) ?></td><td><?= badge($r['status']) ?></td></tr>
<?php endforeach ?></table></div>
<?php endif; page_end('../');
