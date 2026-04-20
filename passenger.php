<?php
/**
 * passenger.php — PHP Passenger Details Page for BusGo
 * - Reads session for logged-in user name
 * - Shows PHP error banner if process_passenger.php redirected back with error
 * - Has a hidden <form> that JavaScript populates and submits to process_passenger.php
 * - All existing JS (seat generation, validation) still works unchanged
 */

session_start();

// If not logged in, save destination and redirect to login
if (empty($_SESSION['logged_in'])) {
    $_SESSION['redirect_after_login'] = 'passenger.php';
    header('Location: login.php');
    exit;
}

$userName   = htmlspecialchars($_SESSION['user_name']  ?? 'Traveller');
$userEmail  = htmlspecialchars($_SESSION['user_email'] ?? '');
$phpError   = $_SESSION['passenger_error'] ?? '';
unset($_SESSION['passenger_error']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Passenger Details — BusGo</title>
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
      <li><a href="my-bookings.html">My Bookings</a></li>
      <!-- Show user name when logged in via PHP -->
      <li><span class="nav-user-tag"><i class="fa-solid fa-circle-user"></i> <?= $userName ?></span></li>
      <li><a href="logout.php" class="nav-btn nav-btn-danger">Logout</a></li>
      <li><button class="dark-toggle" id="darkToggle"><i class="fa-solid fa-moon"></i></button></li>
    </ul>
  </div>
</nav>

<section class="section" style="padding-top:6rem;">
  <div class="container">
    <a href="seats.html" class="back-link"><i class="fa-solid fa-arrow-left"></i> Back to Seat Selection</a>
    <h2 class="page-title">Passenger Details</h2>

    <!-- PROGRESS STEPS -->
    <div class="steps-bar">
      <div class="step done"><span>1</span> Seats</div>
      <div class="step-line done"></div>
      <div class="step active"><span>2</span> Passengers</div>
      <div class="step-line"></div>
      <div class="step"><span>3</span> Payment</div>
      <div class="step-line"></div>
      <div class="step"><span>4</span> Confirm</div>
    </div>

    <?php if ($phpError): ?>
    <!-- PHP server-side error banner (shown if PHP backend rejected the data) -->
    <div class="php-error-banner">
      <i class="fa-solid fa-circle-exclamation"></i>
      <?= $phpError ?>
    </div>
    <?php endif; ?>

    <!-- PHP WELCOME BAR -->
    <div class="php-welcome-bar">
      <i class="fa-solid fa-circle-user"></i>
      Booking for: <strong><?= $userName ?></strong>
      &nbsp;·&nbsp;
      <span><?= $userEmail ?></span>
    </div>

    <div class="passenger-layout">
      <!-- JS-generated passenger forms go here (same as passenger.html) -->
      <div class="passenger-forms" id="passengerForms"></div>

      <!-- Trip summary sidebar -->
      <div class="passenger-summary glass">
        <h3>Trip Summary</h3>
        <div id="passengerSummaryContent"></div>
        <div class="summary-divider"></div>
        <div class="summary-row total">
          <span>Total:</span>
          <span id="passengerTotal">₹0</span>
        </div>
        <div class="form-group" style="margin-top:1rem;">
          <label><i class="fa-solid fa-tag"></i> Promo Code</label>
          <div class="promo-row">
            <input type="text" id="promoCode" placeholder="Enter code"/>
            <button onclick="applyPromo()" class="btn-outline">Apply</button>
          </div>
          <span class="success-msg" id="promoMsg"></span>
        </div>
        <!-- This button calls our custom JS that submits the PHP form below -->
        <button class="btn-primary full-width" onclick="proceedToPaymentPHP()">
          Proceed to Payment <i class="fa-solid fa-arrow-right"></i>
        </button>
      </div>
    </div>

    <!--
      HIDDEN PHP SUBMISSION FORM
      JavaScript populates the hidden inputs, then submits this form to PHP.
      The existing JS continues working with localStorage as usual.
    -->
    <form id="phpPassengerForm" method="POST" action="process_passenger.php" style="display:none;">
      <input type="hidden" name="passengers_json" id="hiddenPassengersJson"/>
      <input type="hidden" name="bus_data"        id="hiddenBusData"/>
      <input type="hidden" name="seats"           id="hiddenSeats"/>
      <input type="hidden" name="total"           id="hiddenTotal"/>
      <input type="hidden" name="journey_date"    id="hiddenDate"/>
    </form>

  </div>
</section>

<footer class="footer">
  <div class="footer-bottom"><p>© 2025 BusGo. All rights reserved.</p></div>
</footer>
<div class="toast" id="toast"></div>
<script src="script.js"></script>
<script>
/**
 * proceedToPaymentPHP()
 * 1. Runs the same JS validation as the original proceedToPayment()
 * 2. Also saves data to localStorage (keeps existing JS working)
 * 3. ADDITIONALLY populates the hidden PHP form and submits it to
 *    process_passenger.php so data is saved in MySQL.
 */
function proceedToPaymentPHP() {
  // ── Pull data from localStorage (set by existing JS) ──
  const seats      = JSON.parse(localStorage.getItem('busgo-seats')      || '[]');
  const passengers = JSON.parse(localStorage.getItem('busgo-passengers') || '[]');
  const total      = localStorage.getItem('busgo-total')     || '0';
  const busId      = localStorage.getItem('busgo-bus-id')    || '1';
  const date       = localStorage.getItem('busgo-date')      || '';

  // ── Basic validation ──
  if (!seats.length) {
    showToast('No seats selected. Please go back and select seats.', 'error');
    return;
  }
  if (!passengers.length || passengers.some(p => !p.name || !p.age)) {
    showToast('Please fill in all passenger details.', 'error');
    return;
  }

  // ── Find bus details from BUS_DATA (defined in script.js) ──
  const bus = BUS_DATA.find(b => b.id === parseInt(busId)) || BUS_DATA[0];

  // ── Populate hidden form inputs ──
  document.getElementById('hiddenPassengersJson').value = JSON.stringify(passengers);
  document.getElementById('hiddenBusData').value        = JSON.stringify({
    name: bus.name, type: bus.type,
    from: bus.from, to: bus.to,
    departure: bus.departure, arrival: bus.arrival,
    duration: bus.duration
  });
  document.getElementById('hiddenSeats').value = JSON.stringify(seats);
  document.getElementById('hiddenTotal').value = total;
  document.getElementById('hiddenDate').value  = date;

  // ── Submit to PHP backend ──
  document.getElementById('phpPassengerForm').submit();
}
</script>
</body>
</html>
