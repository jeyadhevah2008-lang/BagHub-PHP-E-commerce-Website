<?php
declare(strict_types=1);
require_once __DIR__ . '/config/config.php';

$pageTitle = 'Home';
$activePage = 'home';

$categories = fetch_categories();
$wishlistedIds = wishlist_product_ids();

// Fetch Best Sellers (limit 8)
$bestSellerStmt = db()->prepare(
    'SELECT p.*, c.name AS category_name
     FROM products p
     INNER JOIN categories c ON c.id = p.category_id
     WHERE p.is_best_seller = 1
     ORDER BY p.created_at DESC
     LIMIT 8'
);
$bestSellerStmt->execute();
$bestSellers = $bestSellerStmt->fetchAll();

// Fetch New Arrivals (limit 4)
$newArrivalsStmt = db()->prepare(
    'SELECT p.*, c.name AS category_name
     FROM products p
     INNER JOIN categories c ON c.id = p.category_id
     ORDER BY p.created_at DESC, p.id DESC
     LIMIT 4'
);
$newArrivalsStmt->execute();
$newArrivals = $newArrivalsStmt->fetchAll();

require __DIR__ . '/includes/header.php';
?>

<!-- Hero Banner -->
<section class="relative bg-stone-950 text-white overflow-hidden">
    <div class="absolute inset-0">
        <img
            src="https://images.unsplash.com/photo-1473188588951-666fce8e7c68?auto=format&fit=crop&w=1400&q=80"
            alt="BagHub handcrafted leather bags"
            class="w-full h-full object-cover opacity-45"
        >
        <div class="absolute inset-0 bg-gradient-to-r from-stone-950 via-stone-950/80 to-stone-950/25"></div>
    </div>

    <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-20 sm:py-28 lg:py-32">
        <div class="max-w-2xl">
            <span class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-white/10 backdrop-blur-sm border border-white/15 text-amber-300 text-xs font-semibold uppercase tracking-widest mb-6">
                New Season Collection 2026
            </span>
            <h1 class="text-4xl sm:text-5xl lg:text-6xl font-extrabold tracking-tight leading-[1.08] mb-5">
                Carry Better.<br>
                <span class="text-amber-300">Travel Lighter.</span>
            </h1>
            <p class="text-base sm:text-lg text-stone-300 leading-relaxed max-w-xl mb-8">
                Discover durable backpacks, refined leather handbags, padded laptop briefcases, cabin-ready travel bags, and slim wallets — crafted for everyday movement.
            </p>
            <div class="flex flex-wrap items-center gap-4">
                <a href="<?= e(url('shop.php')) ?>" class="inline-flex items-center gap-2 px-8 py-4 rounded-full bg-amber-300 text-stone-950 text-sm font-bold hover:bg-amber-200 transition shadow-lg shadow-amber-950/30">
                    Shop Now
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
                    </svg>
                </a>
                <a href="<?= e(url('shop.php?sort=newest')) ?>" class="inline-flex items-center gap-2 px-7 py-4 rounded-full border border-white/30 text-white text-sm font-semibold hover:bg-white/10 transition">
                    Explore New Arrivals
                </a>
            </div>
        </div>
    </div>
</section>

<!-- Value Highlights -->
<section class="bg-white border-b border-stone-200">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-6 text-xs sm:text-sm">
            <div class="flex items-center gap-3">
                <span class="w-10 h-10 rounded-xl bg-amber-50 text-brand-700 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8"/>
                    </svg>
                </span>
                <div>
                    <p class="font-bold text-stone-900">Free Delivery</p>
                    <p class="text-xs text-stone-500">On orders above ₹999</p>
                </div>
            </div>
            <div class="flex items-center gap-3">
                <span class="w-10 h-10 rounded-xl bg-amber-50 text-brand-700 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                    </svg>
                </span>
                <div>
                    <p class="font-bold text-stone-900">1-Year Warranty</p>
                    <p class="text-xs text-stone-500">On zips &amp; stitching</p>
                </div>
            </div>
            <div class="flex items-center gap-3">
                <span class="w-10 h-10 rounded-xl bg-amber-50 text-brand-700 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                    </svg>
                </span>
                <div>
                    <p class="font-bold text-stone-900">7-Day Returns</p>
                    <p class="text-xs text-stone-500">Easy doorstep pickup</p>
                </div>
            </div>
            <div class="flex items-center gap-3">
                <span class="w-10 h-10 rounded-xl bg-amber-50 text-brand-700 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                    </svg>
                </span>
                <div>
                    <p class="font-bold text-stone-900">Secure Checkout</p>
                    <p class="text-xs text-stone-500">Protected transactions</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Category Cards -->
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-16 sm:pt-20">
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-8">
        <div>
            <p class="text-xs font-bold uppercase tracking-widest text-brand-600 mb-1.5">Browse by Style</p>
            <h2 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-stone-950">Shop by Category</h2>
        </div>
        <a href="<?= e(url('shop.php')) ?>" class="text-sm font-bold text-stone-900 hover:text-brand-700 transition inline-flex items-center gap-1">
            View All Bags
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
            </svg>
        </a>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-4 sm:gap-5">
        <?php foreach ($categories as $cat): ?>
            <a
                href="<?= e(url('shop.php?category=' . urlencode($cat['slug']))) ?>"
                class="group relative rounded-2xl overflow-hidden aspect-[4/5] bg-stone-900 shadow-sm hover:shadow-xl transition-all duration-300"
            >
                <img
                    src="<?= e(image_url($cat['image'])) ?>"
                    alt="<?= e($cat['name']) ?>"
                    loading="lazy"
                    class="w-full h-full object-cover opacity-85 group-hover:opacity-100 group-hover:scale-105 transition-all duration-500"
                >
                <div class="absolute inset-0 bg-gradient-to-t from-stone-950/90 via-stone-950/25 to-transparent"></div>
                <div class="absolute inset-x-0 bottom-0 p-4 sm:p-5">
                    <h3 class="text-base sm:text-lg font-extrabold text-white leading-tight"><?= e($cat['name']) ?></h3>
                    <p class="text-xs font-medium text-amber-200 mt-1">
                        <?= (int) $cat['product_count'] ?> <?= (int) $cat['product_count'] === 1 ? 'bag' : 'bags' ?> →
                    </p>
                </div>
            </a>
        <?php endforeach; ?>
    </div>
</section>

<!-- Best Sellers Section -->
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-16 sm:pt-20">
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-8">
        <div>
            <p class="text-xs font-bold uppercase tracking-widest text-brand-600 mb-1.5">Customer Favourites</p>
            <h2 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-stone-950">Best Sellers</h2>
        </div>
        <a href="<?= e(url('shop.php')) ?>" class="text-sm font-bold text-stone-900 hover:text-brand-700 transition inline-flex items-center gap-1">
            Explore Store
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
            </svg>
        </a>
    </div>

    <?php if (empty($bestSellers)): ?>
        <div class="bg-white border border-stone-200 rounded-2xl p-10 text-center text-stone-500">
            No best sellers featured yet. Visit the <a href="<?= e(url('shop.php')) ?>" class="text-brand-700 font-semibold underline">shop</a> to explore all bags.
        </div>
    <?php else: ?>
        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4 sm:gap-6">
            <?php foreach ($bestSellers as $product): ?>
                <?php include __DIR__ . '/includes/product_card.php'; ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<!-- Promo Split Banner -->
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-16 sm:pt-20">
    <div class="rounded-3xl bg-gradient-to-br from-brand-900 via-stone-900 to-stone-950 text-white overflow-hidden grid grid-cols-1 lg:grid-cols-2">
        <div class="p-8 sm:p-12 lg:p-16 flex flex-col justify-center">
            <span class="text-amber-300 text-xs font-bold uppercase tracking-widest mb-3">Built for Work &amp; Weekends</span>
            <h2 class="text-3xl sm:text-4xl font-extrabold tracking-tight leading-tight mb-4">
                Upgrade your daily carry with up to 30% off.
            </h2>
            <p class="text-stone-300 text-sm sm:text-base leading-relaxed mb-8">
                From cushioned 16-inch laptop briefcases to weather-resistant travel duffles, every BagHub piece blends timeless leather craft with smart internal organization.
            </p>
            <div>
                <a href="<?= e(url('shop.php?sort=price_asc')) ?>" class="inline-flex items-center gap-2 px-7 py-3.5 rounded-full bg-white text-stone-950 text-sm font-bold hover:bg-amber-300 transition">
                    Shop Deals
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
                    </svg>
                </a>
            </div>
        </div>
        <div class="relative min-h-[260px] lg:min-h-[380px]">
            <img
                src="https://images.pexels.com/photos/6804593/pexels-photo-6804593.jpeg?auto=compress&cs=tinysrgb&w=900"
                alt="Executive leather laptop briefcase"
                loading="lazy"
                class="w-full h-full object-cover"
            >
        </div>
    </div>
</section>

<!-- Fresh Arrivals -->
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-16 sm:pt-20">
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-8">
        <div>
            <p class="text-xs font-bold uppercase tracking-widest text-brand-600 mb-1.5">Just Dropped</p>
            <h2 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-stone-950">New Arrivals</h2>
        </div>
        <a href="<?= e(url('shop.php?sort=newest')) ?>" class="text-sm font-bold text-stone-900 hover:text-brand-700 transition inline-flex items-center gap-1">
            See What's New
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
            </svg>
        </a>
    </div>
    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4 sm:gap-6">
        <?php foreach ($newArrivals as $product): ?>
            <?php include __DIR__ . '/includes/product_card.php'; ?>
        <?php endforeach; ?>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
