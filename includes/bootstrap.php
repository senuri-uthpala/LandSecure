<?php
require __DIR__ . '/../config/config.php';
require __DIR__ . '/xlsx.php';

set_exception_handler(function (Throwable $ex) {
    error_log((string)$ex);
    http_response_code(500);
    echo $ex instanceof PDOException && $ex->getCode() === '42S02'
        ? 'Database tables නැත. phpMyAdmin හි database/landsecure.sql import කරන්න. (Tables are missing: import database/landsecure.sql.)'
        : t('err_500');
});

// The columns of the land sheet (col1 / col2 removed; spelling fixed). Old spellings are still accepted when uploading.
const COLS = ['file_no', 'district', 'ds_div', 'gs_dv', 'village', 'land_name', 'address', 'longitude', 'latitude', 'regional_branch'];
const INPUT_COLS = ['gs_dv', 'village', 'land_name', 'address', 'longitude', 'latitude'];
const COL_ALIASES = ['file_number' => 'file_no', 'fileno' => 'file_no', 'file no' => 'file_no', 'file_no.' => 'file_no', 'file' => 'file_no', 'villege' => 'village', 'longtiude' => 'longitude', 'latutude' => 'latitude', 'gs_div' => 'gs_dv', 'land' => 'land_name'];

session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS'])]);
session_start();
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');

// Objection choices (stored in English; shown in the visitor's language via obr_0.. / obl_0..).
const OBJECTION_REASONS = ['Private / ancestral land of mine', 'Damage to farmland or cultivation', 'Water source (well, stream, tank) at risk', 'Houses or buildings nearby at risk', 'Land is outside the licensed boundary', 'Environmental / forest damage', 'Landslide or flood risk', 'Other reason'];
const OBJECTION_RELATIONS = ['Owner of the land', 'Co-owner / family member', 'Cultivator / tenant', 'Owner of neighbouring land', 'Resident of the village', 'Other'];
const STATUSES = ['Pending', 'Under Review', 'Accepted', 'Rejected'];
// Stored in the database in Sinhala (as in earlier versions); shown in the visitor's language via ct_0 .. ct_5.
const COMPLAINT_TYPES = ['පාරිසරික හානි', 'ජල මූලාශ්‍ර හානි', 'අනවසර පතල් කැණීම', 'නිවාස / මාර්ග හානි', 'ආරක්ෂාව පිළිබඳ ගැටලු', 'වෙනත්'];

/* ---------- Language (si / ta / en) ---------- */
function lang(): string {
    if (in_array($_GET['lang'] ?? '', ['si', 'ta', 'en'], true)) $_SESSION['lang'] = $_GET['lang'];
    return $_SESSION['lang'] ?? DEFAULT_LANG;
}
function t(string $key, ...$args): string {
    static $L; $L ??= require __DIR__ . '/lang.php';
    $row = $L[$key] ?? null;
    $s = $row ? ($row[['en' => 0, 'si' => 1, 'ta' => 2][lang()]] ?? $row[0]) : $key;
    return $args ? vsprintf($s, $args) : $s;
}
function nm(array $r, string $base = 'name'): string {            // localized name, English when a translation is empty
    $v = $r[$base . '_' . lang()] ?? '';
    return $v !== '' ? $v : ($r[$base . '_en'] ?? '');
}
function ctype_label(string $stored): string { $i = array_search($stored, COMPLAINT_TYPES, true); return $i === false ? $stored : t('ct_' . $i); }
function lang_switch(): string {
    $short = ['si' => 'සිං', 'ta' => 'த', 'en' => 'EN'];
    $o = '<details class="langdd"><summary>' . ico('globe', 16) . '<b>' . $short[lang()] . '</b>' . ico('chev', 12) . '</summary><div class="menu">';
    foreach (['si' => 'සිංහල', 'ta' => 'தமிழ்', 'en' => 'English'] as $c => $l) {
        $qs = $_GET; $qs['lang'] = $c;
        $o .= '<a' . (lang() === $c ? ' class="on"' : '') . ' href="?' . e(http_build_query($qs)) . '">' . $l . '</a>';
    }
    return $o . '</div></details>';
}
/** Objections older than this moment are expired (archived). */
function obj_cutoff(): string { return date('Y-m-d H:i:s', time() - OBJECTION_DAYS * 86400); }
function obj_closes(string $submitted): int { return strtotime($submitted) + OBJECTION_DAYS * 86400; }

function db(): PDO {
    static $pdo;
    if (!$pdo) {
        try {
            $pdo = new PDO('mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        } catch (PDOException $ex) {
            http_response_code(500);
            exit('Database connection failed. Check config/config.php and import database/gemguard.sql.');
        }
        // Upgrade a database imported from an earlier version (data is kept).
        if ($pdo->query("SHOW TABLES LIKE 'districts'")->fetch() && !$pdo->query("SHOW COLUMNS FROM districts LIKE 'name_ta'")->fetch()) {
            $pdo->exec("ALTER TABLE districts ADD name_ta VARCHAR(100) NOT NULL DEFAULT ''");
            $pdo->exec("ALTER TABLE ds_divisions ADD name_ta VARCHAR(150) NOT NULL DEFAULT ''");
        }
        if ($pdo->query("SHOW TABLES LIKE 'land_records'")->fetch() && !$pdo->query("SHOW COLUMNS FROM land_records LIKE 'file_no'")->fetch()) {
            $pdo->exec("ALTER TABLE land_records ADD file_no VARCHAR(50) NOT NULL DEFAULT ''");
            $pdo->exec("ALTER TABLE objections ADD objector_name VARCHAR(150) NOT NULL DEFAULT ''");
        }
    }
    return $pdo;
}
function q(string $sql, array $p = []): PDOStatement { $s = db()->prepare($sql); $s->execute($p); return $s; }
function all(string $sql, array $p = []): array { return q($sql, $p)->fetchAll(); }
function one(string $sql, array $p = []): ?array { return q($sql, $p)->fetch() ?: null; }
function val(string $sql, array $p = []) { return q($sql, $p)->fetchColumn(); }

function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function redirect(string $to): void { header('Location: ' . $to); exit; }
function flash(?string $msg = null, string $type = 'ok') {
    if ($msg !== null) { $_SESSION['flash'][] = [$type, $msg]; return null; }
    $f = $_SESSION['flash'] ?? []; unset($_SESSION['flash']); return $f;
}
function csrf(): string {
    $_SESSION['csrf'] ??= bin2hex(random_bytes(16));
    return '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';
}
function check_csrf(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !hash_equals($_SESSION['csrf'] ?? '', (string)($_POST['csrf'] ?? ''))) {
        http_response_code(400);
        exit(t('err_csrf'));
    }
}
function post(string $k): string { return is_string($_POST[$k] ?? null) ? trim($_POST[$k]) : ''; }
function get(string $k): string { return is_string($_GET[$k] ?? null) ? trim($_GET[$k]) : ''; }
function clip(string $s, int $n): string { return mb_substr($s, 0, $n); }

/* ---------- NIC / phone protection ---------- */
function enc(string $plain): string {
    $iv = random_bytes(12);
    $c = openssl_encrypt($plain, 'aes-256-gcm', hash('sha256', APP_KEY, true), OPENSSL_RAW_DATA, $iv, $tag);
    return base64_encode($iv . $tag . $c);
}
function dec(string $blob): string {
    $r = base64_decode($blob);
    return (string)openssl_decrypt(substr($r, 28), 'aes-256-gcm', hash('sha256', APP_KEY, true), OPENSSL_RAW_DATA, substr($r, 0, 12), substr($r, 12, 16));
}
function lookup_hash(string $v): string { return hash_hmac('sha256', $v, APP_KEY); }
function mask(string $v): string { return substr($v, 0, 3) . str_repeat('•', max(0, strlen($v) - 6)) . substr($v, -3); }

/* ---------- Public access (no time limit; only objections expire) ---------- */
function current_public(): ?array {
    if (empty($_SESSION['public_id'])) return null;
    return one('SELECT * FROM public_users WHERE id = ?', [$_SESSION['public_id']]);
}
function require_public(): array {
    $u = current_public();
    if ($u) return $u;
    unset($_SESSION['public_id']);
    flash(t('flash_need_div'), 'err');
    redirect('index.php');
}
function new_ref(string $prefix): string { return $prefix . '-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3))); }

/* ---------- Regional auth ---------- */
function require_officer(): array {
    $u = empty($_SESSION['officer_id']) ? null : one('SELECT u.*, b.branch_name FROM regional_users u JOIN regional_branches b ON b.id = u.branch_id WHERE u.id = ? AND u.status = "active"', [$_SESSION['officer_id']]);
    if (!$u) redirect('login.php');
    return $u;
}
function log_activity(?int $officer, string $action, string $desc = ''): void {
    q('INSERT INTO activity_logs (regional_user_id, action, description, created_at) VALUES (?,?,?,?)', [$officer, $action, clip($desc, 500), date('Y-m-d H:i:s')]);
}

/* ---------- Uploads ---------- */
// Returns [storedName, originalName], null when nothing was chosen; throws on a bad file.
function save_upload(string $field, array $allowedExt): ?array {
    $f = $_FILES[$field] ?? null;
    if (!$f || $f['error'] === UPLOAD_ERR_NO_FILE) return null;
    if ($f['error'] !== UPLOAD_ERR_OK || $f['size'] > MAX_UPLOAD_BYTES) throw new RuntimeException(t('u_fail'));
    $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
    $mimes = ['pdf' => ['application/pdf'], 'jpg' => ['image/jpeg'], 'jpeg' => ['image/jpeg'], 'png' => ['image/png'],
        'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip', 'application/octet-stream'],
        'csv' => ['text/plain', 'text/csv', 'application/csv']];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    if (!in_array($ext, $allowedExt, true) || !in_array($mime, $mimes[$ext], true)) throw new RuntimeException(t('u_type', implode(', ', $allowedExt)));
    $name = bin2hex(random_bytes(16)) . '.' . $ext;
    if (!move_uploaded_file($f['tmp_name'], __DIR__ . '/../storage/' . $name)) throw new RuntimeException(t('u_save'));
    return [$name, clip(basename($f['name']), 200)];
}

/* ---------- Layout ---------- */
const LOGO = '<svg class="logo" width="34" height="34" viewBox="0 0 48 48" aria-hidden="true"><path d="M24 2 5 9.500V23c0 11.500 8 19.500 19 23 11-3.500 19-11.500 19-23V9.500z" fill="#dfeee6"/><path d="M24 6 9 12v11c0 9.500 6.500 16.500 15 19.500C32.500 39.500 39 32.500 39 23V12z" fill="#0f6b5c"/><path d="M24 35c-1-9 2-15 10-19-1 9-3 15-10 19z" fill="#5ed08e"/><path d="M24 35c-.5-6-4-10-9-12 0 6 3 10 9 12z" fill="#8fe3b0"/><path d="M24 35V22" stroke="#e9fff2" stroke-width="1.500" stroke-linecap="round"/></svg>';
function ico(string $n, int $sz = 18): string {
    static $d = [
        'pin' => '<path d="M12 21s7-6.2 7-11.5A7 7 0 0 0 5 9.500C5 14.800 12 21 12 21z"/><circle cx="12" cy="9.500" r="2.500"/>',
        'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21c1-4.500 4.500-6.500 8-6.500s7 2 8 6.500"/>',
        'building' => '<path d="M4 21V9l8-5 8 5v12M2 21h20M9 21v-6h6v6M8 11h.01M12 11h.01M16 11h.01"/>',
        'search' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.500-3.500"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'refresh' => '<path d="M20 11a8 8 0 0 0-14.500-3.500M4 5v4h4M4 13a8 8 0 0 0 14.500 3.500M20 19v-4h-4"/>',
        'send' => '<path d="M21 3 10 14M21 3l-7 18-4-7-7-4z"/>',
        'sheet' => '<rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 8h8M8 12h8M8 16h5"/>',
        'upload' => '<path d="M12 16V4M7 9l5-5 5 5M4 20h16"/>',
        'bell' => '<path d="M6 17V11a6 6 0 0 1 12 0v6l2 2H4zM10 21h4"/>',
        'folder' => '<path d="M3 6h6l2 2h10v11H3z"/>',
        'home' => '<path d="m3 11 9-8 9 8M5 10v10h14V10"/>',
        'doc' => '<path d="M6 3h9l4 4v14H6zM14 3v5h5M9 13h7M9 17h7"/>',
        'help' => '<circle cx="12" cy="12" r="9"/><path d="M9.500 9.500a2.500 2.500 0 1 1 3.500 2.300c-.7.400-1 1-1 1.700M12 17h.01"/>',
        'logout' => '<path d="M10 4H5v16h5M15 8l4 4-4 4M19 12H9"/>',
        'check' => '<path d="m5 12 5 5 9-10"/>',
        'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
        'globe' => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c3 3 3 15 0 18M12 3c-3 3-3 15 0 18"/>',
        'lock' => '<rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/>',
        'eye' => '<path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
        'menu' => '<path d="M4 6h16M4 12h16M4 18h16"/>',
        'chev' => '<path d="m6 9 6 6 6-6"/>',
        'chart' => '<path d="M5 20V10M12 20V4M19 20v-7"/>',
        'x' => '<path d="M6 6l12 12M18 6 6 18"/>',
        'info' => '<circle cx="12" cy="12" r="9"/><path d="M12 11v6M12 7.500h.01"/>',
    ];
    return '<svg class="ico" width="' . $sz . '" height="' . $sz . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($d[$n] ?? '') . '</svg>';
}
function page_top(string $title, string $root = '', string $nav = '', string $class = ''): void {
    header('Content-Type: text/html; charset=utf-8');
    echo '<!doctype html><html lang="' . lang() . '"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">'
        . '<meta name="theme-color" content="#073f3a"><link rel="manifest" href="' . $root . 'manifest.webmanifest"><link rel="apple-touch-icon" href="' . $root . 'assets/icon-192.png"><link rel="icon" href="' . $root . 'assets/icon-192.png">'
        . '<title>' . e($title) . ' · LandSecure</title><link rel="stylesheet" href="' . $root . 'assets/style.css"></head><body class="' . $class . '">'
        . '<header><button class="burger" type="button" aria-label="Menu" aria-expanded="false">' . ico('menu', 24) . '</button>'
        . '<a class="brand" href="' . $root . 'index.php">' . LOGO . ' <span>Land<b>Secure</b></span></a><div class="mlang">' . lang_switch() . '</div><nav>' . $nav . lang_switch() . '</nav></header><main>';
    foreach (flash() as [$ty, $m]) echo '<div class="flash ' . $ty . '">' . e($m) . '</div>';
}
function page_end(string $root = ''): void {
    $js = [];
    foreach (['rows_filled', 'js_need_row', 'js_row_req', 'last_visited', 'r_del_none'] as $k) $js[$k === 'r_del_none' ? 'del_none' : $k] = t($k);
    echo '</main><script>window.T=' . json_encode($js, JSON_UNESCAPED_UNICODE) . ';</script><script src="' . $root . 'assets/app.js"></script></body></html>';
}
function badge(string $s, bool $expired = false): string {
    $o = '<span class="badge ' . strtolower(str_replace(' ', '-', $s)) . '">' . e(t('st_' . $s)) . '</span>';
    return $expired ? $o . ' <span class="badge expired">' . e(t('st_Expired')) . '</span>' : $o;
}
