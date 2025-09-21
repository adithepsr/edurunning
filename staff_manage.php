<?php
require_once 'db_connect.php'; 
require_login(); 
require_admin();

$msg = $err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $action = $_POST['action'] ?? '';
  
  if ($action === 'create') {
    $name = trim($_POST['name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $role = $_POST['role'] ?? 'staff';
    $pass = $_POST['password'] ?? '';
    
    // Enhanced validation
    if (!$name || !$username || !$pass) {
      $err = 'กรุณากรอกข้อมูลให้ครบทุกช่อง';
    } elseif (strlen($name) < 2 || strlen($name) > 100) {
      $err = 'ชื่อต้องมีความยาว 2-100 ตัวอักษร';
    } elseif (strlen($username) < 3 || strlen($username) > 50) {
      $err = 'ชื่อผู้ใช้ต้องมีความยาว 3-50 ตัวอักษร';
    } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
      $err = 'ชื่อผู้ใช้ต้องประกอบด้วยตัวอักษร ตัวเลข และ _ เท่านั้น';
    } elseif (strlen($pass) < 6) {
      $err = 'รหัสผ่านต้องมีอย่างน้อย 6 ตัวอักษร';
    } elseif (!in_array($role, ['staff', 'admin'])) {
      $err = 'บทบาทไม่ถูกต้อง';
    } else {
      try {
        // Check if username already exists
        $check = $pdo->prepare("SELECT id FROM users WHERE username = ?");
        $check->execute([$username]);
        if ($check->fetch()) {
          $err = 'ชื่อผู้ใช้นี้มีอยู่ในระบบแล้ว';
        } else {
          $hash = password_hash($pass, PASSWORD_BCRYPT, ['cost' => 12]);
          $stmt = $pdo->prepare("INSERT INTO users(name, username, password_hash, role, is_active, created_at) VALUES(?, ?, ?, ?, 1, NOW())");
          $stmt->execute([$name, $username, $hash, $role]);
          $msg = 'เพิ่มเจ้าหน้าที่เรียบร้อยแล้ว';
        }
      } catch (Exception $e) {
        error_log("Staff creation error: " . $e->getMessage());
        $err = 'เกิดข้อผิดพลาดในการเพิ่มเจ้าหน้าที่ กรุณาลองใหม่อีกครั้ง';
      }
    }
  } elseif ($action === 'edit') {
    $id = intval($_POST['id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $role = $_POST['role'] ?? 'staff';
    
    if ($id <= 0) {
      $err = 'รหัสผู้ใช้ไม่ถูกต้อง';
    } elseif (!$name || !$username) {
      $err = 'กรุณากรอกข้อมูลให้ครบทุกช่อง';
    } elseif (strlen($name) < 2 || strlen($name) > 100) {
      $err = 'ชื่อต้องมีความยาว 2-100 ตัวอักษร';
    } elseif (strlen($username) < 3 || strlen($username) > 50) {
      $err = 'ชื่อผู้ใช้ต้องมีความยาว 3-50 ตัวอักษร';
    } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
      $err = 'ชื่อผู้ใช้ต้องประกอบด้วยตัวอักษร ตัวเลข และ _ เท่านั้น';
    } elseif (!in_array($role, ['staff', 'admin'])) {
      $err = 'บทบาทไม่ถูกต้อง';
    } else {
      try {
        // Check if username already exists for other users
        $check = $pdo->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
        $check->execute([$username, $id]);
        if ($check->fetch()) {
          $err = 'ชื่อผู้ใช้นี้มีอยู่ในระบบแล้ว';
        } else {
          $stmt = $pdo->prepare("UPDATE users SET name = ?, username = ?, role = ?, updated_at = NOW() WHERE id = ?");
          $result = $stmt->execute([$name, $username, $role, $id]);
          if ($stmt->rowCount() > 0) {
            $msg = 'อัปเดตข้อมูลเรียบร้อยแล้ว';
          } else {
            $err = 'ไม่พบผู้ใช้หรือไม่มีการเปลี่ยนแปลงข้อมูล';
          }
        }
      } catch (Exception $e) {
        error_log("User edit error: " . $e->getMessage());
        $err = 'เกิดข้อผิดพลาดในการอัปเดตข้อมูล';
      }
    }
  } elseif ($action === 'toggle') {
    $id = intval($_POST['id'] ?? 0);
    if ($id > 0) {
      try {
        $stmt = $pdo->prepare("UPDATE users SET is_active = 1 - is_active, updated_at = NOW() WHERE id = ? AND role != 'admin'");
        $result = $stmt->execute([$id]);
        if ($stmt->rowCount() > 0) {
          $msg = 'อัปเดตสถานะเรียบร้อยแล้ว';
        } else {
          $err = 'ไม่พบผู้ใช้หรือไม่สามารถอัปเดตได้';
        }
      } catch (Exception $e) {
        error_log("Toggle user status error: " . $e->getMessage());
        $err = 'เกิดข้อผิดพลาดในการอัปเดตสถานะ';
      }
    } else {
      $err = 'รหัสผู้ใช้ไม่ถูกต้อง';
    }
  } elseif ($action === 'resetpw') {
    $id = intval($_POST['id'] ?? 0);
    $newpw = $_POST['newpw'] ?? '';
    
    if ($id <= 0) {
      $err = 'รหัสผู้ใช้ไม่ถูกต้อง';
    } elseif (strlen($newpw) < 6) {
      $err = 'รหัสผ่านต้องมีอย่างน้อย 6 ตัวอักษร';
    } else {
      try {
        $hash = password_hash($newpw, PASSWORD_BCRYPT, ['cost' => 12]);
        $stmt = $pdo->prepare("UPDATE users SET password_hash = ?, updated_at = NOW() WHERE id = ? AND role != 'admin'");
        $result = $stmt->execute([$hash, $id]);
        if ($stmt->rowCount() > 0) {
          $msg = 'รีเซ็ตรหัสผ่านเรียบร้อยแล้ว';
        } else {
          $err = 'ไม่พบผู้ใช้หรือไม่สามารถรีเซ็ตรหัสผ่านได้';
        }
      } catch (Exception $e) {
        error_log("Password reset error: " . $e->getMessage());
        $err = 'เกิดข้อผิดพลาดในการรีเซ็ตรหัสผ่าน';
      }
    }
  } elseif ($action === 'delete') {
    $id = intval($_POST['id'] ?? 0);
    if ($id > 0) {
      try {
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ? AND role != 'admin'");
        $result = $stmt->execute([$id]);
        if ($stmt->rowCount() > 0) {
          $msg = 'ลบเจ้าหน้าที่เรียบร้อยแล้ว';
        } else {
          $err = 'ไม่พบผู้ใช้หรือไม่สามารถลบได้';
        }
      } catch (Exception $e) {
        error_log("Delete user error: " . $e->getMessage());
        $err = 'เกิดข้อผิดพลาดในการลบเจ้าหน้าที่';
      }
    } else {
      $err = 'รหัสผู้ใช้ไม่ถูกต้อง';
    }
  }
}

// Fetch users with better ordering and pagination
try {
  $users = $pdo->query("
    SELECT id, name, username, role, is_active, created_at, updated_at 
    FROM users 
    ORDER BY role DESC, created_at DESC
  ")->fetchAll();
} catch (Exception $e) {
  error_log("Fetch users error: " . $e->getMessage());
  $err = 'เกิดข้อผิดพลาดในการโหลดข้อมูล';
  $users = [];
}

include 'header.php';
?>

<div class="bg-white rounded-2xl shadow-lg p-6">
  <div class="flex items-center justify-between mb-6">
    <div>
      <h2 class="text-2xl font-bold text-gray-800">จัดการเจ้าหน้าที่</h2>
      <p class="text-gray-600 mt-1">เพิ่ม แก้ไข และจัดการบัญชีเจ้าหน้าที่ในระบบ</p>
    </div>
    <a href="admin-dashboard.php" class="px-4 py-2 rounded-lg bg-gray-100 hover:bg-gray-200 transition-colors text-gray-700">
      <i class="fas fa-arrow-left mr-2"></i>กลับแดชบอร์ด
    </a>
  </div>
  
  <?php if($msg): ?>
    <div class="mb-4 p-4 bg-green-50 border border-green-200 rounded-lg">
      <div class="flex">
        <i class="fas fa-check-circle text-green-500 mt-1 mr-3"></i>
        <p class="text-green-800"><?= htmlspecialchars($msg) ?></p>
      </div>
    </div>
  <?php endif; ?>
  
  <?php if($err): ?>
    <div class="mb-4 p-4 bg-red-50 border border-red-200 rounded-lg">
      <div class="flex">
        <i class="fas fa-exclamation-circle text-red-500 mt-1 mr-3"></i>
        <p class="text-red-800"><?= htmlspecialchars($err) ?></p>
      </div>
    </div>
  <?php endif; ?>

  <!-- Add Staff Form -->
  <div class="bg-gray-50 rounded-lg p-6 mb-6">
    <h3 class="text-lg font-semibold text-gray-800 mb-4">
      <i class="fas fa-user-plus mr-2 text-indigo-600"></i>เพิ่มเจ้าหน้าที่ใหม่
    </h3>
    
    <form method="post" class="grid md:grid-cols-5 gap-4" id="createStaffForm">
      <input type="hidden" name="action" value="create">
      
      <div class="md:col-span-2">
        <label class="block text-sm font-medium text-gray-700 mb-2">
          ชื่อ-สกุล <span class="text-red-500">*</span>
        </label>
        <input name="name" type="text" maxlength="100" 
               class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition-colors" 
               placeholder="กรอกชื่อ-สกุล" required>
      </div>
      
      <div>
        <label class="block text-sm font-medium text-gray-700 mb-2">
          ชื่อผู้ใช้ <span class="text-red-500">*</span>
        </label>
        <input name="username" type="text" maxlength="50" 
               class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition-colors" 
               placeholder="username" required>
      </div>
      
      <div>
        <label class="block text-sm font-medium text-gray-700 mb-2">
          บทบาท
        </label>
        <select name="role" class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition-colors">
          <option value="staff">เจ้าหน้าที่</option>
          <option value="admin">ผู้ดูแลระบบ</option>
        </select>
      </div>
      
      <div>
        <label class="block text-sm font-medium text-gray-700 mb-2">
          รหัสผ่าน <span class="text-red-500">*</span>
        </label>
        <input name="password" type="password" minlength="6" 
               class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition-colors" 
               placeholder="รหัสผ่าน" required>
      </div>
      
      <div class="md:col-span-5">
        <button type="submit" class="px-6 py-3 rounded-lg bg-indigo-600 text-white hover:bg-indigo-700 transition-colors font-medium">
          <i class="fas fa-user-plus mr-2"></i> เพิ่มเจ้าหน้าที่
        </button>
      </div>
    </form>
  </div>

  <!-- Staff List -->
  <div class="bg-white border border-gray-200 rounded-lg overflow-hidden">
    <div class="px-6 py-4 bg-gray-50 border-b border-gray-200">
      <h3 class="text-lg font-semibold text-gray-800">
        <i class="fas fa-users mr-2 text-indigo-600"></i>รายชื่อเจ้าหน้าที่ (<?= count($users) ?> คน)
      </h3>
    </div>
    
    <div class="overflow-x-auto">
      <table class="min-w-full divide-y divide-gray-200">
        <thead class="bg-gray-50">
          <tr>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ชื่อ</th>
            <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">ชื่อผู้ใช้</th>
            <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">บทบาท</th>
            <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">สถานะ</th>
            <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">วันที่สร้าง</th>
            <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">จัดการ</th>
          </tr>
        </thead>
        <tbody class="bg-white divide-y divide-gray-200">
          <?php if (empty($users)): ?>
            <tr>
              <td colspan="6" class="px-6 py-8 text-center text-gray-500">
                <i class="fas fa-users text-4xl mb-3 block"></i>
                ยังไม่มีเจ้าหน้าที่ในระบบ
              </td>
            </tr>
          <?php else: ?>
            <?php foreach($users as $u): ?>
              <tr class="hover:bg-gray-50 transition-colors">
                <td class="px-6 py-4 whitespace-nowrap">
                  <div class="text-sm font-medium text-gray-900"><?= htmlspecialchars($u['name']) ?></div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-center">
                  <div class="text-sm text-gray-900 font-mono"><?= htmlspecialchars($u['username']) ?></div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-center">
                  <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full <?= $u['role'] === 'admin' ? 'bg-red-100 text-red-800' : 'bg-blue-100 text-blue-800' ?>">
                    <?= $u['role'] === 'admin' ? 'ผู้ดูแลระบบ' : 'เจ้าหน้าที่' ?>
                  </span>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-center">
                  <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full <?= $u['is_active'] ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' ?>">
                    <?= $u['is_active'] ? 'เปิดใช้งาน' : 'ปิดใช้งาน' ?>
                  </span>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-center text-sm text-gray-500">
                  <?= date('d/m/Y H:i', strtotime($u['created_at'])) ?>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-center text-sm font-medium space-x-1">
                  <?php if($u['role'] !== 'admin'): ?>
                    <button onclick="editUser(<?= (int)$u['id'] ?>, '<?= htmlspecialchars($u['name']) ?>', '<?= htmlspecialchars($u['username']) ?>', '<?= $u['role'] ?>')" 
                            class="inline-flex items-center px-2 py-1 border border-transparent text-xs font-medium rounded-md text-blue-700 bg-blue-100 hover:bg-blue-200 transition-colors">
                      <i class="fas fa-edit mr-1"></i>
                      แก้ไข
                    </button>
                    <button onclick="toggleUserStatus(<?= (int)$u['id'] ?>, '<?= htmlspecialchars($u['name']) ?>', <?= $u['is_active'] ? 'true' : 'false' ?>)" 
                            class="inline-flex items-center px-2 py-1 border border-transparent text-xs font-medium rounded-md <?= $u['is_active'] ? 'text-red-700 bg-red-100 hover:bg-red-200' : 'text-green-700 bg-green-100 hover:bg-green-200' ?> transition-colors">
                      <i class="fas <?= $u['is_active'] ? 'fa-user-slash' : 'fa-user-check' ?> mr-1"></i>
                      <?= $u['is_active'] ? 'ปิด' : 'เปิด' ?>
                    </button>
                    <button onclick="resetPassword(<?= (int)$u['id'] ?>, '<?= htmlspecialchars($u['name']) ?>')" 
                            class="inline-flex items-center px-2 py-1 border border-transparent text-xs font-medium rounded-md text-yellow-700 bg-yellow-100 hover:bg-yellow-200 transition-colors">
                      <i class="fas fa-key mr-1"></i>
                      รหัสผ่าน
                    </button>
                    <button onclick="deleteUser(<?= (int)$u['id'] ?>, '<?= htmlspecialchars($u['name']) ?>')" 
                            class="inline-flex items-center px-2 py-1 border border-transparent text-xs font-medium rounded-md text-red-700 bg-red-100 hover:bg-red-200 transition-colors">
                      <i class="fas fa-trash mr-1"></i>
                      ลบ
                    </button>
                  <?php else: ?>
                    <span class="text-gray-400 text-xs">ไม่สามารถแก้ไขได้</span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Edit User Modal -->
<div id="editModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden z-50">
  <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
    <div class="mt-3">
      <h3 class="text-lg font-semibold text-gray-800 mb-4">
        <i class="fas fa-edit mr-2 text-blue-600"></i>แก้ไขข้อมูลเจ้าหน้าที่
      </h3>
      
      <form method="post" id="editForm">
        <input type="hidden" name="action" value="edit">
        <input type="hidden" name="id" id="editUserId">
        
        <div class="mb-4">
          <label class="block text-sm font-medium text-gray-700 mb-2">
            ชื่อ-สกุล <span class="text-red-500">*</span>
          </label>
          <input name="name" type="text" maxlength="100" id="editName"
                 class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors" 
                 placeholder="กรอกชื่อ-สกุล" required>
        </div>
        
        <div class="mb-4">
          <label class="block text-sm font-medium text-gray-700 mb-2">
            ชื่อผู้ใช้ <span class="text-red-500">*</span>
          </label>
          <input name="username" type="text" maxlength="50" id="editUsername"
                 class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors" 
                 placeholder="username" required>
        </div>
        
        <div class="mb-6">
          <label class="block text-sm font-medium text-gray-700 mb-2">
            บทบาท
          </label>
          <select name="role" id="editRole" class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors">
            <option value="staff">เจ้าหน้าที่</option>
            <option value="admin">ผู้ดูแลระบบ</option>
          </select>
        </div>
        
        <div class="flex justify-end space-x-3">
          <button type="button" onclick="closeEditModal()" 
                  class="px-4 py-2 rounded-lg bg-gray-300 text-gray-700 hover:bg-gray-400 transition-colors">
            ยกเลิก
          </button>
          <button type="submit" 
                  class="px-4 py-2 rounded-lg bg-blue-600 text-white hover:bg-blue-700 transition-colors">
            <i class="fas fa-save mr-2"></i>บันทึก
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
// Edit user function
function editUser(userId, userName, userUsername, userRole) {
  document.getElementById('editUserId').value = userId;
  document.getElementById('editName').value = userName;
  document.getElementById('editUsername').value = userUsername;
  document.getElementById('editRole').value = userRole;
  document.getElementById('editModal').classList.remove('hidden');
}

// Close edit modal
function closeEditModal() {
  document.getElementById('editModal').classList.add('hidden');
}

// Close modal when clicking outside
document.getElementById('editModal').addEventListener('click', function(e) {
  if (e.target === this) {
    closeEditModal();
  }
});

// Toggle user status with enhanced confirmation
function toggleUserStatus(userId, userName, isActive) {
  const action = isActive ? 'ปิดการใช้งาน' : 'เปิดการใช้งาน';
  const icon = isActive ? 'warning' : 'info';
  
  Swal.fire({
    title: 'ยืนยันการดำเนินการ',
    text: `คุณต้องการ${action} "${userName}" หรือไม่?`,
    icon: icon,
    showCancelButton: true,
    confirmButtonText: 'ยืนยัน',
    cancelButtonText: 'ยกเลิก',
    confirmButtonColor: isActive ? '#EF4444' : '#10B981',
    cancelButtonColor: '#6B7280',
    reverseButtons: true
  }).then((result) => {
    if (result.isConfirmed) {
      const form = document.createElement('form');
      form.method = 'POST';
      form.innerHTML = `
        <input type="hidden" name="action" value="toggle">
        <input type="hidden" name="id" value="${userId}">
      `;
      document.body.appendChild(form);
      form.submit();
    }
  });
}

// Reset password with enhanced validation
function resetPassword(userId, userName) {
  Swal.fire({
    title: 'รีเซ็ตรหัสผ่าน',
    text: `กรุณากรอกรหัสผ่านใหม่สำหรับ "${userName}"`,
    input: 'password',
    inputPlaceholder: 'รหัสผ่านใหม่ (อย่างน้อย 6 ตัวอักษร)',
    inputAttributes: {
      autocapitalize: 'off',
      autocorrect: 'off',
      minlength: '6'
    },
    showCancelButton: true,
    confirmButtonText: 'รีเซ็ต',
    cancelButtonText: 'ยกเลิก',
    confirmButtonColor: '#F59E0B',
    cancelButtonColor: '#6B7280',
    reverseButtons: true,
    inputValidator: (value) => {
      if (!value) {
        return 'กรุณากรอกรหัสผ่านใหม่!';
      }
      if (value.length < 6) {
        return 'รหัสผ่านต้องมีอย่างน้อย 6 ตัวอักษร!';
      }
      if (value.length > 50) {
        return 'รหัสผ่านยาวเกินไป (สูงสุด 50 ตัวอักษร)!';
      }
    }
  }).then((result) => {
    if (result.isConfirmed) {
      const form = document.createElement('form');
      form.method = 'POST';
      form.innerHTML = `
        <input type="hidden" name="action" value="resetpw">
        <input type="hidden" name="id" value="${userId}">
        <input type="hidden" name="newpw" value="${result.value}">
      `;
      document.body.appendChild(form);
      form.submit();
    }
  });
}

// Delete user function
function deleteUser(userId, userName) {
  Swal.fire({
    title: 'ยืนยันการลบ',
    text: `คุณต้องการลบ "${userName}" ออกจากระบบหรือไม่? การดำเนินการนี้ไม่สามารถยกเลิกได้`,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonText: 'ลบ',
    cancelButtonText: 'ยกเลิก',
    confirmButtonColor: '#EF4444',
    cancelButtonColor: '#6B7280',
    reverseButtons: true
  }).then((result) => {
    if (result.isConfirmed) {
      const form = document.createElement('form');
      form.method = 'POST';
      form.innerHTML = `
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="id" value="${userId}">
      `;
      document.body.appendChild(form);
      form.submit();
    }
  });
}

// Enhanced form validation for create staff
document.getElementById('createStaffForm').addEventListener('submit', function(e) {
  const name = this.querySelector('input[name="name"]').value.trim();
  const username = this.querySelector('input[name="username"]').value.trim();
  const password = this.querySelector('input[name="password"]').value;
  
  // Clear previous error states
  this.querySelectorAll('.border-red-500').forEach(el => {
    el.classList.remove('border-red-500');
    el.classList.add('border-gray-300');
  });
  
  let hasError = false;
  
  // Validate name
  if (!name) {
    showFieldError(this.querySelector('input[name="name"]'), 'กรุณากรอกชื่อ-สกุล');
    hasError = true;
  } else if (name.length < 2 || name.length > 100) {
    showFieldError(this.querySelector('input[name="name"]'), 'ชื่อต้องมีความยาว 2-100 ตัวอักษร');
    hasError = true;
  }
  
  // Validate username
  if (!username) {
    showFieldError(this.querySelector('input[name="username"]'), 'กรุณากรอกชื่อผู้ใช้');
    hasError = true;
  } else if (username.length < 3 || username.length > 50) {
    showFieldError(this.querySelector('input[name="username"]'), 'ชื่อผู้ใช้ต้องมีความยาว 3-50 ตัวอักษร');
    hasError = true;
  } else if (!/^[a-zA-Z0-9_]+$/.test(username)) {
    showFieldError(this.querySelector('input[name="username"]'), 'ชื่อผู้ใช้ต้องประกอบด้วยตัวอักษร ตัวเลข และ _ เท่านั้น');
    hasError = true;
  }
  
  // Validate password
  if (!password) {
    showFieldError(this.querySelector('input[name="password"]'), 'กรุณากรอกรหัสผ่าน');
    hasError = true;
  } else if (password.length < 6) {
    showFieldError(this.querySelector('input[name="password"]'), 'รหัสผ่านต้องมีอย่างน้อย 6 ตัวอักษร');
    hasError = true;
  }
  
  if (hasError) {
    e.preventDefault();
    Swal.fire({
      icon: 'error',
      title: 'ข้อมูลไม่ถูกต้อง',
      text: 'กรุณาตรวจสอบข้อมูลที่กรอก',
      confirmButtonText: 'ตกลง',
      confirmButtonColor: '#EF4444'
    });
    return false;
  }
});

// Enhanced form validation for edit staff
document.getElementById('editForm').addEventListener('submit', function(e) {
  const name = this.querySelector('input[name="name"]').value.trim();
  const username = this.querySelector('input[name="username"]').value.trim();
  
  // Clear previous error states
  this.querySelectorAll('.border-red-500').forEach(el => {
    el.classList.remove('border-red-500');
    el.classList.add('border-gray-300');
  });
  
  let hasError = false;
  
  // Validate name
  if (!name) {
    showFieldError(this.querySelector('input[name="name"]'), 'กรุณากรอกชื่อ-สกุล');
    hasError = true;
  } else if (name.length < 2 || name.length > 100) {
    showFieldError(this.querySelector('input[name="name"]'), 'ชื่อต้องมีความยาว 2-100 ตัวอักษร');
    hasError = true;
  }
  
  // Validate username
  if (!username) {
    showFieldError(this.querySelector('input[name="username"]'), 'กรุณากรอกชื่อผู้ใช้');
    hasError = true;
  } else if (username.length < 3 || username.length > 50) {
    showFieldError(this.querySelector('input[name="username"]'), 'ชื่อผู้ใช้ต้องมีความยาว 3-50 ตัวอักษร');
    hasError = true;
  } else if (!/^[a-zA-Z0-9_]+$/.test(username)) {
    showFieldError(this.querySelector('input[name="username"]'), 'ชื่อผู้ใช้ต้องประกอบด้วยตัวอักษร ตัวเลข และ _ เท่านั้น');
    hasError = true;
  }
  
  if (hasError) {
    e.preventDefault();
    Swal.fire({
      icon: 'error',
      title: 'ข้อมูลไม่ถูกต้อง',
      text: 'กรุณาตรวจสอบข้อมูลที่กรอก',
      confirmButtonText: 'ตกลง',
      confirmButtonColor: '#EF4444'
    });
    return false;
  }
});

function showFieldError(field, message) {
  field.classList.remove('border-gray-300');
  field.classList.add('border-red-500');
  field.focus();
}

// Auto-hide success/error messages after 5 seconds
document.addEventListener('DOMContentLoaded', function() {
  const messages = document.querySelectorAll('.bg-green-50, .bg-red-50');
  messages.forEach(msg => {
    setTimeout(() => {
      msg.style.opacity = '0';
      setTimeout(() => msg.remove(), 300);
    }, 5000);
  });
});
</script>

<?php include 'footer.php'; ?>
