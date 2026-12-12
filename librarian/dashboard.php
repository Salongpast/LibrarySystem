<?php
require_once '../includes/auth.php';

requireLibrarian();

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Librarian Dashboard | Library Management System</title>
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
            <div class="small text-uppercase sidebar-label mb-3">Librarian portal</div>
            <nav class="nav flex-column gap-2">
                    <a class="nav-link active" href="dashboard.php"><i class="bi bi-grid me-2"></i>Dashboard</a>
                    <a class="nav-link" href="books.php"><i class="bi bi-book me-2"></i>Manage Books</a>
                    <a class="nav-link" href="borrowings.php"><i class="bi bi-arrow-left-right me-2"></i>Borrowing & Returning</a>
                    <a class="nav-link" href="reservations.php"><i class="bi bi-bookmark-check me-2"></i>Reservations</a>
                    <a class="nav-link" href="appointments.php"><i class="bi bi-calendar-check me-2"></i>Appointments</a>
                    <a class="nav-link" href="fines.php"><i class="bi bi-cash-coin me-2"></i>Fine Management</a>
                    <a class="nav-link" href="reports.php"><i class="bi bi-bar-chart me-2"></i>Reports</a>
                    <a class="nav-link" href="profile.php"><i class="bi bi-person-circle me-2"></i>My Profile</a>
                    <a class="nav-link" href="../logout.php"><i class="bi bi-box-arrow-right me-2"></i>Logout</a>
               </nav>
        </aside>
        <main class="p-4 flex-grow-1">
            <h1 class="h3 mb-3">Librarian Dashboard</h1>
            <section class="card">
                <div class="card-body">
                    <h2 class="h5">Welcome, <?= htmlspecialchars($_SESSION['first_name']) ?>!</h2>
                    <p class="text-secondary mb-0">You are signed in to the library management system as Librarian.</p>
                </div>
            </section>
        </main>
    </div>
</body>

</html>