
<?php

$id = max(0, (int) ($_GET['id'] ?? 0));

$item = null;

if ($id > 0) {
    $stmt = $pdo->prepare(
        "SELECT
            e.id,
            e.name,
            e.description,
            e.specifications,
            e.image_url,
            e.daily_rate,
            e.total_stock,
            e.unavailable_stock,
            c.name AS category_name
         FROM equipment e
         INNER JOIN categories c ON c.id = e.category_id
         WHERE e.id = ?
           AND e.is_active = 1
         LIMIT 1"
    );

    $stmt->execute([$id]);
    $item = $stmt->fetch();
}

?>

<?php if (!$item): ?>

    <?php http_response_code(404); ?>

    <section class="content-section">
        <div class="container">
            <div class="empty-state">
                <div class="empty-icon">⌕</div>
                <strong>Perlengkapan tidak ditemukan.</strong>
                <p>Perlengkapan mungkin sudah tidak tersedia atau alamat halaman tidak valid.</p>
                <a class="btn btn-primary" href="<?= e(url('equipment')) ?>">
                    Kembali ke katalog
                </a>
            </div>
        </div>
    </section>

<?php else: ?>

    <?php
    $availableStock = max(
        0,
        (int) $item['total_stock'] - (int) $item['unavailable_stock']
    );

    $today = date('Y-m-d');
    ?>

    <section class="page-hero">
        <div class="container">
            <div class="breadcrumb">
                <a href="<?= e(url('home')) ?>">Beranda</a>
                /
                <a href="<?= e(url('equipment')) ?>">Perlengkapan</a>
                /
                Detail
            </div>

            <span class="eyebrow">Equipment details</span>
            <h1>Detail Perlengkapan</h1>
            <p>Kenali perlengkapan sebelum memulai petualanganmu bersama CampRent.</p>
        </div>
    </section>

    <section class="content-section">
        <div class="container">

            <div class="detail-grid">

                <div class="detail-photo">
                    <?php if (!empty($item['image_url'])): ?>
                        <img
                            src="<?= e($item['image_url']) ?>"
                            alt="<?= e($item['name']) ?>"
                        >
                    <?php else: ?>
                        <div class="image-fallback">⌁</div>
                    <?php endif; ?>
                </div>

                <div class="detail-info">

                    <span class="category-label">
                        <?= e($item['category_name']) ?>
                    </span>

                    <h1><?= e($item['name']) ?></h1>

                    <p><?= nl2br(e($item['description'])) ?></p>

                    <div class="detail-price">
                        <?= money($item['daily_rate']) ?>
                        <small>/ hari</small>
                    </div>

                    <div class="spec-list">

                        <div class="spec-row">
                            <strong>Kategori</strong>
                            <span><?= e($item['category_name']) ?></span>
                        </div>

                        <div class="spec-row">
                            <strong>Spesifikasi</strong>
                            <span>
                                <?= !empty($item['specifications'])
                                    ? nl2br(e($item['specifications']))
                                    : 'Belum tersedia' ?>
                            </span>
                        </div>

                        <div class="spec-row">
                            <strong>Total Stok</strong>
                            <span><?= (int) $item['total_stock'] ?> unit</span>
                        </div>

                        <div class="spec-row">
                            <strong>Stok Tersedia</strong>
                            <span><?= $availableStock ?> unit</span>
                        </div>

                        <div class="spec-row">
                            <strong>Harga Sewa</strong>
                            <span><?= money($item['daily_rate']) ?> / hari</span>
                        </div>

                    </div>

                    <?php if ($availableStock > 0): ?>
                        <span class="status status-success">
                            Tersedia untuk disewa
                        </span>
                    <?php else: ?>
                        <span class="status status-danger">
                            Stok tidak tersedia
                        </span>
                    <?php endif; ?>

                </div>
            </div>

            <!-- FORMULIR RESERVASI -->
            <div class="content-section" style="padding-bottom: 0;">
                <div class="form-card">

                    <h2>Formulir Reservasi</h2>

                    <p>
                        Isi tanggal dan jumlah perlengkapan yang ingin kamu sewa.
                    </p>

                    <?php if (!is_logged_in()): ?>

                        <p>
                            Silakan masuk ke akun CampRent untuk melakukan reservasi.
                        </p>

                        <a
                            class="btn btn-primary"
                            href="<?= e(url('login')) ?>"
                        >
                            Masuk untuk Reservasi
                        </a>

                    <?php elseif ($availableStock < 1): ?>

                        <p>Maaf, perlengkapan ini belum tersedia untuk dipesan.</p>

                    <?php else: ?>

                        <form method="post"
                              action="<?= e(url('equipment-detail', ['id' => $id])) ?>">

                            <?= csrf_field() ?>

                            <input
                                type="hidden"
                                name="action"
                                value="create_booking"
                            >

                            <input
                                type="hidden"
                                name="equipment_id"
                                value="<?= $id ?>"
                            >

                            <div class="form-group">
                                <label for="start_date">Tanggal Mulai Sewa</label>
                                <input
                                    type="date"
                                    id="start_date"
                                    name="start_date"
                                    min="<?= e($today) ?>"
                                    required
                                >
                            </div>

                            <div class="form-group">
                                <label for="end_date">Tanggal Selesai Sewa</label>
                                <input
                                    type="date"
                                    id="end_date"
                                    name="end_date"
                                    min="<?= e($today) ?>"
                                    required
                                >
                            </div>

                            <div class="form-group">
                                <label for="quantity">Jumlah Perlengkapan</label>
                                <input
                                    type="number"
                                    id="quantity"
                                    name="quantity"
                                    min="1"
                                    max="<?= $availableStock ?>"
                                    value="1"
                                    required
                                >
                                <small>
                                    Stok tersedia saat ini: <?= $availableStock ?> unit.
                                    Ketersediaan pada tanggal pilihan akan diperiksa kembali saat reservasi dikirim.
                                </small>
                            </div>

                            <div class="form-group">
                                <label for="customer_note">Catatan (Opsional)</label>
                                <textarea
                                    id="customer_note"
                                    name="customer_note"
                                    rows="3"
                                    maxlength="1000"
                                    placeholder="Tuliskan catatan jika diperlukan..."
                                ></textarea>
                            </div>

                            <button type="submit" class="btn btn-primary">
                                Ajukan Reservasi
                            </button>

                        </form>

                    <?php endif; ?>

                </div>
            </div>

            <div style="margin-top: 25px;">
                <a class="btn btn-outline" href="<?= e(url('equipment')) ?>">
                    ← Kembali ke Perlengkapan
                </a>
            </div>

        </div>
    </section>

<?php endif; ?>
