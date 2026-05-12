<?php
ob_start();
// =====================================================
// StaySync - Common Header
// =====================================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/functions.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="StaySync - Smart Hotel & Hospitality Management System">
    <title><?php echo SITE_NAME; ?> - <?php echo SITE_TAGLINE; ?></title>
    <link rel="stylesheet" href="<?php echo ASSETS_PATH; ?>css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <a href="<?php echo BASE_URL; ?>" class="nav-logo">
                <i class="fas fa-hotel"></i> <?php echo SITE_NAME; ?>
            </a>
            <button class="nav-toggle" id="navToggle" aria-label="Toggle navigation">
                <span></span><span></span><span></span>
            </button>
<?php
// Handle language change
if (isset($_GET['lang'])) {
    $_SESSION['lang'] = sanitize($_GET['lang']);
    $redirect = strtok($_SERVER['REQUEST_URI'], '?');
    header("Location: $redirect");
    exit;
}
?>
            <ul class="nav-links" id="navLinks">
                <li><a href="<?php echo BASE_URL; ?>"><?php echo __('home'); ?></a></li>
                <li><a href="<?php echo BASE_URL; ?>rooms.php"><?php echo __('rooms'); ?></a></li>
                <li><a href="<?php echo BASE_URL; ?>food-menu.php"><?php echo __('dining'); ?></a></li>
                <li><a href="<?php echo BASE_URL; ?>contact.php"><?php echo __('contact'); ?></a></li>
                
                <li class="nav-item-lang" style="position:relative; margin-left:10px;">
                    <a href="?lang=<?php echo ($_SESSION['lang'] ?? 'en') === 'en' ? 'hi' : 'en'; ?>" style="font-size:0.8rem; border:1px solid rgba(0,0,0,0.1); padding:2px 8px; border-radius:4px; display:flex; align-items:center; gap:5px;">
                        <i class="fas fa-globe"></i> <?php echo ($_SESSION['lang'] ?? 'en') === 'en' ? 'HI' : 'EN'; ?>
                    </a>
                </li>

                <?php if (isset($_SESSION['user_id'])): 
                    $uid = (int)$_SESSION['user_id'];
                    $notif_q = mysqli_query($conn, "SELECT COUNT(*) as cnt FROM notifications WHERE user_id=$uid AND is_read=0");
                    $notif_count = mysqli_fetch_assoc($notif_q)['cnt'];
                ?>
                    <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                        <li><a href="<?php echo BASE_URL; ?>admin/dashboard.php"><i class="fas fa-shield-alt"></i> Admin Panel</a></li>
                    <?php else: ?>
                        <li><a href="<?php echo BASE_URL; ?>user/dashboard.php"><?php echo __('dashboard'); ?></a></li>
                    <?php endif; ?>
                    
                    <li style="position:relative;">
                        <a href="<?php echo BASE_URL; ?>user/notifications.php" title="Notifications">
                            <i class="fas fa-bell"></i>
                            <?php if($notif_count > 0): ?>
                                <span style="position:absolute; top:2px; right:2px; background:#ef4444; color:#fff; font-size:10px; padding:2px 5px; border-radius:50%; min-width:18px; text-align:center; border:2px solid #fff;">
                                    <?php echo $notif_count; ?>
                                </span>
                            <?php endif; ?>
                        </a>
                    </li>

                    <li><a href="<?php echo BASE_URL; ?>user/profile.php"><i class="fas fa-user-circle"></i> <?php echo __('profile'); ?></a></li>
                    <li><a href="<?php echo BASE_URL; ?>user/logout.php"><?php echo __('logout'); ?></a></li>
                <?php else: ?>
                    <li><a href="<?php echo BASE_URL; ?>user/login.php" class="btn-nav"><?php echo __('login'); ?></a></li>
                    <li><a href="<?php echo BASE_URL; ?>user/register.php" class="btn-nav btn-register"><?php echo __('register'); ?></a></li>
                <?php endif; ?>
            </ul>
            <div class="nav-overlay" id="navOverlay"></div>
        </div>
    </nav>
