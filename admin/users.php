<?php
require_once 'auth.php';
requireRole(['admin']); // Admin only
require_once 'db.php'; // <-- change to your PDO connection file name
require_once __DIR__ . '/../config/config.php';

$flash = ['type' => '', 'text' => ''];

// Handle POST actions (Add, Edit, Toggle Status)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'create') {
            $full_name = trim($_POST['full_name'] ?? '');
            $username  = trim($_POST['username'] ?? '');
            $email     = trim($_POST['email'] ?? '');
            $role      = $_POST['role'] ?? 'staff';
            $password  = $_POST['password'] ?? '';

            if ($full_name === '' || $username === '' || $password === '') {
                $flash = ['type' => 'error', 'text' => 'Full name, username, and password are required.'];
            } elseif (!in_array($role, ['admin', 'manager', 'staff'], true)) {
                $flash = ['type' => 'error', 'text' => 'Invalid role selected.'];
            } elseif (strlen($password) < 6) {
                $flash = ['type' => 'error', 'text' => 'Password must be at least 6 characters.'];
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("
                    INSERT INTO users (full_name, username, email, password_hash, role, status)
                    VALUES (?, ?, ?, ?, ?, 1)
                ");
                $stmt->execute([$full_name, $username, $email ?: null, $hash, $role]);
                $flash = ['type' => 'success', 'text' => "User '{$username}' created successfully."];
            }
        } elseif ($action === 'update') {
            $id        = (int)($_POST['id'] ?? 0);
            $full_name = trim($_POST['full_name'] ?? '');
            $email     = trim($_POST['email'] ?? '');
            $role      = $_POST['role'] ?? 'staff';
            $password  = $_POST['password'] ?? ''; // optional on edit

            if ($id <= 0 || $full_name === '') {
                $flash = ['type' => 'error', 'text' => 'Invalid user data.'];
            } elseif (!in_array($role, ['admin', 'manager', 'staff'], true)) {
                $flash = ['type' => 'error', 'text' => 'Invalid role selected.'];
            } elseif ($id === (int)$_SESSION['user_id'] && $role !== 'admin') {
                $flash = ['type' => 'error', 'text' => 'You cannot remove your own Admin role.'];
            } else {
                if ($password !== '') {
                    if (strlen($password) < 6) {
                        $flash = ['type' => 'error', 'text' => 'New password must be at least 6 characters.'];
                    } else {
                        $hash = password_hash($password, PASSWORD_DEFAULT);
                        $stmt = $pdo->prepare("
                            UPDATE users SET full_name = ?, email = ?, role = ?, password_hash = ?
                            WHERE id = ?
                        ");
                        $stmt->execute([$full_name, $email ?: null, $role, $hash, $id]);
                        $flash = ['type' => 'success', 'text' => 'User and password updated successfully.'];
                    }
                } else {
                    $stmt = $pdo->prepare("
                        UPDATE users SET full_name = ?, email = ?, role = ?
                        WHERE id = ?
                    ");
                    $stmt->execute([$full_name, $email ?: null, $role, $id]);
                    $flash = ['type' => 'success', 'text' => 'User updated successfully.'];
                }
            }
        } elseif ($action === 'toggle_status') {
            $id     = (int)($_POST['id'] ?? 0);
            $status = (int)($_POST['status'] ?? 0) === 1 ? 0 : 1;

            if ($id === (int)$_SESSION['user_id']) {
                $flash = ['type' => 'error', 'text' => 'You cannot disable your own account.'];
            } elseif ($id > 0) {
                $stmt = $pdo->prepare("UPDATE users SET status = ? WHERE id = ?");
                $stmt->execute([$status, $id]);
                $flash = ['type' => 'success', 'text' => $status === 1 ? 'User enabled.' : 'User disabled.'];
            }
        }
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            $flash = ['type' => 'error', 'text' => 'That username already exists.'];
        } else {
            error_log('User Manager error: ' . $e->getMessage());
            $flash = ['type' => 'error', 'text' => 'Database error occurred.'];
        }
    }
}

// Fetch all users
$users = $pdo->query("
    SELECT id, full_name, username, email, role, status, last_login, created_at
    FROM users
    ORDER BY id ASC
")->fetchAll(PDO::FETCH_ASSOC);

$roleBadges = [
    'admin'   => 'bg-indigo-100 text-indigo-700 border-indigo-200',
    'manager' => 'bg-amber-100 text-amber-700 border-amber-200',
    'staff'   => 'bg-slate-100 text-slate-700 border-slate-200',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Manager - Ceylon Travel Lanka</title>
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- FontAwesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="bg-slate-100 font-sans text-slate-800 flex h-screen overflow-hidden">

    <!-- MOBILE OVERLAY BACKDROP -->
    <div id="sidebarBackdrop" class="fixed inset-0 bg-slate-900/50 z-30 hidden md:hidden"></div>

    <!-- SIDEBAR NAVIGATION -->
    <?php
        $activePage = 'users';
        include __DIR__ . '/includes/sidebar.php';
    ?>

    <!-- MAIN CONTAINER -->
    <div class="flex-1 flex flex-col h-full overflow-y-auto w-full">

        <header class="bg-white border-b border-slate-200 sticky top-0 z-20 shadow-sm">
            <div class="px-4 sm:px-6 h-16 flex items-center justify-between gap-2">
                <div class="flex items-center gap-3">
                    <!-- Mobile Drawer Toggle Button -->
                    <button id="mobileSidebarToggle" class="md:hidden p-2 text-slate-600 hover:text-slate-900 rounded-lg focus:bg-slate-100">
                        <i class="fa-solid fa-bars text-xl"></i>
                    </button>
                    <div>
                        <h2 class="text-sm sm:text-base font-bold text-slate-800 leading-tight">User & Access Manager</h2>
                        <p class="text-[11px] sm:text-xs text-slate-500 hidden sm:block">Manage staff accounts, assigned roles, and login permissions</p>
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

        <main class="p-4 sm:p-6 space-y-6 max-w-5xl w-full mx-auto">

            <?php if ($flash['text'] !== ''): ?>
                <div class="mb-6 p-3.5 rounded-xl border text-sm font-medium flex items-center gap-2
                    <?= $flash['type'] === 'success'
                        ? 'bg-emerald-50 border-emerald-200 text-emerald-700'
                        : 'bg-red-50 border-red-200 text-red-700' ?>">
                    <i class="fa-solid <?= $flash['type'] === 'success' ? 'fa-circle-check' : 'fa-circle-exclamation' ?>"></i>
                    <span><?= htmlspecialchars($flash['text']) ?></span>
                </div>
            <?php endif; ?>

            <!-- Header Row -->
            <div class="flex items-center justify-between mb-6">
                <div>
                    <h2 class="text-lg font-bold text-slate-900">Team Accounts (<?= count($users) ?>)</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Admins have full access. Managers &amp; Staff can be restricted per page.</p>
                </div>
                <button type="button" id="btnAddUser"
                        class="px-4 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-lg shadow-sm transition flex items-center gap-2">
                    <i class="fa-solid fa-user-plus"></i> Add User
                </button>
            </div>

            <!-- Users Table -->
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500 font-semibold">
                            <tr>
                                <th class="px-6 py-3.5">User</th>
                                <th class="px-6 py-3.5">Username</th>
                                <th class="px-6 py-3.5">Role</th>
                                <th class="px-6 py-3.5">Status</th>
                                <th class="px-6 py-3.5">Last Login</th>
                                <th class="px-6 py-3.5 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <?php foreach ($users as $u): ?>
                                <tr class="hover:bg-slate-50/70 transition">
                                    <td class="px-6 py-4">
                                        <div class="font-semibold text-slate-900"><?= htmlspecialchars($u['full_name']) ?></div>
                                        <div class="text-xs text-slate-500"><?= htmlspecialchars($u['email'] ?: 'No email') ?></div>
                                    </td>
                                    <td class="px-6 py-4 font-mono text-xs text-slate-700">
                                        <?= htmlspecialchars($u['username']) ?>
                                    </td>
                                    <td class="px-6 py-4">
                                        <span class="inline-flex px-2.5 py-1 rounded-full text-xs font-semibold border uppercase tracking-wide <?= $roleBadges[$u['role']] ?? 'bg-slate-100 text-slate-600' ?>">
                                            <?= htmlspecialchars($u['role']) ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4">
                                        <?php if ((int)$u['status'] === 1): ?>
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Active
                                            </span>
                                        <?php else: ?>
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-500 border border-slate-200">
                                                <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span> Disabled
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-6 py-4 text-xs text-slate-500">
                                        <?= $u['last_login'] ? htmlspecialchars($u['last_login']) : 'Never' ?>
                                    </td>
                                    <td class="px-6 py-4 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-2">
                                            <button type="button"
                                                    class="btnEditUser px-3 py-1.5 text-xs font-medium text-indigo-700 bg-indigo-50 hover:bg-indigo-100 rounded-lg transition"
                                                    data-id="<?= (int)$u['id'] ?>"
                                                    data-full_name="<?= htmlspecialchars($u['full_name']) ?>"
                                                    data-username="<?= htmlspecialchars($u['username']) ?>"
                                                    data-email="<?= htmlspecialchars($u['email'] ?? '') ?>"
                                                    data-role="<?= htmlspecialchars($u['role']) ?>">
                                                <i class="fa-solid fa-pen mr-1"></i> Edit
                                            </button>

                                            <?php if ((int)$u['id'] !== (int)$_SESSION['user_id']): ?>
                                                <form method="POST" action="users" class="inline">
                                                    <input type="hidden" name="action" value="toggle_status">
                                                    <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                                                    <input type="hidden" name="status" value="<?= (int)$u['status'] ?>">
                                                    <button type="submit"
                                                            class="px-3 py-1.5 text-xs font-medium rounded-lg transition <?= (int)$u['status'] === 1
                                                                ? 'text-red-700 bg-red-50 hover:bg-red-100'
                                                                : 'text-emerald-700 bg-emerald-50 hover:bg-emerald-100' ?>">
                                                        <?= (int)$u['status'] === 1 ? 'Disable' : 'Enable' ?>
                                                    </button>
                                                </form>
                                            <?php else: ?>
                                                <span class="text-[11px] text-slate-400 px-2">(You)</span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>

        <!-- Add / Edit User Modal -->
        <div id="userModal" class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm hidden items-center justify-center p-4 z-50">
            <div class="bg-white w-full max-w-md rounded-2xl shadow-xl overflow-hidden">
                <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                    <h3 id="modalTitle" class="text-base font-bold text-slate-900">Add New User</h3>
                    <button type="button" id="btnCloseModal" class="text-slate-400 hover:text-slate-600">
                        <i class="fa-solid fa-xmark text-lg"></i>
                    </button>
                </div>
                <form method="POST" action="users" class="p-6 space-y-4">
                    <input type="hidden" name="action" id="formAction" value="create">
                    <input type="hidden" name="id" id="userId" value="">

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Full Name *</label>
                        <input type="text" name="full_name" id="fullName" required
                            class="w-full px-3.5 py-2 text-sm border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    </div>

                    <div id="usernameGroup">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Username *</label>
                        <input type="text" name="username" id="username" required
                            class="w-full px-3.5 py-2 text-sm border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Email</label>
                        <input type="email" name="email" id="email"
                            class="w-full px-3.5 py-2 text-sm border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Role *</label>
                        <select name="role" id="role"
                                class="w-full px-3.5 py-2 text-sm border border-slate-200 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            <option value="staff">Staff</option>
                            <option value="manager">Manager</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">
                            Password <span id="passwordHint" class="text-slate-400 font-normal">*</span>
                        </label>
                        <input type="password" name="password" id="password" minlength="6"
                            placeholder="Minimum 6 characters"
                            class="w-full px-3.5 py-2 text-sm border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    </div>

                    <div class="pt-2 flex items-center justify-end gap-2">
                        <button type="button" id="btnCancelModal"
                                class="px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100 rounded-lg transition">
                            Cancel
                        </button>
                        <button type="submit"
                                class="px-4 py-2 text-sm font-semibold text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg shadow-sm transition">
                            Save User
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- REMINDER DETAIL & ACTION POPUP MODAL -->
        <?php
            include __DIR__ . '/includes/reminder_model.php';
        ?>
    </div>

    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="<?= BASE_URL ?>admin/js/globle.js"></script>
    <script>
        $(function () {
            const $modal = $('#userModal');

            function openModal() {
                $modal.removeClass('hidden').addClass('flex');
            }
            function closeModal() {
                $modal.addClass('hidden').removeClass('flex');
            }

            $('#btnAddUser').on('click', function () {
                $('#modalTitle').text('Add New User');
                $('#formAction').val('create');
                $('#userId').val('');
                $('#fullName').val('');
                $('#username').val('').prop('required', true).prop('disabled', false);
                $('#usernameGroup').show();
                $('#email').val('');
                $('#role').val('staff');
                $('#password').val('').prop('required', true).attr('placeholder', 'Minimum 6 characters');
                $('#passwordHint').text('*');
                openModal();
            });

            $('.btnEditUser').on('click', function () {
                const $btn = $(this);
                $('#modalTitle').text('Edit User: ' + $btn.data('username'));
                $('#formAction').val('update');
                $('#userId').val($btn.data('id'));
                $('#fullName').val($btn.data('full_name'));
                $('#username').val($btn.data('username')).prop('required', false).prop('disabled', true);
                $('#usernameGroup').hide();
                $('#email').val($btn.data('email'));
                $('#role').val($btn.data('role'));
                $('#password').val('').prop('required', false).attr('placeholder', 'Leave blank to keep current');
                $('#passwordHint').text('(optional)');
                openModal();
            });

            $('#btnCloseModal, #btnCancelModal').on('click', closeModal);
            $modal.on('click', function (e) {
                if (e.target === this) closeModal();
            });
        });
    </script>
</body>
</html>