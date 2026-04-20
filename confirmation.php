<?php
/**
 * confirmation.php — PHP Booking Confirmation Page
 * Reads booking data from PHP session (set by process_passenger.php)
 * and echoes it directly into the professional ticket layout.
 * No localStorage needed — PHP provides all the data.
 */

session_start();

// Guard: must have booking data in session
if (empty($_SESSION['booking_ref'])) {
    header('Location: passenger.php');
    exit;
}

$booking    = $_SESSION['booking_data'] ?? [];
$userName   = htmlspecialchars($_SESSION['user_name']  ?? 'Traveller');
$userEmail  = htmlspecialchars($_SESSION['user_email'] ?? '');
$bookingRef = htmlspecialchars($_SESSION['booking_ref'] ?? 'BG-XXXXXX');

// ── Extract and sanitise booking fields ───────────────────────
$from      = htmlspecialchars($booking['from']           ?? '—');
$to        = htmlspecialchars($booking['to']             ?? '—');
$busName   = htmlspecialchars($booking['bus_name']       ?? '—');
$depTime   = htmlspecialchars($booking['departure_time'] ?? '—');
$arrTime   = htmlspecialchars($booking['arrival_time']   ?? '—');
$seats     = htmlspecialchars($booking['seats']          ?? '—');
$total     = (int)($booking['total']                     ?? 0);
$payMethod = htmlspecialchars($booking['payment_method'] ?? 'card');
$jDate     = $booking['journey_date'] ?? '';
$passengers = $booking['passengers'] ?? [];

// ── City code helper (first 3 letters, uppercase) ─────────────
function cityCode(string $name): string {
    return strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $name), 0, 3)) ?: '---';
}

$fromCode = cityCode($from);
$toCode   = cityCode($to);

// ── Date formatting ───────────────────────────────────────────
function fmtDate(string $d): string {
    if (!$d) return '—';
    try { return (new DateTime($d))->format('d M Y'); } catch (Exception $e) { return $d; }
}
$fDate    = fmtDate($jDate);
$genTime  = (new DateTime())->format('d M Y, h:i A');
$leadPax  = htmlspecialchars($passengers[0]['name'] ?? '—');

// ── Clear session after reading (prevents stale data on refresh) ──
// (Keep session for navbar — only unset booking data)
// unset($_SESSION['booking_data'], $_SESSION['booking_ref']); // Uncomment to clear after first view
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Booking Confirmed — BusGo</title>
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
      <li><span class="nav-user-tag"><i class="fa-solid fa-circle-user"></i> <?= $userName ?></span></li>
      <li><a href="logout.php" class="nav-btn nav-btn-danger">Logout</a></li>
      <li><button class="dark-toggle" id="darkToggle"><i class="fa-solid fa-moon"></i></button></li>
    </ul>
  </div>
</nav>

<section class="section confirm-section" style="padding-top:6rem;">
  <div class="container">

    <!-- SUCCESS ANIMATION -->
    <div class="confirm-anim">
      <div class="confirm-circle"><i class="fa-solid fa-check"></i></div>
      <h2>Booking Confirmed, <?= $userName ?>! 🎉</h2>
      <p>Your ticket has been saved to the database. Have a great journey!</p>
    </div>

    <!-- ═══════ PROFESSIONAL E-TICKET (PHP-rendered) ═══════ -->
    <div class="ticket-wrap" id="ticketPrint">
      <div class="pro-ticket">

        <!-- ① HEADER BAND -->
        <div class="pro-ticket-header">
          <div class="pro-header-logo">
            <i class="fa-solid fa-bus-simple"></i>
            <div>
              <span class="pro-brand-name">BusGo</span>
              <span class="pro-brand-sub">OFFICIAL E-TICKET · BUS BOOKING</span>
            </div>
          </div>
          <div class="pro-header-right">
            <span class="pro-ref-label">BOOKING REF.</span>
            <span class="pro-booking-id" id="confBookingId"><?= $bookingRef ?></span>
            <span class="pro-confirmed-badge">
              <i class="fa-solid fa-circle-check"></i> CONFIRMED
            </span>
          </div>
        </div>

        <!-- ② ROUTE SECTION -->
        <div class="pro-route-section">
          <div class="pro-city-block">
            <span class="pro-city-code"><?= $fromCode ?></span>
            <span class="pro-city-full"><?= $from ?></span>
            <span class="pro-city-role">ORIGIN</span>
          </div>
          <div class="pro-route-mid">
            <div class="pro-route-line">
              <span class="pro-route-dot"></span>
              <div class="pro-route-dashes"></div>
              <i class="fa-solid fa-bus pro-route-bus"></i>
              <div class="pro-route-dashes"></div>
              <span class="pro-route-dot"></span>
            </div>
            <span class="pro-journey-dur">Bus Journey</span>
          </div>
          <div class="pro-city-block pro-city-right">
            <span class="pro-city-code"><?= $toCode ?></span>
            <span class="pro-city-full"><?= $to ?></span>
            <span class="pro-city-role">DESTINATION</span>
          </div>
        </div>

        <!-- ③ DETAILS GRID + QR -->
        <div class="pro-details-wrap">
          <div class="pro-details-grid">
            <div class="pro-detail-item">
              <i class="fa-solid fa-bus"></i>
              <span class="pdi-label">BUS OPERATOR</span>
              <span class="pdi-val"><?= $busName ?></span>
            </div>
            <div class="pro-detail-item">
              <i class="fa-regular fa-calendar"></i>
              <span class="pdi-label">TRAVEL DATE</span>
              <span class="pdi-val"><?= $fDate ?></span>
            </div>
            <div class="pro-detail-item">
              <i class="fa-regular fa-clock"></i>
              <span class="pdi-label">DEPARTURE TIME</span>
              <span class="pdi-val"><?= $depTime ?></span>
            </div>
            <div class="pro-detail-item">
              <i class="fa-solid fa-couch"></i>
              <span class="pdi-label">SEAT NO(S)</span>
              <span class="pdi-val"><?= $seats ?></span>
            </div>
            <div class="pro-detail-item">
              <i class="fa-solid fa-user"></i>
              <span class="pdi-label">LEAD PASSENGER</span>
              <span class="pdi-val"><?= $leadPax ?></span>
            </div>
            <div class="pro-detail-item">
              <i class="fa-solid fa-indian-rupee-sign"></i>
              <span class="pdi-label">AMOUNT PAID</span>
              <span class="pdi-val pdi-amount">₹<?= $total ?></span>
            </div>
          </div>
          <!-- QR Code visual (CSS-generated pattern) -->
          <div class="pro-qr-wrap">
            <div class="pro-qr-box">
              <div class="pro-qr-inner"></div>
            </div>
            <span class="pro-qr-label">SCAN TO VERIFY</span>
            <span class="pro-qr-ref"><?= $bookingRef ?></span>
          </div>
        </div>

        <!-- ④ TEAR LINE -->
        <div class="pro-tear-line">
          <div class="pro-tear-notch pro-notch-left"></div>
          <div class="pro-tear-dots"></div>
          <div class="pro-tear-notch pro-notch-right"></div>
        </div>

        <!-- ⑤ BOARDING STUB -->
        <div class="pro-stub">
          <div class="pro-stub-col stub-logo-col">
            <div class="pro-stub-brand"><i class="fa-solid fa-bus-simple"></i> BusGo</div>
            <span class="pro-stub-route"><?= $from ?> → <?= $to ?></span>
            <span class="pro-stub-date"><?= $fDate ?></span>
          </div>
          <div class="pro-stub-col">
            <span class="ps-lbl">PASSENGER</span>
            <span class="ps-val"><?= $leadPax ?></span>
            <span class="ps-lbl" style="margin-top:.6rem;">SEAT(S)</span>
            <span class="ps-val"><?= $seats ?></span>
          </div>
          <div class="pro-stub-col">
            <span class="ps-lbl">DEPARTURE TIME</span>
            <span class="ps-val"><?= $depTime ?></span>
            <span class="ps-lbl" style="margin-top:.6rem;">REF NO.</span>
            <span class="ps-val ps-ref"><?= $bookingRef ?></span>
          </div>
        </div>

        <!-- ⑥ NOTES -->
        <div class="pro-notes">
          <p><i class="fa-solid fa-circle-dot"></i> Please arrive at the boarding point at least 15 minutes before departure.</p>
          <p><i class="fa-solid fa-circle-dot"></i> Carry a valid government-issued photo ID during the journey.</p>
        </div>
        <div class="pro-gen-footer">
          Generated on <?= $genTime ?> &nbsp;·&nbsp;
          Payment via <?= strtoupper($payMethod) ?> &nbsp;·&nbsp;
          This is a computer-generated ticket and does not require a physical signature.
        </div>

      </div><!-- /.pro-ticket -->
    </div><!-- /.ticket-wrap -->

    <!-- ALL PASSENGERS TABLE (PHP loop) -->
    <?php if (count($passengers) > 1): ?>
    <div class="glass" style="padding:1.5rem;margin-bottom:2rem;max-width:760px;margin-left:auto;margin-right:auto;">
      <h3 style="margin-bottom:1rem;font-size:1rem;">
        <i class="fa-solid fa-users" style="color:var(--primary)"></i> All Passengers
      </h3>
      <table class="pax-table">
        <thead>
          <tr><th>#</th><th>Name</th><th>Age</th><th>Gender</th><th>Seat</th></tr>
        </thead>
        <tbody>
          <?php
          $seatArr = array_map('trim', explode(',', $seats));
          foreach ($passengers as $i => $p):
              $seatNo = $seatArr[$i] ?? '—';
          ?>
          <tr>
            <td><?= $i + 1 ?></td>
            <td><?= htmlspecialchars($p['name']   ?? '—') ?></td>
            <td><?= htmlspecialchars($p['age']    ?? '—') ?></td>
            <td><?= htmlspecialchars($p['gender'] ?? '—') ?></td>
            <td><?= htmlspecialchars($seatNo) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>

    <!-- ACTION BUTTONS -->
    <div class="confirm-actions">
      <button class="btn-primary" onclick="window.print()">
        <i class="fa-solid fa-print"></i> Print Ticket
      </button>
      <button class="btn-outline" id="downloadBtn" onclick="downloadTicket()">
        <i class="fa-solid fa-download"></i> Download PDF
      </button>
      <a href="my-bookings.html" class="btn-outline">
        <i class="fa-solid fa-list"></i> My Bookings
      </a>
      <a href="index.html" class="btn-outline">
        <i class="fa-solid fa-home"></i> Home
      </a>
    </div>

  </div>
</section>

<footer class="footer">
  <div class="footer-bottom"><p>© 2025 BusGo. All rights reserved.</p></div>
</footer>
<div class="toast" id="toast"></div>

<!-- PDF libraries -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script src="script.js"></script>
<script>
// On this PHP confirmation page, ticket data is already in the DOM (echoed by PHP).
// We only need to animate the confirm circle — no localStorage reading needed.
function initConfirmation() {
  const circle = document.querySelector('.confirm-circle');
  if (circle) {
    circle.style.animation = 'none';
    setTimeout(() => {
      circle.style.animation = 'popIn 0.5s cubic-bezier(0.175, 0.885, 0.32, 1.275)';
    }, 10);
  }
  // downloadTicket() from script.js works because #confBookingId is already in DOM
}
</script>
</body>
</html>
