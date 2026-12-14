<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Fleet & Drivers - Unassigned Tours</title>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #f4f6f9; font-size: 13px; color: #1e293b; }
        .header-bar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        h2 { color: #1e3a8a; margin: 0; }
        .nav-link { text-decoration: none; background: #1e3a8a; color: #fff; padding: 8px 14px; border-radius: 6px; font-weight: 600; font-size: 12px; }
        
        /* Table Styles */
        .table-container { overflow-x: auto; background: #fff; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.08); }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px 14px; border-bottom: 1px solid #e2e8f0; text-align: left; }
        th { background-color: #1e3a8a; color: #fff; font-weight: 600; text-transform: uppercase; font-size: 11px; letter-spacing: 0.5px; }
        tr:hover { background-color: #f8fafc; }
        
        .badge-warning { background: #fef3c7; color: #92400e; padding: 3px 8px; border-radius: 10px; font-size: 11px; font-weight: 600; margin-left: 8px; }
        .date-range { font-weight: 600; color: #0f172a; }
        .days-pill { background: #e0e7ff; color: #3730a3; padding: 2px 8px; border-radius: 10px; font-size: 11px; font-weight: bold; margin-left: 6px; }

        /* Edit Icon Button */
        .btn-icon-edit {
            background: #f59e0b;
            color: #fff;
            border: none;
            padding: 6px 10px;
            border-radius: 6px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-weight: 600;
            font-size: 12px;
            transition: background 0.2s;
        }
        .btn-icon-edit:hover { background: #d97706; }

        /* Modal Styles */
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(15, 23, 42, 0.6); z-index: 1000; }
        .modal-content { background: #fff; width: 90%; max-width: 500px; margin: 5% auto; padding: 24px; border-radius: 10px; box-shadow: 0 10px 25px rgba(0,0,0,0.2); }
        .modal-header { display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #e2e8f0; padding-bottom: 12px; margin-bottom: 16px; }
        .modal-header h3 { margin: 0; font-size: 16px; color: #0f172a; }
        .close-btn { font-size: 22px; cursor: pointer; color: #64748b; }
        
        .form-group { display: flex; flex-direction: column; margin-bottom: 14px; }
        .form-group label { font-weight: 600; font-size: 12px; color: #475569; margin-bottom: 5px; }
        .form-group input, .form-group select { padding: 9px 10px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 13px; }
        .form-group input:focus, .form-group select:focus { border-color: #2563eb; outline: none; }
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }

        .modal-footer { display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px; border-top: 1px solid #e2e8f0; padding-top: 14px; }
        .btn-save { background: #16a34a; color: #fff; border: none; padding: 9px 18px; border-radius: 6px; font-weight: bold; cursor: pointer; }
        .btn-cancel { background: #64748b; color: #fff; border: none; padding: 9px 18px; border-radius: 6px; cursor: pointer; }
    </style>
</head>
<body>

    <div class="header-bar">
        <div>
            <h2>Fleet & Drivers <span id="unassignedCount" class="badge-warning">0 Pending</span></h2>
            <p style="margin: 4px 0 0; color: #64748b; font-size: 12px;">Showing tours awaiting driver assignment (Empty, Pending, or Hasantha)</p>
        </div>
        <a href="index.php" class="nav-link">&larr; Back to All Bookings</a>
    </div>

    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>Order Number</th>
                    <th>Tour Date Range</th>
                    <th>Vehicle Type</th>
                    <th style="width: 120px; text-align: center;">Actions</th>
                </tr>
            </thead>
            <tbody id="fleetTableBody">
                <tr><td colspan="4" style="text-align:center; padding: 20px;">Loading unassigned tours...</td></tr>
            </tbody>
        </table>
    </div>

    <!-- Assign Driver Modal -->
    <div id="assignModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 id="assignModalTitle">Assign Driver & Vehicle</h3>
                <span class="close-btn" id="closeAssignModal">&times;</span>
            </div>
            
            <form id="assignDriverForm">
                <input type="hidden" id="assign_booking_id" name="id">
                
                <div class="form-group">
                    <label>Order Number & Guest</label>
                    <input type="text" id="display_order_guest" readonly style="background: #f1f5f9; font-weight: bold; color: #334155;">
                </div>

                <div class="form-group">
                    <label>Vehicle Type</label>
                    <select id="assign_vehicle_model" name="vehicle_model">
                        <option value="">-- Select Vehicle --</option>
                        <option value="KDH Van">KDH Van</option>
                        <option value="Sedan">Sedan</option>
                        <option value="Mini Coach">Mini Coach</option>
                        <option value="SUV">SUV</option>
                    </select>
                </div>

                <div class="grid-2">
                    <div class="form-group">
                        <label>Driver Name *</label>
                        <input type="text" id="assign_driver_name" name="driver_name" placeholder="Enter driver name" required>
                    </div>
                    <div class="form-group">
                        <label>Driver Mobile *</label>
                        <input type="text" id="assign_driver_mobile" name="driver_mobile" placeholder="07X XXX XXXX" required>
                    </div>
                </div>

                <div class="grid-2">
                    <div class="form-group">
                        <label>Driver Charges</label>
                        <input type="number" step="0.01" id="assign_driver_charges" name="driver_charges" value="0.00">
                    </div>
                    <div class="form-group">
                        <label>Advance to Driver</label>
                        <input type="number" step="0.01" id="assign_expense_advance" name="expense_advance" value="0.00">
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn-cancel" id="cancelAssignBtn">Cancel</button>
                    <button type="submit" class="btn-save">Assign Driver</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        $(document).ready(function() {
            loadUnassignedTours();

            function loadUnassignedTours() {
                $.getJSON('ajax_handler.php?action=fetch_unassigned_tours', function(data) {
                    $('#unassignedCount').text(`${data.length} Unassigned`);
                    let rows = '';

                    if (data.length === 0) {
                        rows = `<tr><td colspan="4" style="text-align:center; padding: 25px; color: #16a34a; font-weight: bold;">All tours have drivers assigned!</td></tr>`;
                    } else {
                        $.each(data, function(i, row) {
                            // Format Date Range cleanly
                            let start = row.tour_start_date || 'TBD';
                            let end = row.tour_end_date || '';
                            let dateDisplay = end && end !== start ? `${start} &rarr; ${end}` : start;
                            let daysBadge = row.tour_days > 0 ? `<span class="days-pill">${row.tour_days} Days</span>` : '';

                            // Show current placeholder tag if 'Pending' or 'Hasantha'
                            let currentStatusTag = row.driver_name ? `<span class="badge-warning">${row.driver_name}</span>` : '';
                            
                            let rowJson = JSON.stringify(row).replace(/'/g, "&apos;");

                            rows += `<tr>
                                <td><strong>${row.order_number || '#' + row.id}</strong> ${currentStatusTag}<br><small style="color:#64748b;">Guest: ${row.guest_name}</small></td>
                                <td><span class="date-range">${dateDisplay}</span> ${daysBadge}</td>
                                <td>${row.vehicle_model || '<span style="color:#94a3b8;">Not Specified</span>'}</td>
                                <td style="text-align: center;">
                                    <button class="btn-icon-edit open-assign-btn" data-booking='${rowJson}' title="Assign Driver">
                                        <!-- Edit Pencil SVG Icon -->
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                                            <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                                        </svg>
                                        Edit
                                    </button>
                                </td>
                            </tr>`;
                        });
                    }
                    $('#fleetTableBody').html(rows);
                });
            }

            // Open Popup Modal & Populate Data
            $(document).on('click', '.open-assign-btn', function() {
                let booking = $(this).data('booking');

                $('#assign_booking_id').val(booking.id);
                $('#display_order_guest').val(`${booking.order_number || '#' + booking.id} - ${booking.guest_name}`);
                
                // Handle Vehicle Dropdown (append dynamically if custom value exists)
                let $vehSelect = $('#assign_vehicle_model');
                if (booking.vehicle_model && $vehSelect.find(`option[value="${booking.vehicle_model}"]`).length === 0) {
                    $vehSelect.append(new Option(booking.vehicle_model, booking.vehicle_model));
                }
                $vehSelect.val(booking.vehicle_model || '');

                // Clear placeholder names ('Pending' / 'Hasantha') so admin can type real driver cleanly
                let currentDriver = (booking.driver_name || '').trim();
                if (currentDriver.toLowerCase() === 'pending' || currentDriver === 'Hasantha') {
                    $('#assign_driver_name').val('');
                } else {
                    $('#assign_driver_name').val(currentDriver);
                }

                $('#assign_driver_mobile').val(booking.driver_mobile || '');
                $('#assign_driver_charges').val(booking.driver_charges || '0.00');
                $('#assign_expense_advance').val(booking.expense_advance || '0.00');

                $('#assignModal').show();
            });

            // Save Driver Assignment via AJAX
            $('#assignDriverForm').on('submit', function(e) {
                e.preventDefault();
                $.post('ajax_handler.php?action=assign_driver', $(this).serialize(), function(res) {
                    if (res.status === 'success') {
                        $('#assignModal').hide();
                        loadUnassignedTours(); // Refreshes table; newly assigned tour automatically drops off list
                    } else {
                        alert('Error: ' + res.message);
                    }
                }, 'json');
            });

            // Close Modal Handlers
            $('#closeAssignModal, #cancelAssignBtn').click(function() {
                $('#assignModal').hide();
            });
        });
    </script>
</body>
</html>