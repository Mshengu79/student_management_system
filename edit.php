<?php
/**
 * Edit Student Page (UPDATE)
 * 
 * DESIGN DECISION:
 * 1. Validates the URL 'id' parameter using FILTER_VALIDATE_INT before querying the DB. If an
 *    invalid or non-existent ID is requested, the user is safely redirected with an error flash
 *    message rather than displaying an empty/broken form.
 * 2. Updates using the immutable primary key (`WHERE id = :id`) so the user can safely edit even
 *    the student's student_number or email without losing record identity.
 */
$page_title = 'Edit Student';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    set_flash('error', 'Invalid student ID specified.');
    header('Location: students.php');
    exit;
}

// Fetch existing student record
$stmt = $pdo->prepare("SELECT * FROM students WHERE id = :id");
$stmt->execute([':id' => $id]);
$student = $stmt->fetch();

if (!$student) {
    set_flash('error', 'Student record not found. It may have been deleted.');
    header('Location: students.php');
    exit;
}

$errors = [];
$form_data = $student; // Pre-fill form with existing database values

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $result    = validate_student_data($_POST);
    $errors    = $result['errors'];
    $clean     = $result['data'];
    $form_data = $_POST;

    if (empty($errors)) {
        try {
            $update = $pdo->prepare("
                UPDATE students 
                SET student_number = :student_number,
                    full_name      = :full_name,
                    email          = :email,
                    programme      = :programme,
                    year_of_study  = :year_of_study
                WHERE id = :id
            ");
            $update->execute([
                ':student_number' => $clean['student_number'],
                ':full_name'      => $clean['full_name'],
                ':email'          => $clean['email'],
                ':programme'      => $clean['programme'],
                ':year_of_study'  => $clean['year_of_study'],
                ':id'             => $id
            ]);

            set_flash('success', "Updated record for {$clean['full_name']} successfully.");
            header('Location: students.php');
            exit;
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                if (str_contains($e->getMessage(), 'student_number')) {
                    $errors['student_number'] = 'Another student already uses this student number.';
                } elseif (str_contains($e->getMessage(), 'email')) {
                    $errors['email'] = 'Another student already uses this email address.';
                } else {
                    $errors['general'] = 'Duplicate record conflict detected.';
                }
            } else {
                error_log("Update Error: " . $e->getMessage());
                $errors['general'] = 'Unable to update student record due to a database error.';
            }
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="form-wrapper">
    <h1>Edit Student Record</h1>
    <p class="muted">Updating record ID #<?= (int) $id ?></p>

    <?php if (!empty($errors['general'])): ?>
        <div class="alert alert-error"><?= e($errors['general']) ?></div>
    <?php endif; ?>

    <form method="POST" action="edit.php?id=<?= (int) $id ?>" id="studentForm" class="card" novalidate>
        <div class="form-group">
            <label for="student_number">Student Number *</label>
            <input type="text" id="student_number" name="student_number" 
                   value="<?= e($form_data['student_number'] ?? '') ?>" required maxlength="15">
            <span class="field-error" id="err-student_number"><?= e($errors['student_number'] ?? '') ?></span>
        </div>

        <div class="form-group">
            <label for="full_name">Full Name *</label>
            <input type="text" id="full_name" name="full_name" 
                   value="<?= e($form_data['full_name'] ?? '') ?>" required maxlength="100">
            <span class="field-error" id="err-full_name"><?= e($errors['full_name'] ?? '') ?></span>
        </div>

        <div class="form-group">
            <label for="email">Student Email *</label>
            <input type="email" id="email" name="email" 
                   value="<?= e($form_data['email'] ?? '') ?>" required maxlength="120">
            <span class="field-error" id="err-email"><?= e($errors['email'] ?? '') ?></span>
        </div>

        <div class="form-group">
            <label for="programme">Academic Programme *</label>
            <select id="programme" name="programme" required>
                <option value="">-- Select Programme --</option>
                <?php foreach (ALLOWED_PROGRAMMES as $prog): ?>
                    <option value="<?= e($prog) ?>" <?= ($form_data['programme'] ?? '') === $prog ? 'selected' : '' ?>>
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
                    <option value="<?= $y ?>" <?= (string)($form_data['year_of_study'] ?? '') === (string)$y ? 'selected' : '' ?>>
                        Year <?= $y ?>
                    </option>
                <?php endfor; ?>
            </select>
            <span class="field-error" id="err-year_of_study"><?= e($errors['year_of_study'] ?? '') ?></span>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Update Record</button>
            <a href="students.php" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>