<?php 
require_once 'db_connect.php'; 
include 'header.php'; 

require_login(); 
require_admin(); 

$msg = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate and sanitize input data
    $settings = [
        'registration_enabled' => in_array($_POST['registration_enabled'] ?? '', ['0', '1']) ? $_POST['registration_enabled'] : '1',
        'registration_start_at' => $_POST['registration_start_at'] ?? '',
        'registration_end_at' => $_POST['registration_end_at'] ?? '',
        'event_date' => $_POST['event_date'] ?? date('Y-m-d'),
        'fee_fun_student' => filter_var($_POST['fee_fun_student'] ?? 200, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]) ?: 200,
        'fee_fun_general' => filter_var($_POST['fee_fun_general'] ?? 300, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]) ?: 300,
        'fee_fun_vip' => filter_var($_POST['fee_fun_vip'] ?? 500, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]) ?: 500,
        'fee_mini_student' => filter_var($_POST['fee_mini_student'] ?? 250, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]) ?: 250,
        'fee_mini_general' => filter_var($_POST['fee_mini_general'] ?? 350, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]) ?: 350,
        'fee_mini_vip' => filter_var($_POST['fee_mini_vip'] ?? 600, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]) ?: 600,
        'delivery_fee' => filter_var($_POST['delivery_fee'] ?? 60, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]) ?: 60,
        'bank_name' => trim($_POST['bank_name'] ?? ''),
        'bank_account' => trim($_POST['bank_account'] ?? ''),
        'bank_account_name' => trim($_POST['bank_account_name'] ?? ''),
        'promptpay_id' => trim($_POST['promptpay_id'] ?? '')
    ];
    
    // Validate date ranges
    if ($settings['registration_start_at'] && $settings['registration_end_at']) {
        if (strtotime($settings['registration_start_at']) > strtotime($settings['registration_end_at'])) {
            $error = 'วันที่เริ่มต้นต้องไม่เกินวันที่สิ้นสุด';
        }
    }
    
    if (!$error) {
        foreach ($settings as $key => $value) {
            set_setting($key, $value);
        }
        $msg = 'บันทึกการตั้งค่าเรียบร้อย';
    }
}
?>

<div class="max-w-4xl mx-auto bg-white rounded-2xl shadow-lg p-8">
  <div class="flex items-center justify-between mb-6">
    <h2 class="text-2xl font-bold text-gray-800">ตั้งค่าระบบ</h2>
    <div class="text-sm text-gray-500">
      <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
        <svg class="w-4 h-4 mr-1" fill="currentColor" viewBox="0 0 20 20">
          <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"></path>
        </svg>
        การตั้งค่า
      </span>
    </div>
  </div>

  <?php if ($msg): ?>
    <div class="bg-green-50 border-l-4 border-green-400 p-4 mb-6">
      <div class="flex">
        <div class="flex-shrink-0">
          <svg class="h-5 w-5 text-green-400" viewBox="0 0 20 20" fill="currentColor">
            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
          </svg>
        </div>
        <div class="ml-3">
          <p class="text-sm text-green-700"><?= htmlspecialchars($msg) ?></p>
        </div>
      </div>
    </div>
  <?php endif; ?>

  <?php if ($error): ?>
    <div class="bg-red-50 border-l-4 border-red-400 p-4 mb-6">
      <div class="flex">
        <div class="flex-shrink-0">
          <svg class="h-5 w-5 text-red-400" viewBox="0 0 20 20" fill="currentColor">
            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd" />
          </svg>
        </div>
        <div class="ml-3">
          <p class="text-sm text-red-700"><?= htmlspecialchars($error) ?></p>
        </div>
      </div>
    </div>
  <?php endif; ?>

  <form method="post" class="space-y-8">
    <!-- Registration Status Section -->
    <section class="bg-gray-50 rounded-lg p-6">
      <div class="flex items-center mb-4">
        <svg class="w-5 h-5 text-blue-600 mr-2" fill="currentColor" viewBox="0 0 20 20">
          <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-12a1 1 0 10-2 0v4a1 1 0 00.293.707l2.828 2.829a1 1 0 101.415-1.415L11 9.586V6z" clip-rule="evenodd" />
        </svg>
        <h3 class="text-lg font-semibold text-gray-800">สถานะการรับสมัคร</h3>
      </div>
      
      <div class="grid sm:grid-cols-3 gap-4">
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-2">เปิดรับสมัคร</label>
          <select name="registration_enabled" class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
            <option value="1" <?= get_setting('registration_enabled','1')==='1'?'selected':'' ?>>เปิด</option>
            <option value="0" <?= get_setting('registration_enabled','1')==='0'?'selected':'' ?>>ปิด</option>
          </select>
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-2">เริ่มรับสมัคร</label>
          <input type="date" name="registration_start_at" value="<?= htmlspecialchars(get_setting('registration_start_at','')) ?>" 
                 class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-2">สิ้นสุดการรับสมัคร</label>
          <input type="date" name="registration_end_at" value="<?= htmlspecialchars(get_setting('registration_end_at','')) ?>" 
                 class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
        </div>
      </div>
      
      <div class="mt-4">
        <label class="block text-sm font-medium text-gray-700 mb-2">วันจัดงาน (ใช้คำนวณอายุ)</label>
        <input type="date" name="event_date" value="<?= htmlspecialchars(get_setting('event_date', date('Y-m-d'))) ?>" 
               class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
      </div>
    </section>

    <!-- Fee Section -->
    <section class="bg-gray-50 rounded-lg p-6">
      <div class="flex items-center mb-4">
        <svg class="w-5 h-5 text-green-600 mr-2" fill="currentColor" viewBox="0 0 20 20">
          <path d="M8.433 7.418c.155-.103.346-.196.567-.267v1.698a2.305 2.305 0 01-.567-.267C8.07 8.34 8 8.114 8 8c0-.114.07-.34.433-.582zM11 12.849v-1.698c.22.071.412.164.567.267.364.243.433.468.433.582 0 .114-.07.34-.433.582a2.305 2.305 0 01-.567.267z" />
          <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-13a1 1 0 10-2 0v.092a4.535 4.535 0 00-1.676.662C6.602 6.234 6 7.009 6 8c0 .99.602 1.765 1.324 2.246.48.32 1.054.545 1.676.662v1.941c-.391-.127-.68-.317-.843-.504a1 1 0 10-1.51 1.31c.562.649 1.413 1.076 2.353 1.253V15a1 1 0 102 0v-.092a4.535 4.535 0 001.676-.662C13.398 13.766 14 12.991 14 12c0-.99-.602-1.765-1.324-2.246A4.535 4.535 0 0011 9.092V7.151c.391.127.68.317.843.504a1 1 0 101.511-1.31c-.563-.649-1.413-1.076-2.354-1.253V5z" clip-rule="evenodd" />
        </svg>
        <h3 class="text-lg font-semibold text-gray-800">ค่าสมัคร</h3>
      </div>
      
      <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4 mb-4">
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-2">FUN นักศึกษา (บาท)</label>
          <input name="fee_fun_student" value="<?= htmlspecialchars(get_setting('fee_fun_student','200')) ?>" 
                 class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500" type="number" min="0">
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-2">FUN ทั่วไป (บาท)</label>
          <input name="fee_fun_general" value="<?= htmlspecialchars(get_setting('fee_fun_general','300')) ?>" 
                 class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500" type="number" min="0">
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-2">FUN VIP (บาท)</label>
          <input name="fee_fun_vip" value="<?= htmlspecialchars(get_setting('fee_fun_vip','500')) ?>" 
                 class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500" type="number" min="0">
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-2">MINI นักศึกษา (บาท)</label>
          <input name="fee_mini_student" value="<?= htmlspecialchars(get_setting('fee_mini_student','250')) ?>" 
                 class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500" type="number" min="0">
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-2">MINI ทั่วไป (บาท)</label>
          <input name="fee_mini_general" value="<?= htmlspecialchars(get_setting('fee_mini_general','350')) ?>" 
                 class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500" type="number" min="0">
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-2">MINI VIP (บาท)</label>
          <input name="fee_mini_vip" value="<?= htmlspecialchars(get_setting('fee_mini_vip','600')) ?>" 
                 class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500" type="number" min="0">
        </div>
      </div>
      
      <div>
        <label class="block text-sm font-medium text-gray-700 mb-2">ค่าจัดส่ง (บาท)</label>
        <input name="delivery_fee" value="<?= htmlspecialchars(get_setting('delivery_fee','60')) ?>" 
               class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500" type="number" min="0">
      </div>
    </section>

    <!-- Bank Information Section -->
    <section class="bg-gray-50 rounded-lg p-6">
      <div class="flex items-center mb-4">
        <svg class="w-5 h-5 text-purple-600 mr-2" fill="currentColor" viewBox="0 0 20 20">
          <path fill-rule="evenodd" d="M4 4a2 2 0 00-2 2v4a2 2 0 002 2V6h10a2 2 0 00-2-2H4zm2 6a2 2 0 012-2h8a2 2 0 012 2v4a2 2 0 01-2 2H8a2 2 0 01-2-2v-4zm6 4a2 2 0 100-4 2 2 0 000 4z" clip-rule="evenodd" />
        </svg>
        <h3 class="text-lg font-semibold text-gray-800">ข้อมูลโอนเงิน</h3>
      </div>
      
      <div class="grid sm:grid-cols-2 gap-4">
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-2">ธนาคาร</label>
          <input name="bank_name" value="<?= htmlspecialchars(get_setting('bank_name','')) ?>" 
                 class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500" placeholder="เช่น ธนาคารกรุงเทพ">
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-2">เลขที่บัญชี</label>
          <input name="bank_account" value="<?= htmlspecialchars(get_setting('bank_account','')) ?>" 
                 class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500" placeholder="เช่น 123-4-56789-0">
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-2">ชื่อบัญชี</label>
          <input name="bank_account_name" value="<?= htmlspecialchars(get_setting('bank_account_name','')) ?>" 
                 class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500" placeholder="ชื่อเจ้าของบัญชี">
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-2">PromptPay ID</label>
          <input name="promptpay_id" value="<?= htmlspecialchars(get_setting('promptpay_id','')) ?>" 
                 class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500" placeholder="เบอร์โทรศัพท์หรือเลขบัตรประชาชน">
        </div>
      </div>
    </section>

    <!-- Submit Button -->
    <div class="flex justify-end">
      <button type="submit" class="px-6 py-3 bg-blue-600 text-white font-medium rounded-lg hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition-colors duration-200">
        <svg class="w-5 h-5 inline mr-2" fill="currentColor" viewBox="0 0 20 20">
          <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd" />
        </svg>
        บันทึกการตั้งค่า
      </button>
    </div>
  </form>
</div>

<?php include 'footer.php'; ?>