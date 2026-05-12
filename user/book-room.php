<?php
session_start();
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

$room_id = isset($_GET['room_id']) ? (int) $_GET['room_id'] : 0;
$room = getRoomById($room_id);
if (!$room || $room['status'] !== 'available') {
    setFlash('error', 'Room not available for booking.');
    redirect(BASE_URL . 'rooms.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCSRF()) { die('Invalid CSRF token.'); }

    $check_in = sanitize($_POST['check_in']);
    $check_out = sanitize($_POST['check_out']);
    $guests = (int) $_POST['guests'];
    $uid = (int) $_SESSION['user_id'];

    // Validate dates
    $ci = strtotime($check_in);
    $co = strtotime($check_out);
    $today = strtotime(date('Y-m-d'));

    if (!$ci || !$co) {
        $error = 'Invalid dates.';
    } elseif ($ci < $today) {
        $error = 'Check-in cannot be in the past.';
    } elseif ($co <= $ci) {
        $error = 'Check-out must be after check-in.';
    } elseif ($guests < 1 || $guests > $room['capacity']) {
        $error = 'Guests must be between 1 and ' . $room['capacity'] . '.';
    } else {
        // Check room availability for dates (no overlapping bookings)
        $stmt = mysqli_prepare($conn, "SELECT COUNT(*) as cnt FROM bookings WHERE room_id=? AND booking_status NOT IN ('cancelled','checked_out') AND check_in < ? AND check_out > ?");
        mysqli_stmt_bind_param($stmt, "iss", $room_id, $check_out, $check_in);
        mysqli_stmt_execute($stmt);
        $overlap = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

        if ($overlap['cnt'] > 0) {
            $error = 'Room is already booked for those dates.';
        } else {
            $nights = ($co - $ci) / 86400;
            $total = $room['price'] * $nights;

            $stmt = mysqli_prepare($conn, "INSERT INTO bookings (user_id, room_id, check_in, check_out, guests, total_price, booking_status, payment_status) VALUES (?, ?, ?, ?, ?, ?, 'pending', 'pending')");
            mysqli_stmt_bind_param($stmt, "iissid", $uid, $room_id, $check_in, $check_out, $guests, $total);

            if (mysqli_stmt_execute($stmt)) {
                $booking_id = mysqli_insert_id($conn);
                redirect(BASE_URL . 'user/checkout.php?id=' . $booking_id);
            } else {
                $error = 'Booking failed. Please try again.';
            }
        }
    }
}
?>
<?php include __DIR__ . '/../includes/header.php'; ?>

<section class="form-section">
    <div class="form-card" style="max-width:520px;">
        <h2>Book Room <?php echo e($room['room_number']); ?></h2>
        <p class="subtitle"><?php echo e($room['room_type']); ?> — <?php echo formatPrice($room['price']); ?>/night • Max <?php echo (int)$room['capacity']; ?> guests</p>

        <?php if ($error): ?><div class="alert alert-error"><?php echo e($error); ?></div><?php endif; ?>

        <form method="POST">
            <?php echo csrfField(); ?>
            <div class="form-group">
                <label>Check-in Date</label>
                <input type="date" name="check_in" min="<?php echo date('Y-m-d'); ?>" required>
            </div>
            <div class="form-group">
                <label>Check-out Date</label>
                <input type="date" name="check_out" min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>" required>
            </div>
            <div class="form-group">
                <label>Number of Guests</label>
                <input type="number" name="guests" min="1" max="<?php echo (int)$room['capacity']; ?>" value="1" required>
            </div>
            <div style="background:rgba(108,92,231,0.08);border:1px solid rgba(108,92,231,0.2);border-radius:8px;padding:15px;margin-bottom:15px;">
                <p style="color:var(--text-secondary);font-size:0.9rem;"><i class="fas fa-info-circle" style="color:var(--primary);"></i> Price will be calculated based on number of nights × <?php echo formatPrice($room['price']); ?>/night</p>
            </div>
            <button type="submit" class="btn btn-primary" style="width: 100%;"><i class="fas fa-lock"></i> Proceed to Payment</button>
        </form>
        <div class="form-footer">
            <a href="<?php echo BASE_URL; ?>rooms.php">← Back to Rooms</a>
        </div>
    </div>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
