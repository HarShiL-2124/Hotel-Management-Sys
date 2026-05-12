<?php include __DIR__ . '/../includes/admin_header.php'; ?>
<?php
// Handle Delete
if (isset($_GET['delete'])) {
    if (!validateCSRF()) { setFlash('error', 'Invalid request.'); redirect('rooms.php'); }
    $id = (int) $_GET['delete'];
    $stmt = mysqli_prepare($conn, "DELETE FROM rooms WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    if (mysqli_stmt_execute($stmt)) {
        setFlash('success', 'Room deleted successfully.');
    } else {
        setFlash('error', 'Failed to delete room.');
    }
    redirect('rooms.php');
}

$rooms = mysqli_query($conn, "SELECT * FROM rooms ORDER BY created_at DESC");
?>

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:25px;">
    <h2>Manage Rooms</h2>
    <a href="room-add.php" class="btn btn-primary"><i class="fas fa-plus"></i> Add Room</a>
</div>

<?php echo getFlash(); ?>

<div class="table-container">
    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Room No.</th>
                <th>Type</th>
                <th>Price</th>
                <th>Capacity</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php $i=1; while ($r = mysqli_fetch_assoc($rooms)): ?>
            <tr>
                <td><?php echo $i++; ?></td>
                <td><?php echo e($r['room_number']); ?></td>
                <td><?php echo e($r['room_type']); ?></td>
                <td><?php echo formatPrice($r['price']); ?></td>
                <td><?php echo (int)$r['capacity']; ?></td>
                <td><span class="badge badge-<?php echo $r['status']==='available'?'success':($r['status']==='occupied'?'danger':'warning'); ?>"><?php echo ucfirst(e($r['status'])); ?></span></td>
                <td>
                    <div class="action-links">
                        <a href="room-edit.php?id=<?php echo $r['id']; ?>" class="edit"><i class="fas fa-edit"></i> Edit</a>
                        <a href="rooms.php?delete=<?php echo $r['id']; ?>&csrf_token=<?php echo generateCSRF(); ?>" class="delete"><i class="fas fa-trash"></i> Delete</a>
                    </div>
                </td>
            </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
</div>

<?php include __DIR__ . '/../includes/admin_footer.php'; ?>
