<?php 
include 'db.php';

$message = '';
$message_type = '';
$students = [];
$marks_records = [];
$view_mode = 'unit_tests'; // 'unit_tests', 'exams', or 'view'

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

// Handle adding/updating marks
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_marks'])) {
    try {
        $student_id = intval($_POST['student_id'] ?? 0);
        $subject = trim($_POST['subject'] ?? '');
        $exam_name = trim($_POST['exam_name'] ?? '');
        $marks_obtained = floatval($_POST['marks_obtained'] ?? 0);
        $total_marks = floatval($_POST['total_marks'] ?? 100);
        $exam_date = trim($_POST['exam_date'] ?? date('Y-m-d'));

        // Validation
        if ($student_id <= 0) {
            throw new Exception("Please select a student!");
        }
        if (empty($subject) || strlen($subject) < 2) {
            throw new Exception("Subject must be at least 2 characters!");
        }
        if (empty($exam_name) || strlen($exam_name) < 2) {
            throw new Exception("Exam name must be at least 2 characters!");
        }
        if ($marks_obtained < 0 || $total_marks <= 0) {
            throw new Exception("Marks must be valid numbers!");
        }
        if ($marks_obtained > $total_marks) {
            throw new Exception("Obtained marks cannot exceed total marks!");
        }

        // Insert marks
        $stmt = $conn->prepare(
            "INSERT INTO marks (student_id, subject, exam_name, marks_obtained, total_marks, exam_date)
             VALUES (?, ?, ?, ?, ?, ?)"
        );

        if (!$stmt) {
            throw new Exception("Database error: " . $conn->error);
        }

        $stmt->bind_param("issdds", $student_id, $subject, $exam_name, $marks_obtained, $total_marks, $exam_date);

        if ($stmt->execute()) {
            $message = "✓ Marks added successfully!";
            $message_type = "success";
            $_POST = array();
        } else {
            throw new Exception("Error adding marks: " . $stmt->error);
        }
        $stmt->close();

    } catch (Exception $e) {
        $message = "✗ Error: " . htmlspecialchars($e->getMessage());
        $message_type = "error";
    }
}

// Handle viewing marks
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['view_marks'])) {
    try {
        $view_mode = 'view';
        $filter_student = $_POST['filter_student'] ?? '';
        $filter_exam = $_POST['filter_exam'] ?? '';

        $query = "SELECT m.*, s.name, s.class FROM marks m 
                 JOIN students s ON m.student_id = s.id WHERE 1=1";
        $params = [];
        $types = '';

        if (!empty($filter_student)) {
            $query .= " AND m.student_id = ?";
            $params[] = intval($filter_student);
            $types .= 'i';
        }

        if (!empty($filter_exam)) {
            $query .= " AND m.exam_name LIKE ?";
            $params[] = '%' . $filter_exam . '%';
            $types .= 's';
        }

        $query .= " ORDER BY m.exam_date DESC, s.name";

        if (!empty($params)) {
            $stmt = $conn->prepare($query);
            if (!$stmt) {
                throw new Exception("Database error: " . $conn->error);
            }
            $stmt->bind_param($types, ...$params);
            $stmt->execute();
            $result = $stmt->get_result();
            $marks_records = $result->fetch_all(MYSQLI_ASSOC);
            $stmt->close();
        } else {
            $result = $conn->query($query);
            if ($result) {
                $marks_records = $result->fetch_all(MYSQLI_ASSOC);
            }
        }

    } catch (Exception $e) {
        $message = "✗ Error: " . htmlspecialchars($e->getMessage());
        $message_type = "error";
    }
}

// Handle delete marks
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_marks_id'])) {
    try {
        $marks_id = intval($_POST['delete_marks_id']);

        $stmt = $conn->prepare("DELETE FROM marks WHERE id = ?");
        if (!$stmt) {
            throw new Exception("Database error: " . $conn->error);
        }

        $stmt->bind_param("i", $marks_id);

        if ($stmt->execute()) {
            $message = "✓ Marks record deleted successfully!";
            $message_type = "success";
        } else {
            throw new Exception("Error deleting marks: " . $stmt->error);
        }
        $stmt->close();
    } catch (Exception $e) {
        $message = "✗ Error: " . htmlspecialchars($e->getMessage());
        $message_type = "error";
    }
}

// Get unique exams for filter
$exams = [];
$result = $conn->query("SELECT DISTINCT exam_name FROM marks ORDER BY exam_name");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $exams[] = $row['exam_name'];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Marks Management - EduTrack</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .marks-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin: 20px 0;
        }

        .grade-badge {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 4px;
            font-weight: 600;
            font-size: 13px;
        }

        .grade-badge.excellent {
            background: #d4edda;
            color: #155724;
        }

        .grade-badge.good {
            background: #d1ecf1;
            color: #0c5460;
        }

        .grade-badge.average {
            background: #fff3cd;
            color: #856404;
        }

        .grade-badge.poor {
            background: #f8d7da;
            color: #721c24;
        }

        .stats-box {
            background: white;
            padding: 15px;
            border-radius: 8px;
            text-align: center;
            border-left: 4px solid #667eea;
        }

        .stats-box .stat-number {
            font-size: 28px;
            font-weight: bold;
            color: #667eea;
            margin: 10px 0;
        }

        .stats-box .stat-label {
            color: #666;
            font-size: 12px;
        }

        .percentage-bar {
            background: #e0e0e0;
            border-radius: 4px;
            height: 8px;
            margin: 8px 0;
            overflow: hidden;
        }

        .percentage-fill {
            height: 100%;
            background: linear-gradient(90deg, #667eea 0%, #764ba2 100%);
            border-radius: 4px;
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

        .filter-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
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
                <li><a href="attendance.php">Attendance</a></li>
                <li><a href="marks_management.php" class="active">Marks</a></li>
                <li><a href="search.php">Search</a></li>
            </ul>
        </div>
    </nav>

    <div class="container">
        <a href="index.php" class="back-btn"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>

        <div class="table-box" style="margin-top: 20px;">
            <h2><i class="fas fa-chart-bar"></i> Marks Management</h2>

            <?php if (!empty($message)): ?>
                <div class="<?php echo $message_type; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <!-- Tabs -->
            <div class="tabs">
                <button class="tab <?php echo ($view_mode === 'unit_tests') ? 'active' : ''; ?>" onclick="switchTab('unit_tests')">
                    <i class="fas fa-tasks"></i> Unit Tests & Class Tests
                </button>
                <button class="tab <?php echo ($view_mode === 'exams') ? 'active' : ''; ?>" onclick="switchTab('exams')">
                    <i class="fas fa-graduation-cap"></i> Main Exams
                </button>
                <button class="tab <?php echo ($view_mode === 'view') ? 'active' : ''; ?>" onclick="switchTab('view')">
                    <i class="fas fa-eye"></i> View All Marks
                </button>
            </div>

            <!-- Add Unit Tests Section -->
            <div id="unit_tests-section" style="display: <?php echo ($view_mode === 'unit_tests') ? 'block' : 'none'; ?>;">
                <div class="form-box">
                    <h3 style="color: #667eea; margin-bottom: 20px;"><i class="fas fa-tasks"></i> Add Unit Tests & Class Tests</h3>

                    <form method="POST" action="">
                        <div class="form-group">
                            <label for="student_id_tests">Select Student *</label>
                            <select id="student_id_tests" name="student_id" required>
                                <option value="">-- Select Student --</option>
                                <?php foreach ($students as $student): ?>
                                    <option value="<?php echo $student['id']; ?>">
                                        <?php echo htmlspecialchars($student['name']) . ' (' . htmlspecialchars($student['class']) . ')'; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="subject_tests">Subject *</label>
                            <select 
                                id="subject_tests"
                                name="subject" 
                                required>
                                <option value="">-- Select Subject --</option>
                                <option value="Mathematics">Mathematics</option>
                                <option value="English">English</option>
                                <option value="Science">Science</option>
                                <option value="Social Studies">Social Studies</option>
                                <option value="Hindi">Hindi</option>
                                <option value="Physical Education">Physical Education</option>
                                <option value="Computer Science">Computer Science</option>
                                <option value="Biology">Biology</option>
                                <option value="Chemistry">Chemistry</option>
                                <option value="Physics">Physics</option>
                                <option value="History">History</option>
                                <option value="Geography">Geography</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="exam_name_tests">Test Type *</label>
                            <select 
                                id="exam_name_tests"
                                name="exam_name" 
                                required>
                                <option value="">-- Select Test Type --</option>
                                <option value="Unit Test 1">Unit Test 1</option>
                                <option value="Unit Test 2">Unit Test 2</option>
                                <option value="Unit Test 3">Unit Test 3</option>
                                <option value="Class Test">Class Test</option>
                                <option value="Quiz">Quiz</option>
                                <option value="Assignment">Assignment</option>
                                <option value="Practicals">Practicals</option>
                            </select>
                        </div>

                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                            <div class="form-group">
                                <label for="marks_obtained_tests">Marks Obtained *</label>
                                <input 
                                    type="number" 
                                    id="marks_obtained_tests"
                                    name="marks_obtained" 
                                    placeholder="Marks obtained"
                                    step="0.01"
                                    min="0"
                                    required>
                            </div>

                            <div class="form-group">
                                <label for="total_marks_tests">Total Marks *</label>
                                <input 
                                    type="number" 
                                    id="total_marks_tests"
                                    name="total_marks" 
                                    placeholder="Total marks"
                                    step="0.01"
                                    min="1"
                                    value="50"
                                    required>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="exam_date_tests">Test Date *</label>
                            <input 
                                type="date" 
                                id="exam_date_tests"
                                name="exam_date" 
                                value="<?php echo date('Y-m-d'); ?>"
                                min="<?php echo date('Y-m-d'); ?>"
                                required>
                        </div>

                        <button type="submit" name="add_marks">
                            <i class="fas fa-save"></i> Save Test Marks
                        </button>
                    </form>
                </div>
            </div>

            <!-- Add Main Exams Section -->
            <div id="exams-section" style="display: <?php echo ($view_mode === 'exams') ? 'block' : 'none'; ?>;">
                <div class="form-box">
                    <h3 style="color: #667eea; margin-bottom: 20px;"><i class="fas fa-graduation-cap"></i> Add Main Exams</h3>

                    <form method="POST" action="">
                        <div class="form-group">
                            <label for="student_id_exams">Select Student *</label>
                            <select id="student_id_exams" name="student_id" required>
                                <option value="">-- Select Student --</option>
                                <?php foreach ($students as $student): ?>
                                    <option value="<?php echo $student['id']; ?>">
                                        <?php echo htmlspecialchars($student['name']) . ' (' . htmlspecialchars($student['class']) . ')'; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="subject_exams">Subject *</label>
                            <select 
                                id="subject_exams"
                                name="subject" 
                                required>
                                <option value="">-- Select Subject --</option>
                                <option value="Mathematics">Mathematics</option>
                                <option value="English">English</option>
                                <option value="Science">Science</option>
                                <option value="Social Studies">Social Studies</option>
                                <option value="Hindi">Hindi</option>
                                <option value="Physical Education">Physical Education</option>
                                <option value="Computer Science">Computer Science</option>
                                <option value="Biology">Biology</option>
                                <option value="Chemistry">Chemistry</option>
                                <option value="Physics">Physics</option>
                                <option value="History">History</option>
                                <option value="Geography">Geography</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="exam_name_exams">Exam Type *</label>
                            <select 
                                id="exam_name_exams"
                                name="exam_name" 
                                required>
                                <option value="">-- Select Exam Type --</option>
                                <option value="Midterm">Midterm</option>
                                <option value="Pre-Final">Pre-Final</option>
                                <option value="Final Exam">Final Exam</option>
                            </select>
                        </div>

                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                            <div class="form-group">
                                <label for="marks_obtained_exams">Marks Obtained *</label>
                                <input 
                                    type="number" 
                                    id="marks_obtained_exams"
                                    name="marks_obtained" 
                                    placeholder="Marks obtained"
                                    step="0.01"
                                    min="0"
                                    required>
                            </div>

                            <div class="form-group">
                                <label for="total_marks_exams">Total Marks *</label>
                                <input 
                                    type="number" 
                                    id="total_marks_exams"
                                    name="total_marks" 
                                    placeholder="Total marks"
                                    step="0.01"
                                    min="1"
                                    value="100"
                                    required>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="exam_date_exams">Exam Date *</label>
                            <input 
                                type="date" 
                                id="exam_date_exams"
                                name="exam_date" 
                                value="<?php echo date('Y-m-d'); ?>"
                                min="<?php echo date('Y-m-d'); ?>"
                                required>
                        </div>

                        <button type="submit" name="add_marks">
                            <i class="fas fa-save"></i> Save Exam Marks
                        </button>
                    </form>
                </div>
            </div>

            <!-- View Marks Section -->
            <div id="view-section" style="display: <?php echo ($view_mode === 'view') ? 'block' : 'none'; ?>;">
                <form method="POST" action="">
                    <div class="filter-row">
                        <div class="form-group">
                            <label for="filter_student">Filter by Student</label>
                            <select id="filter_student" name="filter_student">
                                <option value="">-- All Students --</option>
                                <?php foreach ($students as $student): ?>
                                    <option value="<?php echo $student['id']; ?>">
                                        <?php echo htmlspecialchars($student['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="filter_exam">Filter by Exam</label>
                            <select id="filter_exam" name="filter_exam">
                                <option value="">-- All Exams --</option>
                                <?php foreach ($exams as $exam): ?>
                                    <option value="<?php echo htmlspecialchars($exam); ?>">
                                        <?php echo htmlspecialchars($exam); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <button type="submit" name="view_marks" style="margin-bottom: 20px;">
                        <i class="fas fa-search"></i> View Records
                    </button>
                </form>

                <?php if (!empty($marks_records)): ?>
                    <table>
                        <thead>
                            <tr>
                                <th><i class="fas fa-user"></i> Student Name</th>
                                <th><i class="fas fa-book"></i> Subject</th>
                                <th><i class="fas fa-file-alt"></i> Exam</th>
                                <th><i class="fas fa-star"></i> Marks</th>
                                <th><i class="fas fa-percentage"></i> Percentage</th>
                                <th><i class="fas fa-medal"></i> Grade</th>
                                <th><i class="fas fa-calendar"></i> Date</th>
                                <th><i class="fas fa-cog"></i> Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($marks_records as $record): ?>
                                <?php 
                                $percentage = ($record['marks_obtained'] / $record['total_marks']) * 100;
                                if ($percentage >= 90) {
                                    $grade = 'A+';
                                    $badge_class = 'excellent';
                                } elseif ($percentage >= 80) {
                                    $grade = 'A';
                                    $badge_class = 'excellent';
                                } elseif ($percentage >= 70) {
                                    $grade = 'B';
                                    $badge_class = 'good';
                                } elseif ($percentage >= 60) {
                                    $grade = 'C';
                                    $badge_class = 'average';
                                } else {
                                    $grade = 'D';
                                    $badge_class = 'poor';
                                }
                                ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($record['name']); ?></td>
                                    <td><?php echo htmlspecialchars($record['subject']); ?></td>
                                    <td><?php echo htmlspecialchars($record['exam_name']); ?></td>
                                    <td>
                                        <?php echo htmlspecialchars($record['marks_obtained']); ?> / <?php echo htmlspecialchars($record['total_marks']); ?>
                                        <div class="percentage-bar">
                                            <div class="percentage-fill" style="width: <?php echo $percentage; ?>%"></div>
                                        </div>
                                    </td>
                                    <td><?php echo number_format($percentage, 2); ?>%</td>
                                    <td>
                                        <span class="grade-badge <?php echo $badge_class; ?>">
                                            <?php echo $grade; ?>
                                        </span>
                                    </td>
                                    <td><?php echo htmlspecialchars($record['exam_date']); ?></td>
                                    <td>
                                        <form method="POST" style="display: inline;" onsubmit="return confirm('Delete this mark record?');">
                                            <input type="hidden" name="delete_marks_id" value="<?php echo $record['id']; ?>">
                                            <button type="submit" class="delete-btn btn-small">
                                                <i class="fas fa-trash"></i> Delete
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php elseif ($view_mode === 'view'): ?>
                    <div class="info">
                        <i class="fas fa-info-circle"></i> No marks records found. Add marks to get started.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        function switchTab(tabName) {
            document.getElementById('unit_tests-section').style.display = tabName === 'unit_tests' ? 'block' : 'none';
            document.getElementById('exams-section').style.display = tabName === 'exams' ? 'block' : 'none';
            document.getElementById('view-section').style.display = tabName === 'view' ? 'block' : 'none';

            // Update tab buttons
            document.querySelectorAll('.tab').forEach(tab => {
                tab.classList.remove('active');
            });
            event.target.classList.add('active');
        }

        // Auto-populate exam type when subject is selected (Unit Tests)
        document.getElementById('subject_tests')?.addEventListener('change', function() {
            if (this.value) {
                const examDropdown = document.getElementById('exam_name_tests');
                // Select Unit Test 1 by default
                examDropdown.value = 'Unit Test 1';
            }
        });

        // Auto-populate exam type when subject is selected (Main Exams)
        document.getElementById('subject_exams')?.addEventListener('change', function() {
            if (this.value) {
                const examDropdown = document.getElementById('exam_name_exams');
                // Select Final Exam by default
                examDropdown.value = 'Final Exam';
            }
        });
    </script>
</body>
</html>
