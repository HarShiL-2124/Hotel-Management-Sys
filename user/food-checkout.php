<?php
session_start();
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

$uid = (int) $_SESSION['user_id'];
$booking_id = isset($_GET['booking_id']) ? (int)$_GET['booking_id'] : 0;

if (!$booking_id) {
    redirect(BASE_URL . 'user/food-order.php');
}

// Fetch all unpaid food orders for this booking
$stmt = mysqli_prepare($conn, "SELECT * FROM food_orders WHERE booking_id = ? AND payment_status = 'pending' AND order_status != 'cancelled'");
mysqli_stmt_bind_param($stmt, "i", $booking_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$unpaid_orders = [];
$total_amount = 0;
while ($row = mysqli_fetch_assoc($result)) {
    $unpaid_orders[] = $row['id'];
    $total_amount += $row['total_amount'];
}

if ($total_amount <= 0) {
    setFlash('success', 'All food orders are already paid.');
    redirect(BASE_URL . 'user/food-order.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCSRF()) { die('Invalid CSRF token.'); }

    // Mock processing
    $transaction_id = 'FOOD' . strtoupper(bin2hex(random_bytes(4))) . time();

    // Update all pending food orders to paid
    $ids = implode(',', $unpaid_orders);
    $upd = mysqli_query($conn, "UPDATE food_orders SET payment_status = 'paid' WHERE id IN ($ids)");

    if ($upd) {
        setFlash('success', 'Food bill paid successfully! Transaction ID: ' . $transaction_id);
        redirect(BASE_URL . 'user/food-order.php');
    } else {
        $error = "Payment failed. Please try again.";
    }
}
?>
<?php include __DIR__ . '/../includes/header.php'; ?>

<section style="padding:100px 20px 60px; min-height: 100vh; background: var(--bg-light);">
    <div class="container" style="max-width:600px;">
        <div class="section-title">
            <h2>Food Bill Checkout</h2>
            <p>Settle your room service charges securely</p>
        </div>

        <div style="background:#fff; border:1px solid var(--card-border); border-radius:12px; padding:30px; box-shadow:var(--shadow-card); position:relative;">
            
            <div id="processingOverlay" style="display:none; position:absolute; top:0; left:0; right:0; bottom:0; background:rgba(255,255,255,0.9); z-index:10; border-radius:12px; flex-direction:column; align-items:center; justify-content:center;">
                <i class="fas fa-circle-notch fa-spin" style="font-size:3rem; color:var(--primary); margin-bottom:15px;"></i>
                <h3 style="color:var(--text-primary);">Processing Payment...</h3>
            </div>

            <div style="background:var(--primary-light); padding:20px; border-radius:8px; margin-bottom:25px; display:flex; justify-content:space-between; align-items:center;">
                <span style="font-weight:600; color:var(--primary-dark);">Total Food Bill</span>
                <strong style="font-size:1.5rem; color:var(--primary);"><?php echo formatPrice($total_amount); ?></strong>
            </div>

            <form id="checkoutForm" method="POST">
                <?php echo csrfField(); ?>
                
                <div class="form-group" style="margin-bottom:20px;">
                    <label>Cardholder Name</label>
                    <input type="text" id="card_name" class="form-control" placeholder="John Doe" required>
                </div>

                <div class="form-group" style="margin-bottom:20px;">
                    <label>Card Number</label>
                    <input type="text" id="card_number" class="form-control" placeholder="0000 0000 0000 0000" maxlength="19" required>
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

                <button type="button" id="payBtn" class="btn btn-primary" style="width:100%; padding:14px; font-size:1.1rem; border-radius:8px;">
                    Complete Payment
                </button>
                <div style="text-align:center; margin-top:15px;">
                    <a href="food-order.php" style="color:var(--text-secondary); text-decoration:none; font-size:0.9rem;">← Cancel and go back</a>
                </div>
            </form>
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
        setTimeout(() => {
            form.submit();
        }, 2000);
    }
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
