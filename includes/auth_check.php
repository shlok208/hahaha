<?php
// includes/auth_check.php
// Access control checks for different user roles in CityCare

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function check_auth($allowed_roles = []) {
    // Check if user is logged in
    if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type'])) {
        // Clear any half-sessions
        session_unset();
        $_SESSION['login_redirect'] = $_SERVER['REQUEST_URI'];
        
        // Redirect based on request path
        if (strpos($_SERVER['REQUEST_URI'], '/admin/') !== false) {
            header("Location: /admin/login.php");
        } else {
            header("Location: /login.php");
        }
        exit();
    }
    
    // Check role matches
    if (!empty($allowed_roles) && !in_array($_SESSION['user_type'], $allowed_roles)) {
        // Role mismatch
        ?>
        <!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8">
            <title>Access Denied - CityCare</title>
            <style>
                body { font-family: 'Noto Sans', sans-serif; background-color: #f8f9fa; color: #333; text-align: center; padding: 50px; }
                .card { background: white; max-width: 500px; margin: 50px auto; padding: 30px; border-left: 5px solid #D0021B; border-top: 3px solid #002147; border-radius: 4px; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
                h1 { color: #002147; }
                p { font-size: 16px; margin: 20px 0; }
                .btn { display: inline-block; background-color: #002147; color: white; padding: 10px 20px; border-radius: 4px; text-decoration: none; font-weight: bold; }
                .btn:hover { background-color: #FF9933; color: #002147; }
            </style>
        </head>
        <body>
            <div class="card">
                <h1>⚠️ Access Denied</h1>
                <p>You do not have the required authorization permissions to access this administrative portal section.</p>
                <a href="/index.php" class="btn">Return to Portal Home</a>
            </div>
        </body>
        </html>
        <?php
        exit();
    }
}

function require_citizen() {
    check_auth(['citizen']);
}

function require_staff() {
    check_auth(['staff']);
}

function require_admin() {
    check_auth(['admin']);
}
?>
