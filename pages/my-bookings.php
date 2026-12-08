<?php
declare(strict_types=1);

$user = require_role(['user']);

/*
|--------------------------------------------------------------------------
| DAFTAR RESERVASI USER + FILTER STATUS
|--------------------------------------------------------------------------
*/
$statusFilter = (string) ($_GET['status'] ?? '');

$statusOptions = [
    '' => 'Semua',
    'pending' => 'Menunggu',
    'confirmed' => 'Dikonfirmasi',
    'picked_up' => 'Dipinjam',
    'completed' => 'Selesai',
    'cancelled' => 'Dibatalkan',
];

// Status pembatalan terakhir ikut diambil untuk kolom "Pembatalan"
$sql = 'SELECT b.*, e.name AS equipment_name, cr.status AS cancellation_status
        FROM bookings b
        JOIN equipment e ON e.id = b.equipment_id
        LEFT JOIN cancellation_requests cr ON cr.id = (
            SELECT MAX(cr2.id) FROM cancellation_requests cr2 WHERE cr2.booking_id = b.id
        )
        WHERE b.user_id = ?';
$params = [$user['id']];

if (in_array($statusFilter, ['pending', 'confirmed', 'picked_up', 'completed', 'cancelled', 'rejected'], true)) {
    $sql .= ' AND b.status = ?';
    $params[] = $statusFilter;
}

$sql .= ' ORDER BY b.created_at DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$bookings = $stmt->fetchAll();
?>

<section class="dashboard-shell">
    <div class="container">

        <div class="dashboard-heading">
            <div>
                <span class="eyebrow">Your reservations</span>
                <h1>Reservasi saya.</h1>
                <p>Pantau status dan detail semua penyewaan alat.</p>
            </div>
            <a class="btn btn-primary" href="<?= e(url('equipment')) ?>">+ Reservasi baru</a>
        </div>

        <div class="dashboard-layout">

            <?php require __DIR__ . '/../layout/dashboard_sidebar.php'; ?>

            <div class="dashboard-main">

                <!-- FILTER STATUS -->
                <div class="filter-row">
                    <?php foreach ($statusOptions as $value => $label): ?>
                        <a
                            class="filter-pill <?= $statusFilter === $value ? 'active' : '' ?>"
                            href="<?= e(url('my-bookings', $value ? ['status' => $value] : [])) ?>"
                        >
                            <?= e($label) ?>
                        </a>
                    <?php endforeach; ?>
                </div>

                <!-- TABEL RESERVASI -->
                <div class="panel-card">
                    <?php if (!$bookings): ?>
                        <div class="empty-state">
                            <div class="empty-icon">▤</div>
                            <strong>Belum ada transaksi pada filter ini.</strong>
                            <p>Semua reservasi akan muncul di sini.</p>
                        </div>
                    <?php else: ?>
                        <div class="data-table-wrap">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Kode</th>
                                        <th>Alat</th>
                                        <th>Tanggal sewa</th>
                                        <th>Unit</th>
                                        <th>Total</th>
                                        <th>Status</th>
                                        <th>Pembatalan</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($bookings as $booking): ?>
                                        <tr>
                                            <td><strong><?= e($booking['booking_code']) ?></strong></td>
                                            <td><?= e($booking['equipment_name']) ?></td>
                                            <td>
                                                <?= e(date_id($booking['start_date'])) ?><br>
                                                s.d. <?= e(date_id($booking['end_date'])) ?>
                                            </td>
                                            <td><?= (int) $booking['quantity'] ?></td>
                                            <td><?= money($booking['total_price']) ?></td>
                                            <td>
                                                <span class="status status-<?= e(status_class($booking['status'])) ?>">
                                                    <?= e(status_text($booking['status'])) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php if ($booking['cancellation_status']): ?>
                                                    <span class="status status-<?= e(status_class($booking['cancellation_status'])) ?>">
                                                        <?= e(status_text($booking['cancellation_status'])) ?>
                                                    </span>
                                                <?php else: ?>
                                                    -
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <a class="text-link" href="<?= e(url('booking-detail', ['id' => $booking['id']])) ?>">Detail ↗</a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>

            </div>
        </div>

    </div>
</section>
