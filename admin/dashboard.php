<?php
require_once '../includes/auth.php';

requireAdmin();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin Dashboard | Library Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="../design/style.css" rel="stylesheet">
</head>
<body>
<header class="navbar sti-header px-3 px-md-4">
    <a class="navbar-brand text-white d-flex align-items-center gap-3" href="../index.php">
        <span class="sti-mark">STI</span><span>Library Management System</span>
    </a>
</header>
<div class="dashboard-layout">
    <aside class="sti-sidebar p-3">
        <div class="small text-uppercase sidebar-label mb-3">Administrator portal</div>
        <nav class="nav flex-column gap-2">

            <a class="nav-link active" href="dashboard.php"><i class="bi bi-grid me-2"></i> Dashboard</a>

            <a class="nav-link" href="create_user.php"><i class="bi bi-person-plus me-2"></i> Create Account</a>

            <a class="nav-link" href="users.php"><i class="bi bi-people me-2"></i> Manage Accounts</a>

            <a class="nav-link" href="../logout.php"><i class="bi bi-box-arrow-right me-2"></i> Logout</a>

        </nav>
    </aside>
    <main class="p-4 flex-grow-1">
        <h1 class="h3 mb-3">Admin Dashboard</h1>
        <section class="card"><div class="card-body">
            <h2 class="h5">Welcome, <?= htmlspecialchars($_SESSION['first_name']) ?>!</h2>
            <p class="text-secondary mb-0">You are signed in to the library management system as administrator.</p>
        </div></section>
    </main>
</div>
</body>
</html>
