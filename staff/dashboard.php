<?php
// staff/dashboard.php
// Municipal Staff Department Work Queue Dashboard

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../db/connect.php';

// Access Control Gate
require_staff();

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];

$page_title = "Staff Grievance Desk";
$breadcrumbs = ["Staff Dashboard" => ""];

$error = '';
$dept_id = null;
$dept_name = '';
$complaints = [];

try {
    // 1. Fetch Staff Department Assignment details
    $stmt_dept = $pdo->prepare("SELECT sa.department_id, d.name FROM staff_assignments sa JOIN departments d ON sa.department_id = d.id WHERE sa.user_id = ?");
    $stmt_dept->execute([$user_id]);
    $dept_info = $stmt_dept->fetch();
    
    if ($dept_info) {
        $dept_id = $dept_info['department_id'];
        $dept_name = $dept_info['name'];
        
        // 2. Query complaints assigned to this department
        $stmt_jobs = $pdo->prepare("SELECT c.*, u.name as citizen_name FROM complaints c JOIN users u ON c.citizen_id = u.id WHERE c.department_id = ? ORDER BY c.id DESC");
        $stmt_jobs->execute([$dept_id]);
        $complaints = $stmt_jobs->fetchAll();
    } else {
        $error = "Warning: You are currently on the administrative bench. You must be allocated to an active department (Road, Sanitation, etc.) by the Administrator before managing jobs.";
    }
} catch (PDOException $e) {
    $error = "Failed to query database queue: " . $e->getMessage();
}
?>

<?php require_once __DIR__ . '/../includes/header.php'; ?>

<div class="welcome-banner" style="border-left-color: var(--saffron);">
    <div>
        <h2 style="margin:0; font-size:1.3rem; color:var(--navy);">Department Grievance Queue</h2>
        <span style="font-size:0.85rem; color:var(--text-muted); font-weight:700;">
            Logged in as: <strong><?php echo htmlspecialchars($user_name); ?></strong> | Department: 
            <span style="color:var(--saffron);"><?php echo htmlspecialchars($dept_name ?: 'Awaiting Allocation'); ?></span>
        </span>
    </div>
</div>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger" style="margin-top: 15px;">
        <span><?php echo $error; ?></span>
    </div>
<?php endif; ?>

<?php if ($dept_id): ?>
    <div style="background: var(--white); padding: 1.5rem; border-radius: var(--radius); box-shadow: var(--shadow-sm); border-top: 3px solid var(--navy); margin-top: 1.5rem;">
        <h3 style="margin-bottom:1rem; color:var(--navy);">Assigned Ticket Workload</h3>
        
        <?php if (empty($complaints)): ?>
            <p style="text-align:center; padding: 2rem; color:var(--text-muted);">No grievances currently assigned to your department queue.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Ticket ID</th>
                            <th>Citizen</th>
                            <th>Topic Category</th>
                            <th>Priority</th>
                            <th>Status</th>
                            <th>Date Filed</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($complaints as $c): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($c['ticket_id']); ?></strong></td>
                                <td><?php echo htmlspecialchars($c['citizen_name']); ?><br><span style="font-size:0.75rem; color:var(--text-muted);">Ward: <?php echo htmlspecialchars($c['ward']); ?></span></td>
                                <td><?php echo htmlspecialchars($c['category']); ?><br><span style="font-size:0.75rem; color:var(--text-muted);"><?php echo htmlspecialchars($c['sub_category']); ?></span></td>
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
                                <td><?php echo date('d-m-Y', strtotime($c['created_at'])); ?></td>
                                <td>
                                    <a href="/staff/update.php?id=<?php echo $c['id']; ?>" class="btn btn-accent btn-sm" style="font-size:0.75rem; padding:4px 8px; font-weight:700;">Update Status</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
