<?php
declare(strict_types=1);

$user = current_user();

$stmt = $pdo->prepare(
    "SELECT
        b.id,
        b.booking_code,
        b.quantity,
        b.start_date,
        b.end_date,
        b.rental_days,
        b.total_price,
        b.status,
        b.payment_status,
        e.name AS equipment_name,
        e.image_url
    FROM bookings b
    JOIN equipment e ON e.id = b.equipment_id
    WHERE b.user_id = :user_id
    ORDER BY b.created_at DESC"
);

$stmt->execute(['user_id' => $user['id']]);
$bookings = $stmt->fetchAll();

$statusLabels = [
    'pending' => 'Menunggu Konfirmasi',
    'confirmed' => 'Dikonfirmasi',
    'picked_up' => 'Sedang Disewa',
    'completed' => 'Selesai',
    'cancelled' => 'Dibatalkan',
    'rejected' => 'Ditolak',
];
?>

<section class="container">
    <h1>Reservasi Saya</h1>
    <p>Daftar reservasi perlengkapan yang pernah kamu ajukan.</p>

    <?php if (empty($bookings)): ?>
        <div class="card">
            <p>Kamu belum memiliki reservasi.</p>
            <a href="<?= e(url('equipment')) ?>">Lihat Perlengkapan</a>
        </div>
    <?php else: ?>

        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Kode Reservasi</th>
                        <th>Perlengkapan</th>
                        <th>Jumlah</th>
                        <th>Tanggal Sewa</th>
                        <th>Total Harga</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($bookings as $booking): ?>
                        <tr>
                            <td>
                                <?= e($booking['booking_code']) ?>
                            </td>

                            <td>
                                <?= e($booking['equipment_name']) ?>
                            </td>

                            <td>
                                <?= (int) $booking['quantity'] ?>
                            </td>

                            <td>
                                <?= e($booking['start_date']) ?>
                                s.d.
                                <?= e($booking['end_date']) ?>
                            </td>

                            <td>
                                Rp<?= number_format((float) $booking['total_price'], 0, ',', '.') ?>
                            </td>

                            <td>
                                <?= e($statusLabels[$booking['status']] ?? $booking['status']) ?>
                            </td>

                            <td>
                                <a href="<?= e(url('booking-detail', ['id' => $booking['id']])) ?>">
                                    Lihat Detail
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

    <?php endif; ?>
</section>
