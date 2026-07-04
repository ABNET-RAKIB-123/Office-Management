<?php
require_once __DIR__ . '/config.php';
require_login();
$pageTitle = 'দৈনিক অফিস হিসাব';

// ---------- Handle new hisab entry ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_hisab'])) {
    $stmt = $pdo->prepare("INSERT INTO daily_hisab
        (hisab_date, employee_id, bill_cash, bill_bkash, deposit_cash, deposit_bkash, expense_cash, expense_bkash, note)
        VALUES (?,?,?,?,?,?,?,?,?)");
    $stmt->execute([
        $_POST['hisab_date'],
        $_POST['employee_id'],
        $_POST['bill_cash']  ?: 0,
        $_POST['bill_bkash'] ?: 0,
        $_POST['deposit_cash']  ?: 0,
        $_POST['deposit_bkash'] ?: 0,
        $_POST['expense_cash']  ?: 0,
        $_POST['expense_bkash'] ?: 0,
        trim($_POST['note']) ?: null,
    ]);
    header('Location: index.php?date=' . urlencode($_POST['hisab_date']) . '&added=1');
    exit;
}

// ---------- Handle edit hisab entry ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_hisab'])) {
    $stmt = $pdo->prepare("UPDATE daily_hisab SET
        hisab_date=?, employee_id=?, bill_cash=?, bill_bkash=?,
        deposit_cash=?, deposit_bkash=?, expense_cash=?, expense_bkash=?, note=?
        WHERE id=?");
    $stmt->execute([
        $_POST['hisab_date'],
        $_POST['employee_id'],
        $_POST['bill_cash']  ?: 0,
        $_POST['bill_bkash'] ?: 0,
        $_POST['deposit_cash']  ?: 0,
        $_POST['deposit_bkash'] ?: 0,
        $_POST['expense_cash']  ?: 0,
        $_POST['expense_bkash'] ?: 0,
        trim($_POST['note']) ?: null,
        $_POST['edit_id'],
    ]);
    header('Location: index.php?date=' . urlencode($_POST['hisab_date']) . '&updated=1');
    exit;
}

// ---------- Handle delete ----------
if (isset($_GET['delete'])) {
    $pdo->prepare("DELETE FROM daily_hisab WHERE id=?")->execute([$_GET['delete']]);
    header('Location: index.php?date=' . urlencode($_GET['date'] ?? date('Y-m-d')));
    exit;
}

// ---------- Date filter (current day shown by default) ----------
$filterDate = $_GET['date'] ?? date('Y-m-d');

$employees = $pdo->query("SELECT id, name FROM employees WHERE status='active' ORDER BY name")->fetchAll();

$stmt = $pdo->prepare("SELECT h.*, e.name AS emp_name
                        FROM daily_hisab h
                        JOIN employees e ON e.id = h.employee_id
                        WHERE h.hisab_date = ?
                        ORDER BY h.id DESC");
$stmt->execute([$filterDate]);
$rows = $stmt->fetchAll();

// Totals for the filtered day
$tBillCash = $tBillBkash = $tDepCash = $tDepBkash = $tExpCash = $tExpBkash = 0;
foreach ($rows as $r) {
    $tBillCash  += $r['bill_cash'];
    $tBillBkash += $r['bill_bkash'];
    $tDepCash   += $r['deposit_cash'];
    $tDepBkash  += $r['deposit_bkash'];
    $tExpCash   += $r['expense_cash'];
    $tExpBkash  += $r['expense_bkash'];
}
$tCollection = $tBillCash + $tBillBkash;
$tDeposit    = $tDepCash + $tDepBkash;
$tExpense    = $tExpCash + $tExpBkash;
$tInHand     = $tCollection - $tDeposit - $tExpense;

// ---------- Monthly totals (for the month containing filterDate) ----------
$monthStart = date('Y-m-01', strtotime($filterDate));
$monthEnd   = date('Y-m-t', strtotime($filterDate));
$banglaMonths = ['','জানুয়ারি','ফেব্রুয়ারি','মার্চ','এপ্রিল','মে','জুন','জুলাই','আগস্ট','সেপ্টেম্বর','অক্টোবর','নভেম্বর','ডিসেম্বর'];
$monthLabel = $banglaMonths[(int)date('n', strtotime($filterDate))] . ', ' . date('Y', strtotime($filterDate));

$mStmt = $pdo->prepare("SELECT
        COALESCE(SUM(bill_cash),0) AS bc, COALESCE(SUM(bill_bkash),0) AS bb,
        COALESCE(SUM(deposit_cash),0) AS dc, COALESCE(SUM(deposit_bkash),0) AS db,
        COALESCE(SUM(expense_cash),0) AS ec, COALESCE(SUM(expense_bkash),0) AS eb,
        COUNT(*) AS cnt
    FROM daily_hisab WHERE hisab_date BETWEEN ? AND ?");
$mStmt->execute([$monthStart, $monthEnd]);
$m = $mStmt->fetch();
$mCollection = $m['bc'] + $m['bb'];
$mDeposit    = $m['dc'] + $m['db'];
$mExpense    = $m['ec'] + $m['eb'];
$mInHand     = $mCollection - $mDeposit - $mExpense;

require_once __DIR__ . '/includes/header.php';
?>

<?php if (isset($_GET['added'])): ?>
<div class="mb-4 px-4 py-3 rounded-lg bg-leaf/10 border border-leaf/30 text-leaf font-medium text-sm">
  ✅ নতুন হিসাব এন্ট্রি সফলভাবে যোগ হয়েছে।
</div>
<?php endif; ?>
<?php if (isset($_GET['updated'])): ?>
<div class="mb-4 px-4 py-3 rounded-lg bg-leaf/10 border border-leaf/30 text-leaf font-medium text-sm">
  ✅ হিসাব এন্ট্রি সফলভাবে আপডেট হয়েছে।
</div>
<?php endif; ?>

<!-- Date filter bar -->
<form method="GET" class="bg-card rounded-xl border border-black/5 shadow-sm p-4 mb-6 flex flex-wrap items-end gap-3">
  <div>
    <label class="block text-xs font-semibold text-ink/60 mb-1">তারিখ ফিল্টার করুন</label>
    <input type="date" name="date" value="<?= e($filterDate) ?>"
           class="rounded-lg border-black/10 border px-3 py-2 text-sm focus:ring-2 focus:ring-brass focus:outline-none">
  </div>
  <button type="submit" class="px-4 py-2 rounded-lg bg-ink text-white text-sm font-semibold hover:bg-ink2 transition">ফিল্টার</button>
  <a href="index.php" class="px-4 py-2 rounded-lg bg-brass/10 text-brass border border-brass/30 text-sm font-semibold hover:bg-brass/20 transition">আজকের দিন</a>
  <?php if ($filterDate === date('Y-m-d')): ?>
    <span class="ml-2 text-xs font-semibold px-3 py-1.5 rounded-full bg-leaf/10 text-leaf border border-leaf/30">● আজকের হিসাব দেখানো হচ্ছে</span>
  <?php endif; ?>

  <button type="button" onclick="document.getElementById('addModal').classList.remove('hidden')"
          class="ml-auto px-4 py-2 rounded-lg bg-brass text-ink text-sm font-bold hover:bg-brassL transition shadow">
    ＋ নতুন হিসাব যোগ করুন
  </button>
</form>

<!-- Summary cards -->
<div class="grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
  <div class="bg-card rounded-xl border-l-4 border-brass shadow-sm p-4 stub border border-black/5">
    <p class="text-sm text-ink/60 font-semibold mb-1">মোট বিল কালেকশন</p>
    <p class="text-3xl font-extrabold text-ink">৳<?= money($tCollection) ?></p>
    <p class="text-sm text-ink/50 mt-1">ক্যাশ ৳<?= money($tBillCash) ?> · বিকাশ ৳<?= money($tBillBkash) ?></p>
  </div>
  <div class="bg-card rounded-xl border-l-4 border-leaf shadow-sm p-4 border border-black/5">
    <p class="text-sm text-ink/60 font-semibold mb-1">অফিসে জমা</p>
    <p class="text-3xl font-extrabold text-leaf">৳<?= money($tDeposit) ?></p>
    <p class="text-sm text-ink/50 mt-1">ক্যাশ ৳<?= money($tDepCash) ?> · বিকাশ ৳<?= money($tDepBkash) ?></p>
  </div>
  <div class="bg-card rounded-xl border-l-4 border-rust shadow-sm p-4 border border-black/5">
    <p class="text-sm text-ink/60 font-semibold mb-1">অফিস খরচ</p>
    <p class="text-3xl font-extrabold text-rust">৳<?= money($tExpense) ?></p>
    <p class="text-sm text-ink/50 mt-1">ক্যাশ ৳<?= money($tExpCash) ?> · বিকাশ ৳<?= money($tExpBkash) ?></p>
  </div>
  <div class="bg-ink rounded-xl shadow-sm p-4 text-white">
    <p class="text-sm text-white/70 font-semibold mb-1">হাতে বাকি (Collection − Deposit − Expense)</p>
    <p class="text-3xl font-extrabold text-brassL">৳<?= money($tInHand) ?></p>
  </div>
</div>

<!-- Monthly summary -->
<div class="bg-card rounded-xl border border-black/5 shadow-sm p-5 mb-6">
  <div class="flex items-center justify-between mb-4">
    <h2 class="font-bold text-ink">📅 <?= $monthLabel ?> মাসের সর্বমোট হিসাব</h2>
    <a href="leave_report.php" class="text-xs text-brass hover:underline font-semibold">বিস্তারিত রিপোর্ট দেখুন →</a>
  </div>
  <div class="grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-4 gap-4">
    <div class="rounded-lg border border-brass/30 bg-brass/5 p-4">
      <p class="text-xs text-ink/60 font-semibold mb-1">মাসের মোট কালেকশন</p>
      <p class="text-2xl font-extrabold text-ink">৳<?= money($mCollection) ?></p>
      <p class="text-xs text-ink/50 mt-1">ক্যাশ ৳<?= money($m['bc']) ?> · বিকাশ ৳<?= money($m['bb']) ?></p>
    </div>
    <div class="rounded-lg border border-leaf/30 bg-leaf/5 p-4">
      <p class="text-xs text-ink/60 font-semibold mb-1">মাসের মোট জমা</p>
      <p class="text-2xl font-extrabold text-leaf">৳<?= money($mDeposit) ?></p>
      <p class="text-xs text-ink/50 mt-1">ক্যাশ ৳<?= money($m['dc']) ?> · বিকাশ ৳<?= money($m['db']) ?></p>
    </div>
    <div class="rounded-lg border border-rust/30 bg-rust/5 p-4">
      <p class="text-xs text-ink/60 font-semibold mb-1">মাসের মোট খরচ</p>
      <p class="text-2xl font-extrabold text-rust">৳<?= money($mExpense) ?></p>
      <p class="text-xs text-ink/50 mt-1">ক্যাশ ৳<?= money($m['ec']) ?> · বিকাশ ৳<?= money($m['eb']) ?></p>
    </div>
    <div class="rounded-lg bg-ink p-4 text-white">
      <p class="text-xs text-white/70 font-semibold mb-1">মাসের হাতে বাকি</p>
      <p class="text-2xl font-extrabold text-brassL">৳<?= money($mInHand) ?></p>
      <p class="text-xs text-white/50 mt-1"><?= (int)$m['cnt'] ?> টি এন্ট্রি এই মাসে</p>
    </div>
  </div>
</div>

<!-- Table -->
<div class="bg-card rounded-xl border border-black/5 shadow-sm overflow-hidden">
  <div class="px-5 py-4 border-b border-black/5 flex items-center justify-between">
    <h2 class="font-bold text-ink"><?= date('d M, Y', strtotime($filterDate)) ?> তারিখের হিসাব</h2>
    <span class="text-sm text-ink/50"><?= count($rows) ?> টি এন্ট্রি</span>
  </div>
  <div class="overflow-x-auto">
  <table class="w-full text-base">
    <thead class="bg-paper text-ink/60 text-sm uppercase tracking-wide">
      <tr>
        <th class="text-left px-5 py-3">কর্মচারী</th>
        <th class="text-right px-3 py-3">বিল ক্যাশ</th>
        <th class="text-right px-3 py-3">বিল বিকাশ</th>
        <th class="text-right px-3 py-3">জমা ক্যাশ</th>
        <th class="text-right px-3 py-3">জমা বিকাশ</th>
        <th class="text-right px-3 py-3">খরচ ক্যাশ</th>
        <th class="text-right px-3 py-3">খরচ বিকাশ</th>
        <th class="text-left px-3 py-3">নোট</th>
        <th class="px-3 py-3"></th>
      </tr>
    </thead>
    <tbody class="divide-y divide-black/5">
      <?php if (!$rows): ?>
      <tr><td colspan="9" class="text-center py-10 text-ink/40">এই তারিখে কোনো হিসাব এন্ট্রি নেই।</td></tr>
      <?php endif; ?>
      <?php foreach ($rows as $r): ?>
      <tr class="hover:bg-paper/60">
        <td class="px-5 py-3 font-semibold text-ink"><?= e($r['emp_name']) ?></td>
        <td class="px-3 py-3 text-right">৳<?= money($r['bill_cash']) ?></td>
        <td class="px-3 py-3 text-right">৳<?= money($r['bill_bkash']) ?></td>
        <td class="px-3 py-3 text-right text-leaf">৳<?= money($r['deposit_cash']) ?></td>
        <td class="px-3 py-3 text-right text-leaf">৳<?= money($r['deposit_bkash']) ?></td>
        <td class="px-3 py-3 text-right text-rust">৳<?= money($r['expense_cash']) ?></td>
        <td class="px-3 py-3 text-right text-rust">৳<?= money($r['expense_bkash']) ?></td>
        <td class="px-3 py-3 text-ink/60"><?= e($r['note']) ?></td>
        <td class="px-3 py-3 text-right whitespace-nowrap space-x-3">
          <button type="button"
             onclick='openEdit(<?= json_encode($r, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'
             class="text-brass hover:underline text-xs font-semibold">সম্পাদনা</button>
          <a href="?delete=<?= $r['id'] ?>&date=<?= e($filterDate) ?>"
             onclick="return confirm('এই এন্ট্রি ডিলিট করতে চান?')"
             class="text-rust/70 hover:text-rust text-xs font-semibold">মুছুন</a>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  </div>
</div>

<!-- Add Hisab Modal -->
<div id="addModal" class="hidden fixed inset-0 bg-black/40 flex items-center justify-center z-50 p-4">
  <div class="bg-card rounded-xl shadow-xl w-full max-w-lg max-h-[90vh] overflow-y-auto">
    <div class="px-6 py-4 border-b border-black/5 flex items-center justify-between">
      <h3 class="font-bold text-ink">নতুন দৈনিক হিসাব এন্ট্রি</h3>
      <button onclick="document.getElementById('addModal').classList.add('hidden')" class="text-ink/40 hover:text-ink">✕</button>
    </div>
    <form method="POST" class="p-6 space-y-4">
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
          <label class="block text-xs font-semibold text-ink/60 mb-1">তারিখ</label>
          <input type="date" name="hisab_date" value="<?= e($filterDate) ?>" required
                 class="w-full rounded-lg border border-black/10 px-3 py-2 text-sm">
        </div>
        <div>
          <label class="block text-xs font-semibold text-ink/60 mb-1">কর্মচারী</label>
          <select name="employee_id" required class="w-full rounded-lg border border-black/10 px-3 py-2 text-sm">
            <option value="">নির্বাচন করুন</option>
            <?php foreach ($employees as $emp): ?>
              <option value="<?= $emp['id'] ?>"><?= e($emp['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <p class="text-xs font-bold text-ink/50 uppercase pt-2">বিল কালেকশন</p>
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div><label class="block text-xs text-ink/60 mb-1">ক্যাশ (৳)</label>
          <input type="number" step="0.01" name="bill_cash" value="0" class="w-full rounded-lg border border-black/10 px-3 py-2 text-sm"></div>
        <div><label class="block text-xs text-ink/60 mb-1">বিকাশ (৳)</label>
          <input type="number" step="0.01" name="bill_bkash" value="0" class="w-full rounded-lg border border-black/10 px-3 py-2 text-sm"></div>
      </div>

      <p class="text-xs font-bold text-ink/50 uppercase pt-2">অফিসে জমা</p>
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div><label class="block text-xs text-ink/60 mb-1">ক্যাশ (৳)</label>
          <input type="number" step="0.01" name="deposit_cash" value="0" class="w-full rounded-lg border border-black/10 px-3 py-2 text-sm"></div>
        <div><label class="block text-xs text-ink/60 mb-1">বিকাশ (৳)</label>
          <input type="number" step="0.01" name="deposit_bkash" value="0" class="w-full rounded-lg border border-black/10 px-3 py-2 text-sm"></div>
      </div>

      <p class="text-xs font-bold text-ink/50 uppercase pt-2">অফিস খরচ</p>
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div><label class="block text-xs text-ink/60 mb-1">ক্যাশ (৳)</label>
          <input type="number" step="0.01" name="expense_cash" value="0" class="w-full rounded-lg border border-black/10 px-3 py-2 text-sm"></div>
        <div><label class="block text-xs text-ink/60 mb-1">বিকাশ (৳)</label>
          <input type="number" step="0.01" name="expense_bkash" value="0" class="w-full rounded-lg border border-black/10 px-3 py-2 text-sm"></div>
      </div>

      <div>
        <label class="block text-xs font-semibold text-ink/60 mb-1">নোট (ঐচ্ছিক)</label>
        <input type="text" name="note" class="w-full rounded-lg border border-black/10 px-3 py-2 text-sm" placeholder="যেমন: বিদ্যুৎ বিল, চা-নাস্তা...">
      </div>

      <div class="flex justify-end gap-2 pt-2">
        <button type="button" onclick="document.getElementById('addModal').classList.add('hidden')"
                class="px-4 py-2 rounded-lg text-sm font-semibold text-ink/60 hover:bg-paper">বাতিল</button>
        <button type="submit" name="add_hisab" value="1"
                class="px-5 py-2 rounded-lg bg-brass text-ink text-sm font-bold hover:bg-brassL">সেভ করুন</button>
      </div>
    </form>
  </div>
</div>

<!-- Edit Hisab Modal -->
<div id="editModal" class="hidden fixed inset-0 bg-black/40 flex items-center justify-center z-50 p-4">
  <div class="bg-card rounded-xl shadow-xl w-full max-w-lg max-h-[90vh] overflow-y-auto">
    <div class="px-6 py-4 border-b border-black/5 flex items-center justify-between">
      <h3 class="font-bold text-ink">হিসাব এন্ট্রি সম্পাদনা করুন</h3>
      <button type="button" onclick="document.getElementById('editModal').classList.add('hidden')" class="text-ink/40 hover:text-ink">✕</button>
    </div>
    <form method="POST" class="p-6 space-y-4">
      <input type="hidden" name="edit_id" id="edit_id">
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
          <label class="block text-xs font-semibold text-ink/60 mb-1">তারিখ</label>
          <input type="date" name="hisab_date" id="edit_hisab_date" required
                 class="w-full rounded-lg border border-black/10 px-3 py-2 text-sm">
        </div>
        <div>
          <label class="block text-xs font-semibold text-ink/60 mb-1">কর্মচারী</label>
          <select name="employee_id" id="edit_employee_id" required class="w-full rounded-lg border border-black/10 px-3 py-2 text-sm">
            <?php foreach ($employees as $emp): ?>
              <option value="<?= $emp['id'] ?>"><?= e($emp['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <p class="text-xs font-bold text-ink/50 uppercase pt-2">বিল কালেকশন</p>
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div><label class="block text-xs text-ink/60 mb-1">ক্যাশ (৳)</label>
          <input type="number" step="0.01" name="bill_cash" id="edit_bill_cash" class="w-full rounded-lg border border-black/10 px-3 py-2 text-sm"></div>
        <div><label class="block text-xs text-ink/60 mb-1">বিকাশ (৳)</label>
          <input type="number" step="0.01" name="bill_bkash" id="edit_bill_bkash" class="w-full rounded-lg border border-black/10 px-3 py-2 text-sm"></div>
      </div>

      <p class="text-xs font-bold text-ink/50 uppercase pt-2">অফিসে জমা</p>
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div><label class="block text-xs text-ink/60 mb-1">ক্যাশ (৳)</label>
          <input type="number" step="0.01" name="deposit_cash" id="edit_deposit_cash" class="w-full rounded-lg border border-black/10 px-3 py-2 text-sm"></div>
        <div><label class="block text-xs text-ink/60 mb-1">বিকাশ (৳)</label>
          <input type="number" step="0.01" name="deposit_bkash" id="edit_deposit_bkash" class="w-full rounded-lg border border-black/10 px-3 py-2 text-sm"></div>
      </div>

      <p class="text-xs font-bold text-ink/50 uppercase pt-2">অফিস খরচ</p>
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div><label class="block text-xs text-ink/60 mb-1">ক্যাশ (৳)</label>
          <input type="number" step="0.01" name="expense_cash" id="edit_expense_cash" class="w-full rounded-lg border border-black/10 px-3 py-2 text-sm"></div>
        <div><label class="block text-xs text-ink/60 mb-1">বিকাশ (৳)</label>
          <input type="number" step="0.01" name="expense_bkash" id="edit_expense_bkash" class="w-full rounded-lg border border-black/10 px-3 py-2 text-sm"></div>
      </div>

      <div>
        <label class="block text-xs font-semibold text-ink/60 mb-1">নোট (ঐচ্ছিক)</label>
        <input type="text" name="note" id="edit_note" class="w-full rounded-lg border border-black/10 px-3 py-2 text-sm">
      </div>

      <div class="flex justify-end gap-2 pt-2">
        <button type="button" onclick="document.getElementById('editModal').classList.add('hidden')"
                class="px-4 py-2 rounded-lg text-sm font-semibold text-ink/60 hover:bg-paper">বাতিল</button>
        <button type="submit" name="edit_hisab" value="1"
                class="px-5 py-2 rounded-lg bg-brass text-ink text-sm font-bold hover:bg-brassL">আপডেট করুন</button>
      </div>
    </form>
  </div>
</div>

<script>
function openEdit(row) {
  document.getElementById('edit_id').value = row.id;
  document.getElementById('edit_hisab_date').value = row.hisab_date;
  document.getElementById('edit_employee_id').value = row.employee_id;
  document.getElementById('edit_bill_cash').value = row.bill_cash;
  document.getElementById('edit_bill_bkash').value = row.bill_bkash;
  document.getElementById('edit_deposit_cash').value = row.deposit_cash;
  document.getElementById('edit_deposit_bkash').value = row.deposit_bkash;
  document.getElementById('edit_expense_cash').value = row.expense_cash;
  document.getElementById('edit_expense_bkash').value = row.expense_bkash;
  document.getElementById('edit_note').value = row.note || '';
  document.getElementById('editModal').classList.remove('hidden');
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
