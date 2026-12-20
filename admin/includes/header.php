<?php
declare(strict_types=1);
require_admin();

$adminPageTitle = isset($adminPageTitle) && $adminPageTitle !== '' ? $adminPageTitle . ' | BagHub Admin' : 'Admin Dashboard | BagHub';
$adminActive = $adminActive ?? '';
$admin = current_admin();
$flashes = get_flashes();

$navItems = [
    ['key' => 'dashboard', 'label' => 'Dashboard', 'href' => 'admin/index.php', 'icon' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6'],
    ['key' => 'products', 'label' => 'Products', 'href' => 'admin/products.php', 'icon' => 'M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z'],
    ['key' => 'categories', 'label' => 'Categories', 'href' => 'admin/categories.php', 'icon' => 'M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z'],
    ['key' => 'orders', 'label' => 'Orders', 'href' => 'admin/orders.php', 'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01'],
    ['key' => 'customers', 'label' => 'Customers', 'href' => 'admin/customers.php', 'icon' => 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($adminPageTitle) ?></title>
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
                            500: '#a87633',
                            600: '#8b5e28',
                            700: '#6f4822',
                        }
                    }
                }
            }
        };
    </script>
    <style>body { font-family: 'Montserrat', sans-serif; }</style>
</head>
<body class="bg-stone-100 text-stone-900 font-sans antialiased">

<div class="min-h-screen flex">
    <!-- Mobile Sidebar Overlay -->
    <div id="adminSidebarOverlay" class="fixed inset-0 bg-stone-950/60 z-40 hidden lg:hidden" onclick="toggleAdminSidebar()"></div>

    <!-- Sidebar -->
    <aside id="adminSidebar" class="fixed lg:sticky top-0 left-0 z-50 h-screen w-64 bg-stone-950 text-stone-300 flex flex-col shrink-0 -translate-x-full lg:translate-x-0 transition-transform duration-200">
        <div class="h-16 px-5 flex items-center justify-between border-b border-stone-800">
            <a href="<?= e(url('admin/index.php')) ?>" class="flex items-center gap-2.5">
                <span class="w-8 h-8 rounded-lg bg-amber-300 text-stone-950 flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
                    </svg>
                </span>
                <div>
                    <span class="text-base font-extrabold text-white tracking-tight">Bag<span class="text-amber-300">Hub</span></span>
                    <span class="block text-[9px] font-bold uppercase tracking-widest text-stone-500 -mt-1">Admin Panel</span>
                </div>
            </a>
            <button type="button" onclick="toggleAdminSidebar()" class="lg:hidden text-stone-400 hover:text-white">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <nav class="flex-1 px-3 py-5 space-y-1 overflow-y-auto">
            <?php foreach ($navItems as $item): ?>
                <?php $active = $adminActive === $item['key']; ?>
                <a href="<?= e(url($item['href'])) ?>" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold transition <?= $active ? 'bg-amber-300 text-stone-950 shadow-sm' : 'text-stone-400 hover:bg-stone-900 hover:text-white' ?>">
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="<?= e($item['icon']) ?>"/>
                    </svg>
                    <?= e($item['label']) ?>
                </a>
            <?php endforeach; ?>
        </nav>

        <div class="p-4 border-t border-stone-800 space-y-2">
            <a href="<?= e(url('index.php')) ?>" target="_blank" class="flex items-center gap-2 px-3 py-2 rounded-lg text-xs font-semibold text-stone-400 hover:bg-stone-900 hover:text-white transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                </svg>
                View Storefront
            </a>
            <a href="<?= e(url('admin/logout.php')) ?>" class="flex items-center gap-2 px-3 py-2 rounded-lg text-xs font-semibold text-rose-400 hover:bg-rose-950/50 transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                </svg>
                Logout
            </a>
        </div>
    </aside>

    <!-- Main Column -->
    <div class="flex-1 min-w-0 flex flex-col">
        <!-- Top Bar -->
        <header class="h-16 bg-white border-b border-stone-200 px-4 sm:px-6 lg:px-8 flex items-center justify-between gap-4 sticky top-0 z-30">
            <div class="flex items-center gap-3 min-w-0">
                <button type="button" onclick="toggleAdminSidebar()" class="lg:hidden p-2 rounded-lg text-stone-700 hover:bg-stone-100">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>
                <h1 class="text-base sm:text-lg font-extrabold text-stone-950 truncate"><?= e($heading ?? 'Dashboard') ?></h1>
            </div>

            <div class="flex items-center gap-3 shrink-0">
                <div class="hidden sm:block text-right">
                    <p class="text-xs font-bold text-stone-900"><?= e($admin['name']) ?></p>
                    <p class="text-[11px] text-stone-500"><?= e($admin['email']) ?></p>
                </div>
                <span class="w-9 h-9 rounded-full bg-stone-950 text-amber-300 flex items-center justify-center text-xs font-extrabold">
                    <?= e(strtoupper(substr($admin['name'], 0, 1))) ?>
                </span>
            </div>
        </header>

        <!-- Content -->
        <main class="flex-1 p-4 sm:p-6 lg:p-8 max-w-7xl w-full mx-auto">
            <?php if (!empty($flashes)): ?>
                <div class="mb-6 space-y-2">
                    <?php foreach ($flashes as $flash): ?>
                        <?php
                        $clsMap = [
                            'success' => 'bg-emerald-50 border-emerald-200 text-emerald-800',
                            'error' => 'bg-rose-50 border-rose-200 text-rose-800',
                            'warning' => 'bg-amber-50 border-amber-200 text-amber-800',
                            'info' => 'bg-sky-50 border-sky-200 text-sky-800',
                        ];
                        $cls = $clsMap[$flash['type']] ?? $clsMap['info'];
                        ?>
                        <div class="flex items-center justify-between gap-3 px-4 py-3 rounded-xl border text-sm font-medium <?= $cls ?>">
                            <span><?= e($flash['message']) ?></span>
                            <button type="button" onclick="this.parentElement.remove()" class="opacity-60 hover:opacity-100 text-lg leading-none">&times;</button>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
