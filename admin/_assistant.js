(() => {
    'use strict';

    const cfg = window.PRIVATE_ASSISTANT_CONFIG || {};
    const form = document.getElementById('assistantForm');
    const input = document.getElementById('assistantQuestion');
    const sendButton = document.getElementById('assistantSend');
    const conversation = document.getElementById('assistantConversation');
    const micButton = document.getElementById('assistantMic');
    const languageSelect = document.getElementById('assistantLanguage');
    const voiceStatus = document.getElementById('assistantVoiceStatus');

    if (!form || !input || !conversation) return;

    const setStatus = (message) => {
        if (voiceStatus) voiceStatus.textContent = message || '';
    };

    function scrollToBottom() {
        conversation.scrollTop = conversation.scrollHeight;
    }

    function addMessage(text, sender = 'assistant') {
        const wrapper = document.createElement('div');
        wrapper.className = sender === 'user'
            ? 'flex justify-end mb-4'
            : 'flex justify-start mb-4';

        const bubble = document.createElement('div');
        bubble.className = sender === 'user'
            ? 'max-w-[90%] rounded-2xl rounded-br-md bg-blue-600 px-4 py-3 text-white whitespace-pre-wrap'
            : 'max-w-[95%] rounded-2xl rounded-bl-md bg-white border border-slate-200 px-4 py-3 text-slate-800 whitespace-pre-wrap shadow-sm';

        bubble.textContent = String(text ?? '');
        wrapper.appendChild(bubble);
        conversation.appendChild(wrapper);
        scrollToBottom();
        return bubble;
    }

    function safeCell(value) {
        return value === null || value === undefined || value === '' ? '—' : String(value);
    }

    function addTable(parent, table) {
        if (!table || !Array.isArray(table.columns) || !Array.isArray(table.rows)) return;

        const outer = document.createElement('div');
        outer.className = 'mt-3 w-full overflow-x-auto rounded-lg border border-slate-200 bg-white';

        if (table.title) {
            const title = document.createElement('div');
            title.className = 'px-3 py-2 font-semibold text-slate-800 border-b border-slate-200';
            title.textContent = String(table.title);
            outer.appendChild(title);
        }

        const tableEl = document.createElement('table');
        tableEl.className = 'min-w-full text-sm text-left';

        const thead = document.createElement('thead');
        thead.className = 'bg-slate-50 text-slate-700';
        const headRow = document.createElement('tr');

        table.columns.forEach((column) => {
            const th = document.createElement('th');
            th.className = 'px-3 py-2 font-semibold whitespace-nowrap';
            th.textContent = String(column);
            headRow.appendChild(th);
        });

        thead.appendChild(headRow);
        tableEl.appendChild(thead);

        const tbody = document.createElement('tbody');
        tbody.className = 'divide-y divide-slate-100';

        if (table.rows.length === 0) {
            const tr = document.createElement('tr');
            const td = document.createElement('td');
            td.colSpan = Math.max(1, table.columns.length);
            td.className = 'px-3 py-4 text-center text-slate-500';
            td.textContent = 'No matching records were returned.';
            tr.appendChild(td);
            tbody.appendChild(tr);
        } else {
            table.rows.forEach((row) => {
                const tr = document.createElement('tr');
                tr.className = 'hover:bg-slate-50';

                table.columns.forEach((column, index) => {
                    const td = document.createElement('td');
                    td.className = 'px-3 py-2 align-top text-slate-700';
                    let value = '—';

                    if (Array.isArray(row)) {
                        value = row[index];
                    } else if (row && typeof row === 'object') {
                        value = row[column] ?? row[String(column).toLowerCase()];
                    }

                    td.textContent = safeCell(value);
                    tr.appendChild(td);
                });

                tbody.appendChild(tr);
            });
        }

        tableEl.appendChild(tbody);
        outer.appendChild(tableEl);
        parent.appendChild(outer);
        scrollToBottom();
    }

    function addExternalLink(parent, url, label) {
        try {
            const parsed = new URL(String(url));
            if (parsed.protocol !== 'https:' ||
                !['docs.google.com', 'drive.google.com'].includes(parsed.hostname.toLowerCase())) {
                return;
            }

            const link = document.createElement('a');
            link.href = parsed.href;
            link.target = '_blank';
            link.rel = 'noopener noreferrer';
            link.className = 'inline-flex mt-3 rounded-lg bg-blue-600 px-4 py-2 text-white hover:bg-blue-700';
            link.textContent = label || 'Open agreement';
            parent.appendChild(link);
        } catch (_) {
            // Invalid or unsupported URL: do not render a link.
        }
    }

    function addBookingDetails(parent, details) {
        if (!Array.isArray(details)) return;

        details.forEach((booking) => {
            const card = document.createElement('div');
            card.className = 'mt-3 overflow-hidden rounded-lg border border-slate-200 bg-white';

            const heading = document.createElement('div');
            heading.className = 'border-b border-slate-200 bg-slate-50 px-3 py-2 font-semibold text-slate-800';
            heading.textContent = 'Booking ' + safeCell(booking.order_number);
            card.appendChild(heading);

            const list = document.createElement('dl');
            list.className = 'grid grid-cols-1 gap-2 p-3 sm:grid-cols-2';

            if (Array.isArray(booking.fields)) {
                booking.fields.forEach((item) => {
                    if (!item || typeof item !== 'object') return;
                    const entry = document.createElement('div');
                    entry.className = 'min-w-0';
                    const dt = document.createElement('dt');
                    dt.className = 'text-xs font-semibold uppercase text-slate-500';
                    dt.textContent = safeCell(item.field);
                    const dd = document.createElement('dd');
                    dd.className = 'break-words text-sm text-slate-800';
                    dd.textContent = safeCell(item.value);
                    entry.append(dt, dd);
                    list.appendChild(entry);
                });
            }

            card.appendChild(list);
            if (booking.agreement_url) addExternalLink(card, booking.agreement_url, 'Open agreement');
            parent.appendChild(card);
        });
    }

    function csvEscape(value) {
        let text = String(value ?? '');
        // Prevent spreadsheet formula execution when opening exported CSV files.
        if (/^[\s]*[=+\-@\t\r]/.test(text)) text = "'" + text;
        return '"' + text.replace(/"/g, '""') + '"';
    }

    function downloadCsv(report) {
        if (!report || !Array.isArray(report.columns) || !Array.isArray(report.rows)) return;

        const lines = [
            report.columns.map(csvEscape).join(','),
            ...report.rows.map((row) => {
                const values = Array.isArray(row)
                    ? row
                    : report.columns.map((column) => row?.[column] ?? '');
                return values.map(csvEscape).join(',');
            })
        ];

        const blob = new Blob(['\uFEFF' + lines.join('\r\n')], {
            type: 'text/csv;charset=utf-8;'
        });
        const url = URL.createObjectURL(blob);
        const anchor = document.createElement('a');
        anchor.href = url;
        anchor.download = String(report.filename || 'assistant-report.csv')
            .replace(/[\\/:*?"<>|]+/g, '-');
        anchor.style.display = 'none';
        document.body.appendChild(anchor);
        anchor.click();
        anchor.remove();
        window.setTimeout(() => URL.revokeObjectURL(url), 1500);
    }

    function addExportButtons(parent, reports) {
        if (!Array.isArray(reports) || reports.length === 0) return;

        const wrap = document.createElement('div');
        wrap.className = 'mt-3 flex flex-wrap gap-2';

        reports.forEach((report) => {
            if (!report || !Array.isArray(report.columns) || !Array.isArray(report.rows)) return;
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'rounded-lg bg-emerald-600 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-700';
            button.textContent = 'Download ' + String(report.title || 'CSV');
            button.addEventListener('click', () => downloadCsv(report));
            wrap.appendChild(button);
        });

        if (wrap.childElementCount) parent.appendChild(wrap);
    }

    async function ask(question) {
        const text = String(question || '').trim();
        if (!text) return;

        addMessage(text, 'user');
        input.value = '';
        input.focus();

        const loadingBubble = addMessage('Thinking…', 'assistant');
        if (sendButton) sendButton.disabled = true;

        try {
            if (!cfg.apiUrl || !cfg.csrfToken) {
                throw new Error('Assistant configuration is missing. Refresh the page.');
            }

            const response = await fetch(cfg.apiUrl, {
                method: 'POST',
                credentials: 'same-origin',
                redirect: 'error',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    question: text,
                    csrf: cfg.csrfToken
                })
            });

            const raw = await response.text();
            let payload;

            try {
                payload = JSON.parse(raw);
            } catch (_) {
                throw new Error('The server returned an invalid response. Check the PHP error log.');
            }

            if (!response.ok || !payload.ok) {
                throw new Error(payload.message || 'The assistant request failed.');
            }

            loadingBubble.textContent = String(payload.answer || 'Done.');

            if (payload.agreement?.url) {
                addExternalLink(loadingBubble, payload.agreement.url, payload.agreement.label || 'Open agreement');
            }

            if (payload.booking_details) addBookingDetails(loadingBubble, payload.booking_details);
            if (payload.table) addTable(loadingBubble, payload.table);
            if (payload.export_reports) addExportButtons(loadingBubble, payload.export_reports);
        } catch (error) {
            loadingBubble.textContent = 'Assistant request failed: ' +
                (error instanceof Error ? error.message : 'Please try again.');
        } finally {
            if (sendButton) sendButton.disabled = false;
            scrollToBottom();
        }
    }

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        ask(input.value);
    });

    document.querySelectorAll('[data-assistant-question]').forEach((button) => {
        button.addEventListener('click', () => {
            const question = button.getAttribute('data-assistant-question') || button.textContent;
            ask(question);
        });
    });

    // Browser speech recognition: only the recognised text is sent to the PHP endpoint.
    // The browser's speech service may process audio externally depending on browser settings.
    if (micButton) {
        const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;

        if (!SpeechRecognition) {
            micButton.disabled = true;
            micButton.title = 'Voice input is not supported by this browser.';
        } else {
            const recognition = new SpeechRecognition();
            recognition.interimResults = false;
            recognition.maxAlternatives = 1;

            const languageMap = {
                en: 'en-US',
                si: 'si-LK',
                singlish: 'en-US'
            };

            micButton.addEventListener('click', () => {
                recognition.lang = languageMap[languageSelect?.value || 'en'] || 'en-US';
                setStatus('Listening…');
                try {
                    recognition.start();
                } catch (_) {
                    setStatus('Voice recognition is already active.');
                }
            });

            recognition.addEventListener('result', (event) => {
                const transcript = event.results?.[0]?.[0]?.transcript || '';
                if (transcript) {
                    input.value = transcript;
                    setStatus('Voice captured. Sending…');
                    ask(transcript);
                }
            });

            recognition.addEventListener('error', (event) => {
                setStatus('Voice input error: ' + String(event.error || 'unknown'));
            });

            recognition.addEventListener('end', () => {
                if (voiceStatus && voiceStatus.textContent === 'Listening…') {
                    setStatus('');
                }
            });
        }
    }

    // Preserve the existing mobile sidebar toggle when its button is present.
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebar = document.getElementById('sidebar');
    if (sidebarToggle && sidebar) {
        sidebarToggle.addEventListener('click', () => {
            sidebar.classList.toggle('-translate-x-full');
        });
    }
})();
