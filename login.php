<?php
require_once __DIR__ . '/config.php';

if (is_logged_in()) {
    header('Location: index.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare("SELECT * FROM admins WHERE username = ?");
    $stmt->execute([$username]);
    $admin = $stmt->fetch();

    if ($admin && password_verify($password, $admin['password_hash'])) {
        $_SESSION['admin_id'] = $admin['id'];
        $_SESSION['admin_username'] = $admin['username'];
        $next = $_GET['next'] ?? 'index.php';
        header('Location: ' . $next);
        exit;
    } else {
        $error = 'ইউজারনেম অথবা পাসওয়ার্ড সঠিক নয়।';
    }
}
?>
<!DOCTYPE html>
<html lang="bn">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>অ্যাডমিন লগইন — AB-NET</title>
<script src="https://cdn.tailwindcss.com"></script>
<link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&display=swap" rel="stylesheet">
<script>
  tailwind.config = { theme: { extend: { fontFamily: { sans: ['Hind Siliguri','sans-serif'] },
    colors: { ink:'#12232E', brass:'#C98A2B', brassL:'#E8B75A', paper:'#F6F3EC', rust:'#A6402A' } } } }
</script>
</head>
<body class="bg-paper font-sans min-h-screen flex items-center justify-center p-4">
  <div class="w-full max-w-sm">
    <div class="text-center mb-6">
      <div class="w-14 h-14 rounded-xl bg-brass flex items-center justify-center font-extrabold text-ink text-xl mx-auto mb-3">AB</div>
      <h1 class="text-xl font-extrabold text-ink">AB-NET Admin লগইন</h1>
      <p class="text-sm text-ink/50 mt-1">দৈনিক হিসাব, কর্মচারী তালিকা ও রিপোর্ট দেখতে লগইন করুন</p>
    </div>

    <div class="bg-white rounded-xl border border-black/5 shadow-sm p-6">
      <?php if ($error): ?>
      <div class="mb-4 px-3 py-2 rounded-lg bg-rust/10 border border-rust/30 text-rust text-sm font-medium">
        <?= e($error) ?>
      </div>
      <?php endif; ?>
      <form method="POST" class="space-y-4">
        <div>
          <label class="block text-xs font-semibold text-ink/60 mb-1">ইউজারনেম</label>
          <input type="text" name="username" required autofocus
                 class="w-full rounded-lg border border-black/10 px-3 py-2.5 text-sm focus:ring-2 focus:ring-brass focus:outline-none">
        </div>
        <div>
          <label class="block text-xs font-semibold text-ink/60 mb-1">পাসওয়ার্ড</label>
          <input type="password" name="password" required
                 class="w-full rounded-lg border border-black/10 px-3 py-2.5 text-sm focus:ring-2 focus:ring-brass focus:outline-none">
        </div>
        <button type="submit"
                class="w-full py-2.5 rounded-lg bg-brass text-ink font-bold text-sm hover:bg-brassL transition">
          লগইন করুন
        </button>
      </form>
    </div>

    <p class="text-center text-sm text-ink/50 mt-5">
      শুধু ছুটির আবেদন করতে চান?
      <a href="leave.php" class="text-brass font-semibold hover:underline">এখানে যান →</a>
    </p>
  </div>
</body>
</html>
