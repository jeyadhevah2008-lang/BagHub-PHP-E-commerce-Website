<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/config.php';
require_admin();

$allowedStatuses = ['Pending', 'Shipped', 'Delivered', 'Cancelled'];
$orderId = (int) ($_GET['id'] ?? $_POST['order_id'] ?? 0);

if ($orderId <= 0) {
    redirect('admin/orders.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $newStatus = (string) ($_POST['status'] ?? '');
    if (in_array($newStatus, $allowedStatuses, true)) {
        $upd = db()->prepare('UPDATE orders SET status = ? WHERE id = ?');
        $upd->execute([$newStatus, $orderId]);
        set_flash('success', 'Order status updated to ' . $newStatus . '.');
    } else {
        set_flash('error', 'Invalid status selected.');
    }
    redirect('admin/order_view.php?id=' . $orderId);
}

$stmt = db()->prepare(
    'SELECT o.*, u.email AS account_email
     FROM orders o
     INNER JOIN users u ON u.id = o.user_id
     WHERE o.id = ?'
);
$stmt->execute([$orderId]);
$order = $stmt->fetch();

if (!$order) {
    set_flash('error', 'Order not found.');
    redirect('admin/orders.php');
}

$itemsStmt = db()->prepare('SELECT * FROM order_items WHERE order_id = ? ORDER BY id ASC');
$itemsStmt->execute([$orderId]);
$items = $itemsStmt->fetchAll();

$adminPageTitle = 'Order ' . $order['order_number'];
$adminActive = 'orders';
$heading = 'Order ' . $order['order_number'];
require __DIR__ . '/includes/header.php';
?>

<div class="mb-5">
    <a href="<?= e(url('admin/orders.php')) ?>" class="text-xs font-bold text-stone-500 hover:text-stone-900">← Back to Orders</a>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
    <!-- Items List -->
    <div class="lg:col-span-2 bg-white rounded-2xl border border-stone-200 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-stone-200 flex items-center justify-between">
            <h2 class="text-base font-extrabold text-stone-950">Ordered Items (<?= count($items) ?>)</h2>
            <span class="px-3 py-1 rounded-full text-xs font-bold border <?= order_status_badge_class($order['status']) ?>">
                <?= e($order['status']) ?>
            </span>
        </div>

        <div class="divide-y divide-stone-100">
            <?php foreach ($items as $item): ?>
                <div class="p-5 flex items-center gap-4">
                    <img src="<?= e(image_url($item['product_image'])) ?>" alt="<?= e($item['product_name']) ?>" class="w-16 h-16 rounded-xl object-cover bg-stone-100 shrink-0">
                    <div class="min-w-0 flex-1">
                        <p class="font-bold text-stone-950 text-sm"><?= e($item['product_name']) ?></p>
                        <p class="text-xs text-stone-500 mt-0.5">
                            Unit Price: <?= e(format_inr((float) $item['unit_price'])) ?> &bull; Qty: <?= (int) $item['quantity'] ?>
                        </p>
                    </div>
                    <p class="text-base font-extrabold text-stone-950 shrink-0"><?= e(format_inr((float) $item['line_total'])) ?></p>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="bg-stone-50 border-t border-stone-200 p-5 space-y-2 text-sm">
            <div class="flex justify-between text-stone-600">
                <span>Subtotal</span>
                <span class="font-semibold text-stone-900"><?= e(format_inr((float) $order['subtotal'])) ?></span>
            </div>
            <div class="flex justify-between text-stone-600">
                <span>Delivery Fee</span>
                <span class="font-semibold text-stone-900"><?= (float) $order['delivery_fee'] <= 0 ? 'FREE' : e(format_inr((float) $order['delivery_fee'])) ?></span>
            </div>
            <div class="flex justify-between text-base font-extrabold text-stone-950 pt-2 border-t border-stone-200">
                <span>Grand Total</span>
                <span><?= e(format_inr((float) $order['total'])) ?></span>
            </div>
        </div>
    </div>

    <!-- Right Panel: Status & Customer -->
    <div class="space-y-6">
        <div class="bg-white rounded-2xl border border-stone-200 p-6 shadow-sm">
            <h2 class="text-sm font-extrabold uppercase tracking-wider text-stone-700 mb-3">Update Status</h2>
            <form method="post" class="space-y-3">
                <?= csrf_field() ?>
                <input type="hidden" name="order_id" value="<?= $orderId ?>">
                <select name="status" class="w-full h-11 px-3.5 rounded-xl border border-stone-300 bg-white text-sm font-semibold focus:border-stone-900 focus:outline-none">
                    <?php foreach ($allowedStatuses as $st): ?>
                        <option value="<?= e($st) ?>" <?= $order['status'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="w-full h-11 rounded-full bg-stone-950 text-white text-xs font-bold hover:bg-brand-700 transition">
                    Save Status
                </button>
            </form>
        </div>

        <div class="bg-white rounded-2xl border border-stone-200 p-6 shadow-sm space-y-3 text-sm">
            <h2 class="text-sm font-extrabold uppercase tracking-wider text-stone-700">Shipping Information</h2>
            <div>
                <p class="font-bold text-stone-950"><?= e($order['customer_name']) ?></p>
                <p class="text-xs text-stone-500"><?= e($order['account_email']) ?></p>
            </div>
            <p class="text-stone-600 text-xs leading-relaxed"><?= e($order['address']) ?></p>
            <div class="text-xs text-stone-600 pt-2 border-t border-stone-100 space-y-1">
                <p><strong class="text-stone-800">Phone:</strong> <?= e($order['phone']) ?></p>
                <p><strong class="text-stone-800">Pincode:</strong> <?= e($order['pincode']) ?></p>
                <p><strong class="text-stone-800">Placed:</strong> <?= e(date('d M Y, h:i A', strtotime($order['created_at']))) ?></p>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
