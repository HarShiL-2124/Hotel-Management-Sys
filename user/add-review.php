<?php
session_start();
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

$uid = (int) $_SESSION['user_id'];
$roomId = isset($_GET['room_id']) ? (int)$_GET['room_id'] : 0;

if (!$roomId) {
    setFlash('error', 'Invalid room specified.');
    redirect(BASE_URL . 'user/dashboard.php');
}

// Verify user has actually checked out of this room before
$stmt = mysqli_prepare($conn, "SELECT id FROM bookings WHERE user_id=? AND room_id=? AND booking_status='checked_out'");
mysqli_stmt_bind_param($stmt, "ii", $uid, $roomId);
mysqli_stmt_execute($stmt);
if (!mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))) {
    setFlash('error', 'You can only review rooms you have checked out of.');
    redirect(BASE_URL . 'user/dashboard.php');
}

// Check if already reviewed
$stmt_check = mysqli_prepare($conn, "SELECT id FROM reviews WHERE user_id=? AND room_id=?");
mysqli_stmt_bind_param($stmt_check, "ii", $uid, $roomId);
mysqli_stmt_execute($stmt_check);
if (mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_check))) {
    setFlash('error', 'You have already reviewed this room.');
    redirect(BASE_URL . 'user/dashboard.php');
}

$room = getRoomById($roomId);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCSRF()) { die('Invalid CSRF token.'); }

    $rating = (int)$_POST['rating'];
    $comment = sanitize($_POST['comment']);

    if ($rating < 1 || $rating > 5) {
        $error = "Please select a valid rating between 1 and 5.";
    } elseif (strlen($comment) < 10) {
        $error = "Please write a comment of at least 10 characters.";
    } else {
        $ins = mysqli_prepare($conn, "INSERT INTO reviews (user_id, room_id, rating, comment) VALUES (?, ?, ?, ?)");
        mysqli_stmt_bind_param($ins, "iiis", $uid, $roomId, $rating, $comment);
        if (mysqli_stmt_execute($ins)) {
            setFlash('success', 'Thank you! Your review has been submitted.');
            redirect(BASE_URL . 'user/dashboard.php');
        } else {
            $error = "Something went wrong. Please try again.";
        }
    }
}
?>
<?php include __DIR__ . '/../includes/header.php'; ?>

<section style="padding:100px 20px 60px; min-height: 100vh; background: var(--bg-light);">
    <div class="container" style="max-width:600px;">
        <div class="section-title">
            <h2>Rate Your Stay</h2>
            <p>Tell us about your experience in Room <?php echo e($room['room_number']); ?></p>
        </div>

        <?php if (isset($error)): ?><div class="alert alert-error"><?php echo e($error); ?></div><?php endif; ?>

        <div style="background:#fff; border:1px solid var(--card-border); border-radius:12px; padding:30px; box-shadow:var(--shadow-card);">
            <form method="POST">
                <?php echo csrfField(); ?>
                
                <div class="form-group" style="margin-bottom:20px; text-align:center;">
                    <label style="display:block; margin-bottom:10px; font-weight:600; color:var(--text-primary);">Overall Rating</label>
                    <div class="star-rating" style="display:flex; justify-content:center; gap:10px; flex-direction:row-reverse;">
                        <input type="radio" id="star5" name="rating" value="5" required style="display:none;"/>
                        <label for="star5" title="5 stars" style="font-size:2.5rem; cursor:pointer; color:#cbd5e1; transition:color 0.2s;"><i class="fas fa-star"></i></label>
                        <input type="radio" id="star4" name="rating" value="4" style="display:none;"/>
                        <label for="star4" title="4 stars" style="font-size:2.5rem; cursor:pointer; color:#cbd5e1; transition:color 0.2s;"><i class="fas fa-star"></i></label>
                        <input type="radio" id="star3" name="rating" value="3" style="display:none;"/>
                        <label for="star3" title="3 stars" style="font-size:2.5rem; cursor:pointer; color:#cbd5e1; transition:color 0.2s;"><i class="fas fa-star"></i></label>
                        <input type="radio" id="star2" name="rating" value="2" style="display:none;"/>
                        <label for="star2" title="2 stars" style="font-size:2.5rem; cursor:pointer; color:#cbd5e1; transition:color 0.2s;"><i class="fas fa-star"></i></label>
                        <input type="radio" id="star1" name="rating" value="1" style="display:none;"/>
                        <label for="star1" title="1 star" style="font-size:2.5rem; cursor:pointer; color:#cbd5e1; transition:color 0.2s;"><i class="fas fa-star"></i></label>
                    </div>
                </div>

                <div class="form-group" style="margin-bottom:25px;">
                    <label style="display:block; margin-bottom:8px; font-weight:600; color:var(--text-primary);">Share your experience (Room, Food, Service)</label>
                    <textarea name="comment" rows="5" class="form-control" placeholder="We would love to hear about your stay..." style="width:100%; padding:15px; border:1px solid var(--card-border); border-radius:8px; resize:vertical; font-family:inherit;" required></textarea>
                </div>

                <button type="submit" class="btn btn-primary" style="width:100%; padding:12px; font-size:1.1rem; border-radius:8px;"><i class="fas fa-paper-plane"></i> Submit Review</button>
            </form>
        </div>
    </div>
</section>

<style>
/* CSS to handle star rating hover and selection */
.star-rating label:hover,
.star-rating label:hover ~ label,
.star-rating input:checked ~ label {
    color: #f59e0b !important;
}
</style>

<?php include __DIR__ . '/../includes/footer.php'; ?>
