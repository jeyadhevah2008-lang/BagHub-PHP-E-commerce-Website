<?php
declare(strict_types=1);
require_once __DIR__ . '/config/config.php';

$pageTitle = 'Shop All Bags';
$activePage = 'shop';

$categories = fetch_categories();
$wishlistedIds = wishlist_product_ids();

// Read filters
$search = trim((string) ($_GET['q'] ?? ''));
$categorySlug = trim((string) ($_GET['category'] ?? ''));
$minPrice = isset($_GET['min_price']) && $_GET['min_price'] !== '' ? max(0, (float) $_GET['min_price']) : null;
$maxPrice = isset($_GET['max_price']) && $_GET['max_price'] !== '' ? max(0, (float) $_GET['max_price']) : null;
$sort = (string) ($_GET['sort'] ?? 'newest');

$allowedSorts = ['newest', 'price_asc', 'price_desc'];
if (!in_array($sort, $allowedSorts, true)) {
    $sort = 'newest';
}

// Compute effective discounted price inside SQL using prepared params
$effectivePriceExpr = 'ROUND(p.price * (1 - (p.discount_percent / 100)), 2)';
$where = [];
$params = [];

if ($search !== '') {
    $where[] = 'p.name LIKE ?';
    $params[] = '%' . $search . '%';
}

if ($categorySlug !== '') {
    $where[] = 'c.slug = ?';
    $params[] = $categorySlug;
}

if ($minPrice !== null) {
    $where[] = "$effectivePriceExpr >= ?";
    $params[] = $minPrice;
}

if ($maxPrice !== null) {
    $where[] = "$effectivePriceExpr <= ?";
    $params[] = $maxPrice;
}

$sql = 'SELECT p.*, c.name AS category_name, c.slug AS category_slug, '
    . "$effectivePriceExpr AS final_price "
    . 'FROM products p '
    . 'INNER JOIN categories c ON c.id = p.category_id';

if (!empty($where)) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}

switch ($sort) {
    case 'price_asc':
        $sql .= ' ORDER BY final_price ASC, p.id DESC';
        break;
    case 'price_desc':
        $sql .= ' ORDER BY final_price DESC, p.id DESC';
        break;
    case 'newest':
    default:
        $sql .= ' ORDER BY p.created_at DESC, p.id DESC';
        break;
}

$stmt = db()->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

$activeCategoryName = '';
foreach ($categories as $cat) {
    if ($cat['slug'] === $categorySlug) {
        $activeCategoryName = $cat['name'];
        break;
    }
}

$hasFilters = ($search !== '' || $categorySlug !== '' || $minPrice !== null || $maxPrice !== null);

require __DIR__ . '/includes/header.php';
?>

<section class="bg-stone-950 text-white py-10 sm:py-12">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row sm:items-end justify-between gap-4">
        <div>
            <p class="text-xs font-bold uppercase tracking-widest text-amber-300 mb-1">BagHub Collection</p>
            <h1 class="text-3xl sm:text-4xl font-extrabold tracking-tight">
                <?= $activeCategoryName !== '' ? e($activeCategoryName) : 'All Bags' ?>
            </h1>
            <?php if ($search !== ''): ?>
                <p class="text-sm text-stone-300 mt-1">Showing results for “<?= e($search) ?>”</p>
            <?php endif; ?>
        </div>
        <p class="text-sm font-medium text-stone-300">
            <?= count($products) ?> <?= count($products) === 1 ? 'product' : 'products' ?> found
        </p>
    </div>
</section>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-10">
    <!-- Category Quick Pills -->
    <div class="flex items-center gap-2 overflow-x-auto no-scrollbar pb-4 mb-6 border-b border-stone-200">
        <a
            href="<?= e(query_url('shop.php', ['category' => ''])) ?>"
            class="shrink-0 px-4 py-2 rounded-full text-xs font-bold border transition <?= $categorySlug === '' ? 'bg-stone-950 text-white border-stone-950' : 'bg-white text-stone-700 border-stone-200 hover:border-stone-400' ?>"
        >
            All Categories
        </a>
        <?php foreach ($categories as $cat): ?>
            <a
                href="<?= e(query_url('shop.php', ['category' => $cat['slug']])) ?>"
                class="shrink-0 px-4 py-2 rounded-full text-xs font-bold border transition <?= $categorySlug === $cat['slug'] ? 'bg-stone-950 text-white border-stone-950' : 'bg-white text-stone-700 border-stone-200 hover:border-stone-400' ?>"
            >
                <?= e($cat['name']) ?>
                <span class="opacity-60 ml-1">(<?= (int) $cat['product_count'] ?>)</span>
            </a>
        <?php endforeach; ?>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-4 gap-8">
        <!-- Sidebar Filters -->
        <aside class="lg:col-span-1">
            <form action="<?= e(url('shop.php')) ?>" method="get" class="bg-white rounded-2xl border border-stone-200 p-5 sm:p-6 space-y-6 lg:sticky lg:top-24 shadow-sm">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-extrabold uppercase tracking-wider text-stone-900">Filters</h2>
                    <?php if ($hasFilters): ?>
                        <a href="<?= e(url('shop.php')) ?>" class="text-xs font-semibold text-rose-600 hover:underline">Clear All</a>
                    <?php endif; ?>
                </div>

                <!-- Search by Name -->
                <div>
                    <label for="filter-q" class="block text-xs font-bold text-stone-700 mb-2">Search by Name</label>
                    <input
                        id="filter-q"
                        type="search"
                        name="q"
                        value="<?= e($search) ?>"
                        placeholder="e.g. Leather, Tote, Travel"
                        class="w-full h-10 px-3.5 rounded-xl border border-stone-200 text-sm focus:border-stone-900 focus:outline-none focus:ring-2 focus:ring-stone-900/10"
                    >
                </div>

                <!-- Category Dropdown -->
                <div>
                    <label for="filter-cat" class="block text-xs font-bold text-stone-700 mb-2">Category</label>
                    <select
                        id="filter-cat"
                        name="category"
                        class="w-full h-10 px-3 rounded-xl border border-stone-200 text-sm bg-white focus:border-stone-900 focus:outline-none focus:ring-2 focus:ring-stone-900/10"
                    >
                        <option value="">All Categories</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= e($cat['slug']) ?>" <?= $categorySlug === $cat['slug'] ? 'selected' : '' ?>>
                                <?= e($cat['name']) ?> (<?= (int) $cat['product_count'] ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Price Range -->
                <div>
                    <span class="block text-xs font-bold text-stone-700 mb-2">Price Range (₹)</span>
                    <div class="grid grid-cols-2 gap-2.5">
                        <input
                            type="number"
                            name="min_price"
                            min="0"
                            step="50"
                            value="<?= $minPrice !== null ? e((string) (int) $minPrice) : '' ?>"
                            placeholder="Min ₹"
                            class="w-full h-10 px-3 rounded-xl border border-stone-200 text-sm focus:border-stone-900 focus:outline-none"
                        >
                        <input
                            type="number"
                            name="max_price"
                            min="0"
                            step="50"
                            value="<?= $maxPrice !== null ? e((string) (int) $maxPrice) : '' ?>"
                            placeholder="Max ₹"
                            class="w-full h-10 px-3 rounded-xl border border-stone-200 text-sm focus:border-stone-900 focus:outline-none"
                        >
                    </div>
                </div>

                <!-- Sort -->
                <div>
                    <label for="filter-sort" class="block text-xs font-bold text-stone-700 mb-2">Sort By</label>
                    <select
                        id="filter-sort"
                        name="sort"
                        class="w-full h-10 px-3 rounded-xl border border-stone-200 text-sm bg-white focus:border-stone-900 focus:outline-none focus:ring-2 focus:ring-stone-900/10"
                    >
                        <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest First</option>
                        <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Price: Low to High</option>
                        <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Price: High to Low</option>
                    </select>
                </div>

                <button type="submit" class="w-full py-3 rounded-full bg-stone-950 text-white text-sm font-bold hover:bg-brand-700 transition shadow-sm">
                    Apply Filters
                </button>
            </form>
        </aside>

        <!-- Product Grid -->
        <div class="lg:col-span-3">
            <!-- Top Bar Sort Controls -->
            <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
                <p class="text-xs sm:text-sm text-stone-500 font-medium">
                    Displaying <span class="font-bold text-stone-900"><?= count($products) ?></span> bags
                </p>
                <div class="flex items-center gap-2 text-xs font-semibold">
                    <span class="text-stone-500 hidden sm:inline">Sort:</span>
                    <a href="<?= e(query_url('shop.php', ['sort' => 'newest'])) ?>" class="px-3 py-1.5 rounded-full border transition <?= $sort === 'newest' ? 'bg-stone-900 text-white border-stone-900' : 'bg-white text-stone-600 border-stone-200 hover:border-stone-400' ?>">Newest</a>
                    <a href="<?= e(query_url('shop.php', ['sort' => 'price_asc'])) ?>" class="px-3 py-1.5 rounded-full border transition <?= $sort === 'price_asc' ? 'bg-stone-900 text-white border-stone-900' : 'bg-white text-stone-600 border-stone-200 hover:border-stone-400' ?>">Price ↑</a>
                    <a href="<?= e(query_url('shop.php', ['sort' => 'price_desc'])) ?>" class="px-3 py-1.5 rounded-full border transition <?= $sort === 'price_desc' ? 'bg-stone-900 text-white border-stone-900' : 'bg-white text-stone-600 border-stone-200 hover:border-stone-400' ?>">Price ↓</a>
                </div>
            </div>

            <?php if (empty($products)): ?>
                <div class="bg-white rounded-2xl border border-stone-200 p-12 text-center">
                    <div class="w-14 h-14 rounded-2xl bg-stone-100 text-stone-400 flex items-center justify-center mx-auto mb-4">
                        <svg class="w-7 h-7" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11A6 6 0 115 11a6 6 0 0112 0z"/>
                        </svg>
                    </div>
                    <h3 class="text-lg font-bold text-stone-900 mb-1">No matching bags found</h3>
                    <p class="text-sm text-stone-500 mb-6">Try clearing your search term or widening your price range.</p>
                    <a href="<?= e(url('shop.php')) ?>" class="inline-flex px-6 py-2.5 rounded-full bg-stone-950 text-white text-sm font-bold hover:bg-brand-700 transition">
                        Reset Filters
                    </a>
                </div>
            <?php else: ?>
                <div class="grid grid-cols-2 md:grid-cols-3 gap-4 sm:gap-6">
                    <?php foreach ($products as $product): ?>
                        <?php include __DIR__ . '/includes/product_card.php'; ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
