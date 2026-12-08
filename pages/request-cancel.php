<?php

$customer = current_user();

$id = filter_var(
    $_GET['id'] ?? null,
    FILTER_VALIDATE_INT
);

$booking = false;
$latest = false;

if (
    ($customer['role'] ?? '') === 'user'
    && $id
    && $id > 0
) {
    $stmt = $pdo->prepare(
        "SELECT
            b.id,
            b.booking_code,
            b.status,
            e.name AS equipment_name
         FROM bookings b
         JOIN equipment e ON e.id = b.equipment_id
         WHERE b.id = ?
         AND b.user_id = ?"
    );

    $stmt->execute([
        $id,
        $customer['id']
    ]);

    $booking = $stmt->fetch();

    if ($booking) {
        $stmt = $pdo->prepare(
            "SELECT status
             FROM cancellation_requests
             WHERE booking_id = ?
             ORDER BY id DESC
             LIMIT 1"
        );

        $stmt->execute([$id]);

        $latest = $stmt->fetchColumn();
    }
}
?>

<section class="dashboard-shell">
    <div class="container">

        <div class="dashboard-heading">
            <div>
                <span class="eyebrow">Cancellation request</span>
                <h1>Ajukan pembatalan.</h1>
                <p>Permintaan akan ditinjau oleh staff CampRent.</p>
            </div>
            <a class="btn btn-outline" href="<?= e(
                $booking
                    ? url('booking-detail', ['id' => $booking['id']])
                    : url('my-bookings')
            ) ?>">← Kembali</a>
        </div>

        <div class="content-narrow">
            <div class="panel-card">

                <?php if (!$booking): ?>

                    <div class="empty-state">
                        <strong>Reservasi tidak ditemukan.</strong>
                        <p>Reservasi tidak ditemukan atau tidak dapat diakses.</p>
                        <a class="btn btn-dark btn-small" href="<?= e(url('my-bookings')) ?>">Reservasi saya</a>
                    </div>

                <?php else: ?>

                    <span class="eyebrow">Booking code</span>
                    <div class="booking-code"><?= e($booking['booking_code']) ?></div>

                    <div class="booking-summary">
                        <div>
                            <span>Status booking</span>
                            <strong><?= e(status_text($booking['status'])) ?></strong>
                        </div>
                        <div>
                            <span>Perlengkapan</span>
                            <strong><?= e($booking['equipment_name']) ?></strong>
                        </div>
                        <div>
                            <span>Pengajuan terakhir</span>
                            <strong><?= $latest !== false ? e(status_text($latest)) : 'Belum ada' ?></strong>
                        </div>
                    </div>

                    <?php if (!can_request_cancellation(
                        $booking['status'],
                        $latest === false ? null : $latest
                    )): ?>

                        <div class="help-note">
                            Reservasi ini tidak dapat diajukan pembatalan saat ini.
                        </div>

                    <?php else: ?>

                        <div class="help-note" style="margin-bottom:18px">
                            Pengajuan pembatalan akan diperiksa oleh staff.
                            Reservasi tidak langsung dibatalkan setelah pengajuan dikirim.
                        </div>

                        <form action="index.php" method="post">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="request_cancellation">
                            <input type="hidden" name="booking_id" value="<?= (int) $booking['id'] ?>">

                            <div class="form-group">
                                <label for="reason">Alasan pembatalan</label>
                                <textarea
                                    class="form-control"
                                    id="reason"
                                    name="reason"
                                    rows="5"
                                    maxlength="1000"
                                    placeholder="Jelaskan alasan pembatalan dengan jelas..."
                                    required
                                ></textarea>
                                <span class="form-hint">Maksimal 1000 karakter. Status permintaan akan tampil di detail reservasi.</span>
                            </div>

                            <button class="btn btn-primary" type="submit">Kirim permintaan pembatalan ↗</button>
                        </form>

                    <?php endif; ?>

                <?php endif; ?>

            </div>
        </div>

    </div>
</section>
