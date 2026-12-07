<?php include 'db.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EduTrack</title>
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
                <li><a href="index.php" class="active">Dashboard</a></li>
                <li><a href="view_student.php">Students</a></li>
                <li><a href="add_student.php">Add Student</a></li>
                <li><a href="attendance.php">Attendance</a></li>
                <li><a href="marks_management.php">Marks</a></li>
                <li><a href="search.php">Search</a></li>
            </ul>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="container">
        <div class="page-header">
            <h1>🎓 EduTrack</h1>
            <p>Manage your students efficiently and effectively</p>
        </div>

        <div class="menu">
            <a href="view_student.php" class="menu-card">
                <i class="fas fa-list"></i>
                <div>View Students</div>
            </a>
            <a href="add_student.php" class="menu-card">
                <i class="fas fa-user-plus"></i>
                <div>Add New Student</div>
            </a>
            <a href="search.php" class="menu-card">
                <i class="fas fa-search"></i>
                <div>Search Student</div>
            </a>
            <a href="attendance.php" class="menu-card">
                <i class="fas fa-calendar-check"></i>
                <div>Attendance Tracker</div>
            </a>
            <a href="marks_management.php" class="menu-card">
                <i class="fas fa-chart-bar"></i>
                <div>Marks Management</div>
            </a>
        </div>
    </div>
</body>
</html>