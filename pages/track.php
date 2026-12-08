<?php
declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| LACAK BOOKING (halaman publik)
|--------------------------------------------------------------------------
| Logika pencarian dari Aulya (fitur tracking & cancellation):
| form dikirim lewat POST ke aksi "track_booking" di
| includes/actions/rental_customer.php (ada batas percobaan per menit),
| lalu hasilnya disimpan sementara di session dan ditampilkan di sini.
| Tampilan disamakan dengan versi asli (page-hero + track-wrap).
*/
$tracking = $_SESSION['camprent_tracking_result'] ?? null;
unset($_SESSION['camprent_tracking_result']);

// Pola QR dummy untuk kartu pengambilan (hanya hiasan, bukan QR asli)
$qrPattern = [
    '11101010111', '10101000101', '11101110111', '00010100000',
    '10111011101', '00100101000', '11101011111', '10001010001',
    '11101110111', '10100010101', '11101010111',
];
?>

<section class="page-hero">
    <div class="container">
        <div class="breadcrumb">
            <a href="<?= e(url('home')) ?>">Beranda</a> / Lacak booking
        </div>
        <span class="eyebrow">Booking tracker</span>
        <h1>Perjalananmu, terpantau.</h1>
        <p>Masukkan kode booking dan email atau nomor telepon yang digunakan saat melakukan reservasi.</p>
    </div>
</section>

<section class="content-section">
    <div class="container track-wrap">

        <!-- FORM PENCARIAN -->
        <div class="form-card">
            <form action="index.php" method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="track_booking">

                <div class="form-grid">
                    <div class="form-group">
                        <label for="booking_code">Kode booking</label>
                        <input
                            class="form-control"
                            id="booking_code"
                            name="booking_code"
                            maxlength="24"
                            placeholder="Contoh: CR-DEMO-001"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="contact">Email / nomor telepon</label>
                        <input
                            class="form-control"
                            id="contact"
                            name="contact"
                            maxlength="160"
                            placeholder="Kontak saat reservasi"
                            required
                        >
                    </div>
                </div>

                <button class="btn btn-dark" type="submit">Lacak reservasi ↗</button>
            </form>
        </div>

        <!-- HASIL PENCARIAN -->
        <?php if ($tracking): ?>
            <div class="track-result">

                <div class="panel-head">
                    <div>
                        <span class="eyebrow">Reservation found</span>
                        <div class="booking-code"><?= e($tracking['booking_code']) ?></div>
                    </div>
                    <span class="status status-<?= e(status_class($tracking['status'])) ?>">
                        <?= e(status_text($tracking['status'])) ?>
                    </span>
                </div>

                <div class="booking-summary">
                    <div>
                        <span>Perlengkapan</span>
                        <strong><?= e($tracking['equipment_name']) ?></strong>
                    </div>
                    <div>
                        <span>Periode sewa</span>
                        <strong><?= e(date_id($tracking['start_date'])) ?> – <?= e(date_id($tracking['end_date'])) ?></strong>
                    </div>
                    <div>
                        <span>Jumlah unit</span>
                        <strong><?= (int) $tracking['quantity'] ?> unit</strong>
                    </div>
                </div>

                <!-- PROGRES RESERVASI -->
                <h3 style="font-size:15px">Progres reservasi</h3>

                <?php if (in_array($tracking['status'], ['cancelled', 'rejected'], true)): ?>
                    <div class="help-note">
                        Reservasi ini sudah tidak aktif. Catatan refund/deposit dikelola oleh staff.
                    </div>
                <?php else: ?>
                    <?php
                    $steps = [
                        'pending' => 'Reservasi diajukan',
                        'confirmed' => 'Reservasi dikonfirmasi',
                        'picked_up' => 'Barang sedang disewa',
                        'completed' => 'Barang dikembalikan',
                    ];
                    $current = array_search($tracking['status'], array_keys($steps), true);
                    ?>
                    <ol class="track-steps">
                        <?php foreach (array_values($steps) as $i => $step): ?>
                            <?php
                            $state = 'todo';
                            if ($current !== false && $i < $current) {
                                $state = 'done';
                            } elseif ($current !== false && $i === $current) {
                                $state = 'current';
                            }
                            ?>
                            <li class="is-<?= $state ?>">
                                <span class="track-step-dot" aria-hidden="true"><?= $state === 'done' ? '✓' : $i + 1 ?></span>
                                <span class="track-step-label"><?= e($step) ?></span>
                                <small>
                                    <?= $state === 'done' ? 'Terlewati' : ($state === 'current' ? 'Status saat ini' : 'Belum') ?>
                                </small>
                            </li>
                        <?php endforeach; ?>
                    </ol>
                <?php endif; ?>

                <?php if ($tracking['status'] === 'picked_up' && $tracking['end_date'] < date('Y-m-d')): ?>
                    <div class="alert alert-warning" style="margin-top:14px">
                        Periode sewa sudah lewat, tetapi barang masih tercatat belum dikembalikan.
                    </div>
                <?php endif; ?>

                <!-- KARTU PENGAMBILAN -->
                <?php if (in_array($tracking['status'], ['confirmed', 'picked_up'], true)): ?>
                    <div class="pickup-card">
                        <div>
                            <span class="eyebrow">Pickup pass · QR dummy</span>
                            <h3>Siapkan kartu ini saat pengambilan alat.</h3>
                            <p>
                                Kode reservasi: <strong><?= e($tracking['booking_code']) ?></strong><br>
                                Tunjukkan kode ini kepada staff CampRent. QR hanya elemen demonstrasi untuk proyek.
                            </p>
                        </div>
                        <div class="qr-dummy" aria-label="QR dummy">
                            <?php foreach (str_split(implode('', $qrPattern)) as $bit): ?>
                                <span class="<?= $bit === '1' ? 'on' : '' ?>"></span>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php elseif ($tracking['status'] === 'pending'): ?>
                    <div class="help-note" style="margin-top:14px">
                        Reservasi masih menunggu pembayaran simulasi dan konfirmasi staff. Masuk ke akun untuk melanjutkan.
                    </div>
                <?php endif; ?>

            </div>
        <?php endif; ?>

    </div>
</section>
