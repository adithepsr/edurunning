<?php
require_once 'db_connect.php'; require_login();
$action = $_POST['action'] ?? ''; $reg_code = $_POST['reg_code'] ?? '';
if (!$reg_code) { http_response_code(400); echo "missing reg_code"; exit; }
$stmt = $pdo->prepare("SELECT * FROM registrations WHERE reg_code=?"); $stmt->execute([$reg_code]); $reg=$stmt->fetch();
if (!$reg) { http_response_code(404); echo "not found"; exit; }
switch ($action) {
  case 'mark_paid': $pdo->prepare("UPDATE registrations SET payment_status='paid', updated_at=NOW() WHERE reg_code=?")->execute([$reg_code]); break;
  case 'mark_rejected': $pdo->prepare("UPDATE registrations SET payment_status='rejected', updated_at=NOW() WHERE reg_code=?")->execute([$reg_code]); break;
  case 'mark_verified': $pdo->prepare("UPDATE registrations SET status='verified', updated_at=NOW() WHERE reg_code=?")->execute([$reg_code]); break;
  case 'assign_bib': $bib=trim($_POST['bib_no'] ?? ''); $pdo->prepare("UPDATE registrations SET bib_no=?, updated_at=NOW() WHERE reg_code=?")->execute([$bib,$reg_code]); break;
  case 'shirt_received': $pdo->prepare("UPDATE registrations SET status='shirt_received', updated_at=NOW() WHERE reg_code=?")->execute([$reg_code]); break;
  default: http_response_code(400); echo "unknown action"; exit;
}
if (!empty($_SERVER['HTTP_X_REQUESTED_WITH'])) { header('Content-Type: application/json'); echo json_encode(['ok'=>true]); exit; }
header("Location: admin-dashboard.php"); exit;