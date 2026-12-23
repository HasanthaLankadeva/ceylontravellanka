<?php
require_once 'auth.php';
requireLogin();
require_once __DIR__ . '/../config/config.php';

// Validate ?date=YYYY-MM-DD (fallback to today)
$dateParam = $_GET['date'] ?? date('Y-m-d');
$dt = DateTime::createFromFormat('Y-m-d', $dateParam);
if (!$dt || $dt->format('Y-m-d') !== $dateParam) {
    $dt = new DateTime();
    $dateParam = $dt->format('Y-m-d');
}

$prevDate = (clone $dt)->modify('-1 day')->format('Y-m-d');
$nextDate = (clone $dt)->modify('+1 day')->format('Y-m-d');
$displayDate = $dt->format('l, F j, Y');
$queryMonth = (int)$dt->format('n');
$queryYear  = (int)$dt->format('Y');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Daily Schedule - <?= htmlspecialchars($displayDate) ?> | Ceylon Travel Lanka</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <style>
    body { font-family: 'Inter', sans-serif; }
  </style>
</head>
<body class="bg-slate-100 font-sans text-slate-800 flex h-screen overflow-hidden">

  <!-- MOBILE OVERLAY BACKDROP -->
  <div id="sidebarBackdrop" class="fixed inset-0 bg-slate-900/50 z-30 hidden md:hidden transition-opacity"></div>

  <!-- SIDEBAR NAVIGATION -->
  <?php
    $activePage = 'calendar';
    include __DIR__ . '/includes/sidebar.php';
  ?>

  <!-- MAIN CONTENT -->
  <div class="flex-1 flex flex-col h-full overflow-y-auto w-full min-w-0">

    <!-- Header -->
    <header class="bg-white border-b border-slate-200 sticky top-0 z-20 shadow-sm">
      <div class="px-4 sm:px-6 h-16 flex items-center justify-between gap-2">
        <div class="flex items-center gap-3 min-w-0">
          <button id="mobileSidebarToggle" class="md:hidden p-2 text-slate-600 hover:text-slate-900 rounded-lg focus:bg-slate-100 shrink-0">
            <i class="fa-solid fa-bars text-xl"></i>
          </button>
          <div class="min-w-0">
            <h2 class="text-sm sm:text-base font-bold text-slate-800 leading-tight truncate">Daily Schedule</h2>
            <p class="text-[11px] sm:text-xs text-slate-500 hidden sm:block"><?= htmlspecialchars($displayDate) ?></p>
          </div>
        </div>
        <div class="flex items-center gap-2 sm:gap-4 shrink-0">
          <?php include __DIR__ . '/includes/actions_bar.php'; ?>
        </div>
      </div>
    </header>

    <main class="p-4 sm:p-6 space-y-5 max-w-6xl w-full mx-auto">

      <!-- Navigation & Date Bar -->
      <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div class="flex items-center justify-between sm:justify-start gap-3">
          <a href="<?= BASE_URL ?>admin/calendar"
             class="inline-flex items-center gap-2 px-3 py-2 text-xs sm:text-sm font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-lg transition shrink-0">
            <i class="fa-solid fa-arrow-left"></i>
            <span>Calendar</span>
          </a>
          <div class="text-right sm:text-left">
            <h1 class="text-base sm:text-lg font-bold text-slate-900 leading-tight"><?= htmlspecialchars($dt->format('M j, Y')) ?></h1>
            <p class="text-xs text-slate-500"><?= htmlspecialchars($dt->format('l')) ?></p>
          </div>
        </div>

        <div class="grid grid-cols-2 sm:flex items-center gap-2">
          <a href="day_view?date=<?= $prevDate ?>"
             class="inline-flex items-center justify-center gap-1.5 px-3 py-2 text-xs sm:text-sm font-medium text-slate-700 bg-white border border-slate-200 hover:bg-slate-50 rounded-lg transition">
            <i class="fa-solid fa-chevron-left text-xs"></i>
            <span>Prev Day</span>
          </a>
          <a href="day_view?date=<?= $nextDate ?>"
             class="inline-flex items-center justify-center gap-1.5 px-3 py-2 text-xs sm:text-sm font-medium text-slate-700 bg-white border border-slate-200 hover:bg-slate-50 rounded-lg transition">
            <span>Next Day</span>
            <i class="fa-solid fa-chevron-right text-xs"></i>
          </a>
        </div>
      </div>

      <!-- Filter Pills -->
      <div class="flex flex-wrap items-center gap-2">
        <button type="button" data-filter="all" class="filter-pill px-3 py-1.5 rounded-full text-xs font-semibold bg-indigo-600 text-white transition">
          All (<span id="countAll">0</span>)
        </button>
        <button type="button" data-filter="start" class="filter-pill px-3 py-1.5 rounded-full text-xs font-semibold bg-white border border-slate-200 text-slate-600 hover:bg-emerald-50 hover:text-emerald-700 transition">
          Tour Starts (<span id="countStart">0</span>)
        </button>
        <button type="button" data-filter="transfer" class="filter-pill px-3 py-1.5 rounded-full text-xs font-semibold bg-white border border-slate-200 text-slate-600 hover:bg-amber-50 hover:text-amber-800 transition">
          Transfers (<span id="countTransfer">0</span>)
        </button>
        <button type="button" data-filter="end" class="filter-pill px-3 py-1.5 rounded-full text-xs font-semibold bg-white border border-slate-200 text-slate-600 hover:bg-rose-50 hover:text-rose-700 transition">
          Tour Ends (<span id="countEnd">0</span>)
        </button>
        <button type="button" data-filter="unassigned" class="filter-pill px-3 py-1.5 rounded-full text-xs font-semibold bg-white border border-slate-200 text-slate-600 hover:bg-rose-50 hover:text-rose-700 transition">
          Unassigned (<span id="countUnassigned">0</span>)
        </button>
      </div>

      <!-- Loading State -->
      <div id="loadingState" class="bg-white rounded-2xl border border-slate-200 p-10 text-center text-sm text-slate-400">
        <i class="fa-solid fa-spinner fa-spin mr-2"></i> Loading bookings for <?= htmlspecialchars($displayDate) ?>...
      </div>

      <!-- Cards Container (No Horizontal Scroll) -->
      <div id="dayEventsContainer" class="grid grid-cols-1 lg:grid-cols-2 gap-4 hidden"></div>

      <!-- Empty State -->
      <div id="emptyState" class="hidden bg-white rounded-2xl border border-slate-200 p-10 text-center">
        <div class="w-12 h-12 rounded-full bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-3">
          <i class="fa-regular fa-calendar-xmark text-xl"></i>
        </div>
        <h3 class="text-sm font-bold text-slate-700">No bookings scheduled</h3>
        <p class="text-xs text-slate-500 mt-1">There are no tour starts, transfers, or tour ends on <?= htmlspecialchars($dt->format('M j, Y')) ?>.</p>
      </div>

    </main>
  </div>

  <?php include __DIR__ . '/includes/reminder_model.php'; ?>

  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <script src="<?= BASE_URL ?>admin/js/globle.js"></script>
  <script>
    $(document).ready(function () {
      const targetDate = '<?= $dateParam ?>';
      let dayItems = [];

      function esc(str) {
        return $('<div>').text(str || '').html();
      }

      function phoneLink(num) {
        if (!num || !num.trim()) return '<span class="text-slate-400">-</span>';
        const clean = num.replace(/[^0-9]/g, '');
        return `
          <a href="https://wa.me/${clean}" target="_blank" rel="noopener"
             class="inline-flex items-center gap-1.5 text-emerald-700 hover:underline font-medium break-all">
            <span>${esc(num)}</span>
            <span class="text-[10px] bg-emerald-100 text-emerald-700 px-1.5 py-0.5 rounded font-semibold shrink-0">WhatsApp</span>
          </a>`;
      }

      function buildCard(item) {
        const t = item.tour;
        const borderMap = {
          start: 'border-l-emerald-500',
          transfer: 'border-l-amber-400',
          end: 'border-l-rose-500'
        };
        const badgeMap = {
          start: 'bg-emerald-50 text-emerald-700 border-emerald-200',
          transfer: 'bg-amber-50 text-amber-800 border-amber-200',
          end: 'bg-rose-50 text-rose-700 border-rose-200'
        };

        const orderNo = t.order_number || t.booking_ref || '-';
        const orderLink = `<?= BASE_URL ?>admin/?search=${encodeURIComponent(t.order_number || '')}`;
        const guestContact = (t.guest_mobile || t.mobile || t.guest_phone || t.phone || '').trim();
        const guestEmail = (t.guest_email || t.email || '').trim();
        const contactHtml = guestContact
          ? phoneLink(guestContact)
          : (guestEmail ? `<a href="mailto:${esc(guestEmail)}" class="text-indigo-600 hover:underline break-all">${esc(guestEmail)}</a>` : '<span class="text-slate-400">-</span>');

        const driverMobile = (t.driver_mobile || '').trim();
        const driverName = t.driver_name || 'Unassigned';
        const driverClass = driverName === 'Unassigned' ? 'text-rose-600 font-semibold' : 'text-slate-800 font-medium';

        const notesHtml = t.special_notes
          ? `<div class="mt-3 bg-amber-50 border-l-4 border-amber-400 p-3 rounded-r-lg text-xs text-amber-900">
               <div class="font-semibold text-amber-800 mb-0.5"><i class="fa-solid fa-triangle-exclamation mr-1"></i> Special Notes</div>
               <div class="leading-relaxed">${esc(t.special_notes)}</div>
             </div>`
          : '';

        const isUnassigned = !t.driver_name || t.driver_name.trim() === '' || t.driver_name.trim().toLowerCase() === 'unassigned';

        return `
          <div class="event-card bg-white rounded-2xl border border-slate-200 border-l-4 ${borderMap[item.kind]} shadow-sm p-4 sm:p-5 flex flex-col justify-between" data-kind="${item.kind}" data-unassigned="${isUnassigned ? '1' : '0'}">
            <div>
              <!-- Card Header -->
              <div class="flex items-start justify-between gap-2 pb-3 border-b border-slate-100">
                <div class="min-w-0">
                  <span class="inline-flex px-2 py-0.5 text-[11px] font-semibold rounded-md border ${badgeMap[item.kind]} mb-1.5">
                    ${esc(item.label)}
                  </span>
                  <h3 class="text-sm sm:text-base font-bold text-slate-900 leading-snug break-words">
                    ${esc(item.title)}
                  </h3>
                </div>
                <a href="${orderLink}" class="text-xs font-mono font-semibold text-indigo-600 hover:underline shrink-0">
                  ${esc(orderNo)}
                </a>
              </div>

              <!-- Card Details (Stacks cleanly on mobile) -->
              <div class="mt-3 grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs sm:text-sm">
                <div>
                  <p class="text-[11px] uppercase font-semibold text-slate-400">Guest</p>
                  <p class="font-medium text-slate-800">${esc(t.guest_name || '-')}</p>
                </div>
                <div>
                  <p class="text-[11px] uppercase font-semibold text-slate-400">Vehicle</p>
                  <p class="font-medium text-slate-800">${esc(t.vehicle_model || '-')}</p>
                </div>
                <div>
                  <p class="text-[11px] uppercase font-semibold text-slate-400">Guest Contact</p>
                  <div>${contactHtml}</div>
                </div>
                <div>
                  <p class="text-[11px] uppercase font-semibold text-slate-400">Dates</p>
                  <p class="font-medium text-slate-700">${esc(item.dates)}</p>
                </div>
                <div>
                  <p class="text-[11px] uppercase font-semibold text-slate-400">Driver</p>
                  <p class="${driverClass}">${esc(driverName)}</p>
                </div>
                <div>
                  <p class="text-[11px] uppercase font-semibold text-slate-400">Driver Mobile</p>
                  <div>${phoneLink(driverMobile)}</div>
                </div>
              </div>

              ${notesHtml}
            </div>
          </div>
        `;
      }

      function renderItems(filter = 'all') {
        const $container = $('#dayEventsContainer');
        $container.empty();

        const filtered = filter === 'all'
            ? dayItems
            : (filter === 'unassigned'
                ? dayItems.filter(i => i.unassigned)
                : dayItems.filter(i => i.kind === filter));
        if (filtered.length === 0) {
          $container.addClass('hidden');
          $('#emptyState').removeClass('hidden');
          return;
        }

        $('#emptyState').addClass('hidden');
        $container.removeClass('hidden');
        filtered.forEach(item => $container.append(buildCard(item)));
      }

      // Fetch month's tours using your existing endpoint and filter to targetDate
      $.ajax({
        url: 'get_tours',
        type: 'GET',
        data: { month: <?= $queryMonth ?>, year: <?= $queryYear ?> },
        dataType: 'json',
        success: function (response) {
          $('#loadingState').addClass('hidden');
          if (response.status !== 'success' || !Array.isArray(response.data)) {
            $('#emptyState').removeClass('hidden');
            return;
          }

          let cStart = 0, cTransfer = 0, cEnd = 0, cUnassigned = 0;

            response.data.forEach(function (tour) {
            const isMulti = tour.tour_start_date && tour.tour_end_date && (tour.tour_start_date !== tour.tour_end_date);
            const dateRange = `${tour.tour_start_date}${isMulti ? ' to ' + tour.tour_end_date : ''}`;
            const isUnassigned = !tour.driver_name || tour.driver_name.trim() === '' || tour.driver_name.trim().toLowerCase() === 'unassigned';

            if (tour.tour_start_date === targetDate) {
                cStart++;
                if (isUnassigned) cUnassigned++;
                dayItems.push({
                kind: 'start',
                label: isMulti ? 'Multi-Day Tour' : 'Single-Day Tour',
                title: tour.tour_title || 'Tour Details',
                dates: dateRange,
                unassigned: isUnassigned,
                tour: tour
                });
            }

            if (Array.isArray(tour.transfers)) {
                tour.transfers.forEach(function (tr) {
                if (tr.date === targetDate) {
                    cTransfer++;
                    if (isUnassigned) cUnassigned++;
                    dayItems.push({
                    kind: 'transfer',
                    label: 'Transfer',
                    title: tr.title || tr.transfer_title || 'Transfer',
                    dates: tr.date,
                    unassigned: isUnassigned,
                    tour: tour
                    });
                }
                });
            }

            if (isMulti && tour.tour_end_date === targetDate) {
                cEnd++;
                if (isUnassigned) cUnassigned++;
                dayItems.push({
                kind: 'end',
                label: 'Tour End',
                title: tour.tour_title || 'Tour Details',
                dates: dateRange,
                unassigned: isUnassigned,
                tour: tour
                });
            }
            });

            $('#countAll').text(dayItems.length);
            $('#countStart').text(cStart);
            $('#countTransfer').text(cTransfer);
            $('#countEnd').text(cEnd);
            $('#countUnassigned').text(cUnassigned);

          renderItems('all');
        },
        error: function () {
          $('#loadingState').html('<span class="text-rose-600">Failed to load schedule. Please try again.</span>');
        }
      });

      // Filter pill clicks
      $('.filter-pill').on('click', function () {
        $('.filter-pill')
          .removeClass('bg-indigo-600 text-white')
          .addClass('bg-white border border-slate-200 text-slate-600');
        $(this)
          .removeClass('bg-white border border-slate-200 text-slate-600')
          .addClass('bg-indigo-600 text-white');
        renderItems($(this).data('filter'));
      });
    });
  </script>
</body>
</html>