<?php
require 'common.php';
$me = require_officer();
$f = one('SELECT a.* FROM attachments a LEFT JOIN objections o ON o.id = a.objection_id LEFT JOIN complaints c ON c.id = a.complaint_id
    WHERE a.id = ? AND COALESCE(o.branch_id, c.branch_id) = ?', [(int)get('id'), $me['branch_id']]);
$path = $f ? __DIR__ . '/../storage/' . basename($f['file_path']) : '';
// An Excel upload can hold rows that belong to other branches, so officers get the parsed rows, not the raw file.
if (!$f || !is_file($path) || preg_match('/\.(xlsx|csv)$/', $path)) { http_response_code(404); exit(t('f_na')); }
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . basename($f['file_path']) . '"');
readfile($path);
