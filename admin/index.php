<?php
require_once __DIR__ . '/includes/auth.php';

$today = date('Y-m-d');
$summary = [
    'tables' => 0,
    'reservations' => 0,
    'orders' => 0,
    'revenue' => 0.00,
];
$nextReservation = null;

try {
    $summary['tables'] = (int) $pdo->query("SELECT COUNT(*) FROM tables")->fetchColumn();

    $reservationStmt = $pdo->prepare("SELECT COUNT(*) FROM reservations WHERE DATE(reservation_date) = :today AND status IN ('pending','confirmed')");
    $reservationStmt->execute(['today' => $today]);
    $summary['reservations'] = (int) $reservationStmt->fetchColumn();

    $ordersStmt = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE DATE(created_at) = :today AND status != 'cancelled'");
    $ordersStmt->execute(['today' => $today]);
    $summary['orders'] = (int) $ordersStmt->fetchColumn();

    $revenueStmt = $pdo->prepare("SELECT COALESCE(SUM(total),0) FROM orders WHERE DATE(created_at) = :today AND status != 'cancelled'");
    $revenueStmt->execute(['today' => $today]);
    $summary['revenue'] = (float) $revenueStmt->fetchColumn();

    $nextReservationQuery = $pdo->prepare("
        SELECT r.reservation_date, r.start_time, r.end_time, t.table_number, r.client_name
        FROM reservations r
        JOIN tables t ON r.table_id = t.table_id
        WHERE (r.reservation_date > :today1 OR (r.reservation_date = :today2 AND r.start_time >= CURTIME()))
            AND r.status IN ('pending','confirmed')
        ORDER BY r.reservation_date ASC, r.start_time ASC
        LIMIT 1
    ");
    $nextReservationQuery->execute(['today1' => $today, 'today2' => $today]);
    $nextReservation = $nextReservationQuery->fetch();
} catch (Exception $e) {
    $error_message = 'Unable to load dashboard data: ' . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Restaurant Management System</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100">
    <?php include __DIR__ . '/includes/header.php'; ?>
    <?php include __DIR__ . '/includes/sidebar.php'; ?>
    
    <main class="pt-24 md:pl-72 md:pr-8 px-6 pb-10">
        <?php
        if (isset($_SESSION['success_message'])) {
            echo '<div class="p-5 rounded-xl mb-6 bg-emerald-50 text-emerald-800 border-l-4 border-emerald-500 font-semibold shadow-md">' . htmlspecialchars($_SESSION['success_message']) . '</div>';
            unset($_SESSION['success_message']);
        }
        if (isset($error_message)) {
            echo '<div class="p-5 rounded-xl mb-6 bg-red-50 text-red-800 border-l-4 border-red-500 font-semibold shadow-md">' . htmlspecialchars($error_message) . '</div>';
        }
        ?>

        <section class="space-y-8">
            <div class="flex flex-col gap-5 md:flex-row md:items-center md:justify-between">
                <div>
                    <h2 class="text-4xl font-extrabold text-gray-900 mb-2">Dashboard</h2>
                    <p class="text-gray-600 font-medium">
                        Real-time overview of your restaurant operations
                    </p>
                </div>
                <div class="flex gap-3">
                    <a href="index.php" class="inline-flex items-center gap-2 rounded-xl border-2 border-gray-300 bg-white px-5 py-3 text-sm font-bold text-gray-700 shadow-md hover:border-gray-400 hover:bg-gray-50 transition-all">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                        </svg>
                        <span>Refresh</span>
                    </a>
                    <a href="reports.php" class="inline-flex items-center gap-2 rounded-xl bg-teal-600 hover:bg-teal-700 px-5 py-3 text-sm font-bold text-white shadow-lg hover:shadow-xl transition-all transform hover:scale-105">
                        <span>View Reports</span>
                    </a>
                </div>
            </div>

            <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-4">
                <article class="relative overflow-hidden rounded-2xl bg-teal-600 p-8 text-white shadow-2xl transform hover:scale-105 transition-all duration-200">
                    <div class="flex items-center justify-between mb-4">
                        <div>
                            <p class="text-sm font-bold uppercase tracking-wider text-teal-100 mb-2">Total Tables</p>
                            <p class="text-5xl font-extrabold"><?php echo number_format($summary['tables']); ?></p>
                        </div>
                        <span class="flex h-16 w-16 items-center justify-center rounded-2xl bg-white/20 backdrop-blur-sm text-3xl">
                            🪑
                        </span>
                    </div>
                    <p class="text-sm text-teal-100 font-medium">Active tables in system</p>
                </article>

                <article class="relative overflow-hidden rounded-2xl bg-white p-8 shadow-xl border-2 border-gray-200 transform hover:scale-105 transition-all duration-200">
                    <div class="flex items-center justify-between mb-4">
                        <div>
                            <p class="text-sm font-bold uppercase tracking-wider text-gray-500 mb-2">Reservations</p>
                            <p class="text-5xl font-extrabold text-gray-900"><?php echo number_format($summary['reservations']); ?></p>
                        </div>
                        <span class="flex h-16 w-16 items-center justify-center rounded-2xl bg-cyan-100 text-cyan-600 text-3xl">
                            📅
                        </span>
                    </div>
                    <p class="text-sm text-gray-600 font-medium">Scheduled for today</p>
                </article>

                <article class="relative overflow-hidden rounded-2xl bg-white p-8 shadow-xl border-2 border-gray-200 transform hover:scale-105 transition-all duration-200">
                    <div class="flex items-center justify-between mb-4">
                        <div>
                            <p class="text-sm font-bold uppercase tracking-wider text-gray-500 mb-2">Orders</p>
                            <p class="text-5xl font-extrabold text-gray-900"><?php echo number_format($summary['orders']); ?></p>
                        </div>
                        <span class="flex h-16 w-16 items-center justify-center rounded-2xl bg-emerald-100 text-emerald-600 text-3xl">
                            📋
                        </span>
                    </div>
                    <p class="text-sm text-gray-600 font-medium">Active orders today</p>
                </article>

                <article class="relative overflow-hidden rounded-2xl bg-white p-8 shadow-xl border-2 border-gray-200 transform hover:scale-105 transition-all duration-200">
                    <div class="flex items-center justify-between mb-4">
                        <div>
                            <p class="text-sm font-bold uppercase tracking-wider text-gray-500 mb-2">Revenue</p>
                            <p class="text-5xl font-extrabold text-gray-900">$<?php echo number_format($summary['revenue'], 2); ?></p>
                        </div>
                        <span class="flex h-16 w-16 items-center justify-center rounded-2xl bg-amber-100 text-amber-600 text-3xl">
                            💰
                        </span>
                    </div>
                    <p class="text-sm text-gray-600 font-medium">Today's total revenue</p>
                </article>
            </div>

            <section class="grid gap-6 lg:grid-cols-2">
                <div class="rounded-2xl bg-white p-8 shadow-xl border-2 border-gray-200">
                    <div class="mb-6 flex items-center justify-between">
                        <h3 class="text-2xl font-extrabold text-gray-900">Quick Actions</h3>
                        <div class="flex items-center gap-2 px-3 py-1.5 rounded-lg bg-emerald-100">
                            <span class="h-2 w-2 rounded-full bg-emerald-500 animate-pulse"></span>
                            <span class="text-xs font-bold text-emerald-700">Online</span>
                        </div>
                    </div>
                    <div class="grid gap-4 md:grid-cols-2">
                        <a href="tables.php" class="group rounded-xl bg-gray-50 hover:bg-teal-600 px-6 py-5 transition-all duration-200 border-2 border-gray-200 hover:border-teal-500 transform hover:scale-105">
                            <p class="text-xs font-bold uppercase tracking-wider text-gray-500 group-hover:text-teal-100 mb-2">01</p>
                            <h4 class="text-base font-bold text-gray-900 group-hover:text-white mb-1">Manage Tables</h4>
                            <p class="text-xs text-gray-600 group-hover:text-teal-100">Configure tables & status</p>
                        </a>
                        <a href="reservations.php" class="group rounded-xl bg-gray-50 hover:bg-teal-600 px-6 py-5 transition-all duration-200 border-2 border-gray-200 hover:border-teal-500 transform hover:scale-105">
                            <p class="text-xs font-bold uppercase tracking-wider text-gray-500 group-hover:text-teal-100 mb-2">02</p>
                            <h4 class="text-base font-bold text-gray-900 group-hover:text-white mb-1">Reservations</h4>
                            <p class="text-xs text-gray-600 group-hover:text-teal-100">View & manage bookings</p>
                        </a>
                        <a href="orders.php" class="group rounded-xl bg-gray-50 hover:bg-teal-600 px-6 py-5 transition-all duration-200 border-2 border-gray-200 hover:border-teal-500 transform hover:scale-105">
                            <p class="text-xs font-bold uppercase tracking-wider text-gray-500 group-hover:text-teal-100 mb-2">03</p>
                            <h4 class="text-base font-bold text-gray-900 group-hover:text-white mb-1">Orders</h4>
                            <p class="text-xs text-gray-600 group-hover:text-teal-100">Track customer orders</p>
                        </a>
                        <a href="reports.php" class="group rounded-xl bg-gray-50 hover:bg-teal-600 px-6 py-5 transition-all duration-200 border-2 border-gray-200 hover:border-teal-500 transform hover:scale-105">
                            <p class="text-xs font-bold uppercase tracking-wider text-gray-500 group-hover:text-teal-100 mb-2">04</p>
                            <h4 class="text-base font-bold text-gray-900 group-hover:text-white mb-1">Reports</h4>
                            <p class="text-xs text-gray-600 group-hover:text-teal-100">Daily analytics</p>
                        </a>
                    </div>
                </div>

                <div class="relative overflow-hidden rounded-2xl bg-gray-900 text-white shadow-2xl border-2 border-gray-800">
                    <div class="absolute inset-0 bg-gradient-to-br from-teal-900/20 to-cyan-900/20"></div>
                    <div class="relative p-8">
                        <div class="flex items-center gap-3 mb-4">
                            <span class="text-3xl">📅</span>
                            <div>
                                <p class="text-xs font-bold uppercase tracking-wider text-gray-400">Upcoming</p>
                                <h3 class="text-xl font-extrabold">Next Reservation</h3>
                            </div>
                        </div>
                        <div class="mt-6 p-5 rounded-xl bg-gray-800/50 border border-gray-700">
                            <?php if ($nextReservation): ?>
                                <div class="flex items-center justify-between mb-3">
                                    <span class="font-bold text-lg"><?php echo date('M d, Y', strtotime($nextReservation['reservation_date'])); ?></span>
                                    <span class="rounded-lg bg-teal-600 px-4 py-2 text-sm font-bold">
                                        Table <?php echo htmlspecialchars($nextReservation['table_number']); ?>
                                    </span>
                                </div>
                                <div class="text-sm text-gray-300 font-medium">
                                     <?php echo htmlspecialchars(substr($nextReservation['start_time'], 0, 5)); ?> - <?php echo htmlspecialchars(substr($nextReservation['end_time'], 0, 5)); ?>
                                </div>
                                <?php if (!empty($nextReservation['client_name'])): ?>
                                    <div class="mt-3 pt-3 border-t border-gray-700 text-sm">
                                        <span class="text-gray-400 font-semibold">Guest:</span>
                                        <span class="text-white font-bold ml-2"><?php echo htmlspecialchars($nextReservation['client_name']); ?></span>
                                    </div>
                                <?php endif; ?>
                            <?php else: ?>
                                <div class="text-center py-4">
                                    <p class="text-gray-400 font-semibold"><?php echo date('M d, Y'); ?></p>
                                    <p class="text-gray-500 text-sm mt-2">No upcoming reservations</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </section>
        </section>
    </main>
</body>
</html>
