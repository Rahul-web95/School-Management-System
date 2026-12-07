<?php 
include 'db.php';

$message = '';
$message_type = '';
$students = [];
$attendance_records = [];
$selected_date = date('Y-m-d');
$view_mode = 'mark'; // 'mark' or 'view'

// Get all students
try {
    $result = $conn->query("SELECT id, name, class FROM students ORDER BY name");
    if ($result) {
        $students = $result->fetch_all(MYSQLI_ASSOC);
    }
} catch (Exception $e) {
    $message = "Error fetching students: " . htmlspecialchars($e->getMessage());
    $message_type = "error";
}

// Handle attendance marking
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_attendance'])) {
    try {
        $attendance_date = trim($_POST['attendance_date'] ?? '');
        
        if (empty($attendance_date)) {
            throw new Exception("Please select a date!");
        }

        $count = 0;
        foreach ($students as $student) {
            $student_id = $student['id'];
            $status = $_POST['status_' . $student_id] ?? 'Absent';

            if (!in_array($status, ['Present', 'Absent', 'Leave'])) {
                throw new Exception("Invalid status for student: " . htmlspecialchars($student['name']));
            }

            $remarks = trim($_POST['remarks_' . $student_id] ?? '');
            $remarks_safe = !empty($remarks) ? $remarks : null;

            // Use INSERT ... ON DUPLICATE KEY UPDATE
            $stmt = $conn->prepare(
                "INSERT INTO attendance (student_id, attendance_date, status, remarks) 
                 VALUES (?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE status = ?, remarks = ?"
            );
            
            if (!$stmt) {
                throw new Exception("Database error: " . $conn->error);
            }

            $stmt->bind_param("ississ", $student_id, $attendance_date, $status, $remarks_safe, $status, $remarks_safe);
            
            if (!$stmt->execute()) {
                throw new Exception("Error marking attendance: " . $stmt->error);
            }
            $count++;
            $stmt->close();
        }

        $message = "✓ Attendance marked for " . $count . " student(s) on " . htmlspecialchars($attendance_date);
        $message_type = "success";
    } catch (Exception $e) {
        $message = "✗ Error: " . htmlspecialchars($e->getMessage());
        $message_type = "error";
    }
}

// Handle view attendance
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['view_attendance'])) {
    try {
        $selected_date = trim($_POST['view_date'] ?? date('Y-m-d'));
        
        if (empty($selected_date)) {
            throw new Exception("Please select a date!");
        }

        $view_mode = 'view';
        
        $stmt = $conn->prepare(
            "SELECT a.id, a.student_id, a.status, a.remarks, s.name, s.class 
             FROM attendance a
             JOIN students s ON a.student_id = s.id
             WHERE a.attendance_date = ?
             ORDER BY s.name"
        );
        
        if (!$stmt) {
            throw new Exception("Database error: " . $conn->error);
        }

        $stmt->bind_param("s", $selected_date);
        $stmt->execute();
        $result = $stmt->get_result();
        $attendance_records = $result->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

    } catch (Exception $e) {
        $message = "✗ Error: " . htmlspecialchars($e->getMessage());
        $message_type = "error";
    }
}

// Get today's attendance data for pre-filling
$today = date('Y-m-d');
$stmt = $conn->prepare("SELECT student_id, status FROM attendance WHERE attendance_date = ?");
$stmt->bind_param("s", $today);
$stmt->execute();
$result = $stmt->get_result();
$today_attendance = [];
while ($row = $result->fetch_assoc()) {
    $today_attendance[$row['student_id']] = $row['status'];
}
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance Tracker - EduTrack</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .attendance-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin: 20px 0;
        }

        .attendance-card {
            background: white;
            padding: 15px;
            border-radius: 8px;
            border-left: 4px solid #667eea;
        }

        .attendance-card h4 {
            margin-bottom: 10px;
            color: #333;
        }

        .attendance-options {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .status-radio {
            display: flex;
            align-items: center;
            gap: 5px;
            margin: 8px 0;
        }

        .status-radio input[type="radio"] {
            cursor: pointer;
        }

        .status-radio label {
            cursor: pointer;
            margin: 0;
        }

        .status-badge {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .status-badge.present {
            background: #d4edda;
            color: #155724;
        }

        .status-badge.absent {
            background: #f8d7da;
            color: #721c24;
        }

        .status-badge.leave {
            background: #fff3cd;
            color: #856404;
        }

        .attendance-summary {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin: 20px 0;
        }

        .summary-box {
            background: white;
            padding: 15px;
            border-radius: 8px;
            text-align: center;
            border: 2px solid #e0e0e0;
        }

        .summary-box .number {
            font-size: 28px;
            font-weight: bold;
            color: #667eea;
            margin: 10px 0;
        }

        .summary-box .label {
            color: #666;
            font-size: 12px;
        }

        .tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            border-bottom: 2px solid #e0e0e0;
        }

        .tab {
            padding: 10px 20px;
            border: none;
            background: none;
            cursor: pointer;
            color: #666;
            font-weight: 600;
            border-bottom: 3px solid transparent;
            transition: all 0.3s ease;
        }

        .tab.active {
            color: #667eea;
            border-bottom-color: #667eea;
        }

        .tab:hover {
            color: #667eea;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav>
        <div class="navbar">
            <a href="index.php" class="navbar-brand">
                <i class="fas fa-graduation-cap"></i> EduTrack
            </a>
            <ul class="navbar-menu">
                <li><a href="index.php">Dashboard</a></li>
                <li><a href="view_student.php">Students</a></li>
                <li><a href="add_student.php">Add Student</a></li>
                <li><a href="attendance.php" class="active">Attendance</a></li>
                <li><a href="marks_management.php">Marks</a></li>
                <li><a href="search.php">Search</a></li>
            </ul>
        </div>
    </nav>

    <div class="container">
        <a href="index.php" class="back-btn"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>

        <div class="table-box" style="margin-top: 20px;">
            <h2><i class="fas fa-calendar-check"></i> Attendance Tracker</h2>

            <?php if (!empty($message)): ?>
                <div class="<?php echo $message_type; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <!-- Tabs -->
            <div class="tabs">
                <button class="tab <?php echo ($view_mode === 'mark') ? 'active' : ''; ?>" onclick="switchTab('mark')">
                    <i class="fas fa-check-square"></i> Mark Attendance
                </button>
                <button class="tab <?php echo ($view_mode === 'view') ? 'active' : ''; ?>" onclick="switchTab('view')">
                    <i class="fas fa-history"></i> View Attendance
                </button>
            </div>

            <!-- Mark Attendance Section -->
            <div id="mark-section" style="display: <?php echo ($view_mode === 'mark') ? 'block' : 'none'; ?>;">
                <form method="POST" action="">
                    <div class="form-group">
                        <label for="attendance_date">Select Date *</label>
                        <input 
                            type="date" 
                            id="attendance_date"
                            name="attendance_date" 
                            value="<?php echo htmlspecialchars($selected_date); ?>"
                            min="<?php echo date('Y-m-d'); ?>"
                            required>
                    </div>

                    <?php if (!empty($students)): ?>
                        <h3 style="margin-top: 25px; margin-bottom: 20px; color: #667eea;">
                            Mark Attendance for <?php echo count($students); ?> Student(s)
                        </h3>

                        <?php foreach ($students as $student): ?>
                            <div class="attendance-card">
                                <h4><?php echo htmlspecialchars($student['name']); ?> 
                                    <span style="font-size: 12px; color: #666;">(<?php echo htmlspecialchars($student['class']); ?>)</span>
                                </h4>
                                
                                <div class="status-radio">
                                    <input 
                                        type="radio" 
                                        id="present_<?php echo $student['id']; ?>"
                                        name="status_<?php echo $student['id']; ?>" 
                                        value="Present"
                                        <?php echo (isset($today_attendance[$student['id']]) && $today_attendance[$student['id']] === 'Present') ? 'checked' : ''; ?>>
                                    <label for="present_<?php echo $student['id']; ?>">
                                        <i class="fas fa-check"></i> Present
                                    </label>
                                </div>

                                <div class="status-radio">
                                    <input 
                                        type="radio" 
                                        id="absent_<?php echo $student['id']; ?>"
                                        name="status_<?php echo $student['id']; ?>" 
                                        value="Absent"
                                        <?php echo (isset($today_attendance[$student['id']]) && $today_attendance[$student['id']] === 'Absent') ? 'checked' : (!isset($today_attendance[$student['id']]) ? 'checked' : ''); ?>>
                                    <label for="absent_<?php echo $student['id']; ?>">
                                        <i class="fas fa-times"></i> Absent
                                    </label>
                                </div>

                                <div class="status-radio">
                                    <input 
                                        type="radio" 
                                        id="leave_<?php echo $student['id']; ?>"
                                        name="status_<?php echo $student['id']; ?>" 
                                        value="Leave"
                                        <?php echo (isset($today_attendance[$student['id']]) && $today_attendance[$student['id']] === 'Leave') ? 'checked' : ''; ?>>
                                    <label for="leave_<?php echo $student['id']; ?>">
                                        <i class="fas fa-ban"></i> Leave
                                    </label>
                                </div>

                                <div class="form-group" style="margin-top: 10px;">
                                    <input 
                                        type="text" 
                                        name="remarks_<?php echo $student['id']; ?>"
                                        placeholder="Remarks (optional)"
                                        style="width: 100%; padding: 8px; border: 1px solid #e0e0e0; border-radius: 4px;">
                                </div>
                            </div>
                        <?php endforeach; ?>

                        <button type="submit" name="mark_attendance" style="margin-top: 20px;">
                            <i class="fas fa-save"></i> Save Attendance
                        </button>
                    <?php else: ?>
                        <div class="info">
                            <i class="fas fa-info-circle"></i> No students found. Please add students first.
                        </div>
                    <?php endif; ?>
                </form>
            </div>

            <!-- View Attendance Section -->
            <div id="view-section" style="display: <?php echo ($view_mode === 'view') ? 'block' : 'none'; ?>;">
                <form method="POST" action="">
                    <div class="form-group">
                        <label for="view_date">Select Date to View *</label>
                        <input 
                            type="date" 
                            id="view_date"
                            name="view_date" 
                            value="<?php echo htmlspecialchars($selected_date); ?>"
                            min="<?php echo date('Y-m-d'); ?>"
                            required>
                    </div>
                    <button type="submit" name="view_attendance">
                        <i class="fas fa-search"></i> View Records
                    </button>
                </form>

                <?php if (!empty($attendance_records)): ?>
                    <div class="attendance-summary">
                        <?php 
                        $present = 0;
                        $absent = 0;
                        $leave = 0;
                        foreach ($attendance_records as $record) {
                            if ($record['status'] === 'Present') $present++;
                            elseif ($record['status'] === 'Absent') $absent++;
                            else $leave++;
                        }
                        ?>
                        <div class="summary-box">
                            <div class="label">Present</div>
                            <div class="number" style="color: #28a745;">{{$present}}</div>
                        </div>
                        <div class="summary-box">
                            <div class="label">Absent</div>
                            <div class="number" style="color: #dc3545;">{{$absent}}</div>
                        </div>
                        <div class="summary-box">
                            <div class="label">Leave</div>
                            <div class="number" style="color: #ffc107;">{{$leave}}</div>
                        </div>
                        <div class="summary-box">
                            <div class="label">Total</div>
                            <div class="number">{{count($attendance_records)}}</div>
                        </div>
                    </div>

                    <table>
                        <thead>
                            <tr>
                                <th><i class="fas fa-hashtag"></i> ID</th>
                                <th><i class="fas fa-user"></i> Name</th>
                                <th><i class="fas fa-book"></i> Class</th>
                                <th><i class="fas fa-check-circle"></i> Status</th>
                                <th><i class="fas fa-sticky-note"></i> Remarks</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($attendance_records as $record): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($record['student_id']); ?></td>
                                    <td><?php echo htmlspecialchars($record['name']); ?></td>
                                    <td><?php echo htmlspecialchars($record['class']); ?></td>
                                    <td>
                                        <?php 
                                        $status = $record['status'];
                                        $status_class = strtolower($status);
                                        ?>
                                        <span class="status-badge <?php echo $status_class; ?>">
                                            <?php echo htmlspecialchars($status); ?>
                                        </span>
                                    </td>
                                    <td><?php echo htmlspecialchars($record['remarks'] ?? '-'); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php elseif ($view_mode === 'view'): ?>
                    <div class="info">
                        <i class="fas fa-info-circle"></i> No attendance records found for <?php echo htmlspecialchars($selected_date); ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        function switchTab(tabName) {
            document.getElementById('mark-section').style.display = tabName === 'mark' ? 'block' : 'none';
            document.getElementById('view-section').style.display = tabName === 'view' ? 'block' : 'none';

            // Update tab buttons
            document.querySelectorAll('.tab').forEach(tab => {
                tab.classList.remove('active');
            });
            event.target.classList.add('active');
        }

        // Fix the display values
        let present = <?php echo $present ?? 0; ?>;
        let absent = <?php echo $absent ?? 0; ?>;
        let leave = <?php echo $leave ?? 0; ?>;

        document.addEventListener('DOMContentLoaded', function() {
            // Replace template markers with actual values
            let summaryBoxes = document.querySelectorAll('.summary-box .number');
            if (summaryBoxes.length > 0) {
                summaryBoxes[0].textContent = present;
                if (summaryBoxes.length > 1) summaryBoxes[1].textContent = absent;
                if (summaryBoxes.length > 2) summaryBoxes[2].textContent = leave;
                if (summaryBoxes.length > 3) summaryBoxes[3].textContent = (present + absent + leave);
            }
        });
    </script>
</body>
</html>
