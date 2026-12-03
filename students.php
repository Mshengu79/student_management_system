<?php
/**
 * Student Directory (READ + Search & Programme Filtering)
 * 
 * DESIGN DECISION: 
 * 1. Uses GET parameters (?q=...&programme=...) for search and filtering so filtered views are 
 *    bookmarkable and work cleanly with browser Back/Forward buttons.
 * 2. Dynamically builds a parameterized WHERE clause using PDO prepared statements so search
 *    terms containing quotes or SQL keywords cannot cause SQL injection.
 */
$page_title = 'Student Directory';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/header.php';

$search    = trim($_GET['q'] ?? '');
$programme = trim($_GET['programme'] ?? '');

$sql    = "SELECT * FROM students WHERE 1=1";
$params = [];

if ($search !== '') {
    // Search across student number, full name, or email
    $sql .= " AND (student_number LIKE :search_num OR full_name LIKE :search_name OR email LIKE :search_email)";
    $wildcard = '%' . $search . '%';
    $params[':search_num']   = $wildcard;
    $params[':search_name']  = $wildcard;
    $params[':search_email'] = $wildcard;
}

if ($programme !== '' && in_array($programme, ALLOWED_PROGRAMMES, true)) {
    $sql .= " AND programme = :programme";
    $params[':programme'] = $programme;
}

$sql .= " ORDER BY created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$students = $stmt->fetchAll();
?>

<div class="section-header">
    <h1>Student Directory <span class="badge"><?= count($students) ?> shown</span></h1>
    <a href="create.php" class="btn btn-primary">+ Register Student</a>
</div>

<!-- Search & Filter Bar -->
<form method="GET" action="students.php" class="filter-bar card">
    <div class="filter-group">
        <label for="q">Search (Name, Student No., Email)</label>
        <input type="text" id="q" name="q" value="<?= e($search) ?>" placeholder="e.g., Thabo or 202300101">
    </div>

    <div class="filter-group">
        <label for="programme">Filter by Programme</label>
        <select id="programme" name="programme">
            <option value="">All Programmes</option>
            <?php foreach (ALLOWED_PROGRAMMES as $prog): ?>
                <option value="<?= e($prog) ?>" <?= $programme === $prog ? 'selected' : '' ?>>
                    <?= e($prog) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="filter-actions">
        <button type="submit" class="btn btn-primary">Apply Filter</button>
        <?php if ($search !== '' || $programme !== ''): ?>
            <a href="students.php" class="btn btn-secondary">Reset</a>
        <?php endif; ?>
    </div>
</form>

<!-- Results Table -->
<div class="card">
    <?php if (empty($students)): ?>
        <div class="empty-state">
            <p>No student records matched your criteria.</p>
            <?php if ($search !== '' || $programme !== ''): ?>
                <a href="students.php" class="btn btn-secondary">Clear Filters</a>
            <?php else: ?>
                <a href="create.php" class="btn btn-primary">Register First Student</a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Student Number</th>
                        <th>Full Name</th>
                        <th>Email</th>
                        <th>Programme</th>
                        <th>Year</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($students as $student): ?>
                        <tr>
                            <td><code><?= e($student['student_number']) ?></code></td>
                            <td><?= e($student['full_name']) ?></td>
                            <td><?= e($student['email']) ?></td>
                            <td><?= e($student['programme']) ?></td>
                            <td>Year <?= (int) $student['year_of_study'] ?></td>
                            <td class="actions-cell">
                                <a href="edit.php?id=<?= (int) $student['id'] ?>" class="btn btn-sm btn-secondary">Edit</a>
                                
                                <!-- DESIGN DECISION: Delete uses a POST form rather than a GET link (<a href="delete.php?id=1">)
                                     so browser prefetchers, web crawlers, or accidental link clicks cannot delete records. -->
                                <form method="POST" action="delete.php" class="inline-form delete-form" data-student="<?= e($student['full_name']) ?>">
                                    <input type="hidden" name="id" value="<?= (int) $student['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>