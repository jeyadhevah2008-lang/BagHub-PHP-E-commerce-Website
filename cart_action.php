<?php
declare(strict_types=1);
require_once __DIR__ . '/config/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('cart.php');
}

verify_csrf();

$action = (string) ($_POST['action'] ?? '');
$productId = (int) ($_POST['product_id'] ?? 0);
$quantity = (int) ($_POST['quantity'] ?? 1);
$returnTo = $_SERVER['HTTP_REFERER'] ?? url('cart.php');

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

if ($action === 'clear') {
    $_SESSION['cart'] = [];
    set_flash('info', 'Your cart has been cleared.');
    redirect('cart.php');
}

if ($productId <= 0) {
    redirect('cart.php');
}

$stmt = db()->prepare('SELECT id, name, stock FROM products WHERE id = ?');
$stmt->execute([$productId]);
$product = $stmt->fetch();

if (!$product) {
    unset($_SESSION['cart'][$productId]);
    set_flash('error', 'That product is no longer available.');
    redirect('cart.php');
}

$stock = (int) $product['stock'];

switch ($action) {
    case 'add':
        if ($stock <= 0) {
            set_flash('error', $product['name'] . ' is currently out of stock.');
            header('Location: ' . $returnTo);
            exit;
        }
        $addQty = max(1, $quantity);
        $currentQty = (int) ($_SESSION['cart'][$productId] ?? 0);
        $newQty = min($stock, $currentQty + $addQty);
        $_SESSION['cart'][$productId] = $newQty;

        if ($currentQty + $addQty > $stock) {
            set_flash('warning', 'Added max available stock (' . $stock . ') for ' . $product['name'] . '.');
        } else {
            set_flash('success', $product['name'] . ' added to your cart.');
        }
        header('Location: ' . $returnTo);
        exit;

    case 'update':
        if ($quantity <= 0) {
            unset($_SESSION['cart'][$productId]);
            set_flash('info', $product['name'] . ' removed from your cart.');
        } elseif ($stock <= 0) {
            unset($_SESSION['cart'][$productId]);
            set_flash('warning', $product['name'] . ' went out of stock and was removed.');
        } else {
            $newQty = min($stock, $quantity);
            $_SESSION['cart'][$productId] = $newQty;
            if ($quantity > $stock) {
                set_flash('warning', 'Only ' . $stock . ' left in stock for ' . $product['name'] . '.');
            } else {
                set_flash('success', 'Cart quantity updated.');
            }
        }
        redirect('cart.php');

    case 'remove':
        unset($_SESSION['cart'][$productId]);
        set_flash('info', $product['name'] . ' removed from your cart.');
        redirect('cart.php');

    default:
        redirect('cart.php');
}
