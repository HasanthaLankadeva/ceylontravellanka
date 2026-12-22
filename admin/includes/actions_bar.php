<?php
    // Prepare current user display values from session
    $headerUserName = $_SESSION['user_full_name'] ?? 'User';
    $headerUserRole = $_SESSION['user_role'] ?? 'staff';

    // Generate up to 2-letter initials (e.g., "Hasantha Lankadeva" -> "HL")
    $nameParts = preg_split('/\s+/', trim($headerUserName));
    $headerInitials = strtoupper(
        substr($nameParts[0] ?? 'U', 0, 1) .
        (isset($nameParts[1]) ? substr($nameParts[1], 0, 1) : '')
    );
?>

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

<!-- User Profile Dropdown -->
<div class="relative" id="userMenuWrapper">
    <button type="button" id="userMenuBtn"
            class="flex items-center gap-2 sm:gap-3 p-1 pr-2 rounded-xl hover:bg-slate-100 transition focus:outline-none">
    <div class="w-9 h-9 rounded-full bg-indigo-100 text-indigo-700 font-semibold flex items-center justify-center text-sm border border-indigo-200 shrink-0">
        <?= htmlspecialchars($headerInitials) ?>
    </div>
    <div class="hidden sm:block text-left">
        <p class="text-sm font-medium text-slate-700 leading-tight">
        <?= htmlspecialchars($headerUserName) ?>
        </p>
        <p class="text-xs text-slate-500 capitalize">
        <?= htmlspecialchars($headerUserRole) ?>
        </p>
    </div>
    <i class="fa-solid fa-chevron-down text-[10px] text-slate-400 hidden sm:inline"></i>
    </button>

    <!-- Dropdown Menu -->
    <div id="userMenuDropdown"
        class="hidden absolute right-0 mt-2 w-52 bg-white rounded-xl shadow-xl border border-slate-200 overflow-hidden z-50">
    <div class="px-4 py-3 border-b border-slate-100 bg-slate-50 sm:hidden">
        <p class="text-sm font-semibold text-slate-800 truncate"><?= htmlspecialchars($headerUserName) ?></p>
        <p class="text-xs text-slate-500 capitalize"><?= htmlspecialchars($headerUserRole) ?></p>
    </div>

    <div class="py-1.5">
        <a href="profile.php"
        class="flex items-center gap-2.5 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50 hover:text-indigo-600 transition">
        <i class="fa-regular fa-user w-4 text-center text-slate-400"></i>
        My Profile
        </a>

        <?php if (function_exists('hasRole') && hasRole(['admin'])): ?>
        <a href="users.php"
            class="flex items-center gap-2.5 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50 hover:text-indigo-600 transition">
            <i class="fa-solid fa-users-gear w-4 text-center text-slate-400"></i>
            User Manager
        </a>
        <?php endif; ?>
    </div>

    <div class="border-t border-slate-100 py-1.5">
        <a href="logout.php"
        class="flex items-center gap-2.5 px-4 py-2 text-sm text-rose-600 hover:bg-rose-50 transition">
        <i class="fa-solid fa-right-from-bracket w-4 text-center"></i>
        Logout
        </a>
    </div>
</div>