<?php
session_start();
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

$uid = (int) $_SESSION['user_id'];

// Get user's active booking (must be checked_in to order food)
$stmt_ab = mysqli_prepare($conn, "SELECT b.*, r.room_number FROM bookings b JOIN rooms r ON b.room_id=r.id WHERE b.user_id=? AND b.booking_status = 'checked_in' ORDER BY b.created_at DESC LIMIT 1");
mysqli_stmt_bind_param($stmt_ab, "i", $uid);
mysqli_stmt_execute($stmt_ab);
$activeBooking = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_ab));

$pendingBooking = null;
if (!$activeBooking) {
    $stmt_pb = mysqli_prepare($conn, "SELECT b.* FROM bookings b WHERE b.user_id=? AND b.booking_status IN ('pending', 'confirmed') ORDER BY b.created_at DESC LIMIT 1");
    mysqli_stmt_bind_param($stmt_pb, "i", $uid);
    mysqli_stmt_execute($stmt_pb);
    $pendingBooking = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_pb));
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $activeBooking && !isset($_POST['cancel_order_id'])) {
    if (!validateCSRF()) { die('Invalid CSRF token.'); }

    $items = isset($_POST['items']) ? $_POST['items'] : [];
    $quantities = isset($_POST['quantities']) ? $_POST['quantities'] : [];

    if (empty($items)) {
        $error = 'Please select at least one item.';
    } else {
        $totalAmount = 0;
        $orderItems = [];

        foreach ($items as $idx => $foodId) {
            $foodId = (int) $foodId;
            $qty = isset($quantities[$idx]) ? (int) $quantities[$idx] : 1;
            if ($qty < 1) $qty = 1;
            if ($qty > 10) $qty = 10;

            // Get food price securely
            $stmt = mysqli_prepare($conn, "SELECT price FROM food_menu WHERE id=? AND availability='available'");
            mysqli_stmt_bind_param($stmt, "i", $foodId);
            mysqli_stmt_execute($stmt);
            $food = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

            if ($food) {
                $sub = $food['price'] * $qty;
                $totalAmount += $sub;
                $orderItems[] = ['food_id' => $foodId, 'quantity' => $qty, 'subtotal' => $sub];
            }
        }

        if (empty($orderItems)) {
            $error = 'No valid items selected.';
        } else {
            $bid = (int) $activeBooking['id'];
            $rid = (int) $activeBooking['room_id'];

            $stmt = mysqli_prepare($conn, "INSERT INTO food_orders (booking_id, room_id, total_amount) VALUES (?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "iid", $bid, $rid, $totalAmount);
            mysqli_stmt_execute($stmt);
            $orderId = mysqli_insert_id($conn);

            foreach ($orderItems as $oi) {
                $stmt = mysqli_prepare($conn, "INSERT INTO food_order_items (order_id, food_id, quantity, subtotal) VALUES (?, ?, ?, ?)");
                mysqli_stmt_bind_param($stmt, "iiid", $orderId, $oi['food_id'], $oi['quantity'], $oi['subtotal']);
                mysqli_stmt_execute($stmt);
            }

            addAdminNotification("New food order #" . $orderId . " placed for Room " . $activeBooking['room_number'] . ".", "success", "admin/food-orders.php");

            $success = 'Order placed successfully! Total: ' . formatPrice($totalAmount) . '. It will be delivered to Room ' . e($activeBooking['room_number']) . ' shortly.';
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_order_id']) && $activeBooking) {
    if (!validateCSRF()) { die('Invalid CSRF token.'); }
    $cancelId = (int)$_POST['cancel_order_id'];
    
    $stmt = mysqli_prepare($conn, "SELECT order_status FROM food_orders WHERE id=? AND booking_id=?");
    $bid = (int)$activeBooking['id'];
    mysqli_stmt_bind_param($stmt, "ii", $cancelId, $bid);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    if ($ord = mysqli_fetch_assoc($res)) {
        if ($ord['order_status'] === 'pending') {
            $upd = mysqli_prepare($conn, "UPDATE food_orders SET order_status='cancelled' WHERE id=?");
            mysqli_stmt_bind_param($upd, "i", $cancelId);
            mysqli_stmt_execute($upd);
            
            addAdminNotification("Food order #" . $cancelId . " was cancelled by Guest.", "danger", "admin/food-orders.php");
            
            $success = 'Order #'.str_pad($cancelId, 5, '0', STR_PAD_LEFT).' has been successfully cancelled.';
        } else {
            $error = 'Order cannot be cancelled as it is currently ' . $ord['order_status'] . '.';
        }
    }
}

// Fetch all food orders for the active booking
$orders = [];
$unpaidBill = 0;
if ($activeBooking) {
    $bid = (int)$activeBooking['id'];
    $stmt = mysqli_prepare($conn, "SELECT * FROM food_orders WHERE booking_id=? ORDER BY ordered_at DESC");
    mysqli_stmt_bind_param($stmt, "i", $bid);
    mysqli_stmt_execute($stmt);
    $ordersResult = mysqli_stmt_get_result($stmt);
    
    while ($row = mysqli_fetch_assoc($ordersResult)) {
        // Fetch items for each order
        $orderId = $row['id'];
        $itemsStmt = mysqli_prepare($conn, "SELECT fi.quantity, fi.subtotal, fm.item_name FROM food_order_items fi JOIN food_menu fm ON fi.food_id = fm.id WHERE fi.order_id=?");
        mysqli_stmt_bind_param($itemsStmt, "i", $orderId);
        mysqli_stmt_execute($itemsStmt);
        $itemsResult = mysqli_stmt_get_result($itemsStmt);
        
        $itemList = [];
        while ($itemRow = mysqli_fetch_assoc($itemsResult)) {
            $itemList[] = $itemRow;
        }
        $row['items'] = $itemList;
        $orders[] = $row;
        
        if ($row['order_status'] !== 'cancelled' && $row['payment_status'] === 'pending') {
            $unpaidBill += $row['total_amount'];
        }
    }
}
?>
<?php include __DIR__ . '/../includes/header.php'; ?>

<section class="order-status-section" style="padding:100px 20px 60px; min-height: 100vh; background: var(--bg-light);">
    <div class="container" style="max-width:800px;">
        
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom: 30px;">
            <div class="section-title" style="margin-bottom:0; text-align:left;">
                <h2 style="font-size:2rem;">Room Service Orders</h2>
                <p>Track your food orders and bill</p>
            </div>
            <a href="<?php echo BASE_URL; ?>food-menu.php" class="btn btn-primary" style="display: flex; align-items: center; gap: 8px;">
                <i class="fas fa-utensils"></i> Order More Food
            </a>
        </div>

        <?php if ($success): ?>
            <div class="alert alert-success" style="padding: 20px; font-size: 1.1rem; border-radius: 8px; box-shadow: 0 4px 15px rgba(34,197,94,0.15);">
                <i class="fas fa-check-circle" style="font-size: 1.5rem; vertical-align: middle; margin-right: 10px;"></i>
                <?php echo e($success); ?>
            </div>
        <?php endif; ?>
        <?php if ($error): ?><div class="alert alert-error"><?php echo e($error); ?></div><?php endif; ?>

        <?php if (!$activeBooking && $pendingBooking): ?>
            <div style="text-align:center;padding:50px;background:#fff;border:1px solid var(--card-border);border-radius:12px;box-shadow:var(--shadow-card);">
                <div style="width:80px;height:80px;background:rgba(245,158,11,0.1);color:#f59e0b;border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 20px;font-size:2.5rem;">
                    <i class="fas fa-hourglass-half"></i>
                </div>
                <h3 style="margin-bottom: 10px;">Check-In Required</h3>
                <p style="color:var(--text-secondary); margin-bottom: 20px;">You have a booked room, but you must be checked-in to order food to your room. Please check in at the reception.</p>
                <a href="<?php echo BASE_URL; ?>user/dashboard.php" class="btn btn-primary">View Dashboard</a>
            </div>
        <?php elseif (!$activeBooking): ?>
            <div style="text-align:center;padding:50px;background:#fff;border:1px solid var(--card-border);border-radius:12px;box-shadow:var(--shadow-card);">
                <div style="width:80px;height:80px;background:rgba(220,38,38,0.1);color:#dc2626;border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 20px;font-size:2.5rem;">
                    <i class="fas fa-bed"></i>
                </div>
                <h3 style="margin-bottom: 10px;">No Active Booking</h3>
                <p style="color:var(--text-secondary); margin-bottom: 20px;">You need an active room booking to view or place food orders.</p>
                <a href="<?php echo BASE_URL; ?>rooms.php" class="btn btn-primary">Book a Room</a>
            </div>
        <?php else: ?>
            
            <div style="background:#fff; border-radius:12px; padding:25px; margin-bottom:30px; border:1px solid var(--card-border); box-shadow:var(--shadow-card); display:flex; justify-content:space-between; align-items:center; flex-wrap: wrap; gap: 15px;">
                <div>
                    <h3 style="margin-bottom:5px; font-size:1.1rem; color:var(--text-secondary);">Delivering to</h3>
                    <p style="font-size:1.5rem; font-weight:700; color:var(--primary); margin:0;"><i class="fas fa-door-open"></i> Room <?php echo e($activeBooking['room_number']); ?></p>
                </div>
                <div style="text-align:right; display: flex; align-items: center; gap: 20px;">
                    <div style="text-align:right;">
                        <h3 style="margin-bottom:5px; font-size:1.1rem; color:var(--text-secondary);">Unpaid Food Bill</h3>
                        <p style="font-size:1.5rem; font-weight:700; color:<?php echo $unpaidBill > 0 ? '#dc2626' : 'var(--primary)'; ?>; margin:0;"><?php echo formatPrice($unpaidBill); ?></p>
                    </div>
                    <?php if($unpaidBill > 0): ?>
                        <a href="food-checkout.php?booking_id=<?php echo $activeBooking['id']; ?>" class="btn btn-primary" style="padding: 10px 20px;">
                            <i class="fas fa-credit-card"></i> Pay Online
                        </a>
                    <?php else: ?>
                        <div style="background:rgba(16,185,129,0.1); color:#10b981; padding:10px 15px; border-radius:8px; font-weight:600; font-size:0.9rem;">
                            <i class="fas fa-check-circle"></i> All Paid
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <?php if (empty($orders)): ?>
                <div style="text-align:center;padding:50px;background:#fff;border:1px solid var(--card-border);border-radius:12px;box-shadow:var(--shadow-card);">
                    <div style="width:80px;height:80px;background:var(--primary-light);color:var(--primary);border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 20px;font-size:2.5rem;">
                        <i class="fas fa-hamburger"></i>
                    </div>
                    <h3 style="margin-bottom: 10px;">No Food Orders Yet</h3>
                    <p style="color:var(--text-secondary); margin-bottom: 20px;">Craving something? Check out our delicious dining menu.</p>
                    <a href="<?php echo BASE_URL; ?>food-menu.php" class="btn btn-primary">View Menu</a>
                </div>
            <?php else: ?>
                <div style="display: flex; flex-direction: column; gap: 20px;">
                    <?php foreach ($orders as $order): ?>
                        <div style="background:#fff; border:1px solid var(--card-border); border-radius:12px; overflow:hidden; box-shadow:var(--shadow-card);">
                            <div style="padding:15px 20px; background:#f8fafc; border-bottom:1px solid var(--card-border); display:flex; justify-content:space-between; align-items:center;">
                                <div>
                                    <span style="color:var(--text-secondary); font-size:0.9rem;">Order #<?php echo $order['id']; ?></span>
                                    <span style="margin:0 10px; color:#e2e8f0;">|</span>
                                    <span style="color:var(--text-secondary); font-size:0.9rem;"><?php echo date('M d, g:i A', strtotime($order['ordered_at'])); ?></span>
                                </div>
                                <div style="display:flex; gap:10px;">
                                    <span class="badge badge-<?php 
                                        echo $order['payment_status'] === 'paid' ? 'success' : 'warning'; 
                                    ?>" style="font-size: 0.75rem;">
                                        <i class="fas <?php echo $order['payment_status'] === 'paid' ? 'fa-check' : 'fa-clock'; ?>"></i>
                                        <?php echo ucfirst($order['payment_status']); ?>
                                    </span>
                                    <span class="badge badge-<?php 
                                        echo $order['order_status'] === 'delivered' ? 'success' : 
                                            ($order['order_status'] === 'cancelled' ? 'danger' : 'preparing'); 
                                    ?>" style="font-size: 0.75rem;">
                                        <?php echo ucfirst($order['order_status']); ?>
                                    </span>
                                </div>
                            </div>
                            <div style="padding:20px;">
                                <table style="width:100%; border-collapse:collapse;">
                                    <?php foreach ($order['items'] as $item): ?>
                                    <tr>
                                        <td style="padding:12px 0; border-bottom:1px dashed #e2e8f0; color:var(--text-primary);">
                                            <span style="display:inline-block; width:30px; font-weight:700; color:var(--primary);"><?php echo $item['quantity']; ?>x</span> 
                                            <?php echo e($item['item_name']); ?>
                                        </td>
                                        <td style="padding:12px 0; border-bottom:1px dashed #e2e8f0; text-align:right; font-weight:600;">
                                            <?php echo formatPrice($item['subtotal']); ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </table>
                                <div style="margin-top:20px; display:flex; justify-content:space-between; align-items:center;">
                                    <?php if ($order['order_status'] === 'pending'): ?>
                                    <form method="POST" onsubmit="return confirm('Are you sure you want to cancel this order?');" style="margin:0;">
                                        <?php echo csrfField(); ?>
                                        <input type="hidden" name="cancel_order_id" value="<?php echo $order['id']; ?>">
                                        <button type="submit" class="btn btn-sm" style="background:#fef2f2; color:#dc2626; border:1px solid #fca5a5; padding: 5px 12px;"><i class="fas fa-times"></i> Cancel Order</button>
                                    </form>
                                    <?php else: ?>
                                    <div></div>
                                    <?php endif; ?>
                                    <div style="font-size:1.15rem; text-align:right;">
                                        <span style="color:var(--text-secondary); margin-right:10px;">Order Total:</span>
                                        <strong style="color:var(--primary);"><?php echo formatPrice($order['total_amount']); ?></strong>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

        <?php endif; ?>
    </div>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
