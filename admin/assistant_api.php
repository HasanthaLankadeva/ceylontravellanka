<?php
declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| PRIVATE ADMIN ASSISTANT API
|--------------------------------------------------------------------------
| Private PHP/MySQL assistant.
| No external AI provider.
| Read-only database access.
|--------------------------------------------------------------------------
*/

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

require_once __DIR__ . '/auth.php';

requireLoginAjax();

/*
|--------------------------------------------------------------------------
| ROLE ACCESS
|--------------------------------------------------------------------------
*/

requireRoleAjax(['admin', 'manager', 'staff']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    assistantReply(405, [
        'ok' => false,
        'message' => 'Method not allowed.'
    ]);
}

$question = trim((string)($_POST['question'] ?? ''));

if ($question === '') {
    assistantReply(400, [
        'ok' => false,
        'message' => 'Please enter a question.'
    ]);
}

if (strlen($question) > 1000) {
    assistantReply(400, [
        'ok' => false,
        'message' => 'Your question is too long.'
    ]);
}



/*
|--------------------------------------------------------------------------
| CSRF VALIDATION
|--------------------------------------------------------------------------
*/

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$sessionToken = $_SESSION['assistant_csrf'] ?? '';
$postedToken = $_POST['csrf_token'] ?? '';

if (
    !is_string($sessionToken) ||
    !is_string($postedToken) ||
    $sessionToken === '' ||
    $postedToken === '' ||
    !hash_equals($sessionToken, $postedToken)
) {
    assistantReply(403, [
        'ok' => false,
        'message' => 'Security validation failed. Refresh the page and try again.'
    ]);
}

/*
|--------------------------------------------------------------------------
| READ QUESTION
|--------------------------------------------------------------------------
*/

$question = trim((string)($_POST['question'] ?? ''));

if ($question === '') {
    assistantReply(400, [
        'ok' => false,
        'message' => 'Please enter a question.'
    ]);
}

if (strlen($question) > 1000) {
    assistantReply(400, [
        'ok' => false,
        'message' => 'Your question is too long.'
    ]);
}

/*
|--------------------------------------------------------------------------
| JSON RESPONSE
|--------------------------------------------------------------------------
*/

function assistantReply(int $status, array $payload): never
{
    http_response_code($status);

    echo json_encode(
        $payload,
        JSON_UNESCAPED_UNICODE |
        JSON_UNESCAPED_SLASHES |
        JSON_INVALID_UTF8_SUBSTITUTE
    );

    exit;
}

/*
|--------------------------------------------------------------------------
| TEXT HELPERS
|--------------------------------------------------------------------------
*/

function assistantLower(string $text): string
{
    if (function_exists('mb_strtolower')) {
        return mb_strtolower($text, 'UTF-8');
    }

    return strtolower($text);
}

function assistantHas(string $text, array $terms): bool
{
    $text = assistantLower($text);

    foreach ($terms as $term) {
        $term = assistantLower((string)$term);

        if ($term !== '' && strpos($text, $term) !== false) {
            return true;
        }
    }

    return false;
}

function assistantMoney(mixed $amount): string
{
    return number_format((float)$amount, 2, '.', ',');
}

/*
|--------------------------------------------------------------------------
| LANGUAGE DETECTION
|--------------------------------------------------------------------------
*/

function assistantDetectLanguage(string $question): string
{
    if (preg_match('/[\x{0D80}-\x{0DFF}]/u', $question)) {
        return 'si';
    }

    if (
        preg_match(
            '/\b(mata|mage|oya|kohomada|kiyada|thiyenawada|nathi|karanna|denna)\b/i',
            $question
        )
    ) {
        return 'singlish';
    }

    return 'en';
}

/*
|--------------------------------------------------------------------------
| QUESTION NORMALISATION
|--------------------------------------------------------------------------
*/

function assistantNormalizeQuestion(string $question): string
{
    $question = assistantLower(trim($question));

    $replacements = [
        'books' => 'bookings',
        'book' => 'booking',
        'agreements' => 'agreement',
        'contracts' => 'contract',
        'drivers' => 'driver',
        'tours' => 'tour',
        'clients' => 'client',
        'customers' => 'customer',
        'tomorrows' => 'tomorrow',
        'todays' => 'today',
    ];

    foreach ($replacements as $from => $to) {
        $question = preg_replace(
            '/\b' . preg_quote($from, '/') . '\b/i',
            $to,
            $question
        ) ?? $question;
    }

    return $question;
}

function assistantPrepareQuestion(string $question): string
{
    return assistantNormalizeQuestion($question);
}

/*
|--------------------------------------------------------------------------
| DATE HELPERS
|--------------------------------------------------------------------------
*/

function assistantDateFromQuestion(string $question): ?string
{
    $question = assistantLower($question);

    if (preg_match('/\b(20\d{2}-\d{2}-\d{2})\b/', $question, $match)) {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $match[1]);

        if ($date && $date->format('Y-m-d') === $match[1]) {
            return $match[1];
        }
    }

    $today = new DateTimeImmutable('today');

    if (assistantHas($question, ['tomorrow', 'heta', 'hēta'])) {
        return $today->modify('+1 day')->format('Y-m-d');
    }

    if (assistantHas($question, ['yesterday', 'iye'])) {
        return $today->modify('-1 day')->format('Y-m-d');
    }

    if (assistantHas($question, ['today', 'ada'])) {
        return $today->format('Y-m-d');
    }

    return null;
}

function assistantDateRangeFromQuestion(string $question): ?array
{
    $question = assistantLower($question);

    if (
        preg_match(
            '/(20\d{2}-\d{2}-\d{2}).*?\b(?:to|until|and)\b.*?(20\d{2}-\d{2}-\d{2})/',
            $question,
            $match
        )
    ) {
        $start = DateTimeImmutable::createFromFormat('!Y-m-d', $match[1]);
        $end = DateTimeImmutable::createFromFormat('!Y-m-d', $match[2]);

        if (
            $start &&
            $end &&
            $start->format('Y-m-d') === $match[1] &&
            $end->format('Y-m-d') === $match[2] &&
            $start <= $end
        ) {
            return [$match[1], $match[2]];
        }
    }

    return null;
}

/*
|--------------------------------------------------------------------------
| ORDER NUMBER EXTRACTION
|--------------------------------------------------------------------------
*/

function assistantExtractOrderNumber(string $question): ?string
{
    if (
        preg_match(
            '/#?\s*(BKG[\s_-]*\d{8,})/i',
            $question,
            $match
        )
    ) {
        return strtoupper(
            preg_replace('/\s+/', '', $match[1]) ?? $match[1]
        );
    }

    return null;
}

/*
|--------------------------------------------------------------------------
| AGREEMENT URL VALIDATION AND PDF CONVERSION
|--------------------------------------------------------------------------
*/

function assistantExtractAgreementUrl(string $value): ?string
{
    $value = trim($value);

    if ($value === '') {
        return null;
    }

    // Extract href from stored HTML.
    if (preg_match(
        "/href\s*=\s*([\"'])(.*?)\\1/i",
        $value,
        $matches
    )) {
        $value = html_entity_decode(
            $matches[2],
            ENT_QUOTES | ENT_HTML5,
            'UTF-8'
        );
    }

    $value = trim($value);

    if (!filter_var($value, FILTER_VALIDATE_URL)) {
        return null;
    }

    $parts = parse_url($value);

    if (!$parts) {
        return null;
    }

    $scheme = strtolower($parts['scheme'] ?? '');
    $host = strtolower($parts['host'] ?? '');

    if ($scheme !== 'https') {
        return null;
    }

    if ($host !== 'docs.google.com') {
        return null;
    }

    $path = $parts['path'] ?? '';

    // Extract the Google Docs document ID.
    if (!preg_match(
        '#^/document/d/([a-zA-Z0-9_-]+)(?:/|$)#',
        $path,
        $idMatch
    )) {
        return null;
    }

    $documentId = $idMatch[1];

    // Always return the PDF export URL.
    return 'https://docs.google.com/document/d/'
        . rawurlencode($documentId)
        . '/export?format=pdf';
}

/*
|--------------------------------------------------------------------------
| DATABASE CONNECTION
|--------------------------------------------------------------------------
*/

require_once __DIR__ . '/db.php';

if (!isset($pdo) || !$pdo instanceof PDO) {
    assistantReply(500, [
        'ok' => false,
        'message' => 'Database connection is unavailable.'
    ]);
}

if (!preg_match('/agreement|contract/i', $question)) {
    require __DIR__ . '/assistant_ai.php'; // always exits
}

/*
|--------------------------------------------------------------------------
| PREPARED QUESTION CONTEXT
|--------------------------------------------------------------------------
*/

$lang = assistantDetectLanguage($question);
$q = assistantPrepareQuestion($question);
$date = assistantDateFromQuestion($question);

$hasBooking = assistantHas($q, [
    'booking',
    'tour',
    'order',
    'guest',
    'client',
    'driver',
    'transfer'
]);

$hasTransfer = assistantHas($q, [
    'transfer',
    'airport pickup',
    'airport drop'
]);

$hasInvoice = assistantHas($q, [
    'invoice',
    'unpaid',
    'outstanding',
    'overdue'
]);

/*
|--------------------------------------------------------------------------
| RESPONSE TEXT
|--------------------------------------------------------------------------
*/

function assistantText(
    string $key,
    string $lang = 'en',
    array $data = []
): string {
    $translations = [
        'en' => [
            'order_missing' => 'I could not find booking {order}. Please check the order number.',
            'agreement_missing' => 'This booking does not have a valid Google Drive or Google Docs agreement link.',
            'agreement_found' => 'Agreement found for booking {order}.',
            'driver_missing' => 'No driver has been assigned to this booking.',
            'client_missing' => 'Client information is unavailable.',
            'tour_missing' => 'Tour information is unavailable.',
            'status' => 'Here is the booking count grouped by status.',
            'week' => '{n} bookings found from {start} to {end}.',
            'unknown' => 'I could not recognise that question. Try asking about bookings, drivers, clients, agreements, weekly tours, transfers or invoices.'
        ],
        'si' => [
            'order_missing' => 'Booking {order} eka hambune naha. Order number eka check karanna.',
            'agreement_missing' => 'Me booking ekata valid agreement link ekak naha.',
            'agreement_found' => 'Booking {order} sandaha agreement eka hambuna.',
            'driver_missing' => 'Me booking ekata driver kenek assign karala naha.',
            'client_missing' => 'Client details labaganna baha.',
            'tour_missing' => 'Tour details labaganna baha.',
            'status' => 'Booking status anuwa summary eka meka.',
            'week' => '{start} sita {end} dakwa bookings {n} k hambuna.',
            'unknown' => 'Obage prashnaya therum ganna baha. Bookings, drivers, clients, agreements, weekly tours, transfers ho invoices gana ahanna.'
        ],
        'singlish' => [
            'order_missing' => 'Booking {order} eka hambune naha. Order number eka check karala ayeth try karanna.',
            'agreement_missing' => 'Me booking ekata agreement link ekak naha.',
            'agreement_found' => 'Booking {order} eke agreement eka hambuna.',
            'driver_missing' => 'Me booking ekata driver kenek assign karala naha.',
            'client_missing' => 'Client details hoyaganna baha.',
            'tour_missing' => 'Tour details hoyaganna baha.',
            'status' => 'Booking status anuwa summary eka meka.',
            'week' => 'Me sathiye {start} sita {end} dakwa bookings {n} k thiyenawa.',
            'unknown' => 'Mata me prashnaya therum ganna baha. Booking, driver, client, agreement, weekly tours, transfers hari invoices gana ahanna.'
        ]
    ];

    $language = isset($translations[$lang])
        ? $lang
        : 'en';

    $message = $translations[$language][$key]
        ?? $translations['en'][$key]
        ?? 'Request completed.';

    foreach ($data as $name => $value) {
        $message = str_replace(
            '{' . $name . '}',
            (string)$value,
            $message
        );
    }

    return $message;
}

/*
|--------------------------------------------------------------------------
| CHECK WHETHER A BOOKING OVERLAPS A DATE RANGE
|--------------------------------------------------------------------------
*/

function assistantBookingIsInWeek(
    array $booking,
    string $rangeStart,
    string $rangeEnd
): bool {
    $start = trim((string)($booking['tour_start_date'] ?? ''));
    $end = trim((string)($booking['tour_end_date'] ?? ''));
    $pickup = trim((string)($booking['pickup_date'] ?? ''));

    if ($start !== '' && $start !== '0000-00-00') {
        if ($end === '' || $end === '0000-00-00') {
            $end = $start;
        }

        if ($start <= $rangeEnd && $end >= $rangeStart) {
            return true;
        }
    }

    if (
        $pickup !== '' &&
        $pickup !== '0000-00-00' &&
        $pickup >= $rangeStart &&
        $pickup <= $rangeEnd
    ) {
        return true;
    }

    $transfers = json_decode(
        (string)($booking['transfers'] ?? ''),
        true
    );

    if (is_array($transfers)) {
        foreach ($transfers as $transfer) {
            if (!is_array($transfer)) {
                continue;
            }

            $transferDate = (string)($transfer['date'] ?? '');

            if (
                $transferDate >= $rangeStart &&
                $transferDate <= $rangeEnd
            ) {
                return true;
            }
        }
    }

    return false;
}

/*
|--------------------------------------------------------------------------
| MAIN REQUEST HANDLER
|--------------------------------------------------------------------------
*/

try {

    /*
    |--------------------------------------------------------------------------
    | 1. BOOKING LOOKUP BY ORDER NUMBER
    |--------------------------------------------------------------------------
    */

    $orderNumber = assistantExtractOrderNumber($question);

    $previousContext = $_SESSION['assistant_context'] ?? [];

    $isAgreementFollowUp = assistantHas($q, [
        'agreement',
        'contract',
        'agreement please',
        'show agreement',
        'open agreement'
    ]);

    if (
        $orderNumber === null &&
        $isAgreementFollowUp &&
        !empty($previousContext['order_number'])
    ) {
        $orderNumber = (string)$previousContext['order_number'];
    }

    $asksForAgreement = assistantHas($q, [
        'agreement',
        'contract'
    ]);

    $asksForDriver = assistantHas($q, [
        'driver',
        'chauffeur'
    ]);

    $asksForClient = assistantHas($q, [
        'client details',
        'customer details',
        'guest details',
        'client information',
        'customer information',
        'contact details',
        'guest information'
    ]);

    $asksForTourSummary = assistantHas($q, [
        'tour summary',
        'summary of this tour',
        'booking summary',
        'tour details',
        'booking details',
        'summery'
    ]);

    $asksForOrder = assistantHas($q, [
        'order',
        'booking'
    ]);

    if (
        $orderNumber !== null &&
        (
            $asksForOrder ||
            $hasBooking ||
            $asksForAgreement ||
            $asksForDriver ||
            $asksForClient ||
            $asksForTourSummary
        )
    ) {
        $stmt = $pdo->prepare("
            SELECT
                id,
                order_number,
                guest_name,
                paging_name,
                guest_mobile,
                guest_email,
                adults,
                children,
                tour_title,
                tour_days,
                tour_start_date,
                tour_end_date,
                pickup_from,
                pickup_date,
                arrival_time,
                vehicle_model,
                itinerary,
                driver_name,
                driver_mobile,
                status,
                agreement_link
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

        $_SESSION['assistant_context'] = [
            'intent' => 'booking_lookup',
            'order_number' => (string)$booking['order_number'],
            'language' => $lang
        ];

        if (!$booking) {
            assistantReply(200, [
                'ok' => true,
                'language' => $lang,
                'answer' => assistantText('order_missing', $lang, [
                    'order' => $orderNumber
                ])
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | AGREEMENT REQUEST
        |--------------------------------------------------------------------------
        */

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
                    'label' => 'Download Agreement (PDF)',
                    'url' => $agreementUrl
                ]
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | DRIVER REQUEST
        |--------------------------------------------------------------------------
        */

        if ($asksForDriver) {
            $driver = trim((string)($booking['driver_name'] ?? ''));

            if ($driver === '') {
                assistantReply(200, [
                    'ok' => true,
                    'language' => $lang,
                    'answer' => assistantText('driver_missing', $lang)
                ]);
            }

            $driverData = [
                'Driver' => $driver
            ];

            if (assistantHas($q, [
                'driver mobile',
                'driver phone',
                'driver contact'
            ])) {
                $driverData['Driver mobile'] =
                    (string)($booking['driver_mobile'] ?? 'Not available');
            }

            assistantReply(200, [
                'ok' => true,
                'language' => $lang,
                'answer' => 'Driver details for ' . $booking['order_number'],
                'details' => $driverData
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | CLIENT DETAILS REQUEST
        |--------------------------------------------------------------------------
        */

        if ($asksForClient) {
            $clientData = [
                'Guest name' => $booking['guest_name'] ?? '',
                'Paging name' => $booking['paging_name'] ?? '',
                'Mobile' => $booking['guest_mobile'] ?? '',
                'Email' => $booking['guest_email'] ?? '',
                'Adults' => $booking['adults'] ?? 0,
                'Children' => $booking['children'] ?? 0,
                'Pickup location' => $booking['pickup_from'] ?? '',
                'Pickup date' => $booking['pickup_date'] ?? ''
            ];

            assistantReply(200, [
                'ok' => true,
                'language' => $lang,
                'answer' => 'Client details for ' . $booking['order_number'],
                'details' => $clientData
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | TOUR SUMMARY REQUEST
        |--------------------------------------------------------------------------
        */

        if ($asksForTourSummary) {
            $tourData = [
                'Order number' => $booking['order_number'],
                'Guest' => $booking['guest_name'],
                'Tour' => $booking['tour_title'],
                'Tour days' => $booking['tour_days'],
                'Start date' => $booking['tour_start_date'],
                'End date' => $booking['tour_end_date'],
                'Pickup location' => $booking['pickup_from'],
                'Pickup date' => $booking['pickup_date'],
                'Vehicle' => $booking['vehicle_model'],
                'Driver' => $booking['driver_name'] ?: 'Unassigned',
                'Status' => $booking['status'] ?: 'Not set',
                'Itinerary' => $booking['itinerary']
            ];

            assistantReply(200, [
                'ok' => true,
                'language' => $lang,
                'answer' => 'Tour summary for ' . $booking['order_number'],
                'details' => $tourData
            ]);
        }

        assistantReply(200, [
            'ok' => true,
            'language' => $lang,
            'answer' => 'Booking found. Ask for its driver, client details, tour summary or agreement.'
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | 2. DATE-RANGE BOOKINGS
    |--------------------------------------------------------------------------
    */

    $dateRange = assistantDateRangeFromQuestion($question);

    if ($dateRange !== null && $hasBooking) {
        [$rangeStart, $rangeEnd] = $dateRange;

        $stmt = $pdo->prepare("
            SELECT
                order_number,
                guest_name,
                tour_title,
                tour_start_date,
                tour_end_date,
                pickup_date,
                transfers,
                driver_name,
                status
            FROM bookings
            WHERE (status IS NULL OR status NOT IN ('Canceled', 'Cancelled'))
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
            ORDER BY COALESCE(tour_start_date, pickup_date) ASC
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
                (string)($booking['driver_name'] ?: 'Unassigned'),
                (string)($booking['status'] ?? 'Not set')
            ];
        }

        assistantReply(200, [
            'ok' => true,
            'language' => $lang,
            'answer' => count($rangeRows) . " bookings found from {$rangeStart} to {$rangeEnd}.",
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
                'rows' => array_slice($rangeRows, 0, 100)
            ]
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | 3. CURRENT WEEK BOOKINGS — MONDAY TO SUNDAY
    |--------------------------------------------------------------------------
    */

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
            SELECT
                order_number,
                guest_name,
                tour_title,
                tour_start_date,
                tour_end_date,
                pickup_date,
                transfers,
                driver_name,
                status
            FROM bookings
            WHERE (status IS NULL OR status NOT IN ('Canceled', 'Cancelled'))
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
            ORDER BY COALESCE(tour_start_date, pickup_date) ASC
        ");

        $stmt->execute([
            ':sunday' => $sunday,
            ':monday' => $monday,
            ':pickup_start' => $monday,
            ':pickup_end' => $sunday
        ]);

        $weekRows = [];

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $booking) {
            if (!assistantBookingIsInWeek($booking, $monday, $sunday)) {
                continue;
            }

            $weekRows[] = [
                (string)($booking['order_number'] ?? '—'),
                (string)($booking['guest_name'] ?? '—'),
                (string)($booking['tour_title'] ?? '—'),
                (string)($booking['tour_start_date'] ?? '—'),
                (string)($booking['tour_end_date'] ?? '—'),
                (string)($booking['pickup_date'] ?? '—'),
                (string)($booking['driver_name'] ?: 'Unassigned'),
                (string)($booking['status'] ?? 'Not set')
            ];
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
                'rows' => array_slice($weekRows, 0, 100)
            ]
        ]);
    }

        /*
    |--------------------------------------------------------------------------
    | HELPER: BOOKINGS WITHOUT AN ASSIGNED DRIVER
    |--------------------------------------------------------------------------
    */

    function assistantNoDriverWhere(): string
    {
        return "
            (
                driver_name IS NULL
                OR TRIM(driver_name) = ''
            )
            AND (
                tour_start_date >= CURDATE()
                OR pickup_date >= CURDATE()
                OR (
                    (tour_start_date IS NULL OR tour_start_date = '0000-00-00')
                    AND
                    (pickup_date IS NULL OR pickup_date = '0000-00-00')
                )
            )
            AND (
                status IS NULL
                OR LOWER(TRIM(status)) NOT IN ('canceled', 'cancelled')
            )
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
                COALESCE(
                    NULLIF(tour_start_date, '0000-00-00'),
                    NULLIF(pickup_date, '0000-00-00')
                ) ASC,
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

    /*
    |--------------------------------------------------------------------------
    | 4. OVERDUE INVOICES
    |--------------------------------------------------------------------------
    */

    if (
        $hasInvoice &&
        assistantHas($q, ['overdue', 'late'])
    ) {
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
            'answer' => (int)$row['invoice_count']
                . ' overdue invoices found. Total outstanding: '
                . assistantMoney($row['invoice_total'])
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | 5. UNPAID INVOICES
    |--------------------------------------------------------------------------
    */

    if (
        $hasInvoice &&
        assistantHas($q, ['unpaid', 'outstanding'])
    ) {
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
            'answer' => (int)$row['invoice_count']
                . ' unpaid invoices found. Total outstanding: '
                . assistantMoney($row['invoice_total'])
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | 6. BOOKINGS WITHOUT DRIVERS
    |--------------------------------------------------------------------------
    */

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
            'details',
            'all'
        ]);

        $payload = [
            'ok' => true,
            'language' => $lang,
            'answer' => $total
                . ' upcoming or undated bookings currently have no driver assigned.'
        ];

        if ($asksForList) {
            $rows = assistantNoDriverRows($pdo);

            $payload['answer'] =
                'Here are the upcoming or undated bookings without an assigned driver.';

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
                'rows' => $rows
            ];
        }

        assistantReply(200, $payload);
    }

    /*
    |--------------------------------------------------------------------------
    | 7. TOMORROW'S TOURS — TOURS STARTING TOMORROW ONLY
    |--------------------------------------------------------------------------
    */

    $asksForTomorrowStarts = (
        assistantHas($q, ['tomorrow', 'heta', 'hēta']) &&
        assistantHas($q, ['start', 'starting', 'starts', 'begin', 'begins'])
    );

    if ($asksForTomorrowStarts && $hasBooking) {
        $tomorrow = (new DateTimeImmutable('today'))
            ->modify('+1 day')
            ->format('Y-m-d');

        $stmt = $pdo->prepare("
            SELECT
                order_number,
                guest_name,
                tour_title,
                tour_start_date,
                tour_end_date,
                driver_name,
                status
            FROM bookings
            WHERE tour_start_date = :tomorrow
              AND (
                    status IS NULL
                    OR LOWER(TRIM(status)) NOT IN (
                        'ongoing',
                        'completed',
                        'canceled',
                        'cancelled'
                    )
              )
            ORDER BY id ASC
            LIMIT 100
        ");

        $stmt->execute([
            ':tomorrow' => $tomorrow
        ]);

        $rows = [];

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $rows[] = [
                (string)($r['order_number'] ?? '—'),
                (string)($r['guest_name'] ?? '—'),
                (string)($r['tour_title'] ?? '—'),
                (string)($r['tour_start_date'] ?? '—'),
                (string)($r['tour_end_date'] ?? '—'),
                (string)($r['driver_name'] ?: 'Unassigned'),
                (string)($r['status'] ?? 'Not set')
            ];
        }

        assistantReply(200, [
            'ok' => true,
            'language' => $lang,
            'answer' => count($rows)
                . " tours are scheduled to start tomorrow ({$tomorrow}).",
            'table' => [
                'title' => "Tours starting tomorrow — {$tomorrow}",
                'columns' => [
                    'Order #',
                    'Guest',
                    'Tour',
                    'Start date',
                    'End date',
                    'Driver',
                    'Status'
                ],
                'rows' => $rows
            ]
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | 8. TRANSFERS FOR A PARTICULAR DATE
    |--------------------------------------------------------------------------
    */

    if ($date !== null && $hasTransfer) {
        $stmt = $pdo->query("
            SELECT
                order_number,
                guest_name,
                transfers,
                driver_name,
                status
            FROM bookings
            WHERE transfers IS NOT NULL
              AND transfers <> ''
              AND (
                    status IS NULL
                    OR LOWER(TRIM(status)) NOT IN ('canceled', 'cancelled')
              )
            ORDER BY id ASC
        ");

        $transferRows = [];

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $booking) {
            $transfers = json_decode(
                (string)$booking['transfers'],
                true
            );

            if (!is_array($transfers)) {
                continue;
            }

            foreach ($transfers as $transfer) {
                if (!is_array($transfer)) {
                    continue;
                }

                if ((string)($transfer['date'] ?? '') !== $date) {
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
                    (string)($booking['driver_name'] ?: 'Unassigned'),
                    assistantMoney($transfer['charge'] ?? 0)
                ];
            }
        }

        assistantReply(200, [
            'ok' => true,
            'language' => $lang,
            'answer' => count($transferRows)
                . " transfers found for {$date}.",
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

    /*
    |--------------------------------------------------------------------------
    | 9. BOOKINGS FOR A PARTICULAR DATE
    |--------------------------------------------------------------------------
    */

    if ($date !== null && $hasBooking) {
        $where = "
            (
                tour_start_date = :d1
                OR tour_end_date = :d2
                OR pickup_date = :d3
            )
            AND (
                status IS NULL
                OR LOWER(TRIM(status)) NOT IN ('canceled', 'cancelled')
            )
        ";

        $countStmt = $pdo->prepare("
            SELECT COUNT(DISTINCT id)
            FROM bookings
            WHERE {$where}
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
            WHERE {$where}
            ORDER BY id ASC
            LIMIT 100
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
                (string)($r['driver_name'] ?: 'Unassigned'),
                (string)($r['status'] ?? 'Not set')
            ];
        }

        assistantReply(200, [
            'ok' => true,
            'language' => $lang,
            'answer' => "{$total} bookings found for {$date}.",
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

    /*
    |--------------------------------------------------------------------------
    | 10. BOOKING STATUS SUMMARY
    |--------------------------------------------------------------------------
    */

    if (
        $hasBooking &&
        assistantHas($q, ['status', 'statuses'])
    ) {
        $stmt = $pdo->query("
            SELECT
                COALESCE(
                    NULLIF(TRIM(status), ''),
                    'Not set'
                ) AS booking_status,
                COUNT(*) AS total
            FROM bookings
            GROUP BY COALESCE(
                NULLIF(TRIM(status), ''),
                'Not set'
            )
            ORDER BY total DESC, booking_status ASC
        ");

        $rows = [];

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $rows[] = [
                (string)$r['booking_status'],
                (string)$r['total']
            ];
        }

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

    /*
    |--------------------------------------------------------------------------
    | 11. UPCOMING BOOKINGS
    |--------------------------------------------------------------------------
    */

    if (
        $hasBooking &&
        assistantHas($q, ['upcoming', 'next'])
    ) {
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
              AND (
                status IS NULL
                OR LOWER(TRIM(status)) NOT IN ('canceled', 'cancelled')
              )
            ORDER BY
                COALESCE(
                    NULLIF(tour_start_date, '0000-00-00'),
                    pickup_date
                ) ASC,
                id ASC
            LIMIT 100
        ");

        $rows = [];

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $rows[] = [
                (string)($r['order_number'] ?? '—'),
                (string)($r['tour_title'] ?? '—'),
                (string)($r['tour_start_date'] ?? $r['pickup_date'] ?? '—'),
                (string)($r['tour_end_date'] ?? '—'),
                (string)($r['driver_name'] ?: 'Unassigned'),
                (string)($r['status'] ?? 'Not set')
            ];
        }

        assistantReply(200, [
            'ok' => true,
            'language' => $lang,
            'answer' => count($rows) . ' upcoming bookings found.',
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

    /*
    |--------------------------------------------------------------------------
    | 12. TOTAL BOOKINGS
    |--------------------------------------------------------------------------
    */

    if (
        $hasBooking &&
        assistantHas($q, ['total', 'how many', 'count'])
    ) {
        $total = (int)$pdo->query("
            SELECT COUNT(*)
            FROM bookings
        ")->fetchColumn();

        $_SESSION['assistant_context'] = [
            'intent' => 'total_bookings',
            'language' => $lang
        ];

        assistantReply(200, [
            'ok' => true,
            'language' => $lang,
            'answer' => "There are {$total} bookings in the database.",
            'data' => [
                'total' => $total
            ]
        ]);
    }

        /*
    |--------------------------------------------------------------------------
    | 13. FOLLOW-UP: EXPORT PREVIOUS REPORT
    |--------------------------------------------------------------------------
    */

    $previousContext = $_SESSION['assistant_context'] ?? [];

    $isExportFollowUp = assistantHas($q, [
        'export',
        'download',
        'save as csv',
        'save report'
    ]);

    if (
        $isExportFollowUp &&
        ($previousContext['intent'] ?? '') === 'booking_status_summary'
    ) {
        /*
         * Report 1: Booking status summary
         */

        $summaryStmt = $pdo->query("
            SELECT
                COALESCE(
                    NULLIF(TRIM(status), ''),
                    'Not set'
                ) AS booking_status,
                COUNT(*) AS booking_count
            FROM bookings
            GROUP BY COALESCE(
                NULLIF(TRIM(status), ''),
                'Not set'
            )
            ORDER BY booking_count DESC, booking_status ASC
        ");

        $summaryRows = [];

        foreach ($summaryStmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $summaryRows[] = [
                (string)$r['booking_status'],
                (string)$r['booking_count']
            ];
        }

        /*
         * Report 2: Detailed booking report
         */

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
                COALESCE(
                    NULLIF(tour_start_date, '0000-00-00'),
                    pickup_date
                ) DESC,
                id DESC
        ");

        $detailRows = [];

        foreach ($detailsStmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $detailRows[] = [
                (string)($r['order_number'] ?? ''),
                (string)($r['guest_name'] ?? ''),
                (string)($r['tour_title'] ?? ''),
                (string)($r['tour_start_date'] ?? ''),
                (string)($r['tour_end_date'] ?? ''),
                (string)($r['pickup_date'] ?? ''),
                (string)($r['driver_name'] ?? ''),
                (string)($r['status'] ?? 'Not set')
            ];
        }

        assistantReply(200, [
            'ok' => true,
            'language' => $lang,
            'answer' => 'Your export reports are ready. Download the status summary and the detailed bookings report below.',
            'export_reports' => [
                [
                    'filename' => 'booking-status-summary.csv',
                    'title' => 'Download Booking Status Summary',
                    'columns' => [
                        'Status',
                        'Bookings'
                    ],
                    'rows' => $summaryRows
                ],
                [
                    'filename' => 'detailed-bookings-report.csv',
                    'title' => 'Download Detailed Bookings Report',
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

    /*
    |--------------------------------------------------------------------------
    | 14. FOLLOW-UP: SHOW PREVIOUS UNASSIGNED BOOKING LIST
    |--------------------------------------------------------------------------
    */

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

    if (
        $isListFollowUp &&
        ($previousContext['intent'] ?? '') === 'unassigned'
    ) {
        $rows = assistantNoDriverRows($pdo);

        assistantReply(200, [
            'ok' => true,
            'language' => $lang,
            'answer' => 'Here are the upcoming or undated bookings without an assigned driver.',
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

    /*
    |--------------------------------------------------------------------------
    | FOLLOW-UP: LIST ALL BOOKINGS
    |--------------------------------------------------------------------------
    */

    $previousContext = $_SESSION['assistant_context'] ?? [];

    $isListFollowUp = assistantHas($q, [
        'give me the list',
        'show me the list',
        'show the list',
        'list them',
        'show all',
        'give me all',
        'list all',
        'give me the list please'
    ]);

    if (
        $isListFollowUp &&
        ($previousContext['intent'] ?? '') === 'total_bookings'
    ) {
        $stmt = $pdo->query("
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
            ORDER BY id DESC
            LIMIT 500
        ");

        $rows = [];

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $booking) {
            $rows[] = [
                $booking['order_number'] ?? '',
                $booking['guest_name'] ?? '',
                $booking['tour_title'] ?? '',
                $booking['tour_start_date'] ?? '',
                $booking['tour_end_date'] ?? '',
                $booking['pickup_date'] ?? '',
                $booking['driver_name'] ?? '',
                $booking['status'] ?? ''
            ];
        }

        assistantReply(200, [
            'ok' => true,
            'language' => $lang,
            'answer' => 'Here are the latest bookings. Maximum 500 records are displayed.',
            'table' => [
                'title' => 'Booking List',
                'columns' => [
                    'Order Number',
                    'Guest',
                    'Tour',
                    'Tour Start',
                    'Tour End',
                    'Pickup',
                    'Driver',
                    'Status'
                ],
                'rows' => $rows
            ]
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | 15. UNKNOWN QUESTION
    |--------------------------------------------------------------------------
    */

    assistantReply(200, [
        'ok' => true,
        'language' => $lang,
        'answer' => assistantText('unknown', $lang)
    ]);

} catch (PDOException $e) {

    error_log(
        'Private assistant database error: ' . $e->getMessage()
    );

    assistantReply(500, [
        'ok' => false,
        'message' => 'I could not complete that database report. Please check the server error log.'
    ]);

} catch (Throwable $e) {

    error_log(
        'Private assistant error: ' . $e->getMessage()
    );

    assistantReply(500, [
        'ok' => false,
        'message' => 'An unexpected error occurred. Please check the server error log.'
    ]);
}