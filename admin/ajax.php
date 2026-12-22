<?php
require_once 'auth.php';
requireLoginAjax(); // returns JSON 401 instead of redirecting to HTML login page
include 'db.php'; // Expects $pdo instance of PDO

// =========================================================================
// 1. STREAM ATTACHMENT BLOB FROM DATABASE (Preview / Download)
// =========================================================================
if (isset($_GET['download_attachment'])) {
    $id = intval($_GET['download_attachment']);
    $stmt = $pdo->prepare("SELECT attachment_name, attachment_type, attachment_data FROM reminders WHERE id = ?");
    $stmt->execute([$id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($row && !empty($row['attachment_data'])) {
        header("Content-Type: " . ($row['attachment_type'] ?: 'application/octet-stream'));
        header("Content-Disposition: inline; filename=\"" . basename($row['attachment_name']) . "\"");
        header("Content-Length: " . strlen($row['attachment_data']));
        echo $row['attachment_data'];
        exit;
    }

    http_response_code(404);
    echo "Attachment not found.";
    exit;
}

// =========================================================================
// 2. JSON API ACTIONS (save, fetch, reschedule, mark_done, delete)
// =========================================================================
header('Content-Type: application/json; charset=utf-8');
$action = $_REQUEST['action'] ?? $_GET['ajax'] ?? '';

// A. SAVE NEW REMINDER (with optional LONGBLOB attachment)
if ($action === 'save' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $title       = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $datetime    = trim($_POST['reminder_datetime'] ?? '');

    if ($title === '' || $datetime === '') {
        echo json_encode(['status' => 'error', 'message' => 'Reminder Title and Date & Time are required.']);
        exit;
    }

    // Convert HTML5 datetime-local (YYYY-MM-DDTHH:MM) to MySQL DATETIME
    $mysqlDatetime = date('Y-m-d H:i:s', strtotime($datetime));

    $fileName = null;
    $fileType = null;
    $fileBlob = null;

    if (isset($_FILES['attachment']) && $_FILES['attachment']['error'] === UPLOAD_ERR_OK) {
        $fileName = $_FILES['attachment']['name'];
        $fileType = $_FILES['attachment']['type'];
        $fileBlob = file_get_contents($_FILES['attachment']['tmp_name']);
    }

    try {
        $stmt = $pdo->prepare("
            INSERT INTO reminders (title, description, reminder_datetime, attachment_name, attachment_type, attachment_data) 
            VALUES (?, ?, ?, ?, ?, ?)
        ");

        if ($stmt->execute([$title, $description, $mysqlDatetime, $fileName, $fileType, $fileBlob])) {
            echo json_encode([
                'status'  => 'success',
                'message' => 'Reminder saved successfully.',
                'id'      => $pdo->lastInsertId()
            ]);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Failed to save reminder.']);
        }
    } catch (PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
    }
    exit;
}

// B. FETCH ALL REMINDERS & DUE NOTIFICATION COUNT
if ($action === 'fetch') {
    $filter = $_GET['filter'] ?? 'all';

    // 1. Get Due Reminders (reminder_datetime <= NOW() and status = 'Pending')
    $dueStmt = $pdo->prepare("
        SELECT id, title, description, reminder_datetime, attachment_name, attachment_type, status 
        FROM reminders 
        WHERE status = 'Pending' AND reminder_datetime <= NOW() 
        ORDER BY reminder_datetime ASC
    ");
    $dueStmt->execute();
    $dueReminders = $dueStmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($dueReminders as &$row) {
        $row['has_attachment'] = !empty($row['attachment_name']);
        $row['is_due'] = true;
    }
    unset($row);

    // 2. Get All Reminders for Main Table
    $whereSql = "";
    if ($filter === 'pending') {
        $whereSql = "WHERE status = 'Pending'";
    } elseif ($filter === 'done') {
        $whereSql = "WHERE status = 'Done'";
    }

    $allStmt = $pdo->prepare("
        SELECT id, title, description, reminder_datetime, attachment_name, attachment_type, status 
        FROM reminders 
        $whereSql 
        ORDER BY FIELD(status, 'Pending', 'Done'), reminder_datetime ASC
    ");
    $allStmt->execute();
    $allReminders = $allStmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($allReminders as &$row) {
        $row['has_attachment'] = !empty($row['attachment_name']);
        $row['is_due'] = ($row['status'] === 'Pending' && strtotime($row['reminder_datetime']) <= time());
    }
    unset($row);

    echo json_encode([
        'status'        => 'success',
        'due_count'     => count($dueReminders),
        'due_reminders' => $dueReminders,
        'all_reminders' => $allReminders
    ]);
    exit;
}

// C. RESCHEDULE (Update Date & Time)
if ($action === 'reschedule' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id       = intval($_POST['id'] ?? 0);
    $datetime = trim($_POST['reminder_datetime'] ?? '');

    if ($id <= 0 || $datetime === '') {
        echo json_encode(['status' => 'error', 'message' => 'Invalid reminder ID or date/time.']);
        exit;
    }

    $mysqlDatetime = date('Y-m-d H:i:s', strtotime($datetime));
    $stmt = $pdo->prepare("UPDATE reminders SET reminder_datetime = ?, status = 'Pending' WHERE id = ?");

    if ($stmt->execute([$mysqlDatetime, $id])) {
        echo json_encode(['status' => 'success', 'message' => 'Reminder rescheduled.']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Failed to reschedule reminder.']);
    }
    exit;
}

// D. MARK AS DONE
if ($action === 'mark_done' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = intval($_POST['id'] ?? 0);

    if ($id <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid reminder ID.']);
        exit;
    }

    $stmt = $pdo->prepare("UPDATE reminders SET status = 'Done' WHERE id = ?");

    if ($stmt->execute([$id])) {
        echo json_encode(['status' => 'success', 'message' => 'Reminder marked as done.']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Failed to update reminder status.']);
    }
    exit;
}

// E. DELETE REMINDER
if ($action === 'delete' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = intval($_POST['id'] ?? 0);

    if ($id <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid reminder ID.']);
        exit;
    }

    $stmt = $pdo->prepare("DELETE FROM reminders WHERE id = ?");

    if ($stmt->execute([$id])) {
        echo json_encode(['status' => 'success', 'message' => 'Reminder deleted.']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Failed to delete reminder.']);
    }
    exit;
}

// Fallback for unknown action
echo json_encode(['status' => 'error', 'message' => 'Invalid action specified.']);
exit;
?>