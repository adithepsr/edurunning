<?php require_once 'db_connect.php'; include 'header.php'; ?>

<?php require_login(); if (isset($_GET['download'])) { $from = $_GET['from'] ?? ''; $to = $_GET['to'] ?? ''; $where='1=1'; $params=[]; if($from){$where.=" AND DATE(created_at)>=?";$params[]=$from;} if($to){$where.=" AND DATE(created_at)<=?";$params[]=$to;} $stmt = $pdo->prepare("SELECT created_at, reg_code, full_name, phone, email, distance, category, age_group, shirt_size, payment_amount, payment_status, bib_no, status FROM registrations WHERE $where ORDER BY id"); $stmt->execute($params); header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename=\"registrations.csv\"'); $out = fopen('php://output','w'); fputcsv($out, ['created_at','reg_code','full_name','phone','email','distance','category','age_group','shirt_size','payment_amount','payment_status','bib_no','status']); while($r=$stmt->fetch(PDO::FETCH_NUM)){ fputcsv($out,$r); } fclose($out); exit; } ?>
<div class="bg-white rounded-2xl shadow p-6 max-w-3xl mx-auto">
  <h2 class="text-xl font-semibold mb-4">ส่งออกรายงาน (CSV)</h2>
  <form method="get" class="grid sm:grid-cols-3 gap-3">
    <label>จากวันที่ <input type="date" name="from" class="w-full p-2 border rounded" value="<?= htmlspecialchars($_GET['from']??'') ?>"></label>
    <label>ถึงวันที่ <input type="date" name="to" class="w-full p-2 border rounded" value="<?= htmlspecialchars($_GET['to']??'') ?>"></label>
    <div class="flex items-end"><button class="px-4 py-2 rounded btn-orange text-white" name="download" value="1">ดาวน์โหลด CSV</button></div>
  </form>
  <p class="text-sm text-gray-600 mt-3">* รองรับการตัดยอดตามช่วงวันที่ เช่น ทุกๆ 15 วัน</p>
</div>

<?php include 'footer.php'; ?>