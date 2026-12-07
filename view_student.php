<?php 
include 'db.php';

$message = '';
$message_type = '';

// Handle delete action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    try {
        $delete_id = intval($_POST['delete_id']);
        
        $stmt = $conn->prepare("DELETE FROM students WHERE id = ?");
        if (!$stmt) {
            throw new Exception("Database error: " . $conn->error);
        }
        
        $stmt->bind_param("i", $delete_id);
        
        if ($stmt->execute()) {
            $message = "✓ Student deleted successfully!";
            $message_type = "success";
        } else {
            throw new Exception("Error deleting student: " . $stmt->error);
        }
        $stmt->close();
    } catch (Exception $e) {
        $message = "✗ Error: " . htmlspecialchars($e->getMessage());
        $message_type = "error";
    }
}

// Fetch all students
try {
    $result = $conn->query("SELECT * FROM students ORDER BY id DESC");
    if (!$result) {
        throw new Exception("Database error: " . $conn->error);
    }
    $students = $result->fetch_all(MYSQLI_ASSOC);
} catch (Exception $e) {
    $students = [];
    $message = "✗ Error: " . htmlspecialchars($e->getMessage());
    $message_type = "error";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student List - EduTrack</title>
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
        <a href="index.php" class="back-btn"><i class="fas fa-arrow-left"></i> Back</a>

        <div class="table-box">
            <h2><i class="fas fa-list"></i> Student List</h2>

            <?php if (!empty($message)): ?>
                <div class="<?php echo $message_type; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($students)): ?>
                <table>
                    <thead>
                        <tr>
                            <th><i class="fas fa-hashtag"></i> ID</th>
                            <th><i class="fas fa-user"></i> Name</th>
                            <th><i class="fas fa-book"></i> Class</th>
                            <th><i class="fas fa-star"></i> Marks</th>
                            <th><i class="fas fa-cog"></i> Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($students as $student): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($student['id']); ?></td>
                                <td><?php echo htmlspecialchars($student['name']); ?></td>
                                <td><?php echo htmlspecialchars($student['class']); ?></td>
                                <td><?php echo htmlspecialchars($student['marks']); ?>/100</td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="edit.php?id=<?php echo htmlspecialchars($student['id']); ?>" class="edit-btn btn-small">
                                            <i class="fas fa-edit"></i> Edit
                                        </a>
                                        <form method="POST" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this student?');">
                                            <input type="hidden" name="delete_id" value="<?php echo htmlspecialchars($student['id']); ?>">
                                            <button type="submit" class="delete-btn btn-small">
                                                <i class="fas fa-trash"></i> Delete
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="info">
                    <i class="fas fa-info-circle"></i> No students found. <a href="add_student.php">Add a student</a> to get started.
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>