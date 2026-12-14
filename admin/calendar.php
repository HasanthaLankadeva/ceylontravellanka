<?php
    require_once __DIR__ . '/../config/config.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Ceylon Travel Lanka - Tour Schedule Calendar</title>
  
  <!-- Tailwind CSS -->
  <script src="https://cdn.tailwindcss.com"></script>
  <!-- FontAwesome Icons -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <!-- Google Fonts -->
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <style>
    #tourModal{
      margin-top: 0 !important;
    }
    .calendar-grid {
      grid-template-columns: repeat(7, minmax(0, 1fr));
    }
    .day-cell {
      min-height: 110px;
    }
    .mobile{
      display: none;
    }
    .tour-item.with-border{
      border: 1px solid red;
    }
    @media (max-width:768px) {
      .day-cell .tour-item{
        padding: 4px;
      }
      .mobile{
        display: block;
        font-size: 10px;
      }
      .tour-item .name,
      .desktop{
        display: none;
      } 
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

        <a href="<?= BASE_URL ?>admin/calendar" class="flex items-center gap-3 px-3.5 py-2.5 text-sm font-medium rounded-lg bg-indigo-600 text-white transition">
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
            <h2 class="text-sm sm:text-base font-bold text-slate-800 leading-tight">Operations Schedule</h2>
            <p class="text-[11px] sm:text-xs text-slate-500 hidden sm:block">Visual daily calendar for driver assignments and active itineraries</p>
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

    <!-- Main Container -->
    <main class="p-4 sm:p-6 space-y-6 max-w-7xl w-full mx-auto">
      <div class="max-w-7xl mx-auto p-6">
        
        <!-- Calendar Header Controls -->
        <div class="flex flex-col sm:flex-row items-center justify-between bg-white p-4 rounded-t-xl border-b border-slate-200 shadow-sm gap-4">
          <div class="flex items-center space-x-4">
            <h2 id="calendarMonthYear" class="text-xl font-bold text-slate-800"></h2>
            <button id="todayBtn" class="px-3 py-1 text-sm bg-slate-100 hover:bg-slate-200 text-slate-700 font-medium rounded-lg transition">Today</button>
          </div>

          <div class="flex items-center space-x-2">
            <button id="prevBtn" class="px-3 py-1.5 bg-slate-100 hover:bg-slate-200 rounded-lg text-slate-700 transition">
              &#8592; Prev
            </button>
            <button id="nextBtn" class="px-3 py-1.5 bg-slate-100 hover:bg-slate-200 rounded-lg text-slate-700 transition">
              Next &#8594;
            </button>
          </div>
        </div>

        <!-- Days of Week Header -->
        <div class="grid calendar-grid bg-slate-100 border-x border-slate-200 text-center text-xs font-semibold uppercase text-slate-500 tracking-wider py-2">
          <div>Sun</div>
          <div>Mon</div>
          <div>Tue</div>
          <div>Wed</div>
          <div>Thu</div>
          <div>Fri</div>
          <div>Sat</div>
        </div>

        <!-- Calendar Grid Body -->
        <div id="calendarGrid" class="grid calendar-grid bg-white border border-slate-200 rounded-b-xl shadow-sm divide-x divide-y divide-slate-200">
          <!-- Generated via jQuery -->
        </div>
      </div>

      <!-- Tour Detail Modal -->
      <div id="tourModal" class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm hidden flex items-center justify-center p-4 z-50">
        <div class="bg-white rounded-xl shadow-xl max-w-md w-full p-6">
          <div class="flex justify-between items-start border-b border-slate-100 pb-3">
            <div>
              <h3 id="modalTitle" class="text-lg font-bold text-slate-800">Tour Details</h3>
              <span id="modalType" class="text-xs font-semibold text-indigo-600 bg-indigo-50 px-2 py-0.5 rounded"></span>
            </div>
            <button id="closeModal" class="text-slate-400 hover:text-slate-600 font-bold text-xl">&times;</button>
          </div>
          
          <div class="mt-4 space-y-2 text-sm text-slate-600">
            <p><strong>Order:</strong> <a href="#"><span id="modalRef"></span></a></p>
            <p><strong>Guest Name:</strong> <span id="modalGuest"></span></p>
            <p><strong>Vehicle:</strong> <span id="modalVehicle"></span></p>
            <p><strong>Contact:</strong> <span id="modalContact"></span></p>
            <p><strong>Driver:</strong> <span id="modalDriver"></span></p>
            <p><strong>Driver Mobile:</strong> <span id="modalDriverContact"></span></p>
            <p><strong>Dates:</strong> <span id="modalDates"></span></p>
            <div class="notes"></div>
          </div>

          <div class="mt-6 text-right">
            <button id="closeModalBtn" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-sm font-medium transition">Close</button>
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

      let currentDate = new Date();
      let tourEvents = [];

      function renderCalendar(date) {
        const year = date.getFullYear();
        const month = date.getMonth();

        // Header Title
        const monthNames = ["January", "February", "March", "April", "May", "June", "July", "August", "September", "October", "November", "December"];
        $('#calendarMonthYear').text(`${monthNames[month]} ${year}`);

        // Fetch Tours for current Month/Year
        $.ajax({
          url: 'get_tours',
          type: 'GET',
          data: { month: month + 1, year: year },
          dataType: 'json',
          success: function(response) {
            if (response.status === 'success') {
              tourEvents = response.data;
              buildGrid(year, month);
            }
          }
        });
      }

      function buildGrid(year, month) {
        const grid = $('#calendarGrid');
        grid.empty();

        const firstDay = new Date(year, month, 1).getDay();
        const daysInMonth = new Date(year, month + 1, 0).getDate();
        const today = new Date();

        // 1. Render Blank leading cells
        for (let i = 0; i < firstDay; i++) {
          grid.append('<div class="day-cell bg-slate-50/50 p-2"></div>');
        }

        // 2. Render Day Cells
        for (let day = 1; day <= daysInMonth; day++) {
          const dateStr = `${year}-${String(month + 1).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
          const isToday = today.getFullYear() === year && today.getMonth() === month && today.getDate() === day;

          let cellHtml = `
            <div class="day-cell p-2 transition hover:bg-slate-50 ${isToday ? 'bg-indigo-50/40' : ''}">
              <div class="text-right">
                <span class="text-xs font-semibold ${isToday ? 'bg-indigo-600 text-white px-2 py-0.5 rounded-full' : 'text-slate-500'}">${day}</span>
              </div>
              <div class="mt-1 space-y-1 event-container" data-date="${dateStr}"></div>
            </div>
          `;
          grid.append(cellHtml);
        }

        // 3. Render Badges with Transfer Details attached
        tourEvents.forEach(function(tour) {
          console.log(tour);
          const isMultiDay = tour.tour_start_date && tour.tour_end_date && (tour.tour_start_date !== tour.tour_end_date);
          const tourTypeLabel = isMultiDay ? 'Multi-Day' : 'Single-Day';

          // A. Start Date Badge (Indigo)
          if (tour.tour_start_date) {
            $(`.event-container[data-date="${tour.tour_start_date}"]`).append(`
              <div class="tour-item truncate px-2 py-1 text-xs font-medium rounded bg-emerald-100 text-emerald-700 hover:bg-emerald-200 cursor-pointer transition ${tour.special_notes ? 'with-border' : ''}" 
                   data-id="${tour.id}" 
                   data-event-type="${isMultiDay ? 'Multi-Day Tour' : 'Single-Day Tour'}">
                <span class="font-bold desktop">[${tourTypeLabel}]</span> <span class="font-bold mobile">${isMultiDay ? 'MD' : 'SD'}</span> <span class="name">${tour.guest_name || tour.order_number}</span>
              </div>
            `);
          }

          // B. Transfer Date Badges (Sky Blue)
          if (tour.transfers && Array.isArray(tour.transfers)) {
            tour.transfers.forEach(function(transfer) {
              if (transfer.date) {
                $(`.event-container[data-date="${transfer.date}"]`).append(`
                  <div class="tour-item truncate px-2 py-1 text-xs font-medium rounded bg-yellow-300 text-yellow-950 hover:bg-yellow-400 cursor-pointer transition ${tour.special_notes ? 'with-border' : ''}" 
                       data-id="${tour.id}" 
                       data-event-type="Transfer" 
                       data-transfer-title="${transfer.title || transfer.transfer_title || 'Transfer'}"
                       data-transfer-date="${transfer.date}">
                    <span class="font-bold desktop">[Transfer]</span> <span class="font-bold mobile">Tra</span> <span class="name">${transfer.title || transfer.transfer_title || tour.guest_name || 'Transfer'}</span>
                  </div>
                `);
              }
            });
          }

          // C. End Date Badge (Amber / Multi-Day Only)
          if (isMultiDay && tour.tour_end_date) {
            $(`.event-container[data-date="${tour.tour_end_date}"]`).append(`
              <div class="tour-item truncate px-2 py-1 text-xs font-medium rounded bg-rose-100 text-rose-700 hover:bg-rose-200 cursor-pointer transition ${tour.special_notes ? 'with-border' : ''}" 
                   data-id="${tour.id}" 
                   data-event-type="Tour End">
                <span class="font-bold desktop">[End Tour]</span> <span class="font-bold mobile">End</span> <span class="name">${tour.guest_name || tour.order_number}</span>
              </div>
            `);
          }
        });
      }

      // Month Navigation Controls
      $('#prevBtn').click(function() {
        currentDate.setMonth(currentDate.getMonth() - 1);
        renderCalendar(currentDate);
      });

      $('#nextBtn').click(function() {
        currentDate.setMonth(currentDate.getMonth() + 1);
        renderCalendar(currentDate);
      });

      $('#todayBtn').click(function() {
        currentDate = new Date();
        renderCalendar(currentDate);
      });

      // Event Click Handler - Show Detail Modal
      $(document).on('click', '.tour-item', function() {
        const tourId = $(this).data('id');
        const eventType = $(this).data('event-type'); 
        const transferTitle = $(this).data('transfer-title');
        const transferDate = $(this).data('transfer-date');
        
        const tour = tourEvents.find(t => t.id == tourId);

        if (tour) {
          const isMultiDay = tour.tour_start_date && tour.tour_end_date && (tour.tour_start_date !== tour.tour_end_date);

          // 1. Show transfer title if clicked on a transfer badge, otherwise fallback to tour title
          if (eventType === 'Transfer' && transferTitle) {
            $('#modalTitle').text(transferTitle);
          } else {
            $('#modalTitle').text(tour.tour_title || 'Tour Details');
          }

          const link = `<?= BASE_URL ?>admin/?search=${encodeURIComponent(tour.order_number || '')}`;

          $('#modalRef').parent('a').attr('href', link);
          $('#modalRef').text(tour.order_number || tour.booking_ref || '-');
          $('#modalType').text(eventType || (isMultiDay ? 'Multi-Day Tour' : 'Single-Day Tour'));
          $('#modalGuest').text(tour.guest_name || '-');
          $('#modalVehicle').text(tour.vehicle_model || '-');
          
          // 2. Contact Info Fallback: Email -> Mobile (with WhatsApp link)
          let email = tour.guest_email || tour.email || '';
          let mobile = tour.guest_mobile || tour.mobile || tour.guest_phone || tour.phone || '';

          let contactHtml = '-';
          if (mobile && mobile.trim() !== '') {
            let cleanPhone = mobile.replace(/[^0-9]/g, '');
            contactHtml = `
              <a href="https://wa.me/${cleanPhone}" target="_blank" rel="noopener" class="inline-flex items-center text-emerald-600 hover:underline font-medium">
                ${mobile} 
                <span class="ml-1 text-xs bg-emerald-100 text-emerald-700 px-1.5 py-0.5 rounded font-semibold">WhatsApp</span>
              </a>`;
          } else if (email && email.trim() !== '') {
            contactHtml = `<a href="mailto:${email}" class="text-indigo-600 hover:underline">${email}</a>`;
          }
          $('#modalContact').html(contactHtml);

          $('#modalDriver').text(tour.driver_name || 'Unassigned');
          
          let drivermobile = tour.driver_mobile || '';
          
          if (drivermobile && drivermobile.trim() !== '') {
            let cleanDriverPhone = drivermobile.replace(/[^0-9]/g, '');
             driverContactHtml = `
              <a href="https://wa.me/${cleanDriverPhone}" target="_blank" rel="noopener" class="inline-flex items-center text-emerald-600 hover:underline font-medium">
                ${mobile} 
                <span class="ml-1 text-xs bg-emerald-100 text-emerald-700 px-1.5 py-0.5 rounded font-semibold">WhatsApp</span>
              </a>`;
          } else {
            driverContactHtml = `-`;
          }

          $('#modalDriverContact').html(driverContactHtml);

          // 3. Set display date (transfer date if transfer badge clicked, else tour date range)
          if (eventType === 'Transfer' && transferDate) {
            $('#modalDates').text(transferDate);
          } else {
            $('#modalDates').text(`${tour.tour_start_date}${isMultiDay ? ' to ' + tour.tour_end_date : ''}`);
          }

          if (tour.special_notes) {
            $('.notes').html(`
              <div style="background-color: #FEF3C7; border-left: 4px solid #F59E0B; padding: 12px; border-radius: 6px; margin-top: 14px;">
                <div style="font-weight: 600; color: #92400E; font-size: 13px; display: flex; align-items: center; gap: 6px;">
                  ⚠️ Special Notes:
                </div>
                <div style="color: #78350F; font-size: 13px; margin-top: 4px;">${tour.special_notes}</div>
              </div>
            `);
          } else {
            $('.notes').html('');
          }

          $('#tourModal').removeClass('hidden');
        }
      });

      // Close Modal
      $('#closeModal, #closeModalBtn').click(function() {
        $('#tourModal').addClass('hidden');
      });

      // Initial Render
      renderCalendar(currentDate);
    });
</script>

</body>
</html>