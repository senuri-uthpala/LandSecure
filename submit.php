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

$ds = one('SELECT d.name_en, d.name_si, di.name_en district_en, di.name_si district_si, di.branch_id FROM ds_divisions d JOIN districts di ON di.id = d.district_id WHERE d.id = ?', [$dsId]);
if (!$ds) redirect('index.php');
$branch = (int)$ds['branch_id'];

try {
    if ($action === 'object') {
        $landId = (int)post('land_id'); $who = clip(trim(post('objector_name')), 150); $ri = post('reason'); $li = post('relation');
        if (!isset($lands[$landId])) throw new RuntimeException(t('s_bad_land'));
        if ($who === '' || !ctype_digit($ri) || !isset(OBJECTION_REASONS[(int)$ri]) || !ctype_digit($li) || !isset(OBJECTION_RELATIONS[(int)$li])) throw new RuntimeException(t('obj_bad'));
        if (val('SELECT COUNT(*) FROM objections WHERE public_user_id = ? AND land_record_id = ?', [$user['id'], $landId])) throw new RuntimeException(t('obj_dup'));
        $ref = new_ref('OBJ');
        q('INSERT INTO objections (reference_no, public_user_id, land_record_id, branch_id, objector_name, subject, description, source, submitted_at) VALUES (?,?,?,?,?,?,?,?,?)',
            [ $ref, $user['id'], $landId, $lands[$landId]['branch_id'], $who, clip($lands[$landId]['land_name'], 200), OBJECTION_REASONS[(int)$ri] . ' | ' . OBJECTION_RELATIONS[(int)$li], 'sheet', date('Y-m-d H:i:s')]);
        flash(t('obj_ok', $ref));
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
    $back('sheet');
} catch (RuntimeException $ex) {
    if (db()->inTransaction()) db()->rollBack();
    flash($ex->getMessage(), 'err');
    $back($action === 'complaint' ? 'complaint' : 'sheet');
}
