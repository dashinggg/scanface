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

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = $_POST['name'];
    $student_id = $_POST['student_id'];
    $class = $_POST['class'];
    $role = $_POST['role'];
    $face_image = $_POST['face_image'];

    // Decode base64 image
    $image_data = base64_decode(preg_replace('#^data:image/\w+;base64,#i', '', $face_image));

    // Save image temporarily
    $temp_file = tempnam(sys_get_temp_dir(), 'face_');
    file_put_contents($temp_file, $image_data);

    // Call face identification API (placeholder - replace with actual API)
    $face_id = call_face_api($temp_file);

    if ($face_id) {
        // Insert into database
        $stmt = $conn->prepare("INSERT INTO users (name, student_id, class, role, face_id) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssss", $name, $student_id, $class, $role, $face_id);

        if ($stmt->execute()) {
            $message = "Face registered successfully!";
        } else {
            $message = "Error: " . $stmt->error;
        }

        $stmt->close();
    } else {
        $message = "Failed to process face image.";
    }

    // Clean up temp file
    unlink($temp_file);
}

$conn->close();

function call_face_api($image_path) {
    // Check if GD is available
    if (!function_exists('imagecreatefromstring')) {
        // Fallback: generate a unique ID
        return uniqid('face_', true);
    }

    // Simple image hashing for face recognition
    // Create a hash based on image pixel data
    $image = imagecreatefromstring(file_get_contents($image_path));
    if (!$image) return false;

    // Resize to 8x8 for simple hashing
    $resized = imagecreatetruecolor(8, 8);
    imagecopyresampled($resized, $image, 0, 0, 0, 0, 8, 8, imagesx($image), imagesy($image));

    $hash = '';
    for ($y = 0; $y < 8; $y++) {
        for ($x = 0; $x < 8; $x++) {
            $rgb = imagecolorat($resized, $x, $y);
            $gray = ($rgb >> 16) & 0xFF; // Red channel as grayscale
            $hash .= str_pad(dechex($gray), 2, '0', STR_PAD_LEFT);
        }
    }

    imagedestroy($image);
    imagedestroy($resized);

    return $hash;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register Face</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container-fluid">
            <a class="navbar-brand" href="#"><i class="bi bi-person-plus me-2"></i>Face Recognition System</a>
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
                        <a class="nav-link active" aria-current="page" href="register.php">Register</a>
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

    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-lg-6">
                <div class="card shadow-lg border-0">
                    <div class="card-header bg-primary text-white text-center">
                        <h4 class="mb-0"><i class="bi bi-person-plus-fill me-2"></i>Register New Face</h4>
                    </div>
                    <div class="card-body p-4">
                        <?php if ($message): ?>
                            <div class="alert alert-<?php echo strpos($message, 'successfully') !== false ? 'success' : 'danger'; ?> alert-dismissible fade show" role="alert">
                                <i class="bi bi-<?php echo strpos($message, 'successfully') !== false ? 'check-circle' : 'exclamation-triangle'; ?>-fill me-2"></i>
                                <?php echo $message; ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                            </div>
                        <?php endif; ?>

                        <form id="registerForm" method="POST">
                            <div class="mb-3">
                                <label for="name" class="form-label">Full Name</label>
                                <input type="text" class="form-control form-control-lg" id="name" name="name" placeholder="Enter full name" required>
                            </div>
                            <div class="mb-3">
                                <label for="student_id" class="form-label">Student ID</label>
                                <input type="text" class="form-control form-control-lg" id="student_id" name="student_id" placeholder="Enter student ID" required>
                            </div>
                            <div class="mb-3">
                                <label for="class" class="form-label">Class</label>
                                <input type="text" class="form-control form-control-lg" id="class" name="class" placeholder="Enter class (e.g., 10A, 11B)" required>
                            </div>
                            <div class="mb-4">
                                <label for="role" class="form-label">Role</label>
                                <select class="form-select form-select-lg" id="role" name="role" required>
                                    <option value="">Select role</option>
                                    <option value="Student">Student</option>
                                    <option value="Teacher">Teacher</option>
                                </select>
                            </div>

                            <div class="mb-4">
                                <label class="form-label">Face Capture</label>
                                <div class="text-center">
                                    <div class="border rounded p-3 mb-3 bg-light">
                                        <video id="video" class="img-fluid rounded shadow" autoplay muted></video>
                                        <canvas id="canvas" style="display:none;"></canvas>
                                    </div>
                                    <button type="button" class="btn btn-outline-primary btn-lg" id="captureBtn">
                                        <i class="bi bi-camera-fill me-2"></i>Capture Face
                                    </button>
                                </div>
                            </div>

                            <input type="hidden" id="face_image" name="face_image">

                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary btn-lg">
                                    <i class="bi bi-person-plus me-2"></i>Register Face
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="text-center mt-4">
                    <a href="scan.php" class="btn btn-outline-success">
                        <i class="bi bi-arrow-right-circle me-2"></i>Go to Scan Page
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="register.js"></script>
</body>
</html>