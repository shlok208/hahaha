<?php
// admin/complaints.php
// Advanced Administrative Complaints Manager

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../db/connect.php';

// Access Control Gate
require_admin();

$page_title = "Manage Grievance Tickets";
$breadcrumbs = ["Admin Dashboard" => "/admin/dashboard.php", "Complaints" => ""];

$error = '';
$success = '';

// 1. Fetch departments for bulk dropdown and filter
try {
    $departments = $pdo->query("SELECT id, name FROM departments")->fetchAll();
} catch (PDOException $e) {
    $departments = [];
}

// 2. Handle Bulk Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bulk_action'])) {
    if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        $error = "CSRF Token Validation Failed.";
    } else {
        $action = sanitize($_POST['bulk_action']);
        $selected_ids = $_POST['selected_complaints'] ?? [];
        
        if (empty($selected_ids)) {
            $error = "No complaints selected for bulk execution.";
        } else {
            // Clean IDs to integer array
            $clean_ids = array_map('intval', $selected_ids);
            
            if ($action === 'assign') {
                $bulk_dept_id = (int)($_POST['bulk_dept_id'] ?? 0);
                if ($bulk_dept_id <= 0) {
                    $error = "Please choose a valid department for bulk allocation.";
                } else {
                    try {
                        // Find dept name
                        $stmt_dname = $pdo->prepare("SELECT name FROM departments WHERE id = ?");
                        $stmt_dname->execute([$bulk_dept_id]);
                        $dept_name = $stmt_dname->fetchColumn();
                        
                        $in_clause = implode(',', $clean_ids);
                        
                        // Update complaints
                        $pdo->exec("UPDATE complaints SET department_id = $bulk_dept_id, status = 'In Progress' WHERE id IN ($in_clause)");
                        
                        // Insert logs & notify citizens
                        $stmt_comp = $pdo->query("SELECT id, ticket_id, citizen_id FROM complaints WHERE id IN ($in_clause)");
                        $comps = $stmt_comp->fetchAll();
                        
                        $stmt_log = $pdo->prepare("INSERT INTO complaint_logs (complaint_id, action, remarks, done_by) VALUES (?, 'Assigned to Department', ?, ?)");
                        foreach ($comps as $c) {
                            $stmt_log->execute([$c['id'], "Bulk assignment to {$dept_name} Department. Status marked In Progress.", $_SESSION['user_id']]);
                            add_notification($pdo, $c['citizen_id'], "Department Assigned", "Your complaint {$c['ticket_id']} has been assigned to the {$dept_name} Department.");
                        }
                        
                        $success = "Successfully allocated " . count($clean_ids) . " complaints to {$dept_name} Department.";
                    } catch (PDOException $e) {
                        $error = "Bulk assignment failed: " . $e->getMessage();
                    }
                }
            } elseif ($action === 'resolve') {
                try {
                    $in_clause = implode(',', $clean_ids);
                    
                    // Update complaints status
                    $pdo->exec("UPDATE complaints SET status = 'Resolved' WHERE id IN ($in_clause)");
                    
                    // Insert logs and notifications
                    $stmt_comp = $pdo->query("SELECT id, ticket_id, citizen_id FROM complaints WHERE id IN ($in_clause)");
                    $comps = $stmt_comp->fetchAll();
                    
                    $stmt_log = $pdo->prepare("INSERT INTO complaint_logs (complaint_id, action, remarks, done_by) VALUES (?, 'Resolved', 'Bulk marked resolved by administrator.', ?)");
                    foreach ($comps as $c) {
                        $stmt_log->execute([$c['id'], $_SESSION['user_id']]);
                        add_notification($pdo, $c['citizen_id'], "Grievance Resolved", "Your complaint {$c['ticket_id']} has been resolved by Admin.");
                    }
                    
                    $success = "Successfully marked " . count($clean_ids) . " grievances as Resolved.";
                } catch (PDOException $e) {
                    $error = "Bulk resolution failed: " . $e->getMessage();
                }
            } elseif ($action === 'export_csv') {
                // EXPORT CSV ACTION - Outputs directly to buffer and terminates script
                try {
                    $in_clause = implode(',', $clean_ids);
                    $stmt_export = $pdo->query("
                        SELECT c.ticket_id, u.name as citizen_name, u.mobile as citizen_mobile, c.category, c.sub_category, c.ward, c.priority, c.status, c.created_at 
                        FROM complaints c 
                        JOIN users u ON c.citizen_id = u.id 
                        WHERE c.id IN ($in_clause)
                    ");
                    
                    header('Content-Type: text/csv; charset=utf-8');
                    header('Content-Disposition: attachment; filename=Grievances_Export_' . date('Ymd_His') . '.csv');
                    
                    $output = fopen('php://output', 'w');
                    // Header row
                    fputcsv($output, ['Ticket ID', 'Citizen Name', 'Citizen Mobile', 'Category', 'Sub-category', 'Ward/Zone', 'Priority', 'Status', 'Date Filed']);
                    
                    while ($row = $stmt_export->fetch(PDO::FETCH_ASSOC)) {
                        fputcsv($output, $row);
                    }
                    fclose($output);
                    exit();
                } catch (PDOException $e) {
                    $error = "CSV Export failed: " . $e->getMessage();
                }
            }
        }
    }
}

// 3. Build Filters Query Params
$filter_status = sanitize($_GET['status'] ?? '');
$filter_category = sanitize($_GET['category'] ?? '');
$filter_ward = sanitize($_GET['ward'] ?? '');
$filter_dept = sanitize($_GET['department'] ?? '');
$filter_start = sanitize($_GET['date_start'] ?? '');
$filter_end = sanitize($_GET['date_end'] ?? '');

$sort_by = sanitize($_GET['sort_by'] ?? 'created_at');
$sort_order = sanitize($_GET['sort_order'] ?? 'DESC');

// Validate sort fields to block SQL injections
$allowed_sorts = ['id', 'ticket_id', 'created_at', 'priority', 'status'];
if (!in_array($sort_by, $allowed_sorts)) {
    $sort_by = 'created_at';
}
$sort_order = ($sort_order === 'ASC') ? 'ASC' : 'DESC';

// Build SQL WHERE clause
$where_clauses = [];
$params = [];

if (!empty($filter_status)) {
    $where_clauses[] = "c.status = ?";
    $params[] = $filter_status;
}
if (!empty($filter_category)) {
    $where_clauses[] = "c.category = ?";
    $params[] = $filter_category;
}
if (!empty($filter_ward)) {
    $where_clauses[] = "c.ward = ?";
    $params[] = $filter_ward;
}
if (!empty($filter_dept)) {
    $where_clauses[] = "c.department_id = ?";
    $params[] = $filter_dept;
}
if (!empty($filter_start)) {
    $where_clauses[] = "c.created_at >= ?";
    $params[] = $filter_start . ' 00:00:00';
}
if (!empty($filter_end)) {
    $where_clauses[] = "c.created_at <= ?";
    $params[] = $filter_end . ' 23:59:59';
}

$where_sql = '';
if (!empty($where_clauses)) {
    $where_sql = 'WHERE ' . implode(' AND ', $where_clauses);
}

// 4. Pagination Config
$page = (int)($_GET['page'] ?? 1);
if ($page < 1) $page = 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Fetch count
$total_rows = 0;
try {
    $stmt_count = $pdo->prepare("SELECT COUNT(*) FROM complaints c $where_sql");
    $stmt_count->execute($params);
    $total_rows = $stmt_count->fetchColumn();
} catch (PDOException $e) {
    $total_rows = 0;
}
$total_pages = ceil($total_rows / $limit);
if ($total_pages < 1) $total_pages = 1;
if ($page > $total_pages) $page = $total_pages;

// Fetch matching complaints
$complaints = [];
try {
    $sql_fetch = "
        SELECT c.*, u.name as citizen_name, u.mobile as citizen_mobile, d.name as dept_name 
        FROM complaints c 
        JOIN users u ON c.citizen_id = u.id 
        LEFT JOIN departments d ON c.department_id = d.id 
        $where_sql 
        ORDER BY c.$sort_by $sort_order 
        LIMIT $limit OFFSET $offset
    ";
    
    $stmt_fetch = $pdo->prepare($sql_fetch);
    $stmt_fetch->execute($params);
    $complaints = $stmt_fetch->fetchAll();
} catch (PDOException $e) {
    $error = "Failed to query complaints database: " . $e->getMessage();
}

require_once __DIR__ . '/../includes/header.php';
?>

<div style="background: var(--white); padding: 1.5rem 2rem; border-radius: var(--radius); box-shadow: var(--shadow-sm); border-top: 3px solid var(--navy); margin-bottom: 1.5rem; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
    <h2 style="color:var(--navy); margin:0;">Administrative Grievance Directory</h2>
    <span style="font-weight:700; color:var(--text-muted);">Loaded Record Matches: <strong><?php echo $total_rows; ?></strong></span>
</div>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger"><span><?php echo $error; ?></span></div>
<?php endif; ?>

<?php if (!empty($success)): ?>
    <div class="alert alert-success"><span><?php echo $success; ?></span></div>
<?php endif; ?>

<!-- Advanced Filters Card -->
<div class="filter-card no-print">
    <h4 style="margin-bottom:10px; color:var(--navy); font-size:1rem;">🔍 Grievance Filters</h4>
    <form action="/admin/complaints.php" method="GET" class="filter-form">
        
        <div class="form-group">
            <label for="status" style="font-size:0.75rem;">Status</label>
            <select id="status" name="status" class="form-control" style="padding: 6px; font-size:0.8rem;">
                <option value="">-- All --</option>
                <option value="Pending" <?php echo $filter_status === 'Pending' ? 'selected' : ''; ?>>Pending</option>
                <option value="In Progress" <?php echo $filter_status === 'In Progress' ? 'selected' : ''; ?>>In Progress</option>
                <option value="Resolved" <?php echo $filter_status === 'Resolved' ? 'selected' : ''; ?>>Resolved</option>
                <option value="Closed" <?php echo $filter_status === 'Closed' ? 'selected' : ''; ?>>Closed</option>
            </select>
        </div>

        <div class="form-group">
            <label for="category" style="font-size:0.75rem;">Category</label>
            <select id="category" name="category" class="form-control" style="padding: 6px; font-size:0.8rem;">
                <option value="">-- All --</option>
                <?php
                $cats = ['Road & Potholes', 'Garbage Collection', 'Water Leakage', 'Street Lights', 'Drainage Blockage', 'Illegal Construction', 'Stray Animals', 'Other Municipal Issues'];
                foreach ($cats as $cat) {
                    $sel = ($filter_category === $cat) ? 'selected' : '';
                    echo "<option value=\"$cat\" $sel>$cat</option>";
                }
                ?>
            </select>
        </div>

        <div class="form-group">
            <label for="ward" style="font-size:0.75rem;">Ward</label>
            <select id="ward" name="ward" class="form-control" style="padding: 6px; font-size:0.8rem;">
                <option value="">-- All --</option>
                <option value="Ward 1" <?php echo $filter_ward === 'Ward 1' ? 'selected' : ''; ?>>Ward 1</option>
                <option value="Ward 2" <?php echo $filter_ward === 'Ward 2' ? 'selected' : ''; ?>>Ward 2</option>
                <option value="Ward 3" <?php echo $filter_ward === 'Ward 3' ? 'selected' : ''; ?>>Ward 3</option>
                <option value="Ward 4" <?php echo $filter_ward === 'Ward 4' ? 'selected' : ''; ?>>Ward 4</option>
                <option value="Ward 5" <?php echo $filter_ward === 'Ward 5' ? 'selected' : ''; ?>>Ward 5</option>
            </select>
        </div>

        <div class="form-group">
            <label for="department" style="font-size:0.75rem;">Department</label>
            <select id="department" name="department" class="form-control" style="padding: 6px; font-size:0.8rem;">
                <option value="">-- All --</option>
                <?php foreach ($departments as $d): ?>
                    <option value="<?php echo $d['id']; ?>" <?php echo $filter_dept == $d['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($d['name']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label for="date_start" style="font-size:0.75rem;">Start Date</label>
            <input type="date" id="date_start" name="date_start" class="form-control" style="padding: 4px 6px; font-size:0.8rem;" value="<?php echo $filter_start; ?>">
        </div>

        <div class="form-group">
            <label for="date_end" style="font-size:0.75rem;">End Date</label>
            <input type="date" id="date_end" name="date_end" class="form-control" style="padding: 4px 6px; font-size:0.8rem;" value="<?php echo $filter_end; ?>">
        </div>

        <div class="btn-group">
            <button type="submit" class="btn btn-accent btn-sm" style="padding: 6px 12px; font-size:0.8rem;">Apply</button>
            <a href="/admin/complaints.php" class="btn btn-secondary btn-sm" style="padding: 6px 12px; font-size:0.8rem;">Reset</a>
        </div>
    </form>
</div>

<!-- Bulk Actions & Table Card -->
<form action="/admin/complaints.php" method="POST" id="bulk-action-form">
    <?php echo csrf_field(); ?>
    
    <!-- Bulk Commands bar -->
    <div class="no-print" style="background-color: var(--white); padding: 15px; border-radius: var(--radius); box-shadow: var(--shadow-sm); border-top: 3px solid var(--saffron); margin-bottom: 1rem; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
        <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
            <strong>Bulk Commands:</strong>
            <label for="bulk_action" style="display:none;">Action</label>
            <select id="bulk_action" name="bulk_action" class="form-control" style="padding: 5px; font-size: 0.85rem; width: auto;" onchange="toggleBulkDept(this.value)">
                <option value="">-- Choose Action --</option>
                <option value="assign">Assign Selected to Department</option>
                <option value="resolve">Mark Selected Resolved</option>
                <option value="export_csv">Export Selected to CSV</option>
            </select>
            
            <div id="bulk_dept_wrap" style="display:none;">
                <label for="bulk_dept_id" style="display:none;">Dept</label>
                <select id="bulk_dept_id" name="bulk_dept_id" class="form-control" style="padding: 5px; font-size: 0.85rem; width: auto;">
                    <option value="">-- Select Department --</option>
                    <?php foreach ($departments as $d): ?>
                        <option value="<?php echo $d['id']; ?>"><?php echo htmlspecialchars($d['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <button type="submit" class="btn btn-accent btn-sm" style="padding: 5px 12px; font-size:0.8rem;">Apply Bulk</button>
        </div>
    </div>

    <!-- Table -->
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th class="no-print" style="width: 30px;"><label for="select-all" style="display:none;">All</label><input type="checkbox" id="select-all"></th>
                    <th>Ticket ID</th>
                    <th>Citizen Info</th>
                    <th>Category</th>
                    <th>Ward</th>
                    <th>Priority</th>
                    <th>Status</th>
                    <th>Department</th>
                    <th>Created At</th>
                    <th class="no-print">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($complaints)): ?>
                    <tr><td colspan="10" style="text-align:center; padding: 2rem;">No matching grievances found in records.</td></tr>
                <?php else: ?>
                    <?php foreach ($complaints as $c): ?>
                        <tr>
                            <td class="no-print"><label for="selected_complaints-<?php echo $c['id']; ?>" style="display:none;">Select</label><input type="checkbox" id="selected_complaints-<?php echo $c['id']; ?>" name="selected_complaints[]" value="<?php echo $c['id']; ?>"></td>
                            <td><strong><?php echo htmlspecialchars($c['ticket_id']); ?></strong></td>
                            <td><?php echo htmlspecialchars($c['citizen_name']); ?><br><span style="font-size:0.75rem; color:var(--text-muted);"><?php echo htmlspecialchars($c['citizen_mobile']); ?></span></td>
                            <td><?php echo htmlspecialchars($c['category']); ?><br><span style="font-size:0.75rem; color:var(--text-muted);"><?php echo htmlspecialchars($c['sub_category']); ?></span></td>
                            <td><?php echo htmlspecialchars($c['ward']); ?></td>
                            <td>
                                <span class="badge <?php echo $c['priority'] === 'Urgent' ? 'badge-priority-urgent' : 'badge-priority-normal'; ?>">
                                    <?php echo htmlspecialchars($c['priority']); ?>
                                </span>
                            </td>
                            <td>
                                <?php 
                                    $cls = 'badge-pending';
                                    if ($c['status'] === 'In Progress') $cls = 'badge-progress';
                                    elseif ($c['status'] === 'Resolved') $cls = 'badge-resolved';
                                    elseif ($c['status'] === 'Closed') $cls = 'badge-closed';
                                ?>
                                <span class="badge <?php echo $cls; ?>"><?php echo htmlspecialchars($c['status']); ?></span>
                            </td>
                            <td><?php echo htmlspecialchars($c['dept_name'] ?? 'Unassigned'); ?></td>
                            <td><?php echo date('d-m-Y', strtotime($c['created_at'])); ?></td>
                            <td class="no-print">
                                <a href="/admin/reply.php?id=<?php echo $c['id']; ?>" class="btn btn-secondary btn-sm" style="font-size:0.75rem; padding:4px 8px;">Reply/Details</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</form>

<!-- Pagination Links -->
<?php if ($total_pages > 1): ?>
    <div class="pagination no-print">
        <?php if ($page > 1): ?>
            <a href="?page=<?php echo $page - 1; ?>&status=<?php echo $filter_status; ?>&category=<?php echo $filter_category; ?>&ward=<?php echo $filter_ward; ?>&department=<?php echo $filter_dept; ?>&date_start=<?php echo $filter_start; ?>&date_end=<?php echo $filter_end; ?>&sort_by=<?php echo $sort_by; ?>&sort_order=<?php echo $sort_order; ?>" class="page-link">&laquo; Prev</a>
        <?php endif; ?>

        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
            <a href="?page=<?php echo $i; ?>&status=<?php echo $filter_status; ?>&category=<?php echo $filter_category; ?>&ward=<?php echo $filter_ward; ?>&department=<?php echo $filter_dept; ?>&date_start=<?php echo $filter_start; ?>&date_end=<?php echo $filter_end; ?>&sort_by=<?php echo $sort_by; ?>&sort_order=<?php echo $sort_order; ?>" class="page-link <?php echo $page === $i ? 'active' : ''; ?>"><?php echo $i; ?></a>
        <?php endfor; ?>

        <?php if ($page < $total_pages): ?>
            <a href="?page=<?php echo $page + 1; ?>&status=<?php echo $filter_status; ?>&category=<?php echo $filter_category; ?>&ward=<?php echo $filter_ward; ?>&department=<?php echo $filter_dept; ?>&date_start=<?php echo $filter_start; ?>&date_end=<?php echo $filter_end; ?>&sort_by=<?php echo $sort_by; ?>&sort_order=<?php echo $sort_order; ?>" class="page-link">Next &raquo;</a>
        <?php endif; ?>
    </div>
<?php endif; ?>

<script>
// Toggle bulk department selection dropdown based on command action
function toggleBulkDept(val) {
    const wrap = document.getElementById('bulk_dept_wrap');
    if (val === 'assign') {
        wrap.style.display = 'inline-block';
    } else {
        wrap.style.display = 'none';
    }
}

// Select All check handler
document.getElementById('select-all').addEventListener('change', function() {
    const check boxes = document.querySelectorAll('input[name="selected_complaints[]"]');
    check boxes.forEach(box => {
        box.checked = this.checked;
    });
});
</script>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
