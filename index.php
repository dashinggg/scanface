<?php
// Database connection
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "face_recognition";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$today = date('Y-m-d');

// Get settings
$settings = $conn->query("SELECT * FROM settings LIMIT 1")->fetch_assoc();

// Get total students
$total_students = $conn->query("SELECT COUNT(*) as count FROM users")->fetch_assoc()['count'];

// Get total check-ins today
$total_checkins = $conn->query("SELECT COUNT(*) as count FROM scans WHERE DATE(scan_time) = '$today'")->fetch_assoc()['count'];

// Get on time (before late grace period end)
$on_time = $conn->query("SELECT COUNT(*) as count FROM scans WHERE DATE(scan_time) = '$today' AND TIME(scan_time) <= '{$settings['late_grace_period_end']}'")->fetch_assoc()['count'];

// Get late (after late grace period end)
$late = $conn->query("SELECT COUNT(*) as count FROM scans WHERE DATE(scan_time) = '$today' AND TIME(scan_time) > '{$settings['late_grace_period_end']}'")->fetch_assoc()['count'];

// Get checked out (unique users who checked in today)
$checked_out = $conn->query("SELECT COUNT(DISTINCT user_id) as count FROM scans WHERE DATE(scan_time) = '$today'")->fetch_assoc()['count'];

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container-fluid">
            <a class="navbar-brand" href="#"><i class="bi bi-shield-check me-2"></i>Admin Panel</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link active" aria-current="page" href="index.php">Dashboard</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="attendance.php">Attendance</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="register.php">Register</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="scan.php">Scan</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="students.php">Students</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="settings.php">Settings</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container-fluid py-4">
        <div class="row">
            <div class="col-12">
                <h2 class="mb-4">Dashboard - <?php echo date('F j, Y'); ?></h2>

                <!-- Metrics Cards -->
                <div class="row mb-4">
                    <div class="col-md-2 col-sm-6 mb-3">
                        <div class="card text-center h-100">
                            <div class="card-body">
                                <i class="bi bi-people-fill fs-1 text-primary mb-2"></i>
                                <h5 class="card-title">Total Students</h5>
                                <h3 class="text-primary"><?php echo $total_students; ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2 col-sm-6 mb-3">
                        <div class="card text-center h-100">
                            <div class="card-body">
                                <i class="bi bi-check-circle-fill fs-1 text-success mb-2"></i>
                                <h5 class="card-title">Check-ins Today</h5>
                                <h3 class="text-success"><?php echo $total_checkins; ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2 col-sm-6 mb-3">
                        <div class="card text-center h-100">
                            <div class="card-body">
                                <i class="bi bi-clock fs-1 text-info mb-2"></i>
                                <h5 class="card-title">On Time</h5>
                                <h3 class="text-info"><?php echo $on_time; ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2 col-sm-6 mb-3">
                        <div class="card text-center h-100">
                            <div class="card-body">
                                <i class="bi bi-exclamation-triangle-fill fs-1 text-warning mb-2"></i>
                                <h5 class="card-title">Late</h5>
                                <h3 class="text-warning"><?php echo $late; ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2 col-sm-6 mb-3">
                        <div class="card text-center h-100">
                            <div class="card-body">
                                <i class="bi bi-box-arrow-right fs-1 text-secondary mb-2"></i>
                                <h5 class="card-title">Checked Out</h5>
                                <h3 class="text-secondary"><?php echo $checked_out; ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2 col-sm-6 mb-3">
                        <div class="card text-center h-100">
                            <div class="card-body">
                                <i class="bi bi-graph-up fs-1 text-dark mb-2"></i>
                                <h5 class="card-title">Attendance Rate</h5>
                                <h3 class="text-dark"><?php echo $total_students > 0 ? round(($checked_out / $total_students) * 100) : 0; ?>%</h3>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Chart Row -->
                <div class="row justify-content-center">
                    <div class="col-lg-6 mb-4">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Today's Attendance Status</h5>
                            </div>
                            <div class="card-body">
                                <canvas id="attendanceChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="text-center mt-4">
                    <a href="attendance.php" class="btn btn-info me-2">
                        <i class="bi bi-calendar-check me-2"></i>View Attendance Records
                    </a>
                    <a href="students.php" class="btn btn-warning me-2">
                        <i class="bi bi-people me-2"></i>View Students
                    </a>
                    <a href="register.php" class="btn btn-primary me-2">
                        <i class="bi bi-person-plus me-2"></i>Register New User
                    </a>
                    <a href="scan.php" class="btn btn-success">
                        <i class="bi bi-camera me-2"></i>Scan Face
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const ctx = document.getElementById('attendanceChart').getContext('2d');
        const attendanceChart = new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: ['On Time', 'Late'],
                datasets: [{
                    data: [<?php echo $on_time; ?>, <?php echo $late; ?>],
                    backgroundColor: [
                        'rgba(25, 135, 84, 0.8)',
                        'rgba(255, 193, 7, 0.8)'
                    ],
                    borderColor: [
                        'rgba(25, 135, 84, 1)',
                        'rgba(255, 193, 7, 1)'
                    ],
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'bottom',
                    }
                }
            }
        });
    </script>
</body>
</html>