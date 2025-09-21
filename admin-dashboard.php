<?php require_once 'db_connect.php'; include 'header.php'; ?>

<?php require_login(); 
$total = $pdo->query("SELECT COUNT(*) c FROM registrations")->fetch()['c'];
$await = $pdo->query("SELECT COUNT(*) c FROM registrations WHERE payment_status='awaiting_verification'")->fetch()['c'];
$paid = $pdo->query("SELECT COUNT(*) c FROM registrations WHERE payment_status='paid'")->fetch()['c'];
$shirt_received = $pdo->query("SELECT COUNT(*) c FROM registrations WHERE status='shirt_received'")->fetch()['c'];
$rows = $pdo->query("SELECT * FROM registrations ORDER BY id DESC LIMIT 1000")->fetchAll();
?>
<div class="max-w-7xl mx-auto p-4">
  <!-- สถิติภาพรวม -->
  <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4 mb-6">
    <div class="rounded-xl p-6 shadow-lg bg-gradient-to-r from-blue-500 to-blue-600 text-white">
      <div class="text-4xl font-bold"><?= number_format($total) ?></div>
      <div class="text-blue-100">ผู้สมัครทั้งหมด</div>
    </div>
    <div class="rounded-xl p-6 shadow-lg bg-gradient-to-r from-yellow-500 to-yellow-600 text-white">
      <div class="text-4xl font-bold"><?= number_format($await) ?></div>
      <div class="text-yellow-100">รอตรวจสลิป</div>
    </div>
    <div class="rounded-xl p-6 shadow-lg bg-gradient-to-r from-green-500 to-green-600 text-white">
      <div class="text-4xl font-bold"><?= number_format($paid) ?></div>
      <div class="text-green-100">ชำระแล้ว</div>
    </div>
    <div class="rounded-xl p-6 shadow-lg bg-gradient-to-r from-purple-500 to-purple-600 text-white">
      <div class="text-4xl font-bold"><?= number_format($shirt_received) ?></div>
      <div class="text-purple-100">รับเสื้อแล้ว</div>
    </div>
  </div>

  <!-- ฟิลเตอร์และปุ่มควบคุม -->
  <div class="bg-white rounded-xl shadow-lg p-6 mb-6">
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-4">
      <h2 class="text-2xl font-bold text-gray-800">รายการผู้สมัคร</h2>
      <div class="flex flex-wrap gap-2">
        <a class="px-4 py-2 rounded-lg bg-blue-500 text-white hover:bg-blue-600 transition-colors" href="scan.php">
          <i class="fas fa-qrcode mr-2"></i>สแกนรับเสื้อ
        </a>
        <a class="px-4 py-2 rounded-lg bg-pink-500 text-white hover:bg-pink-600 transition-colors" href="pickup_status.php" target="_blank">
          <i class="fas fa-tshirt mr-2"></i>รับเสื้อ 
        </a>
        <a class="px-4 py-2 rounded-lg bg-green-500 text-white hover:bg-green-600 transition-colors" href="export.php">
          <i class="fas fa-file-export mr-2"></i>CSV
        </a>
        <a class="px-4 py-2 rounded-lg bg-green-600 text-white hover:bg-green-700 transition-colors" href="export_xlsx.php">
          <i class="fas fa-file-excel mr-2"></i>XLSX
        </a>
        <a class="px-4 py-2 rounded-lg bg-purple-500 text-white hover:bg-purple-600 transition-colors" href="print_labels.php">
          <i class="fas fa-address-label mr-2"></i>พิมพ์สติ๊กเกอร์
        </a>
        <a class="px-4 py-2 rounded-lg bg-indigo-500 text-white hover:bg-indigo-600 transition-colors" href="report_15d.php">
          <i class="fas fa-chart-bar mr-2"></i>รายงาน 15 วัน
        </a>
        <a class="px-4 py-2 rounded-lg bg-gray-600 text-white hover:bg-gray-700 transition-colors" href="settings.php">
          <i class="fas fa-cog mr-2"></i>ตั้งค่า
        </a>
      </div>
    </div>
    
    <!-- ฟิลเตอร์ -->
    <div class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-4 gap-4 mb-4">
      <select id="statusFilter" class="p-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
        <option value="">สถานะทั้งหมด</option>
        <option value="awaiting_verification">รอตรวจสลิป</option>
        <option value="paid">ชำระแล้ว</option>
        <option value="rejected">ไม่อนุมัติ</option>
      </select>
      <select id="distanceFilter" class="p-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
        <option value="">ระยะทางทั้งหมด</option>
        <option value="FUN">FUN</option>
        <option value="MINI">MINI</option>
      </select>
      <input type="text" id="searchInput" placeholder="ค้นหาชื่อหรือรหัส..." class="p-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
      <button id="clearFilters" class="px-4 py-2 bg-gray-500 text-white rounded-lg hover:bg-gray-600 transition-colors">ล้างฟิลเตอร์</button>
    </div>
  </div>

  <!-- ตารางข้อมูล -->
  <div class="bg-white rounded-xl shadow-lg overflow-hidden">
    <div class="overflow-x-auto">
      <table id="regTable" class="w-full text-sm">
        <thead class="bg-gray-50">
          <tr>
            <th class="px-4 py-3 text-left font-semibold text-gray-700">เวลา</th>
            <th class="px-4 py-3 text-left font-semibold text-gray-700">รหัส</th>
            <th class="px-4 py-3 text-left font-semibold text-gray-700">ชื่อ</th>
            <th class="px-4 py-3 text-left font-semibold text-gray-700">โทร</th>
            <th class="px-4 py-3 text-left font-semibold text-gray-700">ระยะ</th>
            <th class="px-4 py-3 text-left font-semibold text-gray-700">ประเภท</th>
            <th class="px-4 py-3 text-left font-semibold text-gray-700">ค่าสมัคร</th>
            <th class="px-4 py-3 text-left font-semibold text-gray-700">สลิป</th>
            <th class="px-4 py-3 text-left font-semibold text-gray-700">สถานะ</th>
            <th class="px-4 py-3 text-left font-semibold text-gray-700">BIB</th>
            <th class="px-4 py-3 text-left font-semibold text-gray-700">จัดการ</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-200">
          <?php foreach($rows as $r): ?>
          <tr class="hover:bg-gray-50 transition-colors">
            <td class="px-4 py-3 text-gray-600"><?= thai_date($r['created_at']) ?></td>
            <td class="px-4 py-3 font-mono text-blue-600"><?= htmlspecialchars($r['reg_code']) ?></td>
            <td class="px-4 py-3 font-medium"><?= htmlspecialchars($r['full_name']) ?></td>
            <td class="px-4 py-3"><?= htmlspecialchars($r['phone']) ?></td>
            <td class="px-4 py-3">
              <span class="px-2 py-1 rounded-full text-xs font-medium
                <?= $r['distance'] == '5K' ? 'bg-blue-100 text-blue-800' : '' ?>
                <?= $r['distance'] == '10K' ? 'bg-green-100 text-green-800' : '' ?>
                <?= $r['distance'] == '21K' ? 'bg-yellow-100 text-yellow-800' : '' ?>
                <?= $r['distance'] == '42K' ? 'bg-red-100 text-red-800' : '' ?>
              "><?= htmlspecialchars($r['distance']) ?></span>
            </td>
            <td class="px-4 py-3"><?= htmlspecialchars($r['category']) ?></td>
            <td class="px-4 py-3 font-mono">฿<?= number_format($r['payment_amount'],2) ?></td>
            <td class="px-4 py-3">
              <?php if($r['slip_path']): 
                $ext = strtolower(pathinfo($r['slip_path'], PATHINFO_EXTENSION));
                $is_img = in_array($ext, ['jpg','jpeg','png','gif','webp']);
              ?>
                <a class="text-blue-600 hover:text-blue-800 underline" href="slip_view.php?reg=<?= urlencode($r['reg_code']) ?>" target="_blank">
                  <i class="fas fa-eye mr-1"></i>ดู
                </a>
                <?php if($is_img): ?>
                  <div class="mt-1">
                    <img src="<?= htmlspecialchars($r['slip_path']) ?>" alt="" style="height:40px" class="rounded border shadow-sm">
                  </div>
                <?php endif; ?>
              <?php else: ?>
                <span class="text-gray-400">ไม่มี</span>
              <?php endif; ?>
            </td>
            <td class="px-4 py-3">
              <span class="px-2 py-1 rounded-full text-xs font-medium
                <?= $r['payment_status'] == 'paid' ? 'bg-green-100 text-green-800' : '' ?>
                <?= $r['payment_status'] == 'awaiting_verification' ? 'bg-yellow-100 text-yellow-800' : '' ?>
                <?= $r['payment_status'] == 'rejected' ? 'bg-red-100 text-red-800' : '' ?>
              "><?= htmlspecialchars($r['payment_status']) ?></span>
            </td>
            <td class="px-4 py-3">
              <form method="post" action="update_payment.php" class="flex items-center gap-2">
                <input type="hidden" name="action" value="assign_bib">
                <input type="hidden" name="reg_code" value="<?= htmlspecialchars($r['reg_code']) ?>">
                <input name="bib_no" value="<?= htmlspecialchars($r['bib_no'] ?? '') ?>" 
                       class="w-20 p-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent text-center" 
                       placeholder="BIB">
                <button class="px-3 py-2 rounded-lg bg-blue-500 text-white text-sm hover:bg-blue-600 transition-colors">
                  <i class="fas fa-save"></i>
                </button>
              </form>
            </td>
            <td class="px-4 py-3">
              <div class="flex flex-wrap gap-1">
                <form method="post" action="update_payment.php" style="display:inline">
                  <input type="hidden" name="action" value="mark_paid">
                  <input type="hidden" name="reg_code" value="<?= htmlspecialchars($r['reg_code']) ?>">
                  <button class="px-3 py-1 rounded-lg bg-green-500 text-white text-xs hover:bg-green-600 transition-colors">
                    <i class="fas fa-check mr-1"></i>ชำระแล้ว
                  </button>
                </form>
                <form method="post" action="update_payment.php" style="display:inline">
                  <input type="hidden" name="action" value="mark_rejected">
                  <input type="hidden" name="reg_code" value="<?= htmlspecialchars($r['reg_code']) ?>">
                  <button class="px-3 py-1 rounded-lg bg-red-500 text-white text-xs hover:bg-red-600 transition-colors">
                    <i class="fas fa-times mr-1"></i>ไม่อนุมัติ
                  </button>
                </form>
                <form method="post" action="update_payment.php" style="display:inline">
                  <input type="hidden" name="action" value="mark_verified">
                  <input type="hidden" name="reg_code" value="<?= htmlspecialchars($r['reg_code']) ?>">
                  <button class="px-3 py-1 rounded-lg bg-gray-500 text-white text-xs hover:bg-gray-600 transition-colors">
                    <i class="fas fa-check-double mr-1"></i>ยืนยัน
                  </button>
                </form>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<link rel="stylesheet" href="https://cdn.datatables.net/1.10.24/css/jquery.dataTables.min.css">
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.datatables.net/1.10.24/js/jquery.dataTables.min.js"></script>
<script>
$(function(){ 
  var table = $('#regTable').DataTable({ 
    pageLength: 25,
    order: [[0, 'desc']],
    language: {
      "lengthMenu": "แสดง _MENU_ รายการต่อหน้า",
      "zeroRecords": "ไม่พบข้อมูล",
      "info": "แสดงหน้า _PAGE_ จาก _PAGES_",
      "infoEmpty": "ไม่มีข้อมูล",
      "infoFiltered": "(กรองจาก _MAX_ รายการทั้งหมด)",
      "search": "ค้นหา:",
      "paginate": {
        "first": "หน้าแรก",
        "last": "หน้าสุดท้าย",
        "next": "ถัดไป",
        "previous": "ก่อนหน้า"
      }
    }
  });

  // ฟิลเตอร์สถานะ
  $('#statusFilter').on('change', function() {
    var status = $(this).val();
    table.column(8).search(status).draw();
  });

  // ฟิลเตอร์ระยะทาง
  $('#distanceFilter').on('change', function() {
    var distance = $(this).val();
    table.column(4).search(distance).draw();
  });

  // ค้นหาทั่วไป
  $('#searchInput').on('keyup', function() {
    table.search(this.value).draw();
  });

  // ล้างฟิลเตอร์
  $('#clearFilters').on('click', function() {
    $('#statusFilter, #distanceFilter').val('');
    $('#searchInput').val('');
    table.search('').columns().search('').draw();
  });
});
</script>

<?php include 'footer.php'; ?>