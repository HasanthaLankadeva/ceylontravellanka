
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

    if (!form || !input || !conversation) {
        console.error('Assistant UI elements were not found.');
        return;
    }

    let recognition = null;
    let isListening = false;

    /* ---------------------------------------------------------
       BASIC CHAT DISPLAY
    --------------------------------------------------------- */

    function scrollToBottom() {
        conversation.scrollTop = conversation.scrollHeight;
    }

    function addMessage(message, type = 'assistant') {
        const wrapper = document.createElement('div');

        wrapper.className = type === 'user'
            ? 'flex justify-end mb-4'
            : 'flex justify-start mb-4';

        const bubble = document.createElement('div');

        bubble.className = type === 'user'
            ? 'max-w-[85%] rounded-2xl rounded-br-sm bg-blue-600 text-white px-4 py-3 shadow-sm'
            : 'max-w-[95%] rounded-2xl rounded-bl-sm bg-white border border-slate-200 text-slate-800 px-4 py-3 shadow-sm';

        bubble.textContent = String(message ?? '');

        wrapper.appendChild(bubble);
        conversation.appendChild(wrapper);

        scrollToBottom();

        return bubble;
    }

    function setSending(isSending) {
        if (!sendButton) return;

        sendButton.disabled = isSending;

        sendButton.classList.toggle('opacity-50', isSending);
        sendButton.classList.toggle('cursor-not-allowed', isSending);
    }

    /* ---------------------------------------------------------
       TABLE RENDERING
    --------------------------------------------------------- */

    function addTable(container, table) {
        if (
            !table ||
            !Array.isArray(table.columns) ||
            !Array.isArray(table.rows)
        ) {
            return;
        }

        const wrapper = document.createElement('div');
        wrapper.className = 'mt-4 w-full overflow-x-auto rounded-xl border border-slate-200';

        if (table.title) {
            const heading = document.createElement('div');

            heading.className =
                'bg-slate-50 px-4 py-3 font-semibold text-slate-800 border-b border-slate-200';

            heading.textContent = String(table.title);

            wrapper.appendChild(heading);
        }

        const tableElement = document.createElement('table');

        tableElement.className =
            'min-w-full text-sm text-left border-collapse';

        const thead = document.createElement('thead');
        thead.className = 'bg-slate-100 text-slate-700';

        const headerRow = document.createElement('tr');

        table.columns.forEach(column => {
            const th = document.createElement('th');

            th.className =
                'px-3 py-3 font-semibold whitespace-nowrap border-b border-slate-200';

            th.textContent = String(column ?? '');

            headerRow.appendChild(th);
        });

        thead.appendChild(headerRow);
        tableElement.appendChild(thead);

        const tbody = document.createElement('tbody');
        tbody.className = 'divide-y divide-slate-100';

        if (table.rows.length === 0) {
            const tr = document.createElement('tr');
            const td = document.createElement('td');

            td.colSpan = Math.max(table.columns.length, 1);

            td.className =
                'px-3 py-5 text-center text-slate-500';

            td.textContent = 'No matching records were returned.';

            tr.appendChild(td);
            tbody.appendChild(tr);
        } else {
            table.rows.forEach(row => {
                const tr = document.createElement('tr');

                tr.className = 'hover:bg-slate-50';

                table.columns.forEach((column, index) => {
                    const td = document.createElement('td');

                    td.className =
                        'px-3 py-3 text-slate-700 whitespace-nowrap';

                    let value = '';

                    if (Array.isArray(row)) {
                        value = row[index] ?? '';
                    } else if (row && typeof row === 'object') {
                        value = row[column] ?? '';
                    }

                    td.textContent = String(value ?? '');

                    tr.appendChild(td);
                });

                tbody.appendChild(tr);
            });
        }

        tableElement.appendChild(tbody);
        wrapper.appendChild(tableElement);

        container.appendChild(wrapper);

        scrollToBottom();
    }

    /* ---------------------------------------------------------
       AGREEMENT LINK
    --------------------------------------------------------- */

    function addAgreementLink(container, agreement) {
        if (!agreement || typeof agreement !== 'object') {
            return;
        }

        const url = String(agreement.url || '').trim();

        if (!url) return;

        let parsedUrl;

        try {
            parsedUrl = new URL(url);
        } catch {
            return;
        }

        const allowedHosts = [
            'docs.google.com',
            'drive.google.com'
        ];

        if (
            parsedUrl.protocol !== 'https:' ||
            !allowedHosts.includes(parsedUrl.hostname)
        ) {
            return;
        }

        const wrapper = document.createElement('div');

        wrapper.className =
            'mt-3 p-3 rounded-xl border border-blue-200 bg-blue-50';

        const link = document.createElement('a');

        link.href = parsedUrl.href;
        link.target = '_blank';
        link.rel = 'noopener noreferrer';

        link.className =
            'inline-flex items-center gap-2 font-semibold text-blue-700 hover:text-blue-900 underline';

        link.textContent = agreement.label || 'Open booking agreement';

        wrapper.appendChild(link);
        container.appendChild(wrapper);

        scrollToBottom();
    }

    /* ---------------------------------------------------------
       BOOKING DETAILS
    --------------------------------------------------------- */

    function addBookingDetails(container, details) {
        if (!Array.isArray(details) || details.length === 0) {
            return;
        }

        details.forEach(booking => {
            if (!booking || typeof booking !== 'object') return;

            const wrapper = document.createElement('div');

            wrapper.className =
                'mt-4 rounded-xl border border-slate-200 overflow-hidden';

            const heading = document.createElement('div');

            heading.className =
                'px-4 py-3 bg-slate-50 border-b border-slate-200 font-semibold text-slate-800';

            heading.textContent =
                'Booking: ' + String(booking.order_number || 'Booking details');

            wrapper.appendChild(heading);

            const fields = Array.isArray(booking.fields)
                ? booking.fields
                : [];

            if (fields.length > 0) {
                const table = document.createElement('table');

                table.className = 'w-full text-sm';

                fields.forEach(field => {
                    const tr = document.createElement('tr');

                    tr.className = 'border-b border-slate-100';

                    const name = document.createElement('td');
                    name.className =
                        'px-3 py-2 font-medium text-slate-600 align-top';

                    name.textContent = String(field.field || '');

                    const value = document.createElement('td');
                    value.className =
                        'px-3 py-2 text-slate-800 break-words';

                    value.textContent = String(field.value ?? '');

                    tr.appendChild(name);
                    tr.appendChild(value);

                    table.appendChild(tr);
                });

                wrapper.appendChild(table);
            }

            container.appendChild(wrapper);

            if (booking.agreement_url) {
                addAgreementLink(container, {
                    label: 'Open booking agreement',
                    url: booking.agreement_url
                });
            }
        });

        scrollToBottom();
    }

    /* ---------------------------------------------------------
       CSV EXPORT
    --------------------------------------------------------- */

    function csvEscape(value) {
        let text = String(value ?? '');

        // Prevent spreadsheet formula injection.
        if (/^[\s]*[=+\-@]/.test(text)) {
            text = "'" + text;
        }

        return '"' + text.replace(/"/g, '""') + '"';
    }

    function downloadCsv(report) {
        if (
            !report ||
            !Array.isArray(report.columns) ||
            !Array.isArray(report.rows)
        ) {
            return;
        }

        const lines = [];

        lines.push(
            report.columns.map(csvEscape).join(',')
        );

        report.rows.forEach(row => {
            let values;

            if (Array.isArray(row)) {
                values = report.columns.map((_, index) => row[index] ?? '');
            } else if (row && typeof row === 'object') {
                values = report.columns.map(column => row[column] ?? '');
            } else {
                values = report.columns.map(() => '');
            }

            lines.push(values.map(csvEscape).join(','));
        });

        const csvContent = '\uFEFF' + lines.join('\r\n');

        const blob = new Blob(
            [csvContent],
            { type: 'text/csv;charset=utf-8;' }
        );

        const url = URL.createObjectURL(blob);

        const link = document.createElement('a');

        let filename = String(
            report.filename || 'assistant-report.csv'
        );

        // Prevent unsafe filenames.
        filename = filename.replace(/[^a-zA-Z0-9._-]/g, '_');

        link.href = url;
        link.download = filename;

        document.body.appendChild(link);
        link.click();
        link.remove();

        // Allow the browser time to start the download.
        setTimeout(() => {
            URL.revokeObjectURL(url);
        }, 1000);
    }

    function addExportButtons(container, reports) {
        if (!Array.isArray(reports) || reports.length === 0) {
            return;
        }

        const wrapper = document.createElement('div');

        wrapper.className =
            'mt-4 flex flex-wrap gap-2';

        reports.forEach(report => {
            if (
                !report ||
                !Array.isArray(report.columns) ||
                !Array.isArray(report.rows)
            ) {
                return;
            }

            const button = document.createElement('button');

            button.type = 'button';

            button.className =
                'inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold shadow-sm';

            button.textContent =
                'Download ' + String(report.title || 'CSV report');

            button.addEventListener('click', () => {
                downloadCsv(report);
            });

            wrapper.appendChild(button);
        });

        if (wrapper.children.length > 0) {
            container.appendChild(wrapper);
            scrollToBottom();
        }
    }

    /* ---------------------------------------------------------
       API RESPONSE DISPLAY
    --------------------------------------------------------- */

    function displayResponse(container, payload) {
        container.textContent = String(
            payload.answer || 'The assistant returned an empty response.'
        );

        if (payload.table) {
            addTable(container, payload.table);
        }

        if (payload.agreement) {
            addAgreementLink(container, payload.agreement);
        }

        // Support both response property names.
        if (payload.details) {
            addBookingDetails(container, payload.details);
        }

        if (payload.booking_details) {
            addBookingDetails(container, payload.booking_details);
        }

        if (payload.export_reports) {
            addExportButtons(container, payload.export_reports);
        }
    }

    /* ---------------------------------------------------------
       SEND QUESTION TO PRIVATE PHP API
    --------------------------------------------------------- */

    async function ask(question) {
        const cleanQuestion = String(question || '').trim();

        if (!cleanQuestion) return;

        if (!cfg.apiUrl || !cfg.csrfToken) {
            addMessage(
                'Assistant configuration is missing. Please check assistant.php.',
                'assistant'
            );
            return;
        }

        addMessage(cleanQuestion, 'user');

        input.value = '';
        setSending(true);

        const loadingBubble = addMessage(
            'Checking your database...',
            'assistant'
        );

        try {
            const body = new URLSearchParams();

            body.set('question', cleanQuestion);
            body.set('csrf_token', cfg.csrfToken);

            const response = await fetch(cfg.apiUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: body.toString(),
                redirect: 'error'
            });

            const responseText = await response.text();

            let payload;

            try {
                payload = JSON.parse(responseText);
            } catch {
                console.error(
                    'Assistant returned a non-JSON response:',
                    responseText
                );

                throw new Error(
                    'The server returned an invalid response. Check the PHP error log.'
                );
            }

            if (!response.ok || payload.ok === false) {
                throw new Error(
                    payload.message ||
                    'The assistant could not complete your request.'
                );
            }

            displayResponse(loadingBubble, payload);

        } catch (error) {
            console.error('Assistant request error:', error);

            loadingBubble.textContent =
                'Assistant request failed: ' +
                (error.message || 'Please try again.');
        } finally {
            setSending(false);
            input.focus();
            scrollToBottom();
        }
    }

    /* ---------------------------------------------------------
       FORM SUBMISSION
    --------------------------------------------------------- */

    form.addEventListener('submit', event => {
        event.preventDefault();

        if (isListening && recognition) {
            recognition.stop();
        }

        ask(input.value);
    });

    /* ---------------------------------------------------------
       SUGGESTION BUTTONS
    --------------------------------------------------------- */

    document.querySelectorAll('[data-question]').forEach(button => {
        button.addEventListener('click', () => {
            const question = button.getAttribute('data-question');

            if (question) {
                ask(question);
            }
        });
    });

    /* ---------------------------------------------------------
       VOICE INPUT
    --------------------------------------------------------- */

    function setVoiceStatus(message) {
        if (voiceStatus) {
            voiceStatus.textContent = message;
        }
    }

    function setMicAppearance(listening) {
        if (!micButton) return;

        micButton.classList.toggle('bg-red-100', listening);
        micButton.classList.toggle('text-red-700', listening);

        micButton.classList.toggle('bg-slate-100', !listening);
        micButton.classList.toggle('text-slate-700', !listening);

        micButton.setAttribute(
            'aria-label',
            listening ? 'Stop voice input' : 'Start voice input'
        );
    }

    function getSpeechLanguage() {
        if (languageSelect && languageSelect.value) {
            return languageSelect.value;
        }

        return 'en-US';
    }

    const SpeechRecognition =
        window.SpeechRecognition ||
        window.webkitSpeechRecognition;

    if (micButton) {
        if (!SpeechRecognition) {
            micButton.disabled = true;
            micButton.title =
                'Voice input is not supported by this browser.';

            setVoiceStatus(
                'Voice input is not supported in this browser.'
            );
        } else {
            recognition = new SpeechRecognition();

            recognition.continuous = false;
            recognition.interimResults = true;
            recognition.maxAlternatives = 1;

            recognition.onstart = () => {
                isListening = true;

                setMicAppearance(true);

                setVoiceStatus('Listening... Speak now.');
            };

            recognition.onresult = event => {
                let finalTranscript = '';
                let interimTranscript = '';

                for (
                    let i = event.resultIndex;
                    i < event.results.length;
                    i++
                ) {
                    const transcript =
                        event.results[i][0].transcript;

                    if (event.results[i].isFinal) {
                        finalTranscript += transcript;
                    } else {
                        interimTranscript += transcript;
                    }
                }

                if (interimTranscript) {
                    setVoiceStatus(
                        'Hearing: ' + interimTranscript
                    );
                }

                if (finalTranscript.trim()) {
                    input.value = finalTranscript.trim();

                    setVoiceStatus('Voice input captured.');

                    // Submit recognized text to the private PHP API.
                    ask(finalTranscript.trim());
                }
            };

            recognition.onerror = event => {
                console.error(
                    'Speech recognition error:',
                    event.error
                );

                const messages = {
                    'not-allowed': 'Microphone permission was denied.',
                    'no-speech': 'No speech was detected. Please try again.',
                    'audio-capture': 'No microphone was detected.',
                    'network': 'The browser speech service reported a network error.'
                };

                setVoiceStatus(
                    messages[event.error] ||
                    'Voice recognition failed. Please try again.'
                );
            };

            recognition.onend = () => {
                isListening = false;

                setMicAppearance(false);
            };

            micButton.addEventListener('click', () => {
                if (!recognition) return;

                if (isListening) {
                    recognition.stop();
                    setVoiceStatus('Voice input stopped.');
                    return;
                }

                recognition.lang = getSpeechLanguage();

                try {
                    recognition.start();
                } catch (error) {
                    console.error(error);

                    setVoiceStatus(
                        'Could not start voice input. Please try again.'
                    );
                }
            });
        }
    }

    /* ---------------------------------------------------------
       MOBILE SIDEBAR TOGGLE
    --------------------------------------------------------- */

    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebar = document.getElementById('sidebar');

    if (sidebarToggle && sidebar) {
        sidebarToggle.addEventListener('click', () => {
            sidebar.classList.toggle('-translate-x-full');
        });
    }

})();
