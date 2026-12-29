<?php
require 'includes/bootstrap.php';
$user = require_public();           // expired users cannot submit anything
check_csrf();
$dsId = (int)post('ds_id');
$action = post('action');
$back = fn(string $tab) => redirect("division.php?id=$dsId#$tab");

// Complaints may only point at official records of this DS division.
$lands = [];
foreach (all('SELECT l.id, l.land_name, l.branch_id FROM land_records l JOIN gn_divisions g ON g.id = l.gn_id WHERE l.is_public = 0 AND g.ds_division_id = ?', [$dsId]) as $l) $lands[$l['id']] = $l;

// Validates one sheet row; returns an error message or null.
function row_error(array $r): ?string {
    if ($r['gs_dv'] === '' || $r['land_name'] === '') return t('s_row_req');
    foreach (['longitude' => 180, 'latitude' => 90] as $k => $max)
        if ($r[$k] !== '' && (!is_numeric($r[$k]) || abs((float)$r[$k]) > $max)) return t('s_bad_value', $k);
    return null;
}
function clean_row(array $r): array {
    $max = ['gs_dv' => 150, 'village' => 150, 'land_name' => 200, 'address' => 500];
    $out = [];
    foreach (INPUT_COLS as $c) $out[$c] = clip(trim(is_string($r[$c] ?? null) ? $r[$c] : ''), $max[$c] ?? 20);
    return $out;
}
// Links to the matching official record, otherwise stores the row as a public entry.
function add_objection(array $user, int $dsId, int $branch, array $r, string $reason, string $source, ?array $doc): bool {
    q('INSERT IGNORE INTO gn_divisions (ds_division_id, gn_name) VALUES (?,?)', [$dsId, $r['gs_dv']]);
    $gn = val('SELECT id FROM gn_divisions WHERE ds_division_id = ? AND gn_name = ?', [$dsId, $r['gs_dv']]);
    $key = [$gn, $r['village'], $r['land_name'], $r['address']];
    $same = 'gn_id = ? AND village_name = ? AND land_name = ? AND address = ?';
    if (val("SELECT COUNT(*) FROM objections WHERE public_user_id = ? AND land_record_id IN (SELECT id FROM land_records WHERE $same)", [$user['id'], ...$key])) return false;
    $land = one("SELECT id, branch_id FROM land_records WHERE is_public = 0 AND $same LIMIT 1", $key);
    if (!$land) {
        q('INSERT INTO land_records (gn_id, branch_id, village_name, land_name, address, longitude, latitude, is_public) VALUES (?,?,?,?,?,?,?,1)',
            [$gn, $branch, $r['village'], $r['land_name'], $r['address'], $r['longitude'] === '' ? null : $r['longitude'], $r['latitude'] === '' ? null : $r['latitude']]);
        $land = ['id' => db()->lastInsertId(), 'branch_id' => $branch];
    }
    q('INSERT INTO objections (reference_no, public_user_id, land_record_id, branch_id, subject, description, source, submitted_at) VALUES (?,?,?,?,?,?,?,?)',
        [new_ref('OBJ'), $user['id'], $land['id'], $land['branch_id'], clip($r['land_name'], 200), $reason, $source, date('Y-m-d H:i:s')]);
    if ($doc) q('INSERT INTO attachments (objection_id, file_path, original_name) VALUES (?,?,?)', [db()->lastInsertId(), $doc[0], $doc[1]]);
    return true;
}

$ds = one('SELECT d.name_en, d.name_si, di.name_en district_en, di.name_si district_si, di.branch_id FROM ds_divisions d JOIN districts di ON di.id = d.district_id WHERE d.id = ?', [$dsId]);
if (!$ds) redirect('index.php');
$branch = (int)$ds['branch_id'];

try {
    if ($action === 'sheet') {
        $reason = clip(post('reason'), 3000);
        $raw = is_array($_POST['r'] ?? null) ? array_slice(array_values($_POST['r']), 0, 200) : [];
        $rows = [];
        foreach ($raw as $r) if (is_array($r) && array_filter($r = clean_row($r), fn($v) => $v !== '')) $rows[] = $r;
        $_SESSION['keep_sheet'] = ['rows' => $rows, 'reason' => $reason];   // restored if validation fails
        if (!$rows) throw new RuntimeException(t('s_need_row'));
        if ($reason === '') throw new RuntimeException(t('s_need_reason'));
        foreach ($rows as $i => $r) if ($err = row_error($r)) throw new RuntimeException(t('s_row_prefix', $i + 1, $err));
        $doc = save_upload('doc', ['pdf', 'jpg', 'jpeg', 'png']);
        db()->beginTransaction();
        $n = 0;
        foreach ($rows as $r) $n += add_objection($user, $dsId, $branch, $r, $reason, 'sheet', $doc);
        db()->commit();
        unset($_SESSION['keep_sheet']);
        $_SESSION['clear_draft'] = true;
        $skip = count($rows) - $n;
        flash(t('s_ok_obj', $n) . ($skip ? t('s_skipped', $skip) : ''));
        $back('mine');
    }
    if ($action === 'complaint') {
        $type = post('type'); $desc = post('description'); $landId = (int)post('land_id');
        if (!in_array($type, COMPLAINT_TYPES, true) || $desc === '') throw new RuntimeException(t('s_need_cmp'));
        if ($landId && !isset($lands[$landId])) throw new RuntimeException(t('s_bad_land'));
        $to = $landId ? $lands[$landId]['branch_id'] : $branch;
        $doc = save_upload('doc', ['pdf', 'jpg', 'jpeg', 'png']);
        $ref = new_ref('CMP');
        q('INSERT INTO complaints (reference_no, public_user_id, ds_division_id, land_record_id, branch_id, complaint_type, description, submitted_at) VALUES (?,?,?,?,?,?,?,?)',
            [$ref, $user['id'], $dsId, $landId ?: null, $to, $type, clip($desc, 3000), date('Y-m-d H:i:s')]);
        if ($doc) q('INSERT INTO attachments (complaint_id, file_path, original_name) VALUES (?,?,?)', [db()->lastInsertId(), $doc[0], $doc[1]]);
        flash(t('s_ok_cmp', $ref));
        $back('mine');
    }
    if ($action === 'excel') {
        unset($_SESSION['excel_preview']);
        $reason = clip(post('reason'), 3000);
        if ($reason === '') throw new RuntimeException(t('s_need_reason'));
        $file = save_upload('sheet', ['xlsx', 'csv']);
        if (!$file) throw new RuntimeException(t('s_pick_file'));
        $data = sheet_assoc(sheet_read(__DIR__ . '/storage/' . $file[0], pathinfo($file[0], PATHINFO_EXTENSION), 500), ['gs_dv', 'land_name']);
        $ok = []; $errors = [];
        foreach ($data as $src) {
            $r = clean_row($src);
            if (!array_filter($r, fn($v) => $v !== '')) continue;          // only pre-filled location cells
            $d = mb_strtolower($src['district'] ?? ''); $s = mb_strtolower($src['ds_div'] ?? '');
            if (($d !== '' && !in_array($d, [mb_strtolower($ds['district_en']), $ds['district_si']], true)) || ($s !== '' && !in_array($s, [mb_strtolower($ds['name_en']), $ds['name_si']], true)))
                $errors[] = "Row {$src['_row']}: " . t('s_other_ds');
            elseif ($err = row_error($r)) $errors[] = "Row {$src['_row']}: $err";
            else $ok[] = $r + ['_row' => $src['_row']];
        }
        if (!$ok && !$errors) throw new RuntimeException(t('s_no_rows'));
        $_SESSION['excel_preview'] = ['ds_id' => $dsId, 'file' => $file[1], 'stored' => $file[0], 'rows' => $ok, 'errors' => $errors, 'reason' => $reason];
        $back('excel');
    }
    if ($action === 'excel_confirm' && ($p = $_SESSION['excel_preview'] ?? null) && $p['ds_id'] === $dsId) {
        db()->beginTransaction();
        $n = 0;
        foreach ($p['rows'] as $r) $n += add_objection($user, $dsId, $branch, $r, $p['reason'], 'excel', [$p['stored'], $p['file']]);
        q('INSERT INTO excel_uploads (public_user_id, file_name, stored_path, rows_ok, rows_failed, uploaded_at) VALUES (?,?,?,?,?,?)', [$user['id'], $p['file'], $p['stored'], $n, count($p['errors']), date('Y-m-d H:i:s')]);
        db()->commit();
        unset($_SESSION['excel_preview']);
        flash(t('s_ok_excel', $n));
        $back('mine');
    }
    unset($_SESSION['excel_preview']);
    $back('excel');
} catch (RuntimeException $ex) {
    if (db()->inTransaction()) db()->rollBack();
    flash($ex->getMessage(), 'err');
    $back($action === 'complaint' ? 'complaint' : ($action === 'sheet' ? 'sheet' : 'excel'));
}
