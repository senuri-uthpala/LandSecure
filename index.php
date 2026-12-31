<?php
require 'includes/bootstrap.php';
$user = current_public();
$rows = all('SELECT d.id, d.name_en, d.name_si, d.name_ta, di.name_en district_en, di.name_si district_si, di.name_ta district_ta, b.branch_name,
    (SELECT COUNT(*) FROM gn_divisions g JOIN land_records l ON l.gn_id = g.id WHERE g.ds_division_id = d.id AND l.is_public = 0) lands,
    (SELECT COUNT(*) FROM objections o JOIN land_records l ON l.id = o.land_record_id JOIN gn_divisions g ON g.id = l.gn_id WHERE g.ds_division_id = d.id) objections
    FROM ds_divisions d JOIN districts di ON di.id = d.district_id JOIN regional_branches b ON b.id = di.branch_id ORDER BY di.name_en, d.name_en');
$byDistrict = [];
foreach ($rows as $r) $byDistrict[$r['district_en']][] = $r;
$old = $_SESSION['old'] ?? null; unset($_SESSION['old']);

page_top(t('nav_home'), '', ($user ? '<a class="on" href="division.php?id=' . (int)($_SESSION['ds_id'] ?? 0) . '">' . ico('home', 18) . e(t('nav_mydiv')) . '</a><a href="logout.php">' . ico('logout', 18) . e(t('nav_logout')) . '</a>' : '') . '<a href="help.php">' . ico('help', 18) . e(t('nav_help')) . '</a><a href="regional/login.php">' . ico('user', 18) . e(t('nav_regional')) . '</a>');
?>
<section class="hero">
  <div class="hero-top">
    <svg class="hero-shield" viewBox="0 0 48 48" aria-hidden="true"><path d="M24 3 6 10v13c0 11 7.500 18.500 18 22 10.500-3.500 18-11 18-22V10z" fill="#ffffff22" stroke="#ffffff77" stroke-width="1.500"/><path d="M24 7 10 12.500V23c0 8.500 5.500 14.500 14 17.500C32.500 37.500 38 31.500 38 23V12.500z" fill="#16a37f"/><path d="m16 24 6 6 11-12" fill="none" stroke="#fff" stroke-width="3.500" stroke-linecap="round" stroke-linejoin="round"/></svg>
    <span class="vline"></span><div><h1><?= e(t('hero_title')) ?></h1>
  <p><?= e(t('hero_sub', OBJECTION_DAYS)) ?></p></div>
  </div>
  <ol class="steps"><li><b>1</b> <?= e(t('step1')) ?></li><li><b>2</b> <?= e(t('step2')) ?></li><li><b>3</b> <?= e(t('step3')) ?></li></ol>
</section>
  <div class="filters searchcard">
    <?= ico('pin', 20) ?><select id="districtFilter"><option value=""><?= e(t('all_districts', count($byDistrict))) ?></option>
      <?php foreach ($byDistrict as $name => $list): ?><option value="<?= e($name) ?>"><?= e(nm(['name_en' => $name, 'name_si' => $list[0]['district_si'], 'name_ta' => $list[0]['district_ta']]) . ($name !== nm(['name_en' => $name, 'name_si' => $list[0]['district_si'], 'name_ta' => $list[0]['district_ta']]) ? ' – ' . $name : '')) ?></option><?php endforeach ?>
    </select>
    <span class="sep"></span><?= ico('building', 20) ?><input id="search" type="search" placeholder="<?= e(t('search_ph')) ?>">
    <button type="button" class="btn go" id="goSearch"><?= ico('search', 18) ?> <?= e(t('btn_search')) ?></button>
  </div>
<?php foreach ($byDistrict as $name => $list): $dn = nm(['name_en' => $name, 'name_si' => $list[0]['district_si'], 'name_ta' => $list[0]['district_ta']]); ?>
<section class="district" data-district="<?= e($name) ?>">
  <h2><?= ico('building', 22) ?> <?= e($dn) ?> <small><?= e($name) ?> · <?= count($list) ?></small></h2>
  <div class="chips">
    <?php foreach ($list as $d): ?>
    <button type="button" class="chip<?= $d['lands'] ? ' has-lands' : '' ?>" data-id="<?= $d['id'] ?>" data-si="<?= e($d['name_si']) ?>" data-en="<?= e($d['name_en']) ?>" data-ta="<?= e($d['name_ta']) ?>" data-name="<?= e(nm($d)) ?>"
      data-district="<?= e($dn) ?>" data-branch="<?= e($d['branch_name']) ?>" data-lands="<?= $d['lands'] ?>" data-obj="<?= $d['objections'] ?>">
      <?= ico('building', 20) ?><b><?= e(nm($d)) ?></b><small><?= e($d['name_en']) ?></small><?php if ($d['lands']): ?><em class="cnt"><?= e(t('tile_lands', $d['lands'])) ?></em><?php endif ?><i class="tick"><?= ico('check', 12) ?></i></button>
    <?php endforeach ?>
  </div>
</section>
<?php endforeach ?>
<div id="tip" class="tip" hidden></div>

<dialog id="verify" data-logged="<?= $user ? 1 : 0 ?>" data-reopen="<?= (int)($old['ds_id'] ?? 0) ?>" data-tipdist="<?= e(t('tip_district', '%s')) ?>" data-tiplands="<?= e(t('tip_lands', '%s', '%s')) ?>" data-tipopen="<?= e(t('tip_open')) ?>">
  <form method="post" action="verify.php">
    <?= csrf() ?>
    <input type="hidden" name="ds_id" id="dsId">
    <h3><?= e(t('id_title')) ?></h3>
    <p id="dsName" class="muted"></p>
    <?php if ($old): ?><div class="flash err"><?= e($old['error']) ?></div><?php endif ?>
    <label><?= e(t('lbl_nic')) ?><input name="nic" required maxlength="12" pattern="([0-9]{9}[VvXx]|[0-9]{12})" placeholder="200012345678 / 901234567V"></label>
    <label><?= e(t('lbl_phone')) ?><input name="phone" required maxlength="10" pattern="07[0-9]{8}" placeholder="0771234567" inputmode="numeric"></label>
    <p class="muted"><?= e(t('id_note', OBJECTION_DAYS)) ?></p>
    <div class="row end"><button type="button" class="btn ghost" data-close><?= e(t('btn_cancel')) ?></button><button class="btn"><?= e(t('btn_ok')) ?></button></div>
  </form>
</dialog>
<?php page_end();
