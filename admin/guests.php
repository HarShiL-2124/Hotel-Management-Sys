<?php include __DIR__ . '/../includes/admin_header.php'; ?>
<?php
$guests = mysqli_query($conn, "SELECT u.*, (SELECT COUNT(*) FROM bookings WHERE user_id=u.id) as total_bookings FROM users u WHERE u.role='customer' ORDER BY u.created_at DESC");
?>

<h2 style="margin-bottom:25px;">Registered Guests</h2>
<?php echo getFlash(); ?>

<div class="table-container">
    <table>
        <thead>
            <tr><th>#</th><th>Name</th><th>Email</th><th>Phone</th><th>Bookings</th><th>Registered</th></tr>
        </thead>
        <tbody>
        <?php $i=1; while ($g = mysqli_fetch_assoc($guests)): ?>
            <tr>
                <td><?php echo $i++; ?></td>
                <td><?php echo e($g['name']); ?></td>
                <td><?php echo e($g['email']); ?></td>
                <td><?php echo e($g['phone']); ?></td>
                <td><span class="badge badge-info"><?php echo $g['total_bookings']; ?></span></td>
                <td><?php echo formatDate($g['created_at']); ?></td>
            </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
</div>

<?php include __DIR__ . '/../includes/admin_footer.php'; ?>
