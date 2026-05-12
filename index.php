<?php include __DIR__ . '/includes/header.php'; ?>

<!-- Hero Section -->
<section class="hero">
    <div class="hero-content">
        <div class="hero-text">
            <h1>Experience Luxury <span>Stay & Dine</span> Like Never Before</h1>
            <p>Discover world-class hospitality with StaySync — your smart hotel management companion. Book rooms, order food, and enjoy seamless comfort.</p>
            <div class="hero-buttons">
                <a href="rooms.php" class="btn btn-primary"><i class="fas fa-bed"></i> Browse Rooms</a>
                <a href="user/register.php" class="btn btn-secondary"><i class="fas fa-user-plus"></i> Get Started</a>
            </div>
            <div class="hero-stats">
                <div class="stat-item"><h3>50+</h3><p>Luxury Rooms</p></div>
                <div class="stat-item"><h3>1K+</h3><p>Happy Guests</p></div>
                <div class="stat-item"><h3>4.8</h3><p>Rating</p></div>
            </div>
        </div>
        <div class="hero-visual">
            <div class="hero-card">
                <h3>🏨 Featured Room</h3>
                <div class="room-preview">
                    <h4>Premium Suite</h4>
                    <p style="color:var(--text-secondary);font-size:0.9rem;margin:8px 0;">Ocean view • King bed • Wi-Fi • Breakfast</p>
                    <div class="price">₹5,500 <span>/night</span></div>
                </div>
                <a href="rooms.php" class="btn btn-primary btn-sm" style="width:100%;justify-content:center;margin-top:10px;">
                    <i class="fas fa-arrow-right"></i> Book Now
                </a>
            </div>
        </div>
    </div>
</section>

<!-- Features Section -->
<section class="features">
    <div class="container">
        <div class="section-title">
            <h2>Why Choose StaySync?</h2>
            <p>Smart features designed for modern hospitality</p>
        </div>
    </div>
    <div class="features-grid">
        <div class="feature-card">
            <div class="feature-icon"><i class="fas fa-calendar-check"></i></div>
            <h3>Easy Booking</h3>
            <p>Book rooms instantly with our seamless reservation system. Real-time availability at your fingertips.</p>
        </div>
        <div class="feature-card">
            <div class="feature-icon"><i class="fas fa-utensils"></i></div>
            <h3>In-Room Dining</h3>
            <p>Order delicious meals directly to your room from our curated food menu. Fast and convenient.</p>
        </div>
        <div class="feature-card">
            <div class="feature-icon"><i class="fas fa-credit-card"></i></div>
            <h3>Secure Payments</h3>
            <p>Multiple payment options with encrypted transactions for complete peace of mind.</p>
        </div>
        <div class="feature-card">
            <div class="feature-icon"><i class="fas fa-headset"></i></div>
            <h3>24/7 Support</h3>
            <p>Round-the-clock customer support to ensure your stay is nothing short of perfect.</p>
        </div>
    </div>
</section>

<!-- Rooms Preview -->
<section class="rooms-section">
    <div class="container">
        <div class="section-title">
            <h2>Our Rooms</h2>
            <p>Handpicked luxury rooms for every budget</p>
        </div>
    </div>
    <div class="rooms-grid" style="max-width:1200px;margin:0 auto;">
        <?php
        $rooms = mysqli_query($conn, "SELECT * FROM rooms LIMIT 3");
        while ($room = mysqli_fetch_assoc($rooms)):
        ?>
        <div class="room-card">
            <div class="room-card-image">
                <?php if ($room['image']): ?>
                    <img src="uploads/rooms/<?php echo $room['image']; ?>" alt="<?php echo $room['room_type']; ?>">
                <?php else: ?>
                    <i class="fas fa-bed" style="font-size:3rem;color:var(--primary);opacity:0.5;"></i>
                <?php endif; ?>
                <span class="room-badge badge-<?php echo $room['status']==='available'?'available':'occupied'; ?>">
                    <?php echo ucfirst($room['status']); ?>
                </span>
            </div>
            <div class="room-card-body">
                <p class="room-type"><?php echo $room['room_type']; ?></p>
                <h3>Room <?php echo $room['room_number']; ?></h3>
                <div class="room-info">
                    <span><i class="fas fa-user"></i> <?php echo $room['capacity']; ?> Guests</span>
                    <span><i class="fas fa-bed"></i> <?php echo $room['room_type']; ?></span>
                </div>
                <p style="color:var(--text-secondary);font-size:0.9rem;"><?php echo $room['description']; ?></p>
            </div>
            <div class="room-card-footer">
                <div class="room-price"><?php echo formatPrice($room['price']); ?> <span>/night</span></div>
                <a href="user/login.php" class="btn btn-primary btn-sm">Book Now</a>
            </div>
        </div>
        <?php endwhile; ?>
    </div>
</section>

<!-- Guest Reviews Carousel -->
<section class="reviews-section" style="padding: 80px 20px; background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%); overflow: hidden;">
    <div class="container">
        <div class="section-title">
            <h2>What Our Guests Say</h2>
            <p>Real experiences from our lovely visitors</p>
        </div>
        
        <?php
        $reviews = mysqli_query($conn, "SELECT r.*, u.name as guest_name, rm.room_type FROM reviews r JOIN users u ON r.user_id = u.id JOIN rooms rm ON r.room_id = rm.id WHERE r.rating >= 4 ORDER BY r.created_at DESC LIMIT 6");
        
        if (mysqli_num_rows($reviews) > 0):
        ?>
        <div class="reviews-carousel" style="display: flex; gap: 20px; overflow-x: auto; padding-bottom: 20px; scroll-snap-type: x mandatory; scrollbar-width: none;">
            <?php while($rev = mysqli_fetch_assoc($reviews)): ?>
            <div class="review-card" style="flex: 0 0 350px; scroll-snap-align: center; background: #fff; padding: 25px; border-radius: 12px; box-shadow: 0 10px 25px rgba(0,0,0,0.05); position: relative;">
                <div style="position: absolute; top: -15px; left: 25px; background: var(--primary); color: #fff; width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1.2rem;">
                    <i class="fas fa-quote-left"></i>
                </div>
                <div style="display: flex; gap: 4px; color: #f59e0b; margin-top: 10px; margin-bottom: 15px; font-size: 1.1rem;">
                    <?php for($i=1; $i<=5; $i++): ?>
                        <i class="fas fa-star" style="<?php echo $i > $rev['rating'] ? 'color: #cbd5e1;' : ''; ?>"></i>
                    <?php endfor; ?>
                </div>
                <p style="color: var(--text-secondary); font-style: italic; margin-bottom: 20px; line-height: 1.6;">"<?php echo e($rev['comment']); ?>"</p>
                <div style="display: flex; align-items: center; gap: 15px; border-top: 1px solid #e2e8f0; padding-top: 15px;">
                    <div style="width: 45px; height: 45px; border-radius: 50%; background: var(--primary-light); color: var(--primary); display: flex; align-items: center; justify-content: center; font-weight: bold; font-size: 1.2rem;">
                        <?php echo strtoupper(substr($rev['guest_name'], 0, 1)); ?>
                    </div>
                    <div>
                        <h4 style="margin: 0; color: var(--text-primary);"><?php echo e($rev['guest_name']); ?></h4>
                        <span style="font-size: 0.85rem; color: var(--text-muted);">Stayed in <?php echo e($rev['room_type']); ?></span>
                    </div>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
        <style>
            .reviews-carousel::-webkit-scrollbar { display: none; }
        </style>
        <?php else: ?>
        <p style="text-align: center; color: var(--text-muted);">No reviews yet. Be the first to leave one after your stay!</p>
        <?php endif; ?>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
