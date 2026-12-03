<?php
// DESIGN DECISION: Separating header and footer keeps layout markup in one place.
// Changing navigation links updates every page automatically.
require_once __DIR__ . '/functions.php';
$current_page = basename($_SERVER['PHP_SELF']);
$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($page_title ?? 'Student Management System') ?> | CSC433</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <header class="navbar">
        <div class="container nav-flex">
            <a href="index.php" class="brand">CSC433 <span>SMS</span></a>
            <nav aria-label="Main Navigation">
                <ul class="nav-links">
                    <li><a href="index.php" class="<?= $current_page === 'index.php' ? 'active' : '' ?>">Home &amp; Dashboard</a></li>
                    <li><a href="students.php" class="<?= $current_page === 'students.php' ? 'active' : '' ?>">Student Directory</a></li>
                    <li><a href="create.php" class="<?= $current_page === 'create.php' ? 'active' : '' ?>">Register Student</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <main class="container main-content">
        <?php if ($flash): ?>
            <!-- DESIGN DECISION: Accessible alert role ensures screen readers announce feedback immediately -->
            <div class="alert alert-<?= e($flash['type']) ?>" role="alert">
                <?= e($flash['message']) ?>
            </div>
        <?php endif; ?>