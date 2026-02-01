<?php
require_once __DIR__ . '/includes/auth.php';

$statusOptions = ['free', 'reserved', 'occupied'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'add_table') {
            $tableNumber = trim($_POST['table_number'] ?? '');
            $capacity = (int) ($_POST['capacity'] ?? 0);
            $status = in_array($_POST['status'] ?? 'free', $statusOptions, true) ? $_POST['status'] : 'free';

            if ($tableNumber === '' || $capacity <= 0) {
                throw new InvalidArgumentException('Table number and capacity are required.');
            }


            $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM tables WHERE table_number = :number");
            $checkStmt->execute(['number' => $tableNumber]);
            if ($checkStmt->fetchColumn() > 0) {
                throw new InvalidArgumentException('Table number already exists.');
            }

            $insert = $pdo->prepare("INSERT INTO tables (table_number, capacity, status) VALUES (:number, :capacity, :status)");
            $insert->execute([
                'number' => $tableNumber,
                'capacity' => $capacity,
                'status' => $status,
            ]);

            $_SESSION['success_message'] = 'Table added successfully.';
        } elseif ($action === 'update_status') {
            $tableId = (int) ($_POST['table_id'] ?? 0);
            $status = in_array($_POST['status'] ?? '', $statusOptions, true) ? $_POST['status'] : null;

            if (!$tableId || !$status) {
                throw new InvalidArgumentException('A valid table and status are required.');
            }

            $update = $pdo->prepare("UPDATE tables SET status = :status, updated_at = NOW() WHERE table_id = :id");
            $update->execute(['status' => $status, 'id' => $tableId]);

            $_SESSION['success_message'] = 'Table status updated.';
        } elseif ($action === 'delete_table') {
            $tableId = (int) ($_POST['table_id'] ?? 0);
            if (!$tableId) {
                throw new InvalidArgumentException('A valid table is required.');
            }


            $checkReservations = $pdo->prepare("SELECT COUNT(*) FROM reservations WHERE table_id = :id AND status IN ('pending','confirmed')");
            $checkReservations->execute(['id' => $tableId]);
            if ($checkReservations->fetchColumn() > 0) {
                throw new InvalidArgumentException('Cannot delete table with active reservations.');
            }

            $checkOrders = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE table_id = :id AND status NOT IN ('completed','cancelled')");
            $checkOrders->execute(['id' => $tableId]);
            if ($checkOrders->fetchColumn() > 0) {
                throw new InvalidArgumentException('Cannot delete table with active orders.');
            }

            $delete = $pdo->prepare("DELETE FROM tables WHERE table_id = :id");
            $delete->execute(['id' => $tableId]);
            $_SESSION['success_message'] = 'Table removed successfully.';
        }
    } catch (Exception $e) {
        $_SESSION['error_message'] = $e->getMessage();
    }

    header('Location: tables.php');
    exit();
}

$tables = $pdo->query("SELECT table_id, table_number, capacity, status, created_at FROM tables ORDER BY CAST(table_number AS UNSIGNED), table_number ASC")->fetchAll();
$tableTotals = [
    'free' => 0,
    'reserved' => 0,
    'occupied' => 0,
];

foreach ($tables as $t) {
    $tableTotals[$t['status']] = ($tableTotals[$t['status']] ?? 0) + 1;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Table Management - Restaurant Management System</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100">
    <?php include __DIR__ . '/includes/header.php'; ?>
    <?php include __DIR__ . '/includes/sidebar.php'; ?>
    
    <main class="pt-24 md:pl-72 md:pr-8 px-6 pb-10">
        <div class="flex flex-col gap-6 mb-8">
            <h1 class="text-4xl font-extrabold text-gray-900">Table Management</h1>
            <form method="POST" class="w-full bg-white px-8 py-6 rounded-2xl shadow-xl border-2 border-gray-200 flex flex-col gap-5 md:flex-row md:items-end md:justify-between">
                <input type="hidden" name="action" value="add_table">
                <div class="grid grid-cols-1 gap-5 md:grid-cols-3 md:flex-1">
                    <div>
                        <label class="block text-sm text-gray-700 mb-3 font-bold uppercase tracking-wide">Table Number</label>
                        <input type="text" name="table_number" required class="w-full border-2 border-gray-300 rounded-xl px-5 py-3.5 focus:outline-none focus:border-teal-500 focus:ring-2 focus:ring-teal-200 transition-all bg-gray-50 font-medium" placeholder="e.g., 1, 2, A1">
                    </div>
                    <div>
                        <label class="block text-sm text-gray-700 mb-3 font-bold uppercase tracking-wide">Capacity</label>
                        <input type="number" name="capacity" min="1" required class="w-full border-2 border-gray-300 rounded-xl px-5 py-3.5 focus:outline-none focus:border-teal-500 focus:ring-2 focus:ring-teal-200 transition-all bg-gray-50 font-medium" value="4">
                    </div>
                    <div>
                        <label class="block text-sm text-gray-700 mb-3 font-bold uppercase tracking-wide">Initial Status</label>
                        <select name="status" class="w-full border-2 border-gray-300 rounded-xl px-5 py-3.5 focus:outline-none focus:border-teal-500 focus:ring-2 focus:ring-teal-200 transition-all bg-gray-50 font-medium">
                            <?php foreach ($statusOptions as $status): ?>
                                <option value="<?php echo $status; ?>"><?php echo ucfirst($status); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <button type="submit" class="self-start md:self-auto bg-teal-600 hover:bg-teal-700 text-white px-8 py-3.5 rounded-xl shadow-lg hover:shadow-xl transition-all font-bold uppercase tracking-wide transform hover:scale-105">
                    + Add Table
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

        <div class="bg-white rounded-2xl shadow-xl p-8 border-2 border-gray-200">
            <div class="mb-8">
                <p class="text-gray-700 mb-6 font-medium text-lg">Manage restaurant tables. Each table has a unique number and can be set to free, reserved, or occupied status.</p>
                <div class="flex flex-wrap gap-4">
                    <span class="px-6 py-3 rounded-xl bg-green-100 text-green-800 border-2 border-green-300 font-bold text-sm">
                        Free: <?php echo $tableTotals['free']; ?>
                    </span>
                    <span class="px-6 py-3 rounded-xl bg-amber-100 text-amber-800 border-2 border-amber-300 font-bold text-sm">
                        Reserved: <?php echo $tableTotals['reserved']; ?>
                    </span>
                    <span class="px-6 py-3 rounded-xl bg-red-100 text-red-800 border-2 border-red-300 font-bold text-sm">
                        Occupied: <?php echo $tableTotals['occupied']; ?>
                    </span>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-300">
                    <thead class="bg-gray-800">
                        <tr>
                            <th class="px-8 py-4 text-left text-xs font-bold text-white uppercase tracking-wider">Table</th>
                            <th class="px-8 py-4 text-left text-xs font-bold text-white uppercase tracking-wider">Status</th>
                            <th class="px-8 py-4 text-left text-xs font-bold text-white uppercase tracking-wider">Capacity</th>
                            <th class="px-8 py-4 text-left text-xs font-bold text-white uppercase tracking-wider">Created</th>
                            <th class="px-8 py-4 text-left text-xs font-bold text-white uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php if (empty($tables)): ?>
                            <tr>
                                <td colspan="5" class="px-8 py-16 text-center text-gray-500">
                                    <div class="text-6xl mb-4">🪑</div>
                                    <p class="text-xl font-bold text-gray-700">No tables found</p>
                                    <p class="text-sm mt-2 text-gray-500">Use the form above to create your first table.</p>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($tables as $table): ?>
                                <tr class="hover:bg-gray-50 transition-colors border-b border-gray-200">
                                    <td class="px-8 py-5 whitespace-nowrap">
                                        <div class="text-base font-bold text-gray-900">Table <?php echo htmlspecialchars($table['table_number']); ?></div>
                                        <div class="text-xs text-gray-500 font-medium">ID: <?php echo $table['table_id']; ?></div>
                                    </td>
                                    <td class="px-8 py-5 whitespace-nowrap">
                                        <form method="POST" class="flex items-center gap-3">
                                            <input type="hidden" name="action" value="update_status">
                                            <input type="hidden" name="table_id" value="<?php echo $table['table_id']; ?>">
                                            <select name="status" class="border-2 border-gray-300 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:border-teal-500 focus:ring-2 focus:ring-teal-200 transition-all bg-gray-50 font-semibold">
                                                <?php foreach ($statusOptions as $status): ?>
                                                    <option value="<?php echo $status; ?>" <?php echo $table['status'] === $status ? 'selected' : ''; ?>>
                                                        <?php echo ucfirst($status); ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                            <button type="submit" class="text-xs text-teal-600 hover:text-teal-800 font-bold bg-teal-50 px-3 py-2 rounded-lg hover:bg-teal-100 transition">Update</button>
                                        </form>
                                    </td>
                                    <td class="px-8 py-5 whitespace-nowrap text-sm text-gray-700 font-bold"><?php echo $table['capacity']; ?> seats</td>
                                    <td class="px-8 py-5 whitespace-nowrap text-sm text-gray-600 font-medium"><?php echo date('M d, Y', strtotime($table['created_at'])); ?></td>
                                    <td class="px-8 py-5 whitespace-nowrap text-sm">
                                        <form method="POST" onsubmit="return confirm('Are you sure you want to delete this table?');" class="inline">
                                            <input type="hidden" name="action" value="delete_table">
                                            <input type="hidden" name="table_id" value="<?php echo $table['table_id']; ?>">
                                            <button type="submit" class="text-red-600 hover:text-red-800 font-bold bg-red-50 px-4 py-2 rounded-lg hover:bg-red-100 transition">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="mt-8 p-6 bg-teal-50 rounded-xl border-2 border-teal-200">
                <h3 class="font-extrabold text-teal-900 mb-3 text-lg">Table Status Guide:</h3>
                <ul class="list-none space-y-2 text-sm text-teal-800 font-semibold">
                    <li class="flex items-center gap-3">
                        <span class="w-3 h-3 rounded-full bg-green-500"></span>
                        <strong>Free:</strong> Table is available and ready for use
                    </li>
                    <li class="flex items-center gap-3">
                        <span class="w-3 h-3 rounded-full bg-amber-500"></span>
                        <strong>Reserved:</strong> Table has an upcoming reservation
                    </li>
                    <li class="flex items-center gap-3">
                        <span class="w-3 h-3 rounded-full bg-red-500"></span>
                        <strong>Occupied:</strong> Table is currently in use by customers
                    </li>
                </ul>
            </div>
        </div>
    </main>
</body>
</html>
