<?php
require_once __DIR__ . '/includes/auth.php';

$orderStatusOptions = ['pending', 'preparing', 'ready', 'completed', 'cancelled'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'create_order') {
            $tableId = (int) ($_POST['table_id'] ?? 0);
            $clientName = trim($_POST['client_name'] ?? '');
            $itemIds = $_POST['menu_item_id'] ?? [];
            $quantities = $_POST['quantity'] ?? [];

            if (!$tableId) {
                throw new InvalidArgumentException('Please select a table.');
            }

            if (empty($itemIds) || empty($quantities)) {
                throw new InvalidArgumentException('At least one product is required.');
            }


            $items = [];
            foreach ($itemIds as $index => $menuItemId) {
                $menuItemId = (int) $menuItemId;
                $qty = (int) ($quantities[$index] ?? 0);
                if ($menuItemId && $qty > 0) {
                    $items[] = ['id' => $menuItemId, 'qty' => $qty];
                }
            }

            if (empty($items)) {
                throw new InvalidArgumentException('Please provide at least one valid item and quantity.');
            }

            $pdo->beginTransaction();

    
            $clientId = null;
            $findClient = $pdo->prepare("SELECT client_id FROM clients WHERE table_id = :table_id AND name = :name LIMIT 1");
            $findClient->execute(['table_id' => $tableId, 'name' => $clientName ?: 'Guest']);
            $clientId = $findClient->fetchColumn();

            if (!$clientId) {
                $createClient = $pdo->prepare("INSERT INTO clients (table_id, name) VALUES (:table_id, :name)");
                $createClient->execute(['table_id' => $tableId, 'name' => $clientName ?: 'Guest']);
                $clientId = (int) $pdo->lastInsertId();
            }

            $insertOrder = $pdo->prepare("
                INSERT INTO orders (table_id, client_id, user_id, total, status)
                VALUES (:table_id, :client_id, :user_id, 0, 'pending')
            ");
            $insertOrder->execute([
                'table_id' => $tableId,
                'client_id' => $clientId,
                'user_id' => $_SESSION['user_id'],
            ]);
            $orderId = (int) $pdo->lastInsertId();

            $menuLookup = $pdo->prepare("SELECT item_id, name, price FROM menu_items WHERE item_id = :id");
            $insertItem = $pdo->prepare("
                INSERT INTO order_items (order_id, menu_item_id, quantity, price, subtotal)
                VALUES (:order_id, :menu_item_id, :quantity, :price, :subtotal)
            ");

            $orderTotal = 0;
            foreach ($items as $item) {
                $menuLookup->execute(['id' => $item['id']]);
                $menuItem = $menuLookup->fetch();

                if (!$menuItem) {
                    throw new InvalidArgumentException('Menu item not found.');
                }

                $subtotal = $menuItem['price'] * $item['qty'];
                $orderTotal += $subtotal;

                $insertItem->execute([
                    'order_id' => $orderId,
                    'menu_item_id' => $menuItem['item_id'],
                    'quantity' => $item['qty'],
                    'price' => $menuItem['price'],
                    'subtotal' => $subtotal,
                ]);
            }

            $pdo->prepare("UPDATE orders SET total = :total WHERE order_id = :id")->execute([
                'total' => $orderTotal,
                'id' => $orderId,
            ]);


            $pdo->prepare("UPDATE tables SET status = 'occupied', updated_at = NOW() WHERE table_id = :id")->execute(['id' => $tableId]);

            $pdo->commit();
            $_SESSION['success_message'] = 'Order created successfully.';
        } elseif ($action === 'update_status') {
            $orderId = (int) ($_POST['order_id'] ?? 0);
            $status = in_array($_POST['status'] ?? '', $orderStatusOptions, true) ? $_POST['status'] : null;

            if (!$orderId || !$status) {
                throw new InvalidArgumentException('Order and valid status are required.');
            }

            $pdo->prepare("UPDATE orders SET status = :status, updated_at = NOW() WHERE order_id = :id")
                ->execute(['status' => $status, 'id' => $orderId]);


            $tableIdStmt = $pdo->prepare("SELECT table_id FROM orders WHERE order_id = :id");
            $tableIdStmt->execute(['id' => $orderId]);
            $tableId = (int) $tableIdStmt->fetchColumn();

            if ($tableId) {
                $openOrders = $pdo->prepare("
                    SELECT COUNT(*) FROM orders
                    WHERE table_id = :table_id AND status NOT IN ('completed','cancelled')
                ");
                $openOrders->execute(['table_id' => $tableId]);

                if ((int) $openOrders->fetchColumn() === 0) {
                    $pdo->prepare("UPDATE tables SET status = 'free', updated_at = NOW() WHERE table_id = :id")->execute(['id' => $tableId]);
                }
            }

            $_SESSION['success_message'] = 'Order status updated.';
        }
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $_SESSION['error_message'] = $e->getMessage();
    }

    header('Location: orders.php');
    exit();
}

$tables = $pdo->query("SELECT table_id, table_number FROM tables ORDER BY CAST(table_number AS UNSIGNED), table_number ASC")->fetchAll();
$menuItems = $pdo->query("SELECT item_id, name, price FROM menu_items WHERE available = 1 ORDER BY name ASC")->fetchAll();

$orders = $pdo->query("
    SELECT o.*, t.table_number, c.name AS client_name
    FROM orders o
    JOIN tables t ON o.table_id = t.table_id
    JOIN clients c ON o.client_id = c.client_id
    ORDER BY o.created_at DESC
")->fetchAll();

$orderIds = array_column($orders, 'order_id');
$orderItems = [];
if (!empty($orderIds)) {
    $placeholders = implode(',', array_fill(0, count($orderIds), '?'));
    $itemsStmt = $pdo->prepare("
        SELECT oi.order_id, mi.name, oi.quantity, oi.subtotal
        FROM order_items oi
        JOIN menu_items mi ON oi.menu_item_id = mi.item_id
        WHERE oi.order_id IN ($placeholders)
    ");
    $itemsStmt->execute($orderIds);
    foreach ($itemsStmt->fetchAll() as $item) {
        $orderItems[$item['order_id']][] = $item;
    }
}

$tableTotals = $pdo->query("
    SELECT t.table_number, SUM(o.total) AS total_amount, COUNT(o.order_id) AS order_count
    FROM orders o
    JOIN tables t ON o.table_id = t.table_id
    WHERE o.status != 'cancelled'
    GROUP BY t.table_id, t.table_number
    ORDER BY CAST(t.table_number AS UNSIGNED), t.table_number ASC
")->fetchAll();

$overall = $pdo->query("
    SELECT COUNT(*) AS total_orders, COALESCE(SUM(total),0) AS revenue
    FROM orders
    WHERE status != 'cancelled'
")->fetch();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Orders - Restaurant Management System</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100">
    <?php include __DIR__ . '/includes/header.php'; ?>
    <?php include __DIR__ . '/includes/sidebar.php'; ?>
    
    <main class="pt-24 md:pl-72 md:pr-8 px-6 pb-10">
        <div class="flex flex-col gap-6 mb-8">
            <h1 class="text-4xl font-extrabold text-gray-900">Order Management</h1>
            <form method="POST" class="w-full bg-white border-2 border-gray-200 rounded-2xl shadow-xl px-8 py-6 flex flex-col gap-5 md:flex-row md:items-end md:flex-wrap">
                <input type="hidden" name="action" value="create_order">
                <div class="w-full md:w-auto">
                    <label class="block text-sm text-gray-700 mb-3 font-bold uppercase tracking-wide">Table</label>
                    <select name="table_id" class="w-full border-2 border-gray-300 rounded-xl px-5 py-3.5 focus:outline-none focus:border-teal-500 focus:ring-2 focus:ring-teal-200 transition-all bg-gray-50 font-medium" required>
                        <option value="">Select table</option>
                        <?php foreach ($tables as $table): ?>
                            <option value="<?php echo $table['table_id']; ?>">Table <?php echo htmlspecialchars($table['table_number']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="w-full md:w-auto">
                    <label class="block text-sm text-gray-700 mb-3 font-bold uppercase tracking-wide">Client Name</label>
                    <input type="text" name="client_name" class="w-full border-2 border-gray-300 rounded-xl px-5 py-3.5 focus:outline-none focus:border-teal-500 focus:ring-2 focus:ring-teal-200 transition-all bg-gray-50 font-medium" placeholder="Guest">
                </div>
                <div id="items-container" class="flex flex-col gap-3 w-full md:w-auto md:flex-1">
                    <div class="flex flex-col gap-3 md:flex-row md:items-end item-row">
                        <div class="w-full md:w-auto md:flex-1">
                            <label class="block text-sm text-gray-700 mb-3 font-bold uppercase tracking-wide">Product</label>
                            <select name="menu_item_id[]" class="w-full border-2 border-gray-300 rounded-xl px-5 py-3.5 focus:outline-none focus:border-teal-500 focus:ring-2 focus:ring-teal-200 transition-all bg-gray-50 font-medium">
                                <?php foreach ($menuItems as $item): ?>
                                    <option value="<?php echo $item['item_id']; ?>">
                                        <?php echo htmlspecialchars($item['name']); ?> ($<?php echo number_format($item['price'], 2); ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="w-full md:w-28">
                            <label class="block text-sm text-gray-700 mb-3 font-bold uppercase tracking-wide">Quantity</label>
                            <input type="number" name="quantity[]" min="1" value="1" class="w-full border-2 border-gray-300 rounded-xl px-5 py-3.5 focus:outline-none focus:border-teal-500 focus:ring-2 focus:ring-teal-200 transition-all bg-gray-50 font-medium">
                        </div>
                    </div>
                </div>
                <div class="flex gap-4 items-center">
                    <button type="button" id="add-item" class="text-teal-600 text-sm font-bold hover:text-teal-800 underline bg-teal-50 px-4 py-2 rounded-xl hover:bg-teal-100 transition">+ Add Item</button>
                    <button type="submit" class="bg-teal-600 hover:bg-teal-700 text-white px-8 py-3.5 rounded-xl shadow-lg hover:shadow-xl transition-all font-bold uppercase tracking-wide transform hover:scale-105">
                        Create Order
                    </button>
                </div>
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
            <div class="mb-6">
                <p class="text-gray-700 font-medium text-lg">View and manage orders. Each client has their own order, and the system automatically calculates totals per client and per table.</p>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-300">
                    <thead class="bg-gray-800">
                        <tr>
                            <th class="px-8 py-4 text-left text-xs font-bold text-white uppercase tracking-wider">Order</th>
                            <th class="px-8 py-4 text-left text-xs font-bold text-white uppercase tracking-wider">Table / Client</th>
                            <th class="px-8 py-4 text-left text-xs font-bold text-white uppercase tracking-wider">Items</th>
                            <th class="px-8 py-4 text-left text-xs font-bold text-white uppercase tracking-wider">Total</th>
                            <th class="px-8 py-4 text-left text-xs font-bold text-white uppercase tracking-wider">Status</th>
                            <th class="px-8 py-4 text-left text-xs font-bold text-white uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php if (empty($orders)): ?>
                            <tr>
                                <td colspan="6" class="px-8 py-16 text-center text-gray-500">
                                    <div class="text-6xl mb-4">📋</div>
                                    <p class="text-xl font-bold text-gray-700">No orders found</p>
                                    <p class="text-sm mt-2 text-gray-500">Use the form above to create your first order.</p>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($orders as $order): ?>
                                <tr class="hover:bg-gray-50 transition-colors border-b border-gray-200">
                                    <td class="px-8 py-5 whitespace-nowrap text-sm text-gray-900">
                                        <div class="font-extrabold text-lg">#<?php echo $order['order_id']; ?></div>
                                        <div class="text-xs text-gray-600 font-medium"><?php echo date('M d, Y H:i', strtotime($order['created_at'])); ?></div>
                                    </td>
                                    <td class="px-8 py-5 whitespace-nowrap text-sm text-gray-900">
                                        <div class="font-bold">Table <?php echo htmlspecialchars($order['table_number']); ?></div>
                                        <div class="text-xs text-gray-600 font-medium">Client: <?php echo htmlspecialchars($order['client_name']); ?></div>
                                    </td>
                                    <td class="px-8 py-5 text-sm text-gray-700">
                                        <?php if (!empty($orderItems[$order['order_id']])): ?>
                                            <ul class="list-none space-y-2">
                                                <?php foreach ($orderItems[$order['order_id']] as $item): ?>
                                                    <li class="font-semibold">• <?php echo htmlspecialchars($item['name']); ?> x <?php echo $item['quantity']; ?> <span class="text-teal-600">($<?php echo number_format($item['subtotal'], 2); ?>)</span></li>
                                                <?php endforeach; ?>
                                            </ul>
                                        <?php else: ?>
                                            <span class="text-gray-500 font-medium">No items</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-8 py-5 whitespace-nowrap text-base font-extrabold text-gray-900">$<?php echo number_format($order['total'], 2); ?></td>
                                    <td class="px-8 py-5 whitespace-nowrap text-sm">
                                        <span class="px-4 py-2 rounded-xl text-xs font-bold border-2
                                            <?php 
                                            echo $order['status'] === 'pending' ? 'bg-amber-100 text-amber-800 border-amber-300' : ''; 
                                            echo $order['status'] === 'preparing' ? 'bg-cyan-100 text-cyan-800 border-cyan-300' : ''; 
                                            echo $order['status'] === 'ready' ? 'bg-blue-100 text-blue-800 border-blue-300' : ''; 
                                            echo $order['status'] === 'completed' ? 'bg-emerald-100 text-emerald-800 border-emerald-300' : ''; 
                                            echo $order['status'] === 'cancelled' ? 'bg-red-100 text-red-800 border-red-300' : ''; 
                                            ?>
                                        ">
                                            <?php echo ucfirst($order['status']); ?>
                                        </span>
                                    </td>
                                    <td class="px-8 py-5 whitespace-nowrap text-sm">
                                        <form method="POST" class="flex items-center gap-3">
                                            <input type="hidden" name="action" value="update_status">
                                            <input type="hidden" name="order_id" value="<?php echo $order['order_id']; ?>">
                                            <select name="status" class="border-2 border-gray-300 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:border-teal-500 focus:ring-2 focus:ring-teal-200 transition-all bg-gray-50 font-semibold">
                                                <?php foreach ($orderStatusOptions as $status): ?>
                                                    <option value="<?php echo $status; ?>" <?php echo $order['status'] === $status ? 'selected' : ''; ?>>
                                                        <?php echo ucfirst($status); ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                            <button type="submit" class="text-teal-600 hover:text-teal-800 text-xs font-bold bg-teal-50 px-4 py-2.5 rounded-xl hover:bg-teal-100 transition">Update</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="bg-white rounded-2xl shadow-xl p-8 border-2 border-gray-200">
                <h3 class="text-2xl font-extrabold text-gray-900 mb-6">Total per Table</h3>
                <div class="space-y-4">
                    <?php if (empty($tableTotals)): ?>
                        <p class="text-gray-500 text-sm font-medium">No table totals available</p>
                    <?php else: ?>
                        <?php foreach ($tableTotals as $row): ?>
                            <div class="flex justify-between items-center p-5 bg-gray-50 rounded-xl border-2 border-gray-200">
                                <span class="text-base text-gray-700 font-bold">Table <?php echo htmlspecialchars($row['table_number']); ?> <span class="text-gray-500 font-normal">(<?php echo $row['order_count']; ?> orders)</span></span>
                                <span class="font-extrabold text-xl text-gray-900">$<?php echo number_format($row['total_amount'], 2); ?></span>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <div class="bg-white rounded-2xl shadow-xl p-8 border-2 border-gray-200">
                <h3 class="text-2xl font-extrabold text-gray-900 mb-6">Overall Summary</h3>
                <div class="space-y-4">
                    <div class="flex justify-between items-center p-5 bg-gray-50 rounded-xl border-2 border-gray-200">
                        <span class="text-gray-700 font-bold text-lg">Total Orders:</span>
                        <span class="font-extrabold text-xl text-gray-900"><?php echo $overall['total_orders']; ?></span>
                    </div>
                    <div class="flex justify-between items-center p-6 bg-gradient-to-r from-teal-50 to-cyan-50 rounded-xl border-2 border-teal-200">
                        <span class="text-gray-800 font-extrabold text-lg">Total Revenue:</span>
                        <span class="font-extrabold text-3xl text-teal-600">$<?php echo number_format($overall['revenue'], 2); ?></span>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script>
        document.getElementById('add-item').addEventListener('click', () => {
            const container = document.getElementById('items-container');
            const firstRow = container.querySelector('.item-row');
            const clone = firstRow.cloneNode(true);
            clone.querySelectorAll('input').forEach(input => input.value = input.type === 'number' ? 1 : '');
            clone.querySelectorAll('select').forEach(select => select.selectedIndex = 0);
            container.appendChild(clone);
        });
    </script>
</body>
</html>
