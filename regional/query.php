<?php
// Every query is filtered by the officer's own branch.
// $state (objections only): 'active' = younger than OBJECTION_DAYS, 'expired' = archived, 'any' = both.
function find_cases(string $type, int $branch, string $status = '', string $search = '', int $id = 0, string $state = 'active'): array {
    if ($type === 'objection') {
        $sql = 'SELECT c.*, c.subject title, l.file_no, l.land_name, l.village_name, l.address, l.longitude, l.latitude, g.gn_name, d.name_en ds_name, p.nic_enc, p.phone_enc
            FROM objections c JOIN public_users p ON p.id = c.public_user_id JOIN land_records l ON l.id = c.land_record_id
            JOIN gn_divisions g ON g.id = l.gn_id JOIN ds_divisions d ON d.id = g.ds_division_id WHERE c.branch_id = ?';
    } else {
        $sql = 'SELECT c.*, c.complaint_type title, NULL objector_name, l.file_no, l.land_name, l.village_name, l.address, l.longitude, l.latitude, g.gn_name, d.name_en ds_name, p.nic_enc, p.phone_enc
            FROM complaints c JOIN public_users p ON p.id = c.public_user_id JOIN ds_divisions d ON d.id = c.ds_division_id
            LEFT JOIN land_records l ON l.id = c.land_record_id LEFT JOIN gn_divisions g ON g.id = l.gn_id WHERE c.branch_id = ?';
    }
    $p = [$branch];
    if ($type === 'objection' && $state !== 'any') { $sql .= $state === 'expired' ? ' AND c.submitted_at <= ?' : ' AND c.submitted_at > ?'; $p[] = obj_cutoff(); }
    if ($id) { $sql .= ' AND c.id = ?'; $p[] = $id; }
    if ($status !== '') { $sql .= ' AND c.status = ?'; $p[] = $status; }
    if ($search !== '') {
        $like = '%' . $search . '%';
        $sql .= ' AND (p.nic_hash = ? OR c.reference_no LIKE ? OR d.name_en LIKE ? OR l.village_name LIKE ? OR l.land_name LIKE ? OR l.file_no LIKE ?)';
        array_push($p, lookup_hash(strtoupper($search)), $like, $like, $like, $like, $like);
    }
    return all($sql . ' ORDER BY c.submitted_at DESC, c.id DESC', $p);
}
