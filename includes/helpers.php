<?php
declare(strict_types=1);

/**
 * HTML-escape helper for safe output.
 */
function e(?string $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Build an internal URL respecting BASE_URL.
 */
function url(string $path = ''): string
{
    $path = ltrim($path, '/');
    return BASE_URL . '/' . $path;
}

/**
 * Resolve a product/category image URL (external Unsplash/Pexels URL or local /uploads path).
 */
function image_url(?string $image): string
{
    $image = trim((string) $image);
    if ($image === '') {
        return 'https://images.unsplash.com/photo-1553062407-98eeb64c6a62?auto=format&fit=crop&w=900&q=80';
    }
    if (preg_match('#^https?://#i', $image)) {
        return $image;
    }
    return url($image);
}

/**
 * Redirect to an internal or external URL and terminate execution.
 */
function redirect(string $path): void
{
    $target = preg_match('#^https?://#i', $path) ? $path : url($path);
    header('Location: ' . $target);
    exit;
}

/**
 * Format a numeric amount in Indian Rupees (₹).
 */
function format_inr(float $amount): string
{
    $negative = $amount < 0;
    $amount = abs($amount);
    $formatted = number_format($amount, 0, '.', '');
    $len = strlen($formatted);

    if ($len > 3) {
        $last3 = substr($formatted, -3);
        $rest = substr($formatted, 0, -3);
        $rest = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest);
        $formatted = $rest . ',' . $last3;
    }

    return ($negative ? '-' : '') . CURRENCY_SYMBOL . $formatted;
}

/**
 * Calculate final price after percentage discount.
 */
function discounted_price(float $price, float $discountPercent): float
{
    if ($discountPercent <= 0) {
        return round($price, 2);
    }
    $clamped = min(99.0, max(0.0, $discountPercent));
    return round($price * (1 - ($clamped / 100)), 2);
}

/**
 * Calculate delivery fee: free strictly above ₹999.
 */
function delivery_fee(float $subtotal): float
{
    if ($subtotal <= 0) {
        return 0.0;
    }
    return $subtotal > FREE_DELIVERY_THRESHOLD ? 0.0 : STANDARD_DELIVERY_FEE;
}

/**
 * Generate a URL-friendly slug.
 */
function slugify(string $text): string
{
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    return trim((string) $text, '-') ?: 'item';
}

/* --------------------------------------------------------------------------
 * Flash Messages
 * -------------------------------------------------------------------------- */

function set_flash(string $type, string $message): void
{
    $_SESSION['flash'][] = [
        'type' => $type, // success, error, info, warning
        'message' => $message,
    ];
}

function get_flashes(): array
{
    $flashes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $flashes;
}

/* --------------------------------------------------------------------------
 * CSRF Protection
 * -------------------------------------------------------------------------- */

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $submitted = (string) ($_POST['csrf_token'] ?? '');
    $expected = (string) ($_SESSION['csrf_token'] ?? '');

    if ($expected === '' || !hash_equals($expected, $submitted)) {
        http_response_code(403);
        set_flash('error', 'Security check failed. Please try submitting the form again.');
        $referer = $_SERVER['HTTP_REFERER'] ?? url('index.php');
        header('Location: ' . $referer);
        exit;
    }
}

/* --------------------------------------------------------------------------
 * Customer Auth Helpers
 * -------------------------------------------------------------------------- */

function current_customer(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }

    return [
        'id' => (int) $_SESSION['user_id'],
        'name' => (string) ($_SESSION['user_name'] ?? ''),
        'email' => (string) ($_SESSION['user_email'] ?? ''),
        'phone' => (string) ($_SESSION['user_phone'] ?? ''),
    ];
}

function is_customer_logged_in(): bool
{
    return !empty($_SESSION['user_id']);
}

function require_customer(string $next = ''): void
{
    if (!is_customer_logged_in()) {
        set_flash('info', 'Please sign in to continue.');
        $target = 'login.php';
        if ($next !== '') {
            $target .= '?next=' . urlencode($next);
        }
        redirect($target);
    }
}

/* --------------------------------------------------------------------------
 * Admin Auth Helpers (Completely Separate Session Keys)
 * -------------------------------------------------------------------------- */

function current_admin(): ?array
{
    if (empty($_SESSION['admin_id'])) {
        return null;
    }

    return [
        'id' => (int) $_SESSION['admin_id'],
        'name' => (string) ($_SESSION['admin_name'] ?? ''),
        'email' => (string) ($_SESSION['admin_email'] ?? ''),
    ];
}

function is_admin_logged_in(): bool
{
    return !empty($_SESSION['admin_id']);
}

function require_admin(): void
{
    if (!is_admin_logged_in()) {
        set_flash('info', 'Please sign in with an admin account to access the dashboard.');
        redirect('admin/login.php');
    }
}

/* --------------------------------------------------------------------------
 * Session Cart & Wishlist Helpers
 * -------------------------------------------------------------------------- */

function get_cart(): array
{
    if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }
    return $_SESSION['cart'];
}

function cart_count(): int
{
    $total = 0;
    foreach (get_cart() as $qty) {
        $total += max(0, (int) $qty);
    }
    return $total;
}

/**
 * Hydrate session cart items against live DB prices, discounts, and stock.
 */
function get_cart_summary(): array
{
    $cart = get_cart();
    if (empty($cart)) {
        return [
            'items' => [],
            'subtotal' => 0.0,
            'delivery_fee' => 0.0,
            'total' => 0.0,
            'savings' => 0.0,
        ];
    }

    $ids = array_map('intval', array_keys($cart));
    $ids = array_values(array_filter($ids, static function (int $id): bool {
        return $id > 0;
    }));

    if (empty($ids)) {
        $_SESSION['cart'] = [];
        return [
            'items' => [],
            'subtotal' => 0.0,
            'delivery_fee' => 0.0,
            'total' => 0.0,
            'savings' => 0.0,
        ];
    }

    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = db()->prepare(
        "SELECT p.id, p.name, p.price, p.discount_percent, p.stock, p.image, c.name AS category_name
         FROM products p
         INNER JOIN categories c ON c.id = p.category_id
         WHERE p.id IN ($placeholders)"
    );
    $stmt->execute($ids);
    $rows = $stmt->fetchAll();

    $productsById = [];
    foreach ($rows as $row) {
        $productsById[(int) $row['id']] = $row;
    }

    $items = [];
    $subtotal = 0.0;
    $savings = 0.0;
    $updatedCart = [];

    foreach ($cart as $productId => $qty) {
        $pid = (int) $productId;
        $qty = (int) $qty;
        if ($qty <= 0 || !isset($productsById[$pid])) {
            continue;
        }

        $product = $productsById[$pid];
        $stock = (int) $product['stock'];
        if ($stock <= 0) {
            continue;
        }

        $effectiveQty = min($qty, $stock);
        $updatedCart[$pid] = $effectiveQty;

        $mrp = (float) $product['price'];
        $discount = (float) $product['discount_percent'];
        $unitPrice = discounted_price($mrp, $discount);
        $lineTotal = round($unitPrice * $effectiveQty, 2);

        $subtotal += $lineTotal;
        $savings += round(($mrp - $unitPrice) * $effectiveQty, 2);

        $items[] = [
            'product_id' => $pid,
            'name' => $product['name'],
            'category_name' => $product['category_name'],
            'image' => $product['image'],
            'mrp' => $mrp,
            'discount_percent' => $discount,
            'unit_price' => $unitPrice,
            'quantity' => $effectiveQty,
            'stock' => $stock,
            'line_total' => $lineTotal,
        ];
    }

    $_SESSION['cart'] = $updatedCart;

    $fee = delivery_fee($subtotal);
    return [
        'items' => $items,
        'subtotal' => round($subtotal, 2),
        'delivery_fee' => $fee,
        'total' => round($subtotal + $fee, 2),
        'savings' => round($savings, 2),
    ];
}

function wishlist_count(): int
{
    if (!is_customer_logged_in()) {
        return 0;
    }
    $stmt = db()->prepare('SELECT COUNT(*) FROM wishlist WHERE user_id = ?');
    $stmt->execute([(int) $_SESSION['user_id']]);
    return (int) $stmt->fetchColumn();
}

function wishlist_product_ids(): array
{
    if (!is_customer_logged_in()) {
        return [];
    }
    $stmt = db()->prepare('SELECT product_id FROM wishlist WHERE user_id = ?');
    $stmt->execute([(int) $_SESSION['user_id']]);
    return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
}

function fetch_categories(): array
{
    $stmt = db()->prepare(
        'SELECT c.*, COUNT(p.id) AS product_count
         FROM categories c
         LEFT JOIN products p ON p.category_id = c.id
         GROUP BY c.id
         ORDER BY c.id ASC'
    );
    $stmt->execute();
    return $stmt->fetchAll();
}

/* --------------------------------------------------------------------------
 * Safe Image Upload Helper (Admin Products)
 * -------------------------------------------------------------------------- */

function handle_product_image_upload(array $file): array
{
    if (empty($file) || !isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['ok' => true, 'path' => null];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'Image upload failed. Please try again.'];
    }

    if ($file['size'] > MAX_UPLOAD_BYTES) {
        return ['ok' => false, 'error' => 'Image file must be 5 MB or smaller.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = (string) $finfo->file($file['tmp_name']);
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    if (!isset($allowed[$mime])) {
        return ['ok' => false, 'error' => 'Only JPG, PNG, and WebP images are allowed.'];
    }

    if (!is_dir(UPLOAD_DIR) && !mkdir(UPLOAD_DIR, 0755, true)) {
        return ['ok' => false, 'error' => 'Could not create upload directory on the server.'];
    }

    $filename = 'bag_' . bin2hex(random_bytes(8)) . '.' . $allowed[$mime];
    $destination = UPLOAD_DIR . '/' . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        return ['ok' => false, 'error' => 'Could not save uploaded image.'];
    }

    return ['ok' => true, 'path' => 'uploads/products/' . $filename];
}

/**
 * Safely delete a locally uploaded product image if it lives inside /uploads/products/.
 */
function delete_local_product_image(?string $path): void
{
    $path = trim((string) $path);
    if ($path === '' || preg_match('#^https?://#i', $path)) {
        return;
    }
    if (strpos($path, 'uploads/products/') !== 0) {
        return;
    }
    $fullPath = PROJECT_ROOT . '/' . $path;
    if (is_file($fullPath)) {
        @unlink($fullPath);
    }
}

/* --------------------------------------------------------------------------
 * Status Badge Helper
 * -------------------------------------------------------------------------- */

function order_status_badge_class(string $status): string
{
    switch ($status) {
        case 'Delivered':
            return 'bg-emerald-50 text-emerald-700 border-emerald-200';
        case 'Shipped':
            return 'bg-blue-50 text-blue-700 border-blue-200';
        case 'Cancelled':
            return 'bg-rose-50 text-rose-700 border-rose-200';
        case 'Pending':
        default:
            return 'bg-amber-50 text-amber-700 border-amber-200';
    }
}

/**
 * Keep current URL query params while overriding a subset.
 */
function query_url(string $page, array $overrides = []): string
{
    $params = array_merge($_GET, $overrides);
    foreach ($params as $key => $val) {
        if ($val === '' || $val === null) {
            unset($params[$key]);
        }
    }
    $qs = http_build_query($params);
    return url($page) . ($qs !== '' ? '?' . $qs : '');
}
