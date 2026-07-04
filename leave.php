<?php
require_once __DIR__ . '/config.php';
$pageTitle = 'ছুটির আবেদন (Leave Letter)';

// ---------- Add leave letter ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_leave'])) {
    $stmt = $pdo->prepare("INSERT INTO leave_letters
        (employee_id, leave_type, leave_from, leave_to, reason, address_during_leave, contact_during_leave)
        VALUES (?,?,?,?,?,?,?)");
    $stmt->execute([
        $_POST['employee_id'],
        $_POST['leave_type'],
        $_POST['leave_from'],
        $_POST['leave_to'],
        trim($_POST['reason']),
        trim($_POST['address_during_leave']) ?: null,
        trim($_POST['contact_during_leave']) ?: null,
    ]);
    $newId = $pdo->lastInsertId();
    header('Location: leave.php?added=1&new_id=' . $newId);
    exit;
}

// ---------- Edit leave letter (admin only) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_leave'])) {
    require_login('login.php?next=leave.php');
    $stmt = $pdo->prepare("UPDATE leave_letters SET
        employee_id=?, leave_type=?, leave_from=?, leave_to=?, reason=?, address_during_leave=?, contact_during_leave=?
        WHERE id=?");
    $stmt->execute([
        $_POST['employee_id'],
        $_POST['leave_type'],
        $_POST['leave_from'],
        $_POST['leave_to'],
        trim($_POST['reason']),
        trim($_POST['address_during_leave']) ?: null,
        trim($_POST['contact_during_leave']) ?: null,
        $_POST['edit_id'],
    ]);
    header('Location: leave.php?updated=1');
    exit;
}

// ---------- Update status (admin only) ----------
if (isset($_GET['status']) && isset($_GET['id'])) {
    require_login('login.php?next=leave.php');
    $valid = ['approved', 'rejected', 'pending'];
    if (in_array($_GET['status'], $valid, true)) {
        $pdo->prepare("UPDATE leave_letters SET status=? WHERE id=?")->execute([$_GET['status'], $_GET['id']]);
    }
    header('Location: leave.php');
    exit;
}

// ---------- Delete (admin only) ----------
if (isset($_GET['delete'])) {
    require_login('login.php?next=leave.php');
    $pdo->prepare("DELETE FROM leave_letters WHERE id=?")->execute([$_GET['delete']]);
    header('Location: leave.php');
    exit;
}

$employees = $pdo->query("SELECT id, name, join_date FROM employees ORDER BY name")->fetchAll();

$leaves = $pdo->query("
    SELECT l.*, e.name AS emp_name, e.join_date
    FROM leave_letters l
    JOIN employees e ON e.id = l.employee_id
    ORDER BY l.applied_at DESC
")->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<?php if (isset($_GET['added'])): ?>
<div class="mb-4 px-4 py-3 rounded-lg bg-leaf/10 border border-leaf/30 text-leaf font-medium text-sm flex items-center justify-between">
  <span>✅ ছুটির আবেদন জমা হয়েছে।</span>
  <?php if (!empty($_GET['new_id'])): ?>
    <a href="letter.php?id=<?= (int)$_GET['new_id'] ?>" target="_blank" class="underline font-semibold">আবেদনপত্র দেখুন / প্রিন্ট করুন →</a>
  <?php endif; ?>
</div>
<?php endif; ?>
<?php if (isset($_GET['updated'])): ?>
<div class="mb-4 px-4 py-3 rounded-lg bg-leaf/10 border border-leaf/30 text-leaf font-medium text-sm">
  ✅ ছুটির আবেদন আপডেট হয়েছে।
</div>
<?php endif; ?>

<div class="flex justify-between items-center mb-5">
  <p class="text-ink/60 text-sm">মোট <?= count($leaves) ?> টি আবেদন</p>
  <button onclick="document.getElementById('leaveModal').classList.remove('hidden')"
          class="px-4 py-2 rounded-lg bg-brass text-ink text-sm font-bold hover:bg-brassL transition shadow">
    ＋ নতুন ছুটির আবেদন
  </button>
</div>

<div class="bg-card rounded-xl border border-black/5 shadow-sm overflow-hidden">
  <div class="overflow-x-auto">
  <table class="w-full text-base">
    <thead class="bg-paper text-ink/60 text-sm uppercase tracking-wide">
      <tr>
        <th class="text-left px-5 py-3">কর্মচারী</th>
        <th class="text-left px-3 py-3">ছুটির ধরন</th>
        <th class="text-left px-3 py-3">ছুটি শুরু</th>
        <th class="text-left px-3 py-3">ছুটি শেষ</th>
        <th class="text-right px-3 py-3">মোট দিন</th>
        <th class="text-left px-3 py-3">কারণ</th>
        <th class="text-left px-3 py-3">স্ট্যাটাস</th>
        <th class="px-3 py-3"></th>
      </tr>
    </thead>
    <tbody class="divide-y divide-black/5">
      <?php if (!$leaves): ?>
      <tr><td colspan="8" class="text-center py-10 text-ink/40">কোনো ছুটির আবেদন নেই।</td></tr>
      <?php endif; ?>
      <?php foreach ($leaves as $lv): ?>
      <tr class="hover:bg-paper/60">
        <td class="px-5 py-3 font-semibold text-ink"><?= e($lv['emp_name']) ?></td>
        <td class="px-3 py-3">
          <?php
            $typeLabel = ['casual'=>'নৈমিত্তিক','sick'=>'অসুস্থতাজনিত','earned'=>'অর্জিত','without_pay'=>'বিনা বেতনে'][$lv['leave_type']] ?? $lv['leave_type'];
          ?>
          <span class="text-xs font-medium px-2 py-1 rounded bg-ink/5 text-ink/70"><?= $typeLabel ?></span>
        </td>
        <td class="px-3 py-3 text-ink/70"><?= date('d M, Y', strtotime($lv['leave_from'])) ?></td>
        <td class="px-3 py-3 text-ink/70"><?= date('d M, Y', strtotime($lv['leave_to'])) ?></td>
        <td class="px-3 py-3 text-right font-bold text-ink"><?= (int)$lv['total_days'] ?></td>
        <td class="px-3 py-3 text-ink/60 max-w-[200px] truncate" title="<?= e($lv['reason']) ?>"><?= e($lv['reason']) ?></td>
        <td class="px-3 py-3">
          <?php
            $badge = [
              'pending'  => 'bg-brass/10 text-brass border-brass/30',
              'approved' => 'bg-leaf/10 text-leaf border-leaf/30',
              'rejected' => 'bg-rust/10 text-rust border-rust/30',
            ][$lv['status']];
            $label = ['pending'=>'অপেক্ষমাণ','approved'=>'অনুমোদিত','rejected'=>'বাতিল'][$lv['status']];
          ?>
          <span class="text-xs font-semibold px-2.5 py-1 rounded-full border <?= $badge ?>"><?= $label ?></span>
        </td>
        <td class="px-3 py-3 text-right whitespace-nowrap space-x-2">
          <a href="letter.php?id=<?= $lv['id'] ?>" target="_blank" class="text-brass hover:underline text-xs font-semibold">চিঠি</a>
          <?php if (is_logged_in()): ?>
            <button type="button"
               onclick='openEditLeave(<?= json_encode($lv, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'
               class="text-brass hover:underline text-xs font-semibold">সম্পাদনা</button>
            <?php if ($lv['status'] !== 'approved'): ?>
              <a href="?status=approved&id=<?= $lv['id'] ?>" class="text-leaf hover:underline text-xs font-semibold">অনুমোদন</a>
            <?php endif; ?>
            <?php if ($lv['status'] !== 'rejected'): ?>
              <a href="?status=rejected&id=<?= $lv['id'] ?>" class="text-rust hover:underline text-xs font-semibold">বাতিল</a>
            <?php endif; ?>
            <a href="?delete=<?= $lv['id'] ?>" onclick="return confirm('মুছে ফেলতে চান?')" class="text-ink/40 hover:text-ink text-xs font-semibold">মুছুন</a>
          <?php endif; ?>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  </div>
</div>

<!-- Add Leave Modal -->
<div id="leaveModal" class="hidden fixed inset-0 bg-black/40 flex items-center justify-center z-50 p-4">
  <div class="bg-card rounded-xl shadow-xl w-full max-w-md max-h-[90vh] overflow-y-auto">
    <div class="px-6 py-4 border-b border-black/5 flex items-center justify-between">
      <h3 class="font-bold text-ink">নতুন ছুটির আবেদন</h3>
      <button onclick="document.getElementById('leaveModal').classList.add('hidden')" class="text-ink/40 hover:text-ink">✕</button>
    </div>
    <form method="POST" class="p-6 space-y-4">
      <div>
        <label class="block text-xs font-semibold text-ink/60 mb-1">কর্মচারী</label>
        <select name="employee_id" required class="w-full rounded-lg border border-black/10 px-3 py-2 text-sm">
          <option value="">নির্বাচন করুন</option>
          <?php foreach ($employees as $emp): ?>
            <option value="<?= $emp['id'] ?>"><?= e($emp['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label class="block text-xs font-semibold text-ink/60 mb-1">ছুটির ধরন</label>
        <select name="leave_type" required class="w-full rounded-lg border border-black/10 px-3 py-2 text-sm">
          <option value="casual">নৈমিত্তিক ছুটি (Casual Leave)</option>
          <option value="sick">অসুস্থতাজনিত ছুটি (Sick Leave)</option>
          <option value="earned">অর্জিত ছুটি (Earned Leave)</option>
          <option value="without_pay">বিনা বেতনে ছুটি (Leave Without Pay)</option>
        </select>
      </div>
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
          <label class="block text-xs font-semibold text-ink/60 mb-1">ছুটি শুরু</label>
          <input type="date" name="leave_from" id="leave_from" required class="w-full rounded-lg border border-black/10 px-3 py-2 text-sm">
        </div>
        <div>
          <label class="block text-xs font-semibold text-ink/60 mb-1">ছুটি শেষ</label>
          <input type="date" name="leave_to" id="leave_to" required class="w-full rounded-lg border border-black/10 px-3 py-2 text-sm">
        </div>
      </div>
      <p id="dayCount" class="text-xs text-ink/50"></p>
      <div>
        <label class="block text-xs font-semibold text-ink/60 mb-1">কারণ</label>
        <textarea name="reason" rows="3" required class="w-full rounded-lg border border-black/10 px-3 py-2 text-sm" placeholder="ছুটির কারণ লিখুন..."></textarea>
      </div>
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
          <label class="block text-xs font-semibold text-ink/60 mb-1">ছুটিকালীন যোগাযোগের ঠিকানা (ঐচ্ছিক)</label>
          <input type="text" name="address_during_leave" class="w-full rounded-lg border border-black/10 px-3 py-2 text-sm">
        </div>
        <div>
          <label class="block text-xs font-semibold text-ink/60 mb-1">ছুটিকালীন মোবাইল নম্বর (ঐচ্ছিক)</label>
          <input type="text" name="contact_during_leave" class="w-full rounded-lg border border-black/10 px-3 py-2 text-sm">
        </div>
      </div>
      <div class="flex justify-end gap-2 pt-2">
        <button type="button" onclick="document.getElementById('leaveModal').classList.add('hidden')"
                class="px-4 py-2 rounded-lg text-sm font-semibold text-ink/60 hover:bg-paper">বাতিল</button>
        <button type="submit" name="add_leave" value="1"
                class="px-5 py-2 rounded-lg bg-brass text-ink text-sm font-bold hover:bg-brassL">জমা দিন</button>
      </div>
    </form>
  </div>
</div>

<script>
function updateDayCount() {
  const from = document.getElementById('leave_from').value;
  const to = document.getElementById('leave_to').value;
  const box = document.getElementById('dayCount');
  if (from && to) {
    const d1 = new Date(from), d2 = new Date(to);
    const days = Math.round((d2 - d1) / 86400000) + 1;
    box.textContent = days > 0 ? `মোট ছুটি: ${days} দিন` : 'তারিখ ঠিক নয় (শেষ তারিখ শুরুর পরে হতে হবে)';
    box.className = days > 0 ? 'text-xs text-leaf font-semibold' : 'text-xs text-rust font-semibold';
  } else {
    box.textContent = '';
  }
}
document.getElementById('leave_from').addEventListener('change', updateDayCount);
document.getElementById('leave_to').addEventListener('change', updateDayCount);
</script>

<!-- Edit Leave Modal -->
<div id="editLeaveModal" class="hidden fixed inset-0 bg-black/40 flex items-center justify-center z-50 p-4">
  <div class="bg-card rounded-xl shadow-xl w-full max-w-md max-h-[90vh] overflow-y-auto">
    <div class="px-6 py-4 border-b border-black/5 flex items-center justify-between">
      <h3 class="font-bold text-ink">ছুটির আবেদন সম্পাদনা করুন</h3>
      <button type="button" onclick="document.getElementById('editLeaveModal').classList.add('hidden')" class="text-ink/40 hover:text-ink">✕</button>
    </div>
    <form method="POST" class="p-6 space-y-4">
      <input type="hidden" name="edit_id" id="edit_leave_id">
      <div>
        <label class="block text-xs font-semibold text-ink/60 mb-1">কর্মচারী</label>
        <select name="employee_id" id="edit_leave_employee_id" required class="w-full rounded-lg border border-black/10 px-3 py-2 text-sm">
          <?php foreach ($employees as $emp): ?>
            <option value="<?= $emp['id'] ?>"><?= e($emp['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label class="block text-xs font-semibold text-ink/60 mb-1">ছুটির ধরন</label>
        <select name="leave_type" id="edit_leave_type" required class="w-full rounded-lg border border-black/10 px-3 py-2 text-sm">
          <option value="casual">নৈমিত্তিক ছুটি (Casual Leave)</option>
          <option value="sick">অসুস্থতাজনিত ছুটি (Sick Leave)</option>
          <option value="earned">অর্জিত ছুটি (Earned Leave)</option>
          <option value="without_pay">বিনা বেতনে ছুটি (Leave Without Pay)</option>
        </select>
      </div>
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
          <label class="block text-xs font-semibold text-ink/60 mb-1">ছুটি শুরু</label>
          <input type="date" name="leave_from" id="edit_leave_from" required class="w-full rounded-lg border border-black/10 px-3 py-2 text-sm">
        </div>
        <div>
          <label class="block text-xs font-semibold text-ink/60 mb-1">ছুটি শেষ</label>
          <input type="date" name="leave_to" id="edit_leave_to" required class="w-full rounded-lg border border-black/10 px-3 py-2 text-sm">
        </div>
      </div>
      <div>
        <label class="block text-xs font-semibold text-ink/60 mb-1">কারণ</label>
        <textarea name="reason" id="edit_leave_reason" rows="3" required class="w-full rounded-lg border border-black/10 px-3 py-2 text-sm"></textarea>
      </div>
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
          <label class="block text-xs font-semibold text-ink/60 mb-1">ছুটিকালীন ঠিকানা (ঐচ্ছিক)</label>
          <input type="text" name="address_during_leave" id="edit_leave_address" class="w-full rounded-lg border border-black/10 px-3 py-2 text-sm">
        </div>
        <div>
          <label class="block text-xs font-semibold text-ink/60 mb-1">ছুটিকালীন মোবাইল নম্বর (ঐচ্ছিক)</label>
          <input type="text" name="contact_during_leave" id="edit_leave_contact" class="w-full rounded-lg border border-black/10 px-3 py-2 text-sm">
        </div>
      </div>
      <div class="flex justify-end gap-2 pt-2">
        <button type="button" onclick="document.getElementById('editLeaveModal').classList.add('hidden')"
                class="px-4 py-2 rounded-lg text-sm font-semibold text-ink/60 hover:bg-paper">বাতিল</button>
        <button type="submit" name="edit_leave" value="1"
                class="px-5 py-2 rounded-lg bg-brass text-ink text-sm font-bold hover:bg-brassL">আপডেট করুন</button>
      </div>
    </form>
  </div>
</div>

<script>
function openEditLeave(lv) {
  document.getElementById('edit_leave_id').value = lv.id;
  document.getElementById('edit_leave_employee_id').value = lv.employee_id;
  document.getElementById('edit_leave_type').value = lv.leave_type;
  document.getElementById('edit_leave_from').value = lv.leave_from;
  document.getElementById('edit_leave_to').value = lv.leave_to;
  document.getElementById('edit_leave_reason').value = lv.reason || '';
  document.getElementById('edit_leave_address').value = lv.address_during_leave || '';
  document.getElementById('edit_leave_contact').value = lv.contact_during_leave || '';
  document.getElementById('editLeaveModal').classList.remove('hidden');
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
