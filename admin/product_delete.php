<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/config.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin/products.php');
}

verify_csrf();

$id = (int) ($_POST['id'] ?? 0);
if ($id <= 0) {
    redirect('admin/products.php');
}

$stmt = db()->prepare('SELECT name, image FROM products WHERE id = ?');
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) {
    set_flash('error', 'Product not found.');
    redirect('admin/products.php');
}

$del = db()->prepare('DELETE FROM products WHERE id = ?');
$del->execute([$id]);
delete_local_product_image($product['image']);

set_flash('success', '"' . $product['name'] . '" deleted successfully.');
redirect('admin/products.php');
