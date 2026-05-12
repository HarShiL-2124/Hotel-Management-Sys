<?php
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn() || !isAdmin()) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

$uid = (int)$_SESSION['user_id'];
$play_sound = false;
$new_notifications = [];

// Fetch notifications that haven't played sound yet
$stmt = mysqli_prepare($conn, "SELECT * FROM notifications WHERE user_id = ? AND is_read = 0 AND sound_played = 0 ORDER BY created_at ASC");
mysqli_stmt_bind_param($stmt, "i", $uid);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

while ($row = mysqli_fetch_assoc($result)) {
    $new_notifications[] = $row;
    $play_sound = true;
}

if ($play_sound) {
    // Update sound_played flag
    $updateStmt = mysqli_prepare($conn, "UPDATE notifications SET sound_played = 1 WHERE user_id = ? AND is_read = 0 AND sound_played = 0");
    mysqli_stmt_bind_param($updateStmt, "i", $uid);
    mysqli_stmt_execute($updateStmt);
}

// Also get total unread count for the badge
$countStmt = mysqli_prepare($conn, "SELECT COUNT(*) as cnt FROM notifications WHERE user_id = ? AND is_read = 0");
mysqli_stmt_bind_param($countStmt, "i", $uid);
mysqli_stmt_execute($countStmt);
$countRes = mysqli_fetch_assoc(mysqli_stmt_get_result($countStmt));

// Pending counts for sidebar
$pendingBookings = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as cnt FROM bookings WHERE booking_status = 'pending'"))['cnt'];
$pendingFood = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as cnt FROM food_orders WHERE order_status = 'pending'"))['cnt'];

echo json_encode([
    'success' => true,
    'play_sound' => $play_sound,
    'new_notifications' => $new_notifications,
    'unread_count' => $countRes['cnt'],
    'pending_bookings' => $pendingBookings,
    'pending_food' => $pendingFood
]);
