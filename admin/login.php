<?php
require_once 'auth.php';
require_once 'db.php'; // <-- change to your PDO connection file name

// Redirect if already logged in
if (isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Please enter both username and password.';
    } else {
        try {
            $stmt = $pdo->prepare("
                SELECT id, full_name, username, email, password_hash, role, status
                FROM users
                WHERE username = ?
                LIMIT 1
            ");
            $stmt->execute([$username]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user && (int)$user['status'] === 1 && password_verify($password, $user['password_hash'])) {
                // Prevent session fixation
                session_regenerate_id(true);

                $_SESSION['user_id']        = (int)$user['id'];
                $_SESSION['user_full_name'] = $user['full_name'];
                $_SESSION['user_username']  = $user['username'];
                $_SESSION['user_email']     = $user['email'];
                $_SESSION['user_role']      = $user['role'];

                logActivity($pdo, 'login', 'auth', 'Logged into the admin dashboard.');

                // Update last login timestamp
                $update = $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
                $update->execute([$user['id']]);

                header('Location: index.php');
                exit;
            } elseif ($user && (int)$user['status'] !== 1) {
                $error = 'Your account has been disabled. Contact an administrator.';
            } else {
                $error = 'Invalid username or password.';
            }
        } catch (PDOException $e) {
            error_log('Login error: ' . $e->getMessage());
            $error = 'A system error occurred. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Tour Inventory</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-4">

    <div class="w-full max-w-md bg-white rounded-2xl shadow-2xl overflow-hidden">
        <!-- Brand Header -->
        <div class="bg-[#111622] px-8 pt-8 pb-6 text-center border-b border-slate-800">
            <div class="w-12 h-12 p-2 bg-white rounded-full flex items-center justify-center text-white font-bold text-xl mx-auto mb-3 shadow-lg">
                <img src="https://ceylontravellanka.com/images/logo.svg" alt="Logo - Ceylon Travel Lanka">
            </div>
            <h1 class="text-white text-xl font-bold tracking-tight">Ceylon Travel Lanka</h1>
            <p class="text-slate-400 text-xs mt-1">CTL Admin &bull; Sign in to continue</p>
        </div>

        <!-- Login Form -->
        <form method="POST" action="login" class="p-8 space-y-5">
            <?php if ($error !== ''): ?>
                <div class="p-3 rounded-lg bg-red-50 border border-red-200 text-red-700 text-xs font-medium flex items-center gap-2">
                    <i class="fa-solid fa-circle-exclamation"></i>
                    <span><?= htmlspecialchars($error) ?></span>
                </div>
            <?php endif; ?>

            <div>
                <label for="username" class="block text-xs font-semibold text-slate-700 mb-1.5">Username</label>
                <div class="relative">
                    <i class="fa-solid fa-user absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
                    <input type="text" id="username" name="username" required autofocus
                           value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                           placeholder="Enter your username"
                           class="w-full pl-10 pr-4 py-2.5 text-sm border border-slate-200 rounded-lg bg-slate-50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500 transition">
                </div>
            </div>

            <div>
                <label for="password" class="block text-xs font-semibold text-slate-700 mb-1.5">Password</label>
                <div class="relative">
                    <i class="fa-solid fa-lock absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
                    <input type="password" id="password" name="password" required
                           placeholder="Enter your password"
                           class="w-full pl-10 pr-4 py-2.5 text-sm border border-slate-200 rounded-lg bg-slate-50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500 transition">
                </div>
            </div>

            <button type="submit"
                    class="w-full py-2.5 px-4 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-lg shadow-sm transition flex items-center justify-center gap-2">
                <i class="fa-solid fa-right-to-bracket"></i>
                Sign In
            </button>
        </form>
    </div>

</body>
</html>