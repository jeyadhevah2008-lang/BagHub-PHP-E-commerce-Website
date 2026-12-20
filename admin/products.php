<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/config.php';
require_admin();

$adminPageTitle = 'Products';
$adminActive = 'products';
$heading = 'Manage Products';

$categories = fetch_categories();
$search = trim((string) ($_GET['q'] ?? ''));
$catFilter = (int) ($_GET['category_id'] ?? 0);

$where = [];
$params = [];

if ($search !== '') {
    $where[] = 'p.name LIKE ?';
    $params[] = '%' . $search . '%';
}
if ($catFilter > 0) {
    $where[] = 'p.category_id = ?';
    $params[] = $catFilter;
}

$sql = 'SELECT p.*, c.name AS category_name
        FROM products p
        INNER JOIN categories c ON c.id = p.category_id';
if (!empty($where)) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY p.created_at DESC, p.id DESC';

$stmt = db()->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

require __DIR__ . '/includes/header.php';
?>

<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
    <form method="get" class="flex flex-wrap items-center gap-2.5">
        <input
            type="search"
            name="q"
            value="<?= e($search) ?>"
            placeholder="Search bag name..."
            class="h-10 px-3.5 rounded-xl border border-stone-300 bg-white text-sm focus:border-stone-900 focus:outline-none w-52"
        >
        <select name="category_id" class="h-10 px-3 rounded-xl border border-stone-300 bg-white text-sm focus:border-stone-900 focus:outline-none">
            <option value="">All Categories</option>
            <?php foreach ($categories as $cat): ?>
                <option value="<?= (int) $cat['id'] ?>" <?= $catFilter === (int) $cat['id'] ? 'selected' : '' ?>>
                    <?= e($cat['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="h-10 px-4 rounded-xl bg-stone-900 text-white text-xs font-bold hover:bg-stone-700 transition">Filter</button>
        <?php if ($search !== '' || $catFilter > 0): ?>
            <a href="<?= e(url('admin/products.php')) ?>" class="text-xs font-semibold text-stone-500 hover:text-stone-900">Clear</a>
        <?php endif; ?>
    </form>

    <a href="<?= e(url('admin/product_form.php')) ?>" class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-full bg-stone-950 text-white text-xs font-bold hover:bg-brand-700 transition shadow-sm shrink-0">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
        </svg>
        Add New Bag
    </a>
</div>

<div class="bg-white rounded-2xl border border-stone-200 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-stone-50 text-[11px] font-bold uppercase tracking-wider text-stone-500">
                <tr>
                    <th class="px-5 py-3.5">Product</th>
                    <th class="px-5 py-3.5">Category</th>
                    <th class="px-5 py-3.5">Price</th>
                    <th class="px-5 py-3.5">Discount</th>
                    <th class="px-5 py-3.5">Stock</th>
                    <th class="px-5 py-3.5 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-100">
                <?php if (empty($products)): ?>
                    <tr>
                        <td colspan="6" class="px-5 py-12 text-center text-stone-400">No products found. Add your first bag!</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($products as $p): ?>
                        <?php
                        $price = (float) $p['price'];
                        $disc = (float) $p['discount_percent'];
                        $final = discounted_price($price, $disc);
                        $stock = (int) $p['stock'];
                        ?>
                        <tr class="hover:bg-stone-50 transition">
                            <td class="px-5 py-3.5">
                                <div class="flex items-center gap-3 min-w-[220px]">
                                    <img src="<?= e(image_url($p['image'])) ?>" alt="<?= e($p['name']) ?>" class="w-12 h-12 rounded-xl object-cover bg-stone-100 shrink-0">
                                    <div class="min-w-0">
                                        <p class="font-bold text-stone-950 truncate max-w-[240px]"><?= e($p['name']) ?></p>
                                        <?php if (!empty($p['is_best_seller'])): ?>
                                            <span class="inline-block mt-0.5 px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[10px] font-bold">Best Seller</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-3.5 text-stone-600 font-medium whitespace-nowrap"><?= e($p['category_name']) ?></td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <span class="font-extrabold text-stone-950"><?= e(format_inr($final)) ?></span>
                                <?php if ($disc > 0): ?>
                                    <span class="block text-[11px] text-stone-400 line-through"><?= e(format_inr($price)) ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <?php if ($disc > 0): ?>
                                    <span class="px-2 py-0.5 rounded-full bg-rose-50 text-rose-700 text-xs font-bold border border-rose-200">
                                        <?= rtrim(rtrim(number_format($disc, 1), '0'), '.') ?>%
                                    </span>
                                <?php else: ?>
                                    <span class="text-xs text-stone-400">—</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <?php if ($stock <= 0): ?>
                                    <span class="px-2.5 py-0.5 rounded-full bg-rose-100 text-rose-700 text-xs font-bold">Out</span>
                                <?php elseif ($stock <= 5): ?>
                                    <span class="px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-800 text-xs font-bold"><?= $stock ?> low</span>
                                <?php else: ?>
                                    <span class="px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 text-xs font-bold"><?= $stock ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-2">
                                    <a href="<?= e(url('admin/product_form.php?id=' . (int) $p['id'])) ?>" class="px-3 py-1.5 rounded-lg bg-stone-100 text-stone-800 text-xs font-bold hover:bg-stone-200 transition">Edit</a>
                                    <form action="<?= e(url('admin/product_delete.php')) ?>" method="post" onsubmit="return confirm('Delete this bag permanently?');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-rose-50 text-rose-700 text-xs font-bold hover:bg-rose-100 transition">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
