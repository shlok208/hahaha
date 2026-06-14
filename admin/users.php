<?php
// admin/users.php
// User Management Console (Citizens / Staff activation & promotions)

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../db/connect.php';

// Access Control Gate
require_admin();

$page_title = "Manage Portal Users";
$breadcrumbs = ["Admin Dashboard" => "/admin/dashboard.php", "Users" => ""];

$error = '';
$success = '';

// Handle Status Toggling
if (isset($_GET['toggle_status']) && isset($_GET['id'])) {
    $user_id = (int)$_GET['id'];
    $new_status = sanitize($_GET['toggle_status']);
    
    if ($user_id === (int)$_SESSION['user_id']) {
        $error = "You cannot deactivate your own active administrator account.";
    } elseif ($new_status !== 'active' && $new_status !== 'inactive') {
        $error = "Invalid status configuration.";
    } else {
        try {
            $stmt = $pdo->prepare("UPDATE users SET status = ? WHERE id = ?");
            $stmt->execute([$new_status, $user_id]);
            $success = "User status updated successfully to '{$new_status}'.";
        } catch (PDOException $e) {
            $error = "Failed to update user status: " . $e->getMessage();
        }
    }
}

// Handle Promotion to Staff
if (isset($_GET['promote_id'])) {
    $user_id = (int)$_GET['promote_id'];
    try {
        // Find if user exists
        $stmt_chk = $pdo->prepare("SELECT name, user_type FROM users WHERE id = ?");
        $stmt_chk->execute([$user_id]);
        $user = $stmt_chk->fetch();
        
        if ($user) {
            if ($user['user_type'] === 'citizen') {
                // Update role
                $stmt_upd = $pdo->prepare("UPDATE users SET user_type = 'staff' WHERE id = ?");
                $stmt_upd->execute([$user_id]);
                
                // Assign to first department automatically to prevent staff dashboard errors
                $dept_id = $pdo->query("SELECT id FROM departments LIMIT 1")->fetchColumn();
                if ($dept_id) {
                    $stmt_assign = $pdo->prepare("INSERT INTO staff_assignments (user_id, department_id) VALUES (?, ?) 
                                                  ON DUPLICATE KEY UPDATE department_id = VALUES(department_id)");
                    $stmt_assign->execute([$user_id, $dept_id]);
                }
                
                $success = "Citizen '{$user['name']}' successfully promoted to Municipal Staff.";
            } else {
                $error = "User is already a staff member or administrator.";
            }
        } else {
            $error = "Target user account not found.";
        }
    } catch (PDOException $e) {
        $error = "Promotion handler failed: " . $e->getMessage();
    }
}

// Fetch all citizens and staff (Exclude current admin)
$users = [];
try {
    $users = $pdo->query("
        SELECT u.*, sa.department_id, d.name as dept_name 
        FROM users u 
        LEFT JOIN staff_assignments sa ON u.id = sa.user_id 
        LEFT JOIN departments d ON sa.department_id = d.id 
        WHERE u.id != {$_SESSION['user_id']}
        ORDER BY u.user_type ASC, u.name ASC
    ")->fetchAll();
} catch (PDOException $e) {
    $users = [];
}
?>

<?php require_once __DIR__ . '/../includes/header.php'; ?>

<div style="background: var(--white); padding: 1.5rem 2rem; border-radius: var(--radius); box-shadow: var(--shadow-sm); border-top: 3px solid var(--navy); margin-bottom: 2rem;">
    <h2 style="color:var(--navy); margin:0;">User Profile Directory</h2>
    <span style="font-size:0.85rem; color:var(--text-muted); font-weight:600;">Citizen lists, administrative promotions, and locks</span>
</div>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger"><span><?php echo $error; ?></span></div>
<?php endif; ?>

<?php if (!empty($success)): ?>
    <div class="alert alert-success"><span><?php echo $success; ?></span></div>
<?php endif; ?>

<div style="background: var(--white); padding: 1.5rem; border-radius: var(--radius); box-shadow: var(--shadow-sm); border-top: 3px solid var(--saffron);">
    <h3 style="margin-bottom:1rem; color:var(--navy);">Registered Citizens & Employees</h3>
    
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Email Address</th>
                    <th>Mobile</th>
                    <th>Zone Ward</th>
                    <th>User Role</th>
                    <th>Account Status</th>
                    <th>Allocated Work Dept</th>
                    <th>Action Controls</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($users)): ?>
                    <tr><td colspan="8" style="text-align:center;">No other users registered in the system.</td></tr>
                <?php else: ?>
                    <?php foreach ($users as $u): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($u['name']); ?></strong></td>
                            <td><?php echo htmlspecialchars($u['email']); ?></td>
                            <td><?php echo htmlspecialchars($u['mobile']); ?></td>
                            <td><?php echo htmlspecialchars($u['ward']); ?></td>
                            <td>
                                <span style="font-weight:700; font-size:0.8rem; text-transform:uppercase; color: <?php echo $u['user_type'] === 'staff' ? 'var(--saffron)' : 'var(--navy)'; ?>;">
                                    <?php echo htmlspecialchars($u['user_type']); ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge <?php echo $u['status'] === 'active' ? 'badge-resolved' : 'badge-pending'; ?>">
                                    <?php echo htmlspecialchars($u['status']); ?>
                                </span>
                            </td>
                            <td><?php echo htmlspecialchars($u['dept_name'] ?? 'None'); ?></td>
                            <td>
                                <div class="btn-group">
                                    <?php if ($u['status'] === 'active'): ?>
                                        <a href="/admin/users.php?toggle_status=inactive&id=<?php echo $u['id']; ?>" class="btn btn-secondary btn-sm" style="font-size:0.7rem; padding:4px 8px; border-color:var(--red); color:var(--red);" onclick="return confirm('Are you sure you want to deactivate this account?');">Deactivate</a>
                                    <?php else: ?>
                                        <a href="/admin/users.php?toggle_status=active&id=<?php echo $u['id']; ?>" class="btn btn-secondary btn-sm" style="font-size:0.7rem; padding:4px 8px; border-color:var(--green); color:var(--green);">Activate</a>
                                    <?php endif; ?>
                                    
                                    <?php if ($u['user_type'] === 'citizen'): ?>
                                        <a href="/admin/users.php?promote_id=<?php echo $u['id']; ?>" class="btn btn-secondary btn-sm" style="font-size:0.7rem; padding:4px 8px; border-color:var(--navy); color:var(--navy);" onclick="return confirm('Promote citizen to department staff?');">Promote to Staff</a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
