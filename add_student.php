<?php 
include 'db.php';

$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $name = trim($_POST['name'] ?? '');
        $class = trim($_POST['class'] ?? '');

        // Validation
        if (empty($name) || empty($class)) {
            throw new Exception("All fields are required!");
        }

        if (strlen($name) < 2 || strlen($name) > 100) {
            throw new Exception("Name must be between 2 and 100 characters!");
        }

        // Prepared statement to prevent SQL injection
        $stmt = $conn->prepare("INSERT INTO students (name, class) VALUES (?, ?)");
        if (!$stmt) {
            throw new Exception("Database error: " . $conn->error);
        }

        $stmt->bind_param("ss", $name, $class);
        
        if ($stmt->execute()) {
            $message = "✓ Student added successfully!";
            $message_type = "success";
            // Clear form
            $_POST = array();
        } else {
            throw new Exception("Error adding student: " . $stmt->error);
        }
        $stmt->close();
    } catch (Exception $e) {
        $message = "✗ Error: " . htmlspecialchars($e->getMessage());
        $message_type = "error";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Student - EduTrack</title>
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
                <li><a href="view_student.php">Students</a></li>
                <li><a href="add_student.php" class="active">Add Student</a></li>
                <li><a href="attendance.php">Attendance</a></li>
                <li><a href="marks_management.php">Marks</a></li>
                <li><a href="search.php">Search</a></li>
            </ul>
        </div>
    </nav>

    <div class="container">
        <a href="index.php" class="back-btn"><i class="fas fa-arrow-left"></i> Back</a>
        
        <div class="form-box">
            <h2><i class="fas fa-user-plus"></i> Add New Student</h2>

            <?php if (!empty($message)): ?>
                <div class="<?php echo $message_type; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="form-group">
                    <label for="name">Full Name *</label>
                    <input 
                        type="text" 
                        id="name"
                        name="name" 
                        placeholder="Enter student name"
                        value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>"
                        required>
                </div>

                <div class="form-group">
                    <label for="class">Class *</label>
                    <input 
                        type="text" 
                        id="class"
                        name="class" 
                        placeholder="e.g., Grade 10-A"
                        value="<?php echo htmlspecialchars($_POST['class'] ?? ''); ?>"
                        required>
                </div>

                <button type="submit"><i class="fas fa-save"></i> Add Student</button>
            </form>
        </div>
    </div>
</body>
</html>