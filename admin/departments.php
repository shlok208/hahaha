<?php
// admin/departments.php
// Department Management & Staff Allocation Console

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../db/connect.php';

// Access Control Gate
require_admin();

$page_title = "Manage Departments & Staff";
$breadcrumbs = ["Admin Dashboard" => "/admin/dashboard.php", "Departments" => ""];

$error = '';
$success = '';

// Handle Create Department POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_dept'])) {
    if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        $error = "CSRF Token Validation Failed.";
    } else {
        $name = sanitize($_POST['dept_name'] ?? '');
        $code = strtoupper(sanitize($_POST['dept_code'] ?? ''));
        
        if (empty($name) || empty($code)) {
            $error = "Department Name and Code are required.";
        } else {
            try {
                $stmt = $pdo->prepare("INSERT INTO departments (name, code) VALUES (?, ?)");
                $stmt->execute([$name, $code]);
                $success = "Department '{$name}' created successfully.";
            } catch (PDOException $e) {
                $error = "Failed to create department: " . $e->getMessage();
            }
        }
    }
}

// Handle Staff Assignment POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['assign_staff'])) {
    if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        $error = "CSRF Token Validation Failed.";
    } else {
        $staff_user_id = (int)$_POST['staff_id'];
        $dept_id = (int)$_POST['department_id'];
        
        if ($staff_user_id <= 0 || $dept_id <= 0) {
            $error = "Please select a valid staff member and department.";
        } else {
            try {
                // Check if assignment exists
                $stmt = $pdo->prepare("INSERT INTO staff_assignments (user_id, department_id) VALUES (?, ?) 
                                        ON DUPLICATE KEY UPDATE department_id = VALUES(department_id)");
                $stmt->execute([$staff_user_id, $dept_id]);
                
                // Get name details
                $sname = $pdo->query("SELECT name FROM users WHERE id = $staff_user_id")->fetchColumn();
                $dname = $pdo->query("SELECT name FROM departments WHERE id = $dept_id")->fetchColumn();
                
                $success = "Successfully assigned {$sname} to {$dname} Department.";
            } catch (PDOException $e) {
                $error = "Failed to assign staff: " . $e->getMessage();
            }
        }
    }
}

// Handle Delete Department
if (isset($_GET['delete_dept'])) {
    $del_id = (int)$_GET['delete_dept'];
    try {
        $stmt_del = $pdo->prepare("DELETE FROM departments WHERE id = ?");
        $stmt_del->execute([$del_id]);
        $success = "Department deleted successfully.";
    } catch (PDOException $e) {
        $error = "Failed to delete department: " . $e->getMessage();
    }
}

// Fetch all departments
$departments = [];
try {
    $departments = $pdo->query("
        SELECT d.*, 
               (SELECT COUNT(*) FROM staff_assignments sa WHERE sa.department_id = d.id) as staff_count,
               (SELECT COUNT(*) FROM complaints c WHERE c.department_id = d.id) as jobs_count
        FROM departments d
        ORDER BY d.name ASC
    ")->fetchAll();
} catch (PDOException $e) {
    $departments = [];
}

// Fetch staff members for assignment list
$staff_members = [];
try {
    $staff_members = $pdo->query("
        SELECT u.id, u.name, u.email, u.mobile, d.name as dept_name 
        FROM users u 
        LEFT JOIN staff_assignments sa ON u.id = sa.user_id 
        LEFT JOIN departments d ON sa.department_id = d.id 
        WHERE u.user_type = 'staff'
        ORDER BY u.name ASC
    ")->fetchAll();
} catch (PDOException $e) {
    $staff_members = [];
}
?>

<?php require_once __DIR__ . '/../includes/header.php'; ?>

<div style="background: var(--white); padding: 1.5rem 2rem; border-radius: var(--radius); box-shadow: var(--shadow-sm); border-top: 3px solid var(--navy); margin-bottom: 2rem;">
    <h2 style="color:var(--navy); margin:0;">Municipal Department Management</h2>
    <span style="font-size:0.85rem; color:var(--text-muted); font-weight:600;">Department registration and personnel allocation desk</span>
</div>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger"><span><?php echo $error; ?></span></div>
<?php endif; ?>

<?php if (!empty($success)): ?>
    <div class="alert alert-success"><span><?php echo $success; ?></span></div>
<?php endif; ?>

<div class="dashboard-grid">
    
    <!-- LEFT PANEL: DEPARTMENTS CRUD -->
    <div>
        <!-- Create Dept Form -->
        <div style="background: var(--white); padding: 1.5rem; border-radius: var(--radius); box-shadow: var(--shadow-sm); border-top: 3px solid var(--saffron); margin-bottom: 1.5rem;">
            <h3 style="margin-bottom:1rem; color:var(--navy);">Add New Department</h3>
            <form action="/admin/departments.php" method="POST">
                <?php echo csrf_field(); ?>
                <div class="form-row">
                    <div class="form-group">
                        <label for="dept_name">Department Name *</label>
                        <input type="text" id="dept_name" name="dept_name" class="form-control" placeholder="e.g. Animal Control" required>
                    </div>
                    <div class="form-group">
                        <label for="dept_code">Code (Unique) *</label>
                        <input type="text" id="dept_code" name="dept_code" class="form-control" placeholder="e.g. ANIMAL_CONTROL" required>
                    </div>
                </div>
                <button type="submit" name="add_dept" class="btn btn-accent btn-sm" style="margin-top:10px;">Create Department</button>
            </form>
        </div>
        
        <!-- Departments List Table -->
        <div style="background: var(--white); padding: 1.5rem; border-radius: var(--radius); box-shadow: var(--shadow-sm); border-top: 3px solid var(--navy);">
            <h3 style="margin-bottom:1rem; color:var(--navy);">Active Department List</h3>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Dept Name</th>
                            <th>Code</th>
                            <th>Staff assigned</th>
                            <th>Total Complaints</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($departments)): ?>
                            <tr><td colspan="5" style="text-align:center;">No departments defined yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($departments as $d): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($d['name']); ?></strong></td>
                                    <td><code><?php echo htmlspecialchars($d['code']); ?></code></td>
                                    <td><?php echo $d['staff_count']; ?> Officer(s)</td>
                                    <td><?php echo $d['jobs_count']; ?> Tickets</td>
                                    <td>
                                        <a href="/admin/departments.php?delete_dept=<?php echo $d['id']; ?>" class="btn btn-danger btn-sm" style="font-size:0.75rem; padding:3px 6px;" onclick="return confirm('Are you sure you want to delete this department? All assigned complaints will be unassigned.');">Delete</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- RIGHT PANEL: STAFF ASSIGNMENTS -->
    <div>
        <!-- Allocate Staff Form -->
        <div style="background: var(--white); padding: 1.5rem; border-radius: var(--radius); box-shadow: var(--shadow-sm); border-top: 3px solid var(--saffron); margin-bottom: 1.5rem;">
            <h3 style="margin-bottom:1rem; color:var(--navy);">Assign Staff to Department</h3>
            <form action="/admin/departments.php" method="POST">
                <?php echo csrf_field(); ?>
                
                <div class="form-group">
                    <label for="staff_id">Select Municipal Staff</label>
                    <select id="staff_id" name="staff_id" class="form-control" required>
                        <option value="">-- Choose Staff member --</option>
                        <?php foreach ($staff_members as $sm): ?>
                            <option value="<?php echo $sm['id']; ?>"><?php echo htmlspecialchars($sm['name']); ?> (<?php echo htmlspecialchars($sm['dept_name'] ?? 'Unassigned'); ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="department_id">Target Department</label>
                    <select id="department_id" name="department_id" class="form-control" required>
                        <option value="">-- Select Department --</option>
                        <?php foreach ($departments as $d): ?>
                            <option value="<?php echo $d['id']; ?>"><?php echo htmlspecialchars($d['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <button type="submit" name="assign_staff" class="btn btn-accent btn-sm" style="margin-top:10px;">Allocate Personnel</button>
            </form>
        </div>

        <!-- Staff List Table -->
        <div style="background: var(--white); padding: 1.5rem; border-radius: var(--radius); box-shadow: var(--shadow-sm); border-top: 3px solid var(--navy);">
            <h3 style="margin-bottom:1rem; color:var(--navy);">Personnel Registry</h3>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Staff Name</th>
                            <th>Active Department</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($staff_members)): ?>
                            <tr><td colspan="2" style="text-align:center;">No staff accounts registered.</td></tr>
                        <?php else: ?>
                            <?php foreach ($staff_members as $sm): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($sm['name']); ?></strong><br><span style="font-size:0.75rem; color:var(--text-muted);"><?php echo htmlspecialchars($sm['email']); ?></span></td>
                                    <td><span style="font-weight:700; color:var(--navy);"><?php echo htmlspecialchars($sm['dept_name'] ?? 'Unassigned / Bench'); ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
