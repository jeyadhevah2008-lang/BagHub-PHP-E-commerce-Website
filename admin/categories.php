<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/config.php';
require_admin();

$errors = [];

// Handle POST actions (create, update, delete)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'create' || $action === 'update') {
        $id = (int) ($_POST['id'] ?? 0);
        $name = trim((string) ($_POST['name'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $image = trim((string) ($_POST['image'] ?? ''));

        if (mb_strlen($name) < 2) {
            $errors[] = 'Category name must be at least 2 characters.';
        }
        if ($image !== '' && !preg_match('#^https?://#i', $image)) {
            $errors[] = 'Category image URL must start with http:// or https://.';
        }

        if (empty($errors)) {
            $slug = slugify($name);
            if ($action === 'create') {
                $check = db()->prepare('SELECT id FROM categories WHERE slug = ?');
                $check->execute([$slug]);
                if ($check->fetch()) {
                    $errors[] = 'A category with that name already exists.';
                } else {
                    $ins = db()->prepare('INSERT INTO categories (name, slug, description, image) VALUES (?, ?, ?, ?)');
                    $ins->execute([
                        $name,
                        $slug,
                        $description !== '' ? $description : null,
                        $image !== '' ? $image : null,
                    ]);
                    set_flash('success', 'Category "' . $name . '" added.');
                    redirect('admin/categories.php');
                }
            } else {
                $check = db()->prepare('SELECT id FROM categories WHERE slug = ? AND id != ?');
                $check->execute([$slug, $id]);
                if ($check->fetch()) {
                    $errors[] = 'Another category with that name already exists.';
                } else {
                    $upd = db()->prepare('UPDATE categories SET name = ?, slug = ?, description = ?, image = ? WHERE id = ?');
                    $upd->execute([
                        $name,
                        $slug,
                        $description !== '' ? $description : null,
                        $image !== '' ? $image : null,
                        $id,
                    ]);
                    set_flash('success', 'Category updated.');
                    redirect('admin/categories.php');
                }
            }
        }
    } elseif ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $cntStmt = db()->prepare('SELECT COUNT(*) FROM products WHERE category_id = ?');
        $cntStmt->execute([$id]);
        $count = (int) $cntStmt->fetchColumn();

        if ($count > 0) {
            set_flash('error', 'Cannot delete this category because ' . $count . ' product(s) still belong to it.');
        } else {
            $del = db()->prepare('DELETE FROM categories WHERE id = ?');
            $del->execute([$id]);
            set_flash('success', 'Category deleted.');
        }
        redirect('admin/categories.php');
    }
}

$categories = fetch_categories();

$editId = (int) ($_GET['edit'] ?? 0);
$editCategory = null;
if ($editId > 0) {
    foreach ($categories as $c) {
        if ((int) $c['id'] === $editId) {
            $editCategory = $c;
            break;
        }
    }
}

$adminPageTitle = 'Categories';
$adminActive = 'categories';
$heading = 'Manage Categories';
require __DIR__ . '/includes/header.php';
?>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
    <!-- Add / Edit Form -->
    <div class="bg-white rounded-2xl border border-stone-200 p-6 shadow-sm">
        <h2 class="text-base font-extrabold text-stone-950 mb-4">
            <?= $editCategory ? 'Edit Category' : 'Add New Category' ?>
        </h2>

        <?php if (!empty($errors)): ?>
            <div class="mb-4 rounded-xl bg-rose-50 border border-rose-200 p-3 text-xs font-semibold text-rose-700 space-y-1">
                <?php foreach ($errors as $err): ?>
                    <p>• <?= e($err) ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="post" class="space-y-4">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="<?= $editCategory ? 'update' : 'create' ?>">
            <?php if ($editCategory): ?>
                <input type="hidden" name="id" value="<?= (int) $editCategory['id'] ?>">
            <?php endif; ?>

            <div>
                <label for="cat-name" class="block text-xs font-bold text-stone-700 mb-1.5">Category Name <span class="text-rose-500">*</span></label>
                <input id="cat-name" type="text" name="name" value="<?= e((string) ($editCategory['name'] ?? '')) ?>" required
                       placeholder="e.g. Sling Bags"
                       class="w-full h-10 px-3.5 rounded-xl border border-stone-200 text-sm focus:border-stone-900 focus:outline-none">
            </div>

            <div>
                <label for="cat-desc" class="block text-xs font-bold text-stone-700 mb-1.5">Short Description</label>
                <textarea id="cat-desc" name="description" rows="2" placeholder="Optional tagline..."
                          class="w-full px-3.5 py-2.5 rounded-xl border border-stone-200 text-sm focus:border-stone-900 focus:outline-none"><?= e((string) ($editCategory['description'] ?? '')) ?></textarea>
            </div>

            <div>
                <label for="cat-img" class="block text-xs font-bold text-stone-700 mb-1.5">Cover Image URL</label>
                <input id="cat-img" type="url" name="image" value="<?= e((string) ($editCategory['image'] ?? '')) ?>"
                       placeholder="https://images.unsplash.com/..."
                       class="w-full h-10 px-3.5 rounded-xl border border-stone-200 text-sm focus:border-stone-900 focus:outline-none">
            </div>

            <div class="flex items-center gap-2 pt-1">
                <button type="submit" class="flex-1 h-10 rounded-full bg-stone-950 text-white text-xs font-bold hover:bg-brand-700 transition">
                    <?= $editCategory ? 'Update Category' : 'Add Category' ?>
                </button>
                <?php if ($editCategory): ?>
                    <a href="<?= e(url('admin/categories.php')) ?>" class="px-4 h-10 rounded-full border border-stone-300 text-xs font-semibold text-stone-600 flex items-center hover:bg-stone-100">Cancel</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- Category List -->
    <div class="lg:col-span-2 bg-white rounded-2xl border border-stone-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-stone-50 text-[11px] font-bold uppercase tracking-wider text-stone-500">
                    <tr>
                        <th class="px-5 py-3.5">Category</th>
                        <th class="px-5 py-3.5">Slug</th>
                        <th class="px-5 py-3.5">Products</th>
                        <th class="px-5 py-3.5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    <?php foreach ($categories as $cat): ?>
                        <tr class="hover:bg-stone-50 transition">
                            <td class="px-5 py-3.5">
                                <div class="flex items-center gap-3">
                                    <img src="<?= e(image_url($cat['image'])) ?>" alt="<?= e($cat['name']) ?>" class="w-11 h-11 rounded-xl object-cover bg-stone-100 shrink-0">
                                    <div>
                                        <p class="font-bold text-stone-950"><?= e($cat['name']) ?></p>
                                        <p class="text-[11px] text-stone-500 max-w-xs truncate"><?= e($cat['description'] ?? '') ?></p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-3.5 text-xs text-stone-500 font-mono whitespace-nowrap"><?= e($cat['slug']) ?></td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <span class="px-2.5 py-0.5 rounded-full bg-stone-100 text-stone-800 text-xs font-bold"><?= (int) $cat['product_count'] ?></span>
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-2">
                                    <a href="<?= e(url('admin/categories.php?edit=' . (int) $cat['id'])) ?>" class="px-3 py-1.5 rounded-lg bg-stone-100 text-stone-800 text-xs font-bold hover:bg-stone-200 transition">Edit</a>
                                    <form method="post" onsubmit="return confirm('Delete this category?');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int) $cat['id'] ?>">
                                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-rose-50 text-rose-700 text-xs font-bold hover:bg-rose-100 transition">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
