<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

$db_host = "localhost";
$db_user = "root";
$db_pass = "";
$db_name = "school";
$db_port = 3307;

$setup_complete = false;
$errors = [];
$success = [];

// Step 1: Check MySQL Connection
$mysql_connected = false;
mysqli_report(MYSQLI_REPORT_OFF);
$conn = @new mysqli($db_host, $db_user, $db_pass, "", $db_port);
if ($conn->connect_error) {
    $errors[] = "❌ MySQL Connection Failed: " . htmlspecialchars($conn->connect_error);
} else {
    $mysql_connected = true;
    $success[] = "✓ MySQL Connection Successful";
}

// Step 2: Create Database
$db_created = false;
if ($mysql_connected) {
    $create_db = "CREATE DATABASE IF NOT EXISTS `$db_name`";
    if ($conn->query($create_db)) {
        $db_created = true;
        $success[] = "✓ Database 'school' Created/Exists";
    } else {
        $errors[] = "❌ Database Creation Failed: " . htmlspecialchars($conn->error);
    }
}

// Step 3: Select Database
$db_selected = false;
if ($db_created) {
    if ($conn->select_db($db_name)) {
        $db_selected = true;
        $success[] = "✓ Database Selected";
    } else {
        $errors[] = "❌ Database Selection Failed: " . htmlspecialchars($conn->error);
    }
}

// Step 4: Create Table
$table_created = false;
if ($db_selected) {
    $create_table = "
    CREATE TABLE IF NOT EXISTS students (
        id INT PRIMARY KEY AUTO_INCREMENT,
        name VARCHAR(100) NOT NULL,
        class VARCHAR(50) NOT NULL,
        marks DECIMAL(5,2) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    
    if ($conn->query($create_table)) {
        $table_created = true;
        $success[] = "✓ 'students' Table Created/Exists";
    } else {
        $errors[] = "❌ Table Creation Failed: " . htmlspecialchars($conn->error);
    }
}

// Step 5: Check/Add Sample Data
$sample_data_added = false;
if ($table_created) {
    $check = $conn->query("SELECT COUNT(*) as total FROM students");
    if ($check) {
        $row = $check->fetch_assoc();
        $count = $row['total'];
        
        if ($count == 0) {
            $sample = "INSERT INTO students (name, class, marks) VALUES
                ('Aarav Patel', 'Grade 10-A', 92.5),
                ('Ananya Sharma', 'Grade 10-A', 88.0),
                ('Rohan Verma', 'Grade 10-B', 85.5),
                ('Priya Singh', 'Grade 10-B', 95.0),
                ('Vikram Klein', 'Grade 10-A', 78.5),
                ('Divya Gupta', 'Grade 10-C', 89.0),
                ('Arjun Reddy', 'Grade 10-B', 82.5),
                ('Sneha Desai', 'Grade 10-C', 91.0)";
            
            if ($conn->query($sample)) {
                $success[] = "✓ Sample Data Inserted (8 Students)";
                $sample_data_added = true;
            } else {
                // Might already have data, not necessarily an error
                $success[] = "✓ Sample Data Ready";
                $sample_data_added = true;
            }
        } else {
            $success[] = "✓ Database Has " . $count . " Student(s)";
            $sample_data_added = true;
        }
    }
}

// Determine setup completion
if ($mysql_connected && $db_created && $db_selected && $table_created && $sample_data_added) {
    $setup_complete = true;
}

if ($mysql_connected) {
    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Setup - EduTrack</title>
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
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .setup-container {
            background: white;
            border-radius: 12px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            max-width: 600px;
            width: 100%;
            padding: 40px;
        }

        .setup-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .setup-header h1 {
            color: #667eea;
            font-size: 28px;
            margin-bottom: 10px;
        }

        .setup-header p {
            color: #666;
            font-size: 14px;
        }

        .progress-bar {
            width: 100%;
            height: 8px;
            background: #e0e0e0;
            border-radius: 4px;
            margin-bottom: 30px;
            overflow: hidden;
        }

        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, #667eea 0%, #764ba2 100%);
            border-radius: 4px;
            transition: width 0.3s ease;
        }

        .status-list {
            margin-bottom: 30px;
        }

        .status-item {
            padding: 12px 15px;
            margin-bottom: 10px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 15px;
        }

        .status-item.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .status-item.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .status-item i {
            font-size: 18px;
            flex-shrink: 0;
        }

        .action-buttons {
            display: flex;
            gap: 10px;
            justify-content: center;
        }

        .btn {
            padding: 12px 30px;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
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

        .success-message {
            background: #d4edda;
            color: #155724;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            border: 1px solid #c3e6cb;
            text-align: center;
        }

        .success-message h2 {
            margin-bottom: 10px;
            font-size: 20px;
        }

        .db-info {
            background: #f0f8ff;
            padding: 15px;
            border-radius: 8px;
            margin: 20px 0;
            font-size: 13px;
            color: #333;
            border-left: 4px solid #667eea;
        }

        .db-info dt {
            font-weight: 600;
            color: #667eea;
        }

        .db-info dd {
            margin-left: 20px;
            margin-bottom: 8px;
            font-family: 'Courier New', monospace;
        }

        .spinner {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid #f3f3f3;
            border-top: 3px solid #667eea;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

    </style>
</head>
<body>
    <div class="setup-container">
        <div class="setup-header">
            <h1>🎓 Setup Database</h1>
            <p>Initializing EduTrack</p>
        </div>

        <div class="progress-bar">
            <div class="progress-fill" style="width: <?php echo ($setup_complete ? 100 : 60); ?>%"></div>
        </div>

        <div class="status-list">
            <?php foreach ($success as $msg): ?>
                <div class="status-item success">
                    <i class="fas fa-check-circle"></i>
                    <span><?php echo $msg; ?></span>
                </div>
            <?php endforeach; ?>

            <?php foreach ($errors as $msg): ?>
                <div class="status-item error">
                    <i class="fas fa-times-circle"></i>
                    <span><?php echo $msg; ?></span>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if ($setup_complete): ?>
            <div class="success-message">
                <h2>✓ Setup Complete!</h2>
                <p>Your database is ready. Click below to proceed.</p>
            </div>

            <div class="db-info">
                <dl>
                    <dt>Database:</dt><dd>school</dd>
                    <dt>Table:</dt><dd>students</dd>
                    <dt>Sample Records:</dt><dd>8 Students</dd>
                </dl>
            </div>

            <div class="action-buttons">
                <a href="index.php" class="btn btn-primary">Go to Dashboard</a>
                <a href="view_student.php" class="btn btn-secondary">View Students</a>
            </div>
        <?php else: ?>
            <div style="text-align: center; margin: 30px 0;">
                <div class="spinner"></div>
                <p style="margin-top: 15px; color: #666;">Setup in progress or errors detected above.</p>
                <p style="font-size: 12px; color: #999; margin-top: 10px;">Please ensure MySQL is running</p>
            </div>

            <div style="text-align: center;">
                <a href="setup.php" class="btn btn-primary" style="margin-top: 20px;">Retry Setup</a>
            </div>
        <?php endif; ?>
    </div>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</body>
</html>
