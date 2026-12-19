<?php
    require_once __DIR__ . '/../config/config.php';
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
  <!-- Google Fonts -->
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

  <style>
    ::-webkit-scrollbar { width: 6px; height: 6px; }
    ::-webkit-scrollbar-track { background: #f1f5f9; }
    ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 4px; }
    ::-webkit-scrollbar-thumb:hover { background: #94a3b8; }

    body { font-family: 'Inter', sans-serif; }
    
    .max-w-7xl{ max-width: 90rem !important; }

    #bookingModal.modal{ display: none; }

    /* Base Pill Style for Dropdown */
    .status-select {
        appearance: none;
        -webkit-appearance: none;
        -moz-appearance: none;
        font-size: 0.8125rem;
        font-weight: 600;
        padding: 0.35rem 1.8rem 0.35rem 0.85rem;
        border-radius: 50rem;
        border: 1px solid transparent;
        cursor: pointer;
        outline: none;
        transition: all 0.2s ease-in-out;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%23475569' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m6 9 6 6 6-6'/%3E%3C/svg%3E");
        background-repeat: no-repeat;
        background-position: right 0.6rem center;
        background-size: 11px;
    }

    .status-select:hover {
        filter: brightness(0.95);
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
    }

    .status-select:focus {
        box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.2);
    }

    /* Color Schemes per Status */
    .status-select[data-status="Upcoming"] {
        background-color: #e0f2fe;
        color: #0369a1;
        border-color: #bae6fd;
    }

    .status-select[data-status="Ongoing"] {
        background-color: #fef3c7;
        color: #b45309;
        border-color: #fde68a;
    }

    .status-select[data-status="Completed"] {
        background-color: #dcfce7;
        color: #15803d;
        border-color: #bbf7d0;
    }

    .status-select[data-status="Payment Recieved"] {
        background-color: #f3e8ff;
        color: #6b21a8;
        border-color: #e9d5ff;
    }

    .status-select[data-status="Canceled"] {
        background-color: #fee2e2;
        color: #b91c1c;
        border-color: #fecaca;
    }

    /* Reset dropdown options back to standard neutral styling inside native list */
    .status-select option {
        background-color: #ffffff;
        color: #1e293b;
    }

    .upcoming-soon{
        border-left: 6px solid #ff3d00 !important;
    }

    .row-ongoing{
        border-left: 6px solid #00bf60 !important;
    }

    #inventoryCards .status-select{
        font-size: 0.75rem;
        line-height: 1rem;
    }
    #inventoryCards .agreement-doc{
        display: none;
    }
    table #agreement-doc{
        display: none;
    }
    .modal-content{
        margin: 0 auto;
    }
    @media (max-width: 800px) {
        .filter select{
            width: 100%;
        }
        #inventoryCards{
            min-height: 285px;
            margin-bottom: 65px;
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
        
        <a href="<?= BASE_URL ?>admin/" class="flex items-center gap-3 px-3.5 py-2.5 text-sm font-medium rounded-lg bg-indigo-600 text-white transition">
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
            <h2 class="text-sm sm:text-base font-bold text-slate-800 leading-tight">Tour Bookings Directory</h2>
            <p class="text-[11px] sm:text-xs text-slate-500 hidden sm:block">Manage client reservations, passenger details, and trip statuses</p>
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

        <!-- Stat Cards Summary -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Total Bookings</p>
                    <h3 id="total-bookings" class="text-2xl font-bold text-slate-800 mt-1"></h3>
                    <span id="bookings-growth" class="text-xs text-emerald-600 font-medium inline-flex items-center gap-1 mt-1">
                        <i class="fa-solid fa-arrow-up"></i> 
                    </span>
                </div>
                <div class="w-12 h-12 bg-indigo-50 text-indigo-600 rounded-lg flex items-center justify-center text-xl">
                    <i class="fa-solid fa-calendar-check"></i>
                </div>
            </div>

            <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Upcoming Tours</p>
                    <h3 id="upcoming-tours" class="text-2xl font-bold text-slate-800 mt-1"></h3>
                    <span class="text-xs text-indigo-600 font-medium inline-flex items-center gap-1 mt-1">
                        Active in queue
                    </span>
                </div>
                <div class="w-12 h-12 bg-sky-50 text-sky-600 rounded-lg flex items-center justify-center text-xl">
                    <i class="fa-solid fa-clock"></i>
                </div>
            </div>

            <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Ongoing Tours</p>
                    <h3 id="ongoing-tours" class="text-2xl font-bold text-slate-800 mt-1"></h3>
                    <span class="text-xs text-indigo-600 font-medium inline-flex items-center gap-1 mt-1">
                        Active in queue
                    </span>
                </div>
                <div class="w-12 h-12 bg-emerald-50 text-emerald-600 rounded-lg flex items-center justify-center text-xl">
                    <i class="fa-solid fa-clock"></i>
                </div>
            </div>

            <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Assigned Drivers</p>
                    <h3 id="assigned-drivers" class="text-2xl font-bold text-slate-800 mt-1"></h3>
                    <span class="text-xs text-amber-600 font-medium inline-flex items-center gap-1 mt-1">
                        <i class="fa-solid fa-triangle-exclamation"></i> <span id="unassigned-drivers-text"></span>
                    </span>
                </div>
                <div class="w-12 h-12 bg-amber-50 text-amber-600 rounded-lg flex items-center justify-center text-xl">
                    <i class="fa-solid fa-id-card"></i>
                </div>
            </div>
        </div>

        <!-- Dashboard Action Bar & Table Controls -->
        <div class="filter bg-white p-4 rounded-xl border border-slate-200 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-4">
            
            <!-- Left: Search and Filters -->
            <div class="flex flex-1 flex-wrap items-center gap-3">
                <div class="relative flex-1 min-w-[240px] max-w-xs">
                    <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-500 text-sm"></i>
                    <input id="filter-search" type="text" placeholder="Search order, guest, vehicle..." class="w-full pl-9 pr-4 py-2 text-sm bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:bg-white transition">
                </div>

                <select id="filter-vehicle" class="py-2 px-3 text-sm bg-slate-50 border border-slate-200 rounded-lg text-slate-600 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    <option value="">All Vehicles</option>
                </select>

                <select id="filter-status" class="py-2 px-3 text-sm bg-slate-50 border border-slate-200 rounded-lg text-slate-600 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    <option value="">All Statuses</option>
                    <option value="Upcoming">Upcoming</option>
                    <option value="Ongoing">Ongoing</option>
                    <option value="Completed">Completed</option>
                    <option value="Payment Received">Payment Received</option>
                    <option value="Canceled">Canceled</option>
                </select>

                <!-- New Driver Filter Dropdown -->
                <select id="filter-driver" class="py-2 px-3 text-sm bg-slate-50 border border-slate-200 rounded-lg text-slate-600 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    <option value="">All Drivers</option>
                    <!-- Driver names loaded dynamically via jQuery -->
                    <option value="unassigned">Unassigned</option>
                </select>
            </div>

            <!-- Right: Action Buttons -->
            <div class="flex items-center gap-2">
                <button class="px-3 py-2 text-sm text-slate-600 hover:text-slate-800 bg-slate-50 hover:bg-slate-100 border border-slate-200 rounded-lg flex items-center gap-2 transition font-medium">
                    <i class="fa-solid fa-download"></i> Export
                </button>
                <button id="openModalBtn" class="px-4 py-2 text-sm text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg flex items-center gap-2 shadow-sm transition font-medium">
                    <i class="fa-solid fa-plus"></i> Add New Booking
                </button>
            </div>
        </div>
    
        <!-- ================================================================= -->
        <!-- MOBILE VIEW: Interactive Card Layout (Visible on screens < md)    -->
        <!-- ================================================================= -->
        <div id="inventoryCards" class="grid grid-cols-1 gap-4 md:hidden">
            <!-- Data loaded via jQuery AJAX -->
        </div>

        <!-- ================================================================= -->
        <!-- DESKTOP VIEW: Full Data Table (Visible on screens >= md)           -->
        <!-- ================================================================= -->
        <div class="hidden md:block bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-sm">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200 text-xs font-semibold text-slate-500 uppercase tracking-wider">
                            <th class="py-3.5 px-4">Order #</th>
                            <th class="py-3.5 px-4">Schedule</th>
                            <th class="py-3.5 px-4">Guest Details</th>
                            <th class="py-3.5 px-4">Vehicle & Driver</th>
                            <th class="py-3.5 px-4">Documents & Logs</th>
                            <th class="py-3.5 px-4 text-right">Charges</th>
                            <th class="py-3.5 px-4 text-center">Status</th>
                            <th class="py-3.5 px-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="inventoryTable" class="divide-y divide-slate-200">
                        <!-- Data loaded via jQuery AJAX -->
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

    <!-- Booking Form Modal -->
    <div id="bookingModal" class="modal fixed inset-0 z-50 flex items-center justify-center p-2 sm:p-4 overflow-y-auto bg-slate-900/60 backdrop-blur-sm">

        <!-- Modal Content Box -->
        <div class="modal-content bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-5xl max-h-[92vh] flex flex-col overflow-hidden my-auto">
            <!-- Sticky Modal Header -->
            <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between bg-white sticky top-0 z-10">
                <div class="flex items-center space-x-3">
                    <div class="bg-emerald-100 text-emerald-700 p-2 rounded-xl">
                        <i class="fa-solid fa-pen-to-square text-base"></i>
                    </div>
                    <div>
                        <h3 id="modalTitle" class="text-base sm:text-lg font-bold text-slate-900"></h3>
                        <p class="text-xs text-slate-500">Update reservation details, vehicle assignment, and financial summaries</p>
                    </div>
                </div>
                <button id="closeModalBtn" class="text-slate-400 hover:text-slate-600 p-2 rounded-xl hover:bg-slate-100 transition">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>

            <!-- Scrollable Form Container -->
             <form id="bookingForm" class="flex-1 overflow-y-auto custom-scrollbar p-4 sm:p-6 space-y-6 bg-slate-50/50">
                
                <input type="hidden" id="booking_id" name="id" value="">
                <input type="hidden" id="agreement_link" name="agreement_link" value="">
                <input type="hidden" id="agreement_id" name="agreement_id" value="">
                <input type="hidden" id="paging_id" name="paging_id" value="">
                <input type="hidden" id="total_vehicle_cost" name="total_vehicle_cost" value="">

                <!-- 1. Booking Details -->
                <div class="bg-white p-4 sm:p-5 rounded-xl border border-slate-200/80 shadow-sm space-y-4">
                    <div class="flex items-center space-x-2 border-b border-slate-100 pb-2">
                        <i class="fa-solid fa-calendar-days text-emerald-600 text-sm"></i>
                        <h4 class="text-xs font-bold uppercase tracking-wider text-slate-700">1. Booking Details</h4>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 text-xs">
                        <div>
                            <label class="block font-medium text-slate-700 mb-1">Order Number</label>
                            <input type="text" name="order_number" value="" readonly="" class="w-full bg-slate-100 border border-slate-200 rounded-lg px-3 py-2 font-medium text-slate-500 cursor-not-allowed outline-none">
                        </div>
                        <div>
                            <label class="block font-medium text-slate-700 mb-1">Start Date</label>
                            <input type="date" name="tour_start_date" id="tour_start_date" value="" class="w-full border border-slate-300 focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 rounded-lg px-3 py-2 text-slate-800 outline-none transition">
                        </div>
                        <div>
                            <label class="block font-medium text-slate-700 mb-1">End Date</label>
                            <input type="date" name="tour_end_date" id="tour_end_date" value="" class="w-full border border-slate-300 focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 rounded-lg px-3 py-2 text-slate-800 outline-none transition">
                        </div>
                        <div>
                            <label class="block font-medium text-slate-700 mb-1">Tour Days</label>
                            <input type="number" name="tour_days" id="tour_days" value="" class="w-full bg-slate-100 border border-slate-200 rounded-lg px-3 py-2 font-bold text-slate-700 cursor-not-allowed outline-none">
                        </div>
                    </div>
                </div>

                <!-- 2. Client Details -->
                <div class="bg-white p-4 sm:p-5 rounded-xl border border-slate-200/80 shadow-sm space-y-4">
                    <div class="flex items-center space-x-2 border-b border-slate-100 pb-2">
                        <i class="fa-solid fa-user text-emerald-600 text-sm"></i>
                        <h4 class="text-xs font-bold uppercase tracking-wider text-slate-700">2. Client Details</h4>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                        <div>
                            <label class="block font-medium text-slate-700 mb-1">Guest &amp; Paging Name</label>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                <input type="text" name="guest_name" value="" placeholder="Guest Name" required="" class="w-full border border-slate-300 focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 rounded-lg px-3 py-2 text-slate-800 outline-none transition">
                                <input type="text" name="paging_name" placeholder="Paging Name (Optional)" class="w-full border border-slate-300 focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 rounded-lg px-3 py-2 text-slate-800 outline-none transition">
                            </div>
                        </div>
                        <div>
                            <label class="block font-medium text-slate-700 mb-1">Head Count</label>
                            <div class="grid grid-cols-2 gap-2">
                                <input type="number" name="adults" placeholder="Adults" min="0" value="" class="w-full border border-slate-300 focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 rounded-lg px-3 py-2 text-slate-800 outline-none transition">
                                <input type="number" name="children" placeholder="Children" min="0" value="" class="w-full border border-slate-300 focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 rounded-lg px-3 py-2 text-slate-800 outline-none transition">
                            </div>
                        </div>
                        <div>
                            <label class="block font-medium text-slate-700 mb-1">Guest Mobile</label>
                            <input type="text" name="guest_mobile" placeholder="+XX XX XXX XXXX" class="w-full border border-slate-300 focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 rounded-lg px-3 py-2 text-slate-800 outline-none transition">
                        </div>
                        <div>
                            <label class="block font-medium text-slate-700 mb-1">Guest Email</label>
                            <input type="email" name="guest_email" placeholder="guest@example.com" class="w-full border border-slate-300 focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 rounded-lg px-3 py-2 text-slate-800 outline-none transition">
                        </div>
                    </div>
                </div>

                <!-- 3. Vehicle Details -->
                <div class="bg-white p-4 sm:p-5 rounded-xl border border-slate-200/80 shadow-sm space-y-4">
                    <div class="flex items-center space-x-2 border-b border-slate-100 pb-2">
                        <i class="fa-solid fa-car-side text-emerald-600 text-sm"></i>
                        <h4 class="text-xs font-bold uppercase tracking-wider text-slate-700">3. Vehicle Details</h4>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs">
                        <div>
                            <label class="block font-medium text-slate-700 mb-1">Vehicle Category</label>
                            <select id="vehicle_model" name="vehicle_model" class="w-full border border-slate-300 focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 rounded-lg px-3 py-2 text-slate-800 outline-none bg-white transition">
                                <option value="">-- Select Vehicle --</option>
                                <option value="Sedan">Sedan</option>
                                <option value="SUV Mini">SUV Mini</option>
                                <option value="SUV New">SUV New</option>
                                <option value="KDH Flat Roof">KDH Flat Roof</option>
                                <option value="KDH High Roof">KDH High Roof</option>
                                <option value="Luxury Van">Luxury Van</option>
                                <option value="Mini Bus">Mini Bus</option>
                            </select>
                        </div>
                        <div>
                            <label class="block font-medium text-slate-700 mb-1">Mileage Limit (km)</label>
                            <input id="mileage_limit" type="number" name="mileage_limit" value="" placeholder="0.00" class="w-full border border-slate-300 focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 rounded-lg px-3 py-2 text-slate-800 outline-none transition">
                        </div>
                        <div>
                            <label class="block font-medium text-slate-700 mb-1">Extra Mileage Charge (/km)</label>
                            <input id="extra_mileage_charge" type="number" step="0.01" name="extra_mileage_charge" value="" placeholder="0.00" class="w-full border border-slate-300 focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 rounded-lg px-3 py-2 text-slate-800 outline-none transition">
                        </div>
                    </div>
                </div>

                <!-- 4. Financial & Package Summary -->
                <div class="bg-white p-4 sm:p-5 rounded-xl border border-slate-200/80 shadow-sm space-y-4">
                    <div class="flex items-center space-x-2 border-b border-slate-100 pb-2">
                        <i class="fa-solid fa-receipt text-emerald-600 text-sm"></i>
                        <h4 class="text-xs font-bold uppercase tracking-wider text-slate-700">4. Financial &amp; Package Summary</h4>
                    </div>
                    
                    <!-- Full Tour Section -->
                    <div class="space-y-2">
                        <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wide">Full Tour Package</label>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 text-xs">
                            <input id="tour_title" type="text" name="tour_title" placeholder="Title (e.g., 5-Day Private Sedan Rental)" value="" class="sm:col-span-2 border border-slate-300 focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 rounded-lg px-3 py-2 text-slate-800 outline-none transition">
                            <input id="tour_charge" type="number" step="0.01" name="tour_charge" placeholder="Amount (LKR)" value="" class="border border-slate-300 focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 rounded-lg px-3 py-2 text-slate-800 outline-none transition font-semibold">
                        </div>
                    </div>

                    <!-- Separate Transfers Section -->
                    <div class="pt-2 space-y-2">
                        <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wide">Separate Transfers</label>
                        <div id="packageSummaryContainer" class="space-y-2">
                            <!-- Dynamic Rows Rendered Here -->
                        </div>
                        <button type="button" class="mt-2 bg-slate-100 hover:bg-slate-200 text-slate-700 px-3 py-1.5 rounded-lg text-xs font-semibold flex items-center space-x-1 transition" id="addPackageRowBtn">
                            <i class="fa-solid fa-plus text-[10px]"></i>
                            <span>Add New Transfer Row</span>
                        </button>
                    </div>
                </div>

                <!-- 5 Itinerary -->
                <div class="bg-white p-4 sm:p-5 rounded-xl border border-slate-200/80 shadow-sm space-y-3">
                    <div class="flex items-center space-x-2 border-b border-slate-100 pb-2">
                        <i class="fa-solid fa-map-location-dot text-emerald-600 text-sm"></i>
                        <h4 class="text-xs font-bold uppercase tracking-wider text-slate-700">5. Itinerary Details</h4>
                    </div>
                    <textarea id="itinerary" name="itinerary" rows="4" placeholder="Day 1: Airport Pickup to Kandy
Day 2: Kandy City Tour..." class="w-full text-xs border border-slate-300 focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 rounded-lg p-3 text-slate-800 outline-none transition leading-relaxed"></textarea>
                </div>

                <!-- 6 Special Requests -->
                <div class="bg-white p-4 sm:p-5 rounded-xl border border-slate-200/80 shadow-sm space-y-4">
                    <div class="flex items-center space-x-2 border-b border-slate-100 pb-2">
                        <i class="fa-solid fa-comment-dots text-emerald-600 text-sm"></i>
                        <h4 class="text-xs font-bold uppercase tracking-wider text-slate-700">6. Guest's Special Requests</h4>
                    </div>
                    <textarea id="customer_requests" name="customer_requests" rows="4" placeholder="Enter any special preferences, dietary requests, or custom arrangements..." class="w-full text-xs border border-slate-300 focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 rounded-lg p-3 text-slate-800 outline-none transition leading-relaxed"></textarea>
                </div>

                <!-- 7. Flight & Schedule Details -->
                <div class="bg-white p-4 sm:p-5 rounded-xl border border-slate-200/80 shadow-sm space-y-4">
                    <div class="flex items-center space-x-2 border-b border-slate-100 pb-2">
                        <i class="fa-solid fa-plane-arrival text-emerald-600 text-sm"></i>
                        <h4 class="text-xs font-bold uppercase tracking-wider text-slate-700">7. Flight &amp; Schedule Details</h4>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs">
                        <div>
                            <label class="block font-medium text-slate-700 mb-1">Pickup From / Flight</label>
                            <input type="text" name="pickup_from" placeholder="e.g. CMB Airport / UL-504" class="w-full border border-slate-300 focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 rounded-lg px-3 py-2 text-slate-800 outline-none transition">
                        </div>
                        <div>
                            <label class="block font-medium text-slate-700 mb-1">Pickup Date</label>
                            <input type="date" name="pickup_date" class="w-full border border-slate-300 focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 rounded-lg px-3 py-2 text-slate-800 outline-none transition">
                        </div>
                        <div>
                            <label class="block font-medium text-slate-700 mb-1">Arrival Time</label>
                            <input type="time" name="arrival_time" class="w-full border border-slate-300 focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 rounded-lg px-3 py-2 text-slate-800 outline-none transition">
                        </div>
                    </div>
                    <!-- Flight & Schedule Section -->
                    <div id="flightScheduleContainer" class="space-y-2">
                        <!-- Dynamic Rows Rendered Here -->
                    </div>

                    <button type="button" class="mt-2 bg-slate-100 hover:bg-slate-200 text-slate-700 px-3 py-1.5 rounded-lg text-xs font-semibold flex items-center space-x-1 transition" id="addFlightRowBtn">
                        <i class="fa-solid fa-plus text-[10px]"></i>
                        <span>Add Flight / Schedule Row</span>
                    </button>
                </div>

                <!-- 8. Driver Details -->
                <div class="bg-white p-4 sm:p-5 rounded-xl border border-slate-200/80 shadow-sm space-y-4">
                    <div class="flex items-center space-x-2 border-b border-slate-100 pb-2">
                        <i class="fa-solid fa-id-card text-emerald-600 text-sm"></i>
                        <h4 class="text-xs font-bold uppercase tracking-wider text-slate-700">8. Driver Assignment</h4>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                        <div>
                            <label class="block font-medium text-slate-700 mb-1">Driver Name</label>
                            <input id="driver_name" type="text" name="driver_name" list="driver_list" placeholder="Select or type driver..." value="" class="w-full border border-slate-300 focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 rounded-lg px-3 py-2 text-slate-800 outline-none transition">
                            <datalist id="driver_list"></datalist>
                        </div>
                        <div>
                            <label class="block font-medium text-slate-700 mb-1">Driver Mobile</label>
                            <input id="driver_mobile" type="text" name="driver_mobile" placeholder="+94 7X XXX XXXX" class="w-full border border-slate-300 focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 rounded-lg px-3 py-2 text-slate-800 outline-none transition">
                        </div>
                    </div>
                </div>

                <!-- 9. Driver & Extra Financials -->
                <div class="bg-white p-4 sm:p-5 rounded-xl border border-slate-200/80 shadow-sm space-y-4">
                    <div class="flex items-center space-x-2 border-b border-slate-100 pb-2">
                        <i class="fa-solid fa-wallet text-emerald-600 text-sm"></i>
                        <h4 class="text-xs font-bold uppercase tracking-wider text-slate-700">9. Financial Breakdown</h4>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 text-xs">
                        <div>
                            <label class="block font-medium text-slate-700 mb-1">Client Advance</label>
                            <input type="number" step="0.01" name="income_advance" value="" placeholder="Amount (LKR)" class="w-full border border-slate-300 focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 rounded-lg px-3 py-2 text-slate-800 outline-none transition font-semibold">
                        </div>
                        <div>
                            <label class="block font-medium text-slate-700 mb-1">Driver Charges</label>
                            <input type="number" step="0.01" class="calc-profit w-full border border-slate-300 focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 rounded-lg px-3 py-2 text-slate-800 outline-none transition" name="driver_charges" placeholder="Amount (LKR)" value="">
                        </div>
                        <div>
                            <label class="block font-medium text-slate-700 mb-1">Other Expenses</label>
                            <input type="number" step="0.01" class="calc-profit w-full border border-slate-300 focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 rounded-lg px-3 py-2 text-slate-800 outline-none transition" name="expense_other" placeholder="Amount (LKR)" value="">
                        </div>
                        <div>
                            <label class="block font-medium text-slate-700 mb-1">Driver Advance</label>
                            <input type="number" step="0.01" name="expense_advance" placeholder="Amount (LKR)" value="" class="w-full border border-slate-300 focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 rounded-lg px-3 py-2 text-slate-800 outline-none transition font-semibold">
                        </div>
                    </div>
                </div>

                <!-- 10. Payment Schedule & Special Notes -->
                <div class="bg-white p-4 sm:p-5 rounded-xl border border-slate-200/80 shadow-sm space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                        <div>
                            <label class="block font-bold uppercase tracking-wider text-slate-700 mb-2">Payment Options</label>
                            <textarea name="payment_options" rows="4" class="w-full border border-slate-300 focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 rounded-lg p-3 text-slate-800 outline-none transition leading-relaxed">Payment Schedule : (Cash in LKR/USD/EURO/GBP).
* First 50% Payment: Due on the second day of the tour. 
* Final Balance: Due one day before the tour finishes.</textarea>
                        </div>
                        <div>
                            <label class="block font-bold uppercase tracking-wider text-slate-700 mb-2">Admin Special Notes</label>
                            <textarea name="special_notes" rows="4" placeholder="Enter special instructions or notes..." class="w-full border border-slate-300 focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 rounded-lg p-3 text-slate-800 outline-none transition leading-relaxed"></textarea>
                        </div>
                    </div>
                </div>

                <!-- 9. Reservation Status -->
                <div class="bg-white p-4 sm:p-5 rounded-xl border border-slate-200/80 shadow-sm space-y-2">
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700">Booking Status</label>
                    <div class="max-w-xs text-xs">
                        <select id="status" name="status" class="w-full border border-slate-300 focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 rounded-lg px-3 py-2 text-slate-800 font-semibold outline-none bg-white transition">
                            <option value="Upcoming" selected="">Upcoming</option>
                            <option value="Ongoing">Ongoing</option>
                            <option value="Completed">Completed</option>
                            <option value="Payment Recieved">Payment Recieved</option>
                        </select>
                    </div>
                </div>

            </form>

            <!-- Sticky Modal Footer -->
             <div class="px-5 py-3.5 border-t border-slate-100 flex items-center justify-end space-x-3 bg-slate-50 sticky bottom-0 z-10">
                <button type="button" id="closeModalBtn2" class="px-4 py-2 bg-white border border-slate-300 hover:bg-slate-100 text-slate-700 rounded-xl text-xs font-semibold shadow-sm transition">
                    Cancel
                </button>
                <button type="submit" form="bookingForm" class="bookingForm-submit px-5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-semibold shadow-md shadow-emerald-200 transition flex items-center space-x-1.5">
                    <i class="fa-solid fa-check text-[10px]"></i>
                    <span>Save Booking</span>
                </button>
            </div>
        </div>
    </div>
  </div> 
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <!-- TinyMCE CDN -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/tinymce/6.8.2/tinymce.min.js" referrerpolicy="origin"></script>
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

            // Real-time search input trigger with keyup
            $('#filter-search').on('keyup input', function() {
                loadBookings();
            });

            // Dropdown change triggers
            $('#filter-vehicle, #filter-status, #filter-driver').on('change', function() {
                loadBookings();
            });

            $(document).on('change', '.status-select', function() {
                let selectElement = $(this);
                let bookingId     = selectElement.data('id');
                let newStatus     = selectElement.val();

                // Dynamically update data-status attribute to trigger CSS color shift immediately
                selectElement.attr('data-status', newStatus);
                selectElement.prop('disabled', true);

                $.ajax({
                    url: 'ajax_handler?action=update_status',
                    type: 'POST',
                    data: {
                        id: bookingId,
                        status: newStatus
                    },
                    dataType: 'json',
                    success: function(response) {
                        selectElement.prop('disabled', false);
                        if (response.status !== 'success') {
                            alert('Failed to update status: ' + response.message);
                        }
                    },
                    error: function() {
                        selectElement.prop('disabled', false);
                        alert('An error occurred while updating status.');
                    }
                });
            });

            loadDriverFilter();

            // 1. Populate Driver Filter Dropdown (All -> Assigned Drivers -> Unassigned)
            function loadDriverFilter() {
                $.getJSON('ajax_handler?action=fetch_drivers', function(drivers) {
                    let options = '<option value="">All Drivers</option>';

                    $.each(drivers, function(i, name) {
                        options += `<option value="${name}">${name}</option>`;
                    });

                    options += '<option value="unassigned">Unassigned</option>';

                    // Preserve selected value if reloading after an edit
                    let currentVal = $('#filter-driver').val();
                    $('#filter-driver').html(options).val(currentVal);
                });
            }

            loadBookings();

            function loadBookings() {

                const urlParams = new URLSearchParams(window.location.search);
                const searchVal = urlParams.get('search') || $('#filter-search').val();
                const vehicleVal = $('#filter-vehicle').val();
                const statusVal = $('#filter-status').val();
                const driverVal  = $('#filter-driver').val();

                $.ajax({
                    url: 'ajax_handler',
                    type: 'GET',
                    data: {
                        action: 'fetch',
                        search: searchVal,
                        vehicle: vehicleVal,
                        status: statusVal,
                        driver: driverVal
                    },
                    dataType: 'json',
                    success: function(data) {

                        calculateDashboardStats(data);
                        
                        let rows = '';
                        let cards = '';

                        $.each(data, function(i, row) {
                            
                            let badgeClass = 'badge-upcoming';
                            switch (row.status) {
                                case 'Payment Recieved': badgeClass = 'badge-payment-recieved'; break;
                                case 'Completed':        badgeClass = 'badge-completed'; break;
                                case 'Ongoing':          badgeClass = 'badge-ongoing'; break;
                                case 'Upcoming':         badgeClass = 'badge-upcoming'; break;
                            }

                            let agreement = row.agreement_link ? row.agreement_link : '-';
                            
                            // Convert row object to JSON string to safely pass into data attribute
                            let rowJson = JSON.stringify(row).replace(/'/g, "&apos;");

                            let today = new Date();
                            today.setHours(0, 0, 0, 0);

                           // Safely parse transfers if it's a JSON string
                            let transfers = row.transfers;
                            if (typeof transfers === 'string') {
                                try {
                                    transfers = JSON.parse(transfers);
                                } catch (e) {
                                    transfers = [];
                                }
                            }

                            // Normalize 'today' to midnight for accurate date-only comparisons
                            const todayDate = new Date(today);
                            todayDate.setHours(0, 0, 0, 0);

                            // 1. Process and format transfer date ranges
                            let transferDateRangeStr = '';

                            if (Array.isArray(transfers) && transfers.length > 0) {
                                // Extract valid Date objects and sort them chronologically
                                const sortedTransferDates = transfers
                                    .filter(t => t && t.date)
                                    .map(t => new Date(`${t.date}T00:00:00`))
                                    .filter(d => !isNaN(d.getTime()))
                                    .sort((a, b) => a.getTime() - b.getTime());

                                if (sortedTransferDates.length > 0) {
                                    const dateFormatter = new Intl.DateTimeFormat('en-US', { month: 'short', day: 'numeric' });

                                    const firstDate = dateFormatter.format(sortedTransferDates[0]);
                                    const lastDate = dateFormatter.format(sortedTransferDates[sortedTransferDates.length - 1]);

                                    if (sortedTransferDates.length === 1 || firstDate === lastDate) {
                                        transferDateRangeStr = firstDate; // e.g., "Sep 14"
                                    } else {
                                        transferDateRangeStr = `${firstDate} - ${lastDate}`; // e.g., "Sep 14 - Sep 30"
                                    }
                                }
                            }

                            let transferClass = null;

                            // 1. Process Transfers (Look for ongoing or upcoming-soon transfers)
                            if (Array.isArray(transfers) && transfers.length > 0) {
                                for (const transfer of transfers) {
                                    if (!transfer.date) continue;

                                    const transferDate = new Date(`${transfer.date}T00:00:00`);
                                    transferDate.setHours(0, 0, 0, 0);

                                    // Difference in full calendar days
                                    const timeDiff = transferDate.getTime() - todayDate.getTime();
                                    const daysUntilTransfer = Math.round(timeDiff / (1000 * 3600 * 24));

                                    if (daysUntilTransfer === 0) {
                                        transferClass = 'row-ongoing';
                                        break; // Highest possible transfer priority reached
                                    } else if (daysUntilTransfer > 0 && daysUntilTransfer <= 2) {
                                        // Found an upcoming transfer; save it unless we already found an ongoing one
                                        if (transferClass !== 'row-ongoing') {
                                            transferClass = 'upcoming-soon';
                                        }
                                    }
                                }
                            }

                            // 2. Process Tour Dates
                            let tourClass = null;

                            if (row.tour_start_date && row.tour_end_date) {
                                const startDate = new Date(row.tour_start_date);
                                const endDate = new Date(row.tour_end_date);

                                startDate.setHours(0, 0, 0, 0);
                                endDate.setHours(0, 0, 0, 0);

                                const timeDiff = startDate.getTime() - todayDate.getTime();
                                const daysUntilStart = Math.round(timeDiff / (1000 * 3600 * 24));

                                if (todayDate >= startDate && todayDate <= endDate) {
                                    tourClass = 'row-ongoing';
                                } else if (daysUntilStart > 0 && daysUntilStart <= 2) {
                                    tourClass = 'upcoming-soon';
                                } else if (todayDate > endDate) {
                                    tourClass = 'row-completed';
                                }
                            }

                            // 3. Resolve to a Single Final Row Class
                            if (transferClass === 'row-ongoing' || tourClass === 'row-ongoing') {
                                rowClass = 'row-ongoing';
                            } else if (transferClass === 'upcoming-soon' || tourClass === 'upcoming-soon') {
                                rowClass = 'upcoming-soon';
                            } else if (tourClass === 'row-completed') {
                                rowClass = 'row-completed';
                            } else {
                                rowClass = ''; // Default / Future standard booking
                            }

                            // Check full tour or not
                            let fullTour = parseFloat(row.tour_charge) > 0 ? 'Yes' : 'No';

                            // Build transfer count span dynamically
                            let transferSpan = row.transfers_count > 0 ? `${row.transfers_count}` : '-';

                            let totalTransferCharge = 0;

                            if (row.transfers) {
                                try {
                                    // Parse the JSON string into an array
                                    const transfersList = typeof row.transfers === 'string' 
                                    ? JSON.parse(row.transfers) 
                                    : row.transfers;

                                    // Sum up the charges
                                    totalTransferCharge = transfersList.reduce((sum, transfer) => {
                                    return sum + (Number(transfer.charge) || 0);
                                    }, 0);
                                } catch (error) {
                                    console.error("Error parsing transfers JSON:", error);
                                }
                            }

                            let tour_charge = (parseFloat(row.tour_charge)) ? parseFloat(row.tour_charge) : totalTransferCharge;
                            
                            // Function to format "YYYY-MM-DD" into "Sep 22 - Sep 26"
                            function formatTourDates(startDateStr, endDateStr) {
                                let options = { month: 'short', day: 'numeric', timeZone: 'UTC' };
                                
                                let start = new Date(startDateStr).toLocaleDateString('en-US', options);
                                let end = new Date(endDateStr).toLocaleDateString('en-US', options);
                                
                                return `${start} - ${end}`;
                            }

                            // Example usage with jQuery:
                            let tour_start_date = row.tour_start_date;
                            let tour_end_date = row.tour_end_date;

                            let formattedRange = (fullTour == 'Yes') ? formatTourDates(tour_start_date, tour_end_date) : transferDateRangeStr;

                            let days = (fullTour == 'Yes') ? row.tour_days + ' Days' : `${row.transfers_count}` + ' Tranfers';

                            let statusOptions = ['Upcoming', 'Ongoing', 'Completed', 'Payment Recieved', 'Canceled'];

                            let dropdownHtml = `<select class="status-select" data-id="${row.id}" data-status="${row.status}">`;
                            statusOptions.forEach(opt => {
                                let selected = (row.status === opt) ? 'selected' : '';
                                dropdownHtml += `<option value="${opt}" ${selected}>${opt}</option>`;
                            });
                            dropdownHtml += `</select>`;

                            rows += `<tr class="hover:bg-slate-50/80 transition ${rowClass}">
                                <td class="py-4 px-4 font-semibold text-indigo-600 whitespace-nowrap">${row.order_number || '-'} 
                                <div class="text-xs text-slate-600">Full Tour: ${fullTour}</div>
                                <div class="text-xs text-slate-600">Transfers: ${transferSpan}</div></td>
                                <td class="py-4 px-4 whitespace-nowrap"><div class="font-medium text-slate-800">${formattedRange || '-'}</div>
                                    <div class="text-xs text-slate-500">${days}</div></td>
                                <td class="py-4 px-4">
                                    <div class="font-medium text-slate-800">${row.guest_name}</div>
                                    <div class="text-xs text-slate-500 flex items-center gap-2 m-1">
                                        <span><i class="fa-solid fa-phone text-slate-400"></i> ${row.guest_mobile || '-'}</span>
                                    </div>
                                    <div class="text-xs text-slate-500">
                                        <i class="fa-solid fa-repl text-slate-400"></i> ${row.guest_email || '-'}
                                    </div>
                                </td>
                                <td class="py-4 px-4 whitespace-nowrap">
                                    <div class="text-slate-700 font-medium"><i class="fa-solid fa-car text-slate-500 mr-1"></i> ${row.vehicle_model || '-'}</div>
                                    ${
                                        row.driver_name 
                                        ? `<div class="text-xs text-emerald-600 font-medium mt-0.5">
                                                Driver: ${row.driver_name}
                                        </div>`
                                        : `<div class="text-xs text-amber-600 mt-0.5">
                                                Driver: <span class="text-amber-600 italic">Unassigned</span>
                                        </div>`
                                    }
                                </td>
                                <td class="py-4 px-4">
                                    <div class="grid grid-cols-2 gap-2">
                                        ${agreement}
                                        <!--a href="https://drive.google.com/file/d/19UX-WLQbKeysj4nbrhjnt5XOoq2FylpI/preview" target="_blank" rel="noopener" download class="px-2 py-0.5 bg-slate-100 text-slate-600 hover:bg-slate-200 rounded transition">Mileage</a>
                                        <a href="https://drive.google.com/file/d/1LBj6PElXf5OhqHPzZ8SjFZ7hGpT_U533/preview" target="_blank" rel="noopener" download="Mileage_Sheet.pdf" class="px-2 py-0.5 bg-slate-100 text-slate-600 hover:bg-slate-200 rounded transition">Shops</a>
                                        <button id="client-links" data-mobile="${row.guest_mobile}" class="mt-2 px-2 py-0.5 bg-green-100 text-green-600 hover:bg-indigo-100 rounded font-medium transition">📲 Send Client Links</button>
                                        <button id="driver-links" data-mobile="${row.driver_mobile}" class="mt-1 px-2 py-0.5 bg-green-100 text-green-600 hover:bg-indigo-100 rounded font-medium transition">📲 Send Driver Links</button-->
                                    </div>
                                </td>
                                <td class="py-4 px-4 text-right whitespace-nowrap">
                                    <div class="font-semibold text-slate-800">LKR ${parseFloat(tour_charge).toLocaleString()}</div>
                                    <div class="text-xs text-slate-500">Adv: ${parseFloat(row.income_advance).toLocaleString()} / Driver: ${parseFloat(row.expense_advance).toLocaleString()}</div>
                                </td>
                                <td class="py-4 px-4 text-center whitespace-nowrap">
                                    ${dropdownHtml}
                                </td>
                                <td class="py-4 px-4 text-right whitespace-nowrap">
                                    <div class="flex items-center justify-end gap-2">
                                        <button class="p-1.5 text-slate-500 hover:text-indigo-600 rounded-lg hover:bg-slate-100 transition edit-btn" title="Edit" data-booking='${rowJson}'>
                                            <i class="fa-solid fa-pen-to-square"></i>
                                        </button>
                                        <button class="p-1.5 text-slate-500 hover:text-slate-600 rounded-lg hover:bg-slate-100 transition" title="More Options">
                                            <i class="fa-solid fa-ellipsis-vertical"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>`;

                            cards += `<!-- Card -->
                                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 hover:border-emerald-300 transition-colors ${rowClass}">
                                    <div class="flex items-start justify-between border-b border-slate-100 pb-3 mb-3">
                                        <div>
                                            <div class="flex items-center space-x-2">
                                                <span class="text-xs font-bold text-emerald-700 bg-emerald-50 px-2.5 py-1 rounded-md border border-emerald-100">
                                                    ${row.order_number || '-'}
                                                </span>
                                                <span class="text-xs">
                                                    ${dropdownHtml}
                                                </span>
                                            </div>
                                            <h3 class="text-base font-bold text-slate-900 mt-2">${row.guest_name}</h3>
                                            <a href="https://wa.me/${row.guest_mobile || '-'}" class="text-xs text-emerald-600 font-medium hover:underline inline-flex items-center mt-0.5">
                                                <i class="fa-solid fa-phone text-[10px] mr-1"></i> ${row.guest_mobile || '-'}
                                            </a>
                                        </div>
                                    </div>

                                    <div class="grid grid-cols-2 gap-3 text-xs mb-4">
                                        <div class="bg-slate-50 p-2.5 rounded-xl border border-slate-100">
                                            <span class="text-slate-400 block font-medium mb-1"><i class="fa-regular fa-calendar-check mr-1 text-slate-500"></i> Schedule</span>
                                            <span class="font-semibold text-slate-700 block">${formattedRange || '-'}</span>
                                            <span class="text-slate-500 text-[11px]">${days} Days</span>
                                        </div>
                                        <div class="bg-slate-50 p-2.5 rounded-xl border border-slate-100">
                                            <span class="text-slate-400 block font-medium mb-1"><i class="fa-solid fa-car-side mr-1 text-slate-500"></i> Vehicle</span>
                                            <span class="font-semibold text-slate-700 block">${row.vehicle_model || '-'}</span>
                                            ${
                                                row.driver_name 
                                                ? `<span class="text-emerald-600 font-medium text-[11px]"><i class="fa-solid fa-user-check mr-1"></i>${row.driver_name}</span>`
                                                : `<span class="text-amber-600 font-medium text-[11px]"><i class="fa-solid fa-triangle-exclamation mr-1"></i>Unassigned</span>`
                                            }
                                        </div>
                                    </div>

                                    <div class="flex items-center justify-between pt-2 border-t border-slate-100">
                                        <div>
                                            <span class="text-[11px] text-slate-400 block uppercase tracking-wider font-medium">Total Charge</span>
                                            <span class="text-base font-black text-slate-900">LKR ${parseFloat(tour_charge).toLocaleString()}</span>
                                        </div>
                                        <div class="flex space-x-2">
                                            <button class="p-2 text-slate-600 hover:bg-slate-100 rounded-lg transition edit-btn" data-booking='${rowJson}'>
                                                <i class="fa-regular fa-pen-to-square"></i>
                                            </button>
                                            <button class="toggle-details-btn px-3 py-1.5 bg-emerald-50 text-emerald-700 hover:bg-emerald-100 rounded-lg text-xs font-semibold transition flex items-center space-x-1">
                                                <span>Details</span>
                                                <i class="fa-solid fa-chevron-down text-[10px] transition-transform duration-200"></i>
                                            </button>
                                        </div>
                                    </div>
                                    <!-- Slide Toggle Details Panel -->
                                    <div class="details-panel hidden mt-4 pt-4 border-t border-slate-100 space-y-3 text-xs">
                                        <!-- Client Advance -->
                                        <div class="bg-slate-50 p-3 rounded-xl border border-slate-100">
                                            <div class="flex justify-between items-center mb-1">
                                                <span class="font-bold text-slate-700"><i class="fa-solid fa-wallet text-emerald-600 mr-1.5"></i>Client Advance</span>
                                                <span class="font-bold text-slate-900">${parseFloat(row.income_advance).toLocaleString() || '-'}</span>
                                            </div>
                                        </div>

                                        <!-- Driver Advance -->
                                        <div class="bg-slate-50 p-3 rounded-xl border border-slate-100">
                                            <div class="flex justify-between items-center mb-1">
                                                <span class="font-bold text-slate-700"><i class="fa-solid fa-hand-holding-dollar text-emerald-600 mr-1.5"></i>Driver Advance</span>
                                                <span class="font-bold text-slate-900">${parseFloat(row.expense_advance).toLocaleString() || '-'}</span>
                                            </div>
                                        </div>
                                        <!-- Documents -->
                                        <div class="bg-slate-50 p-3 rounded-xl border border-slate-100">
                                            <span class="font-bold text-slate-700 block mb-2"><i class="fa-solid fa-folder-open text-emerald-600 mr-1.5"></i>Documents</span>
                                            <div class="grid grid-cols-2 gap-2">
                                                ${agreement}
                                                <a href="https://drive.google.com/file/d/19UX-WLQbKeysj4nbrhjnt5XOoq2FylpI/preview" target="_blank" rel="noopener" download class="bg-white p-2 rounded-lg border border-slate-200 flex items-center justify-between">
                                                <span class="text-slate-600 text-[11px] truncate"><i class="fa-solid fa-file-csv text-emerald-500 mr-1"></i>Mileage</span>
                                                <button class="text-emerald-600 text-[11px]"><i class="fa-solid fa-download"></i></button>
                                                </a>
                                                <a href="https://drive.google.com/file/d/1LBj6PElXf5OhqHPzZ8SjFZ7hGpT_U533/preview" target="_blank" rel="noopener" download="Mileage_Sheet.pdf" class="bg-white p-2 rounded-lg border border-slate-200 flex items-center justify-between">
                                                <span class="text-slate-600 text-[11px] truncate"><i class="fa-solid fa-store text-amber-500 mr-1"></i>Shops</span>
                                                <button class="text-emerald-600 text-[11px]"><i class="fa-solid fa-download"></i></button>
                                                </a>
                                                <button id="client-links" data-mobile="${row.guest_mobile}" class="bg-white p-2 rounded-lg border border-slate-200 flex items-center justify-between" fdprocessedid="gn1aj"><span class="text-slate-600 text-[11px] truncate">📲 Send Client Links</span></button>
                                                <button id="driver-links" data-mobile="${row.driver_mobile}" class="bg-white p-2 rounded-lg border border-slate-200 flex items-center justify-between" fdprocessedid="gn1aj"><span class="text-slate-600 text-[11px] truncate">📲 Send Driver Links</span></button>
                                            </div>
                                        </div>
                                    </div>
                                </div>`;
                        });

                        $('#inventoryCards').html(cards);
                        $('#inventoryTable').html(rows);

                    },
                    error: function(xhr, status, error) {
                        console.error('Fetch error:', error);
                    }
            
                });

                // Function to compute dashboard statistics from the bookings array
                function calculateDashboardStats(bookings) {
                    const today = new Date();
                    const currentYear = today.getFullYear();
                    const currentMonth = today.getMonth(); // 0-indexed (0 = Jan, 8 = Sep)

                    let totalBookings = bookings.length;
                    let currentMonthCount = 0;
                    let previousMonthCount = 0;
                    let ongoingCount = 0;
                    let upcomingCount = 0;
                    let assignedCount = 0;

                    const todayStr = today.toISOString().split('T')[0];

                    bookings.forEach(item => {
                        // Date parsing for month comparison (using tour_start_date or created date)
                        const startDate = new Date(item.created_at);
                        const itemYear = startDate.getFullYear();
                        const itemMonth = startDate.getMonth();

                        // Current Month Count
                        if (itemYear === currentYear && itemMonth === currentMonth) {
                            currentMonthCount++;
                        }
                        // Previous Month Count
                        else if (
                            (currentMonth === 0 && itemYear === currentYear - 1 && itemMonth === 11) ||
                            (itemYear === currentYear && itemMonth === currentMonth - 1)
                        ) {
                            previousMonthCount++;
                        }

                        // Ongoing / Upcoming status logic
                        if (item.tour_start_date <= todayStr && item.tour_end_date >= todayStr) {
                            ongoingCount++;
                        } else if (item.tour_start_date > todayStr) {
                            upcomingCount++;
                        }

                        // Driver Assignment logic
                        if (item.driver_name && item.driver_name.trim() !== '' && item.driver_name !== '-') {
                            assignedCount++;
                        }
                    });

                    // Calculate percentage growth rate
                    let percentChange = 0;
                    if (previousMonthCount > 0) {
                        percentChange = Math.round(((currentMonthCount - previousMonthCount) / previousMonthCount) * 100);
                    } else if (currentMonthCount > 0) {
                        percentChange = 100; // Default static fallback matching your target design if no prev month data exists
                    }

                    const sign = percentChange >= 0 ? '+' : '';
                    const growthText = `${sign}${percentChange}% this month`;

                    // Update DOM
                    $('#total-bookings').text(totalBookings.toLocaleString());
                    $('#bookings-growth').html(`<i class="fa-solid fa-arrow-${percentChange >= 0 ? 'up' : 'down'}"></i> ${growthText}`);
                    $('#upcoming-tours').text(upcomingCount);
                    $('#ongoing-tours').text(ongoingCount);
                    $('#assigned-drivers').text(`${assignedCount} / ${totalBookings}`);
                    $('#unassigned-drivers-text').text(`${totalBookings - assignedCount} Unassigned`);
                }
            }

            let vehicleData = {};
            let exchangeRates = {};

            // Fetch XML Data via PHP
            $.ajax({
                url: 'get_rates',
                type: 'GET',
                dataType: 'json',
                success: function(response) {
                    if (response.status === 'success') {
                        vehicleData = response.vehicles;
                        exchangeRates = response.exchange_rates;

                        let vehicleOptionCount = $('#vehicle_model option').length;
                        if(vehicleOptionCount == 1){
                            // Populate Vehicle Dropdown
                            $.each(vehicleData, function(key, val) {
                                $('#vehicle_model').append(new Option(key, key));
                                $('#filter-vehicle').append(new Option(key, key));
                            });
                        }

                        let filterVehicleOptionCount = $('#filter-vehicle option').length;
                        if(filterVehicleOptionCount == 1){
                            // Populate Vehicle Dropdown
                            $.each(vehicleData, function(key, val) {
                                $('#filter-vehicle').append(new Option(key, key));
                            });
                        }
                    } else {
                        alert('Error loading XML data');
                    }
                }
            });

            // 1. Add Dynamic Financial Package Row
            function addPackageRow(date = '', title = '', details = '', amount = '') {
                let html = `<div class="form-group package-row grid grid-cols-1 sm:grid-cols-12 gap-2 text-xs items-center bg-slate-50/80 p-2.5 rounded-lg border border-slate-200">
                        <div class="sm:col-span-2">
                            <input type="date" name="drop_date[]" value="${date}" class="w-full border border-slate-300 focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 rounded-lg px-2.5 py-1.5 text-slate-800 outline-none bg-white transition">
                        </div>
                        <div class="sm:col-span-3">
                            <input type="text" name="drop_title[]" placeholder="Title (e.g., Airport to Kandy )" value="${title}" class="w-full border border-slate-300 focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 rounded-lg px-2.5 py-1.5 text-slate-800 outline-none bg-white transition">
                        </div>
                        <div class="sm:col-span-4">
                            <input type="text" name="drop_details[]" placeholder="Details" value="${details}" class="w-full border border-slate-300 focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 rounded-lg px-2.5 py-1.5 text-slate-800 outline-none bg-white transition">
                        </div>
                        <div class="sm:col-span-2">
                            <input type="number" step="0.01" name="drop_charge[]" placeholder="Amount" value="${amount}" class="w-full border border-slate-300 focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 rounded-lg px-2.5 py-1.5 text-slate-800 outline-none bg-white font-semibold transition">
                        </div>
                        <div class="sm:col-span-1 flex justify-end">
                            <button type="button" class="btn-remove-row text-red-500 hover:text-white hover:bg-red-500 w-7 h-7 rounded-lg transition duration-150 flex items-center justify-center font-bold text-base leading-none">×</button>
                        </div>
                    </div>`;
                $('#packageSummaryContainer').append(html);
            }

            // Add initial row on open
            $('#addPackageRowBtn').click(function() { addPackageRow(); });

            // Remove row event
            $(document).on('click', '.btn-remove-row', function() {
                $(this).closest('.package-row').remove();
            });

            // Function to append a new Flight/Schedule row
            function addFlightRow(scheduleFrom = '', scheduleDate = '', scheduleTime = '') {
                let html = `
                    <div class="flight-row gap-4 grid grid-cols-1 items-center sm:grid-cols-12 text-xs">
                        <div class="sm:col-span-4">
                            <input type="text" name="schedule_from[]" placeholder="e.g. CMB Airport / UL-504" value="${scheduleFrom}" class="w-full border border-slate-300 focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 rounded-lg px-2.5 py-1.5 text-slate-800 outline-none bg-white transition">
                        </div>
                        <div class="sm:col-span-4">
                            <input type="date" name="schedule_date[]" value="${scheduleDate}" class="w-full border border-slate-300 focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 rounded-lg px-2.5 py-1.5 text-slate-800 outline-none bg-white transition">
                        </div>
                        <div class="sm:col-span-3">
                            <input type="time" name="schedule_time[]" value="${scheduleTime}" class="w-full border border-slate-300 focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 rounded-lg px-2.5 py-1.5 text-slate-800 outline-none bg-white transition">
                        </div>
                        <div class="sm:col-span-1 flex justify-end">
                            <button type="button" class="btn-remove-flight-row text-red-500 hover:text-white hover:bg-red-500 w-7 h-7 rounded-lg transition duration-150 flex items-center justify-center font-bold text-base leading-none">×</button>
                        </div>
                    </div>`;
                $('#flightScheduleContainer').append(html);
            }

            // Click event to add a new row
            $('#addFlightRowBtn').click(function() {
                addFlightRow();
            });

            // Event delegation to handle row removal
            $(document).on('click', '.btn-remove-flight-row', function() {$(this).closest('.flight-row').remove();
            });

            $(document).on('click', '.toggle-details-btn', function() {
                // Find nearest details panel (works for both mobile cards and table rows)
                let panel = $(this).closest('.bg-white, tr').next('.details-panel');
                
                if (panel.length === 0) {
                    panel = $(this).closest('.bg-white').find('.details-panel');
                }

                // Toggle visibility with slide animation
                panel.slideToggle(200);

                // Rotate chevron icon
                const icon = $(this).find('.fa-chevron-down');
                icon.toggleClass('rotate-180');
            });

            // Modal Controls
            $('#openModalBtn').click(function() { $('#bookingForm')[0].reset(); $('#bookingModal').show(); });
            $('#closeModalBtn, #closeModalBtn2').click(function() { $('#bookingForm')[0].reset(); $('#bookingModal').hide(); });

            // Form Submit via AJAX
            $('#bookingForm').on('submit', function(e) {
                e.preventDefault();

                let $submitButton =$('.bookingForm-submit');

                // Prevent duplicate submissions if already disabled
                if ($submitButton.prop('disabled')) {
                    return false;
                }

                // Disable button immediately
                $submitButton.prop('disabled', true);$submitButton.find('span').text('Processing...');

                // Method A: Sync TinyMCE back to the original <textarea> element
                tinymce.triggerSave();

                let formdata = $(this).serialize();
                let params = new URLSearchParams(formdata);
                let status = $("#status").val();

                // Helper function to turn HTML into clean plain text for Google Docs/Apps Script
                function formatHtmlToPlainText(htmlString) {
                    if (!htmlString) return '';
                    let formatted = htmlString
                        .replace(/<br\s*[\/]?>/gi, '\n')
                        .replace(/<\/p>/gi, '\n')
                        .replace(/&nbsp;/gi, ' ');
                    let temp = document.createElement('div');
                    temp.innerHTML = formatted;
                    return temp.textContent.trim();
                }

                // Helper function to save directly to Database via AJAX
                function saveBooking(formDataToSave) {
                    $.post('ajax_handler?action=save', formDataToSave, function(res) {
                        let response = (typeof res === 'object') ? res : JSON.parse(res);
                        if (response.status === 'success') {
                            $('#bookingForm')[0].reset();
                            $('#bookingModal').hide();
                            loadBookings();
                        } else {
                            alert('Error saving record: ' + response.message);
                        }
                    })
                    .fail(function(xhr, status, error) {
                        console.error('AJAX Error:', error);
                        alert('An error occurred while saving the booking.');
                    })
                    .always(function() {
                        // Re-enable button
                        $submitButton.prop('disabled', false);$submitButton.find('span').text('Save Booking');
                    });
                }

                // Check if status requires Google Apps Script document generation
                if (status === 'Upcoming') {
                    $submitButton.find('span').text('Generating Documents...');

                    let tourChargeLKR = params.get('tour_charge');

                    if (tourChargeLKR) {
                        tourChargeLKR = tourChargeLKR.replace(/\.00$/, '');
                    }

                    var tourChargeUSD = Math.round(tourChargeLKR / exchangeRates.USD);
                    var tourChargeGBP = Math.round(tourChargeLKR / exchangeRates.GBP);
                    
                    var tourAdvaceLKR = params.get('income_advance');
                    var tourChargeBalanceLKR = '';
                    var tourChargeBalanceUSD = '';
                    var tourChargeBalanceGBP = '';

                    if(tourAdvaceLKR){
                        tourAdvaceLKR = tourAdvaceLKR.replace(/\.00$/, '');
                        tourChargeBalanceLKR = tourChargeLKR - tourAdvaceLKR;
                        tourChargeBalanceUSD = Math.round(tourChargeBalanceLKR / exchangeRates.USD);
                        tourChargeBalanceGBP = Math.round(tourChargeBalanceLKR / exchangeRates.GBP);
                    }

                    // Gather dynamic rows from form
                    var transfers = [];
                    $('.package-row').each(function() {
                        var date = $(this).find('input[name="drop_date[]"]').val();
                        var title = $(this).find('input[name="drop_title[]"]').val();
                        var details = $(this).find('input[name="drop_details[]"]').val();
                        var amountLKR = $(this).find('input[name="drop_charge[]"]').val();
                        var amountUSD = Math.round(amountLKR / exchangeRates.USD);
                        var amountGBP = Math.round(amountLKR / exchangeRates.GBP);

                        if (title || amountLKR) {
                            transfers.push({
                                date: date,
                                title: title,
                                details: details,
                                amountLKR: amountLKR,
                                amountUSD: amountUSD,
                                amountGBP: amountGBP
                            });
                        }
                    });

                    // Gather dynamic rows from Flight Schedule
                    var flight_details = [];
                    $('.flight-row').each(function() {

                        var schedule_from = $(this).find('input[name="schedule_from[]"]').val();
                        var schedule_date = $(this).find('input[name="schedule_date[]"]').val();
                        var schedule_time = $(this).find('input[name="schedule_time[]"]').val();

                        if (schedule_from || schedule_date) {
                            flight_details.push({
                                schedule_from: schedule_from,
                                schedule_date: schedule_date,
                                schedule_time: schedule_time
                            });
                        }
                    });

                    // Get clean plain text for Google Apps Script document generation
                    let rawItineraryHtml = params.get('itinerary') || '';
                    let cleanItineraryText = formatHtmlToPlainText(rawItineraryHtml);

                    // Get clean plain text for Google Apps Script document generation
                    let rawCustomerRequestsHtml = params.get('customer_requests') || '';
                    let cleanCustomerRequestsText = formatHtmlToPlainText(rawCustomerRequestsHtml);

                    // Build payload for Google Apps Script
                    let payload = {
                        agreementID: params.get('agreement_id'),
                        pagingID: params.get('paging_id'),
                        bookingRef: params.get('order_number'),
                        guest_name: params.get('guest_name'),
                        paging_name: params.get('paging_name'),
                        adults: params.get('adults'),
                        children: params.get('children'),
                        guest_mobile: params.get('guest_mobile'),
                        guest_email: params.get('guest_email'),
                        tour_start_date: params.get('tour_start_date'),
                        tour_end_date: params.get('tour_end_date'),
                        tour_title: params.get('tour_title'),
                        vehicle_model: (params.get('vehicle_model') === 'SUV Mini' || params.get('vehicle_model') === 'SUV New') ? 'SUV' : params.get('vehicle_model'),
                        mileage_limit: params.get('mileage_limit'),
                        extra_mileage_charge: params.get('extra_mileage_charge'),
                        tour_charge: tourChargeLKR,
                        usd: tourChargeUSD,
                        gbp: tourChargeGBP,
                        tour_advace_LKR: tourAdvaceLKR,
                        tour_charge_balance_LKR: tourChargeBalanceLKR,
                        tour_charge_balance_USD: tourChargeBalanceUSD,
                        tour_charge_balance_GBP: tourChargeBalanceGBP,
                        pickup_from: params.get('pickup_from'),
                        pickup_date: params.get('pickup_date'),
                        pickup_time: params.get('arrival_time'),                        
                        flight_details: flight_details,
                        transfers: transfers,
                        itinerary: cleanItineraryText,
                        customer_requests: cleanCustomerRequestsText,
                        driver_name: params.get('driver_name'),
                        driver_mobile: params.get('driver_mobile'),
                        payment_options: params.get('payment_options')
                    };
                    
                    let scriptURL = 'https://script.google.com/macros/s/AKfycbxlgA3xrX8HKT4BmFHEP25vB5sRyg10KcSN37z5YqbdyMvUS6eXe93yBSWZ27ybhAJS/exec';

                    fetch(scriptURL, {
                        method: 'POST',
                        headers: { 'Content-Type': 'text/plain;charset=utf-8' },
                        body: JSON.stringify(payload)
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.result === 'success') {
                            let links = `<a id="agreement-doc" href="${data.docUrl}" target="_blank" rel="noopener" class="agreement-doc bg-white p-2 rounded-lg border border-slate-200 flex items-center justify-between"><span class="text-slate-600 text-[11px] truncate"><i class="fa-solid fa-file-pdf text-red-500 mr-1"></i>Agreement</span><button class="text-emerald-600 text-[11px]"><i class="fa-solid fa-download"></i></button></a><a id="agreement-pdf" data-docid="${data.agreement_file_id}" href="${data.pdfUrl}" target="_blank" rel="noopener" class="bg-white p-2 rounded-lg border border-slate-200 flex items-center justify-between"><span class="text-slate-600 text-[11px] truncate"><i class="fa-solid fa-file-pdf text-red-500 mr-1"></i>Agreement</span><button class="text-emerald-600 text-[11px]"><i class="fa-solid fa-download"></i></button></a> <a id="paging-pdf" data-docid="${data.paging_file_id}" href="${data.pagingUrl}" target="_blank" rel="noopener" class="bg-white p-2 rounded-lg border border-slate-200 flex items-center justify-between"><span class="text-slate-600 text-[11px] truncate"><i class="fa-solid fa-file-image text-blue-500 mr-1"></i>Paging</span><button class="text-emerald-600 text-[11px]"><i class="fa-solid fa-download"></i></button></a>`;

                            // Append agreement links to FormData
                            formdata += '&agreement_link=' + encodeURIComponent(links);

                            // Save to database
                            saveBooking(formdata);
                        } else {
                            alert('Error creating document: ' + data.error);
                            $submitButton.prop('disabled', false);$submitButton.find('span').text('Save Booking');
                        }
                    })
                    .catch(err => {
                        console.error('Fetch error:', err);
                        alert('An error occurred while contacting the document generation script.');
                        $submitButton.prop('disabled', false);$submitButton.find('span').text('Save Booking');
                    });

                } else {
                    // Status is NOT 'Upcoming' -> Skip Google Apps Script and save directly
                    saveBooking(formdata);
                }
            });

            // Populate Modal Form when Edit Button is clicked
            $(document).on('click', '.edit-btn', function() {

                $('#agreement_id').val('');
                $('#paging_id').val('');
                $('.bookingForm-submit').find('span').text('Save Booking');

                let editBtn = $(this);
                let booking = $(this).data('booking');

                $('#modalTitle').text('Edit Booking ' + (booking.order_number || booking.id));
                $('#booking_id').val(booking.id);
                $('#packageSummaryContainer .package-row').remove();
                
                // Populate form inputs by matching input [name] with data keys
                $.each(booking, function(key, value) {
                    
                    $(`[name="${key}"]`).val(value);

                    if(key == 'agreement_link'){

                        // 1. Guard against null, undefined, or empty values
                        if (!value) return;
                        let htmlString = (Array.isArray(value) ? value[0] : value).trim();

                        // Safely parse into jQuery DOM elements
                        let $html = $($.parseHTML(htmlString));

                        // Extract the values by ID
                        let agreementFileId = $html.filter('#agreement-pdf').attr('data-docid');
                        let pagingFileId    = $html.filter('#paging-pdf').attr('data-docid');

                        // Populate your inputs
                        $('#agreement_id').val(agreementFileId);
                        $('#paging_id').val(pagingFileId);
                    }

                    if(key == 'itinerary'){
                        tinymce.get('itinerary').setContent(value || '');
                    }

                    if(key == 'customer_requests'){
                        tinymce.get('customer_requests').setContent(value || '');
                    }

                    if(key == 'transfers'){
                        if (value) {
                            let data = typeof value === 'string' ? JSON.parse(value) : value;
                            
                            $.each(data, function(index, item) {
                                addPackageRow(item.date, item.title, item.details, item.charge);
                            });
                        }
                    }

                    if(key == 'status'){
                        let selectedOption = value;
                        $('select[name="status"]').val(selectedOption).change();
                    }
                    
                });

                let vehicle = $('#vehicle_model').val();
                
                $('#driver_list').empty();
                
                // Populate Driver Dropdown
                if(vehicle){
                    $.each(vehicleData[vehicle].drivers, function(key, val) {
                        $('#driver_list').append(
                            $('<option>', {
                                value: val.name
                            })
                        );
                    });
                }

                $('#bookingModal').show();
            });

            // Reset Modal Title and Fields when clicking "Add New Booking"
            $('#openModalBtn').click(function() { 
                $('#modalTitle').text('Add Booking');
                $('#booking_id').val('');
                $('#agreement_id').val(''); 
                $('#paging_id').val(''); 
                $('#bookingForm')[0].reset(); 
                $('#packageSummaryContainer .package-row').remove();
                $('#flightScheduleContainer .flight-row').remove();
                $('.bookingForm-submit').find('span').text('Save Booking');
                $('#total_vehicle_cost').val('');
                //$('#calculated_profit').val('0.00');
                //addPackageRow();

                // Fetch dynamic Order Number from server
                $.getJSON('ajax_handler?action=get_next_order_number', function(res) {
                    if (res.status === 'success') {
                        $('input[name="order_number"]').val(res.order_number);
                    } else {
                        // Fallback generation if AJAX request fails
                        let today = new Date();
                        let yyyy = today.getFullYear();
                        let mm = String(today.getMonth() + 1).padStart(2, '0');
                        let dd = String(today.getDate()).padStart(2, '0');
                        $('input[name="order_number"]').val(`#BKG-${yyyy}${mm}${dd}01`);
                    }
                });

                $('#bookingModal').show();
            });

            // Trigger recalculations on input change
            $('#tour_start_date, #tour_end_date').on('input change', function(e) {
                calculateAll();
            });

            $(document).on('change', '#vehicle_model', function(e) {
                calculateAll();
                
                let vehicle = $(this).val();
                let totalDays = $('#tour_days').val();
                let mileageLimit = $('#mileage_limit').val();
                let mileageCharge = $('#extra_mileage_charge').val();
                let dailyBata = vehicleData[vehicle].bata;
                let dailyAccommodation = vehicleData[vehicle].accommodation;
                let totalBata = totalDays > 0 ? (dailyBata * totalDays) : 0;
                let totalAccommodation = totalDays > 0 ? (dailyAccommodation * (totalDays - 1)) : 0;
                let ticketParkingValue = 4000;

                let vehicleBaseCost = (mileageLimit * mileageCharge);

                // Total LKR calculation
                let totalVehicleCost = vehicleBaseCost + totalBata + totalAccommodation + ticketParkingValue;
                
                $('#total_vehicle_cost').val(totalVehicleCost);

                $('#driver_list').empty();
                
                // Populate Driver Dropdown
                $.each(vehicleData[vehicle].drivers, function(key, val) {
                    $('#driver_list').append(
                        $('<option>', {
                            value: val.name
                        })
                    );
                });
                
            });

            $(document).on('change', '#driver_name', function(e) {
                let vehicle = $('#vehicle_model').val();
                let driver = $(this).val();
                
                $.each(vehicleData[vehicle].drivers, function(key, val) {
                    if(val.name == driver){
                        $('#driver_mobile').val(val.mobile);
                    }
                });
            });

            function calculateAll(id) {
                let start = new Date($('#tour_start_date').val());
                let end = new Date($('#tour_end_date').val());
                let tourDays = $('#tour_days').val();
                let diffDays = $('#tour_days').val();

                if (start && end && end >= start) {
                    let diffTime = Math.abs(end - start);
                    diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24)) + 1; 
                    $('#tour_days').val(diffDays);
                }

                // Vehicle Related Rates
                let selectedVehicle = $('#vehicle_model').val();
                let extraRate = 0;

                if (selectedVehicle && vehicleData[selectedVehicle]) {
                    extraRate = vehicleData[selectedVehicle].extra_mileage_rate;
                }
                
                $('#extra_mileage_charge').val(extraRate);

                let extra = (selectedVehicle && selectedVehicle == 'Mini Bus') ? 0 : 200;
                let maxMileage = diffDays > 0 ? (100 * diffDays) + extra : 0;
                $('#mileage_limit').val(maxMileage);

                let vehicleType = (selectedVehicle === 'SUV Mini' || selectedVehicle === 'SUV New') ? 'SUV' : selectedVehicle;

                let packageName = (tourDays && vehicleType) ? `${tourDays}-Day Private ${vehicleType} Rental` : '';
                $('#tour_title').val(packageName);
                
            }

            $(document).on('click', '#client-links', function(){
                let mobile = $(this).attr('data-mobile');
                let link = $('#agreement-pdf').attr('href');
                let docListText = `${link}\n`;
                let header = `Hello! Here are your formal Tour Agreement for your Booking:\n\n`;

                let fullMessage = header + docListText;

                // Open WhatsApp
                let whatsappUrl = `intent://send?phone=${mobile}&text=${encodeURIComponent(fullMessage)}#Intent;scheme=whatsapp;package=com.whatsapp.w4b;end`;
                window.open(whatsappUrl, '_blank');
            });

            $(document).on('click', '#driver-links', function(){
                let mobile = $(this).attr('data-mobile');
                let agreement = $(this).siblings('#agreement-pdf').attr('href');
                let paging = $(this).siblings('#paging-pdf').attr('href');
                let mileage = 'https://drive.google.com/file/d/19UX-WLQbKeysj4nbrhjnt5XOoq2FylpI/preview';
                let shops = 'https://drive.google.com/file/d/1LBj6PElXf5OhqHPzZ8SjFZ7hGpT_U533/preview';

                // Build array of text lines
    let lines = [
        "Hi, here are all the documents for next Tour:",
        "",
        "• *Agreement:* " + agreement,
        "",
        "• *Paging:* " + paging,
        "",
        "• *Mileage:* " + mileage,
        "",
        "• *Shops:* " + shops
    ];

    // Join with %0A directly to force URL newline encoding
    let encodedMessage = lines.map(line => encodeURIComponent(line)).join('%0A');

    // Launch WhatsApp
    let whatsappUrl = "intent://send?phone=" + mobile + "&text=" + encodedMessage + "#Intent;scheme=whatsapp;package=com.whatsapp.w4b;end";
    window.open(whatsappUrl, '_blank');
            });


            // TinyMCE Initialization 
            tinymce.init({
                selector: '#itinerary, #customer_requests',
                height: 250,
                menubar: false,
                plugins: [
                'advlist', 'autolink', 'lists', 'link', 'charmap', 'preview',
                'searchreplace', 'visualblocks', 'code', 'fullscreen',
                'insertdatetime', 'table', 'code', 'help', 'wordcount'
                ],
                toolbar: 'undo redo | blocks | ' +
                'bold italic backcolor | alignleft aligncenter ' +
                'alignright alignjustify | bullist numlist outdent indent | ' +
                'removeformat | help',
                content_style: 'body { font-family:Inter,sans-serif; font-size:14px }',
                branding: false,
                promotion: false
            });
        });
    </script>
</body>
</html>