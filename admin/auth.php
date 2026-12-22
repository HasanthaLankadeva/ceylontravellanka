<?php
// auth.php - Session & Role Access Control Helper

if (session_status() === PHP_SESSION_NONE) {
    // Harder session cookie settings
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
    ]);
    session_start();
}

/**
 * Check if a user is currently logged in
 */
function isLoggedIn(): bool {
    return !empty($_SESSION['user_id']);
}

/**
 * Get the current logged-in user's role
 */
function currentUserRole(): string {
    return $_SESSION['user_role'] ?? '';
}

/**
 * Require login for standard HTML/PHP pages
 * Redirects to login.php if not authenticated
 */
function requireLogin(): void {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}

/**
 * Require login for AJAX endpoints (returns JSON 401 instead of redirecting)
 */
function requireLoginAjax(): void {
    if (!isLoggedIn()) {
        http_response_code(401);
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => 'Session expired. Please log in again.']);
        exit;
    }
}

/**
 * Check if the current user has one of the allowed roles
 * Example: hasRole(['admin', 'manager'])
 */
function hasRole(array $allowedRoles): bool {
    if (!isLoggedIn()) {
        return false;
    }
    return in_array(currentUserRole(), $allowedRoles, true);
}

/**
 * Require specific role(s) for a page
 */
function requireRole(array $allowedRoles): void {
    requireLogin();
    if (!hasRole($allowedRoles)) {
        http_response_code(403);
        echo '<!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8">
            <title>Access Denied</title>
            <script src="https://cdn.tailwindcss.com"></script>
        </head>
        <body class="bg-slate-50 flex items-center justify-center min-h-screen">
            <div class="bg-white p-8 rounded-xl border border-slate-200 shadow-sm text-center max-w-md">
                <h1 class="text-xl font-bold text-slate-800 mb-2">Access Denied</h1>
                <p class="text-sm text-slate-600 mb-6">You do not have permission to view this page.</p>
                <a href="index.php" class="px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-lg hover:bg-indigo-700">Back to Bookings</a>
            </div>
        </body>
        </html>';
        exit;
    }
}

/**
 * Require specific role(s) for an AJAX endpoint
 */
function requireRoleAjax(array $allowedRoles): void {
    requireLoginAjax();
    if (!hasRole($allowedRoles)) {
        http_response_code(403);
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => 'Permission denied.']);
        exit;
    }
}

/**
 * Log a user activity into activity_logs table
 */
function logActivity(PDO $pdo, string $action, string $module, string $description, ?int $userId = null): void {
    $uid = $userId ?? (int)($_SESSION['user_id'] ?? 0);
    if ($uid <= 0) {
        return;
    }

    $ip = $_SERVER['REMOTE_ADDR'] ?? null;

    try {
        $stmt = $pdo->prepare("
            INSERT INTO activity_logs (user_id, action, module, description, ip_address)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([$uid, $action, $module, $description, $ip]);
    } catch (PDOException $e) {
        // Never break the main app if logging fails
        error_log('Activity log error: ' . $e->getMessage());
    }
}