<?php
require 'common.php';
require 'query.php';
$me = require_officer();
$b = (int)$me['branch_id'];
$export = get('export');
if (in_array($export, ['objection', 'complaint', 'expired'], true)) {
    $rows = [['Reference', 'Name', 'NIC', 'Phone', 'File No', 'DS Division', 'GN Division', 'Village', 'Land', 'Address', 'Longitude', 'Latitude', 'Title', 'Description', 'Status', 'Submitted', 'Open until']];
    foreach (find_cases($export === 'complaint' ? 'complaint' : 'objection', $b, '', '', 0, $export === 'expired' ? 'expired' : 'active') as $r) $rows[] = [$r['reference_no'], $r['objector_name'] ?? '', dec($r['nic_enc']), dec($r['phone_enc']), $r['file_no'] ?? '', $r['ds_name'], $r['gn_name'], $r['village_name'], $r['land_name'] ?? 'General', $r['address'], $r['longitude'], $r['latitude'], $r['title'], $r['description'], $r['status'], $r['submitted_at'], $export === 'complaint' ? '' : date('Y-m-d H:i', obj_closes($r['submitted_at']))];
    log_activity($me['id'], 'export', $export);
    xlsx_download($export . 's_' . date('Ymd') . '.xlsx', $rows);
}
if ($export === 'land') {
    $rows = [COLS];
    foreach (all('SELECT di.name_en district, d.name_en ds, g.gn_name, l.* FROM land_records l JOIN gn_divisions g ON g.id = l.gn_id JOIN ds_divisions d ON d.id = g.ds_division_id JOIN districts di ON di.id = d.district_id WHERE l.is_public = 0 AND l.branch_id = ?', [$b]) as $r)
        $rows[] = [$r['file_no'], $r['district'], $r['ds'], $r['gn_name'], $r['village_name'], $r['land_name'], $r['address'], $r['longitude'], $r['latitude'], $me['branch_name']];
    xlsx_download('land_records_' . date('Ymd') . '.xlsx', $rows);
}
$cut = obj_cutoff();
$summary = all('SELECT d.name_en, COUNT(*) total, SUM(t.kind = "o") objections, SUM(t.kind = "x") expired, SUM(t.kind = "c") complaints, SUM(t.status = "Pending" AND t.kind <> "x") pending FROM (
    SELECT IF(o.submitted_at > ?, "o", "x") kind, o.status, g.ds_division_id FROM objections o JOIN land_records l ON l.id = o.land_record_id JOIN gn_divisions g ON g.id = l.gn_id WHERE o.branch_id = ?
    UNION ALL SELECT "c", status, ds_division_id FROM complaints WHERE branch_id = ?) t JOIN ds_divisions d ON d.id = t.ds_division_id GROUP BY d.id, d.name_en ORDER BY total DESC', [$cut, $b, $b]);
regional_top(t('r_reports'), $me);
?>
<div class="row"><a class="btn" href="?export=objection"><?= e(t('rp_obj')) ?></a><a class="btn" href="?export=expired"><?= e(t('rp_exp')) ?></a><a class="btn" href="?export=complaint"><?= e(t('rp_cmp')) ?></a><a class="btn" href="?export=land"><?= e(t('rp_land')) ?></a><button class="btn ghost" data-print><?= e(t('rp_print')) ?></button></div>
<h2><?= e(t('rp_summary')) ?></h2>
<?php if (!$summary): ?><div class="empty"><?= ico('folder', 44) ?><p><?= e(t('rp_nodata')) ?></p></div><?php else: ?><table><tr><th><?= e(t('f_ds')) ?></th><th><?= e(t('r_objections')) ?></th><th><?= e(t('rp_expired_col')) ?></th><th><?= e(t('r_complaints')) ?></th><th><?= e(t('st_Pending')) ?></th></tr><?php foreach ($summary as $s): ?><tr><td><?= e($s['name_en']) ?></td><td><?= $s['objections'] ?></td><td><?= $s['expired'] ?></td><td><?= $s['complaints'] ?></td><td><?= $s['pending'] ?></td></tr><?php endforeach ?></table>
<?php endif; page_end('../');
