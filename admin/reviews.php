<?php include __DIR__ . '/../includes/admin_header.php'; ?>
<?php
// Handle delete
if (isset($_GET['delete'])) {
    if (!validateCSRF()) { setFlash('error', 'Invalid request.'); redirect('reviews.php'); }
    $did = (int) $_GET['delete'];
    $stmt = mysqli_prepare($conn, "DELETE FROM reviews WHERE id=?");
    mysqli_stmt_bind_param($stmt, "i", $did);
    mysqli_stmt_execute($stmt);
    setFlash('success', 'Review deleted.');
    redirect('reviews.php');
}

$reviews = mysqli_query($conn, "SELECT rv.*, u.name as guest_name, r.room_number, r.room_type FROM reviews rv JOIN users u ON rv.user_id=u.id JOIN rooms r ON rv.room_id=r.id ORDER BY rv.created_at DESC");
?>

<h2 style="margin-bottom:25px;">Guest Reviews</h2>
<?php echo getFlash(); ?>

<div class="table-container">
    <table>
        <thead>
            <tr><th>#</th><th>Guest</th><th>Room</th><th>Rating</th><th>Comment</th><th>Date</th><th>Actions</th></tr>
        </thead>
        <tbody>
        <?php $i=1; while ($rv = mysqli_fetch_assoc($reviews)): ?>
            <tr>
                <td><?php echo $i++; ?></td>
                <td><?php echo e($rv['guest_name']); ?></td>
                <td><?php echo e($rv['room_number']); ?> (<?php echo e($rv['room_type']); ?>)</td>
                <td>
                    <?php for ($s=1; $s<=5; $s++): ?>
                        <i class="fas fa-star" style="color:<?php echo $s<=$rv['rating']?'#F39C12':'#333'; ?>;font-size:0.85rem;"></i>
                    <?php endfor; ?>
                </td>
                <td style="max-width:300px;"><?php echo e($rv['comment']); ?></td>
                <td><?php echo formatDate($rv['created_at']); ?></td>
                <td>
                    <div class="action-links">
                        <a href="reviews.php?delete=<?php echo $rv['id']; ?>&csrf_token=<?php echo generateCSRF(); ?>" class="delete"><i class="fas fa-trash"></i></a>
                    </div>
                </td>
            </tr>
        <?php endwhile; ?>
        <?php if ($i === 1): ?>
            <tr><td colspan="7" style="text-align:center;color:var(--text-muted);padding:30px;">No reviews yet.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include __DIR__ . '/../includes/admin_footer.php'; ?>
