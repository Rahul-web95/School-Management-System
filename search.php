<?php 
include 'db.php';

$results = [];
$search_query = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $search_query = trim($_POST['search'] ?? '');

        if (empty($search_query)) {
            throw new Exception("Please enter a name to search!");
        }

        if (strlen($search_query) < 2) {
            throw new Exception("Search query must be at least 2 characters!");
        }

        // Prepared statement to prevent SQL injection
        $stmt = $conn->prepare("SELECT * FROM students WHERE name LIKE ? ORDER BY id DESC");
        if (!$stmt) {
            throw new Exception("Database error: " . $conn->error);
        }

        $search_param = '%' . $search_query . '%';
        $stmt->bind_param("s", $search_param);

        if ($stmt->execute()) {
            $result = $stmt->get_result();
            $results = $result->fetch_all(MYSQLI_ASSOC);
        } else {
            throw new Exception("Error searching: " . $stmt->error);
        }
        $stmt->close();
    } catch (Exception $e) {
        $error_message = htmlspecialchars($e->getMessage());
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Search Student - EduTrack</title>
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
                <li><a href="add_student.php">Add Student</a></li>
                <li><a href="attendance.php">Attendance</a></li>
                <li><a href="marks_management.php">Marks</a></li>
                <li><a href="search.php" class="active">Search</a></li>
            </ul>
        </div>
    </nav>

    <div class="container">
        <a href="index.php" class="back-btn"><i class="fas fa-arrow-left"></i> Back</a>

        <div class="form-box">
            <h2><i class="fas fa-search"></i> Search Student</h2>

            <?php if (isset($error_message)): ?>
                <div class="error">
                    ✗ <?php echo $error_message; ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="form-group">
                    <label for="search">Student Name *</label>
                    <input 
                        type="text" 
                        id="search"
                        name="search" 
                        placeholder="Enter student name"
                        value="<?php echo htmlspecialchars($search_query); ?>"
                        required>
                </div>
                <button type="submit"><i class="fas fa-search"></i> Search</button>
            </form>
        </div>

        <?php if ($_SERVER['REQUEST_METHOD'] === 'POST'): ?>
            <?php if (!empty($results)): ?>
                <div class="table-box" style="margin-top: 30px;">
                    <h3><i class="fas fa-check-circle" style="color: green;"></i> Found <?php echo count($results); ?> Result(s)</h3>
                    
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
                            <?php foreach ($results as $student): ?>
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
                                            <a href="view_student.php" class="btn-small" style="background: #007bff; color: white;">
                                                <i class="fas fa-list"></i> View All
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="error" style="margin-top: 20px;">
                    <i class="fas fa-times-circle"></i> No students found matching "<?php echo htmlspecialchars($search_query); ?>"
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</body>
</html>