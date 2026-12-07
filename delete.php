<?php
include 'db.php';

try {
    if (!isset($_GET['id']) || empty($_GET['id'])) {
        throw new Exception("Student ID not provided!");
    }

    $student_id = intval($_GET['id']);

    // Prepare statement to prevent SQL injection
    $stmt = $conn->prepare("DELETE FROM students WHERE id = ?");
    if (!$stmt) {
        throw new Exception("Database error: " . $conn->error);
    }

    $stmt->bind_param("i", $student_id);

    if (!$stmt->execute()) {
        throw new Exception("Error deleting student: " . $stmt->error);
    }

    $stmt->close();
    
    // Redirect with success message
    $_SESSION['message'] = "Student deleted successfully!";
    $_SESSION['message_type'] = "success";
    
} catch (Exception $e) {
    $_SESSION['message'] = "Error: " . htmlspecialchars($e->getMessage());
    $_SESSION['message_type'] = "error";
}

// Redirect back to student list
header("Location: view_student.php");
exit();
?>