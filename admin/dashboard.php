<?php
// admin/dashboard.php
// Administrator Dashboard

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../db/connect.php';

// Access Control Gate
require_admin();

$page_title = "Admin Control Center";
$breadcrumbs = ["Admin Dashboard" => ""];

$error = '';
$success = '';

// Handle quick assign posting
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['quick_assign'])) {
    if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        $error = "CSRF Token Validation Failed.";
    } else {
        $complaint_id = (int)$_POST['complaint_id'];
        $dept_id = (int)$_POST['department_id'];
        
        try {
            // Fetch complaint info
            $stmt_info = $pdo->prepare("SELECT ticket_id, category FROM complaints WHERE id = ?");
            $stmt_info->execute([$complaint_id]);
            $comp_info = $stmt_info->fetch();
            
            if ($comp_info) {
                // Update complaint
                $stmt_upd = $pdo->prepare("UPDATE complaints SET department_id = ?, status = 'In Progress' WHERE id = ?");
                $stmt_upd->execute([$dept_id, $complaint_id]);
                
                // Get department name
                $stmt_dname = $pdo->prepare("SELECT name FROM departments WHERE id = ?");
                $stmt_dname->execute([$dept_id]);
                $dept_name = $stmt_dname->fetchColumn();
                
                // Insert log
                $stmt_log = $pdo->prepare("INSERT INTO complaint_logs (complaint_id, action, remarks, done_by) VALUES (?, 'Assigned to Department', ?, ?)");
                $stmt_log->execute([$complaint_id, "Ticket assigned to {$dept_name} Department. Status marked In Progress.", $_SESSION['user_id']]);
                
                // Fetch citizen ID to notify them
                $stmt_cit = $pdo->prepare("SELECT citizen_id FROM complaints WHERE id = ?");
                $stmt_cit->execute([$complaint_id]);
                $citizen_id = $stmt_cit->fetchColumn();
                
                add_notification($pdo, $citizen_id, "Department Assigned", "Your complaint {$comp_info['ticket_id']} has been assigned to the {$dept_name} Department.");
                
                $success = "Ticket {$comp_info['ticket_id']} assigned to {$dept_name} Department.";
            }
        } catch (PDOException $e) {
            $error = "Assignment update failed: " . $e->getMessage();
        }
    }
}

// 1. Fetch Stats Counters
try {
    $total_tickets = $pdo->query("SELECT COUNT(*) FROM complaints")->fetchColumn();
    $pending_tickets = $pdo->query("SELECT COUNT(*) FROM complaints WHERE status = 'Pending'")->fetchColumn();
    $progress_tickets = $pdo->query("SELECT COUNT(*) FROM complaints WHERE status = 'In Progress'")->fetchColumn();
    $resolved_tickets = $pdo->query("SELECT COUNT(*) FROM complaints WHERE status IN ('Resolved', 'Closed')")->fetchColumn();
    
    // SLA Overdue check: Garbage complaints > 24 hours OR other complaints > 7 days
    $overdue_tickets = $pdo->query("
        SELECT COUNT(*) FROM complaints 
        WHERE status NOT IN ('Resolved', 'Closed') 
        AND (
            (category = 'Garbage Collection' AND created_at <= DATE_SUB(NOW(), INTERVAL 1 DAY))
            OR
            (created_at <= DATE_SUB(NOW(), INTERVAL 7 DAY))
        )
    ")->fetchColumn();
} catch (PDOException $e) {
    // defaults if queries fail
    $total_tickets = $pending_tickets = $progress_tickets = $resolved_tickets = $overdue_tickets = 0;
}

// 2. Fetch Chart Data: Category Grid
$cat_chart_data = [];
try {
    $stmt_cats = $pdo->query("SELECT category, COUNT(*) as qty FROM complaints GROUP BY category");
    while ($row = $stmt_cats->fetch()) {
        $cat_chart_data[$row['category']] = (int)$row['qty'];
    }
} catch (PDOException $e) {
    $cat_chart_data = ["Sample Road" => 5, "Sample Sanitation" => 3];
}

// 3. Fetch Chart Data: Daily Submissions last 30 days
$daily_chart_data = [];
try {
    // Generate dates for last 10 days instead of 30 for cleaner visual representation on standard canvas width
    $stmt_days = $pdo->query("
        SELECT DATE(created_at) as submit_date, COUNT(*) as qty 
        FROM complaints 
        WHERE created_at >= DATE_SUB(NOW(), INTERVAL 10 DAY) 
        GROUP BY DATE(created_at) 
        ORDER BY submit_date ASC
    ");
    while ($row = $stmt_days->fetch()) {
        $daily_chart_data[$row['submit_date']] = (int)$row['qty'];
    }
} catch (PDOException $e) {
    $daily_chart_data = [date('Y-m-d') => 1];
}

// 4. Fetch Workload Summary Table
$workload = [];
try {
    $workload = $pdo->query("
        SELECT d.id, d.name, d.code,
               (SELECT COUNT(*) FROM staff_assignments sa WHERE sa.department_id = d.id) as staff_count,
               (SELECT COUNT(*) FROM complaints c WHERE c.department_id = d.id) as total_jobs,
               (SELECT COUNT(*) FROM complaints c WHERE c.department_id = d.id AND c.status = 'Pending') as pending_jobs,
               (SELECT COUNT(*) FROM complaints c WHERE c.department_id = d.id AND c.status = 'In Progress') as progress_jobs,
               (SELECT COUNT(*) FROM complaints c WHERE c.department_id = d.id AND c.status IN ('Resolved', 'Closed')) as resolved_jobs
        FROM departments d
        ORDER BY total_jobs DESC
    ")->fetchAll();
} catch (PDOException $e) {
    $workload = [];
}

// 5. Fetch Recent Complaints for Assigning (last 5 complaints)
$recent_complaints = [];
try {
    $recent_complaints = $pdo->query("
        SELECT c.*, u.name as citizen_name 
        FROM complaints c 
        JOIN users u ON c.citizen_id = u.id 
        ORDER BY c.id DESC 
        LIMIT 5
    ")->fetchAll();
} catch (PDOException $e) {
    $recent_complaints = [];
}

// 6. Fetch Departments list for assignments dropdown
$departments = [];
try {
    $departments = $pdo->query("SELECT id, name FROM departments")->fetchAll();
} catch (PDOException $e) {
    $departments = [];
}

require_once __DIR__ . '/../includes/header.php';
?>

<div style="background: var(--white); padding: 1.5rem 2rem; border-radius: var(--radius); box-shadow: var(--shadow-sm); border-top: 3px solid var(--navy); margin-bottom: 2rem;">
    <h2 style="color:var(--navy); margin:0;">CityCare Dashboard Overview</h2>
    <span style="font-size:0.85rem; color:var(--text-muted); font-weight:600;">System Administrator Role Console</span>
</div>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger"><span><?php echo $error; ?></span></div>
<?php endif; ?>

<?php if (!empty($success)): ?>
    <div class="alert alert-success"><span><?php echo $success; ?></span></div>
<?php endif; ?>

<!-- Stats Blocks -->
<section class="stats-bar">
    <div class="stat-card">
        <span class="stat-label">Total Grievances</span>
        <div class="stat-number"><?php echo $total_tickets; ?></div>
    </div>
    <div class="stat-card pending-border">
        <span class="stat-label">Pending Review</span>
        <div class="stat-number" style="color:var(--red);"><?php echo $pending_tickets; ?></div>
    </div>
    <div class="stat-card saffron-border">
        <span class="stat-label">In Progress</span>
        <div class="stat-number" style="color:var(--saffron);"><?php echo $progress_tickets; ?></div>
    </div>
    <div class="stat-card resolved-border">
        <span class="stat-label">Resolved / Closed</span>
        <div class="stat-number" style="color:var(--green);"><?php echo $resolved_tickets; ?></div>
    </div>
    <div class="stat-card" style="border-top-color: #D0021B; background: #ffebee;">
        <span class="stat-label" style="color:#D0021B;">SLA OVERDUE</span>
        <div class="stat-number" style="color:#D0021B; font-weight: 900;"><?php echo $overdue_tickets; ?></div>
    </div>
</section>

<!-- Canvas Chart Grid (Custom Rendering) -->
<section class="charts-grid">
    <div class="chart-card">
        <h4>Complaints By Category</h4>
        <div class="canvas-container">
            <canvas id="categoryChart" width="450" height="250"></canvas>
        </div>
    </div>
    <div class="chart-card">
        <h4>Submissions Timeline</h4>
        <div class="canvas-container">
            <canvas id="dailyChart" width="450" height="250"></canvas>
        </div>
    </div>
</section>

<!-- Recent Complaints & Quick Assign -->
<section style="background: var(--white); padding: 1.5rem; border-radius: var(--radius); box-shadow: var(--shadow-sm); border-top: 3px solid var(--saffron); margin-bottom: 2rem;">
    <h3 style="margin-bottom:1rem; color:var(--navy);">Incoming Grievances & Quick Assignment Queue</h3>
    
    <?php if (empty($recent_complaints)): ?>
        <p style="color:var(--text-muted); text-align:center; padding: 1rem;">No recent grievances filed.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Ticket ID</th>
                        <th>Citizen</th>
                        <th>Grievance Topic</th>
                        <th>Priority</th>
                        <th>Assign Department</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recent_complaints as $c): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($c['ticket_id']); ?></strong></td>
                            <td><?php echo htmlspecialchars($c['citizen_name']); ?><br><span style="font-size:0.75rem; color:var(--text-muted);">Ward: <?php echo htmlspecialchars($c['ward']); ?></span></td>
                            <td><?php echo htmlspecialchars($c['category']); ?><br><span style="font-size:0.75rem; color:var(--text-muted);"><?php echo htmlspecialchars($c['sub_category']); ?></span></td>
                            <td>
                                <?php 
                                    $p_cls = $c['priority'] === 'Urgent' ? 'badge-priority-urgent' : 'badge-priority-normal';
                                ?>
                                <span class="badge <?php echo $p_cls; ?>"><?php echo htmlspecialchars($c['priority']); ?></span>
                            </td>
                            <td>
                                <?php if ($c['status'] === 'Pending'): ?>
                                    <form action="/admin/dashboard.php" method="POST" id="assign-form-<?php echo $c['id']; ?>">
                                        <?php echo csrf_field(); ?>
                                        <input type="hidden" name="complaint_id" value="<?php echo $c['id']; ?>">
                                        <label for="dept-select-<?php echo $c['id']; ?>" style="display:none;">Dept</label>
                                        <select id="dept-select-<?php echo $c['id']; ?>" name="department_id" class="form-control" style="padding: 4px 8px; font-size: 0.8rem; width: auto;" required>
                                            <option value="">-- Choose Dept --</option>
                                            <?php foreach ($departments as $d): ?>
                                                <option value="<?php echo $d['id']; ?>"><?php echo htmlspecialchars($d['name']); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <input type="hidden" name="quick_assign" value="1">
                                    </form>
                                <?php else: ?>
                                    <?php 
                                        // find dept name
                                        $dname = '';
                                        foreach ($departments as $d) {
                                            if ($d['id'] == $c['department_id']) $dname = $d['name'];
                                        }
                                        echo '<span style="font-size:0.85rem; font-weight:600; color:var(--green);">' . htmlspecialchars($dname) . '</span>';
                                    ?>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($c['status'] === 'Pending'): ?>
                                    <button type="submit" form="assign-form-<?php echo $c['id']; ?>" class="btn btn-secondary btn-sm" style="font-size: 0.75rem; padding: 4px 8px;">Assign</button>
                                <?php else: ?>
                                    <a href="/admin/reply.php?id=<?php echo $c['id']; ?>" class="btn btn-secondary btn-sm" style="font-size:0.75rem; padding:4px 8px;">View Details</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div style="text-align: right;">
            <a href="/admin/complaints.php" class="btn btn-secondary" style="font-size: 0.85rem;">View All Complaints &raquo;</a>
        </div>
    <?php endif; ?>
</section>

<!-- Department workload grid -->
<section style="background: var(--white); padding: 1.5rem; border-radius: var(--radius); box-shadow: var(--shadow-sm); border-top: 3px solid var(--navy); margin-bottom: 2rem;">
    <h3 style="margin-bottom:1rem; color:var(--navy);">Department Workload & Performance Summary</h3>
    
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Department Name</th>
                    <th>Staff Assigned</th>
                    <th>Total Tickets Assigned</th>
                    <th>Pending Tickets</th>
                    <th>In Progress Tickets</th>
                    <th>Resolved / Closed</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($workload as $wl): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($wl['name']); ?></strong> (<?php echo htmlspecialchars($wl['code']); ?>)</td>
                        <td><?php echo htmlspecialchars($wl['staff_count']); ?> Officer(s)</td>
                        <td><span style="font-weight:700; color:var(--navy);"><?php echo htmlspecialchars($wl['total_jobs']); ?></span></td>
                        <td><span style="font-weight:700; color:var(--red);"><?php echo htmlspecialchars($wl['pending_jobs']); ?></span></td>
                        <td><span style="font-weight:700; color:var(--saffron);"><?php echo htmlspecialchars($wl['progress_jobs']); ?></span></td>
                        <td><span style="font-weight:700; color:var(--green);"><?php echo htmlspecialchars($wl['resolved_jobs']); ?></span></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<!-- Trigger dynamic canvas charting using custom functions built in main.js -->
<script>
document.addEventListener("DOMContentLoaded", function() {
    // Fetch PHP data injected
    const categoryData = <?php echo json_encode($cat_chart_data); ?>;
    const dailyData = <?php echo json_encode($daily_chart_data); ?>;
    
    // Render
    renderAdminCharts(categoryData, dailyData);
});
</script>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
