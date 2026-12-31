<?php
declare(strict_types=1);
// Included by assistant_api.php, after login, role and CSRF checks. Uses $pdo, $question.
if (!function_exists('assistantReply')) { http_response_code(404); exit; }

$host = $_SERVER['HTTP_HOST'] ?? '';

if ($host === 'localhost' || str_contains($host, '127.0.0.1')) {
    $config = require __DIR__ . '/../../config/config.local.php';
} elseif (str_contains($host, 'dev.ceylontravellanka.com')) {
    $config = require __DIR__ . '/../../config/config.dev.php';
} else {
    $config = require __DIR__ . '/../../config/config.prod.php';
}

require_once 'db.php';

// Check this matches the session key your auth.php sets.
date_default_timezone_set('Asia/Colombo');

// Turns stored JSON (e.g. transfers) into readable text.
function assistantPretty(?string $v): string
{
    $v = (string)$v;
    $data = json_decode($v, true);
    if (!is_array($data)) return $v;
    if (!$data) return '-';
    $join = function ($item) use (&$join): string {
        if (!is_array($item)) return (string)$item;
        $out = [];
        foreach ($item as $k => $x) {
            $x = $join($x);
            if ($x !== '') $out[] = is_int($k) ? $x : ucfirst(str_replace('_', ' ', (string)$k)) . ': ' . $x;
        }
        return implode(', ', $out);
    };
    if (!array_is_list($data)) return $join($data);
    $lines = [];
    foreach ($data as $i => $item) $lines[] = ($i + 1) . ') ' . $join($item);
    return implode(' | ', $lines);
}

$user = (string)($_SESSION['user_id'] ?? session_id());

try {
    if (preg_match('/^\s*remember(?:\s+that)?\s+(.+)/isu', $question, $m)) {
        $pdo->prepare('INSERT INTO assistant_notes (user_key, note) VALUES (?, ?)')
            ->execute([$user, mb_substr($m[1], 0, 500)]);
        assistantReply(200, ['ok' => true, 'answer' => 'Saved. I will use that from now on.']);
    }
    if (preg_match('/^\s*(new chat|forget everything)\s*$/i', $question, $m)) {
        unset($_SESSION['assistant_scope']);
        $pdo->prepare('DELETE FROM assistant_history WHERE user_key = ?')->execute([$user]);
        if (strtolower($m[1]) === 'forget everything') {
            $pdo->prepare('DELETE FROM assistant_notes WHERE user_key = ?')->execute([$user]);
        }
        assistantReply(200, ['ok' => true, 'answer' => 'Done. Starting fresh.']);
    }
    $order = assistantExtractOrderNumber($question);
    if ($order) {
        $_SESSION['assistant_context'] = ['order_number' => $order]; // for agreement follow-ups
    }

    $ro = new PDO(ASSISTANT_DB_DSN, ASSISTANT_DB_USER, ASSISTANT_DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::MYSQL_ATTR_MULTI_STATEMENTS => false,
    ]);
    // Time limit: MySQL syntax, then MariaDB syntax.
    try { $ro->exec('SET SESSION max_execution_time = 8000'); }
    catch (PDOException) { $ro->exec('SET SESSION max_statement_time = 8'); }

    $send = function (string $title, array $columns, array $rows) use ($pdo, $user, $question): never {
        $reply = ['ok' => true, 'answer' => $rows ? $title : "$title: nothing found."];
        if ($rows) {
            $reply['table'] = ['title' => $title, 'columns' => $columns, 'rows' => $rows];
            $safe = array_map(fn($r) => array_map(fn($v) => !is_numeric($v) && preg_match('/^[=+\-@]/', $v) ? "'$v" : $v, $r), $rows);
            $reply['export_reports'] = [['filename' => 'report-' . date('Ymd-His') . '.csv',
                'title' => 'CSV', 'columns' => $columns, 'rows' => $safe]];
        }
        $pdo->prepare('INSERT INTO assistant_history (user_key, question, reply) VALUES (?, ?, ?)')
            ->execute([$user, $question, $title]);
        assistantReply(200, $reply);
    };

    // Exact answers from PHP (no AI call). $scope remembers what was last shown.
    $scope = $_SESSION['assistant_scope'] ?? [];
    $short = str_word_count($question) <= 6 && !preg_match('/how many|all |list|which|report|total bookings/i', $question);
    $asksMoney = (bool)preg_match('/amount|charge|price|cost|fee/i', $question);
    // Question word => booking columns it refers to.
    $fields = [
        '/driver/i' => '/driver/', '/(guest|client|customer)(\'s)? ?name|who is the (guest|client)/i' => '/^guest_name$/',
        '/phone|mobile|contact|whatsapp/i' => '/mobile|phone|whatsapp/', '/e-?mail/i' => '/email/',
        '/vehicle|car\b|van\b/i' => '/vehicle/', '/itinerary/i' => '/itinerary/', '/pick ?up/i' => '/pickup/',
        '/drop/i' => '/drop/', '/status/i' => '/^status$/', '/mileage/i' => '/mileage/',
        '/tour (name|title|date)/i' => '/^tour_(title|start|end)/', '/amount|charge|price|cost|fee/i' => '/charge|amount|price|total/',
    ];
    $wanted = [];
    foreach ($fields as $ask_ => $column) if (preg_match($ask_, $question)) $wanted[] = $column;

    $isTransfer = preg_match('/transfer|drop[ -]?(off )?charge/i', $question)
        || (($scope['type'] ?? '') === 'transfers' && !$order && $short && ($asksMoney || $wanted));

    // 1. Transfers
    if ($isTransfer && !preg_match('/invoice|tour charge/i', $question)) {
        $date = assistantDateFromQuestion($question);
        $next = (bool)preg_match('/\bnext\b(?! (week|month|year))/i', $question);
        $today = date('Y-m-d');
        $from = $to = null; $only = null;
        if ($order) { $only = $order; $from = $date ?? '0000-00-00'; $to = $date ?? '9999-12-31'; }
        elseif ($date) { $from = $to = $date; }
        elseif ($next || preg_match('/upcoming/i', $question)) { $from = $today; $to = '9999-12-31'; }
        elseif (preg_match('/(this|next) week/i', $question)) { $from = $today; $to = date('Y-m-d', strtotime('+6 days')); }
        elseif (preg_match('/month|year|last week|how many/i', $question)) { $from = null; } // leave to AI
        elseif (($scope['type'] ?? '') === 'transfers') { ['from' => $from, 'to' => $to, 'order' => $only, 'next' => $next] = $scope; }
        elseif (($scope['type'] ?? '') === 'order' && $short && $asksMoney) { $only = $scope['order']; $from = '0000-00-00'; $to = '9999-12-31'; }
        else { $from = $today; $to = '9999-12-31'; }

        if ($from !== null) {
            $found = [];
            foreach ($ro->query('SELECT order_number, guest_name, driver_name, status, transfers FROM bookings') as $b) {
                if ($only && preg_replace('/[^A-Z0-9]/', '', strtoupper((string)$b['order_number'])) !== preg_replace('/[^A-Z0-9]/', '', $only)) continue;
                if ($next && preg_match('/cancel/i', (string)$b['status'])) continue;
                foreach (json_decode((string)$b['transfers'], true) ?: [] as $t) {
                    $day = (string)($t['date'] ?? '');
                    if (is_array($t) && $day >= $from && $day <= $to) $found[] = [$day, $t, $b];
                }
            }
            usort($found, fn($a, $b) => $a[0] <=> $b[0]);
            if ($next && $found) $found = array_values(array_filter($found, fn($f) => $f[0] === $found[0][0]));

            $rows = [];
            foreach ($found as [$day, $t, $b]) {
                $charge = $t['charge'] ?? null;
                $money = is_numeric($charge) ? number_format((float)$charge, 2) : 'Not set';
                $row = ['Date' => $day, 'Transfer' => (string)($t['title'] ?? ''), 'Order #' => (string)$b['order_number']];
                if ($asksMoney) $row['Charge'] = $money;
                elseif (preg_match('/driver/i', $question)) $row['Driver'] = $b['driver_name'] ?: 'Not assigned';
                elseif (preg_match('/guest|client|customer/i', $question)) $row['Guest'] = (string)$b['guest_name'];
                else $row += ['Guest' => (string)$b['guest_name'], 'Vehicle / details' => (string)($t['details'] ?? ''),
                    'Charge' => $money, 'Driver' => $b['driver_name'] ?: 'Not assigned', 'Status' => (string)$b['status']];
                $rows[] = $row;
            }
            $_SESSION['assistant_scope'] = ['type' => 'transfers', 'from' => $from, 'to' => $to, 'order' => $only, 'next' => $next];
            $title = ($next ? 'Next transfer' : 'Transfers') . ($only ? " for $only" : ($from === $to ? " on $from" : ''));
            $send($title, $rows ? array_keys($rows[0]) : [], array_map('array_values', $rows));
        }
    }

    // 2. One booking: only the fields asked for, or everything.
    $target = $order ?: ((($scope['type'] ?? '') === 'order' && $short && $wanted) ? $scope['order'] : null);
    if ($target && !preg_match('/invoice|payment|paid/i', $question)) {
        $st = $ro->prepare("SELECT * FROM bookings WHERE UPPER(REPLACE(REPLACE(REPLACE(order_number, '#', ''), '-', ''), ' ', '')) = ? LIMIT 1");
        $st->execute([preg_replace('/[^A-Z0-9]/', '', $target)]);
        $rows = [];
        foreach ($st->fetch(PDO::FETCH_ASSOC) ?: [] as $field => $value) {
            if ($wanted && !array_filter($wanted, fn($p) => preg_match($p, $field))) continue;
            $value = assistantPretty((string)$value);
            $value = trim(html_entity_decode(strip_tags(preg_replace('#<br\s*/?>|</p>|</li>#i', '; ', $value)), ENT_QUOTES | ENT_HTML5, 'UTF-8'), "; \u{00A0}");
            if ($value === '' && !$wanted) continue;
            $rows[] = [ucfirst(str_replace('_', ' ', $field)), $value === '' ? 'Not set' : $value];
        }
        $_SESSION['assistant_scope'] = ['type' => 'order', 'order' => $target];
        $send("Booking $target", ['Field', 'Details'], $rows);
    }

    // The read-only user only sees columns it was granted.
    $schema = [];
    foreach ($ro->query('SELECT TABLE_NAME t, COLUMN_NAME c, DATA_TYPE y FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() ORDER BY TABLE_NAME, ORDINAL_POSITION') as $r) {
        $schema[$r['t']][] = "{$r['c']} {$r['y']}";
    }

    $st = $pdo->prepare('SELECT note FROM assistant_notes WHERE user_key = ? ORDER BY id DESC LIMIT 15');
    $st->execute([$user]);
    $notes = $st->fetchAll(PDO::FETCH_COLUMN);
    $st = $pdo->prepare('SELECT question, reply FROM assistant_history WHERE user_key = ? ORDER BY id DESC LIMIT 4');
    $st->execute([$user]);
    $messages = [];
    foreach (array_reverse($st->fetchAll(PDO::FETCH_ASSOC)) as $h) {
        $messages[] = ['role' => 'user', 'content' => $h['question']];
        $messages[] = ['role' => 'assistant', 'content' => $h['reply']];
    }
    $messages[] = ['role' => 'user', 'content' => $question];

    $system = 'You are the admin assistant of a Sri Lankan tour company. Today is ' . date('Y-m-d') . '. '
        . 'For data questions call run_report with one MySQL SELECT. Never guess data. You never see the rows. order_number values start with "#". transfers holds a JSON array of {date, title, details}. '
        . 'Use earlier SQL to resolve follow-ups such as "only the unpaid ones". Reply and title in the user\'s language (English, Sinhala or Singlish).'
        . "\nSchema: " . json_encode($schema) . "\nUser notes: " . json_encode($notes, JSON_UNESCAPED_UNICODE);

    $tool = ['type' => 'function', 'function' => [
        'name' => 'run_report', 'description' => 'Run a read-only report and show it to the admin.',
        'parameters' => ['type' => 'object', 'required' => ['sql', 'title'],
            'properties' => ['sql' => ['type' => 'string'], 'title' => ['type' => 'string']]]]];

    // Works with any OpenAI-compatible provider (Groq, Gemini, OpenRouter, Ollama).
    $ask = function (array $messages) use ($system, $tool): array {
        $ch = curl_init(rtrim(AI_BASE_URL, '/') . '/chat/completions');
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 45,
            CURLOPT_HTTPHEADER => ['content-type: application/json', 'authorization: Bearer ' . AI_API_KEY],
            CURLOPT_POSTFIELDS => json_encode(['model' => AI_MODEL, 'max_tokens' => 1500, 'tools' => [$tool],
                'messages' => array_merge([['role' => 'system', 'content' => $system]], $messages)])]);
        $body = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        if ($code === 429) {
            assistantReply(429, ['ok' => false, 'message' => 'Free AI limit reached. Wait a minute and try again.']);
        }
        if ($body === false || $code !== 200) throw new RuntimeException("AI API $code: $body");
        return json_decode($body, true)['choices'][0]['message'];
    };

    for ($try = 0; $try < 2; $try++) {
        $msg = $ask($messages);
        $args = $msg['tool_calls'][0]['function']['arguments'] ?? null;
        $call = $args !== null ? json_decode($args, true) : null;
        if (!isset($call['sql'], $call['title'])) {
            $text = trim((string)($msg['content'] ?? '')) ?: 'Please rephrase your question.';
            $reply = ['ok' => true, 'answer' => $text]; $memo = $text; break;
        }

        $sql = rtrim(trim($call['sql']), "; \n");
        // Extra guard only; the SELECT-only grants are the real protection.
        if (!preg_match('/^(select|with)\b/i', $sql) || preg_match('/;|\b(outfile|dumpfile|load_file|sleep|benchmark)\b/i', $sql)) {
            throw new RuntimeException('Blocked SQL: ' . $sql);
        }
        try {
            $res = $ro->query($sql);
            $columns = [];
            for ($i = 0; $i < $res->columnCount(); $i++) $columns[] = $res->getColumnMeta($i)['name'];
            $rows = [];
            while (count($rows) < 1000 && ($row = $res->fetch(PDO::FETCH_NUM))) {
                $rows[] = array_map(fn($v) => assistantPretty((string)$v), $row);
            }
        } catch (PDOException $e) {
            if ($try === 1) throw $e;
            $messages[] = ['role' => 'assistant', 'content' => "SQL: $sql"];
            $messages[] = ['role' => 'user', 'content' => 'That failed: ' . $e->getMessage() . ' Fix it.'];
            continue;
        }

        $title = $call['title'];
        $single = count($rows) === 1 && count($columns) === 1;
        $reply = ['ok' => true, 'answer' => $single ? "$title: {$rows[0][0]}" : "$title (" . count($rows) . ' rows)'];
        if (!$single && $rows) {
            $reply['table'] = ['title' => $title, 'columns' => $columns, 'rows' => $rows];
            // Stop spreadsheet formula injection in the CSV.
            $safe = array_map(fn($r) => array_map(fn($v) => !is_numeric($v) && preg_match('/^[=+\-@]/', $v) ? "'$v" : $v, $r), $rows);
            $reply['export_reports'] = [['filename' => 'report-' . date('Ymd-His') . '.csv',
                'title' => 'CSV', 'columns' => $columns, 'rows' => $safe]];
        }
        $memo = "$title\nSQL used: $sql";
        break;
    }

    $pdo->prepare('INSERT INTO assistant_history (user_key, question, reply) VALUES (?, ?, ?)')
        ->execute([$user, $question, $memo]);
    assistantReply(200, $reply);
} catch (Throwable $e) {
    error_log('AI assistant: ' . $e->getMessage());
    assistantReply(500, ['ok' => false, 'message' => 'I could not complete that. Please rephrase, or check the server error log.']);
}
