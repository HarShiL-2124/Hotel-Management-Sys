<?php
session_start();
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

if (!isLoggedIn()) { redirect(BASE_URL . 'user/login.php'); }

$uid = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_booking_id'])) {
    if (!validateCSRF()) { die('Invalid CSRF token.'); }
    $cancelId = (int)$_POST['cancel_booking_id'];
    
    $stmt = mysqli_prepare($conn, "SELECT booking_status, room_id FROM bookings WHERE id=? AND user_id=?");
    mysqli_stmt_bind_param($stmt, "ii", $cancelId, $uid);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    
    if ($bkg = mysqli_fetch_assoc($res)) {
        if (in_array($bkg['booking_status'], ['pending', 'confirmed'])) {
            $upd = mysqli_prepare($conn, "UPDATE bookings SET booking_status='cancelled' WHERE id=?");
            mysqli_stmt_bind_param($upd, "i", $cancelId);
            mysqli_stmt_execute($upd);
            
            $updRoom = mysqli_prepare($conn, "UPDATE rooms SET status='available' WHERE id=?");
            mysqli_stmt_bind_param($updRoom, "i", $bkg['room_id']);
            mysqli_stmt_execute($updRoom);
            
            // Get room number for notification
            $roomNumQuery = mysqli_query($conn, "SELECT room_number FROM rooms WHERE id = " . $bkg['room_id']);
            $roomNum = mysqli_fetch_assoc($roomNumQuery)['room_number'];
            addAdminNotification("Booking cancelled by Guest for Room " . $roomNum . ".", "danger", "admin/bookings.php");

            setFlash('Room booking cancelled successfully.', 'success');
        } else {
            setFlash('This booking cannot be cancelled.', 'error');
        }
    }
    redirect(BASE_URL . 'user/dashboard.php');
}

$bookings = mysqli_query($conn, "SELECT b.*, r.room_number, r.room_type FROM bookings b JOIN rooms r ON b.room_id = r.id WHERE b.user_id = $uid ORDER BY b.created_at DESC");
?>
<?php include __DIR__ . '/../includes/header.php'; ?>

<section style="padding: 100px 20px 60px;">
    <div class="container">
        <div class="section-title">
            <h2>My Dashboard</h2>
            <p>Welcome back, <?php echo $_SESSION['user_name']; ?>!</p>
        </div>

        <?php echo getFlash(); ?>

        <?php
        // Check if user has any active checked-in booking
        $checkedInStmt = mysqli_prepare($conn, "SELECT b.id, r.room_number FROM bookings b JOIN rooms r ON b.room_id = r.id WHERE b.user_id = ? AND b.booking_status = 'checked_in'");
        mysqli_stmt_bind_param($checkedInStmt, "i", $uid);
        mysqli_stmt_execute($checkedInStmt);
        $checkedInResult = mysqli_stmt_get_result($checkedInStmt);
        if (mysqli_num_rows($checkedInResult) > 0):
            $checkedInBooking = mysqli_fetch_assoc($checkedInResult);
        ?>
        <div style="background: linear-gradient(135deg, #22c55e 0%, #16a34a 100%); border-radius: 16px; padding: 28px 30px; margin-bottom: 25px; display: flex; align-items: center; justify-content: space-between; gap: 20px; box-shadow: 0 4px 20px rgba(34, 197, 94, 0.3); position: relative; overflow: hidden;">
            <div style="position: absolute; top: -30px; right: -30px; width: 120px; height: 120px; background: rgba(255,255,255,0.1); border-radius: 50%;"></div>
            <div style="position: absolute; bottom: -20px; right: 80px; width: 80px; height: 80px; background: rgba(255,255,255,0.08); border-radius: 50%;"></div>
            <div style="display: flex; align-items: center; gap: 18px; z-index: 1;">
                <div style="width: 56px; height: 56px; background: rgba(255,255,255,0.2); border-radius: 14px; display: flex; align-items: center; justify-content: center; animation: pulse-food 2s ease-in-out infinite;">
                    <i class="fas fa-utensils" style="font-size: 1.6rem; color: #fff;"></i>
                </div>
                <div>
                    <h3 style="color: #fff; margin: 0 0 4px; font-size: 1.15rem;">🍽️ Room Service Available!</h3>
                    <p style="color: rgba(255,255,255,0.9); margin: 0; font-size: 0.9rem;">You're checked in to Room <?php echo e($checkedInBooking['room_number']); ?>. Order delicious food right to your room!</p>
                </div>
            </div>
            <a href="<?php echo BASE_URL; ?>user/food-order.php" style="background: #fff; color: #16a34a; padding: 12px 28px; border-radius: 10px; font-weight: 700; text-decoration: none; font-size: 0.95rem; white-space: nowrap; box-shadow: 0 2px 10px rgba(0,0,0,0.1); transition: transform 0.2s, box-shadow 0.2s; z-index: 1;" onmouseover="this.style.transform='translateY(-2px)'; this.style.boxShadow='0 4px 15px rgba(0,0,0,0.15)'" onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 2px 10px rgba(0,0,0,0.1)'">
                <i class="fas fa-hamburger"></i> Order Food Now
            </a>
        </div>
        <style>
            @keyframes pulse-food {
                0%, 100% { transform: scale(1); }
                50% { transform: scale(1.08); }
            }
        </style>
        <?php endif; ?>

        <div class="admin-card" style="background:var(--card-bg);border:1px solid var(--card-border);border-radius:var(--radius);margin-bottom:25px;">
            <div style="display:flex;justify-content:space-between;align-items:center;padding:20px 25px;border-bottom:1px solid var(--card-border);">
                <h3>My Bookings</h3>
                <div>
                    <a href="<?php echo BASE_URL; ?>user/food-order.php" class="btn btn-sm" style="background:var(--primary-light); color:var(--primary); margin-right:10px;"><i class="fas fa-hamburger"></i> Food Orders</a>
                    <a href="<?php echo BASE_URL; ?>rooms.php" class="btn btn-primary btn-sm"><i class="fas fa-plus"></i> Book Room</a>
                </div>
            </div>
            <div style="padding:25px;">
                <?php if (mysqli_num_rows($bookings) > 0): ?>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Room</th>
                                <th>Type</th>
                                <th>Check In</th>
                                <th>Check Out</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th>Payment</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php while ($b = mysqli_fetch_assoc($bookings)): ?>
                            <tr>
                                <td><?php echo $b['room_number']; ?></td>
                                <td><?php echo $b['room_type']; ?></td>
                                <td><?php echo formatDate($b['check_in']); ?></td>
                                <td><?php echo formatDate($b['check_out']); ?></td>
                                <td><?php echo formatPrice($b['total_price']); ?></td>
                                <td><span class="badge badge-<?php
                                    echo $b['booking_status'] === 'confirmed' ? 'success' :
                                        ($b['booking_status'] === 'cancelled' ? 'danger' : 'warning');
                                ?>"><?php echo ucfirst($b['booking_status']); ?></span></td>
                                <td><span class="badge badge-<?php
                                    echo $b['payment_status'] === 'paid' ? 'success' :
                                        ($b['payment_status'] === 'failed' ? 'danger' : 'warning');
                                ?>"><?php echo ucfirst($b['payment_status']); ?></span></td>
                                <td>
                                    <?php if (in_array($b['booking_status'], ['pending', 'confirmed'])): ?>
                                    <form method="POST" onsubmit="return confirm('Are you sure you want to cancel this room booking?');" style="margin:0; display:inline-block;">
                                        <?php echo csrfField(); ?>
                                        <input type="hidden" name="cancel_booking_id" value="<?php echo $b['id']; ?>">
                                        <button type="submit" class="btn btn-sm" style="background:#fef2f2; color:#dc2626; border:1px solid #fca5a5; padding: 3px 8px; font-size:0.8rem;"><i class="fas fa-times"></i> Cancel</button>
                                    </form>
                                    <?php elseif ($b['booking_status'] === 'checked_out'): ?>
                                        <a href="add-review.php?room_id=<?php echo $b['room_id']; ?>" class="btn btn-sm" style="background:var(--primary-light); color:var(--primary); border:1px solid var(--primary); padding: 3px 8px; font-size:0.8rem; text-decoration:none;"><i class="fas fa-star"></i> Review</a>
                                    <?php else: ?>
                                        <span style="color:var(--text-muted); font-size:0.8rem;">-</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                    <p style="color:var(--text-secondary);text-align:center;padding:30px;">No bookings yet. <a href="<?php echo BASE_URL; ?>rooms.php" style="color:var(--primary);">Browse rooms</a></p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
