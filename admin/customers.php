<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/config.php';
require_admin();

$adminPageTitle = 'Customers';
$adminActive = 'customers';
$heading = 'Registered Customers';

$stmt = db()->prepare(
    'SELECT u.id, u.name, u.email, u.phone, u.created_at,
            COUNT(o.id) AS order_count,
            COALESCE(SUM(CASE WHEN o.status != ? THEN o.total ELSE 0 END), 0) AS total_spent
     FROM users u
     LEFT JOIN orders o ON o.user_id = u.id
     GROUP BY u.id
     ORDER BY u.created_at DESC, u.id DESC'
);
$stmt->execute(['Cancelled']);
$customers = $stmt->fetchAll();

require __DIR__ . '/includes/header.php';
?>

<div class="mb-5 flex items-center justify-between">
    <p class="text-sm text-stone-500 font-medium">
        Total registered customers: <strong class="text-stone-950"><?= count($customers) ?></strong>
    </p>
</div>

<div class="bg-white rounded-2xl border border-stone-200 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-stone-50 text-[11px] font-bold uppercase tracking-wider text-stone-500">
                <tr>
                    <th class="px-6 py-3.5">Customer</th>
                    <th class="px-6 py-3.5">Phone</th>
                    <th class="px-6 py-3.5">Joined</th>
                    <th class="px-6 py-3.5">Orders</th>
                    <th class="px-6 py-3.5 text-right">Total Spent</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-100">
                <?php if (empty($customers)): ?>
                    <tr>
                        <td colspan="5" class="px-6 py-12 text-center text-stone-400">No registered customers yet.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($customers as $c): ?>
                        <tr class="hover:bg-stone-50 transition">
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    <span class="w-9 h-9 rounded-full bg-stone-950 text-amber-300 flex items-center justify-center text-xs font-extrabold shrink-0">
                                        <?= e(strtoupper(substr($c['name'], 0, 1))) ?>
                                    </span>
                                    <div>
                                        <p class="font-bold text-stone-950"><?= e($c['name']) ?></p>
                                        <p class="text-xs text-stone-500"><?= e($c['email']) ?></p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 text-stone-600 whitespace-nowrap"><?= e($c['phone'] ?: '—') ?></td>
                            <td class="px-6 py-4 text-stone-600 text-xs whitespace-nowrap"><?= e(date('d M Y', strtotime($c['created_at']))) ?></td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="px-2.5 py-0.5 rounded-full bg-stone-100 text-stone-800 text-xs font-bold">
                                    <?= (int) $c['order_count'] ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 text-right font-extrabold text-stone-950 whitespace-nowrap">
                                <?= e(format_inr((float) $c['total_spent'])) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
