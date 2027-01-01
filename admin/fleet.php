<?php
require_once 'auth.php';
requireLogin();
require_once 'db.php'; // Expects $pdo instance of PDO
require_once __DIR__ . '/../config/config.php';

date_default_timezone_set('Asia/Colombo');

$successMsg = '';
$errorMsg   = '';

// --- HANDLE FORM SUBMISSIONS ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    try {
        // SAVE (ADD / EDIT) VEHICLE
        if ($action === 'save_vehicle') {
            $id            = (int)($_POST['vehicle_id'] ?? 0);
            $name          = trim($_POST['name'] ?? '');
            $dailyRate     = max(0, floatval($_POST['daily_rate'] ?? 0));
            $extraKmRate   = max(0, floatval($_POST['extra_mileage_rate'] ?? 0));
            $bata          = max(0, floatval($_POST['bata'] ?? 0));
            $accommodation = max(0, floatval($_POST['accommodation'] ?? 0));
            $driverIds     = array_filter(array_map('intval', $_POST['driver_ids'] ?? []));

            if ($name === '') {
                $errorMsg = 'Vehicle name is required.';
            } else {
                $pdo->beginTransaction();

                if ($id > 0) {
                    $stmt = $pdo->prepare("
                        UPDATE vehicles
                        SET name = ?, daily_rate = ?, extra_mileage_rate = ?, bata = ?, accommodation = ?
                        WHERE id = ?
                    ");
                    $stmt->execute([$name, $dailyRate, $extraKmRate, $bata, $accommodation, $id]);
                    $vehicleId = $id;
                    $logMsg = "Updated vehicle {$name}";
                    $successMsg = "Vehicle '{$name}' updated successfully.";
                } else {
                    $stmt = $pdo->prepare("
                        INSERT INTO vehicles (name, daily_rate, extra_mileage_rate, bata, accommodation)
                        VALUES (?, ?, ?, ?, ?)
                    ");
                    $stmt->execute([$name, $dailyRate, $extraKmRate, $bata, $accommodation]);
                    $vehicleId = (int)$pdo->lastInsertId();
                    $logMsg = "Added vehicle {$name}";
                    $successMsg = "Vehicle '{$name}' added successfully.";
                }

                // Sync assigned drivers
                $pdo->prepare("DELETE FROM vehicle_drivers WHERE vehicle_id = ?")->execute([$vehicleId]);
                if (!empty($driverIds)) {
                    $ins = $pdo->prepare("INSERT INTO vehicle_drivers (vehicle_id, driver_id) VALUES (?, ?)");
                    foreach (array_unique($driverIds) as $dId) {
                        $ins->execute([$vehicleId, $dId]);
                    }
                }

                $pdo->commit();
                if (function_exists('logActivity')) {
                    logActivity($pdo, 'save_vehicle', 'fleet', $logMsg);
                }
            }
        }

        // DELETE VEHICLE
        elseif ($action === 'delete_vehicle') {
            $id = (int)($_POST['vehicle_id'] ?? 0);
            if ($id > 0) {
                $pdo->prepare("DELETE FROM vehicles WHERE id = ?")->execute([$id]);
                if (function_exists('logActivity')) {
                    logActivity($pdo, 'delete_vehicle', 'fleet', "Deleted vehicle ID #{$id}");
                }
                $successMsg = 'Vehicle deleted successfully.';
            }
        }

        // SAVE (ADD / EDIT) DRIVER
        elseif ($action === 'save_driver') {
            $id           = (int)($_POST['driver_id'] ?? 0);
            $name         = trim($_POST['name'] ?? '');
            $mobile       = trim($_POST['mobile'] ?? '');
            $vehicleModel = trim($_POST['vehicle_model'] ?? '');
            $vehicleIds   = array_filter(array_map('intval', $_POST['vehicle_ids'] ?? []));

            if ($name === '' || $mobile === '') {
                $errorMsg = 'Driver name and mobile number are required.';
            } else {
                $pdo->beginTransaction();

                if ($id > 0) {
                    $stmt = $pdo->prepare("
                        UPDATE drivers
                        SET name = ?, mobile = ?, vehicle_model = ?
                        WHERE id = ?
                    ");
                    $stmt->execute([$name, $mobile, $vehicleModel ?: null, $id]);
                    $driverId = $id;
                    $logMsg = "Updated driver {$name}";
                    $successMsg = "Driver '{$name}' updated successfully.";
                } else {
                    $stmt = $pdo->prepare("
                        INSERT INTO drivers (name, mobile, vehicle_model)
                        VALUES (?, ?, ?)
                    ");
                    $stmt->execute([$name, $mobile, $vehicleModel ?: null]);
                    $driverId = (int)$pdo->lastInsertId();
                    $logMsg = "Added driver {$name}";
                    $successMsg = "Driver '{$name}' added successfully.";
                }

                // Sync assigned vehicles
                $pdo->prepare("DELETE FROM vehicle_drivers WHERE driver_id = ?")->execute([$driverId]);
                if (!empty($vehicleIds)) {
                    $ins = $pdo->prepare("INSERT INTO vehicle_drivers (vehicle_id, driver_id) VALUES (?, ?)");
                    foreach (array_unique($vehicleIds) as $vId) {
                        $ins->execute([$vId, $driverId]);
                    }
                }

                $pdo->commit();
                if (function_exists('logActivity')) {
                    logActivity($pdo, 'save_driver', 'fleet', $logMsg);
                }
            }
        }

        // DELETE DRIVER
        elseif ($action === 'delete_driver') {
            $id = (int)($_POST['driver_id'] ?? 0);
            if ($id > 0) {
                $pdo->prepare("DELETE FROM drivers WHERE id = ?")->execute([$id]);
                if (function_exists('logActivity')) {
                    logActivity($pdo, 'delete_driver', 'fleet', "Deleted driver ID #{$id}");
                }
                $successMsg = 'Driver deleted successfully.';
            }
        }
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Fleet Error: ' . $e->getMessage());
        $errorMsg = 'Database error: ' . $e->getMessage();
    }
}

// --- FETCH VEHICLES, DRIVERS & RELATIONSHIPS ---
$vehicles = $pdo->query("SELECT * FROM vehicles ORDER BY daily_rate ASC, name ASC")->fetchAll(PDO::FETCH_ASSOC);
$drivers  = $pdo->query("SELECT * FROM drivers ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);

$links = $pdo->query("SELECT vehicle_id, driver_id FROM vehicle_drivers")->fetchAll(PDO::FETCH_ASSOC);

$vehicleDriverIds = [];
$driverVehicleIds = [];
foreach ($links as $l) {
    $vId = (int)$l['vehicle_id'];
    $dId = (int)$l['driver_id'];
    $vehicleDriverIds[$vId][] = $dId;
    $driverVehicleIds[$dId][] = $vId;
}

$driverMap = [];
foreach ($drivers as $d) {
    $driverMap[(int)$d['id']] = $d;
}
$vehicleMap = [];
foreach ($vehicles as $v) {
    $vehicleMap[(int)$v['id']] = $v;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Fleet &amp; Drivers - Ceylon Travel Lanka</title>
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
    $activePage = 'fleet';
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
            <h2 class="text-sm sm:text-base font-bold text-slate-800 leading-tight truncate">Fleet &amp; Drivers</h2>
            <p class="text-[11px] sm:text-xs text-slate-500 hidden sm:block">Manage vehicle rates, driver profiles, and assignments</p>
          </div>
        </div>
        <div class="flex items-center gap-2 sm:gap-4 shrink-0">
          <?php include __DIR__ . '/includes/actions_bar.php'; ?>
        </div>
      </div>
    </header>

    <main class="p-4 sm:p-6 space-y-6 max-w-7xl w-full mx-auto">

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

      <!-- Summary Cards -->
      <div class="grid grid-cols-3 gap-3 sm:gap-4">
        <div class="bg-white p-3.5 sm:p-4 rounded-xl border border-slate-200 shadow-sm">
          <p class="text-[10px] sm:text-[11px] font-semibold uppercase text-slate-400">Vehicles</p>
          <p class="text-xl sm:text-2xl font-bold text-slate-900 mt-1"><?= count($vehicles) ?></p>
        </div>
        <div class="bg-white p-3.5 sm:p-4 rounded-xl border border-slate-200 shadow-sm">
          <p class="text-[10px] sm:text-[11px] font-semibold uppercase text-slate-400">Drivers</p>
          <p class="text-xl sm:text-2xl font-bold text-indigo-600 mt-1"><?= count($drivers) ?></p>
        </div>
        <div class="bg-white p-3.5 sm:p-4 rounded-xl border border-slate-200 shadow-sm">
          <p class="text-[10px] sm:text-[11px] font-semibold uppercase text-slate-400">Assigned</p>
          <p class="text-xl sm:text-2xl font-bold text-emerald-600 mt-1"><?= count($links) ?></p>
        </div>
      </div>

      <!-- ===================== VEHICLES SECTION ===================== -->
      <section class="md:bg-white md:rounded-2xl md:border md:border-slate-200 md:shadow-sm overflow-hidden">
        <div class="px-1 md:px-6 py-3 md:py-4 md:bg-slate-50 md:border-b md:border-slate-200 flex items-center justify-between gap-3">
          <div>
            <h3 class="text-sm font-bold text-slate-900">Vehicles</h3>
            <p class="text-[11px] text-slate-500">Daily rate, per km, bata, accommodation &amp; drivers</p>
          </div>
          <button type="button" id="btnAddVehicle"
                  class="px-3.5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-lg shadow-sm transition inline-flex items-center gap-1.5 shrink-0">
            <i class="fa-solid fa-plus"></i>
            <span>Add Vehicle</span>
          </button>
        </div>

        <!-- MOBILE CARDS (No horizontal scroll) -->
        <div class="md:hidden space-y-3 mt-2">
          <?php if (empty($vehicles)): ?>
            <div class="bg-white rounded-2xl border border-slate-200 p-6 text-center text-xs text-slate-400">No vehicles added yet.</div>
          <?php else: ?>
            <?php foreach ($vehicles as $v): ?>
              <?php
                $vId = (int)$v['id'];
                $assignedIds = $vehicleDriverIds[$vId] ?? [];
              ?>
              <div class="bg-white rounded-2xl shadow-sm border border-slate-200 border-l-4 border-l-indigo-500 p-4 space-y-3">
                <div class="flex items-start justify-between gap-2">
                  <div>
                    <h4 class="text-base font-bold text-slate-900"><?= htmlspecialchars($v['name']) ?></h4>
                    <p class="text-[11px] text-slate-500"><?= count($assignedIds) ?> <?= count($assignedIds) === 1 ? 'driver' : 'drivers' ?> assigned</p>
                  </div>
                  <span class="px-2.5 py-1 rounded-full text-[11px] font-semibold bg-indigo-50 text-indigo-700 border border-indigo-100 whitespace-nowrap">
                    LKR <?= number_format((float)$v['extra_mileage_rate'], 0) ?>/km
                  </span>
                </div>

                <!-- 2x2 Info Boxes matching screenshot style -->
                <div class="grid grid-cols-2 gap-2.5">
                  <div class="bg-slate-50 border border-slate-100 rounded-xl p-2.5">
                    <div class="text-[10px] font-semibold text-slate-400 flex items-center gap-1">
                      <i class="fa-solid fa-wallet"></i> Bata
                    </div>
                    <div class="text-xs font-bold text-slate-800 mt-1">LKR <?= number_format((float)$v['bata'], 0) ?></div>
                  </div>
                  <div class="bg-slate-50 border border-slate-100 rounded-xl p-2.5">
                    <div class="text-[10px] font-semibold text-slate-400 flex items-center gap-1">
                      <i class="fa-solid fa-bed"></i> Accommodation
                    </div>
                    <div class="text-xs font-bold text-slate-800 mt-1">LKR <?= number_format((float)$v['accommodation'], 0) ?></div>
                  </div>
                </div>

                <!-- Assigned Drivers -->
                <div>
                  <?php if (empty($assignedIds)): ?>
                    <span class="text-[11px] font-semibold text-amber-600 inline-flex items-center gap-1">
                      <i class="fa-solid fa-triangle-exclamation"></i> No drivers assigned
                    </span>
                  <?php else: ?>
                    <div class="flex flex-wrap gap-1.5">
                      <?php foreach ($assignedIds as $dId): ?>
                        <?php if (isset($driverMap[$dId])): ?>
                          <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-medium bg-indigo-50 text-indigo-700 border border-indigo-100">
                            <?= htmlspecialchars($driverMap[$dId]['name']) ?>
                          </span>
                        <?php endif; ?>
                      <?php endforeach; ?>
                    </div>
                  <?php endif; ?>
                </div>

                <!-- Footer: Daily Rate + Actions -->
                <div class="pt-3 border-t border-slate-100 flex items-center justify-between gap-2">
                  <div>
                    <div class="text-[10px] font-semibold uppercase text-slate-400">Daily Rate</div>
                    <div class="text-sm font-bold text-slate-900">LKR <?= number_format((float)$v['daily_rate'], 0) ?></div>
                  </div>
                  <div class="flex items-center gap-1.5">
                    <button type="button"
                            class="btn-edit-vehicle px-3 py-1.5 text-xs font-semibold text-indigo-600 bg-indigo-50 hover:bg-indigo-100 rounded-lg transition"
                            data-id="<?= $vId ?>"
                            data-name="<?= htmlspecialchars($v['name'], ENT_QUOTES) ?>"
                            data-daily="<?= $v['daily_rate'] ?>"
                            data-km="<?= $v['extra_mileage_rate'] ?>"
                            data-bata="<?= $v['bata'] ?>"
                            data-acc="<?= $v['accommodation'] ?>"
                            data-drivers="<?= htmlspecialchars(json_encode($assignedIds), ENT_QUOTES) ?>">
                      <i class="fa-solid fa-pen-to-square mr-1"></i> Edit
                    </button>
                    <form method="POST" action="fleet.php" class="inline"
                          onsubmit="return confirm('Delete vehicle <?= htmlspecialchars($v['name'], ENT_QUOTES) ?>?');">
                      <input type="hidden" name="action" value="delete_vehicle">
                      <input type="hidden" name="vehicle_id" value="<?= $vId ?>">
                      <button type="submit" class="px-2.5 py-1.5 text-xs font-semibold text-rose-600 bg-rose-50 hover:bg-rose-100 rounded-lg transition">
                        <i class="fa-solid fa-trash"></i>
                      </button>
                    </form>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>

        <!-- DESKTOP TABLE -->
        <div class="hidden md:block overflow-x-auto">
          <table class="w-full text-xs text-left">
            <thead class="bg-slate-50/80 border-b border-slate-200 text-[11px] uppercase text-slate-500 font-semibold">
              <tr>
                <th class="px-5 py-3">Vehicle</th>
                <th class="px-4 py-3 text-right">Daily Rate</th>
                <th class="px-4 py-3 text-right">Per Km Rate</th>
                <th class="px-4 py-3 text-right">Bata</th>
                <th class="px-4 py-3 text-right">Accommodation</th>
                <th class="px-5 py-3">Assigned Drivers</th>
                <th class="px-5 py-3 text-right">Actions</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <?php if (empty($vehicles)): ?>
                <tr><td colspan="7" class="px-6 py-8 text-center text-slate-400">No vehicles added yet.</td></tr>
              <?php else: ?>
                <?php foreach ($vehicles as $v): ?>
                  <?php
                    $vId = (int)$v['id'];
                    $assignedIds = $vehicleDriverIds[$vId] ?? [];
                  ?>
                  <tr class="hover:bg-slate-50/70 transition">
                    <td class="px-5 py-3.5 font-bold text-slate-900 whitespace-nowrap"><?= htmlspecialchars($v['name']) ?></td>
                    <td class="px-4 py-3.5 text-right whitespace-nowrap text-slate-700">LKR <?= number_format((float)$v['daily_rate'], 0) ?></td>
                    <td class="px-4 py-3.5 text-right whitespace-nowrap text-slate-700">LKR <?= number_format((float)$v['extra_mileage_rate'], 0) ?></td>
                    <td class="px-4 py-3.5 text-right whitespace-nowrap text-slate-700">LKR <?= number_format((float)$v['bata'], 0) ?></td>
                    <td class="px-4 py-3.5 text-right whitespace-nowrap text-slate-700">LKR <?= number_format((float)$v['accommodation'], 0) ?></td>
                    <td class="px-5 py-3.5">
                      <?php if (empty($assignedIds)): ?>
                        <span class="text-[11px] text-slate-400 italic">No drivers assigned</span>
                      <?php else: ?>
                        <div class="flex flex-wrap gap-1.5">
                          <?php foreach ($assignedIds as $dId): ?>
                            <?php if (isset($driverMap[$dId])): ?>
                              <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-medium bg-indigo-50 text-indigo-700 border border-indigo-100">
                                <?= htmlspecialchars($driverMap[$dId]['name']) ?>
                              </span>
                            <?php endif; ?>
                          <?php endforeach; ?>
                        </div>
                      <?php endif; ?>
                    </td>
                    <td class="px-5 py-3.5 whitespace-nowrap text-right">
                      <div class="inline-flex items-center gap-1.5">
                        <button type="button"
                                class="btn-edit-vehicle px-2.5 py-1.5 text-[11px] font-semibold text-indigo-600 bg-indigo-50 hover:bg-indigo-100 rounded-lg transition"
                                data-id="<?= $vId ?>"
                                data-name="<?= htmlspecialchars($v['name'], ENT_QUOTES) ?>"
                                data-daily="<?= $v['daily_rate'] ?>"
                                data-km="<?= $v['extra_mileage_rate'] ?>"
                                data-bata="<?= $v['bata'] ?>"
                                data-acc="<?= $v['accommodation'] ?>"
                                data-drivers="<?= htmlspecialchars(json_encode($assignedIds), ENT_QUOTES) ?>">
                          <i class="fa-solid fa-pen-to-square mr-1"></i> Edit
                        </button>
                        <form method="POST" action="fleet.php" class="inline"
                              onsubmit="return confirm('Delete vehicle <?= htmlspecialchars($v['name'], ENT_QUOTES) ?>?');">
                          <input type="hidden" name="action" value="delete_vehicle">
                          <input type="hidden" name="vehicle_id" value="<?= $vId ?>">
                          <button type="submit" class="px-2.5 py-1.5 text-[11px] font-semibold text-rose-600 bg-rose-50 hover:bg-rose-100 rounded-lg transition">
                            <i class="fa-solid fa-trash"></i>
                          </button>
                        </form>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </section>

      <!-- ===================== DRIVERS SECTION ===================== -->
      <section class="md:bg-white md:rounded-2xl md:border md:border-slate-200 md:shadow-sm overflow-hidden">
        <div class="px-1 md:px-6 py-3 md:py-4 md:bg-slate-50 md:border-b md:border-slate-200 flex items-center justify-between gap-3">
          <div>
            <h3 class="text-sm font-bold text-slate-900">Drivers</h3>
            <p class="text-[11px] text-slate-500">Driver details, assigned categories &amp; schedules</p>
          </div>
          <button type="button" id="btnAddDriver"
                  class="px-3.5 py-2 bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold rounded-lg shadow-sm transition inline-flex items-center gap-1.5 shrink-0">
            <i class="fa-solid fa-plus"></i>
            <span>Add Driver</span>
          </button>
        </div>

        <!-- MOBILE CARDS (No horizontal scroll) -->
        <div class="md:hidden space-y-3 mt-2">
          <?php if (empty($drivers)): ?>
            <div class="bg-white rounded-2xl border border-slate-200 p-6 text-center text-xs text-slate-400">No drivers added yet.</div>
          <?php else: ?>
            <?php foreach ($drivers as $d): ?>
              <?php
                $dId = (int)$d['id'];
                $assignedVIds = $driverVehicleIds[$dId] ?? [];
              ?>
              <div class="bg-white rounded-2xl shadow-sm border border-slate-200 border-l-4 border-l-emerald-500 p-4 space-y-3">
                <!-- Header: Name + Mobile -->
                <div>
                  <h4 class="text-base font-bold text-slate-900"><?= htmlspecialchars($d['name']) ?></h4>
                  <a href="tel:<?= htmlspecialchars($d['mobile']) ?>"
                     class="text-xs font-semibold text-emerald-600 hover:text-emerald-700 inline-flex items-center gap-1.5 mt-0.5">
                    <i class="fa-solid fa-phone text-[11px]"></i>
                    <span><?= htmlspecialchars($d['mobile']) ?></span>
                  </a>
                </div>

                <!-- 2-Column Info Boxes matching screenshot style -->
                <div class="grid grid-cols-2 gap-2.5">
                  <div class="bg-slate-50 border border-slate-100 rounded-xl p-2.5">
                    <div class="text-[10px] font-semibold text-slate-400 flex items-center gap-1">
                      <i class="fa-solid fa-car"></i> Vehicle Model
                    </div>
                    <div class="text-xs font-bold text-slate-800 mt-1 truncate">
                      <?= htmlspecialchars($d['vehicle_model'] ?: '—') ?>
                    </div>
                  </div>
                  <div class="bg-slate-50 border border-slate-100 rounded-xl p-2.5">
                    <div class="text-[10px] font-semibold text-slate-400 flex items-center gap-1">
                      <i class="fa-solid fa-layer-group"></i> Categories
                    </div>
                    <div class="mt-1">
                      <?php if (empty($assignedVIds)): ?>
                        <span class="text-[11px] font-semibold text-amber-600 inline-flex items-center gap-1">
                          <i class="fa-solid fa-triangle-exclamation"></i> Unassigned
                        </span>
                      <?php else: ?>
                        <div class="flex flex-wrap gap-1">
                          <?php foreach ($assignedVIds as $vId): ?>
                            <?php if (isset($vehicleMap[$vId])): ?>
                              <span class="px-1.5 py-0.5 rounded-md text-[10px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-100">
                                <?= htmlspecialchars($vehicleMap[$vId]['name']) ?>
                              </span>
                            <?php endif; ?>
                          <?php endforeach; ?>
                        </div>
                      <?php endif; ?>
                    </div>
                  </div>
                </div>

                <!-- Footer Actions -->
                <div class="pt-3 border-t border-slate-100 flex items-center justify-between gap-2">
                  <a href="driver_schedule.php?driver_id=<?= $dId ?>"
                     class="px-3 py-1.5 text-xs font-semibold text-emerald-700 bg-emerald-50 hover:bg-emerald-100 rounded-lg transition inline-flex items-center gap-1.5">
                    <i class="fa-solid fa-calendar-days"></i>
                    <span>Schedule</span>
                  </a>
                  <div class="flex items-center gap-1.5">
                    <button type="button"
                            class="btn-edit-driver px-3 py-1.5 text-xs font-semibold text-indigo-600 bg-indigo-50 hover:bg-indigo-100 rounded-lg transition"
                            data-id="<?= $dId ?>"
                            data-name="<?= htmlspecialchars($d['name'], ENT_QUOTES) ?>"
                            data-mobile="<?= htmlspecialchars($d['mobile'], ENT_QUOTES) ?>"
                            data-model="<?= htmlspecialchars($d['vehicle_model'] ?? '', ENT_QUOTES) ?>"
                            data-vehicles="<?= htmlspecialchars(json_encode($assignedVIds), ENT_QUOTES) ?>">
                      <i class="fa-solid fa-pen-to-square mr-1"></i> Edit
                    </button>
                    <form method="POST" action="fleet.php" class="inline"
                          onsubmit="return confirm('Delete driver <?= htmlspecialchars($d['name'], ENT_QUOTES) ?>?');">
                      <input type="hidden" name="action" value="delete_driver">
                      <input type="hidden" name="driver_id" value="<?= $dId ?>">
                      <button type="submit" class="px-2.5 py-1.5 text-xs font-semibold text-rose-600 bg-rose-50 hover:bg-rose-100 rounded-lg transition">
                        <i class="fa-solid fa-trash"></i>
                      </button>
                    </form>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>

        <!-- DESKTOP TABLE -->
        <div class="hidden md:block overflow-x-auto">
          <table class="w-full text-xs text-left">
            <thead class="bg-slate-50/80 border-b border-slate-200 text-[11px] uppercase text-slate-500 font-semibold">
              <tr>
                <th class="px-5 py-3">Driver Name</th>
                <th class="px-4 py-3">Mobile</th>
                <th class="px-4 py-3">Vehicle Model</th>
                <th class="px-5 py-3">Assigned Categories</th>
                <th class="px-5 py-3 text-right">Actions</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <?php if (empty($drivers)): ?>
                <tr><td colspan="5" class="px-6 py-8 text-center text-slate-400">No drivers added yet.</td></tr>
              <?php else: ?>
                <?php foreach ($drivers as $d): ?>
                  <?php
                    $dId = (int)$d['id'];
                    $assignedVIds = $driverVehicleIds[$dId] ?? [];
                  ?>
                  <tr class="hover:bg-slate-50/70 transition">
                    <td class="px-5 py-3.5 font-bold text-slate-900 whitespace-nowrap"><?= htmlspecialchars($d['name']) ?></td>
                    <td class="px-4 py-3.5 whitespace-nowrap">
                      <a href="tel:<?= htmlspecialchars($d['mobile']) ?>" class="font-mono text-slate-700 hover:text-indigo-600">
                        <?= htmlspecialchars($d['mobile']) ?>
                      </a>
                    </td>
                    <td class="px-4 py-3.5 whitespace-nowrap text-slate-600"><?= htmlspecialchars($d['vehicle_model'] ?: '-') ?></td>
                    <td class="px-5 py-3.5">
                      <?php if (empty($assignedVIds)): ?>
                        <span class="text-[11px] text-slate-400 italic">Unassigned</span>
                      <?php else: ?>
                        <div class="flex flex-wrap gap-1.5">
                          <?php foreach ($assignedVIds as $vId): ?>
                            <?php if (isset($vehicleMap[$vId])): ?>
                              <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-medium bg-emerald-50 text-emerald-700 border border-emerald-100">
                                <?= htmlspecialchars($vehicleMap[$vId]['name']) ?>
                              </span>
                            <?php endif; ?>
                          <?php endforeach; ?>
                        </div>
                      <?php endif; ?>
                    </td>
                    <td class="px-5 py-3.5 whitespace-nowrap text-right">
                      <div class="inline-flex items-center gap-1.5">
                        <a href="driver_schedule.php?driver_id=<?= $dId ?>"
                           class="px-2.5 py-1.5 text-[11px] font-semibold text-emerald-700 bg-emerald-50 hover:bg-emerald-100 rounded-lg transition inline-flex items-center gap-1"
                           title="View <?= htmlspecialchars($d['name'], ENT_QUOTES) ?>'s Schedule">
                          <i class="fa-solid fa-calendar-days"></i> Schedule
                        </a>
                        <button type="button"
                                class="btn-edit-driver px-2.5 py-1.5 text-[11px] font-semibold text-indigo-600 bg-indigo-50 hover:bg-indigo-100 rounded-lg transition"
                                data-id="<?= $dId ?>"
                                data-name="<?= htmlspecialchars($d['name'], ENT_QUOTES) ?>"
                                data-mobile="<?= htmlspecialchars($d['mobile'], ENT_QUOTES) ?>"
                                data-model="<?= htmlspecialchars($d['vehicle_model'] ?? '', ENT_QUOTES) ?>"
                                data-vehicles="<?= htmlspecialchars(json_encode($assignedVIds), ENT_QUOTES) ?>">
                          <i class="fa-solid fa-pen-to-square mr-1"></i> Edit
                        </button>
                        <form method="POST" action="fleet.php" class="inline"
                              onsubmit="return confirm('Delete driver <?= htmlspecialchars($d['name'], ENT_QUOTES) ?>?');">
                          <input type="hidden" name="action" value="delete_driver">
                          <input type="hidden" name="driver_id" value="<?= $dId ?>">
                          <button type="submit" class="px-2.5 py-1.5 text-[11px] font-semibold text-rose-600 bg-rose-50 hover:bg-rose-100 rounded-lg transition">
                            <i class="fa-solid fa-trash"></i>
                          </button>
                        </form>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </section>

    </main>

    <?php include __DIR__ . '/includes/reminder_model.php'; ?>
  </div>

  <!-- MODAL: ADD / EDIT VEHICLE -->
  <div id="vehicleModal" class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm hidden flex items-center justify-center p-4 z-50">
    <div class="bg-white rounded-2xl shadow-xl max-w-lg w-full max-h-[90vh] flex flex-col overflow-hidden">
      <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between shrink-0">
        <h3 id="vehicleModalTitle" class="text-sm font-bold text-slate-800">Add Vehicle</h3>
        <button type="button" class="close-vehicle-modal text-slate-400 hover:text-slate-700 text-xl font-bold">&times;</button>
      </div>

      <form method="POST" action="fleet.php" class="p-6 overflow-y-auto space-y-4 text-xs">
        <input type="hidden" name="action" value="save_vehicle">
        <input type="hidden" name="vehicle_id" id="vmVehicleId" value="0">

        <div>
          <label class="block font-semibold text-slate-600 mb-1">Vehicle Category Name *</label>
          <input type="text" name="name" id="vmName" required placeholder="e.g., KDH Flat Roof"
                 class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500">
        </div>

        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="block font-semibold text-slate-600 mb-1">Daily Rate (LKR)</label>
            <input type="number" step="0.01" min="0" name="daily_rate" id="vmDailyRate" value="0" required
                   class="w-full px-3 py-2 border border-slate-300 rounded-lg">
          </div>
          <div>
            <label class="block font-semibold text-slate-600 mb-1">Per Km Rate (LKR)</label>
            <input type="number" step="0.01" min="0" name="extra_mileage_rate" id="vmKmRate" value="0" required
                   class="w-full px-3 py-2 border border-slate-300 rounded-lg">
          </div>
          <div>
            <label class="block font-semibold text-slate-600 mb-1">Bata (LKR)</label>
            <input type="number" step="0.01" min="0" name="bata" id="vmBata" value="0" required
                   class="w-full px-3 py-2 border border-slate-300 rounded-lg">
          </div>
          <div>
            <label class="block font-semibold text-slate-600 mb-1">Accommodation (LKR)</label>
            <input type="number" step="0.01" min="0" name="accommodation" id="vmAcc" value="0" required
                   class="w-full px-3 py-2 border border-slate-300 rounded-lg">
          </div>
        </div>

        <div>
          <label class="block font-semibold text-slate-600 mb-1.5">Assign Drivers</label>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 max-h-48 overflow-y-auto bg-slate-50 p-3 rounded-xl border border-slate-200">
            <?php foreach ($drivers as $d): ?>
              <label class="flex items-center gap-2 cursor-pointer text-slate-700">
                <input type="checkbox" name="driver_ids[]" value="<?= (int)$d['id'] ?>" class="vm-driver-cb rounded text-indigo-600">
                <span><?= htmlspecialchars($d['name']) ?></span>
              </label>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="flex justify-end gap-2 pt-2 border-t border-slate-200">
          <button type="button" class="close-vehicle-modal px-4 py-2 font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Cancel</button>
          <button type="submit" class="px-4 py-2 font-semibold text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg shadow-sm">Save Vehicle</button>
        </div>
      </form>
    </div>
  </div>

  <!-- MODAL: ADD / EDIT DRIVER -->
  <div id="driverModal" class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm hidden flex items-center justify-center p-4 z-50">
    <div class="bg-white rounded-2xl shadow-xl max-w-lg w-full max-h-[90vh] flex flex-col overflow-hidden">
      <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between shrink-0">
        <h3 id="driverModalTitle" class="text-sm font-bold text-slate-800">Add Driver</h3>
        <button type="button" class="close-driver-modal text-slate-400 hover:text-slate-700 text-xl font-bold">&times;</button>
      </div>

      <form method="POST" action="fleet.php" class="p-6 overflow-y-auto space-y-4 text-xs">
        <input type="hidden" name="action" value="save_driver">
        <input type="hidden" name="driver_id" id="dmDriverId" value="0">

        <div>
          <label class="block font-semibold text-slate-600 mb-1">Driver Name *</label>
          <input type="text" name="name" id="dmName" required placeholder="e.g., Mr. Kasun"
                 class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500">
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div>
            <label class="block font-semibold text-slate-600 mb-1">Mobile *</label>
            <input type="text" name="mobile" id="dmMobile" required placeholder="+947XXXXXXXX"
                   class="w-full px-3 py-2 border border-slate-300 rounded-lg">
          </div>
          <div>
            <label class="block font-semibold text-slate-600 mb-1">Vehicle Model</label>
            <input type="text" name="vehicle_model" id="dmModel" placeholder="e.g., Toyota Axio"
                   class="w-full px-3 py-2 border border-slate-300 rounded-lg">
          </div>
        </div>

        <div>
          <label class="block font-semibold text-slate-600 mb-1.5">Assign Vehicle Categories</label>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 max-h-48 overflow-y-auto bg-slate-50 p-3 rounded-xl border border-slate-200">
            <?php foreach ($vehicles as $v): ?>
              <label class="flex items-center gap-2 cursor-pointer text-slate-700">
                <input type="checkbox" name="vehicle_ids[]" value="<?= (int)$v['id'] ?>" class="dm-vehicle-cb rounded text-indigo-600">
                <span><?= htmlspecialchars($v['name']) ?></span>
              </label>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="flex justify-end gap-2 pt-2 border-t border-slate-200">
          <button type="button" class="close-driver-modal px-4 py-2 font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Cancel</button>
          <button type="submit" class="px-4 py-2 font-semibold text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg shadow-sm">Save Driver</button>
        </div>
      </form>
    </div>
  </div>

  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <script src="<?= BASE_URL ?>admin/js/globle.js"></script>
  <script>
    $(function () {
      // Add Vehicle
      $('#btnAddVehicle').on('click', function () {
        $('#vehicleModalTitle').text('Add Vehicle');
        $('#vmVehicleId').val(0);
        $('#vmName').val('');
        $('#vmDailyRate, #vmKmRate, #vmBata, #vmAcc').val('0');
        $('.vm-driver-cb').prop('checked', false);
        $('#vehicleModal').removeClass('hidden');
      });

      // Edit Vehicle
      $('.btn-edit-vehicle').on('click', function () {
        const $b = $(this);
        const assigned = $b.data('drivers') || [];
        $('#vehicleModalTitle').text('Edit Vehicle: ' + $b.data('name'));
        $('#vmVehicleId').val($b.data('id'));
        $('#vmName').val($b.data('name'));
        $('#vmDailyRate').val($b.data('daily'));
        $('#vmKmRate').val($b.data('km'));
        $('#vmBata').val($b.data('bata'));
        $('#vmAcc').val($b.data('acc'));
        $('.vm-driver-cb').each(function () {
          $(this).prop('checked', assigned.includes(parseInt($(this).val(), 10)));
        });
        $('#vehicleModal').removeClass('hidden');
      });

      $('.close-vehicle-modal').on('click', function () {
        $('#vehicleModal').addClass('hidden');
      });

      // Add Driver
      $('#btnAddDriver').on('click', function () {
        $('#driverModalTitle').text('Add Driver');
        $('#dmDriverId').val(0);
        $('#dmName, #dmMobile, #dmModel').val('');
        $('.dm-vehicle-cb').prop('checked', false);
        $('#driverModal').removeClass('hidden');
      });

      // Edit Driver
      $('.btn-edit-driver').on('click', function () {
        const $b = $(this);
        const assigned = $b.data('vehicles') || [];
        $('#driverModalTitle').text('Edit Driver: ' + $b.data('name'));
        $('#dmDriverId').val($b.data('id'));
        $('#dmName').val($b.data('name'));
        $('#dmMobile').val($b.data('mobile'));
        $('#dmModel').val($b.data('model'));
        $('.dm-vehicle-cb').each(function () {
          $(this).prop('checked', assigned.includes(parseInt($(this).val(), 10)));
        });
        $('#driverModal').removeClass('hidden');
      });

      $('.close-driver-modal').on('click', function () {
        $('#driverModal').addClass('hidden');
      });
    });
  </script>
</body>
</html>