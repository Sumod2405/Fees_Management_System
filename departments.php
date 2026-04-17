<?php
/**
 * Departments Management — Fees Management System
 */
require_once 'config/auth.php';
require_once 'config/db.php';

$page_title = 'Departments';

// Handle CRUD operations
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $name = trim($_POST['name'] ?? '');
        $code = strtoupper(trim($_POST['code'] ?? ''));
        $description = trim($_POST['description'] ?? '');

        if (empty($name) || empty($code)) {
            echo json_encode(['success' => false, 'message' => 'Name and code are required.']);
            exit;
        }

        $stmt = $conn->prepare("INSERT INTO departments (name, code, description) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $name, $code, $description);

        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Department added successfully.', 'id' => $stmt->insert_id]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error: ' . $conn->error]);
        }
        $stmt->close();
        exit;
    }

    if ($action === 'edit') {
        $id = intval($_POST['id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $code = strtoupper(trim($_POST['code'] ?? ''));
        $description = trim($_POST['description'] ?? '');
        $status = $_POST['status'] ?? 'active';

        $stmt = $conn->prepare("UPDATE departments SET name=?, code=?, description=?, status=? WHERE id=?");
        $stmt->bind_param("ssssi", $name, $code, $description, $status, $id);

        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Department updated successfully.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error: ' . $conn->error]);
        }
        $stmt->close();
        exit;
    }

    if ($action === 'delete') {
        $id = intval($_POST['id'] ?? 0);

        // Check if students exist in this department
        $check = $conn->query("SELECT COUNT(*) as c FROM students WHERE department_id = $id");
        if ($check->fetch_assoc()['c'] > 0) {
            echo json_encode(['success' => false, 'message' => 'Cannot delete: students are assigned to this department.']);
            exit;
        }

        $stmt = $conn->prepare("DELETE FROM departments WHERE id=?");
        $stmt->bind_param("i", $id);

        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Department deleted successfully.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error: ' . $conn->error]);
        }
        $stmt->close();
        exit;
    }

    echo json_encode(['success' => false, 'message' => 'Invalid action.']);
    exit;
}

// Fetch departments with student counts
$departments = $conn->query("
    SELECT d.*, COUNT(s.id) as student_count
    FROM departments d
    LEFT JOIN students s ON s.department_id = d.id AND s.status = 'active'
    GROUP BY d.id
    ORDER BY d.id
");

require_once 'includes/header.php';
?>

<!-- Toolbar -->
<div class="toolbar">
    <div class="toolbar-left">
        <div class="search-box">
            <span class="search-icon"><i class="fas fa-search"></i></span>
            <input type="text" id="searchDept" placeholder="Search departments..." onkeyup="filterTable('deptTable', this.value)">
        </div>
    </div>
    <button class="btn btn-primary" onclick="openDeptModal()">
        <i class="fas fa-plus"></i> Add Department
    </button>
</div>

<!-- Departments Table -->
<div class="card">
    <div class="card-body" style="padding:0;">
        <div class="table-wrapper">
            <table id="deptTable">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Code</th>
                        <th>Department Name</th>
                        <th>Description</th>
                        <th>Students</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $i = 1; while ($dept = $departments->fetch_assoc()): ?>
                    <tr class="fade-in-row" id="dept-row-<?php echo $dept['id']; ?>">
                        <td><?php echo $i++; ?></td>
                        <td><span class="badge badge-purple"><?php echo htmlspecialchars($dept['code']); ?></span></td>
                        <td><strong><?php echo htmlspecialchars($dept['name']); ?></strong></td>
                        <td style="max-width:300px; color:var(--text-muted); font-size:13px;">
                            <?php echo htmlspecialchars($dept['description']); ?>
                        </td>
                        <td><span class="badge badge-info"><?php echo $dept['student_count']; ?></span></td>
                        <td>
                            <span class="badge <?php echo $dept['status'] === 'active' ? 'badge-success' : 'badge-danger'; ?>">
                                <?php echo ucfirst($dept['status']); ?>
                            </span>
                        </td>
                        <td>
                            <div class="action-btns">
                                <button class="action-btn" title="Edit"
                                    onclick='editDept(<?php echo json_encode($dept); ?>)'>
                                    <i class="fas fa-pen"></i>
                                </button>
                                <button class="action-btn delete" title="Delete"
                                    onclick="deleteDept(<?php echo $dept['id']; ?>, '<?php echo htmlspecialchars($dept['code']); ?>')">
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

<!-- Add/Edit Department Modal -->
<div class="modal-overlay" id="deptModal">
    <div class="modal">
        <div class="modal-header">
            <h3 id="deptModalTitle">Add Department</h3>
            <button class="modal-close" onclick="closeDeptModal()"><i class="fas fa-times"></i></button>
        </div>
        <form id="deptForm" onsubmit="saveDept(event)">
            <div class="modal-body">
                <input type="hidden" id="dept_id" name="id">
                <input type="hidden" id="dept_action" name="action" value="add">

                <div class="form-group">
                    <label for="dept_code">Department Code <span class="required">*</span></label>
                    <input type="text" class="form-control" id="dept_code" name="code" placeholder="e.g. BCA" required maxlength="10">
                    <div class="invalid-feedback">Department code is required.</div>
                </div>

                <div class="form-group">
                    <label for="dept_name">Department Name <span class="required">*</span></label>
                    <input type="text" class="form-control" id="dept_name" name="name" placeholder="e.g. Bachelor of Computer Applications" required>
                    <div class="invalid-feedback">Department name is required.</div>
                </div>

                <div class="form-group">
                    <label for="dept_desc">Description</label>
                    <textarea class="form-control" id="dept_desc" name="description" placeholder="Brief description of the department"></textarea>
                </div>

                <div class="form-group" id="deptStatusGroup" style="display:none;">
                    <label for="dept_status">Status</label>
                    <select class="form-control" id="dept_status" name="status">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeDeptModal()">Cancel</button>
                <button type="submit" class="btn btn-primary" id="deptSubmitBtn">
                    <i class="fas fa-save"></i> Save Department
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function openDeptModal() {
    document.getElementById('deptModalTitle').textContent = 'Add Department';
    document.getElementById('deptForm').reset();
    document.getElementById('dept_action').value = 'add';
    document.getElementById('dept_id').value = '';
    document.getElementById('deptStatusGroup').style.display = 'none';
    document.getElementById('deptModal').classList.add('active');
}

function closeDeptModal() {
    document.getElementById('deptModal').classList.remove('active');
}

function editDept(dept) {
    document.getElementById('deptModalTitle').textContent = 'Edit Department';
    document.getElementById('dept_action').value = 'edit';
    document.getElementById('dept_id').value = dept.id;
    document.getElementById('dept_code').value = dept.code;
    document.getElementById('dept_name').value = dept.name;
    document.getElementById('dept_desc').value = dept.description || '';
    document.getElementById('dept_status').value = dept.status;
    document.getElementById('deptStatusGroup').style.display = 'block';
    document.getElementById('deptModal').classList.add('active');
}

function saveDept(e) {
    e.preventDefault();
    const form = document.getElementById('deptForm');
    const formData = new FormData(form);

    fetch('departments.php', { method: 'POST', body: formData })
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

function deleteDept(id, code) {
    if (!confirm('Are you sure you want to delete department ' + code + '?')) return;

    const formData = new FormData();
    formData.append('action', 'delete');
    formData.append('id', id);

    fetch('departments.php', { method: 'POST', body: formData })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                showToast(data.message, 'success');
                document.getElementById('dept-row-' + id).remove();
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
