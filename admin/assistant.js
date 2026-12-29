(() => {
    'use strict';

    const cfg = window.PRIVATE_ASSISTANT_CONFIG || {};

    const form = document.getElementById('assistantForm');
    const input = document.getElementById('assistantQuestion');
    const send = document.getElementById('assistantSend');
    const conversation = document.getElementById('assistantConversation');

    const mic = document.getElementById('assistantMic');
    const languageSelect = document.getElementById('assistantLanguage');
    const voiceStatus = document.getElementById('assistantVoiceStatus');

    const SpeechRecognition =
        window.SpeechRecognition ||
        window.webkitSpeechRecognition;

    if (!form || !input || !send || !conversation || !cfg.apiUrl) {
        return;
    }

    let recognition = null;
    let shouldListen = false;
    let recognitionActive = false;
    let restartTimer = null;
    let restartAttempts = 0;
    let sessionBaseText = '';

    /* --------------------------------------------------
       VOICE STATUS
    -------------------------------------------------- */

    function setVoiceStatus(message, type = 'normal') {
        if (!voiceStatus) return;

        voiceStatus.textContent = message;
        voiceStatus.className = 'assistant-voice-status text-xs mt-2';

        if (type === 'success') {
            voiceStatus.classList.add('text-green-600');
        } else if (type === 'error') {
            voiceStatus.classList.add('text-red-600');
        } else if (type === 'active') {
            voiceStatus.classList.add('text-indigo-600', 'font-medium');
        } else {
            voiceStatus.classList.add('text-slate-500');
        }
    }

    function setMicActive(active) {
        if (!mic) return;

        if (active) {
            mic.classList.add('assistant-voice-active');
            mic.innerHTML = '<i class="fa-solid fa-stop text-lg"></i>';
            mic.title = 'Stop listening';
            mic.setAttribute('aria-label', 'Stop listening');
        } else {
            mic.classList.remove('assistant-voice-active');
            mic.innerHTML = '<i class="fa-solid fa-microphone text-lg"></i>';
            mic.title = 'Start voice input';
            mic.setAttribute('aria-label', 'Start voice input');
        }
    }

    /* --------------------------------------------------
       CHAT UI
    -------------------------------------------------- */

    function addMessage(text, who = 'user') {
        const wrap = document.createElement('div');

        wrap.className =
            who === 'user'
                ? 'assistant-message assistant-message-user'
                : 'assistant-message assistant-message-bot';

        if (who !== 'user') {
            const avatar = document.createElement('div');
            avatar.className = 'assistant-avatar';
            avatar.innerHTML = '<i class="fa-solid fa-sparkles"></i>';
            wrap.appendChild(avatar);
        }

        const bubble = document.createElement('div');
        bubble.className = 'assistant-bubble';

        const p = document.createElement('p');
        p.textContent = String(text ?? '');

        bubble.appendChild(p);
        wrap.appendChild(bubble);

        conversation.appendChild(wrap);
        conversation.scrollTop = conversation.scrollHeight;

        return bubble;
    }

    /* --------------------------------------------------
       TABLE RESULTS
    -------------------------------------------------- */

    function addTable(bubble, table) {
        if (
            !table ||
            !Array.isArray(table.columns) ||
            !Array.isArray(table.rows)
        ) {
            return;
        }

        const heading = document.createElement('h3');
        heading.className =
            'font-semibold text-sm text-slate-800 mt-4 mb-2';
        heading.textContent = table.title || 'Results';

        bubble.appendChild(heading);

        const scroller = document.createElement('div');
        scroller.className =
            'w-full max-w-full overflow-x-auto rounded-lg border border-slate-200';

        const el = document.createElement('table');
        el.className = 'min-w-full text-xs text-left';

        const thead = document.createElement('thead');
        thead.className = 'bg-slate-50 text-slate-600';

        const hr = document.createElement('tr');

        table.columns.forEach(label => {
            const th = document.createElement('th');
            th.className = 'px-3 py-2 font-semibold whitespace-nowrap';
            th.textContent = String(label);
            hr.appendChild(th);
        });

        thead.appendChild(hr);
        el.appendChild(thead);

        const tbody = document.createElement('tbody');
        tbody.className = 'divide-y divide-slate-100 bg-white';

        table.rows.forEach(row => {
            const tr = document.createElement('tr');

            (Array.isArray(row) ? row : []).forEach(value => {
                const td = document.createElement('td');
                td.className = 'px-3 py-2 text-slate-700 whitespace-nowrap';
                td.textContent = String(value ?? '—');
                tr.appendChild(td);
            });

            tbody.appendChild(tr);
        });

        el.appendChild(tbody);
        scroller.appendChild(el);
        bubble.appendChild(scroller);
    }

    /* --------------------------------------------------
       AGREEMENT LINK
    -------------------------------------------------- */

    function addAgreementLink(bubble, agreement) {
        if (!agreement || !agreement.url) return;

        try {
            const url = new URL(agreement.url);

            // Only allow HTTPS Google Docs / Drive links.
            if (
                url.protocol !== 'https:' ||
                !['docs.google.com', 'drive.google.com'].includes(url.hostname)
            ) {
                return;
            }

            const wrapper = document.createElement('div');
            wrapper.className =
                'mt-4 rounded-lg border border-slate-200 bg-white p-3 flex items-center justify-between gap-3';

            const label = document.createElement('span');
            label.className = 'text-sm text-slate-700 font-medium';
            label.innerHTML =
                '<i class="fa-solid fa-file-pdf text-red-500 mr-2"></i>';

            label.appendChild(
                document.createTextNode('Agreement PDF')
            );

            const link = document.createElement('a');
            link.href = url.href;
            link.target = '_blank';
            link.rel = 'noopener noreferrer';
            link.className =
                'inline-flex items-center gap-2 rounded-lg bg-emerald-600 px-3 py-2 text-xs font-semibold text-white hover:bg-emerald-700';
            link.innerHTML =
                '<i class="fa-solid fa-download"></i> Open / Download';

            wrapper.appendChild(label);
            wrapper.appendChild(link);
            bubble.appendChild(wrapper);

        } catch (error) {
            console.warn('Invalid agreement URL.');
        }
    }

    /* --------------------------------------------------
       SEND QUESTION TO PHP ASSISTANT
    -------------------------------------------------- */

    async function ask(question) {
        const clean = String(question || '').trim();

        if (!clean || send.disabled) return;

        stopVoiceRecognition(false);

        addMessage(clean, 'user');
        input.value = '';

        send.disabled = true;
        send.innerHTML =
            '<i class="fa-solid fa-spinner fa-spin mr-2"></i>Working';

        const loadingBubble = addMessage(
            'Checking the approved database reports…',
            'bot'
        );

        try {
            const response = await fetch(cfg.apiUrl, {
                method: 'POST',
                credentials: 'same-origin',
                redirect: 'error',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    question: clean,
                    csrf: cfg.csrfToken,
                    language: 'auto'
                })
            });

            const responseText = await response.text();

            let payload;

            try {
                payload = JSON.parse(responseText);
            } catch (error) {
                console.error(
                    'Invalid assistant API response:',
                    responseText
                );

                throw new Error(
                    'The server returned an invalid response. Check the PHP error log.'
                );
            }

            if (!response.ok || payload.ok === false) {
                throw new Error(
                    payload.message || ('HTTP error: ' + response.status)
                );
            }

            loadingBubble.textContent =
                payload.answer || 'No response was returned.';

            // Agreement-only response.
            if (payload.agreement) {
                addAgreementLink(loadingBubble, payload.agreement);
            }

            // Table reports.
            if (payload.table) {
                addTable(loadingBubble, payload.table);
            }

        } catch (error) {
            console.error('Assistant error:', error);

            loadingBubble.textContent =
                'Assistant request failed: ' + error.message;

        } finally {
            send.disabled = false;
            send.innerHTML =
                '<i class="fa-solid fa-paper-plane mr-1 sm:mr-2"></i>Ask';

            input.focus();
            conversation.scrollTop = conversation.scrollHeight;
        }
    }

    form.addEventListener('submit', event => {
        event.preventDefault();
        ask(input.value);
    });

    /* --------------------------------------------------
       VOICE LANGUAGE
    -------------------------------------------------- */

    function getRecognitionLanguage() {
        const selected = languageSelect?.value || 'auto';

        switch (selected) {
            case 'si':
                return 'si-LK';
            case 'singlish':
            case 'en':
            case 'auto':
            default:
                return 'en-US';
        }
    }

    function getVoiceErrorMessage(error) {
        const messages = {
            'not-allowed':
                'Microphone permission was denied. Please allow microphone access in your browser.',
            'service-not-allowed':
                'The browser speech-recognition service is not allowed.',
            'audio-capture':
                'No microphone was detected. Check your microphone connection.',
            'network':
                'The browser speech-recognition service encountered a network problem.',
            'no-speech':
                'No speech was detected. Please speak clearly.',
            'language-not-supported':
                'This browser does not support the selected recognition language.',
            'aborted':
                'Voice recognition was stopped.'
        };

        return messages[error] || 'Voice recognition error: ' + error;
    }

    /* --------------------------------------------------
       STOP VOICE RECOGNITION
    -------------------------------------------------- */

    function stopVoiceRecognition(showMessage = true) {
        shouldListen = false;
        restartAttempts = 0;

        if (restartTimer) {
            clearTimeout(restartTimer);
            restartTimer = null;
        }

        if (recognition && recognitionActive) {
            try {
                recognition.stop();
            } catch (error) {
                console.warn('Could not stop recognition:', error);
            }
        }

        setMicActive(false);

        if (showMessage) {
            setVoiceStatus('Voice input stopped.');
        }
    }

    /* --------------------------------------------------
       RESTART VOICE RECOGNITION
    -------------------------------------------------- */

    function startRecognition() {
        if (!recognition || !shouldListen || recognitionActive) {
            return;
        }

        try {
            recognition.lang = getRecognitionLanguage();
            recognition.start();

        } catch (error) {
            console.warn('Could not start recognition:', error);

            if (error.name === 'InvalidStateError') {
                scheduleRecognitionRestart();
            } else {
                shouldListen = false;
                setMicActive(false);

                setVoiceStatus(
                    'Could not start voice recognition. Please try again.',
                    'error'
                );
            }
        }
    }

    function scheduleRecognitionRestart() {
        if (!shouldListen || restartTimer) return;

        if (restartAttempts >= 3) {
            stopVoiceRecognition(false);

            setVoiceStatus(
                'Voice recognition stopped repeatedly. Please press the microphone to try again.',
                'error'
            );

            return;
        }

        restartAttempts++;

        restartTimer = setTimeout(() => {
            restartTimer = null;
            startRecognition();
        }, 500);
    }

    /* --------------------------------------------------
       INITIALISE VOICE RECOGNITION
    -------------------------------------------------- */

    function initialiseVoiceRecognition() {
        if (!mic) return;

        if (!SpeechRecognition) {
            mic.disabled = true;
            mic.classList.add('opacity-50', 'cursor-not-allowed');
            mic.title = 'Voice input is not supported in this browser.';

            setVoiceStatus(
                'Voice recognition is not supported by this browser.',
                'error'
            );

            return;
        }

        recognition = new SpeechRecognition();

        recognition.continuous = true;
        recognition.interimResults = true;
        recognition.maxAlternatives = 1;
        recognition.lang = getRecognitionLanguage();

        recognition.onstart = () => {
            recognitionActive = true;
            setMicActive(true);

            setVoiceStatus(
                'Listening… Speak naturally. Press Stop when finished.',
                'active'
            );
        };

        recognition.onresult = event => {
            let finalTranscript = '';
            let interimTranscript = '';

            for (let i = event.resultIndex; i < event.results.length; i++) {
                const result = event.results[i];
                const transcript = result[0]?.transcript || '';

                if (result.isFinal) {
                    finalTranscript += transcript + ' ';
                } else {
                    interimTranscript += transcript;
                }
            }

            if (finalTranscript.trim()) {
                sessionBaseText = (
                    sessionBaseText + ' ' + finalTranscript
                ).trim();

                restartAttempts = 0;
            }

            const recognisedText = (
                sessionBaseText + ' ' + interimTranscript
            ).trim();

            if (recognisedText) {
                input.value = recognisedText;

                setVoiceStatus(
                    interimTranscript
                        ? 'Listening… words are appearing as you speak.'
                        : 'Speech recognised. You can continue speaking or press Stop.',
                    'active'
                );
            }
        };

        recognition.onnomatch = () => {
            setVoiceStatus(
                'Speech was detected but could not be understood. Try speaking more clearly.',
                'error'
            );
        };

        recognition.onerror = event => {
            console.warn('Speech recognition error:', event.error);

            const message = getVoiceErrorMessage(event.error);

            const fatalErrors = [
                'not-allowed',
                'service-not-allowed',
                'audio-capture',
                'language-not-supported'
            ];

            if (fatalErrors.includes(event.error)) {
                shouldListen = false;
                setMicActive(false);
                setVoiceStatus(message, 'error');
                return;
            }

            if (event.error === 'no-speech') {
                setVoiceStatus(
                    'No speech detected yet. Keep speaking or try again.',
                    'error'
                );
            } else if (event.error !== 'aborted') {
                setVoiceStatus(message, 'error');
            }
        };

        recognition.onend = () => {
            recognitionActive = false;

            if (shouldListen) {
                setVoiceStatus('Reconnecting microphone…', 'active');
                scheduleRecognitionRestart();
            } else {
                setMicActive(false);

                if (input.value.trim()) {
                    setVoiceStatus(
                        'Voice input ready. Review your question and press Ask.',
                        'success'
                    );
                }
            }
        };

        mic.addEventListener('click', () => {
            if (shouldListen) {
                stopVoiceRecognition(true);
                return;
            }

            sessionBaseText = input.value.trim();
            restartAttempts = 0;
            shouldListen = true;

            setVoiceStatus('Starting microphone…', 'active');
            startRecognition();
        });

        languageSelect?.addEventListener('change', () => {
            if (!shouldListen && recognition) {
                recognition.lang = getRecognitionLanguage();
            }

            setVoiceStatus('Voice language set for your next recording.');
        });
    }

    initialiseVoiceRecognition();

    /* --------------------------------------------------
       SUGGESTION BUTTONS
    -------------------------------------------------- */

    document.querySelectorAll('[data-question]').forEach(button => {
        button.addEventListener('click', () => {
            ask(button.getAttribute('data-question'));
        });
    });

    /* --------------------------------------------------
       MOBILE SIDEBAR
    -------------------------------------------------- */

    const toggle = document.getElementById('mobileSidebarToggle');
    const backdrop = document.getElementById('sidebarBackdrop');
    const sidebar = document.querySelector('aside');

    if (toggle && backdrop && sidebar) {
        toggle.addEventListener('click', () => {
            sidebar.classList.toggle('-translate-x-full');
            backdrop.classList.toggle('hidden');
        });

        backdrop.addEventListener('click', () => {
            sidebar.classList.add('-translate-x-full');
            backdrop.classList.add('hidden');
        });
    }

})();