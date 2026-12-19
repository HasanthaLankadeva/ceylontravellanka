<?php
require_once __DIR__ . '/../config/config.php';
include 'db.php'; // Expects $pdo instance of PDO

$successMsg = '';$errorMsg   = '';

// --- SAVE INVOICE LOGIC ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) &&$_POST['action'] === 'save_invoice') {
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

    $descriptions =$_POST['item_description'] ?? [];
    $quantities   =$_POST['item_qty'] ?? [];
    $rates        =$_POST['item_rate'] ?? [];

    if (empty($invNumber) || empty($clientName) || empty($descriptions)) {
      $errorMsg = "Please fill in all required invoice details and at least one item line.";
    } else {
        try {
            $pdo->beginTransaction();

            $stmt =$pdo->prepare("INSERT INTO invoices (invoice_number, invoice_date, due_date, client_name, client_company, client_email, client_phone, client_address, subtotal, tax_amount, discount_amount, grand_total, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$invNumber,$invDate, $dueDate,$clientName, $clientComp,$clientEmail, $clientPhone,$clientAddr, $subtotal,$tax, $discount,$grandTotal, $notes]);
            $invoiceId =$pdo->lastInsertId();

            $itemStmt =$pdo->prepare("INSERT INTO invoice_items (invoice_id, description, quantity, rate, amount) VALUES (?, ?, ?, ?, ?)");
            for ($i = 0; $i < count($descriptions);$i++) {
                $desc = trim($descriptions[$i]);$qty  = intval($quantities[$i] ?? 1);
                $rate = floatval($rates[$i] ?? 0);$amt  = $qty * $rate;
                if (!empty($desc)) {
                    $itemStmt->execute([$invoiceId, $desc,$qty, $rate,$amt]);
                }
            }

            $pdo->commit();
            $successMsg = "Invoice #{$invNumber} created successfully!";
        } catch (PDOException $e) {$pdo->rollBack();
            error_log("Invoice Save Error: " . $e->getMessage());$errorMsg = "Database error: Could not save invoice.";
        }
    }
}

// Generate Next Default Invoice Number
$defaultInvNum = 'CTL-INV-' . date('Ymd') . '-' . rand(100, 999);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Invoice Generator - Ceylon Travel Lanka</title>
  
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

  <style>
    /* PRINT STYLES - Optimized for clean PDF / Paper Export */
    @media print {
      body { background: white !important; color: black !important; }
      #sidebar, header, #actionButtons, .no-print { display: none !important; }
      main { padding: 0 !important; margin: 0 !important; max-width: 100% !important; }
      .printable-card { border: none !important; shadow: none !important; padding: 0 !important; }
      input, textarea, select { border: none !important; background: transparent !important; padding: 0 !important; resize: none !important; }
      .remove-row-btn { display: none !important; }
    }
  </style>
</head>
<body class="bg-slate-100 font-sans text-slate-800 flex h-screen overflow-hidden">

  <!-- MOBILE OVERLAY BACKDROP -->
  <div id="sidebarBackdrop" class="fixed inset-0 bg-slate-900/50 z-30 hidden md:hidden"></div>

  <!-- SIDEBAR NAVIGATION -->
  <aside id="sidebar" class="fixed md:relative inset-y-0 left-0 -translate-x-full md:translate-x-0 w-64 bg-slate-900 text-slate-300 flex flex-col justify-between transition-transform duration-300 flex-shrink-0 z-40">
    <div>
      <div class="h-16 flex items-center justify-between px-6 bg-slate-950 border-b border-slate-800">
        <div class="flex items-center gap-3">
          <div class="bg-indigo-600 text-white p-2 rounded-lg shrink-0">
            <i class="fa-solid fa-compass text-xl"></i>
          </div>
          <div class="sidebar-text">
            <h1 class="text-base font-bold text-white leading-tight">Tour Inventory</h1>
            <p class="text-xs text-slate-400">Enterprise BI Admin</p>
          </div>
        </div>
        <button id="closeSidebarBtn" class="md:hidden text-slate-400 hover:text-white">
          <i class="fa-solid fa-xmark text-xl"></i>
        </button>
      </div>

      <nav class="p-4 space-y-1 overflow-y-auto max-h-[calc(100vh-120px)]">
        <div class="px-3 py-2 text-[11px] font-semibold text-slate-500 uppercase tracking-wider sidebar-text">Core Operations</div>
        
        <a href="<?= BASE_URL ?>admin/calculator" class="flex items-center gap-3 px-3.5 py-2.5 text-sm font-medium rounded-lg text-slate-400 hover:bg-slate-800 hover:text-white transition">
          <i class="fa-solid fa-calculator text-lg w-5"></i>
          <span class="sidebar-text">Calculator</span>
        </a>

        <a href="<?= BASE_URL ?>admin/" class="flex items-center gap-3 px-3.5 py-2.5 text-sm font-medium rounded-lg text-slate-400 hover:bg-slate-800 hover:text-white transition">
          <i class="fa-solid fa-list-check text-lg w-5"></i>
          <span class="sidebar-text">Bookings List</span>
        </a>

        <a href="<?= BASE_URL ?>admin/calendar" class="flex items-center gap-3 px-3.5 py-2.5 text-sm font-medium rounded-lg text-slate-400 hover:bg-slate-800 hover:text-white transition">
          <i class="fa-regular fa-calendar-days text-lg w-5"></i>
          <span class="sidebar-text">Tour Calendar</span>
        </a>

        <a href="<?= BASE_URL ?>admin/reminders" class="flex items-center gap-3 px-3.5 py-2.5 text-sm font-medium rounded-lg text-slate-400 hover:bg-slate-800 hover:text-white transition">
          <i class="fa-regular fa-bell text-lg w-5"></i>
          <span class="sidebar-text">Reminders</span>
        </a>

        <a href="<?= BASE_URL ?>admin/dashboard" class="flex items-center gap-3 px-3.5 py-2.5 text-sm font-medium rounded-lg text-slate-400 hover:bg-slate-800 hover:text-white transition">
          <i class="fa-solid fa-chart-line text-lg w-5"></i>
          <span class="sidebar-text">Analytics & Reports</span>
        </a>

        <div class="px-3 py-2 mt-4 text-[11px] font-semibold text-slate-500 uppercase tracking-wider sidebar-text">Accounting</div>

        <a href="<?= BASE_URL ?>admin/cashbook" class="flex items-center gap-3 px-3.5 py-2.5 text-sm font-medium rounded-lg text-slate-400 hover:bg-slate-800 hover:text-white transition">
          <i class="fa-solid fa-wallet text-lg w-5"></i>
          <span class="sidebar-text">Cash Book</span>
        </a>

        <div class="px-3 py-2 mt-4 text-[11px] font-semibold text-slate-500 uppercase tracking-wider sidebar-text">Management</div>

        <a href="#" class="flex items-center gap-3 px-3.5 py-2.5 text-sm font-medium rounded-lg text-slate-400 hover:bg-slate-800 hover:text-white transition">
          <i class="fa-solid fa-car-side text-lg w-5"></i>
          <span class="sidebar-text">Fleet & Drivers</span>
        </a>

        <a href="<?= BASE_URL ?>admin/invoices" class="flex items-center gap-3 px-3.5 py-2.5 text-sm font-medium rounded-lg bg-indigo-600 text-white transition">
          <i class="fa-solid fa-file-invoice-dollar text-lg w-5"></i>
          <span class="sidebar-text">Invoices</span>
        </a>
      </nav>
    </div>

    <div class="p-3 border-t border-slate-800 hidden md:block">
      <button id="toggleSidebarBtn" class="w-full flex items-center justify-center gap-2 py-2 text-xs font-semibold text-slate-400 bg-slate-800 hover:bg-slate-700 hover:text-white rounded-lg transition">
        <i class="fa-solid fa-angles-left text-sm" id="collapseIcon"></i>
        <span class="sidebar-text">Collapse Menu</span>
      </button>
    </div>
  </aside>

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
            <h2 class="text-sm sm:text-base font-bold text-slate-800 leading-tight">Invoice Generator</h2>
            <p class="text-[11px] sm:text-xs text-slate-500 hidden sm:block">Issue, print, and track billing for partner agencies and corporate clients</p>
          </div>
        </div>

        <div class="flex items-center gap-2 sm:gap-3">
          <!-- Right: Actions & User -->
          <div class="flex items-center gap-2 sm:gap-4 shrink-0">
          
          <!-- NOTIFICATION BELL & SLIDE-DOWN PANEL -->
          <div class="relative" id="notificationWrapper">
            <button id="notificationBellBtn" class="relative p-2 text-slate-600 hover:text-indigo-600 rounded-full hover:bg-slate-100 transition focus:outline-none">
              <i class="fa-regular fa-bell text-lg"></i>
              <!-- Dynamic Count Badge (Hidden when 0) -->
              <span id="notificationBadge" class="hidden absolute -top-0.5 -right-0.5 min-w-[18px] h-[18px] px-1 bg-rose-600 text-white text-[10px] font-bold rounded-full flex items-center justify-center shadow-sm">
                0
              </span>
            </button>

            <!-- Slide-Down Notification Panel -->
            <div id="notificationDropdown" class="hidden absolute right-0 mt-2 w-80 sm:w-96 bg-white rounded-xl shadow-xl border border-slate-200 overflow-hidden z-50">
              <div class="px-4 py-3 bg-slate-900 text-white flex items-center justify-between">
                <div class="flex items-center gap-2">
                  <i class="fa-solid fa-bell text-indigo-400 text-xs"></i>
                  <span class="text-xs font-bold uppercase tracking-wider">Due Reminders</span>
                </div>
                <span id="dropdownDueCountText" class="text-[11px] bg-indigo-600 px-2 py-0.5 rounded-full font-semibold">0 Active</span>
              </div>

              <div id="notificationList" class="max-h-72 overflow-y-auto divide-y divide-slate-100">
                <div class="p-6 text-center text-xs text-slate-400">
                  No due reminders at the moment.
                </div>
              </div>
            </div>
          </div>

          <!-- User Profile -->
            <div class="flex items-center gap-2 sm:gap-3">
                <div class="w-9 h-9 rounded-full bg-indigo-100 text-indigo-700 font-semibold flex items-center justify-center text-sm border border-indigo-200 shrink-0">
                CTL
                </div>
                <div class="hidden sm:block text-left">
                <p class="text-sm font-medium text-slate-700 leading-tight">Ceylon T.</p>
                <p class="text-xs text-slate-500">Administrator</p>
                </div>
            </div>
        </div>
      </div>
    </header>

    <main class="p-4 sm:p-6 space-y-6 max-w-5xl w-full mx-auto">

      <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm flex flex-wrap items-center justify-between gap-4">
        <div id="actionButtons" class="flex items-center gap-2 sm:gap-3">
          <button onclick="window.print()" class="px-3.5 py-1.5 text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg transition border border-slate-200 flex items-center gap-1.5">
            <i class="fa-solid fa-print"></i> <span>Print / Save PDF</span>
          </button>
          <button form="invoiceForm" type="submit" class="px-3.5 py-1.5 text-xs font-semibold bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg transition flex items-center gap-1.5 shadow-sm">
            <i class="fa-solid fa-floppy-disk"></i> <span>Save Invoice</span>
          </button>
        </div>
      </div>

      <?php if (!empty($successMsg)): ?>
        <div class="no-print p-4 bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs rounded-xl flex items-center gap-2">
          <i class="fa-solid fa-circle-check text-emerald-500 text-sm"></i>
          <span><?= htmlspecialchars($successMsg) ?></span>
        </div>
      <?php endif; ?>

      <?php if (!empty($errorMsg)): ?>
        <div class="no-print p-4 bg-rose-50 border border-rose-200 text-rose-700 text-xs rounded-xl flex items-center gap-2">
          <i class="fa-solid fa-circle-exclamation text-rose-500 text-sm"></i>
          <span><?= htmlspecialchars($errorMsg) ?></span>
        </div>
      <?php endif; ?>

      <!-- INVOICE FORM CONTAINER -->
      <form id="invoiceForm" method="POST" class="printable-card bg-white p-6 sm:p-10 rounded-xl border border-slate-200 shadow-sm space-y-8">
        <input type="hidden" name="action" value="save_invoice">

        <!-- BRANDING & INVOICE HEADER -->
        <div class="flex flex-col sm:flex-row justify-between items-start gap-6 border-b border-slate-200 pb-6">
          <div>
            <h1 class="text-2xl font-black text-indigo-900 tracking-tight">Ceylon Travel Lanka</h1>
            <p class="text-xs text-slate-500 font-medium">Your Gateway to Unforgettable Adventures in Sri Lanka</p>
            <p class="text-xs text-slate-500 mt-2">
              83 / D Weliya North, Minuwangoda 11550, Sri Lanka<br>
              Phone/WhatsApp: +94 75 980 0348<br>
              Email: contact@ceylontravellanka.com
            </p>
          </div>

          <div class="text-left sm:text-right w-full sm:w-auto">
            <span class="inline-block px-3 py-1 bg-indigo-50 text-indigo-700 font-bold text-xs rounded-md uppercase tracking-wider mb-2">TAX INVOICE</span>
            
            <div class="space-y-2">
              <div class="flex items-center justify-start sm:justify-end gap-2 text-xs">
                <span class="font-semibold text-slate-500">Invoice #:</span>
                <input type="text" name="invoice_number" value="<?= $defaultInvNum ?>" required class="font-bold text-slate-800 border border-slate-300 rounded px-2 py-1 text-xs w-44 text-right">
              </div>

              <div class="flex items-center justify-start sm:justify-end gap-2 text-xs">
                <span class="font-semibold text-slate-500">Date:</span>
                <input type="date" name="invoice_date" value="<?= date('Y-m-d') ?>" required class="text-slate-800 border border-slate-300 rounded px-2 py-1 text-xs w-44 text-right">
              </div>

              <div class="flex items-center justify-start sm:justify-end gap-2 text-xs">
                <span class="font-semibold text-slate-500">Due Date:</span>
                <input type="date" name="due_date" value="<?= date('Y-m-d', strtotime('+14 days')) ?>" required class="text-slate-800 border border-slate-300 rounded px-2 py-1 text-xs w-44 text-right">
              </div>
            </div>
          </div>
        </div>

        <!-- CLIENT DETAILS (BILLED TO) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 bg-slate-50 p-4 rounded-lg border border-slate-200">
          <div>
            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-2">Billed To (3rd Party Client):</h3>
            <div class="space-y-2">
              <input type="text" name="client_name" placeholder="Contact Name / Agency Person *" required class="w-full text-xs font-semibold border border-slate-300 rounded px-2.5 py-1.5 bg-white">
              <input type="text" name="client_company" placeholder="Company / Hotel Name" class="w-full text-xs border border-slate-300 rounded px-2.5 py-1.5 bg-white">
              <input type="email" name="client_email" placeholder="Email Address" class="w-full text-xs border border-slate-300 rounded px-2.5 py-1.5 bg-white">
            </div>
          </div>

          <div>
            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-2">Contact & Billing Address:</h3>
            <div class="space-y-2">
              <input type="text" name="client_phone" placeholder="Phone / WhatsApp Number" class="w-full text-xs border border-slate-300 rounded px-2.5 py-1.5 bg-white">
              <textarea name="client_address" rows="2" placeholder="Billing Address Details" class="w-full text-xs border border-slate-300 rounded px-2.5 py-1.5 bg-white"></textarea>
            </div>
          </div>
        </div>

        <!-- INVOICE ITEMS TABLE -->
        <div>
          <table class="w-full text-left text-xs text-slate-700">
            <thead class="bg-slate-100 text-[11px] font-semibold uppercase text-slate-500 border-b border-slate-200">
              <tr>
                <th class="py-3 px-3 w-1/2">Service / Tour Description</th>
                <th class="py-3 px-3 text-center w-20">Qty / Days</th>
                <th class="py-3 px-3 text-right w-32">Rate (LKR)</th>
                <th class="py-3 px-3 text-right w-36">Amount (LKR)</th>
                <th class="py-3 px-2 text-center w-12 no-print"></th>
              </tr>
            </thead>
            <tbody id="invoiceItemsBody" class="divide-y divide-slate-200">
              <!-- Default Row 1 -->
              <tr class="item-row">
                <td class="p-2">
                  <input type="text" name="item_description[]" placeholder="e.g., 7-Day Chauffeur Driven Tour Service (Passenger: John Doe)" required class="w-full text-xs border border-slate-300 rounded p-1.5">
                </td>
                <td class="p-2">
                  <input type="number" name="item_qty[]" value="1" min="1" class="qty-input w-full text-xs text-center border border-slate-300 rounded p-1.5">
                </td>
                <td class="p-2">
                  <input type="number" step="0.01" name="item_rate[]" value="0.00" min="0" class="rate-input w-full text-xs text-right border border-slate-300 rounded p-1.5">
                </td>
                <td class="p-2 text-right font-bold text-slate-800">
                  <span class="line-amount">0.00</span>
                </td>
                <td class="p-2 text-center no-print">
                  <button type="button" class="remove-row-btn text-slate-400 hover:text-rose-600 transition"><i class="fa-solid fa-trash"></i></button>
                </td>
              </tr>
            </tbody>
          </table>

          <button type="button" id="addRowBtn" class="no-print mt-3 px-3 py-1.5 text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg transition border border-slate-200 flex items-center gap-1">
            <i class="fa-solid fa-plus text-indigo-600"></i> Add Item Line
          </button>
        </div>

        <!-- TOTALS & PAYMENT NOTES -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 pt-4 border-t border-slate-200">
          <div>
            <h4 class="text-xs font-bold uppercase text-slate-500 mb-2">Payment Terms & Notes</h4>
            <textarea name="notes" rows="4" class="w-full text-xs border border-slate-300 rounded p-2 text-slate-600" placeholder="Bank details, payment instructions, or booking conditions...">Bank Transfer Info:
Bank: Bank of Ceylon
Account Name: Ceylon Travel Lanka
Account No: 0000-XXXX-XXXX
Branch: Colombo Main</textarea>
          </div>

          <div class="space-y-2 text-xs text-slate-600">
            <div class="flex justify-between items-center py-1">
              <span class="font-semibold text-slate-500">Subtotal:</span>
              <span class="font-bold text-slate-800">LKR <span id="subtotalDisplay">0.00</span></span>
              <input type="hidden" name="subtotal" id="subtotalInput" value="0.00">
            </div>

            <div class="flex justify-between items-center py-1">
              <span class="font-semibold text-slate-500">Tax / Service Charge (LKR):</span>
              <input type="number" step="0.01" name="tax_amount" id="taxInput" value="0.00" class="w-28 text-right text-xs border border-slate-300 rounded p-1">
            </div>

            <div class="flex justify-between items-center py-1">
              <span class="font-semibold text-slate-500">Discount (LKR):</span>
              <input type="number" step="0.01" name="discount_amount" id="discountInput" value="0.00" class="w-28 text-right text-xs border border-slate-300 rounded p-1">
            </div>

            <div class="flex justify-between items-center py-2 border-t-2 border-slate-800 text-sm font-black text-indigo-950">
              <span>Grand Total Due:</span>
              <span>LKR <span id="grandTotalDisplay">0.00</span></span>
              <input type="hidden" name="grand_total" id="grandTotalInput" value="0.00">
            </div>
          </div>
        </div>

        <!-- AUTHORIZATION FOOTER -->
        <div class="pt-8 flex justify-between items-end text-xs text-slate-500 border-t border-slate-100">
          <div>
            <p>Thank you for choosing Ceylon Travel Lanka!</p>
          </div>
          
          <div class="text-center ">
            <img src="img/signature.png" class="w-[200px] h-auto">
            <p class="font-bold text-slate-700 border-t border-slate-300 pt-2 w-48">Authorized Signature</p>
          </div>
        </div>

      </form>

    </main>

    <!-- REMINDER DETAIL & ACTION POPUP MODAL -->
    <div id="reminderDetailModal" class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm hidden flex items-center justify-center p-4 z-50">
      <div class="bg-white rounded-2xl shadow-xl max-w-md w-full overflow-hidden">
        
        <!-- Modal Header -->
        <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex items-start justify-between gap-3">
          <div>
            <span id="modalStatusBadge" class="inline-block px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider rounded-full mb-1">Pending</span>
            <h3 id="modalRemTitle" class="text-base sm:text-lg font-bold text-slate-900 leading-snug"></h3>
          </div>
          <button type="button" class="closeRemModal text-slate-400 hover:text-slate-600 text-xl font-bold leading-none">&times;</button>
        </div>

        <!-- Modal Body -->
        <div class="p-6 space-y-4 text-sm">
          <div>
            <p class="text-[11px] font-bold uppercase text-slate-400 tracking-wider">Scheduled For</p>
            <p id="modalRemDateDisplay" class="text-sm font-semibold text-slate-800 mt-0.5 flex items-center gap-2">
              <i class="fa-regular fa-clock text-indigo-600"></i>
              <span></span>
            </p>
          </div>

          <div>
            <p class="text-[11px] font-bold uppercase text-slate-400 tracking-wider">Description</p>
            <div id="modalRemDesc" class="mt-1 p-3 bg-slate-50 rounded-lg border border-slate-200/80 text-xs sm:text-sm text-slate-700 whitespace-pre-line"></div>
          </div>

          <!-- Attachment Preview / Download Box -->
          <div id="modalAttachmentBox" class="hidden">
            <p class="text-[11px] font-bold uppercase text-slate-400 tracking-wider mb-1">Attachment</p>
            <a id="modalAttachmentLink" href="#" target="_blank" rel="noopener" class="flex items-center justify-between p-3 bg-indigo-50/70 hover:bg-indigo-100/70 border border-indigo-200 rounded-lg text-indigo-700 transition">
              <div class="flex items-center gap-2.5 truncate">
                <i class="fa-solid fa-paperclip text-indigo-600"></i>
                <span id="modalAttachmentName" class="text-xs font-semibold truncate"></span>
              </div>
              <span class="text-[11px] font-bold bg-white px-2 py-0.5 rounded border border-indigo-200 shrink-0">View / Download</span>
            </a>
          </div>

          <!-- Reschedule New Date & Time Form -->
          <div class="pt-3 border-t border-slate-200">
            <label class="block text-xs font-bold text-slate-700 mb-1.5">
              Set New Date & Time (Reschedule)
            </label>
            <div class="flex gap-2">
              <input type="datetime-local" id="modalNewDatetime" class="flex-1 text-xs border border-slate-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-indigo-500">
              <button type="button" id="btnRescheduleReminder" class="px-3.5 py-2 bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold rounded-lg transition shrink-0">
                Update Time
              </button>
            </div>
          </div>
        </div>

        <!-- Modal Footer Actions -->
        <div class="px-6 py-3.5 bg-slate-50 border-t border-slate-200 flex items-center justify-between gap-2">
          <button type="button" id="btnDeleteReminder" class="px-3 py-2 text-xs font-semibold text-rose-600 hover:bg-rose-50 rounded-lg transition">
            <i class="fa-regular fa-trash-can mr-1"></i> Delete
          </button>

          <div class="flex items-center gap-2">
            <button type="button" class="closeRemModal px-3.5 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-200/70 rounded-lg transition">
              Close
            </button>
            <button type="button" id="btnMarkDoneReminder" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold rounded-lg shadow-sm transition flex items-center gap-1.5">
              <i class="fa-solid fa-check"></i> Mark as Done
            </button>
          </div>
        </div>

      </div>
    </div>
  </div>

  <script>
    $(document).ready(function() {
      // Endpoint pointing to ajax.php (change to 'ajax' if using extensionless URL rewrites)
      const AJAX_URL = '<?= BASE_URL ?>admin/ajax';

      let allRemindersCache = [];
      let currentFilter = 'all';
      let activeModalReminderId = null;

      // 1. Sidebar Toggles
      function openMobileSidebar() {
          $('#sidebar').removeClass('-translate-x-full');
          $('#sidebarBackdrop').removeClass('hidden');
      }
      function closeMobileSidebar() {
          $('#sidebar').addClass('-translate-x-full');
          $('#sidebarBackdrop').addClass('hidden');
      }
      $('#mobileSidebarToggle').on('click', openMobileSidebar);
      $('#closeSidebarBtn, #sidebarBackdrop').on('click', closeMobileSidebar);

      $('#toggleSidebarBtn').on('click', function() {
          $('#sidebar').toggleClass('w-64 w-20');
          $('.sidebar-text').toggleClass('hidden');
          $('#collapseIcon').toggleClass('fa-angles-left fa-angles-right');
      });

      // 2. Notification Bell Slide-Down Toggle
      $('#notificationBellBtn').on('click', function(e) {
          e.stopPropagation();
          $('#notificationDropdown').slideToggle(180);
      });

      // Close notification dropdown when clicking outside
      $(document).on('click', function(e) {
          if (!$(e.target).closest('#notificationWrapper').length) {
              $('#notificationDropdown').slideUp(150);
          }
      });

      // Helper: Format SQL datetime into readable format
      function formatReadableDate(sqlDatetime) {
          if (!sqlDatetime) return '-';
          const d = new Date(sqlDatetime.replace(' ', 'T'));
          if (isNaN(d.getTime())) return sqlDatetime;
          return d.toLocaleString('en-GB', {
              day: '2-digit', month: 'short', year: 'numeric',
              hour: '2-digit', minute: '2-digit', hour12: true
          });
      }

      // Helper: Format SQL datetime for <input type="datetime-local">
      function toDatetimeLocalValue(sqlDatetime) {
          if (!sqlDatetime) return '';
          return sqlDatetime.replace(' ', 'T').slice(0, 16);
      }

      // Helper: Escape HTML safely
      function escapeHtml(text) {
          return $('<div>').text(text || '').html();
      }

      // 3. Load Reminders & Update Header Bell Badge
      function loadReminders() {
          $.getJSON(AJAX_URL, { action: 'fetch', filter: currentFilter }, function(res) {
              if (res.status !== 'success') return;

              allRemindersCache = res.all_reminders;
              const dueCount = res.due_count;
              const dueList = res.due_reminders;

              // Update Header Bell Badge
              if (dueCount > 0) {
                  $('#notificationBadge').text(dueCount).removeClass('hidden');
                  $('#dropdownDueCountText').text(`${dueCount} Due`);
              } else {
                  $('#notificationBadge').addClass('hidden');
                  $('#dropdownDueCountText').text('0 Active');
              }

              // Populate Slide-Down Notification Panel
              const $notifList = $('#notificationList');
              $notifList.empty();

              if (dueList.length === 0) {
                  $notifList.html(`
                      <div class="p-6 text-center text-xs text-slate-400">
                          <i class="fa-regular fa-circle-check text-lg text-emerald-500 mb-1 block"></i>
                          All caught up! No due reminders.
                      </div>
                  `);
              } else {
                  dueList.forEach(function(item) {
                      $notifList.append(`
                          <div class="open-reminder-modal px-4 py-3 hover:bg-indigo-50/70 cursor-pointer transition flex items-start justify-between gap-3" data-id="${item.id}">
                              <div class="flex items-start gap-2.5 min-w-0">
                                  <span class="w-2 h-2 rounded-full bg-rose-500 mt-1.5 shrink-0"></span>
                                  <div class="min-w-0">
                                      <p class="text-xs font-bold text-slate-800 truncate">${escapeHtml(item.title)}</p>
                                      <p class="text-[11px] text-rose-600 font-medium mt-0.5">
                                          <i class="fa-regular fa-clock mr-1"></i>${formatReadableDate(item.reminder_datetime)}
                                      </p>
                                  </div>
                              </div>
                              <i class="fa-solid fa-chevron-right text-[10px] text-slate-400 mt-1 shrink-0"></i>
                          </div>
                      `);
                  });
              }

              // Populate Main Reminders Table
              const $tbody = $('#remindersTableBody');
              $tbody.empty();

              if (res.all_reminders.length === 0) {
                  $tbody.html(`
                      <tr>
                          <td colspan="4" class="px-5 py-8 text-center text-xs text-slate-400">No reminders found.</td>
                      </tr>
                  `);
                  return;
              }

              res.all_reminders.forEach(function(item) {
                  let statusBadge = '';
                  if (item.status === 'Done') {
                      statusBadge = `<span class="px-2.5 py-0.5 text-[11px] font-bold bg-emerald-100 text-emerald-700 rounded-full">Done</span>`;
                  } else if (item.is_due) {
                      statusBadge = `<span class="px-2.5 py-0.5 text-[11px] font-bold bg-rose-100 text-rose-700 rounded-full animate-pulse">Due Now</span>`;
                  } else {
                      statusBadge = `<span class="px-2.5 py-0.5 text-[11px] font-bold bg-amber-100 text-amber-700 rounded-full">Upcoming</span>`;
                  }

                  const attachIcon = item.has_attachment 
                      ? `<span class="ml-1.5 text-indigo-600" title="Has attachment"><i class="fa-solid fa-paperclip text-xs"></i></span>` 
                      : '';

                  $tbody.append(`
                      <tr class="open-reminder-modal hover:bg-slate-50 cursor-pointer transition ${item.status === 'Done' ? 'opacity-65' : ''}" data-id="${item.id}">
                          <td class="px-5 py-3.5">
                              <div class="font-bold text-slate-800 ${item.status === 'Done' ? 'line-through' : ''}">
                                  ${escapeHtml(item.title)}${attachIcon}
                              </div>
                              ${item.description ? `<div class="text-xs text-slate-500 truncate max-w-xs mt-0.5">${escapeHtml(item.description)}</div>` : ''}
                          </td>
                          <td class="px-5 py-3.5 text-xs font-medium whitespace-nowrap ${item.is_due ? 'text-rose-600 font-bold' : 'text-slate-600'}">
                              ${formatReadableDate(item.reminder_datetime)}
                          </td>
                          <td class="px-5 py-3.5 whitespace-nowrap">${statusBadge}</td>
                          <td class="px-5 py-3.5 text-right whitespace-nowrap">
                              <button type="button" class="px-2.5 py-1 text-xs font-semibold text-indigo-600 bg-indigo-50 hover:bg-indigo-100 rounded-md transition">
                                  Manage
                              </button>
                          </td>
                      </tr>
                  `);
              });
          });
      }

      // 4. Submit New Reminder Form (with File BLOB)
      $('#addReminderForm').on('submit', function(e) {
          e.preventDefault();
          const $btn = $('#saveReminderBtn');
          $btn.prop('disabled', true).find('span').text('Saving...');

          const formData = new FormData(this);
          formData.append('action', 'save');

          $.ajax({
              url: `${AJAX_URL}?action=save`,
              type: 'POST',
              data: formData,
              processData: false,
              contentType: false,
              dataType: 'json',
              success: function(res) {
                  if (res.status === 'success') {
                      $('#addReminderForm')[0].reset();
                      loadReminders();
                  } else {
                      alert(res.message || 'Failed to save reminder.');
                  }
              },
              error: function() {
                  alert('Server error while saving reminder.');
              },
              complete: function() {
                  $btn.prop('disabled', false).find('span').text('Save Reminder');
              }
          });
      });

      // 5. Open Reminder Detail Popup Modal
      $(document).on('click', '.open-reminder-modal', function() {
          const id = $(this).data('id');
          const item = allRemindersCache.find(r => r.id == id);
          if (!item) return;

          activeModalReminderId = item.id;
          $('#notificationDropdown').slideUp(120);

          $('#modalRemTitle').text(item.title);
          $('#modalRemDateDisplay span').text(formatReadableDate(item.reminder_datetime));
          $('#modalRemDesc').text(item.description && item.description.trim() !== '' ? item.description : 'No description provided.');
          $('#modalNewDatetime').val(toDatetimeLocalValue(item.reminder_datetime));

          if (item.status === 'Done') {
              $('#modalStatusBadge').text('Done').attr('class', 'inline-block px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider rounded-full mb-1 bg-emerald-100 text-emerald-700');
              $('#btnMarkDoneReminder').addClass('hidden');
          } else {
              $('#modalStatusBadge').text(item.is_due ? 'Due Now' : 'Pending').attr('class', 'inline-block px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider rounded-full mb-1 bg-rose-100 text-rose-700');
              $('#btnMarkDoneReminder').removeClass('hidden');
          }

          if (item.has_attachment) {
              $('#modalAttachmentName').text(item.attachment_name);
              $('#modalAttachmentLink').attr('href', `${AJAX_URL}?download_attachment=${item.id}`);
              $('#modalAttachmentBox').removeClass('hidden');
          } else {
              $('#modalAttachmentBox').addClass('hidden');
          }

          $('#reminderDetailModal').removeClass('hidden');
      });

      // Close Modal
      $('.closeRemModal').on('click', function() {
          $('#reminderDetailModal').addClass('hidden');
          activeModalReminderId = null;
      });

      // 6. Reschedule (Set New Date & Time)
      $('#btnRescheduleReminder').on('click', function() {
          const newDatetime = $('#modalNewDatetime').val();
          if (!activeModalReminderId || !newDatetime) {
              alert('Please select a valid date and time.');
              return;
          }

          $.post(`${AJAX_URL}?action=reschedule`, {
              action: 'reschedule',
              id: activeModalReminderId,
              reminder_datetime: newDatetime
          }, function(res) {
              if (res.status === 'success') {
                  $('#reminderDetailModal').addClass('hidden');
                  loadReminders();
              } else {
                  alert(res.message || 'Error updating reminder.');
              }
          }, 'json');
      });

      // 7. Mark as Done
      $('#btnMarkDoneReminder').on('click', function() {
          if (!activeModalReminderId) return;

          $.post(`${AJAX_URL}?action=mark_done`, {
              action: 'mark_done',
              id: activeModalReminderId
          }, function(res) {
              if (res.status === 'success') {
                  $('#reminderDetailModal').addClass('hidden');
                  loadReminders();
              } else {
                  alert(res.message || 'Error updating status.');
              }
          }, 'json');
      });

      // 8. Delete Reminder
      $('#btnDeleteReminder').on('click', function() {
          if (!activeModalReminderId) return;
          if (!confirm('Are you sure you want to delete this reminder?')) return;

          $.post(`${AJAX_URL}?action=delete`, {
              action: 'delete',
              id: activeModalReminderId
          }, function(res) {
              if (res.status === 'success') {
                  $('#reminderDetailModal').addClass('hidden');
                  loadReminders();
              } else {
                  alert(res.message || 'Error deleting reminder.');
              }
          }, 'json');
      });

      // Initial Load & Auto-Poll every 30 seconds
      loadReminders();
      setInterval(loadReminders, 30000);
      
      // Sidebar Controls
      $('#mobileSidebarToggle').on('click', function() {
        $('#sidebar').removeClass('-translate-x-full');
        $('#sidebarBackdrop').removeClass('hidden');
      });

      $('#closeSidebarBtn, #sidebarBackdrop').on('click', function() {
        $('#sidebar').addClass('-translate-x-full');
        $('#sidebarBackdrop').addClass('hidden');
      });

      $('#toggleSidebarBtn').on('click', function() {
        $('#sidebar').toggleClass('w-64 w-20');
        $('.sidebar-text').toggleClass('hidden');$('#collapseIcon').toggleClass('fa-angles-left fa-angles-right');
      });

      // Recalculate Invoice Line Amounts & Grand Totals
      function calculateTotals() {
        let subtotal = 0;

        $('.item-row').each(function() {
          const qty = parseFloat($(this).find('.qty-input').val()) || 0;
          const rate = parseFloat($(this).find('.rate-input').val()) || 0;
          const amount = qty * rate;

          $(this).find('.line-amount').text(amount.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
          subtotal += amount;
        });

        const tax = parseFloat($('#taxInput').val()) || 0;
        const discount = parseFloat($('#discountInput').val()) || 0;
        const grandTotal = Math.max(0, subtotal + tax - discount);

        $('#subtotalDisplay').text(subtotal.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
        $('#subtotalInput').val(subtotal.toFixed(2));

        $('#grandTotalDisplay').text(grandTotal.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
        $('#grandTotalInput').val(grandTotal.toFixed(2));
      }

      // Add New Row
      $('#addRowBtn').on('click', function() {
        const newRow = `
          <tr class="item-row">
            <td class="p-2">
              <input type="text" name="item_description[]" placeholder="Description of service..." required class="w-full text-xs border border-slate-300 rounded p-1.5">
            </td>
            <td class="p-2">
              <input type="number" name="item_qty[]" value="1" min="1" class="qty-input w-full text-xs text-center border border-slate-300 rounded p-1.5">
            </td>
            <td class="p-2">
              <input type="number" step="0.01" name="item_rate[]" value="0.00" min="0" class="rate-input w-full text-xs text-right border border-slate-300 rounded p-1.5">
            </td>
            <td class="p-2 text-right font-bold text-slate-800">
              <span class="line-amount">0.00</span>
            </td>
            <td class="p-2 text-center no-print">
              <button type="button" class="remove-row-btn text-slate-400 hover:text-rose-600 transition"><i class="fa-solid fa-trash"></i></button>
            </td>
          </tr>`;
        $('#invoiceItemsBody').append(newRow);
      });

      // Remove Row
      $(document).on('click', '.remove-row-btn', function() {
        if ($('.item-row').length > 1) {$(this).closest('tr').remove();
          calculateTotals();
        }
      });

      // Recalculate on input change
      $(document).on('input', '.qty-input, .rate-input, #taxInput, #discountInput', calculateTotals);
    });
  </script>
</body>
</html>