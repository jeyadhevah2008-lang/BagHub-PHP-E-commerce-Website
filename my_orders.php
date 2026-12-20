<?php
declare(strict_types=1);
require_once __DIR__ . '/config/config.php';

require_customer('my_orders.php');

$userId = (int) $_SESSION['user_id'];
$ordersStmt = db()->prepare(
    'SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC, id DESC'
);
$ordersStmt->execute([$userId]);
$orders = $ordersStmt->fetchAll();

// Fetch items for all orders in one prepared query
$itemsByOrder = [];
if (!empty($orders)) {
    $orderIds = array_map(static function (array $o): int {
        return (int) $o['id'];
    }, $orders);
    $placeholders = implode(',', array_fill(0, count($orderIds), '?'));
    $itemsStmt = db()->prepare("SELECT * FROM order_items WHERE order_id IN ($placeholders) ORDER BY id ASC");
    $itemsStmt->execute($orderIds);
    foreach ($itemsStmt->fetchAll() as $item) {
        $itemsByOrder[(int) $item['order_id']][] = $item;
    }
}

$pageTitle = 'My Orders';
$activePage = 'orders';
require __DIR__ . '/includes/header.php';
?>

<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12">
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-8">
        <div>
            <p class="text-xs font-bold uppercase tracking-widest text-brand-600 mb-1">Order History</p>
            <h1 class="text-3xl sm:text-4xl font-extrabold tracking-tight text-stone-950">My Orders</h1>
        </div>
        <p class="text-sm font-medium text-stone-500"><?= count($orders) ?> <?= count($orders) === 1 ? 'order' : 'orders' ?></p>
    </div>

    <?php if (empty($orders)): ?>
        <div class="bg-white rounded-3xl border border-stone-200 p-12 sm:p-16 text-center shadow-sm">
            <div class="w-16 h-16 rounded-2xl bg-stone-100 text-stone-400 flex items-center justify-center mx-auto mb-5">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                </svg>
            </div>
            <h2 class="text-xl font-extrabold text-stone-900 mb-2">No orders yet</h2>
            <p class="text-sm text-stone-500 max-w-sm mx-auto mb-7">When you place your first order, you'll be able to track its status right here.</p>
            <a href="<?= e(url('shop.php')) ?>" class="inline-flex px-8 py-3.5 rounded-full bg-stone-950 text-white text-sm font-bold hover:bg-brand-700 transition">
                Start Shopping
            </a>
        </div>
    <?php else: ?>
        <div class="space-y-6">
            <?php foreach ($orders as $order): ?>
                <?php $oid = (int) $order['id']; $items = $itemsByOrder[$oid] ?? []; ?>
                <div class="bg-white rounded-2xl border border-stone-200 overflow-hidden shadow-sm">
                    <!-- Order Header -->
                    <div class="bg-stone-50 border-b border-stone-200 px-5 sm:px-6 py-4 flex flex-wrap items-center justify-between gap-4">
                        <div class="flex flex-wrap items-center gap-x-6 gap-y-2 text-xs">
                            <div>
                                <p class="text-stone-400 font-semibold uppercase tracking-wider text-[10px]">Order Number</p>
                                <p class="font-extrabold text-stone-950"><?= e($order['order_number']) ?></p>
                            </div>
                            <div>
                                <p class="text-stone-400 font-semibold uppercase tracking-wider text-[10px]">Placed On</p>
                                <p class="font-semibold text-stone-800"><?= e(date('d M Y, h:i A', strtotime($order['created_at']))) ?></p>
                            </div>
                            <div>
                                <p class="text-stone-400 font-semibold uppercase tracking-wider text-[10px]">Total</p>
                                <p class="font-extrabold text-stone-950"><?= e(format_inr((float) $order['total'])) ?></p>
                            </div>
                        </div>

                        <span class="px-3 py-1 rounded-full text-xs font-bold border <?= order_status_badge_class($order['status']) ?>">
                            <?= e($order['status']) ?>
                        </span>
                    </div>

                    <!-- Order Items -->
                    <div class="p-5 sm:p-6 space-y-3.5">
                        <?php foreach ($items as $item): ?>
                            <div class="flex items-center gap-4">
                                <img src="<?= e(image_url($item['product_image'])) ?>" alt="<?= e($item['product_name']) ?>" class="w-16 h-16 rounded-xl object-cover bg-stone-100 shrink-0">
                                <div class="min-w-0 flex-1">
                                    <?php if (!empty($item['product_id'])): ?>
                                        <a href="<?= e(url('product.php?id=' . (int) $item['product_id'])) ?>" class="text-sm font-bold text-stone-900 hover:text-brand-700 transition truncate block">
                                            <?= e($item['product_name']) ?>
                                        </a>
                                    <?php else: ?>
                                        <p class="text-sm font-bold text-stone-900 truncate"><?= e($item['product_name']) ?></p>
                                    <?php endif; ?>
                                    <p class="text-xs text-stone-500 mt-0.5">Qty: <?= (int) $item['quantity'] ?> &times; <?= e(format_inr((float) $item['unit_price'])) ?></p>
                                </div>
                                <p class="text-sm font-extrabold text-stone-950 shrink-0"><?= e(format_inr((float) $item['line_total'])) ?></p>
                            </div>
                        <?php endforeach; ?>

                        <div class="pt-4 mt-2 border-t border-stone-100 flex flex-wrap items-center justify-between gap-2 text-xs text-stone-500">
                            <span>Ship to: <strong class="text-stone-700"><?= e($order['customer_name']) ?></strong>, <?= e($order['address']) ?> — <?= e($order['pincode']) ?></span>
                            <span>Delivery: <strong class="text-stone-800"><?= (float) $order['delivery_fee'] <= 0 ? 'FREE' : e(format_inr((float) $order['delivery_fee'])) ?></strong></span>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
