<?php
require_once __DIR__ . '/includes/auth.php';

$selectedDate = $_GET['date'] ?? date('Y-m-d');

$summaryStmt = $pdo->prepare("
    SELECT 
        COUNT(DISTINCT table_id) AS tables_used,
        COUNT(order_id) AS total_orders,
        COALESCE(SUM(total), 0) AS total_revenue
    FROM orders
    WHERE DATE(created_at) = :report_date
        AND status != 'cancelled'
");
$summaryStmt->execute(['report_date' => $selectedDate]);
$summary = $summaryStmt->fetch();

$tableBreakdownStmt = $pdo->prepare("
    SELECT t.table_number, COUNT(o.order_id) AS order_count, COALESCE(SUM(o.total),0) AS total_amount
    FROM orders o
    JOIN tables t ON o.table_id = t.table_id
    WHERE DATE(o.created_at) = :report_date
        AND o.status != 'cancelled'
    GROUP BY t.table_id, t.table_number
    ORDER BY CAST(t.table_number AS UNSIGNED), t.table_number ASC
");
$tableBreakdownStmt->execute(['report_date' => $selectedDate]);
$tableBreakdown = $tableBreakdownStmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daily Reports - Restaurant Management System</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100">
    <?php include __DIR__ . '/includes/header.php'; ?>
    <?php include __DIR__ . '/includes/sidebar.php'; ?>
    
    <main class="pt-24 md:pl-72 md:pr-8 px-6 pb-10">
        <div class="flex flex-col gap-6 mb-8">
            <h1 class="text-4xl font-extrabold text-gray-900">Daily Reports</h1>
            <form method="GET" class="w-full bg-white border-2 border-gray-200 rounded-2xl shadow-xl px-8 py-6 flex flex-col gap-5 md:flex-row md:items-end md:w-auto md:inline-flex">
                <div>
                    <label class="block text-sm text-gray-700 mb-3 font-bold uppercase tracking-wide">Select Date</label>
                    <input type="date" name="date" class="w-full md:w-auto border-2 border-gray-300 rounded-xl px-5 py-3.5 focus:outline-none focus:border-teal-500 focus:ring-2 focus:ring-teal-200 transition-all bg-gray-50 font-medium" value="<?php echo htmlspecialchars($selectedDate); ?>">
                </div>
                <button type="submit" class="bg-teal-600 hover:bg-teal-700 text-white px-8 py-3.5 rounded-xl shadow-lg hover:shadow-xl transition-all font-bold uppercase tracking-wide transform hover:scale-105 md:w-auto w-full">
                    Generate Report
                </button>
            </form>
        </div>

        <?php
        if (isset($_SESSION['success_message'])) {
            echo '<div class="p-5 rounded-xl mb-6 bg-emerald-50 text-emerald-800 border-l-4 border-emerald-500 font-semibold shadow-md">' . htmlspecialchars($_SESSION['success_message']) . '</div>';
            unset($_SESSION['success_message']);
        }
        if (isset($_SESSION['error_message'])) {
            echo '<div class="p-5 rounded-xl mb-6 bg-red-50 text-red-800 border-l-4 border-red-500 font-semibold shadow-md">' . htmlspecialchars($_SESSION['error_message']) . '</div>';
            unset($_SESSION['error_message']);
        }
        ?>

        <div class="bg-white rounded-2xl shadow-xl p-8 mb-6 border-2 border-gray-200">
            <div class="mb-8">
                <p class="text-gray-700 font-medium text-lg mb-6">View daily financial reports. Select a date to see the total amount per table and the overall total for the day.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                <div class="bg-teal-600 rounded-2xl p-8 text-white shadow-2xl transform hover:scale-105 transition-all">
                    <h3 class="text-lg font-bold uppercase tracking-wide mb-3 text-teal-100">Tables Used</h3>
                    <p class="text-5xl font-extrabold mb-2"><?php echo $summary['tables_used']; ?></p>
                    <p class="text-sm text-teal-100 font-medium">Active on <?php echo date('M d, Y', strtotime($selectedDate)); ?></p>
                </div>
                
                <div class="bg-emerald-600 rounded-2xl p-8 text-white shadow-2xl transform hover:scale-105 transition-all">
                    <h3 class="text-lg font-bold uppercase tracking-wide mb-3 text-emerald-100">Total Revenue</h3>
                    <p class="text-5xl font-extrabold mb-2">$<?php echo number_format($summary['total_revenue'], 2); ?></p>
                    <p class="text-sm text-emerald-100 font-medium">Revenue for this day</p>
                </div>
                
                <div class="bg-cyan-600 rounded-2xl p-8 text-white shadow-2xl transform hover:scale-105 transition-all">
                    <h3 class="text-lg font-bold uppercase tracking-wide mb-3 text-cyan-100">Total Orders</h3>
                    <p class="text-5xl font-extrabold mb-2"><?php echo $summary['total_orders']; ?></p>
                    <p class="text-sm text-cyan-100 font-medium">Completed on this day</p>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-2xl shadow-xl p-8 mb-6 border-2 border-gray-200">
            <h2 class="text-3xl font-extrabold text-gray-900 mb-6">Revenue by Table</h2>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-300">
                    <thead class="bg-gray-800">
                        <tr>
                            <th class="px-8 py-4 text-left text-xs font-bold text-white uppercase tracking-wider">Table</th>
                            <th class="px-8 py-4 text-left text-xs font-bold text-white uppercase tracking-wider">Number of Orders</th>
                            <th class="px-8 py-4 text-left text-xs font-bold text-white uppercase tracking-wider">Total Amount</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php if (empty($tableBreakdown)): ?>
                            <tr>
                                <td colspan="3" class="px-8 py-16 text-center text-gray-500">
                                    <div class="text-6xl mb-4">📊</div>
                                    <p class="text-xl font-bold text-gray-700">No data available</p>
                                    <p class="text-sm mt-2 text-gray-500">No orders found for the selected date.</p>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($tableBreakdown as $row): ?>
                                <tr class="hover:bg-gray-50 transition-colors border-b border-gray-200">
                                    <td class="px-8 py-5 whitespace-nowrap text-base font-extrabold text-gray-900">Table <?php echo htmlspecialchars($row['table_number']); ?></td>
                                    <td class="px-8 py-5 whitespace-nowrap text-base text-gray-700 font-bold"><?php echo $row['order_count']; ?></td>
                                    <td class="px-8 py-5 whitespace-nowrap text-base font-extrabold text-teal-600">$<?php echo number_format($row['total_amount'], 2); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="bg-white rounded-2xl shadow-xl p-8 border-2 border-gray-200">
            <h2 class="text-3xl font-extrabold text-gray-900 mb-6">Daily Summary</h2>
            <div class="space-y-5">
                <div class="flex justify-between items-center p-8 bg-gradient-to-r from-teal-50 to-cyan-50 rounded-2xl border-2 border-teal-200">
                    <span class="text-gray-800 font-extrabold text-xl">Total Amount for Selected Day:</span>
                    <span class="text-4xl font-extrabold text-teal-600">$<?php echo number_format($summary['total_revenue'], 2); ?></span>
                </div>
                <div class="text-base text-gray-700 p-6 bg-gray-50 rounded-xl border-2 border-gray-200">
                    <p class="font-bold mb-3 text-lg">Report Information:</p>
                    <p class="font-medium mb-2">This report shows the total revenue generated by each table and the overall total for <?php echo date('F d, Y', strtotime($selectedDate)); ?>.</p>
                    <p class="font-medium">Only completed orders are included in the calculations. Cancelled orders are excluded from the totals.</p>
                </div>
            </div>
        </div>
    </main>
</body>
</html>
