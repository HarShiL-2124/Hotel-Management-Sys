<?php include __DIR__ . '/../includes/admin_header.php'; ?>

<?php
// Dashboard stats
$totalRooms = countRecords('rooms');
$totalBookings = countRecords('bookings');
$totalGuests = countRecords('users', "role='customer'");
$totalRevenue = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COALESCE(SUM(total_price),0) as total FROM bookings WHERE booking_status != 'cancelled'"))['total'];

// Recent bookings
$recentBookings = mysqli_query($conn, "SELECT b.*, u.name as guest_name, r.room_number FROM bookings b JOIN users u ON b.user_id = u.id JOIN rooms r ON b.room_id = r.id ORDER BY b.created_at DESC LIMIT 5");

// Chart Data: Room Status
$roomStatusCounts = ['available' => 0, 'occupied' => 0, 'maintenance' => 0];
$rs = mysqli_query($conn, "SELECT status, COUNT(*) as count FROM rooms GROUP BY status");
while($row = mysqli_fetch_assoc($rs)) {
    $roomStatusCounts[$row['status']] = $row['count'];
}

// Chart Data: Last 7 Days Revenue
$dates = [];
$revenues = [];
for ($i = 6; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-$i days"));
    $dates[] = date('M d', strtotime($d));
    
    // Room Revenue
    $stmt = mysqli_prepare($conn, "SELECT COALESCE(SUM(total_price),0) as total FROM bookings WHERE DATE(created_at) = ? AND booking_status != 'cancelled'");
    mysqli_stmt_bind_param($stmt, "s", $d);
    mysqli_stmt_execute($stmt);
    $rev = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['total'];
    
    // Food Revenue
    $stmtF = mysqli_prepare($conn, "SELECT COALESCE(SUM(total_amount),0) as total FROM food_orders WHERE DATE(ordered_at) = ? AND order_status != 'cancelled'");
    mysqli_stmt_bind_param($stmtF, "s", $d);
    mysqli_stmt_execute($stmtF);
    $rev += mysqli_fetch_assoc(mysqli_stmt_get_result($stmtF))['total'];
    
    $revenues[] = $rev;
}
?>

<h2 style="margin-bottom:25px;">Dashboard Overview</h2>

<!-- Stats Grid -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon blue"><i class="fas fa-bed"></i></div>
        <div class="stat-info">
            <h4>Total Rooms</h4>
            <h2><?php echo $totalRooms; ?></h2>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon green"><i class="fas fa-calendar-check"></i></div>
        <div class="stat-info">
            <h4>Total Bookings</h4>
            <h2><?php echo $totalBookings; ?></h2>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon orange"><i class="fas fa-users"></i></div>
        <div class="stat-info">
            <h4>Total Guests</h4>
            <h2><?php echo $totalGuests; ?></h2>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon purple"><i class="fas fa-rupee-sign"></i></div>
        <div class="stat-info">
            <h4>Revenue</h4>
            <h2><?php echo formatPrice($totalRevenue); ?></h2>
        </div>
    </div>
</div>

<!-- Charts Row -->
<div style="display: grid; grid-template-columns: 2fr 1fr; gap: 20px; margin-bottom: 25px;">
    <div class="admin-card" style="margin-bottom: 0;">
        <div class="admin-card-header">
            <h3><i class="fas fa-chart-line"></i> Revenue (Last 7 Days)</h3>
        </div>
        <div class="admin-card-body" style="padding: 20px;">
            <canvas id="revenueChart" style="max-height: 250px;"></canvas>
        </div>
    </div>
    
    <div class="admin-card" style="margin-bottom: 0;">
        <div class="admin-card-header">
            <h3><i class="fas fa-chart-pie"></i> Room Occupancy</h3>
        </div>
        <div class="admin-card-body" style="display:flex; justify-content:center; align-items:center; padding: 20px;">
            <canvas id="occupancyChart" style="max-height: 250px;"></canvas>
        </div>
    </div>
</div>

<!-- Recent Bookings -->
<div class="admin-card">
    <div class="admin-card-header">
        <h3><i class="fas fa-clock"></i> Recent Bookings</h3>
        <a href="bookings.php" class="btn btn-sm btn-primary">View All</a>
    </div>
    <div class="admin-card-body">
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Guest</th>
                        <th>Room</th>
                        <th>Check In</th>
                        <th>Check Out</th>
                        <th>Status</th>
                        <th>Payment</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (mysqli_num_rows($recentBookings) > 0): ?>
                    <?php while ($b = mysqli_fetch_assoc($recentBookings)): ?>
                    <tr>
                        <td><?php echo $b['guest_name']; ?></td>
                        <td><?php echo $b['room_number']; ?></td>
                        <td><?php echo formatDate($b['check_in']); ?></td>
                        <td><?php echo formatDate($b['check_out']); ?></td>
                        <td><span class="badge badge-<?php echo $b['booking_status']==='confirmed'?'success':($b['booking_status']==='cancelled'?'danger':'warning'); ?>"><?php echo ucfirst($b['booking_status']); ?></span></td>
                        <td><span class="badge badge-<?php echo $b['payment_status']==='paid'?'success':($b['payment_status']==='failed'?'danger':'warning'); ?>"><?php echo ucfirst($b['payment_status']); ?></span></td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="6" style="text-align:center;color:var(--text-muted);padding:30px;">No bookings yet.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Revenue Chart
    const revCtx = document.getElementById('revenueChart').getContext('2d');
    new Chart(revCtx, {
        type: 'line',
        data: {
            labels: <?php echo json_encode($dates); ?>,
            datasets: [{
                label: 'Total Revenue (₹)',
                data: <?php echo json_encode($revenues); ?>,
                borderColor: '#22c55e',
                backgroundColor: 'rgba(34, 197, 94, 0.1)',
                borderWidth: 3,
                fill: true,
                tension: 0.4,
                pointBackgroundColor: '#fff',
                pointBorderColor: '#22c55e',
                pointBorderWidth: 2,
                pointRadius: 4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: { 
                y: { beginAtZero: true, grid: { borderDash: [5, 5] } },
                x: { grid: { display: false } }
            }
        }
    });

    // Occupancy Chart
    const occCtx = document.getElementById('occupancyChart').getContext('2d');
    new Chart(occCtx, {
        type: 'doughnut',
        data: {
            labels: ['Available', 'Occupied', 'Maintenance'],
            datasets: [{
                data: [
                    <?php echo $roomStatusCounts['available'] ?? 0; ?>,
                    <?php echo $roomStatusCounts['occupied'] ?? 0; ?>,
                    <?php echo $roomStatusCounts['maintenance'] ?? 0; ?>
                ],
                backgroundColor: ['#22c55e', '#3b82f6', '#f59e0b'],
                borderWidth: 0,
                hoverOffset: 4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '70%',
            plugins: {
                legend: { position: 'bottom', labels: { padding: 20, usePointStyle: true } }
            }
        }
    });
});
</script>

<?php include __DIR__ . '/../includes/admin_footer.php'; ?>
