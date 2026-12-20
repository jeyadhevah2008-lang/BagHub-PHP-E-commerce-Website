<?php
declare(strict_types=1);
/**
 * Expects $product array and optional $wishlistedIds array in scope.
 */
$pId = (int) $product['id'];
$pPrice = (float) $product['price'];
$pDiscount = (float) $product['discount_percent'];
$pFinal = discounted_price($pPrice, $pDiscount);
$pStock = (int) $product['stock'];
$inWishlist = isset($wishlistedIds) && in_array($pId, $wishlistedIds, true);
?>
<div class="group bg-white rounded-2xl border border-stone-200/80 overflow-hidden hover:shadow-xl hover:shadow-stone-200/60 hover:-translate-y-0.5 transition-all duration-300 flex flex-col">
    <div class="relative aspect-[4/4.3] bg-stone-100 overflow-hidden">
        <a href="<?= e(url('product.php?id=' . $pId)) ?>" class="block w-full h-full">
            <img
                src="<?= e(image_url($product['image'])) ?>"
                alt="<?= e($product['name']) ?>"
                loading="lazy"
                class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
            >
        </a>

        <?php if ($pDiscount > 0): ?>
            <span class="absolute top-3 left-3 px-2.5 py-1 rounded-full bg-rose-600 text-white text-[11px] font-bold tracking-wide shadow-sm">
                -<?= rtrim(rtrim(number_format($pDiscount, 1), '0'), '.') ?>%
            </span>
        <?php endif; ?>

        <?php if (!empty($product['is_best_seller']) && $pDiscount <= 0): ?>
            <span class="absolute top-3 left-3 px-2.5 py-1 rounded-full bg-stone-950 text-amber-300 text-[10px] font-bold uppercase tracking-wider shadow-sm">
                Best Seller
            </span>
        <?php endif; ?>

        <?php if ($pStock <= 0): ?>
            <div class="absolute inset-0 bg-stone-950/45 flex items-center justify-center">
                <span class="px-3.5 py-1.5 rounded-full bg-white text-stone-950 text-xs font-bold uppercase tracking-wider">Out of Stock</span>
            </div>
        <?php endif; ?>

        <!-- Wishlist Button -->
        <form action="<?= e(url('wishlist_action.php')) ?>" method="post" class="absolute top-3 right-3">
            <?= csrf_field() ?>
            <input type="hidden" name="product_id" value="<?= $pId ?>">
            <input type="hidden" name="action" value="toggle">
            <button
                type="submit"
                title="<?= $inWishlist ? 'Remove from Wishlist' : 'Add to Wishlist' ?>"
                class="w-9 h-9 rounded-full bg-white/95 backdrop-blur-sm shadow-sm flex items-center justify-center transition <?= $inWishlist ? 'text-rose-500' : 'text-stone-500 hover:text-rose-500' ?>"
            >
                <svg class="w-4 h-4" fill="<?= $inWishlist ? 'currentColor' : 'none' ?>" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>
                </svg>
            </button>
        </form>
    </div>

    <div class="p-4 sm:p-5 flex-1 flex flex-col">
        <p class="text-[11px] font-semibold uppercase tracking-wider text-brand-600 mb-1">
            <?= e($product['category_name'] ?? 'Bag') ?>
        </p>
        <a href="<?= e(url('product.php?id=' . $pId)) ?>" class="text-sm sm:text-base font-bold text-stone-900 group-hover:text-brand-700 transition line-clamp-2 leading-snug mb-2">
            <?= e($product['name']) ?>
        </a>

        <div class="mt-auto pt-2 flex items-end justify-between gap-2">
            <div>
                <div class="flex items-baseline gap-2">
                    <span class="text-base sm:text-lg font-extrabold text-stone-950"><?= e(format_inr($pFinal)) ?></span>
                    <?php if ($pDiscount > 0): ?>
                        <span class="text-xs text-stone-400 line-through font-medium"><?= e(format_inr($pPrice)) ?></span>
                    <?php endif; ?>
                </div>
                <?php if ($pStock > 0 && $pStock <= 5): ?>
                    <p class="text-[11px] font-semibold text-amber-600 mt-0.5">Only <?= $pStock ?> left</p>
                <?php endif; ?>
            </div>

            <?php if ($pStock > 0): ?>
                <form action="<?= e(url('cart_action.php')) ?>" method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="product_id" value="<?= $pId ?>">
                    <input type="hidden" name="quantity" value="1">
                    <button
                        type="submit"
                        title="Add to Cart"
                        class="w-10 h-10 rounded-full bg-stone-950 text-white hover:bg-brand-700 transition flex items-center justify-center shadow-sm shrink-0"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                        </svg>
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>
