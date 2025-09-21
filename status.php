<?php require_once 'db_connect.php'; include 'header.php'; ?>

<div class="max-w-4xl mx-auto bg-white rounded-2xl shadow-lg p-8 mt-8">
  <h2 class="text-2xl font-bold mb-6 text-gray-800">ตรวจสถานะผู้สมัคร</h2>
  
  <?php 
  $reg = null; 
  $error = null;
  $q = trim($_GET['q'] ?? ''); 
  
  if ($q) { 
    try {
      $stmt = $pdo->prepare("SELECT * FROM registrations WHERE reg_code = ? OR phone = ? LIMIT 1"); 
      $stmt->execute([$q, $q]); 
      $reg = $stmt->fetch(); 
      
      if (!$reg) {
        $error = "ไม่พบข้อมูลผู้สมัคร กรุณาตรวจสอบรหัสผู้สมัครหรือเบอร์โทรศัพท์";
      }
    } catch (Exception $e) {
      $error = "เกิดข้อผิดพลาดในการค้นหาข้อมูล กรุณาลองใหม่อีกครั้ง";
    }
  } 
  ?>
  
  <form method="get" class="flex gap-3 mb-6">
    <input 
      name="q" 
      value="<?= htmlspecialchars($q ?? '') ?>" 
      placeholder="กรอกรหัสผู้สมัครหรือเบอร์โทรศัพท์" 
      class="flex-1 p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-transparent transition-all"
      required
      autocomplete="off"
    >
    <button type="submit" class="px-6 py-3 rounded-lg btn-orange hover:bg-orange-600 transition-colors">
      <i class="fas fa-search mr-2"></i>ค้นหา
    </button>
  </form>

  <?php if ($error): ?>
    <div class="bg-red-50 border-l-4 border-red-400 p-4 rounded-lg mb-6">
      <div class="flex">
        <div class="flex-shrink-0">
          <i class="fas fa-exclamation-triangle text-red-400"></i>
        </div>
        <div class="ml-3">
          <p class="text-red-700"><?= htmlspecialchars($error) ?></p>
        </div>
      </div>
    </div>
  <?php endif; ?>

  <?php if ($reg): ?>
    <div class="bg-green-50 border-l-4 border-green-400 p-4 rounded-lg mb-6">
      <div class="flex">
        <div class="flex-shrink-0">
          <i class="fas fa-check-circle text-green-400"></i>
        </div>
        <div class="ml-3">
          <p class="text-green-700 font-medium">พบข้อมูลผู้สมัคร</p>
        </div>
      </div>
    </div>

    <div class="grid lg:grid-cols-3 gap-6">
      <!-- ข้อมูลผู้สมัคร -->
      <div class="lg:col-span-2">
        <div class="bg-gray-50 rounded-lg p-6">
          <h3 class="text-lg font-semibold mb-4 text-gray-800">ข้อมูลผู้สมัคร</h3>
          <div class="grid sm:grid-cols-2 gap-4">
            <div class="space-y-3">
              <div class="flex justify-between">
                <span class="font-medium text-gray-600">ชื่อ-นามสกุล:</span>
                <span class="text-gray-800"><?= htmlspecialchars($reg['full_name']) ?></span>
              </div>
              <div class="flex justify-between">
                <span class="font-medium text-gray-600">รหัสผู้สมัคร:</span>
                <span class="text-gray-800 font-mono"><?= htmlspecialchars($reg['reg_code']) ?></span>
              </div>
              <div class="flex justify-between">
                <span class="font-medium text-gray-600">ระยะทาง:</span>
                <span class="text-gray-800"><?= htmlspecialchars($reg['distance']) ?></span>
              </div>
              <div class="flex justify-between">
                <span class="font-medium text-gray-600">ประเภท:</span>
                <span class="text-gray-800"><?= htmlspecialchars($reg['category']) ?></span>
              </div>
            </div>
            <div class="space-y-3">
              <div class="flex justify-between">
                <span class="font-medium text-gray-600">กลุ่มอายุ:</span>
                <span class="text-gray-800">
                  <?= htmlspecialchars($reg['age_group']) ?>
                  <?php if ($reg['age_group_be']): ?>
                    <span class="text-xs text-gray-500">(<?= htmlspecialchars($reg['age_group_be']) ?>)</span>
                  <?php endif; ?>
                </span>
              </div>
              <div class="flex justify-between">
                <span class="font-medium text-gray-600">ไซต์เสื้อ:</span>
                <span class="text-gray-800">
                  <?= htmlspecialchars($reg['shirt_size']) ?> 
                  (อก <?= (int)$reg['shirt_chest'] ?>" ยาว <?= (int)$reg['shirt_length'] ?>")
                </span>
              </div>
              <div class="flex justify-between">
                <span class="font-medium text-gray-600">ค่าสมัคร:</span>
                <span class="text-gray-800 font-semibold">฿<?= number_format($reg['payment_amount'], 2) ?></span>
              </div>
            </div>
          </div>
        </div>

        <!-- สถานะการชำระเงินและจัดส่ง -->
        <div class="grid sm:grid-cols-2 gap-4 mt-4">
          <div class="bg-blue-50 rounded-lg p-4">
            <h4 class="font-semibold text-blue-800 mb-2">สถานะการชำระเงิน</h4>
            <div class="flex items-center">
              <?php if ($reg['payment_status'] === 'ชำระแล้ว' || $reg['payment_status'] === 'paid'): ?>
                <i class="fas fa-check-circle text-green-500 mr-2"></i>
                <span class="text-green-700 font-medium">ชำระแล้ว</span>
              <?php else: ?>
                <i class="fas fa-clock text-yellow-500 mr-2"></i>
                <span class="text-yellow-700 font-medium"><?= htmlspecialchars($reg['payment_status']) ?></span>
              <?php endif; ?>
            </div>
            <?php if ($reg['slip_path']): ?>
              <a class="inline-block mt-2 text-blue-600 hover:text-blue-800 underline text-sm" target="_blank" href="<?= htmlspecialchars($reg['slip_path']) ?>">
                <i class="fas fa-file-image mr-1"></i>ดูสลิปการโอนเงิน
              </a>
            <?php endif; ?>
          </div>

          <div class="bg-purple-50 rounded-lg p-4">
            <h4 class="font-semibold text-purple-800 mb-2">สถานะการจัดส่ง</h4>
            <div class="flex items-center">
              <?php if ($reg['status'] === 'จัดส่งแล้ว' || $reg['status'] === 'verified'): ?>
                <i class="fas fa-shipping-fast text-green-500 mr-2"></i>
                <span class="text-green-700 font-medium">จัดส่งแล้ว</span>
              <?php elseif ($reg['status'] === 'รอจัดส่ง'): ?>
                <i class="fas fa-box text-blue-500 mr-2"></i>
                <span class="text-blue-700 font-medium"><?= htmlspecialchars($reg['status']) ?></span>
              <?php else: ?>
                <i class="fas fa-clock text-yellow-500 mr-2"></i>
                <span class="text-yellow-700 font-medium"><?= htmlspecialchars($reg['status']) ?></span>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>

      <!-- QR Code และปุ่มพิมพ์ -->
      <div class="flex flex-col items-center">
        <div class="bg-white border-2 border-gray-200 rounded-lg p-4 mb-4">
          <div id="qrcode" class="flex justify-center"></div>
        </div>
        
        <div class="text-center mb-4">
          <p class="text-sm text-gray-600 mb-2">QR Code สำหรับยืนยันการรับเสื้อ</p>
          <p class="text-xs text-gray-500 font-mono"><?= htmlspecialchars($reg['reg_code']) ?></p>
        </div>

        <div class="space-y-2 w-full">
          <button onclick="window.print()" class="w-full px-4 py-3 rounded-lg bg-gray-600 text-white hover:bg-gray-700 transition-colors">
            <i class="fas fa-print mr-2"></i>พิมพ์ข้อมูล
          </button>
          <button onclick="downloadQR()" class="w-full px-4 py-3 rounded-lg bg-green-600 text-white hover:bg-green-700 transition-colors">
            <i class="fas fa-download mr-2"></i>ดาวน์โหลด QR
          </button>
        </div>
      </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <script>
      // สร้าง QR Code
      new QRCode(document.getElementById("qrcode"), { 
        text: "<?= htmlspecialchars($reg['reg_code']) ?>", 
        width: 200, 
        height: 200,
        colorDark: "#000000",
        colorLight: "#ffffff",
        correctLevel: QRCode.CorrectLevel.H
      });

      // ฟังก์ชันดาวน์โหลด QR Code
      function downloadQR() {
        const canvas = document.querySelector('#qrcode canvas');
        if (canvas) {
          const link = document.createElement('a');
          link.download = 'qrcode-<?= htmlspecialchars($reg['reg_code']) ?>.png';
          link.href = canvas.toDataURL();
          link.click();
        }
      }
    </script>

  <?php elseif (empty($q)): ?>
    <div class="text-center py-12">
      <div class="text-gray-400 mb-4">
        <i class="fas fa-search text-6xl"></i>
      </div>
      <h3 class="text-xl font-medium text-gray-600 mb-2">ตรวจสอบสถานะผู้สมัคร</h3>
      <p class="text-gray-500">กรอกรหัสผู้สมัครหรือเบอร์โทรศัพท์ เพื่อค้นหาและแสดง QR Code สำหรับยืนยันการรับเสื้อ</p>
    </div>
  <?php endif; ?>
</div>

<style>
@media print {
  .btn-orange, button { display: none !important; }
  .max-w-4xl { max-width: none !important; }
  .shadow-lg { box-shadow: none !important; }
}
</style>

<?php include 'footer.php'; ?>