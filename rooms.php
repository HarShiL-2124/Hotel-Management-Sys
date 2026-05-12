<?php include __DIR__ . '/includes/header.php'; ?>
<?php
$rooms = mysqli_query($conn, "SELECT * FROM rooms ORDER BY room_type, room_number");
?>

<section style="padding:100px 20px 60px;">
    <div class="container">
        <div class="section-title">
            <h2>Our Rooms</h2>
            <p>Find the perfect room for your stay</p>
        </div>

        <div class="rooms-grid">
        <?php while ($room = mysqli_fetch_assoc($rooms)): ?>
            <div class="room-card">
                <div class="room-card-image">
                    <?php if ($room['image']): ?>
                        <img src="uploads/rooms/<?php echo e($room['image']); ?>" alt="<?php echo e($room['room_type']); ?>">
                    <?php else: ?>
                        <i class="fas fa-bed" style="font-size:3rem;color:var(--primary);opacity:0.5;"></i>
                    <?php endif; ?>
                    <span class="room-badge badge-<?php echo $room['status']==='available'?'available':'occupied'; ?>">
                        <?php echo ucfirst(e($room['status'])); ?>
                    </span>
                    <?php if (!empty($room['description'])): ?>
                    <div class="room-desc-overlay">
                        <p><?php echo e($room['description']); ?></p>
                    </div>
                    <?php endif; ?>
                </div>
                <div class="room-card-body">
                    <p class="room-type"><?php echo e($room['room_type']); ?></p>
                    <h3>Room <?php echo e($room['room_number']); ?></h3>
                    <div class="room-info">
                        <span><i class="fas fa-user"></i> <?php echo (int)$room['capacity']; ?> Guests</span>
                        <span><i class="fas fa-bed"></i> <?php echo e($room['room_type']); ?></span>
                    </div>
                </div>
                <div class="room-card-footer">
                    <div class="room-price"><?php echo formatPrice($room['price']); ?> <span>/night</span></div>
                    <?php if ($room['status'] === 'available'): ?>
                        <a href="user/book-room.php?room_id=<?php echo $room['id']; ?>" class="btn btn-primary btn-sm">Book Now</a>
                    <?php else: ?>
                        <span class="btn btn-sm" style="background:var(--text-muted);color:#fff;cursor:not-allowed;">Unavailable</span>
                    <?php endif; ?>
                </div>
            </div>
        <?php endwhile; ?>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
