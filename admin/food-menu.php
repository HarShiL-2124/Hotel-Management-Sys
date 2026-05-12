<?php include __DIR__ . '/../includes/admin_header.php'; ?>
<?php
// Handle Add
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_item'])) {
    if (!validateCSRF()) { setFlash('error', 'Invalid request.'); redirect('food-menu.php'); }
    $name = sanitize($_POST['item_name']);
    $category = sanitize($_POST['category']);
    $price = (float) $_POST['price'];
    $availability = sanitize($_POST['availability']);
    $image = null;

    if (!in_array($availability, ['available','unavailable'])) $availability = 'available';

    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $upload = uploadImage($_FILES['image'], __DIR__ . '/../uploads/food/');
        if ($upload['success']) $image = $upload['filename'];
    }

    $stmt = mysqli_prepare($conn, "INSERT INTO food_menu (item_name, category, price, image, availability) VALUES (?, ?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, "ssdss", $name, $category, $price, $image, $availability);
    if (mysqli_stmt_execute($stmt)) {
        setFlash('success', 'Menu item added.');
    } else {
        setFlash('error', 'Failed to add item.');
    }
    redirect('food-menu.php');
}

// Handle Delete
if (isset($_GET['delete'])) {
    if (!validateCSRF()) { setFlash('error', 'Invalid request.'); redirect('food-menu.php'); }
    $did = (int) $_GET['delete'];
    $stmt = mysqli_prepare($conn, "DELETE FROM food_menu WHERE id=?");
    mysqli_stmt_bind_param($stmt, "i", $did);
    mysqli_stmt_execute($stmt);
    setFlash('success', 'Item deleted.');
    redirect('food-menu.php');
}

$items = mysqli_query($conn, "SELECT * FROM food_menu ORDER BY created_at DESC");
?>

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:25px;">
    <h2>Food Menu</h2>
</div>
<?php echo getFlash(); ?>

<!-- Add Form -->
<div class="admin-card" style="margin-bottom:25px;">
    <div class="admin-card-header"><h3><i class="fas fa-plus"></i> Add Menu Item</h3></div>
    <div class="admin-card-body">
        <form method="POST" enctype="multipart/form-data">
            <?php echo csrfField(); ?>
            <input type="hidden" name="add_item" value="1">
            <div class="form-row">
                <div class="form-group">
                    <label>Item Name *</label>
                    <input type="text" name="item_name" required placeholder="e.g. Paneer Butter Masala">
                </div>
                <div class="form-group">
                    <label>Category</label>
                    <select name="category">
                        <option value="Starters">Starters</option>
                        <option value="Main Course">Main Course</option>
                        <option value="Desserts">Desserts</option>
                        <option value="Beverages">Beverages</option>
                        <option value="Snacks">Snacks</option>
                    </select>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Price (₹) *</label>
                    <input type="number" name="price" step="0.01" min="1" required>
                </div>
                <div class="form-group">
                    <label>Availability</label>
                    <select name="availability">
                        <option value="available">Available</option>
                        <option value="unavailable">Unavailable</option>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label>Image</label>
                <input type="file" name="image" accept="image/*">
            </div>
            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Add Item</button>
        </form>
    </div>
</div>

<!-- Menu Table -->
<div class="table-container">
    <table>
        <thead>
            <tr><th>#</th><th>Item</th><th>Category</th><th>Price</th><th>Status</th><th>Actions</th></tr>
        </thead>
        <tbody>
        <?php $i=1; while ($item = mysqli_fetch_assoc($items)): ?>
            <tr>
                <td><?php echo $i++; ?></td>
                <td><?php echo e($item['item_name']); ?></td>
                <td><?php echo e($item['category']); ?></td>
                <td><?php echo formatPrice($item['price']); ?></td>
                <td><span class="badge badge-<?php echo $item['availability']==='available'?'success':'danger'; ?>"><?php echo ucfirst(e($item['availability'])); ?></span></td>
                <td>
                    <div class="action-links">
                        <a href="food-menu.php?delete=<?php echo $item['id']; ?>&csrf_token=<?php echo generateCSRF(); ?>" class="delete"><i class="fas fa-trash"></i> Delete</a>
                    </div>
                </td>
            </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
</div>

<?php include __DIR__ . '/../includes/admin_footer.php'; ?>
