<?php
ob_start();
// =====================================================
// StaySync - Admin Header
// =====================================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/functions.php';

// Check admin access
if (!isLoggedIn() || !isAdmin()) {
    setFlash('error', 'Access denied. Admin login required.');
    redirect(BASE_URL . 'user/login.php');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo SITE_NAME; ?> - Admin Panel</title>
    <link rel="stylesheet" href="<?php echo ASSETS_PATH; ?>css/admin.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body class="admin-body">
    <!-- Mobile Sidebar Toggle -->
    <button class="admin-sidebar-toggle" id="adminSidebarToggle" aria-label="Toggle sidebar">
        <i class="fas fa-bars"></i>
    </button>
    <div class="admin-sidebar-overlay" id="adminSidebarOverlay"></div>

    <!-- Admin Sidebar -->
    <aside class="admin-sidebar">
        <div class="sidebar-header">
            <h2><i class="fas fa-hotel"></i> <?php echo SITE_NAME; ?></h2>
            <span>Admin Panel</span>
        </div>
        <nav class="sidebar-nav">
            <a href="<?php echo BASE_URL; ?>admin/dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
            <a href="<?php echo BASE_URL; ?>admin/rooms.php"><i class="fas fa-bed"></i> Rooms</a>
            <a href="<?php echo BASE_URL; ?>admin/bookings.php" style="position:relative;">
                <i class="fas fa-calendar-check"></i> Bookings
                <?php $pBkg = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as cnt FROM bookings WHERE booking_status='pending'"))['cnt']; ?>
                <span id="dot-bookings" style="display:<?php echo $pBkg > 0 ? 'inline-block' : 'none'; ?>; width:8px; height:8px; background:#ef4444; border-radius:50%; position:absolute; top:12px; right:15px; box-shadow: 0 0 5px rgba(239, 68, 68, 0.5);"></span>
            </a>
            <a href="<?php echo BASE_URL; ?>admin/guests.php"><i class="fas fa-users"></i> Guests</a>
            <a href="<?php echo BASE_URL; ?>admin/food-menu.php"><i class="fas fa-utensils"></i> Food Menu</a>
            <a href="<?php echo BASE_URL; ?>admin/food-orders.php" style="position:relative;">
                <i class="fas fa-clipboard-list"></i> Food Orders
                <?php $pFood = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as cnt FROM food_orders WHERE order_status='pending'"))['cnt']; ?>
                <span id="dot-food" style="display:<?php echo $pFood > 0 ? 'inline-block' : 'none'; ?>; width:8px; height:8px; background:#ef4444; border-radius:50%; position:absolute; top:12px; right:15px; box-shadow: 0 0 5px rgba(239, 68, 68, 0.5);"></span>
            </a>
            <a href="<?php echo BASE_URL; ?>admin/payments.php"><i class="fas fa-credit-card"></i> Payments</a>
            <a href="<?php echo BASE_URL; ?>admin/staff.php"><i class="fas fa-user-tie"></i> Staff</a>
            <a href="<?php echo BASE_URL; ?>admin/reviews.php"><i class="fas fa-star"></i> Reviews</a>
            <a href="<?php echo BASE_URL; ?>admin/support.php"><i class="fas fa-headset"></i> Support</a>
            <hr>
            <a href="<?php echo BASE_URL; ?>"><i class="fas fa-globe"></i> View Site</a>
            <a href="<?php echo BASE_URL; ?>user/logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </nav>
    </aside>

    <!-- Admin Main Content -->
    <main class="admin-main">
        <div class="admin-topbar">
            <h3>Welcome, <?php echo $_SESSION['user_name'] ?? 'Admin'; ?></h3>
            <div class="topbar-actions">
                <span><i class="fas fa-user-circle"></i> <?php echo $_SESSION['user_email'] ?? ''; ?></span>
            </div>
        </div>

        <!-- Notification Sound & Toast Container -->
        <audio id="adminNotifSound" preload="auto">
            <source src="https://actions.google.com/sounds/v1/alarms/beep_short.ogg" type="audio/ogg">
        </audio>
        <div id="adminToastContainer" style="position:fixed; top:20px; right:20px; z-index:9999; display:flex; flex-direction:column; gap:10px;"></div>

        <script>
        document.addEventListener('DOMContentLoaded', function() {
            function showToast(message, type) {
                const toast = document.createElement('div');
                toast.style.background = type === 'success' ? '#22c55e' : (type === 'danger' ? '#ef4444' : '#3b82f6');
                toast.style.color = '#fff';
                toast.style.padding = '15px 20px';
                toast.style.borderRadius = '8px';
                toast.style.boxShadow = '0 4px 12px rgba(0,0,0,0.15)';
                toast.style.display = 'flex';
                toast.style.alignItems = 'center';
                toast.style.gap = '10px';
                toast.style.opacity = '0';
                toast.style.transform = 'translateY(-20px)';
                toast.style.transition = 'all 0.3s ease';
                
                const icon = document.createElement('i');
                icon.className = 'fas fa-bell';
                
                const text = document.createElement('div');
                text.textContent = message;
                text.style.fontSize = '0.9rem';
                
                toast.appendChild(icon);
                toast.appendChild(text);
                document.getElementById('adminToastContainer').appendChild(toast);
                
                // Animate in
                setTimeout(() => {
                    toast.style.opacity = '1';
                    toast.style.transform = 'translateY(0)';
                }, 10);
                
                // Remove after 5 seconds
                setTimeout(() => {
                    toast.style.opacity = '0';
                    toast.style.transform = 'translateY(-20px)';
                    setTimeout(() => toast.remove(), 300);
                }, 5000);
            }

            function pollNotifications() {
                fetch('<?php echo BASE_URL; ?>admin/check_notifications.php')
                    .then(res => res.json())
                    .then(data => {
                        if (data.success && data.play_sound) {
                            const audio = document.getElementById('adminNotifSound');
                            audio.play().catch(e => console.log('Audio play prevented by browser:', e));
                            
                            if (data.new_notifications && data.new_notifications.length > 0) {
                                data.new_notifications.forEach(notif => {
                                    showToast(notif.message, notif.type);
                                });
                            }
                        }
                        
                        // Update red dots
                        const dotBookings = document.getElementById('dot-bookings');
                        const dotFood = document.getElementById('dot-food');
                        if (dotBookings) dotBookings.style.display = data.pending_bookings > 0 ? 'inline-block' : 'none';
                        if (dotFood) dotFood.style.display = data.pending_food > 0 ? 'inline-block' : 'none';
                    })
                    .catch(err => console.error('Error polling notifications:', err));
            }

            // Poll every 5 seconds
            setInterval(pollNotifications, 5000);
        });
        </script>

        <div class="admin-content">
