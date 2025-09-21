<?php
/**
 * Pickup Live Monitor (v3.0, TV Mode)
 * - Real-time shirt pickup dashboard
 * - TV mode: fullscreen + auto paging
 */

require_once 'db_connect.php';
date_default_timezone_set('Asia/Bangkok');

/* ---------- Config ---------- */
const REFRESH_INTERVALS = [
  3000  => 'รีเฟรชทุก 3 วิ',
  5000  => 'รีเฟรชทุก 5 วิ',
  10000 => 'รีเฟรชทุก 10 วิ',
  0     => 'หยุดอัตโนมัติ',
];
const DEFAULT_REFRESH_INTERVAL = 5000;
const DEFAULT_PAGE_SIZE        = 100;
const MAX_PAGE_SIZE            = 500;
const DEFAULT_PAGE_DURATION    = 8000; // ms (TV auto page)

/* ---------- DB utils ---------- */
class DbUtil {
  private static $cols = null;
  public static function cols(PDO $pdo): array {
    if (self::$cols!==null) return self::$cols;
    $m = [];
    try {
      foreach ($pdo->query("SHOW COLUMNS FROM `registrations`") as $r) {
        $m[strtolower($r['Field'])] = true;
      }
    } catch (Throwable $e) { error_log($e->getMessage()); }
    return self::$cols = $m;
  }
  public static function has(string $name): bool {
    $c = self::cols($GLOBALS['pdo']);
    return isset($c[strtolower($name)]);
  }
}

/* ---------- Normalizer ---------- */
class Row {
  public static function pick($row, array $alts, $def=null) {
    foreach ($alts as $c) {
      if (array_key_exists($c,$row) && $row[$c]!=='' && $row[$c]!==null) return $row[$c];
      foreach ($row as $k=>$v) if (strcasecmp($k,$c)===0 && $v!=='') return $v;
    }
    return $def;
  }
  public static function truthy($v): bool {
    if ($v===null) return false;
    if (is_numeric($v)) return (int)$v>0;
    $t = strtolower(trim((string)$v));
    return in_array($t,['1','y','yes','true','t','picked','done','received','success','paid'],true);
  }
  public static function norm($r): array {
    $id   = self::pick($r,['id','reg_id'],null);
    $code = self::pick($r,['reg_code','code','runner_code','bib','bib_number'],null);
    if (!$code && $id!==null) $code = 'RID'.str_pad((string)$id,5,'0',STR_PAD_LEFT);

    $name = self::pick($r,['full_name','name','fullname'],null);
    if (!$name) {
      $fn = self::pick($r,['firstname','first_name','first'],'');
      $ln = self::pick($r,['lastname','last_name','last'],'');
      $name = trim("$fn $ln") ?: '-';
    }

    $size     = self::pick($r,['shirt_size','size','tshirt_size','shirt'],'-');
    $distance = self::pick($r,['distance','category','race','race_type','route'],'-');

    $payStatus = self::pick($r,['payment_status','paid_status','status_payment'],'unknown');
    $paid      = self::truthy($payStatus) || strtolower($payStatus)==='paid';

    $pickupFlag = self::pick($r,['pickup_status','receive_status','shirt_received','received'],null);
    $pickupAt   = self::pick($r,['pickup_at','received_at','shirt_received_at'],null);
    $picked     = self::truthy($pickupFlag) || (!empty($pickupAt) && $pickupAt!=='0000-00-00 00:00:00');

    return [
      'id'         => $id,
      'code'       => $code ?: '-',
      'name'       => $name,
      'size'       => $size ?: '-',
      'distance'   => $distance ?: '-',
      'paid'       => $paid,
      'pay_status' => (string)$payStatus,
      'picked'     => $picked,
      'pickup_at'  => $pickupAt,
    ];
  }
}

/* ---------- Stats ---------- */
class Stat {
  public static function calc(array $rows): array {
    $total = count($rows); $picked = 0; $recent=0; $now=time();
    foreach ($rows as $r) {
      if (!empty($r['picked'])) {
        $picked++;
        if (!empty($r['pickup_at'])) {
          $t = strtotime($r['pickup_at']);
          if ($t && ($now-$t)<=3600) $recent++;
        }
      }
    }
    return [
      'total'=>$total, 'picked'=>$picked, 'unpicked'=>max(0,$total-$picked),
      'picked_last_hour'=>$recent
    ];
  }
}

/* ---------- JSON API ---------- */
if (isset($_GET['mode'])&&$_GET['mode']==='json') {
  header('Content-Type: application/json; charset=utf-8');
  header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
  try {
    $status   = $_GET['status'] ?? 'all';
    $q        = trim($_GET['q'] ?? '');
    $pageSize = max(1, min(MAX_PAGE_SIZE,(int)($_GET['limit'] ?? DEFAULT_PAGE_SIZE)));
    $page     = max(1,(int)($_GET['page'] ?? 1));
    $offset   = ($page-1)*$pageSize;

    $cols = DbUtil::cols($pdo);
    $where=[]; $params=[];

    // Picked conditions
    $pickedConds=[]; $pickedTimeCol=null;
    foreach (['pickup_at','received_at','shirt_received_at'] as $tc) if (isset($cols[$tc])) { $pickedTimeCol=$tc; break; }
    foreach (['pickup_status','receive_status','shirt_received','received'] as $bc)
      if (isset($cols[$bc])) $pickedConds[]="LOWER(`$bc`) IN ('1','y','yes','true','picked','received')";
    if ($pickedTimeCol) $pickedConds[]="(`$pickedTimeCol` IS NOT NULL AND `$pickedTimeCol` <> '0000-00-00 00:00:00')";

    if ($status==='picked' && $pickedConds)      $where[]='('.implode(' OR ',$pickedConds).')';
    elseif ($status==='unpicked' && $pickedConds) $where[]='NOT ('.implode(' OR ',$pickedConds).')';

    // Search (SQL-side when possible)
    if ($q!=='') {
      $likeCols=[];
      foreach (['full_name','name','firstname','lastname','reg_code','code','runner_code','bib','bib_number','distance','category','race','race_type','route','shirt_size','size','tshirt_size','shirt'] as $c)
        if (isset($cols[$c])) $likeCols[]="`$c` LIKE :q";
      if ($likeCols) { $where[]='('.implode(' OR ',$likeCols).')'; $params[':q']='%'.$q.'%'; }
    }

    $order='ORDER BY ';
    if ($pickedTimeCol) $order.="(`$pickedTimeCol` IS NULL), `$pickedTimeCol` DESC, ";
    $order.=(isset($cols['id'])?'`id`':'1').' DESC';

    $sql='SELECT * FROM `registrations` '.($where?'WHERE '.implode(' AND ',$where).' ':'').$order.' LIMIT :lim OFFSET :off';
    $st=$pdo->prepare($sql);
    foreach($params as $k=>$v) $st->bindValue($k,$v);
    $st->bindValue(':lim',$pageSize,PDO::PARAM_INT);
    $st->bindValue(':off',$offset,PDO::PARAM_INT);
    $st->execute();
    $rows=$st->fetchAll(PDO::FETCH_ASSOC);

    $cntSql='SELECT COUNT(*) c FROM `registrations` '.($where?'WHERE '.implode(' AND ',$where):'');
    $totalRows=(int)$pdo->query($cntSql)->fetch()['c'];

    $norm=array_map([Row::class,'norm'],$rows);
    if ($q!=='' && strpos($sql,'LIKE :q')===false) {
      $qq=mb_strtolower($q);
      $norm=array_values(array_filter($norm,function($it)use($qq){
        $hay=mb_strtolower($it['name'].' '.$it['code'].' '.$it['distance'].' '.$it['size']);
        return mb_strpos($hay,$qq)!==false;
      }));
    }

    $stats=Stat::calc($norm);
    $pages=max(1,(int)ceil($totalRows/$pageSize));

    echo json_encode([
      'error'=>false,
      'data'=>$norm,
      'meta'=>array_merge($stats,[
        'page'=>$page,'pages'=>$pages,'limit'=>$pageSize,'total_rows'=>$totalRows,
        'server_time'=>date('Y-m-d H:i:s'),
      ]),
    ],JSON_UNESCAPED_UNICODE);
  } catch(Throwable $e) {
    http_response_code(500);
    echo json_encode(['error'=>true,'message'=>'โหลดข้อมูลล้มเหลว: '.$e->getMessage()],JSON_UNESCAPED_UNICODE);
  }
  exit;
}

/* ---------- UI ---------- */
$is_tv = isset($_GET['tv']) && $_GET['tv']=='1';
$init_interval = isset($_GET['interval']) ? (int)$_GET['interval'] : DEFAULT_REFRESH_INTERVAL;
$init_limit    = isset($_GET['limit']) ? (int)$_GET['limit'] : DEFAULT_PAGE_SIZE;
$init_page_dur = isset($_GET['page_dur']) ? (int)$_GET['page_dur'] : DEFAULT_PAGE_DURATION;
$init_status   = $_GET['status'] ?? 'all';
$init_q        = trim($_GET['q'] ?? '');

include 'header.php';
?>
<style>
:root{--brand:#ff6b35;--brand2:#ff8a65;--bg:#0f172a;--muted:#9ca3af}
body{font-family:'Prompt',sans-serif;background:linear-gradient(135deg,#0f172a,#1e293b,#334155);color:#fff;min-height:100vh}
.page-head{padding:40px 0;background:linear-gradient(135deg,rgba(255,107,53,.1),rgba(255,138,101,.05));border-bottom:1px solid rgba(255,255,255,.1)}
.page-head h1{font-weight:800;text-shadow:0 2px 4px rgba(0,0,0,.3)}
.badge-pill{display:inline-flex;gap:8px;align-items:center;border:1px solid rgba(255,255,255,.2);border-radius:999px;padding:12px 18px;background:linear-gradient(135deg,rgba(255,255,255,.1),rgba(255,255,255,.05));backdrop-filter:blur(10px)}
.badge-pill i{color:var(--brand);animation:pulse 2s infinite}
@keyframes pulse{0%,100%{opacity:1}50%{opacity:.7}}

.stat-card{background:linear-gradient(135deg,rgba(255,255,255,.08),rgba(255,255,255,.04));border:1px solid rgba(255,255,255,.15);border-radius:20px;padding:24px 20px;text-align:center}
.stat-card .num{font-size:2.2rem;font-weight:800;background:linear-gradient(135deg,var(--brand),var(--brand2));-webkit-background-clip:text;-webkit-text-fill-color:transparent}
.stat-card .lab{color:#d1d5db;font-size:.75rem;letter-spacing:1px;text-transform:uppercase}

.controls{background:linear-gradient(135deg,rgba(255,255,255,.08),rgba(255,255,255,.04));border:1px solid rgba(255,255,255,.15);border-radius:20px;padding:20px}
.controls .form-control{background:rgba(255,255,255,.12);border:1px solid rgba(255,255,255,.2);color:#fff;border-radius:12px}
.controls .form-control:focus{border-color:var(--brand);box-shadow:0 0 0 3px rgba(255,107,53,.2)}
.tab-btn{background:linear-gradient(135deg,rgba(255,255,255,.1),rgba(255,255,255,.05));border:1px solid rgba(255,255,255,.2);color:#fff;padding:10px 18px;border-radius:12px;margin-right:8px;cursor:pointer}
.tab-btn.active{background:linear-gradient(135deg,var(--brand),var(--brand2));border-color:transparent;box-shadow:0 4px 15px rgba(255,107,53,.3)}

.table-wrap{background:linear-gradient(135deg,rgba(255,255,255,.08),rgba(255,255,255,.04));border:1px solid rgba(255,255,255,.15);border-radius:20px}
.table thead th{background:linear-gradient(135deg,rgba(255,255,255,.08),rgba(255,255,255,.04));border-bottom-color:rgba(255,255,255,.15);color:#e5e7eb;text-transform:uppercase;font-size:.85rem}
.table tbody td{color:#fff;border-top-color:rgba(255,255,255,.08);vertical-align:middle}
.table tbody tr:hover{background:rgba(255,255,255,.05)}
.badge-status{padding:6px 12px;border-radius:999px;font-size:.8rem;font-weight:600}
.badge-paid{background:linear-gradient(135deg,rgba(34,197,94,.2),rgba(34,197,94,.1));color:#86efac;border:1px solid rgba(34,197,94,.4)}
.badge-unpaid{background:linear-gradient(135deg,rgba(148,163,184,.2),rgba(148,163,184,.1));color:#cbd5e1;border:1px solid rgba(148,163,184,.35)}
.badge-picked{background:linear-gradient(135deg,rgba(59,130,246,.2),rgba(59,130,246,.1));color:#bfdbfe;border:1px solid rgba(59,130,246,.35)}
.badge-unpicked{background:linear-gradient(135deg,rgba(239,68,68,.2),rgba(239,68,68,.1));color:#fecaca;border:1px solid rgba(239,68,68,.35)}
.code{font-weight:800;font-family:'Courier New',monospace;background:rgba(255,255,255,.1);border:1px solid rgba(255,255,255,.15);padding:4px 8px;border-radius:6px}
.name{font-weight:700}
.size{font-weight:700;color:#fca5a5;background:rgba(252,165,165,.1);border:1px solid rgba(252,165,165,.2);padding:4px 8px;border-radius:6px}
.dist{font-weight:600;color:#fde68a;background:rgba(253,230,138,.1);border:1px solid rgba(253,230,138,.2);padding:4px 8px;border-radius:6px}
.time{color:#93c5fd;font-family:'Courier New',monospace;background:rgba(147,197,253,.1);border:1px solid rgba(147,197,253,.2);padding:4px 8px;border-radius:6px}
.footer-note{color:#9ca3af;font-size:.9rem;background:linear-gradient(135deg,rgba(255,255,255,.05),rgba(255,255,255,.02));border:1px solid rgba(255,255,255,.08);border-radius:12px;padding:16px}

/* TV mode */
.tv-mode .page-head{padding:12px 0}
.tv-mode .page-head h1{font-size:1.5rem}
.tv-overlay{
  position:fixed;top:12px;right:12px;z-index:9999;
  display:flex;gap:8px;align-items:center;
  background:rgba(0,0,0,.35);backdrop-filter:blur(8px);
  border:1px solid rgba(255,255,255,.15);border-radius:12px;padding:6px 8px
}
.tv-btn{border:none;border-radius:10px;padding:8px 10px;color:#fff;cursor:pointer;
  background:linear-gradient(135deg,rgba(255,255,255,.12),rgba(255,255,255,.06))}
.tv-btn:hover{background:linear-gradient(135deg,rgba(255,255,255,.18),rgba(255,255,255,.1))}
.tv-badge{padding:6px 10px;border-radius:999px;background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.15)}
.tv-table .table thead th{font-size:1.1rem}
.tv-table .table tbody td{font-size:1.3rem;padding:18px 14px}
.tv-table .code,.tv-table .time{font-size:1.2rem}
.tv-table .badge-status{font-size:1rem}
.tv-stats .stat-card .num{font-size:3rem}
</style>

<div class="page-head <?= $is_tv ? 'tv-mode' : '' ?>">
  <div class="container d-flex align-items-center justify-content-between">
    <h1 class="mb-0">สถานะการรับเสื้อ <span style="color:var(--brand)">เรียลไทม์</span></h1>
    <div class="d-flex align-items-center gap-2">
      <div class="badge-pill"><i class="fas fa-broadcast-tower"></i> อัปเดตอัตโนมัติทุก <strong id="refreshSec"><?= (int)($init_interval/1000) ?></strong> วิ</div>
      <?php if(!$is_tv): ?>
        <a class="btn btn-sm btn-light ml-2" href="pickup_live.php?tv=1&interval=<?= $init_interval ?>&limit=<?= $init_limit ?>&page_dur=<?= $init_page_dur ?>&status=<?= htmlspecialchars($init_status) ?>&q=<?= urlencode($init_q) ?>">
          <i class="fas fa-tv mr-1"></i> TV Mode
        </a>
      <?php endif; ?>
    </div>
  </div>
</div>

<div class="container my-4 <?= $is_tv ? 'tv-stats' : '' ?>">
  <!-- Stats -->
  <div class="row g-3">
    <div class="col-6 col-md-3"><div class="stat-card"><div class="num" id="mTotal">0</div><div class="lab">ทั้งหมด</div></div></div>
    <div class="col-6 col-md-3"><div class="stat-card"><div class="num" id="mPicked">0</div><div class="lab">รับแล้ว</div></div></div>
    <div class="col-6 col-md-3"><div class="stat-card"><div class="num" id="mUnpicked">0</div><div class="lab">ยังไม่รับ</div></div></div>
    <div class="col-6 col-md-3"><div class="stat-card"><div class="num" id="mRecent">0</div><div class="lab">รับใน 1 ชม.</div></div></div>
  </div>

  <!-- Controls (hidden in TV) -->
  <?php if(!$is_tv): ?>
  <div class="controls mt-4">
    <div class="row g-2 align-items-center">
      <div class="col-md-5 mb-2"><input type="text" id="q" class="form-control" placeholder="ค้นหา: ชื่อ / CODE / ระยะ / ไซส์" value="<?= htmlspecialchars($init_q) ?>"></div>
      <div class="col-md-5 mb-2">
        <button class="tab-btn <?= $init_status==='all' ? 'active':'' ?>" data-status="all">ทั้งหมด</button>
        <button class="tab-btn <?= $init_status==='picked' ? 'active':'' ?>" data-status="picked">รับแล้ว</button>
        <button class="tab-btn <?= $init_status==='unpicked' ? 'active':'' ?>" data-status="unpicked">ยังไม่รับ</button>
      </div>
      <div class="col-md-2 mb-2 text-md-right">
        <select id="interval" class="form-control">
          <?php foreach(REFRESH_INTERVALS as $v=>$label): ?>
            <option value="<?= $v ?>" <?= $v===$init_interval?'selected':'' ?>><?= $label ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
  </div>
  <?php else: ?>
  <!-- TV overlay controls -->
  <div class="tv-overlay">
    <span class="tv-badge"><i class="fas fa-tv mr-1"></i> TV</span>
    <button class="tv-btn" id="tvFullscreen" title="Fullscreen (F)"><i class="fas fa-expand"></i></button>
    <button class="tv-btn" id="tvPlay" title="Pause/Play (Space / P)"><i class="fas fa-pause"></i></button>
    <button class="tv-btn" id="tvPrev" title="Prev page (←)"><i class="fas fa-chevron-left"></i></button>
    <span class="tv-badge" id="tvPageInfo">หน้า 1/1</span>
    <button class="tv-btn" id="tvNext" title="Next page (→)"><i class="fas fa-chevron-right"></i></button>
    <span class="tv-badge">ทุก <span id="tvDurSec"><?= (int)($init_page_dur/1000) ?></span> วิ</span>
    <button class="tv-btn" id="tvFaster" title="เร็วขึ้น (+)"><i class="fas fa-plus"></i></button>
    <button class="tv-btn" id="tvSlower" title="ช้าลง (-)"><i class="fas fa-minus"></i></button>
    <button class="tv-btn" id="tvReload" title="รีโหลดทันที (R)"><i class="fas fa-sync"></i></button>
  </div>
  <?php endif; ?>

  <!-- Table -->
  <div class="table-wrap mt-3 <?= $is_tv ? 'tv-table' : '' ?>">
    <div class="table-responsive">
      <table class="table table-hover mb-0">
        <thead>
          <tr>
            <th style="width:110px">เวลา</th>
            <th style="width:140px">สถานะรับ</th>
            <th style="width:130px" class="<?= $is_tv ? 'd-none d-md-table-cell' : '' ?>">ชำระเงิน</th>
            <th style="width:160px">CODE</th>
            <th>ชื่อ</th>
            <th style="width:120px">ไซส์</th>
            <th style="width:160px">ระยะ</th>
          </tr>
        </thead>
        <tbody id="tbody">
          <tr><td colspan="7" class="text-center text-muted py-4"><i class="fas fa-spinner fa-spin mr-2"></i>กำลังโหลดข้อมูล…</td></tr>
        </tbody>
      </table>
    </div>

    <!-- Pager (hidden in TV) -->
    <?php if(!$is_tv): ?>
    <div class="d-flex align-items-center justify-content-between mt-2">
      <div>แถวต่อหน้า:
        <select id="limit" class="form-control" style="display:inline-block;width:auto">
          <option <?= $init_limit==50?'selected':'' ?>>50</option>
          <option <?= $init_limit==100?'selected':'' ?>>100</option>
          <option <?= $init_limit==200?'selected':'' ?>>200</option>
          <option <?= $init_limit==500?'selected':'' ?>>500</option>
        </select>
      </div>
      <div>
        <button class="btn" id="prevBtn">&laquo; ก่อนหน้า</button>
        <span id="pageInfo">หน้า 1 / 1</span>
        <button class="btn" id="nextBtn">ถัดไป &raquo;</button>
      </div>
    </div>
    <?php endif; ?>
  </div>

  <div class="mt-3 footer-note <?= $is_tv ? 'd-none' : '' ?>">
    <i class="fas fa-info-circle mr-1"></i>
    แดชบอร์ดนี้อ่านอย่างเดียว แนะนำใช้ <code>scan.php</code> เพื่อบันทึกรับจริง แล้วข้อมูลจะอัปเดตที่นี่อัตโนมัติ
  </div>
</div>

<script>
class PickupLive {
  constructor(opts){
    this.el = this.$();
    this.state = {
      status: opts.status || 'all',
      page: 1, pages: 1,
      limit: opts.limit,
      loading: false
    };
    this.ctrl = null; this.timer=null;
    this.isTV = !!opts.isTV;
    this.pageDur = opts.pageDur;
    this.bind(opts);
    this.load();
    this.auto(opts.interval);
  }
  $(){
    return {
      tbody: document.getElementById('tbody'),
      q: document.getElementById('q'),
      mTotal: document.getElementById('mTotal'),
      mPicked: document.getElementById('mPicked'),
      mUnpicked: document.getElementById('mUnpicked'),
      mRecent: document.getElementById('mRecent'),
      interval: document.getElementById('interval'),
      refreshSec: document.getElementById('refreshSec'),
      prev: document.getElementById('prevBtn'),
      next: document.getElementById('nextBtn'),
      pageInfo: document.getElementById('pageInfo'),
      limit: document.getElementById('limit'),
      // TV
      tvPageInfo: document.getElementById('tvPageInfo'),
      tvFullscreen: document.getElementById('tvFullscreen'),
      tvPlay: document.getElementById('tvPlay'),
      tvPrev: document.getElementById('tvPrev'),
      tvNext: document.getElementById('tvNext'),
      tvReload: document.getElementById('tvReload'),
      tvFaster: document.getElementById('tvFaster'),
      tvSlower: document.getElementById('tvSlower'),
      tvDurSec: document.getElementById('tvDurSec'),
    };
  }
  bind(opts){
    if (!this.isTV) {
      document.querySelectorAll('.tab-btn').forEach(b=>{
        b.addEventListener('click',()=>{
          document.querySelectorAll('.tab-btn').forEach(x=>x.classList.remove('active'));
          b.classList.add('active');
          this.state.status = b.getAttribute('data-status');
          this.state.page=1; this.load();
        });
      });
      let t=null;
      if (this.el.q) this.el.q.addEventListener('input', ()=>{
        clearTimeout(t); t=setTimeout(()=>{this.state.page=1; this.load();},300);
      });
      if (this.el.interval) this.el.interval.addEventListener('change', ()=>{
        const ms=parseInt(this.el.interval.value,10)||0; this.auto(ms);
      });
      if (this.el.prev) this.el.prev.addEventListener('click', ()=>{ if(this.state.page>1){this.state.page--; this.load();} });
      if (this.el.next) this.el.next.addEventListener('click', ()=>{ if(this.state.page<this.state.pages){this.state.page++; this.load();} });
      if (this.el.limit) this.el.limit.addEventListener('change', ()=>{
        this.state.limit=parseInt(this.el.limit.value,10)||<?= DEFAULT_PAGE_SIZE ?>; this.state.page=1; this.load();
      });
    } else {
      // TV controls
      const goFS = ()=>{ if(!document.fullscreenElement) document.documentElement.requestFullscreen().catch(()=>{}); else document.exitFullscreen().catch(()=>{}); };
      if (this.el.tvFullscreen) this.el.tvFullscreen.addEventListener('click', goFS);
      const playIcon = ()=> this.el.tvPlay && (this.el.tvPlay.innerHTML = this._autoPage ? '<i class="fas fa-pause"></i>' : '<i class="fas fa-play"></i>');
      if (this.el.tvPlay) this.el.tvPlay.addEventListener('click', ()=>{ this.toggleAutoPage(); playIcon(); });
      if (this.el.tvPrev) this.el.tvPrev.addEventListener('click', ()=>{ this.prevPage(); });
      if (this.el.tvNext) this.el.tvNext.addEventListener('click', ()=>{ this.nextPage(); });
      if (this.el.tvReload) this.el.tvReload.addEventListener('click', ()=>{ this.load(true); });
      if (this.el.tvFaster) this.el.tvFaster.addEventListener('click', ()=>{ this.setPageDur(Math.max(3000, this.pageDur-1000)); });
      if (this.el.tvSlower) this.el.tvSlower.addEventListener('click', ()=>{ this.setPageDur(this.pageDur+1000); });

      document.addEventListener('keydown',(e)=>{
        if (e.key==='f' || e.key==='F') goFS();
        else if (e.key===' ' || e.key==='p' || e.key==='P') { e.preventDefault(); this.toggleAutoPage(); playIcon(); }
        else if (e.key==='ArrowRight') this.nextPage();
        else if (e.key==='ArrowLeft')  this.prevPage();
        else if (e.key==='+' || e.key==='=') this.setPageDur(Math.max(3000, this.pageDur-1000));
        else if (e.key==='-' || e.key==='_') this.setPageDur(this.pageDur+1000);
        else if (e.key==='r' || e.key==='R') this.load(true);
      });
      this._autoPage = true;
      playIcon();
      this._autoPageTimer = setInterval(()=>this.nextPage(), this.pageDur);
    }
  }
  setPageDur(ms){ this.pageDur=ms; if(this.el.tvDurSec) this.el.tvDurSec.textContent = Math.round(ms/1000); if(this._autoPageTimer){ clearInterval(this._autoPageTimer); this._autoPageTimer=setInterval(()=>this.nextPage(), this.pageDur);} }
  toggleAutoPage(){ this._autoPage = !this._autoPage; if (this._autoPage) { this._autoPageTimer && clearInterval(this._autoPageTimer); this._autoPageTimer=setInterval(()=>this.nextPage(), this.pageDur);} else { this._autoPageTimer && clearInterval(this._autoPageTimer); } }
  prevPage(){ if(this.state.page>1){ this.state.page--; this.load(); } else { this.state.page=this.state.pages; this.load(); } }
  nextPage(){ if(this.state.page<this.state.pages){ this.state.page++; this.load(); } else { this.state.page=1; this.load(); } }
  fmtTime(s){ if(!s||s==='0000-00-00 00:00:00') return '-'; const d=new Date(s.replace(' ','T')); if(isNaN(d))return '-'; const p=n=>n<10?'0'+n:n; return p(d.getHours())+':'+p(d.getMinutes()); }
  tr(r){
    return `<tr>
      <td class="time">${r.picked? this.fmtTime(r.pickup_at) : '-'}</td>
      <td>${r.picked? '<span class="badge-status badge-picked">รับแล้ว</span>' : '<span class="badge-status badge-unpicked">ยังไม่รับ</span>'}</td>
      <td class="<?= $is_tv ? 'd-none d-md-table-cell' : '' ?>">${r.paid? '<span class="badge-status badge-paid">ชำระแล้ว</span>' : '<span class="badge-status badge-unpaid">ยังไม่ชำระ</span>'}</td>
      <td class="code">${r.code||'-'}</td>
      <td class="name">${r.name||'-'}</td>
      <td class="size">${r.size||'-'}</td>
      <td class="dist">${r.distance||'-'}</td>
    </tr>`;
  }
  async load(force=false){
    if (this.state.loading) return;
    this.state.loading=true;

    if (this.ctrl) this.ctrl.abort();
    this.ctrl = new AbortController();

    try{
      const p = new URLSearchParams();
      p.set('mode','json');
      p.set('status', this.state.status);
      p.set('page', this.state.page);
      p.set('limit', this.state.limit);
      const qEl = this.el.q; const q = qEl ? qEl.value.trim() : '<?= htmlspecialchars($init_q) ?>';
      if (q!=='') p.set('q', q);

      const res = await fetch(`pickup_live.php?${p.toString()}`, {cache:'no-store',headers:{'X-Requested-With':'XMLHttpRequest'},signal:this.ctrl.signal});
      if (!res.ok) throw new Error(`HTTP ${res.status} ${res.statusText}`);
      const j = await res.json(); if (j.error) throw new Error(j.message||'โหลดข้อมูลล้มเหลว');
      const rows = j.data||[];
      this.el.tbody.innerHTML = rows.length ? rows.map(r=>this.tr(r)).join('') :
        `<tr><td colspan="7" class="text-center text-muted py-4"><i class="fas fa-search mr-2"></i>ไม่พบข้อมูล</td></tr>`;

      if (j.meta){
        this.el.mTotal.textContent   = j.meta.total ?? 0;
        this.el.mPicked.textContent  = j.meta.picked ?? 0;
        this.el.mUnpicked.textContent= j.meta.unpicked ?? 0;
        this.el.mRecent.textContent  = j.meta.picked_last_hour ?? 0;
        this.state.pages = j.meta.pages ?? 1;
        if (this.el.pageInfo) this.el.pageInfo.textContent = `หน้า ${this.state.page} / ${this.state.pages}`;
        if (this.el.tvPageInfo) this.el.tvPageInfo.textContent = `หน้า ${this.state.page}/${this.state.pages}`;
        if (this.el.prev) this.el.prev.disabled = this.state.page<=1;
        if (this.el.next) this.el.next.disabled = this.state.page>=this.state.pages;
      }

      // gentle fade-in for TV
      if (this.isTV) {
        this.el.tbody.style.opacity='0';
        requestAnimationFrame(()=>{ this.el.tbody.style.transition='opacity .3s ease'; this.el.tbody.style.opacity='1'; });
      }
    } catch(err){
      if (err.name!=='AbortError') {
        this.el.tbody.innerHTML = `<tr><td colspan="7" class="text-center text-danger py-4"><i class="fas fa-exclamation-triangle mr-2"></i>โหลดข้อมูลไม่ได้: ${err.message}</td></tr>`;
      }
    } finally {
      this.state.loading=false;
    }
  }
  auto(ms){
    if (this.timer) clearInterval(this.timer);
    if (ms>0){
      const sec=Math.round(ms/1000);
      if (this.el.refreshSec) this.el.refreshSec.textContent = sec;
      this.timer = setInterval(()=>this.load(), ms);
    } else {
      if (this.el.refreshSec) this.el.refreshSec.textContent = '—';
    }
  }
}

document.addEventListener('DOMContentLoaded',()=>{
  const isTV = <?= $is_tv ? 'true':'false' ?>;
  const live = new PickupLive({
    isTV,
    interval: <?= (int)$init_interval ?>,
    limit: <?= (int)$init_limit ?>,
    pageDur: <?= (int)$init_page_dur ?>,
    status: '<?= htmlspecialchars($init_status,ENT_QUOTES) ?>'
  });
});
</script>

<?php include 'footer.php'; ?>
