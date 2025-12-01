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

$message = "";

// Get current settings
$settings = $conn->query("SELECT * FROM settings LIMIT 1")->fetch_assoc();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $school_start_time = $_POST['school_start_time'];
    $late_grace_period_end = $_POST['late_grace_period_end'];
    $rest_period_start = $_POST['rest_period_start'];
    $rest_period_end = $_POST['rest_period_end'];
    $minimum_checkout_hours = $_POST['minimum_checkout_hours'];

    $stmt = $conn->prepare("UPDATE settings SET school_start_time = ?, late_grace_period_end = ?, rest_period_start = ?, rest_period_end = ?, minimum_checkout_hours = ? WHERE id = ?");
    $stmt->bind_param("ssssii", $school_start_time, $late_grace_period_end, $rest_period_start, $rest_period_end, $minimum_checkout_hours, $settings['id']);

    if ($stmt->execute()) {
        $message = "Settings updated successfully!";
        // Refresh settings
        $settings = $conn->query("SELECT * FROM settings LIMIT 1")->fetch_assoc();
    } else {
        $message = "Error updating settings: " . $stmt->error;
    }

    $stmt->close();
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - Admin Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link rel="stylesheet" href="style.css">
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
                        <a class="nav-link" href="index.php">Dashboard</a>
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
                        <a class="nav-link active" aria-current="page" href="settings.php">Settings</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-lg-6">
                <div class="card shadow-lg border-0">
                    <div class="card-header bg-primary text-white text-center">
                        <h4 class="mb-0"><i class="bi bi-gear-fill me-2"></i>System Settings</h4>
                    </div>
                    <div class="card-body p-4">
                        <?php if ($message): ?>
                            <div class="alert alert-<?php echo strpos($message, 'successfully') !== false ? 'success' : 'danger'; ?> alert-dismissible fade show" role="alert">
                                <i class="bi bi-<?php echo strpos($message, 'successfully') !== false ? 'check-circle' : 'exclamation-triangle'; ?>-fill me-2"></i>
                                <?php echo $message; ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                            </div>
                        <?php endif; ?>

                        <form method="POST">
                            <div class="mb-3">
                                <label for="school_start_time" class="form-label">School Start Time</label>
                                <input type="time" class="form-control" id="school_start_time" name="school_start_time" value="<?php echo $settings['school_start_time']; ?>" required>
                                <div class="form-text">Time when school officially starts</div>
                            </div>

                            <div class="mb-3">
                                <label for="late_grace_period_end" class="form-label">Late Grace Period End</label>
                                <input type="time" class="form-control" id="late_grace_period_end" name="late_grace_period_end" value="<?php echo $settings['late_grace_period_end']; ?>" required>
                                <div class="form-text">End time for late grace period (students arriving after this are marked late)</div>
                            </div>

                            <div class="mb-3">
                                <label for="rest_period_start" class="form-label">Rest Period Start</label>
                                <input type="time" class="form-control" id="rest_period_start" name="rest_period_start" value="<?php echo $settings['rest_period_start']; ?>" required>
                                <div class="form-text">Start time of lunch/rest break</div>
                            </div>

                            <div class="mb-3">
                                <label for="rest_period_end" class="form-label">Rest Period End</label>
                                <input type="time" class="form-control" id="rest_period_end" name="rest_period_end" value="<?php echo $settings['rest_period_end']; ?>" required>
                                <div class="form-text">End time of lunch/rest break</div>
                            </div>

                            <div class="mb-4">
                                <label for="minimum_checkout_hours" class="form-label">Minimum Checkout Hours</label>
                                <input type="number" class="form-control" id="minimum_checkout_hours" name="minimum_checkout_hours" value="<?php echo $settings['minimum_checkout_hours']; ?>" min="1" max="24" required>
                                <div class="form-text">Minimum hours a student must be present to be considered checked out</div>
                            </div>

                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary btn-lg">
                                    <i class="bi bi-save me-2"></i>Save Settings
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="text-center mt-4">
                    <a href="index.php" class="btn btn-outline-secondary">
                        <i class="bi bi-arrow-left me-2"></i>Back to Dashboard
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>