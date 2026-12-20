<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/config.php';

if (is_admin_logged_in()) {
    redirect('admin/index.php');
}

$error = '';
$email = '';
$flashes = get_flashes();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
        $error = 'Please enter your admin email and password.';
    } else {
        $stmt = db()->prepare('SELECT id, name, email, password_hash FROM admins WHERE email = ?');
        $stmt->execute([$email]);
        $admin = $stmt->fetch();

        if ($admin && password_verify($password, $admin['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['admin_id'] = (int) $admin['id'];
            $_SESSION['admin_name'] = $admin['name'];
            $_SESSION['admin_email'] = $admin['email'];

            set_flash('success', 'Signed in as ' . $admin['name'] . '.');
            redirect('admin/index.php');
        } else {
            $error = 'Invalid admin credentials.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login | BagHub</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>body { font-family: 'Montserrat', sans-serif; }</style>
</head>
<body class="bg-stone-950 text-stone-100 min-h-screen flex items-center justify-center p-4">

<div class="w-full max-w-md">
    <div class="text-center mb-8">
        <div class="w-12 h-12 rounded-2xl bg-amber-300 text-stone-950 flex items-center justify-center mx-auto mb-3 shadow-lg">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
            </svg>
        </div>
        <h1 class="text-2xl font-extrabold tracking-tight text-white">Bag<span class="text-amber-300">Hub</span> Admin</h1>
        <p class="text-xs text-stone-400 mt-1">Sign in to manage products, categories, orders &amp; customers.</p>
    </div>

    <div class="bg-stone-900 border border-stone-800 rounded-3xl p-7 sm:p-8 shadow-2xl">
        <?php foreach ($flashes as $flash): ?>
            <div class="mb-4 rounded-xl bg-stone-800 border border-stone-700 px-4 py-3 text-xs font-medium text-amber-200">
                <?= e($flash['message']) ?>
            </div>
        <?php endforeach; ?>

        <?php if ($error !== ''): ?>
            <div class="mb-4 rounded-xl bg-rose-950/60 border border-rose-800 px-4 py-3 text-xs font-semibold text-rose-200">
                <?= e($error) ?>
            </div>
        <?php endif; ?>

        <form method="post" class="space-y-4">
            <?= csrf_field() ?>

            <div>
                <label for="email" class="block text-xs font-bold text-stone-300 mb-1.5">Admin Email</label>
                <input
                    id="email"
                    type="email"
                    name="email"
                    value="<?= e($email) ?>"
                    required
                    placeholder="admin@baghub.in"
                    class="w-full h-11 px-4 rounded-xl bg-stone-950 border border-stone-700 text-sm text-white placeholder-stone-500 focus:border-amber-300 focus:outline-none focus:ring-2 focus:ring-amber-300/20"
                >
            </div>

            <div>
                <label for="password" class="block text-xs font-bold text-stone-300 mb-1.5">Password</label>
                <input
                    id="password"
                    type="password"
                    name="password"
                    required
                    placeholder="Enter admin password"
                    class="w-full h-11 px-4 rounded-xl bg-stone-950 border border-stone-700 text-sm text-white placeholder-stone-500 focus:border-amber-300 focus:outline-none focus:ring-2 focus:ring-amber-300/20"
                >
            </div>

            <button type="submit" class="w-full h-12 rounded-full bg-amber-300 text-stone-950 text-sm font-extrabold hover:bg-amber-200 transition shadow-sm mt-2">
                Sign In to Admin Panel
            </button>
        </form>

        <div class="mt-6 text-center">
            <a href="<?= e(url('index.php')) ?>" class="text-xs font-semibold text-stone-400 hover:text-white transition">
                ← Back to BagHub Store
            </a>
        </div>
    </div>
</div>

</body>
</html>
