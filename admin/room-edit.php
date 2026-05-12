<?php include __DIR__ . '/../includes/admin_header.php'; ?>
<?php
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$room = getRoomById($id);
if (!$room) { setFlash('error', 'Room not found.'); redirect('rooms.php'); }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCSRF()) { die('Invalid CSRF token.'); }

    $room_number = sanitize($_POST['room_number']);
    $room_type = sanitize($_POST['room_type']);
    $price = (float) $_POST['price'];
    $capacity = (int) $_POST['capacity'];
    $status = sanitize($_POST['status']);
    $description = sanitize($_POST['description']);
    $image = $room['image'];

    $allowed_status = ['available','occupied','reserved','cleaning','maintenance'];
    if (!in_array($status, $allowed_status)) $status = 'available';

    if ($room_number === '' || $room_type === '' || $price <= 0) {
        $error = 'Please fill all required fields.';
    } else {
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $upload = uploadImage($_FILES['image'], __DIR__ . '/../uploads/rooms/');
            if ($upload['success']) {
                // Delete old image
                if ($room['image'] && file_exists(__DIR__ . '/../uploads/rooms/' . $room['image'])) {
                    unlink(__DIR__ . '/../uploads/rooms/' . $room['image']);
                }
                $image = $upload['filename'];
            } else {
                $error = $upload['message'];
            }
        }

        if (!$error) {
            $stmt = mysqli_prepare($conn, "UPDATE rooms SET room_number=?, room_type=?, price=?, capacity=?, status=?, image=?, description=? WHERE id=?");
            mysqli_stmt_bind_param($stmt, "ssdisssi", $room_number, $room_type, $price, $capacity, $status, $image, $description, $id);
            if (mysqli_stmt_execute($stmt)) {
                setFlash('success', 'Room updated successfully.');
                redirect('rooms.php');
            } else {
                $error = 'Failed to update room.';
            }
        }
    }
}
?>

<h2 style="margin-bottom:25px;">Edit Room #<?php echo e($room['room_number']); ?></h2>

<?php if ($error): ?><div class="alert alert-error"><?php echo e($error); ?></div><?php endif; ?>

<div class="admin-card">
    <div class="admin-card-body">
        <form method="POST" enctype="multipart/form-data">
            <?php echo csrfField(); ?>
            <div class="form-row">
                <div class="form-group">
                    <label>Room Number *</label>
                    <input type="text" name="room_number" value="<?php echo e($room['room_number']); ?>" required>
                </div>
                <div class="form-group">
                    <label>Room Type *</label>
                    <select name="room_type" required>
                        <?php foreach(['Standard','Deluxe','Suite','Premium'] as $t): ?>
                            <option value="<?php echo $t; ?>" <?php echo $room['room_type']===$t?'selected':''; ?>><?php echo $t; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Price per Night (₹) *</label>
                    <input type="number" name="price" step="0.01" min="1" value="<?php echo $room['price']; ?>" required>
                </div>
                <div class="form-group">
                    <label>Capacity</label>
                    <input type="number" name="capacity" min="1" value="<?php echo $room['capacity']; ?>">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Status</label>
                    <select name="status">
                        <?php foreach(['available','occupied','reserved','cleaning','maintenance'] as $s): ?>
                            <option value="<?php echo $s; ?>" <?php echo $room['status']===$s?'selected':''; ?>><?php echo ucfirst($s); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Room Image</label>
                    <input type="file" name="image" accept="image/*">
                    <?php if ($room['image']): ?>
                        <p style="margin-top:5px;color:var(--text-muted);font-size:0.8rem;">Current: <?php echo e($room['image']); ?></p>
                    <?php endif; ?>
                </div>
            </div>
            <div class="form-group">
                <label>Description</label>
                <textarea name="description" rows="3"><?php echo e($room['description']); ?></textarea>
            </div>
            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Update Room</button>
            <a href="rooms.php" class="btn btn-secondary">Cancel</a>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../includes/admin_footer.php'; ?>
