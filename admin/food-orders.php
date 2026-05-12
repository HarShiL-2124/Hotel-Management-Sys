<?php include __DIR__ . '/../includes/admin_header.php'; ?>
<?php
// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_order'])) {
    if (!validateCSRF()) { setFlash('error', 'Invalid request.'); redirect('food-orders.php'); }
    $oid = (int) $_POST['order_id'];
    $ostatus = sanitize($_POST['order_status'] ?? '');
    $pstatus = sanitize($_POST['payment_status'] ?? '');
    
    if ($ostatus) {
        $allowed_o = ['pending','preparing','delivered','cancelled'];
        if (!in_array($ostatus, $allowed_o)) $ostatus = 'pending';
        $stmt = mysqli_prepare($conn, "UPDATE food_orders SET order_status=? WHERE id=?");
        mysqli_stmt_bind_param($stmt, "si", $ostatus, $oid);
        
        if (mysqli_stmt_execute($stmt)) {
            // Notify user for specific status changes
            if ($ostatus === 'preparing' || $ostatus === 'delivered') {
                $q = mysqli_query($conn, "SELECT b.user_id FROM food_orders fo JOIN bookings b ON fo.booking_id = b.id WHERE fo.id = $oid");
                $u = mysqli_fetch_assoc($q);
                if ($u) {
                    $msg = $ostatus === 'preparing' ? 
                        "The kitchen has started preparing your order #$oid!" : 
                        "Your food order #$oid has been delivered! Enjoy your meal.";
                    $type = $ostatus === 'delivered' ? 'success' : 'info';
                    addNotification($u['user_id'], $msg, $type);
                }
            }
        }
    }
    
    if ($pstatus) {
        $allowed_p = ['pending','paid'];
        if (!in_array($pstatus, $allowed_p)) $pstatus = 'pending';
        $stmt = mysqli_prepare($conn, "UPDATE food_orders SET payment_status=? WHERE id=?");
        mysqli_stmt_bind_param($stmt, "si", $pstatus, $oid);
        mysqli_stmt_execute($stmt);
    }
    
    setFlash('success', 'Order updated successfully.');
    redirect('food-orders.php');
}

$orders = mysqli_query($conn, "SELECT fo.*, r.room_number, u.name as guest_name FROM food_orders fo JOIN rooms r ON fo.room_id=r.id JOIN bookings b ON fo.booking_id=b.id JOIN users u ON b.user_id=u.id ORDER BY fo.ordered_at DESC");
?>

<h2 style="margin-bottom:25px;">Food Orders</h2>
<?php echo getFlash(); ?>

<div class="table-container">
    <table>
        <thead>
            <tr><th>#</th><th>Guest</th><th>Room</th><th>Total</th><th>Status</th><th>Payment</th><th>Ordered</th><th>Items</th></tr>
        </thead>
        <tbody>
        <?php $i=1; while ($o = mysqli_fetch_assoc($orders)):
            // Get items
            $oid = $o['id'];
            $orderItems = mysqli_query($conn, "SELECT oi.*, fm.item_name FROM food_order_items oi JOIN food_menu fm ON oi.food_id=fm.id WHERE oi.order_id=$oid");
        ?>
            <tr>
                <td><?php echo $i++; ?></td>
                <td><?php echo e($o['guest_name']); ?></td>
                <td><?php echo e($o['room_number']); ?></td>
                <td><?php echo formatPrice($o['total_amount']); ?></td>
                <td>
                    <form method="POST" style="display:inline;">
                        <?php echo csrfField(); ?>
                        <input type="hidden" name="order_id" value="<?php echo $o['id']; ?>">
                        <input type="hidden" name="update_order" value="1">
                        <select name="order_status" onchange="this.form.submit()" style="padding:4px 8px;background:var(--card-bg);color:var(--text-primary);border:1px solid var(--card-border);border-radius:4px;font-size:0.8rem;">
                            <?php foreach(['pending','preparing','delivered','cancelled'] as $s): ?>
                                <option value="<?php echo $s; ?>" <?php echo $o['order_status']===$s?'selected':''; ?>><?php echo ucfirst($s); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                <td>
                    <form method="POST" style="display:inline;">
                        <?php echo csrfField(); ?>
                        <input type="hidden" name="order_id" value="<?php echo $o['id']; ?>">
                        <input type="hidden" name="update_order" value="1">
                        <select name="payment_status" onchange="this.form.submit()" style="padding:4px 8px;background:var(--card-bg);color:var(--text-primary);border:1px solid var(--card-border);border-radius:4px;font-size:0.8rem;">
                            <?php foreach(['pending','paid'] as $s): ?>
                                <option value="<?php echo $s; ?>" <?php echo $o['payment_status']===$s?'selected':''; ?>><?php echo ucfirst($s); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                </td>
                <td><?php echo date('M d, g:i A', strtotime($o['ordered_at'])); ?></td>
                <td>
                    <?php while ($it = mysqli_fetch_assoc($orderItems)): ?>
                        <small><?php echo e($it['item_name']); ?> x<?php echo $it['quantity']; ?></small><br>
                    <?php endwhile; ?>
                </td>
            </tr>
        <?php endwhile; ?>
        <?php if ($i === 1): ?>
            <tr><td colspan="7" style="text-align:center;color:var(--text-muted);padding:30px;">No food orders yet.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include __DIR__ . '/../includes/admin_footer.php'; ?>
