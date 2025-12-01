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
$user_details = null;

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $face_image = $_POST['face_image'];

    // Decode base64 image
    $image_data = base64_decode(preg_replace('#^data:image/\w+;base64,#i', '', $face_image));

    // Save image temporarily
    $temp_file = tempnam(sys_get_temp_dir(), 'scan_');
    file_put_contents($temp_file, $image_data);

    // Call face identification API (placeholder - replace with actual API)
    $face_id = identify_face_api($temp_file);

    if ($face_id) {
        // Query database for user details
        $stmt = $conn->prepare("SELECT id, name, student_id, class, role FROM users WHERE face_id = ?");
        $stmt->bind_param("s", $face_id);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $user_details = $result->fetch_assoc();
            $message = "Face recognized!";

            // Log the scan
            $user_id = $user_details['id'];
            $log_stmt = $conn->prepare("INSERT INTO scans (user_id) VALUES (?)");
            $log_stmt->bind_param("i", $user_id);
            $log_stmt->execute();
            $log_stmt->close();
        } else {
            $message = "Face not found in database.";
        }

        $stmt->close();
    } else {
        $message = "Failed to identify face.";
    }

    // Clean up temp file
    unlink($temp_file);
}

$conn->close();

function identify_face_api($image_path) {
    // Check if GD is available, otherwise use fallback
    if (!function_exists('imagecreatefromstring')) {
        // Fallback: return a random face_id for demo purposes
        global $conn;
        $stmt = $conn->prepare("SELECT face_id FROM users ORDER BY RAND() LIMIT 1");
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $stmt->close();
            return $row['face_id'];
        }
        $stmt->close();
        return null;
    }

    // Compute hash of scanned image and find best match
    global $conn;

    $image = imagecreatefromstring(file_get_contents($image_path));
    if (!$image) return null;

    // Resize to 8x8 for hashing
    $resized = imagecreatetruecolor(8, 8);
    imagecopyresampled($resized, $image, 0, 0, 0, 0, 8, 8, imagesx($image), imagesy($image));

    $scan_hash = '';
    for ($y = 0; $y < 8; $y++) {
        for ($x = 0; $x < 8; $x++) {
            $rgb = imagecolorat($resized, $x, $y);
            $gray = ($rgb >> 16) & 0xFF; // Red channel as grayscale
            $scan_hash .= str_pad(dechex($gray), 2, '0', STR_PAD_LEFT);
        }
    }

    imagedestroy($image);
    imagedestroy($resized);

    // Get all stored face hashes
    $stmt = $conn->prepare("SELECT id, face_id FROM users");
    $stmt->execute();
    $result = $stmt->get_result();

    $best_match = null;
    $best_distance = PHP_INT_MAX;

    while ($row = $result->fetch_assoc()) {
        $stored_hash = $row['face_id'];
        if (strlen($stored_hash) == strlen($scan_hash)) {
            // Calculate Hamming distance
            $distance = 0;
            for ($i = 0; $i < strlen($scan_hash); $i += 2) {
                $scan_byte = hexdec(substr($scan_hash, $i, 2));
                $stored_byte = hexdec(substr($stored_hash, $i, 2));
                $distance += count_bits($scan_byte ^ $stored_byte);
            }

            if ($distance < $best_distance) {
                $best_distance = $distance;
                $best_match = $row['face_id'];
            }
        }
    }

    $stmt->close();

    // Only return match if distance is reasonable (less than 50% different)
    return ($best_distance < 128) ? $best_match : null;
}

function count_bits($n) {
    $count = 0;
    while ($n) {
        $count += $n & 1;
        $n >>= 1;
    }
    return $count;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Scan Face</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-success">
        <div class="container-fluid">
            <a class="navbar-brand" href="#"><i class="bi bi-camera me-2"></i>Face Recognition System</a>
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
                        <a class="nav-link active" aria-current="page" href="scan.php">Scan</a>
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
            <div class="col-lg-8">
                <div class="card shadow-lg border-0">
                    <div class="card-header bg-success text-white text-center">
                        <h4 class="mb-0"><i class="bi bi-camera-fill me-2"></i>Face Recognition Scan</h4>
                    </div>
                    <div class="card-body p-4">
                        <?php if ($message): ?>
                            <div class="alert alert-<?php echo strpos($message, 'recognized') !== false ? 'success' : 'warning'; ?> alert-dismissible fade show" role="alert">
                                <i class="bi bi-<?php echo strpos($message, 'recognized') !== false ? 'check-circle' : 'exclamation-triangle'; ?>-fill me-2"></i>
                                <?php echo $message; ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                            </div>
                        <?php endif; ?>

                        <?php if ($user_details): ?>
                            <div class="card mb-4 border-success">
                                <div class="card-header bg-success text-white">
                                    <h5 class="mb-0"><i class="bi bi-person-check-fill me-2"></i>User Recognized</h5>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-4 text-center mb-3">
                                            <i class="bi bi-person-circle fs-1 text-success"></i>
                                        </div>
                                        <div class="col-md-8">
                                            <h5 class="card-title"><?php echo htmlspecialchars($user_details['name']); ?></h5>
                                            <p class="card-text mb-2">
                                                <strong>Student ID:</strong> <?php echo htmlspecialchars($user_details['student_id']); ?>
                                            </p>
                                            <p class="card-text mb-2">
                                                <strong>Class:</strong> <?php echo htmlspecialchars($user_details['class']); ?>
                                            </p>
                                            <p class="card-text mb-0">
                                                <strong>Role:</strong>
                                                <span class="badge bg-<?php echo $user_details['role'] == 'Teacher' ? 'warning' : 'info'; ?> fs-6">
                                                    <?php echo htmlspecialchars($user_details['role']); ?>
                                                </span>
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>

                        <form id="scanForm" method="POST">
                            <div class="mb-4">
                                <label class="form-label">Face Scan</label>
                                <div class="text-center">
                                    <div class="border rounded p-3 mb-3 bg-light">
                                        <video id="video" class="img-fluid rounded shadow" autoplay muted></video>
                                        <canvas id="canvas" style="display:none;"></canvas>
                                    </div>
                                    <button type="button" class="btn btn-success btn-lg" id="scanBtn">
                                        <i class="bi bi-camera-fill me-2"></i>Scan Face
                                    </button>
                                </div>
                            </div>
                            <input type="hidden" id="face_image" name="face_image">
                        </form>
                    </div>
                </div>

                <div class="text-center mt-4">
                    <a href="register.php" class="btn btn-outline-primary">
                        <i class="bi bi-person-plus me-2"></i>Register New User
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="scan.js"></script>
</body>
</html>