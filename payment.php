<?php
/**
 * payment.php — PHP-powered Payment Page for BusGo
 * - Checks session for booking data set by process_passenger.php
 * - Shows PHP error banner (from process_payment.php validation failures)
 * - Form submits to process_payment.php for server-side payment validation
 * - All existing JS card preview, tab switching, and live validation still work
 */

session_start();

// Guard: must have a booking in session
if (empty($_SESSION['booking_ref'])) {
    header('Location: passenger.php');
    exit;
}

$userName    = htmlspecialchars($_SESSION['user_name']  ?? 'Traveller');
$booking     = $_SESSION['booking_data'] ?? [];
$bookingRef  = htmlspecialchars($_SESSION['booking_ref'] ?? '');
$phpError    = $_SESSION['payment_error'] ?? '';
unset($_SESSION['payment_error']);

// PHP-side booking summary values
$from     = htmlspecialchars($booking['from']           ?? '—');
$to       = htmlspecialchars($booking['to']             ?? '—');
$busName  = htmlspecialchars($booking['bus_name']       ?? '—');
$depTime  = htmlspecialchars($booking['departure_time'] ?? '—');
$seats    = htmlspecialchars($booking['seats']          ?? '—');
$total    = (int)($booking['total']                     ?? 0);
$jDate    = $booking['journey_date'] ?? '';

function fmtDate(string $d): string {
    if (!$d) return '—';
    try { return (new DateTime($d))->format('d M Y'); }
    catch (Exception $e) { return $d; }
}
$fDate = fmtDate($jDate);
$pax   = count($booking['passengers'] ?? []);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Payment — BusGo</title>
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
      <li><span class="nav-user-tag"><i class="fa-solid fa-circle-user"></i> <?= $userName ?></span></li>
      <li><a href="logout.php" class="nav-btn nav-btn-danger">Logout</a></li>
      <li><button class="dark-toggle" id="darkToggle"><i class="fa-solid fa-moon"></i></button></li>
    </ul>
  </div>
</nav>

<section class="section" style="padding-top:6rem;">
  <div class="container">
    <a href="passenger.php" class="back-link"><i class="fa-solid fa-arrow-left"></i> Back to Passenger Details</a>
    <h2 class="page-title">Secure Payment</h2>

    <!-- PROGRESS STEPS -->
    <div class="steps-bar">
      <div class="step done"><span>1</span> Seats</div>
      <div class="step-line done"></div>
      <div class="step done"><span>2</span> Passengers</div>
      <div class="step-line done"></div>
      <div class="step active"><span>3</span> Payment</div>
      <div class="step-line"></div>
      <div class="step"><span>4</span> Confirm</div>
    </div>

    <?php if ($phpError): ?>
    <div class="php-error-banner">
      <i class="fa-solid fa-circle-exclamation"></i>
      <?= $phpError ?>
    </div>
    <?php endif; ?>

    <div class="payment-layout">

      <!-- ═══ LEFT: PAYMENT METHODS FORM ═══ -->
      <!-- This form submits to process_payment.php -->
      <form id="phpPayForm" method="POST" action="process_payment.php">
        <!-- Hidden: which tab is active (set by JS) -->
        <input type="hidden" name="pay_method" id="phpPayMethod" value="card"/>

        <div class="pay-card glass">

          <!-- TABS -->
          <div class="pay-tabs-wrap">
            <button type="button" class="pay-tab active" id="tab-btn-card"
                    onclick="switchPayTab('card',this)">
              <i class="fa-solid fa-credit-card"></i><span>Card</span></button>
            <button type="button" class="pay-tab" id="tab-btn-upi"
                    onclick="switchPayTab('upi',this)">
              <i class="fa-solid fa-mobile-screen"></i><span>UPI</span></button>
            <button type="button" class="pay-tab" id="tab-btn-netbank"
                    onclick="switchPayTab('netbank',this)">
              <i class="fa-solid fa-building-columns"></i><span>Net Banking</span></button>
            <button type="button" class="pay-tab" id="tab-btn-wallet"
                    onclick="switchPayTab('wallet',this)">
              <i class="fa-solid fa-wallet"></i><span>Wallet</span></button>
          </div>

          <!-- ── CARD PANEL ── -->
          <div id="tab-card" class="pay-panel active">
            <div class="credit-card-visual" id="cardVisual">
              <div class="ccv-top">
                <div class="ccv-brand"><i class="fa-solid fa-bus-simple"></i> BusGo Pay</div>
                <div class="ccv-chip"><i class="fa-solid fa-microchip"></i></div>
              </div>
              <div class="ccv-number" id="cardNumDisplay">•••• &nbsp;•••• &nbsp;•••• &nbsp;••••</div>
              <div class="ccv-bottom">
                <div>
                  <div class="ccv-label">CARD HOLDER</div>
                  <div class="ccv-val" id="cardNameDisplay">YOUR NAME</div>
                </div>
                <div>
                  <div class="ccv-label">EXPIRES</div>
                  <div class="ccv-val" id="cardExpDisplay">MM/YY</div>
                </div>
                <div class="ccv-network">
                  <i class="fa-brands fa-cc-visa ccv-visa"></i>
                </div>
              </div>
            </div>
            <div class="form-group">
              <label>Card Number</label>
              <div class="input-icon">
                <i class="fa-solid fa-credit-card"></i>
                <input type="text" id="cardNumber" name="card_number"
                       placeholder="1234 5678 9012 3456" maxlength="19"
                       oninput="formatCard(this); liveValidateCard()"/>
              </div>
              <span class="error-msg" id="cardNumberErr"></span>
            </div>
            <div class="form-group">
              <label>Card Holder Name</label>
              <div class="input-icon">
                <i class="fa-solid fa-user"></i>
                <input type="text" id="cardName" name="card_name"
                       placeholder="Name as on card"
                       oninput="document.getElementById('cardNameDisplay').textContent=this.value.toUpperCase()||'YOUR NAME'; liveValidateCardName()"/>
              </div>
              <span class="error-msg" id="cardNameErr"></span>
            </div>
            <div class="form-row-2">
              <div class="form-group">
                <label>Expiry Date</label>
                <input type="text" id="cardExpiry" name="card_expiry"
                       placeholder="MM/YY" maxlength="5"
                       oninput="formatExpiry(this); liveValidateExpiry()"/>
                <span class="error-msg" id="cardExpiryErr"></span>
              </div>
              <div class="form-group">
                <label>CVV</label>
                <div class="input-icon">
                  <i class="fa-solid fa-lock"></i>
                  <input type="password" id="cardCVV" name="card_cvv"
                         placeholder="•••" maxlength="3"
                         oninput="liveValidateCVV()"/>
                  <button type="button" class="toggle-pw" onclick="togglePw('cardCVV',this)">
                    <i class="fa-solid fa-eye"></i>
                  </button>
                </div>
                <span class="error-msg" id="cardCVVErr"></span>
              </div>
            </div>
          </div>

          <!-- ── UPI PANEL ── -->
          <div id="tab-upi" class="pay-panel">
            <p class="pay-panel-hint">Choose a UPI app or enter your UPI ID</p>
            <div class="upi-grid">
              <label class="upi-tile">
                <input type="radio" name="upi_app" value="gpay"/>
                <div class="upi-tile-inner">
                  <img src="https://img.icons8.com/color/64/google-pay-india.png" alt="GPay"/>
                  <span>Google Pay</span>
                </div>
              </label>
              <label class="upi-tile">
                <input type="radio" name="upi_app" value="phonepe"/>
                <div class="upi-tile-inner">
                  <img src="https://img.icons8.com/color/64/phonepe.png" alt="PhonePe"/>
                  <span>PhonePe</span>
                </div>
              </label>
              <label class="upi-tile">
                <input type="radio" name="upi_app" value="paytm"/>
                <div class="upi-tile-inner">
                  <img src="https://img.icons8.com/color/64/paytm.png" alt="Paytm"/>
                  <span>Paytm</span>
                </div>
              </label>
              <label class="upi-tile">
                <input type="radio" name="upi_app" value="bhim"/>
                <div class="upi-tile-inner"><span class="upi-emoji">🏦</span><span>BHIM</span></div>
              </label>
            </div>
            <span class="error-msg" id="upiSelectionErr"></span>
            <div class="upi-divider"><span>— OR ENTER UPI ID —</span></div>
            <div class="form-group">
              <div class="input-icon">
                <i class="fa-solid fa-at"></i>
                <input type="text" id="upiId" name="upi_id"
                       placeholder="yourname@okaxis" oninput="liveValidateUpi()"/>
              </div>
              <span class="error-msg" id="upiIdErr"></span>
            </div>
          </div>

          <!-- ── NET BANKING PANEL ── -->
          <div id="tab-netbank" class="pay-panel">
            <p class="pay-panel-hint">Select your bank to continue</p>
            <div class="bank-grid-pro">
              <label class="bank-tile"><input type="radio" name="bank" value="sbi"/>
                <div class="bank-tile-inner"><span class="bank-icon">🏦</span><span>SBI</span></div>
              </label>
              <label class="bank-tile"><input type="radio" name="bank" value="hdfc"/>
                <div class="bank-tile-inner"><span class="bank-icon">🏦</span><span>HDFC</span></div>
              </label>
              <label class="bank-tile"><input type="radio" name="bank" value="icici"/>
                <div class="bank-tile-inner"><span class="bank-icon">🏦</span><span>ICICI</span></div>
              </label>
              <label class="bank-tile"><input type="radio" name="bank" value="axis"/>
                <div class="bank-tile-inner"><span class="bank-icon">🏦</span><span>Axis</span></div>
              </label>
              <label class="bank-tile"><input type="radio" name="bank" value="kotak"/>
                <div class="bank-tile-inner"><span class="bank-icon">🏦</span><span>Kotak</span></div>
              </label>
              <label class="bank-tile"><input type="radio" name="bank" value="pnb"/>
                <div class="bank-tile-inner"><span class="bank-icon">🏦</span><span>PNB</span></div>
              </label>
            </div>
            <span class="error-msg" id="bankErr"></span>
          </div>

          <!-- ── WALLET PANEL ── -->
          <div id="tab-wallet" class="pay-panel">
            <p class="pay-panel-hint">Select your wallet</p>
            <div class="upi-grid">
              <label class="upi-tile">
                <input type="radio" name="wallet" value="paytm"/>
                <div class="upi-tile-inner">
                  <img src="https://img.icons8.com/color/64/paytm.png" alt="Paytm"/>
                  <span>Paytm Wallet</span>
                </div>
              </label>
              <label class="upi-tile">
                <input type="radio" name="wallet" value="amazon"/>
                <div class="upi-tile-inner">
                  <img src="https://img.icons8.com/color/64/amazon.png" alt="Amazon"/>
                  <span>Amazon Pay</span>
                </div>
              </label>
              <label class="upi-tile">
                <input type="radio" name="wallet" value="mobikwik"/>
                <div class="upi-tile-inner"><span class="upi-emoji">📱</span><span>MobiKwik</span></div>
              </label>
            </div>
            <span class="error-msg" id="walletErr"></span>
          </div>

          <!-- PAY BUTTON + SECURE BADGES -->
          <div class="pay-footer">
            <div class="secure-row">
              <span class="secure-badge"><i class="fa-solid fa-lock"></i> 256-bit SSL</span>
              <span class="secure-badge"><i class="fa-solid fa-shield-halved"></i> 100% Secure</span>
              <span class="secure-badge"><i class="fa-solid fa-rotate-left"></i> Money-back</span>
            </div>
            <!-- type="submit" submits the PHP form after JS validation -->
            <button type="submit" class="btn-pay full-width" id="payBtn"
                    onclick="return phpPaySubmit()">
              <i class="fa-solid fa-lock"></i>
              Pay <span id="payBtnAmount">₹<?= $total ?></span> Securely
              <i class="fa-solid fa-arrow-right"></i>
            </button>
          </div>

        </div><!-- /.pay-card -->
      </form>

      <!-- ═══ RIGHT: ORDER SUMMARY (PHP-rendered) ═══ -->
      <div class="pay-summary-wrap">
        <div class="order-summary glass">
          <div class="os-header">
            <h3><i class="fa-solid fa-receipt"></i> Order Summary</h3>
          </div>
          <div class="os-route-pill">
            <i class="fa-solid fa-location-dot"></i> <?= $from ?>
            <span class="os-arrow">→</span>
            <i class="fa-solid fa-flag-checkered"></i> <?= $to ?>
          </div>
          <div class="summary-row">
            <span><i class="fa-solid fa-bus"></i> Bus</span>
            <span><?= $busName ?></span>
          </div>
          <div class="summary-row">
            <span><i class="fa-regular fa-calendar"></i> Date</span>
            <span><?= $fDate ?></span>
          </div>
          <div class="summary-row">
            <span><i class="fa-regular fa-clock"></i> Departure</span>
            <span><?= $depTime ?></span>
          </div>
          <div class="summary-row">
            <span><i class="fa-solid fa-couch"></i> Seats</span>
            <span><?= $seats ?></span>
          </div>
          <div class="summary-row">
            <span><i class="fa-solid fa-users"></i> Passengers</span>
            <span><?= $pax ?></span>
          </div>
          <div class="summary-row">
            <span><i class="fa-solid fa-hashtag"></i> Booking Ref</span>
            <span style="font-weight:700;color:var(--primary);"><?= $bookingRef ?></span>
          </div>
          <div class="summary-divider"></div>
          <div class="summary-row total">
            <span>Total Amount</span>
            <span>₹<?= $total ?></span>
          </div>
        </div>

        <div class="trust-card glass">
          <h4><i class="fa-solid fa-shield-halved"></i> Safe &amp; Secure</h4>
          <ul class="trust-list">
            <li><i class="fa-solid fa-check-circle"></i> Bank-grade encryption</li>
            <li><i class="fa-solid fa-check-circle"></i> No card data stored</li>
            <li><i class="fa-solid fa-check-circle"></i> Instant e-ticket on payment</li>
            <li><i class="fa-solid fa-check-circle"></i> 24×7 customer support</li>
          </ul>
        </div>
      </div>

    </div><!-- /.payment-layout -->
  </div>
</section>

<!-- PROCESSING OVERLAY (same as payment.html) -->
<div class="processing-overlay" id="processingOverlay">
  <div class="processing-card glass">
    <div class="proc-anim">
      <div class="proc-ring"></div>
      <i class="fa-solid fa-lock proc-icon"></i>
    </div>
    <h3>Processing Payment…</h3>
    <p>Please do not close or refresh this page.</p>
    <div class="proc-steps">
      <span class="proc-step" id="pStep1"><i class="fa-solid fa-circle-notch fa-spin"></i> Verifying details</span>
      <span class="proc-step" id="pStep2"><i class="fa-solid fa-circle-notch fa-spin"></i> Authenticating</span>
      <span class="proc-step" id="pStep3"><i class="fa-solid fa-circle-notch fa-spin"></i> Confirming booking</span>
    </div>
  </div>
</div>

<footer class="footer">
  <div class="footer-bottom"><p>© 2025 BusGo. All rights reserved.</p></div>
</footer>
<div class="toast" id="toast"></div>
<script src="script.js"></script>
<script>
/**
 * phpPaySubmit()
 * Called when the Pay button is clicked.
 * 1. Runs JS validation (same rules as the JS-only version)
 * 2. If invalid → shows errors, returns false (blocks form submit)
 * 3. If valid → sets hidden pay_method input, shows overlay, returns true
 *    → form submits naturally to process_payment.php
 */
function phpPaySubmit() {
  // Set the hidden pay_method field so PHP knows which tab was active
  document.getElementById('phpPayMethod').value = activePayTab;

  // Run JS validation first
  const isValid = validatePaymentForm();
  if (!isValid) {
    showToast('Please fix the errors above.', 'error');
    return false; // Block form submission
  }

  // Show animated processing overlay
  const overlay = document.getElementById('processingOverlay');
  if (overlay) overlay.classList.add('active');

  // Animate steps
  const steps = ['pStep1','pStep2','pStep3'];
  steps.forEach(id => {
    const el = document.getElementById(id);
    if (el) el.classList.remove('active','done');
  });
  let idx = 0;
  const t = setInterval(() => {
    if (idx > 0) {
      const prev = document.getElementById(steps[idx-1]);
      if (prev) { prev.classList.replace('active','done'); prev.querySelector('i').className='fa-solid fa-circle-check'; }
    }
    if (idx < steps.length) {
      const cur = document.getElementById(steps[idx]);
      if (cur) { cur.classList.add('active'); }
      idx++;
    } else { clearInterval(t); }
  }, 900);

  // Allow form to submit after 2s delay for visual effect
  setTimeout(() => { /* form submits naturally */ }, 100);
  return true; // Allow form submission to process_payment.php
}

// Override initPayment so it does NOT set localStorage-based totals
// (PHP already echoed the correct total above)
function initPayment() {
  // Total is already rendered by PHP — no need to re-read localStorage
  // Just ensure the pay button shows the correct amount
  const phpTotal = <?= $total ?>;
  const btn = document.getElementById('payBtnAmount');
  if (btn) btn.textContent = '₹' + phpTotal;
}
</script>
</body>
</html>
