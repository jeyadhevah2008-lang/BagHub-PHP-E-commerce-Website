</main>

<!-- Footer -->
<footer class="bg-stone-950 text-stone-300 mt-20">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-10">
            <!-- Brand -->
            <div class="space-y-4">
                <a href="<?= e(url('index.php')) ?>" class="flex items-center gap-2.5">
                    <span class="w-9 h-9 rounded-xl bg-amber-300 text-stone-950 flex items-center justify-center">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
                        </svg>
                    </span>
                    <span class="text-xl font-extrabold tracking-tight text-white">Bag<span class="text-amber-300">Hub</span></span>
                </a>
                <p class="text-sm text-stone-400 leading-relaxed">
                    Thoughtfully designed backpacks, handbags, laptop sleeves, travel duffles, and leather wallets built for everyday carry across India.
                </p>
            </div>

            <!-- Categories -->
            <div>
                <h3 class="text-xs font-bold uppercase tracking-widest text-white mb-4">Categories</h3>
                <ul class="space-y-2.5 text-sm text-stone-400">
                    <?php foreach (fetch_categories() as $cat): ?>
                        <li>
                            <a href="<?= e(url('shop.php?category=' . urlencode($cat['slug']))) ?>" class="hover:text-amber-300 transition">
                                <?= e($cat['name']) ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <!-- Customer Links -->
            <div>
                <h3 class="text-xs font-bold uppercase tracking-widest text-white mb-4">Customer Care</h3>
                <ul class="space-y-2.5 text-sm text-stone-400">
                    <li><a href="<?= e(url('shop.php')) ?>" class="hover:text-amber-300 transition">All Products</a></li>
                    <li><a href="<?= e(url('cart.php')) ?>" class="hover:text-amber-300 transition">Shopping Cart</a></li>
                    <li><a href="<?= e(url('wishlist.php')) ?>" class="hover:text-amber-300 transition">Wishlist</a></li>
                    <li><a href="<?= e(url('my_orders.php')) ?>" class="hover:text-amber-300 transition">My Orders</a></li>
                    <li><a href="<?= e(url('admin/login.php')) ?>" class="hover:text-amber-300 transition">Admin Panel</a></li>
                </ul>
            </div>

            <!-- Contact -->
            <div>
                <h3 class="text-xs font-bold uppercase tracking-widest text-white mb-4">Contact</h3>
                <ul class="space-y-2.5 text-sm text-stone-400">
                    <li>support@baghub.in</li>
                    <li>+91 98765 43210</li>
                    <li>Mon – Sat, 10:00 AM – 7:00 PM IST</li>
                    <li class="pt-1 text-xs text-stone-500">Free shipping on orders above ₹999</li>
                </ul>
            </div>
        </div>

        <div class="border-t border-stone-800 mt-12 pt-6 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-stone-500">
            <p>&copy; <?= date('Y') ?> BagHub. All rights reserved.</p>
            <p>Built with plain PHP, MySQL (PDO), Tailwind CSS &amp; Montserrat.</p>
        </div>
    </div>
</footer>

<script>
    const mobileMenuBtn = document.getElementById('mobileMenuBtn');
    const mobileMenu = document.getElementById('mobileMenu');
    if (mobileMenuBtn && mobileMenu) {
        mobileMenuBtn.addEventListener('click', () => {
            mobileMenu.classList.toggle('hidden');
        });
    }
    setTimeout(() => {
        document.querySelectorAll('.flash-alert').forEach((el) => {
            el.style.transition = 'opacity 0.4s ease';
            el.style.opacity = '0';
            setTimeout(() => el.remove(), 400);
        });
    }, 5000);
</script>
</body>
</html>
