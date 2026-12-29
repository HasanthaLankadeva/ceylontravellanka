<?php
require_once 'auth.php';
requireLogin();
require_once 'db.php'; // Expects $pdo instance of PDO
require_once __DIR__ . '/../config/config.php';

date_default_timezone_set('Asia/Colombo');

$successMsg = '';
$errorMsg   = '';

// --- AJAX: FETCH SINGLE INVOICE + ITEMS FOR VIEW/PRINT MODAL ---
if (isset($_GET['action']) && $_GET['action'] === 'view_invoice') {
    header('Content-Type: application/json');
    $id = (int)($_GET['id'] ?? 0);

    if ($id <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid invoice ID.']);
        exit;
    }

    try {
        $stmt = $pdo->prepare("SELECT * FROM invoices WHERE id = ? LIMIT 1");
        $stmt->execute([$id]);
        $invoice = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$invoice) {
            echo json_encode(['status' => 'error', 'message' => 'Invoice not found.']);
            exit;
        }

        $itemStmt = $pdo->prepare("SELECT * FROM invoice_items WHERE invoice_id = ? ORDER BY id ASC");
        $itemStmt->execute([$id]);
        $items = $itemStmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode(['status' => 'success', 'invoice' => $invoice, 'items' => $items]);
    } catch (PDOException $e) {
        error_log('View Invoice Error: ' . $e->getMessage());
        echo json_encode(['status' => 'error', 'message' => 'Database error.']);
    }
    exit;
}

// --- DELETE INVOICE ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_invoice') {
    $id = (int)($_POST['invoice_id'] ?? 0);
    if ($id > 0) {
        try {
            $pdo->beginTransaction();
            $pdo->prepare("DELETE FROM invoice_items WHERE invoice_id = ?")->execute([$id]);
            $pdo->prepare("DELETE FROM invoices WHERE id = ?")->execute([$id]);
            $pdo->commit();

            if (function_exists('logActivity')) {
                logActivity($pdo, 'delete_invoice', 'invoices', "Deleted invoice ID #{$id}");
            }
            $successMsg = 'Invoice deleted successfully.';
        } catch (PDOException $e) {
            $pdo->rollBack();
            error_log('Delete Invoice Error: ' . $e->getMessage());
            $errorMsg = 'Could not delete invoice.';
        }
    }
}

// --- SAVE NEW INVOICE ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_invoice') {
    $invNumber   = trim($_POST['invoice_number'] ?? '');
    $invDate     = trim($_POST['invoice_date'] ?? '');
    $dueDate     = trim($_POST['due_date'] ?? '');
    $clientName  = trim($_POST['client_name'] ?? '');
    $clientComp  = trim($_POST['client_company'] ?? '');
    $clientEmail = trim($_POST['client_email'] ?? '');
    $clientPhone = trim($_POST['client_phone'] ?? '');
    $clientAddr  = trim($_POST['client_address'] ?? '');
    $subtotal    = floatval($_POST['subtotal'] ?? 0);
    $tax         = floatval($_POST['tax_amount'] ?? 0);
    $discount    = floatval($_POST['discount_amount'] ?? 0);
    $grandTotal  = floatval($_POST['grand_total'] ?? 0);
    $notes       = trim($_POST['notes'] ?? '');

    $descriptions = $_POST['item_description'] ?? [];
    $quantities   = $_POST['item_qty'] ?? [];
    $rates        = $_POST['item_rate'] ?? [];

    if (empty($invNumber) || empty($clientName) || empty($descriptions)) {
        $errorMsg = "Please fill in all required invoice details and at least one item line.";
    } else {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("INSERT INTO invoices (invoice_number, invoice_date, due_date, client_name, client_company, client_email, client_phone, client_address, subtotal, tax_amount, discount_amount, grand_total, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$invNumber, $invDate, $dueDate, $clientName, $clientComp, $clientEmail, $clientPhone, $clientAddr, $subtotal, $tax, $discount, $grandTotal, $notes]);
            $invoiceId = $pdo->lastInsertId();

            $itemStmt = $pdo->prepare("INSERT INTO invoice_items (invoice_id, description, quantity, rate, amount) VALUES (?, ?, ?, ?, ?)");
            for ($i = 0; $i < count($descriptions); $i++) {
                $desc = trim($descriptions[$i]);
                $qty  = intval($quantities[$i] ?? 1);
                $rate = floatval($rates[$i] ?? 0);
                $amt  = $qty * $rate;
                if (!empty($desc)) {
                    $itemStmt->execute([$invoiceId, $desc, $qty, $rate, $amt]);
                }
            }

            $pdo->commit();
            if (function_exists('logActivity')) {
                logActivity($pdo, 'create_invoice', 'invoices', "Created invoice {$invNumber}");
            }
            $successMsg = "Invoice #{$invNumber} created successfully!";
        } catch (PDOException $e) {
            $pdo->rollBack();
            error_log("Invoice Save Error: " . $e->getMessage());
            $errorMsg = "Database error: Could not save invoice.";
        }
    }
}

$defaultInvNum = 'CTL-INV-' . date('Ymd') . '-' . rand(100, 999);

// --- FILTERS ---
$search = trim($_GET['search'] ?? '');
$month  = trim($_GET['month'] ?? ''); // YYYY-MM

$where  = [];
$params = [];

if ($search !== '') {
    $where[] = "(invoice_number LIKE ? OR client_name LIKE ? OR client_company LIKE ? OR client_email LIKE ?)";
    $like = "%{$search}%";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

if ($month !== '' && preg_match('/^\d{4}-\d{2}$/', $month)) {
    $where[] = "DATE_FORMAT(invoice_date, '%Y-%m') = ?";
    $params[] = $month;
}

$whereSql = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

// Fetch filtered invoices
$stmt = $pdo->prepare("
    SELECT *
    FROM invoices
    {$whereSql}
    ORDER BY invoice_date DESC, id DESC
    LIMIT 300
");
$stmt->execute($params);
$invoices = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Summary totals for the current view
$totalCount   = count($invoices);
$totalAmount  = 0.0;
$overdueCount = 0;
$today        = date('Y-m-d');

foreach ($invoices as $inv) {
    $totalAmount += (float)$inv['grand_total'];
    if (!empty($inv['due_date']) && $inv['due_date'] < $today) {
        $overdueCount++;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Saved Invoices - Ceylon Travel Lanka</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <style>
    body { font-family: 'Inter', sans-serif; }
    @media print {
      body * { visibility: hidden; }
      #printArea, #printArea * { visibility: visible; }
      #printArea {
        position: absolute;
        left: 0;
        top: 0;
        width: 100%;
        padding: 20px;
        background: #fff;
      }
      .no-print { display: none !important; }
    }
  </style>
</head>
<body class="bg-slate-100 font-sans text-slate-800 flex h-screen overflow-hidden">

  <!-- MOBILE OVERLAY BACKDROP -->
  <div id="sidebarBackdrop" class="fixed inset-0 bg-slate-900/50 z-30 hidden md:hidden"></div>

  <!-- SIDEBAR NAVIGATION -->
  <?php
    $activePage = 'invoice';
    include __DIR__ . '/includes/sidebar.php';
  ?>

  <!-- MAIN CONTAINER -->
  <div class="flex-1 flex flex-col h-full overflow-y-auto w-full min-w-0">

    <header class="bg-white border-b border-slate-200 sticky top-0 z-20 shadow-sm">
      <div class="px-4 sm:px-6 h-16 flex items-center justify-between gap-2">
        <div class="flex items-center gap-3 min-w-0">
          <button id="mobileSidebarToggle" class="md:hidden p-2 text-slate-600 hover:text-slate-900 rounded-lg focus:bg-slate-100 shrink-0">
            <i class="fa-solid fa-bars text-xl"></i>
          </button>
          <div class="min-w-0">
            <h2 class="text-sm sm:text-base font-bold text-slate-800 leading-tight truncate">Saved Invoices</h2>
            <p class="text-[11px] sm:text-xs text-slate-500 hidden sm:block">View, search, print, and manage issued invoices</p>
          </div>
        </div>
        <div class="flex items-center gap-2 sm:gap-4 shrink-0">
          <?php include __DIR__ . '/includes/actions_bar.php'; ?>
        </div>
      </div>
    </header>

    <main class="p-4 sm:p-6 space-y-5 max-w-6xl w-full mx-auto">

      <!-- Alerts -->
      <?php if (!empty($successMsg)): ?>
        <div class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs rounded-xl flex items-center gap-2">
          <i class="fa-solid fa-circle-check text-emerald-500 text-sm"></i>
          <span><?= htmlspecialchars($successMsg) ?></span>
        </div>
      <?php endif; ?>

      <?php if (!empty($errorMsg)): ?>
        <div class="p-4 bg-rose-50 border border-rose-200 text-rose-700 text-xs rounded-xl flex items-center gap-2">
          <i class="fa-solid fa-circle-exclamation text-rose-500 text-sm"></i>
          <span><?= htmlspecialchars($errorMsg) ?></span>
        </div>
      <?php endif; ?>

      <!-- Summary Cards -->
      <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
          <p class="text-[11px] font-semibold uppercase text-slate-400">Saved Invoices</p>
          <p class="text-2xl font-bold text-slate-900 mt-1"><?= $totalCount ?></p>
        </div>
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
          <p class="text-[11px] font-semibold uppercase text-slate-400">Total Billed</p>
          <p class="text-2xl font-bold text-indigo-600 mt-1">LKR <?= number_format($totalAmount, 2) ?></p>
        </div>
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
          <p class="text-[11px] font-semibold uppercase text-slate-400">Past Due Date</p>
          <p class="text-2xl font-bold text-rose-600 mt-1"><?= $overdueCount ?></p>
        </div>
      </div>

      <!-- Filter & Action Bar -->
      <form method="GET" action="invoices.php" class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm flex flex-wrap items-end justify-between gap-4">
        <div class="flex flex-wrap items-end gap-3 flex-1 min-w-0">
          <div class="flex-1 min-w-[200px]">
            <label class="block text-[11px] font-semibold text-slate-500 uppercase mb-1">Search</label>
            <input type="text" name="search" value="<?= htmlspecialchars($search) ?>"
                   placeholder="Invoice #, client, company, or email..."
                   class="w-full px-3 py-2 text-sm border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500">
          </div>

          <div>
            <label class="block text-[11px] font-semibold text-slate-500 uppercase mb-1">Month</label>
            <input type="month" name="month" value="<?= htmlspecialchars($month) ?>"
                   class="px-3 py-2 text-sm border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500">
          </div>

          <button type="submit" class="px-4 py-2 bg-slate-800 hover:bg-slate-900 text-white text-sm font-semibold rounded-lg transition">
            <i class="fa-solid fa-magnifying-glass mr-1"></i> Filter
          </button>

          <?php if ($search !== '' || $month !== ''): ?>
            <a href="invoices.php" class="px-3 py-2 text-sm text-slate-500 hover:text-slate-800">Reset</a>
          <?php endif; ?>
        </div>

        <button type="button" id="openNewInvoiceModal"
                class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs sm:text-sm font-semibold rounded-lg shadow-sm transition inline-flex items-center gap-2 shrink-0">
          <i class="fa-solid fa-plus"></i>
          <span>New Invoice</span>
        </button>
      </form>

      <!-- Invoices Table -->
      <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
          <h3 class="text-sm font-bold text-slate-900">Invoice Records (<?= $totalCount ?>)</h3>
        </div>

        <div class="overflow-x-auto">
          <table class="w-full text-sm text-left">
            <thead class="bg-slate-50/70 border-b border-slate-200 text-xs uppercase text-slate-500 font-semibold">
              <tr>
                <th class="px-5 py-3">Invoice #</th>
                <th class="px-5 py-3">Client</th>
                <th class="px-5 py-3">Invoice Date</th>
                <th class="px-5 py-3">Due Date</th>
                <th class="px-5 py-3 text-right">Grand Total</th>
                <th class="px-5 py-3 text-right">Actions</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <?php if (empty($invoices)): ?>
                <tr>
                  <td colspan="6" class="px-6 py-10 text-center text-sm text-slate-400">
                    No saved invoices found.
                  </td>
                </tr>
              <?php else: ?>
                <?php foreach ($invoices as $inv): ?>
                  <?php
                    $isPastDue = !empty($inv['due_date']) && $inv['due_date'] < $today;
                  ?>
                  <tr class="hover:bg-slate-50/70 transition">
                    <td class="px-5 py-3.5 whitespace-nowrap">
                      <span class="font-mono text-xs font-bold text-indigo-700"><?= htmlspecialchars($inv['invoice_number']) ?></span>
                    </td>
                    <td class="px-5 py-3.5">
                      <div class="font-semibold text-slate-900"><?= htmlspecialchars($inv['client_name']) ?></div>
                      <?php if (!empty($inv['client_company'])): ?>
                        <div class="text-xs text-slate-500"><?= htmlspecialchars($inv['client_company']) ?></div>
                      <?php endif; ?>
                    </td>
                    <td class="px-5 py-3.5 whitespace-nowrap text-xs text-slate-600">
                      <?= htmlspecialchars($inv['invoice_date']) ?>
                    </td>
                    <td class="px-5 py-3.5 whitespace-nowrap text-xs">
                      <span class="<?= $isPastDue ? 'text-rose-600 font-semibold' : 'text-slate-600' ?>">
                        <?= htmlspecialchars($inv['due_date']) ?>
                      </span>
                    </td>
                    <td class="px-5 py-3.5 whitespace-nowrap text-right font-bold text-slate-800">
                      LKR <?= number_format((float)$inv['grand_total'], 2) ?>
                    </td>
                    <td class="px-5 py-3.5 whitespace-nowrap text-right">
                      <div class="inline-flex items-center gap-1.5">
                        <button type="button"
                                class="btn-view-invoice px-2.5 py-1.5 text-xs font-semibold text-indigo-600 bg-indigo-50 hover:bg-indigo-100 rounded-lg transition"
                                data-id="<?= (int)$inv['id'] ?>">
                          <i class="fa-regular fa-eye mr-1"></i> View / Print
                        </button>
                        <form method="POST" action="invoices.php" class="inline"
                              onsubmit="return confirm('Delete invoice <?= htmlspecialchars($inv['invoice_number'], ENT_QUOTES) ?>? This cannot be undone.');">
                          <input type="hidden" name="action" value="delete_invoice">
                          <input type="hidden" name="invoice_id" value="<?= (int)$inv['id'] ?>">
                          <button type="submit"
                                  class="px-2.5 py-1.5 text-xs font-semibold text-rose-600 bg-rose-50 hover:bg-rose-100 rounded-lg transition"
                                  title="Delete Invoice">
                            <i class="fa-solid fa-trash"></i>
                          </button>
                        </form>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

    </main>

    <?php include __DIR__ . '/includes/reminder_model.php'; ?>
  </div>

  <!-- VIEW / PRINT INVOICE MODAL -->
  <div id="invoiceModal" class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm hidden flex items-center justify-center p-4 z-50">
    <div class="bg-white rounded-2xl shadow-xl max-w-3xl w-full max-h-[90vh] flex flex-col overflow-hidden">
      <div class="no-print px-6 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
        <h3 class="text-sm font-bold text-slate-800">Invoice Preview</h3>
        <div class="flex items-center gap-2">
          <button type="button" onclick="window.print()" class="px-3 py-1.5 text-xs font-semibold bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg transition">
            <i class="fa-solid fa-print mr-1"></i> Print / Save PDF
          </button>
          <button type="button" id="closeInvoiceModal" class="text-slate-400 hover:text-slate-700 text-xl font-bold px-2">&times;</button>
        </div>
      </div>

      <div id="printArea" class="p-6 sm:p-8 overflow-y-auto space-y-6 text-xs text-slate-700">
        <!-- Populated via AJAX -->
      </div>
    </div>
  </div>

  <!-- NEW INVOICE MODAL -->
  <div id="newInvoiceModal" class="no-print fixed inset-0 bg-slate-900/50 backdrop-blur-sm hidden flex items-center justify-center p-4 z-50">
    <div class="bg-white rounded-2xl shadow-xl max-w-4xl w-full max-h-[92vh] flex flex-col overflow-hidden">
      <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between shrink-0">
        <h3 class="text-sm font-bold text-slate-800">Create New Invoice</h3>
        <button type="button" id="closeNewInvoiceModal" class="text-slate-400 hover:text-slate-700 text-xl font-bold px-2">&times;</button>
      </div>

      <form id="newInvoiceForm" method="POST" action="invoices.php" class="p-6 overflow-y-auto space-y-5 text-xs text-slate-700">
        <input type="hidden" name="action" value="save_invoice">

        <!-- Invoice Header -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
          <div>
            <label class="block font-semibold text-slate-500 mb-1">Invoice # *</label>
            <input type="text" name="invoice_number" value="<?= $defaultInvNum ?>" required class="w-full font-bold text-slate-800 border border-slate-300 rounded-lg px-2.5 py-2">
          </div>
          <div>
            <label class="block font-semibold text-slate-500 mb-1">Invoice Date *</label>
            <input type="date" name="invoice_date" value="<?= date('Y-m-d') ?>" required class="w-full border border-slate-300 rounded-lg px-2.5 py-2">
          </div>
          <div>
            <label class="block font-semibold text-slate-500 mb-1">Due Date *</label>
            <input type="date" name="due_date" value="<?= date('Y-m-d', strtotime('+14 days')) ?>" required class="w-full border border-slate-300 rounded-lg px-2.5 py-2">
          </div>
        </div>

        <!-- Client Details -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 bg-slate-50 p-4 rounded-xl border border-slate-200">
          <div class="space-y-2">
            <h4 class="font-bold uppercase text-slate-500 text-[11px]">Billed To</h4>
            <input type="text" name="client_name" placeholder="Contact Name / Agency Person *" required class="w-full font-semibold border border-slate-300 rounded px-2.5 py-1.5 bg-white">
            <input type="text" name="client_company" placeholder="Company / Hotel Name" class="w-full border border-slate-300 rounded px-2.5 py-1.5 bg-white">
            <input type="email" name="client_email" placeholder="Email Address" class="w-full border border-slate-300 rounded px-2.5 py-1.5 bg-white">
          </div>
          <div class="space-y-2">
            <h4 class="font-bold uppercase text-slate-500 text-[11px]">Contact &amp; Address</h4>
            <input type="text" name="client_phone" placeholder="Phone / WhatsApp Number" class="w-full border border-slate-300 rounded px-2.5 py-1.5 bg-white">
            <textarea name="client_address" rows="3" placeholder="Billing Address Details" class="w-full border border-slate-300 rounded px-2.5 py-1.5 bg-white"></textarea>
          </div>
        </div>

        <!-- Items Table -->
        <div class="overflow-x-auto">
          <table class="w-full text-left">
            <thead class="bg-slate-100 text-[11px] font-semibold uppercase text-slate-500 border-b border-slate-200">
              <tr>
                <th class="py-2.5 px-2 w-1/2">Service / Tour Description</th>
                <th class="py-2.5 px-2 text-center w-20">Qty</th>
                <th class="py-2.5 px-2 text-right w-28">Rate (LKR)</th>
                <th class="py-2.5 px-2 text-right w-32">Amount</th>
                <th class="py-2.5 px-2 text-center w-10"></th>
              </tr>
            </thead>
            <tbody id="modalInvoiceItemsBody" class="divide-y divide-slate-200">
              <tr class="modal-item-row">
                <td class="p-1.5"><input type="text" name="item_description[]" placeholder="e.g., 7-Day Chauffeur Driven Tour" required class="w-full border border-slate-300 rounded p-1.5"></td>
                <td class="p-1.5"><input type="number" name="item_qty[]" value="1" min="1" class="m-qty-input w-full text-center border border-slate-300 rounded p-1.5"></td>
                <td class="p-1.5"><input type="number" step="0.01" name="item_rate[]" value="0.00" min="0" class="m-rate-input w-full text-right border border-slate-300 rounded p-1.5"></td>
                <td class="p-1.5 text-right font-bold text-slate-800"><span class="m-line-amount">0.00</span></td>
                <td class="p-1.5 text-center"><button type="button" class="m-remove-row text-slate-400 hover:text-rose-600"><i class="fa-solid fa-trash"></i></button></td>
              </tr>
            </tbody>
          </table>
          <button type="button" id="mAddRowBtn" class="mt-2 px-3 py-1.5 text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg border border-slate-200">
            <i class="fa-solid fa-plus text-indigo-600 mr-1"></i> Add Item Line
          </button>
        </div>

        <!-- Totals & Notes -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5 pt-4 border-t border-slate-200">
          <div>
            <label class="block font-bold uppercase text-slate-500 text-[11px] mb-1">Payment Terms &amp; Notes</label>
            <textarea name="notes" rows="4" class="w-full border border-slate-300 rounded p-2 text-slate-600">Bank Transfer Info:
Bank: Bank of Ceylon
Account Name: Ceylon Travel Lanka
Account No: 0000-XXXX-XXXX
Branch: Colombo Main</textarea>
          </div>
          <div class="space-y-2">
            <div class="flex justify-between items-center">
              <span class="font-semibold text-slate-500">Subtotal:</span>
              <span class="font-bold text-slate-800">LKR <span id="mSubtotalDisplay">0.00</span></span>
              <input type="hidden" name="subtotal" id="mSubtotalInput" value="0.00">
            </div>
            <div class="flex justify-between items-center">
              <span class="font-semibold text-slate-500">Tax / Service Charge (LKR):</span>
              <input type="number" step="0.01" name="tax_amount" id="mTaxInput" value="0.00" class="w-28 text-right border border-slate-300 rounded p-1">
            </div>
            <div class="flex justify-between items-center">
              <span class="font-semibold text-slate-500">Discount (LKR):</span>
              <input type="number" step="0.01" name="discount_amount" id="mDiscountInput" value="0.00" class="w-28 text-right border border-slate-300 rounded p-1">
            </div>
            <div class="flex justify-between items-center pt-2 border-t-2 border-slate-800 text-sm font-black text-indigo-950">
              <span>Grand Total Due:</span>
              <span>LKR <span id="mGrandTotalDisplay">0.00</span></span>
              <input type="hidden" name="grand_total" id="mGrandTotalInput" value="0.00">
            </div>
          </div>
        </div>

        <!-- Footer Buttons -->
        <div class="flex justify-end gap-2 pt-3 border-t border-slate-200">
          <button type="button" id="cancelNewInvoiceBtn" class="px-4 py-2 text-xs font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Cancel</button>
          <button type="submit" class="px-4 py-2 text-xs font-semibold text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg shadow-sm">
            <i class="fa-solid fa-floppy-disk mr-1"></i> Save Invoice
          </button>
        </div>
      </form>
    </div>
  </div>

  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <script src="<?= BASE_URL ?>admin/js/globle.js"></script>
  <script>
    $(function () {
      function esc(str) {
        return $('<div>').text(str || '').html();
      }
      function money(val) {
        return Number(val || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
      }

      // View / Print Invoice Modal
      $('.btn-view-invoice').on('click', function () {
        const id = $(this).data('id');
        $('#printArea').html('<div class="py-10 text-center text-slate-400"><i class="fa-solid fa-spinner fa-spin mr-2"></i> Loading invoice...</div>');
        $('#invoiceModal').removeClass('hidden');

        $.getJSON('invoices.php', { action: 'view_invoice', id: id }, function (res) {
          if (res.status !== 'success') {
            $('#printArea').html(`<div class="py-10 text-center text-rose-600">${esc(res.message)}</div>`);
            return;
          }

          const inv = res.invoice;
          const items = res.items || [];

          let rowsHtml = items.map(item => `
            <tr class="border-b border-slate-200">
              <td class="py-2.5 px-3">${esc(item.description)}</td>
              <td class="py-2.5 px-3 text-center">${esc(item.quantity)}</td>
              <td class="py-2.5 px-3 text-right">${money(item.rate)}</td>
              <td class="py-2.5 px-3 text-right font-semibold text-slate-800">${money(item.amount)}</td>
            </tr>
          `).join('');

          const html = `
            <div class="flex flex-col sm:flex-row justify-between items-start gap-4 border-b border-slate-200 pb-5">
              <div>
                <h1 class="text-2xl font-black text-indigo-900">Ceylon Travel Lanka</h1>
                <p class="text-slate-500 font-medium">Your Gateway to Unforgettable Adventures in Sri Lanka</p>
                <p class="text-slate-500 mt-2 leading-relaxed">
                  83 / D Weliya North, Minuwangoda 11550, Sri Lanka<br>
                  Phone/WhatsApp: +94 75 980 0348<br>
                  Email: contact@ceylontravellanka.com
                </p>
              </div>
              <div class="sm:text-right">
                <span class="inline-block px-3 py-1 bg-indigo-50 text-indigo-700 font-bold rounded uppercase tracking-wider mb-2">TAX INVOICE</span>
                <p><span class="text-slate-500 font-semibold">Invoice #:</span> <span class="font-bold text-slate-900">${esc(inv.invoice_number)}</span></p>
                <p><span class="text-slate-500 font-semibold">Date:</span> ${esc(inv.invoice_date)}</p>
                <p><span class="text-slate-500 font-semibold">Due Date:</span> ${esc(inv.due_date)}</p>
              </div>
            </div>

            <div class="bg-slate-50 border border-slate-200 rounded-lg p-4 grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div>
                <p class="font-bold uppercase text-slate-500 text-[11px] mb-1">Billed To</p>
                <p class="font-bold text-slate-900 text-sm">${esc(inv.client_name)}</p>
                ${inv.client_company ? `<p class="text-slate-600">${esc(inv.client_company)}</p>` : ''}
                ${inv.client_email ? `<p class="text-slate-600">${esc(inv.client_email)}</p>` : ''}
              </div>
              <div>
                <p class="font-bold uppercase text-slate-500 text-[11px] mb-1">Contact &amp; Address</p>
                ${inv.client_phone ? `<p class="text-slate-600">${esc(inv.client_phone)}</p>` : ''}
                ${inv.client_address ? `<p class="text-slate-600 whitespace-pre-line">${esc(inv.client_address)}</p>` : ''}
              </div>
            </div>

            <table class="w-full text-left border-collapse">
              <thead class="bg-slate-100 text-[11px] uppercase text-slate-500 border-b border-slate-200">
                <tr>
                  <th class="py-2.5 px-3">Service / Tour Description</th>
                  <th class="py-2.5 px-3 text-center w-20">Qty</th>
                  <th class="py-2.5 px-3 text-right w-28">Rate (LKR)</th>
                  <th class="py-2.5 px-3 text-right w-32">Amount (LKR)</th>
                </tr>
              </thead>
              <tbody>${rowsHtml}</tbody>
            </table>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 pt-3">
              <div>
                <p class="font-bold uppercase text-slate-500 text-[11px] mb-1">Payment Terms &amp; Notes</p>
                <p class="text-slate-600 whitespace-pre-line leading-relaxed">${esc(inv.notes || '-')}</p>
              </div>
              <div class="space-y-1.5">
                <div class="flex justify-between">
                  <span class="text-slate-500 font-semibold">Subtotal:</span>
                  <span class="font-bold text-slate-800">LKR ${money(inv.subtotal)}</span>
                </div>
                <div class="flex justify-between">
                  <span class="text-slate-500 font-semibold">Tax / Service Charge:</span>
                  <span>LKR ${money(inv.tax_amount)}</span>
                </div>
                <div class="flex justify-between">
                  <span class="text-slate-500 font-semibold">Discount:</span>
                  <span>LKR ${money(inv.discount_amount)}</span>
                </div>
                <div class="flex justify-between pt-2 border-t-2 border-slate-800 text-sm font-black text-indigo-950">
                  <span>Grand Total Due:</span>
                  <span>LKR ${money(inv.grand_total)}</span>
                </div>
              </div>
            </div>

            <div class="pt-8 flex justify-between items-end border-t border-slate-100">
              <p class="text-slate-500">Thank you for choosing Ceylon Travel Lanka!</p>
              <div class="text-center">
                <img src="img/signature.png" class="w-40 h-auto mx-auto" alt="Signature">
                <p class="font-bold text-slate-700 border-t border-slate-300 pt-1.5 w-44">Authorized Signature</p>
              </div>
            </div>
          `;

          $('#printArea').html(html);
        }).fail(function () {
          $('#printArea').html('<div class="py-10 text-center text-rose-600">Failed to load invoice details.</div>');
        });
      });

      $('#closeInvoiceModal').on('click', function () {
        $('#invoiceModal').addClass('hidden');
      });

      // Open / close New Invoice Modal
      $('#openNewInvoiceModal').on('click', function () {
        $('#newInvoiceModal').removeClass('hidden');
      });
      $('#closeNewInvoiceModal, #cancelNewInvoiceBtn').on('click', function () {
        $('#newInvoiceModal').addClass('hidden');
      });

      // Recalculate totals inside New Invoice Modal
      function calcModalTotals() {
        let subtotal = 0;
        $('.modal-item-row').each(function () {
          const qty  = parseFloat($(this).find('.m-qty-input').val()) || 0;
          const rate = parseFloat($(this).find('.m-rate-input').val()) || 0;
          const amt  = qty * rate;
          $(this).find('.m-line-amount').text(money(amt));
          subtotal += amt;
        });

        const tax        = parseFloat($('#mTaxInput').val()) || 0;
        const discount   = parseFloat($('#mDiscountInput').val()) || 0;
        const grandTotal = Math.max(0, subtotal + tax - discount);

        $('#mSubtotalDisplay').text(money(subtotal));
        $('#mSubtotalInput').val(subtotal.toFixed(2));
        $('#mGrandTotalDisplay').text(money(grandTotal));
        $('#mGrandTotalInput').val(grandTotal.toFixed(2));
      }

      // Add row
      $('#mAddRowBtn').on('click', function () {
        $('#modalInvoiceItemsBody').append(`
          <tr class="modal-item-row">
            <td class="p-1.5"><input type="text" name="item_description[]" placeholder="Description of service..." required class="w-full border border-slate-300 rounded p-1.5"></td>
            <td class="p-1.5"><input type="number" name="item_qty[]" value="1" min="1" class="m-qty-input w-full text-center border border-slate-300 rounded p-1.5"></td>
            <td class="p-1.5"><input type="number" step="0.01" name="item_rate[]" value="0.00" min="0" class="m-rate-input w-full text-right border border-slate-300 rounded p-1.5"></td>
            <td class="p-1.5 text-right font-bold text-slate-800"><span class="m-line-amount">0.00</span></td>
            <td class="p-1.5 text-center"><button type="button" class="m-remove-row text-slate-400 hover:text-rose-600"><i class="fa-solid fa-trash"></i></button></td>
          </tr>
        `);
      });

      // Remove row
      $(document).on('click', '.m-remove-row', function () {
        if ($('.modal-item-row').length > 1) {
          $(this).closest('tr').remove();
          calcModalTotals();
        }
      });

      // Live recalc
      $(document).on('input', '.m-qty-input, .m-rate-input, #mTaxInput, #mDiscountInput', calcModalTotals);
    });
  </script>
</body>
</html>