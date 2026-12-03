<?php
/**
 * Delete Student Handler (DELETE)
 * 
 * DESIGN DECISION:
 * 1. Enforces HTTP POST method: State-changing destructive actions must never execute over GET.
 * 2. Checks `$stmt->rowCount()` after execution so the user gets accurate feedback if the record
 *    was already deleted in another browser tab.
 */
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    set_flash('error', 'Invalid request method for deletion.');
    header('Location: students.php');
    exit;
}

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (!$id) {
    set_flash('error', 'Invalid student record ID.');
    header('Location: students.php');
    exit;
}

try {
    $stmt = $pdo->prepare("DELETE FROM students WHERE id = :id");
    $stmt->execute([':id' => $id]);

    if ($stmt->rowCount() > 0) {
        set_flash('success', 'Student record permanently deleted.');
    } else {
        set_flash('error', 'Student record was not found or already deleted.');
    }
} catch (PDOException $e) {
    error_log("Delete Error: " . $e->getMessage());
    set_flash('error', 'Database error occurred while deleting the record.');
}

header('Location: students.php');
exit;