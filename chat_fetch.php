<?php
require_once 'db_connect.php';
header('Content-Type: application/json; charset=utf-8');
$limit = intval($_GET['limit'] ?? 50); if($limit<1||$limit>200) $limit = 50;
$rows = $pdo->query("SELECT display_name,message,is_staff,DATE_FORMAT(created_at,'%d/%m/%Y %H:%i') ts FROM chat_messages ORDER BY id DESC LIMIT ".$limit)->fetchAll();
echo json_encode(array_reverse($rows));
