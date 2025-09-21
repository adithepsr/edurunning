<?php
require_once 'db_connect.php';
header('Content-Type: application/json; charset=utf-8');
$data = json_decode(file_get_contents('php://input'), true);
$msg = trim($data['message'] ?? '');
$name = trim($data['name'] ?? '');
if (!$msg) { http_response_code(400); echo json_encode(['ok'=>false,'error'=>'empty']); exit; }
$user = current_user(); $uid = $user['id'] ?? null; $is_staff = is_logged_in() ? 1 : 0;
$display = $user['name'] ?? ($name ?: 'ผู้ใช้ทั่วไป');
$stmt = $pdo->prepare("INSERT INTO chat_messages(user_id,display_name,message,is_staff) VALUES(?,?,?,?)");
$stmt->execute([$uid,$display,$msg,$is_staff]);
echo json_encode(['ok'=>true]);
