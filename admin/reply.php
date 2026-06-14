<?php
// admin/reply.php
// View Grievance Details & Post Administrative Replies

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../db/connect.php';

// Access Gate
require_admin();

$page_title = "Update Grievance Details";
$breadcrumbs = ["Admin Dashboard" => "/admin/dashboard.php", "Complaints" => "/admin/complaints.php", "Update" => ""];

$error = '';
$success = '';
$complaint_id = (int)($_GET['id'] ?? 0);

if ($complaint_id <= 0) {
    header("Location: /admin/complaints.php");
    exit();
}

// Handle Update Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_reply'])) {
    if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        $error = "CSRF Token Validation Failed.";
    } else {
        $new_status = sanitize($_POST['status'] ?? 'Pending');
        $reply_text = sanitize($_POST['reply_text'] ?? '');
        $new_dept = $_POST['department_id'] !== '' ? (int)$_POST['department_id'] : null;
        
        if (empty($reply_text)) {
            $error = "A response message is required to update this ticket.";
        } else {
            // Process optional resolution photo
            $photo_path = null;
            if (isset($_FILES['resolution_photo']) && $_FILES['resolution_photo']['error'] !== UPLOAD_ERR_NO_FILE) {
                $upload = upload_image($_FILES['resolution_photo'], 'uploads/');
                if ($upload['status']) {
                    $photo_path = $upload['path'];
                } else {
                    $error = "Resolution Photo upload failed: " . $upload['error'];
                }
            }
            
            if (empty($error)) {
                try {
                    // Update complaint status & department
                    $stmt_upd = $pdo->prepare("UPDATE complaints SET status = ?, department_id = ? WHERE id = ?");
                    $stmt_upd->execute([$new_status, $new_dept, $complaint_id]);
                    
                    // Log Action
                    $stmt_log = $pdo->prepare("INSERT INTO complaint_logs (complaint_id, action, remarks, photo_path, done_by) VALUES (?, ?, ?, ?, ?)");
                    $stmt_log->execute([
                        $complaint_id,
                        $new_status,
                        "Status updated to '{$new_status}'. Remark: {$reply_text}",
                        $photo_path,
                        $_SESSION['user_id']
                    ]);
                    
                    // Insert Admin Reply
                    $stmt_rep = $pdo->prepare("INSERT INTO admin_replies (complaint_id, reply_text, photo_path, replied_by) VALUES (?, ?, ?, ?)");
                    $stmt_rep->execute([
                        $complaint_id,
                        $reply_text,
                        $photo_path,
                        $_SESSION['user_id']
                    ]);
                    
                    // Get Citizen details
                    $stmt_cit = $pdo->prepare("SELECT ticket_id, citizen_id FROM complaints WHERE id = ?");
                    $stmt_cit->execute([$complaint_id]);
                    $comp = $stmt_cit->fetch();
                    
                    // Notify Citizen
                    add_notification($pdo, $comp['citizen_id'], "Grievance Update", "Your complaint {$comp['ticket_id']} has been updated to status: {$new_status}.");
                    
                    // Email Simulator
                    $stmt_cmail = $pdo->prepare("SELECT email FROM users WHERE id = ?");
                    $stmt_cmail->execute([$comp['citizen_id']]);
                    $citizen_email = $stmt_cmail->fetchColumn();
                    if ($citizen_email) {
                        $subject = "CityCare Update - ticket " . $comp['ticket_id'];
                        $body = "Dear Citizen,\n\nYour complaint {$comp['ticket_id']} status has been updated to: '{$new_status}'.\nOfficer Remarks: {$reply_text}\n\nTrack progress: http://localhost/track_complaint.php?ticket_id={$comp['ticket_id']}";
                        log_simulated_email($pdo, $citizen_email, $subject, $body);
                    }
                    
                    $success = "Complaint updated successfully.";
                } catch (PDOException $e) {
                    $error = "Failed to submit updates: " . $e->getMessage();
                }
            }
        }
    }
}

// Fetch Complaint details
try {
    $stmt = $pdo->prepare("
        SELECT c.*, u.name as citizen_name, u.mobile as citizen_mobile, u.email as citizen_email, d.name as dept_name 
        FROM complaints c 
        JOIN users u ON c.citizen_id = u.id 
        LEFT JOIN departments d ON c.department_id = d.id 
        WHERE c.id = ?
    ");
    $stmt->execute([$complaint_id]);
    $complaint = $stmt->fetch();
    
    if (!$complaint) {
        header("Location: /admin/complaints.php");
        exit();
    }
    
    // Fetch departments
    $departments = $pdo->query("SELECT id, name FROM departments")->fetchAll();
    
    // Fetch logs
    $stmt_logs = $pdo->prepare("SELECT cl.*, u.name as actor_name, u.user_type as actor_role FROM complaint_logs cl JOIN users u ON cl.done_by = u.id WHERE cl.complaint_id = ? ORDER BY cl.id DESC");
    $stmt_logs->execute([$complaint_id]);
    $logs = $stmt_logs->fetchAll();
} catch (PDOException $e) {
    $error = "Retrieval error: " . $e->getMessage();
}
?>

<?php require_once __DIR__ . '/../includes/header.php'; ?>

<div style="background: var(--white); padding: 1.5rem 2rem; border-radius: var(--radius); box-shadow: var(--shadow-sm); border-top: 3px solid var(--navy); margin-bottom: 2rem;">
    <h2 style="color:var(--navy); margin:0;">Grievance Ticket: <?php echo htmlspecialchars($complaint['ticket_id']); ?></h2>
    <span style="font-size:0.85rem; color:var(--text-muted); font-weight:600;">Status Updates & official response form</span>
</div>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger"><span><?php echo $error; ?></span></div>
<?php endif; ?>

<?php if (!empty($success)): ?>
    <div class="alert alert-success"><span><?php echo $success; ?></span></div>
<?php endif; ?>

<div class="dashboard-grid">
    
    <!-- LEFT COMPLAINT DETAIL & UPDATE FORM -->
    <div style="background: var(--white); padding: 1.5rem; border-radius: var(--radius); box-shadow: var(--shadow-sm); border-top: 3px solid var(--saffron);">
        <h3 style="border-bottom:1px solid var(--border-color); padding-bottom:5px; margin-bottom:1rem; color:var(--navy);">Grievance details</h3>
        
        <table style="width: 100%; font-size: 0.85rem; margin-bottom: 2rem; border: none;">
            <tr style="background: none;"><td style="width:30%; font-weight:bold; border:none; padding:4px 0;">Citizen Name:</td><td style="border:none; padding:4px 0;"><?php echo htmlspecialchars($complaint['citizen_name']); ?> (Mobile: <?php echo htmlspecialchars($complaint['citizen_mobile']); ?>)</td></tr>
            <tr style="background: none;"><td style="font-weight:bold; border:none; padding:4px 0;">Citizen Email:</td><td style="border:none; padding:4px 0;"><?php echo htmlspecialchars($complaint['citizen_email']); ?></td></tr>
            <tr style="background: none;"><td style="font-weight:bold; border:none; padding:4px 0;">Category / Ward:</td><td style="border:none; padding:4px 0;"><strong><?php echo htmlspecialchars($complaint['category']); ?></strong> (<?php echo htmlspecialchars($complaint['sub_category']); ?>) in <strong><?php echo htmlspecialchars($complaint['ward']); ?></strong></td></tr>
            <tr style="background: none;"><td style="font-weight:bold; border:none; padding:4px 0;">Grievance Priority:</td><td style="border:none; padding:4px 0;">
                <span class="badge <?php echo $complaint['priority'] === 'Urgent' ? 'badge-priority-urgent' : 'badge-priority-normal'; ?>"><?php echo htmlspecialchars($complaint['priority']); ?></span>
            </td></tr>
            <tr style="background: none;"><td style="font-weight:bold; border:none; padding:4px 0;">Current Status:</td><td style="border:none; padding:4px 0;">
                <?php 
                    $badge_class = 'badge-pending';
                    if ($complaint['status'] === 'In Progress') $badge_class = 'badge-progress';
                    elseif ($complaint['status'] === 'Resolved') $badge_class = 'badge-resolved';
                    elseif ($complaint['status'] === 'Closed') $badge_class = 'badge-closed';
                ?>
                <span class="badge <?php echo $badge_class; ?>"><?php echo htmlspecialchars($complaint['status']); ?></span>
            </td></tr>
            <tr style="background: none;"><td style="font-weight:bold; border:none; padding:4px 0;">Address Filed:</td><td style="border:none; padding:4px 0;"><?php echo htmlspecialchars($complaint['address']); ?></td></tr>
            <tr style="background: none;"><td style="font-weight:bold; border:none; padding:4px 0;">Description:</td><td style="border:none; padding:4px 0; font-style:italic;"><?php echo htmlspecialchars($complaint['description']); ?></td></tr>
            <?php if ($complaint['photo_path']): ?>
                <tr style="background: none;"><td style="font-weight:bold; border:none; padding:4px 0;">Uploaded Photo:</td><td style="border:none; padding:4px 0;">
                    <a href="/<?php echo htmlspecialchars($complaint['photo_path']); ?>" target="_blank">
                        <img src="/<?php echo htmlspecialchars($complaint['photo_path']); ?>" style="max-width:200px; border:1px solid #ddd; padding:2px; border-radius:4px;" alt="Grievance Image">
                    </a>
                </td></tr>
            <?php endif; ?>
        </table>

        <!-- GPS MAP EMBED -->
        <?php if ($complaint['latitude'] && $complaint['longitude']): ?>
            <div style="margin-bottom: 2rem;">
                <h4 style="margin-bottom: 8px; color: var(--navy);">🗺️ Geotagged Satellite Map</h4>
                <!-- OpenStreetMap Free iframe embed -->
                <div style="width:100%; height:250px; border:1px solid var(--border-color); border-radius:4px; overflow:hidden; margin-bottom:5px;">
                    <iframe width="100%" height="100%" frameborder="0" scrolling="no" marginheight="0" marginwidth="0" 
                            src="https://www.openstreetmap.org/export/embed.html?bbox=<?php echo $complaint['longitude']-0.002; ?>%2C<?php echo $complaint['latitude']-0.002; ?>%2C<?php echo $complaint['longitude']+0.002; ?>%2C<?php echo $complaint['latitude']+0.002; ?>&amp;layer=mapnik&amp;marker=<?php echo $complaint['latitude']; ?>%2C<?php echo $complaint['longitude']; ?>">
                    </iframe>
                </div>
                <span style="font-size:0.75rem; color:var(--text-muted);">
                    Coords: <?php echo htmlspecialchars($complaint['latitude']); ?>, <?php echo htmlspecialchars($complaint['longitude']); ?> | 
                    <a href="https://www.google.com/maps/search/?api=1&query=<?php echo $complaint['latitude']; ?>,<?php echo $complaint['longitude']; ?>" target="_blank" style="font-weight:bold; color:var(--saffron);">Open in Google Maps &raquo;</a>
                </span>
            </div>
        <?php endif; ?>

        <!-- RESPONSE ENTRY FORM -->
        <div style="background-color: var(--bg-light); border: 1px solid var(--border-color); border-radius: var(--radius); padding: 20px;">
            <h4 style="color:var(--navy); margin-bottom:15px;">Post Update & Reply</h4>
            
            <form action="/admin/reply.php?id=<?php echo $complaint_id; ?>" method="POST" enctype="multipart/form-data">
                <?php echo csrf_field(); ?>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="status">Update Status</label>
                        <select id="status" name="status" class="form-control" required>
                            <option value="Pending" <?php echo $complaint['status'] === 'Pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="In Progress" <?php echo $complaint['status'] === 'In Progress' ? 'selected' : ''; ?>>In Progress</option>
                            <option value="Resolved" <?php echo $complaint['status'] === 'Resolved' ? 'selected' : ''; ?>>Resolved</option>
                            <option value="Closed" <?php echo $complaint['status'] === 'Closed' ? 'selected' : ''; ?>>Closed</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="department_id">Assign Department</label>
                        <select id="department_id" name="department_id" class="form-control">
                            <option value="">-- Unassigned --</option>
                            <?php foreach ($departments as $d): ?>
                                <option value="<?php echo $d['id']; ?>" <?php echo $complaint['department_id'] == $d['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($d['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label for="reply_text">Official Response Message (Visible to Citizen) *</label>
                    <textarea id="reply_text" name="reply_text" class="form-control" rows="4" placeholder="Enter comments regarding inspection findings, estimated repair dates, or work resolution summary..." required></textarea>
                </div>

                <div class="form-group">
                    <label for="resolution_photo">Attach Resolution / Progress Photo</label>
                    <input type="file" id="resolution_photo" name="resolution_photo" class="form-control" accept="image/jpeg, image/png">
                    <span style="font-size: 0.75rem; color: var(--text-muted);">Optional. JPEG/PNG up to 2MB allowed.</span>
                </div>

                <div class="btn-group" style="margin-top:1rem;">
                    <button type="submit" name="save_reply" class="btn btn-accent">Save & Notify Citizen</button>
                    <a href="/admin/complaints.php" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>

    <!-- RIGHT AUDIT TRAILS HISTORY PANEL -->
    <div class="side-panel">
        <h3 style="color:var(--navy); margin-bottom:15px; border-bottom:1px solid var(--border-color); padding-bottom:5px;">Action Audit Trail</h3>
        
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
                        <span style="font-size:0.7rem; color:var(--text-muted);">Operator: <?php echo htmlspecialchars($l['actor_name']); ?> (<?php echo htmlspecialchars($l['actor_role']); ?>)</span>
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
