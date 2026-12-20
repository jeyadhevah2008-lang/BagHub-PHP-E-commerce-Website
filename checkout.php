<?php
declare(strict_types=1);
require_once __DIR__ . '/config/config.php';

require_customer('checkout.php');

$cart = get_cart_summary();
if (empty($cart['items'])) {
    set_flash('info', 'Your cart is empty. Add a bag before checking out.');
    redirect('shop.php');
}

$customer = current_customer();
$errors = [];
$form = [
    'name' => $customer['name'] ?? '',
    'phone' => $customer['phone'] ?? '',
    'address' => '',
    'pincode' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $form['name'] = trim((string) ($_POST['name'] ?? ''));
    $form['phone'] = preg_replace('/\D+/', '', (string) ($_POST['phone'] ?? ''));
    $form['address'] = trim((string) ($_POST['address'] ?? ''));
    $form['pincode'] = preg_replace('/\D+/', '', (string) ($_POST['pincode'] ?? ''));

    if (mb_strlen($form['name']) < 2) {
        $errors[] = 'Please enter a valid full name (at least 2 characters).';
    }
    if (!preg_match('/^\d{10}$/', $form['phone'])) {
        $errors[] = 'Please enter a valid 10-digit mobile number.';
    }
    if (mb_strlen($form['address']) < 10) {
        $errors[] = 'Please enter your complete delivery address (at least 10 characters).';
    }
    if (!preg_match('/^\d{6}$/', $form['pincode'])) {
        $errors[] = 'Please enter a valid 6-digit Indian pincode.';
    }

    if (empty($errors)) {
        $pdo = db();
        try {
            $pdo->beginTransaction();

            $sessionCart = get_cart();
            if (empty($sessionCart)) {
                throw new RuntimeException('Your cart is empty.');
            }

            $ids = array_map('intval', array_keys($sessionCart));
            $placeholders = implode(',', array_fill(0, count($ids), '?'));

            // Lock product rows inside the transaction for safe stock verification
            $pStmt = $pdo->prepare(
                "SELECT id, name, image, price, discount_percent, stock
                 FROM products
                 WHERE id IN ($placeholders)
                 FOR UPDATE"
            );
            $pStmt->execute($ids);
            $rows = $pStmt->fetchAll();

            $productsById = [];
            foreach ($rows as $row) {
                $productsById[(int) $row['id']] = $row;
            }

            $lineItems = [];
            $subtotal = 0.0;

            foreach ($sessionCart as $pid => $qty) {
                $pid = (int) $pid;
                $qty = (int) $qty;
                if ($qty <= 0 || !isset($productsById[$pid])) {
                    throw new RuntimeException('One or more items in your cart are no longer available.');
                }

                $prod = $productsById[$pid];
                if ((int) $prod['stock'] < $qty) {
                    throw new RuntimeException(
                        'Insufficient stock for "' . $prod['name'] . '" (' . (int) $prod['stock'] . ' left).'
                    );
                }

                $unitPrice = discounted_price((float) $prod['price'], (float) $prod['discount_percent']);
                $lineTotal = round($unitPrice * $qty, 2);
                $subtotal += $lineTotal;

                $lineItems[] = [
                    'product_id' => $pid,
                    'product_name' => $prod['name'],
                    'product_image' => $prod['image'],
                    'unit_price' => $unitPrice,
                    'quantity' => $qty,
                    'line_total' => $lineTotal,
                ];
            }

            $subtotal = round($subtotal, 2);
            $fee = delivery_fee($subtotal);
            $total = round($subtotal + $fee, 2);
            $orderNumber = 'BH-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));

            $orderStmt = $pdo->prepare(
                'INSERT INTO orders (order_number, user_id, customer_name, phone, address, pincode, subtotal, delivery_fee, total, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $orderStmt->execute([
                $orderNumber,
                $customer['id'],
                $form['name'],
                $form['phone'],
                $form['address'],
                $form['pincode'],
                $subtotal,
                $fee,
                $total,
                'Pending',
            ]);
            $orderId = (int) $pdo->lastInsertId();

            $itemStmt = $pdo->prepare(
                'INSERT INTO order_items (order_id, product_id, product_name, product_image, unit_price, quantity, line_total)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $stockStmt = $pdo->prepare('UPDATE products SET stock = stock - ? WHERE id = ?');

            foreach ($lineItems as $item) {
                $itemStmt->execute([
                    $orderId,
                    $item['product_id'],
                    $item['product_name'],
                    $item['product_image'],
                    $item['unit_price'],
                    $item['quantity'],
                    $item['line_total'],
                ]);
                $stockStmt->execute([$item['quantity'], $item['product_id']]);
            }

            $pdo->commit();
            $_SESSION['cart'] = [];
            redirect('order_placed.php?order=' . urlencode($orderNumber));
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = $e->getMessage();
        }
    }
}

$pageTitle = 'Checkout';
require __DIR__ . '/includes/header.php';
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12">
    <div class="mb-8">
        <p class="text-xs font-bold uppercase tracking-widest text-brand-600 mb-1">Almost Done</p>
        <h1 class="text-3xl sm:text-4xl font-extrabold tracking-tight text-stone-950">Checkout</h1>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="mb-6 rounded-2xl bg-rose-50 border border-rose-200 p-4 text-sm font-medium text-rose-700 space-y-1">
            <?php foreach ($errors as $err): ?>
                <p>• <?= e($err) ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 items-start">
        <!-- Shipping Form -->
        <form method="post" class="lg:col-span-2 bg-white rounded-3xl border border-stone-200 p-6 sm:p-8 shadow-sm space-y-5">
            <?= csrf_field() ?>
            <h2 class="text-lg font-extrabold text-stone-950 border-b border-stone-100 pb-4">Delivery Details</h2>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <div>
                    <label for="name" class="block text-xs font-bold text-stone-700 mb-1.5">Full Name <span class="text-rose-500">*</span></label>
                    <input
                        id="name"
                        type="text"
                        name="name"
                        value="<?= e($form['name']) ?>"
                        required
                        minlength="2"
                        placeholder="Recipient's full name"
                        class="w-full h-11 px-4 rounded-xl border border-stone-200 text-sm focus:border-stone-900 focus:outline-none focus:ring-2 focus:ring-stone-900/10"
                    >
                </div>

                <div>
                    <label for="phone" class="block text-xs font-bold text-stone-700 mb-1.5">Mobile Number <span class="text-rose-500">*</span></label>
                    <input
                        id="phone"
                        type="tel"
                        name="phone"
                        value="<?= e($form['phone']) ?>"
                        required
                        pattern="[0-9]{10}"
                        maxlength="10"
                        placeholder="10-digit mobile number"
                        class="w-full h-11 px-4 rounded-xl border border-stone-200 text-sm focus:border-stone-900 focus:outline-none focus:ring-2 focus:ring-stone-900/10"
                    >
                </div>
            </div>

            <div>
                <label for="address" class="block text-xs font-bold text-stone-700 mb-1.5">Complete Delivery Address <span class="text-rose-500">*</span></label>
                <textarea
                    id="address"
                    name="address"
                    rows="3"
                    required
                    minlength="10"
                    placeholder="House / Flat No., Street, Landmark, City, State"
                    class="w-full px-4 py-3 rounded-xl border border-stone-200 text-sm focus:border-stone-900 focus:outline-none focus:ring-2 focus:ring-stone-900/10"
                ><?= e($form['address']) ?></textarea>
            </div>

            <div class="sm:w-1/2">
                <label for="pincode" class="block text-xs font-bold text-stone-700 mb-1.5">Pincode <span class="text-rose-500">*</span></label>
                <input
                    id="pincode"
                    type="text"
                    name="pincode"
                    value="<?= e($form['pincode']) ?>"
                    required
                    pattern="[0-9]{6}"
                    maxlength="6"
                    inputmode="numeric"
                    placeholder="6-digit pincode"
                    class="w-full h-11 px-4 rounded-xl border border-stone-200 text-sm focus:border-stone-900 focus:outline-none focus:ring-2 focus:ring-stone-900/10"
                >
            </div>

            <div class="rounded-2xl bg-stone-50 border border-stone-200 p-4 flex items-center gap-3 text-xs text-stone-600">
                <span class="w-9 h-9 rounded-xl bg-amber-100 text-brand-700 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/>
                    </svg>
                </span>
                <div>
                    <p class="font-bold text-stone-900">Cash on Delivery (COD)</p>
                    <p>Pay conveniently when your BagHub order arrives at your doorstep.</p>
                </div>
            </div>

            <button type="submit" class="w-full h-13 py-3.5 rounded-full bg-stone-950 text-white text-sm font-bold hover:bg-brand-700 transition shadow-sm flex items-center justify-center gap-2">
                Place Order — <?= e(format_inr($cart['total'])) ?>
            </button>
        </form>

        <!-- Summary Sidebar -->
        <aside class="bg-white rounded-3xl border border-stone-200 p-6 shadow-sm lg:sticky lg:top-24">
            <h2 class="text-lg font-extrabold text-stone-950 mb-4">Your Order (<?= cart_count() ?>)</h2>

            <div class="space-y-3.5 max-h-80 overflow-y-auto pr-1 pb-4 border-b border-stone-200">
                <?php foreach ($cart['items'] as $item): ?>
                    <div class="flex items-center gap-3">
                        <img src="<?= e(image_url($item['image'])) ?>" alt="<?= e($item['name']) ?>" class="w-14 h-14 rounded-xl object-cover bg-stone-100 shrink-0">
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-bold text-stone-900 truncate"><?= e($item['name']) ?></p>
                            <p class="text-[11px] text-stone-500">Qty: <?= $item['quantity'] ?> &times; <?= e(format_inr($item['unit_price'])) ?></p>
                        </div>
                        <p class="text-xs font-extrabold text-stone-950 shrink-0"><?= e(format_inr($item['line_total'])) ?></p>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="space-y-2.5 text-sm py-4 border-b border-stone-200">
                <div class="flex justify-between text-stone-600">
                    <span>Subtotal</span>
                    <span class="font-semibold text-stone-900"><?= e(format_inr($cart['subtotal'])) ?></span>
                </div>
                <div class="flex justify-between text-stone-600">
                    <span>Delivery Fee</span>
                    <?php if ($cart['delivery_fee'] <= 0): ?>
                        <span class="font-bold text-emerald-700">FREE</span>
                    <?php else: ?>
                        <span class="font-semibold text-stone-900"><?= e(format_inr($cart['delivery_fee'])) ?></span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="flex justify-between items-baseline pt-4">
                <span class="text-base font-bold text-stone-900">Total Payable</span>
                <span class="text-2xl font-extrabold text-stone-950"><?= e(format_inr($cart['total'])) ?></span>
            </div>
        </aside>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
