<?php
session_start();

define('DB_HOST', 'localhost');
define('DB_NAME', 'edurunning_db');
define('DB_USER', 'root');
define('DB_PASS', '');

try {
  $pdo = new PDO("mysql:host=".DB_HOST.";dbname=".DB_NAME.";charset=utf8mb4", DB_USER, DB_PASS, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
  ]);
} catch (PDOException $e) {
  die("DB connection failed: " . htmlspecialchars($e->getMessage()));
}

if (!function_exists('is_logged_in')) {
  function is_logged_in() { return isset($_SESSION['user']); }
}
if (!function_exists('current_user')) {
  function current_user() { return $_SESSION['user'] ?? null; }
}
if (!function_exists('is_admin')) {
  function is_admin() { return isset($_SESSION['user']) && $_SESSION['user']['role']==='admin'; }
}
if (!function_exists('require_login')) {
  function require_login() { if(!is_logged_in()){ header("Location: login.php"); exit; } }
}
if (!function_exists('require_admin')) {
  function require_admin() { if(!is_admin()){ header("Location: admin-dashboard.php"); exit; } }
}

if (!function_exists('get_setting')) {
  function get_setting($key, $default = null) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT `value` FROM settings WHERE `key`=?");
    $stmt->execute([$key]);
    $row = $stmt->fetch();
    return $row ? $row['value'] : $default;
  }
}
if (!function_exists('set_setting')) {
  function set_setting($key, $value) {
    global $pdo;
    $stmt = $pdo->prepare("INSERT INTO settings(`key`,`value`) VALUES(?,?) ON DUPLICATE KEY UPDATE `value`=VALUES(`value`)");
    $stmt->execute([$key,$value]);
  }
}

if (!function_exists('generate_reg_code')) {
  function generate_reg_code($length = 8) {
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $code = '';
    for ($i=0;$i<$length;$i++) { $code .= $chars[random_int(0, strlen($chars)-1)]; }
    return $code;
  }
}

if (!function_exists('thai_date')) {
  function thai_date($dateStr) {
    if (!$dateStr) return '';
    $ts = strtotime($dateStr);
    $year = (int)date('Y', $ts) + 543;
    return date('d/m/', $ts) . $year;
  }
}

if (!function_exists('be_year_from_date')) {
  function be_year_from_date($dateStr) {
    if (!$dateStr) return null;
    $y = (int)date('Y', strtotime($dateStr));
    return $y + 543;
  }
}
if (!function_exists('age_on_event')) {
  function age_on_event($dob) {
    if (!$dob) return null;
    $event_date = get_setting('event_date', date('Y-m-d'));
    try {
      $d1 = new DateTime($dob);
      $d2 = new DateTime($event_date);
      return $d1->diff($d2)->y;
    } catch (Exception $e) { return null; }
  }
}
if (!function_exists('age_group_from_age')) {
  function age_group_from_age($age) {
    if ($age === null) return 'ไม่ระบุ';
    if ($age <= 19) return '≤19';
    if ($age <= 29) return '20-29';
    if ($age <= 39) return '30-39';
    if ($age <= 49) return '40-49';
    if ($age <= 59) return '50-59';
    return '60+';
  }
}
if (!function_exists('age_group_be_label')) {
  function age_group_be_label($dob) {
    $age = age_on_event($dob);
    if ($age === null) return '';
    $event_date = get_setting('event_date', date('Y-m-d'));
    $event_be = (int)date('Y', strtotime($event_date)) + 543;
    if ($age <= 19) return '≤19 (เกิด ≥ พ.ศ. ' . ($event_be-19) . ')';
    if ($age <= 29) return '20–29 (เกิด พ.ศ. ' . ($event_be-29) . '–' . ($event_be-20) . ')';
    if ($age <= 39) return '30–39 (เกิด พ.ศ. ' . ($event_be-39) . '–' . ($event_be-30) . ')';
    if ($age <= 49) return '40–49 (เกิด พ.ศ. ' . ($event_be-49) . '–' . ($event_be-40) . ')';
    if ($age <= 59) return '50–59 (เกิด พ.ศ. ' . ($event_be-59) . '–' . ($event_be-50) . ')';
    return '60+ (เกิด ≤ พ.ศ. ' . ($event_be-60) . ')';
  }
}

if (!function_exists('money_fmt')) {
  function money_fmt($n) { return number_format((float)$n, 2); }
}

if (!function_exists('uploaded_file_path')) {
  function uploaded_file_path($field, $subdir='uploads/slips') {
      if (!isset($_FILES[$field]) || !is_array($_FILES[$field])) return null;
      if (!isset($_FILES[$field]['error']) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) return null;
      if ($_FILES[$field]['error'] !== UPLOAD_ERR_OK) return null;

      $orig = $_FILES[$field]['name'] ?? '';
      $tmp  = $_FILES[$field]['tmp_name'] ?? '';
      if (!$tmp || !is_uploaded_file($tmp)) return null;

      $ext = strtolower(pathinfo($orig, PATHINFO_EXTENSION));
      $allowed = ['jpg','jpeg','png','gif','webp','pdf'];
      if (!in_array($ext, $allowed)) $ext = 'png';

      $baseDir = __DIR__ . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $subdir);
      if (!is_dir($baseDir)) { @mkdir($baseDir, 0777, true); }

      $basename = 'slip_' . bin2hex(random_bytes(6)) . '.' . $ext;
      $destFs = $baseDir . DIRECTORY_SEPARATOR . $basename;

      if (!@move_uploaded_file($tmp, $destFs)) {
          // Fallback: try copy then unlink
          if (!@copy($tmp, $destFs)) return null;
          @unlink($tmp);
      }

      // Return relative web path
      $rel = rtrim($subdir, '/\\') . '/' . $basename;
      return $rel;
  }
}
?>