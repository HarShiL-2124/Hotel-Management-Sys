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

// Fetch booking and payment details
$stmt = mysqli_prepare($conn, "SELECT b.*, r.room_number, r.room_type, p.transaction_id, p.paid_at FROM bookings b JOIN rooms r ON b.room_id = r.id LEFT JOIN payments p ON b.id = p.booking_id WHERE b.id = ? AND b.user_id = ?");
mysqli_stmt_bind_param($stmt, "ii", $booking_id, $uid);
mysqli_stmt_execute($stmt);
$booking = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$booking) {
    setFlash('error', 'Invalid invoice.');
    redirect(BASE_URL . 'user/dashboard.php');
}

$nights = (strtotime($booking['check_out']) - strtotime($booking['check_in'])) / 86400;
?>
<?php include __DIR__ . '/../includes/header.php'; ?>

<section style="padding:100px 20px 60px; min-height: 100vh; background: var(--bg-light);">
    <div class="container" style="max-width:700px;">
        
        <?php echo getFlash(); ?>

        <div id="invoiceCard" style="background:#fff; border:1px solid var(--card-border); border-radius:12px; padding:40px; box-shadow:var(--shadow-card); position:relative; overflow:hidden;">
            
            <!-- Success Header -->
            <div style="text-align:center; margin-bottom:40px;">
                <div style="width:80px; height:80px; background:rgba(16,185,129,0.1); color:#10b981; border-radius:50%; display:flex; align-items:center; justify-content:center; margin:0 auto 15px; font-size:2.5rem;">
                    <i class="fas fa-check"></i>
                </div>
                <h2 style="color:var(--text-primary); margin-bottom:5px;">Payment Successful!</h2>
                <p style="color:var(--text-secondary);">Your booking has been confirmed.</p>
            </div>

            <!-- Invoice Header -->
            <div style="display:flex; justify-content:space-between; border-bottom:2px solid #f1f5f9; padding-bottom:20px; margin-bottom:30px;">
                <div>
                    <h3 style="color:var(--primary); margin-bottom:5px;"><i class="fas fa-hotel"></i> StaySync</h3>
                    <p style="color:var(--text-muted); font-size:0.9rem; margin:0;">123 Hospitality Ave<br>Tech City, 54321</p>
                </div>
                <div style="text-align:right;">
                    <h3 style="color:var(--text-primary); margin-bottom:5px;">RECEIPT</h3>
                    <p style="color:var(--text-muted); font-size:0.9rem; margin:0;">Date: <?php echo date('d M Y, g:i A'); ?><br>Booking ID: #<?php echo str_pad($booking['id'], 5, '0', STR_PAD_LEFT); ?></p>
                </div>
            </div>

            <!-- Transaction Details -->
            <?php if ($booking['transaction_id']): ?>
            <div style="background:#f8fafc; border-radius:8px; padding:20px; margin-bottom:30px; display:flex; justify-content:space-between;">
                <div>
                    <p style="color:var(--text-muted); font-size:0.85rem; margin-bottom:5px; text-transform:uppercase; letter-spacing:1px;">Transaction ID</p>
                    <strong style="color:var(--text-primary);"><?php echo $booking['transaction_id']; ?></strong>
                </div>
                <div>
                    <p style="color:var(--text-muted); font-size:0.85rem; margin-bottom:5px; text-transform:uppercase; letter-spacing:1px;">Payment Method</p>
                    <strong style="color:var(--text-primary);">Credit Card</strong>
                </div>
                <div style="text-align:right;">
                    <p style="color:var(--text-muted); font-size:0.85rem; margin-bottom:5px; text-transform:uppercase; letter-spacing:1px;">Status</p>
                    <span class="badge badge-success">Paid</span>
                </div>
            </div>
            <?php endif; ?>

            <!-- Booking Details Table -->
            <table style="width:100%; border-collapse:collapse; margin-bottom:30px;">
                <thead>
                    <tr style="border-bottom:1px solid #e2e8f0; color:var(--text-muted); font-size:0.9rem;">
                        <th style="text-align:left; padding-bottom:10px;">Description</th>
                        <th style="text-align:center; padding-bottom:10px;">Duration</th>
                        <th style="text-align:right; padding-bottom:10px;">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td style="padding:15px 0; border-bottom:1px dashed #e2e8f0;">
                            <strong style="color:var(--text-primary); display:block; margin-bottom:5px;"><?php echo e($booking['room_type']); ?> (Room <?php echo e($booking['room_number']); ?>)</strong>
                            <span style="color:var(--text-secondary); font-size:0.85rem;"><?php echo formatDate($booking['check_in']); ?> to <?php echo formatDate($booking['check_out']); ?></span><br>
                            <span style="color:var(--text-secondary); font-size:0.85rem;"><?php echo $booking['guests']; ?> Guest(s)</span>
                        </td>
                        <td style="padding:15px 0; border-bottom:1px dashed #e2e8f0; text-align:center; color:var(--text-primary);">
                            <?php echo $nights; ?> Night(s)
                        </td>
                        <td style="padding:15px 0; border-bottom:1px dashed #e2e8f0; text-align:right; font-weight:600; color:var(--text-primary);">
                            <?php echo formatPrice($booking['total_price']); ?>
                        </td>
                    </tr>
                </tbody>
            </table>

            <!-- Total -->
            <div style="display:flex; justify-content:space-between; align-items:center; background:var(--primary-light); padding:20px; border-radius:8px;">
                <strong style="color:var(--primary-dark); font-size:1.1rem;">Total Amount Paid</strong>
                <strong style="color:var(--primary); font-size:1.5rem;"><?php echo formatPrice($booking['total_price']); ?></strong>
            </div>

        </div>

        <div style="margin-top:30px; display:flex; justify-content:center; gap:15px;">
            <button onclick="window.print()" class="btn btn-secondary"><i class="fas fa-print"></i> Print Receipt</button>
            <a href="<?php echo BASE_URL; ?>user/dashboard.php" class="btn btn-primary"><i class="fas fa-home"></i> Go to Dashboard</a>
        </div>

    </div>
</section>

<style>
@media print {
    body * { visibility: hidden; }
    #invoiceCard, #invoiceCard * { visibility: visible; }
    #invoiceCard { position: absolute; left: 0; top: 0; width: 100%; box-shadow: none; border: none; }
}
</style>

<?php include __DIR__ . '/../includes/footer.php'; ?>
