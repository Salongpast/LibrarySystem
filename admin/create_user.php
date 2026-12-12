<?php
require_once '../includes/auth.php';
requireAdmin();

require_once '../config/database.php';

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Retrieve form data
    $student_number = trim($_POST['student_number'] ?? '');
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $role = $_POST['role'] ?? '';
    $csrf_token = $_POST['csrf_token'] ?? '';

    // Validate form data
    if (
        !is_string($csrf_token) ||
        !hash_equals($_SESSION['csrf_token'], $csrf_token)
    ) {
        $error = 'Invalid request.';
    } elseif (
        empty($student_number) ||
        empty($first_name) ||
        empty($last_name) ||
        empty($email) ||
        empty($password)
    ) {
        $error = 'Please fill in all fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email address.';
    } elseif (!in_array($role, ['student', 'librarian'], true)) {
        $error = 'Invalid account role.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters.';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match.';
    } else {
        // Check duplicate accounts
        $stmt = $pdo->prepare("
            SELECT user_id
            FROM users
            WHERE email = ? OR student_number = ?
        ");
        $stmt->execute([$email, $student_number]);

        if ($stmt->fetch()) {
            $error = 'Email or ID number already exists.';
        } else {
            // Hash password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            // Insert account
            $stmt = $pdo->prepare("
                INSERT INTO users
                (student_number, first_name, last_name, email, password, role)
                VALUES (?, ?, ?, ?, ?, ?)
            ");

            try {
                $stmt->execute([
                   $student_number, $first_name, $last_name, $email, $hashed_password, $role
                ]);

                $success = 'Account created successfully.';
            } catch (PDOException $e) {
                error_log($e->getMessage());
                $error = 'Unable to create account.';
            }
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Create Account | Library Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="../design/style.css" rel="stylesheet">
</head>

<body>
    <header class="navbar sti-header px-3 px-md-4">
        <a class="navbar-brand text-white d-flex align-items-center gap-3" href="../index.php">

            <span class="sti-mark">STI</span>
            <span>Library Management System</span>
        </a>
    </header>

    <div class="dashboard-layout">

        <!-- Sidebar -->
        <aside class="sti-sidebar p-3">

            <div class="small text-uppercase sidebar-label mb-3">Administrator portal</div>

            <nav class="nav flex-column gap-2">

                <a class="nav-link" href="dashboard.php"><i class="bi bi-grid me-2"></i> Dashboard</a>

                <a class="nav-link active" href="create_user.php"><i class="bi bi-person-plus me-2"></i> Create Account</a>

                <a class="nav-link" href="users.php"><i class="bi bi-people me-2"></i> Manage Accounts</a>

                <a class="nav-link" href="../logout.php"><i class="bi bi-box-arrow-right me-2"></i> Logout</a>
            </nav>
        </aside>

        <!-- Main Content -->
        <main class="p-4 flex-grow-1">

            <h1 class="h3 mb-3">Create Account</h1>

            <div class="card">

                <div class="card-body p-4">

                    <!-- Error Message -->
                    <?php if ($error): ?>

                        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
                    <?php endif; ?>

                    <!-- Success Message -->
                    <?php if ($success): ?>

                        <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
                    <?php endif; ?>

                    <!-- Account Creation Form -->
                    <form method="POST">

                        <!-- CSRF Token -->
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                        <!-- Account Role -->
                        <div class="mb-3">
                            <label for="role" class="form-label">Account Role</label>
                            <select id="role" name="role" class="form-select" required>
                                <option value="">Select role</option>
                                <option value="student">Student</option>
                                <option value="librarian">Librarian</option>
                            </select>
                        </div>

                        <!-- ID Number -->
                        <div class="mb-3">
                            <label for="student_number" class="form-label">ID Number</label>
                            <input type="text" id="student_number" name="student_number" class="form-control" required>
                        </div>

                        <div class="row">

                            <!-- First Name -->
                            <div class="col-md-6 mb-3">
                                <label for="first_name" class="form-label">First Name</label>
                                <input type="text" id="first_name" name="first_name" class="form-control" required>
                            </div>

                            <!-- Last Name -->
                            <div class="col-md-6 mb-3">
                                <label for="last_name" class="form-label">Last Name</label>
                                <input type="text" id="last_name" name="last_name" class="form-control" required>
                            </div>
                        </div>

                        <!-- Email -->
                        <div class="mb-3">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" id="email" name="email" class="form-control" required>
                        </div>

                        <div class="row">

                            <!-- Password -->
                            <div class="col-md-6 mb-3">
                                <label for="password" class="form-label">Password</label>
                                <input type="password" id="password" name="password" class="form-control" autocomplete="new-password" minlength="8" required>
                            </div>

                            <!-- Confirm Password -->
                            <div class="col-md-6 mb-3">
                                <label for="confirm_password" class="form-label">Confirm Password</label>
                                <input type="password" id="confirm_password" name="confirm_password" class="form-control" autocomplete="new-password" minlength="8" required>
                            </div>
                        </div>

                        <!-- Buttons -->
                        <button type="submit" class="btn btn-primary">

                            <i class="bi bi-person-plus me-1"></i>
                            Create Account
                        </button>

                        <a href="users.php" class="btn btn-outline-secondary">

                            Cancel
                        </a>
                    </form>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
