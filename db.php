<?php
/**
 * Database Configuration & Setup Script
 * Handles connection and automatic table creation
 */

session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);

// Database credentials
$db_host = "localhost";
$db_user = "root";
$db_pass = "";
$db_name = "school";
$db_port = 3307;

// Create connection (without selecting database first)
mysqli_report(MYSQLI_REPORT_OFF);
$conn = new mysqli($db_host, $db_user, $db_pass, $db_name, $db_port);

if ($conn->connect_errno) {
    die("❌ <strong>Connection Error:</strong> " . htmlspecialchars($conn->connect_error) . "<br><br>
    <p style='color: #666;'>Please ensure:</p>
    <ul style='color: #666;'>
        <li>MySQL/MariaDB is running in XAMPP</li>
        <li>Apache and MySQL modules are both started</li>
        <li>Host is 'localhost' and port is 3307</li>
        <li>If you changed the password, update <code>db.php</code> accordingly</li>
    </ul>");
}

// Set charset
$conn->set_charset("utf8mb4");

// Create database if it doesn't exist
$create_db = "CREATE DATABASE IF NOT EXISTS `$db_name`";
if (!$conn->query($create_db)) {
    die("❌ <strong>Database Creation Error:</strong> " . htmlspecialchars($conn->error));
}

// Select the database
if (!$conn->select_db($db_name)) {
    die("❌ <strong>Database Selection Error:</strong> " . htmlspecialchars($conn->error));
}

// Create students table if it doesn't exist
$create_table = "
CREATE TABLE IF NOT EXISTS students (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    class VARCHAR(50) NOT NULL,
    marks DECIMAL(5,2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)";

// Create attendance table if it doesn't exist
$create_attendance = "
CREATE TABLE IF NOT EXISTS attendance (
    id INT PRIMARY KEY AUTO_INCREMENT,
    student_id INT NOT NULL,
    attendance_date DATE NOT NULL,
    status ENUM('Present', 'Absent', 'Leave') DEFAULT 'Absent',
    remarks VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    UNIQUE KEY unique_attendance (student_id, attendance_date)
)";

// Create marks table if it doesn't exist
$create_marks = "
CREATE TABLE IF NOT EXISTS marks (
    id INT PRIMARY KEY AUTO_INCREMENT,
    student_id INT NOT NULL,
    subject VARCHAR(50) NOT NULL,
    exam_name VARCHAR(100) NOT NULL,
    marks_obtained DECIMAL(5,2) NOT NULL,
    total_marks DECIMAL(5,2) DEFAULT 100,
    percentage DECIMAL(5,2) GENERATED ALWAYS AS ((marks_obtained / total_marks) * 100) STORED,
    exam_date DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
)";

if (!$conn->query($create_table)) {
    die("❌ <strong>Table Creation Error:</strong> " . htmlspecialchars($conn->error));
}

// Create attendance table
if (!$conn->query($create_attendance)) {
    die("❌ <strong>Attendance Table Creation Error:</strong> " . htmlspecialchars($conn->error));
}

// Create marks table
if (!$conn->query($create_marks)) {
    die("❌ <strong>Marks Table Creation Error:</strong> " . htmlspecialchars($conn->error));
}

// Insert sample data if table is empty
$check_data = $conn->query("SELECT COUNT(*) as count FROM students");
if ($check_data) {
    $result = $check_data->fetch_assoc();
    
    if ($result['count'] == 0) {
        $sample_data = "
        INSERT INTO students (name, class, marks) VALUES
        ('Aarav Patel', 'Grade 10-A', 92.5),
        ('Ananya Sharma', 'Grade 10-A', 88.0),
        ('Rohan Verma', 'Grade 10-B', 85.5),
        ('Priya Singh', 'Grade 10-B', 95.0),
        ('Vikram Klein', 'Grade 10-A', 78.5),
        ('Divya Gupta', 'Grade 10-C', 89.0),
        ('Arjun Reddy', 'Grade 10-B', 82.5),
        ('Sneha Desai', 'Grade 10-C', 91.0)
        ";
        
        $conn->query($sample_data);
    }
}

// Store connection status
$_SESSION['db_connected'] = true;

?>