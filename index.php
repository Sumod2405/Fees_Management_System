<?php
/**
 * Dashboard — Fees Management System
 */
require_once 'config/auth.php';
require_once 'config/db.php';

$page_title = 'Dashboard';

// Fetch stats
$total_students = $conn->query("SELECT COUNT(*) as c FROM students WHERE status='active'")->fetch_assoc()['c'];
$total_departments = $conn->query("SELECT COUNT(*) as c FROM departments WHERE status='active'")->fetch_assoc()['c'];

$total_collected = $conn->query("SELECT COALESCE(SUM(amount_paid),0) as c FROM payments WHERE status='paid'")->fetch_assoc()['c'];

// Total fees expected (for active students × their fee structure)
$total_expected_result = $conn->query("
    SELECT COALESCE(SUM(fs.amount), 0) as total
    FROM students s
    JOIN fee_structure fs ON fs.department_id = s.department_id AND fs.year = s.year AND fs.status = 'active'
    WHERE s.status = 'active'
");
$total_expected = $total_expected_result->fetch_assoc()['total'];
$pending_fees = $total_expected - $total_collected;
if ($pending_fees < 0) $pending_fees = 0;

// Recent payments
$recent_payments = $conn->query("
    SELECT p.*, s.first_name, s.last_name, s.roll_no, d.code as dept_code, fs.fee_type
    FROM payments p
    JOIN students s ON p.student_id = s.id
    JOIN fee_structure fs ON p.fee_structure_id = fs.id
    JOIN departments d ON s.department_id = d.id
    ORDER BY p.created_at DESC
    LIMIT 10
");

// Department-wise collection
$dept_collection = $conn->query("
    SELECT d.code, COALESCE(SUM(p.amount_paid), 0) as collected
    FROM departments d
    LEFT JOIN students s ON s.department_id = d.id
    LEFT JOIN payments p ON p.student_id = s.id AND p.status = 'paid'
    WHERE d.status = 'active'
    GROUP BY d.id, d.code
    ORDER BY d.id
");

$dept_labels = [];
$dept_data = [];
while ($row = $dept_collection->fetch_assoc()) {
    $dept_labels[] = $row['code'];
    $dept_data[] = floatval($row['collected']);
}

// Year-wise student count
$year_dist = $conn->query("
    SELECT year, COUNT(*) as cnt FROM students WHERE status='active' GROUP BY year ORDER BY FIELD(year,'FY','SY','TY')
");
$year_labels = [];
$year_data = [];
while ($row = $year_dist->fetch_assoc()) {
    $year_labels[] = $row['year'];
    $year_data[] = intval($row['cnt']);
}

require_once 'includes/header.php';
?>

<!-- Stats Grid -->
<div class="stats-grid">
    <div class="stat-card card-purple">
        <div class="card-top">
            <div>
                <div class="card-label">Total Students</div>
            </div>
            <div class="card-icon"><i class="fas fa-user-graduate"></i></div>
        </div>
        <div class="card-value"><?php echo number_format($total_students); ?></div>
        <div class="card-sub">Active enrollments</div>
    </div>

    <div class="stat-card card-blue">
        <div class="card-top">
            <div>
                <div class="card-label">Departments</div>
            </div>
            <div class="card-icon"><i class="fas fa-building"></i></div>
        </div>
        <div class="card-value"><?php echo $total_departments; ?></div>
        <div class="card-sub">BBA, BCA, BA, BCOM, BSC</div>
    </div>

    <div class="stat-card card-green">
        <div class="card-top">
            <div>
                <div class="card-label">Fees Collected</div>
            </div>
            <div class="card-icon"><i class="fas fa-rupee-sign"></i></div>
        </div>
        <div class="card-value">₹<?php echo number_format($total_collected); ?></div>
        <div class="card-sub">Total received payments</div>
    </div>

    <div class="stat-card card-orange">
        <div class="card-top">
            <div>
                <div class="card-label">Pending Fees</div>
            </div>
            <div class="card-icon"><i class="fas fa-exclamation-triangle"></i></div>
        </div>
        <div class="card-value">₹<?php echo number_format($pending_fees); ?></div>
        <div class="card-sub">Outstanding balance</div>
    </div>
</div>

<!-- Charts Row -->
<div class="grid-2" style="margin-bottom: 30px;">
    <div class="card">
        <div class="card-header">
            <h3><i class="fas fa-chart-bar" style="margin-right:8px; color:var(--accent-primary);"></i> Department-wise Collection</h3>
        </div>
        <div class="card-body">
            <div class="chart-container">
                <canvas id="deptChart"></canvas>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h3><i class="fas fa-chart-doughnut" style="margin-right:8px; color:var(--accent-secondary);"></i> Year-wise Students</h3>
        </div>
        <div class="card-body">
            <div class="chart-container">
                <canvas id="yearChart"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Recent Payments -->
<div class="card">
    <div class="card-header">
        <h3><i class="fas fa-clock" style="margin-right:8px; color:var(--success);"></i> Recent Payments</h3>
        <a href="payments.php" class="btn btn-outline btn-sm">View All</a>
    </div>
    <div class="card-body" style="padding: 0;">
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Receipt</th>
                        <th>Student</th>
                        <th>Department</th>
                        <th>Fee Type</th>
                        <th>Amount</th>
                        <th>Mode</th>
                        <th>Date</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($recent_payments->num_rows > 0): ?>
                        <?php while ($pay = $recent_payments->fetch_assoc()): ?>
                        <tr class="fade-in-row">
                            <td><strong><?php echo htmlspecialchars($pay['receipt_no']); ?></strong></td>
                            <td>
                                <?php echo htmlspecialchars($pay['first_name'] . ' ' . $pay['last_name']); ?>
                                <br><small style="color:var(--text-muted);"><?php echo htmlspecialchars($pay['roll_no']); ?></small>
                            </td>
                            <td><span class="badge badge-purple"><?php echo htmlspecialchars($pay['dept_code']); ?></span></td>
                            <td><?php echo htmlspecialchars($pay['fee_type']); ?></td>
                            <td><strong>₹<?php echo number_format($pay['amount_paid']); ?></strong></td>
                            <td><?php echo htmlspecialchars($pay['payment_mode']); ?></td>
                            <td><?php echo date('d M Y', strtotime($pay['payment_date'])); ?></td>
                            <td><span class="badge badge-success"><?php echo ucfirst($pay['status']); ?></span></td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="8">
                            <div class="empty-state">
                                <div class="empty-icon">💳</div>
                                <h4>No payments recorded yet</h4>
                                <p>Start collecting fees from the Fee Collection page.</p>
                            </div>
                        </td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
// Chart data from PHP
const deptLabels = <?php echo json_encode($dept_labels); ?>;
const deptData = <?php echo json_encode($dept_data); ?>;
const yearLabels = <?php echo json_encode($year_labels); ?>;
const yearData = <?php echo json_encode($year_data); ?>;
</script>

<?php
require_once 'includes/footer.php';
$conn->close();
?>
