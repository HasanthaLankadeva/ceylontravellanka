<?php
require_once 'auth.php';
requireLogin();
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
  <?php
      $activePage = 'reminders';
      include __DIR__ . '/includes/sidebar.php';
  ?>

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
      <?php
          include __DIR__ . '/includes/reminder_model.php';
      ?>

  </div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="<?= BASE_URL ?>admin/js/globle.js"></script>

</body>
</html>