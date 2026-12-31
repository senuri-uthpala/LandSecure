<?php
require __DIR__ . '/../includes/bootstrap.php';
function regional_top(string $title, array $me): void {
    $links = ['index.php' => 'r_dashboard', 'lands.php' => 'r_lands', 'cases.php?type=objection' => 'r_objections', 'cases.php?type=expired' => 'r_expired', 'cases.php?type=complaint' => 'r_complaints', 'import.php' => 'r_excel', 'reports.php' => 'r_reports', 'profile.php' => 'r_profile'];
    $nav = '';
    $self = basename($_SERVER['SCRIPT_NAME']);
    $t = in_array(get('type'), ['complaint', 'expired'], true) ? get('type') : 'objection';
    $here = $self . ($self === 'cases.php' ? '?type=' . $t : '');
    foreach ($links as $u => $k) $nav .= '<a href="' . $u . '"' . ($u === $here ? ' class="on"' : '') . '>' . e(t($k)) . '</a>';
    $nav .= '<form method="post" action="logout.php">' . csrf() . '<button class="link">' . e(t('nav_logout')) . '</button></form>';
    page_top($title, '../', $nav, 'side');
    $ic = ['index.php' => 'chart', 'lands.php' => 'pin', 'import.php' => 'sheet', 'reports.php' => 'doc', 'profile.php' => 'user'][$self] ?? ($t === 'expired' ? 'calendar' : ($t === 'complaint' ? 'help' : 'folder'));
    echo '<div class="rhead"><span class="rico">' . ico($ic, 26) . '</span><div><h1>' . e($title) . '</h1><p class="muted">' . e(t('r_branch')) . ': <b>' . e($me['branch_name']) . '</b> · ' . e($me['username']) . '</p></div></div>';
}
