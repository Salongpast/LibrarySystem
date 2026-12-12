<?php
require_once '../includes/auth.php';
requireLibrarian();
require_once '../config/database.php';

$error = '';
$success = $_SESSION['success'] ?? '';
unset($_SESSION['success']);

if (empty($_SESSION['csrf_token'])) {
     $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Archive or restore book
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
     $book_id = filter_var($_POST['book_id'] ?? '', FILTER_VALIDATE_INT);
     $action = $_POST['action'] ?? '';
     $token = $_POST['csrf_token'] ?? '';

     if (!is_string($token) || !hash_equals($_SESSION['csrf_token'], $token)) {
          $error = 'Invalid request.';
     } elseif (!$book_id || $book_id < 1 || !in_array($action, ['archive', 'restore'], true)) {
          $error = 'Invalid book action.';
     } else {
          try {
               $status = $action === 'archive' ? 'archived' : 'active';

               $stmt = $pdo->prepare("
                UPDATE books
                SET status = ?
                WHERE book_id = ?
            ");
               $stmt->execute([$status, $book_id]);

               $_SESSION['success'] = $stmt->rowCount() > 0
                    ? ($action === 'archive' ? 'Book archived successfully.' : 'Book restored successfully.')
                    : 'No book changes were made.';

               header('Location: books.php');
               exit;
          } catch (PDOException $e) {
               error_log($e->getMessage());
               $error = 'Unable to update book status.';
          }
     }
}

// Search and filters
$search = trim($_GET['search'] ?? '');
$category_id = filter_var($_GET['category'] ?? '', FILTER_VALIDATE_INT);
$status = $_GET['status'] ?? 'active';

if (!in_array($status, ['active', 'archived', 'all'], true)) {
     $status = 'active';
}

$categories = $pdo->query("
    SELECT category_id, category_name
    FROM categories
    ORDER BY category_name
")->fetchAll();

// Retrieve books
$sql = "
    SELECT b.*, c.category_name,
        (
            SELECT GROUP_CONCAT(a.author_name SEPARATOR ', ')
            FROM book_authors ba
            JOIN authors a ON ba.author_id = a.author_id
            WHERE ba.book_id = b.book_id
        ) AS authors,
        (
            SELECT COUNT(*)
            FROM book_copies bc
            WHERE bc.book_id = b.book_id
        ) AS total_copies,
        (
            SELECT COUNT(*)
            FROM book_copies bc
            WHERE bc.book_id = b.book_id
            AND bc.status = 'available'
        ) AS available_copies
    FROM books b
    JOIN categories c ON b.category_id = c.category_id
    WHERE 1 = 1
";

$params = [];

if ($search !== '') {
     $sql .= "
        AND (
            b.title LIKE ?
            OR b.isbn LIKE ?
            OR EXISTS (
                SELECT 1
                FROM book_authors ba
                JOIN authors a ON ba.author_id = a.author_id
                WHERE ba.book_id = b.book_id
                AND a.author_name LIKE ?
            )
        )
    ";
     $keyword = "%$search%";
     $params = array_merge($params, [$keyword, $keyword, $keyword]);
}

if ($category_id) {
     $sql .= " AND b.category_id = ?";
     $params[] = $category_id;
}

if ($status !== 'all') {
     $sql .= " AND b.status = ?";
     $params[] = $status;
}

$sql .= " ORDER BY b.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$books = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">

<head>
     <meta charset="UTF-8">
     <meta name="viewport" content="width=device-width, initial-scale=1">
     <title>Manage Books | Library Management System</title>
     <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
     <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
     <link href="../design/style.css?v=<?= filemtime(__DIR__ . '/../design/style.css') ?>" rel="stylesheet">
</head>

<body>
     <header class="navbar sti-header px-3 px-md-4">
          <a class="navbar-brand text-white d-flex align-items-center gap-3" href="../index.php">
               <span class="sti-mark">STI</span>
               <span>Library Management System</span>
          </a>
     </header>

     <div class="dashboard-layout">
          <aside class="sti-sidebar p-3">
               <div class="small text-uppercase sidebar-label mb-3">Librarian portal</div>
               <nav class="nav flex-column gap-2">
                    <a class="nav-link" href="dashboard.php"><i class="bi bi-grid me-2"></i>Dashboard</a>
                    <a class="nav-link active" href="books.php"><i class="bi bi-book me-2"></i>Manage Books</a>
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
               <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                    <h1 class="h3 mb-0">Manage Books</h1>
                    <a href="add_book.php" class="btn btn-primary"><i class="bi bi-plus-circle me-2"></i>Add Book</a>
               </div>

               <?php if ($error): ?>
                    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
               <?php endif; ?>

               <?php if ($success): ?>
                    <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
               <?php endif; ?>

               <!-- Search and filters -->
               <div class="card mb-3">
                    <div class="card-body">
                         <form method="GET" class="row g-2">
                              <div class="col-lg-5">
                                   <div class="input-group">
                                        <span class="input-group-text"><i class="bi bi-search"></i></span>
                                        <input type="text" name="search" class="form-control" placeholder="Search title, author or ISBN" value="<?= htmlspecialchars($search) ?>">
                                   </div>
                              </div>

                              <div class="col-lg-3">
                                   <select name="category" class="form-select" aria-label="Category">
                                        <option value="">All Categories</option>
                                        <?php foreach ($categories as $category): ?>
                                             <option value="<?= $category['category_id'] ?>" <?= $category_id == $category['category_id'] ? 'selected' : '' ?>>
                                                  <?= htmlspecialchars($category['category_name']) ?>
                                             </option>
                                        <?php endforeach; ?>
                                   </select>
                              </div>

                              <div class="col-lg-2">
                                   <select name="status" class="form-select" aria-label="Book status">
                                        <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active</option>
                                        <option value="archived" <?= $status === 'archived' ? 'selected' : '' ?>>Archived</option>
                                        <option value="all" <?= $status === 'all' ? 'selected' : '' ?>>All Books</option>
                                   </select>
                              </div>

                              <div class="col-lg-2 d-flex gap-2">
                                   <button type="submit" class="btn btn-primary flex-grow-1">Search</button>
                                   <a href="books.php" class="btn btn-outline-secondary" title="Reset filters" aria-label="Reset filters"><i class="bi bi-arrow-counterclockwise"></i></a>
                              </div>
                         </form>
                    </div>
               </div>

               <p class="text-secondary">Books found: <?= count($books) ?></p>

               <?php if (empty($books)): ?>
                    <div class="card text-center p-5">
                         <i class="bi bi-book fs-1 text-secondary"></i>
                         <h5 class="mt-3">No books found</h5>
                         <p class="text-secondary mb-3">Add a new book or try a different search.</p>
                         <div><a href="add_book.php" class="btn btn-primary">Add Book</a></div>
                    </div>
               <?php endif; ?>

               <!-- Book cards -->
               <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-3 row-cols-xl-4 g-3">
                    <?php foreach ($books as $book): ?>
                         <div class="col">
                              <div class="card book-card h-100">
                                   <div class="book-cover-container">
                                        <?php if (!empty($book['cover_image'])): ?>
                                             <img src="<?= htmlspecialchars($book['cover_image']) ?>" class="book-cover" alt="<?= htmlspecialchars($book['title']) ?>" loading="lazy">
                                        <?php else: ?>
                                             <div class="book-placeholder">
                                                  <i class="bi bi-book"></i>
                                                  <span>No Cover Available</span>
                                             </div>
                                        <?php endif; ?>

                                        <span class="badge book-status <?= $book['status'] === 'active' ? 'text-bg-success' : 'text-bg-secondary' ?>">
                                             <?= htmlspecialchars(ucfirst($book['status'])) ?>
                                        </span>
                                   </div>

                                   <div class="card-body d-flex flex-column">
                                        <span class="small text-secondary mb-1"><?= htmlspecialchars($book['category_name']) ?></span>
                                        <h5 class="book-title" title="<?= htmlspecialchars($book['title']) ?>"><?= htmlspecialchars($book['title']) ?></h5>
                                        <p class="small text-secondary mb-2"><?= htmlspecialchars($book['authors'] ?? 'Unknown Author') ?></p>

                                        <div class="book-details small">
                                             <div><strong>ISBN:</strong> <?= htmlspecialchars($book['isbn'] ?? 'N/A') ?></div>
                                             <div><strong>Year:</strong> <?= htmlspecialchars((string) ($book['publication_year'] ?? 'N/A')) ?></div>
                                        </div>

                                        <hr>

                                        <div class="d-flex justify-content-between align-items-center mb-3 mt-auto">
                                             <span class="small text-secondary">Available Copies</span>
                                             <span class="badge <?= $book['status'] === 'archived' ? 'text-bg-secondary' : ($book['available_copies'] > 0 ? 'text-bg-success' : 'text-bg-danger') ?>">
                                                  <?= $book['status'] === 'archived' ? 'Archived' : $book['available_copies'] . ' / ' . $book['total_copies'] ?>
                                             </span>
                                        </div>

                                        <div class="d-flex gap-2">
                                             <a href="edit_book.php?id=<?= $book['book_id'] ?>" class="btn btn-warning btn-sm flex-fill">
                                                  <i class="bi bi-pencil-square me-1"></i>Edit
                                             </a>

                                             <form method="POST" class="flex-fill">
                                                  <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                                                  <input type="hidden" name="book_id" value="<?= $book['book_id'] ?>">
                                                  <?php if ($book['status'] === 'active'): ?>
                                                       <button type="submit" name="action" value="archive" class="btn btn-outline-danger btn-sm w-100">
                                                            <i class="bi bi-archive me-1"></i>Archive
                                                       </button>
                                                  <?php else: ?>
                                                       <button type="submit" name="action" value="restore" class="btn btn-outline-success btn-sm w-100">
                                                            <i class="bi bi-arrow-counterclockwise me-1"></i>Restore
                                                       </button>
                                                  <?php endif; ?>
                                             </form>
                                        </div>
                                   </div>
                              </div>
                         </div>
                    <?php endforeach; ?>
               </div>
          </main>
     </div>
</body>

</html>