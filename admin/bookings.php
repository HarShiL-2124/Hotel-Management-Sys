<?php include __DIR__ . '/../includes/admin_header.php'; ?>
<?php
// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    if (!validateCSRF()) { setFlash('error', 'Invalid request.'); redirect('bookings.php'); }
    $bid = (int) $_POST['booking_id'];
    $bstatus = sanitize($_POST['booking_status']);
    $pstatus = sanitize($_POST['payment_status']);

    $allowed_b = ['pending','confirmed','checked_in','checked_out','cancelled'];
    $allowed_p = ['pending','paid','failed'];
    if (!in_array($bstatus, $allowed_b)) $bstatus = 'pending';
    if (!in_array($pstatus, $allowed_p)) $pstatus = 'pending';

    // Prevent checkout if there are unpaid food bills
    if ($bstatus === 'checked_out') {
        $unpaidStmt = mysqli_prepare($conn, "SELECT SUM(total_amount) as unpaid FROM food_orders WHERE booking_id=? AND payment_status='pending' AND order_status != 'cancelled'");
        mysqli_stmt_bind_param($unpaidStmt, "i", $bid);
        mysqli_stmt_execute($unpaidStmt);
        $unpaidResult = mysqli_fetch_assoc(mysqli_stmt_get_result($unpaidStmt));
        if ($unpaidResult['unpaid'] > 0) {
            setFlash('error', 'Cannot check out! Guest has unpaid food bills totaling ' . formatPrice($unpaidResult['unpaid']) . '. Please settle the food bill first.');
            redirect('bookings.php');
        }
    }

    $stmt = mysqli_prepare($conn, "UPDATE bookings SET booking_status=?, payment_status=? WHERE id=?");
    mysqli_stmt_bind_param($stmt, "ssi", $bstatus, $pstatus, $bid);
    if (mysqli_stmt_execute($stmt)) {
        // Update room status based on booking
        $booking = mysqli_fetch_assoc(mysqli_query($conn, "SELECT b.room_id, b.user_id, r.room_number FROM bookings b JOIN rooms r ON b.room_id=r.id WHERE b.id=$bid"));
        if ($bstatus === 'checked_in') {
            $stmt2 = mysqli_prepare($conn, "UPDATE rooms SET status='occupied' WHERE id=?");
            mysqli_stmt_bind_param($stmt2, "i", $booking['room_id']);
            mysqli_stmt_execute($stmt2);

            // Notify guest about check-in and food ordering
            $roomNum = $booking['room_number'];
            addNotification(
                $booking['user_id'],
                "Welcome! You've checked in to Room $roomNum. 🎉 Enjoy in-room dining — browse our menu and order delicious food right to your room!",
                'success',
                'food-menu.php'
            );
        } elseif ($bstatus === 'checked_out') {
            $stmt2 = mysqli_prepare($conn, "UPDATE rooms SET status='available' WHERE id=?");
            mysqli_stmt_bind_param($stmt2, "i", $booking['room_id']);
            mysqli_stmt_execute($stmt2);
            addNotification($booking['user_id'], "You've checked out of Room " . $booking['room_number'] . ". Thank you for staying with us! We'd love your feedback.", 'info', 'user/add-review.php?room_id=' . $booking['room_id']);
        } elseif ($bstatus === 'cancelled') {
            $stmt2 = mysqli_prepare($conn, "UPDATE rooms SET status='available' WHERE id=?");
            mysqli_stmt_bind_param($stmt2, "i", $booking['room_id']);
            mysqli_stmt_execute($stmt2);
            addNotification($booking['user_id'], "Your booking for Room " . $booking['room_number'] . " has been cancelled.", 'danger');
        }
        setFlash('success', 'Booking updated.');
    }
    redirect('bookings.php');
}

// Handle delete
if (isset($_GET['delete'])) {
    if (!validateCSRF()) { setFlash('error', 'Invalid request.'); redirect('bookings.php'); }
    $did = (int) $_GET['delete'];

    // Fetch the room_id before deleting so we can update its status
    $stmtFetch = mysqli_prepare($conn, "SELECT room_id FROM bookings WHERE id=?");
    mysqli_stmt_bind_param($stmtFetch, "i", $did);
    mysqli_stmt_execute($stmtFetch);
    $delBooking = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtFetch));

    $stmt = mysqli_prepare($conn, "DELETE FROM bookings WHERE id=?");
    mysqli_stmt_bind_param($stmt, "i", $did);
    mysqli_stmt_execute($stmt);

    // Reset room to 'available' if no other active bookings exist for it
    if ($delBooking && $delBooking['room_id']) {
        $rid = (int) $delBooking['room_id'];
        $stmtCheck = mysqli_prepare($conn, "SELECT COUNT(*) as cnt FROM bookings WHERE room_id=? AND booking_status NOT IN ('cancelled','checked_out')");
        mysqli_stmt_bind_param($stmtCheck, "i", $rid);
        mysqli_stmt_execute($stmtCheck);
        $active = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtCheck));
        if ($active['cnt'] == 0) {
            $stmtRoom = mysqli_prepare($conn, "UPDATE rooms SET status='available' WHERE id=?");
            mysqli_stmt_bind_param($stmtRoom, "i", $rid);
            mysqli_stmt_execute($stmtRoom);
        }
    }

    setFlash('success', 'Booking deleted.');
    redirect('bookings.php');
}

$bookings = mysqli_query($conn, "SELECT b.*, u.name as guest_name, u.email as guest_email, r.room_number, r.room_type FROM bookings b JOIN users u ON b.user_id=u.id JOIN rooms r ON b.room_id=r.id ORDER BY b.created_at DESC");
?>

<h2 style="margin-bottom:25px;">Manage Bookings</h2>
<?php echo getFlash(); ?>

<div class="table-container">
    <table>
        <thead>
            <tr><th>#</th><th>Guest</th><th>Room</th><th>Check In</th><th>Check Out</th><th>Guests</th><th>Total</th><th>Booking</th><th>Payment</th><th>Actions</th></tr>
        </thead>
        <tbody>
        <?php $i=1; while ($b = mysqli_fetch_assoc($bookings)): ?>
            <tr>
                <td><?php echo $i++; ?></td>
                <td><?php echo e($b['guest_name']); ?><br><small style="color:var(--text-muted)"><?php echo e($b['guest_email']); ?></small></td>
                <td><?php echo e($b['room_number']); ?> (<?php echo e($b['room_type']); ?>)</td>
                <td><?php echo formatDate($b['check_in']); ?></td>
                <td><?php echo formatDate($b['check_out']); ?></td>
                <td><?php echo (int)$b['guests']; ?></td>
                <td><?php echo formatPrice($b['total_price']); ?></td>
                <td>
                    <form method="POST" style="display:inline;">
                        <?php echo csrfField(); ?>
                        <input type="hidden" name="booking_id" value="<?php echo $b['id']; ?>">
                        <input type="hidden" name="update_status" value="1">
                        <select name="booking_status" onchange="this.form.submit()" style="padding:4px 8px;background:var(--card-bg);color:var(--text-primary);border:1px solid var(--card-border);border-radius:4px;font-size:0.8rem;">
                            <?php foreach(['pending','confirmed','checked_in','checked_out','cancelled'] as $s): ?>
                                <option value="<?php echo $s; ?>" <?php echo $b['booking_status']===$s?'selected':''; ?>><?php echo ucfirst(str_replace('_',' ',$s)); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <input type="hidden" name="payment_status" value="<?php echo $b['payment_status']; ?>">
                    </form>
                </td>
                <td>
                    <form method="POST" style="display:inline;">
                        <?php echo csrfField(); ?>
                        <input type="hidden" name="booking_id" value="<?php echo $b['id']; ?>">
                        <input type="hidden" name="update_status" value="1">
                        <input type="hidden" name="booking_status" value="<?php echo $b['booking_status']; ?>">
                        <select name="payment_status" onchange="this.form.submit()" style="padding:4px 8px;background:var(--card-bg);color:var(--text-primary);border:1px solid var(--card-border);border-radius:4px;font-size:0.8rem;">
                            <?php foreach(['pending','paid','failed'] as $s): ?>
                                <option value="<?php echo $s; ?>" <?php echo $b['payment_status']===$s?'selected':''; ?>><?php echo ucfirst($s); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                </td>
                <td>
                    <div class="action-links">
                        <a href="bookings.php?delete=<?php echo $b['id']; ?>&csrf_token=<?php echo generateCSRF(); ?>" class="delete"><i class="fas fa-trash"></i></a>
                    </div>
                </td>
            </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
</div>

<?php include __DIR__ . '/../includes/admin_footer.php'; ?>
