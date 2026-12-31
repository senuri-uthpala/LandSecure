<?php
require 'common.php';
$me = require_officer();
$edit = (int)get('edit');
$land = $edit ? one('SELECT * FROM land_records WHERE id = ? AND branch_id = ?', [$edit, $me['branch_id']]) : null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('action') === 'delete') {
    check_csrf();
    $scope = post('scope'); $dsF = (int)post('ds_id');
    $sql = 'SELECT l.id FROM land_records l JOIN gn_divisions g ON g.id = l.gn_id WHERE l.branch_id = ?'; $par = [$me['branch_id']];
    if ($scope === 'ds') { $sql .= ' AND g.ds_division_id = ?'; $par[] = $dsF; }
    elseif ($scope === 'sel') {
        $ids = array_values(array_filter(array_map('intval', (array)($_POST['ids'] ?? []))));
        if (!$ids) { flash(t('r_del_none'), 'err'); redirect('lands.php'); }
        $sql .= ' AND l.id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')'; array_push($par, ...$ids);
    } elseif ($scope !== 'all') redirect('lands.php');
    $target = array_column(all($sql, $par), 'id');
    // Lands that already have objections or complaints are kept, so submitted data is never lost.
    $free = array_column(all($sql . ' AND NOT EXISTS (SELECT 1 FROM objections o WHERE o.land_record_id = l.id) AND NOT EXISTS (SELECT 1 FROM complaints c WHERE c.land_record_id = l.id)', $par), 'id');
    foreach (array_chunk($free, 200) as $ch) q('DELETE FROM land_records WHERE branch_id = ? AND id IN (' . implode(',', array_fill(0, count($ch), '?')) . ')', [$me['branch_id'], ...$ch]);
    log_activity($me['id'], 'land_delete', count($free) . ' lands (' . $scope . ')');
    flash(t('r_deleted', count($free), count($target) - count($free)), count($free) ? 'ok' : 'err');
    redirect('lands.php' . ($scope === 'ds' ? '?ds=' . $dsF : ''));
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $name = post('land_name'); $fno = clip(trim(post('file_no')), 50); $gn = post('gn_name'); $dsId = (int)post('ds_id');
    $lat = post('latitude'); $lng = post('longitude');
    $ds = one('SELECT d.id FROM ds_divisions d JOIN districts di ON di.id = d.district_id WHERE d.id = ? AND di.branch_id = ?', [$dsId, $me['branch_id']]);
    if ($name === '' || $gn === '' || $fno === '' || !$ds || ($lat !== '' && (!is_numeric($lat) || abs($lat) > 90)) || ($lng !== '' && (!is_numeric($lng) || abs($lng) > 180))) {
        flash(t('r_land_err'), 'err');
    } else {
        if (val('SELECT COUNT(*) FROM land_records WHERE branch_id = ? AND file_no = ? AND id <> ?', [$me['branch_id'], $fno, $land['id'] ?? 0])) { flash(t('r_file_dup', $fno), 'err'); redirect('lands.php' . ($land ? '?edit=' . $land['id'] : '')); }
        q('INSERT IGNORE INTO gn_divisions (ds_division_id, gn_name) VALUES (?,?)', [$dsId, clip($gn, 150)]);
        $gnId = val('SELECT id FROM gn_divisions WHERE ds_division_id = ? AND gn_name = ?', [$dsId, clip($gn, 150)]);
        $v = [$fno, $gnId, clip(post('village_name'), 150), clip($name, 200), clip(post('address'), 500), $lng === '' ? null : $lng, $lat === '' ? null : $lat];
        if ($land) q('UPDATE land_records SET file_no=?, gn_id=?, village_name=?, land_name=?, address=?, longitude=?, latitude=? WHERE id=? AND branch_id=?', [...$v, $land['id'], $me['branch_id']]);
        else q('INSERT INTO land_records (file_no, gn_id, village_name, land_name, address, longitude, latitude, branch_id) VALUES (?,?,?,?,?,?,?)', [...$v, $me['branch_id']]);
        log_activity($me['id'], $land ? 'land_update' : 'land_add', $name);
        flash(t('r_land_saved'));
        redirect('lands.php');
    }
}
$dsList = all('SELECT d.id, d.name_en, di.name_en district FROM ds_divisions d JOIN districts di ON di.id = d.district_id WHERE di.branch_id = ? ORDER BY di.name_en, d.name_en', [$me['branch_id']]);
$cur = $land ? one('SELECT * FROM gn_divisions WHERE id = ?', [$land['gn_id']]) : null;
$s = '%' . get('q') . '%'; $dsF = (int)get('ds');
$rows = all('SELECT l.*, g.gn_name, d.name_en ds_name FROM land_records l JOIN gn_divisions g ON g.id = l.gn_id JOIN ds_divisions d ON d.id = g.ds_division_id WHERE l.branch_id = ? AND (l.land_name LIKE ? OR l.village_name LIKE ? OR d.name_en LIKE ? OR l.file_no LIKE ?) ' . ($dsF ? ' AND d.id = ?' : '') . ' ORDER BY d.name_en, l.land_name LIMIT 1000', [$me['branch_id'], $s, $s, $s, $s, ...($dsF ? [$dsF] : [])]);
regional_top(t('r_lands'), $me);
?>
<details class="card"<?= $land ? ' open' : '' ?>><summary><?= e($land ? t('r_edit_rec', $land['id']) : t('r_add_land')) ?></summary>
<form method="post" class="form grid"><?= csrf() ?>
  <label><?= e(t('f_ds')) ?><select name="ds_id" required><?php foreach ($dsList as $d): ?><option value="<?= $d['id'] ?>"<?= ($cur['ds_division_id'] ?? 0) == $d['id'] ? ' selected' : '' ?>><?= e($d['district'] . ' / ' . $d['name_en']) ?></option><?php endforeach ?></select></label>
  <?php foreach (['file_no' => [t('f_file'), $land['file_no'] ?? ''], 'gn_name' => [t('f_gn'), $cur['gn_name'] ?? ''], 'village_name' => [t('f_village'), $land['village_name'] ?? ''], 'land_name' => [t('f_land'), $land['land_name'] ?? ''], 'address' => [t('f_address'), $land['address'] ?? ''], 'longitude' => [t('f_lng'), $land['longitude'] ?? ''], 'latitude' => [t('f_lat'), $land['latitude'] ?? '']] as $k => [$label, $value]): ?>
  <label><?= e($label) ?><input name="<?= $k ?>" value="<?= e($value) ?>"></label><?php endforeach ?>
  <button class="btn"><?= e(t('r_save')) ?></button></form></details>
<form class="row filterbar"><label class="sfld"><?= ico('search', 18) ?><input type="search" name="q" value="<?= e(get('q')) ?>" placeholder="<?= e(t('r_search_land')) ?>"></label>
  <select name="ds"><option value="0"><?= e(t('r_all_div')) ?></option><?php foreach ($dsList as $d): ?><option value="<?= $d['id'] ?>"<?= $dsF === (int)$d['id'] ? ' selected' : '' ?>><?= e($d['district'] . ' / ' . $d['name_en']) ?></option><?php endforeach ?></select>
  <button class="btn"><?= e(t('r_search')) ?></button></form>
<form method="post" id="delForm" data-confirm="<?= e(t('r_del_confirm')) ?>"><?= csrf() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="scope" id="delScope" value="sel"><input type="hidden" name="ds_id" value="<?= $dsF ?>">
<div class="row delbar"><span class="muted"><?= count($rows) ?></span>
  <button class="btn danger sm" type="button" data-del="sel"><?= ico('x', 16) ?> <?= e(t('r_del_sel')) ?></button>
  <?php if ($dsF): ?><button class="btn danger sm" type="button" data-del="ds"><?= e(t('r_del_ds')) ?></button><?php endif ?>
  <button class="btn danger sm ghost" type="button" data-del="all"><?= e(t('r_del_all')) ?></button></div>
<div class="scroll"><table><tr><th><input type="checkbox" id="selAll" aria-label="select all"></th><th><?= e(t('f_file')) ?></th><th><?= e(t('f_ds')) ?></th><th><?= e(t('f_gn')) ?></th><th><?= e(t('f_village')) ?></th><th><?= e(t('th_land')) ?></th><th><?= e(t('f_address')) ?></th><th><?= e(t('th_longlat')) ?></th><th></th></tr>
<?php foreach ($rows as $r): ?><tr><td><input type="checkbox" name="ids[]" value="<?= $r['id'] ?>" class="selOne"></td><td><b><?= e($r['file_no']) ?></b></td><td><?= e($r['ds_name']) ?></td><td><?= e($r['gn_name']) ?></td><td><?= e($r['village_name']) ?></td><td><?= e($r['land_name']) ?><?= $r['is_public'] ? ' <span class="badge">' . e(t('r_public_entry')) . '</span>' : '' ?></td><td><?= e($r['address']) ?></td><td><?= e($r['longitude'] . ' / ' . $r['latitude']) ?></td><td><a href="lands.php?edit=<?= $r['id'] ?>"><?= e(t('r_edit')) ?></a></td></tr><?php endforeach ?></table></div></form>
<?php page_end('../');
