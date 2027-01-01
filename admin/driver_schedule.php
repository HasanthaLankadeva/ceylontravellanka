<?php
require_once 'auth.php';
requireLogin();
require_once 'db.php'; // Expects $pdo instance of PDO
require_once __DIR__ . '/../config/config.php';

date_default_timezone_set('Asia/Colombo');

$successMsg = '';
$errorMsg   = '';

// --- FILTERS ---
$selectedMonth = trim($_GET['month'] ?? date('Y-m'));
if (!preg_match('/^\d{4}-\d{2}$/', $selectedMonth)) {
    $selectedMonth = date('Y-m');
}
$selectedDriverId = (int)($_GET['driver_id'] ?? 0);

$monthStart  = $selectedMonth . '-01';
$daysInMonth = (int)date('t', strtotime($monthStart));
$monthEnd    = $selectedMonth . '-' . str_pad($daysInMonth, 2, '0', STR_PAD_LEFT);
$today       = date('Y-m-d');

$prevMonth = date('Y-m', strtotime($monthStart . ' -1 month'));
$nextMonth = date('Y-m', strtotime($monthStart . ' +1 month'));

// --- HANDLE SAVE / DELETE ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    try {
        if ($_POST['action'] === 'save_schedule') {
            $id         = (int)($_POST['schedule_id'] ?? 0);
            $driverId   = $selectedDriverId > 0 ? $selectedDriverId : (int)($_POST['driver_id'] ?? 0);
            $vehicleId  = !empty($_POST['vehicle_id']) ? (int)$_POST['vehicle_id'] : null;
            $bookingRef = trim($_POST['booking_ref'] ?? '');
            $clientName = trim($_POST['client_name'] ?? '');
            $startDate  = trim($_POST['start_date'] ?? '');
            $endDate    = trim($_POST['end_date'] ?? '');
            $status     = strtolower(trim($_POST['status'] ?? 'confirmed'));
            $notes      = trim($_POST['notes'] ?? '');

            $validStatuses = ['confirmed', 'pending', 'completed', 'cancelled'];
            if (!in_array($status, $validStatuses, true)) {
                $status = 'confirmed';
            }

            if ($driverId <= 0 || $bookingRef === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDate)) {
                $errorMsg = 'Please select a driver and an upcoming booking from the dropdown.';
            } elseif ($endDate < $startDate) {
                $errorMsg = 'End date cannot be earlier than start date.';
            } else {
                if ($id > 0) {
                    $stmt = $pdo->prepare("
                        UPDATE driver_schedules
                        SET driver_id = ?, vehicle_id = ?, booking_ref = ?, client_name = ?,
                            start_date = ?, end_date = ?, status = ?, notes = ?
                        WHERE id = ?
                    ");
                    $stmt->execute([$driverId, $vehicleId, $bookingRef, $clientName ?: $bookingRef, $startDate, $endDate, $status, $notes ?: null, $id]);
                    if (function_exists('logActivity')) {
                        logActivity($pdo, 'update_driver_schedule', 'driver_schedule', "Updated schedule #{$id} for {$bookingRef}");
                    }
                    $successMsg = 'Schedule updated successfully.';
                } else {
                    $stmt = $pdo->prepare("
                        INSERT INTO driver_schedules (driver_id, vehicle_id, booking_ref, client_name, start_date, end_date, status, notes)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                    ");
                    $stmt->execute([$driverId, $vehicleId, $bookingRef, $clientName ?: $bookingRef, $startDate, $endDate, $status, $notes ?: null]);
                    if (function_exists('logActivity')) {
                        logActivity($pdo, 'create_driver_schedule', 'driver_schedule', "Added schedule for {$bookingRef}");
                    }
                    $successMsg = 'Driver schedule added successfully.';
                }
            }
        } elseif ($_POST['action'] === 'delete_schedule') {
            $id = (int)($_POST['schedule_id'] ?? 0);
            if ($id > 0) {
                $pdo->prepare("DELETE FROM driver_schedules WHERE id = ?")->execute([$id]);
                if (function_exists('logActivity')) {
                    logActivity($pdo, 'delete_driver_schedule', 'driver_schedule', "Deleted schedule #{$id}");
                }
                $successMsg = 'Schedule deleted successfully.';
            }
        }
    } catch (PDOException $e) {
        error_log('Driver Schedule Error: ' . $e->getMessage());
        $errorMsg = 'Database error: ' . $e->getMessage();
    }
}

// --- FETCH DRIVERS & VEHICLES ---
$drivers  = $pdo->query("SELECT id, name, mobile, vehicle_model FROM drivers ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);
$vehicles = $pdo->query("SELECT id, name FROM vehicles ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);

$selectedDriverObj = null;
if ($selectedDriverId > 0) {
    foreach ($drivers as $d) {
        if ((int)$d['id'] === $selectedDriverId) {
            $selectedDriverObj = $d;
            break;
        }
    }
}

// Map vehicle names lowercase -> id for auto-select
$vehicleNameMap = [];
foreach ($vehicles as $v) {
    $vehicleNameMap[strtolower(trim($v['name']))] = (int)$v['id'];
}

// --- FETCH UPCOMING BOOKINGS FROM `bookings` TABLE ---
$upcomingBookings = [];
try {
    $bkStmt = $pdo->prepare("
        SELECT
            id,
            order_number,
            guest_name,
            guest_mobile,
            guest_email,
            tour_start_date,
            tour_end_date,
            tour_days,
            vehicle_model,
            tour_title,
            status
        FROM bookings
        WHERE tour_end_date >= ?
          AND LOWER(COALESCE(status, '')) != 'cancelled'
        ORDER BY tour_start_date ASC, id DESC
    ");
    $bkStmt->execute([$today]);
    foreach ($bkStmt->fetchAll(PDO::FETCH_ASSOC) as $b) {
        $vModel = trim($b['vehicle_model'] ?? '');
        $vKey   = strtolower($vModel);

        // Compute days fallback if tour_days is 0/null
        $days = (int)($b['tour_days'] ?? 0);
        if ($days <= 0 && !empty($b['tour_start_date']) && !empty($b['tour_end_date'])) {
            $d1 = new DateTime($b['tour_start_date']);
            $d2 = new DateTime($b['tour_end_date']);
            $days = $d1->diff($d2)->days + 1;
        }

        $rawStatus = strtolower(trim($b['status'] ?? 'pending'));
        $normalizedStatus = in_array($rawStatus, ['confirmed', 'pending', 'completed', 'cancelled'], true)
            ? $rawStatus
            : 'confirmed';

        $upcomingBookings[] = [
            'id'           => (int)$b['id'],
            'order_number' => $b['order_number'] ?: ('BK-' . $b['id']),
            'guest_name'   => $b['guest_name'] ?? '',
            'guest_mobile' => $b['guest_mobile'] ?? '',
            'guest_email'  => $b['guest_email'] ?? '',
            'start_date'   => $b['tour_start_date'] ?? '',
            'end_date'     => $b['tour_end_date'] ?? '',
            'tour_days'    => $days,
            'vehicle_id'   => $vehicleNameMap[$vKey] ?? 0,
            'vehicle_name' => $vModel ?: 'N/A',
            'tour_title'   => $b['tour_title'] ?? '',
            'status'       => $normalizedStatus,
            'status_label' => $b['status'] ?: 'Pending',
        ];
    }
} catch (PDOException $e) {
    error_log('Upcoming Bookings Fetch Error: ' . $e->getMessage());
}

// --- FETCH SCHEDULES OVERLAPPING THIS MONTH ---
$where  = ["ds.start_date <= ?", "ds.end_date >= ?"];
$params = [$monthEnd, $monthStart];

if ($selectedDriverId > 0) {
    $where[]  = "ds.driver_id = ?";
    $params[] = $selectedDriverId;
}

$sql = "
    SELECT ds.*, d.name AS driver_name, v.name AS vehicle_name
    FROM driver_schedules ds
    INNER JOIN drivers d ON d.id = ds.driver_id
    LEFT JOIN vehicles v ON v.id = ds.vehicle_id
    WHERE " . implode(' AND ', $where) . "
    ORDER BY ds.start_date ASC, d.name ASC
";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$schedules = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Map each date in the month to its active schedules
$eventsByDate = [];
for ($day = 1; $day <= $daysInMonth; $day++) {
    $dStr = $selectedMonth . '-' . str_pad($day, 2, '0', STR_PAD_LEFT);
    $eventsByDate[$dStr] = [];
}

foreach ($schedules as $s) {
    $start = max($s['start_date'], $monthStart);
    $end   = min($s['end_date'], $monthEnd);
    $curr  = strtotime($start);
    $last  = strtotime($end);
    while ($curr <= $last) {
        $dStr = date('Y-m-d', $curr);
        if (isset($eventsByDate[$dStr])) {
            $eventsByDate[$dStr][] = $s;
        }
        $curr = strtotime('+1 day', $curr);
    }
}

$firstDayOfWeek = (int)date('N', strtotime($monthStart));
$leadingBlanks  = $firstDayOfWeek - 1;

function schedUrl(string $month, int $driverId): string {
    $q = ['month' => $month];
    if ($driverId > 0) {
        $q['driver_id'] = $driverId;
    }
    return 'driver_schedule.php?' . http_build_query($q);
}

$statusClasses = [
    'confirmed' => 'bg-emerald-100 text-emerald-800 border-emerald-200 hover:bg-emerald-200',
    'pending'   => 'bg-amber-100 text-amber-800 border-amber-200 hover:bg-amber-200',
    'completed' => 'bg-slate-200 text-slate-700 border-slate-300 hover:bg-slate-300',
    'cancelled' => 'bg-rose-100 text-rose-700 border-rose-200 line-through opacity-75 hover:bg-rose-200',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Driver Schedule Calendar - Ceylon Travel Lanka</title>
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
    $activePage = 'driver_schedule';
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
            <h2 class="text-sm sm:text-base font-bold text-slate-800 leading-tight truncate">
              Driver Schedule Calendar<?= $selectedDriverObj ? ' — ' . htmlspecialchars($selectedDriverObj['name']) : '' ?>
            </h2>
            <p class="text-[11px] sm:text-xs text-slate-500 hidden sm:block">View and manage driver assignments across the month</p>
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

      <!-- Controls Bar -->
      <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm flex flex-wrap items-center justify-between gap-4">
        <div class="flex flex-wrap items-center gap-3">
          <div class="flex items-center gap-1.5">
            <a href="<?= schedUrl($prevMonth, $selectedDriverId) ?>"
               class="px-3 py-2 text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg transition">
              <i class="fa-solid fa-chevron-left"></i>
            </a>
            <form method="GET" action="driver_schedule.php" class="flex items-center gap-2">
              <input type="hidden" name="driver_id" value="<?= $selectedDriverId ?>">
              <input type="month" name="month" value="<?= htmlspecialchars($selectedMonth) ?>"
                     onchange="this.form.submit()"
                     class="px-3 py-1.5 text-sm font-semibold border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500">
            </form>
            <a href="<?= schedUrl($nextMonth, $selectedDriverId) ?>"
               class="px-3 py-2 text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg transition">
              <i class="fa-solid fa-chevron-right"></i>
            </a>
          </div>

          <form method="GET" action="driver_schedule.php" class="flex items-center gap-2">
            <input type="hidden" name="month" value="<?= htmlspecialchars($selectedMonth) ?>">
            <select name="driver_id" onchange="this.form.submit()"
                    class="px-3 py-2 text-xs sm:text-sm font-medium border border-slate-200 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
              <option value="0">All Drivers</option>
              <?php foreach ($drivers as $d): ?>
                <option value="<?= (int)$d['id'] ?>" <?= $selectedDriverId === (int)$d['id'] ? 'selected' : '' ?>>
                  <?= htmlspecialchars($d['name']) ?><?= !empty($d['vehicle_model']) ? ' (' . htmlspecialchars($d['vehicle_model']) . ')' : '' ?>
                </option>
              <?php endforeach; ?>
            </select>
          </form>

          <?php if ($selectedMonth !== date('Y-m') || $selectedDriverId > 0): ?>
            <a href="driver_schedule.php" class="text-xs font-semibold text-indigo-600 hover:underline">Reset</a>
          <?php endif; ?>
        </div>

        <button type="button" id="btnAddSchedule"
                class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs sm:text-sm font-semibold rounded-lg shadow-sm transition inline-flex items-center gap-2 shrink-0">
          <i class="fa-solid fa-plus"></i>
          <span>Add Schedule</span>
        </button>
      </div>

      <!-- Status Legend (Desktop) -->
      <div class="hidden md:flex flex-wrap items-center gap-3 text-[11px] font-semibold text-slate-600">
        <span class="inline-flex items-center gap-1.5"><span class="w-3 h-3 rounded bg-emerald-200 border border-emerald-300"></span> Confirmed</span>
        <span class="inline-flex items-center gap-1.5"><span class="w-3 h-3 rounded bg-amber-200 border border-amber-300"></span> Pending</span>
        <span class="inline-flex items-center gap-1.5"><span class="w-3 h-3 rounded bg-slate-300 border border-slate-400"></span> Completed</span>
        <span class="inline-flex items-center gap-1.5"><span class="w-3 h-3 rounded bg-rose-200 border border-rose-300"></span> Cancelled</span>
      </div>

      <!-- Compact Badge Legend (Mobile) -->
      <div class="md:hidden flex flex-wrap items-center gap-2 text-[10px] font-semibold text-slate-600">
        <span class="px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700 border border-indigo-500">Start</span> Start Day
        <span class="px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800 border border-emerald-500">MD</span> Multi-Day
        <span class="px-1.5 py-0.5 rounded bg-rose-50 text-rose-700 border border-rose-500">End</span> End Day
        <span class="px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800 border border-emerald-200">SD</span> Single Day
        <span class="px-1.5 py-0.5 rounded bg-amber-300 text-amber-950 border border-amber-400">Tra</span> Pending
      </div>

      <!-- Calendar Grid -->
      <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="md:overflow-x-auto">
          <div class="w-full md:min-w-[840px]">
            <!-- Weekday Headers -->
            <div class="grid grid-cols-7 bg-slate-50 border-b border-slate-200 text-[10px] sm:text-[11px] font-bold uppercase text-slate-500 text-center">
              <div class="py-2 sm:py-2.5 border-r border-slate-100">Mon</div>
              <div class="py-2 sm:py-2.5 border-r border-slate-100">Tue</div>
              <div class="py-2 sm:py-2.5 border-r border-slate-100">Wed</div>
              <div class="py-2 sm:py-2.5 border-r border-slate-100">Thu</div>
              <div class="py-2 sm:py-2.5 border-r border-slate-100">Fri</div>
              <div class="py-2 sm:py-2.5 border-r border-slate-100 text-indigo-600">Sat</div>
              <div class="py-2 sm:py-2.5 text-rose-600">Sun</div>
            </div>

            <!-- Days Grid -->
            <div class="grid grid-cols-7">
              <?php for ($b = 0; $b < $leadingBlanks; $b++): ?>
                <div class="min-h-[82px] md:min-h-[115px] bg-slate-50/50 border-b border-r border-slate-100"></div>
              <?php endfor; ?>

              <?php for ($day = 1; $day <= $daysInMonth; $day++): ?>
                <?php
                  $dateStr   = $selectedMonth . '-' . str_pad($day, 2, '0', STR_PAD_LEFT);
                  $isToday   = ($dateStr === $today);
                  $dayEvents = $eventsByDate[$dateStr] ?? [];
                ?>
                <div class="min-h-[82px] md:min-h-[115px] p-1 md:p-1.5 border-b border-r border-slate-100 flex flex-col gap-1 transition <?= $isToday ? 'bg-indigo-50/40' : 'bg-white hover:bg-slate-50/50' ?>">
                  <!-- Day Number -->
                  <div class="flex items-center justify-end md:justify-between px-0.5 md:px-1">
                    <span class="text-[11px] md:text-xs font-bold <?= $isToday ? 'w-5 h-5 md:w-6 md:h-6 rounded-full bg-indigo-600 text-white flex items-center justify-center' : 'text-slate-700' ?>">
                      <?= $day ?>
                    </span>
                    <button type="button"
                            class="hidden md:inline-block btn-quick-add text-[10px] text-slate-300 hover:text-indigo-600 transition"
                            data-date="<?= $dateStr ?>"
                            title="Add schedule on <?= $dateStr ?>">
                      <i class="fa-solid fa-plus"></i>
                    </button>
                  </div>

                  <!-- Events -->
                  <div class="space-y-1 flex-1">
                    <?php foreach ($dayEvents as $ev): ?>
                      <?php
                        $cls = $statusClasses[$ev['status']] ?? $statusClasses['confirmed'];

                        // Compact badge label & style for mobile
                        $isSingleDay = ($ev['start_date'] === $ev['end_date']);
                        $isStartDay  = ($dateStr === $ev['start_date']);
                        $isEndDay    = ($dateStr === $ev['end_date']);

                        if ($ev['status'] === 'pending') {
                            $mLabel = 'Tra';
                            $mClass = 'bg-amber-300/90 text-amber-950 border-amber-400';
                        } elseif ($isSingleDay) {
                            $mLabel = 'SD';
                            $mClass = 'bg-emerald-100 text-emerald-800 border-emerald-200';
                        } elseif ($isStartDay) {
                            $mLabel = 'Start';
                            $mClass = 'bg-indigo-50 text-indigo-700 border-indigo-500';
                        } elseif ($isEndDay) {
                            $mLabel = 'End';
                            $mClass = 'bg-rose-50 text-rose-700 border-rose-500';
                        } else {
                            $mLabel = 'MD';
                            $mClass = 'bg-emerald-100 text-emerald-800 border-emerald-500';
                        }
                      ?>
                      <button type="button"
                              class="btn-edit-schedule w-full text-left transition rounded border <?= $cls ?> md:px-1.5 md:py-1 md:text-[10px] md:leading-tight max-md:px-1 max-md:py-0.5 max-md:text-[10px] max-md:font-bold max-md:text-center max-md:<?= $mClass ?>"
                              data-id="<?= (int)$ev['id'] ?>"
                              data-driver="<?= (int)$ev['driver_id'] ?>"
                              data-vehicle="<?= (int)($ev['vehicle_id'] ?? 0) ?>"
                              data-vehicle-name="<?= htmlspecialchars($ev['vehicle_name'] ?? 'N/A', ENT_QUOTES) ?>"
                              data-ref="<?= htmlspecialchars($ev['booking_ref'] ?? '', ENT_QUOTES) ?>"
                              data-client="<?= htmlspecialchars($ev['client_name'], ENT_QUOTES) ?>"
                              data-start="<?= htmlspecialchars($ev['start_date']) ?>"
                              data-end="<?= htmlspecialchars($ev['end_date']) ?>"
                              data-status="<?= htmlspecialchars($ev['status']) ?>"
                              data-notes="<?= htmlspecialchars($ev['notes'] ?? '', ENT_QUOTES) ?>">
                        <!-- Mobile Compact Badge -->
                        <span class="md:hidden block truncate"><?= $mLabel ?></span>

                        <!-- Desktop Full Pill -->
                        <div class="hidden md:block">
                          <div class="font-bold truncate">
                            <?php if (!$isSingleDay && $isStartDay): ?>
                              <span class="inline-block mr-1 px-1 rounded bg-indigo-600 text-white text-[9px] font-bold uppercase">Start</span>
                            <?php elseif (!$isSingleDay && $isEndDay): ?>
                              <span class="inline-block mr-1 px-1 rounded bg-rose-600 text-white text-[9px] font-bold uppercase">End</span>
                            <?php endif; ?>
                            <?= $selectedDriverId === 0 ? htmlspecialchars($ev['driver_name']) . ': ' : '' ?><?= htmlspecialchars($ev['client_name']) ?>
                          </div>
                          <?php if (!empty($ev['vehicle_name'])): ?>
                            <div class="opacity-75 truncate"><?= htmlspecialchars($ev['vehicle_name']) ?></div>
                          <?php endif; ?>
                        </div>
                      </button>
                    <?php endforeach; ?>
                  </div>
                </div>
              <?php endfor; ?>

              <?php
                $totalCells = $leadingBlanks + $daysInMonth;
                $trailing   = (7 - ($totalCells % 7)) % 7;
                for ($t = 0; $t < $trailing; $t++):
              ?>
                <div class="min-h-[82px] md:min-h-[115px] bg-slate-50/50 border-b border-r border-slate-100"></div>
              <?php endfor; ?>
            </div>
          </div>
        </div>
      </div>

    </main>

    <?php include __DIR__ . '/includes/reminder_model.php'; ?>
  </div>

  <!-- MODAL: ADD / EDIT SCHEDULE -->
  <div id="scheduleModal" class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm hidden flex items-center justify-center p-4 z-50">
    <div class="bg-white rounded-2xl shadow-xl max-w-md w-full overflow-visible">
      <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between rounded-t-2xl">
        <h3 id="scheduleModalTitle" class="text-sm font-bold text-slate-800">Add Driver Schedule</h3>
        <button type="button" class="close-schedule-modal text-slate-400 hover:text-slate-700 text-xl font-bold">&times;</button>
      </div>

      <form method="POST" action="<?= htmlspecialchars($_SERVER['REQUEST_URI']) ?>" id="scheduleForm" class="p-6 space-y-4 text-xs">
        <input type="hidden" name="action" value="save_schedule">
        <input type="hidden" name="schedule_id" id="smId" value="0">

        <!-- Hidden auto-filled fields saved to driver_schedules -->
        <input type="hidden" name="vehicle_id" id="smVehicleId" value="">
        <input type="hidden" name="status" id="smStatus" value="confirmed">
        <input type="hidden" name="client_name" id="smClient" value="">
        <input type="hidden" name="start_date" id="smStart" value="">
        <input type="hidden" name="end_date" id="smEnd" value="">

        <!-- DRIVER -->
        <div>
          <label class="block font-semibold text-slate-600 mb-1">Driver *</label>
          <?php if ($selectedDriverObj): ?>
            <input type="hidden" name="driver_id" id="smDriverId" value="<?= (int)$selectedDriverObj['id'] ?>">
            <div class="w-full px-3 py-2 border border-slate-200 bg-slate-100 rounded-lg font-semibold text-slate-700 flex items-center justify-between">
              <span><?= htmlspecialchars($selectedDriverObj['name']) ?></span>
              <span class="text-[10px] font-normal text-slate-500">Locked to selected driver</span>
            </div>
          <?php else: ?>
            <select name="driver_id" id="smDriverId" required class="w-full px-3 py-2 border border-slate-300 rounded-lg bg-white">
              <option value="">-- Select Driver --</option>
              <?php foreach ($drivers as $d): ?>
                <option value="<?= (int)$d['id'] ?>"><?= htmlspecialchars($d['name']) ?></option>
              <?php endforeach; ?>
            </select>
          <?php endif; ?>
        </div>

        <!-- SEARCHABLE UPCOMING BOOKINGS (ORDER NUMBER / NAME / MOBILE / EMAIL) -->
        <div class="relative">
          <label class="block font-semibold text-slate-600 mb-1">Upcoming Booking *</label>
          <div class="relative">
            <input type="text"
                   name="booking_ref"
                   id="smBookingSearch"
                   required
                   autocomplete="off"
                   placeholder="Search order #, name, mobile, or email..."
                   class="w-full px-3 py-2 pr-8 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500">
            <i class="fa-solid fa-magnifying-glass text-slate-400 absolute right-3 top-2.5 text-[11px] pointer-events-none"></i>
          </div>
          <div id="bookingDropdown"
               class="hidden absolute left-0 right-0 mt-1 bg-white border border-slate-200 rounded-xl shadow-lg max-h-60 overflow-y-auto z-50 divide-y divide-slate-100">
          </div>
        </div>

        <!-- READ-ONLY AUTO-FILLED BOOKING SUMMARY -->
        <div class="bg-slate-50 border border-slate-200 rounded-xl p-3.5 space-y-2.5">
          <div class="grid grid-cols-2 gap-3">
            <div>
              <div class="text-[10px] uppercase font-semibold text-slate-400">Vehicle Category</div>
              <div id="dispVehicle" class="font-semibold text-slate-800 mt-0.5">—</div>
            </div>
            <div>
              <div class="text-[10px] uppercase font-semibold text-slate-400">Status</div>
              <div id="dispStatus" class="font-semibold text-slate-800 mt-0.5 capitalize">—</div>
            </div>
          </div>

          <div class="grid grid-cols-3 gap-2 pt-2 border-t border-slate-200/80">
            <div>
              <div class="text-[10px] uppercase font-semibold text-slate-400">Start Date</div>
              <div id="dispStart" class="font-semibold text-slate-800 mt-0.5">—</div>
            </div>
            <div>
              <div class="text-[10px] uppercase font-semibold text-slate-400">End Date</div>
              <div id="dispEnd" class="font-semibold text-slate-800 mt-0.5">—</div>
            </div>
            <div>
              <div class="text-[10px] uppercase font-semibold text-slate-400">Days</div>
              <div id="dispDays" class="font-bold text-indigo-600 mt-0.5">—</div>
            </div>
          </div>
        </div>

        <div>
          <label class="block font-semibold text-slate-600 mb-1">Notes</label>
          <input type="text" name="notes" id="smNotes" placeholder="Pickup time, airport flight, etc."
                 class="w-full px-3 py-2 border border-slate-300 rounded-lg">
        </div>

        <div class="flex items-center justify-between pt-2 border-t border-slate-200">
          <button type="button" id="btnDeleteScheduleTrigger" class="hidden px-3 py-2 font-semibold text-rose-600 hover:bg-rose-50 rounded-lg">
            <i class="fa-solid fa-trash mr-1"></i> Delete
          </button>
          <div class="flex gap-2 ml-auto">
            <button type="button" class="close-schedule-modal px-4 py-2 font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Cancel</button>
            <button type="submit" class="px-4 py-2 font-semibold text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg shadow-sm">Save</button>
          </div>
        </div>
      </form>

      <form id="deleteScheduleForm" method="POST" action="<?= htmlspecialchars($_SERVER['REQUEST_URI']) ?>" class="hidden">
        <input type="hidden" name="action" value="delete_schedule">
        <input type="hidden" name="schedule_id" id="smDeleteId" value="0">
      </form>
    </div>
  </div>

  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <script src="<?= BASE_URL ?>admin/js/globle.js"></script>
  <script>
    $(function () {
      const defaultDriver    = <?= $selectedDriverId ?>;
      const upcomingBookings = <?= json_encode($upcomingBookings) ?>;

      const $searchInput = $('#smBookingSearch');
      const $dropdown    = $('#bookingDropdown');

      function escapeHtml(str) {
        return String(str || '')
          .replace(/&/g, '&amp;')
          .replace(/</g, '&lt;')
          .replace(/>/g, '&gt;')
          .replace(/"/g, '&quot;');
      }

      function calcDays(start, end) {
        if (!start || !end) return '';
        const d1 = new Date(start + 'T00:00:00');
        const d2 = new Date(end + 'T00:00:00');
        const diff = Math.round((d2 - d1) / (1000 * 60 * 60 * 24)) + 1;
        return diff > 0 ? diff + (diff === 1 ? ' day' : ' days') : '';
      }

      function resetSummary() {
        $('#smVehicleId, #smClient, #smStart, #smEnd').val('');
        $('#smStatus').val('confirmed');
        $('#dispVehicle, #dispStatus, #dispStart, #dispEnd, #dispDays').text('—');
      }

      function fillSummary(data) {
        $('#smVehicleId').val(data.vehicle_id > 0 ? data.vehicle_id : '');
        $('#smStatus').val(data.status || 'confirmed');
        $('#smClient').val(data.guest_name || '');
        $('#smStart').val(data.start_date || '');
        $('#smEnd').val(data.end_date || '');

        $('#dispVehicle').text(data.vehicle_name || 'N/A');
        $('#dispStatus').text(data.status_label || data.status || '—');
        $('#dispStart').text(data.start_date || '—');
        $('#dispEnd').text(data.end_date || '—');
        const daysVal = data.tour_days > 0
          ? data.tour_days + (data.tour_days === 1 ? ' day' : ' days')
          : (calcDays(data.start_date, data.end_date) || '—');
        $('#dispDays').text(daysVal);
      }

      function renderBookings(query) {
        const q = (query || '').trim().toLowerCase();
        const matches = upcomingBookings.filter(b => {
          if (!q) return true;
          return (b.order_number || '').toLowerCase().includes(q)
              || (b.guest_name || '').toLowerCase().includes(q)
              || (b.guest_mobile || '').toLowerCase().includes(q)
              || (b.guest_email || '').toLowerCase().includes(q);
        });

        if (matches.length === 0) {
          $dropdown.html('<div class="px-3 py-2.5 text-[11px] text-slate-400">No matching upcoming bookings found</div>').removeClass('hidden');
          return;
        }

        const html = matches.slice(0, 30).map((b) => `
          <button type="button"
                  class="booking-option w-full text-left px-3 py-2 hover:bg-indigo-50 transition flex items-start justify-between gap-2"
                  data-id="${b.id}">
            <div class="min-w-0">
              <div class="font-bold text-indigo-700 truncate">${escapeHtml(b.order_number)} · ${escapeHtml(b.guest_name)}</div>
              <div class="text-[10px] text-slate-500 truncate">
                ${escapeHtml(b.guest_mobile)}${b.guest_email ? ' • ' + escapeHtml(b.guest_email) : ''}
              </div>
            </div>
            <div class="text-[10px] text-slate-400 whitespace-nowrap text-right shrink-0">
              <div class="font-semibold text-slate-600">${escapeHtml(b.tour_days)}d</div>
              <div>${escapeHtml(b.start_date)}</div>
            </div>
          </button>
        `).join('');

        $dropdown.html(html).removeClass('hidden');
      }

      $searchInput.on('focus input', function () {
        renderBookings($(this).val());
      });

      $(document).on('click', '.booking-option', function () {
        const id = parseInt($(this).data('id'), 10);
        const found = upcomingBookings.find(b => b.id === id);
        if (found) {
          $('#smBookingSearch').val(found.order_number);
          fillSummary(found);
        }
        $dropdown.addClass('hidden');
      });

      $(document).on('click', function (e) {
        if (!$(e.target).closest('#smBookingSearch, #bookingDropdown').length) {
          $dropdown.addClass('hidden');
        }
      });

      $('#scheduleForm').on('submit', function (e) {
        if (!$('#smStart').val() || !$('#smEnd').val()) {
          e.preventDefault();
          alert('Please select an upcoming booking from the dropdown list.');
          $searchInput.focus();
        }
      });

      function openAddModal() {
        $('#scheduleModalTitle').text('Add Driver Schedule');
        $('#smId').val(0);
        $('#smDeleteId').val(0);
        if (defaultDriver === 0) {
          $('#smDriverId').val('');
        }
        $('#smBookingSearch, #smNotes').val('');
        resetSummary();
        $dropdown.addClass('hidden');
        $('#btnDeleteScheduleTrigger').addClass('hidden');
        $('#scheduleModal').removeClass('hidden');
      }

      $('#btnAddSchedule, .btn-quick-add').on('click', function () {
        openAddModal();
      });

      $('.btn-edit-schedule').on('click', function () {
        const $b = $(this);
        $('#scheduleModalTitle').text('Edit Driver Schedule');
        $('#smId').val($b.data('id'));
        $('#smDeleteId').val($b.data('id'));
        if (defaultDriver === 0) {
          $('#smDriverId').val($b.data('driver'));
        }
        $('#smBookingSearch').val($b.data('ref'));
        $('#smNotes').val($b.data('notes'));

        fillSummary({
          vehicle_id: parseInt($b.data('vehicle'), 10) || 0,
          vehicle_name: $b.data('vehicle-name') || 'N/A',
          status: $b.data('status'),
          status_label: $b.data('status'),
          guest_name: $b.data('client'),
          start_date: $b.data('start'),
          end_date: $b.data('end'),
          tour_days: 0
        });

        $dropdown.addClass('hidden');
        $('#btnDeleteScheduleTrigger').removeClass('hidden');
        $('#scheduleModal').removeClass('hidden');
      });

      $('#btnDeleteScheduleTrigger').on('click', function () {
        if (confirm('Delete this driver schedule?')) {
          $('#deleteScheduleForm').submit();
        }
      });

      $('.close-schedule-modal').on('click', function () {
        $dropdown.addClass('hidden');
        $('#scheduleModal').addClass('hidden');
      });
    });
  </script>
</body>
</html>