<?php include __DIR__ . '/../includes/admin_header.php'; ?>
<?php
// Handle Add
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_staff'])) {
    if (!validateCSRF()) { setFlash('error', 'Invalid request.'); redirect('staff.php'); }
    $name = sanitize($_POST['name']);
    $role = sanitize($_POST['role']);
    $phone = sanitize($_POST['phone']);
    $email = sanitize($_POST['email']);
    $salary = (float) $_POST['salary'];
    $joining = sanitize($_POST['joining_date']);

    $stmt = mysqli_prepare($conn, "INSERT INTO staff (name, role, phone, email, salary, joining_date) VALUES (?, ?, ?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, "ssssds", $name, $role, $phone, $email, $salary, $joining);
    if (mysqli_stmt_execute($stmt)) {
        setFlash('success', 'Staff member added.');
    } else {
        setFlash('error', 'Failed to add staff.');
    }
    redirect('staff.php');
}

// Handle Delete
if (isset($_GET['delete'])) {
    if (!validateCSRF()) { setFlash('error', 'Invalid request.'); redirect('staff.php'); }
    $did = (int) $_GET['delete'];
    $stmt = mysqli_prepare($conn, "DELETE FROM staff WHERE id=?");
    mysqli_stmt_bind_param($stmt, "i", $did);
    mysqli_stmt_execute($stmt);
    setFlash('success', 'Staff removed.');
    redirect('staff.php');
}

$staffList = mysqli_query($conn, "SELECT * FROM staff ORDER BY created_at DESC");
?>

<h2 style="margin-bottom:25px;">Staff Management</h2>
<?php echo getFlash(); ?>

<!-- Add Staff Form -->
<div class="admin-card" style="margin-bottom:25px;">
    <div class="admin-card-header"><h3><i class="fas fa-user-plus"></i> Add Staff Member</h3></div>
    <div class="admin-card-body">
        <form method="POST">
            <?php echo csrfField(); ?>
            <input type="hidden" name="add_staff" value="1">
            <div class="form-row">
                <div class="form-group">
                    <label>Full Name *</label>
                    <input type="text" name="name" required placeholder="Staff name">
                </div>
                <div class="form-group">
                    <label>Role</label>
                    <select name="role">
                        <option value="Receptionist">Receptionist</option>
                        <option value="Housekeeping">Housekeeping</option>
                        <option value="Chef">Chef</option>
                        <option value="Manager">Manager</option>
                        <option value="Security">Security</option>
                        <option value="Waiter">Waiter</option>
                    </select>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Phone</label>
                    <input type="text" name="phone" placeholder="Phone number">
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" placeholder="Email address">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Salary (₹)</label>
                    <input type="number" name="salary" step="0.01" min="0" placeholder="Monthly salary">
                </div>
                <div class="form-group">
                    <label>Joining Date</label>
                    <input type="date" name="joining_date">
                </div>
            </div>
            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Add Staff</button>
        </form>
    </div>
</div>

<!-- Staff Table -->
<div class="table-container">
    <table>
        <thead>
            <tr><th>#</th><th>Name</th><th>Role</th><th>Phone</th><th>Email</th><th>Salary</th><th>Joined</th><th>Actions</th></tr>
        </thead>
        <tbody>
        <?php $i=1; while ($s = mysqli_fetch_assoc($staffList)): ?>
            <tr>
                <td><?php echo $i++; ?></td>
                <td><?php echo e($s['name']); ?></td>
                <td><span class="badge badge-info"><?php echo e($s['role']); ?></span></td>
                <td><?php echo e($s['phone']); ?></td>
                <td><?php echo e($s['email']); ?></td>
                <td><?php echo formatPrice($s['salary']); ?></td>
                <td><?php echo $s['joining_date'] ? formatDate($s['joining_date']) : '-'; ?></td>
                <td>
                    <div class="action-links">
                        <a href="staff.php?delete=<?php echo $s['id']; ?>&csrf_token=<?php echo generateCSRF(); ?>" class="delete"><i class="fas fa-trash"></i> Remove</a>
                    </div>
                </td>
            </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
</div>

<?php include __DIR__ . '/../includes/admin_footer.php'; ?>
