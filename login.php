<?php 
require_once 'db_connect.php'; 

// Check login status and redirect before any output
if (is_logged_in()) { 
    header("Location: admin-dashboard.php"); 
    exit; 
}

include 'header.php'; 
?>

<?php
$error = '';
$success = '';
if ($_SERVER['REQUEST_METHOD']==='POST') {
  $username = trim($_POST['username'] ?? '');
  $pass = $_POST['password'] ?? '';
  $stmt = $pdo->prepare("SELECT * FROM users WHERE username=? AND is_active=1 LIMIT 1");
  $stmt->execute([$username]);
  $u = $stmt->fetch();
  if ($u && password_verify($pass, $u['password_hash'])) {
    $_SESSION['user'] = ['id'=>$u['id'],'name'=>$u['name'],'username'=>$u['username'],'role'=>$u['role']];
    $success = 'เข้าสู่ระบบสำเร็จ';
  } else { 
    $error = 'ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง'; 
  }
}
?>

<!-- SweetAlert2 CSS -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">

<div class="max-w-md mx-auto mt-10 bg-white rounded-2xl shadow p-6">
  <h2 class="text-xl font-semibold mb-3">เข้าสู่ระบบเจ้าหน้าที่</h2>
  <form method="post" id="loginForm">
    <label class="block mb-3">ชื่อผู้ใช้ (Username) <input type="text" name="username" class="w-full mt-1 p-2 border rounded" required></label>
    <label class="block mb-4">รหัสผ่าน <input type="password" name="password" class="w-full mt-1 p-2 border rounded" required></label>
    <button type="submit" class="px-4 py-2 rounded btn-orange text-white"><i class="fas fa-sign-in-alt mr-2"></i>เข้าสู่ระบบ</button>
  </form>
  <p class="text-sm text-gray-500 mt-4">แอดมินเริ่มต้น: <b>admin / admin123</b></p>
</div>

<!-- SweetAlert2 JS -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
<?php if($error): ?>
Swal.fire({
  icon: 'error',
  title: 'เกิดข้อผิดพลาด',
  text: '<?php echo addslashes($error); ?>',
  confirmButtonText: 'ตกลง',
  confirmButtonColor: '#dc3545'
});
<?php endif; ?>

<?php if($success): ?>
Swal.fire({
  icon: 'success',
  title: 'สำเร็จ',
  text: '<?php echo addslashes($success); ?>',
  timer: 1500,
  showConfirmButton: false
}).then(() => {
  window.location.href = 'admin-dashboard.php';
});
<?php endif; ?>

// Form submission with SweetAlert
document.getElementById('loginForm').addEventListener('submit', function(e) {
  const username = this.querySelector('input[name="username"]').value.trim();
  const password = this.querySelector('input[name="password"]').value;
  
  if (!username || !password) {
    e.preventDefault();
    Swal.fire({
      icon: 'warning',
      title: 'กรุณากรอกข้อมูล',
      text: 'กรุณากรอกชื่อผู้ใช้และรหัสผ่านให้ครบถ้วน',
      confirmButtonText: 'ตกลง',
      confirmButtonColor: '#ffc107'
    });
    return false;
  }
  
  // Show loading
  Swal.fire({
    title: 'กำลังเข้าสู่ระบบ...',
    allowOutsideClick: false,
    didOpen: () => {
      Swal.showLoading();
    }
  });
});
</script>

<?php include 'footer.php'; ?>