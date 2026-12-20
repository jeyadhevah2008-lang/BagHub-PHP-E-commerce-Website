<?php
declare(strict_types=1);
require_once __DIR__ . '/config/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('wishlist.php');
}

verify_csrf();

if (!is_customer_logged_in()) {
    set_flash('info', 'Please sign in to save bags to your wishlist.');
    redirect('login.php?next=wishlist.php');
}

$userId = (int) $_SESSION['user_id'];
$action = (string) ($_POST['action'] ?? 'toggle');
$productId = (int) ($_POST['product_id'] ?? 0);
$returnTo = $_SERVER['HTTP_REFERER'] ?? url('wishlist.php');

if ($productId <= 0) {
    redirect('wishlist.php');
}

$pStmt = db()->prepare('SELECT id, name, stock FROM products WHERE id = ?');
$pStmt->execute([$productId]);
$product = $pStmt->fetch();

if (!$product) {
    set_flash('error', 'Product not found.');
    redirect('wishlist.php');
}

switch ($action) {
    case 'toggle':
        $check = db()->prepare('SELECT id FROM wishlist WHERE user_id = ? AND product_id = ?');
        $check->execute([$userId, $productId]);
        if ($check->fetch()) {
            $del = db()->prepare('DELETE FROM wishlist WHERE user_id = ? AND product_id = ?');
            $del->execute([$userId, $productId]);
            set_flash('info', $product['name'] . ' removed from your wishlist.');
        } else {
            $ins = db()->prepare('INSERT INTO wishlist (user_id, product_id) VALUES (?, ?)');
            $ins->execute([$userId, $productId]);
            set_flash('success', $product['name'] . ' saved to your wishlist.');
        }
        header('Location: ' . $returnTo);
        exit;

    case 'remove':
        $del = db()->prepare('DELETE FROM wishlist WHERE user_id = ? AND product_id = ?');
        $del->execute([$userId, $productId]);
        set_flash('info', $product['name'] . ' removed from your wishlist.');
        redirect('wishlist.php');

    case 'move_to_cart':
        if ((int) $product['stock'] <= 0) {
            set_flash('error', $product['name'] . ' is currently out of stock.');
            redirect('wishlist.php');
        }
        if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }
        $currentQty = (int) ($_SESSION['cart'][$productId] ?? 0);
        $_SESSION['cart'][$productId] = min((int) $product['stock'], $currentQty + 1);

        $del = db()->prepare('DELETE FROM wishlist WHERE user_id = ? AND product_id = ?');
        $del->execute([$userId, $productId]);

        set_flash('success', $product['name'] . ' moved to your cart.');
        redirect('cart.php');

    default:
        redirect('wishlist.php');
}
