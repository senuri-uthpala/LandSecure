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
$preview = $_SESSION['excel_preview'] ?? null;
if ($preview && $preview['ds_id'] !== $dsId) $preview = null;
$clear = $_SESSION['clear_draft'] ?? false; unset($_SESSION['clear_draft']);
$keep = $_SESSION['keep_sheet'] ?? null; unset($_SESSION['keep_sheet']);
$left = $soonest ? max(0, obj_closes($soonest) - time()) : 0;
$fixed = ['district' => $ds['district_en'], 'ds_div' => $ds['name_en'], 'regional_branch' => $ds['branch_name']];
$required = ['gs_dv', 'land_name'];

page_top($ds['name_en'], '', '<a href="index.php">' . ico('home', 18) . e(t('nav_home')) . '</a><a href="track.php">' . ico('chart', 18) . e(t('nav_track')) . '</a><a href="logout.php">' . ico('logout', 18) . e(t('nav_logout')) . '</a><span class="usr">' . ico('user', 20) . '</span>', 'pubside');
?>
<aside class="sidenav">
  <a class="sb-brand" href="index.php"><?= LOGO ?><span>Land<b>Secure</b></span></a>
  <nav>
    <a href="index.php"><?= ico('home', 20) ?><?= e(t('nav_home')) ?></a>
    <a href="#sheet" data-tab="sheet"><?= ico('sheet', 20) ?><?= e(t('tab_sheet')) ?></a>
    <a href="#excel" data-tab="excel"><?= ico('upload', 20) ?><?= e(t('tab_excel')) ?></a>
    <a href="#complaint" data-tab="complaint"><?= ico('bell', 20) ?><?= e(t('tab_complaint')) ?></a>
    <a href="#mine" data-tab="mine"><?= ico('folder', 20) ?><?= e(t('tab_mine')) ?></a>
    <hr>
    <a href="track.php"><?= ico('chart', 20) ?><?= e(t('nav_track')) ?></a>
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
  <button data-tab="sheet"><?= ico('sheet') ?> <?= e(t('tab_sheet')) ?></button><button data-tab="excel"><?= ico('upload') ?> <?= e(t('tab_excel')) ?></button>
  <button data-tab="complaint"><?= ico('bell') ?> <?= e(t('tab_complaint')) ?></button><button data-tab="mine"><?= ico('folder') ?> <?= e(t('tab_mine')) ?> (<?= count($mine) ?>)</button>
</div>

<section class="panel" id="sheet">
  <p class="info"><?= ico('info', 22) ?> <span><?= e(t('sheet_help')) ?></span><button type="button" class="x" data-dismiss aria-label="close"><?= ico('x', 18) ?></button></p>
  <form method="post" action="submit.php" id="sheetForm" enctype="multipart/form-data" data-draft="ls-<?= (int)$user['id'] ?>-<?= $dsId ?>" data-clear="<?= $clear ? 1 : 0 ?>">
    <?= csrf() ?><input type="hidden" name="action" value="sheet"><input type="hidden" name="ds_id" value="<?= $dsId ?>">
    <div class="row">
      <button type="button" class="btn" id="addRow"><?= e(t('add_row')) ?></button>
      <?php if ($lands): ?><select id="pick"><option value=""><?= e(t('pick_ph')) ?></option>
        <?php foreach ($lands as $l): ?><option data-row="<?= e(json_encode(['gs_dv' => $l['gn_name'], 'village' => $l['village_name'], 'land_name' => $l['land_name'], 'address' => $l['address'], 'longitude' => (string)$l['longitude'], 'latitude' => (string)$l['latitude']], JSON_UNESCAPED_UNICODE)) ?>"><?= e($l['land_name'] . ' – ' . $l['village_name']) ?></option><?php endforeach ?></select><?php endif ?>
      <span class="muted" id="count"></span>
      <label class="tsearch"><?= ico('search', 18) ?><input type="search" id="rowSearch" placeholder="<?= e(t('rows_search')) ?>"></label>
    </div>
    <datalist id="gnList"><?php foreach ($gns as $g): ?><option value="<?= e($g['gn_name']) ?>"><?php endforeach ?></datalist>
    <div class="scroll"><table class="sheet"><thead><tr><th>#</th><?php foreach (COLS as $c): ?><th><?= $c . (in_array($c, $required, true) ? ' *' : '') ?></th><?php endforeach ?><th></th></tr></thead>
      <tbody id="rows" data-keep="<?= e(json_encode($keep['rows'] ?? [], JSON_UNESCAPED_UNICODE)) ?>"></tbody></table></div>
    <template id="rowTpl"><tr><td class="num"></td><?php foreach (COLS as $c): ?>
      <?php if (isset($fixed[$c])): ?><td class="fixed"><?= e($fixed[$c]) ?></td>
      <?php else: ?><td class="in"><input data-col="<?= $c ?>" aria-label="<?= $c ?>" maxlength="<?= $c === 'address' ? 500 : 150 ?>"<?= $c === 'gs_dv' ? ' list="gnList"' : '' ?><?= in_array($c, ['longitude', 'latitude'], true) ? ' inputmode="decimal"' : '' ?>></td><?php endif ?><?php endforeach ?>
      <td><button type="button" class="del" title="<?= e(t('del_row')) ?>">✕</button></td></tr></template>
    <label class="gap"><?= e(t('reason_lbl')) ?> <small><?= e(t('reason_sub')) ?></small><textarea name="reason" id="reason" rows="3" maxlength="3000" required><?= e($keep['reason'] ?? '') ?></textarea></label>
    <label><?= e(t('doc_lbl')) ?><input type="file" name="doc" accept=".pdf,.jpg,.jpeg,.png"></label>
    <div class="row end"><button class="btn big"><?= ico('send', 20) ?> <?= e(t('btn_check_submit')) ?></button></div>
  </form>
</section>

<section class="panel" id="excel">
  <ol><li><a class="btn ghost" href="template.php?id=<?= $dsId ?>">⬇ <?= e(t('ex_s1')) ?></a></li>
    <li><?= e(t('ex_s2')) ?></li><li><?= e(t('ex_s3')) ?></li></ol>
  <form method="post" action="submit.php" enctype="multipart/form-data" class="form">
    <?= csrf() ?><input type="hidden" name="action" value="excel"><input type="hidden" name="ds_id" value="<?= $dsId ?>">
    <label><?= e(t('ex_file')) ?><input type="file" name="sheet" accept=".xlsx,.csv" required></label>
    <label><?= e(t('reason_lbl')) ?><textarea name="reason" rows="3" maxlength="3000" required></textarea></label>
    <button class="btn"><?= e(t('btn_upload_preview')) ?></button>
  </form>
  <?php if ($preview): ?>
    <h3><?= e(t('preview')) ?> – <?= e($preview['file']) ?></h3>
    <?php foreach (array_slice($preview['errors'], 0, 30) as $er): ?><div class="flash err"><?= e($er) ?></div><?php endforeach ?>
    <div class="scroll"><table><tr><th>Row</th><?php foreach (COLS as $c): ?><th><?= $c ?></th><?php endforeach ?></tr>
    <?php foreach ($preview['rows'] as $r): ?><tr><td><?= $r['_row'] ?></td><?php foreach (COLS as $c): ?><td><?= e($fixed[$c] ?? $r[$c]) ?></td><?php endforeach ?></tr><?php endforeach ?></table></div>
    <p><b><?= e(t('reason_is')) ?></b> <?= e($preview['reason']) ?></p>
    <form method="post" action="submit.php" class="row end"><?= csrf() ?><input type="hidden" name="ds_id" value="<?= $dsId ?>">
      <button class="btn ghost" name="action" value="excel_cancel"><?= e(t('btn_cancel')) ?></button>
      <?php if ($preview['rows']): ?><button class="btn" name="action" value="excel_confirm"><?= e(t('btn_confirm_rows', count($preview['rows']))) ?></button><?php endif ?></form>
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

<dialog id="confirm"><h3><?= e(t('confirm_title')) ?></h3><ul id="confirmList"></ul><p class="muted"><?= e(t('confirm_note')) ?></p><div class="row end"><button type="button" class="btn ghost" data-close><?= e(t('btn_back')) ?></button><button type="button" class="btn" id="confirmOk"><?= e(t('btn_submit')) ?></button></div></dialog>
<?php page_end();
