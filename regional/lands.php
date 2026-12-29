<?php
require 'common.php';
$me = require_officer();
$edit = (int)get('edit');
$land = $edit ? one('SELECT * FROM land_records WHERE id = ? AND branch_id = ?', [$edit, $me['branch_id']]) : null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $name = post('land_name'); $gn = post('gn_name'); $dsId = (int)post('ds_id');
    $lat = post('latitude'); $lng = post('longitude');
    $ds = one('SELECT d.id FROM ds_divisions d JOIN districts di ON di.id = d.district_id WHERE d.id = ? AND di.branch_id = ?', [$dsId, $me['branch_id']]);
    if ($name === '' || $gn === '' || !$ds || ($lat !== '' && (!is_numeric($lat) || abs($lat) > 90)) || ($lng !== '' && (!is_numeric($lng) || abs($lng) > 180))) {
        flash(t('r_land_err'), 'err');
    } else {
        q('INSERT IGNORE INTO gn_divisions (ds_division_id, gn_name) VALUES (?,?)', [$dsId, clip($gn, 150)]);
        $gnId = val('SELECT id FROM gn_divisions WHERE ds_division_id = ? AND gn_name = ?', [$dsId, clip($gn, 150)]);
        $v = [$gnId, clip(post('village_name'), 150), clip($name, 200), clip(post('address'), 500), $lng === '' ? null : $lng, $lat === '' ? null : $lat];
        if ($land) q('UPDATE land_records SET gn_id=?, village_name=?, land_name=?, address=?, longitude=?, latitude=? WHERE id=? AND branch_id=?', [...$v, $land['id'], $me['branch_id']]);
        else q('INSERT INTO land_records (gn_id, village_name, land_name, address, longitude, latitude, branch_id) VALUES (?,?,?,?,?,?,?)', [...$v, $me['branch_id']]);
        log_activity($me['id'], $land ? 'land_update' : 'land_add', $name);
        flash(t('r_land_saved'));
        redirect('lands.php');
    }
}
$dsList = all('SELECT d.id, d.name_en, di.name_en district FROM ds_divisions d JOIN districts di ON di.id = d.district_id WHERE di.branch_id = ? ORDER BY di.name_en, d.name_en', [$me['branch_id']]);
$cur = $land ? one('SELECT * FROM gn_divisions WHERE id = ?', [$land['gn_id']]) : null;
$s = '%' . get('q') . '%';
$rows = all('SELECT l.*, g.gn_name, d.name_en ds_name FROM land_records l JOIN gn_divisions g ON g.id = l.gn_id JOIN ds_divisions d ON d.id = g.ds_division_id WHERE l.branch_id = ? AND (l.land_name LIKE ? OR l.village_name LIKE ? OR d.name_en LIKE ?) ORDER BY d.name_en, l.land_name LIMIT 500', [$me['branch_id'], $s, $s, $s]);
regional_top(t('r_lands'), $me);
?>
<details class="card"<?= $land ? ' open' : '' ?>><summary><?= e($land ? t('r_edit_rec', $land['id']) : t('r_add_land')) ?></summary>
<form method="post" class="form grid"><?= csrf() ?>
  <label><?= e(t('f_ds')) ?><select name="ds_id" required><?php foreach ($dsList as $d): ?><option value="<?= $d['id'] ?>"<?= ($cur['ds_division_id'] ?? 0) == $d['id'] ? ' selected' : '' ?>><?= e($d['district'] . ' / ' . $d['name_en']) ?></option><?php endforeach ?></select></label>
  <?php foreach (['gn_name' => [t('f_gn'), $cur['gn_name'] ?? ''], 'village_name' => [t('f_village'), $land['village_name'] ?? ''], 'land_name' => [t('f_land'), $land['land_name'] ?? ''], 'address' => [t('f_address'), $land['address'] ?? ''], 'longitude' => [t('f_lng'), $land['longitude'] ?? ''], 'latitude' => [t('f_lat'), $land['latitude'] ?? '']] as $k => [$label, $value]): ?>
  <label><?= e($label) ?><input name="<?= $k ?>" value="<?= e($value) ?>"></label><?php endforeach ?>
  <button class="btn"><?= e(t('r_save')) ?></button></form></details>
<form class="row"><input type="search" name="q" value="<?= e(get('q')) ?>" placeholder="<?= e(t('r_search_land')) ?>"><button class="btn"><?= e(t('r_search')) ?></button></form>
<div class="scroll"><table><tr><th><?= e(t('th_id')) ?></th><th><?= e(t('f_ds')) ?></th><th><?= e(t('f_gn')) ?></th><th><?= e(t('f_village')) ?></th><th><?= e(t('th_land')) ?></th><th><?= e(t('f_address')) ?></th><th><?= e(t('th_longlat')) ?></th><th></th></tr>
<?php foreach ($rows as $r): ?><tr><td><?= $r['id'] ?></td><td><?= e($r['ds_name']) ?></td><td><?= e($r['gn_name']) ?></td><td><?= e($r['village_name']) ?></td><td><?= e($r['land_name']) ?><?= $r['is_public'] ? ' <span class="badge">' . e(t('r_public_entry')) . '</span>' : '' ?></td><td><?= e($r['address']) ?></td><td><?= e($r['longitude'] . ' / ' . $r['latitude']) ?></td><td><a href="lands.php?edit=<?= $r['id'] ?>"><?= e(t('r_edit')) ?></a></td></tr><?php endforeach ?></table></div>
<?php page_end('../');
