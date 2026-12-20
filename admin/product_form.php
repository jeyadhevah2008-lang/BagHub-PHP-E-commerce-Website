<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/config.php';
require_admin();

$categories = fetch_categories();
$productId = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$editing = $productId > 0;
$errors = [];

$product = [
    'name' => '',
    'category_id' => !empty($categories) ? (int) $categories[0]['id'] : 0,
    'description' => '',
    'price' => '',
    'discount_percent' => '0',
    'stock' => '10',
    'image' => '',
    'is_best_seller' => 0,
];

if ($editing) {
    $stmt = db()->prepare('SELECT * FROM products WHERE id = ?');
    $stmt->execute([$productId]);
    $existing = $stmt->fetch();
    if (!$existing) {
        set_flash('error', 'Product not found.');
        redirect('admin/products.php');
    }
    $product = $existing;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $name = trim((string) ($_POST['name'] ?? ''));
    $categoryId = (int) ($_POST['category_id'] ?? 0);
    $description = trim((string) ($_POST['description'] ?? ''));
    $price = (float) ($_POST['price'] ?? 0);
    $discount = (float) ($_POST['discount_percent'] ?? 0);
    $stock = (int) ($_POST['stock'] ?? 0);
    $imageUrlInput = trim((string) ($_POST['image_url'] ?? ''));
    $isBestSeller = isset($_POST['is_best_seller']) ? 1 : 0;

    if (mb_strlen($name) < 2) {
        $errors[] = 'Product name must be at least 2 characters.';
    }
    if ($categoryId <= 0) {
        $errors[] = 'Please select a valid category.';
    } else {
        $cCheck = db()->prepare('SELECT id FROM categories WHERE id = ?');
        $cCheck->execute([$categoryId]);
        if (!$cCheck->fetch()) {
            $errors[] = 'Selected category does not exist.';
        }
    }
    if ($description === '') {
        $errors[] = 'Please enter a product description.';
    }
    if ($price <= 0) {
        $errors[] = 'Price must be greater than ₹0.';
    }
    if ($discount < 0 || $discount > 95) {
        $errors[] = 'Discount must be between 0% and 95%.';
    }
    if ($stock < 0) {
        $errors[] = 'Stock cannot be negative.';
    }

    // Handle uploaded file first
    $finalImage = $editing ? (string) $product['image'] : '';
    $uploadedNewPath = null;

    if (isset($_FILES['image_file']) && $_FILES['image_file']['error'] !== UPLOAD_ERR_NO_FILE) {
        $upload = handle_product_image_upload($_FILES['image_file']);
        if (!$upload['ok']) {
            $errors[] = $upload['error'];
        } else {
            $uploadedNewPath = $upload['path'];
            $finalImage = $uploadedNewPath;
        }
    } elseif ($imageUrlInput !== '') {
        if (!preg_match('#^https?://#i', $imageUrlInput)) {
            $errors[] = 'Image URL must start with http:// or https://.';
        } else {
            $finalImage = $imageUrlInput;
        }
    }

    if ($finalImage === '') {
        $errors[] = 'Please upload a bag image or provide an Unsplash/Pexels image URL.';
    }

    if (empty($errors)) {
        $slugBase = slugify($name);
        $slug = $slugBase;
        $counter = 1;
        while (true) {
            if ($editing) {
                $sCheck = db()->prepare('SELECT id FROM products WHERE slug = ? AND id != ?');
                $sCheck->execute([$slug, $productId]);
            } else {
                $sCheck = db()->prepare('SELECT id FROM products WHERE slug = ?');
                $sCheck->execute([$slug]);
            }
            if (!$sCheck->fetch()) {
                break;
            }
            $counter++;
            $slug = $slugBase . '-' . $counter;
        }

        if ($editing) {
            $oldImage = (string) $product['image'];
            $stmt = db()->prepare(
                'UPDATE products
                 SET category_id = ?, name = ?, slug = ?, description = ?, price = ?, discount_percent = ?, stock = ?, image = ?, is_best_seller = ?
                 WHERE id = ?'
            );
            $stmt->execute([$categoryId, $name, $slug, $description, $price, $discount, $stock, $finalImage, $isBestSeller, $productId]);

            if ($oldImage !== $finalImage) {
                delete_local_product_image($oldImage);
            }

            set_flash('success', 'Product updated successfully.');
        } else {
            $stmt = db()->prepare(
                'INSERT INTO products (category_id, name, slug, description, price, discount_percent, stock, image, is_best_seller)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([$categoryId, $name, $slug, $description, $price, $discount, $stock, $finalImage, $isBestSeller]);
            set_flash('success', 'New bag added to the catalog.');
        }

        redirect('admin/products.php');
    } else {
        // Remove newly uploaded file if validation failed
        if ($uploadedNewPath !== null) {
            delete_local_product_image($uploadedNewPath);
        }
        $product = [
            'name' => $name,
            'category_id' => $categoryId,
            'description' => $description,
            'price' => (string) $price,
            'discount_percent' => (string) $discount,
            'stock' => (string) $stock,
            'image' => $imageUrlInput !== '' ? $imageUrlInput : (string) $product['image'],
            'is_best_seller' => $isBestSeller,
        ];
    }
}

$adminPageTitle = $editing ? 'Edit Product' : 'Add Product';
$adminActive = 'products';
$heading = $editing ? 'Edit Bag' : 'Add New Bag';

require __DIR__ . '/includes/header.php';
?>

<div class="max-w-3xl">
    <div class="mb-5">
        <a href="<?= e(url('admin/products.php')) ?>" class="text-xs font-bold text-stone-500 hover:text-stone-900">← Back to Products</a>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="mb-6 rounded-2xl bg-rose-50 border border-rose-200 p-4 text-xs font-semibold text-rose-700 space-y-1">
            <?php foreach ($errors as $err): ?>
                <p>• <?= e($err) ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="post" enctype="multipart/form-data" class="bg-white rounded-2xl border border-stone-200 p-6 sm:p-8 shadow-sm space-y-5">
        <?= csrf_field() ?>
        <?php if ($editing): ?>
            <input type="hidden" name="id" value="<?= $productId ?>">
        <?php endif; ?>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
            <div class="sm:col-span-2">
                <label for="name" class="block text-xs font-bold text-stone-700 mb-1.5">Bag Name <span class="text-rose-500">*</span></label>
                <input id="name" type="text" name="name" value="<?= e((string) $product['name']) ?>" required
                       placeholder="e.g. Urban Slate Commuter Backpack"
                       class="w-full h-11 px-4 rounded-xl border border-stone-200 text-sm focus:border-stone-900 focus:outline-none">
            </div>

            <div>
                <label for="category_id" class="block text-xs font-bold text-stone-700 mb-1.5">Category <span class="text-rose-500">*</span></label>
                <select id="category_id" name="category_id" required class="w-full h-11 px-3 rounded-xl border border-stone-200 bg-white text-sm focus:border-stone-900 focus:outline-none">
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= (int) $cat['id'] ?>" <?= (int) $product['category_id'] === (int) $cat['id'] ? 'selected' : '' ?>>
                            <?= e($cat['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label for="stock" class="block text-xs font-bold text-stone-700 mb-1.5">Stock Quantity <span class="text-rose-500">*</span></label>
                <input id="stock" type="number" name="stock" min="0" value="<?= e((string) $product['stock']) ?>" required
                       class="w-full h-11 px-4 rounded-xl border border-stone-200 text-sm focus:border-stone-900 focus:outline-none">
            </div>

            <div>
                <label for="price" class="block text-xs font-bold text-stone-700 mb-1.5">Price (₹ MRP) <span class="text-rose-500">*</span></label>
                <input id="price" type="number" name="price" min="1" step="0.01" value="<?= e((string) $product['price']) ?>" required
                       placeholder="e.g. 2499"
                       class="w-full h-11 px-4 rounded-xl border border-stone-200 text-sm focus:border-stone-900 focus:outline-none">
            </div>

            <div>
                <label for="discount_percent" class="block text-xs font-bold text-stone-700 mb-1.5">Discount (%)</label>
                <input id="discount_percent" type="number" name="discount_percent" min="0" max="95" step="0.5" value="<?= e((string) $product['discount_percent']) ?>"
                       class="w-full h-11 px-4 rounded-xl border border-stone-200 text-sm focus:border-stone-900 focus:outline-none">
            </div>
        </div>

        <div>
            <label for="description" class="block text-xs font-bold text-stone-700 mb-1.5">Description <span class="text-rose-500">*</span></label>
            <textarea id="description" name="description" rows="4" required
                      placeholder="Describe material, compartments, size, and care instructions..."
                      class="w-full px-4 py-3 rounded-xl border border-stone-200 text-sm focus:border-stone-900 focus:outline-none"><?= e((string) $product['description']) ?></textarea>
        </div>

        <!-- Image Upload Section -->
        <div class="rounded-2xl border border-stone-200 bg-stone-50 p-5 space-y-4">
            <h3 class="text-xs font-extrabold uppercase tracking-wider text-stone-700">Product Image</h3>

            <?php if (!empty($product['image'])): ?>
                <div class="flex items-center gap-4">
                    <img src="<?= e(image_url((string) $product['image'])) ?>" alt="Current image" class="w-20 h-20 rounded-xl object-cover border border-stone-200 bg-white">
                    <div class="text-xs text-stone-500">
                        <p class="font-bold text-stone-800">Current Image</p>
                        <p class="truncate max-w-xs"><?= e((string) $product['image']) ?></p>
                    </div>
                </div>
            <?php endif; ?>

            <div>
                <label for="image_file" class="block text-xs font-bold text-stone-700 mb-1.5">Upload Image File (JPG, PNG, WebP — max 5 MB)</label>
                <input id="image_file" type="file" name="image_file" accept="image/jpeg,image/png,image/webp"
                       class="w-full text-xs text-stone-600 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-xs file:font-bold file:bg-stone-950 file:text-white hover:file:bg-brand-700">
            </div>

            <div>
                <label for="image_url" class="block text-xs font-bold text-stone-700 mb-1.5">Or Paste Unsplash / Pexels Image URL <span class="text-stone-400 font-normal">(optional if uploading)</span></label>
                <input id="image_url" type="url" name="image_url"
                       value="<?= preg_match('#^https?://#i', (string) $product['image']) ? e((string) $product['image']) : '' ?>"
                       placeholder="https://images.unsplash.com/..."
                       class="w-full h-10 px-3.5 rounded-xl border border-stone-200 bg-white text-sm focus:border-stone-900 focus:outline-none">
            </div>
        </div>

        <label class="flex items-center gap-2.5 cursor-pointer select-none">
            <input type="checkbox" name="is_best_seller" value="1" <?= !empty($product['is_best_seller']) ? 'checked' : '' ?>
                   class="w-4 h-4 rounded border-stone-300 text-stone-950 focus:ring-stone-900">
            <span class="text-sm font-semibold text-stone-800">Feature in Home Page Best Sellers</span>
        </label>

        <div class="pt-3 flex items-center gap-3">
            <button type="submit" class="px-7 py-3 rounded-full bg-stone-950 text-white text-sm font-bold hover:bg-brand-700 transition shadow-sm">
                <?= $editing ? 'Save Changes' : 'Create Product' ?>
            </button>
            <a href="<?= e(url('admin/products.php')) ?>" class="px-5 py-3 rounded-full border border-stone-300 text-stone-700 text-sm font-semibold hover:bg-stone-100 transition">
                Cancel
            </a>
        </div>
    </form>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
