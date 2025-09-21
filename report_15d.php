<?php
require_once 'db_connect.php'; 
require_login();

// Error handling and validation
try {
    $today = date('Y-m-d');
    $default_from = date('Y-m-d', strtotime('-14 days'));
    $from = $_GET['from'] ?? $default_from;
    $to   = $_GET['to']   ?? $today;
    $chunk = isset($_GET['chunk']) ? (int)$_GET['chunk'] : 0;

    // Validate date inputs
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
        throw new Exception('Invalid date format');
    }
    if (strtotime($from) > strtotime($to)) {
        throw new Exception('Start date cannot be after end date');
    }

    $where = "DATE(created_at) BETWEEN ? AND ?";
    $params = [$from, $to];

    // Optimized main statistics query
    $tot = $pdo->prepare("SELECT 
        COUNT(*) total,
        COALESCE(SUM(payment_amount),0) revenue,
        SUM(CASE WHEN payment_status='awaiting_verification' THEN 1 ELSE 0 END) awaiting,
        SUM(CASE WHEN payment_status='paid' THEN 1 ELSE 0 END) paid,
        SUM(CASE WHEN payment_status='rejected' THEN 1 ELSE 0 END) rejected,
        SUM(CASE WHEN status='shirt_received' THEN 1 ELSE 0 END) shirt_received,
        AVG(payment_amount) avg_payment,
        MIN(created_at) first_registration,
        MAX(created_at) last_registration
        FROM registrations WHERE $where");
    $tot->execute($params); 
    $t = $tot->fetch(PDO::FETCH_ASSOC);

    // Shirt sizes with better ordering
    $sizeStmt = $pdo->prepare("SELECT shirt_size, 
        COUNT(*) cnt, 
        SUM(CASE WHEN payment_status='paid' THEN 1 ELSE 0 END) paid_cnt,
        COALESCE(SUM(payment_amount),0) sum_amount
        FROM registrations WHERE $where GROUP BY shirt_size 
        ORDER BY FIELD(shirt_size,'S','M','L','XL','2XL','3XL','4XL','5XL'), shirt_size");
    $sizeStmt->execute($params); 
    $sizes = $sizeStmt->fetchAll(PDO::FETCH_ASSOC);

    // Distance and category breakdown
    $distStmt = $pdo->prepare("SELECT distance, category, COUNT(*) cnt, COALESCE(SUM(payment_amount),0) sum_amount 
        FROM registrations WHERE $where GROUP BY distance, category ORDER BY distance, category");
    $distStmt->execute($params); 
    $dist = $distStmt->fetchAll(PDO::FETCH_ASSOC);

    // Receive method breakdown
    $recvStmt = $pdo->prepare("SELECT receive_method, COUNT(*) cnt, COALESCE(SUM(payment_amount),0) sum_amount
        FROM registrations WHERE $where GROUP BY receive_method ORDER BY cnt DESC");
    $recvStmt->execute($params); 
    $recv = $recvStmt->fetchAll(PDO::FETCH_ASSOC);

    // Age group analysis with better categorization
    $ageStmt = $pdo->prepare("SELECT 
        CASE 
            WHEN age < 19 THEN 'ต่ำกว่า 19 ปี'
            WHEN age BETWEEN 20 AND 29 THEN '20-29 ปี'
            WHEN age BETWEEN 30 AND 39 THEN '30-39 ปี'
            WHEN age BETWEEN 40 AND 49 THEN '40-49 ปี'
            WHEN age BETWEEN 50 AND 59 THEN '50-59 ปี'
            WHEN age >= 60 THEN '60 ปีขึ้นไป'
            ELSE 'ไม่ระบุอายุ'
        END as age_group,
        COUNT(*) cnt,
        SUM(CASE WHEN payment_status='paid' THEN 1 ELSE 0 END) paid_cnt,
        COALESCE(SUM(payment_amount),0) sum_amount,
        AVG(age) avg_age
        FROM registrations WHERE $where GROUP BY age_group 
        ORDER BY 
            CASE age_group
                WHEN 'ต่ำกว่า 19 ปี' THEN 1
                WHEN '20-29 ปี' THEN 2
                WHEN '30-39 ปี' THEN 3
                WHEN '40-49 ปี' THEN 4
                WHEN '50-59 ปี' THEN 5
                WHEN '60 ปีขึ้นไป' THEN 6
                ELSE 7
            END");
    $ageStmt->execute($params); 
    $ages = $ageStmt->fetchAll(PDO::FETCH_ASSOC);

    // Daily registration trend
    $dailyStmt = $pdo->prepare("SELECT 
        DATE(created_at) as reg_date,
        COUNT(*) as daily_count,
        SUM(CASE WHEN payment_status='paid' THEN 1 ELSE 0 END) as daily_paid,
        COALESCE(SUM(payment_amount),0) as daily_revenue
        FROM registrations WHERE $where 
        GROUP BY DATE(created_at) 
        ORDER BY reg_date");
    $dailyStmt->execute($params);
    $daily = $dailyStmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Exception $e) {
    $error_message = $e->getMessage();
}

// Export functionality
if (isset($_GET['export_sizes'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="shirt_sizes_'.$from.'_to_'.$to.'.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['shirt_size', 'count', 'paid_count', 'sum_amount']);
    foreach($sizes as $r) {
        fputcsv($out, [$r['shirt_size'], $r['cnt'], $r['paid_cnt'], $r['sum_amount']]);
    }
    fclose($out); 
    exit;
}

if (isset($_GET['export_full'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="full_report_'.$from.'_to_'.$to.'.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Date', 'Total Registrations', 'Paid', 'Revenue', 'Awaiting', 'Rejected']);
    foreach($daily as $r) {
        fputcsv($out, [$r['reg_date'], $r['daily_count'], $r['daily_paid'], $r['daily_revenue']]);
    }
    fclose($out); 
    exit;
}

include 'header.php';
?>

<div class="max-w-7xl mx-auto p-4">
    <?php if (isset($error_message)): ?>
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
            <strong>Error:</strong> <?= htmlspecialchars($error_message) ?>
        </div>
    <?php endif; ?>

    <div class="bg-white rounded-2xl shadow-lg p-6">
        <!-- Header with improved styling -->
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-6">
            <div>
                <h2 class="text-2xl font-bold text-gray-800">รายงานสรุป 15 วัน</h2>
                <p class="text-gray-600 mt-1">ช่วงวันที่: <?= date('d/m/Y', strtotime($from)) ?> - <?= date('d/m/Y', strtotime($to)) ?></p>
            </div>
            
            <!-- Enhanced filter form -->
            <form class="flex flex-wrap items-end gap-3 bg-gray-50 p-4 rounded-lg">
                <div class="flex flex-col">
                    <label class="text-sm font-medium text-gray-700 mb-1">จากวันที่</label>
                    <input type="date" name="from" value="<?= htmlspecialchars($from) ?>" 
                           class="p-2 border rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                </div>
                <div class="flex flex-col">
                    <label class="text-sm font-medium text-gray-700 mb-1">ถึงวันที่</label>
                    <input type="date" name="to" value="<?= htmlspecialchars($to) ?>" 
                           class="p-2 border rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                </div>
                <div class="flex items-center gap-2">
                    <input type="checkbox" name="chunk" value="1" <?= $chunk ? 'checked' : '' ?> 
                           class="rounded focus:ring-blue-500">
                    <label class="text-sm">แบ่งช่วงละ 15 วัน</label>
                </div>
                <button type="submit" class="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors">
                    ดูรายงาน
                </button>
                <a href="?from=<?= $default_from ?>&to=<?= $today ?>" 
                   class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition-colors">
                    15 วันล่าสุด
                </a>
            </form>
        </div>

        <!-- Export buttons -->
        <div class="flex flex-wrap gap-2 mb-6">
            <a href="?from=<?= htmlspecialchars($from) ?>&to=<?= htmlspecialchars($to) ?>&export_sizes=1" 
               class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition-colors text-sm">
                📊 ส่งออกไซต์เสื้อ (CSV)
            </a>
            <a href="?from=<?= htmlspecialchars($from) ?>&to=<?= htmlspecialchars($to) ?>&export_full=1" 
               class="px-4 py-2 bg-purple-600 text-white rounded-lg hover:bg-purple-700 transition-colors text-sm">
                📈 ส่งออกรายงานเต็ม (CSV)
            </a>
        </div>

        <!-- Enhanced top metrics with icons and better styling -->
        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4 mb-8">
            <div class="bg-gradient-to-br from-blue-50 to-blue-100 rounded-xl p-4 border border-blue-200">
                <div class="flex items-center gap-2 mb-2">
                    <span class="text-blue-600">👥</span>
                    <span class="text-sm text-gray-600">ผู้สมัคร</span>
                </div>
                <div class="text-2xl font-bold text-blue-700"><?= number_format($t['total']) ?></div>
            </div>
            
            <div class="bg-gradient-to-br from-yellow-50 to-yellow-100 rounded-xl p-4 border border-yellow-200">
                <div class="flex items-center gap-2 mb-2">
                    <span class="text-yellow-600">⏳</span>
                    <span class="text-sm text-gray-600">รอตรวจ</span>
                </div>
                <div class="text-2xl font-bold text-yellow-700"><?= number_format($t['awaiting']) ?></div>
            </div>
            
            <div class="bg-gradient-to-br from-green-50 to-green-100 rounded-xl p-4 border border-green-200">
                <div class="flex items-center gap-2 mb-2">
                    <span class="text-green-600">✅</span>
                    <span class="text-sm text-gray-600">ชำระแล้ว</span>
                </div>
                <div class="text-2xl font-bold text-green-700"><?= number_format($t['paid']) ?></div>
            </div>
            
            <div class="bg-gradient-to-br from-red-50 to-red-100 rounded-xl p-4 border border-red-200">
                <div class="flex items-center gap-2 mb-2">
                    <span class="text-red-600">❌</span>
                    <span class="text-sm text-gray-600">ไม่อนุมัติ</span>
                </div>
                <div class="text-2xl font-bold text-red-700"><?= number_format($t['rejected']) ?></div>
            </div>
            
            <div class="bg-gradient-to-br from-indigo-50 to-indigo-100 rounded-xl p-4 border border-indigo-200">
                <div class="flex items-center gap-2 mb-2">
                    <span class="text-indigo-600">👕</span>
                    <span class="text-sm text-gray-600">รับเสื้อแล้ว</span>
                </div>
                <div class="text-2xl font-bold text-indigo-700"><?= number_format($t['shirt_received']) ?></div>
            </div>
            
            <div class="bg-gradient-to-br from-emerald-50 to-emerald-100 rounded-xl p-4 border border-emerald-200">
                <div class="flex items-center gap-2 mb-2">
                    <span class="text-emerald-600">💰</span>
                    <span class="text-sm text-gray-600">ยอดรวม</span>
                </div>
                <div class="text-2xl font-bold text-emerald-700">฿<?= number_format($t['revenue'], 2) ?></div>
            </div>
        </div>

        <!-- Additional insights -->
        <div class="grid md:grid-cols-3 gap-4 mb-8">
            <div class="bg-white border rounded-lg p-4">
                <div class="text-sm text-gray-600 mb-1">ยอดเฉลี่ยต่อรายการ</div>
                <div class="text-xl font-bold text-gray-800">฿<?= number_format($t['avg_payment'], 2) ?></div>
            </div>
            <div class="bg-white border rounded-lg p-4">
                <div class="text-sm text-gray-600 mb-1">อัตราการชำระเงิน</div>
                <div class="text-xl font-bold text-gray-800">
                    <?= $t['total'] > 0 ? number_format(($t['paid'] / $t['total']) * 100, 1) : 0 ?>%
                </div>
            </div>
            <div class="bg-white border rounded-lg p-4">
                <div class="text-sm text-gray-600 mb-1">จำนวนวันในรายงาน</div>
                <div class="text-xl font-bold text-gray-800">
                    <?= (strtotime($to) - strtotime($from)) / (60 * 60 * 24) + 1 ?> วัน
                </div>
            </div>
        </div>

        <!-- Shirt sizes with enhanced styling -->
        <div class="mb-8">
            <h3 class="text-lg font-semibold mb-4 flex items-center gap-2">
                <span>👕</span>
                สรุปไซต์เสื้อ
            </h3>
            <div class="bg-white border rounded-lg overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left text-sm font-medium text-gray-700">ไซต์</th>
                                <th class="px-4 py-3 text-right text-sm font-medium text-gray-700">จำนวน</th>
                                <th class="px-4 py-3 text-right text-sm font-medium text-gray-700">ชำระแล้ว</th>
                                <th class="px-4 py-3 text-right text-sm font-medium text-gray-700">ยอดรวม (บาท)</th>
                                <th class="px-4 py-3 text-right text-sm font-medium text-gray-700">%</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            <?php
                            $sum_c = $sum_paid = $sum_amt = 0;
                            foreach($sizes as $r): 
                                $sum_c += $r['cnt']; 
                                $sum_paid += $r['paid_cnt']; 
                                $sum_amt += $r['sum_amount']; 
                                $percentage = $sum_c > 0 ? ($r['cnt'] / $sum_c) * 100 : 0;
                            ?>
                                <tr class="hover:bg-gray-50">
                                    <td class="px-4 py-3 text-sm font-medium text-gray-900">
                                        <?= htmlspecialchars($r['shirt_size'] ?: '-') ?>
                                    </td>
                                    <td class="px-4 py-3 text-sm text-right text-gray-900"><?= number_format($r['cnt']) ?></td>
                                    <td class="px-4 py-3 text-sm text-right text-gray-900"><?= number_format($r['paid_cnt']) ?></td>
                                    <td class="px-4 py-3 text-sm text-right text-gray-900">฿<?= number_format($r['sum_amount'], 2) ?></td>
                                    <td class="px-4 py-3 text-sm text-right text-gray-500"><?= number_format($percentage, 1) ?>%</td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot class="bg-gray-50">
                            <tr class="font-semibold">
                                <td class="px-4 py-3 text-sm text-gray-900">รวม</td>
                                <td class="px-4 py-3 text-sm text-right text-gray-900"><?= number_format($sum_c) ?></td>
                                <td class="px-4 py-3 text-sm text-right text-gray-900"><?= number_format($sum_paid) ?></td>
                                <td class="px-4 py-3 text-sm text-right text-gray-900">฿<?= number_format($sum_amt, 2) ?></td>
                                <td class="px-4 py-3 text-sm text-right text-gray-900">100%</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>

        <!-- Distance & category and Receive method in grid -->
        <div class="grid lg:grid-cols-2 gap-6 mb-8">
            <div class="bg-white border rounded-lg p-4">
                <h3 class="text-lg font-semibold mb-4 flex items-center gap-2">
                    <span>🏃</span>
                    ตามระยะ & ประเภท
                </h3>
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-3 py-2 text-left text-xs font-medium text-gray-700">ระยะ</th>
                                <th class="px-3 py-2 text-center text-xs font-medium text-gray-700">ประเภท</th>
                                <th class="px-3 py-2 text-right text-xs font-medium text-gray-700">จำนวน</th>
                                <th class="px-3 py-2 text-right text-xs font-medium text-gray-700">ยอดรวม</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            <?php $sumdc = 0; $sumdcamt = 0; foreach($dist as $r): $sumdc += $r['cnt']; $sumdcamt += $r['sum_amount']; ?>
                                <tr class="hover:bg-gray-50">
                                    <td class="px-3 py-2 text-sm text-gray-900"><?= htmlspecialchars($r['distance']) ?></td>
                                    <td class="px-3 py-2 text-sm text-center text-gray-900"><?= htmlspecialchars($r['category']) ?></td>
                                    <td class="px-3 py-2 text-sm text-right text-gray-900"><?= number_format($r['cnt']) ?></td>
                                    <td class="px-3 py-2 text-sm text-right text-gray-900">฿<?= number_format($r['sum_amount'], 2) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot class="bg-gray-50">
                            <tr class="font-semibold">
                                <td class="px-3 py-2 text-sm text-gray-900" colspan="2">รวม</td>
                                <td class="px-3 py-2 text-sm text-right text-gray-900"><?= number_format($sumdc) ?></td>
                                <td class="px-3 py-2 text-sm text-right text-gray-900">฿<?= number_format($sumdcamt, 2) ?></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
            
            <div class="bg-white border rounded-lg p-4">
                <h3 class="text-lg font-semibold mb-4 flex items-center gap-2">
                    <span>📦</span>
                    วิธีรับของ
                </h3>
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-3 py-2 text-left text-xs font-medium text-gray-700">วิธี</th>
                                <th class="px-3 py-2 text-right text-xs font-medium text-gray-700">จำนวน</th>
                                <th class="px-3 py-2 text-right text-xs font-medium text-gray-700">ยอดรวม</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            <?php $sumrc = 0; $sumrcamt = 0; foreach($recv as $r): $sumrc += $r['cnt']; $sumrcamt += $r['sum_amount']; ?>
                                <tr class="hover:bg-gray-50">
                                    <td class="px-3 py-2 text-sm text-gray-900">
                                        <?= $r['receive_method'] === 'delivery' ? '🚚 จัดส่งพัสดุ' : '🏃 รับด้วยตนเอง' ?>
                                    </td>
                                    <td class="px-3 py-2 text-sm text-right text-gray-900"><?= number_format($r['cnt']) ?></td>
                                    <td class="px-3 py-2 text-sm text-right text-gray-900">฿<?= number_format($r['sum_amount'], 2) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot class="bg-gray-50">
                            <tr class="font-semibold">
                                <td class="px-3 py-2 text-sm text-gray-900">รวม</td>
                                <td class="px-3 py-2 text-sm text-right text-gray-900"><?= number_format($sumrc) ?></td>
                                <td class="px-3 py-2 text-sm text-right text-gray-900">฿<?= number_format($sumrcamt, 2) ?></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>

        <!-- Age Group with enhanced styling -->
        <div class="mb-8">
            <h3 class="text-lg font-semibold mb-4 flex items-center gap-2">
                <span>👥</span>
                สรุปตามกลุ่มอายุ
            </h3>
            <div class="bg-white border rounded-lg overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left text-sm font-medium text-gray-700">กลุ่มอายุ</th>
                                <th class="px-4 py-3 text-right text-sm font-medium text-gray-700">จำนวนสมัคร</th>
                                <th class="px-4 py-3 text-right text-sm font-medium text-gray-700">ชำระแล้ว</th>
                                <th class="px-4 py-3 text-right text-sm font-medium text-gray-700">ยอดรวม</th>
                                <th class="px-4 py-3 text-right text-sm font-medium text-gray-700">อัตราการชำระ</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            <?php $sumac = 0; $sumacp = 0; $sumacamt = 0; foreach($ages as $r): $sumac += $r['cnt']; $sumacp += $r['paid_cnt']; $sumacamt += $r['sum_amount']; ?>
                                <tr class="hover:bg-gray-50">
                                    <td class="px-4 py-3 text-sm font-medium text-gray-900"><?= htmlspecialchars($r['age_group']) ?></td>
                                    <td class="px-4 py-3 text-sm text-right text-gray-900"><?= number_format($r['cnt']) ?></td>
                                    <td class="px-4 py-3 text-sm text-right text-gray-900"><?= number_format($r['paid_cnt']) ?></td>
                                    <td class="px-4 py-3 text-sm text-right text-gray-900">฿<?= number_format($r['sum_amount'], 2) ?></td>
                                    <td class="px-4 py-3 text-sm text-right text-gray-500">
                                        <?= $r['cnt'] > 0 ? number_format(($r['paid_cnt'] / $r['cnt']) * 100, 1) : 0 ?>%
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot class="bg-gray-50">
                            <tr class="font-semibold">
                                <td class="px-4 py-3 text-sm text-gray-900">รวม</td>
                                <td class="px-4 py-3 text-sm text-right text-gray-900"><?= number_format($sumac) ?></td>
                                <td class="px-4 py-3 text-sm text-right text-gray-900"><?= number_format($sumacp) ?></td>
                                <td class="px-4 py-3 text-sm text-right text-gray-900">฿<?= number_format($sumacamt, 2) ?></td>
                                <td class="px-4 py-3 text-sm text-right text-gray-900">
                                    <?= $sumac > 0 ? number_format(($sumacp / $sumac) * 100, 1) : 0 ?>%
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>

        <!-- Daily trend chart -->
        <?php if (!empty($daily)): ?>
        <div class="mb-8">
            <h3 class="text-lg font-semibold mb-4 flex items-center gap-2">
                <span>📈</span>
                แนวโน้มการสมัครรายวัน
            </h3>
            <div class="bg-white border rounded-lg p-4">
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-3 py-2 text-left text-xs font-medium text-gray-700">วันที่</th>
                                <th class="px-3 py-2 text-right text-xs font-medium text-gray-700">จำนวนสมัคร</th>
                                <th class="px-3 py-2 text-right text-xs font-medium text-gray-700">ชำระแล้ว</th>
                                <th class="px-3 py-2 text-right text-xs font-medium text-gray-700">ยอดรวม</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            <?php foreach($daily as $r): ?>
                                <tr class="hover:bg-gray-50">
                                    <td class="px-3 py-2 text-sm text-gray-900"><?= date('d/m/Y', strtotime($r['reg_date'])) ?></td>
                                    <td class="px-3 py-2 text-sm text-right text-gray-900"><?= number_format($r['daily_count']) ?></td>
                                    <td class="px-3 py-2 text-sm text-right text-gray-900"><?= number_format($r['daily_paid']) ?></td>
                                    <td class="px-3 py-2 text-sm text-right text-gray-900">฿<?= number_format($r['daily_revenue'], 2) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Chunked data if requested -->
        <?php if ($chunk): 
            $allStmt = $pdo->prepare("SELECT DATE(created_at) d, payment_amount amt, payment_status FROM registrations WHERE $where ORDER BY created_at");
            $allStmt->execute($params); 
            $rows = $allStmt->fetchAll(PDO::FETCH_ASSOC);
            
            function chunkify($rows, $from, $to) {
                $start = new DateTime($from); 
                $end = new DateTime($to);
                $bins = []; 
                $cursor = clone $start;
                
                while ($cursor <= $end) {
                    $bstart = clone $cursor; 
                    $bend = clone $cursor; 
                    $bend->modify('+14 day');
                    if ($bend > $end) $bend = clone $end;
                    $key = $bstart->format('d/m/Y').' ~ '.$bend->format('d/m/Y');
                    $bins[] = [
                        'label' => $key, 
                        'from' => $bstart, 
                        'to' => $bend, 
                        'count' => 0, 
                        'paid' => 0, 
                        'revenue' => 0
                    ];
                    $cursor->modify('+15 day');
                }
                
                foreach ($rows as $r) {
                    $d = new DateTime($r['d']);
                    foreach ($bins as &$b) {
                        if ($d >= $b['from'] && $d <= $b['to']) {
                            $b['count'] += 1;
                            $b['revenue'] += (float)$r['amt'];
                            if ($r['payment_status'] === 'paid') $b['paid'] += 1;
                            break;
                        }
                    }
                }
                return $bins;
            }
            $bins = chunkify($rows, $from, $to);
        ?>
        <div class="mb-8">
            <h3 class="text-lg font-semibold mb-4 flex items-center gap-2">
                <span>📊</span>
                สรุปแบบแบ่งช่วงละ 15 วัน
            </h3>
            <div class="bg-white border rounded-lg overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left text-sm font-medium text-gray-700">ช่วง</th>
                                <th class="px-4 py-3 text-right text-sm font-medium text-gray-700">จำนวนสมัคร</th>
                                <th class="px-4 py-3 text-right text-sm font-medium text-gray-700">ชำระแล้ว</th>
                                <th class="px-4 py-3 text-right text-sm font-medium text-gray-700">ยอดรวม</th>
                                <th class="px-4 py-3 text-right text-sm font-medium text-gray-700">อัตราการชำระ</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            <?php foreach($bins as $b): ?>
                                <tr class="hover:bg-gray-50">
                                    <td class="px-4 py-3 text-sm font-medium text-gray-900"><?= htmlspecialchars($b['label']) ?></td>
                                    <td class="px-4 py-3 text-sm text-right text-gray-900"><?= number_format($b['count']) ?></td>
                                    <td class="px-4 py-3 text-sm text-right text-gray-900"><?= number_format($b['paid']) ?></td>
                                    <td class="px-4 py-3 text-sm text-right text-gray-900">฿<?= number_format($b['revenue'], 2) ?></td>
                                    <td class="px-4 py-3 text-sm text-right text-gray-500">
                                        <?= $b['count'] > 0 ? number_format(($b['paid'] / $b['count']) * 100, 1) : 0 ?>%
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php endif; ?>

    </div>
</div>

<?php include 'footer.php'; ?>
