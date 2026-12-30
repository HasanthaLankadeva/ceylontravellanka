<?php
require_once 'auth.php';
requireRole(['admin', 'manager']);
require_once 'db.php'; // Expects $pdo instance of PDO
require_once __DIR__ . '/../config/config.php';

date_default_timezone_set('Asia/Colombo');

$successMsg = '';
$errorMsg   = '';

// Selected month (YYYY-MM)
$selectedMonth = trim($_GET['month'] ?? date('Y-m'));
if (!preg_match('/^\d{4}-\d{2}$/', $selectedMonth)) {
    $selectedMonth = date('Y-m');
}

$monthStart  = $selectedMonth . '-01';
$daysInMonth = (int)date('t', strtotime($monthStart));
$monthEnd    = $selectedMonth . '-' . str_pad($daysInMonth, 2, '0', STR_PAD_LEFT);
$today       = date('Y-m-d');

$prevMonth = date('Y-m', strtotime($monthStart . ' -1 month'));
$nextMonth = date('Y-m', strtotime($monthStart . ' +1 month'));

// --- SAVE / UPDATE DAILY INCOME OR AD COST SETTINGS ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    try {
        if ($_POST['action'] === 'save_day') {
            $entryDate    = trim($_POST['entry_date'] ?? '');
            $indiaIncome  = max(0, floatval($_POST['india_income'] ?? 0));
            $europeIncome = max(0, floatval($_POST['europe_income'] ?? 0));
            $notes        = trim($_POST['notes'] ?? '');

            $updateCosts  = !empty($_POST['update_costs']);
            $indiaCost    = max(0, floatval($_POST['india_ad_cost'] ?? 0));
            $europeCost   = max(0, floatval($_POST['europe_ad_cost'] ?? 0));
            $salary       = max(0, floatval($_POST['monthly_salary'] ?? 0));

            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $entryDate)) {
                $errorMsg = 'Invalid date selected.';
            } else {
                $pdo->beginTransaction();

                // Save daily income (only for this specific day)
                $stmt = $pdo->prepare("
                    INSERT INTO daily_profit_entries (entry_date, india_income, europe_income, notes)
                    VALUES (?, ?, ?, ?)
                    ON DUPLICATE KEY UPDATE
                        india_income  = VALUES(india_income),
                        europe_income = VALUES(europe_income),
                        notes         = VALUES(notes)
                ");
                $stmt->execute([$entryDate, $indiaIncome, $europeIncome, $notes ?: null]);

                // Optional: update ad costs / salary from this date forward
                if ($updateCosts) {
                    $cStmt = $pdo->prepare("
                        INSERT INTO daily_profit_settings (effective_date, india_ad_cost, europe_ad_cost, monthly_salary)
                        VALUES (?, ?, ?, ?)
                        ON DUPLICATE KEY UPDATE
                            india_ad_cost  = VALUES(india_ad_cost),
                            europe_ad_cost = VALUES(europe_ad_cost),
                            monthly_salary = VALUES(monthly_salary)
                    ");
                    $cStmt->execute([$entryDate, $indiaCost, $europeCost, $salary]);
                }

                $pdo->commit();

                if (function_exists('logActivity')) {
                    logActivity($pdo, 'update_daily_profit', 'daily_profit', "Updated daily profit for {$entryDate}");
                }
                $successMsg = "Saved data for {$entryDate}" . ($updateCosts ? " (costs updated from this date forward)." : ".");
            }
        } elseif ($_POST['action'] === 'save_costs') {
            $effectiveDate = trim($_POST['effective_date'] ?? $today);
            $indiaCost     = max(0, floatval($_POST['india_ad_cost'] ?? 0));
            $europeCost    = max(0, floatval($_POST['europe_ad_cost'] ?? 0));
            $salary        = max(0, floatval($_POST['monthly_salary'] ?? 0));

            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $effectiveDate)) {
                $errorMsg = "Invalid effective date received: " . htmlspecialchars($effectiveDate);
            } else {
                $check = $pdo->prepare("SELECT id FROM daily_profit_settings WHERE DATE(effective_date) = ? LIMIT 1");
                $check->execute([$effectiveDate]);
                $existingId = $check->fetchColumn();

                if ($existingId) {
                    $stmt = $pdo->prepare("
                        UPDATE daily_profit_settings
                        SET india_ad_cost = ?, europe_ad_cost = ?, monthly_salary = ?
                        WHERE id = ?
                    ");
                    $stmt->execute([$indiaCost, $europeCost, $salary, $existingId]);
                } else {
                    $stmt = $pdo->prepare("
                        INSERT INTO daily_profit_settings (effective_date, india_ad_cost, europe_ad_cost, monthly_salary)
                        VALUES (?, ?, ?, ?)
                    ");
                    $stmt->execute([$effectiveDate, $indiaCost, $europeCost, $salary]);
                }

                $successMsg = "Saved! Effective {$effectiveDate}: India={$indiaCost}, Europe={$europeCost}, Salary={$salary}";
            }
        }
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Daily Profit Error: ' . $e->getMessage());
        $errorMsg = 'Database error: Could not save record.';
    }
}

// --- FETCH SETTINGS (CARRY-FORWARD) ---
// Latest setting BEFORE the selected month starts
$baseStmt = $pdo->prepare("
    SELECT india_ad_cost, europe_ad_cost, monthly_salary
    FROM daily_profit_settings
    WHERE effective_date < ?
    ORDER BY effective_date DESC
    LIMIT 1
");
$baseStmt->execute([$monthStart]);
$baseSetting = $baseStmt->fetch(PDO::FETCH_ASSOC) ?: [
    'india_ad_cost'  => 0.0,
    'europe_ad_cost' => 0.0,
    'monthly_salary' => 0.0,
];

// Any setting changes WITHIN the selected month
$monthSetStmt = $pdo->prepare("
    SELECT effective_date, india_ad_cost, europe_ad_cost, monthly_salary
    FROM daily_profit_settings
    WHERE effective_date BETWEEN ? AND ?
    ORDER BY effective_date ASC
");
$monthSetStmt->execute([$monthStart, $monthEnd]);
$monthSettingsMap = [];
foreach ($monthSetStmt->fetchAll(PDO::FETCH_ASSOC) as $s) {
    $monthSettingsMap[$s['effective_date']] = $s;
}

// --- FETCH DAILY INCOME ENTRIES FOR THE MONTH ---
$entriesStmt = $pdo->prepare("
    SELECT entry_date, india_income, europe_income, notes
    FROM daily_profit_entries
    WHERE entry_date BETWEEN ? AND ?
");
$entriesStmt->execute([$monthStart, $monthEnd]);
$entriesMap = [];
foreach ($entriesStmt->fetchAll(PDO::FETCH_ASSOC) as $e) {
    $entriesMap[$e['entry_date']] = $e;
}

// --- BUILD FULL MONTH ROWS & CUMULATIVE TOTALS ---
$rows = [];
$currentIndiaCost  = (float)$baseSetting['india_ad_cost'];
$currentEuropeCost = (float)$baseSetting['europe_ad_cost'];
$currentSalary     = (float)$baseSetting['monthly_salary'];

// Track totals until current day (for current month) or full month (for past months)
$cutoffDate = ($selectedMonth === date('Y-m')) ? $today : (($selectedMonth < date('Y-m')) ? $monthEnd : '');

$mtdIndiaNet    = 0.0;
$mtdEuropeNet   = 0.0;
$mtdTotalNet    = 0.0;
$mtdTotalIncome = 0.0;
$mtdTotalCost   = 0.0;
$mtdDaysCounted = 0;

for ($day = 1; $day <= $daysInMonth; $day++) {
    $dateStr = $selectedMonth . '-' . str_pad($day, 2, '0', STR_PAD_LEFT);

    // Apply new cost settings if changed on this date (carries forward to next days)
    $costChangedToday = false;
    if (isset($monthSettingsMap[$dateStr])) {
        $currentIndiaCost  = (float)$monthSettingsMap[$dateStr]['india_ad_cost'];
        $currentEuropeCost = (float)$monthSettingsMap[$dateStr]['europe_ad_cost'];
        $currentSalary     = (float)$monthSettingsMap[$dateStr]['monthly_salary'];
        $costChangedToday  = true;
    }

    $indiaIncome  = isset($entriesMap[$dateStr]) ? (float)$entriesMap[$dateStr]['india_income'] : 0.0;
    $europeIncome = isset($entriesMap[$dateStr]) ? (float)$entriesMap[$dateStr]['europe_income'] : 0.0;
    $notes        = $entriesMap[$dateStr]['notes'] ?? '';

    $dailySalaryShare = ($currentSalary / 30) / 2; // Split equally between India & Europe

    $indiaTotalCost  = $currentIndiaCost + $dailySalaryShare;
    $europeTotalCost = $currentEuropeCost + $dailySalaryShare;

    $indiaNet  = $indiaIncome - $indiaTotalCost;
    $europeNet = $europeIncome - $europeTotalCost;
    $totalNet  = $indiaNet + $europeNet;

    $isFuture = ($dateStr > $today);

    if ($cutoffDate !== '' && $dateStr <= $cutoffDate) {
        $mtdIndiaNet    += $indiaNet;
        $mtdEuropeNet   += $europeNet;
        $mtdTotalNet    += $totalNet;
        $mtdTotalIncome += ($indiaIncome + $europeIncome);
        $mtdTotalCost   += ($indiaTotalCost + $europeTotalCost);
        $mtdDaysCounted++;
    }

    $rows[] = [
        'date'              => $dateStr,
        'day_num'           => $day,
        'day_name'          => date('D', strtotime($dateStr)),
        'is_today'          => ($dateStr === $today),
        'is_future'         => $isFuture,
        'cost_changed'      => $costChangedToday,
        'india_ad_cost'     => $currentIndiaCost,
        'europe_ad_cost'    => $currentEuropeCost,
        'monthly_salary'    => $currentSalary,
        'salary_share'      => $dailySalaryShare,
        'india_income'      => $indiaIncome,
        'europe_income'     => $europeIncome,
        'india_total_cost'  => $indiaTotalCost,
        'europe_total_cost' => $europeTotalCost,
        'india_net'         => $indiaNet,
        'europe_net'        => $europeNet,
        'total_net'         => $totalNet,
        'notes'             => $notes,
    ];
}

// Helper for signed currency formatting
function fmtSignedLkr(float $val): string {
    $sign = $val > 0 ? '+' : ($val < 0 ? '-' : '');
    return $sign . 'LKR ' . number_format(abs($val), 2);
}

// Current active defaults to prefill the "Update Costs" modal
$activeCostRow = [
    'india_ad_cost'  => $currentIndiaCost,
    'europe_ad_cost' => $currentEuropeCost,
    'monthly_salary' => $currentSalary,
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Daily Profit &amp; Loss - Ceylon Travel Lanka</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <style>
    body { font-family: 'Inter', sans-serif; }
  </style>
</head>
<body class="bg-slate-100 font-sans text-slate-800 flex h-screen overflow-hidden">

  <!-- MOBILE OVERLAY BACKDROP -->
  <div id="sidebarBackdrop" class="fixed inset-0 bg-slate-900/50 z-30 hidden md:hidden"></div>

  <!-- SIDEBAR NAVIGATION -->
  <?php
    $activePage = 'daily_profit';
    include __DIR__ . '/includes/sidebar.php';
  ?>

  <!-- MAIN CONTAINER -->
  <div class="flex-1 flex flex-col h-full overflow-y-auto w-full min-w-0">

    <header class="bg-white border-b border-slate-200 sticky top-0 z-20 shadow-sm">
      <div class="px-4 sm:px-6 h-16 flex items-center justify-between gap-2">
        <div class="flex items-center gap-3 min-w-0">
          <button id="mobileSidebarToggle" class="md:hidden p-2 text-slate-600 hover:text-slate-900 rounded-lg focus:bg-slate-100 shrink-0">
            <i class="fa-solid fa-bars text-xl"></i>
          </button>
          <div class="min-w-0">
            <h2 class="text-sm sm:text-base font-bold text-slate-800 leading-tight truncate">Daily Profit Tracker</h2>
            <p class="text-[11px] sm:text-xs text-slate-500 hidden sm:block">India &amp; Europe Google Ads daily cost, salary share, and net profit/loss</p>
          </div>
        </div>
        <div class="flex items-center gap-2 sm:gap-4 shrink-0">
          <?php include __DIR__ . '/includes/actions_bar.php'; ?>
        </div>
      </div>
    </header>

    <main class="p-4 sm:p-6 space-y-5 max-w-7xl w-full mx-auto">

      <!-- Alerts -->
      <?php if (!empty($successMsg)): ?>
        <div class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs rounded-xl flex items-center gap-2">
          <i class="fa-solid fa-circle-check text-emerald-500 text-sm"></i>
          <span><?= htmlspecialchars($successMsg) ?></span>
        </div>
      <?php endif; ?>

      <?php if (!empty($errorMsg)): ?>
        <div class="p-4 bg-rose-50 border border-rose-200 text-rose-700 text-xs rounded-xl flex items-center gap-2">
          <i class="fa-solid fa-circle-exclamation text-rose-500 text-sm"></i>
          <span><?= htmlspecialchars($errorMsg) ?></span>
        </div>
      <?php endif; ?>

      <!-- Month Navigator & Update Costs Button -->
      <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm flex flex-wrap items-center justify-between gap-4">
        <div class="flex items-center gap-2">
          <a href="daily_profit?month=<?= urlencode($prevMonth) ?>"
             class="px-3 py-2 text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg transition">
            <i class="fa-solid fa-chevron-left"></i>
          </a>

          <form method="GET" action="daily_profit" class="flex items-center gap-2">
            <input type="month" name="month" value="<?= htmlspecialchars($selectedMonth) ?>"
                   onchange="this.form.submit()"
                   class="px-3 py-1.5 text-sm font-semibold border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500">
          </form>

          <a href="daily_profit?month=<?= urlencode($nextMonth) ?>"
             class="px-3 py-2 text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg transition">
            <i class="fa-solid fa-chevron-right"></i>
          </a>

          <?php if ($selectedMonth !== date('Y-m')): ?>
            <a href="daily_profit" class="ml-2 text-xs font-semibold text-indigo-600 hover:underline">Current Month</a>
          <?php endif; ?>
        </div>

        <button type="button" id="openCostsModal"
                class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs sm:text-sm font-semibold rounded-lg shadow-sm transition inline-flex items-center gap-2">
          <i class="fa-solid fa-sliders"></i>
          <span>Set Ad Costs &amp; Salary</span>
        </button>
      </div>

      <!-- HIGHLIGHTED EARNINGS / LOSSES UNTIL CURRENT DAY -->
      <?php
        $netCardClass = $mtdTotalNet >= 0
            ? 'from-emerald-600 to-teal-700 text-white'
            : 'from-rose-600 to-red-700 text-white';
        $periodLabel = ($selectedMonth === date('Y-m'))
            ? "Up to Today ({$mtdDaysCounted} days)"
            : ($selectedMonth < date('Y-m') ? "Full Month ({$daysInMonth} days)" : "Upcoming Month");
      ?>
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- Main Highlighted Card -->
        <div class="bg-gradient-to-br <?= $netCardClass ?> p-5 rounded-2xl shadow-md">
          <div class="flex items-center justify-between">
            <p class="text-[11px] font-bold uppercase tracking-wider opacity-85">Net <?= $mtdTotalNet >= 0 ? 'Profit' : 'Loss' ?></p>
            <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full bg-white/20"><?= htmlspecialchars($periodLabel) ?></span>
          </div>
          <p class="text-2xl font-black mt-2"><?= fmtSignedLkr($mtdTotalNet) ?></p>
          <p class="text-[11px] opacity-85 mt-1">
            Income: LKR <?= number_format($mtdTotalIncome, 0) ?> &bull; Cost: LKR <?= number_format($mtdTotalCost, 0) ?>
          </p>
        </div>

        <!-- India Summary -->
        <div class="bg-white p-5 rounded-2xl border <?= $mtdIndiaNet >= 0 ? 'border-emerald-200' : 'border-rose-200' ?> shadow-sm">
          <div class="flex items-center justify-between">
            <span class="text-[11px] font-bold uppercase text-slate-500">India Campaign</span>
            <span class="text-[10px] font-bold px-2 py-0.5 rounded-full <?= $mtdIndiaNet >= 0 ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' ?>">
              <?= $mtdIndiaNet >= 0 ? 'PROFIT' : 'LOSS' ?>
            </span>
          </div>
          <p class="text-xl font-bold mt-2 <?= $mtdIndiaNet >= 0 ? 'text-emerald-600' : 'text-rose-600' ?>">
            <?= fmtSignedLkr($mtdIndiaNet) ?>
          </p>
          <p class="text-[11px] text-slate-400 mt-1">Current daily ad cost: LKR <?= number_format($activeCostRow['india_ad_cost'], 2) ?></p>
        </div>

        <!-- Europe Summary -->
        <div class="bg-white p-5 rounded-2xl border <?= $mtdEuropeNet >= 0 ? 'border-emerald-200' : 'border-rose-200' ?> shadow-sm">
          <div class="flex items-center justify-between">
            <span class="text-[11px] font-bold uppercase text-slate-500">Europe Campaign</span>
            <span class="text-[10px] font-bold px-2 py-0.5 rounded-full <?= $mtdEuropeNet >= 0 ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' ?>">
              <?= $mtdEuropeNet >= 0 ? 'PROFIT' : 'LOSS' ?>
            </span>
          </div>
          <p class="text-xl font-bold mt-2 <?= $mtdEuropeNet >= 0 ? 'text-emerald-600' : 'text-rose-600' ?>">
            <?= fmtSignedLkr($mtdEuropeNet) ?>
          </p>
          <p class="text-[11px] text-slate-400 mt-1">Current daily ad cost: LKR <?= number_format($activeCostRow['europe_ad_cost'], 2) ?></p>
        </div>

        <!-- Salary Summary -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
          <span class="text-[11px] font-bold uppercase text-slate-500">Common Monthly Salary</span>
          <p class="text-xl font-bold text-slate-900 mt-2">LKR <?= number_format($activeCostRow['monthly_salary'], 2) ?></p>
          <p class="text-[11px] text-slate-400 mt-1">
            Daily share per category: LKR <?= number_format(($activeCostRow['monthly_salary'] / 30) / 2, 2) ?>
          </p>
        </div>
      </div>

      <!-- FULL MONTH DAILY LIST -->
      <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
          <h3 class="text-sm font-bold text-slate-900">
            Daily Breakdown &mdash; <?= date('F Y', strtotime($monthStart)) ?>
          </h3>
          <span class="text-[11px] text-slate-500">Click <strong>Edit</strong> on any day to enter income or change costs from that date</span>
        </div>

        <div class="overflow-x-auto">
          <table class="w-full text-xs text-left">
            <thead class="bg-slate-50/80 border-b border-slate-200 text-[11px] uppercase text-slate-500 font-semibold">
              <tr>
                <th class="px-4 py-3 whitespace-nowrap">Date</th>
                <th class="px-4 py-3 text-right whitespace-nowrap">India Cost<br><span class="text-[10px] font-normal normal-case text-slate-400">(Ad + Salary)</span></th>
                <th class="px-4 py-3 text-right whitespace-nowrap">India Income</th>
                <th class="px-4 py-3 text-right whitespace-nowrap">India Status</th>
                <th class="px-4 py-3 text-right whitespace-nowrap">Europe Cost<br><span class="text-[10px] font-normal normal-case text-slate-400">(Ad + Salary)</span></th>
                <th class="px-4 py-3 text-right whitespace-nowrap">Europe Income</th>
                <th class="px-4 py-3 text-right whitespace-nowrap">Europe Status</th>
                <th class="px-4 py-3 text-right whitespace-nowrap">Day Net</th>
                <th class="px-4 py-3 text-center whitespace-nowrap">Action</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <?php foreach ($rows as $r): ?>
                <?php
                  $rowBg = $r['is_today']
                      ? 'bg-indigo-50/60'
                      : ($r['is_future'] ? 'opacity-60 hover:opacity-100' : 'hover:bg-slate-50/70');
                ?>
                <tr class="<?= $rowBg ?> transition">
                  <td class="px-4 py-3 whitespace-nowrap">
                    <div class="flex items-center gap-2">
                      <span class="font-bold text-slate-900"><?= htmlspecialchars($r['date']) ?></span>
                      <span class="text-[10px] text-slate-400"><?= $r['day_name'] ?></span>
                      <?php if ($r['is_today']): ?>
                        <span class="px-1.5 py-0.5 text-[9px] font-bold uppercase bg-indigo-600 text-white rounded">Today</span>
                      <?php endif; ?>
                      <?php if ($r['cost_changed']): ?>
                        <span class="px-1.5 py-0.5 text-[9px] font-bold uppercase bg-amber-100 text-amber-700 rounded" title="Ad cost / salary updated on this date">Cost Set</span>
                      <?php endif; ?>
                    </div>
                  </td>

                  <!-- India -->
                  <td class="px-4 py-3 text-right whitespace-nowrap text-slate-600">
                    <?= number_format($r['india_total_cost'], 2) ?>
                    <div class="text-[10px] text-slate-400"><?= number_format($r['india_ad_cost'], 0) ?> + <?= number_format($r['salary_share'], 0) ?></div>
                  </td>
                  <td class="px-4 py-3 text-right whitespace-nowrap font-semibold text-slate-800">
                    <?= number_format($r['india_income'], 2) ?>
                  </td>
                  <td class="px-4 py-3 text-right whitespace-nowrap">
                    <span class="inline-flex px-2 py-0.5 rounded-full text-[11px] font-bold <?= $r['india_net'] >= 0 ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' ?>">
                      <?= fmtSignedLkr($r['india_net']) ?>
                    </span>
                  </td>

                  <!-- Europe -->
                  <td class="px-4 py-3 text-right whitespace-nowrap text-slate-600">
                    <?= number_format($r['europe_total_cost'], 2) ?>
                    <div class="text-[10px] text-slate-400"><?= number_format($r['europe_ad_cost'], 0) ?> + <?= number_format($r['salary_share'], 0) ?></div>
                  </td>
                  <td class="px-4 py-3 text-right whitespace-nowrap font-semibold text-slate-800">
                    <?= number_format($r['europe_income'], 2) ?>
                  </td>
                  <td class="px-4 py-3 text-right whitespace-nowrap">
                    <span class="inline-flex px-2 py-0.5 rounded-full text-[11px] font-bold <?= $r['europe_net'] >= 0 ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' ?>">
                      <?= fmtSignedLkr($r['europe_net']) ?>
                    </span>
                  </td>

                  <!-- Total Net -->
                  <td class="px-4 py-3 text-right whitespace-nowrap font-bold <?= $r['total_net'] >= 0 ? 'text-emerald-600' : 'text-rose-600' ?>">
                    <?= fmtSignedLkr($r['total_net']) ?>
                  </td>

                  <!-- Edit Button -->
                  <td class="px-4 py-3 text-center whitespace-nowrap">
                    <button type="button"
                            class="btn-edit-day px-2.5 py-1 text-[11px] font-semibold text-indigo-600 bg-indigo-50 hover:bg-indigo-100 rounded-lg transition"
                            data-date="<?= htmlspecialchars($r['date']) ?>"
                            data-india-income="<?= $r['india_income'] ?>"
                            data-europe-income="<?= $r['europe_income'] ?>"
                            data-india-cost="<?= $r['india_ad_cost'] ?>"
                            data-europe-cost="<?= $r['europe_ad_cost'] ?>"
                            data-salary="<?= $r['monthly_salary'] ?>"
                            data-notes="<?= htmlspecialchars($r['notes'], ENT_QUOTES) ?>">
                      <i class="fa-solid fa-pen-to-square mr-1"></i> Edit
                    </button>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

    </main>

    <?php include __DIR__ . '/includes/reminder_model.php'; ?>
  </div>

  <!-- MODAL: EDIT SINGLE DAY -->
  <div id="dayModal" class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm hidden flex items-center justify-center p-4 z-50">
    <div class="bg-white rounded-2xl shadow-xl max-w-md w-full overflow-hidden">
      <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
        <h3 class="text-sm font-bold text-slate-800">Edit Day: <span id="dayModalDateLabel" class="text-indigo-600"></span></h3>
        <button type="button" class="close-day-modal text-slate-400 hover:text-slate-700 text-xl font-bold">&times;</button>
      </div>

      <form method="POST" action="daily_profit?month=<?= urlencode($selectedMonth) ?>" class="p-6 space-y-4 text-xs">
        <input type="hidden" name="action" value="save_day">
        <input type="hidden" name="entry_date" id="dmEntryDate">

        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="block font-semibold text-slate-600 mb-1">India Income (LKR)</label>
            <input type="number" step="0.01" min="0" name="india_income" id="dmIndiaIncome"
                   class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500">
          </div>
          <div>
            <label class="block font-semibold text-slate-600 mb-1">Europe Income (LKR)</label>
            <input type="number" step="0.01" min="0" name="europe_income" id="dmEuropeIncome"
                   class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500">
          </div>
        </div>

        <div>
          <label class="block font-semibold text-slate-600 mb-1">Notes (optional)</label>
          <input type="text" name="notes" id="dmNotes" placeholder="e.g., High season inquiry spike"
                 class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500">
        </div>

        <div class="pt-3 border-t border-slate-200 space-y-3">
          <label class="flex items-center gap-2 font-semibold text-slate-700 cursor-pointer">
            <input type="checkbox" name="update_costs" id="dmUpdateCosts" value="1" class="rounded text-indigo-600">
            <span>Also update daily ad costs / salary from this date forward</span>
          </label>

          <div id="dmCostsFields" class="hidden grid grid-cols-1 gap-3 bg-slate-50 p-3 rounded-xl border border-slate-200">
            <div>
              <label class="block font-semibold text-slate-600 mb-1">India Daily Ad Cost (LKR)</label>
              <input type="number" step="0.01" min="0" name="india_ad_cost" id="dmIndiaCost" class="w-full px-3 py-1.5 bg-white border border-slate-300 rounded-lg">
            </div>
            <div>
              <label class="block font-semibold text-slate-600 mb-1">Europe Daily Ad Cost (LKR)</label>
              <input type="number" step="0.01" min="0" name="europe_ad_cost" id="dmEuropeCost" class="w-full px-3 py-1.5 bg-white border border-slate-300 rounded-lg">
            </div>
            <div>
              <label class="block font-semibold text-slate-600 mb-1">Common Monthly Salary (LKR)</label>
              <input type="number" step="0.01" min="0" name="monthly_salary" id="dmSalary" class="w-full px-3 py-1.5 bg-white border border-slate-300 rounded-lg">
            </div>
          </div>
        </div>

        <div class="flex justify-end gap-2 pt-2">
          <button type="button" class="close-day-modal px-4 py-2 font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Cancel</button>
          <button type="submit" class="px-4 py-2 font-semibold text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg shadow-sm">Save Day</button>
        </div>
      </form>
    </div>
  </div>

  <!-- MODAL: SET DEFAULT AD COSTS & SALARY -->
  <div id="costsModal" class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm hidden flex items-center justify-center p-4 z-50">
    <div class="bg-white rounded-2xl shadow-xl max-w-md w-full overflow-hidden">
      <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
        <h3 class="text-sm font-bold text-slate-800">Set Ad Costs &amp; Monthly Salary</h3>
        <button type="button" class="close-costs-modal text-slate-400 hover:text-slate-700 text-xl font-bold">&times;</button>
      </div>

      <form method="POST" action="daily_profit?month=<?= urlencode($selectedMonth) ?>" class="p-6 space-y-4 text-xs">
        <input type="hidden" name="action" value="save_costs">

        <p class="text-[11px] text-slate-500">
          Values set here will automatically continue for every following day until you change them again.
        </p>

        <div>
          <label class="block font-semibold text-slate-600 mb-1">Effective From Date</label>
          <input type="date" name="effective_date" value="<?= htmlspecialchars($monthStart) ?>" required
                 class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500">
        </div>

        <div>
          <label class="block font-semibold text-slate-600 mb-1">India Daily Ad Cost (LKR)</label>
          <input type="number" step="0.01" min="0" name="india_ad_cost" value="<?= htmlspecialchars($activeCostRow['india_ad_cost']) ?>" required
                 class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500">
        </div>

        <div>
          <label class="block font-semibold text-slate-600 mb-1">Europe Daily Ad Cost (LKR)</label>
          <input type="number" step="0.01" min="0" name="europe_ad_cost" value="<?= htmlspecialchars($activeCostRow['europe_ad_cost']) ?>" required
                 class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500">
        </div>

        <div>
          <label class="block font-semibold text-slate-600 mb-1">Common Monthly Salary (LKR)</label>
          <input type="number" step="0.01" min="0" name="monthly_salary" value="<?= htmlspecialchars($activeCostRow['monthly_salary']) ?>" required
                 class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500">
          <p class="text-[10px] text-slate-400 mt-1">Automatically calculated as (Salary &divide; 30) &divide; 2 per category daily.</p>
        </div>

        <div class="flex justify-end gap-2 pt-2">
          <button type="button" class="close-costs-modal px-4 py-2 font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Cancel</button>
          <button type="submit" class="px-4 py-2 font-semibold text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg shadow-sm">Save Defaults</button>
        </div>
      </form>
    </div>
  </div>

  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <script src="<?= BASE_URL ?>admin/js/globle.js"></script>
  <script>
    $(function () {
      // Edit Day Modal
      $('.btn-edit-day').on('click', function () {
        const $btn = $(this);
        $('#dmEntryDate').val($btn.data('date'));
        $('#dayModalDateLabel').text($btn.data('date'));
        $('#dmIndiaIncome').val($btn.data('india-income'));
        $('#dmEuropeIncome').val($btn.data('europe-income'));
        $('#dmIndiaCost').val($btn.data('india-cost'));
        $('#dmEuropeCost').val($btn.data('europe-cost'));
        $('#dmSalary').val($btn.data('salary'));
        $('#dmNotes').val($btn.data('notes'));
        $('#dmUpdateCosts').prop('checked', false);
        $('#dmCostsFields').addClass('hidden');
        $('#dayModal').removeClass('hidden');
      });

      $('.close-day-modal').on('click', function () {
        $('#dayModal').addClass('hidden');
      });

      $('#dmUpdateCosts').on('change', function () {
        $('#dmCostsFields').toggleClass('hidden', !this.checked);
      });

      // Set Default Costs Modal
      $('#openCostsModal').on('click', function () {
        $('#costsModal').removeClass('hidden');
      });

      $('.close-costs-modal').on('click', function () {
        $('#costsModal').addClass('hidden');
      });
    });
  </script>
</body>
</html>