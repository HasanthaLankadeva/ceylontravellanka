<?php
require_once 'auth.php';
requireRole(['admin', 'manager']);
require_once __DIR__ . '/../config/config.php';
include 'db.php'; // Expects $pdo instance of PDO

//session_start(); // Start session to persist success/error messages across redirects

$tableName  = 'cash_book'; // <-- change if your MySQL table name is different
$activePage = 'cashbook';
$currentYm  = date('Y-m');
$flash      = ['type' => '', 'text' => ''];

// Handle Add / Edit Entry
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'save_entry') {
            $id               = (int)($_POST['id'] ?? 0);
            $transaction_date = trim($_POST['transaction_date'] ?? '');
            $type             = $_POST['type'] ?? 'debit';
            $category         = trim($_POST['category'] ?? '');
            $reference_no     = trim($_POST['reference_no'] ?? '');
            $description      = trim($_POST['description'] ?? '');
            $amount           = (float)($_POST['amount'] ?? 0);

            if ($transaction_date === '' || $category === '' || $amount <= 0) {
                $flash = ['type' => 'error', 'text' => 'Date, category, and a valid positive amount are required.'];
            } elseif (!in_array($type, ['debit', 'credit'], true)) {
                $flash = ['type' => 'error', 'text' => 'Invalid transaction type.'];
            } elseif ($id > 0) {
                // Server-side guard: only allow editing records in the current month
                $chk = $pdo->prepare("SELECT transaction_date FROM {$tableName} WHERE id = ? LIMIT 1");
                $chk->execute([$id]);
                $existingDate = $chk->fetchColumn();

                if (!$existingDate) {
                    $flash = ['type' => 'error', 'text' => 'Record not found.'];
                } elseif (date('Y-m', strtotime($existingDate)) !== $currentYm) {
                    $flash = ['type' => 'error', 'text' => 'Locked: Only current month records can be edited.'];
                } else {
                    $stmt = $pdo->prepare("
                        UPDATE {$tableName}
                        SET transaction_date = ?, type = ?, category = ?, description = ?, amount = ?, reference_no = ?
                        WHERE id = ?
                    ");
                    $stmt->execute([
                        $transaction_date,
                        $type,
                        $category,
                        $description !== '' ? $description : null,
                        $amount,
                        $reference_no !== '' ? $reference_no : null,
                        $id
                    ]);

                    if (function_exists('logActivity')) {
                        logActivity($pdo, 'update_cashbook', 'cashbook', "Updated {$type} entry #{$id} ({$category} - LKR " . number_format($amount, 2) . ").");
                    }
                    $flash = ['type' => 'success', 'text' => 'Cash book entry updated successfully.'];
                }
            } else {
                $stmt = $pdo->prepare("
                    INSERT INTO {$tableName} (transaction_date, type, category, description, amount, reference_no)
                    VALUES (?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $transaction_date,
                    $type,
                    $category,
                    $description !== '' ? $description : null,
                    $amount,
                    $reference_no !== '' ? $reference_no : null
                ]);

                if (function_exists('logActivity')) {
                    logActivity($pdo, 'create_cashbook', 'cashbook', "Added {$type} entry ({$category} - LKR " . number_format($amount, 2) . ").");
                }
                $flash = ['type' => 'success', 'text' => 'New cash book entry added.'];
            }
        }
    } catch (PDOException $e) {
        error_log('Cashbook error: ' . $e->getMessage());
        $flash = ['type' => 'error', 'text' => 'Database error occurred.'];
    }
}

// Filters
$selectedYear  = (int)($_GET['year'] ?? date('Y'));
$selectedMonth = $_GET['month'] ?? 'all'; // 'all' or '01'..'12'
$selectedType  = $_GET['type'] ?? '';     // '', 'debit', 'credit'

// 1. Overall All-Time Cash Flow & Current Balance
$overall = $pdo->query("
    SELECT
        COALESCE(SUM(CASE WHEN type = 'debit' THEN amount ELSE 0 END), 0) AS total_debit,
        COALESCE(SUM(CASE WHEN type = 'credit' THEN amount ELSE 0 END), 0) AS total_credit,
        COUNT(*) AS total_count
    FROM {$tableName}
")->fetch(PDO::FETCH_ASSOC);

$overallDebit   = (float)$overall['total_debit'];
$overallCredit  = (float)$overall['total_credit'];
$currentBalance = $overallDebit - $overallCredit;

// 2. Available Years for Dropdown
$years = $pdo->query("
    SELECT DISTINCT YEAR(transaction_date) AS yr
    FROM {$tableName}
    ORDER BY yr DESC
")->fetchAll(PDO::FETCH_COLUMN);
if (!in_array((int)date('Y'), array_map('intval', $years), true)) {
    array_unshift($years, (int)date('Y'));
}

// 3. Monthly Breakdown for Selected Year
$monthlyStmt = $pdo->prepare("
    SELECT
        MONTH(transaction_date) AS month_num,
        DATE_FORMAT(transaction_date, '%M %Y') AS month_label,
        COALESCE(SUM(CASE WHEN type = 'debit' THEN amount ELSE 0 END), 0) AS debit_total,
        COALESCE(SUM(CASE WHEN type = 'credit' THEN amount ELSE 0 END), 0) AS credit_total,
        COUNT(*) AS tx_count
    FROM {$tableName}
    WHERE YEAR(transaction_date) = ?
    GROUP BY MONTH(transaction_date), DATE_FORMAT(transaction_date, '%M %Y')
    ORDER BY month_num DESC
");
$monthlyStmt->execute([$selectedYear]);
$monthlyBreakdown = $monthlyStmt->fetchAll(PDO::FETCH_ASSOC);

// 4. Filtered Ledger Entries
$where  = ["YEAR(transaction_date) = ?"];
$params = [$selectedYear];

if ($selectedMonth !== 'all' && preg_match('/^(0[1-9]|1[0-2])$/', $selectedMonth)) {
    $where[]  = "MONTH(transaction_date) = ?";
    $params[] = (int)$selectedMonth;
}
if (in_array($selectedType, ['debit', 'credit'], true)) {
    $where[]  = "type = ?";
    $params[] = $selectedType;
}

$whereSql = implode(' AND ', $where);

$entriesStmt = $pdo->prepare("
    SELECT id, transaction_date, type, category, description, amount, reference_no, created_at
    FROM {$tableName}
    WHERE {$whereSql}
    ORDER BY transaction_date DESC, id DESC
");
$entriesStmt->execute($params);
$entries = $entriesStmt->fetchAll(PDO::FETCH_ASSOC);

// Filtered Period Totals
$periodDebit  = 0.0;
$periodCredit = 0.0;
foreach ($entries as $e) {
    if ($e['type'] === 'debit') {
        $periodDebit += (float)$e['amount'];
    } else {
        $periodCredit += (float)$e['amount'];
    }
}
$periodNet = $periodDebit - $periodCredit;

$monthsList = [
    '01' => 'January', '02' => 'February', '03' => 'March', '04' => 'April',
    '05' => 'May', '06' => 'June', '07' => 'July', '08' => 'August',
    '09' => 'September', '10' => 'October', '11' => 'November', '12' => 'December',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Cash Book (Debit & Credit) - Admin Panel</title>
  
  <!-- Tailwind CSS -->
  <script src="https://cdn.tailwindcss.com"></script>
  <!-- FontAwesome Icons -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
      body { font-family: 'Inter', sans-serif; }
      .sidebar-scroll { scrollbar-width: thin; scrollbar-color: #334155 transparent; }
      .sidebar-scroll::-webkit-scrollbar { width: 6px; }
      .sidebar-scroll::-webkit-scrollbar-track { background: transparent; }
      .sidebar-scroll::-webkit-scrollbar-thumb { background-color: transparent; border-radius: 9999px; }
      .sidebar-scroll:hover::-webkit-scrollbar-thumb { background-color: #334155; }
  </style>
</head>
<body class="bg-slate-100 font-sans text-slate-800 flex h-screen overflow-hidden">

  <!-- MOBILE BACKDROP -->
  <div id="sidebarBackdrop" class="fixed inset-0 bg-slate-900/50 z-30 hidden md:hidden transition-opacity"></div>

  <!-- SIDEBAR NAVIGATION -->
  <?php
      $activePage = 'cashbook';
      include __DIR__ . '/includes/sidebar.php';
  ?>

  <!-- MAIN CONTAINER -->
  <div class="flex-1 flex flex-col h-full overflow-y-auto w-full">

      <header class="bg-white border-b border-slate-200 sticky top-0 z-20 shadow-sm">
          <div class="px-4 sm:px-6 h-16 flex items-center justify-between gap-2">
              <div class="flex items-center gap-3">
                  <!-- Mobile Drawer Toggle Button -->
                  <button id="mobileSidebarToggle" class="md:hidden p-2 text-slate-600 hover:text-slate-900 rounded-lg focus:bg-slate-100">
                      <i class="fa-solid fa-bars text-xl"></i>
                  </button>
                  <div>
                      <h2 class="text-sm sm:text-base font-bold text-slate-800 leading-tight">Cash Book Ledger</h2>
                      <p class="text-[11px] sm:text-xs text-slate-500 hidden sm:block">Track daily income debits, driver payouts, and operational expenses</p>
                  </div>
              </div>

              <div class="flex items-center gap-2 sm:gap-3">
                  <!-- Right: Actions & User -->
                  <div class="flex items-center gap-2 sm:gap-4 shrink-0">
                      <?php
                          include __DIR__ . '/includes/actions_bar.php';
                      ?>            
                  </div>
              </div>
          </div>
      </header>

      <main class="p-4 sm:p-6 space-y-6 max-w-7xl w-full mx-auto">

        <?php if ($flash['text'] !== ''): ?>
                <div class="p-3.5 rounded-xl border text-sm font-medium flex items-center gap-2
                    <?= $flash['type'] === 'success'
                        ? 'bg-emerald-50 border-emerald-200 text-emerald-700'
                        : 'bg-rose-50 border-rose-200 text-rose-700' ?>">
                    <i class="fa-solid <?= $flash['type'] === 'success' ? 'fa-circle-check' : 'fa-circle-exclamation' ?>"></i>
                    <span><?= htmlspecialchars($flash['text']) ?></span>
                </div>
            <?php endif; ?>

            <!-- OVERALL CASH FLOW & CURRENT BALANCE (ALL-TIME) -->
            <div>
                <div class="flex items-center justify-between mb-2.5">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500">Overall Cash Flow (All-Time)</h3>
                    <span class="text-xs text-slate-400"><?= (int)$overall['total_count'] ?> total transactions</span>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <!-- Total Debit -->
                    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm flex items-start justify-between">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Total Debit (Income In)</p>
                            <p class="text-2xl font-bold text-emerald-600 mt-1.5">LKR <?= number_format($overallDebit, 2) ?></p>
                            <p class="text-xs text-slate-400 mt-1">All cash receipts &amp; incoming transfers</p>
                        </div>
                        <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                            <i class="fa-solid fa-arrow-trend-up text-lg"></i>
                        </div>
                    </div>

                    <!-- Total Credit -->
                    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm flex items-start justify-between">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Total Credit (Expenses Out)</p>
                            <p class="text-2xl font-bold text-rose-600 mt-1.5">LKR <?= number_format($overallCredit, 2) ?></p>
                            <p class="text-xs text-slate-400 mt-1">All payouts, fuel, driver &amp; operational costs</p>
                        </div>
                        <div class="w-10 h-10 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center shrink-0">
                            <i class="fa-solid fa-arrow-trend-down text-lg"></i>
                        </div>
                    </div>

                    <!-- Current Balance -->
                    <div class="bg-slate-900 text-white rounded-2xl border border-slate-800 p-5 shadow-sm flex items-start justify-between">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Current Balance</p>
                            <p class="text-2xl font-bold mt-1.5 <?= $currentBalance >= 0 ? 'text-white' : 'text-rose-400' ?>">
                                LKR <?= number_format($currentBalance, 2) ?>
                            </p>
                            <p class="text-xs text-slate-400 mt-1">Overall net cash position</p>
                        </div>
                        <div class="w-10 h-10 rounded-xl bg-indigo-600/30 text-indigo-300 flex items-center justify-center shrink-0">
                            <i class="fa-solid fa-scale-balanced text-lg"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- MONTHLY BREAKDOWN TABLE -->
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <i class="fa-regular fa-calendar-days text-indigo-600"></i>
                        <h3 class="text-sm font-bold text-slate-800">Monthly Breakdown &mdash; <?= $selectedYear ?></h3>
                    </div>
                    <span class="text-xs text-slate-500">Click a month to filter entries below</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500 font-semibold">
                            <tr>
                                <th class="px-5 py-3">Month</th>
                                <th class="px-5 py-3 text-right">Debit (In)</th>
                                <th class="px-5 py-3 text-right">Credit (Out)</th>
                                <th class="px-5 py-3 text-right">Monthly Net</th>
                                <th class="px-5 py-3 text-center">Entries</th>
                                <th class="px-5 py-3 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <?php if (empty($monthlyBreakdown)): ?>
                                <tr>
                                    <td colspan="6" class="px-5 py-8 text-center text-sm text-slate-400">
                                        No cash book records found for <?= $selectedYear ?>.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($monthlyBreakdown as $m): ?>
                                    <?php
                                    $mNum = str_pad((string)$m['month_num'], 2, '0', STR_PAD_LEFT);
                                    $mNet = (float)$m['debit_total'] - (float)$m['credit_total'];
                                    $isSelected = ($selectedMonth === $mNum);
                                    $isCurrentM = ("{$selectedYear}-{$mNum}" === $currentYm);
                                    ?>
                                    <tr class="<?= $isSelected ? 'bg-indigo-50/60' : 'hover:bg-slate-50/70' ?> transition">
                                        <td class="px-5 py-3 font-semibold text-slate-900 whitespace-nowrap">
                                            <?= htmlspecialchars($m['month_label']) ?>
                                            <?php if ($isCurrentM): ?>
                                                <span class="ml-2 inline-flex px-2 py-0.5 text-[10px] font-semibold uppercase rounded-full bg-emerald-100 text-emerald-700">Current</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-5 py-3 text-right font-semibold text-emerald-600 whitespace-nowrap">
                                            LKR <?= number_format((float)$m['debit_total'], 2) ?>
                                        </td>
                                        <td class="px-5 py-3 text-right font-semibold text-rose-600 whitespace-nowrap">
                                            LKR <?= number_format((float)$m['credit_total'], 2) ?>
                                        </td>
                                        <td class="px-5 py-3 text-right font-bold whitespace-nowrap <?= $mNet >= 0 ? 'text-indigo-600' : 'text-rose-600' ?>">
                                            LKR <?= number_format($mNet, 2) ?>
                                        </td>
                                        <td class="px-5 py-3 text-center text-xs text-slate-500">
                                            <?= (int)$m['tx_count'] ?>
                                        </td>
                                        <td class="px-5 py-3 text-right whitespace-nowrap">
                                            <a href="cashbook.php?year=<?= $selectedYear ?>&month=<?= $mNum ?>"
                                               class="px-3 py-1 text-xs font-medium rounded-lg transition <?= $isSelected ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-700 hover:bg-indigo-50 hover:text-indigo-700' ?>">
                                                <?= $isSelected ? 'Viewing' : 'View' ?>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- FILTER BAR -->
            <form method="GET" action="cashbook.php" class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm flex flex-wrap items-end justify-between gap-4">
                <div class="flex flex-wrap items-end gap-3">
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-500 uppercase mb-1">Year</label>
                        <select name="year" onchange="this.form.submit()"
                                class="px-3 py-2 text-sm border border-slate-200 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            <?php foreach ($years as $yr): ?>
                                <option value="<?= (int)$yr ?>" <?= (int)$yr === $selectedYear ? 'selected' : '' ?>><?= (int)$yr ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold text-slate-500 uppercase mb-1">Month</label>
                        <select name="month" onchange="this.form.submit()"
                                class="px-3 py-2 text-sm border border-slate-200 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            <option value="all" <?= $selectedMonth === 'all' ? 'selected' : '' ?>>All Months</option>
                            <?php foreach ($monthsList as $num => $name): ?>
                                <option value="<?= $num ?>" <?= $selectedMonth === $num ? 'selected' : '' ?>><?= $name ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold text-slate-500 uppercase mb-1">Type</label>
                        <select name="type" onchange="this.form.submit()"
                                class="px-3 py-2 text-sm border border-slate-200 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            <option value="">All Types</option>
                            <option value="debit" <?= $selectedType === 'debit' ? 'selected' : '' ?>>Debit (In)</option>
                            <option value="credit" <?= $selectedType === 'credit' ? 'selected' : '' ?>>Credit (Out)</option>
                        </select>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="flex flex-col items-end gap-1.5">
                    <div class="flex items-center gap-2">
                        <button type="button" id="btnExportCsv"
                                class="px-3 py-2 bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 text-xs sm:text-sm font-semibold rounded-lg shadow-sm transition flex items-center gap-1.5">
                            <i class="fa-solid fa-file-csv text-emerald-600"></i>
                            <span>Export CSV</span>
                        </button>
                        <button type="button" id="btnAddEntry"
                                class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs sm:text-sm font-semibold rounded-lg shadow-sm transition flex items-center gap-2">
                            <i class="fa-solid fa-plus"></i>
                            <span>Add Entry</span>
                        </button>
                    </div>
                    <span class="text-[11px] text-slate-400">Showing <?= count($entries) ?> record(s)</span>
                </div>
            </form>

            <!-- LEDGER ENTRY LOGS TABLE -->
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-2">
                        <i class="fa-solid fa-list-ul text-indigo-600"></i>
                        <h3 class="text-sm font-bold text-slate-800">Cash Book Entry Logs</h3>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 text-xs">
                        <span class="px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 font-semibold border border-emerald-200">
                            In: LKR <?= number_format($periodDebit, 2) ?>
                        </span>
                        <span class="px-2.5 py-1 rounded-lg bg-rose-50 text-rose-700 font-semibold border border-rose-200">
                            Out: LKR <?= number_format($periodCredit, 2) ?>
                        </span>
                        <span class="px-2.5 py-1 rounded-lg bg-indigo-50 text-indigo-700 font-bold border border-indigo-200">
                            Net: LKR <?= number_format($periodNet, 2) ?>
                        </span>
                        <span class="ml-1 text-[11px] text-slate-500 hidden sm:inline">
                            <i class="fa-solid fa-lock text-slate-400 mr-1"></i> Past months are read-only
                        </span>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500 font-semibold">
                            <tr>
                                <th class="px-5 py-3.5">Date</th>
                                <th class="px-5 py-3.5">Reference / Category</th>
                                <th class="px-5 py-3.5">Description</th>
                                <th class="px-5 py-3.5 text-right">Debit (In)</th>
                                <th class="px-5 py-3.5 text-right">Credit (Out)</th>
                                <th class="px-5 py-3.5 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <?php if (empty($entries)): ?>
                                <tr>
                                    <td colspan="6" class="px-5 py-10 text-center text-sm text-slate-400">
                                        No entries match the selected filters.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($entries as $row): ?>
                                    <?php
                                    $isEditable = (date('Y-m', strtotime($row['transaction_date'])) === $currentYm);
                                    ?>
                                    <tr class="hover:bg-slate-50/70 transition">
                                        <td class="px-5 py-3.5 whitespace-nowrap font-medium text-slate-800">
                                            <?= htmlspecialchars(date('M d, Y', strtotime($row['transaction_date']))) ?>
                                        </td>
                                        <td class="px-5 py-3.5">
                                            <div class="font-semibold text-slate-900"><?= htmlspecialchars($row['category']) ?></div>
                                            <div class="text-xs text-slate-400">Ref: <?= htmlspecialchars($row['reference_no'] ?: '-') ?></div>
                                        </td>
                                        <td class="px-5 py-3.5 text-slate-600 max-w-xs">
                                            <?= htmlspecialchars($row['description'] ?: '-') ?>
                                        </td>
                                        <td class="px-5 py-3.5 text-right font-semibold text-emerald-600 whitespace-nowrap">
                                            <?= $row['type'] === 'debit' ? 'LKR ' . number_format((float)$row['amount'], 2) : '-' ?>
                                        </td>
                                        <td class="px-5 py-3.5 text-right font-semibold text-rose-600 whitespace-nowrap">
                                            <?= $row['type'] === 'credit' ? 'LKR ' . number_format((float)$row['amount'], 2) : '-' ?>
                                        </td>
                                        <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                            <?php if ($isEditable): ?>
                                                <button type="button"
                                                        class="btnEditEntry px-3 py-1.5 text-xs font-medium text-indigo-700 bg-indigo-50 hover:bg-indigo-100 rounded-lg transition"
                                                        data-id="<?= (int)$row['id'] ?>"
                                                        data-date="<?= htmlspecialchars($row['transaction_date']) ?>"
                                                        data-type="<?= htmlspecialchars($row['type']) ?>"
                                                        data-category="<?= htmlspecialchars($row['category']) ?>"
                                                        data-reference="<?= htmlspecialchars($row['reference_no'] ?? '') ?>"
                                                        data-description="<?= htmlspecialchars($row['description'] ?? '') ?>"
                                                        data-amount="<?= htmlspecialchars($row['amount']) ?>">
                                                    <i class="fa-solid fa-pen mr-1"></i> Edit
                                                </button>
                                            <?php else: ?>
                                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-medium bg-slate-100 text-slate-400" title="Past months are locked">
                                                    <i class="fa-solid fa-lock text-[10px]"></i> Locked
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

      </main>

      <!-- REMINDER DETAIL & ACTION POPUP MODAL -->
      <?php
          include __DIR__ . '/includes/reminder_model.php';
      ?>

      <!-- Add / Edit Entry Modal -->
    <div id="entryModal" class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm hidden items-center justify-center p-4 z-50">
        <div class="bg-white w-full max-w-lg rounded-2xl shadow-xl overflow-hidden">
            <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                <h3 id="entryModalTitle" class="text-base font-bold text-slate-900">Add Cash Book Entry</h3>
                <button type="button" class="closeModal text-slate-400 hover:text-slate-600">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>
            <form method="POST" action="cashbook.php?year=<?= $selectedYear ?>&month=<?= urlencode($selectedMonth) ?>" class="p-6 space-y-4">
                <input type="hidden" name="action" value="save_entry">
                <input type="hidden" name="id" id="entryId" value="0">

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Transaction Date *</label>
                        <input type="date" name="transaction_date" id="entryDate" required
                               value="<?= date('Y-m-d') ?>"
                               class="w-full px-3.5 py-2 text-sm border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Type *</label>
                        <select name="type" id="entryType" required
                                class="w-full px-3.5 py-2 text-sm border border-slate-200 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            <option value="debit">Debit (Inflow / Income)</option>
                            <option value="credit">Credit (Outflow / Expense)</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Category *</label>
                        <input type="text" name="category" id="entryCategory" required
                               placeholder="e.g. Tour Payment, Fuel, Driver Charges"
                               class="w-full px-3.5 py-2 text-sm border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Amount (LKR) *</label>
                        <input type="number" name="amount" id="entryAmount" required step="0.01" min="0.01"
                               placeholder="0.00"
                               class="w-full px-3.5 py-2 text-sm border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Reference No.</label>
                    <input type="text" name="reference_no" id="entryReference"
                           placeholder="Booking Order #, Receipt #, or Voucher #"
                           class="w-full px-3.5 py-2 text-sm border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Description</label>
                    <textarea name="description" id="entryDescription" rows="2"
                              placeholder="Optional notes or guest/driver details"
                              class="w-full px-3.5 py-2 text-sm border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500"></textarea>
                </div>

                <div class="pt-2 flex items-center justify-end gap-2">
                    <button type="button" class="closeModal px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100 rounded-lg transition">Cancel</button>
                    <button type="submit" class="px-5 py-2 text-sm font-semibold text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg shadow-sm transition">Save Entry</button>
                </div>
            </form>
        </div>
    </div>
      
  </div>


  <!-- jQuery -->
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <script src="<?= BASE_URL ?>admin/js/globle.js"></script>
  <script>
    $(document.body).ready(function() {
      const $modal = $('#entryModal');

      $('#btnAddEntry').on('click', function () {
          $('#entryModalTitle').text('Add Cash Book Entry');
          $('#entryId').val('0');
          $('#entryDate').val('<?= date('Y-m-d') ?>');
          $('#entryType').val('debit');
          $('#entryCategory, #entryReference, #entryDescription, #entryAmount').val('');
          $modal.removeClass('hidden').addClass('flex');
      });

      $('.btnEditEntry').on('click', function () {
          const $b = $(this);
          $('#entryModalTitle').text('Edit Entry #' + $b.data('id'));
          $('#entryId').val($b.data('id'));
          $('#entryDate').val($b.data('date'));
          $('#entryType').val($b.data('type'));
          $('#entryCategory').val($b.data('category'));
          $('#entryReference').val($b.data('reference'));
          $('#entryDescription').val($b.data('description'));
          $('#entryAmount').val($b.data('amount'));
          $modal.removeClass('hidden').addClass('flex');
      });

      $('.closeModal').on('click', function () {
          $modal.addClass('hidden').removeClass('flex');
      });

      $modal.on('click', function (e) {
          if (e.target === this) {
              $modal.addClass('hidden').removeClass('flex');
          }
      });

      $('#mobileSidebarToggle').on('click', function () {
          $('#sidebar').removeClass('-translate-x-full');
      });
      $('#closeSidebarBtn').on('click', function () {
          $('#sidebar').addClass('-translate-x-full');
      });
    });
  </script>
</body>
</html>