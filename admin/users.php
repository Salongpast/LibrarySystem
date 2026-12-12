<?php
require_once '../includes/auth.php';
requireAdmin();
require_once '../config/database.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$error = '';
$success = $_SESSION['success'] ?? '';
unset($_SESSION['success']);

$edit_id = filter_var($_GET['edit'] ?? '', FILTER_VALIDATE_INT);

// Update account
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = filter_var($_POST['user_id'] ?? '', FILTER_VALIDATE_INT);
    $student_number = trim($_POST['student_number'] ?? '');
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $role = $_POST['role'] ?? '';
    $status = $_POST['status'] ?? '';
    $csrf_token = $_POST['csrf_token'] ?? '';

    if (!is_string($csrf_token) || !hash_equals($_SESSION['csrf_token'], $csrf_token)) {
        $error = 'Invalid request.';
    } elseif (!$user_id || $user_id < 1) {
        $error = 'Invalid user ID.';
    } elseif (empty($student_number) || empty($first_name) || empty($last_name) || empty($email)) {
        $error = 'Please fill in all fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email address.';
    } elseif (!in_array($role, ['student', 'librarian'], true)) {
        $error = 'Invalid account role.';
    } elseif (!in_array($status, ['active', 'inactive'], true)) {
        $error = 'Invalid account status.';
    } else {
        try {
            // Check if account exists
            $stmt = $pdo->prepare("
                SELECT user_id
                FROM users
                WHERE user_id = ?
                AND role IN ('student', 'librarian')
            ");
            $stmt->execute([$user_id]);

            if (!$stmt->fetch()) {
                $error = 'Account not found.';
            } else {
                // Check duplicate ID number or email
                $stmt = $pdo->prepare("
                    SELECT user_id
                    FROM users
                    WHERE (student_number = ? OR email = ?)
                    AND user_id != ?
                ");
                $stmt->execute([$student_number, $email, $user_id]);

                if ($stmt->fetch()) {
                    $error = 'ID number or email already exists.';
                } else {
                    // Update account information
                    $stmt = $pdo->prepare("
                        UPDATE users
                        SET student_number = ?,
                            first_name = ?,
                            last_name = ?,
                            email = ?,
                            role = ?,
                            status = ?
                        WHERE user_id = ?
                        AND role IN ('student', 'librarian')
                    ");
                    $stmt->execute([
                        $student_number, $first_name, $last_name,
                        $email, $role, $status, $user_id
                    ]);

                    $_SESSION['success'] = $stmt->rowCount() > 0
                        ? 'Account updated successfully.'
                        : 'No account changes were made.';

                    header('Location: users.php');
                    exit;
                }
            }
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $error = 'Unable to update account.';
        }
    }
}

// Retrieve accounts
$stmt = $pdo->query("
    SELECT user_id, student_number, first_name, last_name, email, role, status
    FROM users
    WHERE role IN ('student', 'librarian')
    ORDER BY created_at DESC
");
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Manage Accounts | Library Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="../design/style.css?v=<?= filemtime(__DIR__ . '/../design/style.css') ?>" rel="stylesheet">
</head>
<body>
    <!-- Header -->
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
                <a class="nav-link" href="create_user.php"><i class="bi bi-person-plus me-2"></i> Create Account</a>
                <a class="nav-link active" href="users.php"><i class="bi bi-people me-2"></i> Manage Accounts</a>
                <a class="nav-link" href="../logout.php"><i class="bi bi-box-arrow-right me-2"></i> Logout</a>
            </nav>
        </aside>

        <!-- Main Content -->
        <main class="p-4 flex-grow-1">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                <h1 class="h3 mb-0">Manage Accounts</h1>
                <a href="create_user.php" class="btn btn-primary"><i class="bi bi-person-plus me-1"></i> Create Account</a>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
            <?php endif; ?>

            <div class="card">
                <div class="card-body">
                    <p class="text-secondary">Total accounts: <?= count($users) ?></p>

                    <div class="table-responsive">
                        <table class="table table-striped table-bordered align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>ID Number</th>
                                    <th>First Name</th>
                                    <th>Last Name</th>
                                    <th>Email</th>
                                    <th>Role</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($users)): ?>
                                    <tr><td colspan="7" class="text-center text-secondary">No accounts found.</td></tr>
                                <?php endif; ?>

                                <?php foreach ($users as $user): ?>
                                    <?php
                                    $is_editing = $edit_id === (int) $user['user_id'];
                                    $form_id = 'form-' . $user['user_id'];
                                    $fields = ['student_number', 'first_name', 'last_name', 'email'];

                                    // Preserve inputs when validation fails
                                    if ($is_editing && $error && $_SERVER['REQUEST_METHOD'] === 'POST' && $user_id === (int) $user['user_id']) {
                                        $user['student_number'] = $student_number;
                                        $user['first_name'] = $first_name;
                                        $user['last_name'] = $last_name;
                                        $user['email'] = $email;
                                        $user['role'] = $role;
                                        $user['status'] = $status;
                                    }
                                    ?>

                                    <tr>
                                        <!-- Editable text fields -->
                                        <?php foreach ($fields as $field): ?>
                                            <td>
                                                <?php if ($is_editing): ?>
                                                    <input type="<?= $field === 'email' ? 'email' : 'text' ?>" name="<?= $field ?>" class="form-control form-control-sm" value="<?= htmlspecialchars($user[$field] ?? '') ?>" form="<?= $form_id ?>" aria-label="<?= ucfirst(str_replace('_', ' ', $field)) ?>" required>
                                                <?php else: ?>
                                                    <?= htmlspecialchars($user[$field] ?? 'N/A') ?>
                                                <?php endif; ?>
                                            </td>
                                        <?php endforeach; ?>

                                        <!-- Role -->
                                        <td>
                                            <?php if ($is_editing): ?>
                                                <select name="role" class="form-select form-select-sm" form="<?= $form_id ?>" aria-label="Account role">
                                                    <option value="student" <?= $user['role'] === 'student' ? 'selected' : '' ?>>Student</option>
                                                    <option value="librarian" <?= $user['role'] === 'librarian' ? 'selected' : '' ?>>Librarian</option>
                                                </select>
                                            <?php else: ?>
                                                <?= htmlspecialchars(ucfirst($user['role'])) ?>
                                            <?php endif; ?>
                                        </td>

                                        <!-- Status -->
                                        <td>
                                            <?php if ($is_editing): ?>
                                                <select name="status" class="form-select form-select-sm" form="<?= $form_id ?>" aria-label="Account status">
                                                    <option value="active" <?= $user['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                                                    <option value="inactive" <?= $user['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                                                </select>
                                            <?php else: ?>
                                                <span class="badge <?= $user['status'] === 'active' ? 'text-bg-success' : 'text-bg-secondary' ?>"><?= $user['status'] === 'active' ? 'Active' : 'Inactive' ?></span>
                                            <?php endif; ?>
                                        </td>

                                        <!-- Action -->
                                        <td>
                                            <?php if ($is_editing): ?>
                                                <form method="POST" id="<?= $form_id ?>" class="d-flex gap-2">
                                                    <input type="hidden" name="user_id" value="<?= $user['user_id'] ?>">
                                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                                                    <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-floppy me-1"></i> Save</button>
                                                    <a href="users.php" class="btn btn-outline-secondary btn-sm">Cancel</a>
                                                </form>
                                            <?php else: ?>
                                                <a href="users.php?edit=<?= $user['user_id'] ?>" class="btn btn-warning btn-sm"><i class="bi bi-pencil-square me-1"></i> Edit</a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
