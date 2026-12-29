<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
requireLogin();
require_once __DIR__ . '/../config/config.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (empty($_SESSION['assistant_csrf'])) {
    $_SESSION['assistant_csrf'] = bin2hex(random_bytes(32));
}

$activePage = 'assistant';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Private Assistant - Tour Inventory</title>

    <script src="https://cdn.tailwindcss.com"></script>

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap"
          rel="stylesheet">

    <link rel="stylesheet"
          href="<?= htmlspecialchars(rtrim((string) BASE_URL, '/') . '/admin/assistant.css', ENT_QUOTES, 'UTF-8') ?>">

    <meta name="robots" content="noindex,nofollow">

    <style>
        html,
        body {
            max-width: 100%;
            overflow-x: hidden;
        }

        #assistantConversation {
            min-width: 0;
            max-width: 100%;
            overflow-x: hidden;
        }

        #assistantForm,
        #assistantForm * {
            min-width: 0;
        }

        #assistantQuestion {
            width: 100%;
        }

        .assistant-voice-active {
            background: #fee2e2 !important;
            color: #dc2626 !important;
            border-color: #fecaca !important;
        }

        .assistant-voice-status {
            min-height: 18px;
        }
    </style>
</head>

<body class="bg-slate-100 font-sans text-slate-800 flex h-screen overflow-x-hidden overflow-y-hidden">

    <!-- Mobile sidebar backdrop -->
    <div id="sidebarBackdrop"
         class="fixed inset-0 bg-slate-900/50 z-30 hidden md:hidden">
    </div>

    <!-- Sidebar -->
    <?php include __DIR__ . '/includes/sidebar.php'; ?>

    <!-- Main content -->
    <div class="flex-1 min-w-0 w-full flex flex-col h-full overflow-y-auto overflow-x-hidden">

        <header class="bg-white border-b border-slate-200 sticky top-0 z-20 shadow-sm shrink-0">
            <div class="px-3 sm:px-6 h-16 flex items-center justify-between gap-2">

                <div class="flex items-center gap-3 min-w-0">

                    <button id="mobileSidebarToggle"
                            type="button"
                            class="md:hidden shrink-0 p-2 text-slate-600 hover:text-slate-900 rounded-lg">
                        <i class="fa-solid fa-bars text-xl"></i>
                    </button>

                    <div class="min-w-0">
                        <h2 class="text-sm sm:text-base font-bold text-slate-800 leading-tight">
                            Private Admin Assistant
                        </h2>

                        <p class="text-[11px] sm:text-xs text-slate-500 hidden sm:block">
                            Read-only reports from your own database
                        </p>
                    </div>

                </div>

                <div class="flex items-center gap-2 sm:gap-4 shrink-0">
                    <?php include __DIR__ . '/includes/actions_bar.php'; ?>
                </div>

            </div>
        </header>

        <main class="w-full min-w-0 max-w-5xl mx-auto p-3 sm:p-6">

            <section class="w-full min-w-0 bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">

                <!-- Introduction -->
                <div class="p-4 sm:p-6 border-b border-slate-100">

                    <div class="flex items-start gap-3">

                        <div class="w-10 h-10 sm:w-11 sm:h-11 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-xl shrink-0">
                            <i class="fa-solid fa-wand-magic-sparkles"></i>
                        </div>

                        <div class="min-w-0">
                            <h2 class="font-bold text-base sm:text-lg">
                                Ask about your operations
                            </h2>

                            <p class="text-xs sm:text-sm text-slate-500 mt-1">
                                Ask about bookings, tours, drivers and invoices.
                                No customer data is sent to an AI provider.
                            </p>
                        </div>

                    </div>

                    <!-- Suggestions -->
                    <div class="flex flex-wrap gap-2 mt-5" id="assistantSuggestions">

                        <button type="button" class="suggestion"
                                data-question="How many bookings do we have?">
                            Total bookings
                        </button>

                        <button type="button" class="suggestion"
                                data-question="Show booking status summary">
                            Booking status
                        </button>

                        <button type="button" class="suggestion"
                                data-question="Show upcoming tours">
                            Upcoming tours
                        </button>

                        <button type="button" class="suggestion"
                                data-question="How many upcoming bookings have no driver?">
                            Unassigned drivers
                        </button>

                        <button type="button" class="suggestion"
                                data-question="Show unpaid invoice summary">
                            Unpaid invoices
                        </button>

                    </div>
                </div>

                <!-- Conversation -->
                <div id="assistantConversation"
                     class="assistant-conversation w-full min-w-0 p-3 sm:p-6 space-y-4"
                     aria-live="polite">

                    <div class="assistant-message assistant-message-bot">

                        <div class="assistant-avatar">
                            <i class="fa-solid fa-sparkles"></i>
                        </div>

                        <div class="assistant-bubble">
                            <p class="font-semibold text-slate-800">
                                Hello! I can help with approved booking, driver and invoice summaries.
                            </p>

                            <p class="text-sm text-slate-600 mt-1">
                                Try “How many bookings do we have?” or choose a suggestion above.
                            </p>
                        </div>

                    </div>

                </div>

                <!-- Question form -->
                <form id="assistantForm"
                      class="w-full min-w-0 p-3 sm:p-5 border-t border-slate-100 bg-slate-50">

                    <label for="assistantQuestion" class="sr-only">
                        Your question
                    </label>

                    <div class="grid grid-cols-3 sm:grid-cols-[150px_minmax(0,1fr)_52px_auto] gap-2 items-end">

                        <!-- Language -->
                        <div class="col-span-3 sm:col-span-1">

                            <label for="assistantLanguage"
                                   class="block text-xs sm:text-sm font-medium text-slate-700 mb-1">
                                Assistant language
                            </label>

                            <select id="assistantLanguage"
                                    class="w-full min-w-0 border border-slate-300 rounded-xl px-3 py-3 bg-white text-sm text-slate-700 focus:outline-none focus:ring-2 focus:ring-indigo-500">

                                <option value="auto" selected>Auto Detect</option>
                                <option value="en">English</option>
                                <option value="si">සිංහල</option>
                                <option value="singlish">Singlish</option>

                            </select>

                        </div>

                        <!-- Question -->
                        <div class="col-span-3 sm:col-span-1">

                            <input
                                id="assistantQuestion"
                                type="text"
                                maxlength="500"
                                autocomplete="off"
                                placeholder="Ask about bookings, tours, drivers or invoices..."
                                class="w-full min-w-0 px-4 py-3 bg-white border border-slate-300 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
                                required
                            >

                        </div>

                        <!-- Microphone -->
                        <button
                            type="button"
                            id="assistantMic"
                            class="col-span-1 h-[46px] w-full flex items-center justify-center border border-slate-200 rounded-xl bg-white hover:bg-slate-100 text-slate-700 transition"
                            title="Start voice input"
                            aria-label="Start voice input"
                        >
                            <i class="fa-solid fa-microphone text-lg"></i>
                        </button>

                        <!-- Ask -->
                        <button
                            id="assistantSend"
                            type="submit"
                            class="col-span-2 sm:col-span-1 h-[46px] px-4 sm:px-5 bg-indigo-600 hover:bg-indigo-700 disabled:opacity-60 text-white rounded-xl font-semibold text-sm transition whitespace-nowrap"
                        >
                            <i class="fa-solid fa-paper-plane mr-1 sm:mr-2"></i>
                            Ask
                        </button>

                    </div>

                    <!-- Voice status -->
                    <p id="assistantVoiceStatus"
                       class="assistant-voice-status text-xs text-slate-500 mt-2"
                       role="status"
                       aria-live="polite">
                        Select a language and type or use the microphone.
                    </p>

                    <p class="text-[11px] text-slate-500 mt-1">
                        This version only reads approved fields. It cannot change bookings,
                        invoices or other records.
                    </p>

                </form>

            </section>

            <p class="text-xs text-slate-500 mt-4 text-center px-2">
                Database reports are processed by this website's PHP/MySQL hosting.
                This assistant does not use an external AI API.
            </p>

        </main>

    </div>

    <!-- Existing reminder modal -->
    <?php include __DIR__ . '/includes/reminder_model.php'; ?>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

    <script src="<?= BASE_URL ?>admin/js/globle.js"></script>

    <script>
        window.PRIVATE_ASSISTANT_CONFIG = {
            apiUrl: <?= json_encode(
                rtrim((string) BASE_URL, '/') . '/admin/assistant_api',
                JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
            ) ?>,

            csrfToken: <?= json_encode(
                $_SESSION['assistant_csrf'],
                JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
            ) ?>
        };
    </script>

    <script src="<?= htmlspecialchars(
        rtrim((string) BASE_URL, '/') . '/admin/assistant.js',
        ENT_QUOTES,
        'UTF-8'
    ) ?>" defer></script>

</body>
</html>