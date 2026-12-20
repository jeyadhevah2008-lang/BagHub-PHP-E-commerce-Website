<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/config.php';
require_admin();

$adminPageTitle = 'Dashboard';
$adminActive = 'dashboard';
$heading = 'Dashboard Overview';

// KPI Queries (all PDO prepared statements)
$kpiProducts = db()->prepare('SELECT COUNT(*) FROM products');
$kpiProducts->execute();
$totalProducts = (int) $kpiProducts->fetchColumn();

$kpiOrders = db()->prepare('SELECT COUNT(*) FROM orders');
$kpiOrders->execute();
$totalOrders = (int) $kpiOrders->fetchColumn();

$kpiCustomers = db()->prepare('SELECT COUNT(*) FROM users');
$kpiCustomers->execute();
$totalCustomers = (int) $kpiCustomers->fetchColumn();

$kpiSales = db()->prepare('SELECT COALESCE(SUM(total), 0) FROM orders WHERE status != ?');
$kpiSales->execute(['Cancelled']);
$totalSales = (float) $kpiSales->fetchColumn();

$pendingStmt = db()->prepare('SELECT COUNT(*) FROM orders WHERE status = ?');
$pendingStmt->execute(['Pending']);
$pendingOrders = (int) $pendingStmt->fetchColumn();

// Recent orders
$recentStmt = db()->prepare(
    'SELECT id, order_number, customer_name, total, status, created_at
     FROM orders
     ORDER BY created_at DESC, id DESC
     LIMIT 6'
);
$recentStmt->execute();
$recentOrders = $recentStmt->fetchAll();

// Low stock products
$lowStockStmt = db()->prepare(
    'SELECT p.id, p.name, p.stock, p.image, c.name AS category_name
     FROM products p
     INNER JOIN categories c ON c.id = p.category_id
     WHERE p.stock <= 6
     ORDER BY p.stock ASC, p.id ASC
     LIMIT 5'
);
$lowStockStmt->execute();
$lowStock = $lowStockStmt->fetchAll();

$categories = fetch_categories();

require __DIR__ . '/includes/header.php';
?>

<!-- KPI Cards -->
<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-5 mb-8">
    <div class="bg-white rounded-2xl border border-stone-200 p-5 shadow-sm">
        <div class="flex items-center justify-between mb-3">
            <span class="text-xs font-bold uppercase tracking-wider text-stone-500">Total Sales</span>
            <span class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-700 flex items-center justify-center">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"/>
                </svg>
            </span>
        </div>
        <p class="text-2xl sm:text-3xl font-extrabold text-stone-950"><?= e(format_inr($totalSales)) ?></p>
        <p class="text-[11px] text-stone-500 mt-1">Excludes cancelled orders</p>
    </div>

    <div class="bg-white rounded-2xl border border-stone-200 p-5 shadow-sm">
        <div class="flex items-center justify-between mb-3">
            <span class="text-xs font-bold uppercase tracking-wider text-stone-500">Total Orders</span>
            <span class="w-9 h-9 rounded-xl bg-blue-50 text-blue-700 flex items-center justify-center">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2"/>
                </svg>
            </span>
        </div>
        <p class="text-2xl sm:text-3xl font-extrabold text-stone-950"><?= $totalOrders ?></p>
        <p class="text-[11px] text-amber-700 font-semibold mt-1"><?= $pendingOrders ?> pending fulfillment</p>
    </div>

    <div class="bg-white rounded-2xl border border-stone-200 p-5 shadow-sm">
        <div class="flex items-center justify-between mb-3">
            <span class="text-xs font-bold uppercase tracking-wider text-stone-500">Total Products</span>
            <span class="w-9 h-9 rounded-xl bg-amber-50 text-brand-700 flex items-center justify-center">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
                </svg>
            </span>
        </div>
        <p class="text-2xl sm:text-3xl font-extrabold text-stone-950"><?= $totalProducts ?></p>
        <p class="text-[11px] text-stone-500 mt-1">Across <?= count($categories) ?> categories</p>
    </div>

    <div class="bg-white rounded-2xl border border-stone-200 p-5 shadow-sm">
        <div class="flex items-center justify-between mb-3">
            <span class="text-xs font-bold uppercase tracking-wider text-stone-500">Total Customers</span>
            <span class="w-9 h-9 rounded-xl bg-violet-50 text-violet-700 flex items-center justify-center">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857"/>
                </svg>
            </span>
        </div>
        <p class="text-2xl sm:text-3xl font-extrabold text-stone-950"><?= $totalCustomers ?></p>
        <p class="text-[11px] text-stone-500 mt-1">Registered accounts</p>
    </div>
</div>

<!-- Main Grid -->
<div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
    <!-- Recent Orders -->
    <div class="xl:col-span-2 bg-white rounded-2xl border border-stone-200 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-stone-200 flex items-center justify-between">
            <h2 class="text-base font-extrabold text-stone-950">Recent Orders</h2>
            <a href="<?= e(url('admin/orders.php')) ?>" class="text-xs font-bold text-brand-700 hover:underline">Manage All →</a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-stone-50 text-[11px] font-bold uppercase tracking-wider text-stone-500">
                    <tr>
                        <th class="px-6 py-3">Order</th>
                        <th class="px-6 py-3">Customer</th>
                        <th class="px-6 py-3">Total</th>
                        <th class="px-6 py-3">Status</th>
                        <th class="px-6 py-3 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    <?php if (empty($recentOrders)): ?>
                        <tr>
                            <td colspan="5" class="px-6 py-10 text-center text-stone-400">No orders placed yet.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($recentOrders as $order): ?>
                            <tr class="hover:bg-stone-50 transition">
                                <td class="px-6 py-3.5 font-bold text-stone-950 whitespace-nowrap">
                                    <?= e($order['order_number']) ?>
                                    <span class="block text-[11px] font-normal text-stone-400"><?= e(date('d M Y', strtotime($order['created_at']))) ?></span>
                                </td>
                                <td class="px-6 py-3.5 font-medium text-stone-700 whitespace-nowrap"><?= e($order['customer_name']) ?></td>
                                <td class="px-6 py-3.5 font-bold text-stone-950 whitespace-nowrap"><?= e(format_inr((float) $order['total'])) ?></td>
                                <td class="px-6 py-3.5 whitespace-nowrap">
                                    <span class="px-2.5 py-1 rounded-full text-[11px] font-bold border <?= order_status_badge_class($order['status']) ?>">
                                        <?= e($order['status']) ?>
                                    </span>
                                </td>
                                <td class="px-6 py-3.5 text-right whitespace-nowrap">
                                    <a href="<?= e(url('admin/order_view.php?id=' . (int) $order['id'])) ?>" class="text-xs font-bold text-brand-700 hover:underline">View</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Side Widgets -->
    <div class="space-y-6">
        <!-- Low Stock Alert -->
        <div class="bg-white rounded-2xl border border-stone-200 p-5 shadow-sm">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-base font-extrabold text-stone-950">Low Stock Alerts</h2>
                <a href="<?= e(url('admin/products.php')) ?>" class="text-xs font-bold text-brand-700 hover:underline">Products</a>
            </div>
            <?php if (empty($lowStock)): ?>
                <p class="text-xs text-stone-500">All products are well stocked.</p>
            <?php else: ?>
                <div class="space-y-3">
                    <?php foreach ($lowStock as $ls): ?>
                        <a href="<?= e(url('admin/product_form.php?id=' . (int) $ls['id'])) ?>" class="flex items-center gap-3 p-2 -mx-2 rounded-xl hover:bg-stone-50 transition">
                            <img src="<?= e(image_url($ls['image'])) ?>" alt="<?= e($ls['name']) ?>" class="w-11 h-11 rounded-lg object-cover bg-stone-100 shrink-0">
                            <div class="min-w-0 flex-1">
                                <p class="text-xs font-bold text-stone-900 truncate"><?= e($ls['name']) ?></p>
                                <p class="text-[11px] text-stone-400"><?= e($ls['category_name']) ?></p>
                            </div>
                            <span class="px-2 py-0.5 rounded-full text-[11px] font-bold <?= (int) $ls['stock'] <= 0 ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-800' ?>">
                                <?= (int) $ls['stock'] ?> left
                            </span>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Quick Actions -->
        <div class="bg-stone-950 text-white rounded-2xl p-5 shadow-sm space-y-3">
            <h2 class="text-sm font-extrabold uppercase tracking-wider text-amber-300">Quick Actions</h2>
            <a href="<?= e(url('admin/product_form.php')) ?>" class="block w-full text-center py-2.5 rounded-full bg-amber-300 text-stone-950 text-xs font-extrabold hover:bg-amber-200 transition">
                + Add New Bag
            </a>
            <a href="<?= e(url('admin/categories.php')) ?>" class="block w-full text-center py-2.5 rounded-full border border-stone-700 text-white text-xs font-bold hover:bg-stone-800 transition">
                Manage Categories
            </a>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
