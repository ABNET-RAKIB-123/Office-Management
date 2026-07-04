<?php
require_once __DIR__ . '/config.php';
require_login();
$pageTitle = 'ছুটি ও ডিউটি রিপোর্ট';

$year  = isset($_GET['year'])  ? (int)$_GET['year']  : (int)date('Y');
$month = isset($_GET['month']) ? (int)$_GET['month'] : (int)date('n'); // 0 = সব মাস

$banglaMonths = ['','জানুয়ারি','ফেব্রুয়ারি','মার্চ','এপ্রিল','মে','জুন','জুলাই','আগস্ট','সেপ্টেম্বর','অক্টোবর','নভেম্বর','ডিসেম্বর'];

// year options: from earliest join_date year to current year
$minYearRow = $pdo->query("SELECT MIN(YEAR(join_date)) AS y FROM employees")->fetch();
$minYear = $minYearRow['y'] ?? date('Y');
$years = range((int)date('Y'), (int)$minYear);

$employees = $pdo->query("SELECT * FROM employees ORDER BY status ASC, name ASC")->fetchAll();

// pre-fetch all approved leaves grouped by employee for calculations
$leaveStmt = $pdo->query("SELECT employee_id, leave_from, leave_to, total_days FROM leave_letters WHERE status='approved'");
$allLeaves = $leaveStmt->fetchAll();

function daysOverlap($rangeStart, $rangeEnd, $leaveFrom, $leaveTo) {
    $start = max(strtotime($rangeStart), strtotime($leaveFrom));
    $end   = min(strtotime($rangeEnd), strtotime($leaveTo));
    if ($end < $start) return 0;
    return (int)round(($end - $start) / 86400) + 1;
}

$yearStart = "$year-01-01";
$yearEnd   = "$year-12-31";
$monthStart = $month ? sprintf('%04d-%02d-01', $year, $month) : null;
$monthEnd   = $month ? date('Y-m-t', strtotime($monthStart)) : null;

$report = [];
foreach ($employees as $emp) {
    $empEnd = $emp['leave_date'] ?: date('Y-m-d');

    $totalEmployedDays = (int)((strtotime($empEnd) - strtotime($emp['join_date'])) / 86400) + 1;

    $leaveAllTime  = 0;
    $leaveThisYear = 0;
    $leaveThisMonth = 0;

    foreach ($allLeaves as $lv) {
        if ($lv['employee_id'] != $emp['id']) continue;
        $leaveAllTime += (int)$lv['total_days'];
        $leaveThisYear += daysOverlap($yearStart, $yearEnd, $lv['leave_from'], $lv['leave_to']);
        if ($month) {
            $leaveThisMonth += daysOverlap($monthStart, $monthEnd, $lv['leave_from'], $lv['leave_to']);
        }
    }

    // days employed within the selected year (clipped to join/leave dates)
    $yearEmployedDays = daysOverlap($yearStart, $yearEnd, $emp['join_date'], $empEnd);
    $dutyThisYear = max(0, $yearEmployedDays - $leaveThisYear);

    $monthEmployedDays = $month ? daysOverlap($monthStart, $monthEnd, $emp['join_date'], $empEnd) : null;
    $dutyThisMonth = $month ? max(0, $monthEmployedDays - $leaveThisMonth) : null;

    $dutyAllTime = max(0, $totalEmployedDays - $leaveAllTime);

    $report[] = [
        'emp' => $emp,
        'total_employed_days' => $totalEmployedDays,
        'duty_all_time' => $dutyAllTime,
        'leave_all_time' => $leaveAllTime,
        'year_employed_days' => $yearEmployedDays,
        'duty_this_year' => $dutyThisYear,
        'leave_this_year' => $leaveThisYear,
        'month_employed_days' => $monthEmployedDays,
        'duty_this_month' => $dutyThisMonth,
        'leave_this_month' => $leaveThisMonth,
    ];
}

require_once __DIR__ . '/includes/header.php';
?>

<!-- Filter -->
<form method="GET" class="bg-card rounded-xl border border-black/5 shadow-sm p-4 mb-6 flex flex-wrap items-end gap-3">
  <div>
    <label class="block text-xs font-semibold text-ink/60 mb-1">বছর</label>
    <select name="year" class="rounded-lg border border-black/10 px-3 py-2 text-sm">
      <?php foreach ($years as $y): ?>
        <option value="<?= $y ?>" <?= $y == $year ? 'selected' : '' ?>><?= $y ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div>
    <label class="block text-xs font-semibold text-ink/60 mb-1">মাস</label>
    <select name="month" class="rounded-lg border border-black/10 px-3 py-2 text-sm">
      <option value="0" <?= $month == 0 ? 'selected' : '' ?>>সব মাস (শুধু বছর)</option>
      <?php for ($m = 1; $m <= 12; $m++): ?>
        <option value="<?= $m ?>" <?= $m == $month ? 'selected' : '' ?>><?= $banglaMonths[$m] ?></option>
      <?php endfor; ?>
    </select>
  </div>
  <button type="submit" class="px-4 py-2 rounded-lg bg-ink text-white text-sm font-semibold hover:bg-ink2 transition">রিপোর্ট দেখুন</button>
  <span class="ml-auto text-xs text-ink/50">সব হিসাব ফিল্টার করা তারিখসীমার সাথে ওভারল্যাপ অনুযায়ী গণনা করা হয়েছে</span>
</form>

<div class="bg-card rounded-xl border border-black/5 shadow-sm overflow-hidden mb-8">
  <div class="px-5 py-4 border-b border-black/5">
    <h2 class="font-bold text-ink">
      সারাংশ — <?= $month ? $banglaMonths[$month] . ', ' : '' ?><?= $year ?>
    </h2>
  </div>
  <div class="overflow-x-auto">
  <table class="w-full text-base">
    <thead class="bg-paper text-ink/60 text-sm uppercase tracking-wide">
      <tr>
        <th class="text-left px-5 py-3">কর্মচারী</th>
        <th class="text-left px-3 py-3">যোগদান</th>
        <?php if ($month): ?>
        <th class="text-right px-3 py-3 bg-brass/10">এই মাসে ছুটি</th>
        <th class="text-right px-3 py-3 bg-brass/10">এই মাসে ডিউটি</th>
        <?php endif; ?>
        <th class="text-right px-3 py-3">এই বছর ছুটি</th>
        <th class="text-right px-3 py-3">এই বছর ডিউটি</th>
        <th class="text-right px-3 py-3">সর্বমোট ছুটি</th>
        <th class="text-right px-3 py-3">সর্বমোট ডিউটি</th>
        <th class="text-left px-3 py-3">স্ট্যাটাস</th>
      </tr>
    </thead>
    <tbody class="divide-y divide-black/5">
      <?php foreach ($report as $r): $emp = $r['emp']; ?>
      <tr class="hover:bg-paper/60">
        <td class="px-5 py-3 font-semibold text-ink"><?= e($emp['name']) ?></td>
        <td class="px-3 py-3 text-ink/60 text-xs"><?= date('d M, Y', strtotime($emp['join_date'])) ?></td>
        <?php if ($month): ?>
        <td class="px-3 py-3 text-right font-semibold text-rust bg-brass/5"><?= $r['leave_this_month'] ?> দিন</td>
        <td class="px-3 py-3 text-right font-semibold text-leaf bg-brass/5"><?= $r['duty_this_month'] ?> দিন</td>
        <?php endif; ?>
        <td class="px-3 py-3 text-right text-rust"><?= $r['leave_this_year'] ?> দিন</td>
        <td class="px-3 py-3 text-right text-leaf"><?= $r['duty_this_year'] ?> দিন</td>
        <td class="px-3 py-3 text-right font-semibold text-rust"><?= $r['leave_all_time'] ?> দিন</td>
        <td class="px-3 py-3 text-right font-semibold text-leaf"><?= $r['duty_all_time'] ?> দিন</td>
        <td class="px-3 py-3">
          <?php if ($emp['status'] === 'active'): ?>
            <span class="text-xs font-semibold px-2.5 py-1 rounded-full bg-leaf/10 text-leaf border border-leaf/30">সক্রিয়</span>
          <?php else: ?>
            <span class="text-xs font-semibold px-2.5 py-1 rounded-full bg-rust/10 text-rust border border-rust/30">চাকরি ছেড়েছে</span>
          <?php endif; ?>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  </div>
</div>

<?php
// Detailed leave list for the selected period
$params = [];
$where = "l.status='approved'";
if ($month) {
    $where .= " AND l.leave_from <= ? AND l.leave_to >= ?";
    $params[] = $monthEnd;
    $params[] = $monthStart;
    $periodLabel = $banglaMonths[$month] . ', ' . $year . ' মাসের';
} else {
    $where .= " AND l.leave_from <= ? AND l.leave_to >= ?";
    $params[] = $yearEnd;
    $params[] = $yearStart;
    $periodLabel = $year . ' সালের';
}
$stmt = $pdo->prepare("
    SELECT l.*, e.name AS emp_name
    FROM leave_letters l
    JOIN employees e ON e.id = l.employee_id
    WHERE $where
    ORDER BY l.leave_from ASC
");
$stmt->execute($params);
$detailLeaves = $stmt->fetchAll();
?>

<div class="bg-card rounded-xl border border-black/5 shadow-sm overflow-hidden">
  <div class="px-5 py-4 border-b border-black/5">
    <h2 class="font-bold text-ink"><?= $periodLabel ?> ছুটির বিস্তারিত তালিকা</h2>
  </div>
  <div class="overflow-x-auto">
  <table class="w-full text-base">
    <thead class="bg-paper text-ink/60 text-sm uppercase tracking-wide">
      <tr>
        <th class="text-left px-5 py-3">কর্মচারী</th>
        <th class="text-left px-3 py-3">ছুটি শুরু</th>
        <th class="text-left px-3 py-3">ছুটি শেষ</th>
        <th class="text-right px-3 py-3">মোট দিন</th>
        <th class="text-left px-3 py-3">কারণ</th>
        <th class="px-3 py-3"></th>
      </tr>
    </thead>
    <tbody class="divide-y divide-black/5">
      <?php if (!$detailLeaves): ?>
      <tr><td colspan="6" class="text-center py-10 text-ink/40">এই সময়সীমায় কোনো অনুমোদিত ছুটি নেই।</td></tr>
      <?php endif; ?>
      <?php foreach ($detailLeaves as $lv): ?>
      <tr class="hover:bg-paper/60">
        <td class="px-5 py-3 font-semibold text-ink"><?= e($lv['emp_name']) ?></td>
        <td class="px-3 py-3 text-ink/70"><?= date('d M, Y', strtotime($lv['leave_from'])) ?></td>
        <td class="px-3 py-3 text-ink/70"><?= date('d M, Y', strtotime($lv['leave_to'])) ?></td>
        <td class="px-3 py-3 text-right font-semibold"><?= (int)$lv['total_days'] ?></td>
        <td class="px-3 py-3 text-ink/60 max-w-[240px] truncate" title="<?= e($lv['reason']) ?>"><?= e($lv['reason']) ?></td>
        <td class="px-3 py-3 text-right"><a href="letter.php?id=<?= $lv['id'] ?>" target="_blank" class="text-brass hover:underline text-xs font-semibold">চিঠি</a></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
