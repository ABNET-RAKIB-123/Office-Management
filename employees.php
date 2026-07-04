<?php
require_once __DIR__ . '/config.php';
require_login();
$pageTitle = 'কর্মচারী তালিকা';

// ---------- Add employee ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_employee'])) {
    $stmt = $pdo->prepare("INSERT INTO employees (name, phone, designation, join_date, leave_date, status)
                            VALUES (?,?,?,?,?,?)");
    $leaveDate = !empty($_POST['leave_date']) ? $_POST['leave_date'] : null;
    $status = $leaveDate ? 'inactive' : 'active';
    $stmt->execute([
        trim($_POST['name']),
        trim($_POST['phone']),
        trim($_POST['designation']),
        $_POST['join_date'],
        $leaveDate,
        $status,
    ]);
    header('Location: employees.php?added=1');
    exit;
}

// ---------- Edit employee ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_employee'])) {
    $leaveDate = !empty($_POST['leave_date']) ? $_POST['leave_date'] : null;
    $status = $leaveDate ? 'inactive' : 'active';
    $stmt = $pdo->prepare("UPDATE employees SET name=?, phone=?, designation=?, join_date=?, leave_date=?, status=? WHERE id=?");
    $stmt->execute([
        trim($_POST['name']),
        trim($_POST['phone']),
        trim($_POST['designation']),
        $_POST['join_date'],
        $leaveDate,
        $status,
        $_POST['edit_id'],
    ]);
    header('Location: employees.php?updated=1');
    exit;
}

// ---------- Mark employee as left (set leave_date) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_left'])) {
    $stmt = $pdo->prepare("UPDATE employees SET leave_date=?, status='inactive' WHERE id=?");
    $stmt->execute([$_POST['leave_date_mark'], $_POST['emp_id']]);
    header('Location: employees.php');
    exit;
}

// ---------- Delete ----------
if (isset($_GET['delete'])) {
    $pdo->prepare("DELETE FROM employees WHERE id=?")->execute([$_GET['delete']]);
    header('Location: employees.php');
    exit;
}

// ---------- Fetch employees with total approved leave days ----------
$employees = $pdo->query("
    SELECT e.*,
           COALESCE(SUM(CASE WHEN l.status='approved' THEN l.total_days ELSE 0 END), 0) AS leave_days_taken,
           DATEDIFF(COALESCE(e.leave_date, CURDATE()), e.join_date) + 1 AS days_with_company
    FROM employees e
    LEFT JOIN leave_letters l ON l.employee_id = e.id
    GROUP BY e.id
    ORDER BY e.status ASC, e.name ASC
")->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<?php if (isset($_GET['added'])): ?>
<div class="mb-4 px-4 py-3 rounded-lg bg-leaf/10 border border-leaf/30 text-leaf font-medium text-sm">
  ✅ নতুন কর্মচারী যোগ হয়েছে।
</div>
<?php endif; ?>
<?php if (isset($_GET['updated'])): ?>
<div class="mb-4 px-4 py-3 rounded-lg bg-leaf/10 border border-leaf/30 text-leaf font-medium text-sm">
  ✅ কর্মচারীর তথ্য আপডেট হয়েছে।
</div>
<?php endif; ?>

<div class="flex justify-between items-center mb-5">
  <p class="text-ink/60 text-sm">মোট <?= count($employees) ?> জন কর্মচারী</p>
  <button onclick="document.getElementById('empModal').classList.remove('hidden')"
          class="px-4 py-2 rounded-lg bg-brass text-ink text-sm font-bold hover:bg-brassL transition shadow">
    ＋ নতুন কর্মচারী যোগ করুন
  </button>
</div>

<div class="bg-card rounded-xl border border-black/5 shadow-sm overflow-hidden">
  <div class="overflow-x-auto">
  <table class="w-full text-base">
    <thead class="bg-paper text-ink/60 text-sm uppercase tracking-wide">
      <tr>
        <th class="text-left px-5 py-3">নাম</th>
        <th class="text-left px-3 py-3">পদবি</th>
        <th class="text-left px-3 py-3">ফোন</th>
        <th class="text-left px-3 py-3">যোগদানের তারিখ</th>
        <th class="text-left px-3 py-3">ছাড়ার তারিখ</th>
        <th class="text-right px-3 py-3">মোট ছুটি (দিন)</th>
        <th class="text-left px-3 py-3">স্ট্যাটাস</th>
        <th class="px-3 py-3"></th>
      </tr>
    </thead>
    <tbody class="divide-y divide-black/5">
      <?php foreach ($employees as $emp): ?>
      <tr class="hover:bg-paper/60">
        <td class="px-5 py-3 font-semibold text-ink"><?= e($emp['name']) ?></td>
        <td class="px-3 py-3 text-ink/70"><?= e($emp['designation']) ?></td>
        <td class="px-3 py-3 text-ink/70"><?= e($emp['phone']) ?></td>
        <td class="px-3 py-3 text-ink/70"><?= date('d M, Y', strtotime($emp['join_date'])) ?></td>
        <td class="px-3 py-3 text-ink/70"><?= $emp['leave_date'] ? date('d M, Y', strtotime($emp['leave_date'])) : '—' ?></td>
        <td class="px-3 py-3 text-right font-semibold"><?= (int)$emp['leave_days_taken'] ?></td>
        <td class="px-3 py-3">
          <?php if ($emp['status'] === 'active'): ?>
            <span class="text-xs font-semibold px-2.5 py-1 rounded-full bg-leaf/10 text-leaf border border-leaf/30">সক্রিয়</span>
          <?php else: ?>
            <span class="text-xs font-semibold px-2.5 py-1 rounded-full bg-rust/10 text-rust border border-rust/30">চাকরি ছেড়েছে</span>
          <?php endif; ?>
        </td>
        <td class="px-3 py-3 text-right whitespace-nowrap">
          <button type="button"
             onclick='openEditEmp(<?= json_encode($emp, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'
             class="text-brass hover:underline text-xs font-semibold mr-3">সম্পাদনা</button>
          <?php if ($emp['status'] === 'active'): ?>
            <button onclick="markLeft(<?= $emp['id'] ?>)" class="text-ink/60 hover:underline text-xs font-semibold mr-3">চাকরি ছাড়ার তারিখ দিন</button>
          <?php endif; ?>
          <a href="?delete=<?= $emp['id'] ?>" onclick="return confirm('মুছে ফেলতে চান?')" class="text-rust/70 hover:text-rust text-xs font-semibold">মুছুন</a>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  </div>
</div>

<!-- Add Employee Modal -->
<div id="empModal" class="hidden fixed inset-0 bg-black/40 flex items-center justify-center z-50 p-4">
  <div class="bg-card rounded-xl shadow-xl w-full max-w-md max-h-[90vh] overflow-y-auto">
    <div class="px-6 py-4 border-b border-black/5 flex items-center justify-between">
      <h3 class="font-bold text-ink">নতুন কর্মচারী যোগ করুন</h3>
      <button onclick="document.getElementById('empModal').classList.add('hidden')" class="text-ink/40 hover:text-ink">✕</button>
    </div>
    <form method="POST" class="p-6 space-y-4">
      <div>
        <label class="block text-xs font-semibold text-ink/60 mb-1">নাম</label>
        <input type="text" name="name" required class="w-full rounded-lg border border-black/10 px-3 py-2 text-sm">
      </div>
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
          <label class="block text-xs font-semibold text-ink/60 mb-1">ফোন</label>
          <input type="text" name="phone" class="w-full rounded-lg border border-black/10 px-3 py-2 text-sm">
        </div>
        <div>
          <label class="block text-xs font-semibold text-ink/60 mb-1">পদবি</label>
          <input type="text" name="designation" class="w-full rounded-lg border border-black/10 px-3 py-2 text-sm" placeholder="যেমন: বিল কালেক্টর">
        </div>
      </div>
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
          <label class="block text-xs font-semibold text-ink/60 mb-1">যোগদানের তারিখ</label>
          <input type="date" name="join_date" required class="w-full rounded-lg border border-black/10 px-3 py-2 text-sm">
        </div>
        <div>
          <label class="block text-xs font-semibold text-ink/60 mb-1">ছাড়ার তারিখ (যদি থাকে)</label>
          <input type="date" name="leave_date" class="w-full rounded-lg border border-black/10 px-3 py-2 text-sm">
        </div>
      </div>
      <div class="flex justify-end gap-2 pt-2">
        <button type="button" onclick="document.getElementById('empModal').classList.add('hidden')"
                class="px-4 py-2 rounded-lg text-sm font-semibold text-ink/60 hover:bg-paper">বাতিল</button>
        <button type="submit" name="add_employee" value="1"
                class="px-5 py-2 rounded-lg bg-brass text-ink text-sm font-bold hover:bg-brassL">সেভ করুন</button>
      </div>
    </form>
  </div>
</div>

<!-- Mark Left Modal -->
<div id="leftModal" class="hidden fixed inset-0 bg-black/40 flex items-center justify-center z-50 p-4">
  <div class="bg-card rounded-xl shadow-xl w-full max-w-sm max-h-[90vh] overflow-y-auto">
    <div class="px-6 py-4 border-b border-black/5 flex items-center justify-between">
      <h3 class="font-bold text-ink">চাকরি ছাড়ার তারিখ</h3>
      <button onclick="document.getElementById('leftModal').classList.add('hidden')" class="text-ink/40 hover:text-ink">✕</button>
    </div>
    <form method="POST" class="p-6 space-y-4">
      <input type="hidden" name="emp_id" id="leftEmpId">
      <div>
        <label class="block text-xs font-semibold text-ink/60 mb-1">তারিখ</label>
        <input type="date" name="leave_date_mark" required value="<?= date('Y-m-d') ?>" class="w-full rounded-lg border border-black/10 px-3 py-2 text-sm">
      </div>
      <div class="flex justify-end gap-2 pt-2">
        <button type="submit" name="mark_left" value="1"
                class="px-5 py-2 rounded-lg bg-rust text-white text-sm font-bold hover:bg-rust/90">নিশ্চিত করুন</button>
      </div>
    </form>
  </div>
</div>

<!-- Edit Employee Modal -->
<div id="editEmpModal" class="hidden fixed inset-0 bg-black/40 flex items-center justify-center z-50 p-4">
  <div class="bg-card rounded-xl shadow-xl w-full max-w-md max-h-[90vh] overflow-y-auto">
    <div class="px-6 py-4 border-b border-black/5 flex items-center justify-between">
      <h3 class="font-bold text-ink">কর্মচারীর তথ্য সম্পাদনা করুন</h3>
      <button type="button" onclick="document.getElementById('editEmpModal').classList.add('hidden')" class="text-ink/40 hover:text-ink">✕</button>
    </div>
    <form method="POST" class="p-6 space-y-4">
      <input type="hidden" name="edit_id" id="edit_emp_id">
      <div>
        <label class="block text-xs font-semibold text-ink/60 mb-1">নাম</label>
        <input type="text" name="name" id="edit_emp_name" required class="w-full rounded-lg border border-black/10 px-3 py-2 text-sm">
      </div>
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
          <label class="block text-xs font-semibold text-ink/60 mb-1">ফোন</label>
          <input type="text" name="phone" id="edit_emp_phone" class="w-full rounded-lg border border-black/10 px-3 py-2 text-sm">
        </div>
        <div>
          <label class="block text-xs font-semibold text-ink/60 mb-1">পদবি</label>
          <input type="text" name="designation" id="edit_emp_designation" class="w-full rounded-lg border border-black/10 px-3 py-2 text-sm">
        </div>
      </div>
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
          <label class="block text-xs font-semibold text-ink/60 mb-1">যোগদানের তারিখ</label>
          <input type="date" name="join_date" id="edit_emp_join_date" required class="w-full rounded-lg border border-black/10 px-3 py-2 text-sm">
        </div>
        <div>
          <label class="block text-xs font-semibold text-ink/60 mb-1">ছাড়ার তারিখ (যদি থাকে)</label>
          <input type="date" name="leave_date" id="edit_emp_leave_date" class="w-full rounded-lg border border-black/10 px-3 py-2 text-sm">
        </div>
      </div>
      <p class="text-xs text-ink/40">ছাড়ার তারিখ খালি রাখলে কর্মচারীর স্ট্যাটাস স্বয়ংক্রিয়ভাবে "সক্রিয়" হয়ে যাবে।</p>
      <div class="flex justify-end gap-2 pt-2">
        <button type="button" onclick="document.getElementById('editEmpModal').classList.add('hidden')"
                class="px-4 py-2 rounded-lg text-sm font-semibold text-ink/60 hover:bg-paper">বাতিল</button>
        <button type="submit" name="edit_employee" value="1"
                class="px-5 py-2 rounded-lg bg-brass text-ink text-sm font-bold hover:bg-brassL">আপডেট করুন</button>
      </div>
    </form>
  </div>
</div>

<script>
function markLeft(id) {
  document.getElementById('leftEmpId').value = id;
  document.getElementById('leftModal').classList.remove('hidden');
}
function openEditEmp(emp) {
  document.getElementById('edit_emp_id').value = emp.id;
  document.getElementById('edit_emp_name').value = emp.name;
  document.getElementById('edit_emp_phone').value = emp.phone || '';
  document.getElementById('edit_emp_designation').value = emp.designation || '';
  document.getElementById('edit_emp_join_date').value = emp.join_date;
  document.getElementById('edit_emp_leave_date').value = emp.leave_date || '';
  document.getElementById('editEmpModal').classList.remove('hidden');
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
