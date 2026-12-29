<?php
require 'includes/bootstrap.php';
require_public();
$ds = one('SELECT d.name_en, di.name_en district, b.branch_name FROM ds_divisions d JOIN districts di ON di.id = d.district_id JOIN regional_branches b ON b.id = di.branch_id WHERE d.id = ?', [(int)get('id')]);
if (!$ds) redirect('index.php');
$rows = [COLS];
for ($i = 0; $i < 20; $i++) $rows[] = [$ds['district'], $ds['name_en'], '', '', '', '', '', '', $ds['branch_name']];
xlsx_download('database_template.xlsx', $rows);
