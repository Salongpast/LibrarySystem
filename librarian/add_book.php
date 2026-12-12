<?php
require_once '../includes/auth.php';
requireLibrarian();
require_once '../config/database.php';
require_once '../config/cloudinary.php';

$error = '';
$image = null;

if (empty($_SESSION['csrf_token'])) {
     $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$categories = $pdo->query("
    SELECT category_id, category_name
    FROM categories
    ORDER BY category_name
")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
     $title = trim($_POST['title'] ?? '');
     $isbn = trim($_POST['isbn'] ?? '');
     $authors = trim($_POST['authors'] ?? '');
     $category_id = filter_var($_POST['category_id'] ?? '', FILTER_VALIDATE_INT);
     $publisher = trim($_POST['publisher'] ?? '');
     $year = trim($_POST['publication_year'] ?? '');
     $description = trim($_POST['description'] ?? '');
     $shelf = trim($_POST['shelf_location'] ?? '');
     $quantity = filter_var($_POST['quantity'] ?? '', FILTER_VALIDATE_INT);
     $token = $_POST['csrf_token'] ?? '';

     if (!is_string($token) || !hash_equals($_SESSION['csrf_token'], $token)) {
          $error = 'Invalid request.';
     } elseif (!$title || !$authors || !in_array($category_id, array_column($categories, 'category_id'))) {
          $error = 'Please fill in all required fields.';
     } elseif (!$quantity || $quantity < 1 || $quantity > 100) {
          $error = 'Number of copies must be between 1 and 100.';
     } elseif ($year !== '' && (!ctype_digit($year) || $year < 1901 || $year > date('Y'))) {
          $error = 'Invalid publication year.';
     } else {
          try {
               // Check duplicate ISBN
               if ($isbn !== '') {
                    $stmt = $pdo->prepare("
                    SELECT book_id
                    FROM books
                    WHERE isbn = ?
                ");
                    $stmt->execute([$isbn]);

                    if ($stmt->fetch()) {
                         throw new RuntimeException('ISBN already exists.');
                    }
               }

               // Upload book cover
               if (isset($_FILES['cover_image']) && $_FILES['cover_image']['error'] !== UPLOAD_ERR_NO_FILE) {
                    $image = uploadImage($_FILES['cover_image']);
               }

               $pdo->beginTransaction();

               // Insert book
               $stmt = $pdo->prepare("
                INSERT INTO books (
                    category_id, isbn, title, publisher,
                    publication_year, description,
                    cover_image, cover_public_id
                )
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
               $stmt->execute([
                    $category_id,
                    $isbn ?: null,
                    $title,
                    $publisher ?: null,
                    $year ?: null,
                    $description ?: null,
                    $image['url'] ?? null,
                    $image['public_id'] ?? null
               ]);

               $book_id = $pdo->lastInsertId();

               // Insert authors
               $author_names = array_unique(array_filter(array_map('trim', explode(',', $authors))));

               if (!$author_names) {
                    throw new RuntimeException('Enter at least one author.');
               }

               foreach ($author_names as $author_name) {
                    $stmt = $pdo->prepare("
                    SELECT author_id
                    FROM authors
                    WHERE author_name = ?
                    LIMIT 1
                ");
                    $stmt->execute([$author_name]);
                    $author_id = $stmt->fetchColumn();

                    if (!$author_id) {
                         $stmt = $pdo->prepare("
                        INSERT INTO authors (author_name)
                        VALUES (?)
                    ");
                         $stmt->execute([$author_name]);
                         $author_id = $pdo->lastInsertId();
                    }

                    $stmt = $pdo->prepare("
                    INSERT IGNORE INTO book_authors (book_id, author_id)
                    VALUES (?, ?)
                ");
                    $stmt->execute([$book_id, $author_id]);
               }

               // Insert physical copies
               $stmt = $pdo->prepare("
                INSERT INTO book_copies (
                    book_id, accession_number, shelf_location
                )
                VALUES (?, ?, ?)
            ");

               for ($i = 1; $i <= $quantity; $i++) {
                    $accession = sprintf('LIB-%06d-%03d', $book_id, $i);
                    $stmt->execute([$book_id, $accession, $shelf ?: null]);
               }

               $pdo->commit();

               $_SESSION['success'] = 'Book added successfully.';
               header('Location: books.php');
               exit;
          } catch (Throwable $e) {
               if ($pdo->inTransaction()) {
                    $pdo->rollBack();
               }

               if ($image) {
                    try {
                         deleteImage($image['public_id']);
                    } catch (Throwable $cleanup) {
                         error_log($cleanup->getMessage());
                    }
               }

               error_log($e->getMessage());
               $error = get_class($e) === RuntimeException::class
                    ? $e->getMessage()
                    : 'Unable to add book. Please check your input and try again.';
          }
     }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
     <meta charset="UTF-8">
     <meta name="viewport" content="width=device-width, initial-scale=1">
     <title>Add Book | Library Management System</title>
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
               <div class="d-flex justify-content-between align-items-center mb-3">
                    <h1 class="h3 mb-0">Add Book</h1>
                    <a href="books.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-2"></i>Back</a>
               </div>

               <?php if ($error): ?>
                    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
               <?php endif; ?>

               <div class="card">
                    <div class="card-body">
                         <form method="POST" enctype="multipart/form-data">
                              <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                              <h2 class="h5 mb-3">Book Information</h2>

                              <div class="row g-3">
                                   <div class="col-md-8">
                                        <label class="form-label">Book Title</label>
                                        <input type="text" name="title" class="form-control" value="<?= htmlspecialchars($title ?? '') ?>" maxlength="255" required>
                                   </div>

                                   <div class="col-md-4">
                                        <label class="form-label">ISBN</label>
                                        <input type="text" name="isbn" class="form-control" value="<?= htmlspecialchars($isbn ?? '') ?>" maxlength="20">
                                   </div>

                                   <div class="col-md-6">
                                        <label class="form-label">Author(s)</label>
                                        <input type="text" name="authors" class="form-control" value="<?= htmlspecialchars($authors ?? '') ?>" required>
                                        <small class="text-secondary">Separate multiple authors with commas.</small>
                                   </div>

                                   <div class="col-md-6">
                                        <label class="form-label">Category</label>
                                        <select name="category_id" class="form-select" required>
                                             <option value="">Select Category</option>
                                             <?php foreach ($categories as $category): ?>
                                                  <option value="<?= $category['category_id'] ?>" <?= ($category_id ?? 0) == $category['category_id'] ? 'selected' : '' ?>>
                                                       <?= htmlspecialchars($category['category_name']) ?>
                                                  </option>
                                             <?php endforeach; ?>
                                        </select>
                                   </div>

                                   <div class="col-md-8">
                                        <label class="form-label">Publisher</label>
                                        <input type="text" name="publisher" class="form-control" value="<?= htmlspecialchars($publisher ?? '') ?>" maxlength="150">
                                   </div>

                                   <div class="col-md-4">
                                        <label class="form-label">Publication Year</label>
                                        <input type="number" name="publication_year" class="form-control" min="1901" max="<?= date('Y') ?>" value="<?= htmlspecialchars($year ?? '') ?>">
                                   </div>

                                   <div class="col-12">
                                        <label class="form-label">Description</label>
                                        <textarea name="description" class="form-control" rows="4"><?= htmlspecialchars($description ?? '') ?></textarea>
                                   </div>
                              </div>

                              <hr class="my-4">
                              <h2 class="h5 mb-3">Book Copies</h2>

                              <div class="row g-3">
                                   <div class="col-md-6">
                                        <label class="form-label">Number of Copies</label>
                                        <input type="number" name="quantity" class="form-control" min="1" max="100" value="<?= htmlspecialchars((string) ($quantity ?: 1)) ?>" required>
                                   </div>

                                   <div class="col-md-6">
                                        <label class="form-label">Shelf Location</label>
                                        <input type="text" name="shelf_location" class="form-control" placeholder="e.g. Shelf A-01" value="<?= htmlspecialchars($shelf ?? '') ?>" maxlength="100">
                                   </div>
                              </div>

                              <hr class="my-4">
                              <h2 class="h5 mb-3">Book Cover</h2>

                              <div class="mb-3">
                                   <label class="form-label">Upload Cover Image</label>
                                   <input type="file" name="cover_image" class="form-control" accept="image/jpeg,image/png,image/webp">
                                   <small class="text-secondary">Accepted formats: JPG, PNG and WebP. Maximum 5MB.</small>
                              </div>

                              <div class="d-flex gap-2 mt-4">
                                   <button type="submit" class="btn btn-primary"><i class="bi bi-plus-circle me-2"></i>Add Book</button>
                                   <a href="books.php" class="btn btn-outline-secondary">Cancel</a>
                              </div>
                         </form>
                    </div>
               </div>
          </main>
     </div>
</body>

</html>