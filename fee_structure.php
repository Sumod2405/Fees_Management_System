<?php
/**
 * Fee Structure Management — Fees Management System
 */
require_once 'config/auth.php';
require_once 'config/db.php';

$page_title = 'Fee Structure';

// Handle CRUD
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $department_id = intval($_POST['department_id'] ?? 0);
        $year = $_POST['year'] ?? 'FY';
        $fee_type = trim($_POST['fee_type'] ?? '');
        $amount = floatval($_POST['amount'] ?? 0);
        $academic_year = trim($_POST['academic_year'] ?? '2024-2025');
        $due_date = $_POST['due_date'] ?? null;
        $description = trim($_POST['description'] ?? '');

        if (empty($fee_type) || $amount <= 0 || $department_id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Department, fee type and valid amount are required.']);
            exit;
        }

        $stmt = $conn->prepare("INSERT INTO fee_structure (department_id, year, fee_type, amount, academic_year, due_date, description) VALUES (?,?,?,?,?,?,?)");
        $stmt->bind_param("issdsss", $department_id, $year, $fee_type, $amount, $academic_year, $due_date, $description);

        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Fee structure added successfully.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error: ' . $conn->error]);
        }
        $stmt->close();
        exit;
    }

    if ($action === 'edit') {
        $id = intval($_POST['id'] ?? 0);
        $department_id = intval($_POST['department_id'] ?? 0);
        $year = $_POST['year'] ?? 'FY';
        $fee_type = trim($_POST['fee_type'] ?? '');
        $amount = floatval($_POST['amount'] ?? 0);
        $academic_year = trim($_POST['academic_year'] ?? '2024-2025');
        $due_date = $_POST['due_date'] ?? null;
        $description = trim($_POST['description'] ?? '');
        $status = $_POST['status'] ?? 'active';

        $stmt = $conn->prepare("UPDATE fee_structure SET department_id=?, year=?, fee_type=?, amount=?, academic_year=?, due_date=?, description=?, status=? WHERE id=?");
        $stmt->bind_param("issdssssi", $department_id, $year, $fee_type, $amount, $academic_year, $due_date, $description, $status, $id);

        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Fee structure updated successfully.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error: ' . $conn->error]);
        }
        $stmt->close();
        exit;
    }

    if ($action === 'delete') {
        $id = intval($_POST['id'] ?? 0);

        $check = $conn->query("SELECT COUNT(*) as c FROM payments WHERE fee_structure_id = $id");
        if ($check->fetch_assoc()['c'] > 0) {
            echo json_encode(['success' => false, 'message' => 'Cannot delete: payments exist for this fee structure.']);
            exit;
        }

        $stmt = $conn->prepare("DELETE FROM fee_structure WHERE id=?");
        $stmt->bind_param("i", $id);

        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Fee structure deleted.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error: ' . $conn->error]);
        }
        $stmt->close();
        exit;
    }

    echo json_encode(['success' => false, 'message' => 'Invalid action.']);
    exit;
}

// Fetch departments
$departments = $conn->query("SELECT id, code, name FROM departments WHERE status='active' ORDER BY code");

// Filters
$filter_dept = isset($_GET['dept']) ? intval($_GET['dept']) : 0;
$filter_year = isset($_GET['year']) ? $_GET['year'] : '';

$where = "WHERE 1=1";
if ($filter_dept > 0) $where .= " AND fs.department_id = $filter_dept";
if (!empty($filter_year)) $where .= " AND fs.year = '" . $conn->real_escape_string($filter_year) . "'";

$fees = $conn->query("
    SELECT fs.*, d.code as dept_code, d.name as dept_name
    FROM fee_structure fs
    JOIN departments d ON fs.department_id = d.id
    $where
    ORDER BY d.code, FIELD(fs.year, 'FY','SY','TY'), fs.fee_type
");

require_once 'includes/header.php';
?>

<!-- Toolbar -->
<div class="toolbar">
    <div class="toolbar-left">
        <div class="search-box">
            <span class="search-icon"><i class="fas fa-search"></i></span>
            <input type="text" id="searchFee" placeholder="Search fee types..." onkeyup="filterTable('feeTable', this.value)">
        </div>
        <select class="filter-select" id="filterDept" onchange="applyFeeFilter()">
            <option value="">All Departments</option>
            <?php
            $departments->data_seek(0);
            while ($d = $departments->fetch_assoc()):
            ?>
                <option value="<?php echo $d['id']; ?>" <?php echo $filter_dept == $d['id'] ? 'selected' : ''; ?>>
                    <?php echo $d['code']; ?>
                </option>
            <?php endwhile; ?>
        </select>
        <select class="filter-select" id="filterYear" onchange="applyFeeFilter()">
            <option value="">All Years</option>
            <option value="FY" <?php echo $filter_year === 'FY' ? 'selected' : ''; ?>>FY</option>
            <option value="SY" <?php echo $filter_year === 'SY' ? 'selected' : ''; ?>>SY</option>
            <option value="TY" <?php echo $filter_year === 'TY' ? 'selected' : ''; ?>>TY</option>
        </select>
    </div>
    <button class="btn btn-primary" onclick="openFeeModal()">
        <i class="fas fa-plus"></i> Add Fee
    </button>
</div>

<!-- Fee Structure Table -->
<div class="card">
    <div class="card-body" style="padding:0;">
        <div class="table-wrapper">
            <table id="feeTable">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Department</th>
                        <th>Year</th>
                        <th>Fee Type</th>
                        <th>Amount</th>
                        <th>Academic Year</th>
                        <th>Due Date</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $i = 1; while ($fee = $fees->fetch_assoc()): ?>
                    <tr class="fade-in-row" id="fee-row-<?php echo $fee['id']; ?>">
                        <td><?php echo $i++; ?></td>
                        <td><span class="badge badge-purple"><?php echo htmlspecialchars($fee['dept_code']); ?></span></td>
                        <td><span class="badge badge-info"><?php echo $fee['year']; ?></span></td>
                        <td><strong><?php echo htmlspecialchars($fee['fee_type']); ?></strong></td>
                        <td><strong>₹<?php echo number_format($fee['amount'], 2); ?></strong></td>
                        <td><?php echo htmlspecialchars($fee['academic_year']); ?></td>
                        <td><?php echo $fee['due_date'] ? date('d M Y', strtotime($fee['due_date'])) : '—'; ?></td>
                        <td>
                            <span class="badge <?php echo $fee['status'] === 'active' ? 'badge-success' : 'badge-danger'; ?>">
                                <?php echo ucfirst($fee['status']); ?>
                            </span>
                        </td>
                        <td>
                            <div class="action-btns">
                                <button class="action-btn" title="Edit"
                                    onclick='editFee(<?php echo json_encode($fee); ?>)'>
                                    <i class="fas fa-pen"></i>
                                </button>
                                <button class="action-btn delete" title="Delete"
                                    onclick="deleteFee(<?php echo $fee['id']; ?>)">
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

<!-- Add/Edit Fee Modal -->
<div class="modal-overlay" id="feeModal">
    <div class="modal">
        <div class="modal-header">
            <h3 id="feeModalTitle">Add Fee Structure</h3>
            <button class="modal-close" onclick="closeFeeModal()"><i class="fas fa-times"></i></button>
        </div>
        <form id="feeForm" onsubmit="saveFee(event)">
            <div class="modal-body">
                <input type="hidden" id="fee_id" name="id">
                <input type="hidden" id="fee_action" name="action" value="add">

                <div class="form-row">
                    <div class="form-group">
                        <label>Department <span class="required">*</span></label>
                        <select class="form-control" id="fee_dept" name="department_id" required>
                            <option value="">Select</option>
                            <?php
                            $departments->data_seek(0);
                            while ($d = $departments->fetch_assoc()):
                            ?>
                                <option value="<?php echo $d['id']; ?>"><?php echo $d['code']; ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Year <span class="required">*</span></label>
                        <select class="form-control" id="fee_year" name="year" required>
                            <option value="FY">FY</option>
                            <option value="SY">SY</option>
                            <option value="TY">TY</option>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Fee Type <span class="required">*</span></label>
                        <input type="text" class="form-control" id="fee_type" name="fee_type" required placeholder="e.g. Tuition Fee">
                    </div>
                    <div class="form-group">
                        <label>Amount (₹) <span class="required">*</span></label>
                        <input type="number" class="form-control" id="fee_amount" name="amount" required min="1" step="0.01" placeholder="Enter amount">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Academic Year</label>
                        <input type="text" class="form-control" id="fee_acad_year" name="academic_year" value="2024-2025" placeholder="e.g. 2024-2025">
                    </div>
                    <div class="form-group">
                        <label>Due Date</label>
                        <input type="date" class="form-control" id="fee_due" name="due_date">
                    </div>
                </div>

                <div class="form-group">
                    <label>Description</label>
                    <textarea class="form-control" id="fee_desc" name="description" placeholder="Fee description"></textarea>
                </div>

                <div class="form-group" id="feeStatusGroup" style="display:none;">
                    <label>Status</label>
                    <select class="form-control" id="fee_status" name="status">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeFeeModal()">Cancel</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Fee</button>
            </div>
        </form>
    </div>
</div>

<script>
function applyFeeFilter() {
    const dept = document.getElementById('filterDept').value;
    const year = document.getElementById('filterYear').value;
    let url = 'fee_structure.php?';
    if (dept) url += 'dept=' + dept + '&';
    if (year) url += 'year=' + year;
    window.location.href = url;
}

function openFeeModal() {
    document.getElementById('feeModalTitle').textContent = 'Add Fee Structure';
    document.getElementById('feeForm').reset();
    document.getElementById('fee_action').value = 'add';
    document.getElementById('fee_id').value = '';
    document.getElementById('fee_acad_year').value = '2024-2025';
    document.getElementById('feeStatusGroup').style.display = 'none';
    document.getElementById('feeModal').classList.add('active');
}

function closeFeeModal() {
    document.getElementById('feeModal').classList.remove('active');
}

function editFee(fee) {
    document.getElementById('feeModalTitle').textContent = 'Edit Fee Structure';
    document.getElementById('fee_action').value = 'edit';
    document.getElementById('fee_id').value = fee.id;
    document.getElementById('fee_dept').value = fee.department_id;
    document.getElementById('fee_year').value = fee.year;
    document.getElementById('fee_type').value = fee.fee_type;
    document.getElementById('fee_amount').value = fee.amount;
    document.getElementById('fee_acad_year').value = fee.academic_year;
    document.getElementById('fee_due').value = fee.due_date || '';
    document.getElementById('fee_desc').value = fee.description || '';
    document.getElementById('fee_status').value = fee.status;
    document.getElementById('feeStatusGroup').style.display = 'block';
    document.getElementById('feeModal').classList.add('active');
}

function saveFee(e) {
    e.preventDefault();
    const form = document.getElementById('feeForm');
    const formData = new FormData(form);

    fetch('fee_structure.php', { method: 'POST', body: formData })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                showToast(data.message, 'success');
                setTimeout(() => location.reload(), 800);
            } else {
                showToast(data.message, 'error');
            }
        })
        .catch(() => showToast('Network error.', 'error'));
}

function deleteFee(id) {
    if (!confirm('Delete this fee structure entry?')) return;
    const fd = new FormData();
    fd.append('action', 'delete');
    fd.append('id', id);

    fetch('fee_structure.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                showToast(data.message, 'success');
                document.getElementById('fee-row-' + id).remove();
            } else {
                showToast(data.message, 'error');
            }
        })
        .catch(() => showToast('Network error.', 'error'));
}
</script>

<?php
require_once 'includes/footer.php';
$conn->close();
?>
