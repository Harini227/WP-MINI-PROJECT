<?php
/**
 * process_login.php — Login Form Handler
 * Receives POST from login.php, validates credentials against DB,
 * starts a PHP session and redirects accordingly.
 */

session_start();
require_once 'db.php';

// ── Only handle POST requests ──────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: login.php');
    exit;
}

// ── Collect & sanitize inputs ─────────────────────────────────
$email    = trim(filter_input(INPUT_POST, 'email',    FILTER_SANITIZE_EMAIL));
$password = trim($_POST['password'] ?? '');

// ── Server-side validation ─────────────────────────────────────
$errors = [];

if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Please enter a valid email address.';
}
if (empty($password) || strlen($password) < 6) {
    $errors[] = 'Password must be at least 6 characters.';
}

if (!empty($errors)) {
    // Redirect back with error message
    $_SESSION['login_error'] = implode(' ', $errors);
    $_SESSION['login_email'] = $email; // Pre-fill email field
    header('Location: login.php');
    exit;
}

// ── Look up user in database ──────────────────────────────────
$stmt = $conn->prepare("SELECT id, name, email, password FROM users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();
$user   = $result->fetch_assoc();
$stmt->close();

// ── Verify password ────────────────────────────────────────────
if (!$user || !password_verify($password, $user['password'])) {
    $_SESSION['login_error'] = 'Incorrect email or password. Try demo@busgo.com / Demo@1234';
    $_SESSION['login_email'] = $email;
    header('Location: login.php');
    exit;
}

// ── Login SUCCESS — store user info in session ────────────────
$_SESSION['user_id']    = $user['id'];
$_SESSION['user_name']  = $user['name'];
$_SESSION['user_email'] = $user['email'];
$_SESSION['logged_in']  = true;

// Redirect to passenger page (or wherever they came from)
$redirect = $_SESSION['redirect_after_login'] ?? 'passenger.php';
unset($_SESSION['redirect_after_login']);
header('Location: ' . $redirect);
exit;
?>
