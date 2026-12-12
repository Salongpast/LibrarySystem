<?php

session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
} elseif ($_SESSION['role'] === 'admin') {
    header('Location: admin/dashboard.php');
} elseif ($_SESSION['role'] === 'librarian'){
    header('Location: librarian/dashboard.php');
} elseif ($_SESSION['role'] === 'student'){
    header('Location: student/dashboard.php');
}else {
    header('Location: logout.php');
}

exit;
?>

<!DOCTYPE html>
<html lang="en">
<head>
     <meta charset="UTF-8">
     <meta name="viewport" content="width=device-width, initial-scale=1.0">
     <title>Document</title>
</head>
<body>
     
</body>
</html>