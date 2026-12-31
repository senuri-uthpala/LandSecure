<?php
require 'common.php';
$me = require_officer();
if (get('template')) xlsx_download('land_template.xlsx', [COLS]);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    try {
        if (post('action') === 'confirm' && ($imp = $_SESSION['import'] ?? null) && $imp['branch'] === (int)$me['branch_id']) {
            db()->beginTransaction();
            foreach ($imp['rows'] as $r) {
                q('INSERT IGNORE INTO gn_divisions (ds_division_id, gn_name) VALUES (?,?)', [$r['ds_id'], $r['gn']]);
                $gn = val('SELECT id FROM gn_divisions WHERE ds_division_id = ? AND gn_name = ?', [$r['ds_id'], $r['gn']]);
                q('INSERT INTO land_records (gn_id, branch_id, file_no, village_name, land_name, address, longitude, latitude) VALUES (?,?,?,?,?,?,?,?)', [$gn, $me['branch_id'], $r['fno'], $r['village'], $r['land'], $r['address'], $r['lng'], $r['lat']]);
            }
            q('INSERT INTO excel_uploads (branch_id, uploaded_by, file_name, stored_path, rows_ok, rows_failed, uploaded_at) VALUES (?,?,?,?,?,?,?)', [$me['branch_id'], $me['id'], $imp['file'], $imp['stored'], count($imp['rows']), count($imp['errors']), date('Y-m-d H:i:s')]);
            db()->commit();
            log_activity($me['id'], 'excel_import', $imp['file'] . ': ' . count($imp['rows']) . ' rows');
            flash(t('i_imported', count($imp['rows'])));
            unset($_SESSION['import']);
            redirect('lands.php');
        }
        unset($_SESSION['import']);
        if (post('action') === 'upload') {
            $file = save_upload('sheet', ['xlsx', 'csv']);
            if (!$file) throw new RuntimeException(t('s_pick_file'));
            $data = sheet_assoc(sheet_read(__DIR__ . '/../storage/' . $file[0], pathinfo($file[0], PATHINFO_EXTENSION)), ['district', 'ds_div', 'gs_dv', 'land_name', 'file_no']);
            $ds = [];
            foreach (all('SELECT d.id, d.name_en, d.name_si, di.name_en de, di.name_si ds, di.branch_id FROM ds_divisions d JOIN districts di ON di.id = d.district_id') as $d)
                foreach ([$d['de'], $d['ds']] as $a) foreach ([$d['name_en'], $d['name_si']] as $b) $ds[mb_strtolower("$a|$b")] = $d;
            $rows = []; $errors = []; $seen = []; $seenF = [];
            foreach ($data as $r) {
                $n = $r['_row'];
                $d = $ds[mb_strtolower($r['district'] . '|' . $r['ds_div'])] ?? null;
                $lng = $r['longitude'] ?? ''; $lat = $r['latitude'] ?? '';
                $branch = mb_strtolower($r['regional_branch'] ?? '');
                $key = mb_strtolower(implode('|', [$r['ds_div'], $r['gs_dv'], $r['village'] ?? '', $r['land_name'], $r['address'] ?? '']));
                if (!$d) $errors[] = t('im_ds', $n, $r['district'], $r['ds_div']);
                elseif ($d['branch_id'] != $me['branch_id']) $errors[] = t('im_branch', $n, $r['district']);
                elseif ($branch !== '' && !str_contains(mb_strtolower($me['branch_name']), $branch)) $errors[] = t('im_rb', $n, $r['regional_branch']);
                elseif ($r['gs_dv'] === '' || $r['land_name'] === '') $errors[] = t('im_req', $n);
                elseif (trim($r['file_no']) === '') $errors[] = t('im_file', $n);
                elseif (isset($seenF[mb_strtolower(trim($r['file_no']))]) || val('SELECT COUNT(*) FROM land_records WHERE branch_id = ? AND file_no = ?', [$me['branch_id'], clip(trim($r['file_no']), 50)])) $errors[] = t('im_filedup', $n, $r['file_no']);
                elseif (($lng !== '' && (!is_numeric($lng) || abs($lng) > 180)) || ($lat !== '' && (!is_numeric($lat) || abs($lat) > 90))) $errors[] = t('im_coord', $n);
                elseif (isset($seen[$key]) || val('SELECT COUNT(*) FROM land_records l JOIN gn_divisions g ON g.id = l.gn_id WHERE l.is_public = 0 AND g.ds_division_id = ? AND g.gn_name = ? AND l.village_name = ? AND l.land_name = ? AND l.address = ?', [$d['id'], clip($r['gs_dv'], 150), clip($r['village'] ?? '', 150), clip($r['land_name'], 200), clip($r['address'] ?? '', 500)])) $errors[] = t('im_dup', $n);
                else {
                    $seen[$key] = 1; $seenF[mb_strtolower(trim($r['file_no']))] = 1;
                    $rows[] = ['fno' => clip(trim($r['file_no']), 50), 'ds_id' => $d['id'], 'district' => $r['district'], 'ds' => $r['ds_div'], 'gn' => clip($r['gs_dv'], 150), 'village' => clip($r['village'] ?? '', 150), 'land' => clip($r['land_name'], 200), 'address' => clip($r['address'] ?? '', 500), 'lng' => $lng === '' ? null : $lng, 'lat' => $lat === '' ? null : $lat];
                }
            }
            if (!$rows && !$errors) throw new RuntimeException(t('i_nodata'));
            $_SESSION['import'] = ['branch' => (int)$me['branch_id'], 'file' => $file[1], 'stored' => $file[0], 'rows' => $rows, 'errors' => $errors];
        }
    } catch (RuntimeException $ex) {
        if (db()->inTransaction()) db()->rollBack();
        flash($ex->getMessage(), 'err');
    }
    redirect('import.php');
}
$imp = $_SESSION['import'] ?? null;
$history = all('SELECT * FROM excel_uploads WHERE branch_id = ? ORDER BY id DESC LIMIT 20', [$me['branch_id']]);
regional_top(t('r_excel'), $me);
?>
<div class="card">
<p><a href="import.php?template=1"><?= e(t('i_template')) ?></a> · <a href="reports.php"><?= e(t('i_export')) ?></a></p>
<form method="post" enctype="multipart/form-data" class="row"><?= csrf() ?><input type="hidden" name="action" value="upload"><input type="file" name="sheet" accept=".xlsx,.csv" required><button class="btn"><?= e(t('i_upload')) ?></button></form></div>
<?php if ($imp): ?>
<h2><?= e(t('i_preview', $imp['file'], count($imp['rows']), count($imp['errors']))) ?></h2>
<?php foreach (array_slice($imp['errors'], 0, 50) as $er): ?><div class="flash err"><?= e($er) ?></div><?php endforeach ?>
<div class="scroll"><table class="sheet ro"><tr><th>#</th><?php foreach (COLS as $c): ?><th><?= $c ?></th><?php endforeach ?></tr><?php foreach (array_slice($imp['rows'], 0, 100) as $n => $r): ?><tr><td class="num"><?= $n + 1 ?></td><td><?= e($r['fno']) ?></td><td><?= e($r['district'] ?? '') ?></td><td><?= e($r['ds']) ?></td><td><?= e($r['gn']) ?></td><td><?= e($r['village']) ?></td><td><?= e($r['land']) ?></td><td><?= e($r['address']) ?></td><td><?= e((string)($r['lng'] ?? '')) ?></td><td><?= e((string)($r['lat'] ?? '')) ?></td><td><?= e($me['branch_name']) ?></td></tr><?php endforeach ?></table></div>
<form method="post" class="row end"><?= csrf() ?><button class="btn ghost" name="action" value="cancel"><?= e(t('btn_cancel')) ?></button><?php if ($imp['rows']): ?><button class="btn" name="action" value="confirm"><?= e(t('i_import', count($imp['rows']))) ?></button><?php endif ?></form>
<?php endif ?>
<h2><?= e(t('i_history')) ?></h2><table><tr><th><?= e(t('i_when')) ?></th><th><?= e(t('i_file')) ?></th><th><?= e(t('i_ok')) ?></th><th><?= e(t('i_bad')) ?></th></tr><?php foreach ($history as $h): ?><tr><td><?= e($h['uploaded_at']) ?></td><td><?= e($h['file_name']) ?></td><td><?= $h['rows_ok'] ?></td><td><?= $h['rows_failed'] ?></td></tr><?php endforeach ?></table>
<?php page_end('../');
