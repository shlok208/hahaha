<?php
// staff/update.php
// Department Staff Complaint updates with security cross-checks

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../db/connect.php';

// Access Control Gate
require_staff();

$user_id = $_SESSION['user_id'];
$page_title = "Log Grievance Updates";
$breadcrumbs = ["Staff Dashboard" => "/staff/dashboard.php", "Update Job" => ""];

$error = '';
$success = '';
$complaint_id = (int)($_GET['id'] ?? 0);

if ($complaint_id <= 0) {
    header("Location: /staff/dashboard.php");
    exit();
}

try {
    // 1. Fetch Staff Department Assignment details
    $stmt_dept = $pdo->prepare("SELECT department_id FROM staff_assignments WHERE user_id = ?");
    $stmt_dept->execute([$user_id]);
    $staff_dept_id = $stmt_dept->fetchColumn();
    
    if (!$staff_dept_id) {
        header("Location: /staff/dashboard.php");
        exit();
    }
    
    // 2. Fetch Complaint and verify department ownership
    $stmt_comp = $pdo->prepare("
        SELECT c.*, u.name as citizen_name, u.mobile as citizen_mobile 
        FROM complaints c 
        JOIN users u ON c.citizen_id = u.id 
        WHERE c.id = ?
    ");
    $stmt_comp->execute([$complaint_id]);
    $complaint = $stmt_comp->fetch();
    
    if (!$complaint) {
        header("Location: /staff/dashboard.php");
        exit();
    }
    
    // Privilege Escalation Prevention: Check if complaint is assigned to this staff's department
    if ((int)$complaint['department_id'] !== (int)$staff_dept_id) {
        // Mismatch - access denied
        ?>
        <!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8">
            <title>Unauthorized Job Update</title>
            <style>
                body { font-family: sans-serif; text-align: center; padding: 50px; background: #f8f9fa; }
                .box { background: white; border-radius: 4px; padding: 30px; box-shadow: 0 4px 10px rgba(0,0,0,0.1); border-left:5px solid #D0021B; max-width:500px; margin: auto; }
            </style>
        </head>
        <body>
            <div class="box">
                <h3 style="color:#D0021B;">Access Denied</h3>
                <p>This complaint is not assigned to your department. You are unauthorized to modify this file.</p>
                <a href="/staff/dashboard.php">Return to Dashboard</a>
            </div>
        </body>
        </html>
        <?php
        exit();
    }
    
    // 3. Fetch past logs
    $stmt_logs = $pdo->prepare("SELECT cl.*, u.name as actor_name FROM complaint_logs cl JOIN users u ON cl.done_by = u.id WHERE cl.complaint_id = ? ORDER BY cl.id DESC");
    $stmt_logs->execute([$complaint_id]);
    $logs = $stmt_logs->fetchAll();
    
} catch (PDOException $e) {
    $error = "Retrieval error: " . $e->getMessage();
}

// Process update post
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_update'])) {
    if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        $error = "CSRF Token Validation Failed.";
    } else {
        $new_status = sanitize($_POST['status'] ?? 'In Progress');
        $remarks = sanitize($_POST['remarks'] ?? '');
        
        if (empty($remarks)) {
            $error = "Remarks / Progress notes are required to file this update.";
        } else {
            // Process optional progress photo
            $photo_path = null;
            if (isset($_FILES['progress_photo']) && $_FILES['progress_photo']['error'] !== UPLOAD_ERR_NO_FILE) {
                $upload = upload_image($_FILES['progress_photo'], 'uploads/');
                if ($upload['status']) {
                    $photo_path = $upload['path'];
                } else {
                    $error = "Upload failed: " . $upload['error'];
                }
            }
            
            if (empty($error)) {
                try {
                    // Update complaint status
                    $stmt_upd = $pdo->prepare("UPDATE complaints SET status = ? WHERE id = ?");
                    $stmt_upd->execute([$new_status, $complaint_id]);
                    
                    // Insert log
                    $stmt_log = $pdo->prepare("INSERT INTO complaint_logs (complaint_id, action, remarks, photo_path, done_by) VALUES (?, ?, ?, ?, ?)");
                    $stmt_log->execute([
                        $complaint_id,
                        $new_status,
                        "Department technician update: " . $remarks,
                        $photo_path,
                        $user_id
                    ]);
                    
                    // Add reply record so citizen can see comments in thread
                    $stmt_rep = $pdo->prepare("INSERT INTO admin_replies (complaint_id, reply_text, photo_path, replied_by) VALUES (?, ?, ?, ?)");
                    $stmt_rep->execute([
                        $complaint_id,
                        "Update from technicians: " . $remarks,
                        $photo_path,
                        $user_id
                    ]);
                    
                    // Notify Citizen
                    add_notification($pdo, $complaint['citizen_id'], "Status Updated", "Your complaint {$complaint['ticket_id']} is now: {$new_status}.");
                    
                    // Email simulation
                    $stmt_cmail = $pdo->prepare("SELECT email FROM users WHERE id = ?");
                    $stmt_cmail->execute([$complaint['citizen_id']]);
                    $citizen_email = $stmt_cmail->fetchColumn();
                    if ($citizen_email) {
                        $subject = "CityCare Update - ticket " . $complaint['ticket_id'];
                        $body = "Dear Citizen,\n\nTechnicians in the department have updated your complaint {$complaint['ticket_id']}.\nStatus: {$new_status}\nNotes: {$remarks}\n\nTrack progress: http://localhost/track_complaint.php?ticket_id={$complaint['ticket_id']}";
                        log_simulated_email($pdo, $citizen_email, $subject, $body);
                    }
                    
                    $success = "Update logged successfully.";
                    // Reload details
                    header("Location: /staff/update.php?id=" . $complaint_id . "&success=1");
                    exit();
                } catch (PDOException $e) {
                    $error = "Failed to update record: " . $e->getMessage();
                }
            }
        }
    }
}

if (isset($_GET['success'])) {
    $success = "Update logged and citizen notified successfully.";
}

require_once __DIR__ . '/../includes/header.php';
?>

<div style="background: var(--white); padding: 1.5rem 2rem; border-radius: var(--radius); box-shadow: var(--shadow-sm); border-top: 3px solid var(--navy); margin-bottom: 2rem;">
    <h2 style="color:var(--navy); margin:0;">Job Update: <?php echo htmlspecialchars($complaint['ticket_id']); ?></h2>
    <span style="font-size:0.85rem; color:var(--text-muted); font-weight:600;">Log technical notes and status reports</span>
</div>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger"><span><?php echo $error; ?></span></div>
<?php endif; ?>

<?php if (!empty($success)): ?>
    <div class="alert alert-success"><span><?php echo $success; ?></span></div>
<?php endif; ?>

<div class="dashboard-grid">
    
    <!-- LEFT PANEL: TICKET INFO & LOG FORM -->
    <div style="background: var(--white); padding: 1.5rem; border-radius: var(--radius); box-shadow: var(--shadow-sm); border-top: 3px solid var(--saffron);">
        <h3 style="border-bottom:1px solid var(--border-color); padding-bottom:5px; margin-bottom:1rem; color:var(--navy);">Complaint Summary</h3>
        
        <table style="width: 100%; font-size: 0.85rem; margin-bottom: 2rem; border:none;">
            <tr style="background:none;"><td style="width:30%; font-weight:bold; border:none; padding:4px 0;">Citizen Name:</td><td style="border:none; padding:4px 0;"><?php echo htmlspecialchars($complaint['citizen_name']); ?></td></tr>
            <tr style="background:none;"><td style="font-weight:bold; border:none; padding:4px 0;">Category / Ward:</td><td style="border:none; padding:4px 0;"><strong><?php echo htmlspecialchars($complaint['category']); ?></strong> (<?php echo htmlspecialchars($complaint['sub_category']); ?>) in <strong><?php echo htmlspecialchars($complaint['ward']); ?></strong></td></tr>
            <tr style="background:none;"><td style="font-weight:bold; border:none; padding:4px 0;">Priority:</td><td style="border:none; padding:4px 0;">
                <span class="badge <?php echo $complaint['priority'] === 'Urgent' ? 'badge-priority-urgent' : 'badge-priority-normal'; ?>"><?php echo htmlspecialchars($complaint['priority']); ?></span>
            </td></tr>
            <tr style="background:none;"><td style="font-weight:bold; border:none; padding:4px 0;">Address:</td><td style="border:none; padding:4px 0;"><?php echo htmlspecialchars($complaint['address']); ?></td></tr>
            <tr style="background:none;"><td style="font-weight:bold; border:none; padding:4px 0;">Description:</td><td style="border:none; padding:4px 0; font-style:italic;"><?php echo htmlspecialchars($complaint['description']); ?></td></tr>
            <?php if ($complaint['photo_path']): ?>
                <tr style="background:none;"><td style="font-weight:bold; border:none; padding:4px 0;">Grievance Photo:</td><td style="border:none; padding:4px 0;">
                    <a href="/<?php echo htmlspecialchars($complaint['photo_path']); ?>" target="_blank">
                        <img src="/<?php echo htmlspecialchars($complaint['photo_path']); ?>" style="max-width:180px; border:1px solid #ddd; border-radius:4px; padding:2px;" alt="Job Photo">
                    </a>
                </td></tr>
            <?php endif; ?>
        </table>

        <!-- MAP EMBED -->
        <?php if ($complaint['latitude'] && $complaint['longitude']): ?>
            <div style="margin-bottom: 2rem;">
                <h4 style="margin-bottom: 8px; color: var(--navy);">🗺️ Location Coordinates</h4>
                <div style="width:100%; height:200px; border:1px solid var(--border-color); border-radius:4px; overflow:hidden; margin-bottom:5px;">
                    <iframe width="100%" height="100%" frameborder="0" scrolling="no" 
                            src="https://www.openstreetmap.org/export/embed.html?bbox=<?php echo $complaint['longitude']-0.0015; ?>%2C<?php echo $complaint['latitude']-0.0015; ?>%2C<?php echo $complaint['longitude']+0.0015; ?>%2C<?php echo $complaint['latitude']+0.0015; ?>&amp;layer=mapnik&amp;marker=<?php echo $complaint['latitude']; ?>%2C<?php echo $complaint['longitude']; ?>">
                    </iframe>
                </div>
                <span style="font-size:0.75rem; color:var(--text-muted);">
                    Coords: <?php echo htmlspecialchars($complaint['latitude']); ?>, <?php echo htmlspecialchars($complaint['longitude']); ?> | 
                    <a href="https://www.google.com/maps/search/?api=1&query=<?php echo $complaint['latitude']; ?>,<?php echo $complaint['longitude']; ?>" target="_blank" style="font-weight:bold; color:var(--saffron);">Open in Google Maps &raquo;</a>
                </span>
            </div>
        <?php endif; ?>

        <!-- LOG REMARKS FORM -->
        <div style="background-color: var(--bg-light); border: 1px solid var(--border-color); border-radius: var(--radius); padding: 20px;">
            <h4 style="color:var(--navy); margin-bottom:15px;">Add Status Update</h4>
            
            <form action="/staff/update.php?id=<?php echo $complaint_id; ?>" method="POST" enctype="multipart/form-data">
                <?php echo csrf_field(); ?>
                
                <div class="form-group">
                    <label for="status">Modify status</label>
                    <select id="status" name="status" class="form-control" required>
                        <option value="In Progress" <?php echo $complaint['status'] === 'In Progress' ? 'selected' : ''; ?>>In Progress</option>
                        <option value="Resolved" <?php echo $complaint['status'] === 'Resolved' ? 'selected' : ''; ?>>Resolved</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="remarks">Technician Remarks / Progress notes *</label>
                    <textarea id="remarks" name="remarks" class="form-control" rows="4" placeholder="Detail action taken, e.g. technician dispatched, wire replaced, cleaning completed..." required></textarea>
                </div>

                <div class="form-group">
                    <label for="progress_photo">Attach Progress / Resolution Photograph</label>
                    <input type="file" id="progress_photo" name="progress_photo" class="form-control" accept="image/jpeg, image/png">
                    <span style="font-size: 0.75rem; color: var(--text-muted);">Optional. JPG/PNG up to 2MB.</span>
                </div>

                <div class="btn-group" style="margin-top:1rem;">
                    <button type="submit" name="save_update" class="btn btn-accent">Submit Update</button>
                    <a href="/staff/dashboard.php" class="btn btn-secondary">Back to Queue</a>
                </div>
            </form>
        </div>
    </div>

    <!-- RIGHT PANEL: LOGS HISTORY -->
    <div class="side-panel">
        <h3 style="color:var(--navy); margin-bottom:15px; border-bottom:1px solid var(--border-color); padding-bottom:5px;">Timeline log</h3>
        
        <?php if (empty($logs)): ?>
            <p style="font-size:0.8rem; color:var(--text-muted);">No timeline logs available.</p>
        <?php else: ?>
            <div style="display:flex; flex-direction:column; gap:12px;">
                <?php foreach ($logs as $l): ?>
                    <div style="background:var(--bg-light); border:1px solid var(--border-color); padding:10px; border-radius:4px; font-size:0.8rem;">
                        <div style="display:flex; justify-content:space-between; font-weight:bold; margin-bottom:3px; color:var(--navy);">
                            <span><?php echo htmlspecialchars($l['action']); ?></span>
                            <span style="font-size:0.7rem; color:var(--text-muted);"><?php echo date('d-m-Y', strtotime($l['done_at'])); ?></span>
                        </div>
                        <p style="color:#555; line-height:1.4; margin-bottom:3px;"><?php echo htmlspecialchars($l['remarks']); ?></p>
                        <span style="font-size:0.7rem; color:var(--text-muted);">By: <?php echo htmlspecialchars($l['actor_name']); ?></span>
                        <?php if ($l['photo_path']): ?>
                            <div style="margin-top:3px;">
                                <a href="/<?php echo htmlspecialchars($l['photo_path']); ?>" target="_blank" style="font-weight:bold; color:var(--saffron); font-size:0.75rem;">View Action Attachment</a>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
