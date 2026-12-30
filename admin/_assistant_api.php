<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('X-Content-Type-Options: nosniff');

require_once __DIR__ . '/auth.php';
requireLoginAjax();

function assistantReply(int $status, array $payload): never
{
    http_response_code($status);

    echo json_encode(
        $payload,
        JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
    );

    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    assistantReply(405, [
        'ok' => false,
        'message' => 'Method not allowed.'
    ]);
}

$role = currentUserRole();

if (!in_array($role, ['admin', 'manager', 'staff'], true)) {
    assistantReply(403, [
        'ok' => false,
        'message' => 'You do not have permission to use the assistant.'
    ]);
}

$input = json_decode(file_get_contents('php://input') ?: '', true);

if (!is_array($input)) {
    assistantReply(400, [
        'ok' => false,
        'message' => 'Invalid request.'
    ]);
}

$sentToken = (string)($input['csrf'] ?? '');
$sessionToken = (string)($_SESSION['assistant_csrf'] ?? '');

if (
    $sessionToken === '' ||
    $sentToken === '' ||
    !hash_equals($sessionToken, $sentToken)
) {
    assistantReply(403, [
        'ok' => false,
        'message' => 'Security check failed. Refresh the page and try again.'
    ]);
}

$question = trim((string)($input['question'] ?? ''));

$questionLength = function_exists('mb_strlen')
    ? mb_strlen($question, 'UTF-8')
    : strlen($question);

if ($question === '' || $questionLength > 500) {
    assistantReply(422, [
        'ok' => false,
        'message' => 'Please enter a question of 1–500 characters.'
    ]);
}

/* ---------------------------------------------------------
   HELPERS
--------------------------------------------------------- */

function assistantHas(string $question, array $terms): bool
{
    foreach ($terms as $term) {
        if (stripos($question, $term) !== false) {
            return true;
        }
    }

    return false;
}

function assistantLower(string $text): string
{
    return function_exists('mb_strtolower')
        ? mb_strtolower($text, 'UTF-8')
        : strtolower($text);
}

function assistantMoney($value): string
{
    return 'LKR ' . number_format((float)$value, 2);
}

function assistantDetectLanguage(string $question): string
{
    if (preg_match('/[\x{0D80}-\x{0DFF}]/u', $question)) {
        return 'si';
    }

    $q = strtolower($question);

    $singlishWords = [
        'mata', 'mage', 'oyata', 'api',
        'kiyada', 'keeyak', 'thiyenawada',
        'thiyenawa', 'monawada', 'mokakda',
        'nathi', 'kiyak', 'kohomada',
        'ganan', 'balanna', 'penwanna',
        'denna', 'apita', 'kenek', 'gewala',
        'gewanna', 'iwarai', 'issarahata',
        'sathiye', 'hambuna', 'naha', 'ne'
    ];

    foreach ($singlishWords as $word) {
        if (preg_match('/\b' . preg_quote($word, '/') . '\b/i', $q)) {
            return 'singlish';
        }
    }

    return 'en';
}

function assistantNormalizeQuestion(string $question): string
{
    $q = assistantLower($question);

    $replacements = [
        '/\bbooks\b/u' => 'bookings',
        '/\bbooking count\b/u' => 'total bookings',
        '/\bbookings count\b/u' => 'total bookings',
        '/\bhow many booking\b/u' => 'how many bookings',
        '/\bbookings number\b/u' => 'total bookings',
        '/\breservation count\b/u' => 'total reservations',
        '/\bdrivers missing\b/u' => 'unassigned drivers',
        '/\bthis week\b/u' => 'week bookings',
        '/\bcurrent week\b/u' => 'week bookings',
        '/\bweekly bookings\b/u' => 'week bookings'
    ];

    foreach ($replacements as $pattern => $replacement) {
        $q = preg_replace($pattern, $replacement, $q) ?? $q;
    }

    return trim($q);
}

function assistantPrepareQuestion(string $question): string
{
    $q = assistantNormalizeQuestion($question);

    $sinhala = [
        'වෙන්කිරීම්' => ' bookings ',
        'වෙන්කිරීම' => ' booking ',
        'සංචාර' => ' tours ',
        'චාරිකා' => ' tours ',
        'තත්ත්වය' => ' status ',
        'තත්ත්වයන්' => ' status ',
        'රියදුරු' => ' driver ',
        'රියදුරෙක්' => ' driver ',
        'රියදුරෙකු' => ' driver ',
        'නැති' => ' without ',
        'නොමැති' => ' without ',
        'ඉදිරි' => ' upcoming ',
        'ඉන්වොයිස්' => ' invoices ',
        'බිල්පත්' => ' invoices ',
        'නොගෙවූ' => ' unpaid ',
        'ගෙවීමට ඇති' => ' unpaid ',
        'කල් ඉකුත්' => ' overdue ',
        'ගුවන් තොටුපළ' => ' airport ',
        'මාරු කිරීම්' => ' transfers ',
        'මාරු කිරීම' => ' transfer ',
        'කීයක්' => ' how many ',
        'කීයද' => ' how many ',
        'මොනවාද' => ' list ',
        'මොනවද' => ' list ',
        'පෙන්වන්න' => ' show ',
        'බලන්න' => ' show ',
        'මේ සතියේ' => ' this week ',
        'මෙම සතියේ' => ' this week ',
        'සතියේ' => ' week ',
        'ඇණවුම් අංකය' => ' order number ',
        'ඇණවුම' => ' order '
    ];

    $q = str_replace(
        array_keys($sinhala),
        array_values($sinhala),
        $q
    );

    $singlish = [
        'me week eke' => ' this week ',
        'meka week eke' => ' this week ',
        'me sathiye' => ' this week ',
        'meka sathiye' => ' this week ',
        'sathiye' => ' week ',
        'week eke' => ' week ',
        'bookings wala' => ' bookings ',
        'booking wala' => ' bookings ',
        'tours wala' => ' tours ',
        'driver kenek nathi' => ' without driver ',
        'driver kenek naha' => ' without driver ',
        'driver kenek ne' => ' without driver ',
        'gewala nathi' => ' unpaid ',
        'gewanna thiyena' => ' unpaid ',
        'kal iwarai' => ' overdue ',
        'issarahata' => ' upcoming ',
        'ilanga' => ' upcoming ',
        'keeyak' => ' how many ',
        'kiyak' => ' how many ',
        'thiyenawada' => ' available ',
        'thiyenawa da' => ' available ',
        'monawada' => ' list ',
        'mokakda' => ' what ',
        'pennanna' => ' show ',
        'balanna' => ' show ',
        'order number eka' => ' order number ',
        'order no eka' => ' order number ',
        'order eke wisthara' => ' order details '
    ];

    foreach ($singlish as $from => $to) {
        $q = str_ireplace($from, $to, $q);
    }

    return trim(preg_replace('/\s+/u', ' ', $q) ?? $q);
}

function assistantText(string $key, string $lang, array $vars = []): string
{
    $messages = [
        'total' => [
            'en' => 'There are {n} bookings in the database.',
            'si' => 'දත්ත ගබඩාවේ මුළු bookings ගණන {n}යි.',
            'singlish' => 'Database eke total bookings ganana {n}i.'
        ],
        'status' => [
            'en' => 'Here is the booking count grouped by status.',
            'si' => 'Booking තත්ත්වය අනුව bookings ගණන මෙන්න.',
            'singlish' => 'Booking status anuwa bookings ganana mehema.'
        ],
        'overdue' => [
            'en' => 'There are {n} overdue unpaid invoices with a combined total of {amount}.',
            'si' => 'කල් ඉකුත් වූ නොගෙවූ invoices {n}ක් ඇත. මුළු වටිනාකම {amount}යි.',
            'singlish' => 'Overdue unpaid invoices {n}k thiyenawa. Total amount eka {amount}.'
        ],
        'unpaid' => [
            'en' => 'There are {n} unpaid invoices with a combined total of {amount}.',
            'si' => 'නොගෙවූ invoices {n}ක් ඇත. මුළු වටිනාකම {amount}යි.',
            'singlish' => 'Unpaid invoices {n}k thiyenawa. Total amount eka {amount}.'
        ],
        'unassigned' => [
            'en' => '{n} upcoming or undated bookings currently have no driver assigned.',
            'si' => 'ඉදිරි හෝ දිනයක් සඳහන් නොකළ bookings {n}කට තවම driver කෙනෙකු යොදවා නැත.',
            'singlish' => 'Upcoming hari date ekak nathi bookings {n}kata thawama driver kenek assign karala naha.'
        ],
        'unassigned_list' => [
            'en' => 'Here are the upcoming or undated bookings without an assigned driver.',
            'si' => 'රියදුරෙකු පවරා නොමැති ඉදිරි හෝ දිනයක් සඳහන් නොකළ bookings මෙන්න.',
            'singlish' => 'Driver kenek assign nokarapu upcoming bookings list eka mehema.'
        ],
        'upcoming' => [
            'en' => '{n} upcoming bookings found (showing up to 10).',
            'si' => 'ඉදිරි bookings {n}ක් හමු වුණා. උපරිම 10ක් පෙන්වයි.',
            'singlish' => 'Upcoming bookings {n}k hambuna. 10k dakwa pennanawa.'
        ],
        'transfers' => [
            'en' => '{n} transfers found for {date}.',
            'si' => '{date} දිනට transfers {n}ක් හමු වුණා.',
            'singlish' => '{date} dinata transfers {n}k hambuna.'
        ],
        'bookings_date' => [
            'en' => '{n} bookings found for {date}.',
            'si' => '{date} දිනට bookings {n}ක් හමු වුණා.',
            'singlish' => '{date} dinata bookings {n}k hambuna.'
        ],
        'week' => [
            'en' => '{n} bookings overlap this week ({start} to {end}, Monday to Sunday).',
            'si' => 'මෙම සතියේ ({start} සිට {end} දක්වා, සඳුදා සිට ඉරිදා දක්වා) bookings {n}ක් හමු වුණා.',
            'singlish' => 'Me week eke ({start} idan {end} dakwa, Monday to Sunday) bookings {n}k hambuna.'
        ],
        'agreement_found' => [
            'en' => 'The agreement for order number {order} is ready.',
            'si' => 'Order number {order} සඳහා ගිවිසුම සූදානම්.',
            'singlish' => 'Order number {order} eke agreement eka labaganna puluwan.'
        ],
        'agreement_missing' => [
            'en' => 'I found the booking, but it does not have a valid agreement link saved.',
            'si' => 'Booking එක හමු වුණා. නමුත් එයට වලංගු agreement link එකක් සුරැකී නැහැ.',
            'singlish' => 'Booking eka hambuna, namuth valid agreement link ekak save karala naha.'
        ],
        'order_missing' => [
            'en' => 'I could not find a booking with order number {order}. Please check the number and try again.',
            'si' => 'Order number {order} සඳහා booking එකක් හමු වුණේ නැහැ. අංකය පරීක්ෂා කර නැවත උත්සාහ කරන්න.',
            'singlish' => 'Order number {order} ta booking ekak hambune naha. Number eka check karala ayeth try karanna.'
        ],
        'unknown' => [
            'en' => "I don't recognise that question yet. Try asking about this week's bookings, an order number, total bookings, booking statuses, upcoming tours, unassigned drivers, unpaid invoices, overdue invoices, or transfers for a date.",
            'si' => 'මට ඒ ප්‍රශ්නය තවම හඳුනාගත නොහැක. මේ සතියේ bookings, order number එකක්, total bookings, booking status, upcoming tours, driver කෙනෙකු නැති bookings, unpaid invoices හෝ දිනයකට transfers ගැන අසන්න.',
            'singlish' => 'Mata me prashnaya thama therum ganna ba. Me week eke bookings, order number ekak, total bookings, booking status, upcoming tours, driver kenek nathi bookings, unpaid invoices hari date ekakata transfers gana ahanna.'
        ]
    ];

    $text = $messages[$key][$lang] ?? $messages[$key]['en'];

    foreach ($vars as $name => $value) {
        $text = str_replace('{' . $name . '}', (string)$value, $text);
    }

    return $text;
}

function assistantDateFromQuestion(string $question): ?string
{
    if (preg_match('/\b(20\d{2}-\d{2}-\d{2})\b/u', $question, $m)) {
        $d = DateTime::createFromFormat('!Y-m-d', $m[1]);

        return $d && $d->format('Y-m-d') === $m[1]
            ? $m[1]
            : null;
    }

    $q = assistantLower($question);

    if (
        preg_match('/\btoday\b/u', $q) ||
        strpos($q, 'අද') !== false ||
        preg_match('/\bada\b/u', $q)
    ) {
        return date('Y-m-d');
    }

    if (
        preg_match('/\btomorrow\b/u', $q) ||
        strpos($q, 'හෙට') !== false ||
        preg_match('/\bheta\b/u', $q)
    ) {
        return date('Y-m-d', strtotime('+1 day'));
    }

    if (
        preg_match('/\byesterday\b/u', $q) ||
        strpos($q, 'ඊයේ') !== false ||
        preg_match('/\biye\b/u', $q)
    ) {
        return date('Y-m-d', strtotime('-1 day'));
    }

    return null;
}

function assistantDateRangeFromQuestion(string $question): ?array
{
    $datePattern = '(20\d{2}-\d{2}-\d{2})';

    $patterns = [
        '/\bfrom\s+' . $datePattern . '\s+to\s+' . $datePattern . '\b/i',
        '/\bbetween\s+' . $datePattern . '\s+and\s+' . $datePattern . '\b/i',
        '/\b' . $datePattern . '\s+to\s+' . $datePattern . '\b/i'
    ];

    foreach ($patterns as $pattern) {
        if (preg_match($pattern, $question, $m)) {
            $start = DateTime::createFromFormat('!Y-m-d', $m[1]);
            $end = DateTime::createFromFormat('!Y-m-d', $m[2]);

            if (
                !$start || !$end ||
                $start->format('Y-m-d') !== $m[1] ||
                $end->format('Y-m-d') !== $m[2] ||
                $start > $end
            ) {
                return null;
            }

            return [$m[1], $m[2]];
        }
    }

    return null;
}

function assistantExtractOrderNumber(string $question): ?string
{
    if (preg_match('/BKG[\s_-]*\d{8,}/i', $question, $m)) {
        $number = strtoupper($m[0]);

        return preg_replace('/[\s_]+/', '-', $number);
    }

    $patterns = [
        '/\border\s*(?:number|no\.?)\s*[:#-]?\s*([A-Z0-9][A-Z0-9\/_-]*)/i',
        '/\border\s*[:#-]\s*([A-Z0-9][A-Z0-9\/_-]*)/i',
        '/\border\s+([A-Z0-9][A-Z0-9\/_-]*)/i',
        '/\bbooking\s+(?:number|no\.?)\s*[:#-]?\s*([A-Z0-9][A-Z0-9\/_-]*)/i'
    ];

    foreach ($patterns as $pattern) {
        if (preg_match($pattern, $question, $m)) {
            return strtoupper(trim($m[1]));
        }
    }

    return null;
}

function assistantExtractAgreementUrl(string $html): ?string
{
    if (trim($html) === '') {
        return null;
    }

    $href = null;

    if (class_exists('DOMDocument')) {
        $previous = libxml_use_internal_errors(true);

        $dom = new DOMDocument();

        $dom->loadHTML(
            '<?xml encoding="UTF-8"><div>' . $html . '</div>',
            LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING
        );

        $xpath = new DOMXPath($dom);
        $nodes = $xpath->query('//*[@id="agreement-pdf"]');

        if ($nodes && $nodes->length > 0) {
            $href = $nodes->item(0)->getAttribute('href');
        }

        libxml_clear_errors();
        libxml_use_internal_errors($previous);
    }

    if (!$href && preg_match(
        '/<a\b[^>]*id\s*=\s*["\']agreement-pdf["\'][^>]*>/i',
        $html,
        $anchor
    )) {
        if (preg_match('/\bhref\s*=\s*(["\'])(.*?)\1/i', $anchor[0], $match)) {
            $href = html_entity_decode(
                $match[2],
                ENT_QUOTES | ENT_HTML5,
                'UTF-8'
            );
        }
    }

    if (!$href) {
        return null;
    }

    $href = trim(html_entity_decode(
        $href,
        ENT_QUOTES | ENT_HTML5,
        'UTF-8'
    ));

    $scheme = strtolower((string)parse_url($href, PHP_URL_SCHEME));
    $host = strtolower((string)parse_url($href, PHP_URL_HOST));

    if (
        $scheme !== 'https' ||
        !in_array($host, ['docs.google.com', 'drive.google.com'], true) ||
        filter_var($href, FILTER_VALIDATE_URL) === false
    ) {
        return null;
    }

    return $href;
}

function assistantBookingIsInWeek(
    array $booking,
    string $monday,
    string $sunday
): bool {
    $start = (string)($booking['tour_start_date'] ?? '');
    $end = (string)($booking['tour_end_date'] ?? '');

    if ($start !== '' && $start !== '0000-00-00') {
        if ($end === '' || $end === '0000-00-00') {
            $end = $start;
        }

        if ($start <= $sunday && $end >= $monday) {
            return true;
        }
    }

    $pickup = (string)($booking['pickup_date'] ?? '');

    if ($pickup >= $monday && $pickup <= $sunday) {
        return true;
    }

    $transfers = json_decode((string)($booking['transfers'] ?? ''), true);

    if (is_array($transfers)) {
        foreach ($transfers as $transfer) {
            if (!is_array($transfer)) {
                continue;
            }

            $transferDate = (string)($transfer['date'] ?? '');

            if ($transferDate >= $monday && $transferDate <= $sunday) {
                return true;
            }
        }
    }

    return false;
}

function assistantNoDriverWhere(): string
{
    return "
        (driver_name IS NULL OR TRIM(driver_name) = '')
        AND (
            tour_start_date >= CURDATE()
            OR pickup_date >= CURDATE()
            OR (
                (tour_start_date IS NULL OR tour_start_date = '0000-00-00')
                AND (pickup_date IS NULL OR pickup_date = '0000-00-00')
            )
        )
        AND (status IS NULL OR status <> 'Canceled')
    ";
}

function assistantNoDriverRows(PDO $pdo): array
{
    $stmt = $pdo->query("
        SELECT
            order_number,
            guest_name,
            tour_title,
            tour_start_date,
            tour_end_date,
            pickup_date,
            status
        FROM bookings
        WHERE " . assistantNoDriverWhere() . "
        ORDER BY
            COALESCE(NULLIF(tour_start_date, '0000-00-00'), pickup_date) ASC,
            id ASC
        LIMIT 100
    ");

    $rows = [];

    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $rows[] = [
            (string)($r['order_number'] ?? '—'),
            (string)($r['guest_name'] ?? '—'),
            (string)($r['tour_title'] ?? '—'),
            (string)($r['tour_start_date'] ?? '—'),
            (string)($r['tour_end_date'] ?? '—'),
            (string)($r['pickup_date'] ?? '—'),
            'Unassigned',
            (string)($r['status'] ?? 'Not set')
        ];
    }

    return $rows;
}

/* ---------------------------------------------------------
   DATABASE AND LANGUAGE
--------------------------------------------------------- */

require_once __DIR__ . '/db.php';

$lang = assistantDetectLanguage($question);
$q = assistantPrepareQuestion($question);
$date = assistantDateFromQuestion($question);

try {
    $hasBooking = assistantHas($q, [
        'booking', 'reservation', 'tour', 'trip', 'schedule'
    ]);

    $hasTransfer = assistantHas($q, ['transfer', 'airport']);
    $hasInvoice = assistantHas($q, ['invoice']);

    /* -----------------------------------------------------
       FOLLOW-UP CONTEXT
    ----------------------------------------------------- */

    $previousContext = $_SESSION['assistant_context'] ?? [];

    $isListFollowUp = assistantHas($q, [
        'give me the list',
        'show me the list',
        'show the list',
        'list them',
        'show them',
        'give list',
        'list please',
        'details please',
        'give me all',
        'show all',
        'list all',
        'which bookings',
        'display all',
        'what are they'
    ]);

    $isExportFollowUp = assistantHas($q, [
        'can i export',
        'export this',
        'export it',
        'download this',
        'download it',
        'export report',
        'download report',
        'can you export',
        'please export'
    ]);

    /* -----------------------------------------------------
       EXPORT BOTH STATUS SUMMARY AND DETAILED BOOKINGS
    ----------------------------------------------------- */

    if (
        $isExportFollowUp &&
        ($previousContext['intent'] ?? '') === 'booking_status_summary'
    ) {
        $summaryStmt = $pdo->query("
            SELECT
                COALESCE(NULLIF(TRIM(status), ''), 'Not set') AS booking_status,
                COUNT(*) AS booking_count
            FROM bookings
            GROUP BY COALESCE(NULLIF(TRIM(status), ''), 'Not set')
            ORDER BY booking_count DESC
        ");

        $summaryRows = [];

        while ($row = $summaryStmt->fetch(PDO::FETCH_ASSOC)) {
            $summaryRows[] = [
                (string)$row['booking_status'],
                (string)$row['booking_count']
            ];
        }

        $detailsStmt = $pdo->query("
            SELECT
                order_number,
                guest_name,
                tour_title,
                tour_start_date,
                tour_end_date,
                pickup_date,
                driver_name,
                status
            FROM bookings
            ORDER BY
                COALESCE(NULLIF(tour_start_date, '0000-00-00'), pickup_date) DESC,
                id DESC
        ");

        $detailRows = [];

        while ($row = $detailsStmt->fetch(PDO::FETCH_ASSOC)) {
            $detailRows[] = [
                (string)($row['order_number'] ?? ''),
                (string)($row['guest_name'] ?? ''),
                (string)($row['tour_title'] ?? ''),
                (string)($row['tour_start_date'] ?? ''),
                (string)($row['tour_end_date'] ?? ''),
                (string)($row['pickup_date'] ?? ''),
                (string)($row['driver_name'] ?? ''),
                (string)($row['status'] ?? '')
            ];
        }

        assistantReply(200, [
            'ok' => true,
            'language' => $lang,
            'answer' => 'Your export files are ready. Download the status summary and the detailed bookings report below.',
            'export_reports' => [
                [
                    'filename' => 'booking-status-summary.csv',
                    'title' => 'Booking Status Summary',
                    'columns' => ['Status', 'Bookings'],
                    'rows' => $summaryRows
                ],
                [
                    'filename' => 'detailed-bookings-report.csv',
                    'title' => 'Detailed Bookings Report',
                    'columns' => [
                        'Order Number',
                        'Guest Name',
                        'Tour',
                        'Tour Start',
                        'Tour End',
                        'Pickup Date',
                        'Driver',
                        'Status'
                    ],
                    'rows' => $detailRows
                ]
            ]
        ]);
    }

    /* -----------------------------------------------------
       FOLLOW-UP: LIST UNASSIGNED BOOKINGS
    ----------------------------------------------------- */

    if (
        $isListFollowUp &&
        ($previousContext['intent'] ?? '') === 'unassigned'
    ) {
        $lang = assistantDetectLanguage($question);

        if (
            $lang === 'en' &&
            in_array(($previousContext['language'] ?? ''), ['si', 'singlish'], true)
        ) {
            $lang = $previousContext['language'];
        }

        $rows = assistantNoDriverRows($pdo);

        error_log(
            'Assistant unassigned booking list returned ' .
            count($rows) .
            ' rows.'
        );

        assistantReply(200, [
            'ok' => true,
            'language' => $lang,
            'answer' => assistantText('unassigned_list', $lang),
            'table' => [
                'title' => 'Upcoming bookings without a driver',
                'columns' => [
                    'Order #',
                    'Guest',
                    'Tour',
                    'Tour start',
                    'Tour end',
                    'Pickup',
                    'Driver',
                    'Status'
                ],
                'rows' => $rows
            ]
        ]);
    }

    /* -----------------------------------------------------
       1. AGREEMENT LOOKUP BY ORDER NUMBER
    ----------------------------------------------------- */

    $orderNumber = assistantExtractOrderNumber($question);

    $asksForAgreement = assistantHas($q, ['agreement', 'contract']);

    $asksForOrder = assistantHas($q, [
        'order',
        'order number',
        'order details',
        'booking details'
    ]);

    if (
        $orderNumber !== null &&
        ($asksForOrder || $hasBooking || $asksForAgreement)
    ) {
        $stmt = $pdo->prepare("
            SELECT order_number, agreement_link
            FROM bookings
            WHERE REPLACE(
                UPPER(TRIM(order_number)),
                '#',
                ''
            ) = REPLACE(
                UPPER(TRIM(:order_number)),
                '#',
                ''
            )
            LIMIT 1
        ");

        $stmt->execute([
            ':order_number' => $orderNumber
        ]);

        $booking = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$booking) {
            assistantReply(200, [
                'ok' => true,
                'language' => $lang,
                'answer' => assistantText('order_missing', $lang, [
                    'order' => $orderNumber
                ])
            ]);
        }

        if ($asksForAgreement) {
            $agreementUrl = assistantExtractAgreementUrl(
                (string)($booking['agreement_link'] ?? '')
            );

            if (!$agreementUrl) {
                assistantReply(200, [
                    'ok' => true,
                    'language' => $lang,
                    'answer' => assistantText('agreement_missing', $lang)
                ]);
            }

            assistantReply(200, [
                'ok' => true,
                'language' => $lang,
                'answer' => assistantText('agreement_found', $lang, [
                    'order' => (string)$booking['order_number']
                ]),
                'agreement' => [
                    'label' => 'Open / Download agreement',
                    'url' => $agreementUrl
                ]
            ]);
        }

        assistantReply(200, [
            'ok' => true,
            'language' => $lang,
            'answer' => 'Booking found. Please ask for a specific item, such as the agreement, if that is what you need.'
        ]);
    }

    /* -----------------------------------------------------
       2. DATE-RANGE BOOKINGS
    ----------------------------------------------------- */

    $dateRange = assistantDateRangeFromQuestion($question);

    if ($dateRange !== null && $hasBooking) {
        [$rangeStart, $rangeEnd] = $dateRange;

        $stmt = $pdo->prepare("
            SELECT *
            FROM bookings
            WHERE (status IS NULL OR status <> 'Canceled')
              AND (
                    (
                        tour_start_date IS NOT NULL
                        AND tour_start_date <= :range_end
                        AND COALESCE(
                            NULLIF(tour_end_date, '0000-00-00'),
                            tour_start_date
                        ) >= :range_start
                    )
                    OR pickup_date BETWEEN :pickup_start AND :pickup_end
                    OR (transfers IS NOT NULL AND transfers <> '')
              )
            ORDER BY COALESCE(tour_start_date, pickup_date) ASC, id ASC
        ");

        $stmt->execute([
            ':range_end' => $rangeEnd,
            ':range_start' => $rangeStart,
            ':pickup_start' => $rangeStart,
            ':pickup_end' => $rangeEnd
        ]);

        $rangeRows = [];

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $booking) {
            if (!assistantBookingIsInWeek($booking, $rangeStart, $rangeEnd)) {
                continue;
            }

            $rangeRows[] = [
                (string)($booking['order_number'] ?? '—'),
                (string)($booking['guest_name'] ?? '—'),
                (string)($booking['tour_title'] ?? '—'),
                (string)($booking['tour_start_date'] ?? '—'),
                (string)($booking['tour_end_date'] ?? '—'),
                (string)($booking['pickup_date'] ?? '—'),
                (string)($booking['driver_name'] ?? 'Unassigned'),
                (string)($booking['status'] ?? 'Not set')
            ];
        }

        $total = count($rangeRows);
        $rangeRows = array_slice($rangeRows, 0, 50);

        assistantReply(200, [
            'ok' => true,
            'language' => $lang,
            'answer' => "{$total} bookings found from {$rangeStart} to {$rangeEnd}.",
            'table' => [
                'title' => 'Bookings from ' . $rangeStart . ' to ' . $rangeEnd,
                'columns' => [
                    'Order #',
                    'Guest',
                    'Tour',
                    'Tour start',
                    'Tour end',
                    'Pickup',
                    'Driver',
                    'Status'
                ],
                'rows' => $rangeRows
            ]
        ]);
    }

    /* -----------------------------------------------------
       3. CURRENT WEEK BOOKINGS: MONDAY TO SUNDAY
    ----------------------------------------------------- */

    $asksForWeek = assistantHas($q, [
        'week',
        'weekly',
        'this week',
        'current week',
        'සතිය'
    ]);

    if ($asksForWeek && $hasBooking) {
        $today = new DateTimeImmutable('today');

        $monday = $today->modify('monday this week')->format('Y-m-d');
        $sunday = $today->modify('sunday this week')->format('Y-m-d');

        $stmt = $pdo->prepare("
            SELECT *
            FROM bookings
            WHERE (status IS NULL OR status <> 'Canceled')
              AND (
                    (
                        tour_start_date IS NOT NULL
                        AND tour_start_date <= :sunday
                        AND COALESCE(
                            NULLIF(tour_end_date, '0000-00-00'),
                            tour_start_date
                        ) >= :monday
                    )
                    OR pickup_date BETWEEN :pickup_start AND :pickup_end
                    OR (transfers IS NOT NULL AND transfers <> '')
              )
            ORDER BY COALESCE(tour_start_date, pickup_date) ASC, id ASC
        ");

        $stmt->execute([
            ':sunday' => $sunday,
            ':monday' => $monday,
            ':pickup_start' => $monday,
            ':pickup_end' => $sunday
        ]);

        $weekRows = [];

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $booking) {
            if (assistantBookingIsInWeek($booking, $monday, $sunday)) {
                $weekRows[] = [
                    (string)($booking['order_number'] ?? '—'),
                    (string)($booking['guest_name'] ?? '—'),
                    (string)($booking['tour_title'] ?? '—'),
                    (string)($booking['tour_start_date'] ?? '—'),
                    (string)($booking['tour_end_date'] ?? '—'),
                    (string)($booking['pickup_date'] ?? '—'),
                    (string)($booking['driver_name'] ?? 'Unassigned'),
                    (string)($booking['status'] ?? 'Not set')
                ];
            }
        }

        $_SESSION['assistant_context'] = [
            'intent' => 'week',
            'language' => $lang
        ];

        assistantReply(200, [
            'ok' => true,
            'language' => $lang,
            'answer' => assistantText('week', $lang, [
                'n' => count($weekRows),
                'start' => $monday,
                'end' => $sunday
            ]),
            'table' => [
                'title' => 'Bookings for this week',
                'columns' => [
                    'Order #',
                    'Guest',
                    'Tour',
                    'Tour start',
                    'Tour end',
                    'Pickup',
                    'Driver',
                    'Status'
                ],
                'rows' => $weekRows
            ]
        ]);
    }

    /* -----------------------------------------------------
       4. OVERDUE INVOICES
    ----------------------------------------------------- */

    if ($hasInvoice && assistantHas($q, ['overdue', 'late'])) {
        $stmt = $pdo->query("
            SELECT
                COUNT(*) AS invoice_count,
                COALESCE(SUM(grand_total), 0) AS invoice_total
            FROM invoices
            WHERE status = 'unpaid'
              AND due_date IS NOT NULL
              AND due_date < CURDATE()
        ");

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        assistantReply(200, [
            'ok' => true,
            'language' => $lang,
            'answer' => assistantText('overdue', $lang, [
                'n' => (int)$row['invoice_count'],
                'amount' => assistantMoney($row['invoice_total'])
            ])
        ]);
    }

    /* -----------------------------------------------------
       5. UNPAID INVOICES
    ----------------------------------------------------- */

    if ($hasInvoice && assistantHas($q, ['unpaid', 'outstanding'])) {
        $stmt = $pdo->query("
            SELECT
                COUNT(*) AS invoice_count,
                COALESCE(SUM(grand_total), 0) AS invoice_total
            FROM invoices
            WHERE status = 'unpaid'
        ");

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        assistantReply(200, [
            'ok' => true,
            'language' => $lang,
            'answer' => assistantText('unpaid', $lang, [
                'n' => (int)$row['invoice_count'],
                'amount' => assistantMoney($row['invoice_total'])
            ])
        ]);
    }

    /* -----------------------------------------------------
       6. BOOKINGS WITHOUT DRIVERS
    ----------------------------------------------------- */

    $asksForNoDriver = assistantHas($q, [
        'unassigned',
        'without driver',
        'without a driver',
        'no driver',
        'missing driver'
    ]);

    if ($asksForNoDriver) {
        $countStmt = $pdo->query("
            SELECT COUNT(*)
            FROM bookings
            WHERE " . assistantNoDriverWhere()
        );

        $total = (int)$countStmt->fetchColumn();

        $_SESSION['assistant_context'] = [
            'intent' => 'unassigned',
            'language' => $lang
        ];

        $asksForList = assistantHas($q, [
            'list',
            'show',
            'display',
            'which',
            'details'
        ]);

        $payload = [
            'ok' => true,
            'language' => $lang,
            'answer' => assistantText('unassigned', $lang, [
                'n' => $total
            ])
        ];

        if ($asksForList) {
            $payload['answer'] = assistantText('unassigned_list', $lang);

            $payload['table'] = [
                'title' => 'Upcoming bookings without a driver',
                'columns' => [
                    'Order #',
                    'Guest',
                    'Tour',
                    'Tour start',
                    'Tour end',
                    'Pickup',
                    'Driver',
                    'Status'
                ],
                'rows' => assistantNoDriverRows($pdo)
            ];
        }

        assistantReply(200, $payload);
    }

    /* -----------------------------------------------------
       7. TRANSFERS FOR A PARTICULAR DATE
    ----------------------------------------------------- */

    if ($date !== null && $hasTransfer) {
        $stmt = $pdo->query("
            SELECT order_number, guest_name, transfers, driver_name, status
            FROM bookings
            WHERE transfers IS NOT NULL
              AND transfers <> ''
              AND (status IS NULL OR status <> 'Canceled')
            ORDER BY id ASC
        ");

        $transferRows = [];

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $booking) {
            $transfers = json_decode((string)$booking['transfers'], true);

            if (!is_array($transfers)) {
                continue;
            }

            foreach ($transfers as $transfer) {
                if (
                    !is_array($transfer) ||
                    (string)($transfer['date'] ?? '') !== $date
                ) {
                    continue;
                }

                $title = (string)($transfer['title'] ?? '');
                $details = (string)($transfer['details'] ?? '');

                if (
                    assistantHas($q, ['airport']) &&
                    !preg_match('/airport/ui', $title . ' ' . $details)
                ) {
                    continue;
                }

                $transferRows[] = [
                    (string)($booking['order_number'] ?? '—'),
                    (string)($booking['guest_name'] ?? '—'),
                    $date,
                    $title,
                    $details,
                    (string)($booking['driver_name'] ?? 'Unassigned'),
                    assistantMoney($transfer['charge'] ?? 0)
                ];
            }
        }

        assistantReply(200, [
            'ok' => true,
            'language' => $lang,
            'answer' => assistantText('transfers', $lang, [
                'n' => count($transferRows),
                'date' => $date
            ]),
            'table' => [
                'title' => 'Transfers for ' . $date,
                'columns' => [
                    'Order #',
                    'Guest',
                    'Date',
                    'Transfer',
                    'Details',
                    'Driver',
                    'Charge'
                ],
                'rows' => $transferRows
            ]
        ]);
    }

    /* -----------------------------------------------------
       8. BOOKINGS FOR A PARTICULAR DATE
    ----------------------------------------------------- */

    if ($date !== null && $hasBooking) {
        $where = "
            (
                tour_start_date = :d1
                OR tour_end_date = :d2
                OR pickup_date = :d3
            )
            AND (status IS NULL OR status <> 'Canceled')
        ";

        $countStmt = $pdo->prepare("
            SELECT COUNT(DISTINCT id)
            FROM bookings
            WHERE $where
        ");

        $countStmt->execute([
            ':d1' => $date,
            ':d2' => $date,
            ':d3' => $date
        ]);

        $total = (int)$countStmt->fetchColumn();

        $stmt = $pdo->prepare("
            SELECT
                order_number,
                tour_title,
                tour_start_date,
                tour_end_date,
                pickup_date,
                driver_name,
                status
            FROM bookings
            WHERE $where
            ORDER BY id ASC
            LIMIT 50
        ");

        $stmt->execute([
            ':d1' => $date,
            ':d2' => $date,
            ':d3' => $date
        ]);

        $tableRows = [];

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $tableRows[] = [
                (string)($r['order_number'] ?? '—'),
                (string)($r['tour_title'] ?? '—'),
                (string)($r['tour_start_date'] ?? '—'),
                (string)($r['tour_end_date'] ?? '—'),
                (string)($r['pickup_date'] ?? '—'),
                (string)($r['driver_name'] ?? 'Unassigned'),
                (string)($r['status'] ?? 'Not set')
            ];
        }

        assistantReply(200, [
            'ok' => true,
            'language' => $lang,
            'answer' => assistantText('bookings_date', $lang, [
                'n' => $total,
                'date' => $date
            ]),
            'table' => [
                'title' => 'Bookings for ' . $date,
                'columns' => [
                    'Order #',
                    'Tour',
                    'Start',
                    'End',
                    'Pickup',
                    'Driver',
                    'Status'
                ],
                'rows' => $tableRows
            ]
        ]);
    }

    /* -----------------------------------------------------
       9. BOOKING STATUS SUMMARY
    ----------------------------------------------------- */

    if ($hasBooking && assistantHas($q, ['status', 'statuses'])) {
        $stmt = $pdo->query("
            SELECT
                COALESCE(NULLIF(TRIM(status), ''), 'Not set') AS booking_status,
                COUNT(*) AS total
            FROM bookings
            GROUP BY COALESCE(NULLIF(TRIM(status), ''), 'Not set')
            ORDER BY total DESC, booking_status ASC
        ");

        $rows = [];

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $rows[] = [
                (string)$r['booking_status'],
                (string)$r['total']
            ];
        }

        // Remember this report so the next "Can I export this?"
        // request can generate both CSV reports.
        $_SESSION['assistant_context'] = [
            'intent' => 'booking_status_summary',
            'language' => $lang
        ];

        assistantReply(200, [
            'ok' => true,
            'language' => $lang,
            'answer' => assistantText('status', $lang),
            'table' => [
                'title' => 'Bookings by status',
                'columns' => ['Status', 'Bookings'],
                'rows' => $rows
            ]
        ]);
    }

    /* -----------------------------------------------------
       10. UPCOMING BOOKINGS
    ----------------------------------------------------- */

    if ($hasBooking && assistantHas($q, ['upcoming', 'next'])) {
        $stmt = $pdo->query("
            SELECT
                order_number,
                tour_title,
                tour_start_date,
                tour_end_date,
                pickup_date,
                driver_name,
                status
            FROM bookings
            WHERE (
                tour_start_date >= CURDATE()
                OR pickup_date >= CURDATE()
            )
              AND (status IS NULL OR status <> 'Canceled')
            ORDER BY
                COALESCE(
                    NULLIF(tour_start_date, '0000-00-00'),
                    pickup_date
                ) ASC,
                id ASC
            LIMIT 10
        ");

        $rows = [];

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $rows[] = [
                (string)($r['order_number'] ?? '—'),
                (string)($r['tour_title'] ?? '—'),
                (string)($r['tour_start_date'] ?? $r['pickup_date'] ?? '—'),
                (string)($r['tour_end_date'] ?? '—'),
                (string)($r['driver_name'] ?? 'Unassigned'),
                (string)($r['status'] ?? 'Not set')
            ];
        }

        assistantReply(200, [
            'ok' => true,
            'language' => $lang,
            'answer' => assistantText('upcoming', $lang, [
                'n' => count($rows)
            ]),
            'table' => [
                'title' => 'Upcoming bookings',
                'columns' => [
                    'Order #',
                    'Tour',
                    'Start / pickup',
                    'End',
                    'Driver',
                    'Status'
                ],
                'rows' => $rows
            ]
        ]);
    }

    /* -----------------------------------------------------
       11. TOTAL BOOKINGS
    ----------------------------------------------------- */

    if (
        $hasBooking &&
        assistantHas($q, ['total', 'how many', 'count', 'available'])
    ) {
        $total = (int)$pdo->query(
            "SELECT COUNT(*) FROM bookings"
        )->fetchColumn();

        assistantReply(200, [
            'ok' => true,
            'language' => $lang,
            'answer' => assistantText('total', $lang, [
                'n' => $total
            ]),
            'data' => [
                'total' => $total
            ]
        ]);
    }

    /* -----------------------------------------------------
       12. UNKNOWN QUESTION
    ----------------------------------------------------- */

    assistantReply(200, [
        'ok' => true,
        'language' => $lang,
        'answer' => assistantText('unknown', $lang)
    ]);

} catch (PDOException $e) {
    error_log('Private assistant database error: ' . $e->getMessage());

    assistantReply(500, [
        'ok' => false,
        'message' => 'I could not complete that database report. Please check the server error log.'
    ]);

} catch (Throwable $e) {
    error_log('Private assistant error: ' . $e->getMessage());

    assistantReply(500, [
        'ok' => false,
        'message' => 'An unexpected error occurred.'
    ]);
}