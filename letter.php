<?php
require_once __DIR__ . '/config.php';

$id = $_GET['id'] ?? 0;
$stmt = $pdo->prepare("
    SELECT l.*, e.name AS emp_name, e.designation, e.join_date, e.phone
    FROM leave_letters l
    JOIN employees e ON e.id = l.employee_id
    WHERE l.id = ?
");
$stmt->execute([$id]);
$lv = $stmt->fetch();

if (!$lv) {
    die('আবেদনপত্র পাওয়া যায়নি।');
}

$typeLabel = [
    'casual'      => 'নৈমিত্তিক ছুটি (Casual Leave)',
    'sick'        => 'অসুস্থতাজনিত ছুটি (Sick Leave)',
    'earned'      => 'অর্জিত ছুটি (Earned Leave)',
    'without_pay' => 'বিনা বেতনে ছুটি (Leave Without Pay)',
][$lv['leave_type']] ?? $lv['leave_type'];

$statusLabel = ['pending' => 'অপেক্ষমাণ', 'approved' => 'অনুমোদিত', 'rejected' => 'বাতিল'][$lv['status']];

// Bangla number-ish date formatting (Gregorian, Bangla month names)
$banglaMonths = ['জানুয়ারি','ফেব্রুয়ারি','মার্চ','এপ্রিল','মে','জুন','জুলাই','আগস্ট','সেপ্টেম্বর','অক্টোবর','নভেম্বর','ডিসেম্বর'];
function banglaDate($dateStr, $months) {
    $t = strtotime($dateStr);
    return date('d', $t) . ' ' . $months[(int)date('n', $t) - 1] . ', ' . date('Y', $t);
}
?>
<!DOCTYPE html>
<html lang="bn">
<head>
<meta charset="UTF-8">
<title>ছুটির আবেদনপত্র — <?= e($lv['emp_name']) ?></title>
<link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
  * { box-sizing: border-box; }
  body {
    font-family: 'Hind Siliguri', sans-serif;
    background: #e9e6dd;
    margin: 0;
    padding: 30px 0;
  }
  .toolbar {
    max-width: 800px;
    margin: 0 auto 16px;
    display: flex;
    justify-content: flex-end;
    gap: 10px;
  }
  .toolbar button, .toolbar a {
    background: #12232E;
    color: #fff;
    border: none;
    padding: 10px 18px;
    border-radius: 8px;
    font-family: inherit;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
    text-decoration: none;
    display: inline-block;
  }
  .toolbar .print-btn { background: #C98A2B; color: #12232E; }
  .sheet {
    max-width: 800px;
    margin: 0 auto;
    background: #fff;
    padding: 60px 70px;
    box-shadow: 0 2px 12px rgba(0,0,0,0.12);
    line-height: 1.9;
    font-size: 16px;
    color: #1a1a1a;
  }
  .letterhead {
    text-align: center;
    border-bottom: 3px solid #12232E;
    padding-bottom: 14px;
    margin-bottom: 30px;
  }
  .letterhead .co { font-size: 24px; font-weight: 700; color: #12232E; letter-spacing: 1px; }
  .letterhead .sub { font-size: 12px; color: #666; letter-spacing: 3px; text-transform: uppercase; margin-top: 2px; }
  .date-line { text-align: right; margin-bottom: 24px; font-size: 15px; }
  .to-block { margin-bottom: 20px; }
  .subject { margin: 20px 0; font-weight: 700; text-decoration: underline; }
  p { margin: 0 0 16px; text-align: justify; }
  .details {
    background: #f6f3ec;
    border: 1px dashed #b8ae95;
    padding: 16px 20px;
    margin: 20px 0;
    font-size: 15px;
  }
  .details div { display: flex; justify-content: space-between; padding: 4px 0; border-bottom: 1px dotted #d8d2c0; }
  .details div:last-child { border-bottom: none; }
  .details .lbl { color: #555; }
  .details .val { font-weight: 600; }
  .sign-area {
    display: flex;
    justify-content: space-between;
    margin-top: 70px;
  }
  .sign-box { width: 45%; text-align: center; }
  .sign-box .line { border-top: 1px solid #333; margin-bottom: 6px; padding-top: 6px; }
  .status-stamp {
    display: inline-block;
    margin-top: 8px;
    padding: 4px 14px;
    border-radius: 4px;
    font-weight: 700;
    font-size: 13px;
    border: 2px solid;
  }
  .status-approved { color: #2F6F4E; border-color: #2F6F4E; }
  .status-pending  { color: #C98A2B; border-color: #C98A2B; }
  .status-rejected { color: #A6402A; border-color: #A6402A; }

  @media print {
    body { background: #fff; padding: 0; }
    .toolbar { display: none; }
    .sheet { box-shadow: none; margin: 0; max-width: 100%; padding: 20px 40px; }
  }

  @media screen and (max-width: 640px) {
    body { padding: 14px 0; }
    .toolbar { max-width: 100%; padding: 0 14px 12px; }
    .sheet { padding: 28px 20px; font-size: 15px; }
    .letterhead .co { font-size: 20px; }
    .sign-area { flex-direction: column; gap: 40px; }
    .sign-box { width: 100%; text-align: left; }
    .details div { flex-direction: column; gap: 2px; padding: 8px 0; }
  }
</style>
</head>
<body>

  <div class="toolbar">
    <a href="leave.php">← ফিরে যান</a>
    <button class="print-btn" onclick="window.print()">🖨️ প্রিন্ট করুন</button>
  </div>

  <div class="sheet">
    <div class="letterhead">
      <div class="co">AB-NET</div>
      <div class="sub">Office Management</div>
    </div>

    <div class="date-line">তারিখ: <?= banglaDate($lv['applied_at'], $banglaMonths) ?></div>

    <div class="to-block">
      বরাবর,<br>
      ব্যবস্থাপক / কর্তৃপক্ষ<br>
      AB-NET
    </div>

    <div class="subject">বিষয়: <?= e($typeLabel) ?> মঞ্জুরের জন্য আবেদন।</div>

    <p>
      জনাব,<br>
      সবিনয় নিবেদন এই যে, আমি <strong><?= e($lv['emp_name']) ?></strong>,
      <strong><?= e($lv['designation'] ?: '—') ?></strong> পদে আপনার প্রতিষ্ঠানে
      <?= banglaDate($lv['join_date'], $banglaMonths) ?> তারিখ হতে কর্মরত আছি।
      আমি নিম্নবর্ণিত কারণে
      <strong><?= banglaDate($lv['leave_from'], $banglaMonths) ?></strong> তারিখ হতে
      <strong><?= banglaDate($lv['leave_to'], $banglaMonths) ?></strong> তারিখ পর্যন্ত
      মোট <strong><?= (int)$lv['total_days'] ?> দিন</strong> ছুটি ভোগ করতে ইচ্ছুক।
    </p>

    <p><strong>ছুটির কারণ:</strong> <?= nl2br(e($lv['reason'])) ?></p>

    <div class="details">
      <div><span class="lbl">ছুটির ধরন</span><span class="val"><?= e($typeLabel) ?></span></div>
      <div><span class="lbl">ছুটি শুরু</span><span class="val"><?= banglaDate($lv['leave_from'], $banglaMonths) ?></span></div>
      <div><span class="lbl">ছুটি শেষ</span><span class="val"><?= banglaDate($lv['leave_to'], $banglaMonths) ?></span></div>
      <div><span class="lbl">মোট দিন</span><span class="val"><?= (int)$lv['total_days'] ?> দিন</span></div>
      <?php if ($lv['address_during_leave']): ?>
      <div><span class="lbl">ছুটিকালীন ঠিকানা</span><span class="val"><?= e($lv['address_during_leave']) ?></span></div>
      <?php endif; ?>
      <div><span class="lbl">যোগাযোগের নম্বর</span><span class="val"><?= e($lv['contact_during_leave'] ?: $lv['phone']) ?></span></div>
    </div>

    <p>
      অতএব, মহোদয়ের নিকট আকুল আবেদন এই যে, উপরোক্ত বিষয়টি সদয় বিবেচনা করে
      উল্লেখিত সময়ের জন্য আমাকে ছুটি মঞ্জুর করে বাধিত করবেন।
    </p>

    <div>
      বর্তমান আবেদনের অবস্থা:
      <span class="status-stamp status-<?= $lv['status'] ?>"><?= $statusLabel ?></span>
    </div>

    <div class="sign-area">
      <div class="sign-box">
        <div class="line">অনুমোদনকারী কর্তৃপক্ষের স্বাক্ষর</div>
        <div style="font-size:13px;color:#666;">তারিখ: ______________</div>
      </div>
      <div class="sign-box">
        <div class="line"><?= e($lv['emp_name']) ?></div>
        <div style="font-size:13px;color:#666;">নিবেদক / আবেদনকারীর স্বাক্ষর</div>
      </div>
    </div>
  </div>

</body>
</html>
