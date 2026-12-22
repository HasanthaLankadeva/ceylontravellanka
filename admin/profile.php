<?php
require_once 'auth.php';
requireLogin(); // Any logged-in user can access their own profile

require_once 'db.php'; // <-- change to your PDO connection file name
require_once __DIR__ . '/../config/config.php';

$userId = (int)$_SESSION['user_id'];
$flash  = ['type' => '', 'text' => ''];

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'update_profile') {
            $full_name = trim($_POST['full_name'] ?? '');
            $email     = trim($_POST['email'] ?? '');

            if ($full_name === '') {
                $flash = ['type' => 'error', 'text' => 'Full name cannot be empty.'];
            } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $flash = ['type' => 'error', 'text' => 'Please enter a valid email address.'];
            } else {
                $stmt = $pdo->prepare("
                    UPDATE users
                    SET full_name = ?, email = ?
                    WHERE id = ?
                ");
                $stmt->execute([$full_name, $email ?: null, $userId]);

                // Keep session data in sync immediately
                $_SESSION['user_full_name'] = $full_name;
                $_SESSION['user_email']     = $email ?: null;

                logActivity($pdo, 'update_profile', 'profile', 'Updated own profile details.');

                $flash = ['type' => 'success', 'text' => 'Profile details updated successfully.'];
            }
        } elseif ($action === 'change_password') {
            $current_password = $_POST['current_password'] ?? '';
            $new_password     = $_POST['new_password'] ?? '';
            $confirm_password = $_POST['confirm_password'] ?? '';

            if ($current_password === '' || $new_password === '' || $confirm_password === '') {
                $flash = ['type' => 'error', 'text' => 'All password fields are required.'];
            } elseif (strlen($new_password) < 6) {
                $flash = ['type' => 'error', 'text' => 'New password must be at least 6 characters.'];
            } elseif ($new_password !== $confirm_password) {
                $flash = ['type' => 'error', 'text' => 'New password and confirmation do not match.'];
            } else {
                // Verify current password
                $stmt = $pdo->prepare("SELECT password_hash FROM users WHERE id = ? LIMIT 1");
                $stmt->execute([$userId]);
                $row = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$row || !password_verify($current_password, $row['password_hash'])) {
                    $flash = ['type' => 'error', 'text' => 'Current password is incorrect.'];
                } else {
                    $newHash = password_hash($new_password, PASSWORD_DEFAULT);
                    $update  = $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
                    $update->execute([$newHash, $userId]);

                    logActivity($pdo, 'change_password', 'profile', 'Changed own password.');

                    $flash = ['type' => 'success', 'text' => 'Password changed successfully.'];
                }
            }
        }
    } catch (PDOException $e) {
        error_log('Profile error: ' . $e->getMessage());
        $flash = ['type' => 'error', 'text' => 'A database error occurred. Please try again.'];
    }
}

// Fetch latest user record
$stmt = $pdo->prepare("
    SELECT id, full_name, username, email, role, status, last_login, created_at
    FROM users
    WHERE id = ?
    LIMIT 1
");
$stmt->execute([$userId]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    header('Location: logout.php');
    exit;
}

$roleBadges = [
    'admin'   => 'bg-indigo-100 text-indigo-700 border-indigo-200',
    'manager' => 'bg-amber-100 text-amber-700 border-amber-200',
    'staff'   => 'bg-slate-100 text-slate-700 border-slate-200',
];

$initials = strtoupper(substr(trim($user['full_name']), 0, 1));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ceylon Travel Lanka - My Profile - Tour Inventor</title>
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- FontAwesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
        box-sizing: border-box;
        margin: 0;
        padding: 0;
        }
        body {
        font-family: 'Inter', sans-serif;
        }
    </style>
</head>
<body class="bg-slate-100 font-sans text-slate-800 flex h-screen overflow-hidden">
    <!-- MOBILE OVERLAY BACKDROP -->
    <div id="sidebarBackdrop" class="fixed inset-0 bg-slate-900/50 z-30 hidden md:hidden transition-opacity"></div>

    <!-- SIDEBAR NAVIGATION -->
    <?php
        include __DIR__ . '/includes/sidebar.php';
    ?>

    <!-- MAIN CONTENT CONTAINER -->
    <div class="flex-1 flex flex-col h-full overflow-y-auto w-full">
        <header class="bg-white border-b border-slate-200 sticky top-0 z-20 shadow-sm">
            <div class="px-4 sm:px-6 h-16 flex items-center justify-between gap-2">
                <div class="flex items-center gap-3">
                    <!-- Mobile Drawer Toggle Button -->
                    <button id="mobileSidebarToggle" class="md:hidden p-2 text-slate-600 hover:text-slate-900 rounded-lg focus:bg-slate-100">
                        <i class="fa-solid fa-bars text-xl"></i>
                    </button>
                    <div>
                        <h2 class="text-sm sm:text-base font-bold text-slate-800 leading-tight">My Profile</h2>
                        <p class="text-[11px] sm:text-xs text-slate-500 hidden sm:block">Account details &amp; security</p>
                    </div>
                </div>

                <div class="flex items-center gap-2 sm:gap-3">
                    <!-- Right: Actions & User -->
                    <div class="flex items-center gap-2 sm:gap-4 shrink-0">
                        <?php
                            include __DIR__ . '/includes/actions_bar.php';
                        ?>            
                    </div>
                </div>
            </div>
        </header>

        <!-- Main Container -->
        <main class="p-4 sm:p-6 space-y-6 max-w-7xl w-full mx-auto">
            <?php if ($flash['text'] !== ''): ?>
                <div class="mb-6 p-3.5 rounded-xl border text-sm font-medium flex items-center gap-2
                    <?= $flash['type'] === 'success'
                        ? 'bg-emerald-50 border-emerald-200 text-emerald-700'
                        : 'bg-red-50 border-red-200 text-red-700' ?>">
                    <i class="fa-solid <?= $flash['type'] === 'success' ? 'fa-circle-check' : 'fa-circle-exclamation' ?>"></i>
                    <span><?= htmlspecialchars($flash['text']) ?></span>
                </div>
            <?php endif; ?>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

                <!-- Left Column: Account Summary Card -->
                <div class="lg:col-span-1">
                    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 text-center">
                        <div class="w-20 h-20 rounded-full bg-indigo-600 text-white text-2xl font-bold flex items-center justify-center mx-auto mb-4 shadow-md">
                            <?= htmlspecialchars($initials) ?>
                        </div>
                        <h2 class="text-lg font-bold text-slate-900"><?= htmlspecialchars($user['full_name']) ?></h2>
                        <p class="text-xs font-mono text-slate-500 mt-0.5">@<?= htmlspecialchars($user['username']) ?></p>

                        <div class="mt-3">
                            <span class="inline-flex px-3 py-1 rounded-full text-xs font-semibold border uppercase tracking-wide <?= $roleBadges[$user['role']] ?? 'bg-slate-100 text-slate-600' ?>">
                                <?= htmlspecialchars($user['role']) ?>
                            </span>
                        </div>

                        <div class="mt-6 pt-5 border-t border-slate-100 text-left space-y-3 text-xs">
                            <div class="flex items-center justify-between">
                                <span class="text-slate-500">Status</span>
                                <span class="font-semibold text-emerald-600">
                                    <?= (int)$user['status'] === 1 ? 'Active' : 'Disabled' ?>
                                </span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-slate-500">Last Login</span>
                                <span class="font-medium text-slate-700">
                                    <?= $user['last_login'] ? htmlspecialchars($user['last_login']) : 'First session' ?>
                                </span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-slate-500">Member Since</span>
                                <span class="font-medium text-slate-700">
                                    <?= htmlspecialchars(date('Y-m-d', strtotime($user['created_at']))) ?>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right Column: Edit Forms -->
                <div class="lg:col-span-2 space-y-6">

                    <!-- Profile Details Form -->
                    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                        <div class="px-6 py-4 bg-slate-50 border-b border-slate-200">
                            <h3 class="text-sm font-bold text-slate-900">
                                <i class="fa-regular fa-id-card mr-1.5 text-indigo-600"></i> Profile Information
                            </h3>
                            <p class="text-xs text-slate-500 mt-0.5">Update your display name and contact email.</p>
                        </div>
                        <form method="POST" action="profile.php" class="p-6 space-y-4">
                            <input type="hidden" name="action" value="update_profile">

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Username</label>
                                    <input type="text" value="<?= htmlspecialchars($user['username']) ?>" disabled
                                        class="w-full px-3.5 py-2 text-sm border border-slate-200 rounded-lg bg-slate-100 text-slate-500 cursor-not-allowed">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Role</label>
                                    <input type="text" value="<?= htmlspecialchars(ucfirst($user['role'])) ?>" disabled
                                        class="w-full px-3.5 py-2 text-sm border border-slate-200 rounded-lg bg-slate-100 text-slate-500 cursor-not-allowed">
                                </div>
                            </div>

                            <div>
                                <label for="full_name" class="block text-xs font-semibold text-slate-700 mb-1">Full Name *</label>
                                <input type="text" id="full_name" name="full_name" required
                                    value="<?= htmlspecialchars($user['full_name']) ?>"
                                    class="w-full px-3.5 py-2 text-sm border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            </div>

                            <div>
                                <label for="email" class="block text-xs font-semibold text-slate-700 mb-1">Email Address</label>
                                <input type="email" id="email" name="email"
                                    value="<?= htmlspecialchars($user['email'] ?? '') ?>"
                                    placeholder="you@example.com"
                                    class="w-full px-3.5 py-2 text-sm border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            </div>

                            <div class="pt-1 flex justify-end">
                                <button type="submit"
                                        class="px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-lg shadow-sm transition">
                                    Save Changes
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Change Password Form -->
                    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                        <div class="px-6 py-4 bg-slate-50 border-b border-slate-200">
                            <h3 class="text-sm font-bold text-slate-900">
                                <i class="fa-solid fa-lock mr-1.5 text-indigo-600"></i> Change Password
                            </h3>
                            <p class="text-xs text-slate-500 mt-0.5">Choose a strong password of at least 6 characters.</p>
                        </div>
                        <form method="POST" action="profile.php" class="p-6 space-y-4">
                            <input type="hidden" name="action" value="change_password">

                            <div>
                                <label for="current_password" class="block text-xs font-semibold text-slate-700 mb-1">Current Password *</label>
                                <input type="password" id="current_password" name="current_password" required
                                    class="w-full px-3.5 py-2 text-sm border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label for="new_password" class="block text-xs font-semibold text-slate-700 mb-1">New Password *</label>
                                    <input type="password" id="new_password" name="new_password" required minlength="6"
                                        class="w-full px-3.5 py-2 text-sm border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                </div>
                                <div>
                                    <label for="confirm_password" class="block text-xs font-semibold text-slate-700 mb-1">Confirm New Password *</label>
                                    <input type="password" id="confirm_password" name="confirm_password" required minlength="6"
                                        class="w-full px-3.5 py-2 text-sm border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                </div>
                            </div>

                            <div class="pt-1 flex justify-end">
                                <button type="submit"
                                        class="px-5 py-2 bg-slate-900 hover:bg-slate-800 text-white text-sm font-semibold rounded-lg shadow-sm transition">
                                    Update Password
                                </button>
                            </div>
                        </form>
                    </div>

                </div>
            </div>
        </main>
    </div>

    <!-- REMINDER DETAIL & ACTION POPUP MODAL -->
    <?php
        include __DIR__ . '/includes/reminder_model.php';
    ?>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="<?= BASE_URL ?>admin/js/globle.js"></script>
</body>
</html>