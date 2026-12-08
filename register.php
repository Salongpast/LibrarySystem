<?php

require_once 'config/database.php';

echo "Database connected successfully!";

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
     <meta name="viewport" content="width=device-width, initial-scale=1.0">
     <title>Document</title>
</head>
<body>
     <h1>Student Registration</h1>

    <?php if ($error): ?>
        <p style="color: red;">
            <?= htmlspecialchars($error) ?>
        </p>
    <?php endif; ?>

    <form method="POST">

        <label>Student Number</label><br>
        <input type="text" name="student_number" required>
        <br><br>

        <label>First Name</label><br>
        <input type="text" name="first_name" required>
        <br><br>

        <label>Last Name</label><br>
        <input type="text" name="last_name" required>
        <br><br>

        <label>Email</label><br>
        <input type="email" name="email" required>
        <br><br>

        <label>Password</label><br>
        <input type="password" name="password"
               minlength="8" required>
        <br><br>

        <label>Confirm Password</label><br>
        <input type="password" name="confirm_password" required>
        <br><br>

        <button type="submit">Register</button>

    </form>

    <p>
        Already have an account?
        <a href="login.php">Login</a>
    </p>
     
</body>
</html>