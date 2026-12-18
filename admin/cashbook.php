<?php
require_once __DIR__ . '/../config/config.php';
include 'db.php'; // Expects $pdo instance of PDO

session_start(); // Start session to persist success/error messages across redirects

$successMsg = $_SESSION['successMsg'] ?? '';
$errorMsg   = $_SESSION['errorMsg'] ?? '';

// Clear session messages after loading them
unset($_SESSION['successMsg'], $_SESSION['errorMsg']);

// --- HANDLE NEW TRANSACTION SUBMISSION ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_transaction') {
    $date        = trim($_POST['transaction_date'] ?? '');
    $type        = trim($_POST['type'] ?? '');
    $category    = trim($_POST['category'] ?? '');
    $amount      = floatval($_POST['amount'] ?? 0);
    $reference   = trim($_POST['reference_no'] ?? '');
    $description = trim($_POST['description'] ?? '');

    if (empty($date) || !in_array($type, ['debit', 'credit']) || empty($category) || $amount <= 0) {
        $_SESSION['errorMsg'] = "Please fill in all required fields with valid values.";
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO cash_book (transaction_date, type, category, amount, reference_no, description) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$date, $type, $category, $amount, $reference, $description]);
            
            $_SESSION['successMsg'] = "Transaction recorded successfully!";
        } catch (PDOException $e) {
            error_log("Cash Book Insert Error: " . $e->getMessage());
            $_SESSION['errorMsg'] = "Database error: Unable to record transaction.";
        }
    }

    // --- PRG FIX: Redirect to clear POST data ---
    $queryString = $_SERVER['QUERY_STRING'] ? '?' . $_SERVER['QUERY_STRING'] : '';
    header("Location: " . $_SERVER['PHP_SELF'] . $queryString);
    exit;
}

// --- FETCH FILTERED DATA & TOTALS ---
$selectedYear  = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');
$selectedMonth = isset($_GET['month']) ? (int)$_GET['month'] : 0; // 0 = All Months

$whereConditions = ["YEAR(transaction_date) = :year"];
$params = [':year' => $selectedYear];

if ($selectedMonth > 0) {
    $whereConditions[] = "MONTH(transaction_date) = :month";
    $params[':month'] = $selectedMonth;
}

$whereClause = "WHERE " . implode(" AND ", $whereConditions);

$totalDebit  = 0;
$totalCredit = 0;
$transactions = [];

try {
    // Calculate Summaries
    $summarySql = "SELECT 
                    SUM(CASE WHEN type = 'debit' THEN amount ELSE 0 END) AS total_debit,
                    SUM(CASE WHEN type = 'credit' THEN amount ELSE 0 END) AS total_credit
                   FROM cash_book {$whereClause}";
    $stmtSummary = $pdo->prepare($summarySql);
    $stmtSummary->execute($params);
    $summary = $stmtSummary->fetch(PDO::FETCH_ASSOC);

    $totalDebit  = floatval($summary['total_debit'] ?? 0);
    $totalCredit = floatval($summary['total_credit'] ?? 0);

    // Fetch Transactions List
    $listSql = "SELECT * FROM cash_book {$whereClause} ORDER BY transaction_date DESC, id DESC";
    $stmtList = $pdo->prepare($listSql);
    $stmtList->execute($params);
    $transactions = $stmtList->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log("Cash Book Query Error: " . $e->getMessage());
}

$netBalance = ($totalDebit) - $totalCredit;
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
  <!-- jQuery -->
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>
<body class="bg-slate-100 font-sans text-slate-800 flex h-screen overflow-hidden">

  <!-- MOBILE BACKDROP -->
  <div id="sidebarBackdrop" class="fixed inset-0 bg-slate-900/50 z-30 hidden md:hidden transition-opacity"></div>

  <!-- SIDEBAR NAVIGATION -->
  <aside id="sidebar" class="fixed md:relative inset-y-0 left-0 -translate-x-full md:translate-x-0 w-64 bg-slate-900 text-slate-300 flex flex-col justify-between transition-transform duration-300 ease-in-out flex-shrink-0 z-40">
    <div>
      <div class="h-16 flex items-center justify-between px-6 bg-slate-950 border-b border-slate-800">
        <div class="flex items-center gap-3">
          <div class="bg-indigo-600 text-white p-2 rounded-lg shrink-0">
            <i class="fa-solid fa-compass text-xl"></i>
          </div>
          <div class="sidebar-text">
            <h1 class="text-base font-bold text-white leading-tight">Tour Inventory</h1>
            <p class="text-xs text-slate-400">Enterprise BI Admin</p>
          </div>
        </div>
        <button id="closeSidebarBtn" class="md:hidden text-slate-400 hover:text-white">
          <i class="fa-solid fa-xmark text-xl"></i>
        </button>
      </div>

      <nav class="p-4 space-y-1 overflow-y-auto max-h-[calc(100vh-120px)]">
        <div class="px-3 py-2 text-[11px] font-semibold text-slate-500 uppercase tracking-wider sidebar-text">Core Operations</div>

        <a href="<?= BASE_URL ?>admin/calculator" class="flex items-center gap-3 px-3.5 py-2.5 text-sm font-medium rounded-lg text-slate-400 hover:bg-slate-800 hover:text-white transition">
          <i class="fa-solid fa-calculator text-lg w-5"></i>
          <span class="sidebar-text">Calculator</span>
        </a>
        
        <a href="<?= BASE_URL ?>admin/" class="flex items-center gap-3 px-3.5 py-2.5 text-sm font-medium rounded-lg text-slate-400 hover:bg-slate-800 hover:text-white transition">
          <i class="fa-solid fa-list-check text-lg w-5"></i>
          <span class="sidebar-text">Bookings List</span>
        </a>

        <a href="<?= BASE_URL ?>admin/calendar" class="flex items-center gap-3 px-3.5 py-2.5 text-sm font-medium rounded-lg text-slate-400 hover:bg-slate-800 hover:text-white transition">
          <i class="fa-regular fa-calendar-days text-lg w-5"></i>
          <span class="sidebar-text">Tour Calendar</span>
        </a>

        <a href="<?= BASE_URL ?>admin/reminders" class="flex items-center gap-3 px-3.5 py-2.5 text-sm font-medium rounded-lg text-slate-400 hover:bg-slate-800 hover:text-white transition">
          <i class="fa-regular fa-bell text-lg w-5"></i>
          <span class="sidebar-text">Reminders</span>
        </a>

        <a href="<?= BASE_URL ?>admin/dashboard" class="flex items-center gap-3 px-3.5 py-2.5 text-sm font-medium rounded-lg text-slate-400 hover:bg-slate-800 hover:text-white transition">
          <i class="fa-solid fa-chart-line text-lg w-5"></i>
          <span class="sidebar-text">Analytics & Reports</span>
        </a>

        <div class="px-3 py-2 mt-4 text-[11px] font-semibold text-slate-500 uppercase tracking-wider sidebar-text">Accounting</div>

        <a href="<?= BASE_URL ?>admin/cashbook" class="flex items-center gap-3 px-3.5 py-2.5 text-sm font-medium rounded-lg bg-indigo-600 text-white transition">
          <i class="fa-solid fa-wallet text-lg w-5"></i>
          <span class="sidebar-text">Cash Book</span>
        </a>

        <div class="px-3 py-2 mt-4 text-[11px] font-semibold text-slate-500 uppercase tracking-wider sidebar-text">Management</div>

        <a href="#" class="flex items-center gap-3 px-3.5 py-2.5 text-sm font-medium rounded-lg text-slate-400 hover:bg-slate-800 hover:text-white transition">
          <i class="fa-solid fa-car-side text-lg w-5"></i>
          <span class="sidebar-text">Fleet & Drivers</span>
        </a>

        <a href="<?= BASE_URL ?>admin/invoice" class="flex items-center gap-3 px-3.5 py-2.5 text-sm font-medium rounded-lg text-slate-400 hover:bg-slate-800 hover:text-white transition">
          <i class="fa-solid fa-file-invoice-dollar text-lg w-5"></i>
          <span class="sidebar-text">Invoices</span>
        </a>
      </nav>

    </div>

    <div class="p-3 border-t border-slate-800 hidden md:block">
      <button id="toggleSidebarBtn" class="w-full flex items-center justify-center gap-2 py-2 text-xs font-semibold text-slate-400 bg-slate-800 hover:bg-slate-700 hover:text-white rounded-lg transition">
        <i class="fa-solid fa-angles-left text-sm" id="collapseIcon"></i>
        <span class="sidebar-text">Collapse Menu</span>
      </button>
    </div>
  </aside>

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
          
          <!-- NOTIFICATION BELL & SLIDE-DOWN PANEL -->
          <div class="relative" id="notificationWrapper">
            <button id="notificationBellBtn" class="relative p-2 text-slate-600 hover:text-indigo-600 rounded-full hover:bg-slate-100 transition focus:outline-none">
              <i class="fa-regular fa-bell text-lg"></i>
              <!-- Dynamic Count Badge (Hidden when 0) -->
              <span id="notificationBadge" class="hidden absolute -top-0.5 -right-0.5 min-w-[18px] h-[18px] px-1 bg-rose-600 text-white text-[10px] font-bold rounded-full flex items-center justify-center shadow-sm">
                0
              </span>
            </button>

            <!-- Slide-Down Notification Panel -->
            <div id="notificationDropdown" class="hidden absolute right-0 mt-2 w-80 sm:w-96 bg-white rounded-xl shadow-xl border border-slate-200 overflow-hidden z-50">
              <div class="px-4 py-3 bg-slate-900 text-white flex items-center justify-between">
                <div class="flex items-center gap-2">
                  <i class="fa-solid fa-bell text-indigo-400 text-xs"></i>
                  <span class="text-xs font-bold uppercase tracking-wider">Due Reminders</span>
                </div>
                <span id="dropdownDueCountText" class="text-[11px] bg-indigo-600 px-2 py-0.5 rounded-full font-semibold">0 Active</span>
              </div>

              <div id="notificationList" class="max-h-72 overflow-y-auto divide-y divide-slate-100">
                <div class="p-6 text-center text-xs text-slate-400">
                  No due reminders at the moment.
                </div>
              </div>
            </div>
          </div>

          <!-- User Profile -->
            <div class="flex items-center gap-2 sm:gap-3">
                <div class="w-9 h-9 rounded-full bg-indigo-100 text-indigo-700 font-semibold flex items-center justify-center text-sm border border-indigo-200 shrink-0">
                CTL
                </div>
                <div class="hidden sm:block text-left">
                <p class="text-sm font-medium text-slate-700 leading-tight">Ceylon T.</p>
                <p class="text-xs text-slate-500">Administrator</p>
                </div>
            </div>
        </div>
      </div>
    </header>

    <main class="p-4 sm:p-6 space-y-6 max-w-7xl w-full mx-auto">

      <!-- ALERTS -->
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

      <!-- FINANCIAL KPI SUMMARY CARDS -->
      <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 sm:gap-5">
        
        <!-- Total Debit Card -->
        <div class="bg-white p-4 sm:p-5 rounded-xl border border-slate-200 shadow-sm">
          <div class="flex justify-between items-start">
            <div>
              <p class="text-xs font-semibold uppercase text-slate-500 tracking-wider">Total Debit (Income In)</p>
              <h3 class="text-xl sm:text-2xl font-black text-emerald-600 mt-1">LKR <?= number_format($totalDebit, 2) ?></h3>
            </div>
            <div class="p-2.5 bg-emerald-50 text-emerald-600 rounded-lg shrink-0"><i class="fa-solid fa-arrow-down-left text-lg sm:text-xl"></i></div>
          </div>
          <p class="text-xs text-slate-500 font-medium mt-3">All cash receipts & incoming transfers</p>
        </div>

        <!-- Total Credit Card -->
        <div class="bg-white p-4 sm:p-5 rounded-xl border border-slate-200 shadow-sm">
          <div class="flex justify-between items-start">
            <div>
              <p class="text-xs font-semibold uppercase text-slate-500 tracking-wider">Total Credit (Expenses Out)</p>
              <h3 class="text-xl sm:text-2xl font-black text-rose-600 mt-1">LKR <?= number_format($totalCredit, 2) ?></h3>
            </div>
            <div class="p-2.5 bg-rose-50 text-rose-600 rounded-lg shrink-0"><i class="fa-solid fa-arrow-up-right text-lg sm:text-xl"></i></div>
          </div>
          <p class="text-xs text-slate-500 font-medium mt-3">All payouts, fuel, driver & operational costs</p>
        </div>

        <!-- Net Cash Balance Card -->
        <div class="bg-white p-4 sm:p-5 rounded-xl border border-slate-200 shadow-sm">
          <div class="flex justify-between items-start">
            <div>
              <p class="text-xs font-semibold uppercase text-slate-500 tracking-wider">Net Cash Balance</p>
              <h3 class="text-xl sm:text-2xl font-black <?= $netBalance >= 0 ? 'text-indigo-600' : 'text-rose-600' ?> mt-1">
                LKR <?= number_format($netBalance, 2) ?>
              </h3>
            </div>
            <div class="p-2.5 bg-indigo-50 text-indigo-600 rounded-lg shrink-0"><i class="fa-solid fa-scale-balanced text-lg sm:text-xl"></i></div>
          </div>
          <p class="text-xs text-slate-500 font-medium mt-3">Current period net position</p>
        </div>

      </div>

      <!-- FILTER BAR -->
      <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm flex flex-wrap items-center justify-between gap-4">
        <form method="GET" class="flex flex-wrap items-center gap-3 w-full sm:w-auto">
          <div>
            <label for="year" class="block text-[11px] font-semibold uppercase text-slate-500">Year</label>
            <select name="year" id="year" onchange="this.form.submit()" class="text-xs border border-slate-300 rounded-lg px-3 py-1.5 bg-white font-medium text-slate-700 focus:outline-none focus:ring-2 focus:ring-indigo-500">
              <?php 
              $currentYear = (int)date('Y');
              for ($y = $currentYear; $y >= $currentYear - 4; $y--): ?>
                <option value="<?= $y ?>" <?= $selectedYear === $y ? 'selected' : '' ?>><?= $y ?></option>
              <?php endfor; ?>
            </select>
          </div>

          <div>
            <label for="month" class="block text-[11px] font-semibold uppercase text-slate-500">Month</label>
            <select name="month" id="month" onchange="this.form.submit()" class="text-xs border border-slate-300 rounded-lg px-3 py-1.5 bg-white font-medium text-slate-700 focus:outline-none focus:ring-2 focus:ring-indigo-500">
              <option value="0" <?= $selectedMonth === 0 ? 'selected' : '' ?>>All Months</option>
              <?php 
              $months = [1=>'Jan', 2=>'Feb', 3=>'Mar', 4=>'Apr', 5=>'May', 6=>'Jun', 7=>'Jul', 8=>'Aug', 9=>'Sep', 10=>'Oct', 11=>'Nov', 12=>'Dec'];
              foreach ($months as $num => $name): ?>
                <option value="<?= $num ?>" <?= $selectedMonth === $num ? 'selected' : '' ?>><?= $name ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </form>
        <div>
          <div class="flex items-center gap-2 sm:gap-3">
            <button id="openModalBtn" class="px-3.5 py-1.5 text-xs font-semibold bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg transition flex items-center gap-1.5 shadow-sm">
              <i class="fa-solid fa-plus"></i> <span>Add Entry</span>
            </button>
          </div>

          <span class="text-xs font-semibold text-slate-500">
            Showing <?= count($transactions) ?> record(s)
          </span>
        </div>
      </div>

      <!-- TRANSACTION LEDGER TABLE -->
      <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-4 border-b border-slate-200 flex justify-between items-center bg-slate-50">
          <h3 class="text-xs sm:text-sm font-bold text-slate-800 flex items-center gap-2">
            <i class="fa-solid fa-list-ol text-indigo-600"></i> Cash Book Entry Logs
          </h3>
        </div>

        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs sm:text-sm text-slate-600 min-w-[650px]">
            <thead class="bg-slate-100 text-[11px] sm:text-xs font-semibold uppercase text-slate-500 border-b border-slate-200">
              <tr>
                <th class="px-4 sm:px-6 py-3">Date</th>
                <th class="px-4 sm:px-6 py-3">Reference / Category</th>
                <th class="px-4 sm:px-6 py-3">Description</th>
                <th class="px-4 sm:px-6 py-3 text-right">Debit (In)</th>
                <th class="px-4 sm:px-6 py-3 text-right">Credit (Out)</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
              <?php if (!empty($transactions)): ?>
                <?php foreach ($transactions as $row): ?>
                  <tr class="hover:bg-slate-50 transition">
                    <td class="px-4 sm:px-6 py-3.5 font-medium text-slate-800 whitespace-nowrap">
                      <?= date('M d, Y', strtotime($row['transaction_date'])) ?>
                    </td>
                    <td class="px-4 sm:px-6 py-3.5 whitespace-nowrap">
                      <div class="font-bold text-slate-800"><?= htmlspecialchars($row['category']) ?></div>
                      <?php if (!empty($row['reference_no'])): ?>
                        <div class="text-[11px] text-slate-400">Ref: <?= htmlspecialchars($row['reference_no']) ?></div>
                      <?php endif; ?>
                    </td>
                    <td class="px-4 sm:px-6 py-3.5 text-slate-500 max-w-xs truncate">
                      <?= htmlspecialchars($row['description'] ?? 'N/A') ?>
                    </td>
                    <td class="px-4 sm:px-6 py-3.5 text-right font-bold text-emerald-600 whitespace-nowrap">
                      <?= $row['type'] === 'debit' ? 'LKR ' . number_format($row['amount'], 2) : '-' ?>
                    </td>
                    <td class="px-4 sm:px-6 py-3.5 text-right font-bold text-rose-600 whitespace-nowrap">
                      <?= $row['type'] === 'credit' ? 'LKR ' . number_format($row['amount'], 2) : '-' ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php else: ?>
                <tr>
                  <td colspan="5" class="px-6 py-6 text-center text-slate-400">
                    No transaction entries found for the selected filter period.
                  </td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

    </main>

    <!-- REMINDER DETAIL & ACTION POPUP MODAL -->
    <div id="reminderDetailModal" class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm hidden flex items-center justify-center p-4 z-50">
      <div class="bg-white rounded-2xl shadow-xl max-w-md w-full overflow-hidden">
        
        <!-- Modal Header -->
        <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex items-start justify-between gap-3">
          <div>
            <span id="modalStatusBadge" class="inline-block px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider rounded-full mb-1">Pending</span>
            <h3 id="modalRemTitle" class="text-base sm:text-lg font-bold text-slate-900 leading-snug"></h3>
          </div>
          <button type="button" class="closeRemModal text-slate-400 hover:text-slate-600 text-xl font-bold leading-none">&times;</button>
        </div>

        <!-- Modal Body -->
        <div class="p-6 space-y-4 text-sm">
          <div>
            <p class="text-[11px] font-bold uppercase text-slate-400 tracking-wider">Scheduled For</p>
            <p id="modalRemDateDisplay" class="text-sm font-semibold text-slate-800 mt-0.5 flex items-center gap-2">
              <i class="fa-regular fa-clock text-indigo-600"></i>
              <span></span>
            </p>
          </div>

          <div>
            <p class="text-[11px] font-bold uppercase text-slate-400 tracking-wider">Description</p>
            <div id="modalRemDesc" class="mt-1 p-3 bg-slate-50 rounded-lg border border-slate-200/80 text-xs sm:text-sm text-slate-700 whitespace-pre-line"></div>
          </div>

          <!-- Attachment Preview / Download Box -->
          <div id="modalAttachmentBox" class="hidden">
            <p class="text-[11px] font-bold uppercase text-slate-400 tracking-wider mb-1">Attachment</p>
            <a id="modalAttachmentLink" href="#" target="_blank" rel="noopener" class="flex items-center justify-between p-3 bg-indigo-50/70 hover:bg-indigo-100/70 border border-indigo-200 rounded-lg text-indigo-700 transition">
              <div class="flex items-center gap-2.5 truncate">
                <i class="fa-solid fa-paperclip text-indigo-600"></i>
                <span id="modalAttachmentName" class="text-xs font-semibold truncate"></span>
              </div>
              <span class="text-[11px] font-bold bg-white px-2 py-0.5 rounded border border-indigo-200 shrink-0">View / Download</span>
            </a>
          </div>

          <!-- Reschedule New Date & Time Form -->
          <div class="pt-3 border-t border-slate-200">
            <label class="block text-xs font-bold text-slate-700 mb-1.5">
              Set New Date & Time (Reschedule)
            </label>
            <div class="flex gap-2">
              <input type="datetime-local" id="modalNewDatetime" class="flex-1 text-xs border border-slate-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-indigo-500">
              <button type="button" id="btnRescheduleReminder" class="px-3.5 py-2 bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold rounded-lg transition shrink-0">
                Update Time
              </button>
            </div>
          </div>
        </div>

        <!-- Modal Footer Actions -->
        <div class="px-6 py-3.5 bg-slate-50 border-t border-slate-200 flex items-center justify-between gap-2">
          <button type="button" id="btnDeleteReminder" class="px-3 py-2 text-xs font-semibold text-rose-600 hover:bg-rose-50 rounded-lg transition">
            <i class="fa-regular fa-trash-can mr-1"></i> Delete
          </button>

          <div class="flex items-center gap-2">
            <button type="button" class="closeRemModal px-3.5 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-200/70 rounded-lg transition">
              Close
            </button>
            <button type="button" id="btnMarkDoneReminder" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold rounded-lg shadow-sm transition flex items-center gap-1.5">
              <i class="fa-solid fa-check"></i> Mark as Done
            </button>
          </div>
        </div>

      </div>
    </div>
  </div>

  <!-- ADD TRANSACTION MODAL -->
  <div id="transactionModal" class="fixed inset-0 bg-slate-900/60 z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-xl shadow-xl border border-slate-200 max-w-lg w-full overflow-hidden">
      <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between bg-white sticky top-0 z-10">
        <h3 class="text-sm font-bold flex items-center gap-2">
          <i class="fa-solid fa-wallet text-indigo-400"></i> Record Cash Transaction
        </h3>
        <button id="closeModalBtn" class="text-slate-400 hover:text-white transition">
          <i class="fa-solid fa-xmark text-lg"></i>
        </button>
      </div>

      <form method="POST" class="p-6 space-y-4">
        <input type="hidden" name="action" value="add_transaction">

        <div class="grid grid-cols-2 gap-4">
          <div>
            <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">Date *</label>
            <input type="date" name="transaction_date" value="<?= date('Y-m-d') ?>" required class="w-full text-xs border border-slate-300 rounded-lg p-2.5 focus:outline-none focus:ring-2 focus:ring-indigo-500">
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">Transaction Type *</label>
            <select name="type" required class="w-full text-xs border border-slate-300 rounded-lg p-2.5 focus:outline-none focus:ring-2 focus:ring-indigo-500">
              <option value="debit">Debit (Income In)</option>
              <option value="credit">Credit (Expense Out)</option>
            </select>
          </div>
        </div>

        <div class="grid grid-cols-2 gap-4">
          <div>
            <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">Category *</label>
            <input type="text" name="category" placeholder="e.g. Tour Advance, Fuel Cost" required class="w-full text-xs border border-slate-300 rounded-lg p-2.5 focus:outline-none focus:ring-2 focus:ring-indigo-500">
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">Amount (LKR) *</label>
            <input type="number" step="0.01" min="0.01" name="amount" placeholder="0.00" required class="w-full text-xs border border-slate-300 rounded-lg p-2.5 focus:outline-none focus:ring-2 focus:ring-indigo-500">
          </div>
        </div>

        <div>
          <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">Reference No. / Voucher #</label>
          <input type="text" name="reference_no" placeholder="e.g. ORD-1024 or INV-88" class="w-full text-xs border border-slate-300 rounded-lg p-2.5 focus:outline-none focus:ring-2 focus:ring-indigo-500">
        </div>

        <div>
          <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">Description</label>
          <textarea name="description" rows="3" placeholder="Optional transaction details..." class="w-full text-xs border border-slate-300 rounded-lg p-2.5 focus:outline-none focus:ring-2 focus:ring-indigo-500"></textarea>
        </div>

        <div class="pt-2 flex justify-end gap-3">
          <button type="button" id="cancelModalBtn" class="px-4 py-2 text-xs font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg transition">Cancel</button>
          <button type="submit" class="px-4 py-2 text-xs font-semibold text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg transition shadow-sm">Save Entry</button>
        </div>
      </form>
    </div>
  </div>

  <script>
    $(document).ready(function() {

      // Endpoint pointing to ajax.php (change to 'ajax' if using extensionless URL rewrites)
      const AJAX_URL = '<?= BASE_URL ?>admin/ajax';

      let allRemindersCache = [];
      let currentFilter = 'all';
      let activeModalReminderId = null;

      // 1. Sidebar Toggles
      function openMobileSidebar() {
          $('#sidebar').removeClass('-translate-x-full');
          $('#sidebarBackdrop').removeClass('hidden');
      }
      function closeMobileSidebar() {
          $('#sidebar').addClass('-translate-x-full');
          $('#sidebarBackdrop').addClass('hidden');
      }
      $('#mobileSidebarToggle').on('click', openMobileSidebar);
      $('#closeSidebarBtn, #sidebarBackdrop').on('click', closeMobileSidebar);

      $('#toggleSidebarBtn').on('click', function() {
          $('#sidebar').toggleClass('w-64 w-20');
          $('.sidebar-text').toggleClass('hidden');
          $('#collapseIcon').toggleClass('fa-angles-left fa-angles-right');
      });

      // 2. Notification Bell Slide-Down Toggle
      $('#notificationBellBtn').on('click', function(e) {
          e.stopPropagation();
          $('#notificationDropdown').slideToggle(180);
      });

      // Close notification dropdown when clicking outside
      $(document).on('click', function(e) {
          if (!$(e.target).closest('#notificationWrapper').length) {
              $('#notificationDropdown').slideUp(150);
          }
      });

      // Helper: Format SQL datetime into readable format
      function formatReadableDate(sqlDatetime) {
          if (!sqlDatetime) return '-';
          const d = new Date(sqlDatetime.replace(' ', 'T'));
          if (isNaN(d.getTime())) return sqlDatetime;
          return d.toLocaleString('en-GB', {
              day: '2-digit', month: 'short', year: 'numeric',
              hour: '2-digit', minute: '2-digit', hour12: true
          });
      }

      // Helper: Format SQL datetime for <input type="datetime-local">
      function toDatetimeLocalValue(sqlDatetime) {
          if (!sqlDatetime) return '';
          return sqlDatetime.replace(' ', 'T').slice(0, 16);
      }

      // Helper: Escape HTML safely
      function escapeHtml(text) {
          return $('<div>').text(text || '').html();
      }

      // 3. Load Reminders & Update Header Bell Badge
      function loadReminders() {
          $.getJSON(AJAX_URL, { action: 'fetch', filter: currentFilter }, function(res) {
              if (res.status !== 'success') return;

              allRemindersCache = res.all_reminders;
              const dueCount = res.due_count;
              const dueList = res.due_reminders;

              // Update Header Bell Badge
              if (dueCount > 0) {
                  $('#notificationBadge').text(dueCount).removeClass('hidden');
                  $('#dropdownDueCountText').text(`${dueCount} Due`);
              } else {
                  $('#notificationBadge').addClass('hidden');
                  $('#dropdownDueCountText').text('0 Active');
              }

              // Populate Slide-Down Notification Panel
              const $notifList = $('#notificationList');
              $notifList.empty();

              if (dueList.length === 0) {
                  $notifList.html(`
                      <div class="p-6 text-center text-xs text-slate-400">
                          <i class="fa-regular fa-circle-check text-lg text-emerald-500 mb-1 block"></i>
                          All caught up! No due reminders.
                      </div>
                  `);
              } else {
                  dueList.forEach(function(item) {
                      $notifList.append(`
                          <div class="open-reminder-modal px-4 py-3 hover:bg-indigo-50/70 cursor-pointer transition flex items-start justify-between gap-3" data-id="${item.id}">
                              <div class="flex items-start gap-2.5 min-w-0">
                                  <span class="w-2 h-2 rounded-full bg-rose-500 mt-1.5 shrink-0"></span>
                                  <div class="min-w-0">
                                      <p class="text-xs font-bold text-slate-800 truncate">${escapeHtml(item.title)}</p>
                                      <p class="text-[11px] text-rose-600 font-medium mt-0.5">
                                          <i class="fa-regular fa-clock mr-1"></i>${formatReadableDate(item.reminder_datetime)}
                                      </p>
                                  </div>
                              </div>
                              <i class="fa-solid fa-chevron-right text-[10px] text-slate-400 mt-1 shrink-0"></i>
                          </div>
                      `);
                  });
              }

              // Populate Main Reminders Table
              const $tbody = $('#remindersTableBody');
              $tbody.empty();

              if (res.all_reminders.length === 0) {
                  $tbody.html(`
                      <tr>
                          <td colspan="4" class="px-5 py-8 text-center text-xs text-slate-400">No reminders found.</td>
                      </tr>
                  `);
                  return;
              }

              res.all_reminders.forEach(function(item) {
                  let statusBadge = '';
                  if (item.status === 'Done') {
                      statusBadge = `<span class="px-2.5 py-0.5 text-[11px] font-bold bg-emerald-100 text-emerald-700 rounded-full">Done</span>`;
                  } else if (item.is_due) {
                      statusBadge = `<span class="px-2.5 py-0.5 text-[11px] font-bold bg-rose-100 text-rose-700 rounded-full animate-pulse">Due Now</span>`;
                  } else {
                      statusBadge = `<span class="px-2.5 py-0.5 text-[11px] font-bold bg-amber-100 text-amber-700 rounded-full">Upcoming</span>`;
                  }

                  const attachIcon = item.has_attachment 
                      ? `<span class="ml-1.5 text-indigo-600" title="Has attachment"><i class="fa-solid fa-paperclip text-xs"></i></span>` 
                      : '';

                  $tbody.append(`
                      <tr class="open-reminder-modal hover:bg-slate-50 cursor-pointer transition ${item.status === 'Done' ? 'opacity-65' : ''}" data-id="${item.id}">
                          <td class="px-5 py-3.5">
                              <div class="font-bold text-slate-800 ${item.status === 'Done' ? 'line-through' : ''}">
                                  ${escapeHtml(item.title)}${attachIcon}
                              </div>
                              ${item.description ? `<div class="text-xs text-slate-500 truncate max-w-xs mt-0.5">${escapeHtml(item.description)}</div>` : ''}
                          </td>
                          <td class="px-5 py-3.5 text-xs font-medium whitespace-nowrap ${item.is_due ? 'text-rose-600 font-bold' : 'text-slate-600'}">
                              ${formatReadableDate(item.reminder_datetime)}
                          </td>
                          <td class="px-5 py-3.5 whitespace-nowrap">${statusBadge}</td>
                          <td class="px-5 py-3.5 text-right whitespace-nowrap">
                              <button type="button" class="px-2.5 py-1 text-xs font-semibold text-indigo-600 bg-indigo-50 hover:bg-indigo-100 rounded-md transition">
                                  Manage
                              </button>
                          </td>
                      </tr>
                  `);
              });
          });
      }

      // 4. Submit New Reminder Form (with File BLOB)
      $('#addReminderForm').on('submit', function(e) {
          e.preventDefault();
          const $btn = $('#saveReminderBtn');
          $btn.prop('disabled', true).find('span').text('Saving...');

          const formData = new FormData(this);
          formData.append('action', 'save');

          $.ajax({
              url: `${AJAX_URL}?action=save`,
              type: 'POST',
              data: formData,
              processData: false,
              contentType: false,
              dataType: 'json',
              success: function(res) {
                  if (res.status === 'success') {
                      $('#addReminderForm')[0].reset();
                      loadReminders();
                  } else {
                      alert(res.message || 'Failed to save reminder.');
                  }
              },
              error: function() {
                  alert('Server error while saving reminder.');
              },
              complete: function() {
                  $btn.prop('disabled', false).find('span').text('Save Reminder');
              }
          });
      });

      // 5. Open Reminder Detail Popup Modal
      $(document).on('click', '.open-reminder-modal', function() {
          const id = $(this).data('id');
          const item = allRemindersCache.find(r => r.id == id);
          if (!item) return;

          activeModalReminderId = item.id;
          $('#notificationDropdown').slideUp(120);

          $('#modalRemTitle').text(item.title);
          $('#modalRemDateDisplay span').text(formatReadableDate(item.reminder_datetime));
          $('#modalRemDesc').text(item.description && item.description.trim() !== '' ? item.description : 'No description provided.');
          $('#modalNewDatetime').val(toDatetimeLocalValue(item.reminder_datetime));

          if (item.status === 'Done') {
              $('#modalStatusBadge').text('Done').attr('class', 'inline-block px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider rounded-full mb-1 bg-emerald-100 text-emerald-700');
              $('#btnMarkDoneReminder').addClass('hidden');
          } else {
              $('#modalStatusBadge').text(item.is_due ? 'Due Now' : 'Pending').attr('class', 'inline-block px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider rounded-full mb-1 bg-rose-100 text-rose-700');
              $('#btnMarkDoneReminder').removeClass('hidden');
          }

          if (item.has_attachment) {
              $('#modalAttachmentName').text(item.attachment_name);
              $('#modalAttachmentLink').attr('href', `${AJAX_URL}?download_attachment=${item.id}`);
              $('#modalAttachmentBox').removeClass('hidden');
          } else {
              $('#modalAttachmentBox').addClass('hidden');
          }

          $('#reminderDetailModal').removeClass('hidden');
      });

      // Close Modal
      $('.closeRemModal').on('click', function() {
          $('#reminderDetailModal').addClass('hidden');
          activeModalReminderId = null;
      });

      // 6. Reschedule (Set New Date & Time)
      $('#btnRescheduleReminder').on('click', function() {
          const newDatetime = $('#modalNewDatetime').val();
          if (!activeModalReminderId || !newDatetime) {
              alert('Please select a valid date and time.');
              return;
          }

          $.post(`${AJAX_URL}?action=reschedule`, {
              action: 'reschedule',
              id: activeModalReminderId,
              reminder_datetime: newDatetime
          }, function(res) {
              if (res.status === 'success') {
                  $('#reminderDetailModal').addClass('hidden');
                  loadReminders();
              } else {
                  alert(res.message || 'Error updating reminder.');
              }
          }, 'json');
      });

      // 7. Mark as Done
      $('#btnMarkDoneReminder').on('click', function() {
          if (!activeModalReminderId) return;

          $.post(`${AJAX_URL}?action=mark_done`, {
              action: 'mark_done',
              id: activeModalReminderId
          }, function(res) {
              if (res.status === 'success') {
                  $('#reminderDetailModal').addClass('hidden');
                  loadReminders();
              } else {
                  alert(res.message || 'Error updating status.');
              }
          }, 'json');
      });

      // 8. Delete Reminder
      $('#btnDeleteReminder').on('click', function() {
          if (!activeModalReminderId) return;
          if (!confirm('Are you sure you want to delete this reminder?')) return;

          $.post(`${AJAX_URL}?action=delete`, {
              action: 'delete',
              id: activeModalReminderId
          }, function(res) {
              if (res.status === 'success') {
                  $('#reminderDetailModal').addClass('hidden');
                  loadReminders();
              } else {
                  alert(res.message || 'Error deleting reminder.');
              }
          }, 'json');
      });

      // Initial Load & Auto-Poll every 30 seconds
      loadReminders();
      setInterval(loadReminders, 30000);

      // Sidebar Controls
      $('#mobileSidebarToggle').on('click', function() {
        $('#sidebar').removeClass('-translate-x-full');
        $('#sidebarBackdrop').removeClass('hidden');
      });

      $('#closeSidebarBtn, #sidebarBackdrop').on('click', function() {
        $('#sidebar').addClass('-translate-x-full');
        $('#sidebarBackdrop').addClass('hidden');
      });

      $('#toggleSidebarBtn').on('click', function() {
        $('#sidebar').toggleClass('w-64 w-20');
        $('.sidebar-text').toggleClass('hidden');
        $('#collapseIcon').toggleClass('fa-angles-left fa-angles-right');
      });

      // Modal Controls
      $('#openModalBtn').on('click', function() {
        $('#transactionModal').removeClass('hidden');
      });

      $('#closeModalBtn, #cancelModalBtn').on('click', function() {
        $('#transactionModal').addClass('hidden');
      });
    });
  </script>
</body>
</html>