<?php

$current_page = basename($_SERVER['PHP_SELF']);

function navItemClasses(string $page, string $current): string {
    $isActive = $page === $current;

    return implode(' ', [
        'group flex items-center gap-4 rounded-lg px-5 py-3.5 text-sm font-bold transition-all duration-200',
        $isActive
            ? 'bg-teal-600 text-white shadow-lg transform scale-105'
            : 'text-gray-300 hover:bg-gray-800 hover:text-white',
    ]);
}
?>

<aside class="fixed inset-y-0 left-0 z-10 hidden w-72 bg-gray-900 pt-20 md:flex shadow-2xl border-r border-gray-800">
    <nav class="flex w-full flex-col gap-4 px-6 py-8">
        <div class="mb-4 px-2">
            <p class="text-xs font-bold uppercase tracking-widest text-gray-500">Main Menu</p>
        </div>

        <ul class="space-y-2">
            <li>
                <a href="index.php" class="<?php echo navItemClasses('index.php', $current_page); ?>">
                    <span class="flex h-10 w-10 items-center justify-center rounded-lg <?php echo $current_page === 'index.php' ? 'bg-white/20' : 'bg-gray-800'; ?>">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                        </svg>
                    </span>
                    <span>Dashboard</span>
                </a>
            </li>

            <li>
                <a href="tables.php" class="<?php echo navItemClasses('tables.php', $current_page); ?>">
                    <span class="flex h-10 w-10 items-center justify-center rounded-lg <?php echo $current_page === 'tables.php' ? 'bg-white/20' : 'bg-gray-800'; ?>">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                        </svg>
                    </span>
                    <span>Tables</span>
                </a>
            </li>

            <li>
                <a href="reservations.php" class="<?php echo navItemClasses('reservations.php', $current_page); ?>">
                    <span class="flex h-10 w-10 items-center justify-center rounded-lg <?php echo $current_page === 'reservations.php' ? 'bg-white/20' : 'bg-gray-800'; ?>">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                        </svg>
                    </span>
                    <span>Reservations</span>
                </a>
            </li>

            <li>
                <a href="orders.php" class="<?php echo navItemClasses('orders.php', $current_page); ?>">
                    <span class="flex h-10 w-10 items-center justify-center rounded-lg <?php echo $current_page === 'orders.php' ? 'bg-white/20' : 'bg-gray-800'; ?>">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
                        </svg>
                    </span>
                    <span>Orders</span>
                </a>
            </li>

            <li>
                <a href="reports.php" class="<?php echo navItemClasses('reports.php', $current_page); ?>">
                    <span class="flex h-10 w-10 items-center justify-center rounded-lg <?php echo $current_page === 'reports.php' ? 'bg-white/20' : 'bg-gray-800'; ?>">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                        </svg>
                    </span>
                    <span>Daily Reports</span>
                </a>
            </li>
        </ul>
    </nav>
</aside>
