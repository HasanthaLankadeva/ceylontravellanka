<?php
require_once __DIR__ . '/../config/config.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Ceylon Travel Lanka - Reminders & Alerts</title>
  
  <!-- Tailwind CSS -->
  <script src="https://cdn.tailwindcss.com"></script>
  <!-- FontAwesome Icons -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <!-- Google Fonts -->
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <style>
    * {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
    }
    body {
      font-family: 'Inter', sans-serif;
    }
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

        <a href="<?= BASE_URL ?>admin/reminders" class="flex items-center gap-3 px-3.5 py-2.5 text-sm font-medium rounded-lg bg-indigo-600 text-white transition">
          <i class="fa-regular fa-bell text-lg w-5"></i>
          <span class="sidebar-text">Reminders</span>
        </a>

        <a href="<?= BASE_URL ?>admin/dashboard" class="flex items-center gap-3 px-3.5 py-2.5 text-sm font-medium rounded-lg text-slate-400 hover:bg-slate-800 hover:text-white transition">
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
            <h2 class="text-sm sm:text-base font-bold text-slate-800 leading-tight">Reminders & Alerts</h2>
            <p class="text-[11px] sm:text-xs text-slate-500 hidden sm:block">Schedule follow-ups, driver alerts, and important deadlines</p>
          </div>
        </div>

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

          <div class="h-6 w-px bg-slate-200"></div>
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

    <!-- Main Container -->
    <main class="p-4 sm:p-6 space-y-6 max-w-7xl w-full mx-auto">

      <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        
        <!-- LEFT COLUMN: ADD REMINDER FORM -->
        <div class="lg:col-span-5">
          <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-5 py-4 bg-slate-50 border-b border-slate-200 flex items-center gap-2.5">
              <div class="w-8 h-8 rounded-lg bg-indigo-100 text-indigo-600 flex items-center justify-center">
                <i class="fa-solid fa-plus text-sm"></i>
              </div>
              <div>
                <h3 class="text-sm font-bold text-slate-800">Add New Reminder</h3>
                <p class="text-[11px] text-slate-500">Triggers header notification when due</p>
              </div>
            </div>

            <form id="addReminderForm" enctype="multipart/form-data" class="p-5 space-y-4">
              <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">
                  Reminder Title <span class="text-rose-500">*</span>
                </label>
                <input type="text" name="title" id="remTitle" required placeholder="e.g., Collect balance payment from Mr. Sharma" class="w-full text-xs sm:text-sm border border-slate-300 rounded-lg px-3.5 py-2.5 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition">
              </div>

              <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">
                  Description
                </label>
                <textarea name="description" id="remDescription" rows="3" placeholder="Add booking ref, driver details, or notes..." class="w-full text-xs sm:text-sm border border-slate-300 rounded-lg px-3.5 py-2.5 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition"></textarea>
              </div>

              <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">
                  Reminder Date & Time <span class="text-rose-500">*</span>
                </label>
                <input type="datetime-local" name="reminder_datetime" id="remDatetime" required class="w-full text-xs sm:text-sm border border-slate-300 rounded-lg px-3.5 py-2.5 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition">
              </div>

              <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">
                  Attachment <span class="text-slate-400 font-normal">(PDF, Image, Doc - saved in DB)</span>
                </label>
                <input type="file" name="attachment" id="remAttachment" class="w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3.5 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 border border-slate-300 rounded-lg p-1.5 cursor-pointer">
              </div>

              <div class="pt-2">
                <button type="submit" id="saveReminderBtn" class="w-full py-2.5 px-4 bg-indigo-600 hover:bg-indigo-700 text-white text-xs sm:text-sm font-semibold rounded-lg shadow-sm transition flex items-center justify-center gap-2">
                  <i class="fa-solid fa-bell"></i>
                  <span>Save Reminder</span>
                </button>
              </div>
            </form>
          </div>
        </div>

        <!-- RIGHT COLUMN: REMINDERS LIST -->
        <div class="lg:col-span-7">
          <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-5 py-4 bg-slate-50 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
              <div>
                <h3 class="text-sm font-bold text-slate-800">Scheduled Reminders</h3>
                <p class="text-[11px] text-slate-500">Click any reminder to view details, reschedule, or mark done</p>
              </div>

              <div class="flex items-center gap-1.5 bg-slate-200/70 p-1 rounded-lg self-start sm:self-auto">
                <button type="button" data-filter="all" class="filter-btn px-2.5 py-1 text-xs font-semibold rounded-md bg-white text-slate-800 shadow-sm transition">All</button>
                <button type="button" data-filter="pending" class="filter-btn px-2.5 py-1 text-xs font-semibold rounded-md text-slate-600 hover:text-slate-900 transition">Pending</button>
                <button type="button" data-filter="done" class="filter-btn px-2.5 py-1 text-xs font-semibold rounded-md text-slate-600 hover:text-slate-900 transition">Done</button>
              </div>
            </div>

            <div class="overflow-x-auto">
              <table class="w-full text-left text-xs sm:text-sm text-slate-600">
                <thead class="bg-slate-100/70 text-[11px] font-semibold uppercase text-slate-500 border-b border-slate-200">
                  <tr>
                    <th class="px-5 py-3">Reminder</th>
                    <th class="px-5 py-3">Date & Time</th>
                    <th class="px-5 py-3">Status</th>
                    <th class="px-5 py-3 text-right">Action</th>
                  </tr>
                </thead>
                <tbody id="remindersTableBody" class="divide-y divide-slate-100">
                  <tr>
                    <td colspan="4" class="px-5 py-8 text-center text-xs text-slate-400">Loading reminders...</td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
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

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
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

    // 9. Filter Tabs
    $('.filter-btn').on('click', function() {
        $('.filter-btn').removeClass('bg-white text-slate-800 shadow-sm').addClass('text-slate-600');
        $(this).addClass('bg-white text-slate-800 shadow-sm').removeClass('text-slate-600');
        currentFilter = $(this).data('filter');
        loadReminders();
    });

    // Initial Load & Auto-Poll every 30 seconds
    loadReminders();
    setInterval(loadReminders, 30000);
});
</script>

</body>
</html>