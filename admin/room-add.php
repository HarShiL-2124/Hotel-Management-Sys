<?php include __DIR__ . '/../includes/admin_header.php'; ?>
<?php
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCSRF()) { die('Invalid CSRF token.'); }

    $room_number = sanitize($_POST['room_number']);
    $room_type = sanitize($_POST['room_type']);
    $price = (float) $_POST['price'];
    $capacity = (int) $_POST['capacity'];
    $status = sanitize($_POST['status']);
    $description = sanitize($_POST['description']);
    $image = null;

    $allowed_status = ['available','occupied','reserved','cleaning','maintenance'];
    if (!in_array($status, $allowed_status)) $status = 'available';

    if ($room_number === '' || $room_type === '' || $price <= 0) {
        $error = 'Please fill all required fields.';
    } else {
        // Handle image upload
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $upload = uploadImage($_FILES['image'], __DIR__ . '/../uploads/rooms/');
            if ($upload['success']) {
                $image = $upload['filename'];
            } else {
                $error = $upload['message'];
            }
        }

        if (!$error) {
            $stmt = mysqli_prepare($conn, "INSERT INTO rooms (room_number, room_type, price, capacity, status, image, description) VALUES (?, ?, ?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "ssdisss", $room_number, $room_type, $price, $capacity, $status, $image, $description);
            if (mysqli_stmt_execute($stmt)) {
                setFlash('success', 'Room added successfully.');
                redirect('rooms.php');
            } else {
                $error = 'Room number may already exist.';
            }
        }
    }
}
?>

<h2 style="margin-bottom:25px;">Add New Room</h2>

<?php if ($error): ?><div class="alert alert-error"><?php echo e($error); ?></div><?php endif; ?>

<div class="admin-card">
    <div class="admin-card-body">
        <form method="POST" enctype="multipart/form-data">
            <?php echo csrfField(); ?>
            <div class="form-row">
                <div class="form-group">
                    <label>Room Number *</label>
                    <input type="text" name="room_number" required placeholder="e.g. 101">
                </div>
                <div class="form-group">
                    <label>Room Type *</label>
                    <select name="room_type" required>
                        <option value="">Select Type</option>
                        <option value="Standard">Standard</option>
                        <option value="Deluxe">Deluxe</option>
                        <option value="Suite">Suite</option>
                        <option value="Premium">Premium</option>
                    </select>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Price per Night (₹) *</label>
                    <input type="number" name="price" step="0.01" min="1" required placeholder="e.g. 3500">
                </div>
                <div class="form-group">
                    <label>Capacity (Guests)</label>
                    <input type="number" name="capacity" min="1" value="1">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Status</label>
                    <select name="status">
                        <option value="available">Available</option>
                        <option value="occupied">Occupied</option>
                        <option value="reserved">Reserved</option>
                        <option value="cleaning">Cleaning</option>
                        <option value="maintenance">Maintenance</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Room Image</label>
                    <input type="file" name="image" accept="image/*">
                </div>
            </div>
            <div class="form-group">
                <label>Description</label>
                <textarea name="description" rows="3" placeholder="Room description..."></textarea>
            </div>
            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Add Room</button>
            <a href="rooms.php" class="btn btn-secondary">Cancel</a>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../includes/admin_footer.php'; ?>
