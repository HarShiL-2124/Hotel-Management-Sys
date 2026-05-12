<?php
session_start();
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

$uid = (int) $_SESSION['user_id'];
$booking_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$booking_id) {
    redirect(BASE_URL . 'user/dashboard.php');
}

// Fetch booking details
$stmt = mysqli_prepare($conn, "SELECT b.*, r.room_number, r.room_type FROM bookings b JOIN rooms r ON b.room_id = r.id WHERE b.id = ? AND b.user_id = ? AND b.payment_status = 'pending'");
mysqli_stmt_bind_param($stmt, "ii", $booking_id, $uid);
mysqli_stmt_execute($stmt);
$booking = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$booking) {
    setFlash('error', 'Invalid booking or already paid.');
    redirect(BASE_URL . 'user/dashboard.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCSRF()) { die('Invalid CSRF token.'); }

    // Mock processing - generate a fake transaction ID
    $transaction_id = 'TXN' . strtoupper(bin2hex(random_bytes(4))) . time();
    $amount = $booking['total_price'];

    // Update booking
    $upd_booking = mysqli_prepare($conn, "UPDATE bookings SET payment_status = 'paid', booking_status = 'confirmed' WHERE id = ?");
    mysqli_stmt_bind_param($upd_booking, "i", $booking_id);
    
    if (mysqli_stmt_execute($upd_booking)) {
        addNotification($uid, "Booking confirmed for Room " . $booking['room_number'] . "!", "success");
        addAdminNotification("New booking confirmed! Room " . $booking['room_number'] . " booked by Guest.", "success", "admin/bookings.php");
    }

    // Update room status
    $upd_room = mysqli_prepare($conn, "UPDATE rooms SET status = 'occupied' WHERE id = ?");
    mysqli_stmt_bind_param($upd_room, "i", $booking['room_id']);
    mysqli_stmt_execute($upd_room);

    // Insert payment
    $ins_payment = mysqli_prepare($conn, "INSERT INTO payments (booking_id, payment_method, transaction_id, amount, payment_status, paid_at) VALUES (?, 'Credit Card', ?, ?, 'completed', NOW())");
    mysqli_stmt_bind_param($ins_payment, "isd", $booking_id, $transaction_id, $amount);
    mysqli_stmt_execute($ins_payment);

    setFlash('success', 'Payment successful! Your booking is now confirmed.');
    redirect(BASE_URL . 'user/invoice.php?id=' . $booking_id);
}

$nights = (strtotime($booking['check_out']) - strtotime($booking['check_in'])) / 86400;
?>
<?php include __DIR__ . '/../includes/header.php'; ?>

<section style="padding:100px 20px 60px; min-height: 100vh; background: var(--bg-light);">
    <div class="container" style="max-width:900px;">
        <div class="section-title">
            <h2>Secure Checkout</h2>
            <p>Complete your payment to finalize the booking</p>
        </div>

        <div style="display:grid; grid-template-columns: 1.5fr 1fr; gap:30px;">
            
            <!-- Payment Form -->
            <div style="background:#fff; border:1px solid var(--card-border); border-radius:12px; padding:30px; box-shadow:var(--shadow-card); position:relative;">
                
                <!-- Loading Overlay -->
                <div id="processingOverlay" style="display:none; position:absolute; top:0; left:0; right:0; bottom:0; background:rgba(255,255,255,0.9); z-index:10; border-radius:12px; flex-direction:column; align-items:center; justify-content:center;">
                    <i class="fas fa-circle-notch fa-spin" style="font-size:3rem; color:var(--primary); margin-bottom:15px;"></i>
                    <h3 style="color:var(--text-primary);">Processing Payment...</h3>
                    <p style="color:var(--text-secondary);">Please do not close this window.</p>
                </div>

                <h3 style="margin-bottom:25px; border-bottom:1px solid #e2e8f0; padding-bottom:15px;"><i class="fas fa-credit-card"></i> Payment Details</h3>
                
                <form id="checkoutForm" method="POST">
                    <?php echo csrfField(); ?>
                    
                    <div class="form-group" style="margin-bottom:20px;">
                        <label>Cardholder Name</label>
                        <input type="text" id="card_name" class="form-control" placeholder="John Doe" required>
                    </div>
                    
                    <div class="form-group" style="margin-bottom:20px;">
                        <label>Card Number</label>
                        <div style="position:relative;">
                            <input type="text" id="card_number" class="form-control" placeholder="0000 0000 0000 0000" maxlength="19" required style="padding-left:45px;">
                            <i class="fab fa-cc-visa" style="position:absolute; left:15px; top:50%; transform:translateY(-50%); color:#1a1f36; font-size:1.5rem;"></i>
                        </div>
                    </div>
                    
                    <div style="display:flex; gap:15px; margin-bottom:25px;">
                        <div class="form-group" style="flex:1;">
                            <label>Expiry Date</label>
                            <input type="text" id="expiry" class="form-control" placeholder="MM/YY" maxlength="5" required>
                        </div>
                        <div class="form-group" style="flex:1;">
                            <label>CVV</label>
                            <input type="password" id="cvv" class="form-control" placeholder="123" maxlength="3" required>
                        </div>
                    </div>

                    <div style="background:#f8fafc; border:1px dashed #cbd5e1; border-radius:8px; padding:15px; margin-bottom:25px; text-align:center;">
                        <i class="fas fa-lock" style="color:#10b981; margin-right:5px;"></i>
                        <span style="font-size:0.9rem; color:var(--text-secondary);">Payments are secure and encrypted. (Mock Checkout)</span>
                    </div>

                    <button type="button" id="payBtn" class="btn btn-primary" style="width:100%; padding:14px; font-size:1.1rem; border-radius:8px;">
                        Pay <?php echo formatPrice($booking['total_price']); ?>
                    </button>
                </form>
            </div>

            <!-- Order Summary -->
            <div>
                <div style="background:#fff; border:1px solid var(--card-border); border-radius:12px; padding:25px; box-shadow:var(--shadow-card); position:sticky; top:100px;">
                    <h3 style="margin-bottom:20px; font-size:1.2rem;">Booking Summary</h3>
                    
                    <div style="display:flex; justify-content:space-between; margin-bottom:15px; padding-bottom:15px; border-bottom:1px dashed #e2e8f0;">
                        <span style="color:var(--text-secondary);">Room</span>
                        <strong style="color:var(--text-primary);"><?php echo e($booking['room_type']); ?> (<?php echo e($booking['room_number']); ?>)</strong>
                    </div>
                    <div style="display:flex; justify-content:space-between; margin-bottom:15px; padding-bottom:15px; border-bottom:1px dashed #e2e8f0;">
                        <span style="color:var(--text-secondary);">Check-in</span>
                        <strong style="color:var(--text-primary);"><?php echo formatDate($booking['check_in']); ?></strong>
                    </div>
                    <div style="display:flex; justify-content:space-between; margin-bottom:15px; padding-bottom:15px; border-bottom:1px dashed #e2e8f0;">
                        <span style="color:var(--text-secondary);">Check-out</span>
                        <strong style="color:var(--text-primary);"><?php echo formatDate($booking['check_out']); ?></strong>
                    </div>
                    <div style="display:flex; justify-content:space-between; margin-bottom:15px; padding-bottom:15px; border-bottom:1px dashed #e2e8f0;">
                        <span style="color:var(--text-secondary);">Duration</span>
                        <strong style="color:var(--text-primary);"><?php echo $nights; ?> Night(s)</strong>
                    </div>
                    <div style="display:flex; justify-content:space-between; margin-bottom:20px;">
                        <span style="color:var(--text-secondary);">Guests</span>
                        <strong style="color:var(--text-primary);"><?php echo $booking['guests']; ?></strong>
                    </div>
                    
                    <div style="background:var(--primary-light); border-radius:8px; padding:15px; display:flex; justify-content:space-between; align-items:center;">
                        <span style="color:var(--primary-dark); font-weight:600;">Total Amount</span>
                        <strong style="color:var(--primary); font-size:1.3rem;"><?php echo formatPrice($booking['total_price']); ?></strong>
                    </div>
                </div>
            </div>

        </div>
    </div>
</section>

<script>
// Numeric and Alphabetic restrictions
function restrictToNumeric(e) {
    e.target.value = e.target.value.replace(/[^0-9]/g, '');
}
function restrictToAlphabetic(e) {
    e.target.value = e.target.value.replace(/[^a-zA-Z\s]/g, '');
}

const nameInput = document.getElementById('card_name');
nameInput.addEventListener('input', restrictToAlphabetic);

const cardInput = document.getElementById('card_number');
cardInput.addEventListener('input', (e) => {
    let value = e.target.value.replace(/\s+/g, '').replace(/[^0-9]/gi, '');
    let formatted = value.match(/.{1,4}/g)?.join(' ') || '';
    e.target.value = formatted.substring(0, 19);
});

const expiryInput = document.getElementById('expiry');
expiryInput.addEventListener('input', (e) => {
    let value = e.target.value.replace(/[^0-9]/gi, '');
    if (value.length > 2) {
        value = value.substring(0, 2) + '/' + value.substring(2, 4);
    }
    e.target.value = value;
});

const cvvInput = document.getElementById('cvv');
cvvInput.addEventListener('input', restrictToNumeric);

document.getElementById('payBtn').addEventListener('click', function() {
    const form = document.getElementById('checkoutForm');
    
    // Simple mock validation
    const inputs = form.querySelectorAll('input[required]');
    let valid = true;
    inputs.forEach(input => {
        if (!input.value || (input.id === 'expiry' && input.value.length < 5) || (input.id === 'card_number' && input.value.length < 19)) {
            valid = false;
            input.style.borderColor = 'red';
        } else {
            input.style.borderColor = 'var(--card-border)';
        }
    });

    if (valid) {
        document.getElementById('processingOverlay').style.display = 'flex';
        // Simulate processing delay
        setTimeout(() => {
            form.submit();
        }, 2500);
    }
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
