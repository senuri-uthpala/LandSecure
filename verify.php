<?php
require 'includes/bootstrap.php';
check_csrf();
$dsId = (int)post('ds_id');
$nic = strtoupper(post('nic'));
$phone = post('phone');
$fail = function (string $m) use ($dsId) { $_SESSION['old'] = ['ds_id' => $dsId, 'error' => $m]; redirect('index.php'); };

if (!one('SELECT id FROM ds_divisions WHERE id = ?', [$dsId])) redirect('index.php');
if (!preg_match('/^(\d{9}[VX]|\d{12})$/', $nic)) $fail(t('err_nic'));
if (!preg_match('/^07\d{8}$/', $phone)) $fail(t('err_phone'));

$u = one('SELECT * FROM public_users WHERE nic_hash = ?', [lookup_hash($nic)]);
if (!$u) {
    $now = date('Y-m-d H:i:s');
    q('INSERT IGNORE INTO public_users (nic_hash, nic_enc, phone_hash, phone_enc, first_access_at, expires_at) VALUES (?,?,?,?,?,?)',
        [lookup_hash($nic), enc($nic), lookup_hash($phone), enc($phone), $now, '2099-12-31 00:00:00']);
    $u = one('SELECT * FROM public_users WHERE nic_hash = ?', [lookup_hash($nic)]);
}
if (!hash_equals($u['phone_hash'], lookup_hash($phone))) $fail(t('err_mismatch'));

session_regenerate_id(true);
$_SESSION['public_id'] = $u['id'];
$_SESSION['ds_id'] = $dsId;
redirect('division.php?id=' . $dsId);
