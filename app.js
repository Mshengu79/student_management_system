/**
 * Client-Side Validation & Dynamic Feedback
 * 
 * DESIGN DECISION:
 * 1. Immediate UX Feedback: Validating on 'blur' (leaving a field) and 'submit' saves users a
 *    full server round-trip for simple mistakes (like typos in email or missing fields).
 * 2. Destructive Action Guard: Intercepting delete form submissions with a confirmation prompt
 *    prevents accidental permanent data loss.
 */

document.addEventListener('DOMContentLoaded', () => {
    // 1. Delete Confirmation Dialog
    const deleteForms = document.querySelectorAll('.delete-form');
    deleteForms.forEach(form => {
        form.addEventListener('submit', (e) => {
            const studentName = form.getAttribute('data-student') || 'this student';
            const confirmed = window.confirm(
                `Are you sure you want to permanently delete the record for ${studentName}? This action cannot be undone.`
            );
            if (!confirmed) {
                e.preventDefault();
            }
        });
    });

    // 2. Client-Side Form Validation (applies to both create.php and edit.php)
    const studentForm = document.getElementById('studentForm');
    if (!studentForm) return;

    const fields = {
        student_number: {
            el: document.getElementById('student_number'),
            err: document.getElementById('err-student_number'),
            validate: (val) => {
                if (!val.trim()) return 'Student number is required.';
                if (!/^[A-Za-z0-9]{6,15}$/.test(val.trim())) {
                    return 'Must be 6–15 alphanumeric characters (no spaces/symbols).';
                }
                return '';
            }
        },
        full_name: {
            el: document.getElementById('full_name'),
            err: document.getElementById('err-full_name'),
            validate: (val) => {
                const trimmed = val.trim();
                if (!trimmed) return 'Full name is required.';
                if (trimmed.length < 2) return 'Name must be at least 2 characters.';
                if (!/^[a-zA-Z\s\-']+$/.test(trimmed)) {
                    return 'Name can only contain letters, spaces, hyphens, or apostrophes.';
                }
                return '';
            }
        },
        email: {
            el: document.getElementById('email'),
            err: document.getElementById('err-email'),
            validate: (val) => {
                const trimmed = val.trim();
                if (!trimmed) return 'Email address is required.';
                if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(trimmed)) {
                    return 'Please enter a valid email address.';
                }
                return '';
            }
        },
        programme: {
            el: document.getElementById('programme'),
            err: document.getElementById('err-programme'),
            validate: (val) => val ? '' : 'Please select an academic programme.'
        },
        year_of_study: {
            el: document.getElementById('year_of_study'),
            err: document.getElementById('err-year_of_study'),
            validate: (val) => val ? '' : 'Please select a year of study.'
        }
    };

    // Validate individual field and update UI state
    function validateField(key) {
        const field = fields[key];
        const errorMsg = field.validate(field.el.value);
        field.err.textContent = errorMsg;

        if (errorMsg) {
            field.el.classList.add('input-invalid');
            return false;
        } else {
            field.el.classList.remove('input-invalid');
            return true;
        }
    }

    // Attach real-time 'blur' and 'input' listeners
    Object.keys(fields).forEach(key => {
        const el = fields[key].el;
        el.addEventListener('blur', () => validateField(key));
        el.addEventListener('input', () => {
            // Clear error dynamically once the user fixes it
            if (el.classList.contains('input-invalid')) {
                validateField(key);
            }
        });
    });

    // Validate all fields upon submission
    studentForm.addEventListener('submit', (e) => {
        let isFormValid = true;
        Object.keys(fields).forEach(key => {
            if (!validateField(key)) {
                isFormValid = false;
            }
        });

        if (!isFormValid) {
            e.preventDefault(); // Block form submission until client errors are resolved
        }
    });
});

// DESIGN DECISION: Auto-dismiss alert banners after 5 seconds so confirmation
    // messages stay visible long enough to read without cluttering the screen permanently.
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        window.setTimeout(() => {
            alert.classList.add('alert-fade-out');
            window.setTimeout(() => {
                alert.remove();
            }, 400); // Matches the 0.4s CSS opacity transition
        }, 5000);
    });