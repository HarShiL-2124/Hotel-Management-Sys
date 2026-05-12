<?php include __DIR__ . '/../includes/admin_header.php'; ?>
<?php
$payments = mysqli_query($conn, "SELECT p.*, b.id as booking_id, u.name as guest_name, r.room_number FROM payments p JOIN bookings b ON p.booking_id=b.id JOIN users u ON b.user_id=u.id JOIN rooms r ON b.room_id=r.id ORDER BY p.id DESC");
?>

<h2 style="margin-bottom:25px;">Payment Records</h2>
<?php echo getFlash(); ?>

<div class="table-container">
    <table>
        <thead>
            <tr><th>#</th><th>Guest</th><th>Room</th><th>Method</th><th>Transaction ID</th><th>Amount</th><th>Status</th><th>Paid At</th></tr>
        </thead>
        <tbody>
        <?php $i=1; while ($p = mysqli_fetch_assoc($payments)): ?>
            <tr>
                <td><?php echo $i++; ?></td>
                <td><?php echo e($p['guest_name']); ?></td>
                <td><?php echo e($p['room_number']); ?></td>
                <td><?php echo e($p['payment_method']); ?></td>
                <td><code style="font-size:0.8rem;"><?php echo e($p['transaction_id']); ?></code></td>
                <td><?php echo formatPrice($p['amount']); ?></td>
                <td><span class="badge badge-<?php echo $p['payment_status']==='completed'?'success':($p['payment_status']==='failed'?'danger':'warning'); ?>"><?php echo ucfirst(e($p['payment_status'])); ?></span></td>
                <td><?php echo $p['paid_at'] ? formatDate($p['paid_at']) : '-'; ?></td>
            </tr>
        <?php endwhile; ?>
        <?php if ($i === 1): ?>
            <tr><td colspan="8" style="text-align:center;color:var(--text-muted);padding:30px;">No payments recorded yet.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include __DIR__ . '/../includes/admin_footer.php'; ?>
