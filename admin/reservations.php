<?php
require_once __DIR__ . '/includes/auth.php';

$statusOptions = ['pending', 'confirmed', 'completed', 'cancelled'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'create_reservation') {
            $tableId = (int) ($_POST['table_id'] ?? 0);
            $date = $_POST['reservation_date'] ?? '';
            $start = $_POST['start_time'] ?? '';
            $end = $_POST['end_time'] ?? '';
            $clientName = trim($_POST['client_name'] ?? '');

            if (!$tableId || !$date || !$start || !$end) {
                throw new InvalidArgumentException('Table, date and time interval are required.');
            }

            if (strtotime($start) >= strtotime($end)) {
                throw new InvalidArgumentException('End time must be after start time.');
            }


            $tableStmt = $pdo->prepare("SELECT table_id FROM tables WHERE table_id = :id");
            $tableStmt->execute(['id' => $tableId]);
            if (!$tableStmt->fetch()) {
                throw new InvalidArgumentException('Selected table does not exist.');
            }


            $overlapStmt = $pdo->prepare("
                SELECT COUNT(*) FROM reservations
                WHERE table_id = :table_id
                  AND DATE(reservation_date) = DATE(:reservation_date)
                  AND status IN ('pending','confirmed')
                  AND (
                        (start_time < :end_time AND end_time > :start_time)
                  )
            ");
            $overlapStmt->execute([
                'table_id' => $tableId,
                'reservation_date' => $date,
                'start_time' => $start,
                'end_time' => $end,
            ]);

            if ((int) $overlapStmt->fetchColumn() > 0) {
                throw new InvalidArgumentException('This table is already reserved for the selected time interval.');
            }

            $insert = $pdo->prepare("
                INSERT INTO reservations (table_id, user_id, client_name, reservation_date, start_time, end_time, status)
                VALUES (:table_id, :user_id, :client_name, :reservation_date, :start_time, :end_time, 'confirmed')
            ");
            $insert->execute([
                'table_id' => $tableId,
                'user_id' => $_SESSION['user_id'],
                'client_name' => $clientName ?: null,
                'reservation_date' => $date,
                'start_time' => $start,
                'end_time' => $end,
            ]);


            $pdo->prepare("UPDATE tables SET status = 'reserved', updated_at = NOW() WHERE table_id = :id")->execute(['id' => $tableId]);

            $_SESSION['success_message'] = 'Reservation created successfully.';
        } elseif ($action === 'update_status') {
            $reservationId = (int) ($_POST['reservation_id'] ?? 0);
            $status = in_array($_POST['status'] ?? '', $statusOptions, true) ? $_POST['status'] : null;

            if (!$reservationId || !$status) {
                throw new InvalidArgumentException('Reservation and valid status are required.');
            }

            $pdo->prepare("UPDATE reservations SET status = :status, updated_at = NOW() WHERE reservation_id = :id")
                ->execute(['status' => $status, 'id' => $reservationId]);


            $tableForReservation = $pdo->prepare("SELECT table_id FROM reservations WHERE reservation_id = :id");
            $tableForReservation->execute(['id' => $reservationId]);
            $tableId = (int) $tableForReservation->fetchColumn();

            if ($tableId) {
                $activeReservations = $pdo->prepare("
                    SELECT COUNT(*) FROM reservations
                    WHERE table_id = :table_id
                      AND status IN ('pending','confirmed')
                      AND reservation_date >= CURDATE()
                ");
                $activeReservations->execute(['table_id' => $tableId]);

                if ((int) $activeReservations->fetchColumn() === 0) {
                    $pdo->prepare("UPDATE tables SET status = 'free', updated_at = NOW() WHERE table_id = :id")->execute(['id' => $tableId]);
                }
            }

            $_SESSION['success_message'] = 'Reservation status updated.';
        }
    } catch (Exception $e) {
        $_SESSION['error_message'] = $e->getMessage();
    }

    header('Location: reservations.php?date=' . urlencode($_POST['reservation_date'] ?? date('Y-m-d')));
    exit();
}

$filterDate = $_GET['date'] ?? date('Y-m-d');

$tables = $pdo->query("SELECT table_id, table_number FROM tables ORDER BY CAST(table_number AS UNSIGNED), table_number ASC")->fetchAll();

$reservationsStmt = $pdo->prepare("
    SELECT r.*, t.table_number, u.username
    FROM reservations r
    LEFT JOIN tables t ON r.table_id = t.table_id
    LEFT JOIN users u ON r.user_id = u.id
    WHERE DATE(r.reservation_date) = DATE(:reservation_date)
    ORDER BY r.start_time ASC
");
$reservationsStmt->execute(['reservation_date' => $filterDate]);
$reservations = $reservationsStmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reservations - Restaurant Management System</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100">
    <?php include __DIR__ . '/includes/header.php'; ?>
    <?php include __DIR__ . '/includes/sidebar.php'; ?>
    
    <main class="pt-24 md:pl-72 md:pr-8 px-6 pb-10">
        <div class="flex flex-col gap-6 mb-8">
            <h1 class="text-4xl font-extrabold text-gray-900">Reservations</h1>
            <form method="POST" class="w-full bg-white border-2 border-gray-200 rounded-2xl shadow-xl px-8 py-6 flex flex-col gap-5 md:flex-row md:items-end md:flex-wrap">
                <input type="hidden" name="action" value="create_reservation">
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
                    <label class="block text-sm text-gray-700 mb-3 font-bold uppercase tracking-wide">Date</label>
                    <input type="date" name="reservation_date" value="<?php echo htmlspecialchars($filterDate); ?>" required class="w-full border-2 border-gray-300 rounded-xl px-5 py-3.5 focus:outline-none focus:border-teal-500 focus:ring-2 focus:ring-teal-200 transition-all bg-gray-50 font-medium">
                </div>
                <div class="w-full md:w-auto">
                    <label class="block text-sm text-gray-700 mb-3 font-bold uppercase tracking-wide">Start Time</label>
                    <input type="time" name="start_time" required class="w-full border-2 border-gray-300 rounded-xl px-5 py-3.5 focus:outline-none focus:border-teal-500 focus:ring-2 focus:ring-teal-200 transition-all bg-gray-50 font-medium">
                </div>
                <div class="w-full md:w-auto">
                    <label class="block text-sm text-gray-700 mb-3 font-bold uppercase tracking-wide">End Time</label>
                    <input type="time" name="end_time" required class="w-full border-2 border-gray-300 rounded-xl px-5 py-3.5 focus:outline-none focus:border-teal-500 focus:ring-2 focus:ring-teal-200 transition-all bg-gray-50 font-medium">
                </div>
                <div class="w-full md:flex-1">
                    <label class="block text-sm text-gray-700 mb-3 font-bold uppercase tracking-wide">Client Name (Optional)</label>
                    <input type="text" name="client_name" class="w-full border-2 border-gray-300 rounded-xl px-5 py-3.5 focus:outline-none focus:border-teal-500 focus:ring-2 focus:ring-teal-200 transition-all bg-gray-50 font-medium" placeholder="John Doe">
                </div>
                <button type="submit" class="self-start md:self-end bg-teal-600 hover:bg-teal-700 text-white px-8 py-3.5 rounded-xl shadow-lg hover:shadow-xl transition-all font-bold uppercase tracking-wide transform hover:scale-105">
                    + New Reservation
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
            <div class="mb-8 flex flex-wrap gap-5 items-center justify-between">
                <p class="text-gray-700 flex-1 font-medium text-lg">View and manage table reservations. A table cannot be reserved twice for the same time interval.</p>
                <form method="GET" class="flex gap-3 items-center">
                    <input type="date" name="date" value="<?php echo htmlspecialchars($filterDate); ?>" class="border-2 border-gray-300 rounded-xl px-5 py-3 focus:outline-none focus:border-teal-500 focus:ring-2 focus:ring-teal-200 transition-all bg-gray-50 font-medium">
                    <button type="submit" class="bg-gray-800 hover:bg-gray-900 text-white px-6 py-3 rounded-xl shadow-md hover:shadow-lg transition-all font-bold">
                        Filter
                    </button>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-300">
                    <thead class="bg-gray-800">
                        <tr>
                            <th class="px-8 py-4 text-left text-xs font-bold text-white uppercase tracking-wider">Date</th>
                            <th class="px-8 py-4 text-left text-xs font-bold text-white uppercase tracking-wider">Time</th>
                            <th class="px-8 py-4 text-left text-xs font-bold text-white uppercase tracking-wider">Table</th>
                            <th class="px-8 py-4 text-left text-xs font-bold text-white uppercase tracking-wider">Client</th>
                            <th class="px-8 py-4 text-left text-xs font-bold text-white uppercase tracking-wider">Status</th>
                            <th class="px-8 py-4 text-left text-xs font-bold text-white uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php if (empty($reservations)): ?>
                            <tr>
                                <td colspan="6" class="px-8 py-16 text-center text-gray-500">
                                    <div class="text-6xl mb-4">📅</div>
                                    <p class="text-xl font-bold text-gray-700">No reservations found</p>
                                    <p class="text-sm mt-2 text-gray-500">Use the form above to create your first reservation.</p>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($reservations as $reservation): ?>
                                <tr class="hover:bg-gray-50 transition-colors border-b border-gray-200">
                                    <td class="px-8 py-5 whitespace-nowrap text-sm text-gray-900 font-bold"><?php echo date('M d, Y', strtotime($reservation['reservation_date'])); ?></td>
                                    <td class="px-8 py-5 whitespace-nowrap text-sm text-gray-700 font-semibold">
                                        <?php echo htmlspecialchars(substr($reservation['start_time'], 0, 5)); ?> - <?php echo htmlspecialchars(substr($reservation['end_time'], 0, 5)); ?>
                                    </td>
                                    <td class="px-8 py-5 whitespace-nowrap text-sm text-gray-900 font-bold">Table <?php echo htmlspecialchars($reservation['table_number'] ?? 'N/A'); ?></td>
                                    <td class="px-8 py-5 whitespace-nowrap text-sm text-gray-700 font-medium"><?php echo htmlspecialchars($reservation['client_name'] ?? 'N/A'); ?></td>
                                    <td class="px-8 py-5 whitespace-nowrap text-sm">
                                        <span class="px-4 py-2 rounded-xl text-xs font-bold border-2
                                            <?php 
                                            echo $reservation['status'] === 'confirmed' ? 'bg-emerald-100 text-emerald-800 border-emerald-300' : ''; 
                                            echo $reservation['status'] === 'pending' ? 'bg-amber-100 text-amber-800 border-amber-300' : ''; 
                                            echo $reservation['status'] === 'completed' ? 'bg-cyan-100 text-cyan-800 border-cyan-300' : ''; 
                                            echo $reservation['status'] === 'cancelled' ? 'bg-red-100 text-red-800 border-red-300' : ''; 
                                            ?>
                                        ">
                                            <?php echo ucfirst($reservation['status']); ?>
                                        </span>
                                    </td>
                                    <td class="px-8 py-5 whitespace-nowrap text-sm">
                                        <form method="POST" class="flex items-center gap-3">
                                            <input type="hidden" name="action" value="update_status">
                                            <input type="hidden" name="reservation_id" value="<?php echo $reservation['reservation_id']; ?>">
                                            <input type="hidden" name="reservation_date" value="<?php echo htmlspecialchars($filterDate); ?>">
                                            <select name="status" class="border-2 border-gray-300 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:border-teal-500 focus:ring-2 focus:ring-teal-200 transition-all bg-gray-50 font-semibold">
                                                <?php foreach ($statusOptions as $status): ?>
                                                    <option value="<?php echo $status; ?>" <?php echo $reservation['status'] === $status ? 'selected' : ''; ?>>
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
    </main>
</body>
</html>
