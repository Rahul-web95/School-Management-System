<?php
/**
 * Diagnostics Page - Check if everything is working
 */

$diagnostics = [];

// Test 1: PHP Version
$diagnostics['PHP Version'] = [
    'expected' => '7.0 or higher',
    'actual' => PHP_VERSION,
    'status' => version_compare(PHP_VERSION, '7.0.0', '>=') ? 'OK' : 'FAILED'
];

// Test 2: MySQL Extension
$diagnostics['MySQLi Extension'] = [
    'expected' => 'Present',
    'actual' => extension_loaded('mysqli') ? 'Present' : 'Missing',
    'status' => extension_loaded('mysqli') ? 'OK' : 'FAILED'
];

// Test 3: Database Connection
$db_host = "localhost";
$db_user = "root";
$db_pass = "";
$db_name = "school";
$db_port = 3307;

$conn = @new mysqli($db_host, $db_user, $db_pass, "", $db_port);
$db_status = 'FAILED';
$db_message = $conn->connect_error ? htmlspecialchars($conn->connect_error) : 'Connected';

if ($conn->connect_error) {
    $diagnostics['MySQL Connection'] = [
        'expected' => 'Connected to localhost',
        'actual' => $db_message,
        'status' => 'FAILED'
    ];
} else {
    $diagnostics['MySQL Connection'] = [
        'expected' => 'Connected to localhost',
        'actual' => 'Connected',
        'status' => 'OK'
    ];
    
    // Test 4: Database Exists
    $db_check = $conn->select_db($db_name);
    if ($db_check) {
        $diagnostics['Database "school"'] = [
            'expected' => 'Exists',
            'actual' => 'Exists',
            'status' => 'OK'
        ];
        
        // Test 5: Table Exists
        $table_check = $conn->query("SHOW TABLES LIKE 'students'");
        if ($table_check && $table_check->num_rows > 0) {
            $diagnostics['Table "students"'] = [
                'expected' => 'Exists',
                'actual' => 'Exists',
                'status' => 'OK'
            ];
            
            // Test 6: Record Count
            $count_check = $conn->query("SELECT COUNT(*) as total FROM students");
            if ($count_check) {
                $row = $count_check->fetch_assoc();
                $count = $row['total'];
                $diagnostics['Sample Data'] = [
                    'expected' => '≥ 1 record',
                    'actual' => $count . ' record(s)',
                    'status' => ($count > 0) ? 'OK' : 'WARNING'
                ];
            }
        } else {
            $diagnostics['Table "students"'] = [
                'expected' => 'Exists',
                'actual' => 'Missing',
                'status' => 'FAILED'
            ];
        }
    } else {
        $diagnostics['Database "school"'] = [
            'expected' => 'Exists',
            'actual' => 'Missing',
            'status' => 'FAILED'
        ];
    }
    
    $conn->close();
}

// Test 7: File Permissions
$files_to_check = [
    'index.php',
    'view_student.php',
    'add_student.php',
    'edit.php',
    'search.php',
    'delete.php',
    'db.php',
    'style.css',
    'setup.php'
];

$files_status = 'OK';
$missing_files = [];

foreach ($files_to_check as $file) {
    if (!file_exists(__DIR__ . '/' . $file)) {
        $missing_files[] = $file;
        $files_status = 'FAILED';
    }
}

$diagnostics['Required Files'] = [
    'expected' => 'All files present',
    'actual' => $files_status === 'OK' ? 'All ' . count($files_to_check) . ' files found' : count($missing_files) . ' files missing: ' . implode(', ', $missing_files),
    'status' => $files_status
];

// Calculate overall status
$failures = 0;
foreach ($diagnostics as $test) {
    if ($test['status'] !== 'OK') {
        $failures++;
    }
}

$overall_status = ($failures === 0) ? 'READY' : 'ISSUES_FOUND';

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Diagnostics - EduTrack</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }

        .diagnostics-container {
            max-width: 900px;
            margin: 0 auto;
            background: white;
            border-radius: 12px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            padding: 40px;
        }

        .header {
            text-align: center;
            margin-bottom: 40px;
        }

        .header h1 {
            color: #667eea;
            font-size: 32px;
            margin-bottom: 10px;
        }

        .header p {
            color: #666;
            font-size: 14px;
        }

        .status-badge {
            display: inline-block;
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 12px;
            text-transform: uppercase;
            margin-top: 15px;
        }

        .status-badge.ready {
            background: #d4edda;
            color: #155724;
        }

        .status-badge.issues {
            background: #fff3cd;
            color: #856404;
        }

        .tests-grid {
            display: grid;
            gap: 15px;
        }

        .test-item {
            padding: 15px;
            border-radius: 8px;
            display: grid;
            grid-template-columns: 1fr 2fr 1fr;
            gap: 15px;
            align-items: center;
            border-left: 4px solid;
        }

        .test-item.ok {
            background: #f0f8ff;
            border-left-color: #28a745;
        }

        .test-item.ok .status-icon {
            color: #28a745;
        }

        .test-item.warning {
            background: #fff8f0;
            border-left-color: #ffc107;
        }

        .test-item.warning .status-icon {
            color: #ffc107;
        }

        .test-item.failed {
            background: #fff5f5;
            border-left-color: #dc3545;
        }

        .test-item.failed .status-icon {
            color: #dc3545;
        }

        .test-name {
            font-weight: 600;
            color: #333;
        }

        .test-expected {
            color: #666;
            font-size: 13px;
        }

        .test-expected strong {
            color: #333;
        }

        .status-icon {
            font-size: 20px;
            text-align: center;
        }

        .action-buttons {
            display: flex;
            gap: 10px;
            justify-content: center;
            margin-top: 30px;
            flex-wrap: wrap;
        }

        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s ease;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 12px rgba(102, 126, 234, 0.4);
        }

        .btn-secondary {
            background: #6c757d;
            color: white;
        }

        .btn-secondary:hover {
            background: #5a6268;
        }

        .recommendations {
            margin-top: 30px;
            padding: 20px;
            background: #f0f8ff;
            border-radius: 8px;
            border-left: 4px solid #667eea;
        }

        .recommendations h3 {
            color: #667eea;
            margin-bottom: 10px;
        }

        .recommendations ul {
            list-style: none;
            padding-left: 0;
        }

        .recommendations li {
            padding: 8px 0;
            color: #333;
            padding-left: 25px;
            position: relative;
        }

        .recommendations li:before {
            content: "→";
            position: absolute;
            left: 0;
            color: #667eea;
            font-weight: bold;
        }

        @media (max-width: 768px) {
            .test-item {
                grid-template-columns: 1fr;
            }

            .status-icon {
                text-align: left;
            }

            .diagnostics-container {
                padding: 20px;
            }

            .header h1 {
                font-size: 24px;
            }
        }
    </style>
</head>
<body>
    <div class="diagnostics-container">
        <div class="header">
            <h1><i class="fas fa-stethoscope"></i> System Diagnostics</h1>
            <p>Checking if your EduTrack is properly configured</p>
            <div class="status-badge <?php echo ($overall_status === 'READY') ? 'ready' : 'issues'; ?>">
                <?php echo ($overall_status === 'READY') ? '✓ System Ready' : '⚠ Issues Found'; ?>
            </div>
        </div>

        <div class="tests-grid">
            <?php foreach ($diagnostics as $name => $test): ?>
                <div class="test-item <?php echo strtolower($test['status']); ?>">
                    <div>
                        <div class="test-name"><?php echo htmlspecialchars($name); ?></div>
                        <div class="test-expected">Expected: <strong><?php echo htmlspecialchars($test['expected']); ?></strong></div>
                    </div>
                    <div>
                        <div style="color: #666; font-size: 13px;">Actual: <strong><?php echo htmlspecialchars($test['actual']); ?></strong></div>
                    </div>
                    <div class="status-icon">
                        <?php if ($test['status'] === 'OK'): ?>
                            <i class="fas fa-check-circle"></i>
                        <?php elseif ($test['status'] === 'WARNING'): ?>
                            <i class="fas fa-exclamation-circle"></i>
                        <?php else: ?>
                            <i class="fas fa-times-circle"></i>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if ($overall_status === 'READY'): ?>
            <div class="recommendations">
                <h3><i class="fas fa-thumbs-up"></i> All Systems Go!</h3>
                <ul>
                    <li>Your system is properly configured</li>
                    <li>Database and tables are ready</li>
                    <li>All required files are present</li>
                    <li>You can now use the application</li>
                </ul>
            </div>

            <div class="action-buttons">
                <a href="index.php" class="btn btn-primary"><i class="fas fa-home"></i> Go to Dashboard</a>
                <a href="view_student.php" class="btn btn-secondary"><i class="fas fa-list"></i> View Students</a>
            </div>
        <?php else: ?>
            <div class="recommendations">
                <h3><i class="fas fa-exclamation-triangle"></i> Issues Found</h3>
                <ul>
                    <li>Please run the setup.php file first</li>
                    <li>Go to: <strong>http://localhost/School_Management/setup.php</strong></li>
                    <li>Follow the setup wizard to initialize the database</li>
                    <li>Then run this diagnostics page again</li>
                </ul>
            </div>

            <div class="action-buttons">
                <a href="setup.php" class="btn btn-primary"><i class="fas fa-database"></i> Run Setup</a>
                <a href="diagnostics.php" class="btn btn-secondary"><i class="fas fa-sync-alt"></i> Refresh Diagnostics</a>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
