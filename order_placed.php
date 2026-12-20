<?php
declare(strict_types=1);
require_once __DIR__ . '/config/config.php';

require_customer('my_orders.php');

$orderNumber = trim((string) ($_GET['order'] ?? ''));
if ($orderNumber === '') {
    redirect('my_orders.php');
}

$stmt = db()->prepare(
    'SELECT * FROM orders WHERE order_number = ? AND user_id = ?'
);
$stmt->execute([$orderNumber, (int) $_SESSION['user_id']]);
$order = $stmt->fetch();

if (!$order) {
    set_flash('error', 'Order not found.');
    redirect('my_orders.php');
}

$itemsStmt = db()->prepare('SELECT * FROM order_items WHERE order_id = ?');
$itemsStmt->execute([(int) $order['id']]);
$items = $itemsStmt->fetchAll();

$pageTitle = 'Order Placed';
require __DIR__ . '/includes/header.php';
?>

<div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-12 sm:py-16">
    <div class="bg-white rounded-3xl border border-stone-200 p-7 sm:p-10 shadow-sm text-center">
        <div class="w-16 h-16 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center mx-auto mb-5">
            <svg class="w-9 h-9" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
            </svg>
        </div>

        <p class="text-xs font-bold uppercase tracking-widest text-emerald-700 mb-1">Thank You for Shopping!</p>
        <h1 class="text-3xl sm:text-4xl font-extrabold tracking-tight text-stone-950 mb-2">Order Placed</h1>
        <p class="text-sm text-stone-600 max-w-md mx-auto">
            Your order <strong class="text-stone-950"><?= e($order['order_number']) ?></strong> has been received and is now <strong class="text-amber-700"><?= e($order['status']) ?></strong>.
        </p>

        <!-- Details Card -->
        <div class="mt-8 text-left bg-stone-50 rounded-2xl border border-stone-200 p-5 sm:p-6 space-y-5">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs sm:text-sm pb-4 border-b border-stone-200">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-stone-400 mb-1">Shipping To</p>
                    <p class="font-bold text-stone-900"><?= e($order['customer_name']) ?></p>
                    <p class="text-stone-600"><?= e($order['address']) ?></p>
                    <p class="text-stone-600">Pincode: <span class="font-semibold"><?= e($order['pincode']) ?></span></p>
                    <p class="text-stone-600">Phone: <span class="font-semibold"><?= e($order['phone']) ?></span></p>
                </div>
                <div class="sm:text-right">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-stone-400 mb-1">Order Info</p>
                    <p class="font-bold text-stone-900"><?= e($order['order_number']) ?></p>
                    <p class="text-stone-600"><?= e(date('d M Y, h:i A', strtotime($order['created_at']))) ?></p>
                    <span class="inline-flex mt-2 px-3 py-1 rounded-full text-xs font-bold border <?= order_status_badge_class($order['status']) ?>">
                        <?= e($order['status']) ?>
                    </span>
                </div>
            </div>

            <div class="space-y-3">
                <?php foreach ($items as $item): ?>
                    <div class="flex items-center gap-3">
                        <img src="<?= e(image_url($item['product_image'])) ?>" alt="<?= e($item['product_name']) ?>" class="w-12 h-12 rounded-lg object-cover bg-stone-200 shrink-0">
                        <div class="min-w-0 flex-1">
                            <p class="text-xs sm:text-sm font-bold text-stone-900 truncate"><?= e($item['product_name']) ?></p>
                            <p class="text-[11px] text-stone-500">Qty <?= (int) $item['quantity'] ?> &times; <?= e(format_inr((float) $item['unit_price'])) ?></p>
                        </div>
                        <p class="text-sm font-bold text-stone-950 shrink-0"><?= e(format_inr((float) $item['line_total'])) ?></p>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="pt-4 border-t border-stone-200 space-y-1.5 text-sm">
                <div class="flex justify-between text-stone-600">
                    <span>Subtotal</span>
                    <span><?= e(format_inr((float) $order['subtotal'])) ?></span>
                </div>
                <div class="flex justify-between text-stone-600">
                    <span>Delivery Fee</span>
                    <span><?= (float) $order['delivery_fee'] <= 0 ? 'FREE' : e(format_inr((float) $order['delivery_fee'])) ?></span>
                </div>
                <div class="flex justify-between font-extrabold text-stone-950 text-base pt-2">
                    <span>Total</span>
                    <span><?= e(format_inr((float) $order['total'])) ?></span>
                </div>
            </div>
        </div>

        <div class="mt-8 flex flex-col sm:flex-row items-center justify-center gap-3">
            <a href="<?= e(url('my_orders.php')) ?>" class="w-full sm:w-auto px-7 py-3.5 rounded-full bg-stone-950 text-white text-sm font-bold hover:bg-brand-700 transition">
                View My Orders
            </a>
            <a href="<?= e(url('shop.php')) ?>" class="w-full sm:w-auto px-7 py-3.5 rounded-full border border-stone-300 text-stone-800 text-sm font-bold hover:bg-stone-100 transition">
                Continue Shopping
            </a>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
