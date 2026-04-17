<?php
/**
 * Students Management — Fees Management System
 */
require_once 'config/auth.php';
require_once 'config/db.php';

$page_title = 'Students';

// Handle CRUD
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $roll_no = trim($_POST['roll_no'] ?? '');
        $first_name = trim($_POST['first_name'] ?? '');
        $last_name = trim($_POST['last_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $gender = $_POST['gender'] ?? '';
        $dob = $_POST['dob'] ?? null;
        $department_id = intval($_POST['department_id'] ?? 0);
        $year = $_POST['year'] ?? 'FY';
        $admission_date = $_POST['admission_date'] ?? null;
        $address = trim($_POST['address'] ?? '');

        if (empty($roll_no) || empty($first_name) || empty($last_name) || empty($department_id) || empty($gender)) {
            echo json_encode(['success' => false, 'message' => 'Please fill all required fields.']);
            exit;
        }

        // Validate email format
        if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            echo json_encode(['success' => false, 'message' => 'Invalid email format.']);
            exit;
        }

        // Validate phone
        if (!empty($phone) && !preg_match('/^[0-9]{10}$/', $phone)) {
            echo json_encode(['success' => false, 'message' => 'Phone must be 10 digits.']);
            exit;
        }

        $stmt = $conn->prepare("INSERT INTO students (roll_no, first_name, last_name, email, phone, gender, dob, department_id, year, admission_date, address) VALUES (?,?,?,?,?,?,?,?,?,?,?)");
        $stmt->bind_param("sssssssisis", $roll_no, $first_name, $last_name, $email, $phone, $gender, $dob, $department_id, $year, $admission_date, $address);

        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Student added successfully.']);
        } else {
            $msg = strpos($conn->error, 'Duplicate') !== false ? 'Roll number already exists.' : 'Error: ' . $conn->error;
            echo json_encode(['success' => false, 'message' => $msg]);
        }
        $stmt->close();
        exit;
    }

    if ($action === 'edit') {
        $id = intval($_POST['id'] ?? 0);
        $roll_no = trim($_POST['roll_no'] ?? '');
        $first_name = trim($_POST['first_name'] ?? '');
        $last_name = trim($_POST['last_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $gender = $_POST['gender'] ?? '';
        $dob = $_POST['dob'] ?? null;
        $department_id = intval($_POST['department_id'] ?? 0);
        $year = $_POST['year'] ?? 'FY';
        $admission_date = $_POST['admission_date'] ?? null;
        $address = trim($_POST['address'] ?? '');
        $status = $_POST['status'] ?? 'active';

        if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            echo json_encode(['success' => false, 'message' => 'Invalid email format.']);
            exit;
        }

        if (!empty($phone) && !preg_match('/^[0-9]{10}$/', $phone)) {
            echo json_encode(['success' => false, 'message' => 'Phone must be 10 digits.']);
            exit;
        }

        $stmt = $conn->prepare("UPDATE students SET roll_no=?, first_name=?, last_name=?, email=?, phone=?, gender=?, dob=?, department_id=?, year=?, admission_date=?, address=?, status=? WHERE id=?");
        $stmt->bind_param("sssssssisissi", $roll_no, $first_name, $last_name, $email, $phone, $gender, $dob, $department_id, $year, $admission_date, $address, $status, $id);

        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Student updated successfully.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error: ' . $conn->error]);
        }
        $stmt->close();
        exit;
    }

    if ($action === 'delete') {
        $id = intval($_POST['id'] ?? 0);

        // Check for existing payments
        $check = $conn->query("SELECT COUNT(*) as c FROM payments WHERE student_id = $id");
        if ($check->fetch_assoc()['c'] > 0) {
            echo json_encode(['success' => false, 'message' => 'Cannot delete: student has payment records. Set as inactive instead.']);
            exit;
        }

        $stmt = $conn->prepare("DELETE FROM students WHERE id=?");
        $stmt->bind_param("i", $id);

        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Student deleted successfully.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error: ' . $conn->error]);
        }
        $stmt->close();
        exit;
    }

    echo json_encode(['success' => false, 'message' => 'Invalid action.']);
    exit;
}

// Fetch departments for dropdown
$departments = $conn->query("SELECT id, code, name FROM departments WHERE status='active' ORDER BY code");

// Fetch students
$filter_dept = isset($_GET['dept']) ? intval($_GET['dept']) : 0;
$filter_year = isset($_GET['year']) ? $_GET['year'] : '';

$where = "WHERE 1=1";
if ($filter_dept > 0) $where .= " AND s.department_id = $filter_dept";
if (!empty($filter_year)) $where .= " AND s.year = '" . $conn->real_escape_string($filter_year) . "'";

$students = $conn->query("
    SELECT s.*, d.code as dept_code, d.name as dept_name
    FROM students s
    JOIN departments d ON s.department_id = d.id
    $where
    ORDER BY s.roll_no
");

require_once 'includes/header.php';
?>

<!-- Toolbar -->
<div class="toolbar">
    <div class="toolbar-left">
        <div class="search-box">
            <span class="search-icon"><i class="fas fa-search"></i></span>
            <input type="text" id="searchStudent" placeholder="Search students..." onkeyup="filterTable('studentTable', this.value)">
        </div>
        <select class="filter-select" id="filterDept" onchange="applyStudentFilter()">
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
        <select class="filter-select" id="filterYear" onchange="applyStudentFilter()">
            <option value="">All Years</option>
            <option value="FY" <?php echo $filter_year === 'FY' ? 'selected' : ''; ?>>FY</option>
            <option value="SY" <?php echo $filter_year === 'SY' ? 'selected' : ''; ?>>SY</option>
            <option value="TY" <?php echo $filter_year === 'TY' ? 'selected' : ''; ?>>TY</option>
        </select>
    </div>
    <button class="btn btn-primary" onclick="openStudentModal()">
        <i class="fas fa-plus"></i> Add Student
    </button>
</div>

<!-- Students Table -->
<div class="card">
    <div class="card-body" style="padding:0;">
        <div class="table-wrapper">
            <table id="studentTable">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Roll No</th>
                        <th>Name</th>
                        <th>Department</th>
                        <th>Year</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Gender</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $i = 1; while ($stu = $students->fetch_assoc()): ?>
                    <tr class="fade-in-row" id="stu-row-<?php echo $stu['id']; ?>">
                        <td><?php echo $i++; ?></td>
                        <td><strong><?php echo htmlspecialchars($stu['roll_no']); ?></strong></td>
                        <td><?php echo htmlspecialchars($stu['first_name'] . ' ' . $stu['last_name']); ?></td>
                        <td><span class="badge badge-purple"><?php echo htmlspecialchars($stu['dept_code']); ?></span></td>
                        <td><span class="badge badge-info"><?php echo $stu['year']; ?></span></td>
                        <td style="font-size:13px; color:var(--text-muted);"><?php echo htmlspecialchars($stu['email']); ?></td>
                        <td style="font-size:13px;"><?php echo htmlspecialchars($stu['phone']); ?></td>
                        <td><?php echo $stu['gender']; ?></td>
                        <td>
                            <span class="badge <?php echo $stu['status'] === 'active' ? 'badge-success' : 'badge-danger'; ?>">
                                <?php echo ucfirst($stu['status']); ?>
                            </span>
                        </td>
                        <td>
                            <div class="action-btns">
                                <button class="action-btn" title="Edit"
                                    onclick='editStudent(<?php echo json_encode($stu); ?>)'>
                                    <i class="fas fa-pen"></i>
                                </button>
                                <button class="action-btn delete" title="Delete"
                                    onclick="deleteStudent(<?php echo $stu['id']; ?>, '<?php echo htmlspecialchars($stu['roll_no']); ?>')">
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

<!-- Add/Edit Student Modal -->
<div class="modal-overlay" id="studentModal">
    <div class="modal" style="max-width:650px;">
        <div class="modal-header">
            <h3 id="studentModalTitle">Add Student</h3>
            <button class="modal-close" onclick="closeStudentModal()"><i class="fas fa-times"></i></button>
        </div>
        <form id="studentForm" onsubmit="saveStudent(event)">
            <div class="modal-body">
                <input type="hidden" id="stu_id" name="id">
                <input type="hidden" id="stu_action" name="action" value="add">

                <div class="form-row">
                    <div class="form-group">
                        <label>Roll Number <span class="required">*</span></label>
                        <input type="text" class="form-control" id="stu_roll" name="roll_no" required placeholder="e.g. BCA2024001">
                    </div>
                    <div class="form-group">
                        <label>Gender <span class="required">*</span></label>
                        <select class="form-control" id="stu_gender" name="gender" required>
                            <option value="">Select</option>
                            <option value="Male">Male</option>
                            <option value="Female">Female</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>First Name <span class="required">*</span></label>
                        <input type="text" class="form-control" id="stu_fname" name="first_name" required placeholder="First name">
                    </div>
                    <div class="form-group">
                        <label>Last Name <span class="required">*</span></label>
                        <input type="text" class="form-control" id="stu_lname" name="last_name" required placeholder="Last name">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Department <span class="required">*</span></label>
                        <select class="form-control" id="stu_dept" name="department_id" required>
                            <option value="">Select Department</option>
                            <?php
                            $departments->data_seek(0);
                            while ($d = $departments->fetch_assoc()):
                            ?>
                                <option value="<?php echo $d['id']; ?>"><?php echo $d['code'] . ' — ' . $d['name']; ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Year <span class="required">*</span></label>
                        <select class="form-control" id="stu_year" name="year" required>
                            <option value="FY">FY (First Year)</option>
                            <option value="SY">SY (Second Year)</option>
                            <option value="TY">TY (Third Year)</option>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" class="form-control" id="stu_email" name="email" placeholder="student@email.com">
                    </div>
                    <div class="form-group">
                        <label>Phone</label>
                        <input type="text" class="form-control" id="stu_phone" name="phone" placeholder="10-digit number" maxlength="10">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Date of Birth</label>
                        <input type="date" class="form-control" id="stu_dob" name="dob">
                    </div>
                    <div class="form-group">
                        <label>Admission Date</label>
                        <input type="date" class="form-control" id="stu_admission" name="admission_date">
                    </div>
                </div>

                <div class="form-group">
                    <label>Address</label>
                    <textarea class="form-control" id="stu_address" name="address" placeholder="Full address"></textarea>
                </div>

                <div class="form-group" id="stuStatusGroup" style="display:none;">
                    <label>Status</label>
                    <select class="form-control" id="stu_status" name="status">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeStudentModal()">Cancel</button>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Save Student
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function applyStudentFilter() {
    const dept = document.getElementById('filterDept').value;
    const year = document.getElementById('filterYear').value;
    let url = 'students.php?';
    if (dept) url += 'dept=' + dept + '&';
    if (year) url += 'year=' + year;
    window.location.href = url;
}

function openStudentModal() {
    document.getElementById('studentModalTitle').textContent = 'Add Student';
    document.getElementById('studentForm').reset();
    document.getElementById('stu_action').value = 'add';
    document.getElementById('stu_id').value = '';
    document.getElementById('stuStatusGroup').style.display = 'none';
    document.getElementById('studentModal').classList.add('active');
}

function closeStudentModal() {
    document.getElementById('studentModal').classList.remove('active');
}

function editStudent(stu) {
    document.getElementById('studentModalTitle').textContent = 'Edit Student';
    document.getElementById('stu_action').value = 'edit';
    document.getElementById('stu_id').value = stu.id;
    document.getElementById('stu_roll').value = stu.roll_no;
    document.getElementById('stu_fname').value = stu.first_name;
    document.getElementById('stu_lname').value = stu.last_name;
    document.getElementById('stu_email').value = stu.email || '';
    document.getElementById('stu_phone').value = stu.phone || '';
    document.getElementById('stu_gender').value = stu.gender;
    document.getElementById('stu_dob').value = stu.dob || '';
    document.getElementById('stu_dept').value = stu.department_id;
    document.getElementById('stu_year').value = stu.year;
    document.getElementById('stu_admission').value = stu.admission_date || '';
    document.getElementById('stu_address').value = stu.address || '';
    document.getElementById('stu_status').value = stu.status;
    document.getElementById('stuStatusGroup').style.display = 'block';
    document.getElementById('studentModal').classList.add('active');
}

function saveStudent(e) {
    e.preventDefault();
    const form = document.getElementById('studentForm');
    const formData = new FormData(form);

    fetch('students.php', { method: 'POST', body: formData })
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

function deleteStudent(id, rollNo) {
    if (!confirm('Delete student ' + rollNo + '?')) return;

    const fd = new FormData();
    fd.append('action', 'delete');
    fd.append('id', id);

    fetch('students.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                showToast(data.message, 'success');
                document.getElementById('stu-row-' + id).remove();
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
