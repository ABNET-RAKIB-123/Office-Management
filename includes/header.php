<?php
if (!isset($pdo)) { require_once __DIR__ . '/../config.php'; }
$current = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="bn">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= isset($pageTitle) ? e($pageTitle) . ' — AB-NET' : 'AB-NET Office Management' ?></title>
<script src="https://cdn.tailwindcss.com"></script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<script>
  tailwind.config = {
    theme: {
      extend: {
        fontFamily: {
          sans: ['Hind Siliguri', 'Inter', 'sans-serif'],
        },
        colors: {
          ink:   '#12232E',
          ink2:  '#1B3641',
          brass: '#C98A2B',
          brassL:'#E8B75A',
          paper: '#F6F3EC',
          card:  '#FFFFFF',
          rust:  '#A6402A',
          leaf:  '#2F6F4E',
        }
      }
    }
  }
</script>
<style>
  body { font-feature-settings: "tnum" 1; }
  .stub { border-style: dashed; }
  ::-webkit-scrollbar { width: 8px; height: 8px; }
  ::-webkit-scrollbar-thumb { background: #d8d2c4; border-radius: 8px; }
</style>
</head>
<body class="bg-paper text-ink font-sans min-h-screen">
<div class="flex min-h-screen">

  <!-- Mobile overlay -->
  <div id="sidebarOverlay" onclick="toggleSidebar()"
       class="hidden fixed inset-0 bg-black/50 z-30 md:hidden"></div>

  <!-- Sidebar -->
  <aside id="sidebar"
         class="w-64 bg-ink text-white flex-shrink-0 flex flex-col fixed inset-y-0 left-0 z-40 -translate-x-full transition-transform duration-200 md:static md:translate-x-0">
    <div class="px-6 py-6 border-b border-white/10 flex items-center justify-between">
      <div class="flex items-center gap-2">
        <div class="w-9 h-9 rounded-md bg-brass flex items-center justify-center font-extrabold text-ink">AB</div>
        <div>
          <p class="font-extrabold tracking-wide text-lg leading-none">AB-NET</p>
          <p class="text-[11px] text-white/50 tracking-widest uppercase">Office Hisab</p>
        </div>
      </div>
      <button onclick="toggleSidebar()" class="md:hidden text-white/60 hover:text-white text-xl leading-none">✕</button>
    </div>
    <nav class="flex-1 px-3 py-4 space-y-1 text-sm overflow-y-auto">
      <?php if (is_logged_in()): ?>
      <a href="index.php" class="flex items-center gap-3 px-3 py-2.5 rounded-lg transition <?= $current==='index.php' ? 'bg-brass text-ink font-semibold' : 'text-white/80 hover:bg-white/10' ?>">
        <span>📒</span><span>দৈনিক হিসাব</span>
      </a>
      <a href="employees.php" class="flex items-center gap-3 px-3 py-2.5 rounded-lg transition <?= $current==='employees.php' ? 'bg-brass text-ink font-semibold' : 'text-white/80 hover:bg-white/10' ?>">
        <span>👥</span><span>কর্মচারী তালিকা</span>
      </a>
      <?php endif; ?>
      <a href="leave.php" class="flex items-center gap-3 px-3 py-2.5 rounded-lg transition <?= $current==='leave.php' ? 'bg-brass text-ink font-semibold' : 'text-white/80 hover:bg-white/10' ?>">
        <span>✉️</span><span>ছুটির আবেদন</span>
      </a>
      <?php if (is_logged_in()): ?>
      <a href="leave_report.php" class="flex items-center gap-3 px-3 py-2.5 rounded-lg transition <?= $current==='leave_report.php' ? 'bg-brass text-ink font-semibold' : 'text-white/80 hover:bg-white/10' ?>">
        <span>📊</span><span>ছুটি ও ডিউটি রিপোর্ট</span>
      </a>
      <?php endif; ?>
    </nav>
    <div class="px-3 pb-3">
      <?php if (is_logged_in()): ?>
        <div class="px-3 py-2 mb-2 text-xs text-white/50">লগইন: <span class="text-white/80 font-semibold"><?= e($_SESSION['admin_username']) ?></span></div>
        <a href="logout.php" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-rust bg-rust/10 hover:bg-rust/20 transition font-semibold text-sm">
          <span>🔒</span><span>লগআউট</span>
        </a>
      <?php else: ?>
        <a href="login.php" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-white bg-white/10 hover:bg-white/20 transition font-semibold text-sm">
          <span>🔑</span><span>অ্যাডমিন লগইন</span>
        </a>
      <?php endif; ?>
    </div>
    <div class="px-6 py-4 border-t border-white/10 text-[11px] text-white/40">
      © <?= date('Y') ?> AB-NET
    </div>
  </aside>

  <!-- Main -->
  <div class="flex-1 flex flex-col min-w-0 w-full">
    <header class="bg-card border-b border-black/5 px-4 md:px-8 py-4 flex items-center justify-between sticky top-0 z-10 gap-3">
      <div class="flex items-center gap-3 min-w-0">
        <button onclick="toggleSidebar()" class="md:hidden text-ink/70 hover:text-ink text-2xl leading-none flex-shrink-0">☰</button>
        <h1 class="text-base md:text-xl font-bold text-ink truncate"><?= isset($pageTitle) ? e($pageTitle) : '' ?></h1>
      </div>
      <div class="text-xs md:text-sm text-ink/60 flex-shrink-0">আজ: <span class="font-semibold text-ink"><?= date('d M, Y (l)') ?></span></div>
    </header>
    <main class="flex-1 px-4 md:px-8 py-6">

