<?php
/**
 * Fee Collection / Payments — Fees Management System
 */
require_once 'config/auth.php';
require_once 'config/db.php';

$page_title = 'Fee Collection';

// Handle AJAX
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    $action = $_POST['action'] ?? '';

    // Get fee structure for a student
    if ($action === 'get_fees') {
        $student_id = intval($_POST['student_id'] ?? 0);

        $result = $conn->query("
            SELECT fs.id, fs.fee_type, fs.amount, fs.year, d.code as dept_code,
                   COALESCE((SELECT SUM(p.amount_paid) FROM payments p WHERE p.student_id = $student_id AND p.fee_structure_id = fs.id AND p.status = 'paid'), 0) as paid
            FROM students s
            JOIN fee_structure fs ON fs.department_id = s.department_id AND fs.year = s.year AND fs.status = 'active'
            JOIN departments d ON s.department_id = d.id
            WHERE s.id = $student_id
            ORDER BY fs.fee_type
        ");

        $fees = [];
        while ($row = $result->fetch_assoc()) {
            $row['balance'] = $row['amount'] - $row['paid'];
            $fees[] = $row;
        }

        echo json_encode(['success' => true, 'fees' => $fees]);
        exit;
    }

    // Record payment
    if ($action === 'pay') {
        $student_id = intval($_POST['student_id'] ?? 0);
        $fee_structure_id = intval($_POST['fee_structure_id'] ?? 0);
        $amount_paid = floatval($_POST['amount_paid'] ?? 0);
        $payment_date = $_POST['payment_date'] ?? date('Y-m-d');
        $payment_mode = $_POST['payment_mode'] ?? 'Cash';
        $remarks = trim($_POST['remarks'] ?? '');

        if ($student_id <= 0 || $fee_structure_id <= 0 || $amount_paid <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid payment details.']);
            exit;
        }

        // Validate amount doesn't exceed balance
        $bal_check = $conn->query("
            SELECT fs.amount - COALESCE((SELECT SUM(p.amount_paid) FROM payments p WHERE p.student_id = $student_id AND p.fee_structure_id = $fee_structure_id AND p.status='paid'), 0) as balance
            FROM fee_structure fs WHERE fs.id = $fee_structure_id
        ");
        $balance = $bal_check->fetch_assoc()['balance'];

        if ($amount_paid > $balance) {
            echo json_encode(['success' => false, 'message' => 'Amount exceeds outstanding balance of ₹' . number_format($balance, 2)]);
            exit;
        }

        // Generate unique receipt number
        $receipt_no = 'RCP-' . date('Y') . '-' . str_pad(rand(1, 99999), 5, '0', STR_PAD_LEFT);

        // Check uniqueness
        $chk = $conn->query("SELECT id FROM payments WHERE receipt_no = '$receipt_no'");
        while ($chk->num_rows > 0) {
            $receipt_no = 'RCP-' . date('Y') . '-' . str_pad(rand(1, 99999), 5, '0', STR_PAD_LEFT);
            $chk = $conn->query("SELECT id FROM payments WHERE receipt_no = '$receipt_no'");
        }

        $pay_status = ($amount_paid >= $balance) ? 'paid' : 'partial';

        $stmt = $conn->prepare("INSERT INTO payments (student_id, fee_structure_id, amount_paid, payment_date, payment_mode, receipt_no, remarks, status) VALUES (?,?,?,?,?,?,?,?)");
        $stmt->bind_param("iidsssss", $student_id, $fee_structure_id, $amount_paid, $payment_date, $payment_mode, $receipt_no, $remarks, $pay_status);

        if ($stmt->execute()) {
            echo json_encode([
                'success' => true,
                'message' => 'Payment recorded successfully!',
                'receipt_no' => $receipt_no,
                'payment_id' => $stmt->insert_id
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error: ' . $conn->error]);
        }
        $stmt->close();
        exit;
    }

    // Delete payment
    if ($action === 'delete') {
        $id = intval($_POST['id'] ?? 0);
        $stmt = $conn->prepare("DELETE FROM payments WHERE id=?");
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Payment deleted.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error: ' . $conn->error]);
        }
        $stmt->close();
        exit;
    }

    echo json_encode(['success' => false, 'message' => 'Invalid action.']);
    exit;
}

// Fetch students for dropdown
$students_list = $conn->query("
    SELECT s.id, s.roll_no, s.first_name, s.last_name, d.code as dept_code, s.year
    FROM students s
    JOIN departments d ON s.department_id = d.id
    WHERE s.status = 'active'
    ORDER BY s.roll_no
");

// Fetch payment history
$payments = $conn->query("
    SELECT p.*, s.first_name, s.last_name, s.roll_no, d.code as dept_code, fs.fee_type, fs.amount as fee_amount
    FROM payments p
    JOIN students s ON p.student_id = s.id
    JOIN fee_structure fs ON p.fee_structure_id = fs.id
    JOIN departments d ON s.department_id = d.id
    ORDER BY p.created_at DESC
    LIMIT 50
");

require_once 'includes/header.php';
?>

<!-- Payment Form -->
<div class="grid-2" style="margin-bottom:30px;">
    <div class="card">
        <div class="card-header">
            <h3><i class="fas fa-credit-card" style="margin-right:8px; color:var(--accent-primary);"></i> Record Payment</h3>
        </div>
        <div class="card-body">
            <form id="paymentForm" onsubmit="recordPayment(event)">
                <div class="form-group">
                    <label>Select Student <span class="required">*</span></label>
                    <select class="form-control" id="pay_student" name="student_id" required onchange="loadStudentFees()">
                        <option value="">— Choose Student —</option>
                        <?php while ($s = $students_list->fetch_assoc()): ?>
                            <option value="<?php echo $s['id']; ?>">
                                <?php echo $s['roll_no'] . ' — ' . $s['first_name'] . ' ' . $s['last_name'] . ' (' . $s['dept_code'] . ' ' . $s['year'] . ')'; ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Fee Type <span class="required">*</span></label>
                    <select class="form-control" id="pay_fee" name="fee_structure_id" required>
                        <option value="">— Select student first —</option>
                    </select>
                </div>

                <div id="balanceInfo" style="display:none; margin-bottom:15px;">
                    <div style="background:var(--info-bg); padding:10px 15px; border-radius:var(--radius-sm); font-size:13px; color:var(--info);">
                        <i class="fas fa-info-circle"></i>
                        Outstanding Balance: <strong id="balanceAmount">₹0</strong>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Amount (₹) <span class="required">*</span></label>
                        <input type="number" class="form-control" id="pay_amount" name="amount_paid" required min="1" step="0.01" placeholder="Enter amount">
                    </div>
                    <div class="form-group">
                        <label>Payment Mode <span class="required">*</span></label>
                        <select class="form-control" id="pay_mode" name="payment_mode" required>
                            <option value="Cash">Cash</option>
                            <option value="Online">Online</option>
                            <option value="Cheque">Cheque</option>
                            <option value="DD">DD</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label>Payment Date <span class="required">*</span></label>
                    <input type="date" class="form-control" id="pay_date" name="payment_date" required value="<?php echo date('Y-m-d'); ?>">
                </div>

                <div class="form-group">
                    <label>Remarks</label>
                    <textarea class="form-control" id="pay_remarks" name="remarks" placeholder="Optional notes"></textarea>
                </div>

                <button type="submit" class="btn btn-success btn-block">
                    <i class="fas fa-check-circle"></i> Record Payment
                </button>
            </form>
        </div>
    </div>

    <!-- Receipt Preview -->
    <div class="card" id="receiptCard" style="display:none;">
        <div class="card-header">
            <h3><i class="fas fa-receipt" style="margin-right:8px; color:var(--success);"></i> Payment Receipt</h3>
            <button class="btn btn-outline btn-sm" onclick="printReceipt()">
                <i class="fas fa-print"></i> Print
            </button>
        </div>
        <div class="card-body">
            <div class="receipt-preview" id="receiptPreview">
                <h2>Fees Management System</h2>
                <div class="receipt-sub">Academic Year 2024-25 — Payment Receipt</div>

                <div class="receipt-row"><span class="label">Receipt No:</span> <strong id="rcp_no"></strong></div>
                <div class="receipt-row"><span class="label">Student:</span> <span id="rcp_student"></span></div>
                <div class="receipt-row"><span class="label">Department:</span> <span id="rcp_dept"></span></div>
                <div class="receipt-row"><span class="label">Fee Type:</span> <span id="rcp_fee_type"></span></div>
                <div class="receipt-row"><span class="label">Payment Mode:</span> <span id="rcp_mode"></span></div>
                <div class="receipt-row"><span class="label">Date:</span> <span id="rcp_date"></span></div>

                <div class="receipt-row receipt-total">
                    <span>Amount Paid:</span>
                    <span id="rcp_amount"></span>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Payment History -->
<div class="card">
    <div class="card-header">
        <h3><i class="fas fa-history" style="margin-right:8px; color:var(--warning);"></i> Payment History</h3>
    </div>
    <div class="card-body" style="padding:0;">
        <div class="table-wrapper">
            <table id="paymentTable">
                <thead>
                    <tr>
                        <th>Receipt</th>
                        <th>Student</th>
                        <th>Dept</th>
                        <th>Fee Type</th>
                        <th>Fee Amount</th>
                        <th>Paid</th>
                        <th>Mode</th>
                        <th>Date</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($pay = $payments->fetch_assoc()): ?>
                    <tr class="fade-in-row" id="pay-row-<?php echo $pay['id']; ?>">
                        <td><strong><?php echo htmlspecialchars($pay['receipt_no']); ?></strong></td>
                        <td>
                            <?php echo htmlspecialchars($pay['first_name'] . ' ' . $pay['last_name']); ?>
                            <br><small style="color:var(--text-muted);"><?php echo htmlspecialchars($pay['roll_no']); ?></small>
                        </td>
                        <td><span class="badge badge-purple"><?php echo htmlspecialchars($pay['dept_code']); ?></span></td>
                        <td><?php echo htmlspecialchars($pay['fee_type']); ?></td>
                        <td>₹<?php echo number_format($pay['fee_amount'], 2); ?></td>
                        <td><strong>₹<?php echo number_format($pay['amount_paid'], 2); ?></strong></td>
                        <td><?php echo $pay['payment_mode']; ?></td>
                        <td><?php echo date('d M Y', strtotime($pay['payment_date'])); ?></td>
                        <td>
                            <span class="badge <?php echo $pay['status'] === 'paid' ? 'badge-success' : 'badge-warning'; ?>">
                                <?php echo ucfirst($pay['status']); ?>
                            </span>
                        </td>
                        <td>
                            <div class="action-btns">
                                <button class="action-btn delete" title="Delete" onclick="deletePayment(<?php echo $pay['id']; ?>)">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
let currentFees = [];

function loadStudentFees() {
    const studentId = document.getElementById('pay_student').value;
    const feeSelect = document.getElementById('pay_fee');
    feeSelect.innerHTML = '<option value="">Loading...</option>';
    document.getElementById('balanceInfo').style.display = 'none';

    if (!studentId) {
        feeSelect.innerHTML = '<option value="">— Select student first —</option>';
        return;
    }

    const fd = new FormData();
    fd.append('action', 'get_fees');
    fd.append('student_id', studentId);

    fetch('payments.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                currentFees = data.fees;
                feeSelect.innerHTML = '<option value="">— Select Fee Type —</option>';
                data.fees.forEach(f => {
                    if (f.balance > 0) {
                        const opt = document.createElement('option');
                        opt.value = f.id;
                        opt.textContent = f.fee_type + ' — Total: ₹' + parseFloat(f.amount).toLocaleString() + ' | Bal: ₹' + parseFloat(f.balance).toLocaleString();
                        feeSelect.appendChild(opt);
                    }
                });

                if (feeSelect.options.length === 1) {
                    feeSelect.innerHTML = '<option value="">All fees are paid ✓</option>';
                }
            }
        })
        .catch(() => {
            feeSelect.innerHTML = '<option value="">Error loading fees</option>';
        });

    feeSelect.onchange = function() {
        const feeId = parseInt(this.value);
        const fee = currentFees.find(f => f.id == feeId);
        if (fee) {
            document.getElementById('balanceAmount').textContent = '₹' + parseFloat(fee.balance).toLocaleString();
            document.getElementById('pay_amount').max = fee.balance;
            document.getElementById('pay_amount').value = fee.balance;
            document.getElementById('balanceInfo').style.display = 'block';
        } else {
            document.getElementById('balanceInfo').style.display = 'none';
        }
    };
}

function recordPayment(e) {
    e.preventDefault();
    const form = document.getElementById('paymentForm');
    const formData = new FormData(form);
    formData.append('action', 'pay');

    fetch('payments.php', { method: 'POST', body: formData })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                showToast(data.message, 'success');

                // Show receipt
                const studentSel = document.getElementById('pay_student');
                const feeSel = document.getElementById('pay_fee');

                document.getElementById('rcp_no').textContent = data.receipt_no;
                document.getElementById('rcp_student').textContent = studentSel.options[studentSel.selectedIndex].text;
                document.getElementById('rcp_fee_type').textContent = feeSel.options[feeSel.selectedIndex].text.split('—')[0].trim();
                document.getElementById('rcp_mode').textContent = document.getElementById('pay_mode').value;
                document.getElementById('rcp_date').textContent = document.getElementById('pay_date').value;
                document.getElementById('rcp_amount').textContent = '₹' + parseFloat(document.getElementById('pay_amount').value).toLocaleString();
                document.getElementById('rcp_dept').textContent = studentSel.options[studentSel.selectedIndex].text.match(/\(([^)]+)\)/)?.[1] || '';

                document.getElementById('receiptCard').style.display = 'block';
                document.getElementById('receiptCard').scrollIntoView({ behavior: 'smooth' });

                // Refresh after delay
                setTimeout(() => location.reload(), 3000);
            } else {
                showToast(data.message, 'error');
            }
        })
        .catch(() => showToast('Network error.', 'error'));
}

function deletePayment(id) {
    if (!confirm('Delete this payment record?')) return;
    const fd = new FormData();
    fd.append('action', 'delete');
    fd.append('id', id);

    fetch('payments.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                showToast(data.message, 'success');
                document.getElementById('pay-row-' + id).remove();
            } else {
                showToast(data.message, 'error');
            }
        });
}

function printReceipt() {
    const receipt = document.getElementById('receiptPreview').innerHTML;
    const win = window.open('', '', 'width=500,height=600');
    win.document.write('<html><head><title>Payment Receipt</title>');
    win.document.write('<style>body{font-family:Inter,sans-serif;padding:30px;color:#111}.receipt-row{display:flex;justify-content:space-between;padding:6px 0;font-size:13px}.receipt-total{border-top:2px solid #111;margin-top:10px;padding-top:10px;font-size:16px;font-weight:700}h2{text-align:center}.receipt-sub{text-align:center;font-size:12px;color:#666;margin-bottom:20px;padding-bottom:15px;border-bottom:2px dashed #ddd}.label{color:#666}</style>');
    win.document.write('</head><body>' + receipt + '</body></html>');
    win.document.close();
    win.print();
}
</script>

<?php
require_once 'includes/footer.php';
$conn->close();
?>
