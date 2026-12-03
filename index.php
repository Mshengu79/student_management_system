<?php
$page_title = 'Home & Dashboard';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/header.php';

// 1. Total registered students
$total_students = (int) $pdo->query("SELECT COUNT(*) FROM students")->fetchColumn();

// 2. Breakdown by programme
$prog_stmt = $pdo->query("
    SELECT programme, COUNT(*) AS count 
    FROM students 
    GROUP BY programme 
    ORDER BY count DESC
");
$programme_stats = $prog_stmt->fetchAll();

// 3. Most recently registered students (limit 3)
$recent_stmt = $pdo->query("
    SELECT id, student_number, full_name, programme, year_of_study 
    FROM students 
    ORDER BY created_at DESC 
    LIMIT 3
");
$recent_students = $recent_stmt->fetchAll();
?>

<section class="hero">
    <h1>Student Management Mini-System</h1>
    <p>Centralized portal for registering, searching, updating, and managing student academic records.</p>
    <div class="hero-actions">
        <a href="create.php" class="btn btn-primary">+ Register New Student</a>
        <a href="students.php" class="btn btn-secondary">View All Students</a>
    </div>
</section>

<!-- Dashboard Metrics Grid -->
<section class="dashboard-grid" aria-label="Enrollment Summary">
    <div class="card stat-card">
        <h3>Total Enrolled</h3>
        <p class="stat-number"><?= $total_students ?></p>
        <span class="stat-label">Active Student Records</span>
    </div>

    <div class="card">
        <h3>Enrollment by Programme</h3>
        <?php if (empty($programme_stats)): ?>
            <p class="muted">No records available yet.</p>
        <?php else: ?>
            <ul class="stat-list">
                <?php foreach ($programme_stats as $stat): ?>
                    <li>
                        <span><?= e($stat['programme']) ?></span>
                        <strong><?= (int) $stat['count'] ?></strong>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</section>

<!-- Recent Registrations Preview -->
<section class="card" style="margin-top: 1.5rem;">
    <div class="section-header">
        <h2>Recently Registered Students</h2>
        <a href="students.php">Full Directory &rarr;</a>
    </div>
    <?php if (empty($recent_students)): ?>
        <p class="muted">No students registered yet. <a href="create.php">Add the first student</a>.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Student No.</th>
                        <th>Full Name</th>
                        <th>Programme</th>
                        <th>Year</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recent_students as $student): ?>
                        <tr>
                            <td><code><?= e($student['student_number']) ?></code></td>
                            <td><?= e($student['full_name']) ?></td>
                            <td><?= e($student['programme']) ?></td>
                            <td>Year <?= (int) $student['year_of_study'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>