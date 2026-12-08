<?php
declare(strict_types=1);

$user = require_role(['user']);

/*
|--------------------------------------------------------------------------
| RINGKASAN RESERVASI USER
|--------------------------------------------------------------------------
*/
$stmt = $pdo->prepare('SELECT COUNT(*) FROM bookings WHERE user_id = ?');
$stmt->execute([$user['id']]);
$totalBookings = (int) $stmt->fetchColumn();

$stmt = $pdo->prepare(
    "SELECT COUNT(*) FROM bookings
     WHERE user_id = ? AND status IN ('pending', 'confirmed', 'picked_up')"
);
$stmt->execute([$user['id']]);
$activeBookings = (int) $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE user_id = ? AND status = 'completed'");
$stmt->execute([$user['id']]);
$completedBookings = (int) $stmt->fetchColumn();

// Lima reservasi terbaru
$stmt = $pdo->prepare(
    'SELECT b.*, e.name AS equipment_name
     FROM bookings b
     JOIN equipment e ON e.id = b.equipment_id
     WHERE b.user_id = ?
     ORDER BY b.created_at DESC
     LIMIT 5'
);
$stmt->execute([$user['id']]);
$bookings = $stmt->fetchAll();
?>

<section class="dashboard-shell">
    <div class="container">

        <div class="dashboard-heading">
            <div>
                <span class="eyebrow">Your camp space</span>
                <h1>Halo, <?= e(explode(' ', $user['name'])[0]) ?>.</h1>
                <p>Semua rencana campingmu, tersusun di satu tempat.</p>
            </div>
            <a class="btn btn-primary" href="<?= e(url('equipment')) ?>">+ Buat reservasi</a>
        </div>

        <div class="dashboard-layout">

            <?php require __DIR__ . '/../layout/dashboard_sidebar.php'; ?>

            <div class="dashboard-main">

                <!-- KARTU STATISTIK -->
                <div class="stat-grid">
                    <div class="stat-card">
                        <span>Total reservasi</span>
                        <strong><?= $totalBookings ?></strong>
                        <small>Semua transaksi</small>
                    </div>
                    <div class="stat-card">
                        <span>Reservasi aktif</span>
                        <strong><?= $activeBookings ?></strong>
                        <small>Menunggu / berjalan</small>
                    </div>
                    <div class="stat-card">
                        <span>Perjalanan selesai</span>
                        <strong><?= $completedBookings ?></strong>
                        <small>Riwayat sewa</small>
                    </div>
                    <div class="stat-card">
                        <span>Membership</span>
                        <strong>Explorer</strong>
                        <small>Member CampRent</small>
                    </div>
                </div>

                <!-- RESERVASI TERBARU -->
                <div class="panel-card">
                    <div class="panel-head">
                        <h2>Reservasi terbaru</h2>
                        <a class="text-link" href="<?= e(url('my-bookings')) ?>">Lihat semua ↗</a>
                    </div>

                    <?php if (!$bookings): ?>
                        <div class="empty-state">
                            <div class="empty-icon">⌁</div>
                            <strong>Belum ada reservasi.</strong>
                            <p>Waktunya memilih perlengkapan untuk perjalanan pertama.</p>
                            <a class="btn btn-primary btn-small" href="<?= e(url('equipment')) ?>">Jelajahi alat</a>
                        </div>
                    <?php else: ?>
                        <div class="data-table-wrap">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Kode booking</th>
                                        <th>Perlengkapan</th>
                                        <th>Periode</th>
                                        <th>Total</th>
                                        <th>Status</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($bookings as $booking): ?>
                                        <tr>
                                            <td><strong><?= e($booking['booking_code']) ?></strong></td>
                                            <td><?= e($booking['equipment_name']) ?></td>
                                            <td>
                                                <?= e(date_id($booking['start_date'], false)) ?>
                                                – <?= e(date_id($booking['end_date'])) ?>
                                            </td>
                                            <td><?= money($booking['total_price']) ?></td>
                                            <td>
                                                <span class="status status-<?= e(status_class($booking['status'])) ?>">
                                                    <?= e(status_text($booking['status'])) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <a class="text-link" href="<?= e(url('booking-detail', ['id' => $booking['id']])) ?>">Detail</a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- TIPS -->
                <div class="panel-card">
                    <div class="panel-head">
                        <h3>Tips singkat sebelum berangkat</h3>
                        <a class="text-link" href="<?= e(url('articles')) ?>">Baca jurnal ↗</a>
                    </div>
                    <p class="small">
                        Pastikan jumlah unit, kondisi alat, dan jadwal pengembalian sudah sesuai saat serah terima.
                        Simpan kode booking untuk mempercepat proses pengambilan.
                    </p>
                </div>

            </div>
        </div>

    </div>
</section>
