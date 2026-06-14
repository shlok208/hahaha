<?php
// admin/login.php
// Dedicated Administrator Login Portal

require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../db/connect.php';

$page_title = "Admin Secure Login";
$breadcrumbs = ["Admin Portal" => "", "Login" => ""];

// Initialize attempts counter in session
if (!isset($_SESSION['admin_attempts_remaining'])) {
    $_SESSION['admin_attempts_remaining'] = 5;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($_SESSION['admin_attempts_remaining'] <= 0) {
        $error = "Access locked due to excessive failed attempts. Please contact database administrator.";
    } else {
        if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
            $error = "CSRF Token Validation Failed. Security Violation.";
        } else {
            $username = sanitize($_POST['username'] ?? '');
            $password = $_POST['password'] ?? '';
            
            if (empty($username) || empty($password)) {
                $error = "Please enter administrator credentials.";
            } else {
                try {
                    // Fetch user with admin privilege matching either email or mobile
                    $stmt = $pdo->prepare("SELECT * FROM users WHERE (email = ? OR mobile = ?) AND user_type = 'admin'");
                    $stmt->execute([$username, $username]);
                    $user = $stmt->fetch();
                    
                    if ($user && password_verify($password, $user['password_hash'])) {
                        if ($user['status'] !== 'active') {
                            $error = "This administrator account is inactive.";
                        } else {
                            // Reset attempts
                            $_SESSION['admin_attempts_remaining'] = 5;
                            
                            // Session variables
                            session_regenerate_id(true);
                            $_SESSION['user_id'] = $user['id'];
                            $_SESSION['user_name'] = $user['name'];
                            $_SESSION['user_type'] = 'admin';
                            $_SESSION['user_email'] = $user['email'];
                            $_SESSION['user_mobile'] = $user['mobile'];
                            $_SESSION['user_ward'] = $user['ward'];
                            $_SESSION['lang'] = $user['language'];
                            
                            header("Location: /admin/dashboard.php");
                            exit();
                        }
                    } else {
                        $_SESSION['admin_attempts_remaining']--;
                        if ($_SESSION['admin_attempts_remaining'] <= 0) {
                            $error = "Brute-force protection activated. Access locked.";
                        } else {
                            $error = "Invalid administrator credentials. Remaining attempts: " . $_SESSION['admin_attempts_remaining'];
                        }
                    }
                } catch (PDOException $e) {
                    $error = "Database authentication error: " . $e->getMessage();
                }
            }
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="form-container" style="border-left-color: var(--red);">
    <div style="text-align:center; margin-bottom: 15px;">
        <span style="font-size: 3rem;">🔐</span>
        <h2 style="color:var(--navy); margin-top:5px;">Administrative Gate</h2>
        <span style="font-size: 0.75rem; background-color: var(--red-light); color: var(--red); padding: 3px 8px; border-radius: 4px; font-weight: bold;">OFFICIAL PERSONNEL ONLY</span>
    </div>
    
    <?php if (!empty($error)): ?>
        <div class="alert alert-danger">
            <span><?php echo $error; ?></span>
        </div>
    <?php endif; ?>

    <form action="/admin/login.php" method="POST">
        <?php echo csrf_field(); ?>
        
        <div class="form-group">
            <label for="username">Administrator Email / Mobile</label>
            <input type="text" id="username" name="username" class="form-control" placeholder="admin@citycare.gov.in" required>
        </div>

        <div class="form-group">
            <label for="password">Security Password</label>
            <input type="password" id="password" name="password" class="form-control" required>
        </div>

        <button type="submit" class="btn btn-accent" style="width: 100%; margin-top: 15px; background-color: var(--navy); color: white;">Authenticate Session</button>
    </form>
    
    <p style="text-align: center; margin-top: 1.5rem; font-size: 0.85rem;">
        Citizen login? <a href="/login.php" style="font-weight: bold;">Go to Citizen Portal</a>
    </p>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
