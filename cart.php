<?php
declare(strict_types=1);
require_once __DIR__ . '/config/config.php';

$cart = get_cart_summary();
$items = $cart['items'];
$subtotal = $cart['subtotal'];
$fee = $cart['delivery_fee'];
$total = $cart['total'];
$savings = $cart['savings'];
$amountForFreeDelivery = max(0.0, (FREE_DELIVERY_THRESHOLD + 1) - $subtotal);

$pageTitle = 'Shopping Cart';
$activePage = 'cart';
require __DIR__ . '/includes/header.php';
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12">
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-8">
        <div>
            <p class="text-xs font-bold uppercase tracking-widest text-brand-600 mb-1">BagHub</p>
            <h1 class="text-3xl sm:text-4xl font-extrabold tracking-tight text-stone-950">Shopping Cart</h1>
        </div>
        <?php if (!empty($items)): ?>
            <form action="<?= e(url('cart_action.php')) ?>" method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="clear">
                <button type="submit" class="text-xs font-bold text-rose-600 hover:underline">Clear Cart</button>
            </form>
        <?php endif; ?>
    </div>

    <?php if (empty($items)): ?>
        <div class="bg-white rounded-3xl border border-stone-200 p-12 sm:p-16 text-center shadow-sm">
            <div class="w-16 h-16 rounded-2xl bg-stone-100 text-stone-400 flex items-center justify-center mx-auto mb-5">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17"/>
                </svg>
            </div>
            <h2 class="text-xl font-extrabold text-stone-900 mb-2">Your cart is empty</h2>
            <p class="text-sm text-stone-500 max-w-sm mx-auto mb-7">Looks like you haven't added any bags yet. Explore our collection and find your perfect carry.</p>
            <a href="<?= e(url('shop.php')) ?>" class="inline-flex px-8 py-3.5 rounded-full bg-stone-950 text-white text-sm font-bold hover:bg-brand-700 transition">
                Browse Bags
            </a>
        </div>
    <?php else: ?>
        <!-- Free Delivery Progress Banner -->
        <div class="mb-6 rounded-2xl border px-5 py-3.5 text-sm font-medium flex items-center justify-between gap-4 <?= $fee <= 0 ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-amber-50 border-amber-200 text-amber-900' ?>">
            <?php if ($fee <= 0): ?>
                <span>🎉 Awesome! You've unlocked <strong>FREE delivery</strong> on this order.</span>
            <?php else: ?>
                <span>Add <strong><?= e(format_inr($amountForFreeDelivery)) ?></strong> more to unlock <strong>FREE delivery</strong> (free above ₹999).</span>
            <?php endif; ?>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 items-start">
            <!-- Cart Items -->
            <div class="lg:col-span-2 space-y-4">
                <?php foreach ($items as $item): ?>
                    <div class="bg-white rounded-2xl border border-stone-200 p-4 sm:p-5 flex gap-4 sm:gap-5 shadow-sm">
                        <a href="<?= e(url('product.php?id=' . $item['product_id'])) ?>" class="w-24 h-24 sm:w-28 sm:h-28 rounded-xl overflow-hidden bg-stone-100 shrink-0">
                            <img src="<?= e(image_url($item['image'])) ?>" alt="<?= e($item['name']) ?>" class="w-full h-full object-cover">
                        </a>

                        <div class="flex-1 min-w-0 flex flex-col justify-between">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="text-[11px] font-bold uppercase tracking-wider text-brand-600"><?= e($item['category_name']) ?></p>
                                    <a href="<?= e(url('product.php?id=' . $item['product_id'])) ?>" class="text-sm sm:text-base font-bold text-stone-950 hover:text-brand-700 transition line-clamp-2">
                                        <?= e($item['name']) ?>
                                    </a>
                                    <div class="flex items-baseline gap-2 mt-1">
                                        <span class="text-sm font-bold text-stone-900"><?= e(format_inr($item['unit_price'])) ?></span>
                                        <?php if ($item['discount_percent'] > 0): ?>
                                            <span class="text-xs text-stone-400 line-through"><?= e(format_inr($item['mrp'])) ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <form action="<?= e(url('cart_action.php')) ?>" method="post">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="remove">
                                    <input type="hidden" name="product_id" value="<?= $item['product_id'] ?>">
                                    <button type="submit" title="Remove item" class="p-1.5 rounded-lg text-stone-400 hover:text-rose-600 hover:bg-rose-50 transition">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                        </svg>
                                    </button>
                                </form>
                            </div>

                            <div class="flex flex-wrap items-center justify-between gap-3 mt-4 pt-3 border-t border-stone-100">
                                <!-- Quantity Form -->
                                <form action="<?= e(url('cart_action.php')) ?>" method="post" class="flex items-center gap-2">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="update">
                                    <input type="hidden" name="product_id" value="<?= $item['product_id'] ?>">
                                    <div class="flex items-center border border-stone-300 rounded-full bg-stone-50 h-9 px-0.5">
                                        <button type="submit" name="quantity" value="<?= $item['quantity'] - 1 ?>" class="w-8 h-8 rounded-full hover:bg-stone-200 font-bold text-stone-700">−</button>
                                        <span class="w-8 text-center text-xs font-bold text-stone-950"><?= $item['quantity'] ?></span>
                                        <button type="submit" name="quantity" value="<?= min($item['stock'], $item['quantity'] + 1) ?>" class="w-8 h-8 rounded-full hover:bg-stone-200 font-bold text-stone-700" <?= $item['quantity'] >= $item['stock'] ? 'disabled' : '' ?>>+</button>
                                    </div>
                                    <span class="text-[11px] text-stone-400 hidden sm:inline">Max <?= $item['stock'] ?></span>
                                </form>

                                <p class="text-base font-extrabold text-stone-950"><?= e(format_inr($item['line_total'])) ?></p>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Order Summary -->
            <aside class="bg-white rounded-3xl border border-stone-200 p-6 sm:p-7 shadow-sm lg:sticky lg:top-24">
                <h2 class="text-lg font-extrabold text-stone-950 mb-5">Order Summary</h2>

                <div class="space-y-3 text-sm pb-5 border-b border-stone-200">
                    <div class="flex justify-between text-stone-600">
                        <span>Subtotal</span>
                        <span class="font-semibold text-stone-900"><?= e(format_inr($subtotal)) ?></span>
                    </div>
                    <?php if ($savings > 0): ?>
                        <div class="flex justify-between text-emerald-700">
                            <span>You Save</span>
                            <span class="font-semibold">−<?= e(format_inr($savings)) ?></span>
                        </div>
                    <?php endif; ?>
                    <div class="flex justify-between text-stone-600">
                        <span>Delivery Fee</span>
                        <?php if ($fee <= 0): ?>
                            <span class="font-bold text-emerald-700">FREE</span>
                        <?php else: ?>
                            <span class="font-semibold text-stone-900"><?= e(format_inr($fee)) ?></span>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="flex justify-between items-baseline py-5">
                    <span class="text-base font-bold text-stone-900">Total</span>
                    <span class="text-2xl font-extrabold text-stone-950"><?= e(format_inr($total)) ?></span>
                </div>

                <a href="<?= e(url('checkout.php')) ?>" class="w-full h-12 rounded-full bg-stone-950 text-white text-sm font-bold hover:bg-brand-700 transition flex items-center justify-center gap-2 shadow-sm">
                    Proceed to Checkout
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
                    </svg>
                </a>

                <a href="<?= e(url('shop.php')) ?>" class="block text-center text-xs font-semibold text-stone-500 hover:text-stone-900 mt-4">
                    ← Continue Shopping
                </a>
            </aside>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
