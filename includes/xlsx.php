<?php
// Minimal .xlsx / .csv reader and .xlsx writer (needs only PHP zip + SimpleXML; no Composer).
function sheet_read(string $path, string $ext, int $maxRows = 2000): array {
    $rows = [];
    if ($ext === 'csv') {
        $h = fopen($path, 'r');
        while (($r = fgetcsv($h, 0, ',', '"', '\\')) !== false) {
            if (!$rows && isset($r[0])) $r[0] = preg_replace('/^\xEF\xBB\xBF/', '', $r[0]);
            $rows[] = array_map('trim', array_map('strval', $r));
            if (count($rows) > $maxRows + 1) throw new RuntimeException("Rows $maxRows ට වඩා වැඩියි.");
        }
        fclose($h);
        return $rows;
    }
    $z = new ZipArchive();
    if ($z->open($path) !== true) throw new RuntimeException('වලංගු Excel (.xlsx) file එකක් නොවේ.');
    $load = function (string $name) use ($z) {
        $st = $z->statName($name);
        if (!$st) return null;
        if ($st['size'] > 8 * 1024 * 1024) throw new RuntimeException('Excel file එක විශාල වැඩියි.');
        $x = simplexml_load_string($z->getFromName($name), 'SimpleXMLElement', LIBXML_NONET);
        return $x ?: null;
    };
    $text = function ($node): string {           // plain or rich text
        $t = (string)$node->t;
        foreach ($node->r ?? [] as $run) $t .= (string)$run->t;
        return $t;
    };
    $shared = [];
    if ($ss = $load('xl/sharedStrings.xml')) foreach ($ss->si as $si) $shared[] = $text($si);
    $sheet = $load('xl/worksheets/sheet1.xml');
    if (!$sheet) throw new RuntimeException('Excel file එකේ පළමු sheet එක කියවිය නොහැක.');
    foreach ($sheet->sheetData->row as $row) {
        $line = [];
        $next = 0;
        foreach ($row->c as $c) {
            $col = $next;
            if (preg_match('/^([A-Z]{1,2})\d+$/', (string)$c['r'], $m)) {
                $col = 0;
                foreach (str_split($m[1]) as $ch) $col = $col * 26 + ord($ch) - 64;
                $col--;
            }
            if ($col > 40) continue;
            $type = (string)$c['t'];
            $v = $type === 's' ? ($shared[(int)$c->v] ?? '') : ($type === 'inlineStr' ? $text($c->is) : (string)$c->v);
            $line[$col] = trim($v);
            $next = $col + 1;
        }
        $full = [];
        if ($line) for ($i = 0, $n = max(array_keys($line)); $i <= $n; $i++) $full[] = $line[$i] ?? '';
        $rows[] = $full;
        if (count($rows) > $maxRows + 1) throw new RuntimeException("Rows $maxRows ට වඩා වැඩියි.");
    }
    $z->close();
    return $rows;
}

// Turns rows into [header => value] arrays; checks the required headers exist.
function sheet_assoc(array $rows, array $required): array {
    // Headings are lower-cased; old spellings (villege, longtiude, latutude) map to the corrected names.
    $head = array_map(fn($h) => COL_ALIASES[$k = strtolower(trim($h))] ?? $k, array_shift($rows) ?? []);
    if ($missing = array_diff($required, $head)) throw new RuntimeException(t('x_cols', implode(', ', $missing)));
    $out = [];
    foreach ($rows as $i => $r) {
        if (!array_filter($r, fn($v) => $v !== '')) continue;
        $a = ['_row' => $i + 2];
        foreach ($head as $k => $h) if ($h !== '') $a[$h] = $r[$k] ?? '';
        $out[] = $a;
    }
    return $out;
}

function xlsx_download(string $filename, array $rows): void {
    $x = fn($s) => htmlspecialchars(preg_replace('/[^\x09\x0A\x0D\x20-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', (string)$s), ENT_XML1 | ENT_QUOTES, 'UTF-8');
    $cols = max(array_map('count', $rows));
    $data = '';
    foreach ($rows as $i => $r) {
        $data .= '<row r="' . ($i + 1) . '">';
        foreach (array_values($r) as $j => $v) {
            $ref = ($j >= 26 ? chr(64 + intdiv($j, 26)) : '') . chr(65 + $j % 26) . ($i + 1);
            $data .= '<c r="' . $ref . '" t="inlineStr"' . ($i === 0 ? ' s="1"' : '') . '><is><t xml:space="preserve">' . $x($v) . '</t></is></c>';
        }
        $data .= '</row>';
    }
    $ns = 'http://schemas.openxmlformats.org';
    $files = [
        '[Content_Types].xml' => '<Types xmlns="' . $ns . '/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>',
        '_rels/.rels' => '<Relationships xmlns="' . $ns . '/package/2006/relationships"><Relationship Id="rId1" Type="' . $ns . '/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>',
        'xl/workbook.xml' => '<workbook xmlns="' . $ns . '/spreadsheetml/2006/main" xmlns:r="' . $ns . '/officeDocument/2006/relationships"><sheets><sheet name="Sheet1" sheetId="1" r:id="rId1"/></sheets></workbook>',
        'xl/_rels/workbook.xml.rels' => '<Relationships xmlns="' . $ns . '/package/2006/relationships"><Relationship Id="rId1" Type="' . $ns . '/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="' . $ns . '/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>',
        'xl/styles.xml' => '<styleSheet xmlns="' . $ns . '/spreadsheetml/2006/main"><fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts><fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills><borders count="1"><border/></borders><cellStyleXfs count="1"><xf/></cellStyleXfs><cellXfs count="2"><xf/><xf fontId="1" applyFont="1"/></cellXfs></styleSheet>',
        'xl/worksheets/sheet1.xml' => '<worksheet xmlns="' . $ns . '/spreadsheetml/2006/main"><cols><col min="1" max="' . $cols . '" width="22" customWidth="1"/></cols><sheetData>' . $data . '</sheetData></worksheet>',
    ];
    $tmp = tempnam(sys_get_temp_dir(), 'gg');
    $z = new ZipArchive();
    $z->open($tmp, ZipArchive::OVERWRITE);
    foreach ($files as $n => $c) $z->addFromString($n, '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . $c);
    $z->close();
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Content-Length: ' . filesize($tmp));
    readfile($tmp);
    unlink($tmp);
    exit;
}
