<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/config.php';
require_admin();

$allowedStatuses = ['Pending', 'Shipped', 'Delivered', 'Cancelled'];

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $orderId = (int) ($_POST['order_id'] ?? 0);
    $status = (string) ($_POST['status'] ?? '');

    if ($orderId > 0 && in_array($status, $allowedStatuses, true)) {
        $upd = db()->prepare('UPDATE orders SET status = ? WHERE id = ?');
        $upd->execute([$status, $orderId]);
        set_flash('success', 'Order status updated to ' . $status . '.');
    } else {
        set_flash('error', 'Invalid order status update.');
    }
    redirect('admin/orders.php' . (!empty($_GET['status']) ? '?status=' . urlencode((string) $_GET['status']) : ''));
}

$statusFilter = (string) ($_GET['status'] ?? '');
$params = [];
$sql = 'SELECT o.*, COUNT(oi.id) AS item_count
        FROM orders o
        LEFT JOIN order_items oi ON oi.order_id = o.id';

if (in_array($statusFilter, $allowedStatuses, true)) {
    $sql .= ' WHERE o.status = ?';
    $params[] = $statusFilter;
} else {
    $statusFilter = '';
}

$sql .= ' GROUP BY o.id ORDER BY o.created_at DESC, o.id DESC';
$stmt = db()->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll();

$adminPageTitle = 'Orders';
$adminActive = 'orders';
$heading = 'Manage Orders';
require __DIR__ . '/includes/header.php';
?>

<!-- Status Filter Pills -->
<div class="flex items-center gap-2 overflow-x-auto pb-4 mb-5">
    <a href="<?= e(url('admin/orders.php')) ?>" class="shrink-0 px-4 py-2 rounded-full text-xs font-bold border transition <?= $statusFilter === '' ? 'bg-stone-950 text-white border-stone-950' : 'bg-white text-stone-600 border-stone-200 hover:border-stone-400' ?>">All Orders</a>
    <?php foreach ($allowedStatuses as $st): ?>
        <a href="<?= e(url('admin/orders.php?status=' . urlencode($st))) ?>" class="shrink-0 px-4 py-2 rounded-full text-xs font-bold border transition <?= $statusFilter === $st ? 'bg-stone-950 text-white border-stone-950' : 'bg-white text-stone-600 border-stone-200 hover:border-stone-400' ?>">
            <?= e($st) ?>
        </a>
    <?php endforeach; ?>
</div>

<div class="bg-white rounded-2xl border border-stone-200 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-stone-50 text-[11px] font-bold uppercase tracking-wider text-stone-500">
                <tr>
                    <th class="px-5 py-3.5">Order</th>
                    <th class="px-5 py-3.5">Customer</th>
                    <th class="px-5 py-3.5">Items</th>
                    <th class="px-5 py-3.5">Total</th>
                    <th class="px-5 py-3.5">Status</th>
                    <th class="px-5 py-3.5 text-right">Details</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-100">
                <?php if (empty($orders)): ?>
                    <tr>
                        <td colspan="6" class="px-5 py-12 text-center text-stone-400">No orders match this filter.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($orders as $order): ?>
                        <tr class="hover:bg-stone-50 transition">
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <span class="font-bold text-stone-950"><?= e($order['order_number']) ?></span>
                                <span class="block text-[11px] text-stone-400"><?= e(date('d M Y, h:i A', strtotime($order['created_at']))) ?></span>
                            </td>
                            <td class="px-5 py-3.5">
                                <p class="font-semibold text-stone-900"><?= e($order['customer_name']) ?></p>
                                <p class="text-[11px] text-stone-400"><?= e($order['phone']) ?> &bull; <?= e($order['pincode']) ?></p>
                            </td>
                            <td class="px-5 py-3.5 font-semibold text-stone-700 whitespace-nowrap"><?= (int) $order['item_count'] ?></td>
                            <td class="px-5 py-3.5 font-extrabold text-stone-950 whitespace-nowrap"><?= e(format_inr((float) $order['total'])) ?></td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <form method="post" class="inline-flex items-center gap-2">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">
                                    <select name="status" onchange="this.form.submit()" class="h-8 px-2.5 rounded-full border text-xs font-bold cursor-pointer focus:outline-none <?= order_status_badge_class($order['status']) ?>">
                                        <?php foreach ($allowedStatuses as $st): ?>
                                            <option value="<?= e($st) ?>" <?= $order['status'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </form>
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                <a href="<?= e(url('admin/order_view.php?id=' . (int) $order['id'])) ?>" class="px-3 py-1.5 rounded-lg bg-stone-100 text-stone-800 text-xs font-bold hover:bg-stone-200 transition">View Items</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
