<?php
session_start();
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

$uid = (int)$_SESSION['user_id'];

// Mark all as read
mysqli_query($conn, "UPDATE notifications SET is_read=1 WHERE user_id=$uid");

$notifs = mysqli_query($conn, "SELECT * FROM notifications WHERE user_id=$uid ORDER BY created_at DESC");
?>
<?php include __DIR__ . '/../includes/header.php'; ?>

<section style="padding:100px 20px 60px; min-height: 100vh; background: var(--bg-light);">
    <div class="container" style="max-width:800px;">
        <div class="section-title">
            <h2>Notifications</h2>
            <p>Stay updated with your booking and order status</p>
        </div>

        <div style="background:#fff; border:1px solid var(--card-border); border-radius:12px; overflow:hidden; box-shadow:var(--shadow-card);">
            <?php if (mysqli_num_rows($notifs) > 0): ?>
                <?php while($n = mysqli_fetch_assoc($notifs)): ?>
                    <?php
                        $hasLink = !empty($n['link']);
                        $linkUrl = $hasLink ? BASE_URL . e($n['link']) : '#';
                        $wrapTag = $hasLink ? 'a' : 'div';
                        $linkAttr = $hasLink ? 'href="' . $linkUrl . '" style="text-decoration:none; color:inherit; display:flex; gap:15px; align-items:flex-start;"' : 'style="display:flex; gap:15px; align-items:flex-start;"';
                    ?>
                    <div style="padding:20px; border-bottom:1px solid #f1f5f9; <?php echo $n['is_read'] == 0 ? 'background:#f0f9ff;' : ''; ?> <?php echo $hasLink ? 'cursor:pointer; transition:background 0.2s;' : ''; ?>" <?php echo $hasLink ? 'onmouseover="this.style.background=\'#f0fdf4\'" onmouseout="this.style.background=\'' . ($n['is_read'] == 0 ? '#f0f9ff' : '') . '\'"' : ''; ?>>
                        <<?php echo $wrapTag; ?> <?php echo $linkAttr; ?>>
                            <div style="width:40px; height:40px; border-radius:50%; background:<?php 
                                echo $n['type'] === 'success' ? '#dcfce7' : ($n['type'] === 'danger' ? '#fee2e2' : '#e0f2fe'); 
                            ?>; display:flex; align-items:center; justify-content:center; flex-shrink:0;">
                                <i class="fas <?php 
                                    echo $n['type'] === 'success' ? 'fa-check-circle' : ($n['type'] === 'danger' ? 'fa-exclamation-circle' : 'fa-info-circle'); 
                                ?>" style="color:<?php 
                                    echo $n['type'] === 'success' ? '#166534' : ($n['type'] === 'danger' ? '#991b1b' : '#0369a1'); 
                                ?>;"></i>
                            </div>
                            <div style="flex:1;">
                                <p style="margin:0 0 5px; color:var(--text-primary); font-size:0.95rem;"><?php echo e($n['message']); ?></p>
                                <span style="font-size:0.8rem; color:var(--text-muted);"><?php echo date('M j, g:i A', strtotime($n['created_at'])); ?></span>
                                <?php if ($hasLink): ?>
                                    <span style="display:inline-block; margin-left:10px; font-size:0.8rem; color:var(--primary); font-weight:600;">
                                        <i class="fas fa-arrow-right"></i> View
                                    </span>
                                <?php endif; ?>
                            </div>
                        </<?php echo $wrapTag; ?>>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div style="padding:50px; text-align:center;">
                    <i class="fas fa-bell-slash" style="font-size:3rem; color:#cbd5e1; margin-bottom:15px;"></i>
                    <h3 style="color:var(--text-secondary);">No notifications yet</h3>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
