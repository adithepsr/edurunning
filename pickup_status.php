<?php
/**
 * pickup_status.php — หน้าสถานะการรับเสื้อ + ผู้บันทึก (เวอร์ชันปรับปรุงครบ)
 *
 * คุณสมบัติ:
 * - ค้นหาได้จาก reg_code / bib_no / phone (รองรับ ?code= จาก QR)
 * - แสดงสถานะรับเสื้อ พร้อมเวลา/ผู้บันทึก
 * - กด "ยืนยันการรับเสื้อ" เพื่อบันทึก received_at, received_by, received_by_name
 * - รองรับการมาจากหน้า scan.php: ?from_scan=1 และ auto_mark=1
 *   → หากผู้ใช้ล็อกอิน (admin/staff) และยังไม่รับเสื้อ จะกดบันทึกให้เองอัตโนมัติ
 * - Safe-migration: ตรวจ/เพิ่มคอลัมน์ที่จำเป็นให้เอง (รองรับ MySQL 5.7+/MariaDB)
 * - ระบบ Logging สำหรับติดตามการใช้งาน
 * - ปรับปรุง UI/UX และการจัดการข้อผิดพลาด
 *
 * หมายเหตุ:
 * - ระบบคาดหวังให้มีการตั้งค่า session ตอนล็อกอิน: $_SESSION['user_id'], $_SESSION['name'], $_SESSION['role']
 * - ถ้าไม่ล็อกอิน ระบบจะบันทึกผู้บันทึกเป็น 'system'
 */

require_once 'db_connect.php';
date_default_timezone_set('Asia/Bangkok');
if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }

/* ---------------------------------------------
   LOGGING SYSTEM
----------------------------------------------*/
function log_activity($action, $details = '', $user_id = null) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("
            INSERT INTO activity_logs (action, details, user_id, ip_address, user_agent, created_at) 
            VALUES (:action, :details, :user_id, :ip, :ua, NOW())
        ");
        $stmt->execute([
            ':action' => $action,
            ':details' => $details,
            ':user_id' => $user_id,
            ':ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            ':ua' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown'
        ]);
    } catch (Throwable $e) {
        // Silent fail for logging
    }
}

// Create activity_logs table if not exists
try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS activity_logs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            action VARCHAR(100) NOT NULL,
            details TEXT,
            user_id INT,
            ip_address VARCHAR(45),
            user_agent TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_action (action),
            INDEX idx_user_id (user_id),
            INDEX idx_created_at (created_at)
        )
    ");
} catch (Throwable $e) {
    // Silent fail
}

/* ---------------------------------------------
   SAFE MIGRATION: ensure receive columns exist
----------------------------------------------*/
function ensure_receive_columns(PDO $pdo) {
    try {
        $need = [
            'received_at'      => "DATETIME NULL",
            'received_by'      => "INT NULL",
            'received_by_name' => "VARCHAR(150) NULL"
        ];
        foreach ($need as $col => $ddl) {
            $sql = "SELECT COUNT(*) c FROM INFORMATION_SCHEMA.COLUMNS 
                    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'registrations' AND COLUMN_NAME = :c";
            $st = $pdo->prepare($sql);
            $st->execute([':c' => $col]);
            $exists = (int)$st->fetch(PDO::FETCH_ASSOC)['c'] > 0;
            if (!$exists) {
                $pdo->exec("ALTER TABLE `registrations` ADD COLUMN `$col` $ddl");
            }
        }
        // ดัชนีช่วยให้ค้นหาดีขึ้น (ถ้ามีอยู่แล้วจะ error — จับแล้วข้าม)
        try { $pdo->exec("CREATE INDEX idx_reg_received_at ON registrations(received_at)"); } catch (Throwable $e) {}
        try { $pdo->exec("CREATE INDEX idx_reg_code       ON registrations(reg_code)"); } catch (Throwable $e) {}
        try { $pdo->exec("CREATE INDEX idx_reg_bib        ON registrations(bib_no)"); } catch (Throwable $e) {}
        try { $pdo->exec("CREATE INDEX idx_reg_phone      ON registrations(phone)"); } catch (Throwable $e) {}
    } catch (Throwable $e) {
        // เงียบไว้เพื่อไม่ให้หน้า error
    }
}
ensure_receive_columns($pdo);

/* ---------------------------------------------
   CSRF helpers
----------------------------------------------*/
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
}
function csrf_field() {
    return '<input type="hidden" name="csrf" value="'.htmlspecialchars($_SESSION['csrf'],ENT_QUOTES,'UTF-8').'">';
}
function csrf_ok() {
    return isset($_POST['csrf']) && hash_equals($_SESSION['csrf'], $_POST['csrf']);
}

/* ---------------------------------------------
   รับพารามิเตอร์การค้นหา + สถานะจากหน้าสแกน
----------------------------------------------*/
$fields = [
    'reg_code' => 'รหัสลงทะเบียน (reg_code)',
    'bib_no'   => 'เลขบิบ (bib_no)',
    'phone'    => 'เบอร์โทร'
];

$field = $_GET['field'] ?? 'reg_code';
if (!array_key_exists($field, $fields)) {
    $field = 'reg_code';
}
$q          = trim($_GET['q'] ?? ($_GET['code'] ?? '')); // รองรับ ?code= จาก QR
$from_scan  = isset($_GET['from_scan']);
$auto_mark  = isset($_GET['auto_mark']); // ต้องใช้ร่วมกับสิทธิ์ + ยังไม่รับเสื้อ
$role       = $_SESSION['role'] ?? null;
$can_auto   = !empty($_SESSION['user_id']) && in_array($role, ['admin','staff'], true);
$ok         = isset($_GET['ok']); // Toast หลังบันทึกสำเร็จ
$error_type = $_GET['error'] ?? ''; // ประเภทข้อผิดพลาด

/* ---------------------------------------------
   ค้นหา registration
----------------------------------------------*/
$reg = null;
$err = '';
if ($q !== '') {
    try {
        if ($field === 'phone') {
            // ค้นหาเบอร์แบบยืดหยุ่น: ตัด non-digits ออก แล้วใช้ LIKE
            $q_clean = preg_replace('/\D+/', '', $q);
            $stmt = $pdo->prepare("
                SELECT * FROM registrations
                WHERE REPLACE(REPLACE(REPLACE(phone,'-',''),' ',''),'.','') LIKE :q
                LIMIT 1
            ");
            $stmt->execute([':q' => '%'.$q_clean.'%']);
        } else {
            // ค่าที่ปลอดภัย (field ผ่าน whitelist แล้ว)
            $stmt = $pdo->prepare("SELECT * FROM registrations WHERE {$field} = :q LIMIT 1");
            $stmt->execute([':q' => $q]);
        }
        $reg = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$reg) {
            $err = 'ไม่พบผู้สมัครตามข้อมูลที่ค้นหา';
            log_activity('search_not_found', "Field: $field, Query: $q", $_SESSION['user_id'] ?? null);
        } else {
            log_activity('search_success', "Field: $field, Query: $q, RegID: {$reg['id']}", $_SESSION['user_id'] ?? null);
        }
    } catch (Throwable $e) {
        $err = 'เกิดข้อผิดพลาดในการค้นหา';
        log_activity('search_error', "Field: $field, Query: $q, Error: " . $e->getMessage(), $_SESSION['user_id'] ?? null);
    }
}

/* ---------------------------------------------
   บันทึกการรับเสื้อ (manual POST)
----------------------------------------------*/
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'mark_receive') {
    if (!csrf_ok()) {
        $err = 'โทเค็นไม่ถูกต้อง ลองใหม่อีกครั้ง';
        log_activity('csrf_failed', 'Mark receive attempt', $_SESSION['user_id'] ?? null);
    } else {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $uid   = $_SESSION['user_id'] ?? null;
            $uname = $_SESSION['name']    ?? 'system';
            try {
                // ตรวจสอบว่าผู้สมัครนี้ยังไม่ได้รับเสื้อ
                $check = $pdo->prepare("SELECT received_at FROM registrations WHERE id = :id");
                $check->execute([':id' => $id]);
                $current = $check->fetch(PDO::FETCH_ASSOC);
                
                if ($current && !empty($current['received_at'])) {
                    $err = 'ผู้สมัครนี้ได้รับเสื้อแล้ว';
                    log_activity('mark_already_received', "RegID: $id", $uid);
                } else {
                    $st = $pdo->prepare("UPDATE registrations 
                        SET received_at = NOW(), received_by = :uid, received_by_name = :uname 
                        WHERE id = :id");
                    $st->execute([':uid' => $uid, ':uname' => $uname, ':id' => $id]);

                    log_activity('mark_received', "RegID: $id, User: $uname", $uid);

                    // ป้องกันการกด refresh แล้ว submit ซ้ำ
                    $goto_field = preg_replace('/[^a-z_]/','', $field);
                    $goto_q     = urlencode($q);
                    $qs = "field={$goto_field}&q={$goto_q}&ok=1";
                    if ($from_scan) $qs .= "&from_scan=1";
                    header("Location: pickup_status.php?{$qs}");
                    exit;
                }
            } catch (Throwable $e) {
                $err = 'บันทึกไม่สำเร็จ กรุณาลองอีกครั้ง';
                log_activity('mark_error', "RegID: $id, Error: " . $e->getMessage(), $uid);
            }
        } else {
            $err = 'ข้อมูลไม่ถูกต้อง';
        }
    }
}

/* ---------------------------------------------
   เริ่มแสดงผลหน้า
----------------------------------------------*/
include 'header.php';
?>
<style>
:root{
  --bg:#fff8f3; --card:#ffffff; --ink:#1f2937; --muted:#6b7280; --border:#f0e7e1;
  --brand:#ff7a59; --brand-ink:#fff; --ring:0 0 0 3px rgba(255,122,89,.25);
  --success:#22c55e; --warning:#f59e0b; --error:#ef4444; --info:#3b82f6;
}
@media (prefers-color-scheme: dark){
  :root{ --bg:#0f1012; --card:#15171a; --ink:#e5e7eb; --muted:#9aa0a6; --border:#23262a; }
}
body{background:var(--bg); color:var(--ink); font-family:system-ui,-apple-system,sans-serif}
.container{max-width:960px;margin:0 auto;padding:0 1rem}
.section{padding:48px 0}
.card{background:var(--card);border:1px solid var(--border);border-radius:16px;box-shadow:0 8px 24px rgba(31,41,55,.08);padding:1.25rem;margin-bottom:1rem}
h1{font-size:clamp(1.6rem,4vw,2.2rem);margin:.25rem 0 1rem;color:var(--ink)}
h3{margin:.4rem 0 .8rem;color:var(--ink)}
.lead{color:var(--muted);line-height:1.6}
.row{display:grid;grid-template-columns:1fr 1fr;gap:1rem}
@media(max-width:780px){.row{grid-template-columns:1fr}}
.form-grid{display:grid;grid-template-columns:160px 1fr 120px;gap:.5rem;align-items:end}
@media(max-width:640px){.form-grid{grid-template-columns:1fr;gap:.75rem}}
select, input[type=text]{width:100%;padding:.8rem .9rem;border:1px solid var(--border);border-radius:12px;background:var(--card);color:var(--ink);font-size:1rem}
select:focus, input[type=text]:focus{outline:none; box-shadow:var(--ring); border-color:#ffd4c9;transition:all .2s}
.btn{display:inline-flex;align-items:center;gap:.5rem;font-weight:700;border-radius:12px;padding:.8rem 1rem;text-decoration:none;border:1px solid transparent;cursor:pointer;transition:all .2s;font-size:1rem}
.btn-primary{background:var(--brand);color:var(--brand-ink)}
.btn-primary:hover{filter:brightness(.96);transform:translateY(-1px)}
.btn-outline{background:transparent;border-color:var(--border);color:var(--ink)}
.btn-outline:hover{background:var(--border);transform:translateY(-1px)}
.badge{display:inline-block;padding:.3rem .6rem;border-radius:999px;border:1px solid var(--border);background:#fff2ec;color:#7a341a;font-weight:700}
.kv{display:grid;grid-template-columns:160px 1fr;gap:.5rem .75rem;margin:.5rem 0}
.kv .k{color:var(--muted);font-weight:500}
.status-ok{background:#eaffef;border:1px solid #b7efc5;color:#1b6b33;border-radius:12px;padding:.65rem .8rem;display:flex;align-items:center;gap:.5rem}
.status-bad{background:#fff1f0;border:1px solid #f5c2c0;color:#7a1f1f;border-radius:12px;padding:.65rem .8rem;display:flex;align-items:center;gap:.5rem}
.status-warning{background:#fff7ed;border:1px solid #fed7aa;color:#9a3412;border-radius:12px;padding:.65rem .8rem;display:flex;align-items:center;gap:.5rem}
.alert{margin-top:.75rem;border-radius:12px;padding:.75rem 1rem;display:flex;align-items:center;gap:.5rem}
.alert-error{background:#fef2f2;border:1px solid #fecaca;color:#991b1b}
.alert-success{background:#f0fdf4;border:1px solid #bbf7d0;color:#166534}
.table{width:100%;border-collapse:separate;border-spacing:0 .5rem}
.table tr{background:var(--card)}
.table td{padding:.6rem .75rem;border-bottom:1px solid var(--border)}
.table .cap{color:var(--muted);font-weight:500}
.toast{position:fixed;right:1rem;bottom:1rem;background:var(--card);border:1px solid var(--border);padding:.75rem 1rem;border-radius:12px;box-shadow:0 8px 24px rgba(0,0,0,.15);z-index:999;display:flex;align-items:center;gap:.5rem;animation:slideIn .3s ease-out}
@keyframes slideIn{from{transform:translateX(100%);opacity:0}to{transform:translateX(0);opacity:1}}
.cap{color:var(--muted);font-size:.95rem}
hr.sep{border:none;border-top:1px solid var(--border);margin:.75rem 0}
.loading{opacity:.6;pointer-events:none}
.stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(120px,1fr));gap:.75rem;margin-bottom:1rem}
.stat-card{background:var(--card);border:1px solid var(--border);border-radius:8px;padding:.75rem;text-align:center}
.stat-number{font-size:1.5rem;font-weight:700;color:var(--brand)}
.stat-label{font-size:.85rem;color:var(--muted);margin-top:.25rem}
</style>

<main class="section">
  <div class="container">
    <div class="card">
      <h1>สถานะการรับเสื้อ</h1>
      <p class="lead">ค้นหาผู้สมัคร แล้วกด "ยืนยันการรับเสื้อ" ระบบจะบันทึกเวลาและชื่อผู้บันทึกอัตโนมัติ</p>

      <!-- Statistics -->
      <?php
      try {
          $total = $pdo->query("SELECT COUNT(*) FROM registrations")->fetchColumn();
          $received = $pdo->query("SELECT COUNT(*) FROM registrations WHERE received_at IS NOT NULL")->fetchColumn();
          $pending = $total - $received;
      } catch (Throwable $e) {
          $total = $received = $pending = 0;
      }
      ?>
      <div class="stats">
          <div class="stat-card">
              <div class="stat-number"><?= number_format($total) ?></div>
              <div class="stat-label">ผู้สมัครทั้งหมด</div>
          </div>
          <div class="stat-card">
              <div class="stat-number" style="color:var(--success)"><?= number_format($received) ?></div>
              <div class="stat-label">รับเสื้อแล้ว</div>
          </div>
          <div class="stat-card">
              <div class="stat-number" style="color:var(--warning)"><?= number_format($pending) ?></div>
              <div class="stat-label">รอรับเสื้อ</div>
          </div>
      </div>

      <!-- Toasts -->
      <?php if ($ok): ?>
        <div class="toast"><i class="fas fa-check-circle" style="color:var(--success)"></i> บันทึกการรับเสื้อเรียบร้อย</div>
      <?php endif; ?>
      <?php if ($from_scan): ?>
        <div class="toast" style="bottom:4.2rem"><i class="fas fa-qrcode" style="color:var(--info)"></i> สแกนสำเร็จ — กำลังแสดงผล</div>
      <?php endif; ?>
      <?php if ($error_type === 'already_received'): ?>
        <div class="toast" style="background:#fff7ed;border-color:#fed7aa;color:#9a3412;bottom:4.2rem">
          <i class="fas fa-exclamation-triangle" style="color:var(--warning)"></i> ผู้สมัครนี้ได้รับเสื้อแล้ว
        </div>
      <?php endif; ?>

      <!-- Search form -->
      <form class="section" method="get" action="pickup_status.php" autocomplete="off">
        <div class="form-grid">
          <div>
            <label for="field" class="cap">ค้นหาด้วย</label>
            <select name="field" id="field">
              <?php foreach ($fields as $k => $label): ?>
                <option value="<?= htmlspecialchars($k) ?>" <?= $k===$field?'selected':'' ?>>
                  <?= htmlspecialchars($label) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div>
            <label for="q" class="cap">คำค้นหา</label>
            <input type="text" name="q" id="q" placeholder="เช่น REG2025ABCD / 1052 / 0812345678"
                   value="<?= htmlspecialchars($q,ENT_QUOTES,'UTF-8') ?>">
          </div>
          <div>
            <button class="btn btn-outline" type="submit"><i class="fas fa-search"></i> ค้นหา</button>
          </div>
        </div>
        <p class="cap" style="margin:.25rem 0 0">
          หรือแนบพารามิเตอร์ <code>?code=REGCODE</code> จาก QR เพื่อเปิดผลลัพธ์ทันที
          <?php if ($from_scan): ?> • มาจากการสแกน<?php endif; ?>
        </p>
      </form>

      <!-- Search result / error -->
      <?php if ($err): ?>
        <div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($err) ?></div>
      <?php elseif ($reg): ?>
        <div class="row">
          <!-- ข้อมูลผู้สมัคร -->
          <div class="card">
            <h3>ข้อมูลผู้สมัคร</h3>
            <hr class="sep">
            <table class="table">
              <tr><td class="cap">ชื่อ-นามสกุล</td><td><strong><?= htmlspecialchars($reg['full_name'] ?? '-') ?></strong></td></tr>
              <tr><td class="cap">รหัสลงทะเบียน</td><td><?= htmlspecialchars($reg['reg_code'] ?? '-') ?></td></tr>
              <tr><td class="cap">เลขบิบ</td><td><?= htmlspecialchars($reg['bib_no'] ?? '-') ?></td></tr>
              <tr><td class="cap">เบอร์โทร</td><td><?= htmlspecialchars($reg['phone'] ?? '-') ?></td></tr>
              <tr><td class="cap">ระยะวิ่ง</td><td><?= htmlspecialchars($reg['distance'] ?? '-') ?></td></tr>
              <tr><td class="cap">ประเภทกลุ่ม</td><td><?= htmlspecialchars($reg['category'] ?? '-') ?></td></tr>
              <tr><td class="cap">ไซต์เสื้อ</td><td><?= htmlspecialchars($reg['shirt_size'] ?? '-') ?></td></tr>
              <tr><td class="cap">วิธีรับเสื้อ</td><td><?= htmlspecialchars($reg['receive_method'] ?? '-') ?></td></tr>
              <tr><td class="cap">สถานะชำระเงิน</td><td>
                <?php 
                $payment_status = $reg['payment_status'] ?? '';
                if ($payment_status === 'paid') {
                    echo '<span style="color:var(--success)"><i class="fas fa-check-circle"></i> ชำระแล้ว</span>';
                } elseif ($payment_status === 'pending') {
                    echo '<span style="color:var(--warning)"><i class="fas fa-clock"></i> รอชำระ</span>';
                } else {
                    echo htmlspecialchars($payment_status ?: '-');
                }
                ?>
              </td></tr>
            </table>
          </div>

          <!-- สถานะรับเสื้อ -->
          <div class="card">
            <h3>สถานะการรับเสื้อ</h3>
            <hr class="sep">

            <?php if (!empty($reg['received_at'])): ?>
              <div class="status-ok"><i class="fas fa-check-circle"></i> รับเสื้อแล้ว</div>
              <div class="kv">
                <div class="k">เวลา</div><div><?= htmlspecialchars($reg['received_at']) ?></div>
                <div class="k">ผู้บันทึก</div><div><?= htmlspecialchars($reg['received_by_name'] ?: '-') ?></div>
              </div>
              <p class="cap" style="margin-top:.5rem"><i class="fas fa-info-circle"></i> หากต้องแก้ไข ให้ผู้ดูแลระบบดำเนินการ</p>

            <?php else: ?>
              <div class="status-bad"><i class="fas fa-times-circle"></i> ยังไม่รับเสื้อ</div>

              <!-- ปุ่มยืนยัน (manual) / รองรับ auto-mark -->
              <form id="markForm" method="post" style="margin-top:.75rem"
                    <?= ($from_scan && $auto_mark && $can_auto) ? 'data-auto="1"' : '' ?>
                    onsubmit="return confirm('ยืนยันการรับเสื้อให้ผู้สมัครนี้?');">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="mark_receive">
                <input type="hidden" name="id" value="<?= (int)$reg['id'] ?>">
                <button class="btn btn-primary" type="submit" id="markBtn">
                  <i class="fas fa-tshirt"></i> ยืนยันการรับเสื้อ
                </button>
              </form>

              <?php if (empty($_SESSION['user_id'])): ?>
                <div class="status-warning" style="margin-top:.75rem">
                  <i class="fas fa-user-lock"></i> ยังไม่ได้ล็อกอิน — ระบบจะบันทึกผู้บันทึกเป็น <strong>system</strong>
                </div>
              <?php else: ?>
                <p class="cap" style="margin-top:.5rem"><i class="fas fa-user-check"></i> ผู้บันทึก: <strong><?= htmlspecialchars($_SESSION['name'] ?? ('user#'.($_SESSION['user_id']??''))) ?></strong></p>
                <?php if ($from_scan && !$can_auto): ?>
                  <p class="cap" style="margin-top:.25rem"><i class="fas fa-info-circle"></i> ต้องเป็นสิทธิ์ <strong>admin/staff</strong> จึงจะบันทึกอัตโนมัติ</p>
                <?php endif; ?>
              <?php endif; ?>

            <?php endif; ?>
          </div>
        </div>
      <?php endif; ?>

    </div>
  </div>
</main>

<script>
// โฟกัสช่องค้นหาเมื่อโหลด
document.addEventListener('DOMContentLoaded', function(){
  var q = document.getElementById('q');
  if (q && !q.value) { q.focus(); }

  // Auto-submit กรณีมาจาก scan.php + ขอ auto_mark + สิทธิ์เพียงพอ + ยังไม่รับเสื้อ
  var f = document.getElementById('markForm');
  if (f && f.dataset.auto === '1') {
    // หน่วงให้ UI แสดงก่อนเล็กน้อย
    setTimeout(function(){
      if (typeof f.requestSubmit === 'function') f.requestSubmit(); else f.submit();
    }, 500);
  }

  // ซ่อน toast อัตโนมัติหลัง 4 วินาที
  setTimeout(function(){
    document.querySelectorAll('.toast').forEach(function(t){ 
      t.style.transition='opacity .4s'; 
      t.style.opacity='0'; 
      setTimeout(function(){ t.remove(); }, 400); 
    });
  }, 4000);

  // Loading state สำหรับปุ่ม
  var markBtn = document.getElementById('markBtn');
  if (markBtn) {
    markBtn.addEventListener('click', function() {
      this.classList.add('loading');
      this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> กำลังบันทึก...';
    });
  }

  // Keyboard shortcuts
  document.addEventListener('keydown', function(e) {
    if (e.ctrlKey || e.metaKey) {
      if (e.key === 'k') {
        e.preventDefault();
        q.focus();
      }
    }
  });
});
</script>

<?php include 'footer.php'; ?>
