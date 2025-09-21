<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__ . '/db_connect.php';
?><!doctype html>
<html lang="th">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>ตุ้มโฮมครูชวนวิ่ง EDURUNNING </title>
  <link rel="icon" type="image/png" sizes="32x32" href="assets/pic/Asset 2@4x.png">
  <link rel="icon" type="image/png" sizes="16x16" href="assets/pic/Asset 2@4x.png">
  <link rel="apple-touch-icon" href="assets/pic/Asset 2@4x.png">
  <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    :root { 
      --brand: #F37621; 
      --brand-dark: #E0651A;
      --brand-light: #FF8A3D;
    }
    body { 
      font-family: 'Prompt', system-ui, -apple-system, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, 'Noto Sans', sans-serif; 
    }
    .btn-orange { 
      background: linear-gradient(135deg, var(--brand) 0%, var(--brand-dark) 100%); 
      color: #fff; 
      transition: all 0.3s ease;
      box-shadow: 0 2px 4px rgba(243, 118, 33, 0.2);
    }
    .btn-orange:hover { 
      transform: translateY(-1px);
      box-shadow: 0 4px 8px rgba(243, 118, 33, 0.3);
    }
    .text-brand { color: var(--brand); }
    .bg-brand { background: var(--brand); }
    .border-brand { border-color: var(--brand); }
    .nav-link {
      position: relative;
      transition: color 0.3s ease;
    }
    .nav-link::after {
      content: '';
      position: absolute;
      width: 0;
      height: 2px;
      bottom: -4px;
      left: 50%;
      background: var(--brand);
      transition: all 0.3s ease;
      transform: translateX(-50%);
    }
    .nav-link:hover::after {
      width: 100%;
    }
    .mobile-menu {
      transform: translateX(-100%);
      transition: transform 0.3s ease-in-out;
    }
    .mobile-menu.active {
      transform: translateX(0);
    }
    .hamburger-line {
      transition: all 0.3s ease;
    }
    .hamburger.active .hamburger-line:nth-child(1) {
      transform: rotate(45deg) translate(5px, 5px);
    }
    .hamburger.active .hamburger-line:nth-child(2) {
      opacity: 0;
    }
    .hamburger.active .hamburger-line:nth-child(3) {
      transform: rotate(-45deg) translate(7px, -6px);
    }
  </style>
</head>
<body class="bg-gray-50">
<header class="bg-white border-b shadow-sm sticky top-0 z-50">
  <div class="max-w-7xl mx-auto px-4 py-4 flex items-center justify-between">
    <!-- Logo -->
    <a href="index.php" class="flex items-center space-x-3 group">
      <div class="relative">
      <img src="assets/pic/Asset 2@4x.png" alt="EDU RUNNING" style="height:30px" class="mb-3">
        <div class="absolute -top-1 -right-1 w-3 h-3 bg-red-500 rounded-full animate-pulse"></div>
      </div>
      <div>
        <span class="font-bold text-xl text-gray-800">ตุ้มโฮมครูชวนวิ่ง</span>
        <span class="block text-xs text-gray-500 font-medium">EDURUNNING</span>  
      </div>
    </a>
    <!-- Desktop Navigation -->
    <nav class="hidden lg:flex items-center space-x-6 text-sm">
      <!-- หน้าพื้นฐานสำหรับผู้ใช้ทั่วไป -->
      <a href="index.php" class="nav-link font-medium text-gray-700 hover:text-brand">หน้าแรก</a>
      <a href="register.php" class="nav-link font-medium text-gray-700 hover:text-brand">สมัคร</a>
      <a href="status.php" class="nav-link font-medium text-gray-700 hover:text-brand">ตรวจสถานะ</a>
      
      <!-- หน้าสำหรับเจ้าหน้าที่และผู้ดูแลระบบ (แสดงเฉพาะเมื่อล็อกอินแล้ว) -->
      <?php if(is_logged_in()): ?>
        <div class="border-l border-gray-300 pl-6 flex items-center space-x-6">
          <a href="scan.php" class="nav-link font-medium text-gray-700 hover:text-brand flex items-center space-x-1">
            <i class="fas fa-qrcode text-sm"></i>
            <span>สแกนรับเสื้อ</span>
          </a>
          <a href="print_labels.php" class="nav-link font-medium text-gray-700 hover:text-brand flex items-center space-x-1">
            <i class="fas fa-print text-sm"></i>
            <span>พิมพ์สติ๊กเกอร์</span>
          </a>
          <a href="admin-dashboard.php" class="nav-link font-medium text-gray-700 hover:text-brand flex items-center space-x-1">
            <i class="fas fa-cog text-sm"></i>
            <span>จัดการ</span>
          </a>
          <a href="staff_manage.php" class="nav-link font-medium text-gray-700 hover:text-brand">เจ้าหน้าที่</a>
          <a href="report_15d.php" class="nav-link font-medium text-gray-700 hover:text-brand">รายงาน 15 วัน</a>
          <a href="logout.php" class="px-4 py-2 rounded-lg bg-gray-100 hover:bg-gray-200 text-gray-700 font-medium transition-colors duration-200">
            <i class="fas fa-sign-out-alt mr-1"></i>ออกจากระบบ
          </a>
        </div>
      <?php else: ?>
        <a href="login.php" class="btn-orange px-6 py-2 rounded-lg font-medium">
          <i class="fas fa-sign-in-alt mr-2"></i>เข้าสู่ระบบ
        </a>
      <?php endif; ?>
    </nav>

    <!-- Mobile Menu Button -->
    <button id="mobile-menu-btn" class="lg:hidden hamburger p-2 rounded-lg hover:bg-gray-100 transition-colors duration-200">
      <div class="hamburger-line w-6 h-0.5 bg-gray-700 mb-1.5"></div>
      <div class="hamburger-line w-6 h-0.5 bg-gray-700 mb-1.5"></div>
      <div class="hamburger-line w-6 h-0.5 bg-gray-700"></div>
    </button>
  </div>

  <!-- Mobile Navigation -->
  <div id="mobile-menu" class="lg:hidden mobile-menu fixed inset-y-0 left-0 w-64 bg-white shadow-xl z-50">
    <div class="p-6">
      <div class="flex items-center justify-between mb-8">
        <a href="index.php" class="flex items-center space-x-2">
          <i class="fas fa-running text-brand text-xl"></i>
          <span class="font-bold text-lg">EDU RUNNING</span>
        </a>
        <button id="close-mobile-menu" class="p-2 rounded-lg hover:bg-gray-100">
          <i class="fas fa-times text-gray-600"></i>
        </button>
      </div>
      
      <nav class="space-y-4">
        <a href="index.php" class="block py-3 px-4 rounded-lg hover:bg-gray-50 text-gray-700 font-medium">
          <i class="fas fa-home mr-3 text-brand"></i>หน้าแรก
        </a>
        <a href="register.php" class="block py-3 px-4 rounded-lg hover:bg-gray-50 text-gray-700 font-medium">
          <i class="fas fa-user-plus mr-3 text-brand"></i>สมัคร
        </a>
        <a href="status.php" class="block py-3 px-4 rounded-lg hover:bg-gray-50 text-gray-700 font-medium">
          <i class="fas fa-search mr-3 text-brand"></i>ตรวจสถานะ
        </a>
        
        <?php if(is_logged_in()): ?>
          <div class="border-t border-gray-200 pt-4 mt-4">
            <h3 class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-3 px-4">จัดการระบบ</h3>
            <a href="scan.php" class="block py-3 px-4 rounded-lg hover:bg-gray-50 text-gray-700 font-medium">
              <i class="fas fa-qrcode mr-3 text-brand"></i>สแกนรับเสื้อ
            </a>
            <a href="print_labels.php" class="block py-3 px-4 rounded-lg hover:bg-gray-50 text-gray-700 font-medium">
              <i class="fas fa-print mr-3 text-brand"></i>พิมพ์สติ๊กเกอร์
            </a>
            <a href="admin-dashboard.php" class="block py-3 px-4 rounded-lg hover:bg-gray-50 text-gray-700 font-medium">
              <i class="fas fa-cog mr-3 text-brand"></i>จัดการ
            </a>
            <a href="staff_manage.php" class="block py-3 px-4 rounded-lg hover:bg-gray-50 text-gray-700 font-medium">
              <i class="fas fa-users mr-3 text-brand"></i>เจ้าหน้าที่
            </a>
            <a href="pickup_status.php" class="block py-3 px-4 rounded-lg hover:bg-gray-50 text-gray-700 font-medium">
              <i class="fas fa-clipboard-check mr-3 text-brand"></i>สถานะการรับเสื้อ
            </a>
            <a href="report_15d.php" class="block py-3 px-4 rounded-lg hover:bg-gray-50 text-gray-700 font-medium">
              <i class="fas fa-chart-bar mr-3 text-brand"></i>รายงาน 15 วัน
            </a>
            <a href="logout.php" class="block py-3 px-4 rounded-lg bg-red-50 hover:bg-red-100 text-red-700 font-medium mt-4">
              <i class="fas fa-sign-out-alt mr-3"></i>ออกจากระบบ
            </a>
          </div>
        <?php else: ?>
          <a href="login.php" class="block py-3 px-4 rounded-lg btn-orange text-white font-medium mt-4">
            <i class="fas fa-sign-in-alt mr-3"></i>เข้าสู่ระบบ
          </a>
        <?php endif; ?>
      </nav>
    </div>
  </div>

  <!-- Mobile Menu Overlay -->
  <div id="mobile-overlay" class="lg:hidden fixed inset-0 bg-black bg-opacity-50 z-40 hidden"></div>
</header>

<script>
document.addEventListener('DOMContentLoaded', function() {
  const mobileMenuBtn = document.getElementById('mobile-menu-btn');
  const mobileMenu = document.getElementById('mobile-menu');
  const mobileOverlay = document.getElementById('mobile-overlay');
  const closeMobileMenu = document.getElementById('close-mobile-menu');
  const hamburger = document.querySelector('.hamburger');

  function toggleMobileMenu() {
    mobileMenu.classList.toggle('active');
    mobileOverlay.classList.toggle('hidden');
    hamburger.classList.toggle('active');
    document.body.classList.toggle('overflow-hidden');
  }

  function closeMenu() {
    mobileMenu.classList.remove('active');
    mobileOverlay.classList.add('hidden');
    hamburger.classList.remove('active');
    document.body.classList.remove('overflow-hidden');
  }

  mobileMenuBtn.addEventListener('click', toggleMobileMenu);
  closeMobileMenu.addEventListener('click', closeMenu);
  mobileOverlay.addEventListener('click', closeMenu);

  // Close menu on window resize
  window.addEventListener('resize', function() {
    if (window.innerWidth >= 1024) {
      closeMenu();
    }
  });
});
</script>

<main class="min-h-screen">
