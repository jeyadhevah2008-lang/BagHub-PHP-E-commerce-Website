<?php
declare(strict_types=1);

$pageTitle = isset($pageTitle) && $pageTitle !== '' ? $pageTitle . ' | ' . APP_NAME : APP_NAME . ' — ' . APP_TAGLINE;
$activePage = $activePage ?? '';
$headerCategories = fetch_categories();
$customer = current_customer();
$cartCount = cart_count();
$wishlistCount = wishlist_count();
$searchQuery = trim((string) ($_GET['q'] ?? ''));
$flashes = get_flashes();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Montserrat', 'sans-serif'],
                    },
                    colors: {
                        brand: {
                            50: '#faf6f0',
                            100: '#f3e9d8',
                            200: '#e5d0ad',
                            300: '#d4b27c',
                            400: '#c2934f',
                            500: '#a87633',
                            600: '#8b5e28',
                            700: '#6f4822',
                            800: '#5b3c21',
                            900: '#4c321e',
                        }
                    }
                }
            }
        };
    </script>
    <style>
        body {
            font-family: 'Montserrat', sans-serif;
        }
        .no-scrollbar::-webkit-scrollbar {
            display: none;
        }
        .no-scrollbar {
            -ms-overflow-style: none;
            scrollbar-width: none;
        }
    </style>
</head>
<body class="bg-stone-50 text-stone-900 font-sans antialiased min-h-screen flex flex-col">

<!-- Top Announcement Bar -->
<div class="bg-stone-950 text-stone-200 text-xs font-medium tracking-wide">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-9 flex items-center justify-between gap-4">
        <p class="truncate">Free delivery across India on orders above <span class="text-amber-300 font-semibold">₹999</span></p>
        <div class="hidden sm:flex items-center gap-4 shrink-0">
            <a href="<?= e(url('shop.php')) ?>" class="hover:text-white transition">Shop All</a>
            <span class="text-stone-700">|</span>
            <a href="<?= e(url('admin/login.php')) ?>" class="hover:text-white transition">Admin Portal</a>
        </div>
    </div>
</div>

<!-- Main Navbar -->
<header class="bg-white/95 backdrop-blur-md border-b border-stone-200 sticky top-0 z-40">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="h-16 md:h-20 flex items-center justify-between gap-4">
            <!-- Logo -->
            <a href="<?= e(url('index.php')) ?>" class="flex items-center gap-2.5 shrink-0 group">
                <span class="w-9 h-9 rounded-xl bg-stone-950 text-amber-300 flex items-center justify-center shadow-sm group-hover:bg-brand-700 group-hover:text-white transition">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
                    </svg>
                </span>
                <span class="text-xl font-extrabold tracking-tight text-stone-950">Bag<span class="text-brand-600">Hub</span></span>
            </a>

            <!-- Desktop Navigation Links -->
            <nav class="hidden lg:flex items-center gap-6 text-sm font-semibold text-stone-600">
                <a href="<?= e(url('index.php')) ?>" class="hover:text-stone-950 transition <?= $activePage === 'home' ? 'text-stone-950' : '' ?>">Home</a>
                <a href="<?= e(url('shop.php')) ?>" class="hover:text-stone-950 transition <?= $activePage === 'shop' ? 'text-stone-950' : '' ?>">Shop</a>
                <?php if ($customer): ?>
                    <a href="<?= e(url('my_orders.php')) ?>" class="hover:text-stone-950 transition <?= $activePage === 'orders' ? 'text-stone-950' : '' ?>">My Orders</a>
                <?php endif; ?>
            </nav>

            <!-- Desktop Search Bar -->
            <form action="<?= e(url('shop.php')) ?>" method="get" class="hidden md:flex flex-1 max-w-md mx-2">
                <div class="relative w-full">
                    <input
                        type="search"
                        name="q"
                        value="<?= e($searchQuery) ?>"
                        placeholder="Search backpacks, totes, wallets..."
                        class="w-full h-10 pl-10 pr-4 rounded-full bg-stone-100 border border-transparent text-sm text-stone-900 placeholder-stone-400 focus:bg-white focus:border-stone-300 focus:outline-none focus:ring-2 focus:ring-stone-900/10 transition"
                    >
                    <svg class="w-4 h-4 text-stone-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11A6 6 0 115 11a6 6 0 0112 0z"/>
                    </svg>
                </div>
            </form>

            <!-- Right Actions -->
            <div class="flex items-center gap-1.5 sm:gap-2.5 shrink-0">
                <!-- Wishlist -->
                <a href="<?= e(url('wishlist.php')) ?>" title="Wishlist" class="relative p-2.5 rounded-full text-stone-700 hover:bg-stone-100 hover:text-stone-950 transition">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>
                    </svg>
                    <?php if ($wishlistCount > 0): ?>
                        <span class="absolute top-1 right-1 min-w-[18px] h-[18px] px-1 rounded-full bg-rose-500 text-white text-[10px] font-bold flex items-center justify-center leading-none">
                            <?= $wishlistCount ?>
                        </span>
                    <?php endif; ?>
                </a>

                <!-- Cart -->
                <a href="<?= e(url('cart.php')) ?>" title="Shopping Cart" class="relative p-2.5 rounded-full text-stone-700 hover:bg-stone-100 hover:text-stone-950 transition">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/>
                    </svg>
                    <?php if ($cartCount > 0): ?>
                        <span class="absolute top-1 right-1 min-w-[18px] h-[18px] px-1 rounded-full bg-stone-950 text-white text-[10px] font-bold flex items-center justify-center leading-none">
                            <?= $cartCount ?>
                        </span>
                    <?php endif; ?>
                </a>

                <!-- Account Menu (Desktop) -->
                <?php if ($customer): ?>
                    <div class="hidden sm:flex items-center gap-2 pl-2 border-l border-stone-200">
                        <a href="<?= e(url('my_orders.php')) ?>" class="flex items-center gap-2 px-3 py-1.5 rounded-full bg-stone-100 hover:bg-stone-200 text-xs font-semibold text-stone-800 transition">
                            <span class="w-6 h-6 rounded-full bg-stone-950 text-amber-300 flex items-center justify-center text-[11px] font-bold">
                                <?= e(strtoupper(substr($customer['name'], 0, 1))) ?>
                            </span>
                            <span class="max-w-[100px] truncate"><?= e(explode(' ', $customer['name'])[0]) ?></span>
                        </a>
                        <a href="<?= e(url('logout.php')) ?>" class="text-xs font-semibold text-stone-500 hover:text-rose-600 px-2 py-1.5 transition">Logout</a>
                    </div>
                <?php else: ?>
                    <div class="hidden sm:flex items-center gap-2 pl-2 border-l border-stone-200">
                        <a href="<?= e(url('login.php')) ?>" class="text-xs font-semibold text-stone-700 hover:text-stone-950 px-3 py-2 rounded-full transition">Login</a>
                        <a href="<?= e(url('register.php')) ?>" class="text-xs font-semibold bg-stone-950 text-white hover:bg-brand-700 px-4 py-2 rounded-full transition shadow-sm">Sign Up</a>
                    </div>
                <?php endif; ?>

                <!-- Mobile Menu Button -->
                <button type="button" id="mobileMenuBtn" aria-label="Toggle Menu" class="lg:hidden p-2 rounded-xl text-stone-700 hover:bg-stone-100 transition">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>
            </div>
        </div>

        <!-- Mobile Search -->
        <form action="<?= e(url('shop.php')) ?>" method="get" class="md:hidden pb-3">
            <div class="relative">
                <input
                    type="search"
                    name="q"
                    value="<?= e($searchQuery) ?>"
                    placeholder="Search bags..."
                    class="w-full h-10 pl-10 pr-4 rounded-full bg-stone-100 text-sm text-stone-900 placeholder-stone-400 focus:bg-white focus:border focus:border-stone-300 focus:outline-none"
                >
                <svg class="w-4 h-4 text-stone-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11A6 6 0 115 11a6 6 0 0112 0z"/>
                </svg>
            </div>
        </form>
    </div>

    <!-- Mobile Dropdown Drawer -->
    <div id="mobileMenu" class="hidden lg:hidden border-t border-stone-200 bg-white">
        <div class="px-4 py-4 space-y-2 text-sm font-semibold">
            <a href="<?= e(url('index.php')) ?>" class="block px-3 py-2 rounded-lg hover:bg-stone-100">Home</a>
            <a href="<?= e(url('shop.php')) ?>" class="block px-3 py-2 rounded-lg hover:bg-stone-100">Shop All Bags</a>
            <div class="pl-3 space-y-1 border-l-2 border-stone-100 ml-3 my-1">
                <?php foreach ($headerCategories as $cat): ?>
                    <a href="<?= e(url('shop.php?category=' . urlencode($cat['slug']))) ?>" class="block px-3 py-1.5 text-xs font-medium text-stone-600 hover:text-stone-950">
                        <?= e($cat['name']) ?>
                    </a>
                <?php endforeach; ?>
            </div>
            <a href="<?= e(url('wishlist.php')) ?>" class="block px-3 py-2 rounded-lg hover:bg-stone-100">Wishlist (<?= $wishlistCount ?>)</a>
            <a href="<?= e(url('cart.php')) ?>" class="block px-3 py-2 rounded-lg hover:bg-stone-100">Cart (<?= $cartCount ?>)</a>
            <?php if ($customer): ?>
                <a href="<?= e(url('my_orders.php')) ?>" class="block px-3 py-2 rounded-lg hover:bg-stone-100">My Orders</a>
                <a href="<?= e(url('logout.php')) ?>" class="block px-3 py-2 rounded-lg text-rose-600 hover:bg-rose-50">Logout (<?= e($customer['name']) ?>)</a>
            <?php else: ?>
                <div class="pt-2 flex gap-2">
                    <a href="<?= e(url('login.php')) ?>" class="flex-1 text-center py-2.5 rounded-full border border-stone-300 text-stone-800">Login</a>
                    <a href="<?= e(url('register.php')) ?>" class="flex-1 text-center py-2.5 rounded-full bg-stone-950 text-white">Sign Up</a>
                </div>
            <?php endif; ?>
            <a href="<?= e(url('admin/login.php')) ?>" class="block px-3 py-2 rounded-lg text-xs text-stone-500 hover:bg-stone-100">Admin Portal →</a>
        </div>
    </div>
</header>

<?php if (!empty($flashes)): ?>
    <div class="max-w-7xl mx-auto w-full px-4 sm:px-6 lg:px-8 mt-4 space-y-2">
        <?php foreach ($flashes as $flash): ?>
            <?php
            $styles = [
                'success' => 'bg-emerald-50 border-emerald-200 text-emerald-800',
                'error' => 'bg-rose-50 border-rose-200 text-rose-800',
                'warning' => 'bg-amber-50 border-amber-200 text-amber-800',
                'info' => 'bg-sky-50 border-sky-200 text-sky-800',
            ];
            $cls = $styles[$flash['type']] ?? $styles['info'];
            ?>
            <div class="flash-alert flex items-center justify-between gap-3 px-4 py-3 rounded-xl border text-sm font-medium <?= $cls ?>">
                <span><?= e($flash['message']) ?></span>
                <button type="button" onclick="this.parentElement.remove()" class="text-current opacity-60 hover:opacity-100 text-lg leading-none" aria-label="Close">&times;</button>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<main class="flex-1">
