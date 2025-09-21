<?php
// scan.php — สแกน QR แล้วส่งต่อไป pickup_status.php
require_once 'db_connect.php';
if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }
include 'header.php';
?>
<!DOCTYPE html>
<html lang="th">
<head>
  <meta charset="utf-8">
  <title>สแกน QR รับเสื้อ | EDU RUNNING</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <!-- html5-qrcode -->
  <script src="https://unpkg.com/html5-qrcode" defer></script>
  <style>
    :root{--border:#e5e7eb;--ink:#111827;--muted:#6b7280;--brand:#ff7a59}
    @media (prefers-color-scheme: dark){:root{--border:#2a2d31;--ink:#e5e7eb;--muted:#9aa0a6}}
    body{font-family:'Prompt',system-ui,-apple-system,Segoe UI,Roboto,sans-serif;margin:0}
    .wrap{max-width:920px;margin:0 auto;padding:1rem}
    .card{border:1px solid var(--border);border-radius:16px;padding:1rem}
    h1{margin:.25rem 0 1rem}
    .row{display:grid;grid-template-columns:1fr 320px;gap:1rem}
    @media(max-width:900px){.row{grid-template-columns:1fr}}
    .btn{display:inline-flex;align-items:center;gap:.5rem;padding:.75rem 1rem;border-radius:12px;
         border:1px solid var(--border);text-decoration:none;font-weight:700}
    .btn-brand{background:var(--brand);border-color:var(--brand);color:#fff}
    .btn-ghost{background:transparent;color:var(--ink)}
    .kv{display:grid;grid-template-columns:140px 1fr;gap:.4rem .8rem}
    .cap{color:var(--muted);font-size:.95rem}
    #reader{border:1px dashed var(--border);border-radius:12px;overflow:hidden}
    .toast{position:fixed;right:1rem;bottom:1rem;background:#fff;
           border:1px solid var(--border);padding:.6rem .9rem;border-radius:12px}
  </style>
</head>
<body>
<main class="wrap">
  <div class="card">
    <h1>สแกน QR เพื่อรับเสื้อ</h1>
    <div class="row">
      <div>
        <div id="reader" style="width:100%;min-height:360px"></div>
        <div style="margin-top:.75rem;display:flex;gap:.5rem;flex-wrap:wrap">
          <button id="btnStart" class="btn btn-brand"><i class="fas fa-camera"></i> เริ่มสแกน</button>
          <button id="btnStop" class="btn btn-ghost"><i class="fas fa-stop"></i> หยุด</button>
          <select id="camSelect" class="btn" style="padding:.55rem .8rem"></select>
          <button id="btnFlip" class="btn btn-ghost"><i class="fas fa-sync"></i> สลับกล้อง</button>
        </div>
        <p class="cap" style="margin-top:.5rem">เมื่อสแกนสำเร็จ ระบบจะเปิดหน้า “สถานะรับเสื้อ” และบันทึกให้อัตโนมัติ (ถ้าเจ้าหน้าที่ล็อกอิน)</p>
      </div>
      <div>
        <div class="card">
          <h3 style="margin:.25rem 0 .5rem">ผลการสแกนล่าสุด</h3>
          <div class="kv">
            <div class="cap">ข้อความ</div><div id="lastText">-</div>
            <div class="cap">ประเภท</div><div id="lastType">-</div>
            <div class="cap">สถานะ</div><div id="lastStatus">พร้อมสแกน</div>
          </div>
          <hr style="border:none;border-top:1px solid var(--border);margin:.75rem 0">
          <div class="cap">หาก QR เป็นลิงก์ที่มี <code>code=</code> จะเปิดได้ทันที</div>
        </div>
      </div>
    </div>
  </div>
</main>

<audio id="beep" preload="auto">
  <source src="data:audio/mp3;base64,//uQZAAAAAAAAAAAAAAAAAAAA..." type="audio/mp3">
</audio>

<script>
// ===== Utilities =====
const readerEl = document.getElementById('reader');
const lastText = document.getElementById('lastText');
const lastType = document.getElementById('lastType');
const lastStatus = document.getElementById('lastStatus');
const beep = document.getElementById('beep');

let html5QrCode = null;
let currentCamId = null;
let devices = [];
let running = false;

function setStatus(s){ lastStatus.textContent = s; }
function safeBeep(){ try{ beep.currentTime=0; beep.play().catch(()=>{});}catch(e){} }

function parseScanned(raw){
  // กรณีเป็น URL และมี code= ให้ใช้ code
  try{
    if(/^https?:\/\//i.test(raw)){
      const u = new URL(raw);
      const maybeCode = u.searchParams.get('code') || u.searchParams.get('reg_code');
      if (maybeCode) return {type:'URL+code', code:maybeCode};
      // ถ้าเป็นลิงก์ pickup_status อยู่แล้ว ก็ไปเลย
      if (u.pathname.includes('pickup_status.php')) return {type:'PickupURL', full:raw};
    }
  }catch(e){}

  // ไม่ใช่ลิงก์: เดาว่าเป็น reg_code
  const regLike = raw.trim();
  if (/^[A-Za-z0-9\-\_]{4,40}$/.test(regLike)) {
    return {type:'REGCODE', code:regLike};
  }
  // อย่างอื่น: ส่งไปเป็น q ตรงๆ
  return {type:'RAW', q:raw};
}

function gotoPickup(parsed){
  let url = '';
  if (parsed.full) {
    // เป็นลิงก์ pickup_status อยู่แล้ว: เพิ่ม flag การสแกน
    try{
      const u = new URL(parsed.full);
      u.searchParams.set('from_scan', '1');
      u.searchParams.set('auto_mark', '1');
      url = u.toString();
    }catch(e){
      url = parsed.full;
    }
  } else if (parsed.code){
    url = 'pickup_status.php?field=reg_code&q=' + encodeURIComponent(parsed.code) + '&from_scan=1&auto_mark=1';
  } else {
    url = 'pickup_status.php?q=' + encodeURIComponent(parsed.q) + '&from_scan=1';
  }
  window.location.href = url;
}

async function start(camId){
  if (running) return;
  setStatus('กำลังเริ่มกล้อง…');
  try{
    html5QrCode = new Html5Qrcode(/*element id*/ "reader");
    await html5QrCode.start(
      camId ? { deviceId: { exact: camId } } : Html5Qrcode.getCameras().then(x => ({ deviceId: { exact: x[0].id } })),
      { fps: 10, qrbox: { width: 280, height: 280 }, aspectRatio: 1.0, rememberLastUsedCamera: true },
      (decodedText, decodedResult) => {
        safeBeep();
        lastText.textContent = decodedText;
        lastType.textContent = decodedResult.result.format?.formatName || 'QR';
        setStatus('สแกนสำเร็จ กำลังเปิดหน้าสถานะ…');
        stop().finally(()=>{
          const parsed = parseScanned(decodedText);
          gotoPickup(parsed);
        });
      },
      (errorMsg) => {}
    );
    running = true;
    setStatus('พร้อมสแกน');
  }catch(e){
    console.error(e);
    setStatus('ไม่สามารถเปิดกล้องได้ (อนุญาตการใช้งานกล้องหรือไม่มีกล้อง)');
  }
}
async function stop(){
  if (!html5QrCode || !running) return;
  try{ await html5QrCode.stop(); }catch(e){}
  try{ html5QrCode.clear(); }catch(e){}
  running = false;
}

async function loadCameras(){
  try{
    devices = await Html5Qrcode.getCameras();
    const sel = document.getElementById('camSelect');
    sel.innerHTML = '';
    devices.forEach((d,i)=>{
      const opt = document.createElement('option');
      opt.value = d.id; opt.textContent = (d.label || ('กล้อง #' + (i+1)));
      sel.appendChild(opt);
    });
    if (devices[0]) currentCamId = devices[0].id;
  }catch(e){
    console.warn('no cameras', e);
  }
}

// Controls
document.getElementById('btnStart').addEventListener('click', ()=> start(currentCamId));
document.getElementById('btnStop').addEventListener('click', ()=> stop());
document.getElementById('btnFlip').addEventListener('click', ()=>{
  if (!devices.length) return;
  const idx = devices.findIndex(d => d.id === currentCamId);
  const next = devices[(idx+1) % devices.length];
  currentCamId = next.id;
  if (running){ stop().then(()=> start(currentCamId)); }
});
document.getElementById('camSelect').addEventListener('change', (e)=>{
  currentCamId = e.target.value;
  if (running){ stop().then(()=> start(currentCamId)); }
});

window.addEventListener('load', async ()=>{
  await loadCameras();
  // พยายามเริ่มด้วยกล้องตัวท้าย (มักเป็นกล้องหลังบนมือถือ)
  if (devices.length > 1) currentCamId = devices[devices.length - 1].id;
  // Auto start เพื่อความสะดวก
  start(currentCamId);
});
</script>
</body>
</html>
<?php include 'footer.php'; ?>
