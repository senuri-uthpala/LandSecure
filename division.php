<?php
require 'includes/bootstrap.php';
$user = require_public();
$dsId = (int)get('id');
$ds = one('SELECT d.*, di.name_en district_en, di.name_si district_si, di.name_ta district_ta, b.branch_name FROM ds_divisions d JOIN districts di ON di.id = d.district_id JOIN regional_branches b ON b.id = di.branch_id WHERE d.id = ?', [$dsId]);
if (!$ds) redirect('index.php');
$_SESSION['ds_id'] = $dsId;
// Only official records are shown; rows typed by other people stay private.
$lands = all('SELECT l.*, g.gn_name FROM land_records l JOIN gn_divisions g ON g.id = l.gn_id WHERE l.is_public = 0 AND g.ds_division_id = ? ORDER BY g.gn_name, l.land_name', [$dsId]);
$gns = all('SELECT gn_name FROM gn_divisions WHERE ds_division_id = ? AND id IN (SELECT gn_id FROM land_records WHERE is_public = 0) ORDER BY gn_name', [$dsId]);
$cut = obj_cutoff();
// Objections older than OBJECTION_DAYS are no longer shown on the site (they stay in the database / regional archive).
$mine = all('SELECT "o" kind, o.reference_no, o.subject title, o.status, o.submitted_at, l.land_name FROM objections o JOIN land_records l ON l.id = o.land_record_id WHERE o.public_user_id = ? AND o.submitted_at > ?
    UNION ALL SELECT "c", c.reference_no, c.complaint_type, c.status, c.submitted_at, l.land_name FROM complaints c LEFT JOIN land_records l ON l.id = c.land_record_id WHERE c.public_user_id = ?
    ORDER BY submitted_at DESC', [$user['id'], $cut, $user['id']]);
$archived = (int)val('SELECT COUNT(*) FROM objections WHERE public_user_id = ? AND submitted_at <= ?', [$user['id'], $cut]);
$soonest = val('SELECT MIN(submitted_at) FROM objections WHERE public_user_id = ? AND submitted_at > ?', [$user['id'], $cut]);
$left = $soonest ? max(0, obj_closes($soonest) - time()) : 0;
$fixed = ['district' => $ds['district_en'], 'ds_div' => $ds['name_en'], 'regional_branch' => $ds['branch_name']];
$myObj = array_column(all('SELECT land_record_id FROM objections WHERE public_user_id = ?', [$user['id']]), 'land_record_id', 'land_record_id');

page_top($ds['name_en'], '', '<a href="index.php">' . ico('home', 18) . e(t('nav_home')) . '</a><a href="logout.php">' . ico('logout', 18) . e(t('nav_logout')) . '</a><span class="usr">' . ico('user', 20) . '</span>', 'pubside');
?>
<aside class="sidenav">
  <a class="sb-brand" href="index.php"><?= LOGO ?><span>Land<b>Secure</b></span></a>
  <nav>
    <a href="index.php"><?= ico('home', 20) ?><?= e(t('nav_home')) ?></a>
    <a href="#sheet" data-tab="sheet"><?= ico('sheet', 20) ?><?= e(t('tab_sheet')) ?></a>
    <a href="#complaint" data-tab="complaint"><?= ico('bell', 20) ?><?= e(t('tab_complaint')) ?></a>
    <a href="#mine" data-tab="mine"><?= ico('folder', 20) ?><?= e(t('tab_mine')) ?></a>
    <hr>
    <a href="help.php"><?= ico('help', 20) ?><?= e(t('nav_help')) ?></a>
    <a href="logout.php"><?= ico('logout', 20) ?><?= e(t('nav_logout')) ?></a>
  </nav>
</aside>
<div class="bar headcard">
  <div class="who"><span class="avatar"><?= ico('doc', 34) ?></span><span class="vdiv"></span><div><h1><?= e(nm($ds)) ?> <small><?= e($ds['name_en']) ?></small></h1>
    <p class="muted"><?= ico('pin', 15) ?> <?= e(t('dist_word', nm(['name_en' => $ds['district_en'], 'name_si' => $ds['district_si'], 'name_ta' => $ds['district_ta']]))) ?> · <?= e($ds['branch_name']) ?></p></div></div>
  <?php if ($soonest): ?><div class="days"><?= ico('calendar', 28) ?><div><b data-end="<?= obj_closes($soonest) ?>" data-tpl="<?= e(t('banner_left', '%d', '%d', '%d')) ?>"><?= e(t('banner_left', intdiv($left, 86400), intdiv($left % 86400, 3600), intdiv($left % 3600, 60))) ?></b>
    <small><?= e(t('banner_closes')) ?> <?= e(date('Y-m-d H:i', obj_closes($soonest))) ?></small></div></div>
  <?php else: ?><div class="days"><?= ico('calendar', 28) ?><div><small><?= e(t('banner_none', OBJECTION_DAYS)) ?></small></div></div><?php endif ?>
</div>
<div class="tabs">
  <button data-tab="sheet"><?= ico('sheet') ?> <?= e(t('tab_sheet')) ?></button>
  <button data-tab="complaint"><?= ico('bell') ?> <?= e(t('tab_complaint')) ?></button><button data-tab="mine"><?= ico('folder') ?> <?= e(t('tab_mine')) ?> (<?= count($mine) ?>)</button>
</div>

<section class="panel" id="sheet">
  <div class="row sheetbar"><span class="muted"><?= count($lands) ?> <?= e(t('th_land')) ?></span>
    <label class="tsearch"><?= ico('search', 18) ?><input type="search" id="rowSearch" placeholder="<?= e(t('rows_search')) ?>"></label></div>
  <?php if (!$lands): ?><div class="empty"><?= ico('folder', 44) ?><p><?= e(t('obj_none')) ?></p></div><?php else: ?>
  <div class="scroll"><table class="sheet ro"><thead><tr><th>#</th><?php foreach (COLS as $c): ?><th><?= $c ?></th><?php endforeach ?><th class="act"><?= e(t('obj_actions')) ?></th></tr></thead>
    <tbody id="rows"><?php foreach ($lands as $n => $l): $v = ['file_no' => $l['file_no'], 'district' => $fixed['district'], 'ds_div' => $fixed['ds_div'], 'gs_dv' => $l['gn_name'], 'village' => $l['village_name'], 'land_name' => $l['land_name'], 'address' => $l['address'], 'longitude' => $l['longitude'] ?? '', 'latitude' => $l['latitude'] ?? '', 'regional_branch' => $fixed['regional_branch']]; ?>
      <tr><td class="num"><?= $n + 1 ?></td><?php foreach (COLS as $c): ?><td><?= e((string)$v[$c]) ?></td><?php endforeach ?>
        <td class="act"><?php if (isset($myObj[$l['id']])): ?><span class="done"><?= ico('check', 16) ?> <?= e(t('obj_done')) ?></span><?php else: ?><button type="button" class="btn sm" data-obj="<?= (int)$l['id'] ?>" data-name="<?= e($l['file_no'] . ' · ' . $l['land_name'] . ' – ' . $l['village_name']) ?>"><?= e(t('obj_btn')) ?></button><?php endif ?></td></tr>
    <?php endforeach ?></tbody></table></div>
  <?php endif ?>
</section>

<section class="panel" id="complaint">
  <form method="post" action="submit.php" enctype="multipart/form-data" class="form">
    <?= csrf() ?><input type="hidden" name="action" value="complaint"><input type="hidden" name="ds_id" value="<?= $dsId ?>">
    <label><?= e(t('cmp_type')) ?><select name="type" required><option value=""><?= e(t('choose')) ?></option><?php foreach (COMPLAINT_TYPES as $i => $ct): ?><option value="<?= e($ct) ?>"><?= e(t('ct_' . $i)) ?></option><?php endforeach ?></select></label>
    <label><?= e(t('related_land')) ?><select name="land_id"><option value=""><?= e(t('general')) ?></option><?php foreach ($lands as $l): ?><option value="<?= $l['id'] ?>"><?= e($l['land_name'] . ' – ' . $l['village_name']) ?></option><?php endforeach ?></select></label>
    <label><?= e(t('description')) ?><textarea name="description" rows="5" required maxlength="3000"></textarea></label>
    <label><?= e(t('doc_lbl')) ?><input type="file" name="doc" accept=".pdf,.jpg,.jpeg,.png"></label>
    <button class="btn"><?= e(t('btn_send_cmp')) ?></button>
  </form>
</section>

<section class="panel" id="mine">
<?php if ($archived): ?><div class="flash warn"><?= e(t('mine_expired', $archived, OBJECTION_DAYS)) ?></div><?php endif ?>
<?php if (!$mine): ?><p class="empty"><?= e(t('mine_empty')) ?></p><?php else: ?>
  <p class="muted"><?= e(t('mine_help')) ?></p>
  <div class="scroll"><table><tr><th><?= e(t('th_ref')) ?></th><th><?= e(t('th_kind')) ?></th><th><?= e(t('th_title')) ?></th><th><?= e(t('th_land')) ?></th><th><?= e(t('th_date')) ?></th><th><?= e(t('th_closes')) ?></th><th><?= e(t('th_status')) ?></th></tr>
  <?php foreach ($mine as $m): ?><tr><td><?= e($m['reference_no']) ?></td><td><?= e(t($m['kind'] === 'o' ? 'kind_obj' : 'kind_cmp')) ?></td><td><?= e($m['kind'] === 'c' ? ctype_label($m['title']) : $m['title']) ?></td><td><?= e($m['land_name'] ?? '—') ?></td><td><?= e($m['submitted_at']) ?></td><td><?= $m['kind'] === 'o' ? e(date('Y-m-d H:i', obj_closes($m['submitted_at']))) : '—' ?></td><td><?= badge($m['status']) ?></td></tr><?php endforeach ?></table></div>
  <div class="row end"><button type="button" class="btn ghost" data-print><?= e(t('btn_receipt')) ?></button></div>
<?php endif ?>
</section>

<dialog id="objDlg"><form method="post" action="submit.php" class="form">
  <?= csrf() ?><input type="hidden" name="action" value="object"><input type="hidden" name="ds_id" value="<?= $dsId ?>"><input type="hidden" name="land_id" id="objLand">
  <h3><?= e(t('obj_title')) ?></h3><p class="muted" id="objName"></p>
  <label><?= e(t('f_name')) ?><input name="objector_name" id="objName2" maxlength="150" required autocomplete="name" placeholder="<?= e(t('obj_name_ph')) ?>"></label>
  <label><?= e(t('obj_reason')) ?><select name="reason" required><option value=""><?= e(t('choose')) ?></option><?php foreach (OBJECTION_REASONS as $i => $r): ?><option value="<?= $i ?>"><?= e(t('obr_' . $i)) ?></option><?php endforeach ?></select></label>
  <label><?= e(t('obj_rel')) ?><select name="relation" required><option value=""><?= e(t('choose')) ?></option><?php foreach (OBJECTION_RELATIONS as $i => $r): ?><option value="<?= $i ?>"><?= e(t('obl_' . $i)) ?></option><?php endforeach ?></select></label>
  <p class="muted"><?= e(t('confirm_note')) ?></p>
  <div class="row end"><button type="button" class="btn ghost" data-close><?= e(t('btn_back')) ?></button><button class="btn"><?= ico('send', 18) ?> <?= e(t('btn_submit')) ?></button></div>
</form></dialog>
<?php page_end();
