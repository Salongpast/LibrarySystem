<?php

session_start();

require_once 'config/database.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare(
        "SELECT * FROM users WHERE email = ?"
    );

    $stmt->execute([$email]);

    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {

        if ($user['status'] !== 'active') {

            $error = 'Your account is inactive.';

        } else {

            session_regenerate_id(true);

            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['first_name'] = $user['first_name'];
            $_SESSION['last_name'] = $user['last_name'];
            $_SESSION['role'] = $user['role'];

            if ($user['role'] === 'admin') {
                header('Location: admin/dashboard.php');

            } elseif ($user['role'] === 'librarian'){
                header('Location: librarian/dashboard.php');
            }
            else {
                header('Location: student/dashboard.php');
            }

            exit;
        }

    } else {
        $error = 'Invalid email or password.';
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login | Library Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="design/style.css" rel="stylesheet">
</head>
<body>
<header class="navbar sti-header px-3 px-md-4">
    <a class="navbar-brand text-white d-flex align-items-center gap-3" href="index.php">
        <span class="sti-mark">eSTiay</span><span>Library Management System</span>
    </a>
</header>
<main class="container py-5"><section class="card auth-card mx-auto"><div class="card-body p-4"><h1 class="h4 mb-4">Login</h1>

    <?php if (isset($_GET['registered'])): ?>
        <p class="alert alert-success" role="status">
            Registration successful. You can now log in.
        </p>
    <?php endif; ?>

    <?php if ($error): ?>
        <p class="alert alert-danger" role="alert">
            <?= htmlspecialchars($error) ?>
        </p>
    <?php endif; ?>

    <form method="POST">

        <div class="mb-3"><label class="form-label" for="email">Email</label>
        <input class="form-control" id="email" type="email" name="email" required></div>
        

        <div class="mb-3"><label class="form-label" for="password">Password</label>
        <input class="form-control" id="password" type="password" name="password" required></div>
        

        <button class="btn btn-primary w-100" type="submit">Login</button>

    </form>

    <p class="mt-3 mb-0 text-center small">
        Don't have an account?
        <a href="register.php">Register</a>
    </p>

</div></section></main>
</body>
</html>
