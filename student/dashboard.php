<?php

require_once '../includes/auth.php';

requireStudent();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Student Dashboard</title>
</head>
<body>

    <h1>Student Dashboard</h1>

    <p>
        Welcome, <?= htmlspecialchars($_SESSION['first_name']) ?>!
    </p>

    <a href="../logout.php">Logout</a>

</body>
</html>