<?php
/**
 * login.php — PHP-powered Login Page for BusGo
 * Uses PHP sessions for error/success messages.
 * Existing JS validation still works as first layer.
 * PHP validation is the second (server-side) layer.
 */

session_start();

// If already logged in, skip to passenger page
if (!empty($_SESSION['logged_in'])) {
    header('Location: passenger.php');
    exit;
}

// Pull error from session (set by process_login.php)
$phpError    = $_SESSION['login_error'] ?? '';
$savedEmail  = $_SESSION['login_email'] ?? '';
unset($_SESSION['login_error'], $_SESSION['login_email']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Login — BusGo</title>
  <link rel="stylesheet" href="style.css"/>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>
  <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet"/>
</head>
<body>
<nav class="navbar" id="navbar">
  <div class="nav-container">
    <a href="index.html" class="nav-logo"><i class="fa-solid fa-bus-simple"></i> BusGo</a>
    <button class="hamburger" id="hamburger"><i class="fa-solid fa-bars"></i></button>
    <ul class="nav-links" id="navLinks">
      <li><a href="index.html">Home</a></li>
      <li><a href="search.html">Search</a></li>
      <li><button class="dark-toggle" id="darkToggle"><i class="fa-solid fa-moon"></i></button></li>
    </ul>
  </div>
</nav>

<section class="section auth-section" style="padding-top:6rem;">
  <div class="auth-container glass">
    <div class="auth-header">
      <div class="auth-logo"><i class="fa-solid fa-bus-simple"></i></div>
      <h2>Welcome Back</h2>
      <p>Login to BusGo to manage your trips</p>
    </div>

    <?php if ($phpError): ?>
    <!-- PHP server-side error banner -->
    <div class="php-error-banner">
      <i class="fa-solid fa-circle-exclamation"></i>
      <?= htmlspecialchars($phpError) ?>
    </div>
    <?php endif; ?>

    <!-- LOGIN FORM — submits to process_login.php -->
    <form id="loginForm" method="POST" action="process_login.php" novalidate>

      <div class="form-group">
        <label><i class="fa-solid fa-envelope"></i> Email Address</label>
        <div class="input-icon">
          <i class="fa-solid fa-envelope"></i>
          <input type="email" id="loginEmail" name="email"
                 placeholder="example@gmail.com"
                 value="<?= htmlspecialchars($savedEmail) ?>"
                 required autocomplete="email"/>
        </div>
        <span class="error-msg" id="loginEmailErr"></span>
      </div>

      <div class="form-group">
        <label><i class="fa-solid fa-lock"></i> Password</label>
        <div class="input-icon">
          <i class="fa-solid fa-lock"></i>
          <input type="password" id="loginPassword" name="password"
                 placeholder="Enter your password"
                 required autocomplete="current-password"/>
          <button type="button" class="toggle-pw" onclick="togglePw('loginPassword',this)">
            <i class="fa-solid fa-eye"></i>
          </button>
        </div>
        <span class="error-msg" id="loginPwErr"></span>
      </div>

      <div class="auth-options">
        <label class="checkbox-label">
          <input type="checkbox" name="remember"/> Remember me
        </label>
        <a href="#" class="auth-link">Forgot password?</a>
      </div>

      <button type="submit" class="btn-primary full-width auth-submit">
        <i class="fa-solid fa-arrow-right-to-bracket"></i> Login
      </button>
    </form>

    <div class="auth-divider"><span>— Demo credentials —</span></div>
    <div class="demo-creds">
      <code>Email: demo@busgo.com</code>
      <code>Password: Demo@1234</code>
    </div>

    <p class="auth-switch">
      Don't have an account? <a href="signup.php" class="auth-link">Create one free</a>
    </p>
  </div>
</section>

<div class="toast" id="toast"></div>
<script src="script.js"></script>
<script>
/**
 * Override initLogin() so that when JS validation PASSES,
 * the form submits naturally to process_login.php (PHP backend).
 * JS validation still runs first and blocks submission if invalid.
 */
function initLogin() {
  const form = document.getElementById('loginForm');
  if (!form) return;

  form.addEventListener('submit', function(e) {
    let valid = true;

    const email = document.getElementById('loginEmail').value.trim();
    const pass  = document.getElementById('loginPassword').value;

    // ── Email ──
    if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
      setErr('loginEmailErr', 'Please enter a valid email address.');
      document.getElementById('loginEmail').style.borderColor = 'var(--danger)';
      valid = false;
    } else {
      clearErr('loginEmailErr');
      document.getElementById('loginEmail').style.borderColor = 'var(--accent)';
    }

    // ── Password ──
    if (!pass || pass.length < 6) {
      setErr('loginPwErr', 'Password must be at least 6 characters.');
      document.getElementById('loginPassword').style.borderColor = 'var(--danger)';
      valid = false;
    } else {
      clearErr('loginPwErr');
      document.getElementById('loginPassword').style.borderColor = 'var(--accent)';
    }

    // Only block submission if JS validation fails
    // If valid === true, form submits naturally to process_login.php
    if (!valid) {
      e.preventDefault();
      showToast('Please fix the errors above.', 'error');
    }
  });
}
</script>
</body>
</html>
