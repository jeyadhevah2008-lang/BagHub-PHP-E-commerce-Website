<?php
declare(strict_types=1);
require_once __DIR__ . '/config/config.php';

$productId = (int) ($_GET['id'] ?? 0);
if ($productId <= 0) {
    redirect('shop.php');
}

$stmt = db()->prepare(
    'SELECT p.*, c.name AS category_name, c.slug AS category_slug
     FROM products p
     INNER JOIN categories c ON c.id = p.category_id
     WHERE p.id = ?'
);
$stmt->execute([$productId]);
$product = $stmt->fetch();

if (!$product) {
    http_response_code(404);
    $pageTitle = 'Product Not Found';
    require __DIR__ . '/includes/header.php';
    echo '<div class="max-w-xl mx-auto px-4 py-24 text-center">'
        . '<h1 class="text-3xl font-extrabold mb-3">Bag Not Found</h1>'
        . '<p class="text-stone-500 mb-6">This product may have been removed or the link is incorrect.</p>'
        . '<a href="' . e(url('shop.php')) . '" class="inline-flex px-6 py-3 rounded-full bg-stone-950 text-white text-sm font-bold hover:bg-brand-700 transition">Back to Shop</a>'
        . '</div>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

$price = (float) $product['price'];
$discount = (float) $product['discount_percent'];
$finalPrice = discounted_price($price, $discount);
$stock = (int) $product['stock'];
$savings = round($price - $finalPrice, 2);

$wishlistedIds = wishlist_product_ids();
$inWishlist = in_array($productId, $wishlistedIds, true);

// Related products
$relStmt = db()->prepare(
    'SELECT p.*, c.name AS category_name
     FROM products p
     INNER JOIN categories c ON c.id = p.category_id
     WHERE p.category_id = ? AND p.id != ?
     ORDER BY p.is_best_seller DESC, p.id DESC
     LIMIT 4'
);
$relStmt->execute([(int) $product['category_id'], $productId]);
$related = $relStmt->fetchAll();

$pageTitle = $product['name'];
$activePage = 'shop';
require __DIR__ . '/includes/header.php';
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12">
    <!-- Breadcrumbs -->
    <nav class="text-xs font-medium text-stone-500 mb-6 flex items-center flex-wrap gap-2">
        <a href="<?= e(url('index.php')) ?>" class="hover:text-stone-900">Home</a>
        <span>/</span>
        <a href="<?= e(url('shop.php')) ?>" class="hover:text-stone-900">Shop</a>
        <span>/</span>
        <a href="<?= e(url('shop.php?category=' . urlencode($product['category_slug']))) ?>" class="hover:text-stone-900">
            <?= e($product['category_name']) ?>
        </a>
        <span>/</span>
        <span class="text-stone-900 font-semibold truncate"><?= e($product['name']) ?></span>
    </nav>

    <!-- Product Detail Card -->
    <div class="bg-white rounded-3xl border border-stone-200 overflow-hidden shadow-sm grid grid-cols-1 lg:grid-cols-2">
        <!-- Image -->
        <div class="relative bg-stone-100 aspect-square lg:aspect-auto lg:min-h-[520px]">
            <img
                src="<?= e(image_url($product['image'])) ?>"
                alt="<?= e($product['name']) ?>"
                class="w-full h-full object-cover"
            >
            <?php if ($discount > 0): ?>
                <span class="absolute top-5 left-5 px-3.5 py-1.5 rounded-full bg-rose-600 text-white text-xs font-extrabold tracking-wide shadow">
                    <?= rtrim(rtrim(number_format($discount, 1), '0'), '.') ?>% OFF
                </span>
            <?php endif; ?>
        </div>

        <!-- Info -->
        <div class="p-6 sm:p-10 lg:p-12 flex flex-col justify-center">
            <div class="flex items-center flex-wrap gap-2 mb-3">
                <a href="<?= e(url('shop.php?category=' . urlencode($product['category_slug']))) ?>" class="px-3 py-1 rounded-full bg-amber-50 text-brand-700 text-xs font-bold uppercase tracking-wider">
                    <?= e($product['category_name']) ?>
                </a>
                <?php if (!empty($product['is_best_seller'])): ?>
                    <span class="px-3 py-1 rounded-full bg-stone-950 text-amber-300 text-xs font-bold uppercase tracking-wider">
                        Best Seller
                    </span>
                <?php endif; ?>
            </div>

            <h1 class="text-2xl sm:text-3xl lg:text-4xl font-extrabold tracking-tight text-stone-950 leading-tight mb-4">
                <?= e($product['name']) ?>
            </h1>

            <!-- Pricing -->
            <div class="flex items-baseline flex-wrap gap-3 mb-4">
                <span class="text-3xl sm:text-4xl font-extrabold text-stone-950"><?= e(format_inr($finalPrice)) ?></span>
                <?php if ($discount > 0): ?>
                    <span class="text-lg text-stone-400 line-through font-semibold"><?= e(format_inr($price)) ?></span>
                    <span class="text-xs font-bold text-emerald-700 bg-emerald-50 border border-emerald-200 px-2.5 py-1 rounded-full">
                        Save <?= e(format_inr($savings)) ?>
                    </span>
                <?php endif; ?>
            </div>

            <!-- Stock Status -->
            <div class="mb-6">
                <?php if ($stock > 5): ?>
                    <span class="inline-flex items-center gap-2 text-xs font-bold text-emerald-700 bg-emerald-50 border border-emerald-200 px-3 py-1.5 rounded-full">
                        <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                        In Stock (<?= $stock ?> available)
                    </span>
                <?php elseif ($stock > 0): ?>
                    <span class="inline-flex items-center gap-2 text-xs font-bold text-amber-700 bg-amber-50 border border-amber-200 px-3 py-1.5 rounded-full">
                        <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                        Low Stock — Only <?= $stock ?> left
                    </span>
                <?php else: ?>
                    <span class="inline-flex items-center gap-2 text-xs font-bold text-rose-700 bg-rose-50 border border-rose-200 px-3 py-1.5 rounded-full">
                        <span class="w-2 h-2 rounded-full bg-rose-500"></span>
                        Out of Stock
                    </span>
                <?php endif; ?>
            </div>

            <p class="text-sm sm:text-base text-stone-600 leading-relaxed mb-8">
                <?= nl2br(e($product['description'])) ?>
            </p>

            <!-- Quantity & Actions -->
            <div class="space-y-4">
                <form action="<?= e(url('cart_action.php')) ?>" method="post" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="product_id" value="<?= $productId ?>">

                    <!-- Quantity Picker -->
                    <div class="flex items-center justify-between sm:justify-start border border-stone-300 rounded-full bg-stone-50 h-12 px-1 shrink-0">
                        <button type="button" onclick="adjustQty(-1)" class="w-10 h-10 rounded-full hover:bg-stone-200 text-stone-700 font-bold text-lg flex items-center justify-center transition" <?= $stock <= 0 ? 'disabled' : '' ?>>−</button>
                        <input
                            id="qtyInput"
                            type="number"
                            name="quantity"
                            value="1"
                            min="1"
                            max="<?= max(1, $stock) ?>"
                            class="w-12 text-center bg-transparent text-sm font-bold text-stone-950 focus:outline-none"
                            <?= $stock <= 0 ? 'disabled' : '' ?>
                        >
                        <button type="button" onclick="adjustQty(1)" class="w-10 h-10 rounded-full hover:bg-stone-200 text-stone-700 font-bold text-lg flex items-center justify-center transition" <?= $stock <= 0 ? 'disabled' : '' ?>>+</button>
                    </div>

                    <button
                        type="submit"
                        <?= $stock <= 0 ? 'disabled' : '' ?>
                        class="flex-1 h-12 px-8 rounded-full text-sm font-bold transition shadow-sm flex items-center justify-center gap-2 <?= $stock <= 0 ? 'bg-stone-200 text-stone-400 cursor-not-allowed' : 'bg-stone-950 text-white hover:bg-brand-700' ?>"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17"/>
                        </svg>
                        <?= $stock <= 0 ? 'Out of Stock' : 'Add to Cart' ?>
                    </button>
                </form>

                <!-- Add to Wishlist -->
                <form action="<?= e(url('wishlist_action.php')) ?>" method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="toggle">
                    <input type="hidden" name="product_id" value="<?= $productId ?>">
                    <button
                        type="submit"
                        class="w-full h-12 px-6 rounded-full border text-sm font-bold transition flex items-center justify-center gap-2 <?= $inWishlist ? 'border-rose-300 bg-rose-50 text-rose-600 hover:bg-rose-100' : 'border-stone-300 text-stone-800 hover:border-stone-900 hover:bg-stone-50' ?>"
                    >
                        <svg class="w-4 h-4" fill="<?= $inWishlist ? 'currentColor' : 'none' ?>" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>
                        </svg>
                        <?= $inWishlist ? 'Saved in Wishlist' : 'Add to Wishlist' ?>
                    </button>
                </form>
            </div>

            <!-- Delivery info -->
            <div class="mt-8 pt-6 border-t border-stone-200 grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs text-stone-600">
                <div class="flex items-center gap-2.5">
                    <span class="w-8 h-8 rounded-lg bg-stone-100 flex items-center justify-center text-stone-700 shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                        </svg>
                    </span>
                    <span>Free shipping above ₹999</span>
                </div>
                <div class="flex items-center gap-2.5">
                    <span class="w-8 h-8 rounded-lg bg-stone-100 flex items-center justify-center text-stone-700 shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </span>
                    <span>Dispatches within 24 hours</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Related Bags -->
    <?php if (!empty($related)): ?>
        <section class="mt-16">
            <h2 class="text-2xl font-extrabold tracking-tight text-stone-950 mb-6">You May Also Like</h2>
            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4 sm:gap-6">
                <?php foreach ($related as $product): ?>
                    <?php include __DIR__ . '/includes/product_card.php'; ?>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>
</div>

<script>
    function adjustQty(delta) {
        const input = document.getElementById('qtyInput');
        if (!input || input.disabled) return;
        const max = parseInt(input.max, 10) || 1;
        const min = parseInt(input.min, 10) || 1;
        let val = parseInt(input.value, 10) || 1;
        val = Math.min(max, Math.max(min, val + delta));
        input.value = val;
    }
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
