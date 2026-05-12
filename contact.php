<?php include __DIR__ . '/includes/header.php'; ?>
<?php
$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isLoggedIn()) {
        $error = 'Please login to submit a support request.';
    } elseif (!validateCSRF()) {
        $error = 'Invalid request.';
    } else {
        $subject = sanitize($_POST['subject']);
        $message = sanitize($_POST['message']);
        $uid = (int) $_SESSION['user_id'];

        if ($subject === '' || $message === '') {
            $error = 'Please fill all fields.';
        } else {
            $stmt = mysqli_prepare($conn, "INSERT INTO support_requests (user_id, subject, message) VALUES (?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "iss", $uid, $subject, $message);
            if (mysqli_stmt_execute($stmt)) {
                $success = 'Your request has been submitted. We will get back to you soon!';
            } else {
                $error = 'Failed to submit. Please try again.';
            }
        }
    }
}
?>

<section style="padding:100px 20px 60px;">
    <div class="container">
        <div class="section-title">
            <h2>Contact Us</h2>
            <p>Have a question or need help? We're here for you.</p>
        </div>

        <div class="contact-grid" style="display:grid;grid-template-columns:1fr 1fr;gap:40px;max-width:900px;margin:0 auto;">
            <!-- Contact Info -->
            <div>
                <div class="feature-card" style="text-align:left;margin-bottom:20px;">
                    <div style="display:flex;align-items:center;gap:15px;margin-bottom:15px;">
                        <div class="feature-icon" style="width:50px;height:50px;font-size:1.1rem;"><i class="fas fa-phone"></i></div>
                        <div><h4>Phone</h4><p style="color:var(--text-secondary);">+91 9999999999</p></div>
                    </div>
                </div>
                <div class="feature-card" style="text-align:left;margin-bottom:20px;">
                    <div style="display:flex;align-items:center;gap:15px;margin-bottom:15px;">
                        <div class="feature-icon" style="width:50px;height:50px;font-size:1.1rem;"><i class="fas fa-envelope"></i></div>
                        <div><h4>Email</h4><p style="color:var(--text-secondary);">info@staysync.com</p></div>
                    </div>
                </div>
                <div class="feature-card" style="text-align:left;">
                    <div style="display:flex;align-items:center;gap:15px;margin-bottom:15px;">
                        <div class="feature-icon" style="width:50px;height:50px;font-size:1.1rem;"><i class="fas fa-map-marker-alt"></i></div>
                        <div><h4>Address</h4><p style="color:var(--text-secondary);">Mumbai, India</p></div>
                    </div>
                </div>
            </div>

            <!-- Contact Form -->
            <div>
                <?php if ($success): ?><div class="alert alert-success"><?php echo e($success); ?></div><?php endif; ?>
                <?php if ($error): ?><div class="alert alert-error"><?php echo e($error); ?></div><?php endif; ?>

                <?php if (isLoggedIn()): ?>
                <div class="form-card" style="max-width:100%;padding:30px;">
                    <h3 style="margin-bottom:20px;">Send a Message</h3>
                    <form method="POST">
                        <?php echo csrfField(); ?>
                        <div class="form-group">
                            <label>Subject</label>
                            <input type="text" name="subject" placeholder="What's this about?" required>
                        </div>
                        <div class="form-group">
                            <label>Message</label>
                            <textarea name="message" rows="5" placeholder="Your message..." required></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary"><i class="fas fa-paper-plane"></i> Submit</button>
                    </form>
                </div>
                <?php else: ?>
                <div class="form-card" style="max-width:100%;padding:30px;text-align:center;">
                    <p style="color:var(--text-secondary);margin-bottom:15px;">Please login to submit a support request.</p>
                    <a href="user/login.php" class="btn btn-primary">Login</a>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
