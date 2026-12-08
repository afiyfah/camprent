<?php
$tracking = $_SESSION['camprent_tracking_result'] ?? null;
unset($_SESSION['camprent_tracking_result']);
?>

<section class="section">
    <div class="container content-narrow">

        <span class="eyebrow">Booking &amp; Rental</span>
        <h1>Lacak Reservasi</h1>

        <p>
            Masukkan kode booking dan email atau nomor telepon
            yang digunakan saat melakukan reservasi.
        </p>

        <div class="form-card">

            <form action="index.php" method="post">

                <?= csrf_field() ?>

                <input type="hidden"
                       name="action"
                       value="track_booking">

                <div class="form-group">
                    <label for="booking_code">
                        Kode Booking
                    </label>

                    <input type="text"
                           class="form-control"
                           id="booking_code"
                           name="booking_code"
                           placeholder="Masukkan kode booking"
                           maxlength="24"
                           required>
                </div>

                <div class="form-group">
                    <label for="contact">
                        Email atau Nomor Telepon
                    </label>

                    <input type="text"
                           class="form-control"
                           id="contact"
                           name="contact"
                           placeholder="Masukkan email atau nomor telepon"
                           maxlength="160"
                           required>
                </div>

                <button type="submit"
                        class="btn btn-primary">
                    Lacak Reservasi
                </button>

            </form>

        </div>

        <?php if ($tracking): ?>

            <div class="panel-card" style="margin-top: 24px;">

                <span class="eyebrow">Hasil Pencarian</span>

                <h2><?= e($tracking['booking_code']) ?></h2>

                <p>
                    <strong>Perlengkapan:</strong>
                    <?= e($tracking['equipment_name']) ?>
                </p>

                <p>
                    <strong>Jumlah:</strong>
                    <?= (int) $tracking['quantity'] ?> unit
                </p>

                <p>
                    <strong>Tanggal Mulai:</strong>
                    <?= e(date_id($tracking['start_date'])) ?>
                </p>

                <p>
                    <strong>Tanggal Selesai:</strong>
                    <?= e(date_id($tracking['end_date'])) ?>
                </p>

                <p>
                    <strong>Status Reservasi:</strong>

                    <span class="status status-<?= e(status_class($tracking['status'])) ?>">
                        <?= e(status_text($tracking['status'])) ?>
                    </span>
                </p>

                <hr>

                <h3>Progres Reservasi</h3>

                <?php if (in_array(
                    $tracking['status'],
                    ['cancelled', 'rejected'],
                    true
                )): ?>

                    <p>Reservasi ini sudah tidak aktif.</p>

                <?php else: ?>

                    <?php
                    $steps = [
                        'pending' => 'Reservasi diajukan',
                        'confirmed' => 'Reservasi dikonfirmasi',
                        'picked_up' => 'Barang sedang disewa',
                        'completed' => 'Barang dikembalikan'
                    ];

                    $current = array_search(
                        $tracking['status'],
                        array_keys($steps),
                        true
                    );
                    ?>

                    <ol style="padding-left: 24px;">

                        <?php foreach (
                            array_values($steps) as $i => $step
                        ): ?>

                            <li style="margin: 12px 0;">

                                <?= e($step) ?>

                                —

                                <strong>
                                    <?php
                                    if ($current !== false && $i <= $current) {
                                        echo $i === $current
                                            ? 'Status saat ini'
                                            : 'Terlewati';
                                    } else {
                                        echo 'Belum';
                                    }
                                    ?>
                                </strong>

                            </li>

                        <?php endforeach; ?>

                    </ol>

                <?php endif; ?>

                <?php if (
                    $tracking['status'] === 'picked_up'
                    && $tracking['end_date'] < date('Y-m-d')
                ): ?>

                    <p class="danger-text">
                        Periode sewa sudah lewat, tetapi barang
                        masih tercatat belum dikembalikan.
                    </p>

                <?php endif; ?>

            </div>

        <?php endif; ?>

    </div>
</section>