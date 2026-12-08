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

<section class="section">
    <div class="container content-narrow">

        <span class="eyebrow">
            Booking &amp; Rental
        </span>

        <h1>Ajukan Pembatalan</h1>

        <?php if (!$booking): ?>

            <p>
                Reservasi tidak ditemukan atau
                tidak dapat diakses.
            </p>

        <?php elseif (!can_request_cancellation(
            $booking['status'],
            $latest === false ? null : $latest
        )): ?>

            <p>
                Reservasi ini tidak dapat diajukan
                pembatalan saat ini.
            </p>

            <?php if ($latest !== false): ?>
                <p>
                    <strong>Status pengajuan:</strong>
                    <?= e(status_text($latest)) ?>
                </p>
            <?php endif; ?>

        <?php else: ?>

            <div class="form-card">

                <p>
                    <strong>Kode Booking:</strong>
                    <?= e($booking['booking_code']) ?>
                </p>

                <p>
                    <strong>Perlengkapan:</strong>
                    <?= e($booking['equipment_name']) ?>
                </p>

                <p>
                    <strong>Status Reservasi:</strong>
                    <?= e(status_text($booking['status'])) ?>
                </p>

                <div class="help-note">
                    Pengajuan pembatalan akan diperiksa
                    oleh staff. Reservasi tidak langsung
                    dibatalkan setelah pengajuan dikirim.
                </div>

                <form action="index.php"
                      method="post"
                      style="margin-top: 20px;">

                    <?= csrf_field() ?>

                    <input type="hidden"
                           name="action"
                           value="request_cancellation">

                    <input type="hidden"
                           name="booking_id"
                           value="<?= (int) $booking['id'] ?>">

                    <div class="form-group">

                        <label for="reason">
                            Alasan Pembatalan
                        </label>

                        <textarea
                            class="form-control"
                            id="reason"
                            name="reason"
                            rows="5"
                            maxlength="1000"
                            placeholder="Tuliskan alasan pembatalan reservasi..."
                            required></textarea>

                    </div>

                    <button type="submit"
                            class="btn btn-primary">
                        Kirim Pengajuan
                    </button>

                </form>

            </div>

        <?php endif; ?>

        <p style="margin-top: 20px;">

            <a class="text-link"
               href="<?= e(
                   $booking
                       ? url('booking-detail', [
                           'id' => $booking['id']
                         ])
                       : url('my-bookings')
               ) ?>">

                ← Kembali ke Reservasi

            </a>

        </p>

    </div>
</section>