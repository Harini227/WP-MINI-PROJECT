<?php
/**
 * process_signup.php — Signup Form Handler
 * Validates inputs, hashes password, inserts new user into DB,
 * then auto-logs the user in and redirects.
 */

session_start();
require_once 'db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: signup.php');
    exit;
}

// ── Collect inputs ─────────────────────────────────────────────
$name     = trim($_POST['name']     ?? '');
$email    = trim(filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL));
$phone    = trim($_POST['phone']    ?? '');
$password = trim($_POST['password'] ?? '');
$confirm  = trim($_POST['confirm']  ?? '');

// ── Server-side validation ─────────────────────────────────────
$errors = [];

if (strlen($name) < 2)
    $errors[] = 'Full name must be at least 2 characters.';

if (!filter_var($email, FILTER_VALIDATE_EMAIL))
    $errors[] = 'Please enter a valid email address.';

if (!preg_match('/^\d{10}$/', $phone))
    $errors[] = 'Phone number must be exactly 10 digits.';

if (strlen($password) < 8)
    $errors[] = 'Password must be at least 8 characters.';

if (!preg_match('/[A-Z]/', $password))
    $errors[] = 'Password must contain at least one uppercase letter.';

if (!preg_match('/[0-9]/', $password))
    $errors[] = 'Password must contain at least one number.';

if ($password !== $confirm)
    $errors[] = 'Passwords do not match.';

// ── Check if email already exists ─────────────────────────────
if (empty($errors)) {
    $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $check->bind_param("s", $email);
    $check->execute();
    $check->store_result();
    if ($check->num_rows > 0) $errors[] = 'An account with this email already exists.';
    $check->close();
}

if (!empty($errors)) {
    $_SESSION['signup_error'] = implode('<br>', $errors);
    $_SESSION['signup_data']  = compact('name', 'email', 'phone');
    header('Location: signup.php');
    exit;
}

// ── Hash password & insert user ────────────────────────────────
$hashed = password_hash($password, PASSWORD_BCRYPT);

$stmt = $conn->prepare(
    "INSERT INTO users (name, email, phone, password) VALUES (?, ?, ?, ?)"
);
$stmt->bind_param("ssss", $name, $email, $phone, $hashed);
$stmt->execute();
$userId = $conn->insert_id;
$stmt->close();

// ── Auto-login after signup ────────────────────────────────────
$_SESSION['user_id']    = $userId;
$_SESSION['user_name']  = $name;
$_SESSION['user_email'] = $email;
$_SESSION['logged_in']  = true;

header('Location: passenger.php');
exit;
?>
