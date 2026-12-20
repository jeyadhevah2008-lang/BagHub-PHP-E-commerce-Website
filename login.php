<?php
declare(strict_types=1);
require_once __DIR__ . '/config/config.php';

if (is_customer_logged_in()) {
    redirect('index.php');
}

$allowedNext = ['checkout.php', 'wishlist.php', 'my_orders.php', 'cart.php', 'index.php'];
$next = (string) ($_GET['next'] ?? $_POST['next'] ?? '');
if (!in_array($next, $allowedNext, true)) {
    $next = 'index.php';
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
        $error = 'Please enter a valid email address and password.';
    } else {
        $stmt = db()->prepare('SELECT id, name, email, phone, password_hash FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_phone'] = (string) ($user['phone'] ?? '');

            set_flash('success', 'Welcome back, ' . $user['name'] . '!');
            redirect($next);
        } else {
            $error = 'Invalid email or password. Please try again.';
        }
    }
}

$pageTitle = 'Sign In';
require __DIR__ . '/includes/header.php';
?>

<div class="max-w-md mx-auto px-4 py-12 sm:py-16">
    <div class="bg-white rounded-3xl border border-stone-200 p-7 sm:p-9 shadow-sm">
        <div class="text-center mb-7">
            <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-stone-950">Welcome Back</h1>
            <p class="text-sm text-stone-500 mt-1.5">Sign in to your BagHub customer account.</p>
        </div>

        <?php if ($error !== ''): ?>
            <div class="mb-5 rounded-xl bg-rose-50 border border-rose-200 p-3.5 text-xs font-semibold text-rose-700">
                <?= e($error) ?>
            </div>
        <?php endif; ?>

        <form method="post" class="space-y-4">
            <?= csrf_field() ?>
            <input type="hidden" name="next" value="<?= e($next) ?>">

            <div>
                <label for="email" class="block text-xs font-bold text-stone-700 mb-1.5">Email Address</label>
                <input id="email" type="email" name="email" value="<?= e($email) ?>" required placeholder="you@example.com"
                       class="w-full h-11 px-4 rounded-xl border border-stone-200 text-sm focus:border-stone-900 focus:outline-none focus:ring-2 focus:ring-stone-900/10">
            </div>

            <div>
                <label for="password" class="block text-xs font-bold text-stone-700 mb-1.5">Password</label>
                <input id="password" type="password" name="password" required placeholder="Enter your password"
                       class="w-full h-11 px-4 rounded-xl border border-stone-200 text-sm focus:border-stone-900 focus:outline-none focus:ring-2 focus:ring-stone-900/10">
            </div>

            <button type="submit" class="w-full h-12 rounded-full bg-stone-950 text-white text-sm font-bold hover:bg-brand-700 transition shadow-sm mt-2">
                Sign In
            </button>
        </form>

        <div class="mt-6 rounded-xl bg-stone-50 border border-stone-200 p-3.5 text-[11px] text-stone-600">
            <p class="font-bold text-stone-800 mb-0.5">Demo Customer Account</p>
            <p>Email: <code class="font-semibold">aarav@example.com</code> &bull; Password: <code class="font-semibold">Customer@123</code></p>
        </div>

        <p class="text-center text-xs text-stone-500 mt-6">
            New to BagHub?
            <a href="<?= e(url('register.php')) ?>" class="font-bold text-stone-950 hover:text-brand-700 underline">Create an account</a>
        </p>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
