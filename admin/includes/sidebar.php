<?php
// includes/sidebar.php
// Default to empty string if a page forgets to set $activePage
$activePage = $activePage ?? '';

// Returns the active or inactive Tailwind classes
function navClass(string $pageKey, string $activePage): string {
    $base = 'flex items-center gap-3 px-3.5 py-2.5 text-sm font-medium rounded-lg transition ';
    if ($pageKey === $activePage) {
        return $base . 'bg-indigo-600 text-white';
    }
    return $base . 'text-slate-400 hover:bg-slate-800 hover:text-white';
}
?>

<style>
    /* Modern thin dark scrollbar for sidebar */
    .sidebar-scroll {
        scrollbar-width: thin;                      /* Firefox */
        scrollbar-color: #334155 transparent;       /* Firefox: thumb track */
    }

    .sidebar-scroll::-webkit-scrollbar {
        width: 6px;
    }

    .sidebar-scroll::-webkit-scrollbar-track {
        background: transparent;
    }

    .sidebar-scroll::-webkit-scrollbar-thumb {
        background-color: transparent;              /* Hidden until hovered */
        border-radius: 9999px;
        transition: background-color 0.2s ease;
    }

    .sidebar-scroll:hover::-webkit-scrollbar-thumb {
        background-color: #334155;                  /* slate-700 */
    }

    .sidebar-scroll::-webkit-scrollbar-thumb:hover {
        background-color: #475569;                  /* slate-600 */
    }
</style>

<!-- SIDEBAR NAVIGATION -->
<aside id="sidebar" class="fixed md:relative inset-y-0 left-0 -translate-x-full md:translate-x-0 w-64 bg-slate-900 text-slate-300 flex flex-col justify-between transition-transform duration-300 ease-in-out flex-shrink-0 z-40">
    <div>
        <div class="h-16 flex items-center justify-between px-6 bg-slate-950 border-b border-slate-800">
            <div class="flex items-center gap-3">
                <div class="w-12 h-12 p-2 bg-white rounded-full flex items-center justify-center text-white font-bold text-xl mx-auto shadow-lg">
                    <img src="https://ceylontravellanka.com/images/logo.svg" alt="Logo - Ceylon Travel Lanka">
                </div>
                <div class="sidebar-text">
                    <h1 class="text-base text-white leading-tight">Ceylon Travel Lanka</h1>
                    <p class="text-xs text-slate-400">Admin Portal</p>
                </div>
            </div>
            <!-- Mobile Close Button -->
            <button id="closeSidebarBtn" class="md:hidden text-slate-400 hover:text-white">
                <i class="fa-solid fa-xmark text-xl"></i>
            </button>
        </div>

        <nav class="sidebar-scroll p-4 space-y-1 overflow-y-auto max-h-[calc(100vh-120px)]">
            <div class="px-3 py-2 text-[11px] font-semibold text-slate-500 uppercase tracking-wider sidebar-text">Core Operations</div>

            <a href="<?= BASE_URL ?>admin/calculator" class="<?= navClass('calculator', $activePage) ?>">
                <i class="fa-solid fa-calculator text-lg w-5"></i>
                <span class="sidebar-text">Calculator</span>
            </a>

            <a href="<?= BASE_URL ?>admin/" class="<?= navClass('bookings', $activePage) ?>">
                <i class="fa-solid fa-list-check text-lg w-5"></i>
                <span class="sidebar-text">Bookings List</span>
            </a>

            <a href="<?= BASE_URL ?>admin/calendar" class="<?= navClass('calendar', $activePage) ?>">
                <i class="fa-regular fa-calendar-days text-lg w-5"></i>
                <span class="sidebar-text">Tour Calendar</span>
            </a>

            <a href="<?= BASE_URL ?>admin/reminders" class="<?= navClass('reminders', $activePage) ?>">
                <i class="fa-regular fa-bell text-lg w-5"></i>
                <span class="sidebar-text">Reminders</span>
            </a>

            <a href="<?= BASE_URL ?>admin/dashboard" class="<?= navClass('dashboard', $activePage) ?>">
                <i class="fa-solid fa-chart-line text-lg w-5"></i>
                <span class="sidebar-text">Analytics &amp; Reports</span>
            </a>

            <a href="<?= BASE_URL ?>admin/assistant" class="<?= navClass('assistant', $activePage) ?>">
                <i class="fa-solid fa-wand-magic-sparkles text-lg w-5"></i>
                <span class="sidebar-text">AI Assistant</span>
            </a>

            <div class="px-3 py-2 mt-4 text-[11px] font-semibold text-slate-500 uppercase tracking-wider sidebar-text">Accounting</div>

            <a href="<?= BASE_URL ?>admin/cashbook" class="<?= navClass('cashbook', $activePage) ?>">
                <i class="fa-solid fa-wallet text-lg w-5"></i>
                <span class="sidebar-text">Cash Book</span>
            </a>

            <a href="<?= BASE_URL ?>admin/daily_profit" class="flex items-center gap-3 px-4 py-2.5 text-sm font-medium rounded-lg transition <?= ($activePage ?? '') === 'daily_profit' ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' ?>">
                <i class="fa-solid fa-chart-line w-5 text-center"></i>
                <span>Daily Profit</span>
            </a>

            <div class="px-3 py-2 mt-4 text-[11px] font-semibold text-slate-500 uppercase tracking-wider sidebar-text">Management</div>

            <a href="#" class="<?= navClass('fleet', $activePage) ?>">
                <i class="fa-solid fa-car-side text-lg w-5"></i>
                <span class="sidebar-text">Fleet &amp; Drivers</span>
            </a>

            <a href="<?= BASE_URL ?>admin/invoice" class="<?= navClass('invoice', $activePage) ?>">
                <i class="fa-solid fa-file-invoice-dollar text-lg w-5"></i>
                <span class="sidebar-text">Invoices</span>
            </a>

            <?php //if (function_exists('hasRole') && hasRole(['admin'])): ?>
                <div class="px-3 py-2 mt-4 text-[11px] font-semibold text-slate-500 uppercase tracking-wider sidebar-text">System</div>

                <a href="<?= BASE_URL ?>admin/users.php" class="<?= navClass('users', $activePage) ?>">
                    <i class="fa-solid fa-users-gear text-lg w-5"></i>
                    <span class="sidebar-text">User Manager</span>
                </a>

                <a href="<?= BASE_URL ?>admin/activity_logs.php" class="<?= navClass('activity_logs', $activePage) ?>">
                    <i class="fa-solid fa-clock-rotate-left text-lg w-5"></i>
                    <span class="sidebar-text">Activity Logs</span>
                </a>
            <?php //endif; ?>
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