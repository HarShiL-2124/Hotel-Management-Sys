<?php include __DIR__ . '/includes/header.php'; ?>
<?php
$items = mysqli_query($conn, "SELECT * FROM food_menu WHERE availability='available' ORDER BY category, item_name");
$categories = [];
while ($item = mysqli_fetch_assoc($items)) {
    $categories[$item['category']][] = $item;
}

// Check active booking for logged-in users
$hasBooking = false;
$hasPendingBooking = false;
$bookingInfo = null;
if (isLoggedIn()) {
    $uid = (int)$_SESSION['user_id'];
    $stmt = mysqli_prepare($conn, "SELECT b.*, r.room_number FROM bookings b JOIN rooms r ON b.room_id=r.id WHERE b.user_id=? AND b.booking_status = 'checked_in' ORDER BY b.created_at DESC LIMIT 1");
    mysqli_stmt_bind_param($stmt, "i", $uid);
    mysqli_stmt_execute($stmt);
    $bookingInfo = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    $hasBooking = !!$bookingInfo;

    if (!$hasBooking) {
        $stmt2 = mysqli_prepare($conn, "SELECT b.* FROM bookings b WHERE b.user_id=? AND b.booking_status IN ('pending', 'confirmed') ORDER BY b.created_at DESC LIMIT 1");
        mysqli_stmt_bind_param($stmt2, "i", $uid);
        mysqli_stmt_execute($stmt2);
        $hasPendingBooking = !!mysqli_fetch_assoc(mysqli_stmt_get_result($stmt2));
    }
}
?>

<section class="food-menu-section">
    <div class="container">
        <div class="section-title">
            <h2>Dining Menu</h2>
            <p>Delicious food delivered to your room</p>
        </div>

        <?php if (isLoggedIn() && $hasBooking): ?>
        <div class="delivery-banner" style="display: flex; justify-content: space-between; align-items: center; text-align: left;">
            <div>
                <i class="fas fa-door-open"></i>
                Delivering to <strong>Room <?php echo e($bookingInfo['room_number']); ?></strong>
            </div>
            <a href="user/food-order.php" class="btn btn-sm" style="background: white; border: 1px solid var(--primary); color: var(--primary); padding: 5px 15px; border-radius: 5px; font-weight: 600; text-decoration: none;">
                <i class="fas fa-receipt"></i> View My Orders
            </a>
        </div>
        <?php endif; ?>

        <!-- Category Filter -->
        <div class="category-filter">
            <button class="cat-btn active" data-cat="all">All</button>
            <?php foreach (array_keys($categories) as $cat): ?>
                <button class="cat-btn" data-cat="<?php echo e($cat); ?>"><?php echo e($cat); ?></button>
            <?php endforeach; ?>
        </div>

        <!-- Food Grid -->
        <div class="food-grid">
            <?php foreach ($categories as $cat => $catItems): ?>
                <?php foreach ($catItems as $item): ?>
                <div class="food-card" data-category="<?php echo e($cat); ?>" data-id="<?php echo $item['id']; ?>" data-name="<?php echo e($item['item_name']); ?>" data-price="<?php echo $item['price']; ?>">
                    <div class="food-card-image">
                        <?php if ($item['image']): ?>
                            <img src="uploads/food/<?php echo e($item['image']); ?>" alt="<?php echo e($item['item_name']); ?>" loading="lazy">
                        <?php else: ?>
                            <i class="fas fa-utensils"></i>
                        <?php endif; ?>
                        <span class="food-badge"><?php echo e($cat); ?></span>
                    </div>
                    <div class="food-card-body">
                        <h3><?php echo e($item['item_name']); ?></h3>
                        <div class="food-price"><?php echo formatPrice($item['price']); ?></div>
                    </div>
                    <div class="food-card-action">
                        <?php if (isLoggedIn() && $hasBooking): ?>
                        <div class="qty-control" id="qty-<?php echo $item['id']; ?>" style="display:none;">
                            <button type="button" class="qty-btn qty-minus" data-id="<?php echo $item['id']; ?>">−</button>
                            <span class="qty-value">1</span>
                            <button type="button" class="qty-btn qty-plus" data-id="<?php echo $item['id']; ?>">+</button>
                        </div>
                        <button type="button" class="add-to-cart-btn" id="add-<?php echo $item['id']; ?>" data-id="<?php echo $item['id']; ?>">
                            <i class="fas fa-plus"></i> Add
                        </button>
                        <?php elseif (isLoggedIn() && $hasPendingBooking): ?>
                        <span class="need-booking-hint" style="color:var(--warning);"><i class="fas fa-key"></i> Check-in Required</span>
                        <?php elseif (isLoggedIn()): ?>
                        <span class="need-booking-hint"><i class="fas fa-info-circle"></i> Book a room first</span>
                        <?php else: ?>
                        <a href="user/login.php" class="add-to-cart-btn"><i class="fas fa-sign-in-alt"></i> Login to Order</a>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Floating Cart -->
<?php if (isLoggedIn() && $hasBooking): ?>
<div class="floating-cart" id="floatingCart" style="display:none;">
    <div class="cart-summary">
        <div class="cart-info">
            <i class="fas fa-shopping-cart"></i>
            <span><strong id="cartCount">0</strong> items</span>
            <span class="cart-divider">|</span>
            <span class="cart-total">₹<strong id="cartTotal">0</strong></span>
        </div>
        <button type="button" class="cart-order-btn" id="placeOrderBtn">
            Place Order <i class="fas fa-arrow-right"></i>
        </button>
    </div>
</div>

<!-- Hidden form for submission -->
<form id="orderForm" method="POST" action="user/food-order.php" style="display:none;">
    <?php echo csrfField(); ?>
    <div id="orderInputs"></div>
</form>
<?php endif; ?>

<style>
.food-menu-section { padding: 100px 20px 60px; min-height: 100vh; background: linear-gradient(135deg, #f0fdf4 0%, #f8fafc 50%, #ecfdf5 100%); }

.delivery-banner { background: rgba(34,197,94,0.08); border: 1px solid rgba(34,197,94,0.2); border-radius: var(--radius-sm); padding: 12px 20px; margin-bottom: 25px; text-align: center; color: var(--primary-dark); font-size: 0.95rem; }
.delivery-banner i { margin-right: 8px; color: var(--primary); }

/* Category Filter */
.category-filter { display: flex; flex-wrap: wrap; gap: 8px; justify-content: center; margin-bottom: 35px; }
.cat-btn { padding: 8px 20px; border-radius: 50px; border: 1.5px solid var(--card-border); background: var(--card-bg); color: var(--text-secondary); font-size: 0.85rem; font-weight: 600; cursor: pointer; transition: var(--transition); font-family: inherit; }
.cat-btn:hover { border-color: var(--primary); color: var(--primary); }
.cat-btn.active { background: var(--primary); color: #fff; border-color: var(--primary); }

/* Food Grid */
.food-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 20px; }

.food-card { background: var(--card-bg); border: 1px solid var(--card-border); border-radius: var(--radius); overflow: hidden; box-shadow: var(--shadow-card); transition: var(--transition); display: flex; flex-direction: column; }
.food-card:hover { transform: translateY(-4px); box-shadow: 0 8px 30px rgba(0,0,0,0.08); }
.food-card.in-cart { border-color: var(--primary); box-shadow: 0 0 0 2px rgba(34,197,94,0.15); }

.food-card-image { height: 170px; overflow: hidden; position: relative; background: #f1f5f9; display: flex; align-items: center; justify-content: center; }
.food-card-image img { width: 100%; height: 100%; object-fit: cover; transition: transform 0.4s ease; }
.food-card:hover .food-card-image img { transform: scale(1.05); }
.food-card-image i { font-size: 2.5rem; color: var(--primary); opacity: 0.3; }
.food-badge { position: absolute; top: 10px; left: 10px; background: var(--primary); color: #fff; padding: 4px 12px; border-radius: 50px; font-size: 0.7rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; }

.food-card-body { padding: 16px 18px 8px; flex: 1; }
.food-card-body h3 { font-size: 1rem; font-weight: 700; color: var(--text-primary); margin-bottom: 6px; line-height: 1.3; }
.food-price { font-size: 1.15rem; font-weight: 800; color: var(--primary); }

.food-card-action { padding: 12px 18px 16px; display: flex; align-items: center; justify-content: space-between; gap: 10px; }

/* Add to Cart Button */
.add-to-cart-btn { display: inline-flex; align-items: center; gap: 6px; padding: 8px 18px; background: var(--primary); color: #fff; border: none; border-radius: var(--radius-sm); font-size: 0.85rem; font-weight: 600; cursor: pointer; transition: var(--transition); font-family: inherit; width: 100%; justify-content: center; text-decoration: none; }
.add-to-cart-btn:hover { background: var(--primary-dark); transform: scale(1.02); }
.add-to-cart-btn.added { background: #dc2626; }
.add-to-cart-btn.added i::before { content: "\f00d"; }

.need-booking-hint { font-size: 0.8rem; color: var(--text-muted); width: 100%; text-align: center; }

/* Quantity Control */
.qty-control { display: flex; align-items: center; gap: 0; border: 1.5px solid var(--primary); border-radius: var(--radius-sm); overflow: hidden; }
.qty-btn { width: 34px; height: 34px; border: none; background: var(--primary-light); color: var(--primary-dark); font-size: 1.1rem; font-weight: 700; cursor: pointer; transition: var(--transition); display: flex; align-items: center; justify-content: center; }
.qty-btn:hover { background: var(--primary); color: #fff; }
.qty-value { width: 36px; text-align: center; font-weight: 700; font-size: 0.95rem; color: var(--text-primary); background: #fff; height: 34px; line-height: 34px; }

/* Floating Cart */
.floating-cart { position: fixed; bottom: 0; left: 0; right: 0; z-index: 999; padding: 12px 20px; background: rgba(255,255,255,0.95); backdrop-filter: blur(20px); border-top: 1px solid var(--card-border); box-shadow: 0 -4px 20px rgba(0,0,0,0.1); animation: slideUp 0.3s ease; }
@keyframes slideUp { from { transform: translateY(100%); } to { transform: translateY(0); } }
.cart-summary { max-width: 800px; margin: 0 auto; display: flex; align-items: center; justify-content: space-between; gap: 15px; }
.cart-info { display: flex; align-items: center; gap: 10px; font-size: 0.95rem; color: var(--text-primary); }
.cart-info i { color: var(--primary); font-size: 1.2rem; }
.cart-divider { color: var(--card-border); }
.cart-total { color: var(--primary); font-size: 1.05rem; }
.cart-order-btn { padding: 10px 28px; background: var(--gradient-primary); color: #fff; border: none; border-radius: var(--radius-sm); font-size: 0.9rem; font-weight: 700; cursor: pointer; transition: var(--transition); font-family: inherit; display: flex; align-items: center; gap: 8px; white-space: nowrap; }
.cart-order-btn:hover { transform: scale(1.03); box-shadow: 0 4px 15px rgba(34,197,94,0.3); }

/* Responsive */
@media (max-width: 768px) {
    .food-grid { grid-template-columns: repeat(auto-fill, minmax(160px, 1fr)); gap: 12px; }
    .food-card-image { height: 130px; }
    .food-card-body { padding: 10px 12px 6px; }
    .food-card-body h3 { font-size: 0.9rem; }
    .food-price { font-size: 1rem; }
    .food-card-action { padding: 8px 12px 12px; }
    .category-filter { gap: 6px; }
    .cat-btn { padding: 6px 14px; font-size: 0.8rem; }
    .cart-summary { flex-direction: column; gap: 8px; }
    .cart-order-btn { width: 100%; justify-content: center; }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Category filter
    const catBtns = document.querySelectorAll('.cat-btn');
    const foodCards = document.querySelectorAll('.food-card');

    catBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            catBtns.forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            const cat = btn.dataset.cat;
            foodCards.forEach(card => {
                card.style.display = (cat === 'all' || card.dataset.category === cat) ? '' : 'none';
            });
        });
    });

    // Cart logic
    const cart = {};
    const floatingCart = document.getElementById('floatingCart');
    if (!floatingCart) return; // Not logged in or no booking

    const cartCount = document.getElementById('cartCount');
    const cartTotal = document.getElementById('cartTotal');

    function updateCart() {
        let count = 0, total = 0;
        for (const id in cart) {
            count += cart[id].qty;
            total += cart[id].qty * cart[id].price;
        }
        cartCount.textContent = count;
        cartTotal.textContent = total.toLocaleString('en-IN');
        floatingCart.style.display = count > 0 ? '' : 'none';
    }

    // Add to cart buttons
    document.querySelectorAll('.add-to-cart-btn[data-id]').forEach(btn => {
        btn.addEventListener('click', function() {
            const card = this.closest('.food-card');
            const id = card.dataset.id;
            const name = card.dataset.name;
            const price = parseFloat(card.dataset.price);

            if (cart[id]) {
                // Remove from cart
                delete cart[id];
                card.classList.remove('in-cart');
                this.innerHTML = '<i class="fas fa-plus"></i> Add';
                this.classList.remove('added');
                document.getElementById('qty-' + id).style.display = 'none';
                this.style.display = '';
            } else {
                // Add to cart
                cart[id] = { name, price, qty: 1 };
                card.classList.add('in-cart');
                this.innerHTML = '<i class="fas fa-times"></i> Remove';
                this.classList.add('added');
                document.getElementById('qty-' + id).style.display = 'flex';
                document.getElementById('qty-' + id).querySelector('.qty-value').textContent = '1';
            }
            updateCart();
        });
    });

    // Quantity buttons
    document.querySelectorAll('.qty-minus').forEach(btn => {
        btn.addEventListener('click', function() {
            const id = this.dataset.id;
            if (cart[id] && cart[id].qty > 1) {
                cart[id].qty--;
                this.closest('.qty-control').querySelector('.qty-value').textContent = cart[id].qty;
                updateCart();
            }
        });
    });

    document.querySelectorAll('.qty-plus').forEach(btn => {
        btn.addEventListener('click', function() {
            const id = this.dataset.id;
            if (cart[id] && cart[id].qty < 10) {
                cart[id].qty++;
                this.closest('.qty-control').querySelector('.qty-value').textContent = cart[id].qty;
                updateCart();
            }
        });
    });

    // Place order
    document.getElementById('placeOrderBtn').addEventListener('click', function() {
        if (Object.keys(cart).length === 0) return;

        const inputsDiv = document.getElementById('orderInputs');
        inputsDiv.innerHTML = '';
        let idx = 0;
        for (const id in cart) {
            const ih = document.createElement('input');
            ih.type = 'hidden'; ih.name = 'items[' + idx + ']'; ih.value = id;
            inputsDiv.appendChild(ih);

            const qh = document.createElement('input');
            qh.type = 'hidden'; qh.name = 'quantities[' + idx + ']'; qh.value = cart[id].qty;
            inputsDiv.appendChild(qh);
            idx++;
        }
        document.getElementById('orderForm').submit();
    });
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
