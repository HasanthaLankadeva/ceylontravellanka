<?php
require_once 'auth.php';
requireRole(['admin']); // Admin only
require_once 'db.php'; // <-- change to your PDO connection file name
require_once __DIR__ . '/../config/config.php';

// 1. Force Sri Lankan Time (UTC+5:30) for PHP and MySQL
date_default_timezone_set('Asia/Colombo');
$pdo->exec("SET time_zone = '+05:30'");

// Helper to format seconds into "Xh Ym"
function formatDuration(int $seconds): string {
    if ($seconds <= 0) return '0m';
    $hours = intdiv($seconds, 3600);
    $mins  = intdiv($seconds % 3600, 60);
    return $hours > 0 ? "{$hours}h {$mins}m" : "{$mins}m";
}

// Filters (default to today's date in Sri Lankan time)
$filterDate   = $_GET['date'] ?? date('Y-m-d');
$filterUserId = (int)($_GET['user_id'] ?? 0);
$filterModule = trim($_GET['module'] ?? '');

// Fetch users for dropdown filter
$users = $pdo->query("
    SELECT id, full_name, username, role
    FROM users
    ORDER BY full_name ASC
")->fetchAll(PDO::FETCH_ASSOC);

// Build dynamic query
$where  = ["DATE(a.created_at) = ?"];
$params = [$filterDate];

if ($filterUserId > 0) {
    $where[]  = "a.user_id = ?";
    $params[] = $filterUserId;
}

if ($filterModule !== '') {
    $where[]  = "a.module = ?";
    $params[] = $filterModule;
}

$whereSql = implode(' AND ', $where);

$stmt = $pdo->prepare("
    SELECT
        a.id, a.action, a.module, a.description, a.ip_address, a.created_at,
        a.device_type, a.os, a.browser, a.user_agent,
        u.full_name, u.username, u.role
    FROM activity_logs a
    INNER JOIN users u ON u.id = a.user_id
    WHERE {$whereSql}
    ORDER BY a.created_at DESC
    LIMIT 300
");
$stmt->execute($params);
$logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 2. Daily summary per user WITH total active duration (seconds)
$summaryStmt = $pdo->prepare("
    SELECT
        u.id, u.full_name, u.role,
        COUNT(a.id) AS total_actions,
        MIN(a.created_at) AS first_action,
        MAX(a.created_at) AS last_action,
        COALESCE(d.active_seconds, 0) AS active_seconds
    FROM activity_logs a
    INNER JOIN users u ON u.id = a.user_id
    LEFT JOIN user_daily_activity d
        ON d.user_id = u.id AND d.work_date = ?
    WHERE DATE(a.created_at) = ?
    GROUP BY u.id, u.full_name, u.role, d.active_seconds
    ORDER BY active_seconds DESC, total_actions DESC
");
$summaryStmt->execute([$filterDate, $filterDate]);
$dailySummary = $summaryStmt->fetchAll(PDO::FETCH_ASSOC);

$moduleBadges = [
    'auth'     => 'bg-slate-100 text-slate-700 border-slate-200',
    'bookings' => 'bg-indigo-100 text-indigo-700 border-indigo-200',
    'fleet'    => 'bg-amber-100 text-amber-700 border-amber-200',
    'users'    => 'bg-purple-100 text-purple-700 border-purple-200',
    'profile'  => 'bg-emerald-100 text-emerald-700 border-emerald-200',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Manager - Ceylon Travel Lanka</title>
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- FontAwesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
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
        $activePage = 'activity_logs';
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
                        <h2 class="text-sm sm:text-base font-bold text-slate-800 leading-tight">Invoice Generator</h2>
                        <p class="text-[11px] sm:text-xs text-slate-500 hidden sm:block">Issue, print, and track billing for partner agencies and corporate clients</p>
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

        <main class="p-4 sm:p-6 space-y-6 max-w-5xl w-full mx-auto">

            <!-- Filter Bar -->
            <form method="GET" action="activity_logs.php" class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm flex flex-wrap items-end gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Date</label>
                    <input type="date" name="date" value="<?= htmlspecialchars($filterDate) ?>"
                        class="px-3 py-2 text-sm border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Staff Member</label>
                    <select name="user_id" class="px-3 py-2 text-sm border border-slate-200 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        <option value="0">All Users</option>
                        <?php foreach ($users as $u): ?>
                            <option value="<?= (int)$u['id'] ?>" <?= $filterUserId === (int)$u['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($u['full_name']) ?> (<?= htmlspecialchars($u['role']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Module</label>
                    <select name="module" class="px-3 py-2 text-sm border border-slate-200 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        <option value="">All Modules</option>
                        <option value="auth" <?= $filterModule === 'auth' ? 'selected' : '' ?>>Auth (Login/Logout)</option>
                        <option value="bookings" <?= $filterModule === 'bookings' ? 'selected' : '' ?>>Bookings</option>
                        <option value="fleet" <?= $filterModule === 'fleet' ? 'selected' : '' ?>>Fleet &amp; Drivers</option>
                        <option value="users" <?= $filterModule === 'users' ? 'selected' : '' ?>>Users</option>
                        <option value="profile" <?= $filterModule === 'profile' ? 'selected' : '' ?>>Profile</option>
                    </select>
                </div>

                <button type="submit" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-lg transition">
                    <i class="fa-solid fa-filter mr-1"></i> Filter
                </button>

                <a href="activity_logs.php" class="px-3 py-2 text-sm text-slate-600 hover:text-slate-900">
                    Today
                </a>
            </form>

            <!-- Per-User Daily Summary Cards -->
            <?php if (!empty($dailySummary)): ?>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <?php foreach ($dailySummary as $s): ?>
                        <a href="activity_logs.php?date=<?= urlencode($filterDate) ?>&user_id=<?= (int)$s['id'] ?>"
                        class="bg-white p-4 rounded-xl border <?= $filterUserId === (int)$s['id'] ? 'border-indigo-500 ring-2 ring-indigo-100' : 'border-slate-200' ?> shadow-sm hover:border-indigo-300 transition">
                            <div class="flex items-center justify-between mb-2">
                                <span class="text-sm font-bold text-slate-900 truncate"><?= htmlspecialchars($s['full_name']) ?></span>
                                <span class="text-[10px] font-semibold uppercase px-2 py-0.5 rounded-full bg-slate-100 text-slate-600">
                                    <?= htmlspecialchars($s['role']) ?>
                                </span>
                            </div>

                            <div class="flex items-baseline justify-between">
                                <p class="text-2xl font-bold text-indigo-600"><?= formatDuration((int)$s['active_seconds']) ?></p>
                                <span class="text-xs font-semibold text-slate-500"><?= (int)$s['total_actions'] ?> actions</span>
                            </div>

                            <p class="text-[11px] text-slate-500 mt-1">
                                Active: <?= date('h:i A', strtotime($s['first_action'])) ?> &ndash; <?= date('h:i A', strtotime($s['last_action'])) ?> (IST)
                            </p>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <!-- Activity Timeline Table -->
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                    <h2 class="text-sm font-bold text-slate-900">
                        Activity Log for <?= htmlspecialchars($filterDate) ?> (<?= count($logs) ?>)
                    </h2>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-slate-50/70 border-b border-slate-200 text-xs uppercase text-slate-500 font-semibold">
                            <tr>
                                <th class="px-6 py-3">Time</th>
                                <th class="px-6 py-3">Staff Member</th>
                                <th class="px-6 py-3">Module</th>
                                <th class="px-6 py-3">Action</th>
                                <th class="px-6 py-3">Description</th>
                                <th class="px-6 py-3">Device</th>
                                <th class="px-6 py-3">IP</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <?php if (empty($logs)): ?>
                                <tr>
                                    <td colspan="7" class="px-6 py-10 text-center text-sm text-slate-400">
                                        No activities recorded for the selected filters.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($logs as $log): ?>
                                    <?php
                                        $devIcon = match ($log['device_type'] ?? '') {
                                            'Mobile'  => 'fa-mobile-screen-button',
                                            'Tablet'  => 'fa-tablet-screen-button',
                                            'Desktop' => 'fa-desktop',
                                            default   => 'fa-globe',
                                        };
                                        $deviceLabel = trim(($log['device_type'] ?? '') . (!empty($log['os']) ? ' · ' . $log['os'] : ''));
                                    ?>
                                    <tr class="hover:bg-slate-50/70 transition">
                                        <td class="px-6 py-3.5 whitespace-nowrap font-mono text-xs text-slate-600">
                                            <?= date('h:i:s A', strtotime($log['created_at'])) ?>
                                        </td>
                                        <td class="px-6 py-3.5 whitespace-nowrap">
                                            <div class="font-semibold text-slate-900"><?= htmlspecialchars($log['full_name']) ?></div>
                                            <div class="text-[11px] text-slate-400">@<?= htmlspecialchars($log['username']) ?></div>
                                        </td>
                                        <td class="px-6 py-3.5 whitespace-nowrap">
                                            <span class="inline-flex px-2 py-0.5 rounded-full text-[11px] font-semibold border uppercase <?= $moduleBadges[$log['module']] ?? 'bg-slate-100 text-slate-600 border-slate-200' ?>">
                                                <?= htmlspecialchars($log['module']) ?>
                                            </span>
                                        </td>
                                        <td class="px-6 py-3.5 whitespace-nowrap font-mono text-xs text-slate-700">
                                            <?= htmlspecialchars($log['action']) ?>
                                        </td>
                                        <td class="px-6 py-3.5 text-slate-700">
                                            <?= htmlspecialchars($log['description']) ?>
                                        </td>
                                        <td class="px-6 py-3.5 whitespace-nowrap" title="<?= htmlspecialchars($log['user_agent'] ?? '') ?>">
                                            <div class="flex items-center gap-2 text-xs text-slate-700 font-medium">
                                                <i class="fa-solid <?= $devIcon ?> text-slate-400 w-4 text-center"></i>
                                                <span><?= htmlspecialchars($deviceLabel ?: 'Unknown') ?></span>
                                            </div>
                                            <?php if (!empty($log['browser'])): ?>
                                                <div class="text-[11px] text-slate-400 pl-6"><?= htmlspecialchars($log['browser']) ?></div>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-6 py-3.5 whitespace-nowrap font-mono text-xs text-slate-400">
                                            <?= htmlspecialchars($log['ip_address'] ?? '-') ?>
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

    </div>

    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="<?= BASE_URL ?>admin/js/globle.js"></script>
</body>
</html>