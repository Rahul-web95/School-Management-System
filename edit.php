<?php
include 'db.php';

$student = null;
$message = '';
$message_type = '';

try {
    // Get student ID from URL
    if (!isset($_GET['id']) || empty($_GET['id'])) {
        throw new Exception("Student ID not provided!");
    }

    $student_id = intval($_GET['id']);

    // Fetch student data
    $stmt = $conn->prepare("SELECT * FROM students WHERE id = ?");
    if (!$stmt) {
        throw new Exception("Database error: " . $conn->error);
    }

    $stmt->bind_param("i", $student_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $student = $result->fetch_assoc();
    $stmt->close();

    if (!$student) {
        throw new Exception("Student not found!");
    }

    // Handle form submission
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $name = trim($_POST['name'] ?? '');
        $class = trim($_POST['class'] ?? '');
        $marks = trim($_POST['marks'] ?? '');

        // Validation
        if (empty($name) || empty($class) || empty($marks)) {
            throw new Exception("All fields are required!");
        }

        if (strlen($name) < 2 || strlen($name) > 100) {
            throw new Exception("Name must be between 2 and 100 characters!");
        }

        if (!is_numeric($marks) || $marks < 0 || $marks > 100) {
            throw new Exception("Marks must be a number between 0 and 100!");
        }

        // Update student
        $update_stmt = $conn->prepare("UPDATE students SET name = ?, class = ?, marks = ? WHERE id = ?");
        if (!$update_stmt) {
            throw new Exception("Database error: " . $conn->error);
        }

        $update_stmt->bind_param("ssdi", $name, $class, $marks, $student_id);

        if ($update_stmt->execute()) {
            $message = "✓ Student updated successfully!";
            $message_type = "success";
            // Refresh student data
            $student['name'] = $name;
            $student['class'] = $class;
            $student['marks'] = $marks;
        } else {
            throw new Exception("Error updating student: " . $update_stmt->error);
        }
        $update_stmt->close();
    }
} catch (Exception $e) {
    $message = "✗ Error: " . htmlspecialchars($e->getMessage());
    $message_type = "error";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Student - EduTrack</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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
                <li><a href="view_student.php" class="active">Students</a></li>
                <li><a href="add_student.php">Add Student</a></li>
                <li><a href="attendance.php">Attendance</a></li>
                <li><a href="marks_management.php">Marks</a></li>
                <li><a href="search.php">Search</a></li>
            </ul>
        </div>
    </nav>

    <div class="container">
        <a href="view_student.php" class="back-btn"><i class="fas fa-arrow-left"></i> Back to Students</a>

        <?php if (!empty($message)): ?>
            <div style="max-width: 500px; margin: 0 auto 20px;">
                <div class="<?php echo $message_type; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($student): ?>
            <div class="form-box">
                <h2><i class="fas fa-edit"></i> Edit Student</h2>

                <form method="POST" action="">
                    <div class="form-group">
                        <label for="id">Student ID</label>
                        <input 
                            type="text" 
                            id="id"
                            value="<?php echo htmlspecialchars($student['id']); ?>"
                            disabled>
                    </div>

                    <div class="form-group">
                        <label for="name">Full Name *</label>
                        <input 
                            type="text" 
                            id="name"
                            name="name" 
                            placeholder="Enter student name"
                            value="<?php echo htmlspecialchars($student['name']); ?>"
                            required>
                    </div>

                    <div class="form-group">
                        <label for="class">Class *</label>
                        <input 
                            type="text" 
                            id="class"
                            name="class" 
                            placeholder="e.g., Grade 10-A"
                            value="<?php echo htmlspecialchars($student['class']); ?>"
                            required>
                    </div>

                    <div class="form-group">
                        <label for="marks">Marks (0-100) *</label>
                        <input 
                            type="number" 
                            id="marks"
                            name="marks" 
                            placeholder="Enter marks"
                            min="0" 
                            max="100"
                            value="<?php echo htmlspecialchars($student['marks']); ?>"
                            required>
                    </div>

                    <button type="submit"><i class="fas fa-save"></i> Update Student</button>
                </form>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>