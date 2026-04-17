<?php
/**
 * Reports — Fees Management System
 */
require_once 'config/auth.php';
require_once 'config/db.php';

$page_title = 'Reports';

// Fetch departments
$departments = $conn->query("SELECT id, code, name FROM departments WHERE status='active' ORDER BY code");

// Filter params
$filter_dept = isset($_GET['dept']) ? intval($_GET['dept']) : 0;
$filter_year = isset($_GET['year']) ? $_GET['year'] : '';
$filter_from = isset($_GET['from']) ? $_GET['from'] : '';
$filter_to = isset($_GET['to']) ? $_GET['to'] : '';
$report_type = isset($_GET['type']) ? $_GET['type'] : 'department';

// Build department summary
$dept_summary = $conn->query("
    SELECT d.id, d.code, d.name,
        COUNT(DISTINCT s.id) as total_students,
        COALESCE(SUM(DISTINCT_FEE.total_fee), 0) as total_fee,
        COALESCE(SUM(DISTINCT_PAY.total_paid), 0) as total_paid
    FROM departments d
    LEFT JOIN students s ON s.department_id = d.id AND s.status='active'
    LEFT JOIN (
        SELECT s2.id as student_id, SUM(fs.amount) as total_fee
        FROM students s2
        JOIN fee_structure fs ON fs.department_id = s2.department_id AND fs.year = s2.year AND fs.status='active'
        WHERE s2.status='active'
        GROUP BY s2.id
    ) DISTINCT_FEE ON DISTINCT_FEE.student_id = s.id
    LEFT JOIN (
        SELECT p.student_id, SUM(p.amount_paid) as total_paid
        FROM payments p
        WHERE p.status='paid'
        GROUP BY p.student_id
    ) DISTINCT_PAY ON DISTINCT_PAY.student_id = s.id
    WHERE d.status='active'
    GROUP BY d.id, d.code, d.name
    ORDER BY d.code
");

// Student-wise report with filters
$stu_where = "WHERE s.status='active'";
if ($filter_dept > 0) $stu_where .= " AND s.department_id = $filter_dept";
if (!empty($filter_year)) $stu_where .= " AND s.year = '" . $conn->real_escape_string($filter_year) . "'";

$student_report = $conn->query("
    SELECT s.id, s.roll_no, s.first_name, s.last_name, s.year, d.code as dept_code,
        COALESCE((
            SELECT SUM(fs.amount) FROM fee_structure fs
            WHERE fs.department_id = s.department_id AND fs.year = s.year AND fs.status='active'
        ), 0) as total_fee,
        COALESCE((
            SELECT SUM(p.amount_paid) FROM payments p WHERE p.student_id = s.id AND p.status='paid'
        ), 0) as total_paid
    FROM students s
    JOIN departments d ON s.department_id = d.id
    $stu_where
    ORDER BY d.code, s.year, s.roll_no
");

// Payment report with date filters
$pay_where = "WHERE 1=1";
if (!empty($filter_from)) $pay_where .= " AND p.payment_date >= '" . $conn->real_escape_string($filter_from) . "'";
if (!empty($filter_to)) $pay_where .= " AND p.payment_date <= '" . $conn->real_escape_string($filter_to) . "'";
if ($filter_dept > 0) $pay_where .= " AND s.department_id = $filter_dept";

$payment_report = $conn->query("
    SELECT p.receipt_no, p.amount_paid, p.payment_date, p.payment_mode, p.status,
           s.roll_no, s.first_name, s.last_name, d.code as dept_code, fs.fee_type
    FROM payments p
    JOIN students s ON p.student_id = s.id
    JOIN fee_structure fs ON p.fee_structure_id = fs.id
    JOIN departments d ON s.department_id = d.id
    $pay_where
    ORDER BY p.payment_date DESC
");

require_once 'includes/header.php';
?>

<!-- Report Type Tabs -->
<div style="display:flex; gap:10px; margin-bottom:25px; flex-wrap:wrap;">
    <a href="reports.php?type=department" class="btn <?php echo $report_type === 'department' ? 'btn-primary' : 'btn-outline'; ?>">
        <i class="fas fa-building"></i> Department Summary
    </a>
    <a href="reports.php?type=student" class="btn <?php echo $report_type === 'student' ? 'btn-primary' : 'btn-outline'; ?>">
        <i class="fas fa-user-graduate"></i> Student-wise
    </a>
    <a href="reports.php?type=payment" class="btn <?php echo $report_type === 'payment' ? 'btn-primary' : 'btn-outline'; ?>">
        <i class="fas fa-receipt"></i> Payment History
    </a>
</div>

<?php if ($report_type === 'department'): ?>
<!-- Department Summary Report -->
<div class="card">
    <div class="card-header">
        <h3><i class="fas fa-building" style="margin-right:8px; color:var(--accent-primary);"></i> Department-wise Fee Summary</h3>
        <button class="btn btn-outline btn-sm" onclick="window.print()">
            <i class="fas fa-print"></i> Print
        </button>
    </div>
    <div class="card-body" style="padding:0;">
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Department</th>
                        <th>Students</th>
                        <th>Total Fees</th>
                        <th>Collected</th>
                        <th>Pending</th>
                        <th>Collection %</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $grand_total_fee = 0;
                    $grand_total_paid = 0;
                    while ($d = $dept_summary->fetch_assoc()):
                        $pending = $d['total_fee'] - $d['total_paid'];
                        $percentage = $d['total_fee'] > 0 ? round(($d['total_paid'] / $d['total_fee']) * 100, 1) : 0;
                        $grand_total_fee += $d['total_fee'];
                        $grand_total_paid += $d['total_paid'];
                    ?>
                    <tr>
                        <td>
                            <span class="badge badge-purple"><?php echo $d['code']; ?></span>
                            <span style="margin-left:8px;"><?php echo htmlspecialchars($d['name']); ?></span>
                        </td>
                        <td><strong><?php echo $d['total_students']; ?></strong></td>
                        <td>₹<?php echo number_format($d['total_fee']); ?></td>
                        <td style="color:var(--success);">₹<?php echo number_format($d['total_paid']); ?></td>
                        <td style="color:var(--danger);">₹<?php echo number_format($pending); ?></td>
                        <td>
                            <div style="display:flex; align-items:center; gap:8px;">
                                <div style="flex:1; height:6px; background:rgba(255,255,255,0.1); border-radius:3px; overflow:hidden;">
                                    <div style="height:100%; width:<?php echo $percentage; ?>%; background:var(--accent-gradient); border-radius:3px;"></div>
                                </div>
                                <span style="font-size:12px; font-weight:600; min-width:40px;"><?php echo $percentage; ?>%</span>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
                <tfoot>
                    <tr style="background:rgba(99,102,241,0.1); font-weight:700;">
                        <td>GRAND TOTAL</td>
                        <td>—</td>
                        <td>₹<?php echo number_format($grand_total_fee); ?></td>
                        <td style="color:var(--success);">₹<?php echo number_format($grand_total_paid); ?></td>
                        <td style="color:var(--danger);">₹<?php echo number_format($grand_total_fee - $grand_total_paid); ?></td>
                        <td><?php echo $grand_total_fee > 0 ? round(($grand_total_paid / $grand_total_fee) * 100, 1) : 0; ?>%</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

<?php elseif ($report_type === 'student'): ?>
<!-- Student-wise Report -->
<div class="toolbar">
    <div class="toolbar-left">
        <div class="search-box">
            <span class="search-icon"><i class="fas fa-search"></i></span>
            <input type="text" placeholder="Search students..." onkeyup="filterTable('stuReportTable', this.value)">
        </div>
        <select class="filter-select" onchange="location.href='reports.php?type=student&dept='+this.value+'&year=<?php echo $filter_year; ?>'">
            <option value="">All Departments</option>
            <?php $departments->data_seek(0); while ($dd = $departments->fetch_assoc()): ?>
                <option value="<?php echo $dd['id']; ?>" <?php echo $filter_dept == $dd['id'] ? 'selected' : ''; ?>>
                    <?php echo $dd['code']; ?>
                </option>
            <?php endwhile; ?>
        </select>
        <select class="filter-select" onchange="location.href='reports.php?type=student&dept=<?php echo $filter_dept; ?>&year='+this.value">
            <option value="">All Years</option>
            <option value="FY" <?php echo $filter_year === 'FY' ? 'selected' : ''; ?>>FY</option>
            <option value="SY" <?php echo $filter_year === 'SY' ? 'selected' : ''; ?>>SY</option>
            <option value="TY" <?php echo $filter_year === 'TY' ? 'selected' : ''; ?>>TY</option>
        </select>
    </div>
    <button class="btn btn-outline btn-sm" onclick="window.print()">
        <i class="fas fa-print"></i> Print Report
    </button>
</div>

<div class="card">
    <div class="card-body" style="padding:0;">
        <div class="table-wrapper">
            <table id="stuReportTable">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Roll No</th>
                        <th>Student Name</th>
                        <th>Dept</th>
                        <th>Year</th>
                        <th>Total Fees</th>
                        <th>Paid</th>
                        <th>Pending</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $i = 1; while ($sr = $student_report->fetch_assoc()):
                        $pending = $sr['total_fee'] - $sr['total_paid'];
                        $status_label = $pending <= 0 ? 'Cleared' : ($sr['total_paid'] > 0 ? 'Partial' : 'Unpaid');
                        $badge_class = $pending <= 0 ? 'badge-success' : ($sr['total_paid'] > 0 ? 'badge-warning' : 'badge-danger');
                    ?>
                    <tr>
                        <td><?php echo $i++; ?></td>
                        <td><strong><?php echo htmlspecialchars($sr['roll_no']); ?></strong></td>
                        <td><?php echo htmlspecialchars($sr['first_name'] . ' ' . $sr['last_name']); ?></td>
                        <td><span class="badge badge-purple"><?php echo $sr['dept_code']; ?></span></td>
                        <td><span class="badge badge-info"><?php echo $sr['year']; ?></span></td>
                        <td>₹<?php echo number_format($sr['total_fee']); ?></td>
                        <td style="color:var(--success);">₹<?php echo number_format($sr['total_paid']); ?></td>
                        <td style="color:var(--danger);">₹<?php echo number_format(max(0, $pending)); ?></td>
                        <td><span class="badge <?php echo $badge_class; ?>"><?php echo $status_label; ?></span></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php elseif ($report_type === 'payment'): ?>
<!-- Payment History Report -->
<div class="toolbar">
    <form class="toolbar-left" method="GET" action="reports.php" style="display:flex; align-items:center; gap:12px; flex-wrap:wrap;">
        <input type="hidden" name="type" value="payment">
        <label style="font-size:13px; color:var(--text-secondary);">From:</label>
        <input type="date" class="filter-select" name="from" value="<?php echo htmlspecialchars($filter_from); ?>">
        <label style="font-size:13px; color:var(--text-secondary);">To:</label>
        <input type="date" class="filter-select" name="to" value="<?php echo htmlspecialchars($filter_to); ?>">
        <select class="filter-select" name="dept">
            <option value="">All Departments</option>
            <?php $departments->data_seek(0); while ($dd = $departments->fetch_assoc()): ?>
                <option value="<?php echo $dd['id']; ?>" <?php echo $filter_dept == $dd['id'] ? 'selected' : ''; ?>>
                    <?php echo $dd['code']; ?>
                </option>
            <?php endwhile; ?>
        </select>
        <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-filter"></i> Filter</button>
    </form>
    <button class="btn btn-outline btn-sm" onclick="window.print()">
        <i class="fas fa-print"></i> Print
    </button>
</div>

<div class="card">
    <div class="card-body" style="padding:0;">
        <div class="table-wrapper">
            <table id="payReportTable">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Receipt</th>
                        <th>Student</th>
                        <th>Dept</th>
                        <th>Fee Type</th>
                        <th>Amount</th>
                        <th>Mode</th>
                        <th>Date</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $i = 1;
                    $report_total = 0;
                    while ($pr = $payment_report->fetch_assoc()):
                        $report_total += $pr['amount_paid'];
                    ?>
                    <tr>
                        <td><?php echo $i++; ?></td>
                        <td><strong><?php echo htmlspecialchars($pr['receipt_no']); ?></strong></td>
                        <td>
                            <?php echo htmlspecialchars($pr['first_name'] . ' ' . $pr['last_name']); ?>
                            <br><small style="color:var(--text-muted);"><?php echo $pr['roll_no']; ?></small>
                        </td>
                        <td><span class="badge badge-purple"><?php echo $pr['dept_code']; ?></span></td>
                        <td><?php echo htmlspecialchars($pr['fee_type']); ?></td>
                        <td><strong>₹<?php echo number_format($pr['amount_paid'], 2); ?></strong></td>
                        <td><?php echo $pr['payment_mode']; ?></td>
                        <td><?php echo date('d M Y', strtotime($pr['payment_date'])); ?></td>
                        <td>
                            <span class="badge <?php echo $pr['status'] === 'paid' ? 'badge-success' : 'badge-warning'; ?>">
                                <?php echo ucfirst($pr['status']); ?>
                            </span>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
                <tfoot>
                    <tr style="background:rgba(99,102,241,0.1); font-weight:700;">
                        <td colspan="5">TOTAL</td>
                        <td>₹<?php echo number_format($report_total, 2); ?></td>
                        <td colspan="3"></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

<?php endif; ?>

<?php
require_once 'includes/footer.php';
$conn->close();
?>
