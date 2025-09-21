```php
<?php
/**
 * index.php — EDU RUNNING 2025 (Enhanced Single-File Version v2.1)
 * - Pastel orange theme with soft gradients, auto dark mode
 * - Semantic structure (<header>, <main>, <section>) + enhanced a11y
 * - Stable countdown with fade reload, smooth animations
 * - Resilient stats and auto-scrolling sponsor band
 * - Modern UI/UX with vibrant, intuitive design
 * - All CSS and JS embedded in a single file
 */

require_once 'db_connect.php';
date_default_timezone_set('Asia/Bangkok');

/* -----------------------------
   SETTINGS HELPER (resilient)
------------------------------*/
if (!function_exists('setting')) {
    function setting(string $key, $default = '') {
        if (function_exists('get_setting')) return get_setting($key, $default);
        global $pdo;
        try {
            $stmt = $pdo->prepare("SELECT `value` FROM `settings` WHERE `key`=:k LIMIT 1");
            $stmt->execute([':k' => $key]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ? $row['value'] : $default;
        } catch (Throwable $e) {
            error_log("Setting fetch failed for key '$key': " . $e->getMessage());
            return $default;
        }
    }
}

/* -----------------------------
   CONFIGURATION & PHASE
------------------------------*/
class EventConfig {
    public $reg_enabled, $start_at, $end_at, $event_date;
    public $phase, $phase_text, $targetDT, $target_iso;
    public $event_th, $start_th, $end_th;

    public function __construct() {
        $this->reg_enabled = setting('registration_enabled', '1') === '1';
        $this->start_at = setting('registration_start_at', '');
        $this->end_at = setting('registration_end_at', '');
        $this->event_date = setting('event_date', date('Y-m-d'));
        $this->determinePhase();
        $this->formatDates();
    }

    private function determinePhase() {
        $now = new DateTime('now');
        $start = $this->dt($this->start_at);
        $end = $this->dt($this->end_at);

        if (!$this->reg_enabled) {
            $this->phase = 'disabled';
        } elseif ($start && $now < $start) {
            $this->phase = 'before';
        } elseif ($end && $now > $end) {
            $this->phase = 'closed';
        } else {
            $this->phase = 'open';
        }

        if ($this->phase === 'before') {
            $this->targetDT = $start;
            $this->phase_text = 'จะเปิดรับสมัครในอีก';
        } elseif ($this->phase === 'open') {
            $this->targetDT = $end;
            $this->phase_text = 'จะปิดรับสมัครในอีก';
        } elseif ($this->phase === 'closed') {
            $this->targetDT = $end ?: new DateTime('now');
            $this->phase_text = 'ปิดรับสมัครแล้ว';
        } else {
            $this->targetDT = $end ?: new DateTime('now');
            $this->phase_text = 'ปิดรับสมัครชั่วคราว';
        }
    }

    private function formatDates() {
        $this->target_iso = ($this->targetDT instanceof DateTime) ? $this->targetDT->format('Y-m-d\TH:i:s') : '';
        $this->event_th = $this->th($this->dt($this->event_date));
        $this->start_th = $this->th($this->dt($this->start_at));
        $this->end_th = $this->th($this->dt($this->end_at));
    }

    private function dt($s) {
        if (!$s) return null;
        try {
            return new DateTime($s);
        } catch (Throwable $e) {
            error_log("Date parse failed for '$s': " . $e->getMessage());
            return null;
        }
    }

    private function th($dt) {
        if (!$dt) return '-';
        $y = (int)$dt->format('Y') + 543;
        return $dt->format('d/m/') . $y;
    }
}

/* -----------------------------
   STATS (resilient queries)
------------------------------*/
class EventStats {
    public $total = 0, $paid = 0, $revenue = 0.0, $payment_rate = 0;

    public function __construct(PDO $pdo) {
        $this->fetch($pdo);
        $this->payment_rate = $this->total > 0 ? round(($this->paid / $this->total) * 100) : 0;
    }

    private function tableExists(PDO $pdo, string $t): bool {
        try {
            $q = $pdo->prepare("SHOW TABLES LIKE :t");
            $q->execute([':t' => $t]);
            return (bool)$q->rowCount();
        } catch (Throwable $e) {
            error_log("Table check failed for '$t': " . $e->getMessage());
            return false;
        }
    }

    private function fetch(PDO $pdo) {
        if (!$this->tableExists($pdo, 'registrations')) return;
        try {
            $this->total = (int)($pdo->query("SELECT COUNT(*) c FROM registrations")->fetch(PDO::FETCH_ASSOC)['c'] ?? 0);
        } catch (Throwable $e) {
            error_log("Total fetch failed: " . $e->getMessage());
        }
        try {
            $this->paid = (int)($pdo->query("SELECT COUNT(*) c FROM registrations WHERE payment_status='paid'")->fetch(PDO::FETCH_ASSOC)['c'] ?? 0);
        } catch (Throwable $e) {
            error_log("Paid fetch failed: " . $e->getMessage());
        }
        try {
            $this->revenue = (float)($pdo->query("SELECT COALESCE(SUM(payment_amount),0) s FROM registrations WHERE payment_status IN ('awaiting_verification','paid')")->fetch(PDO::FETCH_ASSOC)['s'] ?? 0.0);
        } catch (Throwable $e) {
            error_log("Revenue fetch failed: " . $e->getMessage());
        }
    }
}

/* -----------------------------
   UI HELPERS
------------------------------*/
function renderButton($phase, $href, $text, $icon, $disabled = false) {
    $disabledAttr = $disabled ? ' disabled aria-disabled="true"' : '';
    $kind = $disabled ? 'btn-ghost' : ($phase === 'open' ? 'btn-primary' : 'btn-outline');
    return sprintf(
        '<a href="%s" class="btn %s" role="button"%s><i class="fas fa-%s" aria-hidden="true"></i> %s</a>',
        htmlspecialchars($href, ENT_QUOTES, 'UTF-8'),
        $kind,
        $disabledAttr,
        htmlspecialchars($icon, ENT_QUOTES, 'UTF-8'),
        htmlspecialchars($text, ENT_QUOTES, 'UTF-8')
    );
}

function renderPhaseMessage($phase, $start_th, $end_th) {
    $out = '';
    if ($start_th || $end_th) {
        $out .= sprintf(
            '<p class="meta"><i class="fas fa-calendar-day" aria-hidden="true"></i> ช่วงรับสมัคร: %s – %s</p>',
            htmlspecialchars($start_th, ENT_QUOTES, 'UTF-8'),
            htmlspecialchars($end_th, ENT_QUOTES, 'UTF-8')
        );
    }
    if ($phase === 'disabled') {
        $out .= '<div class="alert alert-warn"><i class="fas fa-exclamation-triangle" aria-hidden="true"></i> ปิดรับสมัครชั่วคราวโดยผู้ดูแล</div>';
    } elseif ($phase === 'closed') {
        $out .= '<div class="alert alert-error"><i class="fas fa-times-circle" aria-hidden="true"></i> ปิดรับสมัครแล้ว</div>';
    }
    return $out;
}

/* -----------------------------
   INIT + LAYOUT
------------------------------*/
$config = new EventConfig();
$stats = new EventStats($pdo);

include 'header.php';
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EDU RUNNING 2025 - ตุ้มโฮม ครูชวนวิ่ง</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg: #ffffff;
            --card: #fef7f0;
            --ink: #1e293b;
            --muted: #6b7280;
            --border: #e5e7eb;
            --brand-50: #fef7f0;
            --brand-100: #fdecd4;
            --brand-200: #fbd7a8;
            --brand-300: #f8b870;
            --brand-400: #f59538;
            --brand-500: #f37a1a;
            --brand-600: #e05d0e;
            --primary: var(--brand-300);
            --primary-ink: #1e293b;
            --hero-grad: linear-gradient(135deg, rgba(254,247,240,0.95), rgba(255,255,255,0.98));
            --card-shadow: 0 4px 6px -1px rgba(0,0,0,0.1), 0 2px 4px -1px rgba(0,0,0,0.06);
            --hover-shadow: 0 10px 15px -3px rgba(243,122,26,0.15), 0 4px 6px -2px rgba(243,122,26,0.1);
            --glow: 0 0 20px rgba(243,122,26,0.3);
        }

        @media (prefers-color-scheme: dark) {
            :root {
                --bg: #0f172a;
                --card: #1e293b;
                --ink: #f1f5f9;
                --muted: #94a3b8;
                --border: #334155;
                --hero-grad: linear-gradient(135deg, rgba(15,23,42,0.95), rgba(30,41,59,0.98));
            }
        }

        * {
            box-sizing: border-box;
        }

        html, body {
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Prompt', system-ui, sans-serif;
            background: var(--bg);
            color: var(--ink);
            line-height: 1.65;
            scroll-behavior: smooth;
            min-height: 100vh;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 1rem;
        }

        .section {
            padding: 4rem 0;
        }

        .section-sm {
            padding: 2rem 0;
        }

        h1, h2, h3 {
            letter-spacing: -0.02em;
            font-weight: 700;
        }

        h1 {
            font-size: clamp(2rem, 4.5vw, 3rem);
            margin: 0 0 0.75rem;
        }

        h2 {
            font-size: clamp(1.5rem, 3.5vw, 2rem);
            margin: 0 0 0.5rem;
        }

        .lead {
            font-size: 1.1rem;
            color: var(--muted);
            font-weight: 500;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            font-weight: 600;
            border-radius: 12px;
            padding: 0.75rem 1.25rem;
            text-decoration: none;
            transition: all 0.3s ease;
            border: 1px solid transparent;
            position: relative;
            overflow: hidden;
            font-size: 1rem;
        }

        .btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: left 0.5s ease;
        }

        .btn:hover::before {
            left: 100%;
        }

        .btn:focus-visible {
            outline: none;
            box-shadow: var(--hover-shadow), 0 0 0 3px rgba(243,122,26,0.2);
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--brand-300), var(--brand-400));
            color: var(--primary-ink);
        }

        .btn-primary:hover {
            background: linear-gradient(135deg, var(--brand-400), var(--brand-500));
            transform: translateY(-2px);
            box-shadow: var(--hover-shadow);
        }

        .btn-outline {
            background: transparent;
            border: 2px solid var(--brand-300);
            color: var(--brand-500);
        }

        .btn-outline:hover {
            background: var(--brand-300);
            color: var(--primary-ink);
            transform: translateY(-2px);
        }

        .btn-ghost {
            background: transparent;
            border: 2px solid var(--border);
            color: var(--muted);
            cursor: not-allowed;
            opacity: 0.6;
        }

        .card {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 16px;
            box-shadow: var(--card-shadow);
            transition: all 0.3s ease;
            position: relative;
        }

        .card:hover {
            transform: translateY(-3px);
            box-shadow: var(--hover-shadow);
        }

        .hero {
            position: relative;
            min-height: 70vh;
            display: flex;
            align-items: center;
            background: var(--hero-grad);
            overflow: hidden;
        }

        .hero-media {
            position: absolute;
            inset: 0;
            background: url('assets/pic/459599399_512158565109716_7905187474015143829_n.jpg') center/cover no-repeat;
            filter: saturate(1.1) contrast(1.1) brightness(0.9);
            opacity: 0.2;
            animation: heroFloat 20s ease-in-out infinite;
        }

        @keyframes heroFloat {
            0%, 100% { transform: scale(1) translateY(0); }
            50% { transform: scale(1.03) translateY(-10px); }
        }

        .hero-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
        }

        @media (max-width: 980px) {
            .hero-grid {
                grid-template-columns: 1fr;
                gap: 1rem;
            }
            .hero {
                min-height: auto;
                padding-top: 2rem;
            }
        }

        .count {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 0.75rem;
            margin-top: 1rem;
        }

        .count .kpi {
            border-radius: 12px;
            padding: 1rem;
            text-align: center;
            background: var(--card);
            border: 1px solid var(--border);
            transition: all 0.3s ease;
        }

        .count .kpi:hover {
            transform: translateY(-2px);
            box-shadow: var(--hover-shadow);
            border-color: var(--brand-300);
        }

        .count .num {
            font-size: 1.75rem;
            font-weight: 700;
            color: var(--primary);
        }

        .count .lab {
            font-size: 0.9rem;
            color: var(--muted);
            font-weight: 600;
        }

        @media (max-width: 520px) {
            .count {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        .meta {
            color: var(--muted);
            font-size: 0.95rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-weight: 500;
        }

        .meta i {
            color: var(--primary);
        }

        .alert {
            margin-top: 0.75rem;
            padding: 0.75rem 1rem;
            border-radius: 12px;
            border: 1px solid var(--border);
            animation: slideIn 0.5s ease-out;
        }

        @keyframes slideIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .alert-warn {
            background: rgba(248,184,112,0.1);
            color: var(--brand-700);
            border-left: 3px solid var(--brand-400);
        }

        .alert-error {
            background: rgba(239,68,68,0.1);
            color: #7a1f1f;
            border-left: 3px solid #dc2626;
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1rem;
            margin-top: 1.5rem;
        }

        .stat {
            padding: 1.25rem;
            border-radius: 12px;
            border: 1px solid var(--border);
            background: var(--card);
            text-align: center;
            transition: all 0.3s ease;
        }

        .stat:hover {
            transform: translateY(-3px);
            box-shadow: var(--hover-shadow);
            border-color: var(--brand-300);
        }

        .stat .val {
            font-size: 1.75rem;
            font-weight: 700;
            color: var(--primary);
        }

        .stat .cap {
            font-size: 0.9rem;
            color: var(--muted);
            font-weight: 600;
        }

        @media (max-width: 900px) {
            .stats {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 520px) {
            .stats {
                grid-template-columns: 1fr;
            }
        }

        .video-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }

        .video-card {
            display: block;
            border-radius: 12px;
            overflow: hidden;
            border: 1px solid var(--border);
            background: var(--card);
            transition: all 0.3s ease;
        }

        .video-card:hover {
            transform: translateY(-3px);
            box-shadow: var(--hover-shadow);
            border-color: var(--brand-300);
        }

        .video-card img {
            width: 100%;
            height: 200px;
            object-fit: cover;
            transition: transform 0.3s ease;
        }

        .video-card:hover img {
            transform: scale(1.05);
        }

        .video-card .caption {
            padding: 0.75rem 1rem;
            font-weight: 600;
            background: var(--card);
        }

        @media (max-width: 720px) {
            .video-grid {
                grid-template-columns: 1fr;
            }
        }

        .sponsor-band {
            overflow: hidden;
            border-top: 1px solid var(--border);
            border-bottom: 1px solid var(--border);
            background: rgba(254,247,240,0.7);
        }

        .sponsor-band::before,
        .sponsor-band::after {
            content: '';
            position: absolute;
            top: 0;
            bottom: 0;
            width: 80px;
            z-index: 1;
            pointer-events: none;
        }

        .sponsor-band::before {
            left: 0;
            background: linear-gradient(90deg, var(--bg), transparent);
        }

        .sponsor-band::after {
            right: 0;
            background: linear-gradient(270deg, var(--bg), transparent);
        }

        .scroller {
            display: flex;
            gap: 1.5rem;
            padding: 1rem 0;
            width: max-content;
            animation: scroll-x 20s linear infinite;
        }

        .scroller img {
            height: 48px;
            width: auto;
            filter: grayscale(0.3);
            opacity: 0.9;
            transition: all 0.3s ease;
            border-radius: 8px;
            padding: 4px;
            background: rgba(255,255,255,0.7);
        }

        .scroller img:hover {
            filter: none;
            opacity: 1;
            transform: translateY(-2px);
            box-shadow: var(--hover-shadow);
        }

        @keyframes scroll-x {
            from { transform: translateX(0); }
            to { transform: translateX(-50%); }
        }

        @media (prefers-reduced-motion: reduce) {
            .scroller {
                animation: none;
            }
        }

        .stack {
            display: flex;
            flex-wrap: wrap;
            gap: 0.75rem;
        }

        .m0 {
            margin: 0;
        }

        .center {
            text-align: center;
        }

        .badge {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            background: var(--brand-100);
            color: var(--brand-600);
            padding: 0.5rem 0.75rem;
            border-radius: 999px;
            font-weight: 600;
            border: 1px solid var(--brand-200);
            transition: all 0.3s ease;
        }

        .badge:hover {
            transform: translateY(-2px);
            box-shadow: var(--hover-shadow);
        }

        .loading {
            opacity: 0;
            animation: fadeIn 0.6s ease-out forwards;
        }

        @keyframes fadeIn {
            to { opacity: 1; }
        }

        .sr-only {
            position: absolute;
            width: 1px;
            height: 1px;
            padding: 0;
            margin: -1px;
            overflow: hidden;
            clip: rect(0, 0, 0, 0);
            white-space: nowrap;
            border: 0;
        }

        *:focus-visible {
            outline: 2px solid var(--brand-300);
            outline-offset: 2px;
        }

        .gradient-text {
            background: linear-gradient(135deg, var(--brand-300), var(--brand-500));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
    </style>
</head>
<body data-phase="<?= htmlspecialchars($config->phase, ENT_QUOTES, 'UTF-8') ?>" data-target="<?= htmlspecialchars($config->target_iso, ENT_QUOTES, 'UTF-8') ?>">
    <header class="hero" role="banner">
        <div class="hero-media" aria-hidden="true"></div>
        <div class="container section-sm">
            <div class="hero-grid">
                <div class="card loading" style="padding:1.5rem">
                    <span class="badge" aria-label="แฮชแท็กงานวิ่ง">
                        <i class="fas fa-hashtag" aria-hidden="true"></i> EDURUNNING2025
                    </span>
                    <h1 class="m0">ตุ้มโฮม ครูชวนวิ่ง <span class="gradient-text">EDU RUNNING 2025</span></h1>
                    <p class="lead">
                        คณะศึกษาศาสตร์ มหาวิทยาลัยมหาสารคาม •
                        <strong class="gradient-text">FUN RUN 5.4 กม.</strong> |
                        <strong class="gradient-text">MINI 11.6 กม.</strong>
                    </p>

                    <div class="stack" role="group" aria-label="ลิงก์หลักของงาน">
                        <?php if ($config->phase === 'open'): ?>
                            <?= renderButton($config->phase, 'register.php', 'สมัครเข้าร่วม', 'running') ?>
                            <?= renderButton($config->phase, 'status.php', 'ตรวจสถานะ', 'search') ?>
                        <?php elseif ($config->phase === 'before'): ?>
                            <?= renderButton($config->phase, '#', 'สมัครเข้าร่วม (ยังไม่เปิด)', 'clock', true) ?>
                            <?= renderButton($config->phase, 'status.php', 'ตรวจสถานะ', 'search') ?>
                        <?php else: ?>
                            <?= renderButton($config->phase, '#', 'ปิดรับสมัคร', 'times-circle', true) ?>
                            <?= renderButton($config->phase, 'status.php', 'ตรวจสถานะ', 'search') ?>
                        <?php endif; ?>
                    </div>

                    <div class="meta" style="margin-top:1rem">
                        <i class="fas fa-bullhorn" aria-hidden="true"></i>
                        <span><?= htmlspecialchars($config->phase_text, ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                    <div class="count" aria-label="ตัวนับถอยหลัง">
                        <div class="kpi" aria-live="polite">
                            <div id="cd-day" class="num" aria-label="วัน">0</div>
                            <div class="lab">วัน</div>
                        </div>
                        <div class="kpi" aria-live="polite">
                            <div id="cd-hour" class="num" aria-label="ชั่วโมง">00</div>
                            <div class="lab">ชม.</div>
                        </div>
                        <div class="kpi" aria-live="polite">
                            <div id="cd-min" class="num" aria-label="นาที">00</div>
                            <div class="lab">นาที</div>
                        </div>
                        <div class="kpi" aria-live="polite">
                            <div id="cd-sec" class="num" aria-label="วินาที">00</div>
                            <div class="lab">วิ</div>
                        </div>
                    </div>

                    <div style="margin-top:1rem">
                        <?= renderPhaseMessage($config->phase, $config->start_th, $config->end_th) ?>
                    </div>
                </div>

                <div class="card loading" style="padding:1.5rem">
                    <div class="center">
                        <h2 class="m0">พบกันวันงาน <span class="gradient-text"><?= htmlspecialchars($config->event_th, ENT_QUOTES, 'UTF-8') ?></span></h2>
                        <p class="lead">ระบบสมัครออนไลน์ อัปสลิป ออก QR ยืนยัน รับเสื้อ และรายงาน .xlsx ครบ</p>
                        <?php if ($config->phase === 'open'): ?>
                            <a class="btn btn-primary" href="register.php">
                                <i class="fas fa-running" aria-hidden="true"></i> สมัครตอนนี้
                            </a>
                        <?php endif; ?>
                        <div style="margin-top:1rem;color:var(--muted)">
                            สถานะระบบ: <strong class="gradient-text">
                                <?= $config->phase === 'open' ? 'เปิดรับสมัคร' : 'ปิด/ยังไม่เปิด' ?>
                            </strong>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <main role="main">
        <section class="section">
            <div class="container">
                <div class="center">
                    <h2 class="gradient-text">สถิติการสมัคร</h2>
                    <p class="lead">อัปเดตล่าสุดจากระบบ</p>
                </div>
                <div class="stats">
                    <div class="stat">
                        <div class="val"><?= number_format((int)$stats->total) ?></div>
                        <div class="cap"><i class="fas fa-users" aria-hidden="true"></i> ผู้สมัครทั้งหมด</div>
                    </div>
                    <div class="stat">
                        <div class="val"><?= number_format((int)$stats->paid) ?></div>
                        <div class="cap"><i class="fas fa-coins" aria-hidden="true"></i> ชำระเงินแล้ว</div>
                    </div>
                    <div class="stat">
                        <div class="val"><?= number_format((float)$stats->revenue, 0) ?></div>
                        <div class="cap"><i class="fas fa-hand-holding-usd" aria-hidden="true"></i> รายได้ (บาท)</div>
                    </div>
                    <div class="stat">
                        <div class="val"><?= (int)$stats->payment_rate ?>%</div>
                        <div class="cap"><i class="fas fa-chart-line" aria-hidden="true"></i> อัตราการชำระ</div>
                    </div>
                </div>
            </div>
        </section>

        <section class="section" style="padding-top:0">
            <div class="container">
                <div class="card" style="padding:1.5rem">
                    <div class="container" style="padding:0">
                        <div style="display:grid;grid-template-columns:1.05fr .95fr;gap:1.5rem">
                            <div>
                                <h2 class="gradient-text">งานวิ่งเพื่อการศึกษา คืออะไร?</h2>
                                <p class="lead">
                                    ระดมทุนเพื่อกิจกรรมการเรียนรู้และทุนการศึกษา จัดโดยคณะศึกษาศาสตร์ มหาวิทยาลัยมหาสารคาม
                                    เปิดรับสมัครทั้งนิสิต-นักศึกษา บุคคลทั่วไป และ VIP
                                </p>
                                <p>
                                    เลือกวิ่ง <strong class="gradient-text">FUN RUN 5.4 กม.</strong> หรือ
                                    <strong class="gradient-text">MINI 11.6 กม.</strong> —
                                    สมัครออนไลน์ อัปโหลดสลิป ออกคิวอาร์โค้ด สแกนรับเสื้อ
                                    พิมพ์สติ๊กเกอร์จัดส่ง และส่งออก .xlsx ได้ในที่เดียว
                                </p>
                            </div>
                            <div>
                                <div class="video-grid">
                                    <a class="video-card" href="https://www.youtube.com/watch?v=Bypkt-X9R1c" target="_blank" rel="noreferrer" aria-label="ดูบรรยากาศงาน (ตัวอย่าง 1)">
                                        <img src="assets/pic/459560409_512137611778478_8625617431094713037_n.jpg" alt="บรรยากาศงาน ตัวอย่าง 1" loading="lazy">
                                        <div class="caption"><i class="fas fa-play-circle" aria-hidden="true"></i> บรรยากาศงาน (ตัวอย่าง)</div>
                                    </a>
                                    <a class="video-card" href="https://www.youtube.com/watch?v=XP9GCYqsf9Y" target="_blank" rel="noreferrer" aria-label="ดูบรรยากาศงาน (ตัวอย่าง 2)">
                                        <img src="assets/pic/459599399_512158565109716_7905187474015143829_n.jpg" alt="บรรยากาศงาน ตัวอย่าง 2" loading="lazy">
                                        <div class="caption"><i class="fas fa-play-circle" aria-hidden="true"></i> บรรยากาศงาน (ตัวอย่าง)</div>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="section-sm sponsor-band" aria-label="แถบผู้สนับสนุน">
            <div class="container" style="overflow:hidden">
                <div class="scroller" aria-hidden="true">
                    <img src="assets/pic/msu.png" alt="มหาวิทยาลัยมหาสารคาม" loading="lazy">
                    <img src="assets/pic/edu.png" alt="คณะศึกษาศาสตร์" loading="lazy">
                    <img src="assets/pic/Asset 2.png" alt="ผู้สนับสนุน 3" loading="lazy">
                    <img src="assets/pic/Asset 13X.png" alt="ผู้สนับสนุน 4" loading="lazy">
                    <img src="assets/pic/Asset 43X.png" alt="ผู้สนับสนุน 5" loading="lazy">
                    <img src="assets/pic/Asset 23X.png" alt="ผู้สนับสนุน 6" loading="lazy">
                    <img src="assets/pic/Asset 73X.png" alt="ผู้สนับสนุน 7" loading="lazy">
                    <img src="assets/pic/Asset 63X.png" alt="ผู้สนับสนุน 8" loading="lazy">
                    <img src="assets/pic/adithep.png" alt="ผู้สนับสนุน 9" loading="lazy">
                    <!-- Duplicate for seamless loop -->
                    <img src="assets/pic/msu.png" alt="มหาวิทยาลัยมหาสารคาม" loading="lazy">
                    <img src="assets/pic/edu.png" alt="คณะศึกษาศาสตร์" loading="lazy">
                    <img src="assets/pic/Asset 2.png" alt="ผู้สนับสนุน 3" loading="lazy">
                    <img src="assets/pic/Asset 13X.png" alt="ผู้สนับสนุน 4" loading="lazy">
                    <img src="assets/pic/Asset 43X.png" alt="ผู้สนับสนุน 5" loading="lazy">
                    <img src="assets/pic/Asset 23X.png" alt="ผู้สนับสนุน 6" loading="lazy">
                    <img src="assets/pic/Asset 73X.png" alt="ผู้สนับสนุน 7" loading="lazy">
                    <img src="assets/pic/Asset 63X.png" alt="ผู้สนับสนุน 8" loading="lazy">
                    <img src="assets/pic/adithep.png" alt="ผู้สนับสนุน 9" loading="lazy">
                </div>
            </div>
        </section>
    </main>

    <script>
        (function() {
            const phase = document.body.dataset.phase || '';
            const targetISO = document.body.dataset.target || '';
            const elements = {
                day: document.getElementById('cd-day'),
                hour: document.getElementById('cd-hour'),
                min: document.getElementById('cd-min'),
                sec: document.getElementById('cd-sec')
            };
            let reloaded = false;

            function pad(n) {
                return n < 10 ? '0' + n : '' + n;
            }

            function zero() {
                if (elements.day) {
                    elements.day.textContent = '0';
                    elements.hour.textContent = '00';
                    elements.min.textContent = '00';
                    elements.sec.textContent = '00';
                }
            }

            function initCountdown() {
                if (!targetISO || (phase !== 'before' && phase !== 'open')) {
                    zero();
                    return;
                }

                const target = new Date(targetISO.replace(' ', 'T')).getTime();
                if (isNaN(target)) {
                    zero();
                    return;
                }

                function tick() {
                    const now = Date.now();
                    const dist = target - now;

                    if (dist <= 0) {
                        clearInterval(timer);
                        zero();
                        if (!reloaded) {
                            reloaded = true;
                            document.body.style.transition = 'opacity 0.5s ease-in-out';
                            document.body.style.opacity = '0';
                            setTimeout(() => location.reload(), 500);
                        }
                        return;
                    }

                    const d = Math.floor(dist / (1000 * 60 * 60 * 24));
                    const h = Math.floor((dist % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
                    const m = Math.floor((dist % (1000 * 60 * 60)) / (1000 * 60));
                    const s = Math.floor((dist % (1000 * 60)) / 1000);

                    if (elements.day) {
                        elements.day.textContent = d;
                        elements.hour.textContent = pad(h);
                        elements.min.textContent = pad(m);
                        elements.sec.textContent = pad(s);
                    }
                }

                tick();
                const timer = setInterval(tick, 1000);
            }

            function initAnimations() {
                const elements = document.querySelectorAll('.loading');
                const observer = new IntersectionObserver((entries) => {
                    entries.forEach((entry, index) => {
                        if (entry.isIntersecting) {
                            setTimeout(() => {
                                entry.target.style.animationDelay = `${index * 0.1}s`;
                                entry.target.classList.add('fade-in');
                            }, index * 100);
                        }
                    });
                }, { threshold: 0.2 });

                elements.forEach(el => observer.observe(el));
            }

            function initAccessibility() {
                document.addEventListener('keydown', (e) => {
                    if (e.key === 'Tab') {
                        document.body.classList.add('keyboard-navigation');
                    }
                });

                document.addEventListener('mousedown', () => {
                    document.body.classList.remove('keyboard-navigation');
                });
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', () => {
                    initCountdown();
                    initAnimations();
                    initAccessibility();
                });
            } else {
                initCountdown();
                initAnimations();
                initAccessibility();
            }
        })();
    </script>
    <?php include 'footer.php'; ?>
</body>
</html>
```