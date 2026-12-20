<?php
declare(strict_types=1);
require_once __DIR__ . '/config/config.php';

if (is_customer_logged_in()) {
    redirect('index.php');
}

$errors = [];
$name = '';
$email = '';
$phone = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $name = trim((string) ($_POST['name'] ?? ''));
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $phone = preg_replace('/\D+/', '', (string) ($_POST['phone'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

    if ($name === '' || mb_strlen($name) < 2) {
        $errors[] = 'Please enter your full name (at least 2 characters).';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if ($phone !== '' && strlen($phone) !== 10) {
        $errors[] = 'Phone number must be 10 digits (or leave blank).';
    }
    if (strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters long.';
    }
    if ($password !== $confirmPassword) {
        $errors[] = 'Passwords do not match.';
    }

    if (empty($errors)) {
        $check = db()->prepare('SELECT id FROM users WHERE email = ?');
        $check->execute([$email]);
        if ($check->fetch()) {
            $errors[] = 'An account with this email already exists. Please log in instead.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = db()->prepare('INSERT INTO users (name, email, password_hash, phone) VALUES (?, ?, ?, ?)');
            $stmt->execute([$name, $email, $hash, $phone !== '' ? $phone : null]);

            $userId = (int) db()->lastInsertId();
            session_regenerate_id(true);
            $_SESSION['user_id'] = $userId;
            $_SESSION['user_name'] = $name;
            $_SESSION['user_email'] = $email;
            $_SESSION['user_phone'] = $phone;

            set_flash('success', 'Welcome to BagHub, ' . $name . '! Your account has been created.');
            redirect('index.php');
        }
    }
}

$pageTitle = 'Create Account';
require __DIR__ . '/includes/header.php';
?>

<div class="max-w-md mx-auto px-4 py-12 sm:py-16">
    <div class="bg-white rounded-3xl border border-stone-200 p-7 sm:p-9 shadow-sm">
        <div class="text-center mb-7">
            <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-stone-950">Create Account</h1>
            <p class="text-sm text-stone-500 mt-1.5">Join BagHub to save wishlists and track orders.</p>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="mb-5 rounded-xl bg-rose-50 border border-rose-200 p-4 text-xs font-medium text-rose-700 space-y-1">
                <?php foreach ($errors as $err): ?>
                    <p>• <?= e($err) ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="post" class="space-y-4">
            <?= csrf_field() ?>

            <div>
                <label for="name" class="block text-xs font-bold text-stone-700 mb-1.5">Full Name</label>
                <input id="name" type="text" name="name" value="<?= e($name) ?>" required placeholder="e.g. Aarav Sharma"
                       class="w-full h-11 px-4 rounded-xl border border-stone-200 text-sm focus:border-stone-900 focus:outline-none focus:ring-2 focus:ring-stone-900/10">
            </div>

            <div>
                <label for="email" class="block text-xs font-bold text-stone-700 mb-1.5">Email Address</label>
                <input id="email" type="email" name="email" value="<?= e($email) ?>" required placeholder="you@example.com"
                       class="w-full h-11 px-4 rounded-xl border border-stone-200 text-sm focus:border-stone-900 focus:outline-none focus:ring-2 focus:ring-stone-900/10">
            </div>

            <div>
                <label for="phone" class="block text-xs font-bold text-stone-700 mb-1.5">Phone Number <span class="text-stone-400 font-normal">(optional)</span></label>
                <input id="phone" type="tel" name="phone" value="<?= e($phone) ?>" maxlength="10" placeholder="10-digit mobile number"
                       class="w-full h-11 px-4 rounded-xl border border-stone-200 text-sm focus:border-stone-900 focus:outline-none focus:ring-2 focus:ring-stone-900/10">
            </div>

            <div>
                <label for="password" class="block text-xs font-bold text-stone-700 mb-1.5">Password</label>
                <input id="password" type="password" name="password" required minlength="6" placeholder="At least 6 characters"
                       class="w-full h-11 px-4 rounded-xl border border-stone-200 text-sm focus:border-stone-900 focus:outline-none focus:ring-2 focus:ring-stone-900/10">
            </div>

            <div>
                <label for="confirm_password" class="block text-xs font-bold text-stone-700 mb-1.5">Confirm Password</label>
                <input id="confirm_password" type="password" name="confirm_password" required minlength="6" placeholder="Re-enter password"
                       class="w-full h-11 px-4 rounded-xl border border-stone-200 text-sm focus:border-stone-900 focus:outline-none focus:ring-2 focus:ring-stone-900/10">
            </div>

            <button type="submit" class="w-full h-12 rounded-full bg-stone-950 text-white text-sm font-bold hover:bg-brand-700 transition shadow-sm mt-2">
                Create Account
            </button>
        </form>

        <p class="text-center text-xs text-stone-500 mt-6">
            Already have an account?
            <a href="<?= e(url('login.php')) ?>" class="font-bold text-stone-950 hover:text-brand-700 underline">Sign in</a>
        </p>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
