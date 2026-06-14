<?php
// db/connect.php
// Database connection file using PDO for secure and prepared query operations.

$host = 'localhost';
$db   = 'citycare';
$user = 'root';
$pass = ''; // Default for local servers (XAMPP/WAMP)
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
     $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
     // Output a user-friendly error with Indian Government styling.
     ?>
     <!DOCTYPE html>
     <html lang="en">
     <head>
         <meta charset="UTF-8">
         <meta name="viewport" content="width=device-width, initial-scale=1.0">
         <title>Database Connection Error - CityCare</title>
         <style>
             body {
                 font-family: 'Noto Sans', sans-serif;
                 background-color: #f8f9fa;
                 color: #333;
                 margin: 0;
                 display: flex;
                 justify-content: center;
                 align-items: center;
                 min-height: 100vh;
             }
             .error-card {
                 background: #fff;
                 border-left: 5px solid #F47920;
                 border-top: 3px solid #1A3C6E;
                 padding: 30px;
                 border-radius: 4px;
                 box-shadow: 0 4px 15px rgba(0,0,0,0.1);
                 max-width: 500px;
                 text-align: center;
             }
             h1 {
                 color: #1A3C6E;
                 font-size: 24px;
                 margin-top: 0;
             }
             p {
                 line-height: 1.6;
                 color: #555;
             }
             .badge {
                 display: inline-block;
                 background-color: #D0021B;
                 color: white;
                 padding: 5px 10px;
                 border-radius: 3px;
                 font-size: 12px;
                 font-weight: bold;
                 margin-bottom: 15px;
             }
             .footer-note {
                 font-size: 12px;
                 color: #777;
                 margin-top: 20px;
                 border-top: 1px solid #eee;
                 padding-top: 15px;
             }
         </style>
     </head>
     <body>
         <div class="error-card">
             <div class="badge">SYSTEM OFFLINE</div>
             <h1>Database Connection Failure</h1>
             <p>The CityCare Digital Complaint Portal cannot communicate with the database. Please ensure that MySQL is running and that the database <strong>citycare</strong> has been created and configured correctly.</p>
             <div class="footer-note">
                 CityCare Digital Support Helpline: 1800-11-2026 | Error details: <?php echo htmlspecialchars($e->getMessage()); ?>
             </div>
         </div>
     </body>
     </html>
     <?php
     exit();
}
?>
