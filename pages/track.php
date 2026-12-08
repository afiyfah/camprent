<?php
declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| LACAK BOOKING (halaman publik)
|--------------------------------------------------------------------------
| Pengunjung cukup memasukkan kode booking + email/nomor telepon
| yang dipakai saat reservasi. Pencarian lewat GET supaya hasilnya
| bisa di-refresh atau dibagikan.
*/
$code = strtoupper(trim((string) ($_GET['code'] ?? '')));
$contact = trim((string) ($_GET['contact'] ?? ''));
$tracked = null;

if ($code !== '' && $contact !== '') {
    $stmt = $pdo->prepare(
        'SELECT b.*, e.name AS equipment_name, e.image_url, u.name AS customer_name
         FROM bookings b
         JOIN equipment e ON e.id = b.equipment_id
         JOIN users u ON u.id = b.user_id
         WHERE b.booking_code = ?
           AND (b.contact_email = ? OR b.contact_phone = ?)
         LIMIT 1'
    );
    $stmt->execute([$code, $contact, $contact]);
    $tracked = $stmt->fetch();
}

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
        <p>Masukkan kode booking dan email atau nomor telepon yang digunakan saat reservasi.</p>
    </div>
</section>

<section class="content-section">
    <div class="container track-wrap">

        <!-- FORM PENCARIAN -->
        <div class="form-card">
            <form method="get">
                <input type="hidden" name="page" value="track">

                <div class="form-grid">
                    <div class="form-group">
                        <label for="code">Kode booking</label>
                        <input
                            class="form-control"
                            id="code"
                            name="code"
                            value="<?= e($code) ?>"
                            placeholder="Contoh: CR-261112-ABC123"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="contact">Email / nomor telepon</label>
                        <input
                            class="form-control"
                            id="contact"
                            name="contact"
                            value="<?= e($contact) ?>"
                            placeholder="Kontak saat reservasi"
                            required
                        >
                    </div>
                </div>

                <button class="btn btn-dark" type="submit">Cari reservasi ↗</button>
            </form>
        </div>

        <?php if ($code && $contact && !$tracked): ?>
            <div class="alert alert-error" style="margin-top:18px">
                Booking tidak ditemukan. Periksa kembali kode dan kontak yang dimasukkan.
            </div>
        <?php endif; ?>

        <!-- HASIL PENCARIAN -->
        <?php if ($tracked): ?>
            <div class="track-result">

                <div class="panel-head">
                    <div>
                        <span class="eyebrow">Reservation found</span>
                        <div class="booking-code"><?= e($tracked['booking_code']) ?></div>
                    </div>
                    <span class="status status-<?= e(status_class($tracked['status'])) ?>">
                        <?= e(status_text($tracked['status'])) ?>
                    </span>
                </div>

                <div class="booking-summary">
                    <div>
                        <span>Perlengkapan</span>
                        <strong><?= e($tracked['equipment_name']) ?></strong>
                    </div>
                    <div>
                        <span>Periode sewa</span>
                        <strong><?= e(date_id($tracked['start_date'])) ?> – <?= e(date_id($tracked['end_date'])) ?></strong>
                    </div>
                    <div>
                        <span>Jumlah unit</span>
                        <strong><?= (int) $tracked['quantity'] ?> unit</strong>
                    </div>
                    <div>
                        <span>Kontak</span>
                        <strong><?= e($tracked['contact_name']) ?></strong>
                    </div>
                    <div>
                        <span>Pembayaran</span>
                        <strong><?= e(status_text($tracked['payment_status'])) ?></strong>
                    </div>
                    <div>
                        <span>Total</span>
                        <strong><?= money($tracked['total_price']) ?></strong>
                    </div>
                </div>

                <?php if (in_array($tracked['status'], ['confirmed', 'picked_up'], true)): ?>
                    <div class="pickup-card">
                        <div>
                            <span class="eyebrow">Pickup pass · QR dummy</span>
                            <h3>Siapkan kartu ini saat pengambilan alat.</h3>
                            <p>
                                Kode reservasi: <strong><?= e($tracked['booking_code']) ?></strong><br>
                                Tunjukkan kode ini kepada staff CampRent. QR hanya elemen demonstrasi untuk proyek.
                            </p>
                        </div>
                        <div class="qr-dummy" aria-label="QR dummy">
                            <?php foreach (str_split(implode('', $qrPattern)) as $bit): ?>
                                <span class="<?= $bit === '1' ? 'on' : '' ?>"></span>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <h3 style="font-size:15px;margin-top:20px">Checklist serah terima</h3>
                    <div class="checklist">
                        <label><input type="checkbox"> Jumlah unit sesuai booking</label>
                        <label><input type="checkbox"> Kondisi alat diperiksa</label>
                        <label><input type="checkbox"> Aksesori lengkap</label>
                        <label><input type="checkbox"> Jadwal pengembalian dipahami</label>
                    </div>
                <?php elseif ($tracked['status'] === 'pending'): ?>
                    <div class="help-note">
                        Reservasi masih menunggu pembayaran simulasi dan konfirmasi staff. Masuk ke akun untuk melanjutkan.
                    </div>
                <?php elseif ($tracked['status'] === 'cancelled'): ?>
                    <div class="help-note">
                        Reservasi telah dibatalkan. Catatan refund/deposit dikelola oleh staff.
                    </div>
                <?php endif; ?>

            </div>
        <?php endif; ?>

    </div>
</section>
