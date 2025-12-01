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

// Get settings
$settings = $conn->query("SELECT * FROM settings LIMIT 1")->fetch_assoc();

// Handle filters
$view_mode = isset($_GET['view']) ? $_GET['view'] : 'recent'; // 'recent' or 'all'
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';
$today = date('Y-m-d');

// Pagination
$records_per_page = 50;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $records_per_page;

// Build query based on filters
$where_conditions = [];

if ($view_mode === 'recent') {
    $where_conditions[] = "DATE(s.scan_time) >= DATE_SUB('$today', INTERVAL 30 DAY)";
} elseif ($view_mode === 'all') {
    // No date restriction for all history
} else {
    // Custom date range
    if (!empty($date_from)) {
        $where_conditions[] = "DATE(s.scan_time) >= '$date_from'";
    }
    if (!empty($date_to)) {
        $where_conditions[] = "DATE(s.scan_time) <= '$date_to'";
    }
}

$where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";

// Get total count for pagination
$count_query = "SELECT COUNT(*) as total FROM scans s JOIN users u ON s.user_id = u.id $where_clause";
$count_result = $conn->query($count_query);
$total_records = $count_result->fetch_assoc()['total'];
$total_pages = ceil($total_records / $records_per_page);

$query = "SELECT u.name, u.student_id, u.class, u.role, s.scan_time, DATE(s.scan_time) as scan_date
          FROM scans s
          JOIN users u ON s.user_id = u.id
          $where_clause
          ORDER BY s.scan_time DESC
          LIMIT $records_per_page OFFSET $offset";

$result = $conn->query($query);
$attendance_records = [];
while ($row = $result->fetch_assoc()) {
    $attendance_records[] = $row;
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance Records - Admin Panel</title>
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
                        <a class="nav-link active" aria-current="page" href="attendance.php">Attendance</a>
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
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>Attendance Records</h2>
                    <small class="text-muted">
                        <?php
                        if ($view_mode === 'recent') {
                            echo 'Last 30 days';
                        } elseif ($view_mode === 'all') {
                            echo 'All History';
                        } else {
                            echo 'Custom Date Range';
                        }
                        ?>
                    </small>
                </div>

                <!-- Filter Controls -->
                <div class="card mb-4">
                    <div class="card-body">
                        <form method="GET" class="row g-3">
                            <div class="col-md-3">
                                <label for="view" class="form-label">View Mode</label>
                                <select class="form-select" id="view" name="view" onchange="toggleDateFields()">
                                    <option value="recent" <?php echo $view_mode === 'recent' ? 'selected' : ''; ?>>Recent (30 days)</option>
                                    <option value="all" <?php echo $view_mode === 'all' ? 'selected' : ''; ?>>All History</option>
                                    <option value="custom" <?php echo ($view_mode !== 'recent' && $view_mode !== 'all') ? 'selected' : ''; ?>>Custom Range</option>
                                </select>
                            </div>
                            <div class="col-md-3" id="date_from_container" style="display: <?php echo ($view_mode !== 'recent' && $view_mode !== 'all') ? 'block' : 'none'; ?>">
                                <label for="date_from" class="form-label">From Date</label>
                                <input type="date" class="form-control" id="date_from" name="date_from" value="<?php echo htmlspecialchars($date_from); ?>">
                            </div>
                            <div class="col-md-3" id="date_to_container" style="display: <?php echo ($view_mode !== 'recent' && $view_mode !== 'all') ? 'block' : 'none'; ?>">
                                <label for="date_to" class="form-label">To Date</label>
                                <input type="date" class="form-control" id="date_to" name="date_to" value="<?php echo htmlspecialchars($date_to); ?>">
                            </div>
                            <div class="col-md-3 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary me-2">
                                    <i class="bi bi-search me-1"></i>Filter
                                </button>
                                <a href="attendance.php" class="btn btn-outline-secondary">
                                    <i class="bi bi-x-circle me-1"></i>Clear
                                </a>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Attendance Details</h5>
                        <small class="text-muted"><?php echo count($attendance_records); ?> records found</small>
                    </div>
                    <div class="card-body p-0">
                        <?php if (empty($attendance_records)): ?>
                            <div class="text-center py-5">
                                <i class="bi bi-calendar-x fs-1 text-muted mb-3"></i>
                                <p class="text-muted">No attendance records found in the last 30 days.</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Name</th>
                                            <th>Student ID</th>
                                            <th>Class</th>
                                            <th>Role</th>
                                            <th>Date</th>
                                            <th>Scan Time</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($attendance_records as $record): ?>
                                            <?php
                                            $scan_time = strtotime($record['scan_time']);
                                            $is_late = date('H:i:s', $scan_time) > $settings['late_grace_period_end'];
                                            ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($record['name']); ?></td>
                                                <td><?php echo htmlspecialchars($record['student_id']); ?></td>
                                                <td><?php echo htmlspecialchars($record['class']); ?></td>
                                                <td><span class="badge bg-<?php echo $record['role'] == 'Teacher' ? 'warning' : 'info'; ?>"><?php echo htmlspecialchars($record['role']); ?></span></td>
                                                <td><?php echo date('M j, Y', strtotime($record['scan_date'])); ?></td>
                                                <td><?php echo date('H:i:s', $scan_time); ?></td>
                                                <td><span class="badge bg-<?php echo $is_late ? 'warning' : 'success'; ?>"><?php echo $is_late ? 'Late' : 'On Time'; ?></span></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                <nav aria-label="Attendance records pagination" class="mt-4">
                    <ul class="pagination justify-content-center">
                        <?php
                        $base_url = "attendance.php?" . http_build_query(array_filter([
                            'view' => $view_mode,
                            'date_from' => $date_from,
                            'date_to' => $date_to
                        ]));

                        // Previous button
                        if ($page > 1): ?>
                            <li class="page-item">
                                <a class="page-link" href="<?php echo $base_url . '&page=' . ($page - 1); ?>">
                                    <i class="bi bi-chevron-left"></i> Previous
                                </a>
                            </li>
                        <?php endif;

                        $start_page = max(1, $page - 2);
                        $end_page = min($total_pages, $page + 2);

                        // First page
                        if ($start_page > 1): ?>
                            <li class="page-item">
                                <a class="page-link" href="<?php echo $base_url . '&page=1'; ?>">1</a>
                            </li>
                            <?php if ($start_page > 2): ?>
                                <li class="page-item disabled"><span class="page-link">...</span></li>
                            <?php endif;
                        endif;

                        // Page numbers
                        for ($i = $start_page; $i <= $end_page; $i++): ?>
                            <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                                <a class="page-link" href="<?php echo $base_url . '&page=' . $i; ?>"><?php echo $i; ?></a>
                            </li>
                        <?php endfor;

                        // Last page
                        if ($end_page < $total_pages): ?>
                            <?php if ($end_page < $total_pages - 1): ?>
                                <li class="page-item disabled"><span class="page-link">...</span></li>
                            <?php endif; ?>
                            <li class="page-item">
                                <a class="page-link" href="<?php echo $base_url . '&page=' . $total_pages; ?>"><?php echo $total_pages; ?></a>
                            </li>
                        <?php endif;

                        // Next button
                        if ($page < $total_pages): ?>
                            <li class="page-item">
                                <a class="page-link" href="<?php echo $base_url . '&page=' . ($page + 1); ?>">
                                    Next <i class="bi bi-chevron-right"></i>
                                </a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </nav>
                <?php endif; ?>

                <div class="text-center mt-4">
                    <a href="index.php" class="btn btn-outline-primary">
                        <i class="bi bi-arrow-left me-2"></i>Back to Dashboard
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function toggleDateFields() {
            const viewSelect = document.getElementById('view');
            const dateFromContainer = document.getElementById('date_from_container');
            const dateToContainer = document.getElementById('date_to_container');

            if (viewSelect.value === 'custom') {
                dateFromContainer.style.display = 'block';
                dateToContainer.style.display = 'block';
            } else {
                dateFromContainer.style.display = 'none';
                dateToContainer.style.display = 'none';
            }
        }

        // Initialize on page load
        document.addEventListener('DOMContentLoaded', function() {
            toggleDateFields();
        });
    </script>
</body>
</html>