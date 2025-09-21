<?php
require_once 'db_connect.php'; require_login();
$reg_code = $_GET['reg'] ?? '';
$stmt = $pdo->prepare("SELECT reg_code, full_name, slip_path, payment_status, payment_amount FROM registrations WHERE reg_code=? LIMIT 1");
$stmt->execute([$reg_code]);
$r = $stmt->fetch();
include 'header.php';
?>
<div class="max-w-3xl mx-auto bg-white rounded-2xl shadow p-6">
  <div class="flex items-center justify-between mb-3">
    <h2 class="text-xl font-semibold">หลักฐานการชำระเงิน</h2>
    <a href="admin-dashboard.php" class="px-3 py-2 rounded bg-gray-100">กลับแดชบอร์ด</a>
  </div>
  <?php if(!$r || !$r['slip_path']): ?>
    <div class="bg-yellow-50 border-2 border-yellow-300 p-3 rounded">ไม่พบสลิปสำหรับรหัสนี้</div>
  <?php else: ?>
    <div class="mb-3 text-sm text-gray-600">รหัส: <b><?= htmlspecialchars($r['reg_code']) ?></b> • ชื่อ: <b><?= htmlspecialchars($r['full_name']) ?></b> • ยอด: <b class="text-brand">฿<?= number_format($r['payment_amount'],2) ?></b> • สถานะ: <b><?= htmlspecialchars($r['payment_status']) ?></b></div>
    <?php $path = $r['slip_path']; $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION)); ?>
    <?php if (in_array($ext, ['jpg','jpeg','png','gif','webp'])): ?>
      <img src="<?= htmlspecialchars($path) ?>" alt="payment slip" class="w-full rounded-xl border">
    <?php elseif ($ext === 'pdf'): ?>
      <div class="aspect-w-16 aspect-h-9" style="position:relative;padding-top:56.25%">
        <iframe src="<?= htmlspecialchars($path) ?>" style="position:absolute;inset:0;width:100%;height:100%" frameborder="0"></iframe>
      </div>
    <?php else: ?>
      <a href="<?= htmlspecialchars($path) ?>" target="_blank" class="text-brand underline">เปิดไฟล์สลิป</a>
    <?php endif; ?>

    <div class="mt-4 space-x-2">
      <form method="post" action="update_payment.php" style="display:inline">
        <input type="hidden" name="action" value="mark_paid">
        <input type="hidden" name="reg_code" value="<?= htmlspecialchars($r['reg_code']) ?>">
        <button class="px-4 py-2 rounded bg-green-600 text-white">อนุมัติ (ชำระแล้ว)</button>
      </form>
      <form method="post" action="update_payment.php" style="display:inline">
        <input type="hidden" name="action" value="mark_rejected">
        <input type="hidden" name="reg_code" value="<?= htmlspecialchars($r['reg_code']) ?>">
        <button class="px-4 py-2 rounded bg-red-600 text-white">ไม่อนุมัติ</button>
      </form>
      <form method="post" action="update_payment.php" style="display:inline">
        <input type="hidden" name="action" value="mark_verified">
        <input type="hidden" name="reg_code" value="<?= htmlspecialchars($r['reg_code']) ?>">
        <button class="px-4 py-2 rounded bg-gray-200">ยืนยัน</button>
      </form>
    </div>
  <?php endif; ?>
</div>
<?php include 'footer.php'; ?>
