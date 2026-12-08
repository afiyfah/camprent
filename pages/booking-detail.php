<?php
declare(strict_types=1);

$user = current_user();

$bookingId = (int) ($_GET['id'] ?? 0);

$stmt = $pdo->prepare(
    "SELECT
        b.*,
        e.name AS equipment_name,
        e.image_url
    FROM bookings b
    JOIN equipment e ON e.id = b.equipment_id
    WHERE b.id = :id
    AND b.user_id = :user_id
    LIMIT 1"
);

$stmt->execute([
    'id' => $bookingId,
    'user_id' => $user['id'],
]);

$booking = $stmt->fetch();

if (!$booking) {
    echo '<section class="container">';
    echo '<h2>Reservasi tidak ditemukan</h2>';
    echo '<a href="' . e(url('my-bookings')) . '">Kembali ke Reservasi Saya</a>';
    echo '</section>';
    return;
}

// Mengambil pengajuan pembatalan terbaru

$cancelStmt = $pdo->prepare(
    "SELECT status, reason, staff_note
     FROM cancellation_requests
     WHERE booking_id = ?
     AND user_id = ?
     ORDER BY id DESC
     LIMIT 1"
);

$cancelStmt->execute([
    $bookingId,
    $user['id']
]);

$cancelRequest = $cancelStmt->fetch();
$statusLabels = [
    'pending' => 'Menunggu Konfirmasi',
    'confirmed' => 'Dikonfirmasi',
    'picked_up' => 'Sedang Disewa',
    'completed' => 'Selesai',
    'cancelled' => 'Dibatalkan',
    'rejected' => 'Ditolak',
];

$paymentLabels = [
    'unpaid' => 'Belum Dibayar',
    'paid_demo' => 'Sudah Dibayar (Demo)',
    'refund_recorded' => 'Pengembalian Dana Dicatat',
];
?>

<section class="container">
    <h1>Detail Reservasi</h1>

    <div class="card">
        <h2><?= e($booking['booking_code']) ?></h2>

        <p>
            <strong>Perlengkapan:</strong>
            <?= e($booking['equipment_name']) ?>
        </p>

        <p>
            <strong>Jumlah:</strong>
            <?= (int) $booking['quantity'] ?>
        </p>

        <p>
            <strong>Tanggal Mulai:</strong>
            <?= e($booking['start_date']) ?>
        </p>

        <p>
            <strong>Tanggal Selesai:</strong>
            <?= e($booking['end_date']) ?>
        </p>

        <p>
            <strong>Lama Sewa:</strong>
            <?= (int) $booking['rental_days'] ?> hari
        </p>

        <p>
            <strong>Harga Satuan per Hari:</strong>
            Rp<?= number_format((float) $booking['unit_price'], 0, ',', '.') ?>
        </p>

        <p>
            <strong>Total Harga:</strong>
            Rp<?= number_format((float) $booking['total_price'], 0, ',', '.') ?>
        </p>

        <p>
            <strong>Status Reservasi:</strong>
            <?= e($statusLabels[$booking['status']] ?? $booking['status']) ?>
        </p>

        <p>
            <strong>Status Pembayaran:</strong>
            <?= e($paymentLabels[$booking['payment_status']] ?? $booking['payment_status']) ?>
        </p>

        <p>
            <strong>Nama Pemesan:</strong>
            <?= e($booking['contact_name']) ?>
        </p>

        <p>
            <strong>Email:</strong>
            <?= e($booking['contact_email']) ?>
        </p>

        <p>
            <strong>Nomor Telepon:</strong>
            <?= e($booking['contact_phone']) ?>
        </p>

        <p>
            <strong>Catatan:</strong>
            <?= e($booking['customer_note'] ?: '-') ?>
        </p>

        <?php if ($cancelRequest): ?>
            <div class="alert alert-info">
                <p>
                    <strong>Status Pengajuan Pembatalan:</strong>
                    <?= e($statusLabels[$cancelRequest['status']] ?? $cancelRequest['status']) ?>
                </p>

                <p>
                    <strong>Alasan:</strong>
                    <?= e($cancelRequest['reason'] ?? '-') ?>
                </p>

                <?php if ($cancelRequest['staff_note']): ?>
                    <p>
                        <strong>Catatan Staff:</strong>
                        <?= e($cancelRequest['staff_note']) ?>
                    </p>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <a href="<?= e(url('my-bookings')) ?>">
            Kembali ke Reservasi Saya
        </a>
    </div>
</section>
