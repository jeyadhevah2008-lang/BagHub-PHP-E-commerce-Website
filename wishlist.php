<?php
declare(strict_types=1);
require_once __DIR__ . '/config/config.php';

require_customer('wishlist.php');

$userId = (int) $_SESSION['user_id'];
$stmt = db()->prepare(
    'SELECT p.*, c.name AS category_name, w.created_at AS saved_at
     FROM wishlist w
     INNER JOIN products p ON p.id = w.product_id
     INNER JOIN categories c ON c.id = p.category_id
     WHERE w.user_id = ?
     ORDER BY w.created_at DESC'
);
$stmt->execute([$userId]);
$items = $stmt->fetchAll();

$pageTitle = 'My Wishlist';
$activePage = 'wishlist';
require __DIR__ . '/includes/header.php';
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12">
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-8">
        <div>
            <p class="text-xs font-bold uppercase tracking-widest text-brand-600 mb-1">Saved Items</p>
            <h1 class="text-3xl sm:text-4xl font-extrabold tracking-tight text-stone-950">My Wishlist</h1>
        </div>
        <p class="text-sm text-stone-500 font-medium"><?= count($items) ?> saved <?= count($items) === 1 ? 'bag' : 'bags' ?></p>
    </div>

    <?php if (empty($items)): ?>
        <div class="bg-white rounded-3xl border border-stone-200 p-12 sm:p-16 text-center shadow-sm">
            <div class="w-16 h-16 rounded-2xl bg-rose-50 text-rose-400 flex items-center justify-center mx-auto mb-5">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>
                </svg>
            </div>
            <h2 class="text-xl font-extrabold text-stone-900 mb-2">Your wishlist is empty</h2>
            <p class="text-sm text-stone-500 max-w-sm mx-auto mb-7">Tap the heart icon on any bag you love to save it here for later.</p>
            <a href="<?= e(url('shop.php')) ?>" class="inline-flex px-8 py-3.5 rounded-full bg-stone-950 text-white text-sm font-bold hover:bg-brand-700 transition">
                Discover Bags
            </a>
        </div>
    <?php else: ?>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 sm:gap-6">
            <?php foreach ($items as $item): ?>
                <?php
                $pid = (int) $item['id'];
                $mrp = (float) $item['price'];
                $disc = (float) $item['discount_percent'];
                $final = discounted_price($mrp, $disc);
                $stock = (int) $item['stock'];
                ?>
                <div class="bg-white rounded-2xl border border-stone-200 overflow-hidden shadow-sm flex flex-col">
                    <a href="<?= e(url('product.php?id=' . $pid)) ?>" class="relative aspect-[4/4.2] bg-stone-100 overflow-hidden block">
                        <img src="<?= e(image_url($item['image'])) ?>" alt="<?= e($item['name']) ?>" class="w-full h-full object-cover hover:scale-105 transition duration-500">
                        <?php if ($disc > 0): ?>
                            <span class="absolute top-3 left-3 px-2.5 py-1 rounded-full bg-rose-600 text-white text-[11px] font-bold">
                                -<?= rtrim(rtrim(number_format($disc, 1), '0'), '.') ?>%
                            </span>
                        <?php endif; ?>
                    </a>
                    <div class="p-4 flex-1 flex flex-col">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-brand-600 mb-1"><?= e($item['category_name']) ?></p>
                        <a href="<?= e(url('product.php?id=' . $pid)) ?>" class="text-sm font-bold text-stone-950 hover:text-brand-700 line-clamp-2 mb-2">
                            <?= e($item['name']) ?>
                        </a>
                        <div class="flex items-baseline gap-2 mb-4">
                            <span class="text-lg font-extrabold text-stone-950"><?= e(format_inr($final)) ?></span>
                            <?php if ($disc > 0): ?>
                                <span class="text-xs text-stone-400 line-through"><?= e(format_inr($mrp)) ?></span>
                            <?php endif; ?>
                        </div>

                        <div class="mt-auto space-y-2">
                            <form action="<?= e(url('wishlist_action.php')) ?>" method="post">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="move_to_cart">
                                <input type="hidden" name="product_id" value="<?= $pid ?>">
                                <button type="submit" <?= $stock <= 0 ? 'disabled' : '' ?>
                                        class="w-full h-10 rounded-full text-xs font-bold transition <?= $stock <= 0 ? 'bg-stone-200 text-stone-400 cursor-not-allowed' : 'bg-stone-950 text-white hover:bg-brand-700' ?>">
                                    <?= $stock <= 0 ? 'Out of Stock' : 'Move to Cart' ?>
                                </button>
                            </form>
                            <form action="<?= e(url('wishlist_action.php')) ?>" method="post">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="remove">
                                <input type="hidden" name="product_id" value="<?= $pid ?>">
                                <button type="submit" class="w-full h-9 rounded-full border border-stone-200 text-xs font-semibold text-stone-500 hover:text-rose-600 hover:border-rose-200 transition">
                                    Remove
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
