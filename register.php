<?php
require_once 'db_connect.php';
$reg_enabled = get_setting('registration_enabled','1') === '1';
$fees = [
  'FUN' => [ 'student'=>(float)get_setting('fee_fun_student',200), 'general'=>(float)get_setting('fee_fun_general',300), 'vip'=>(float)get_setting('fee_fun_vip',500) ],
  'MINI'=> [ 'student'=>(float)get_setting('fee_mini_student',250), 'general'=>(float)get_setting('fee_mini_general',350), 'vip'=>(float)get_setting('fee_mini_vip',600) ],
];
$delivery_fee = (float)get_setting('delivery_fee',60);
$bank = [
  'bank_name' => get_setting('bank_name',''),
  'bank_account' => get_setting('bank_account',''),
  'bank_account_name' => get_setting('bank_account_name',''),
  'promptpay_id' => get_setting('promptpay_id','')
];
$errors = []; $success=false; $newReg=null;
if ($_SERVER['REQUEST_METHOD']==='POST') {
  $full_name = trim($_POST['full_name'] ?? '');
  $phone = trim($_POST['phone'] ?? '');
  $email = trim($_POST['email'] ?? '');
  $gender = $_POST['gender'] ?? 'O';
  $dob = $_POST['dob'] ?? null;
  $blood = trim($_POST['blood'] ?? '');
  $address = trim($_POST['address'] ?? '');
  $postcode = trim($_POST['postcode'] ?? '');
  $distance = $_POST['distance'] ?? 'FUN';
  $category = $_POST['category'] ?? 'general';
  $receive_method = $_POST['receive_method'] ?? 'pickup';
  $shirt_size = $_POST['shirt_size'] ?? 'L';
  $shirt_chest = (int)($_POST['shirt_chest'] ?? 0);
  $shirt_length = (int)($_POST['shirt_length'] ?? 0);

  if (!$reg_enabled) $errors[]='ขณะนี้ปิดรับสมัคร';
  if (!$full_name) $errors[]='กรุณากรอกชื่อ-สกุล';
  if (!$phone) $errors[]='กรุณากรอกเบอร์โทร';
  if (!$email) $errors[]='กรุณากรอกอีเมล';
  if ($receive_method==='delivery' && (!$address || !$postcode)) $errors[]='กรุณากรอกที่อยู่และรหัสไปรษณีย์สำหรับจัดส่ง';

  $amount = ($fees[$distance][$category] ?? 0); if($receive_method==='delivery') $amount += $delivery_fee;
  $reg_code = generate_reg_code();
  $attempts = 0; while($attempts<5){ $stmt=$pdo->prepare("SELECT id FROM registrations WHERE reg_code=? LIMIT 1"); $stmt->execute([$reg_code]); if(!$stmt->fetch()) break; $reg_code=generate_reg_code(); $attempts++; }

  $slip_path = uploaded_file_path('slip_file');
  $payment_status = $slip_path ? 'awaiting_verification' : 'unpaid';

  if (!$errors) {
    $ageVal = age_on_event($dob);
    $ageGroup = age_group_from_age($ageVal);
    $birthYearBE = be_year_from_date($dob);
    $ageGroupBE = age_group_be_label($dob);
    $stmt = $pdo->prepare("INSERT INTO registrations 
      (reg_code, full_name, phone, email, gender, dob, age, age_group, birth_year_be, age_group_be, blood, address, postcode, distance, category, receive_method, shirt_size, shirt_chest, shirt_length, payment_amount, payment_status, slip_path, status) 
      VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
    $stmt->execute([$reg_code, $full_name, $phone, $email, $gender, $dob, $ageVal, $ageGroup, $birthYearBE, $ageGroupBE, $blood, $address, $postcode, $distance, $category, $receive_method, $shirt_size, $shirt_chest, $shirt_length, $amount, $payment_status, $slip_path, 'registered']);
    $success = true; $stmt=$pdo->prepare("SELECT * FROM registrations WHERE reg_code=?"); $stmt->execute([$reg_code]); $newReg=$stmt->fetch();
  }
}
include 'header.php';
?>
<!-- SweetAlert2 CSS -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
<!-- SweetAlert2 JS -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<div class="max-w-7xl mx-auto p-4">
  <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 bg-white rounded-2xl shadow p-6">
      <h2 class="text-xl font-semibold mb-3">สมัครเข้าร่วมงานวิ่ง</h2>
      <?php if ($errors): ?><div class="bg-red-50 border border-red-300 text-red-800 p-3 rounded mb-4"><?php foreach($errors as $e) echo "<div>• ".htmlspecialchars($e)."</div>"; ?></div><?php endif; ?>

      <?php if ($success && $newReg): ?>
        <div class="bg-green-50 border-2 border-green-300 p-4 rounded-xl">
          <h3 class="text-lg font-semibold text-green-800">สมัครสำเร็จ!</h3>
          <p class="text-gray-700 mt-2">รหัสผู้สมัครของคุณ: <b><?= htmlspecialchars($newReg['reg_code']) ?></b></p>
          <div class="mt-3 grid sm:grid-cols-2 gap-4">
            <div class="flex flex-col items-center">
              <div id="qrcode"></div>
              <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
              <script>new QRCode(document.getElementById("qrcode"),{text:"<?= htmlspecialchars($newReg['reg_code']) ?>",width:160,height:160});</script>
              <p class="text-sm text-gray-600 mt-2">แสดง QR นี้ที่จุดรับเสื้อ</p>
            </div>
            <div class="text-sm text-gray-700">
              <div>ยอดชำระ: <b class="text-brand">฿<?= number_format($newReg['payment_amount'],2) ?></b></div>
              <?php if ($bank['bank_name'] || $bank['promptpay_id']): ?>
                <div class="mt-2 border rounded p-2">
                  <div><b>โอนเข้าบัญชี:</b> <?= htmlspecialchars($bank['bank_name'].' '.$bank['bank_account']) ?></div>
                  <div><b>ชื่อบัญชี:</b> <?= htmlspecialchars($bank['bank_account_name']) ?></div>
                  <div><b>PromptPay:</b> <?= htmlspecialchars($bank['promptpay_id']) ?></div>
                </div>
              <?php endif; ?>
              <div class="mt-2">สถานะชำระเงิน: <b><?= htmlspecialchars($newReg['payment_status']) ?></b></div>
              <div class="mt-1">ตรวจสถานะได้ที่ <a class="text-brand underline" href="status.php">หน้าตรวจสถานะ</a></div>
            </div>
          </div>
        </div>
      <?php else: ?>
        <?php if(!$reg_enabled): ?>
          <div class="bg-yellow-50 border-2 border-yellow-300 p-3 rounded mb-4">ขณะนี้ปิดรับสมัคร</div>
        <?php endif; ?>
        <form method="post" enctype="multipart/form-data" id="regForm">
          <div class="grid sm:grid-cols-2 gap-4">
            <label>ชื่อ-นามสกุล <input name="full_name" class="w-full p-2 border rounded" required></label>
            <label>เบอร์โทร <input name="phone" class="w-full p-2 border rounded" required></label>
            <label>อีเมล <input type="email" name="email" class="w-full p-2 border rounded" required></label>
            <label>เพศ
              <select name="gender" class="w-full p-2 border rounded"><option value="M">ชาย</option><option value="F">หญิง</option><option value="O">อื่นๆ</option></select>
            </label>
            <label>วันเกิด (ค.ศ.) <input type="date" name="dob" class="w-full p-2 border rounded" required></label>
            <label>กรุ๊ปเลือด <input name="blood" class="w-full p-2 border rounded" placeholder="A/B/AB/O"></label>

            <label>ระยะทาง
              <select name="distance" id="distance" class="w-full p-2 border rounded">
                <option value="FUN">FUN RUN 5.4 กม.</option>
                <option value="MINI">MINI 11.6 กม.</option>
              </select>
            </label>
            <label>ประเภทผู้สมัคร
              <select name="category" id="category" class="w-full p-2 border rounded">
                <option value="student">นิสิต-นักศึกษา</option>
                <option value="general">บุคคลทั่วไป</option>
                <option value="vip">VIP</option>
              </select>
            </label>
            <label>วิธีรับของ
              <select name="receive_method" id="receive_method" class="w-full p-2 border rounded">
                <option value="pickup">รับด้วยตนเอง</option>
                <option value="delivery">จัดส่งพัสดุ</option>
              </select>
            </label>
          </div>

          <div class="grid sm:grid-cols-3 gap-4 mt-2" id="shipFields" style="display:none">
            <label>ที่อยู่จัดส่ง <input name="address" class="w-full p-2 border rounded"></label>
            <label>รหัสไปรษณีย์ <input name="postcode" class="w-full p-2 border rounded"></label>
            <div class="p-2 bg-yellow-50 border border-yellow-300 rounded">ค่าจัดส่ง: <b>฿<span id="deliveryFee"><?= number_format((float)$delivery_fee,2) ?></span></b></div>
          </div>

          <div class="mt-5">
            <h3 class="font-semibold mb-2">เลือกไซต์เสื้อ</h3>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
              <?php $sizes=[['S',38,26],['M',40,27],['L',42,28],['XL',44,29],['2XL',46,30],['3XL',48,31],['4XL',50,32],['5XL',52,33]]; foreach($sizes as $i=>$s){ list($sz,$ch,$ln)=$s; ?>
                <label class="border rounded-xl p-3 flex flex-col items-center cursor-pointer hover:shadow">
                  <input type="radio" name="shirt_size" value="<?= $sz ?>" <?= $i===2?'checked':'' ?>>
                  <div class="font-semibold mt-1"><?= $sz ?></div>
                  <div class="text-xs text-gray-600">อก <?= $ch ?>" / ยาว <?= $ln ?>"</div>
                  <input type="hidden" name="shirt_chest" value="<?= $ch ?>"><input type="hidden" name="shirt_length" value="<?= $ln ?>">
                </label>
              <?php } ?>
            </div>
          </div>

          <div class="mt-5">
            <h3 class="font-semibold mb-2">อัปโหลดสลิปโอนเงิน (ภาพหรือ PDF)</h3>
            <input type="file" name="slip_file" accept=".jpg,.jpeg,.png,.gif,.webp,.pdf" class="w-full p-2 border rounded">
            <p class="text-sm text-gray-600 mt-1">* ไม่บังคับ แต่ถ้าอัปโหลด สถานะจะรอการตรวจสอบ</p>
          </div>

          <div class="mt-6 p-4 bg-gray-50 border rounded-xl">
            <div class="flex items-center justify-between">
              <div class="text-lg">ค่าสมัครโดยประมาณ</div>
              <div class="text-2xl font-bold text-brand">฿<span id="amountPreview">0.00</span></div>
            </div>
            <div class="text-sm text-gray-600 mt-1">ระบบจะคำนวณตามระยะทาง/ประเภท/วิธีรับของ</div>
          </div>

          <button type="submit" class="mt-4 inline-flex items-center px-4 py-2 rounded-lg btn-orange"><i class="fas fa-paper-plane mr-2"></i>ส่งใบสมัคร</button>
        </form>
      <?php endif; ?>
    </div>

    <aside class="bg-white rounded-2xl shadow p-6">
      <h3 class="font-semibold mb-2">อัตราค่าสมัคร</h3>
      <ul class="space-y-2 text-gray-700">
        <li>FUN RUN นักศึกษา: ฿<?= number_format($fees['FUN']['student'],2) ?></li>
        <li>FUN RUN บุคคลทั่วไป: ฿<?= number_format($fees['FUN']['general'],2) ?></li>
        <li>FUN RUN VIP: ฿<?= number_format($fees['FUN']['vip'],2) ?></li>
        <li class="mt-2">MINI นักศึกษา: ฿<?= number_format($fees['MINI']['student'],2) ?></li>
        <li>MINI บุคคลทั่วไป: ฿<?= number_format($fees['MINI']['general'],2) ?></li>
        <li>MINI VIP: ฿<?= number_format($fees['MINI']['vip'],2) ?></li>
        <li class="mt-2">ค่าจัดส่ง (ถ้ามี): ฿<?= number_format($delivery_fee,2) ?></li>
      </ul>
      <?php if ($bank['bank_name'] || $bank['promptpay_id']): ?>
      <div class="mt-4 border-t pt-4 text-sm">
        <div class="font-semibold">ช่องทางชำระเงิน</div>
        <div>ธนาคาร: <?= htmlspecialchars($bank['bank_name']) ?> (<?= htmlspecialchars($bank['bank_account']) ?>)</div>
        <div>ชื่อบัญชี: <?= htmlspecialchars($bank['bank_account_name']) ?></div>
        <div>PromptPay: <?= htmlspecialchars($bank['promptpay_id']) ?></div>
      </div>
      <?php endif; ?>
    </aside>
  </div>
</div>

<script>
const fees = <?php echo json_encode($fees); ?>;
const deliveryFee = <?= json_encode($delivery_fee) ?>;

function calcAmount(){
  const d = document.getElementById('distance').value;
  const c = document.getElementById('category').value;
  const rm = document.getElementById('receive_method').value;
  let amt = (fees[d] && fees[d][c]) ? Number(fees[d][c]) : 0;
  if (rm==='delivery') amt += Number(deliveryFee||0);
  document.getElementById('amountPreview').textContent = new Intl.NumberFormat('th-TH',{minimumFractionDigits:2,maximumFractionDigits:2}).format(amt);
}

function toggleShip(){
  document.getElementById('shipFields').style.display = (document.getElementById('receive_method').value==='delivery')?'grid':'none';
  calcAmount();
}

// SweetAlert2 for form submission
document.getElementById('regForm').addEventListener('submit', function(e) {
  e.preventDefault();
  
  // Show loading state
  Swal.fire({
    title: 'กำลังส่งใบสมัคร...',
    text: 'กรุณารอสักครู่',
    allowOutsideClick: false,
    allowEscapeKey: false,
    showConfirmButton: false,
    didOpen: () => {
      Swal.showLoading();
    }
  });
  
  // Submit the form
  this.submit();
});

// Show success message with SweetAlert2 if registration was successful
<?php if ($success && $newReg): ?>
Swal.fire({
  icon: 'success',
  title: 'สมัครสำเร็จ!',
  html: `
    <div class="text-left">
      <p class="mb-2">รหัสผู้สมัคร: <strong><?= htmlspecialchars($newReg['reg_code']) ?></strong></p>
      <p class="mb-2">ยอดชำระ: <strong class="text-green-600">฿<?= number_format($newReg['payment_amount'],2) ?></strong></p>
      <p class="mb-2">สถานะ: <strong><?= htmlspecialchars($newReg['payment_status']) ?></strong></p>
      <p class="text-sm text-gray-600">ตรวจสถานะได้ที่หน้าตรวจสถานะ</p>
    </div>
  `,
  confirmButtonText: 'ตกลง',
  confirmButtonColor: '#3085d6'
});
<?php endif; ?>

// Show error messages with SweetAlert2 if there are errors
<?php if ($errors): ?>
Swal.fire({
  icon: 'error',
  title: 'เกิดข้อผิดพลาด',
  html: `<?php foreach($errors as $e) echo "<div class='text-left'>• ".htmlspecialchars($e)."</div>"; ?>`,
  confirmButtonText: 'ตกลง',
  confirmButtonColor: '#d33'
});
<?php endif; ?>

document.getElementById('distance').addEventListener('change', calcAmount);
document.getElementById('category').addEventListener('change', calcAmount);
document.getElementById('receive_method').addEventListener('change', toggleShip);
setTimeout(()=>{ calcAmount(); toggleShip(); }, 50);
</script>
<?php include 'footer.php'; ?>
