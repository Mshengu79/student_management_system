<?php
/**
 * Reusable Helper & Validation Functions
 * 
 * DESIGN DECISION: Centralizing validation and escaping prevents code duplication between
 * create.php and edit.php (DRY principle: Don't Repeat Yourself) and ensures consistent rules.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Allowed academic programmes (Whitelist approach prevents arbitrary/invalid values)
const ALLOWED_PROGRAMMES = [
    'BSc Computer Science',
    'BSc Information Technology',
    'BSc Software Engineering',
    'BSc Data Science'
];

/**
 * Escapes output for safe HTML rendering.
 * DESIGN DECISION: Prevents Cross-Site Scripting (XSS) when displaying user-entered names/emails.
 */
function e(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

/**
 * Sets a one-time session flash message to survive HTTP redirects (Post/Redirect/Get pattern).
 */
function set_flash(string $type, string $message): void {
    $_SESSION['flash'] = [
        'type'    => $type, // 'success' or 'error'
        'message' => $message
    ];
}

/**
 * Retrieves and clears the flash message so it displays only once.
 */
function get_flash(): ?array {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Server-side validation for student records.
 * DESIGN DECISION: Client-side JS validation can be bypassed by disabling JS or sending raw HTTP
 * requests. Therefore, the server must independently validate all fields before touching the DB.
 */
function validate_student_data(array $input): array {
    $errors = [];

    $student_number = trim($input['student_number'] ?? '');
    $full_name      = trim($input['full_name'] ?? '');
    $email          = trim($input['email'] ?? '');
    $programme      = trim($input['programme'] ?? '');
    $year_of_study  = filter_var($input['year_of_study'] ?? '', FILTER_VALIDATE_INT);

    // 1. Student Number: Must be 6 to 15 alphanumeric characters
    if ($student_number === '') {
        $errors['student_number'] = 'Student number is required.';
    } elseif (!preg_match('/^[A-Za-z0-9]{6,15}$/', $student_number)) {
        $errors['student_number'] = 'Student number must be 6–15 letters or digits (no spaces/symbols).';
    }

    // 2. Full Name: At least 2 characters, letters/spaces/hyphens/apostrophes
    if ($full_name === '') {
        $errors['full_name'] = 'Full name is required.';
    } elseif (mb_strlen($full_name) < 2 || mb_strlen($full_name) > 100) {
        $errors['full_name'] = 'Full name must be between 2 and 100 characters.';
    } elseif (!preg_match("/^[a-zA-Z\s\-']+$/", $full_name)) {
        $errors['full_name'] = 'Full name may only contain letters, spaces, hyphens, and apostrophes.';
    }

    // 3. Email: Built-in PHP RFC-compliant email filter
    if ($email === '') {
        $errors['email'] = 'Email address is required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Please enter a valid email address (e.g., name@student.edu).';
    }

    // 4. Programme: Must match predefined whitelist
    if (!in_array($programme, ALLOWED_PROGRAMMES, true)) {
        $errors['programme'] = 'Please select a valid academic programme from the list.';
    }

    // 5. Year of Study: Integer between 1 and 4
    if ($year_of_study === false || $year_of_study < 1 || $year_of_study > 4) {
        $errors['year_of_study'] = 'Year of study must be between Year 1 and Year 4.';
    }

    return [
        'errors' => $errors,
        'data'   => [
            'student_number' => strtoupper($student_number),
            'full_name'      => $full_name,
            'email'          => strtolower($email),
            'programme'      => $programme,
            'year_of_study'  => $year_of_study
        ]
    ];
}