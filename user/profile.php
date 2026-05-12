<?php
session_start();
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin();

$uid = (int)$_SESSION['user_id'];
$user = getUserById($uid);
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCSRF()) {
        $error = 'Invalid request. Please try again.';
    } else {
        $name  = sanitize($_POST['name'] ?? '');
        $email = sanitize($_POST['email'] ?? '');
        $phone = sanitize($_POST['phone'] ?? '');

        // Validation
        if (empty($name) || empty($email)) {
            $error = 'Name and Email are required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } elseif (strlen($name) > 100) {
            $error = 'Name must be 100 characters or less.';
        } elseif ($phone && !preg_match('/^[0-9+\-\s()]{7,20}$/', $phone)) {
            $error = 'Please enter a valid phone number.';
        } else {
            // Check if email is already taken by another user
            $stmt = mysqli_prepare($conn, "SELECT id FROM users WHERE email = ? AND id != ?");
            mysqli_stmt_bind_param($stmt, "si", $email, $uid);
            mysqli_stmt_execute($stmt);
            $dup = mysqli_stmt_get_result($stmt);

            if (mysqli_num_rows($dup) > 0) {
                $error = 'That email is already used by another account.';
            } else {
                // Update user
                $stmt = mysqli_prepare($conn, "UPDATE users SET name = ?, email = ?, phone = ? WHERE id = ?");
                mysqli_stmt_bind_param($stmt, "sssi", $name, $email, $phone, $uid);

                if (mysqli_stmt_execute($stmt)) {
                    // Update session variables
                    $_SESSION['user_name']  = $name;
                    $_SESSION['user_email'] = $email;
                    $success = 'Profile updated successfully!';
                    // Refresh user data
                    $user = getUserById($uid);
                } else {
                    $error = 'Failed to update profile. Please try again.';
                }
            }
        }
    }
}
?>
<?php include __DIR__ . '/../includes/header.php'; ?>

<section class="profile-section">
    <div class="container">
        <div class="profile-layout">
            <!-- Sidebar -->
            <div class="profile-sidebar">
                <div class="profile-avatar">
                    <div class="avatar-circle">
                        <i class="fas fa-user"></i>
                    </div>
                    <h3><?php echo e($user['name']); ?></h3>
                    <p><?php echo e($user['email']); ?></p>
                    <span class="badge badge-success"><?php echo ucfirst(e($user['role'])); ?></span>
                </div>
                <div class="profile-nav">
                    <a href="<?php echo BASE_URL; ?>user/profile.php" class="profile-nav-item active">
                        <i class="fas fa-user-edit"></i> Edit Profile
                    </a>
                    <a href="<?php echo BASE_URL; ?>user/dashboard.php" class="profile-nav-item">
                        <i class="fas fa-th-large"></i> Dashboard
                    </a>
                    <a href="<?php echo BASE_URL; ?>user/change-password.php" class="profile-nav-item">
                        <i class="fas fa-lock"></i> Change Password
                    </a>
                    <a href="<?php echo BASE_URL; ?>rooms.php" class="profile-nav-item">
                        <i class="fas fa-bed"></i> Browse Rooms
                    </a>
                    <a href="<?php echo BASE_URL; ?>user/logout.php" class="profile-nav-item logout">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </div>
            </div>

            <!-- Main Content -->
            <div class="profile-main">
                <div class="profile-card">
                    <div class="profile-card-header">
                        <h2><i class="fas fa-user-edit"></i> Edit Profile</h2>
                        <p>Update your personal information</p>
                    </div>

                    <?php if ($error): ?>
                        <div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> <?php echo $error; ?></div>
                    <?php endif; ?>

                    <?php if ($success): ?>
                        <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?php echo $success; ?></div>
                    <?php endif; ?>

                    <form method="POST" action="" id="profileForm">
                        <?php echo csrfField(); ?>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="name"><i class="fas fa-user"></i> Full Name</label>
                                <input type="text" id="name" name="name" 
                                       value="<?php echo e($user['name']); ?>" 
                                       placeholder="Enter your full name" 
                                       maxlength="100" required>
                            </div>
                            <div class="form-group">
                                <label for="phone"><i class="fas fa-phone"></i> Phone Number</label>
                                <input type="tel" id="phone" name="phone" 
                                       value="<?php echo e($user['phone'] ?? ''); ?>" 
                                       placeholder="Enter your phone number">
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="email"><i class="fas fa-envelope"></i> Email Address</label>
                            <input type="email" id="email" name="email" 
                                   value="<?php echo e($user['email']); ?>" 
                                   placeholder="Enter your email address" required>
                        </div>

                        <div class="form-group">
                            <label><i class="fas fa-calendar-alt"></i> Member Since</label>
                            <input type="text" value="<?php echo formatDate($user['created_at']); ?>" disabled 
                                   style="background:var(--bg-subtle);cursor:not-allowed;color:var(--text-muted);">
                        </div>

                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary" id="saveBtn">
                                <i class="fas fa-save"></i> Save Changes
                            </button>
                            <a href="<?php echo BASE_URL; ?>user/dashboard.php" class="btn btn-secondary">
                                <i class="fas fa-arrow-left"></i> Back to Dashboard
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

<style>
/* Profile Page Styles */
.profile-section {
    padding: 100px 20px 60px;
    min-height: 100vh;
    background: linear-gradient(135deg, #f0fdf4 0%, #f8fafc 50%, #ecfdf5 100%);
}

.profile-layout {
    display: grid;
    grid-template-columns: 300px 1fr;
    gap: 30px;
    max-width: 1000px;
    margin: 0 auto;
}

/* Sidebar */
.profile-sidebar {
    display: flex;
    flex-direction: column;
    gap: 20px;
}

.profile-avatar {
    background: var(--card-bg);
    border: 1px solid var(--card-border);
    border-radius: var(--radius);
    padding: 35px 25px;
    text-align: center;
    box-shadow: var(--shadow-card);
}

.avatar-circle {
    width: 90px;
    height: 90px;
    border-radius: 50%;
    background: var(--gradient-primary);
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 18px;
    font-size: 2.2rem;
    color: #fff;
    box-shadow: 0 6px 20px rgba(34, 197, 94, 0.3);
}

.profile-avatar h3 {
    font-size: 1.15rem;
    font-weight: 700;
    color: var(--text-primary);
    margin-bottom: 4px;
}

.profile-avatar p {
    font-size: 0.85rem;
    color: var(--text-secondary);
    margin-bottom: 12px;
}

.profile-nav {
    background: var(--card-bg);
    border: 1px solid var(--card-border);
    border-radius: var(--radius);
    overflow: hidden;
    box-shadow: var(--shadow-card);
}

.profile-nav-item {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 14px 20px;
    font-size: 0.9rem;
    font-weight: 500;
    color: var(--text-secondary);
    border-bottom: 1px solid var(--card-border);
    transition: var(--transition);
}

.profile-nav-item:last-child {
    border-bottom: none;
}

.profile-nav-item:hover {
    background: var(--primary-light);
    color: var(--primary-dark);
    padding-left: 25px;
}

.profile-nav-item.active {
    background: var(--primary-light);
    color: var(--primary-dark);
    font-weight: 600;
    border-left: 3px solid var(--primary);
}

.profile-nav-item.logout:hover {
    background: #fef2f2;
    color: var(--danger);
}

.profile-nav-item i {
    width: 18px;
    text-align: center;
}

/* Main Card */
.profile-card {
    background: var(--card-bg);
    border: 1px solid var(--card-border);
    border-radius: var(--radius);
    box-shadow: var(--shadow-card);
    overflow: hidden;
}

.profile-card-header {
    padding: 30px 35px;
    border-bottom: 1px solid var(--card-border);
    background: linear-gradient(135deg, #f0fdf4, #ffffff);
}

.profile-card-header h2 {
    font-size: 1.4rem;
    font-weight: 700;
    color: var(--text-primary);
    margin-bottom: 4px;
}

.profile-card-header h2 i {
    color: var(--primary);
    margin-right: 6px;
}

.profile-card-header p {
    font-size: 0.9rem;
    color: var(--text-secondary);
}

.profile-card form {
    padding: 35px;
}

.profile-card .alert {
    margin: 25px 35px 0;
}

.profile-card .alert i {
    margin-right: 6px;
}

.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
}

.profile-card .form-group {
    margin-bottom: 24px;
}

.profile-card .form-group label {
    display: block;
    font-size: 0.85rem;
    font-weight: 600;
    color: var(--text-secondary);
    margin-bottom: 8px;
}

.profile-card .form-group label i {
    color: var(--primary);
    margin-right: 6px;
    width: 16px;
    text-align: center;
}

.profile-card .form-group input {
    width: 100%;
    padding: 12px 16px;
    background: #fff;
    border: 1.5px solid var(--card-border);
    border-radius: var(--radius-sm);
    color: var(--text-primary);
    font-family: inherit;
    font-size: 0.95rem;
    transition: var(--transition);
    outline: none;
}

.profile-card .form-group input:focus {
    border-color: var(--primary);
    box-shadow: 0 0 0 3px rgba(34, 197, 94, 0.12);
}

.form-actions {
    display: flex;
    gap: 15px;
    margin-top: 10px;
    padding-top: 25px;
    border-top: 1px solid var(--card-border);
}

.form-actions .btn {
    width: auto;
}

/* Responsive */
@media (max-width: 768px) {
    .profile-layout {
        grid-template-columns: 1fr;
    }

    .form-row {
        grid-template-columns: 1fr;
    }

    .form-actions {
        flex-direction: column;
    }

    .form-actions .btn {
        width: 100%;
        justify-content: center;
    }
}
</style>

<?php include __DIR__ . '/../includes/footer.php'; ?>
