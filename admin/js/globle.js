$(document).ready(function() {

    const protocol = window.location.protocol; // e.g., "http:" or "https:"
    const host = window.location.host;         // includes port if present (e.g., "localhost:8080" or "ceylontravellanka.com")
    const hostname = window.location.hostname; // host without port (e.g., "localhost")

    const isLocal = hostname === 'localhost' || hostname === '127.0.0.1';
    const baseFolder = isLocal ? '/ceylontravellanka/' : '/';

    const BASE_URL = `${protocol}//${host}${baseFolder}`;

    const $userBtn = $('#userMenuBtn');
    const $userDropdown = $('#userMenuDropdown');

    let lastActivity = Date.now();
    const IDLE_LIMIT_MS = 2 * 60 * 1000;
    const PING_INTERVAL_MS = 60 * 1000;

    function sendPing() {
        const isVisible = document.visibilityState === 'visible';
        const isActive  = (Date.now() - lastActivity) < IDLE_LIMIT_MS;
        if (isVisible && isActive) {
            fetch(`${BASE_URL}admin/ping`, { method: 'POST', credentials: 'same-origin' }).catch(() => {});
        }
    }

    ['mousemove', 'keydown', 'click', 'scroll', 'touchstart'].forEach(evt => {
        window.addEventListener(evt, () => { lastActivity = Date.now(); }, { passive: true });
    });

    // Ping immediately on load, then every 60 seconds
    sendPing();
    setInterval(sendPing, PING_INTERVAL_MS);

    $userBtn.on('click', function (e) {
        e.stopPropagation();
        $('#notificationDropdown').addClass('hidden'); // close notifications if open
        $userDropdown.toggleClass('hidden');
    });

    // Close when clicking anywhere outside
    $(document).on('click', function (e) {
        if (!$(e.target).closest('#userMenuWrapper').length) {
        $userDropdown.addClass('hidden');
        }
    });
//console.log(BASE_URL);
    // Endpoint pointing to ajax.php (change to 'ajax' if using extensionless URL rewrites)
    //const AJAX_URL = BASE_URL + 'admin/ajax';
    const AJAX_URL = `${BASE_URL}admin/ajax`;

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
});
