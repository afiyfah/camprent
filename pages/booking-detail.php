<?php
declare(strict_types=1);

$user = require_login();
$bookingId = (int) ($_GET['id'] ?? 0);

/*
|--------------------------------------------------------------------------
| DATA RESERVASI
|--------------------------------------------------------------------------
| User hanya boleh melihat reservasi miliknya sendiri.
| Staff dan admin boleh melihat semua reservasi (dibuka dari panel staff).
*/
$stmt = $pdo->prepare(
    'SELECT b.*, e.name AS equipment_name, e.image_url, e.daily_rate, u.name AS user_name
     FROM bookings b
     JOIN equipment e ON e.id = b.equipment_id
     JOIN users u ON u.id = b.user_id
     WHERE b.id = ?'
);
$stmt->execute([$bookingId]);
$booking = $stmt->fetch();

$isOwner = $booking && (int) $booking['user_id'] === (int) $user['id'];

if (!$booking || ($user['role'] === 'user' && !$isOwner)) {
    http_response_code(404);
    ?>
    <section class="not-found container">
        <h1>404</h1>
        <p>Detail reservasi tidak ditemukan.</p>
        <a class="btn btn-dark" href="<?= e(url('my-bookings')) ?>">Kembali</a>
    </section>
    <?php
    return;
}

// Permintaan pembatalan terakhir (jika ada)
$stmt = $pdo->prepare(
    'SELECT cr.*, s.name AS staff_name
     FROM cancellation_requests cr
     LEFT JOIN users s ON s.id = cr.staff_id
     WHERE cr.booking_id = ?
     ORDER BY cr.id DESC
     LIMIT 1'
);
$stmt->execute([$bookingId]);
$cancel = $stmt->fetch();

// Catatan pengembalian alat (jika ada)
$stmt = $pdo->prepare(
    'SELECT br.*, s.name AS staff_name
     FROM booking_returns br
     LEFT JOIN users s ON s.id = br.staff_id
     WHERE br.booking_id = ?'
);
$stmt->execute([$bookingId]);
$returnRecord = $stmt->fetch();

// Pola QR dummy untuk kartu pengambilan (hanya hiasan, bukan QR asli)
$qrPattern = [
    '11101010111', '10101000101', '11101110111', '00010100000',
    '10111011101', '00100101000', '11101011111', '10001010001',
    '11101110111', '10100010101', '11101010111',
];

$backUrl = $user['role'] === 'user' ? url('my-bookings') : url('staff-dashboard');
?>

<section class="dashboard-shell">
    <div class="container">

        <div class="dashboard-heading">
            <div>
                <span class="eyebrow">Reservation details</span>
                <h1>Detail reservasi.</h1>
                <p>Periksa status, pembayaran, dan informasi serah terima alat.</p>
            </div>
            <a class="btn btn-outline" href="<?= e($backUrl) ?>">← Kembali</a>
        </div>

        <div class="dashboard-layout">

            <?php require __DIR__ . '/../layout/dashboard_sidebar.php'; ?>

            <div class="dashboard-main">
                <div class="panel-card">

                    <!-- KODE BOOKING + STATUS -->
                    <div class="panel-head">
                        <div>
                            <span class="eyebrow">Booking code</span>
                            <div class="booking-code"><?= e($booking['booking_code']) ?></div>
                        </div>
                        <span class="status status-<?= e(status_class($booking['status'])) ?>">
                            <?= e(status_text($booking['status'])) ?>
                        </span>
                    </div>

                    <!-- RINGKASAN -->
                    <div class="booking-summary">
                        <div>
                            <span>Nama alat</span>
                            <strong><?= e($booking['equipment_name']) ?></strong>
                        </div>
                        <div>
                            <span>Periode sewa</span>
                            <strong><?= e(date_id($booking['start_date'])) ?> – <?= e(date_id($booking['end_date'])) ?></strong>
                        </div>
                        <div>
                            <span>Durasi</span>
                            <strong><?= (int) $booking['rental_days'] ?> hari</strong>
                        </div>
                        <div>
                            <span>Jumlah unit</span>
                            <strong><?= (int) $booking['quantity'] ?> unit</strong>
                        </div>
                        <div>
                            <span>Harga per hari</span>
                            <strong><?= money($booking['unit_price']) ?></strong>
                        </div>
                        <div>
                            <span>Total biaya</span>
                            <strong><?= money($booking['total_price']) ?></strong>
                        </div>
                        <div>
                            <span>Nama kontak</span>
                            <strong><?= e($booking['contact_name']) ?></strong>
                        </div>
                        <div>
                            <span>Email</span>
                            <strong><?= e($booking['contact_email']) ?></strong>
                        </div>
                        <div>
                            <span>Telepon</span>
                            <strong><?= e($booking['contact_phone']) ?></strong>
                        </div>
                    </div>

                    <div class="metric-row">
                        <span>Status pembayaran</span>
                        <strong><?= e(status_text($booking['payment_status'])) ?></strong>
                    </div>

                    <?php if ($booking['customer_note']): ?>
                        <div class="metric-row">
                            <span>Catatan user</span>
                            <strong><?= e($booking['customer_note']) ?></strong>
                        </div>
                    <?php endif; ?>

                    <?php if ($booking['staff_note']): ?>
                        <div class="help-note" style="margin-top:15px">
                            <strong>Catatan staff</strong><br>
                            <?= nl2br(e($booking['staff_note'])) ?>
                        </div>
                    <?php endif; ?>

                    <!-- KARTU PENGAMBILAN (hanya saat dikonfirmasi / dipinjam) -->
                    <?php if (in_array($booking['status'], ['confirmed', 'picked_up'], true)): ?>
                        <div class="pickup-card">
                            <div>
                                <span class="eyebrow">Pickup pass · QR dummy</span>
                                <h3>Kartu pengambilan alat</h3>
                                <p>
                                    Tunjukkan kode booking kepada staff. QR ini hanya dummy untuk demonstrasi,
                                    bukan QR pembayaran atau verifikasi eksternal.
                                </p>
                                <strong><?= e($booking['booking_code']) ?></strong>
                            </div>
                            <div class="qr-dummy">
                                <?php foreach (str_split(implode('', $qrPattern)) as $bit): ?>
                                    <span class="<?= $bit === '1' ? 'on' : '' ?>"></span>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <h3 style="font-size:14px">Checklist serah terima</h3>
                        <div class="checklist">
                            <label><input type="checkbox"> Jumlah unit sesuai</label>
                            <label><input type="checkbox"> Kondisi alat diperiksa</label>
                            <label><input type="checkbox"> Aksesori lengkap</label>
                            <label><input type="checkbox"> Jadwal kembali dipahami</label>
                        </div>
                    <?php endif; ?>

                    <!-- PERMINTAAN PEMBATALAN -->
                    <?php if ($cancel): ?>
                        <div class="divider"></div>
                        <h3 style="font-size:15px">Permintaan pembatalan</h3>
                        <div class="metric-row">
                            <span>Status</span>
                            <span class="status status-<?= e(status_class($cancel['status'])) ?>">
                                <?= e(status_text($cancel['status'])) ?>
                            </span>
                        </div>
                        <p class="small"><strong>Alasan:</strong> <?= nl2br(e($cancel['reason'])) ?></p>
                        <?php if ($cancel['staff_note']): ?>
                            <p class="small"><strong>Catatan staff:</strong> <?= e($cancel['staff_note']) ?></p>
                        <?php endif; ?>
                        <p class="small">
                            <strong>Refund tercatat:</strong> <?= money($cancel['refund_amount']) ?>
                            · <strong>Deposit:</strong> <?= e($cancel['deposit_note'] ?: '-') ?>
                        </p>
                    <?php endif; ?>

                    <!-- KONDISI PENGEMBALIAN -->
                    <?php if ($returnRecord): ?>
                        <div class="divider"></div>
                        <h3 style="font-size:15px">Kondisi pengembalian alat</h3>
                        <div class="metric-row">
                            <span>Kondisi</span>
                            <span class="status status-<?= e(status_class($returnRecord['condition_status'])) ?>">
                                <?= e(status_text($returnRecord['condition_status'])) ?>
                            </span>
                        </div>
                        <p class="small"><?= e($returnRecord['notes'] ?: 'Tidak ada catatan.') ?></p>
                        <p class="small">
                            <strong>Biaya penggantian tercatat:</strong> <?= money($returnRecord['replacement_cost']) ?>
                        </p>
                        <?php if (in_array($returnRecord['condition_status'], ['damaged', 'lost'], true)): ?>
                            <div class="alert alert-warning" style="margin-top:12px">
                                Perlengkapan tercatat rusak/hilang. User wajib menyelesaikan penggantian sesuai catatan staff.
                                Unit dikeluarkan sementara dari stok tersedia.
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>

                </div>

                <!-- AJUKAN PEMBATALAN (hanya user pemilik reservasi) -->
                <?php if ($isOwner && $user['role'] === 'user' && can_request_cancellation($booking['status'], $cancel['status'] ?? null)): ?>
                    <div class="panel-card">
                        <div class="panel-head">
                            <h3>Butuh membatalkan reservasi?</h3>
                        </div>
                        <p class="small">
                            Ajukan alasan pembatalan. Permintaan akan ditinjau staff dan statusnya
                            dapat dipantau di halaman ini.
                        </p>
                        <a class="btn btn-outline" href="<?= e(url('request-cancel', ['id' => $booking['id']])) ?>">
                            Ajukan pembatalan
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>

    </div>
</section>
