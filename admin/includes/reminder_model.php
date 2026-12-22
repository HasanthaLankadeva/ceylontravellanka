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