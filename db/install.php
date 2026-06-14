<?php
// db/install.php
// Setup script to initialize database tables and seed test data for CityCare.

$host = 'localhost';
$user = 'root';
$pass = ''; // default local password
$charset = 'utf8mb4';

// First connect to MySQL without selecting database
try {
    $pdo = new PDO("mysql:host=$host;charset=$charset", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
    
    // Create DB
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `citycare` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;");
    $pdo->exec("USE `citycare`;");
    
    // Read the schema.sql file
    $schemaFile = __DIR__ . '/schema.sql';
    if (!file_exists($schemaFile)) {
        throw new Exception("schema.sql file not found in db/ directory.");
    }
    
    $sql = file_get_contents($schemaFile);
    $pdo->exec($sql);
    
    // Check if users already seeded to prevent duplication
    $stmt = $pdo->query("SELECT COUNT(*) FROM users");
    $userCount = $stmt->fetchColumn();
    
    $seedingLog = "";
    if ($userCount == 0) {
        $seedingLog .= "Starting data seeding...<br>";
        
        // 1. Seed Departments
        $depts = [
            ['Road', 'ROAD'],
            ['Sanitation', 'SANITATION'],
            ['Electrical', 'ELECTRICAL'],
            ['Water', 'WATER'],
            ['Legal', 'LEGAL'],
            ['Animal Control', 'ANIMAL_CONTROL']
        ];
        
        $insertDept = $pdo->prepare("INSERT INTO departments (name, code) VALUES (?, ?)");
        foreach ($depts as $d) {
            $insertDept->execute($d);
        }
        $seedingLog .= "✓ 6 Departments seeded successfully.<br>";
        
        // 2. Seed Users (Admin, Staff, Citizens)
        $adminPass = password_hash('admin123', PASSWORD_BCRYPT);
        $staffPass = password_hash('staff123', PASSWORD_BCRYPT);
        $citizenPass = password_hash('citizen123', PASSWORD_BCRYPT);
        
        $users = [
            // Admin
            ['CityCare Administrator', '9999999999', 'admin@citycare.gov.in', $adminPass, 'CityCare Main Office, City Center', 'Central', 'admin'],
            // Staff
            ['Suresh Patel', '9898989898', 'suresh@citycare.gov.in', $staffPass, 'Office of Road & Construction Dept', 'Ward 1', 'staff'],
            ['Ramesh Shah', '9797979797', 'ramesh@citycare.gov.in', $staffPass, 'Office of Sanitation & Health', 'Ward 3', 'staff'],
            ['Mahesh Vyas', '9696969696', 'mahesh@citycare.gov.in', $staffPass, 'Office of Electrical & Lights', 'Ward 5', 'staff'],
            // Citizens
            ['Rajesh Kumar', '9876543210', 'rajesh@gmail.com', $citizenPass, '102, Shanti Kutir, Block A, Sector 4', 'Ward 1', 'citizen'],
            ['Priya Patel', '9823456789', 'priya@gmail.com', $citizenPass, 'B-45, Gokul Dham Society, Near Lake', 'Ward 3', 'citizen'],
            ['Amit Sharma', '9765432109', 'amit@gmail.com', $citizenPass, '78, Vande Mataram Apartments, Station Road', 'Ward 5', 'citizen']
        ];
        
        $insertUser = $pdo->prepare("INSERT INTO users (name, mobile, email, password_hash, address, ward, user_type) VALUES (?, ?, ?, ?, ?, ?, ?)");
        foreach ($users as $u) {
            $insertUser->execute($u);
        }
        $seedingLog .= "✓ Admin, Staff, and Citizen accounts seeded.<br>";
        
        // Get user IDs for mapping assignments and complaints
        $userIds = [];
        $stmt = $pdo->query("SELECT email, id FROM users");
        while ($row = $stmt->fetch()) {
            $userIds[$row['email']] = $row['id'];
        }
        
        // Get department IDs
        $deptIds = [];
        $stmt = $pdo->query("SELECT code, id FROM departments");
        while ($row = $stmt->fetch()) {
            $deptIds[$row['code']] = $row['id'];
        }
        
        // Assign Staff to Departments
        $assignments = [
            [$userIds['suresh@citycare.gov.in'], $deptIds['ROAD']],
            [$userIds['ramesh@citycare.gov.in'], $deptIds['SANITATION']],
            [$userIds['mahesh@citycare.gov.in'], $deptIds['ELECTRICAL']]
        ];
        
        $insertAssign = $pdo->prepare("INSERT INTO staff_assignments (user_id, department_id) VALUES (?, ?)");
        foreach ($assignments as $a) {
            $insertAssign->execute($a);
        }
        $seedingLog .= "✓ Staff assignments generated.<br>";
        
        // 3. Seed Complaints
        // We want custom dates for realistic scenarios
        $complaints = [
            // 1. Pothole (Resolved) - Submitted 5 days ago
            [
                'CMP-20260609-0001',
                $userIds['rajesh@gmail.com'],
                'Road & Potholes',
                'Potholes & Patching',
                'Huge pothole near block A market. Vehicles are getting damaged.',
                'demo_resolved_pothole.png', // resolution photo mock
                23.022505,
                72.571362,
                'Ward 1',
                'Urgent',
                'Resolved',
                $deptIds['ROAD'],
                date('Y-m-d H:i:s', strtotime('-5 days')),
                date('Y-m-d H:i:s', strtotime('-2 days'))
            ],
            // 2. Garbage (Pending) - Submitted 3 days ago (Overdue!)
            [
                'CMP-20260611-0002',
                $userIds['priya@gmail.com'],
                'Garbage Collection',
                'Uncleaned Garbage Pile',
                'Garbage pile has not been cleared for 3 days near the local temple. Strong odor and stray dogs gathering.',
                null,
                23.033100,
                72.562100,
                'Ward 3',
                'Normal',
                'Pending',
                null, // Unassigned
                date('Y-m-d H:i:s', strtotime('-3 days')),
                date('Y-m-d H:i:s', strtotime('-3 days'))
            ],
            // 3. Street Light (In Progress) - Submitted 2 days ago
            [
                'CMP-20260612-0003',
                $userIds['amit@gmail.com'],
                'Street Lights',
                'Sparking Light Pole',
                'Street light near building 4 has been blinking and sparking. High risk of electrical shock.',
                null,
                23.018500,
                72.580200,
                'Ward 5',
                'Normal',
                'In Progress',
                $deptIds['ELECTRICAL'],
                date('Y-m-d H:i:s', strtotime('-2 days')),
                date('Y-m-d H:i:s', strtotime('-1 days'))
            ],
            // 4. Water Leakage - Submitted 10 days ago (Resolved)
            [
                'CMP-20260604-0004',
                $userIds['rajesh@gmail.com'],
                'Water Leakage',
                'Broken Pipeline',
                'Main water supply pipe leaking, wasting thousands of liters of drinking water on the road.',
                'resolved_water.png',
                23.045000,
                72.555000,
                'Ward 1',
                'Normal',
                'Resolved',
                $deptIds['WATER'],
                date('Y-m-d H:i:s', strtotime('-10 days')),
                date('Y-m-d H:i:s', strtotime('-8 days'))
            ],
            // 5. Drainage - Submitted 8 days ago (Closed)
            [
                'CMP-20260606-0005',
                $userIds['priya@gmail.com'],
                'Drainage Blockage',
                'Sewage Overflow',
                'Sewage line backing up into the residential lanes, creating unsanitary conditions.',
                'resolved_drainage.png',
                23.028000,
                72.569000,
                'Ward 3',
                'Urgent',
                'Closed',
                $deptIds['SANITATION'],
                date('Y-m-d H:i:s', strtotime('-8 days')),
                date('Y-m-d H:i:s', strtotime('-6 days'))
            ],
            // 6. Stray Animals - Submitted 1 day ago (In Progress)
            [
                'CMP-20260613-0006',
                $userIds['amit@gmail.com'],
                'Stray Animals',
                'Stray Cattle Traffic Menace',
                'Herd of cows blocking the main square causing traffic jams and minor accidents.',
                null,
                23.012000,
                72.592000,
                'Ward 5',
                'Normal',
                'In Progress',
                $deptIds['ANIMAL_CONTROL'],
                date('Y-m-d H:i:s', strtotime('-1 day')),
                date('Y-m-d H:i:s', strtotime('-12 hours'))
            ],
            // 7. Illegal Construction - Submitted 12 days ago (Pending - Overdue)
            [
                'CMP-20260602-0007',
                $userIds['rajesh@gmail.com'],
                'Illegal Construction',
                'Encroachment of Common Area',
                'Unauthorized structure being built on the footpath outside the shopping complex.',
                null,
                23.039000,
                72.541000,
                'Ward 1',
                'Normal',
                'Pending',
                $deptIds['LEGAL'],
                date('Y-m-d H:i:s', strtotime('-12 days')),
                date('Y-m-d H:i:s', strtotime('-12 days'))
            ],
            // 8. Drainage - Submitted 4 days ago (Pending)
            [
                'CMP-20260610-0008',
                $userIds['priya@gmail.com'],
                'Drainage Blockage',
                'Clogged Storm Drain',
                'Road storm water drain is choked with plastic and waste, water logging started in rain.',
                null,
                23.031000,
                72.565000,
                'Ward 3',
                'Normal',
                'Pending',
                null,
                date('Y-m-d H:i:s', strtotime('-4 days')),
                date('Y-m-d H:i:s', strtotime('-4 days'))
            ],
            // 9. Water Leakage - Submitted 6 days ago (In Progress - Overdue (>3 days for urgent/water))
            [
                'CMP-20260608-0009',
                $userIds['amit@gmail.com'],
                'Water Leakage',
                'Municipal Tank Overflow',
                'Overhead supply tank overflowing constantly since morning, control valve damaged.',
                null,
                23.021000,
                72.585000,
                'Ward 5',
                'Urgent',
                'In Progress',
                $deptIds['WATER'],
                date('Y-m-d H:i:s', strtotime('-6 days')),
                date('Y-m-d H:i:s', strtotime('-5 days'))
            ],
            // 10. Street Lights - Submitted 3 hours ago (Pending)
            [
                'CMP-20260614-0010',
                $userIds['rajesh@gmail.com'],
                'Street Lights',
                'Entire Street Dark',
                'Entire lane from crossroad to park is completely dark as all 5 lights are non-functional.',
                null,
                23.023000,
                72.572000,
                'Ward 1',
                'Normal',
                'Pending',
                null,
                date('Y-m-d H:i:s', strtotime('-3 hours')),
                date('Y-m-d H:i:s', strtotime('-3 hours'))
            ]
        ];
        
        $insertCmp = $pdo->prepare("INSERT INTO complaints (ticket_id, citizen_id, category, sub_category, description, photo_path, latitude, longitude, ward, priority, status, department_id, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        foreach ($complaints as $c) {
            $insertCmp->execute($c);
        }
        $seedingLog .= "✓ 10 Complaints seeded successfully.<br>";
        
        // Get Complaint IDs
        $cmpIds = [];
        $stmt = $pdo->query("SELECT ticket_id, id FROM complaints");
        while ($row = $stmt->fetch()) {
            $cmpIds[$row['ticket_id']] = $row['id'];
        }
        
        // 4. Seed Complaint Logs for Pothole (CMP-20260609-0001)
        $logs = [
            // Pothole logs
            [$cmpIds['CMP-20260609-0001'], 'Submitted', 'Complaint registered successfully by Rajesh Kumar.', null, $userIds['rajesh@gmail.com'], date('Y-m-d H:i:s', strtotime('-5 days'))],
            [$cmpIds['CMP-20260609-0001'], 'Assigned to Department', 'Assigned to Road Department by CityCare Admin.', null, $userIds['admin@citycare.gov.in'], date('Y-m-d H:i:s', strtotime('-4 days'))],
            [$cmpIds['CMP-20260609-0001'], 'Under Inspection', 'Inspector visited the spot. Pothole requires heavy patching material and machinery.', null, $userIds['suresh@citycare.gov.in'], date('Y-m-d H:i:s', strtotime('-4 days'))],
            [$cmpIds['CMP-20260609-0001'], 'Work in Progress', 'Patching crew has been dispatched to the site with bitumen mix.', null, $userIds['suresh@citycare.gov.in'], date('Y-m-d H:i:s', strtotime('-3 days'))],
            [$cmpIds['CMP-20260609-0001'], 'Resolved', 'The pothole has been successfully filled and leveled. Safe for traffic.', 'resolved_pothole.png', $userIds['suresh@citycare.gov.in'], date('Y-m-d H:i:s', strtotime('-2 days'))],
            
            // Garbage logs
            [$cmpIds['CMP-20260611-0002'], 'Submitted', 'Complaint registered successfully by Priya Patel.', null, $userIds['priya@gmail.com'], date('Y-m-d H:i:s', strtotime('-3 days'))],
            
            // Street light logs
            [$cmpIds['CMP-20260612-0003'], 'Submitted', 'Complaint registered successfully by Amit Sharma.', null, $userIds['amit@gmail.com'], date('Y-m-d H:i:s', strtotime('-2 days'))],
            [$cmpIds['CMP-20260612-0003'], 'Assigned to Department', 'Assigned to Electrical Department by CityCare Admin.', null, $userIds['admin@citycare.gov.in'], date('Y-m-d H:i:s', strtotime('-2 days'))],
            [$cmpIds['CMP-20260612-0003'], 'Under Inspection', 'Technician checked the wiring. Bulb replacement and contact repair needed. Parts ordered.', null, $userIds['mahesh@citycare.gov.in'], date('Y-m-d H:i:s', strtotime('-1 days'))],
        ];
        
        $insertLog = $pdo->prepare("INSERT INTO complaint_logs (complaint_id, action, remarks, photo_path, done_by, done_at) VALUES (?, ?, ?, ?, ?, ?)");
        foreach ($logs as $l) {
            $insertLog->execute($l);
        }
        
        // 5. Seed Admin Reply for Pothole
        $replies = [
            [$cmpIds['CMP-20260609-0001'], 'Dear Citizen, the pothole near Block A market has been successfully filled and leveled. Thank you for utilizing the CityCare portal. A resolution photo has been attached.', 'resolved_pothole.png', $userIds['suresh@citycare.gov.in'], date('Y-m-d H:i:s', strtotime('-2 days'))]
        ];
        
        $insertReply = $pdo->prepare("INSERT INTO admin_replies (complaint_id, reply_text, photo_path, replied_by, replied_at) VALUES (?, ?, ?, ?, ?)");
        foreach ($replies as $r) {
            $insertReply->execute($r);
        }
        $seedingLog .= "✓ Complaint timeline history logs seeded.<br>";
        
        // 6. Seed announcements
        $announcements = [
            ['Special Sanitation and Fogging Drive started in Wards 1, 3 and 5 to prevent Dengue. Citizens can file specific fogging requests under Sanitation.', 1],
            ['Pre-monsoon cleaning of storm drains and sewer line maintenance is underway. Kindly report any blockages immediately.', 1],
            ['CityCare General Grievance Meeting scheduled for June 25th, 2026 at the Town Hall.', 1]
        ];
        
        $insertAnnounce = $pdo->prepare("INSERT INTO announcements (content, is_active) VALUES (?, ?)");
        foreach ($announcements as $a) {
            $insertAnnounce->execute($a);
        }
        $seedingLog .= "✓ Important Announcements seeded.<br>";
        
        // 7. Seed notifications
        $notifications = [
            [$userIds['rajesh@gmail.com'], 'Complaint Resolved', 'Your complaint CMP-20260609-0001 regarding Road & Potholes has been resolved.', 0],
            [$userIds['amit@gmail.com'], 'Status Updated', 'Your complaint CMP-20260612-0003 regarding Street Lights is now Under Inspection.', 0]
        ];
        $insertNotif = $pdo->prepare("INSERT INTO notifications (user_id, title, message, is_read) VALUES (?, ?, ?, ?)");
        foreach ($notifications as $n) {
            $insertNotif->execute($n);
        }
        $seedingLog .= "✓ Notification system initialized.<br>";
    } else {
        $seedingLog .= "Database already initialized and seeded. Skipping seeding.<br>";
    }
    
    $success = true;
} catch (Exception $e) {
    $success = false;
    $errorMessage = $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Setup - CityCare</title>
    <style>
        body {
            font-family: 'Inter', 'Noto Sans', sans-serif;
            background-color: #f8f9fa;
            color: #333;
            margin: 0;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }
        .container {
            background: #fff;
            border-left: 5px solid #F47920;
            border-top: 3px solid #1A3C6E;
            padding: 40px;
            border-radius: 6px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            max-width: 600px;
            width: 100%;
        }
        .logo-box {
            text-align: center;
            margin-bottom: 25px;
        }
        .logo-circle {
            width: 80px;
            height: 80px;
            border: 4px solid #1A3C6E;
            border-radius: 50%;
            display: inline-flex;
            justify-content: center;
            align-items: center;
            font-weight: bold;
            font-size: 32px;
            color: #1A3C6E;
            background-color: #fff;
        }
        h1 {
            color: #1A3C6E;
            font-size: 26px;
            margin-top: 0;
            text-align: center;
        }
        .status-box {
            padding: 15px;
            border-radius: 4px;
            margin-bottom: 20px;
            font-weight: bold;
            text-align: center;
        }
        .status-success {
            background-color: #e8f5e9;
            color: #138808;
            border: 1px solid #c8e6c9;
        }
        .status-fail {
            background-color: #ffebee;
            color: #D0021B;
            border: 1px solid #ffcdd2;
        }
        .log-box {
            background: #f1f3f5;
            padding: 15px 20px;
            border-radius: 4px;
            font-family: monospace;
            font-size: 13px;
            line-height: 1.8;
            max-height: 250px;
            overflow-y: auto;
            border: 1px solid #dee2e6;
        }
        .btn {
            display: block;
            width: 100%;
            background-color: #1A3C6E;
            color: white;
            padding: 12px;
            border: none;
            border-radius: 4px;
            font-size: 16px;
            font-weight: bold;
            text-align: center;
            text-decoration: none;
            margin-top: 25px;
            cursor: pointer;
            transition: background 0.2s;
        }
        .btn:hover {
            background-color: #F47920;
        }
        .cred-table {
            width: 100%;
            margin-top: 20px;
            border-collapse: collapse;
            font-size: 14px;
        }
        .cred-table th, .cred-table td {
            border: 1px solid #dee2e6;
            padding: 8px 12px;
            text-align: left;
        }
        .cred-table th {
            background-color: #f1f3f5;
            color: #1A3C6E;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="logo-box">
            <div class="logo-circle">⚙️</div>
        </div>
        <h1>CityCare Setup Installer</h1>
        
        <?php if ($success): ?>
            <div class="status-box status-success">
                Database Configured & Seeding Completed Successfully!
            </div>
            <div class="log-box">
                <?php echo $seedingLog; ?>
                Database name: citycare<br>
                All tables set up. ready for operations.<br>
            </div>
            
            <h3 style="color: #1A3C6E; margin-top:20px;">Demo User Credentials:</h3>
            <table class="cred-table">
                <thead>
                    <tr>
                        <th>Role</th>
                        <th>Username (Email)</th>
                        <th>Password</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><strong>Administrator</strong></td>
                        <td>admin@citycare.gov.in</td>
                        <td><code>admin123</code></td>
                    </tr>
                    <tr>
                        <td><strong>Road Staff</strong></td>
                        <td>suresh@citycare.gov.in</td>
                        <td><code>staff123</code></td>
                    </tr>
                    <tr>
                        <td><strong>Sanitation Staff</strong></td>
                        <td>ramesh@citycare.gov.in</td>
                        <td><code>staff123</code></td>
                    </tr>
                    <tr>
                        <td><strong>Citizen (Rajesh)</strong></td>
                        <td>rajesh@gmail.com</td>
                        <td><code>citizen123</code></td>
                    </tr>
                    <tr>
                        <td><strong>Citizen (Priya)</strong></td>
                        <td>priya@gmail.com</td>
                        <td><code>citizen123</code></td>
                    </tr>
                </tbody>
            </table>
            
            <a href="../index.php" class="btn">Proceed to CityCare Portal Home</a>
        <?php else: ?>
            <div class="status-box status-fail">
                Installation Failed
            </div>
            <div class="log-box" style="color: #D0021B;">
                Error: <?php echo htmlspecialchars($errorMessage); ?>
            </div>
            <p>Please check your local database connection variables in <strong>db/install.php</strong> or MySQL server status and try reloading the page.</p>
        <?php endif; ?>
    </div>
</body>
</html>
