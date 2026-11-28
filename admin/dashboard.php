<?php
require_once __DIR__ . '/../config/config.php';

// --- DATABASE & DATA LOGIC ---
include 'db.php'; // Expects $pdo instance of PDO

// Helper function: Parse Country from Mobile Number (E.164 Prefix Mapping)
function getCountryFromMobile($mobile) {
    if (empty($mobile)) return 'Unknown';
    $cleanMobile = preg_replace('/[^0-9]/', '', $mobile);

    // Common phone prefixes (Longer prefixes first to prevent false matches)
    $prefixes = [
        '358' => ['name' => 'Finland', 'code' => 'fi'],
        '971' => ['name' => 'UAE', 'code' => 'ae'],
        '94'  => ['name' => 'Sri Lanka', 'code' => 'lk'],
        '44'  => ['name' => 'United Kingdom', 'code' => 'gb'],
        '61'  => ['name' => 'Australia', 'code' => 'au'],
        '49'  => ['name' => 'Germany', 'code' => 'de'],
        '33'  => ['name' => 'France', 'code' => 'fr'],
        '31'  => ['name' => 'Netherlands', 'code' => 'nl'],
        '91'  => ['name' => 'India', 'code' => 'in'],
        '65'  => ['name' => 'Singapore', 'code' => 'sg'],
        '1'   => ['name' => 'USA / Canada', 'code' => 'us'],
        '27'  => ['name' => 'South Africa', 'code' => 'za'],
    ];

    foreach ($prefixes as $prefix => $info) {
        if (strpos($cleanMobile, $prefix) === 0) {
            return $info['name'];
        }
    }
    return 'Other / Unmapped';
}

$currentYear = (int)date('Y');
$yearlyData  = [];
$yearsFound  = [];

try {
    // Fetch all booking records with valid start dates or created dates
    $sql = "SELECT id, order_number, guest_name, guest_mobile, tour_charge, tour_start_date, status, total_vehicle_cost, created_at 
            FROM bookings
            WHERE tour_start_date IS NOT NULL AND tour_start_date != '0000-00-00' AND status != 'Canceled'";
    $stmt = $pdo->query($sql);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($rows as $row) {
      
        $tourCharge  = floatval($row['tour_charge'] ?? 0);
        $vehicleCost = floatval($row['total_vehicle_cost'] ?? 0);
        $mobile      = $row['guest_mobile'];
        $country     = getCountryFromMobile($mobile);

        // Process Enquiries Trend by 'created_date'
        if (!empty($row['created_at']) && $row['created_at'] !== '0000-00-00' && $row['created_at'] !== '0000-00-00 00:00:00') {
            $createdTs   = strtotime($row['created_at']);
            $createdYear  = (int)date('Y', $createdTs);
            $createdMonth = (int)date('n', $createdTs);

            $yearsFound[$createdYear] = true;

            if (!isset($yearlyData[$createdYear])) {
                $yearlyData[$createdYear] = [
                    'totalRevenue'     => 0,
                    'totalBookings'    => 0,
                    'overallMonthly'   => array_fill(1, 12, 0),
                    'enquiriesMonthly' => array_fill(1, 12, 0),
                    'countryTotals'    => [],
                    'countryMonthly'   => []
                ];
            }
            // Increment Enquiry Count for Created Month
            $yearlyData[$createdYear]['enquiriesMonthly'][$createdMonth] += 1;
        }

        // Process Financial & Tour Metrics by 'tour_start_date'
        if (!empty($row['tour_start_date']) && $row['tour_start_date'] !== '0000-00-00') {
            if ($tourCharge == 0) {
                continue;
            }

            $amount    = $tourCharge - $vehicleCost;
            $timestamp = strtotime($row['tour_start_date']);
            $year      = (int)date('Y', $timestamp);
            $month     = (int)date('n', $timestamp);
            
            //echo 'Month : ' . $month . '<br/>ID : ' . $row['order_number'] . '<br/>Amount : ' . $tourCharge . '<br/>Cost : ' . $vehicleCost .'<br/>Profit : ' . $amount . '<br/>######<br/><br/>';
            
            $yearsFound[$year] = true;

            // Structure yearly aggregated container if not created yet
            if (!isset($yearlyData[$year])) {
                $yearlyData[$year] = [
                    'totalRevenue'     => 0,
                    'totalBookings'    => 0,
                    'overallMonthly'   => array_fill(1, 12, 0),
                    'enquiriesMonthly' => array_fill(1, 12, 0),
                    'countryTotals'    => [],
                    'countryMonthly'   => []
                ];
            }

            // Increment Year Totals
            $yearlyData[$year]['totalRevenue']  += $amount;
            $yearlyData[$year]['totalBookings'] += 1;
            $yearlyData[$year]['overallMonthly'][$month] += $amount;

            // Aggregate Country Totals
            if (!isset($yearlyData[$year]['countryTotals'][$country])) {
                $yearlyData[$year]['countryTotals'][$country] = ['revenue' => 0, 'count' => 0];
            }
            $yearlyData[$year]['countryTotals'][$country]['revenue'] += $amount;
            $yearlyData[$year]['countryTotals'][$country]['count']   += 1;

            // Aggregate Country Monthly Breakdown
            if (!isset($yearlyData[$year]['countryMonthly'][$country])) {
                $yearlyData[$year]['countryMonthly'][$country] = array_fill(1, 12, 0);
            }
            $yearlyData[$year]['countryMonthly'][$country][$month] += $amount;
        }
    }

} catch (PDOException $e) {
    error_log("Database Error: " . $e->getMessage());
}

// Ensure the current year exists in the list of selectable years
$yearsFound[$currentYear] = true;
$availableYears = array_keys($yearsFound);
rsort($availableYears);

// Ensure every available year has a default structure
foreach ($availableYears as $yr) {
    if (!isset($yearlyData[$yr])) {
        $yearlyData[$yr] = [
            'totalRevenue'     => 0,
            'totalBookings'    => 0,
            'overallMonthly'   => array_fill(1, 12, 0),
            'enquiriesMonthly' => array_fill(1, 12, 0),
            'countryTotals'    => [],
            'countryMonthly'   => []
        ];
    } else {
        // Sort country totals descending by revenue
        uasort($yearlyData[$yr]['countryTotals'], function($a, $b) {
            return $b['revenue'] <=> $a['revenue'];
        });
    }
}

// Convert all yearly dataset logic to JSON for client-side JavaScript rendering
$yearlyDataJson = json_encode($yearlyData);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Ceylon Travel Lanka - Tour Inventory</title>
  
  <!-- Tailwind CSS -->
  <script src="https://cdn.tailwindcss.com"></script>
  <!-- FontAwesome Icons -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <!-- jQuery -->
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <!-- Chart.js for Visualizations -->
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

  <style>
    ::-webkit-scrollbar { width: 6px; height: 6px; }
    ::-webkit-scrollbar-track { background: #f1f5f9; }
    ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 4px; }
    ::-webkit-scrollbar-thumb:hover { background: #94a3b8; }
  </style>
</head>
<body class="bg-slate-100 font-sans text-slate-800 flex h-screen overflow-hidden">

  <!-- MOBILE OVERLAY BACKDROP -->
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
        <!-- Mobile Close Button -->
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

        <a href="<?= BASE_URL ?>admin/dashboard" class="flex items-center gap-3 px-3.5 py-2.5 text-sm font-medium rounded-lg bg-indigo-600 text-white transition">
          <i class="fa-solid fa-chart-line text-lg w-5"></i>
          <span class="sidebar-text">Analytics & Reports</span>
        </a>

        <div class="px-3 py-2 mt-4 text-[11px] font-semibold text-slate-500 uppercase tracking-wider sidebar-text">Accounting</div>

        <a href="<?= BASE_URL ?>admin/cashbook" class="flex items-center gap-3 px-3.5 py-2.5 text-sm font-medium rounded-lg text-slate-400 hover:bg-slate-800 hover:text-white transition">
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

    <!-- Desktop Collapse Button -->
    <div class="p-3 border-t border-slate-800 hidden md:block">
      <button id="toggleSidebarBtn" class="w-full flex items-center justify-center gap-2 py-2 text-xs font-semibold text-slate-400 bg-slate-800 hover:bg-slate-700 hover:text-white rounded-lg transition">
        <i class="fa-solid fa-angles-left text-sm" id="collapseIcon"></i>
        <span class="sidebar-text">Collapse Menu</span>
      </button>
    </div>
  </aside>

  <!-- MAIN CONTENT CONTAINER -->
  <div class="flex-1 flex flex-col h-full overflow-y-auto w-full">

    <header class="bg-white border-b border-slate-200 sticky top-0 z-20 shadow-sm">
      <div class="px-4 sm:px-6 h-16 flex items-center justify-between gap-2">
        <div class="flex items-center gap-3">
          <!-- Mobile Drawer Toggle Button -->
          <button id="mobileSidebarToggle" class="md:hidden p-2 text-slate-600 hover:text-slate-900 rounded-lg focus:bg-slate-100">
            <i class="fa-solid fa-bars text-xl"></i>
          </button>
          <div>
            <h2 class="text-sm sm:text-base font-bold text-slate-800 leading-tight">Business Intelligence & Reports</h2>
            <p class="text-[11px] sm:text-xs text-slate-500 hidden sm:block">Overview of booking metrics, tour revenue, and operational performance</p>
          </div>
        </div>

        <div class="flex items-center gap-2 sm:gap-3">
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
      </div>
    </header>

    <main class="p-4 sm:p-6 space-y-6 max-w-7xl w-full mx-auto">

      <!-- Executive KPI Cards -->
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-5">
        <div class="bg-white p-4 sm:p-5 rounded-xl border border-slate-200 shadow-sm">
          <div class="flex justify-between items-start">
            <div>
              <p class="text-xs font-semibold uppercase text-slate-500 tracking-wider">Total Revenue (<span class="selected-year-label"><?php echo $currentYear; ?></span>)</p>
              <h3 id="kpiTotalRevenue" class="text-xl sm:text-2xl font-black text-slate-900 mt-1">LKR 0.00</h3>
            </div>
            <div class="p-2.5 bg-emerald-50 text-emerald-600 rounded-lg shrink-0"><i class="fa-solid fa-sack-dollar text-lg sm:text-xl"></i></div>
          </div>
          <p class="text-xs text-emerald-600 font-medium mt-3 flex items-center gap-1"><i class="fa-solid fa-arrow-trend-up"></i> Dynamic calculation</p>
        </div>

        <div class="bg-white p-4 sm:p-5 rounded-xl border border-slate-200 shadow-sm">
          <div class="flex justify-between items-start">
            <div>
              <p class="text-xs font-semibold uppercase text-slate-500 tracking-wider">Total Bookings</p>
              <h3 id="kpiTotalBookings" class="text-xl sm:text-2xl font-black text-slate-900 mt-1">0</h3>
            </div>
            <div class="p-2.5 bg-indigo-50 text-indigo-600 rounded-lg shrink-0"><i class="fa-solid fa-plane-departure text-lg sm:text-xl"></i></div>
          </div>
          <p class="text-xs text-slate-500 font-medium mt-3">Recorded tours for <span class="selected-year-label"><?php echo $currentYear; ?></span></p>
        </div>

        <div class="bg-white p-4 sm:p-5 rounded-xl border border-slate-200 shadow-sm">
          <div class="flex justify-between items-start">
            <div>
              <p class="text-xs font-semibold uppercase text-slate-500 tracking-wider">Top Country Market</p>
              <h3 id="kpiTopCountry" class="text-xl sm:text-2xl font-black text-slate-900 mt-1">N/A</h3>
            </div>
            <div class="p-2.5 bg-sky-50 text-sky-600 rounded-lg shrink-0"><i class="fa-solid fa-earth-americas text-lg sm:text-xl"></i></div>
          </div>
          <p class="text-xs text-sky-600 font-medium mt-3">Highest overall revenue source</p>
        </div>

        <div class="bg-white p-4 sm:p-5 rounded-xl border border-slate-200 shadow-sm">
          <div class="flex justify-between items-start">
            <div>
              <p class="text-xs font-semibold uppercase text-slate-500 tracking-wider">Avg. Booking Value</p>
              <h3 id="kpiAvgBooking" class="text-xl sm:text-2xl font-black text-slate-900 mt-1">LKR 0.00</h3>
            </div>
            <div class="p-2.5 bg-purple-50 text-purple-600 rounded-lg shrink-0"><i class="fa-solid fa-chart-pie text-lg sm:text-xl"></i></div>
          </div>
          <p class="text-xs text-slate-500 font-medium mt-3">Per tour average</p>
        </div>
      </div>

      <!-- Charts Section -->
      <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 sm:gap-6">
        
        <!-- Monthly Growth Chart (Overall vs. Country Switcher) -->
        <div class="bg-white p-4 sm:p-5 rounded-xl border border-slate-200 shadow-sm">
          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-4">
            <h3 class="text-xs sm:text-sm font-bold text-slate-800 flex items-center gap-2">
              <i class="fa-solid fa-chart-area text-indigo-600"></i> Monthly Business Growth
            </h3>
            <div class="flex items-center gap-2">
              <select id="growthViewSelect" class="text-xs border border-slate-300 rounded-lg px-2.5 py-1 bg-white font-medium text-slate-700 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                <option value="overall">Overall Revenue</option>
                <optgroup id="growthViewCountryOptions" label="By Country"></optgroup>
              </select>

              <!-- Year Filter Select Dropdown -->
              <select id="yearSelect" class="text-xs border border-slate-300 rounded-lg px-2.5 py-1 bg-slate-100 font-semibold text-slate-700 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                <?php foreach ($availableYears as $yr): ?>
                  <option value="<?php echo $yr; ?>" <?php echo ($yr === $currentYear) ? 'selected' : ''; ?>>
                    <?php echo $yr; ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="h-56 sm:h-64">
            <canvas id="monthlyChart"></canvas>
          </div>
        </div>

        <!-- Monthly Enquiries Count Chart -->
        <div class="bg-white p-4 sm:p-5 rounded-xl border border-slate-200 shadow-sm">
          <div class="flex justify-between items-center mb-4">
            <h3 class="text-xs sm:text-sm font-bold text-slate-800 flex items-center gap-2">
              <i class="fa-solid fa-envelope-open-text text-amber-600"></i> Monthly Enquiries Trend
            </h3>
            <span class="text-[11px] sm:text-xs bg-slate-100 text-slate-600 font-medium px-2 py-0.5 sm:px-2.5 sm:py-1 rounded-md">By Created Date</span>
          </div>
          <div class="h-56 sm:h-64">
            <canvas id="enquiriesChart"></canvas>
          </div>
        </div>

        <!-- Revenue by Country Source Bar Chart -->
        <div class="bg-white p-4 sm:p-5 rounded-xl border border-slate-200 shadow-sm lg:col-span-2">
          <div class="flex justify-between items-center mb-4">
            <h3 class="text-xs sm:text-sm font-bold text-slate-800 flex items-center gap-2">
              <i class="fa-solid fa-flag text-indigo-600"></i> Revenue by Country Source
            </h3>
            <span class="text-[11px] sm:text-xs bg-slate-100 text-slate-600 font-medium px-2 py-0.5 sm:px-2.5 sm:py-1 rounded-md">Mobile Dial Code</span>
          </div>
          <div class="h-56 sm:h-64">
            <canvas id="countryChart"></canvas>
          </div>
        </div>

      </div>

      <!-- Country Breakdown Table -->
      <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-4 border-b border-slate-200 flex justify-between items-center bg-slate-50">
          <h3 class="text-xs sm:text-sm font-bold text-slate-800 flex items-center gap-2">
            <i class="fa-solid fa-globe text-indigo-600"></i> Country Market Share Breakdown
          </h3>
          <span class="text-[11px] text-slate-500 hidden sm:inline">Auto-derived from guest contact details</span>
        </div>

        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs sm:text-sm text-slate-600 min-w-[500px]">
            <thead class="bg-slate-100 text-[11px] sm:text-xs font-semibold uppercase text-slate-500 border-b border-slate-200">
              <tr>
                <th class="px-4 sm:px-6 py-3">Country</th>
                <th class="px-4 sm:px-6 py-3">Bookings</th>
                <th class="px-4 sm:px-6 py-3">Revenue (LKR)</th>
                <th class="px-4 sm:px-6 py-3">Revenue Share</th>
              </tr>
            </thead>
            <tbody id="countryTableBody" class="divide-y divide-slate-200"></tbody>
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

      // Mobile Drawer Toggle Handler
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

      // Desktop Collapse Handler
      $('#toggleSidebarBtn').on('click', function() {
        const sidebar = $('#sidebar');
        sidebar.toggleClass('w-64 w-20');
        $('.sidebar-text').toggleClass('hidden');
        $('#collapseIcon').toggleClass('fa-angles-left fa-angles-right');
      });

      // Datasets payload dynamically grouped by Year
      const yearlyData = <?php echo $yearlyDataJson; ?>;
      const months     = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];

      // Initialize Monthly Revenue Chart
      const ctxMonthly = document.getElementById('monthlyChart').getContext('2d');
      const monthlyChart = new Chart(ctxMonthly, {
        type: 'line',
        data: {
          labels: months,
          datasets: [{
            label: 'Revenue (LKR)',
            data: [],
            borderColor: '#4f46e5',
            backgroundColor: 'rgba(79, 70, 229, 0.1)',
            fill: true,
            tension: 0.3,
            borderWidth: 2,
            pointBackgroundColor: '#4f46e5'
          }]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          plugins: { legend: { display: false } },
          scales: {
            y: { beginAtZero: true, grid: { color: '#f1f5f9' } },
            x: { grid: { display: false } }
          }
        }
      });

      // Initialize Monthly Enquiries Count Chart
      const ctxEnquiries = document.getElementById('enquiriesChart').getContext('2d');
      const enquiriesChart = new Chart(ctxEnquiries, {
        type: 'bar',
        data: {
          labels: months,
          datasets: [{
            label: 'Enquiries Count',
            data: [],
            backgroundColor: '#f59e0b',
            hoverBackgroundColor: '#d97706',
            borderRadius: 6
          }]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          plugins: { legend: { display: false } },
          scales: {
            y: { beginAtZero: true, ticks: { stepSize: 1 }, grid: { color: '#f1f5f9' } },
            x: { grid: { display: false } }
          }
        }
      });

      // Initialize Country Chart
      const ctxCountry = document.getElementById('countryChart').getContext('2d');
      const countryChart = new Chart(ctxCountry, {
        type: 'bar',
        data: {
          labels: [],
          datasets: [{
            label: 'Revenue by Country',
            data: [],
            backgroundColor: '#0284c7',
            borderRadius: 6
          }]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          plugins: { legend: { display: false } },
          scales: {
            y: { beginAtZero: true, grid: { color: '#f1f5f9' } },
            x: { grid: { display: false } }
          }
        }
      });

      // Master function to render full analytics dynamically without changing URL
      function renderDashboard(year) {
        const data = yearlyData[year] || {
          totalRevenue: 0,
          totalBookings: 0,
          overallMonthly: Array(12).fill(0),
          enquiriesMonthly: Array(12).fill(0),
          countryTotals: {},
          countryMonthly: {}
        };

        // Update Dynamic UI Labels
        $('.selected-year-label').text(year);

        // 1. KPI Cards
        const totalRev = data.totalRevenue;
        const totalBks = data.totalBookings;
        const avgBkg  = totalBks > 0 ? (totalRev / totalBks) : 0;
        const topCtry = Object.keys(data.countryTotals).length > 0 ? Object.keys(data.countryTotals)[0] : 'N/A';

        $('#kpiTotalRevenue').text('LKR ' + totalRev.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
        $('#kpiTotalBookings').text(totalBks);
        $('#kpiTopCountry').text(topCtry);
        $('#kpiAvgBooking').text('LKR ' + avgBkg.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));

        // 2. Growth View Select Options (Country Dropdown)
        const $countryOptGroup = $('#growthViewCountryOptions');
        $countryOptGroup.empty();
        
        const countries = Object.keys(data.countryMonthly);
        countries.forEach(country => {
          $countryOptGroup.append(`<option value="${country}">${country}</option>`);
        });

        // Reset Growth Select view to "overall"
        $('#growthViewSelect').val('overall');

        // 3. Update Monthly Revenue Chart
        const overallValues = Object.values(data.overallMonthly);
        monthlyChart.data.datasets[0].data = overallValues;
        monthlyChart.data.datasets[0].borderColor = '#4f46e5';
        monthlyChart.data.datasets[0].backgroundColor = 'rgba(79, 70, 229, 0.1)';
        monthlyChart.update();

        // 4. Update Enquiries Count Chart
        const enquiryValues = Object.values(data.enquiriesMonthly);
        enquiriesChart.data.datasets[0].data = enquiryValues;
        enquiriesChart.update();

        // 5. Aggregate Top 4 Countries + Group Others
        const rawCountryKeys = Object.keys(data.countryTotals);
        let groupedCountryTotals = {};

        if (rawCountryKeys.length <= 4) {
          groupedCountryTotals = { ...data.countryTotals };
        } else {
          const top4Keys = rawCountryKeys.slice(0, 4);
          const remainingKeys = rawCountryKeys.slice(4);

          top4Keys.forEach(k => {
            groupedCountryTotals[k] = { ...data.countryTotals[k] };
          });

          let othersRevenue = 0;
          let othersCount = 0;
          remainingKeys.forEach(k => {
            othersRevenue += data.countryTotals[k].revenue;
            othersCount += data.countryTotals[k].count;
          });

          groupedCountryTotals['Others'] = {
            revenue: othersRevenue,
            count: othersCount
          };
        }

        // 6. Update Country Chart
        const chartLabels = Object.keys(groupedCountryTotals);
        const chartData = chartLabels.map(c => groupedCountryTotals[c].revenue);

        countryChart.data.labels = chartLabels;
        countryChart.data.datasets[0].data = chartData;
        countryChart.update();

        // 7. Update Breakdown Table
        const $tableBody =$('#countryTableBody');
        $tableBody.empty();

        if (chartLabels.length > 0) {
          chartLabels.forEach(country => {
            const cData = groupedCountryTotals[country];
            const pct = totalRev > 0 ? ((cData.revenue / totalRev) * 100).toFixed(1) : 0;
            const revFormatted = cData.revenue.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

            $tableBody.append(`
              <tr class="hover:bg-slate-50 transition">
                <td class="px-4 sm:px-6 py-3.5 font-semibold text-slate-800 flex items-center gap-2 whitespace-nowrap">
                  <i class="fa-solid fa-location-dot text-indigo-500"></i> ${country}
                </td>
                <td class="px-4 sm:px-6 py-3.5 whitespace-nowrap">${cData.count} Tours</td>
                <td class="px-4 sm:px-6 py-3.5 font-bold text-slate-900 whitespace-nowrap">LKR ${revFormatted}</td>
                <td class="px-4 sm:px-6 py-3.5 whitespace-nowrap">
                  <div class="flex items-center gap-3">
                    <div class="w-20 sm:w-32 bg-slate-100 rounded-full h-2 overflow-hidden">
                      <div class="bg-indigo-600 h-2 rounded-full" style="width: ${pct}%"></div>
                    </div>
                    <span class="text-xs font-semibold text-slate-600">${pct}%</span>
                  </div>
                </td>
              </tr>
            `);
          });
        } else {
          $tableBody.append(`
            <tr>
              <td colspan="4" class="px-6 py-4 text-center text-slate-400">No booking records found for ${year}.</td>
            </tr>
          `);
        }
      }

      // Handle Year Selection Event
      $('#yearSelect').on('change', function() {
        const selectedYear = parseInt($(this).val());
        renderDashboard(selectedYear);
      });

      // Handle View Switcher Event (Overall vs Country-Wise for Selected Year)
      $('#growthViewSelect').on('change', function() {
        const selectedYear = parseInt($('#yearSelect').val());
        const selectedView = $(this).val();
        const yearObj = yearlyData[selectedYear];

        if (!yearObj) return;

        if (selectedView === 'overall') {
          monthlyChart.data.datasets[0].data = Object.values(yearObj.overallMonthly);
          monthlyChart.data.datasets[0].borderColor = '#4f46e5';
          monthlyChart.data.datasets[0].backgroundColor = 'rgba(79, 70, 229, 0.1)';
        } else if (yearObj.countryMonthly[selectedView]) {
          monthlyChart.data.datasets[0].data = Object.values(yearObj.countryMonthly[selectedView]);
          monthlyChart.data.datasets[0].borderColor = '#0284c7';
          monthlyChart.data.datasets[0].backgroundColor = 'rgba(2, 132, 199, 0.1)';
        }

        monthlyChart.update();
      });

      // Initial page setup rendering default current year
      renderDashboard(<?php echo $currentYear; ?>);

    });
  </script>
</body>
</html>