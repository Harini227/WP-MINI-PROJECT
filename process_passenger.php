<?php
/**
 * process_passenger.php — Passenger Details Handler
 * Receives JSON passenger data, generates a booking reference,
 * saves to MySQL, stores in session, redirects to payment.php.
 */

session_start();
require_once 'db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: passenger.php');
    exit;
}

// ── Read passenger JSON sent from passenger.php ───────────────
$passengersJson = trim($_POST['passengers_json'] ?? '');
$busData        = json_decode(trim($_POST['bus_data']       ?? '{}'), true);
$seatsJson      = trim($_POST['seats']           ?? '[]');
$total          = (int)($_POST['total']          ?? 0);
$journeyDate    = trim($_POST['journey_date']    ?? '');

// ── PHP Validation ─────────────────────────────────────────────
$errors = [];

$passengers = json_decode($passengersJson, true);
if (!$passengers || !is_array($passengers) || count($passengers) === 0) {
    $errors[] = 'No passenger details received.';
}

foreach ($passengers as $idx => $p) {
    $n = $idx + 1;
    if (empty($p['name'])) {
        $errors[] = "Passenger $n: Name is required.";
    }
    if (empty($p['age']) || !is_numeric($p['age']) || $p['age'] < 1 || $p['age'] > 120) {
        $errors[] = "Passenger $n: Valid age (1-120) is required.";
    }
    if (empty($p['gender'])) {
        $errors[] = "Passenger $n: Gender is required.";
    }
}

if ($total <= 0) {
    $errors[] = 'Invalid booking amount.';
}

if (!empty($errors)) {
    $_SESSION['passenger_error'] = implode('<br>', $errors);
    header('Location: passenger.php');
    exit;
}

// ── Generate unique booking reference ─────────────────────────
function generateBookingRef(mysqli $conn): string {
    do {
        $ref = 'BG-' . strtoupper(substr(md5(uniqid(rand(), true)), 0, 6));
        $check = $conn->prepare("SELECT id FROM bookings WHERE booking_ref = ?");
        $check->bind_param("s", $ref);
        $check->execute();
        $check->store_result();
        $exists = ($check->num_rows > 0);
        $check->close();
    } while ($exists);
    return $ref;
}

$bookingRef  = generateBookingRef($conn);
$seats       = json_decode($seatsJson, true) ?: [];
$seatsString = implode(', ', $seats);
$userEmail   = $_SESSION['user_email'] ?? 'guest@busgo.com';

// ── Save booking to DB ─────────────────────────────────────────
$stmt = $conn->prepare(
    "INSERT INTO bookings
     (booking_ref, user_email, bus_name, bus_type, from_city, to_city,
      journey_date, departure_time, arrival_time, seats, total_amount, status)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'confirmed')"
);

$busName      = $busData['name']      ?? '';
$busType      = $busData['type']      ?? '';
$fromCity     = $busData['from']      ?? '';
$toCity       = $busData['to']        ?? '';
$depTime      = $busData['departure'] ?? '';
$arrTime      = $busData['arrival']   ?? '';
$jDate        = !empty($journeyDate) ? $journeyDate : date('Y-m-d');

$stmt->bind_param(
    "ssssssssssd",
    $bookingRef, $userEmail, $busName, $busType,
    $fromCity, $toCity, $jDate, $depTime, $arrTime,
    $seatsString, $total
);
$stmt->execute();
$stmt->close();

// ── Save each passenger to DB ──────────────────────────────────
$pStmt = $conn->prepare(
    "INSERT INTO passengers (booking_ref, passenger_name, age, gender, seat_number, phone, email)
     VALUES (?, ?, ?, ?, ?, ?, ?)"
);

foreach ($passengers as $i => $p) {
    $pName    = $p['name']   ?? '';
    $pAge     = (int)($p['age'] ?? 0);
    $pGender  = $p['gender'] ?? '';
    $pSeat    = $seats[$i]   ?? '';
    $pPhone   = $p['phone']  ?? '';
    $pEmail   = $p['email']  ?? '';

    $pStmt->bind_param("ssisss", $pName, $pAge, $pGender, $pSeat, $pPhone, $pEmail);
    $pStmt->execute();
}
$pStmt->close();

// ── Store key data in session for confirmation page ────────────
$_SESSION['booking_ref']  = $bookingRef;
$_SESSION['booking_data'] = [
    'booking_ref'    => $bookingRef,
    'from'           => $fromCity,
    'to'             => $toCity,
    'bus_name'       => $busName,
    'bus_type'       => $busType,
    'journey_date'   => $jDate,
    'departure_time' => $depTime,
    'arrival_time'   => $arrTime,
    'seats'          => $seatsString,
    'total'          => $total,
    'passengers'     => $passengers,
];

header('Location: payment.php');
exit;
?>
