<?php

require_once 'config/database.php';


$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $student_number = trim($_POST['student_number'] ?? '');
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (
        empty($student_number) ||
        empty($first_name) ||
        empty($last_name) ||
        empty($email) ||
        empty($password)
    ) {
        $error = 'Please fill in all fields.';

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email address.';

    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters.';

    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match.';

    } else {

        $stmt = $pdo->prepare(
            "SELECT user_id FROM users
             WHERE email = ? OR student_number = ?"
        );

        $stmt->execute([$email, $student_number]);

        if ($stmt->fetch()) {
            $error = 'Email or student number already exists.';
        } else {

            $hashed_password = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            $stmt = $pdo->prepare(
                "INSERT INTO users
                (student_number, first_name, last_name, email, password, role)
                VALUES (?, ?, ?, ?, ?, 'student')"
            );

            try {
                $stmt->execute([
                    $student_number,
                    $first_name,
                    $last_name,
                    $email,
                    $hashed_password
                ]);

                header('Location: login.php?registered=1');
                exit;

            } catch (PDOException $e) {
                error_log($e->getMessage());
                $error = 'Unable to register account.';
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
    <title>Student Registration | Library Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="design/style.css" rel="stylesheet">
</head>
<body>
<header class="navbar sti-header px-3 px-md-4">
    <a class="navbar-brand text-white d-flex align-items-center gap-3" href="index.php">
        <span class="sti-mark">STI</span><span>Library Management System</span>
    </a>
</header>
<main class="container py-5"><section class="card auth-card mx-auto"><div class="card-body p-4"><h1 class="h4 mb-4">Student Registration</h1>
     

    <?php if ($error): ?>
        <p class="alert alert-danger" role="alert">
            <?= htmlspecialchars($error) ?>
        </p>
    <?php endif; ?>

    <form method="POST">

        <div class="mb-3"><label class="form-label" for="student_number">Student Number</label>
        <input class="form-control" id="student_number" type="text" name="student_number" required></div>
        

        <div class="mb-3"><label class="form-label" for="first_name">First Name</label>
        <input class="form-control" id="first_name" type="text" name="first_name" required></div>
        

        <div class="mb-3"><label class="form-label" for="last_name">Last Name</label>
        <input class="form-control" id="last_name" type="text" name="last_name" required></div>
        

        <div class="mb-3"><label class="form-label" for="email">Email</label>
        <input class="form-control" id="email" type="email" name="email" required></div>
        

        <div class="mb-3"><label class="form-label" for="password">Password</label>
        <input class="form-control" id="password" type="password" name="password"
               minlength="8" required></div>
        

        <div class="mb-3"><label class="form-label" for="confirm_password">Confirm Password</label>
        <input class="form-control" id="confirm_password" type="password" name="confirm_password" required></div>
        

        <button class="btn btn-primary w-100" type="submit">Register</button>

    </form>

    <p class="mt-3 mb-0 text-center small">
        Already have an account?
        <a href="login.php">Login</a>
    </p>
     
</div></section></main>
</body>
</html>
