<?php
/**
 * Dynamic export for registrations table.
 * - Auto-detect columns (no hard-coded names).
 * - Optional date filter: ?from=YYYY-MM-DD&to=YYYY-MM-DD
 * - XLSX (ZipArchive) or CSV fallback if ZipArchive unavailable.
 */
require_once 'db_connect.php';
if (function_exists('require_login')) { require_login('staff'); }

// ---- read query filters ----
$from = isset($_GET['from']) ? trim($_GET['from']) : '';
$to   = isset($_GET['to'])   ? trim($_GET['to'])   : '';

// ---- discover columns from DB ----
$cols = [];
$colStmt = $pdo->query("SHOW COLUMNS FROM registrations");
while ($c = $colStmt->fetch(PDO::FETCH_ASSOC)) {
  // Field, Type, Null, Key, Default, Extra
  $cols[] = $c['Field'];
}
if (empty($cols)) {
  header('Content-Type: text/plain; charset=utf-8');
  http_response_code(500);
  echo "ไม่พบคอลัมน์ในตาราง registrations";
  exit;
}

// pick a usable date column for filtering
$candidates = ['created_at','created_on','created','reg_date','registered_at','submit_at','submitted_at','createdAt','createdDate'];
$dateCol = '';
foreach ($candidates as $cand) {
  if (in_array($cand, $cols, true)) { $dateCol = $cand; break; }
}

// ---- build SQL ----
$where = '1=1';
$params = [];
if ($dateCol) {
  if ($from !== '') { $where .= " AND DATE(`$dateCol`) >= ?"; $params[] = $from; }
  if ($to   !== '') { $where .= " AND DATE(`$dateCol`) <= ?"; $params[] = $to;  }
} // if no date column, ignore filters gracefully

$sql = "SELECT * FROM registrations WHERE $where ORDER BY id";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);

// ---- build rows (header + data) ----
$rows = [];
$rows[] = $cols;
while ($r = $stmt->fetch(PDO::FETCH_ASSOC)) {
  $row = [];
  foreach ($cols as $c) {
    $row[] = array_key_exists($c, $r) ? $r[$c] : '';
  }
  $rows[] = $row;
}

// ---- CSV fallback when ZipArchive not available ----
if (!class_exists('ZipArchive')) {
  header('Content-Type: text/csv; charset=UTF-8');
  $fname = 'registrations'.($from||$to ? "_{$from}_{$to}" : '').'.csv';
  header('Content-Disposition: attachment; filename="'.$fname.'"');
  // UTF-8 BOM for Excel
  echo "\xEF\xBB\xBF";
  $out = fopen('php://output', 'w');
  foreach ($rows as $row) {
    fputcsv($out, $row);
  }
  fclose($out);
  exit;
}

// ---- XLSX builder ----
function xlsx_col_name($index) {
  $name = '';
  while ($index > 0) {
    $index--;
    $name = chr(65 + ($index % 26)) . $name;
    $index = intdiv($index, 26);
  }
  return $name;
}

/**
 * Build minimal XLSX (no external libs).
 * @param array $rows 2D array (first row header)
 * @param string $sheetName
 * @param array $textColsIdx 1-based indexes for text-forced cells
 * @return string binary xlsx
 */
function xlsx_build(array $rows, $sheetName='Sheet1', array $textColsIdx=[]) {
  $xmlHeader = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
  $ts = gmdate('Y-m-d\TH:i:s\Z');

  $content_types = $xmlHeader . <<<XML
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
  <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
  <Default Extension="xml" ContentType="application/xml"/>
  <Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>
  <Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>
  <Override PartName="/docProps/app.xml" ContentType="application/vnd.openxmlformats-officedocument.extended-properties+xml"/>
  <Override PartName="/docProps/core.xml" ContentType="application/vnd.openxmlformats-package.core-properties+xml"/>
</Types>
XML;

  $rels = $xmlHeader . <<<XML
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>
</Relationships>
XML;

  $app = $xmlHeader . <<<XML
<Properties xmlns="http://schemas.openxmlformats.org/officeDocument/2006/extended-properties" xmlns:vt="http://schemas.openxmlformats.org/officeDocument/docPropsVTypes">
  <Application>EDU RUNNING 2025</Application>
</Properties>
XML;

  $core = $xmlHeader . <<<XML
<cp:coreProperties xmlns:cp="http://schemas.openxmlformats.org/package/2006/metadata/core-properties"
  xmlns:dc="http://purl.org/dc/elements/1.1/"
  xmlns:dcterms="http://purl.org/dc/terms/"
  xmlns:dcmitype="http://purl.org/dc/dcmitype/"
  xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance">
  <dc:creator>EDU RUNNING 2025</dc:creator>
  <cp:lastModifiedBy>EDU RUNNING 2025</cp:lastModifiedBy>
  <dcterms:created xsi:type="dcterms:W3CDTF">{$ts}</dcterms:created>
  <dcterms:modified xsi:type="dcterms:W3CDTF">{$ts}</dcterms:modified>
</cp:coreProperties>
XML;

  $wb_rels = $xmlHeader . <<<XML
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>
</Relationships>
XML;

  $safeSheet = htmlspecialchars($sheetName, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
  $workbook = $xmlHeader . <<<XML
<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"
  xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
  <sheets>
    <sheet name="{$safeSheet}" sheetId="1" r:id="rId1"/>
  </sheets>
</workbook>
XML;

  $rows_xml = '';
  $rIdx = 1;
  foreach ($rows as $row) {
    $cells = '';
    $cIdx = 1;
    $isHeader = ($rIdx === 1);
    foreach ($row as $v) {
      $col = xlsx_col_name($cIdx);
      $v = (string)$v;
      $vEsc = htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
      if ($isHeader || in_array($cIdx, $textColsIdx, true) || !is_numeric($v)) {
        $cells .= '<c r="'.$col.$rIdx.'" t="inlineStr"><is><t>'.$vEsc.'</t></is></c>';
      } else {
        $cells .= '<c r="'.$col.$rIdx.'"><v>'.$vEsc.'</v></c>';
      }
      $cIdx++;
    }
    $rows_xml .= '<row r="'.$rIdx.'">'.$cells.'</row>';
    $rIdx++;
  }

  $sheet = $xmlHeader . <<<XML
<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"
  xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
  <sheetData>{$rows_xml}</sheetData>
</worksheet>
XML;

  $tmp = tempnam(sys_get_temp_dir(), 'xlsx');
  $zip = new ZipArchive();
  $zip->open($tmp, ZipArchive::OVERWRITE);
  $zip->addFromString('[Content_Types].xml', $content_types);
  $zip->addFromString('_rels/.rels', $rels);
  $zip->addFromString('docProps/app.xml', $app);
  $zip->addFromString('docProps/core.xml', $core);
  $zip->addFromString('xl/_rels/workbook.xml.rels', $wb_rels);
  $zip->addFromString('xl/workbook.xml', $workbook);
  $zip->addFromString('xl/worksheets/sheet1.xml', $sheet);
  $zip->close();

  $data = file_get_contents($tmp);
  @unlink($tmp);
  return $data;
}

// ---- Decide which columns should be forced as text in Excel ----
$textNamePattern = '/(code|phone|tel|mobile|postcode|zip|citizen|id|tracking|ref|runner|bib|qrcode)/i';
$textIdx = [];
foreach ($cols as $i => $name) {
  if (preg_match($textNamePattern, $name)) {
    $textIdx[] = $i + 1; // 1-based index
  }
}

// ---- Output file ----
$fnameBase = 'registrations';
if ($from || $to) { $fnameBase .= "_{$from}_{$to}"; }
$data = xlsx_build($rows, 'Registrations', $textIdx);

header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="'.$fnameBase.'.xlsx"');
header('Content-Length: '.strlen($data));
echo $data;
exit;
