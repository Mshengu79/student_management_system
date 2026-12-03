<?php
/**
 * Student Registration Page (CREATE)
 * 
 * DESIGN DECISION:
 * 1. Implements the Post/Redirect/Get (PRG) pattern on success so refreshing the browser after
 *    registration does not re-submit the form and trigger duplicate-entry errors.
 * 2. Preserves user input ("sticky form") when validation fails so the user doesn't have to
 *    retype every field to fix a single typo.
 * 3. Catches MySQL SQLSTATE 23000 (Integrity constraint violation) to gracefully report duplicate
 *    student numbers or emails instead of crashing with an uncaught fatal error.
 */
$page_title = 'Register Student';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

$errors = [];
$old = [
    'student_number' => '',
    'full_name'      => '',
    'email'          => '',
    'programme'      => '',
    'year_of_study'  => ''
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $result = validate_student_data($_POST);
    $errors = $result['errors'];
    $clean  = $result['data'];
    $old    = $_POST; // Keep raw input to repopulate form if errors exist

    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO students (student_number, full_name, email, programme, year_of_study)
                VALUES (:student_number, :full_name, :email, :programme, :year_of_study)
            ");
            $stmt->execute([
                ':student_number' => $clean['student_number'],
                ':full_name'      => $clean['full_name'],
                ':email'          => $clean['email'],
                ':programme'      => $clean['programme'],
                ':year_of_study'  => $clean['year_of_study']
            ]);

            set_flash('success', "Student {$clean['full_name']} ({$clean['student_number']}) registered successfully.");
            header('Location: students.php');
            exit;
        } catch (PDOException $e) {
            // SQLSTATE 23000 indicates a UNIQUE constraint violation (duplicate student_number or email)
            if ($e->getCode() === '23000') {
                if (str_contains($e->getMessage(), 'student_number')) {
                    $errors['student_number'] = 'This student number is already registered.';
                } elseif (str_contains($e->getMessage(), 'email')) {
                    $errors['email'] = 'This email address is already registered to another student.';
                } else {
                    $errors['general'] = 'A record with these unique details already exists.';
                }
            } else {
                error_log("Insert Error: " . $e->getMessage());
                $errors['general'] = 'An unexpected database error occurred. Please try again.';
            }
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="form-wrapper">
    <h1>Register New Student</h1>
    <p class="muted">All fields are required. Client-side and server-side validation are active.</p>

    <?php if (!empty($errors['general'])): ?>
        <div class="alert alert-error"><?= e($errors['general']) ?></div>
    <?php endif; ?>

    <!-- DESIGN DECISION: 'novalidate' allows our custom JavaScript validator to provide consistent,
         styled feedback across all browsers rather than relying on inconsistent native browser popups,
         while HTML5 attributes (required, pattern, type="email") remain intact for accessibility. -->
    <form method="POST" action="create.php" id="studentForm" class="card" novalidate>
        <div class="form-group">
            <label for="student_number">Student Number *</label>
            <input type="text" id="student_number" name="student_number" 
                   value="<?= e($old['student_number'] ?? '') ?>" 
                   placeholder="e.g., 202400123" required maxlength="15">
            <small class="hint">6–15 alphanumeric characters.</small>
            <span class="field-error" id="err-student_number"><?= e($errors['student_number'] ?? '') ?></span>
        </div>

        <div class="form-group">
            <label for="full_name">Full Name *</label>
            <input type="text" id="full_name" name="full_name" 
                   value="<?= e($old['full_name'] ?? '') ?>" 
                   placeholder="e.g., Thabo Dlamini" required maxlength="100">
            <span class="field-error" id="err-full_name"><?= e($errors['full_name'] ?? '') ?></span>
        </div>

        <div class="form-group">
            <label for="email">Student Email *</label>
            <input type="email" id="email" name="email" 
                   value="<?= e($old['email'] ?? '') ?>" 
                   placeholder="e.g., thabo@student.edu" required maxlength="120">
            <span class="field-error" id="err-email"><?= e($errors['email'] ?? '') ?></span>
        </div>

        <div class="form-group">
            <label for="programme">Academic Programme *</label>
            <select id="programme" name="programme" required>
                <option value="">-- Select Programme --</option>
                <?php foreach (ALLOWED_PROGRAMMES as $prog): ?>
                    <option value="<?= e($prog) ?>" <?= ($old['programme'] ?? '') === $prog ? 'selected' : '' ?>>
                        <?= e($prog) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <span class="field-error" id="err-programme"><?= e($errors['programme'] ?? '') ?></span>
        </div>

        <div class="form-group">
            <label for="year_of_study">Year of Study *</label>
            <select id="year_of_study" name="year_of_study" required>
                <option value="">-- Select Year --</option>
                <?php for ($y = 1; $y <= 4; $y++): ?>
                    <option value="<?= $y ?>" <?= (string)($old['year_of_study'] ?? '') === (string)$y ? 'selected' : '' ?>>
                        Year <?= $y ?>
                    </option>
                <?php endfor; ?>
            </select>
            <span class="field-error" id="err-year_of_study"><?= e($errors['year_of_study'] ?? '') ?></span>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Save Student Record</button>
            <a href="students.php" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>