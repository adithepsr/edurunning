<?php 
require_once 'db_connect.php'; 
include 'header.php'; 

// Require login
require_login();

// Get and validate input parameters
$from = trim($_GET['from'] ?? '');
$to = trim($_GET['to'] ?? '');
$only_paid = isset($_GET['only_paid']) ? 1 : 0;
$cols = intval($_GET['cols'] ?? 3);

// Validate columns parameter
if ($cols < 2 || $cols > 4) {
    $cols = 3;
}

// Build WHERE clause and parameters
$where = "receive_method = 'delivery'";
$params = [];

if ($from) {
    // Validate date format
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
        $where .= " AND DATE(created_at) >= ?";
        $params[] = $from;
    }
}

if ($to) {
    // Validate date format
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
        $where .= " AND DATE(created_at) <= ?";
        $params[] = $to;
    }
}

if ($only_paid) {
    $where .= " AND payment_status IN ('awaiting_verification', 'paid')";
}

// Prepare and execute query with error handling
try {
    $stmt = $pdo->prepare("SELECT reg_code, full_name, phone, address, postcode, bib_no FROM registrations WHERE $where ORDER BY id");
    $stmt->execute($params);
    $list = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Database error in print_labels.php: " . $e->getMessage());
    $list = [];
}
?>

<style>
@media print {
    form, .no-print { 
        display: none !important; 
    }
    #labels { 
        gap: 0.3cm !important; 
    }
    .label-item { 
        page-break-inside: avoid; 
        border: 1px dashed #999; 
        padding: 0.4cm; 
    }
}

.label-item {
    transition: all 0.2s ease;
}

.label-item:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
}

.qr-container {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-top: 8px;
}

.reg-info {
    font-size: 11px;
    color: #666;
    margin-bottom: 4px;
}

.customer-name {
    font-size: 18px;
    font-weight: 600;
    margin: 4px 0;
    line-height: 1.2;
}

.address-info {
    font-size: 14px;
    line-height: 1.4;
    margin: 4px 0;
}

.phone-info {
    font-size: 14px;
    color: #555;
    margin: 4px 0;
}
</style>

<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>

<div class="bg-white rounded-2xl shadow p-4 no-print">
    <div class="flex items-center justify-between">
        <h2 class="text-xl font-semibold">พิมพ์สติ๊กเกอร์ที่อยู่จัดส่ง</h2>
        <div class="space-x-2">
            <a href="export_xlsx.php" class="px-3 py-2 rounded bg-gray-100 hover:bg-gray-200 transition-colors">.xlsx</a>
            <button onclick="window.print()" class="px-3 py-2 rounded btn-orange text-white hover:opacity-90 transition-opacity">พิมพ์</button>
        </div>
    </div>
    
    <form class="grid sm:grid-cols-5 gap-3 mt-3">
        <label>
            จากวันที่ 
            <input type="date" name="from" value="<?= htmlspecialchars($from) ?>" class="w-full p-2 border rounded focus:ring-2 focus:ring-orange-200 focus:border-orange-500">
        </label>
        <label>
            ถึงวันที่ 
            <input type="date" name="to" value="<?= htmlspecialchars($to) ?>" class="w-full p-2 border rounded focus:ring-2 focus:ring-orange-200 focus:border-orange-500">
        </label>
        <label>
            เฉพาะชำระ/รอตรวจ
            <select name="only_paid" class="w-full p-2 border rounded focus:ring-2 focus:ring-orange-200 focus:border-orange-500">
                <option value="0" <?= !$only_paid ? 'selected' : '' ?>>ไม่จำกัด</option>
                <option value="1" <?= $only_paid ? 'selected' : '' ?>>ใช่</option>
            </select>
        </label>
        <label>
            จำนวนคอลัมน์
            <select name="cols" class="w-full p-2 border rounded focus:ring-2 focus:ring-orange-200 focus:border-orange-500">
                <option value="2" <?= $cols == 2 ? 'selected' : '' ?>>2</option>
                <option value="3" <?= $cols == 3 ? 'selected' : '' ?>>3 (A4 3x8)</option>
                <option value="4" <?= $cols == 4 ? 'selected' : '' ?>>4</option>
            </select>
        </label>
        <div class="flex items-end">
            <button type="submit" class="px-3 py-2 rounded bg-gray-100 hover:bg-gray-200 transition-colors">ปรับ</button>
        </div>
    </form>
    
    <?php if (empty($list)): ?>
        <div class="mt-4 p-4 bg-yellow-50 border border-yellow-200 rounded-lg">
            <p class="text-yellow-800">ไม่พบข้อมูลการลงทะเบียนที่ตรงกับเงื่อนไขที่เลือก</p>
        </div>
    <?php endif; ?>
</div>

<div class="mt-6">
    <div id="labels" class="grid gap-4" style="grid-template-columns: repeat(<?= $cols ?>, 1fr);">
        <?php foreach ($list as $r): ?>
            <div class="border rounded-xl p-3 bg-white label-item">
                <div class="reg-info">
                    EDU RUNNING 2025 • Reg: <?= htmlspecialchars($r['reg_code']) ?>
                    <?php if ($r['bib_no']): ?>
                        • BIB: <?= htmlspecialchars($r['bib_no']) ?>
                    <?php endif; ?>
                </div>
                
                <div class="customer-name">
                    <?= htmlspecialchars($r['full_name']) ?>
                </div>
                
                <div class="address-info">
                    <?= nl2br(htmlspecialchars($r['address'])) ?> <?= htmlspecialchars($r['postcode']) ?>
                </div>
                
                <div class="phone-info">
                    โทร: <?= htmlspecialchars($r['phone']) ?>
                </div>
                
                <div class="qr-container">
                    <div id="qr_<?= htmlspecialchars($r['reg_code']) ?>"></div>
                    <div class="text-xs text-gray-600">สแกนรับของ</div>
                </div>
                
                <script>
                    new QRCode(document.getElementById("qr_<?= htmlspecialchars($r['reg_code']) ?>"), {
                        text: "<?= htmlspecialchars($r['reg_code']) ?>",
                        width: 64,
                        height: 64,
                        colorDark: "#000000",
                        colorLight: "#ffffff",
                        correctLevel: QRCode.CorrectLevel.H
                    });
                </script>
            </div>
        <?php endforeach; ?>
    </div>
    
    <?php if (!empty($list)): ?>
        <div class="mt-4 text-center text-sm text-gray-600 no-print">
            พบ <?= count($list) ?> รายการ
        </div>
    <?php endif; ?>
</div>

<?php include 'footer.php'; ?>