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
        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
            $error = 'All fields are required.';
        } elseif (!password_verify($current_password, $user['password'])) {
            $error = 'Current password is incorrect.';
        } elseif (strlen($new_password) < 6) {
            $error = 'New password must be at least 6 characters.';
        } elseif ($new_password !== $confirm_password) {
            $error = 'New passwords do not match.';
        } else {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = mysqli_prepare($conn, "UPDATE users SET password = ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "si", $hashed_password, $uid);
            
            if (mysqli_stmt_execute($stmt)) {
                $success = 'Password changed successfully!';
            } else {
                $error = 'Failed to change password. Please try again.';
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
                        <i class="fas fa-lock"></i>
                    </div>
                    <h3><?php echo e($user['name']); ?></h3>
                    <p><?php echo e($user['email']); ?></p>
                    <span class="badge badge-success"><?php echo ucfirst(e($user['role'])); ?></span>
                </div>
                <div class="profile-nav">
                    <a href="<?php echo BASE_URL; ?>user/profile.php" class="profile-nav-item">
                        <i class="fas fa-user-edit"></i> Edit Profile
                    </a>
                    <a href="<?php echo BASE_URL; ?>user/dashboard.php" class="profile-nav-item">
                        <i class="fas fa-th-large"></i> Dashboard
                    </a>
                    <a href="<?php echo BASE_URL; ?>user/change-password.php" class="profile-nav-item active">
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
                        <h2><i class="fas fa-shield-alt"></i> Change Password</h2>
                        <p>Ensure your account is using a long, random password to stay secure.</p>
                    </div>

                    <?php if ($error): ?>
                        <div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> <?php echo $error; ?></div>
                    <?php endif; ?>

                    <?php if ($success): ?>
                        <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?php echo $success; ?></div>
                    <?php endif; ?>

                    <form method="POST" action="">
                        <?php echo csrfField(); ?>

                        <div class="form-group" style="margin-bottom:20px;">
                            <label for="current_password" style="display:block; font-size:0.85rem; font-weight:600; color:var(--text-secondary); margin-bottom:8px;">Current Password</label>
                            <input type="password" id="current_password" name="current_password" 
                                   style="width: 100%; padding: 12px 16px; border: 1.5px solid var(--card-border); border-radius: 8px; font-size: 0.95rem; font-family: inherit; outline: none; transition: 0.2s;" 
                                   placeholder="Enter current password" required>
                        </div>

                        <div class="form-group" style="margin-bottom:20px;">
                            <label for="new_password" style="display:block; font-size:0.85rem; font-weight:600; color:var(--text-secondary); margin-bottom:8px;">New Password</label>
                            <input type="password" id="new_password" name="new_password" 
                                   style="width: 100%; padding: 12px 16px; border: 1.5px solid var(--card-border); border-radius: 8px; font-size: 0.95rem; font-family: inherit; outline: none; transition: 0.2s;" 
                                   placeholder="Enter new password (min 6 chars)" required>
                        </div>

                        <div class="form-group" style="margin-bottom:30px;">
                            <label for="confirm_password" style="display:block; font-size:0.85rem; font-weight:600; color:var(--text-secondary); margin-bottom:8px;">Confirm New Password</label>
                            <input type="password" id="confirm_password" name="confirm_password" 
                                   style="width: 100%; padding: 12px 16px; border: 1.5px solid var(--card-border); border-radius: 8px; font-size: 0.95rem; font-family: inherit; outline: none; transition: 0.2s;" 
                                   placeholder="Confirm new password" required>
                        </div>

                        <div class="form-actions" style="display: flex; gap: 15px; border-top: 1px solid var(--card-border); padding-top: 25px;">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Update Password
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

<style>
/* Reusing Profile Layout Styles */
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

.profile-sidebar { display: flex; flex-direction: column; gap: 20px; }
.profile-avatar { background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 35px 25px; text-align: center; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); }
.avatar-circle { width: 90px; height: 90px; border-radius: 50%; background: var(--gradient-primary); display: flex; align-items: center; justify-content: center; margin: 0 auto 18px; font-size: 2.2rem; color: #fff; box-shadow: 0 6px 20px rgba(34, 197, 94, 0.3); }
.profile-avatar h3 { font-size: 1.15rem; font-weight: 700; color: #1e293b; margin-bottom: 4px; }
.profile-avatar p { font-size: 0.85rem; color: #64748b; margin-bottom: 12px; }

.profile-nav { background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); }
.profile-nav-item { display: flex; align-items: center; gap: 12px; padding: 14px 20px; font-size: 0.9rem; font-weight: 500; color: #64748b; border-bottom: 1px solid #e2e8f0; transition: 0.2s; text-decoration: none; }
.profile-nav-item:last-child { border-bottom: none; }
.profile-nav-item:hover { background: #f0fdf4; color: #166534; padding-left: 25px; }
.profile-nav-item.active { background: #f0fdf4; color: #166534; font-weight: 600; border-left: 3px solid #22c55e; }
.profile-nav-item.logout:hover { background: #fef2f2; color: #ef4444; }
.profile-nav-item i { width: 18px; text-align: center; }

.profile-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); overflow: hidden; }
.profile-card-header { padding: 30px 35px; border-bottom: 1px solid #e2e8f0; background: linear-gradient(135deg, #f0fdf4, #ffffff); }
.profile-card-header h2 { font-size: 1.4rem; font-weight: 700; color: #1e293b; margin-bottom: 4px; }
.profile-card-header h2 i { color: #22c55e; margin-right: 6px; }
.profile-card-header p { font-size: 0.9rem; color: #64748b; }
.profile-card form { padding: 35px; }

.profile-card input:focus { border-color: #22c55e !important; box-shadow: 0 0 0 3px rgba(34, 197, 94, 0.12) !important; }

@media (max-width: 768px) {
    .profile-layout { grid-template-columns: 1fr; }
    .form-actions { flex-direction: column; }
    .form-actions .btn { width: 100%; justify-content: center; }
}
</style>

<?php include __DIR__ . '/../includes/footer.php'; ?>
