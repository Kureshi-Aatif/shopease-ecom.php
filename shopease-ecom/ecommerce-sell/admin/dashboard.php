<?php
require_once '../includes/auth_admin.php';
$pageTitle = 'Dashboard';

// Stats
$totalUsers    = $conn->query("SELECT COUNT(*) as c FROM users")->fetch_assoc()['c'];
$totalProducts = $conn->query("SELECT COUNT(*) as c FROM products")->fetch_assoc()['c'];
$totalOrders   = $conn->query("SELECT COUNT(*) as c FROM orders")->fetch_assoc()['c'];
$totalRevenue  = $conn->query("SELECT COALESCE(SUM(total),0) as c FROM orders WHERE order_status != 'cancelled'")->fetch_assoc()['c'];
$pendingOrders = $conn->query("SELECT COUNT(*) as c FROM orders WHERE order_status = 'pending'")->fetch_assoc()['c'];
$lowStock      = $conn->query("SELECT COUNT(*) as c FROM products WHERE stock <= 5 AND status = 'active'")->fetch_assoc()['c'];

// Recent orders
$recentOrders = $conn->query("SELECT o.*, u.full_name FROM orders o LEFT JOIN users u ON o.user_id = u.id ORDER BY o.created_at DESC LIMIT 8");

// Monthly revenue (last 6 months)
$monthlyData = $conn->query("
    SELECT DATE_FORMAT(created_at,'%b %Y') as month,
           COALESCE(SUM(total),0) as revenue,
           COUNT(*) as orders
    FROM orders
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
      AND order_status != 'cancelled'
    GROUP BY YEAR(created_at), MONTH(created_at)
    ORDER BY YEAR(created_at), MONTH(created_at)
");
$months = $revenues = $orderCounts = [];
while ($r = $monthlyData->fetch_assoc()) {
    $months[]      = $r['month'];
    $revenues[]    = (float)$r['revenue'];
    $orderCounts[] = (int)$r['orders'];
}

// Top products
$topProducts = $conn->query("
    SELECT p.name, p.image, SUM(oi.quantity) as sold, SUM(oi.subtotal) as revenue
    FROM order_items oi
    JOIN products p ON oi.product_id = p.id
    GROUP BY oi.product_id
    ORDER BY sold DESC
    LIMIT 5
");
?>
<?php include 'includes/header.php'; ?>

<div class="admin-layout">
    <?php include 'includes/sidebar.php'; ?>
    <div class="admin-main">
        <?php include 'includes/topbar.php'; ?>
        <div class="admin-content">

            <!-- Stats -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon purple"><i class="fas fa-shopping-cart"></i></div>
                    <div class="stat-info">
                        <div class="stat-label">Total Orders</div>
                        <div class="stat-value"><?= number_format($totalOrders) ?></div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon green"><i class="fas fa-rupee-sign"></i></div>
                    <div class="stat-info">
                        <div class="stat-label">Total Revenue</div>
                        <div class="stat-value"><?= formatPrice($totalRevenue) ?></div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon blue"><i class="fas fa-users"></i></div>
                    <div class="stat-info">
                        <div class="stat-label">Total Users</div>
                        <div class="stat-value"><?= number_format($totalUsers) ?></div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon orange"><i class="fas fa-box-open"></i></div>
                    <div class="stat-info">
                        <div class="stat-label">Total Products</div>
                        <div class="stat-value"><?= number_format($totalProducts) ?></div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon red"><i class="fas fa-clock"></i></div>
                    <div class="stat-info">
                        <div class="stat-label">Pending Orders</div>
                        <div class="stat-value"><?= number_format($pendingOrders) ?></div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon orange"><i class="fas fa-exclamation-triangle"></i></div>
                    <div class="stat-info">
                        <div class="stat-label">Low Stock Items</div>
                        <div class="stat-value"><?= number_format($lowStock) ?></div>
                    </div>
                </div>
            </div>

            <div style="display:grid;grid-template-columns:2fr 1fr;gap:24px;margin-bottom:24px">

                <!-- Revenue Chart -->
                <div class="card">
                    <div class="card-header">
                        <span class="card-title"><i class="fas fa-chart-line"></i> Revenue (Last 6 Months)</span>
                    </div>
                    <div class="card-body">
                        <canvas id="revenueChart" height="100"></canvas>
                    </div>
                </div>

                <!-- Top Products -->
                <div class="card">
                    <div class="card-header">
                        <span class="card-title"><i class="fas fa-fire"></i> Top Products</span>
                    </div>
                    <div class="card-body" style="padding:0">
                        <?php if ($topProducts->num_rows > 0): ?>
                        <table class="data-table">
                            <thead><tr><th>Product</th><th>Sold</th><th>Revenue</th></tr></thead>
                            <tbody>
                            <?php while ($tp = $topProducts->fetch_assoc()): ?>
                            <tr>
                                <td style="font-weight:600;font-size:.88rem"><?= htmlspecialchars($tp['name']) ?></td>
                                <td><?= $tp['sold'] ?></td>
                                <td><?= formatPrice($tp['revenue']) ?></td>
                            </tr>
                            <?php endwhile; ?>
                            </tbody>
                        </table>
                        <?php else: ?>
                            <div style="padding:24px;text-align:center;color:var(--gray-400)">No data yet</div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Recent Orders -->
            <div class="card">
                <div class="card-header">
                    <span class="card-title"><i class="fas fa-shopping-bag"></i> Recent Orders</span>
                    <a href="orders.php" class="btn-primary btn-sm"><i class="fas fa-list"></i> View All</a>
                </div>
                <div style="overflow-x:auto">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Order #</th>
                                <th>Customer</th>
                                <th>Date</th>
                                <th>Amount</th>
                                <th>Payment</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($recentOrders->num_rows > 0): ?>
                            <?php while ($o = $recentOrders->fetch_assoc()): ?>
                            <tr>
                                <td><strong>#<?= htmlspecialchars($o['order_number']) ?></strong></td>
                                <td><?= htmlspecialchars($o['full_name']) ?></td>
                                <td><?= date('d M Y', strtotime($o['created_at'])) ?></td>
                                <td><strong><?= formatPrice($o['total']) ?></strong></td>
                                <td><span class="badge badge-<?= $o['payment_status'] ?>"><?= ucfirst($o['payment_status']) ?></span></td>
                                <td><span class="badge badge-<?= $o['order_status'] ?>"><?= ucfirst($o['order_status']) ?></span></td>
                                <td>
                                    <a href="view_order.php?id=<?= $o['id'] ?>" class="btn-info btn-sm">
                                        <i class="fas fa-eye"></i> View
                                    </a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                            <?php else: ?>
                            <tr><td colspan="7" style="text-align:center;padding:30px;color:var(--gray-400)">No orders yet</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
        <?php include 'includes/footer.php'; ?>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
const months   = <?= json_encode($months) ?>;
const revenues = <?= json_encode($revenues) ?>;
const orders   = <?= json_encode($orderCounts) ?>;

if (document.getElementById('revenueChart')) {
    new Chart(document.getElementById('revenueChart'), {
        type: 'bar',
        data: {
            labels: months,
            datasets: [
                {
                    label: 'Revenue (₹)',
                    data: revenues,
                    backgroundColor: 'rgba(79,70,229,0.2)',
                    borderColor: 'rgba(79,70,229,1)',
                    borderWidth: 2,
                    borderRadius: 6,
                    yAxisID: 'y'
                },
                {
                    label: 'Orders',
                    data: orders,
                    type: 'line',
                    borderColor: '#f59e0b',
                    backgroundColor: 'rgba(245,158,11,0.1)',
                    tension: 0.4,
                    pointRadius: 4,
                    yAxisID: 'y1'
                }
            ]
        },
        options: {
            responsive: true,
            interaction: { mode: 'index', intersect: false },
            plugins: { legend: { position: 'bottom' } },
            scales: {
                y:  { type: 'linear', display: true, position: 'left', ticks: { callback: v => '₹' + v.toLocaleString() } },
                y1: { type: 'linear', display: true, position: 'right', grid: { drawOnChartArea: false } }
            }
        }
    });
}

// Sidebar toggle on mobile
document.addEventListener('DOMContentLoaded', function() {
    const toggle = document.querySelector('.sidebar-toggle');
    if (toggle) {
        toggle.addEventListener('click', function() {
            const sb = document.getElementById('adminSidebar');
            sb.classList.toggle('collapsed');
            document.querySelector('.admin-main').style.marginLeft =
                sb.classList.contains('collapsed') ? '64px' : '260px';
        });
    }
});
</script>
