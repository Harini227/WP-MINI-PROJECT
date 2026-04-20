<?php
/**
 * process_payment.php — Payment Simulation Handler
 * Validates payment inputs server-side, updates booking status in DB,
 * stores payment method in session, then redirects to confirmation.php.
 *
 * NO real payment gateway — this simulates success for demo/submission.
 */

session_start();
require_once 'db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: payment.php');
    exit;
}

// ── Read POST values ───────────────────────────────────────────
$payMethod = trim($_POST['pay_method'] ?? '');   // card | upi | netbank | wallet
$bookingRef = $_SESSION['booking_ref'] ?? '';

// ── PHP Validation ─────────────────────────────────────────────
$errors = [];

if (empty($bookingRef)) {
    $errors[] = 'Booking session expired. Please start again.';
}

switch ($payMethod) {
    case 'card':
        $cardNum = preg_replace('/\s/', '', $_POST['card_number'] ?? '');
        $cardName = trim($_POST['card_name'] ?? '');
        $expiry = trim($_POST['card_expiry'] ?? '');
        $cvv = trim($_POST['card_cvv'] ?? '');

        if (!preg_match('/^\d{16}$/', $cardNum))
            $errors[] = 'Card number must be exactly 16 digits.';
        if (!preg_match('/^[A-Za-z\s]{2,}$/', $cardName))
            $errors[] = 'Cardholder name is invalid.';
        if (!preg_match('/^(0[1-9]|1[0-2])\/\d{2}$/', $expiry)) {
            $errors[] = 'Expiry must be in MM/YY format.';
        } else {
            // Check if card is expired
            [$em, $ey] = explode('/', $expiry);
            $expDate = mktime(0, 0, 0, (int) $em + 1, 0, (int) ('20' . $ey));
            if ($expDate < time())
                $errors[] = 'Card has expired.';
        }
        if (!preg_match('/^\d{3}$/', $cvv))
            $errors[] = 'CVV must be exactly 3 digits.';
        break;

    case 'upi':
        $upiApp = trim($_POST['upi_app'] ?? '');
        $upiId = trim($_POST['upi_id'] ?? '');
        if (empty($upiApp) && empty($upiId))
            $errors[] = 'Select a UPI app or enter your UPI ID.';
        if (!empty($upiId) && !preg_match('/^[\w.\-_+]+@[a-zA-Z0-9]+$/', $upiId))
            $errors[] = 'Invalid UPI ID format (e.g. name@okaxis).';
        break;

    case 'netbank':
        $bank = trim($_POST['bank'] ?? '');
        if (empty($bank))
            $errors[] = 'Please select a bank.';
        break;

    case 'wallet':
        $wallet = trim($_POST['wallet'] ?? '');
        if (empty($wallet))
            $errors[] = 'Please select a wallet.';
        break;

    default:
        $errors[] = 'Please select a payment method.';
}

if (!empty($errors)) {
    $_SESSION['payment_error'] = implode('<br>', $errors);
    header('Location: payment.php');
    exit;
}

// ── Update booking status in DB ────────────────────────────────
if (!empty($bookingRef)) {
    $stmt = $conn->prepare(
        "UPDATE bookings SET payment_method = ?, status = 'confirmed' WHERE booking_ref = ?"
    );
    $stmt->bind_param("ss", $payMethod, $bookingRef);
    $stmt->execute();
    $stmt->close();
}

// ── Save payment method to session ────────────────────────────
if (isset($_SESSION['booking_data'])) {
    $_SESSION['booking_data']['payment_method'] = $payMethod;
}

// ── Simulate processing (no real gateway) ─────────────────────
// In a real project, you'd call a payment gateway API here.

header('Location: confirmation.php');
exit;
?>